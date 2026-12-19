<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Domain;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\Cliente;

final class ClienteTest extends TestCase
{
    #[Test]
    public function cria_cliente_apenas_com_nome(): void
    {
        $cliente = new Cliente('Exemplo de Cliente');

        $this->assertSame('Exemplo de Cliente', $cliente->nome);
        $this->assertNull($cliente->email);
    }

    #[Test]
    #[DataProvider('nomesInvalidos')]
    public function nome_vazio_lanca_excecao(string $nome): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Cliente($nome);
    }

    public static function nomesInvalidos(): array
    {
        return [
            'string vazia' => [''],
            'apenas espacos' => ['   '],
        ];
    }

    #[Test]
    #[DataProvider('emailsInvalidos')]
    public function email_invalido_lanca_excecao(string $email): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Cliente('Ana Thais', $email);
    }

    public static function emailsInvalidos(): array
    {
        return [
            'sem arroba' => ['aline_borges#exemplo.com'],
            'sem dominio' => ['ana.thais@exemplo'],
            'com espaco' => ['ana thais@exemplo.com'],
        ];
    }
}
