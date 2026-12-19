<?php

declare(strict_types=1);

// Carrega o bootstrap (autoload do Composer + fuso horário): a partir daqui, qualquer classe do
// namespace Thain\MyQuoteGenerator\ é encontrada automaticamente em src/.
require __DIR__ . '/../config/bootstrap.php';

use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
use Thain\MyQuoteGenerator\Domain\ItemServico;
use Thain\MyQuoteGenerator\Domain\Orcamento;

// "Named arguments" (PHP 8.0+): deixam claro o que cada valor significa.
$cliente = new Cliente(
    nome: 'Maria Souza',
    email: 'maria@exemplo.com',
);

$orcamento = new Orcamento($cliente, FormaPagamento::CartaoCredito);
$orcamento->adicionarItem(new ItemServico('Desenvolvimento de landing page', 8, Dinheiro::deReais(120)));
$orcamento->adicionarItem(new ItemServico('Configuração de domínio e hospedagem', 1.5, Dinheiro::deReais(80)));

echo "Cliente: {$orcamento->cliente()->nome}\n";
echo 'Válido até: ' . $orcamento->validoAte()->format('d/m/Y') . "\n\n";

foreach ($orcamento->itens() as $item) {
    printf("- %-40s %5.1f x %12s = %12s\n",
        $item->descricao,
        $item->quantidade,
        $item->valorUnitario->formatar(),
        $item->subtotal()->formatar(),
    );
}

echo "\nSubtotal: {$orcamento->subtotal()->formatar()}\n\n";

// Simula o total em cada forma de pagamento. ::cases() lista todos os casos do enum.
foreach (FormaPagamento::cases() as $forma) {
    $orcamento->alterarFormaPagamento($forma);
    printf("%-20s desconto %4.1f%%  -%11s  total %12s\n",
        $forma->rotulo(),
        $forma->percentualDesconto(),
        $orcamento->desconto()->formatar(),
        $orcamento->total()->formatar(),
    );
}
