<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

use InvalidArgumentException;
use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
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
            'forma_pagamento' => FormaPagamento::Pix->value,
            'validade_em_dias' => '15',
            'observacoes' => '',
            'itens' => [['descricao' => '', 'quantidade' => '1', 'valor_unitario' => '']],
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
                'telefone' => self::texto($cliente, 'telefone'),
                'documento' => self::texto($cliente, 'documento'),
            ],
            'forma_pagamento' => self::texto($post, 'forma_pagamento'),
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
     */
    public function criarOrcamento(): ?Orcamento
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

        $forma = FormaPagamento::tryFrom($d['forma_pagamento']);
        if ($forma === null) {
            $this->erros[] = 'Selecione uma forma de pagamento válida.';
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
            formaPagamento: $forma,
            validadeEmDias: $validade,
            observacoes: self::ouNull($d['observacoes']),
        );

        foreach ($itens as $item) {
            $orcamento->adicionarItem($item);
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
