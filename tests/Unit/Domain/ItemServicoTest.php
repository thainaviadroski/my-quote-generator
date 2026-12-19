<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Tests\Unit\Domain;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\ItemServico;

final class ItemServicoTest extends TestCase
{
    #[Test]
    public function cria_item_valido_e_expoe_propriedades(): void
    {
        $valorUnitario = Dinheiro::deReais(120.00);

        $item = new ItemServico(
            descricao: 'Desenvolvimento de landing page',
            quantidade: 8.0,
            valorUnitario: $valorUnitario,
        );

        $this->assertSame('Desenvolvimento de landing page', $item->descricao);
        $this->assertSame(8.0, $item->quantidade);
        $this->assertSame($valorUnitario, $item->valorUnitario);
    }

    #[Test]
    #[DataProvider('descricoesInvalidas')]
    public function rejeita_descricao_vazia_ou_apenas_espacos(string $descricao): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A descrição do serviço é obrigatória.');

        new ItemServico(
            descricao: $descricao,
            quantidade: 1.0,
            valorUnitario: Dinheiro::deReais(100.00),
        );
    }

    public static function descricoesInvalidas(): array
    {
        return [
            'string vazia' => [''],
            'apenas espacos' => ['   '],
            'tab e quebra' => ["\t\n  "],
        ];
    }

    #[Test]
    #[DataProvider('quantidadesInvalidas')]
    public function rejeita_quantidade_zero_ou_negativa(float $quantidade): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A quantidade deve ser maior que zero.');

        new ItemServico(
            descricao: 'Consultoria técnica',
            quantidade: $quantidade,
            valorUnitario: Dinheiro::deReais(200.00),
        );
    }

    public static function quantidadesInvalidas(): array
    {
        return [
            'zero' => [0.0],
            'negativo inteiro' => [-1.0],
            'negativo decimal' => [-0.5],
        ];
    }

    #[Test]
    #[DataProvider('cenariosSubtotal')]
    public function calcula_subtotal_multiplicando_valor_unitario_pela_quantidade(
        float $valorUnitarioReais,
        float $quantidade,
        int $subtotalEsperadoCentavos,
    ): void
    {
        $item = new ItemServico(
            descricao: 'API REST',
            quantidade: $quantidade,
            valorUnitario: Dinheiro::deReais($valorUnitarioReais),
        );

        $subtotal = $item->subtotal();

        // Compara os centavos (int): assertSame mostra "esperado X, veio Y" se falhar.
        $this->assertSame($subtotalEsperadoCentavos, $subtotal->centavos);
    }

    public static function cenariosSubtotal(): array
    {
        return [
            'horas inteiras' => [120.00, 8.0, 96000],
            'quantidade fracao' => [150.00, 1.5, 22500],
            'valor decimal' => [99.90, 2.0, 19980],
            'fracao com arredondamento' => [33.33, 0.5, 1667], // 16,665 -> 16,67
        ];
    }
}
