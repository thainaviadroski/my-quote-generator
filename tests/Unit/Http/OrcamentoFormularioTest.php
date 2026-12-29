<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use DateTimeImmutable;
use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\ItemServico;
use Thain\MyQuoteGenerator\Domain\Orcamento;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;
use Thain\MyQuoteGenerator\Http\OrcamentoFormulario;

final class OrcamentoFormularioTest extends TestCase
{
    /** Simula um $_POST válido; cada teste muda só o que interessa. */
    private function post(array $alteracoes = []): array
    {
        return array_replace_recursive([
            'cliente' => ['nome' => 'Maria Souza', 'email' => '', 'telefone' => '', 'documento' => ''],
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
        $this->assertNull($orcamento->condicaoPagamento());   // escolhida só na aprovação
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
            'validade_em_dias' => '0',
            'itens' => [['descricao' => 'X', 'quantidade' => 'abc', 'valor_unitario' => '10']],
        ]);
        $form = OrcamentoFormulario::deRequisicao($post);

        $this->assertNull($form->criarOrcamento());
        // nome (o Cliente para no 1º erro), validade, item = 3 mensagens
        $this->assertCount(3, $form->erros());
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

    private function orcamentoSalvo(): Orcamento
    {
        $orcamento = new Orcamento(
            new Cliente('Maria Souza', 'maria@exemplo.com'),
            new DateTimeImmutable('2026-12-01 10:00:00'),
            validadeEmDias: 30,
        );
        $orcamento->adicionarItem(new ItemServico('Consultoria', 1.5, Dinheiro::deReais(1234.56)));
        $orcamento->definirIdentificacao(5, 'ORC-2026-0005');
        $orcamento->alterarStatus(StatusOrcamento::Enviado);

        return $orcamento;
    }

    #[Test]
    public function preenche_o_formulario_a_partir_de_um_orcamento(): void
    {
        $dados = OrcamentoFormulario::deOrcamento($this->orcamentoSalvo())->dados();

        $this->assertSame('Maria Souza', $dados['cliente']['nome']);
        $this->assertSame('', $dados['cliente']['telefone']);    // null vira ''
        $this->assertSame('30', $dados['validade_em_dias']);
        $this->assertSame('1.5', $dados['itens'][0]['quantidade']);
        $this->assertSame('1234.56', $dados['itens'][0]['valor_unitario']);
    }

    #[Test]
    public function ida_e_volta_pelo_formulario_nao_perde_nada(): void
    {
        $original = $this->orcamentoSalvo();

        // objeto -> formulário -> objeto: os valores precisam bater
        $editado = OrcamentoFormulario::deOrcamento($original)->criarOrcamento($original);

        $this->assertSame($original->total()->centavos, $editado->total()->centavos);
        $this->assertSame($original->validadeEmDias(), $editado->validadeEmDias());
    }

    #[Test]
    public function edicao_mantem_identificacao_status_e_data_do_original(): void
    {
        $original = $this->orcamentoSalvo();
        $post = $this->post(['cliente' => ['nome' => 'Maria S. Oliveira']]);

        $editado = OrcamentoFormulario::deRequisicao($post)->criarOrcamento($original);

        $this->assertSame('Maria S. Oliveira', $editado->cliente()->nome);  // mudou
        $this->assertSame(5, $editado->id());                                // manteve
        $this->assertSame('ORC-2026-0005', $editado->numero());
        $this->assertSame(StatusOrcamento::Enviado, $editado->status());
        $this->assertEquals($original->emitidoEm(), $editado->emitidoEm());
    }

    #[Test]
    public function servidor_aplica_mascara_mesmo_sem_javascript(): void
    {
        $post = $this->post(['cliente' => ['documento' => '12345678901', 'telefone' => '11999998888']]);

        $cliente = OrcamentoFormulario::deRequisicao($post)->criarOrcamento()->cliente();

        $this->assertSame('123.456.789-01', $cliente->documento);
        $this->assertSame('(11) 99999-8888', $cliente->telefone);
    }
}
