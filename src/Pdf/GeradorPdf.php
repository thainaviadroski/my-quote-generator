<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Pdf;

/**
 * Contrato: "transforma HTML em PDF". Quem usa (o controller) não sabe
 * qual biblioteca está por trás. Hoje é o Dompdf; amanhã poderia ser
 * outra (mPDF, wkhtmltopdf, um serviço externo) sem mexer no controller.
 *
 * É a mesma ideia do OrcamentoRepository: depender da INTERFACE.
 */
interface GeradorPdf
{
    /** @return string o conteúdo binário do PDF (bytes que começam com "%PDF") */
    public function gerar(string $html): string;
}
