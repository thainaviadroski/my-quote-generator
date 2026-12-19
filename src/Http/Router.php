<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

/**
 * Roteador mínimo: liga "método + caminho" a uma função.
 *
 *     $router->get('/orcamentos/{id}', $controller->exibir(...));
 *
 * "{id}" vira um trecho de expressão regular que captura só dígitos,
 * e o valor é entregue à função como argumento NOMEADO $id (já como int).
 */
final class Router
{
    /** @var list<array{metodo: string, regex: string, acao: callable}> */
    private array $rotas = [];

    public function get(string $padrao, callable $acao): void
    {
        $this->adicionar('GET', $padrao, $acao);
    }

    public function post(string $padrao, callable $acao): void
    {
        $this->adicionar('POST', $padrao, $acao);
    }

    /** Devolve null quando nenhuma rota combina (o index.php mostra o 404). */
    public function despachar(Request $request): ?Response
    {
        foreach ($this->rotas as $rota) {
            if ($rota['metodo'] !== $request->metodo) {
                continue;
            }

            if (preg_match($rota['regex'], $request->caminho, $capturas) !== 1) {
                continue;
            }

            // preg_match devolve as capturas por número E por nome; ficamos só
            // com as nomeadas (chave string) e convertemos para int.
            $parametros = array_map(
                'intval',
                array_filter($capturas, 'is_string', ARRAY_FILTER_USE_KEY),
            );

            // "..." com chaves string = argumentos nomeados: ['id' => 5] vira id: 5
            return ($rota['acao'])($request, ...$parametros);
        }

        return null;
    }

    private function adicionar(string $metodo, string $padrao, callable $acao): void
    {
        // '/orcamentos/{id}'  =>  '#^/orcamentos/(?P<id>\d+)$#'
        $regex = preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $padrao);

        $this->rotas[] = [
            'metodo' => $metodo,
            'regex' => "#^{$regex}$#",
            'acao' => $acao,
        ];
    }
}
