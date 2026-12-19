<?php

declare(strict_types=1);

namespace Thain\MyQuoteGeneretor\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGeneretor\Domain\FormaPagamento;

final class FormaPagamentoTest extends TestCase
{
    #[Test]
    public function pix_e_especie_tem_dez_por_cento_de_desconto(): void
    {
        $this->assertSame(10.0, FormaPagamento::Pix->percentualDesconto());
        $this->assertSame(10.0, FormaPagamento::Especie->percentualDesconto());
    }

    #[Test]
    public function cartao_de_credito_nao_tem_desconto(): void
    {
        $this->assertSame(0.0, FormaPagamento::CartaoCredito->percentualDesconto());
        $this->assertSame(0.0, FormaPagamento::CartaoCreditoParcelado->percentualDesconto());
    }

    /**
     * Teste de "segurança": se alguém criar um caso novo e esquecer
     * de cadastrar o rótulo ou o desconto, este teste quebra.
     */
    #[Test]
    public function todas_as_formas_tem_rotulo_e_desconto_valido(): void
    {
        foreach (FormaPagamento::cases() as $forma) {
            $this->assertNotSame('', $forma->rotulo(), "{$forma->name} sem rótulo");
            $this->assertGreaterThanOrEqual(0, $forma->percentualDesconto());
            $this->assertLessThanOrEqual(100, $forma->percentualDesconto());
        }
    }

    #[Test]
    public function pode_ser_recuperada_pelo_valor_salvo(): void
    {
        $this->assertSame(FormaPagamento::Boleto, FormaPagamento::from('boleto'));
        $this->assertNull(FormaPagamento::tryFrom('cheque'));
    }
}
