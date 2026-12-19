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
    }
}
