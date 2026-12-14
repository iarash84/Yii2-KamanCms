<?php

declare(strict_types=1);

namespace Kaman\Yii3\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Schema\Column\CollatableColumnInterface;
use Yiisoft\Db\Schema\Column\ColumnInterface;
use Yiisoft\Db\Schema\TableSchemaInterface;

final class DataCompatibility
{
    private readonly array $contract;

    /** @param array<string, array<string, array>>|null $contract Trusted signatures; null loads the approved generated artifact. */
    public function __construct(private readonly ConnectionInterface $db, ?array $contract = null)
    {
        $contract ??= require dirname(__DIR__, 2) . '/config/data-contract.php';
        if ($contract === [] || isset($contract['migration'])) {
            throw new InvalidArgumentException('An application-table schema contract is required; migration writes are forbidden.');
        }
        $this->contract = $contract;
    }

    public function assertSchema(): void
    {
        foreach ($this->contract as $table => $expected) {
            $this->assertTable($table);
        }
    }

    /** Values must already be in their storage representation; expressions, streams and coercions are not accepted. */
    public function assertCompatibleValues(string $table, array $values): void
    {
        $schema = $this->assertTable($table);
        foreach ($values as $name => $value) {
            $column = $schema->getColumn($name);
            if ($column === null || $column->isComputed()) {
                throw new InvalidArgumentException("Unknown or computed column: $table.$name");
            }
            if (!$this->accepts($column, $value)) {
                // Do not leak settings, ciphertext or user content into exceptions.
                throw new InvalidArgumentException("Value cannot be stored losslessly: $table.$name");
            }
        }
    }

    private function assertTable(string $table): TableSchemaInterface
    {
        if ($table === 'migration' || !isset($this->contract[$table])) {
            throw new RuntimeException('Writes outside the approved application schema are forbidden.');
        }
        $expected = $this->contract[$table];
        $actual = $this->db->getTableSchema($table, true);
        if ($actual === null || array_diff_key($expected, $actual->getColumns()) !== [] || array_diff_key($actual->getColumns(), $expected) !== []) {
            throw new RuntimeException("Incompatible table columns: $table");
        }
        foreach ($expected as $name => $signature) {
            if ($signature !== self::columnSignature($actual->getColumn($name))) {
                throw new RuntimeException("Incompatible column schema: $table.$name");
            }
        }
        return $actual;
    }

    /** Portable storage metadata only: indexes and SQL default expressions are not value-storage constraints. */
    public static function columnSignature(ColumnInterface $column): array
    {
        return [
            $column->getDbType(), $column->getType(),
            preg_match('/^(tinyint|smallint|mediumint|int|bigint)$/', (string) $column->getDbType()) ? null : $column->getSize(),
            $column->getScale(),
            $column->isUnsigned(), $column->isNotNull(), $column->isPrimaryKey(),
            $column->isAutoIncrement(), $column->isComputed(),
            $column instanceof CollatableColumnInterface ? $column->getCollation() : null,
        ];
    }

    private function accepts(ColumnInterface $column, mixed $value): bool
    {
        if ($value === null) {
            return !$column->isNotNull();
        }
        $type = strtolower((string) $column->getDbType());
        if (preg_match('/^(tinyint|smallint|mediumint|int|bigint)\b/', $type, $match)) {
            if (!is_int($value) && !is_string($value)) {
                return false;
            }
            $number = (string) $value;
            if (!preg_match('/^-?(?:0|[1-9][0-9]*)$/D', $number)) {
                return false;
            }
            $unsigned = $column->isUnsigned();
            [$positive, $negative] = match ($match[1]) {
                'tinyint' => [$unsigned ? '255' : '127', '128'],
                'smallint' => [$unsigned ? '65535' : '32767', '32768'],
                'mediumint' => [$unsigned ? '16777215' : '8388607', '8388608'],
                'int' => [$unsigned ? '4294967295' : '2147483647', '2147483648'],
                'bigint' => [$unsigned ? '18446744073709551615' : '9223372036854775807', '9223372036854775808'],
            };
            $minus = str_starts_with($number, '-');
            $digits = $minus ? substr($number, 1) : $number;
            $limit = $minus ? $negative : $positive;
            return !($minus && $unsigned)
                && (strlen($digits) < strlen($limit) || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) <= 0));
        }
        if (!is_string($value)) {
            return false;
        }
        if (preg_match('/^(date|datetime|timestamp)\b/', $type, $match)) {
            $format = $match[1] === 'date' ? 'Y-m-d' : 'Y-m-d H:i:s';
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
            if ($date === false || $date->format($format) !== $value || (int) $date->format('Y') < 1000) {
                return false;
            }
            return $match[1] !== 'timestamp' || ($value >= '1970-01-01 00:00:01' && $value <= '2038-01-19 03:14:07');
        }
        if (preg_match('/^(tiny|medium|long)?(text|blob)\b/', $type, $match)) {
            $limit = match ($match[1]) {
                'tiny' => 255, 'medium' => 16777215, 'long' => 4294967295, default => 65535,
            };
            return strlen($value) <= $limit && ($match[2] === 'blob' || $this->validText($column, $value));
        }
        if (in_array($type, ['varbinary', 'binary'], true)) {
            return $type === 'binary' ? strlen($value) === $column->getSize() : strlen($value) <= $column->getSize();
        }
        if (in_array($type, ['varchar', 'char'], true)) {
            return $this->validText($column, $value)
                && mb_strlen($value, 'UTF-8') <= $column->getSize()
                && ($type !== 'char' || !str_ends_with($value, ' '));
        }
        // shortcut: unsupported storage types fail closed; add a validator when an approved schema introduces one.
        return false;
    }

    private function validText(ColumnInterface $column, string $value): bool
    {
        if (!mb_check_encoding($value, 'UTF-8') || !$column instanceof CollatableColumnInterface) {
            return false;
        }
        $collation = (string) $column->getCollation();
        return str_starts_with($collation, 'utf8mb4_')
            || ((str_starts_with($collation, 'utf8_') || str_starts_with($collation, 'utf8mb3_'))
                && !preg_match('/[\x{10000}-\x{10FFFF}]/u', $value));
    }
}
