<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Domain;

use InvalidArgumentException;

/**
 * Enum "backed" (com valor string): cada caso tem um valor que pode ser
 * salvo no banco ou enviado por formulário, e recuperado com:
 *     FormaPagamento::from('pix');      // lança erro se não existir
 *     FormaPagamento::tryFrom('xyz');   // devolve null se não existir
 *
 * Enums podem ter métodos: a regra de desconto/taxa fica junto do dado
 * a que pertence, em vez de espalhada em vários if/else pelo código.
 *
 * O cartão de crédito é UMA forma só, à vista (1x) ou parcelado: o número
 * de parcelas não é uma forma de pagamento diferente, é um detalhe dela
 * (veja CondicaoPagamento, que junta forma + parcelas).
 */
enum FormaPagamento: string
{
    case Pix = 'pix';
    case Boleto = 'boleto';
    case CartaoDebito = 'cartao_debito';
    case CartaoCredito = 'cartao_credito';

    /**
     * Taxa do cartão de crédito por número de parcelas (% sobre o valor dos serviços).
     * Enums podem ter CONSTANTES. Valores de EXEMPLO: ajuste às taxas da sua maquininha.
     * A quantidade de entradas define o máximo de parcelas (aqui, 12x).
     */
    private const TAXAS_CARTAO_CREDITO = [
        1 => 3.0,    // à vista
        2 => 4.5,
        3 => 5.5,
        4 => 6.5,
        5 => 7.5,
        6 => 8.5,
        7 => 9.5,
        8 => 10.5,
        9 => 11.5,
        10 => 12.5,
        11 => 13.5,
        12 => 14.5,
    ];

    /** Texto amigável para exibir na tela e no PDF. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Pix => 'PIX',
            self::Boleto => 'Boleto bancário',
            self::CartaoDebito => 'Cartão de débito',
            self::CartaoCredito => 'Cartão de crédito',
        };
    }

    /**
     * Percentual de desconto concedido por forma de pagamento.
     * (Valores de exemplo: ajuste à sua realidade.)
     *
     * "match" é como um switch, mas: compara com ===, devolve um valor,
     * e lança erro se algum caso não for tratado.
     */
    public function percentualDesconto(): float
    {
        return match ($this) {
            self::Pix => 10.0,
            self::Boleto => 5.0,
            self::CartaoDebito => 3.0,
            self::CartaoCredito => 0.0,
        };
    }

    /** Percentual de TAXA (acréscimo). Só o cartão de crédito tem. */
    public function percentualTaxa(int $parcelas = 1): float
    {
        if ($this !== self::CartaoCredito) {
            return 0.0;
        }

        return self::TAXAS_CARTAO_CREDITO[$parcelas]
            ?? throw new InvalidArgumentException("Parcelamento em {$parcelas}x não disponível.");
    }

    /** 1 para quem não parcela; para o crédito, quantas parcelas a tabela tem. */
    public function parcelasMaximas(): int
    {
        return $this === self::CartaoCredito ? count(self::TAXAS_CARTAO_CREDITO) : 1;
    }

    public function aceitaParcelamento(): bool
    {
        return $this->parcelasMaximas() > 1;
    }

    /** Menor e maior taxa possíveis: usado no aviso "taxa de 3% a 14,5%". */
    public function faixaDeTaxa(): array
    {
        $taxas = array_map(fn (int $p) => $this->percentualTaxa($p), range(1, $this->parcelasMaximas()));

        return [min($taxas), max($taxas)];
    }
}
