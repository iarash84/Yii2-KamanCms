<?php

declare(strict_types=1);

namespace Kaman\Yii3\Console;

use Kaman\Yii3\Infrastructure\Environment;
use RuntimeException;

/** File queue in the same events.jsonl / .processing format as Yii2 AnalyticsQueue. */
final class AnalyticsQueue
{
    private const QUEUE_FILE = 'events.jsonl';
    private const LOCK_FILE = '.lock';
    private const WORKER_LOCK = 'worker.lock';

    public function __construct(private readonly string $directory)
    {
    }

    public static function fromEnvironment(?string $rootPath = null, ?string $configured = null): self
    {
        return new self(Environment::analyticsQueuePath($rootPath, $configured));
    }

    public function directory(): string
    {
        return $this->directory;
    }

    public function enqueue(array $event): void
    {
        $this->ensureDirectory();
        $lock = $this->openLock(self::LOCK_FILE);
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Could not lock the analytics queue.');
            }
            $payload = json_encode($event, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) . PHP_EOL;
            if (file_put_contents($this->queuePath(), $payload, FILE_APPEND | LOCK_EX) === false) {
                throw new RuntimeException('Could not write to the analytics queue.');
            }
            flock($lock, LOCK_UN);
        } finally {
            fclose($lock);
        }
    }

    public function claim(): ?string
    {
        $this->ensureDirectory();
        $lock = $this->openLock(self::LOCK_FILE);
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Could not lock the analytics queue.');
            }
            $queuePath = $this->queuePath();
            clearstatcache(true, $queuePath);
            if (!is_file($queuePath) || filesize($queuePath) === 0) {
                flock($lock, LOCK_UN);
                return null;
            }
            $processingPath = $this->directory . '/events-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.processing';
            if (!rename($queuePath, $processingPath)) {
                throw new RuntimeException('Could not claim the analytics queue.');
            }
            flock($lock, LOCK_UN);
            return $processingPath;
        } finally {
            fclose($lock);
        }
    }

    public function complete(string $processingPath): void
    {
        if (is_file($processingPath) && !unlink($processingPath)) {
            throw new RuntimeException('Could not remove the processed analytics queue file.');
        }
    }

    /** @return resource|null An exclusive handle held for the worker lifetime; null means another worker owns it. */
    public function acquireWorkerLock()
    {
        $this->ensureDirectory();
        $handle = @fopen($this->directory . '/' . self::WORKER_LOCK, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Could not open the analytics worker lock.');
        }
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return null;
        }
        return $handle;
    }

    /** @param resource $handle */
    public function releaseWorkerLock($handle): void
    {
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    private function ensureDirectory(): void
    {
        if (is_dir($this->directory)) {
            return;
        }
        if (!@mkdir($this->directory, 0770, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Could not create the analytics queue directory.');
        }
    }

    /** @return resource */
    private function openLock(string $name)
    {
        $lock = @fopen($this->directory . '/' . $name, 'c+b');
        if ($lock === false) {
            throw new RuntimeException('Could not open the analytics queue lock.');
        }
        return $lock;
    }

    private function queuePath(): string
    {
        return $this->directory . '/' . self::QUEUE_FILE;
    }
}
