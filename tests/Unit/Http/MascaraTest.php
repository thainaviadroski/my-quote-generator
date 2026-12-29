<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Http\Mascara;

final class MascaraTest extends TestCase
{
    public static function documentos(): array
    {
        return [
            'cpf só dígitos' => ['12345678901', '123.456.789-01'],
            'cpf já formatado' => ['123.456.789-01', '123.456.789-01'],
            'cpf com espaços' => ['123 456 789 01', '123.456.789-01'],
            'cnpj só dígitos' => ['12345678000190', '12.345.678/0001-90'],
            'cnpj já formatado' => ['12.345.678/0001-90', '12.345.678/0001-90'],
            'quantidade inválida fica como veio' => ['12345', '12345'],
            'vazio' => ['', ''],
        ];
    }

    #[Test]
    #[DataProvider('documentos')]
    public function formata_cpf_e_cnpj(string $entrada, string $esperado): void
    {
        $this->assertSame($esperado, Mascara::documento($entrada));
    }

    public static function telefones(): array
    {
        return [
            'fixo' => ['1133334444', '(11) 3333-4444'],
            'celular' => ['11999998888', '(11) 99999-8888'],
            'celular formatado de outro jeito' => ['11 99999-8888', '(11) 99999-8888'],
            'sem DDD fica como veio' => ['99998888', '99998888'],
        ];
    }

    #[Test]
    #[DataProvider('telefones')]
    public function formata_telefone_fixo_e_celular(string $entrada, string $esperado): void
    {
        $this->assertSame($esperado, Mascara::telefone($entrada));
    }

    #[Test]
    public function padrao_incompleto_nao_deixa_separador_no_fim(): void
    {
        // Igual ao comportamento do JavaScript enquanto o usuário digita.
        $this->assertSame('(11', Mascara::aplicar('11', Mascara::CELULAR));
        $this->assertSame('123.4', Mascara::aplicar('1234', Mascara::CPF));
    }
}
