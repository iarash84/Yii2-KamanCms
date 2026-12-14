<?php

declare(strict_types=1);

namespace Kaman\Yii3\Infrastructure;

use RuntimeException;

final class FileLock
{
    private readonly string $directory;

    public function __construct(string $runtimePath)
    {
        $this->directory = rtrim($runtimePath, '/\\') . '/yii3-locks';
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Cannot create Yii3 lock directory.');
        }
    }

    /** Returns false on contention; otherwise returns the callback result. */
    public function synchronized(string $key, callable $callback): mixed
    {
        $handle = @fopen($this->directory . '/' . hash('sha256', $key) . '.lock', 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Cannot open Yii3 lock.');
        }
        try {
            if (!flock($handle, LOCK_EX | LOCK_NB, $wouldBlock)) {
                if ($wouldBlock) {
                    return false;
                }
                throw new RuntimeException('Cannot acquire Yii3 lock.');
            }
            try {
                return $callback();
            } finally {
                flock($handle, LOCK_UN);
            }
        } finally {
            // Keep the lock file: unlinking it lets concurrent callers lock different inodes.
            fclose($handle);
        }
    }
}
