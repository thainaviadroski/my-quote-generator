<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
use Thain\MyQuoteGenerator\Http\OrcamentoFormulario;

final class OrcamentoFormularioTest extends TestCase
{
    /** Simula um $_POST válido; cada teste muda só o que interessa. */
    private function post(array $alteracoes = []): array
    {
        return array_replace_recursive([
            'cliente' => ['nome' => 'Maria Souza', 'email' => '', 'telefone' => '', 'documento' => ''],
            'forma_pagamento' => 'pix',
            'validade_em_dias' => '15',
            'observacoes' => '',
            'itens' => [
                ['descricao' => 'Landing page', 'quantidade' => '8', 'valor_unitario' => '120.00'],
            ],
        ], $alteracoes);
    }

    #[Test]
    public function cria_orcamento_a_partir_de_dados_validos(): void
    {
        $orcamento = OrcamentoFormulario::deRequisicao($this->post())->criarOrcamento();

        $this->assertNotNull($orcamento);
        $this->assertSame(FormaPagamento::Pix, $orcamento->formaPagamento());
        $this->assertSame(96000, $orcamento->subtotal()->centavos);
    }

    #[Test]
    public function campos_opcionais_vazios_viram_null(): void
    {
        $orcamento = OrcamentoFormulario::deRequisicao($this->post())->criarOrcamento();

        $this->assertNull($orcamento->cliente()->email);   // '' não é e-mail inválido: é "não informado"
        $this->assertNull($orcamento->observacoes());
    }

    #[Test]
    public function aceita_valor_no_formato_brasileiro(): void
    {
        $post = $this->post(['itens' => [['descricao' => 'X', 'quantidade' => '1,5', 'valor_unitario' => '1.234,56']]]);

        $orcamento = OrcamentoFormulario::deRequisicao($post)->criarOrcamento();

        $this->assertSame(1.5, $orcamento->itens()[0]->quantidade);
        $this->assertSame(123456, $orcamento->itens()[0]->valorUnitario->centavos);
    }

    #[Test]
    public function ignora_linhas_de_item_em_branco(): void
    {
        $post = $this->post();
        $post['itens'][] = ['descricao' => '', 'quantidade' => '', 'valor_unitario' => ''];

        $orcamento = OrcamentoFormulario::deRequisicao($post)->criarOrcamento();

        $this->assertCount(1, $orcamento->itens());
    }

    #[Test]
    public function coleta_todos_os_erros_de_uma_vez(): void
    {
        $post = $this->post([
            'cliente' => ['nome' => '  ', 'email' => 'invalido'],
            'forma_pagamento' => 'cheque',
            'validade_em_dias' => '0',
            'itens' => [['descricao' => 'X', 'quantidade' => 'abc', 'valor_unitario' => '10']],
        ]);
        $form = OrcamentoFormulario::deRequisicao($post);

        $this->assertNull($form->criarOrcamento());
        // nome (o Cliente para no 1º erro), forma, validade, item = 4 mensagens
        $this->assertCount(4, $form->erros());
    }

    #[Test]
    public function exige_pelo_menos_um_item(): void
    {
        $post = $this->post();
        $post['itens'] = [];
        $form = OrcamentoFormulario::deRequisicao($post);

        $this->assertNull($form->criarOrcamento());
        $this->assertContains('Adicione pelo menos um item ao orçamento.', $form->erros());
    }

    #[Test]
    public function guarda_os_dados_digitados_para_reexibir(): void
    {
        $post = $this->post(['cliente' => ['nome' => '  Maria  ']]);

        $form = OrcamentoFormulario::deRequisicao($post);

        $this->assertSame('Maria', $form->dados()['cliente']['nome']);  // já "aparado"
    }

    #[Test]
    public function campo_forjado_como_array_e_tratado_como_vazio(): void
    {
        // Alguém editou o HTML e enviou cliente[nome][]=x
        $form = OrcamentoFormulario::deRequisicao($this->post(['cliente' => ['nome' => ['x']]]));

        $this->assertNull($form->criarOrcamento());
        $this->assertContains('O nome do cliente é obrigatório.', $form->erros());
    }
}
