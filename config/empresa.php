<?php

declare(strict_types=1);

/**
 * Dados de quem EMITE o orçamento (aparecem no cabeçalho do documento).
 * Um arquivo de configuração que só "return" um array pode ser lido com:
 *     $empresa = require 'config/empresa.php';
 */
return [
    'nome' => 'Sua Empresa',
    'documento' => 'CNPJ 00.000.000/0001-00',
    'email' => 'contato@suaempresa.com.br',
    'telefone' => '(00) 00000-0000',
    'endereco' => 'Rua Exemplo, 123, Cidade/UF',
];
