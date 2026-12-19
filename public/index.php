<?php

declare(strict_types=1);

/**
 * FRONT CONTROLLER: a ÚNICA porta de entrada da aplicação web.
 * Toda requisição (/orcamentos, /orcamentos/5...) cai aqui, e o Router
 * decide qual método do controller atende.
 *
 * Só a pasta public/ fica exposta na web. src/, config/, var/ (o banco!)
 * ficam fora do alcance do navegador: ninguém baixa seu .sqlite pela URL.
 *
 * Rodar localmente:  composer serve   ->  http://localhost:8000
 */

use Thain\MyQuoteGenerator\Http\OrcamentoController;
use Thain\MyQuoteGenerator\Http\Request;
use Thain\MyQuoteGenerator\Http\Response;
use Thain\MyQuoteGenerator\Http\Router;
use Thain\MyQuoteGenerator\Http\Sessao;
use Thain\MyQuoteGenerator\Http\View;
use Thain\MyQuoteGenerator\Infra\Database\Conexao;
use Thain\MyQuoteGenerator\Repository\PdoOrcamentoRepository;

require __DIR__ . '/../config/bootstrap.php';

// Cookie de sessão inacessível ao JavaScript (httponly) e não enviado
// por formulários de outros sites (samesite=Lax): duas defesas extras.
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

// ---------- Montagem das dependências ("composition root") ----------
// É o único lugar que conhece as classes CONCRETAS e liga tudo.

$pdo = Conexao::sqlite(__DIR__ . '/../var/orcamentos.sqlite');
Conexao::criarEstrutura($pdo);   // cria as tabelas na 1ª execução

$sessao = new Sessao();
$view = new View(__DIR__ . '/../templates', [
    'sessao' => $sessao,
    'empresa' => require __DIR__ . '/../config/empresa.php',
]);
$controller = new OrcamentoController(new PdoOrcamentoRepository($pdo), $view, $sessao);

// ---------- Rotas ----------
// $controller->listar(...) é a sintaxe "first-class callable" (PHP 8.1):
// transforma o método numa função que pode ser guardada e chamada depois.

$router = new Router();
$router->get('/', fn () => Response::redirecionar('/orcamentos'));
$router->get('/orcamentos', $controller->listar(...));
$router->get('/orcamentos/novo', $controller->novo(...));
$router->post('/orcamentos', $controller->criar(...));
$router->get('/orcamentos/{id}', $controller->exibir(...));
$router->post('/orcamentos/{id}/status', $controller->alterarStatus(...));
$router->post('/orcamentos/{id}/excluir', $controller->excluir(...));

// ---------- Atendimento da requisição ----------

$request = Request::capturar();

try {
    if ($request->metodo === 'POST' && !$sessao->csrfValido($request->input('_csrf'))) {
        $response = Response::html($view->render('erro', [
            'titulo' => 'Sessão expirada',
            'mensagem' => 'O formulário expirou. Volte, recarregue a página e tente de novo.',
        ]), 419);
    } else {
        $response = $router->despachar($request)
            ?? Response::html($view->render('erro', [
                'titulo' => 'Página não encontrada',
                'mensagem' => "Não existe nada em {$request->caminho}.",
            ]), 404);
    }
} catch (Throwable $erro) {
    // Registra o detalhe técnico no log (terminal do "composer serve")
    // e mostra ao usuário uma mensagem genérica: nunca exponha stack traces.
    error_log((string) $erro);

    $response = Response::html($view->render('erro', [
        'titulo' => 'Erro inesperado',
        'mensagem' => 'Algo deu errado ao processar sua solicitação. Tente novamente.',
    ]), 500);
}

$response->enviar();
