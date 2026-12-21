<?php

declare(strict_types=1);

namespace Kaman\Yii3\Infrastructure;

use RuntimeException;

final class Environment
{
    public static function rootPath(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function envFilePath(?string $rootPath = null): string
    {
        $configured = trim((string) getenv('APP_ENV_FILE'));
        if ($configured !== '') {
            return $configured;
        }
        return rtrim($rootPath ?? self::rootPath(), '/\\') . '/.env';
    }

    /** Loads a Yii2-compatible .env without overriding variables already set by the process. */
    public static function loadEnvFile(?string $path = null): ?string
    {
        $path ??= self::envFilePath();
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = array_map('trim', explode('=', $line, 2));
            if (!preg_match('/^[A-Z_][A-Z0-9_]*$/', $name) || getenv($name) !== false) {
                continue;
            }
            if (strlen($value) >= 2 && $value[0] === '"' && str_ends_with($value, '"')) {
                $value = stripcslashes(substr($value, 1, -1));
            } elseif (strlen($value) >= 2 && $value[0] === "'" && str_ends_with($value, "'")) {
                $value = substr($value, 1, -1);
            }
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
        return $path;
    }

    /** @return array{HOST: string, PORT: string, NAME: string, USER: string, PASSWORD: string} */
    public static function database(): array
    {
        if (getenv('STAGE06_DB_NAME') !== false) {
            return self::isolatedDatabase('STAGE06');
        }
        if (getenv('STAGE05_DB_NAME') !== false) {
            return self::isolatedDatabase('STAGE05');
        }
        self::loadEnvFile();
        $values = [];
        foreach (['HOST', 'PORT', 'NAME', 'USER', 'PASSWORD'] as $key) {
            $value = getenv('DB_' . $key);
            if ($value === false || ($key !== 'PASSWORD' && $value === '')) {
                throw new RuntimeException('Database configuration is missing. Set DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASSWORD.');
            }
            $values[$key] = (string) $value;
        }
        return $values;
    }

    /** @return array{HOST: string, PORT: string, NAME: string, USER: string, PASSWORD: string} */
    private static function isolatedDatabase(string $prefix): array
    {
        $values = [];
        foreach (['HOST', 'PORT', 'NAME', 'USER', 'PASSWORD'] as $key) {
            $value = getenv($prefix . '_DB_' . $key);
            if ($value === false || ($key !== 'PASSWORD' && $value === '')) {
                throw new RuntimeException('Explicit isolated database configuration is required.');
            }
            $values[$key] = $value;
        }
        if (
            $values['HOST'] !== '127.0.0.1' || $values['PORT'] !== '13362'
            || !preg_match('/^' . strtolower($prefix) . '_[a-z0-9_]+$/D', $values['NAME'])
        ) {
            throw new RuntimeException('Only the dedicated isolated loopback database is allowed.');
        }
        return $values;
    }

    public static function pdo(?array $database = null): \PDO
    {
        $env = $database ?? self::database();
        $pdo = new \PDO(
            "mysql:host={$env['HOST']};port={$env['PORT']};dbname={$env['NAME']};charset=utf8mb4",
            $env['USER'],
            $env['PASSWORD'],
            [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00', SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'",
            ],
        );
        return $pdo;
    }

    public static function analyticsQueuePath(?string $rootPath = null, ?string $configured = null): string
    {
        $configured ??= trim((string) getenv('APP_ANALYTICS_QUEUE_PATH'));
        if ($configured === '') {
            return rtrim($rootPath ?? self::rootPath(), '/\\') . '/storage/analytics-queue';
        }
        if ($configured[0] === '/' || preg_match('/^[A-Za-z]:[\\\\\\/]/', $configured) === 1) {
            return rtrim($configured, '/\\');
        }
        return rtrim($rootPath ?? self::rootPath(), '/\\') . '/' . ltrim($configured, '/\\');
    }
}
