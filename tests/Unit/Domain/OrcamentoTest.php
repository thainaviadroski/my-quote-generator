<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use OutOfBoundsException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\CondicaoPagamento;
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
    private function criarOrcamento(string $emitidoEm = '2026-12-01'): Orcamento
    {
        return new Orcamento(
            new Cliente('Cliente Teste'),
            new DateTimeImmutable($emitidoEm),
        );
    }

    private function condicao(FormaPagamento $forma, int $parcelas = 1): CondicaoPagamento
    {
        return new CondicaoPagamento($forma, $parcelas);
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
    public function antes_da_aprovacao_o_total_e_o_valor_dos_servicos(): void
    {
        $orcamento = $this->criarOrcamento();
        $orcamento->adicionarItem($this->item('Serviço', 1, 1000));

        $this->assertNull($orcamento->condicaoPagamento());
        $this->assertSame(100000, $orcamento->total()->centavos);
    }

    #[Test]
    public function aprovar_define_status_e_aplica_desconto_da_forma_escolhida(): void
    {
        $orcamento = $this->criarOrcamento();
        $orcamento->adicionarItem($this->item('Serviço', 1, 1000));

        $orcamento->aprovar($this->condicao(FormaPagamento::Pix));

        $this->assertSame(StatusOrcamento::Aprovado, $orcamento->status());
        $this->assertSame(FormaPagamento::Pix, $orcamento->condicaoPagamento()->forma);
        $this->assertSame(90000, $orcamento->total()->centavos);   // -10%
    }

    #[Test]
    public function cartao_de_credito_acrescenta_a_taxa_das_parcelas(): void
    {
        $orcamento = $this->criarOrcamento();
        $orcamento->adicionarItem($this->item('Serviço', 1, 1000));
        $tresVezes = $this->condicao(FormaPagamento::CartaoCredito, 3);   // taxa 5,5%

        $this->assertSame(5500, $orcamento->taxaPara($tresVezes)->centavos);
        $this->assertSame(105500, $orcamento->totalPara($tresVezes)->centavos);

        // As parcelas somam EXATAMENTE o total (nenhum centavo perdido).
        $parcelas = $orcamento->parcelasPara($tresVezes);
        $this->assertCount(3, $parcelas);
        $this->assertSame(105500, array_sum(array_map(fn (Dinheiro $p) => $p->centavos, $parcelas)));
    }

    #[Test]
    public function nao_da_para_aprovar_sem_condicao_de_pagamento(): void
    {
        $this->expectException(LogicException::class);

        $this->criarOrcamento()->alterarStatus(StatusOrcamento::Aprovado);
    }

    #[Test]
    public function sair_de_aprovado_descarta_a_forma_de_pagamento(): void
    {
        $orcamento = $this->criarOrcamento();
        $orcamento->aprovar($this->condicao(FormaPagamento::Boleto));

        $orcamento->alterarStatus(StatusOrcamento::Recusado);

        $this->assertNull($orcamento->condicaoPagamento());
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

        new Orcamento(new Cliente('Teste'), validadeEmDias: 0);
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

    #[Test]
    public function so_orcamento_em_aberto_pode_ser_editado(): void
    {
        $orcamento = $this->criarOrcamento();
        $this->assertTrue($orcamento->podeSerEditado());          // Rascunho

        $orcamento->alterarStatus(StatusOrcamento::Enviado);
        $this->assertTrue($orcamento->podeSerEditado());

        $orcamento->aprovar($this->condicao(FormaPagamento::Pix));
        $this->assertFalse($orcamento->podeSerEditado());
    }

    #[Test]
    public function duplicar_copia_conteudo_mas_comeca_um_documento_novo(): void
    {
        $original = $this->criarOrcamento();
        $original->adicionarItem($this->item('Landing page', 8, 120));
        $original->definirIdentificacao(7, 'ORC-2026-0007');
        $original->aprovar($this->condicao(FormaPagamento::Pix));

        $copia = $original->duplicar(new DateTimeImmutable('2026-12-20'));

        // O que é copiado
        $this->assertSame($original->cliente(), $copia->cliente());
        $this->assertSame($original->subtotal()->centavos, $copia->subtotal()->centavos);

        // O que recomeça
        $this->assertNull($copia->id());
        $this->assertNull($copia->numero());
        $this->assertSame(StatusOrcamento::Rascunho, $copia->status());
        $this->assertNull($copia->condicaoPagamento());   // a escolha é da nova aprovação
        $this->assertSame('2026-12-20', $copia->emitidoEm()->format('Y-m-d'));
    }

    #[Test]
    public function mexer_na_copia_nao_altera_o_original(): void
    {
        $original = $this->criarOrcamento();
        $original->adicionarItem($this->item('A', 1, 100));

        $copia = $original->duplicar();
        $copia->adicionarItem($this->item('B', 1, 50));

        $this->assertCount(1, $original->itens());
        $this->assertCount(2, $copia->itens());
    }

    #[Test]
    public function calcula_o_total_para_qualquer_condicao_sem_alterar_o_orcamento(): void
    {
        $orcamento = $this->criarOrcamento();
        $orcamento->adicionarItem($this->item('Serviço', 1, 1000));

        $this->assertSame(90000, $orcamento->totalPara($this->condicao(FormaPagamento::Pix))->centavos);      // -10%
        $this->assertSame(95000, $orcamento->totalPara($this->condicao(FormaPagamento::Boleto))->centavos);   // -5%
        $this->assertSame(103000, $orcamento->totalPara($this->condicao(FormaPagamento::CartaoCredito))->centavos); // +3%
        // consultar não é escolher
        $this->assertNull($orcamento->condicaoPagamento());
    }
}
