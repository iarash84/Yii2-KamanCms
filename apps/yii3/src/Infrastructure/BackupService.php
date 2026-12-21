<?php

declare(strict_types=1);

namespace Kaman\Yii3\Infrastructure;

use JsonException;
use RuntimeException;
use Throwable;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\QueryBuilder\DMLQueryBuilderInterface;

/** Creates and restores the same JSON database format as Yii2 BackupService. */
final class BackupService
{
    public const TABLES = [
        'user', 'auth_rule', 'auth_item', 'auth_item_child', 'auth_assignment', 'blog_category', 'blog_post',
        'blog_tag', 'blog_post_tag', 'carousel', 'contact_submission', 'faq', 'login_attempt',
        'opportunity_submission', 'order_submission', 'portfolio_item', 'site_setting', 'content_translation',
        'menu_item', 'media', 'page', 'system_setting', 'admin_audit', 'visitor_daily', 'visitor_country_daily',
        'visitor_page_daily', 'visitor_unique', 'home_section', 'dashboard_preference',
    ];

    public function __construct(private readonly ConnectionInterface $db)
    {
    }

    public function create(): string
    {
        $data = ['format' => 'yii2-kamancms-backup', 'version' => 3, 'created_at' => time(), 'tables' => []];
        foreach (self::TABLES as $table) {
            if ($this->db->getTableSchema($table, true) !== null) {
                $data['tables'][$table] = $this->db->createCommand('SELECT * FROM `' . $table . '`')->queryAll();
            }
        }

        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** All rows are validated before writing; any failure rolls back the whole restore. */
    public function restore(string $json): void
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (
            !is_array($data)
            || !in_array($data['format'] ?? null, ['yii2-kamancms-backup', 'yii2-website-backup'], true)
            || !in_array($data['version'] ?? null, [2, 3], true)
            || !is_array($data['tables'] ?? null)
        ) {
            throw new RuntimeException('Invalid backup format.');
        }
        $tables = $data['tables'];
        foreach (array_keys($tables) as $table) {
            if (!in_array($table, self::TABLES, true)) {
                throw new RuntimeException('Backup contains an unknown table.');
            }
        }
        $prepared = [];
        foreach (self::TABLES as $table) {
            $rows = $tables[$table] ?? [];
            if ($rows === []) {
                continue;
            }
            $schema = $this->db->getTableSchema($table, true);
            if ($schema === null) {
                throw new RuntimeException('Backup target table is missing.');
            }
            if (!is_array($rows) || !array_is_list($rows) || !is_array($rows[0])) {
                throw new RuntimeException('Backup rows are malformed.');
            }
            $columns = array_keys($rows[0]);
            if ($columns === []) {
                throw new RuntimeException('Backup rows are malformed.');
            }
            foreach ($columns as $column) {
                if (!is_string($column) || $schema->getColumn($column) === null) {
                    throw new RuntimeException('Backup column mismatch.');
                }
            }
            $expected = array_fill_keys($columns, true);
            $values = [];
            foreach ($rows as $row) {
                if (
                    !is_array($row) || count($row) !== count($columns)
                    || array_diff_key($row, $expected) !== [] || array_diff_key($expected, $row) !== []
                ) {
                    throw new RuntimeException('Backup row column mismatch.');
                }
                foreach ($row as $value) {
                    if (!is_scalar($value) && $value !== null) {
                        throw new RuntimeException('Backup row value mismatch.');
                    }
                }
                $values[] = array_values($row);
            }
            $prepared[$table] = ['columns' => $columns, 'rows' => $values];
        }

        $transaction = $this->db->beginTransaction();
        try {
            $this->db->createCommand('SET FOREIGN_KEY_CHECKS=0')->execute();
            foreach (array_reverse(self::TABLES) as $table) {
                if (isset($tables[$table]) && $this->db->getTableSchema($table, true) !== null) {
                    $this->db->createCommand()->delete($table)->execute();
                }
            }
            foreach (self::TABLES as $table) {
                if (!isset($prepared[$table])) {
                    continue;
                }
                $items = $prepared[$table];
                foreach (array_chunk($items['rows'], 200) as $chunk) {
                    $this->db->createCommand()->insertBatch($table, $chunk, $items['columns'])->execute();
                }
            }
            $this->db->createCommand('SET FOREIGN_KEY_CHECKS=1')->execute();
            $transaction->commit();
        } catch (Throwable $exception) {
            try {
                $this->db->createCommand('SET FOREIGN_KEY_CHECKS=1')->execute();
            } catch (Throwable) {
            }
            if ($transaction->isActive()) {
                $transaction->rollBack();
            }
            throw $exception;
        }
    }
}
