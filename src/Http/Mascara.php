<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Http;

/**
 * Formata CPF/CNPJ e telefone no padrão brasileiro.
 *
 * A máscara do navegador (public/js/mascaras.js) já formata enquanto o
 * usuário digita, mas ela é só CONFORTO: o JavaScript pode estar desligado,
 * e um robô pode enviar "12345678901" direto. Por isso o servidor aplica
 * a MESMA regra ao receber o formulário: o dado gravado fica sempre igual.
 *
 * Regra: só formata quando a quantidade de dígitos é a esperada.
 * Caso contrário, devolve o texto como veio. Formatar não é validar:
 * a validação (ex.: dígitos verificadores do CPF) é outro assunto.
 */
final class Mascara
{
    public const CPF = '000.000.000-00';
    public const CNPJ = '00.000.000/0000-00';
    public const TELEFONE_FIXO = '(00) 0000-0000';
    public const CELULAR = '(00) 00000-0000';

    /** "12345678901" -> "123.456.789-01" | "12345678000190" -> "12.345.678/0001-90" */
    public static function documento(string $texto): string
    {
        return match (strlen(self::digitos($texto))) {
            11 => self::aplicar($texto, self::CPF),
            14 => self::aplicar($texto, self::CNPJ),
            default => $texto,
        };
    }

    /** "1133334444" -> "(11) 3333-4444" | "11999998888" -> "(11) 99999-8888" */
    public static function telefone(string $texto): string
    {
        return match (strlen(self::digitos($texto))) {
            10 => self::aplicar($texto, self::TELEFONE_FIXO),
            11 => self::aplicar($texto, self::CELULAR),
            default => $texto,
        };
    }

    /**
     * Encaixa os dígitos do texto no padrão: cada "0" do padrão recebe um
     * dígito; os demais caracteres (".", "-", "(") são copiados.
     */
    public static function aplicar(string $texto, string $padrao): string
    {
        $digitos = self::digitos($texto);
        $resultado = '';
        $i = 0;

        // str_split quebra a string em caracteres (o padrão só tem ASCII).
        foreach (str_split($padrao) as $caractere) {
            if ($i >= strlen($digitos)) {
                break;   // acabaram os dígitos: não deixa "(11) " pendurado no fim
            }

            $resultado .= $caractere === '0' ? $digitos[$i++] : $caractere;
        }

        return $resultado;
    }

    /** Remove tudo que não for dígito: "(11) 9999-0000" -> "1199990000" */
    public static function digitos(string $texto): string
    {
        return (string) preg_replace('/\D/', '', $texto);
    }
}
