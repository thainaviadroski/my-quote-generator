<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

/**
 * A resposta HTTP: código de status + cabeçalhos + corpo.
 *
 * Os controllers DEVOLVEM uma Response em vez de dar "echo" e "header()"
 * no meio do código. Só o index.php envia de fato (método enviar()).
 */
final readonly class Response
{
    public function __construct(
        public string $corpo = '',
        public int $status = 200,
        public array $cabecalhos = ['Content-Type' => 'text/html; charset=utf-8'],
    ) {
    }

    public static function html(string $corpo, int $status = 200): self
    {
        return new self($corpo, $status);
    }

    /**
     * 303 "See Other": depois de um POST, manda o navegador fazer um GET
     * em outra página. É o padrão PRG (Post/Redirect/Get): se o usuário
     * apertar F5, ele recarrega a página de destino em vez de reenviar
     * o formulário (e criar um orçamento duplicado).
     */
    public static function redirecionar(string $url): self
    {
        return new self('', 303, ['Location' => $url]);
    }

    /**
     * Resposta com um PDF.
     *
     * Content-Disposition diz ao navegador o que fazer com o arquivo:
     *   inline     -> abre no visualizador de PDF do próprio navegador
     *   attachment -> força o download, já com o nome sugerido
     */
    public static function pdf(string $conteudo, string $nomeArquivo, bool $baixar = false): self
    {
        // Só letras, números, "-", "_" e "." no nome: evita quebrar o cabeçalho
        // HTTP com aspas ou quebras de linha (header injection).
        $nomeSeguro = preg_replace('/[^A-Za-z0-9._-]/', '_', $nomeArquivo);
        $disposicao = $baixar ? 'attachment' : 'inline';

        return new self($conteudo, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposicao}; filename=\"{$nomeSeguro}\"",
            'Content-Length' => (string) strlen($conteudo),   // strlen conta BYTES, como o HTTP quer
        ]);
    }

    public function enviar(): void
    {
        http_response_code($this->status);

        foreach ($this->cabecalhos as $nome => $valor) {
            header("{$nome}: {$valor}");
        }

        echo $this->corpo;
    }
}
