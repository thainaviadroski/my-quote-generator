<?php

declare(strict_types=1);

/**
 * Ponto de partida comum a TODOS os pontos de entrada da aplicação
 * (scripts em bin/, exemplos, testes e, na Etapa 5, o public/index.php).
 *
 * Configurações que não podem depender do php.ini de cada máquina
 * ficam aqui: assim o projeto se comporta igual no seu PC e na hospedagem.
 */

require __DIR__ . '/../vendor/autoload.php';

// Sem isso o PHP usa UTC (3h à frente de Brasília): um orçamento emitido
// às 22h sairia com a data do dia seguinte.
date_default_timezone_set('America/Sao_Paulo');
