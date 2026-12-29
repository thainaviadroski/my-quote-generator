<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Domain;

use InvalidArgumentException;

/**
 * COMO o cliente vai pagar: a forma + o número de parcelas.
 * Ex.: PIX (1x), Cartão de crédito em 6x.
 *
 * Value object: imutável e sempre válido. Não existe "Boleto em 3x"
 * nem "Cartão de crédito em 20x": o construtor não deixa.
 */
final readonly class CondicaoPagamento
{
    public function __construct(
        public FormaPagamento $forma,
        public int $parcelas = 1,
    ) {
        if ($parcelas < 1 || $parcelas > $forma->parcelasMaximas()) {
            throw new InvalidArgumentException(
                $forma->aceitaParcelamento()
                    ? "{$forma->rotulo()}: escolha de 1 a {$forma->parcelasMaximas()} parcelas."
                    : "{$forma->rotulo()} não aceita parcelamento.",
            );
        }
    }

    /**
     * Todas as condições possíveis, na ordem de exibição:
     * PIX, Boleto, Débito, Crédito 1x, 2x ... 12x.
     *
     * @return list<self>
     */
    public static function todas(): array
    {
        $condicoes = [];

        foreach (FormaPagamento::cases() as $forma) {
            foreach (range(1, $forma->parcelasMaximas()) as $parcelas) {
                $condicoes[] = new self($forma, $parcelas);
            }
        }

        return $condicoes;
    }

    public function percentualDesconto(): float
    {
        return $this->forma->percentualDesconto();
    }

    public function percentualTaxa(): float
    {
        return $this->forma->percentualTaxa($this->parcelas);
    }

    public function temTaxa(): bool
    {
        return $this->percentualTaxa() > 0;
    }

    /** "PIX", "Cartão de crédito à vista", "Cartão de crédito em 3x" */
    public function rotulo(): string
    {
        if (!$this->forma->aceitaParcelamento()) {
            return $this->forma->rotulo();
        }

        return $this->parcelas === 1
            ? "{$this->forma->rotulo()} à vista"
            : "{$this->forma->rotulo()} em {$this->parcelas}x";
    }
}
