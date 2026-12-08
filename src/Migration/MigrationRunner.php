<?php

declare(strict_types=1);

namespace App\Migration;

use PDO;
use RuntimeException;

final class MigrationRunner
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsPath,
    ) {
    }

    /** @return string[] Versions appliquées durant cet appel */
    public function run(): array
    {
        $this->ensureMigrationsTableExists();

        $applied = $this->getAppliedVersions();
        $pending = $this->getPendingMigrationFiles($applied);

        $newlyApplied = [];
        foreach ($pending as $version => $filePath) {
            $this->applyMigration($version, $filePath);
            $newlyApplied[] = $version;
        }

        return $newlyApplied;
    }

    private function ensureMigrationsTableExists(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations ('
                . 'version VARCHAR(100) PRIMARY KEY, '
                . 'applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /** @return string[] */
    private function getAppliedVersions(): array
    {
        $statement = $this->pdo->query('SELECT version FROM schema_migrations');
        if ($statement === false) {
            throw new RuntimeException('Impossible de lire schema_migrations.');
        }

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @param string[] $applied
     * @return array<string, string>
     */
    private function getPendingMigrationFiles(array $applied): array
    {
        $files = glob($this->migrationsPath . '/*.sql') ?: [];
        sort($files);

        $pending = [];
        foreach ($files as $file) {
            $version = basename($file, '.sql');
            if (!in_array($version, $applied, true)) {
                $pending[$version] = $file;
            }
        }

        return $pending;
    }

    private function applyMigration(string $version, string $filePath): void
    {
        $sql = file_get_contents($filePath);
        if ($sql === false) {
            throw new RuntimeException("Impossible de lire la migration : {$filePath}");
        }

        $this->pdo->exec($sql);

        $insert = $this->pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
        $insert->execute(['version' => $version]);
    }
}
