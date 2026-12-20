<?php

declare(strict_types=1);

namespace Kaman\Yii3\Console;

use PDO;
use RuntimeException;
use Throwable;

/** Native migration runner. It keeps Yii2's migration table format and version names. */
final class Migrator
{
    public const BASE_VERSION = 'm000000_000000_base';

    public function __construct(
        private readonly PDO $db,
        private readonly ?string $path = null,
    ) {
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function migrationPath(): string
    {
        return $this->path ?? __DIR__ . '/Migrations';
    }

    /** @return array<string, callable> */
    public function all(): array
    {
        $migrations = [];
        foreach (glob($this->migrationPath() . '/m*.php') ?: [] as $file) {
            $version = basename($file, '.php');
            $migration = require $file;
            if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
                throw new RuntimeException('Invalid native migration file: ' . $file);
            }
            $migrations[$version] = $migration;
        }
        ksort($migrations, SORT_STRING);
        return $migrations;
    }

    /** @return array<string, int|null> */
    public function history(): array
    {
        $this->ensureHistoryTable();
        $rows = $this->db->query('SELECT version, apply_time FROM migration ORDER BY version')->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map(static fn($time): ?int => $time === null ? null : (int) $time, $rows);
    }

    /** @return array{applied: list<string>, skipped: list<string>} */
    public function up(): array
    {
        $this->ensureHistoryTable();
        $history = $this->history();
        $applied = [];
        $skipped = [];
        foreach ($this->all() as $version => $migration) {
            if (array_key_exists($version, $history)) {
                $skipped[] = $version;
                continue;
            }
            $migration['up']($this->db);
            $statement = $this->db->prepare('INSERT INTO migration (version, apply_time) VALUES (:version, :time)');
            $statement->execute([':version' => $version, ':time' => time()]);
            $applied[] = $version;
        }
        return ['applied' => $applied, 'skipped' => $skipped];
    }

    public function ensureHistoryTable(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS `migration` ('
            . '`version` varchar(180) NOT NULL,'
            . '`apply_time` int DEFAULT NULL,'
            . 'PRIMARY KEY (`version`)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );
        $exists = $this->db->prepare('SELECT 1 FROM migration WHERE version = :version');
        $exists->execute([':version' => self::BASE_VERSION]);
        if ($exists->fetchColumn() === false) {
            $insert = $this->db->prepare('INSERT INTO migration (version, apply_time) VALUES (:version, :time)');
            $insert->execute([':version' => self::BASE_VERSION, ':time' => time()]);
        }
    }

    /** Runs one already-claimed file only in tests/tools; worker uses AnalyticsQueue. */
    public function transaction(callable $callback): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $callback($this->db);
            $this->db->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
