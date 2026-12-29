<?php

declare(strict_types=1);

/**
 * Funções auxiliares GLOBAIS para os templates.
 * São carregadas pelo Composer em toda requisição (seção "files" do composer.json).
 */

use Thain\MyQuoteGenerator\Domain\Dinheiro;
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

/**
 * Descreve parcelas para o cliente ler:
 *     [R$ 50,00, R$ 50,00]             => "2x de R$ 50,00"
 *     [R$ 33,34, R$ 33,33, R$ 33,33]   => "1x de R$ 33,34 + 2x de R$ 33,33"
 *
 * @param list<Dinheiro> $parcelas
 */
function descrever_parcelas(array $parcelas): string
{
    // Agrupa parcelas de mesmo valor: [3334 => 1, 3333 => 2]
    $grupos = array_count_values(array_map(fn ($p) => $p->centavos, $parcelas));

    $partes = [];
    foreach ($grupos as $centavos => $quantidade) {
        $partes[] = "{$quantidade}x de " . Dinheiro::deCentavos($centavos)->formatar();
    }

    return implode(' + ', $partes);
}

/**
 * Versão CURTA, para tabelas de opções: "7x de R$ 150,17*".
 * Mostra o valor da maioria das parcelas; o "*" avisa que a 1ª parcela
 * leva a diferença de centavos (explicada numa nota de rodapé).
 *
 * @param list<Dinheiro> $parcelas
 */
function resumir_parcelas(array $parcelas): string
{
    $ultima = $parcelas[array_key_last($parcelas)];
    $exata = $parcelas[0]->centavos === $ultima->centavos;

    return count($parcelas) . 'x de ' . $ultima->formatar() . ($exata ? '' : '*');
}
