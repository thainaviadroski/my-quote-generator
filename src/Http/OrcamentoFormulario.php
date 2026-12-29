<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\ItemServico;
use Thain\MyQuoteGenerator\Domain\Orcamento;

/**
 * Faz a ponte entre o formulário HTML (só texto) e o domínio (objetos tipados).
 *
 *  - Normaliza a entrada: tudo vira string "aparada" (trim); campos opcionais
 *    vazios viram null; linhas de item totalmente vazias são ignoradas.
 *  - Converte e valida: as regras continuam no DOMÍNIO (Cliente, ItemServico...);
 *    aqui só capturamos as exceções e as transformamos em mensagens para o usuário.
 *  - Guarda os dados digitados para reexibir o formulário preenchido em caso de erro.
 *
 * NUNCA confie no que vem do navegador: o usuário (ou um robô) pode enviar
 * qualquer coisa, inclusive campos que o seu HTML nem tem.
 */
final class OrcamentoFormulario
{
    /** @var list<string> */
    private array $erros = [];

    private function __construct(private readonly array $dados)
    {
    }

    public static function vazio(): self
    {
        return new self([
            'cliente' => ['nome' => '', 'email' => '', 'telefone' => '', 'documento' => ''],
            'validade_em_dias' => '15',
            'observacoes' => '',
            'itens' => [['descricao' => '', 'quantidade' => '1', 'valor_unitario' => '']],
        ]);
    }

    /**
     * Preenche o formulário com um orçamento existente (tela de EDIÇÃO).
     * O caminho inverso de criarOrcamento(): objetos -> textos do formulário.
     */
    public static function deOrcamento(Orcamento $orcamento): self
    {
        $cliente = $orcamento->cliente();

        return new self([
            'cliente' => [
                'nome' => $cliente->nome,
                'email' => $cliente->email ?? '',      // ?? : null vira ''
                'telefone' => $cliente->telefone ?? '',
                'documento' => $cliente->documento ?? '',
            ],
            'validade_em_dias' => (string) $orcamento->validadeEmDias(),
            'observacoes' => $orcamento->observacoes() ?? '',
            'itens' => array_map(fn (ItemServico $item) => [
                'descricao' => $item->descricao,
                'quantidade' => (string) $item->quantidade,   // 8.0 -> "8", 1.5 -> "1.5"
                // input type=number espera ponto decimal e sem milhar: "1234.56"
                'valor_unitario' => number_format($item->valorUnitario->centavos / 100, 2, '.', ''),
            ], $orcamento->itens()),
        ]);
    }

    /** @param array $post normalmente $request->post (o $_POST) */
    public static function deRequisicao(array $post): self
    {
        $cliente = is_array($post['cliente'] ?? null) ? $post['cliente'] : [];

        $itens = [];
        foreach (is_array($post['itens'] ?? null) ? $post['itens'] : [] as $item) {
            if (!is_array($item)) {
                continue;
            }

            $linha = [
                'descricao' => self::texto($item, 'descricao'),
                'quantidade' => self::texto($item, 'quantidade'),
                'valor_unitario' => self::texto($item, 'valor_unitario'),
            ];

            // Linha em branco (o usuário clicou em "adicionar" e não preencheu): ignora.
            if (implode('', $linha) !== '') {
                $itens[] = $linha;   // [] reindexa: 0, 1, 2...
            }
        }

        return new self([
            'cliente' => [
                'nome' => self::texto($cliente, 'nome'),
                'email' => self::texto($cliente, 'email'),
                // Mesma máscara do navegador, aplicada de novo aqui (ver Mascara).
                'telefone' => Mascara::telefone(self::texto($cliente, 'telefone')),
                'documento' => Mascara::documento(self::texto($cliente, 'documento')),
            ],
            'validade_em_dias' => self::texto($post, 'validade_em_dias'),
            'observacoes' => self::texto($post, 'observacoes'),
            'itens' => $itens,
        ]);
    }

    /** Dados (já normalizados) para preencher o formulário de novo. */
    public function dados(): array
    {
        return $this->dados;
    }

    /** @return list<string> */
    public function erros(): array
    {
        return $this->erros;
    }

    /**
     * Tenta montar o Orcamento. Devolve null se houver erros (veja erros()).
     * Coleta TODOS os erros de uma vez, em vez de parar no primeiro:
     * o usuário corrige tudo numa tentativa só.
     *
     * Na EDIÇÃO, passe o $original: o resultado é um objeto novo com os dados
     * do formulário, mas que "herda" do original o que o usuário não edita
     * (id, número, status e data de emissão). Ao salvá-lo, o repositório vê
     * que já tem id e faz UPDATE no mesmo registro, em vez de INSERT.
     */
    public function criarOrcamento(?Orcamento $original = null): ?Orcamento
    {
        $this->erros = [];
        $d = $this->dados;

        $cliente = null;
        try {
            $cliente = new Cliente(
                nome: $d['cliente']['nome'],
                email: self::ouNull($d['cliente']['email']),
                telefone: self::ouNull($d['cliente']['telefone']),
                documento: self::ouNull($d['cliente']['documento']),
            );
        } catch (InvalidArgumentException $erro) {
            $this->erros[] = $erro->getMessage();
        }

        $validade = filter_var($d['validade_em_dias'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 365],
        ]);
        if ($validade === false) {
            $this->erros[] = 'A validade deve ser um número inteiro de 1 a 365 dias.';
        }

        $itens = [];
        foreach ($d['itens'] as $indice => $item) {
            $numero = $indice + 1;
            $quantidade = self::numero($item['quantidade']);
            $valor = self::numero($item['valor_unitario']);

            if ($quantidade === null || $valor === null) {
                $this->erros[] = "Item {$numero}: informe quantidade e valor numéricos.";
                continue;
            }

            try {
                $itens[] = new ItemServico($item['descricao'], $quantidade, Dinheiro::deReais($valor));
            } catch (InvalidArgumentException $erro) {
                $this->erros[] = "Item {$numero}: {$erro->getMessage()}";
            }
        }

        if ($d['itens'] === []) {
            $this->erros[] = 'Adicione pelo menos um item ao orçamento.';
        }

        if ($this->erros !== []) {
            return null;
        }

        $orcamento = new Orcamento(
            cliente: $cliente,
            // "?->" (nullsafe): se $original for null, a expressão inteira dá null,
            // e o "??" cai na data de agora (orçamento novo).
            emitidoEm: $original?->emitidoEm() ?? new DateTimeImmutable(),
            validadeEmDias: $validade,
            observacoes: self::ouNull($d['observacoes']),
        );

        foreach ($itens as $item) {
            $orcamento->adicionarItem($item);
        }

        if ($original !== null) {
            if ($original->id() === null) {
                throw new LogicException('Só é possível editar um orçamento já salvo.');
            }

            $orcamento->definirIdentificacao($original->id(), (string) $original->numero());
            $orcamento->alterarStatus($original->status());
        }

        return $orcamento;
    }

    // ---------- auxiliares de conversão ----------

    private static function texto(array $origem, string $chave): string
    {
        $valor = $origem[$chave] ?? '';

        // Um campo pode chegar como array se alguém forjar "nome[]=x": descartamos.
        return is_string($valor) ? trim($valor) : '';
    }

    private static function ouNull(string $texto): ?string
    {
        return $texto === '' ? null : $texto;
    }

    /** Aceita "1234.56" (input type=number) e também "1.234,56" (digitado à mão). */
    private static function numero(string $texto): ?float
    {
        if (str_contains($texto, ',')) {
            $texto = str_replace(['.', ','], ['', '.'], $texto);
        }

        return is_numeric($texto) ? (float) $texto : null;
    }
}
