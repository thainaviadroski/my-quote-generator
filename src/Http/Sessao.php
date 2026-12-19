<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

/**
 * Encapsula o uso de $_SESSION (precisa de session_start() antes, no index.php).
 *
 * CSRF (Cross-Site Request Forgery): um site malicioso pode ter um formulário
 * escondido que faz POST para o SEU sistema usando o cookie de sessão do
 * usuário (ex.: "excluir orçamento 5"). Defesa: todo formulário leva um token
 * secreto que só as nossas páginas conhecem. POST sem o token certo é recusado.
 *
 * Flash: mensagem guardada na sessão para aparecer UMA vez na próxima página
 * (ex.: "Orçamento criado!" depois do redirecionamento).
 */
final class Sessao
{
    public function csrfToken(): string
    {
        // ??= só atribui se ainda não existir. random_bytes é criptograficamente seguro.
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }

    public function csrfValido(mixed $token): bool
    {
        // hash_equals compara em tempo constante (evita "timing attacks").
        return is_string($token)
            && isset($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $token);
    }

    /** @param string $tipo cor do alerta do Bootstrap: success, danger, warning, info */
    public function flash(string $tipo, string $mensagem): void
    {
        $_SESSION['_flash'][] = [$tipo, $mensagem];
    }

    /** @return list<array{0: string, 1: string}> */
    public function consumirFlash(): array
    {
        $mensagens = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return $mensagens;
    }
}
