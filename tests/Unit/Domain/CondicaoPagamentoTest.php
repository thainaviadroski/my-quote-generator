<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Domain;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\CondicaoPagamento;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;

final class CondicaoPagamentoTest extends TestCase
{
    #[Test]
    public function rotulo_descreve_a_vista_e_parcelado(): void
    {
        $this->assertSame('PIX', (new CondicaoPagamento(FormaPagamento::Pix))->rotulo());
        $this->assertSame('Cartão de crédito à vista', (new CondicaoPagamento(FormaPagamento::CartaoCredito))->rotulo());
        $this->assertSame('Cartão de crédito em 6x', (new CondicaoPagamento(FormaPagamento::CartaoCredito, 6))->rotulo());
    }

    #[Test]
    public function boleto_nao_pode_ser_parcelado(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('não aceita parcelamento');

        new CondicaoPagamento(FormaPagamento::Boleto, 3);
    }

    #[Test]
    public function cartao_nao_passa_do_maximo_de_parcelas(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CondicaoPagamento(FormaPagamento::CartaoCredito, 13);
    }

    #[Test]
    public function zero_parcelas_e_invalido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CondicaoPagamento(FormaPagamento::CartaoCredito, 0);
    }

    #[Test]
    public function todas_lista_cada_forma_e_cada_parcela_do_credito(): void
    {
        $rotulos = array_map(fn (CondicaoPagamento $c) => $c->rotulo(), CondicaoPagamento::todas());

        // 3 formas sem parcelamento + 12 opções de cartão de crédito
        $this->assertCount(15, $rotulos);
        $this->assertSame('PIX', $rotulos[0]);
        $this->assertSame('Cartão de crédito à vista', $rotulos[3]);
        $this->assertSame('Cartão de crédito em 12x', $rotulos[14]);
    }

    #[Test]
    public function so_credito_tem_taxa(): void
    {
        $this->assertFalse((new CondicaoPagamento(FormaPagamento::CartaoDebito))->temTaxa());
        $this->assertTrue((new CondicaoPagamento(FormaPagamento::CartaoCredito))->temTaxa());
    }
}
