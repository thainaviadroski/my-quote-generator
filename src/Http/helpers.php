<?php

declare(strict_types=1);

/**
 * Funções auxiliares GLOBAIS para os templates.
 * São carregadas pelo Composer em toda requisição (seção "files" do composer.json).
 */

use Thain\MyQuoteGenerator\Domain\StatusOrcamento;

/**
 * Escapa texto para exibir em HTML. USE SEMPRE que imprimir dado do usuário.
 *
 * Sem isso, um cliente chamado <script>alert('hack')</script> executaria
 * JavaScript na página de quem abrir o orçamento (ataque XSS).
 * Com e(), o navegador mostra o texto literalmente.
 */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 1.5 => "1,5" | 8.0 => "8" | 2.25 => "2,25" */
function formatar_numero(float $numero): string
{
    return rtrim(rtrim(number_format($numero, 2, ',', '.'), '0'), ',');
}

/** Cor do badge do Bootstrap para cada status. */
function cor_status(StatusOrcamento $status): string
{
    return match ($status) {
        StatusOrcamento::Rascunho => 'secondary',
        StatusOrcamento::Enviado => 'primary',
        StatusOrcamento::Aprovado => 'success',
        StatusOrcamento::Recusado => 'danger',
    };
}
