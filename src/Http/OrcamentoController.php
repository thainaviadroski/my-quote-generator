<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

use DateTimeImmutable;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;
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
    ) {
    }

    // GET /orcamentos
    public function listar(Request $request): Response
    {
        return $this->pagina('orcamentos/lista', [
            'titulo' => 'Orçamentos',
            'orcamentos' => $this->repositorio->listar(),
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
            return $this->formulario($form, 422);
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

    private function formulario(OrcamentoFormulario $form, int $status = 200): Response
    {
        return $this->pagina('orcamentos/form', ['titulo' => 'Novo orçamento', 'form' => $form], $status);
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
