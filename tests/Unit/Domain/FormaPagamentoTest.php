<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;

final class FormaPagamentoTest extends TestCase
{
    #[Test]
    public function pix_tem_dez_por_cento_de_desconto(): void
    {
        $this->assertSame(10.0, FormaPagamento::Pix->percentualDesconto());
    }

    #[Test]
    public function cartao_de_credito_nao_tem_desconto_e_sim_taxa(): void
    {
        $this->assertSame(0.0, FormaPagamento::CartaoCredito->percentualDesconto());
        $this->assertSame(3.0, FormaPagamento::CartaoCredito->percentualTaxa(1));
        $this->assertSame(14.5, FormaPagamento::CartaoCredito->percentualTaxa(12));
    }

    #[Test]
    public function taxa_do_cartao_cresce_com_as_parcelas(): void
    {
        $credito = FormaPagamento::CartaoCredito;

        for ($n = 2; $n <= $credito->parcelasMaximas(); $n++) {
            $this->assertGreaterThan($credito->percentualTaxa($n - 1), $credito->percentualTaxa($n), "{$n}x");
        }
    }

    #[Test]
    public function so_o_cartao_de_credito_parcela_e_tem_taxa(): void
    {
        foreach ([FormaPagamento::Pix, FormaPagamento::Boleto, FormaPagamento::CartaoDebito] as $forma) {
            $this->assertFalse($forma->aceitaParcelamento(), $forma->name);
            $this->assertSame(0.0, $forma->percentualTaxa(), $forma->name);
        }

        $this->assertSame(12, FormaPagamento::CartaoCredito->parcelasMaximas());
        $this->assertSame([3.0, 14.5], FormaPagamento::CartaoCredito->faixaDeTaxa());
    }

    #[Test]
    public function formas_removidas_nao_existem_mais(): void
    {
        $this->assertNull(FormaPagamento::tryFrom('especie'));
        $this->assertNull(FormaPagamento::tryFrom('cartao_credito_parcelado'));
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
