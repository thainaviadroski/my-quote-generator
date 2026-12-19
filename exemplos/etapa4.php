<?php

declare(strict_types=1);

// Rode antes: php bin/criar-banco.php
// Depois:     php exemplos/etapa4.php   (rode mais de uma vez e veja a numeração)

require __DIR__ . '/../vendor/autoload.php';

use Thain\MyQuoteGeneretor\Domain\Cliente;
use Thain\MyQuoteGeneretor\Domain\Dinheiro;
use Thain\MyQuoteGeneretor\Domain\FormaPagamento;
use Thain\MyQuoteGeneretor\Domain\ItemServico;
use Thain\MyQuoteGeneretor\Domain\Orcamento;
use Thain\MyQuoteGeneretor\Infra\Database\Conexao;
use Thain\MyQuoteGeneretor\Repository\PdoOrcamentoRepository;

$repositorio = new PdoOrcamentoRepository(Conexao::sqlite(__DIR__ . '/../var/orcamentos.sqlite'));

$orcamento = new Orcamento(new Cliente('Maria Souza', 'maria@exemplo.com'), FormaPagamento::Pix);
$orcamento->adicionarItem(new ItemServico('Desenvolvimento de landing page', 8, Dinheiro::deReais(120)));

$repositorio->salvar($orcamento);
echo "Salvo: {$orcamento->numero()} (id {$orcamento->id()})\n\n";

echo "Orçamentos no banco:\n";
foreach ($repositorio->listar() as $o) {
    printf("  %s  %-20s %12s  %s\n",
        $o->numero(),
        $o->cliente()->nome,
        $o->total()->formatar(),
        $o->status()->rotulo(),
    );
}
