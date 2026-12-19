<?php

declare(strict_types=1);

namespace Thain\MyQuoteGeneretor\Domain;

/**
 * Enum "backed" (com valor string): cada caso tem um valor que pode ser
 * salvo no banco ou enviado por formulário, e recuperado com:
 *     FormaPagamento::from('pix');      // lança erro se não existir
 *     FormaPagamento::tryFrom('xyz');   // devolve null se não existir
 *
 * Enums podem ter métodos: a regra de desconto fica junto do dado
 * a que pertence, em vez de espalhada em vários if/else pelo código.
 */
enum FormaPagamento: string
{
    case Pix = 'pix';
    case Especie = 'especie';
    case Boleto = 'boleto';
    case CartaoDebito = 'cartao_debito';
    case CartaoCredito = 'cartao_credito';
    case CartaoCreditoParcelado = 'cartao_credito_parcelado';

    /** Texto amigável para exibir na tela e no PDF. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Pix => 'PIX',
            self::Especie => 'Dinheiro em espécie',
            self::Boleto => 'Boleto bancário',
            self::CartaoDebito => 'Cartão de débito',
            self::CartaoCredito => 'Cartão de crédito',
            self::CartaoCreditoParcelado => 'Cartão de crédito parcelado',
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
            self::Pix, self::Especie => 10.0,
            self::Boleto => 5.0,
            self::CartaoDebito => 3.0,
            self::CartaoCredito => 0.0,
            self::CartaoCreditoParcelado => 0.0,
        };
    }
}
