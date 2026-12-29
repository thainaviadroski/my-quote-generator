<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Domain;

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

    /**
     * "Em aberto" = ainda aguardando decisão do cliente.
     * Só orçamentos em aberto podem ser editados ou ficar "expirados":
     * depois de aprovado/recusado, o documento está encerrado.
     */
    public function estaEmAberto(): bool
    {
        return match ($this) {
            self::Rascunho, self::Enviado => true,
            self::Aprovado, self::Recusado => false,
        };
    }
}
