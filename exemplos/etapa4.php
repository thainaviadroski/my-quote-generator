<?php

declare(strict_types=1);

// Rode antes: php bin/criar-banco.php
// Depois:     php exemplos/etapa4.php   (rode mais de uma vez e veja a numeração)

require __DIR__ . '/../config/bootstrap.php';

use Thain\MyQuoteGenerator\Domain\Cliente;
use Thain\MyQuoteGenerator\Domain\Dinheiro;
use Thain\MyQuoteGenerator\Domain\FormaPagamento;
use Thain\MyQuoteGenerator\Domain\ItemServico;
use Thain\MyQuoteGenerator\Domain\Orcamento;
use Thain\MyQuoteGenerator\Infra\Database\Conexao;
use Thain\MyQuoteGenerator\Repository\PdoOrcamentoRepository;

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
