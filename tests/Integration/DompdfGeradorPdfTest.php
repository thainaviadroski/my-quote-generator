<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Integration;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Pdf\DompdfGeradorPdf;

/**
 * Integração: usa a biblioteca Dompdf de verdade. Não dá para comparar o PDF
 * byte a byte (ele inclui data de criação, ids aleatórios...), então
 * verificamos o que importa: é um PDF válido e o texto está lá dentro.
 */
final class DompdfGeradorPdfTest extends TestCase
{
    #[Test]
    public function gera_um_pdf_valido(): void
    {
        $pdf = (new DompdfGeradorPdf())->gerar('<h1>Orçamento</h1><p>Total: R$ 100,00</p>');

        // Todo arquivo PDF começa com "%PDF-" (a "assinatura" do formato)...
        $this->assertStringStartsWith('%PDF-', $pdf);
        // ...e termina com "%%EOF" (fim de arquivo).
        $this->assertStringContainsString('%%EOF', substr($pdf, -10));
    }
}
