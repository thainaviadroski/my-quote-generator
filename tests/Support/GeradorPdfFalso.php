<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Support;

use Thain\MyQuoteGenerator\Pdf\GeradorPdf;

/**
 * DUBLÊ DE TESTE do tipo "spy": não gera PDF nenhum (seria lento), mas
 * ANOTA o HTML que recebeu, para o teste conferir o que o controller enviou.
 */
final class GeradorPdfFalso implements GeradorPdf
{
    public ?string $ultimoHtml = null;

    public function gerar(string $html): string
    {
        $this->ultimoHtml = $html;

        return '%PDF-falso';
    }
}
