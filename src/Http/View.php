<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

use Throwable;

/**
 * Renderiza templates PHP (arquivos em templates/).
 *
 * O próprio PHP é uma linguagem de templates: um arquivo .php com HTML e
 * <?= ?> já basta. Esta classe só organiza três coisas:
 *   1. passa variáveis para o template (extract);
 *   2. captura o HTML gerado numa string (output buffering, ob_start);
 *   3. encaixa a página dentro do layout comum (menu, CSS, rodapé).
 *
 * Dentro de um template, $this é esta View: dá para chamar $this->parcial().
 */
final class View
{
    /** @param array<string, mixed> $globais variáveis disponíveis em TODOS os templates */
    public function __construct(
        private readonly string $pasta,
        private readonly array $globais = [],
    ) {
    }

    public function render(string $template, array $dados = [], ?string $layout = 'layout'): string
    {
        $conteudo = $this->parcial($template, $dados);

        if ($layout === null) {
            return $conteudo;
        }

        return $this->parcial($layout, [...$dados, 'conteudo' => $conteudo]);
    }

    /** Renderiza um pedaço de template (sem layout). */
    public function parcial(string $template, array $dados = []): string
    {
        $arquivo = "{$this->pasta}/{$template}.php";

        // extract(['titulo' => 'X']) cria a variável $titulo = 'X'.
        // EXTR_SKIP: não sobrescreve variáveis que já existem (como $arquivo).
        extract([...$this->globais, ...$dados], EXTR_SKIP);

        ob_start();   // a partir daqui, todo "echo" vai para um buffer, não para o navegador

        try {
            require $arquivo;

            return (string) ob_get_clean();   // devolve o buffer e o encerra
        } catch (Throwable $erro) {
            ob_end_clean();   // descarta HTML pela metade
            throw $erro;
        }
    }
}
