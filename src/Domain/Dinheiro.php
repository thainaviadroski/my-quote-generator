<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Domain;

use InvalidArgumentException;

/**
 * Value Object que representa um valor monetário em Reais.
 *
 * Por que guardar em CENTAVOS (int) e não em reais (float)?
 * Porque float não representa decimais com exatidão:
 *     var_dump(0.1 + 0.2 == 0.3); // false!
 * Com inteiros, 10 + 20 === 30 sempre.
 *
 * "readonly class" (PHP 8.2+): todas as propriedades só podem ser
 * atribuídas uma vez (no construtor). O objeto é IMUTÁVEL:
 * operações como somar() devolvem um NOVO objeto em vez de alterar este.
 */
final readonly class Dinheiro
{
    // Construtor privado: obriga quem usa a classe a passar pelos
    // "named constructors" abaixo, que deixam a intenção explícita.
    private function __construct(public int $centavos)
    {
        if ($centavos < 0) {
            throw new InvalidArgumentException('Valor monetário não pode ser negativo.');
        }
    }

    public static function deCentavos(int $centavos): self
    {
        return new self($centavos);
    }

    /** Ex.: Dinheiro::deReais(150.5) => 15050 centavos */
    public static function deReais(float|int $reais): self
    {
        return new self((int) round($reais * 100));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function somar(self $outro): self
    {
        return new self($this->centavos + $outro->centavos);
    }

    public function subtrair(self $outro): self
    {
        return new self($this->centavos - $outro->centavos);
    }

    /** Útil para quantidade de horas fracionadas, ex.: 1.5h */
    public function multiplicar(float|int $fator): self
    {
        return new self((int) round($this->centavos * $fator));
    }

    /** Ex.: Dinheiro::deReais(200)->percentual(10) => R$ 20,00 */
    public function percentual(float|int $percentual): self
    {
        return $this->multiplicar($percentual / 100);
    }

    /**
     * Divide em parcelas SEM perder centavos.
     * R$ 100,00 em 3x NÃO é 3 x R$ 33,33 (somaria R$ 99,99).
     * O resto da divisão vai, 1 centavo de cada vez, para as primeiras parcelas:
     *     R$ 100,00 em 3x => [R$ 33,34, R$ 33,33, R$ 33,33]
     *
     * @return list<self>
     */
    public function dividirEm(int $partes): array
    {
        if ($partes < 1) {
            throw new InvalidArgumentException('O número de partes deve ser pelo menos 1.');
        }

        $base = intdiv($this->centavos, $partes);   // divisão inteira: 10000 / 3 = 3333
        $resto = $this->centavos % $partes;         // o que sobrou:    10000 % 3 = 1

        $parcelas = [];
        for ($i = 0; $i < $partes; $i++) {
            $parcelas[] = new self($base + ($i < $resto ? 1 : 0));
        }

        return $parcelas;
    }

    public function formatar(): string
    {
        return 'R$ ' . number_format($this->centavos / 100, 2, ',', '.');
    }
}
