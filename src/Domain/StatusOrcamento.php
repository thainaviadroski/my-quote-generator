<?php

declare(strict_types=1);

namespace Thain\MyQuoteGeneretor\Domain;

enum StatusOrcamento: string
{
    case Rascunho = 'rascunho';
    case Enviado = 'enviado';
    case Aprovado = 'aprovado';
    case Recusado = 'recusado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::Enviado => 'Enviado',
            self::Aprovado => 'Aprovado',
            self::Recusado => 'Recusado',
        };
    }
}
