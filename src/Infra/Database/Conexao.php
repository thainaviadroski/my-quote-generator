<?php

declare(strict_types=1);

namespace Thain\MyQuoteGenerator\Infra\Database;

use PDO;
use RuntimeException;

/**
 * Cria conexões PDO já configuradas do jeito certo.
 *
 * PDO é a camada de acesso a banco "oficial" do PHP: o mesmo código
 * funciona com SQLite, MySQL, PostgreSQL... mudando só a DSN (a "string
 * de conexão"). Quando o projeto for para a hospedagem e você quiser
 * MySQL, o resto do código praticamente não muda.
 */
final class Conexao
{
    public static function sqlite(string $caminhoArquivo): PDO
    {
        $pasta = dirname($caminhoArquivo);
        if ($caminhoArquivo !== ':memory:' && !is_dir($pasta) && !mkdir($pasta, 0775, true)) {
            throw new RuntimeException("Não foi possível criar a pasta {$pasta}");
        }

        $pdo = new PDO('sqlite:' . $caminhoArquivo, options: [
            // Erros de SQL viram exceções (o padrão antigo era falhar em silêncio).
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // fetch() devolve ['coluna' => valor] em vez de colunas duplicadas por número.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // No SQLite, chaves estrangeiras (e o ON DELETE CASCADE) vêm DESLIGADAS.
        $pdo->exec('PRAGMA foreign_keys = ON');

        return $pdo;
    }

    /** Executa o schema.sql (cria as tabelas, se ainda não existirem). */
    public static function criarEstrutura(PDO $pdo): void
    {
        $sql = file_get_contents(__DIR__ . '/../../../database/schema.sql');

        if ($sql === false) {
            throw new RuntimeException('Arquivo database/schema.sql não encontrado.');
        }

        $pdo->exec($sql);

        self::migrar($pdo);
    }

    /**
     * Atualiza bancos criados com uma estrutura antiga.
     *
     * Versão mínima de um sistema de "migrations": cada migração sabe
     * verificar se já foi aplicada (aqui, olhando se a coluna nova existe).
     * Um sistema completo guardaria numa tabela quais já rodaram
     * (exercício do guia de estudo, Módulo 4).
     */
    private static function migrar(PDO $pdo): void
    {
        // PRAGMA table_info lista as colunas da tabela (uma linha por coluna).
        $colunas = array_column($pdo->query('PRAGMA table_info(orcamentos)')->fetchAll(), 'name');

        if (in_array('parcelas', $colunas, true)) {
            return;   // já está na estrutura nova
        }

        $sql = file_get_contents(__DIR__ . '/../../../database/migracoes/001_pagamento_na_aprovacao.sql');

        if ($sql === false) {
            throw new RuntimeException('Migração 001 não encontrada.');
        }

        // Recriar uma tabela com chaves estrangeiras ligadas apagaria os itens
        // (ON DELETE CASCADE no DROP TABLE). Desliga durante a troca.
        // Esse PRAGMA não tem efeito dentro de transação: precisa vir antes.
        $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->beginTransaction();

        try {
            $pdo->exec($sql);
            $pdo->commit();
        } catch (\Throwable $erro) {
            $pdo->rollBack();
            throw $erro;
        } finally {
            // "finally" roda SEMPRE, deu certo ou não: religa as chaves.
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
}
