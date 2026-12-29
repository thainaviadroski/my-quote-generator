<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Pdf;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Gera PDF a partir de HTML usando a biblioteca Dompdf (composer require dompdf/dompdf).
 *
 * O Dompdf é um "navegador simplificado" escrito em PHP: entende HTML e
 * CSS 2.1 (tabelas, margens, cores, fontes), mas NÃO entende flexbox, grid
 * nem a maior parte do Bootstrap. Por isso o PDF usa um template próprio
 * (templates/pdf/orcamento.php), com layout feito em tabelas e CSS simples.
 */
final class DompdfGeradorPdf implements GeradorPdf
{
    public function __construct(
        private readonly string $tamanhoPapel = 'A4',
        private readonly string $orientacao = 'portrait',
    ) {
    }

    public function gerar(string $html): string
    {
        $opcoes = new Options();

        // SEGURANÇA: impede o Dompdf de baixar arquivos da internet (imagens,
        // CSS) citados no HTML. Como o HTML tem dados digitados pelo usuário,
        // isso evita que alguém faça o SERVIDOR acessar URLs arbitrárias (SSRF).
        $opcoes->setIsRemoteEnabled(false);

        // Também desligado: executar PHP embutido no HTML. Nunca precisamos disso.
        $opcoes->setIsPhpEnabled(false);

        // As fontes padrão do PDF (Helvetica, Times) não têm todos os caracteres
        // Unicode. A DejaVu Sans vem com o Dompdf e cobre acentos, "−", "·", etc.
        $opcoes->setDefaultFont('DejaVu Sans');

        $dompdf = new Dompdf($opcoes);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($this->tamanhoPapel, $this->orientacao);
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
