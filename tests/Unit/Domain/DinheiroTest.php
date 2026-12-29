<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Domain;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\Dinheiro;

/**
 * Anatomia de um teste (padrão "AAA"):
 *   Arrange: prepara os objetos
 *   Act:     executa o que está sendo testado
 *   Assert:  confere o resultado esperado
 *
 * Cada método marcado com #[Test] é um teste independente.
 * O nome do método vira uma frase legível na saída (modo testdox).
 */
final class DinheiroTest extends TestCase
{
    #[Test]
    public function converte_reais_em_centavos(): void
    {
        $valor = Dinheiro::deReais(150.5);

        // assertSame compara valor E tipo (===). Prefira-o ao assertEquals (==).
        $this->assertSame(15050, $valor->centavos);
    }

    #[Test]
    public function nao_sofre_com_imprecisao_de_float(): void
    {
        // Em float: 0.1 + 0.2 === 0.30000000000000004
        $soma = Dinheiro::deReais(0.1)->somar(Dinheiro::deReais(0.2));

        $this->assertSame(30, $soma->centavos);
    }

    #[Test]
    public function operacoes_nao_alteram_o_objeto_original(): void
    {
        $original = Dinheiro::deReais(100);

        $original->somar(Dinheiro::deReais(50));

        $this->assertSame(10000, $original->centavos);
    }

    #[Test]
    public function nao_aceita_valor_negativo(): void
    {
        // Para testar exceções: avise ANTES qual exceção deve acontecer.
        $this->expectException(InvalidArgumentException::class);

        Dinheiro::deCentavos(-1);
    }

    #[Test]
    public function subtracao_que_resulta_negativo_lanca_excecao(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Dinheiro::deReais(10)->subtrair(Dinheiro::deReais(20));
    }

    /**
     * DataProvider: o MESMO teste roda uma vez para cada linha de dados.
     * A chave do array (ex.: 'dez por cento') aparece na saída se algo falhar.
     */
    public static function percentuais(): array
    {
        return [
            'dez por cento'          => [20000, 10, 2000],
            'zero por cento'         => [20000, 0, 0],
            'percentual quebrado'    => [10000, 2.5, 250],
            'arredonda meio centavo' => [333, 10, 33], // 33,3 centavos -> 33
        ];
    }

    #[Test]
    #[DataProvider('percentuais')]
    public function calcula_percentual(int $centavos, float $percentual, int $esperado): void
    {
        $resultado = Dinheiro::deCentavos($centavos)->percentual($percentual);

        $this->assertSame($esperado, $resultado->centavos);
    }

    public static function formatacoes(): array
    {
        return [
            'zero'     => [0, 'R$ 0,00'],
            'centavos' => [5, 'R$ 0,05'],
            'milhar'   => [123456, 'R$ 1.234,56'],
            'milhão'   => [100000000, 'R$ 1.000.000,00'],
        ];
    }

    #[Test]
    #[DataProvider('formatacoes')]
    public function formata_no_padrao_brasileiro(int $centavos, string $esperado): void
    {
        $this->assertSame($esperado, Dinheiro::deCentavos($centavos)->formatar());
    }

    #[Test]
    public function dividir_em_parcelas_nao_perde_centavos(): void
    {
        $parcelas = Dinheiro::deReais(100)->dividirEm(3);

        $this->assertSame([3334, 3333, 3333], array_map(fn (Dinheiro $p) => $p->centavos, $parcelas));
    }

    #[Test]
    public function divisao_exata_gera_parcelas_iguais(): void
    {
        $parcelas = Dinheiro::deReais(90)->dividirEm(3);

        $this->assertSame([3000, 3000, 3000], array_map(fn (Dinheiro $p) => $p->centavos, $parcelas));
    }

    #[Test]
    public function dividir_em_zero_partes_lanca_excecao(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Dinheiro::deReais(10)->dividirEm(0);
    }
}
