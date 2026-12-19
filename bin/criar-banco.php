<?php

declare(strict_types=1);

/**
 * Cria (ou atualiza) o banco local: php bin/criar-banco.php
 */

require __DIR__ . '/../vendor/autoload.php';

use Thain\MyQuoteGeneretor\Infra\Database\Conexao;

$caminho = __DIR__ . '/../var/orcamentos.sqlite';

$pdo = Conexao::sqlite($caminho);
Conexao::criarEstrutura($pdo);

echo 'Banco pronto em: ' . realpath($caminho) . PHP_EOL;
