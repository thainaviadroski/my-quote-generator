<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\StatusOrcamento;

final class StatusOrcamentoTest extends TestCase
{
    /**
     * DATA PROVIDER: o mesmo teste roda uma vez para cada linha.
     * A chave ('rascunho' etc.) aparece no relatório se algum caso falhar.
     */
    public static function casos(): array
    {
        return [
            'rascunho' => [StatusOrcamento::Rascunho, true],
            'enviado' => [StatusOrcamento::Enviado, true],
            'aprovado' => [StatusOrcamento::Aprovado, false],
            'recusado' => [StatusOrcamento::Recusado, false],
        ];
    }

    #[Test]
    #[DataProvider('casos')]
    public function sabe_se_esta_em_aberto(StatusOrcamento $status, bool $esperado): void
    {
        $this->assertSame($esperado, $status->estaEmAberto());
    }
}
