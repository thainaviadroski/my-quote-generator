<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Http\Response;

final class ResponseTest extends TestCase
{
    #[Test]
    public function redirecionar_usa_303_e_location(): void
    {
        $response = Response::redirecionar('/orcamentos/1');

        $this->assertSame(303, $response->status);
        $this->assertSame('/orcamentos/1', $response->cabecalhos['Location']);
    }

    #[Test]
    public function pdf_abre_no_navegador_por_padrao(): void
    {
        $response = Response::pdf('%PDF-falso', 'ORC-2026-0001.pdf');

        $this->assertSame('application/pdf', $response->cabecalhos['Content-Type']);
        $this->assertSame('inline; filename="ORC-2026-0001.pdf"', $response->cabecalhos['Content-Disposition']);
        $this->assertSame('10', $response->cabecalhos['Content-Length']);
    }

    #[Test]
    public function pdf_pode_forcar_o_download(): void
    {
        $response = Response::pdf('x', 'a.pdf', baixar: true);

        $this->assertStringStartsWith('attachment;', $response->cabecalhos['Content-Disposition']);
    }

    #[Test]
    public function nome_do_arquivo_nao_quebra_o_cabecalho(): void
    {
        // Aspas e quebra de linha poderiam "injetar" um cabeçalho HTTP novo.
        $response = Response::pdf('x', "a\"b\r\nSet-Cookie: x.pdf");

        $this->assertSame('inline; filename="a_b__Set-Cookie__x.pdf"', $response->cabecalhos['Content-Disposition']);
    }
}
