<?php

declare(strict_types=1);

namespace Kaman\Yii3\Console;

use PDO;
use PDOException;
use RuntimeException;
use UnexpectedValueException;

/** Aggregates queued anonymous events into the same visitor_* tables as Yii2. */
final class AnalyticsProcessor
{
    public function __construct(private readonly PDO $db)
    {
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function processFile(string $file): int
    {
        $processed = 0;
        $handle = fopen($file, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Could not open the analytics queue file.');
        }
        try {
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $event = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($event)) {
                    throw new UnexpectedValueException('Invalid analytics event.');
                }
                $this->processEvent($event);
                ++$processed;
            }
        } finally {
            fclose($handle);
        }
        return $processed;
    }

    public function cleanup(int $retentionDays): int
    {
        $cutoff = gmdate('Y-m-d', strtotime('-' . $retentionDays . ' days'));
        $statement = $this->db->prepare('DELETE FROM visitor_unique WHERE visit_date < :cutoff');
        $statement->execute([':cutoff' => $cutoff]);
        return $statement->rowCount();
    }

    private function processEvent(array $event): void
    {
        foreach (['event_id', 'date', 'path', 'country', 'visitor_hash'] as $key) {
            if (!isset($event[$key]) || !is_string($event[$key]) || $event[$key] === '') {
                throw new UnexpectedValueException('Invalid analytics event.');
            }
        }
        $this->db->beginTransaction();
        try {
            if (!$this->insertUnique($event['date'], $event['visitor_hash'], 'event', $event['event_id'])) {
                $this->db->rollBack();
                return;
            }
            $siteUnique = $this->insertUnique($event['date'], $event['visitor_hash'], 'site', '*');
            $this->increment('visitor_daily', ['visit_date' => $event['date']], $siteUnique);
            $countryUnique = $this->insertUnique($event['date'], $event['visitor_hash'], 'country', $event['country']);
            $this->increment('visitor_country_daily', ['visit_date' => $event['date'], 'country_code' => $event['country']], $countryUnique);
            $pageUnique = $this->insertUnique($event['date'], $event['visitor_hash'], 'page', $event['path']);
            $this->increment('visitor_page_daily', ['visit_date' => $event['date'], 'path' => $event['path']], $pageUnique);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function insertUnique(string $date, string $hash, string $type, string $value): bool
    {
        try {
            $statement = $this->db->prepare(
                'INSERT INTO visitor_unique (visit_date, visitor_hash, dimension_type, dimension_value) '
                . 'VALUES (:date, :hash, :type, :value)',
            );
            $statement->execute([':date' => $date, ':hash' => $hash, ':type' => $type, ':value' => $value]);
            return true;
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return false;
            }
            throw $exception;
        }
    }

    private function increment(string $table, array $condition, bool $unique): void
    {
        $columns = array_keys($condition);
        $columns[] = 'page_views';
        $columns[] = 'visitors';
        $placeholders = array_map(static fn(string $column): string => ':' . $column, array_keys($condition));
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES ('
            . implode(', ', $placeholders) . ', 1, :visitors) '
            . 'ON DUPLICATE KEY UPDATE page_views = page_views + 1, visitors = visitors + :increment_visitors';
        $statement = $this->db->prepare($sql);
        foreach ($condition as $column => $value) {
            $statement->bindValue(':' . $column, $value);
        }
        $statement->bindValue(':visitors', $unique ? 1 : 0, PDO::PARAM_INT);
        $statement->bindValue(':increment_visitors', $unique ? 1 : 0, PDO::PARAM_INT);
        $statement->execute();
    }
}
