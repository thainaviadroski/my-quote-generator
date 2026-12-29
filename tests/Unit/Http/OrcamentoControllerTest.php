<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\CondicaoPagamento;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
use Thain\MyQuoteGenerator\Domain\ItemServico;
use Thain\MyQuoteGenerator\Domain\Orcamento;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;
use Thain\MyQuoteGenerator\Http\OrcamentoController;
use Thain\MyQuoteGenerator\Http\Request;
use Thain\MyQuoteGenerator\Http\Sessao;
use Thain\MyQuoteGenerator\Http\View;
use Thain\MyQuoteGenerator\Tests\Support\GeradorPdfFalso;
use Thain\MyQuoteGenerator\Tests\Support\RepositorioEmMemoria;

/**
 * Testa o controller de ponta a ponta, MENOS o banco e o Dompdf, que
 * são trocados por dublês (ver tests/Support). Os templates são os reais:
 * assim o teste também pega erro de digitação dentro deles.
 */
final class OrcamentoControllerTest extends TestCase
{
    private RepositorioEmMemoria $repositorio;
    private GeradorPdfFalso $pdf;
    private Sessao $sessao;
    private OrcamentoController $controller;

    protected function setUp(): void
    {
        $_SESSION = [];

        $this->repositorio = new RepositorioEmMemoria();
        $this->pdf = new GeradorPdfFalso();
        $this->sessao = new Sessao();

        $view = new View(__DIR__ . '/../../../templates', [
            'sessao' => $this->sessao,
            'empresa' => require __DIR__ . '/../../../config/empresa.php',
        ]);

        $this->controller = new OrcamentoController($this->repositorio, $view, $this->sessao, $this->pdf);
    }

    private function orcamentoSalvo(StatusOrcamento $status = StatusOrcamento::Rascunho): Orcamento
    {
        $orcamento = new Orcamento(new Cliente('Maria Souza'));
        $orcamento->adicionarItem(new ItemServico('Landing page', 8, Dinheiro::deReais(120)));   // R$ 960,00

        if ($status === StatusOrcamento::Aprovado) {
            $orcamento->aprovar(new CondicaoPagamento(FormaPagamento::Pix));
        } else {
            $orcamento->alterarStatus($status);
        }
        $this->repositorio->salvar($orcamento);

        return $orcamento;
    }

    private function postValido(string $nome = 'Maria Souza'): array
    {
        return [
            'cliente' => ['nome' => $nome],
            'validade_em_dias' => '15',
            'itens' => [['descricao' => 'Landing page', 'quantidade' => '8', 'valor_unitario' => '120']],
        ];
    }

    #[Test]
    public function criar_salva_e_redireciona_para_o_orcamento(): void
    {
        $response = $this->controller->criar(new Request('POST', '/orcamentos', $this->postValido()));

        $this->assertSame(303, $response->status);
        $this->assertSame('/orcamentos/1', $response->cabecalhos['Location']);
        $this->assertNotNull($this->repositorio->buscarPorId(1));
    }

    #[Test]
    public function criar_com_dados_invalidos_reexibe_o_formulario_com_422(): void
    {
        $response = $this->controller->criar(new Request('POST', '/orcamentos', $this->postValido(nome: '')));

        $this->assertSame(422, $response->status);
        $this->assertStringContainsString('O nome do cliente é obrigatório.', $response->corpo);
        $this->assertSame([], $this->repositorio->listar());
    }

    #[Test]
    public function atualizar_altera_o_mesmo_orcamento(): void
    {
        $orcamento = $this->orcamentoSalvo();

        $this->controller->atualizar(
            new Request('POST', '/orcamentos/1', $this->postValido(nome: 'Maria Oliveira')),
            $orcamento->id(),
        );

        $this->assertCount(1, $this->repositorio->listar());   // não criou outro
        $this->assertSame('Maria Oliveira', $this->repositorio->buscarPorId(1)->cliente()->nome);
    }

    #[Test]
    public function orcamento_aprovado_nao_pode_ser_atualizado(): void
    {
        $orcamento = $this->orcamentoSalvo(StatusOrcamento::Aprovado);

        $response = $this->controller->atualizar(
            new Request('POST', '/orcamentos/1', $this->postValido(nome: 'Outro Nome')),
            $orcamento->id(),
        );

        $this->assertSame(303, $response->status);
        $this->assertSame('Maria Souza', $this->repositorio->buscarPorId(1)->cliente()->nome);  // intacto
        $this->assertSame('warning', $this->sessao->consumirFlash()[0][0]);
    }

    #[Test]
    public function duplicar_cria_um_novo_orcamento_em_rascunho(): void
    {
        $original = $this->orcamentoSalvo(StatusOrcamento::Aprovado);

        $response = $this->controller->duplicar(new Request('POST', '/orcamentos/1/duplicar'), $original->id());

        $this->assertSame('/orcamentos/2', $response->cabecalhos['Location']);
        $this->assertSame(StatusOrcamento::Rascunho, $this->repositorio->buscarPorId(2)->status());
    }

    #[Test]
    public function pdf_renderiza_o_template_do_orcamento(): void
    {
        $orcamento = $this->orcamentoSalvo();

        $response = $this->controller->pdf(new Request('GET', '/orcamentos/1/pdf'), $orcamento->id());

        $this->assertSame('application/pdf', $response->cabecalhos['Content-Type']);
        $this->assertSame('%PDF-falso', $response->corpo);
        $this->assertStringContainsString('Maria Souza', $this->pdf->ultimoHtml);
        $this->assertStringContainsString('R$ 864,00', $this->pdf->ultimoHtml);   // opção PIX: 960 - 10%
        $this->assertStringNotContainsString('navbar', $this->pdf->ultimoHtml);   // sem o layout do site
    }

    #[Test]
    public function id_inexistente_responde_404(): void
    {
        foreach (['exibir', 'editar', 'pdf'] as $acao) {
            $response = $this->controller->$acao(new Request('GET', '/x'), 999);

            $this->assertSame(404, $response->status, "ação {$acao}");
        }
    }

    #[Test]
    public function listar_aplica_os_filtros_da_url(): void
    {
        $this->orcamentoSalvo();
        $joao = new Orcamento(new Cliente('João Lima'));
        $this->repositorio->salvar($joao);

        $response = $this->controller->listar(new Request('GET', '/orcamentos', query: ['busca' => 'joão']));

        $this->assertStringContainsString('João Lima', $response->corpo);
        $this->assertStringNotContainsString('Maria Souza', $response->corpo);
    }

    private function aprovar(int $id, array $campos): void
    {
        $this->controller->aprovar(new Request('POST', "/orcamentos/{$id}/aprovar", $campos), $id);
    }

    #[Test]
    public function em_aberto_pagina_e_pdf_mostram_as_formas_e_o_intervalo_da_taxa(): void
    {
        $orcamento = $this->orcamentoSalvo();   // R$ 960,00

        $pagina = $this->controller->exibir(new Request('GET', '/orcamentos/1'), $orcamento->id())->corpo;
        $this->controller->pdf(new Request('GET', '/orcamentos/1/pdf'), $orcamento->id());

        // Na página, olha só o DOCUMENTO: a janela de aprovação (que vem depois) mostra,
        // de propósito, o seletor de parcelas.
        $documento = strstr($pagina, 'id="modal-aprovar"', before_needle: true);
        $this->assertNotFalse($documento);
        $this->assertStringContainsString('12x de', strstr($pagina, 'id="modal-aprovar"'));

        foreach (['página' => $documento, 'pdf' => $this->pdf->ultimoHtml] as $onde => $html) {
            foreach (FormaPagamento::cases() as $forma) {
                $this->assertStringContainsString($forma->rotulo(), $html, $onde);
            }
            $this->assertStringContainsString('R$ 864,00', $html, $onde);            // PIX: -10%
            $this->assertStringContainsString('R$ 912,00', $html, $onde);            // boleto: -5%
            $this->assertStringContainsString('3% a 14,5%', $html, $onde);           // intervalo da taxa
            $this->assertStringContainsString('possui <strong>taxa</strong>', $html, $onde);   // o destaque
            $this->assertStringNotContainsString('12x de', $html, $onde);            // sem tabela de parcelas
            $this->assertStringNotContainsString('Espécie', $html, $onde);
        }
    }

    #[Test]
    public function aprovar_registra_cartao_de_credito_com_parcelas(): void
    {
        $orcamento = $this->orcamentoSalvo();

        $this->aprovar($orcamento->id(), ['forma_pagamento' => 'cartao_credito', 'parcelas' => '3']);

        $salvo = $this->repositorio->buscarPorId(1);
        $this->assertSame(StatusOrcamento::Aprovado, $salvo->status());
        $this->assertEquals(new CondicaoPagamento(FormaPagamento::CartaoCredito, 3), $salvo->condicaoPagamento());
        $this->assertSame(101280, $salvo->total()->centavos);   // 960 + 5,5%

        $pagina = $this->controller->exibir(new Request('GET', '/orcamentos/1'), 1)->corpo;
        $this->assertStringContainsString('3x de R$ 337,60', $pagina);
        $this->assertStringContainsString('possui taxa de', $pagina);
    }

    #[Test]
    public function forma_sem_parcelamento_ignora_parcelas_enviadas(): void
    {
        $orcamento = $this->orcamentoSalvo();

        $this->aprovar($orcamento->id(), ['forma_pagamento' => 'boleto', 'parcelas' => '5']);

        $this->assertSame(1, $this->repositorio->buscarPorId(1)->condicaoPagamento()->parcelas);
    }

    #[Test]
    public function aprovar_com_dados_invalidos_nao_aprova(): void
    {
        $orcamento = $this->orcamentoSalvo();

        foreach ([['forma_pagamento' => 'especie'], ['forma_pagamento' => 'cartao_credito', 'parcelas' => '13']] as $campos) {
            $this->aprovar($orcamento->id(), $campos);

            $this->assertSame(StatusOrcamento::Rascunho, $this->repositorio->buscarPorId(1)->status());
            $this->assertSame('danger', $this->sessao->consumirFlash()[0][0]);
        }
    }

    #[Test]
    public function alterar_status_nao_aprova_sem_forma_de_pagamento(): void
    {
        $orcamento = $this->orcamentoSalvo();

        $this->controller->alterarStatus(
            new Request('POST', '/orcamentos/1/status', ['status' => 'aprovado']),
            $orcamento->id(),
        );

        $this->assertSame(StatusOrcamento::Rascunho, $this->repositorio->buscarPorId(1)->status());
    }
}
