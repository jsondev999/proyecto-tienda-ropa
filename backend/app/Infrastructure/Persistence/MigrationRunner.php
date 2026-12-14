<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use RuntimeException;

/**
 * Ejecutor idempotente de migraciones SQL versionadas (`backend/database/migrations/*.sql`).
 */
final class MigrationRunner
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsDir
    ) {
    }

    /**
     * Ejecuta las migraciones pendientes en orden lexicográfico y retorna las aplicadas.
     *
     * @return string[]
     */
    public function migrate(): array
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $this->pdo->exec('PRAGMA foreign_keys = ON;');
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(120) PRIMARY KEY,
                applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $appliedRows = $this->pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        $appliedSet = array_flip(array_map('strval', $appliedRows ?: []));

        $files = glob(rtrim($this->migrationsDir, '/') . '/*.sql') ?: [];
        sort($files, SORT_STRING);

        $executed = [];
        foreach ($files as $file) {
            $version = basename($file);
            if (isset($appliedSet[$version])) {
                continue;
            }
            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException(sprintf('No se pudo leer la migración: %s', $file));
            }

            $normalizedSql = $driver === 'sqlite' ? $this->adaptMysqlToSqlite($sql) : $sql;
            $this->pdo->exec($normalizedSql);

            $stmt = $this->pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
            $stmt->execute(['version' => $version]);
            $executed[] = $version;
        }

        return $executed;
    }

    private function adaptMysqlToSqlite(string $sql): string
    {
        $lines = preg_split('/\R/', $sql) ?: [];
        $filtered = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            if (preg_match('/^INDEX\s+/i', $trimmed) === 1) {
                continue;
            }
            $filtered[] = $line;
        }

        $out = implode("\n", $filtered);
        $out = str_replace('`', '', $out);
        $out = (string) preg_replace('/\bBIGINT\s+UNSIGNED\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $out);
        $out = (string) preg_replace('/\bBIGINT\s+UNSIGNED\b/i', 'INTEGER', $out);
        $out = (string) preg_replace('/\bTINYINT\s+UNSIGNED\b/i', 'INTEGER', $out);
        $out = (string) preg_replace('/\bTINYINT\(1\)/i', 'INTEGER', $out);
        $out = (string) preg_replace('/\bENUM\s*\(([^)]+)\)/i', 'TEXT CHECK(rol IN ($1))', $out);
        $out = (string) preg_replace('/\s+ON\s+UPDATE\s+CURRENT_TIMESTAMP/i', '', $out);
        $out = (string) preg_replace('/\)\s*ENGINE=InnoDB[^;]*;/i', ');', $out);
        $out = (string) preg_replace('/,\s*\n\s*\);/', "\n);", $out);

        return $out;
    }
}
