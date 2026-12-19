<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

/**
 * Representa a requisição HTTP que chegou.
 *
 * Por que não usar $_SERVER / $_POST direto no controller?
 * Porque superglobais são "estado global": difíceis de testar e de rastrear.
 * Lemos tudo UMA vez aqui (no index.php) e passamos o objeto adiante.
 */
final readonly class Request
{
    public function __construct(
        public string $metodo,
        public string $caminho,
        public array $post = [],
        public array $query = [],
    ) {
    }

    public static function capturar(): self
    {
        // parse_url separa "/orcamentos?pagina=2" em caminho e query string.
        $caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        return new self(
            metodo: strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            caminho: rtrim($caminho, '/') ?: '/',   // "/orcamentos/" == "/orcamentos"
            post: $_POST,
            query: $_GET,
        );
    }

    public function input(string $chave, mixed $padrao = null): mixed
    {
        return $this->post[$chave] ?? $padrao;
    }
}
