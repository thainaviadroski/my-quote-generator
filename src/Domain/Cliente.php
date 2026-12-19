<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Domain;

use InvalidArgumentException;

/**
 * "Constructor property promotion" (PHP 8.0+): declarar a visibilidade
 * no parâmetro do construtor já cria e preenche a propriedade.
 * Sem isso, seria preciso declarar cada propriedade e fazer
 * $this->nome = $nome; manualmente.
 *
 * Validar no construtor garante que NUNCA existirá um Cliente inválido.
 */
final readonly class Cliente
{
    public function __construct(
        public string $nome,
        public ?string $email = null,     // "?" = pode ser null
        public ?string $telefone = null,
        public ?string $documento = null, // CPF ou CNPJ
    ) {
        if (trim($nome) === '') {
            throw new InvalidArgumentException('O nome do cliente é obrigatório.');
        }

        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("E-mail inválido: {$email}");
        }
    }
}
