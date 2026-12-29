<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\Dinheiro;

/** Funções globais de src/Http/helpers.php usadas nos templates. */
final class HelpersTest extends TestCase
{
    #[Test]
    public function descreve_parcelas_exatas_e_com_centavo_de_diferenca(): void
    {
        $this->assertSame('2x de R$ 50,00', descrever_parcelas(Dinheiro::deReais(100)->dividirEm(2)));
        $this->assertSame('1x de R$ 33,34 + 2x de R$ 33,33', descrever_parcelas(Dinheiro::deReais(100)->dividirEm(3)));
    }

    #[Test]
    public function resumo_marca_com_asterisco_quando_a_divisao_nao_e_exata(): void
    {
        $this->assertSame('2x de R$ 50,00', resumir_parcelas(Dinheiro::deReais(100)->dividirEm(2)));
        $this->assertSame('3x de R$ 33,33*', resumir_parcelas(Dinheiro::deReais(100)->dividirEm(3)));
    }
}
