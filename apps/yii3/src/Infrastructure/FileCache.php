<?php

declare(strict_types=1);

namespace Kaman\Yii3\Infrastructure;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

final class FileCache
{
    private readonly string $directory;

    public function __construct(string $runtimePath)
    {
        $this->directory = rtrim($runtimePath, '/\\') . '/yii3-cache';
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Cannot create Yii3 cache directory.');
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->withLock($key, LOCK_SH, static function (string $path) use ($default): mixed {
            $json = @file_get_contents($path);
            if ($json === false) {
                return $default;
            }
            try {
                $entry = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return $default;
            }
            if (
                !is_array($entry) || ($entry['version'] ?? null) !== 1
                || !isset($entry['expires']) || !is_int($entry['expires']) && !is_float($entry['expires'])
                || !is_finite((float) $entry['expires']) || $entry['expires'] < 0
                || !array_key_exists('value', $entry)
                || ($entry['expires'] !== 0 && $entry['expires'] <= microtime(true))
            ) {
                return $default;
            }
            return $entry['value'];
        });
    }

    /** Values round-trip as JSON data (objects decode to associative arrays); TTL 0 never expires. */
    public function set(string $key, mixed $value, int $ttl = 0): void
    {
        if ($ttl < 0) {
            throw new InvalidArgumentException('Cache TTL must not be negative.');
        }
        $json = json_encode([
            'version' => 1,
            'expires' => $ttl === 0 ? 0 : microtime(true) + $ttl,
            'value' => $value,
        ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        $this->withLock($key, LOCK_EX, function (string $path) use ($json): void {
            $temporary = tempnam($this->directory, '.write-');
            if ($temporary === false) {
                throw new RuntimeException('Cannot create temporary Yii3 cache file.');
            }
            try {
                if (@file_put_contents($temporary, $json) !== strlen($json) || !@rename($temporary, $path)) {
                    throw new RuntimeException('Cannot write Yii3 cache entry.');
                }
            } finally {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        });
    }

    public function delete(string $key): void
    {
        $this->withLock($key, LOCK_EX, static function (string $path): void {
            if (is_file($path) && !@unlink($path)) {
                throw new RuntimeException('Cannot delete Yii3 cache entry.');
            }
        });
    }

    private function withLock(string $key, int $operation, callable $callback): mixed
    {
        $path = $this->directory . '/' . hash('sha256', $key);
        $handle = @fopen($path . '.lock', 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Cannot open Yii3 cache lock.');
        }
        try {
            if (!flock($handle, $operation)) {
                throw new RuntimeException('Cannot acquire Yii3 cache lock.');
            }
            try {
                return $callback($path . '.json');
            } finally {
                flock($handle, LOCK_UN);
            }
        } finally {
            fclose($handle);
        }
    }
}
