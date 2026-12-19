<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
use Thain\MyQuoteGenerator\Domain\ItemServico;
use Thain\MyQuoteGenerator\Domain\Orcamento;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;

final class OrcamentoTest extends TestCase
{
    /**
     * Método auxiliar ("factory") para não repetir a montagem em cada teste.
     * Recebe só o que importa para o teste; o resto tem valor padrão.
     */
    private function criarOrcamento(
        FormaPagamento $forma = FormaPagamento::CartaoCredito,
        string $emitidoEm = '2026-12-01',
    ): Orcamento {
        return new Orcamento(
            new Cliente('Cliente Teste'),
            $forma,
            new DateTimeImmutable($emitidoEm),
        );
    }

    private function item(string $descricao, float $quantidade, float $valor): ItemServico
    {
        return new ItemServico($descricao, $quantidade, Dinheiro::deReais($valor));
    }

    #[Test]
    public function novo_orcamento_comeca_como_rascunho_e_zerado(): void
    {
        $orcamento = $this->criarOrcamento();

        $this->assertSame(StatusOrcamento::Rascunho, $orcamento->status());
        $this->assertSame(0, $orcamento->total()->centavos);
    }

    #[Test]
    public function subtotal_soma_todos_os_itens(): void
    {
        $orcamento = $this->criarOrcamento();
        $orcamento->adicionarItem($this->item('Landing page', 8, 120));   // 960,00
        $orcamento->adicionarItem($this->item('Hospedagem', 1.5, 80));    // 120,00

        $this->assertSame(108000, $orcamento->subtotal()->centavos);
    }

    #[Test]
    public function aplica_desconto_da_forma_de_pagamento(): void
    {
        $orcamento = $this->criarOrcamento(FormaPagamento::Pix);
        $orcamento->adicionarItem($this->item('Serviço', 1, 1000));

        $this->assertSame(10000, $orcamento->desconto()->centavos);   // 10% de 1000
        $this->assertSame(90000, $orcamento->total()->centavos);
    }

    #[Test]
    public function trocar_forma_de_pagamento_recalcula_o_total(): void
    {
        $orcamento = $this->criarOrcamento(FormaPagamento::Pix);
        $orcamento->adicionarItem($this->item('Serviço', 1, 1000));

        $orcamento->alterarFormaPagamento(FormaPagamento::Boleto);

        $this->assertSame(95000, $orcamento->total()->centavos);
    }

    #[Test]
    public function validade_padrao_e_de_quinze_dias(): void
    {
        $orcamento = $this->criarOrcamento(emitidoEm: '2026-12-01');

        $this->assertSame('2026-12-16', $orcamento->validoAte()->format('Y-m-d'));
    }

    #[Test]
    public function esta_expirado_apenas_depois_da_validade(): void
    {
        $orcamento = $this->criarOrcamento(emitidoEm: '2026-12-01');

        $this->assertFalse($orcamento->estaExpirado(new DateTimeImmutable('2026-12-10')));
        $this->assertTrue($orcamento->estaExpirado(new DateTimeImmutable('2026-12-20')));
    }

    #[Test]
    public function ainda_e_valido_ate_o_fim_do_ultimo_dia(): void
    {
        // Emitido às 10h; o último dia (16/12) vale inteiro, inclusive à noite.
        $orcamento = $this->criarOrcamento(emitidoEm: '2026-12-01 10:00:00');

        $this->assertFalse($orcamento->estaExpirado(new DateTimeImmutable('2026-12-16 18:00:00')));
        $this->assertTrue($orcamento->estaExpirado(new DateTimeImmutable('2026-12-17 00:00:00')));
    }

    #[Test]
    public function validade_menor_que_um_dia_lanca_excecao(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Orcamento(new Cliente('Teste'), FormaPagamento::Pix, validadeEmDias: 0);
    }

    #[Test]
    public function remover_item_reindexa_a_lista(): void
    {
        $orcamento = $this->criarOrcamento();
        $orcamento->adicionarItem($this->item('A', 1, 10));
        $orcamento->adicionarItem($this->item('B', 1, 20));
        $orcamento->adicionarItem($this->item('C', 1, 30));

        $orcamento->removerItem(0);

        $this->assertSame([0, 1], array_keys($orcamento->itens()));
        $this->assertSame('B', $orcamento->itens()[0]->descricao);
    }

    #[Test]
    public function remover_item_inexistente_lanca_excecao(): void
    {
        $orcamento = $this->criarOrcamento();

        $this->expectException(OutOfBoundsException::class);

        $orcamento->removerItem(99);
    }
}
