<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

use DateTimeImmutable;
use InvalidArgumentException;
use Thain\MyQuoteGenerator\Domain\CondicaoPagamento;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
use Thain\MyQuoteGenerator\Domain\Orcamento;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;
use Thain\MyQuoteGenerator\Pdf\GeradorPdf;
use Thain\MyQuoteGenerator\Repository\OrcamentoRepository;

/**
 * Controller: recebe a Request, conversa com o domínio/repositório e
 * devolve uma Response. Ele COORDENA; não tem regra de negócio
 * (cálculo fica no Orcamento) nem SQL (fica no repositório) nem HTML
 * (fica nos templates).
 */
final class OrcamentoController
{
    public function __construct(
        private readonly OrcamentoRepository $repositorio,  // a INTERFACE, não a classe PDO
        private readonly View $view,
        private readonly Sessao $sessao,
        private readonly GeradorPdf $geradorPdf,             // idem: interface, não o Dompdf
    ) {
    }

    // GET /orcamentos?busca=...&status=...
    public function listar(Request $request): Response
    {
        $busca = trim((string) ($request->query['busca'] ?? ''));
        // tryFrom: status inválido ou ausente na URL vira null ("todos").
        $status = StatusOrcamento::tryFrom((string) ($request->query['status'] ?? ''));

        return $this->pagina('orcamentos/lista', [
            'titulo' => 'Orçamentos',
            'orcamentos' => $this->repositorio->listar($busca, $status),
            'busca' => $busca,
            'statusFiltro' => $status,
            'hoje' => new DateTimeImmutable(),
        ]);
    }

    // GET /orcamentos/novo
    public function novo(Request $request): Response
    {
        return $this->formulario(OrcamentoFormulario::vazio());
    }

    // POST /orcamentos
    public function criar(Request $request): Response
    {
        $form = OrcamentoFormulario::deRequisicao($request->post);
        $orcamento = $form->criarOrcamento();

        if ($orcamento === null) {
            // 422 Unprocessable Content: "entendi o pedido, mas os dados são inválidos".
            return $this->formulario($form, status: 422);
        }

        $this->repositorio->salvar($orcamento);
        $this->sessao->flash('success', "Orçamento {$orcamento->numero()} criado com sucesso.");

        return Response::redirecionar("/orcamentos/{$orcamento->id()}");
    }

    // GET /orcamentos/{id}
    public function exibir(Request $request, int $id): Response
    {
        $orcamento = $this->repositorio->buscarPorId($id);

        if ($orcamento === null) {
            return $this->naoEncontrado();
        }

        return $this->pagina('orcamentos/exibir', [
            'titulo' => "Orçamento {$orcamento->numero()}",
            'orcamento' => $orcamento,
            'hoje' => new DateTimeImmutable(),
        ]);
    }

    // GET /orcamentos/{id}/editar
    public function editar(Request $request, int $id): Response
    {
        $orcamento = $this->repositorio->buscarPorId($id);

        if ($orcamento === null) {
            return $this->naoEncontrado();
        }

        if (!$orcamento->podeSerEditado()) {
            return $this->edicaoBloqueada($orcamento);
        }

        return $this->formulario(OrcamentoFormulario::deOrcamento($orcamento), $orcamento);
    }

    // POST /orcamentos/{id}
    public function atualizar(Request $request, int $id): Response
    {
        $original = $this->repositorio->buscarPorId($id);

        if ($original === null) {
            return $this->naoEncontrado();
        }

        // A mesma verificação do editar(): nunca confie que o usuário só chega
        // aqui pelo botão. Um POST pode ser enviado direto, sem passar pela tela.
        if (!$original->podeSerEditado()) {
            return $this->edicaoBloqueada($original);
        }

        $form = OrcamentoFormulario::deRequisicao($request->post);
        $orcamento = $form->criarOrcamento($original);

        if ($orcamento === null) {
            return $this->formulario($form, $original, 422);
        }

        $this->repositorio->salvar($orcamento);
        $this->sessao->flash('success', "Orçamento {$orcamento->numero()} atualizado.");

        return Response::redirecionar("/orcamentos/{$id}");
    }

    // POST /orcamentos/{id}/duplicar
    public function duplicar(Request $request, int $id): Response
    {
        $original = $this->repositorio->buscarPorId($id);

        if ($original === null) {
            return $this->naoEncontrado();
        }

        $copia = $original->duplicar();
        $this->repositorio->salvar($copia);
        $this->sessao->flash('success', "Orçamento {$copia->numero()} criado a partir de {$original->numero()}.");

        return Response::redirecionar("/orcamentos/{$copia->id()}");
    }

    // GET /orcamentos/{id}/pdf          -> abre no navegador
    // GET /orcamentos/{id}/pdf?baixar=1 -> força o download
    public function pdf(Request $request, int $id): Response
    {
        $orcamento = $this->repositorio->buscarPorId($id);

        if ($orcamento === null) {
            return $this->naoEncontrado();
        }

        // layout: null -> só o template do PDF, sem menu/Bootstrap do site.
        $html = $this->view->render('pdf/orcamento', ['orcamento' => $orcamento], layout: null);

        return Response::pdf(
            $this->geradorPdf->gerar($html),
            "{$orcamento->numero()}.pdf",
            baixar: isset($request->query['baixar']),
        );
    }

    // POST /orcamentos/{id}/aprovar  (campos: forma_pagamento, parcelas)
    public function aprovar(Request $request, int $id): Response
    {
        $orcamento = $this->repositorio->buscarPorId($id);

        if ($orcamento === null) {
            return $this->naoEncontrado();
        }

        if (!$orcamento->podeSerEditado()) {
            $this->sessao->flash('warning', "Orçamento com status \"{$orcamento->status()->rotulo()}\" não pode ser aprovado.");

            return Response::redirecionar("/orcamentos/{$id}");
        }

        $forma = FormaPagamento::tryFrom((string) $request->input('forma_pagamento', ''));

        if ($forma === null) {
            $this->sessao->flash('danger', 'Selecione a forma de pagamento escolhida pelo cliente.');

            return Response::redirecionar("/orcamentos/{$id}");
        }

        // Quem não parcela é sempre 1x, mesmo que o navegador mande outra coisa.
        $parcelas = $forma->aceitaParcelamento()
            ? filter_var($request->input('parcelas', '1'), FILTER_VALIDATE_INT, ['options' => ['default' => 0]])
            : 1;

        try {
            $condicao = new CondicaoPagamento($forma, $parcelas);   // valida o nº de parcelas
        } catch (InvalidArgumentException $erro) {
            $this->sessao->flash('danger', $erro->getMessage());

            return Response::redirecionar("/orcamentos/{$id}");
        }

        $orcamento->aprovar($condicao);
        $this->repositorio->salvar($orcamento);
        $this->sessao->flash(
            'success',
            "Orçamento {$orcamento->numero()} aprovado: {$condicao->rotulo()}, total {$orcamento->total()->formatar()}.",
        );

        return Response::redirecionar("/orcamentos/{$id}");
    }

    // POST /orcamentos/{id}/status
    public function alterarStatus(Request $request, int $id): Response
    {
        $orcamento = $this->repositorio->buscarPorId($id);

        if ($orcamento === null) {
            return $this->naoEncontrado();
        }

        $status = StatusOrcamento::tryFrom((string) $request->input('status', ''));

        if ($status === null) {
            $this->sessao->flash('danger', 'Status inválido.');
        } elseif ($status === StatusOrcamento::Aprovado) {
            // Aprovar exige a forma de pagamento: é outra ação (aprovar()).
            $this->sessao->flash('danger', 'Para aprovar, use o botão "Aprovar" e informe a forma de pagamento.');
        } else {
            $orcamento->alterarStatus($status);
            $this->repositorio->salvar($orcamento);
            $this->sessao->flash('success', "Status alterado para \"{$status->rotulo()}\".");
        }

        return Response::redirecionar("/orcamentos/{$id}");
    }

    // POST /orcamentos/{id}/excluir
    public function excluir(Request $request, int $id): Response
    {
        $orcamento = $this->repositorio->buscarPorId($id);

        if ($orcamento === null) {
            return $this->naoEncontrado();
        }

        $this->repositorio->excluir($id);
        $this->sessao->flash('success', "Orçamento {$orcamento->numero()} excluído.");

        return Response::redirecionar('/orcamentos');
    }

    // ---------- auxiliares ----------

    /** O mesmo template serve para criar ($original null) e editar. */
    private function formulario(OrcamentoFormulario $form, ?Orcamento $original = null, int $status = 200): Response
    {
        return $this->pagina('orcamentos/form', [
            'titulo' => $original === null ? 'Novo orçamento' : "Editar {$original->numero()}",
            'acao' => $original === null ? '/orcamentos' : "/orcamentos/{$original->id()}",
            'cancelar' => $original === null ? '/orcamentos' : "/orcamentos/{$original->id()}",
            'form' => $form,
        ], $status);
    }

    private function edicaoBloqueada(Orcamento $orcamento): Response
    {
        $this->sessao->flash(
            'warning',
            "Orçamentos com status \"{$orcamento->status()->rotulo()}\" não podem ser editados. Use \"Duplicar\" para criar um novo a partir dele.",
        );

        return Response::redirecionar("/orcamentos/{$orcamento->id()}");
    }

    private function naoEncontrado(): Response
    {
        return $this->pagina('erro', [
            'titulo' => 'Não encontrado',
            'mensagem' => 'O orçamento solicitado não existe ou foi excluído.',
        ], 404);
    }

    private function pagina(string $template, array $dados, int $status = 200): Response
    {
        return Response::html($this->view->render($template, $dados), $status);
    }
}
