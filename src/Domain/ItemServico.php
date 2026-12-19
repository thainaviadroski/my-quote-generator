<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Domain;

use InvalidArgumentException;

/**
 * Uma linha do orçamento. Ex.: "Desenvolvimento de landing page", 8 horas, R$ 120,00/h.
 */
final readonly class ItemServico
{
    public function __construct(
        public string $descricao,
        public float $quantidade,
        public Dinheiro $valorUnitario,
    ) {
        if (trim($descricao) === '') {
            throw new InvalidArgumentException('A descrição do serviço é obrigatória.');
        }

        if ($quantidade <= 0) {
            throw new InvalidArgumentException('A quantidade deve ser maior que zero.');
        }
    }

    public function subtotal(): Dinheiro
    {
        return $this->valorUnitario->multiplicar($this->quantidade);
    }
}
