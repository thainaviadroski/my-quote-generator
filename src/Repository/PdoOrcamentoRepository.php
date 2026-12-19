<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Repository;

use DateTimeImmutable;
use PDO;
use Throwable;
use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
use Thain\MyQuoteGenerator\Domain\ItemServico;
use Thain\MyQuoteGenerator\Domain\Orcamento;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;

/**
 * Implementação do repositório usando PDO.
 *
 * REGRA DE OURO: nunca concatene valores do usuário dentro do SQL.
 *     ERRADO:  "WHERE id = $id"          -> SQL Injection
 *     CERTO:   "WHERE id = :id" + execute(['id' => $id])
 * Com "prepared statements", o banco recebe o SQL e os valores
 * SEPARADOS: um valor nunca é interpretado como comando.
 */
final class PdoOrcamentoRepository implements OrcamentoRepository
{
    private const FORMATO_DATA = 'Y-m-d H:i:s';

    // Injeção de dependência: o repositório RECEBE a conexão pronta,
    // em vez de criá-la. Nos testes passamos um banco em memória.
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function salvar(Orcamento $orcamento): void
    {
        // Transação: ou TUDO é gravado (orçamento + itens), ou NADA.
        $this->pdo->beginTransaction();

        try {
            if ($orcamento->id() === null) {
                $this->inserir($orcamento);
            } else {
                $this->atualizar($orcamento);
            }

            $this->gravarItens($orcamento);

            $this->pdo->commit();
        } catch (Throwable $erro) {
            $this->pdo->rollBack();  // desfaz o que foi feito até aqui
            throw $erro;             // e repassa o erro para quem chamou
        }
    }

    public function buscarPorId(int $id): ?Orcamento
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orcamentos WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $linha = $stmt->fetch();

        // fetch() devolve false quando não encontra nada.
        return $linha === false ? null : $this->montarOrcamento($linha);
    }

    public function listar(): array
    {
        $linhas = $this->pdo
            ->query('SELECT * FROM orcamentos ORDER BY ano DESC, sequencial DESC')
            ->fetchAll();

        // array_map aplica a função em cada linha e devolve um novo array.
        // "fn" é uma arrow function (PHP 7.4+): função curta de uma expressão.
        return array_map(fn (array $linha) => $this->montarOrcamento($linha), $linhas);
    }

    // ------------------------------------------------------------------
    // Escrita
    // ------------------------------------------------------------------

    private function inserir(Orcamento $orcamento): void
    {
        $ano = (int) $orcamento->emitidoEm()->format('Y');
        $sequencial = $this->proximoSequencial($ano);
        // sprintf com %04d: número com 4 dígitos, completando com zeros (7 -> 0007).
        $numero = sprintf('ORC-%d-%04d', $ano, $sequencial);

        $stmt = $this->pdo->prepare(
            'INSERT INTO orcamentos (
                ano, sequencial, numero,
                cliente_nome, cliente_email, cliente_telefone, cliente_documento,
                forma_pagamento, status, emitido_em, validade_em_dias, observacoes
            ) VALUES (
                :ano, :sequencial, :numero,
                :cliente_nome, :cliente_email, :cliente_telefone, :cliente_documento,
                :forma_pagamento, :status, :emitido_em, :validade_em_dias, :observacoes
            )'
        );

        $stmt->execute([
            'ano' => $ano,
            'sequencial' => $sequencial,
            'numero' => $numero,
            ...$this->dadosDoCabecalho($orcamento),  // "spread": mescla outro array aqui
        ]);

        $orcamento->definirIdentificacao((int) $this->pdo->lastInsertId(), $numero);
    }

    private function atualizar(Orcamento $orcamento): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE orcamentos SET
                cliente_nome = :cliente_nome,
                cliente_email = :cliente_email,
                cliente_telefone = :cliente_telefone,
                cliente_documento = :cliente_documento,
                forma_pagamento = :forma_pagamento,
                status = :status,
                emitido_em = :emitido_em,
                validade_em_dias = :validade_em_dias,
                observacoes = :observacoes
            WHERE id = :id'
        );

        $stmt->execute(['id' => $orcamento->id(), ...$this->dadosDoCabecalho($orcamento)]);
    }

    /** Campos comuns ao INSERT e ao UPDATE: evita repetir código. */
    private function dadosDoCabecalho(Orcamento $orcamento): array
    {
        $cliente = $orcamento->cliente();

        return [
            'cliente_nome' => $cliente->nome,
            'cliente_email' => $cliente->email,
            'cliente_telefone' => $cliente->telefone,
            'cliente_documento' => $cliente->documento,
            'forma_pagamento' => $orcamento->formaPagamento()->value, // enum -> 'pix'
            'status' => $orcamento->status()->value,
            'emitido_em' => $orcamento->emitidoEm()->format(self::FORMATO_DATA),
            'validade_em_dias' => $orcamento->validadeEmDias(),
            'observacoes' => $orcamento->observacoes(),
        ];
    }

    /**
     * Estratégia simples para os itens: apaga todos e grava de novo.
     * Mais fácil que descobrir quais foram adicionados, alterados ou removidos.
     */
    private function gravarItens(Orcamento $orcamento): void
    {
        $this->pdo
            ->prepare('DELETE FROM itens_orcamento WHERE orcamento_id = :id')
            ->execute(['id' => $orcamento->id()]);

        // Preparamos UMA vez e executamos várias: mais rápido e mais limpo.
        $stmt = $this->pdo->prepare(
            'INSERT INTO itens_orcamento (orcamento_id, posicao, descricao, quantidade, valor_unitario_centavos)
             VALUES (:orcamento_id, :posicao, :descricao, :quantidade, :valor)'
        );

        foreach ($orcamento->itens() as $posicao => $item) {
            $stmt->execute([
                'orcamento_id' => $orcamento->id(),
                'posicao' => $posicao,
                'descricao' => $item->descricao,
                'quantidade' => $item->quantidade,
                'valor' => $item->valorUnitario->centavos,
            ]);
        }
    }

    private function proximoSequencial(int $ano): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(MAX(sequencial), 0) + 1 FROM orcamentos WHERE ano = :ano'
        );
        $stmt->execute(['ano' => $ano]);

        // fetchColumn(): pega só o valor da primeira coluna.
        return (int) $stmt->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Leitura: transforma linhas do banco de volta em objetos
    // (isso se chama "hidratação")
    // ------------------------------------------------------------------

    private function montarOrcamento(array $linha): Orcamento
    {
        $orcamento = new Orcamento(
            cliente: new Cliente(
                nome: $linha['cliente_nome'],
                email: $linha['cliente_email'],
                telefone: $linha['cliente_telefone'],
                documento: $linha['cliente_documento'],
            ),
            formaPagamento: FormaPagamento::from($linha['forma_pagamento']),  // 'pix' -> enum
            emitidoEm: new DateTimeImmutable($linha['emitido_em']),
            validadeEmDias: (int) $linha['validade_em_dias'],
            observacoes: $linha['observacoes'],
        );

        $orcamento->alterarStatus(StatusOrcamento::from($linha['status']));
        $orcamento->definirIdentificacao((int) $linha['id'], $linha['numero']);

        foreach ($this->buscarItens((int) $linha['id']) as $item) {
            $orcamento->adicionarItem($item);
        }

        return $orcamento;
    }

    /** @return list<ItemServico> */
    private function buscarItens(int $orcamentoId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM itens_orcamento WHERE orcamento_id = :id ORDER BY posicao'
        );
        $stmt->execute(['id' => $orcamentoId]);

        return array_map(
            fn (array $linha) => new ItemServico(
                $linha['descricao'],
                (float) $linha['quantidade'],
                Dinheiro::deCentavos((int) $linha['valor_unitario_centavos']),
            ),
            $stmt->fetchAll(),
        );
    }

    public function excluir(int $id): void
    {
        // Apaga o orçamento; os itens somem junto por causa do
        // "ON DELETE CASCADE" definido em itens_orcamento (schema.sql).
        $stmt = $this->pdo->prepare('DELETE FROM orcamentos WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

}
