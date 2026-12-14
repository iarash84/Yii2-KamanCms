<?php

declare(strict_types=1);

namespace Kaman\Yii3\Infrastructure;

use RuntimeException;

final class Environment
{
    public static function database(): array
    {
        $prefix = getenv('STAGE06_DB_NAME') !== false ? 'STAGE06_' : 'STAGE05_';
        $values = [];
        foreach (['HOST', 'PORT', 'NAME', 'USER', 'PASSWORD'] as $key) {
            $value = getenv($prefix . 'DB_' . $key);
            if ($value === false || ($key !== 'PASSWORD' && $value === '')) {
                throw new RuntimeException('Explicit isolated database configuration is required.');
            }
            $values[$key] = $value;
        }
        if ($values['HOST'] !== '127.0.0.1' || $values['PORT'] !== '13362'
            || !preg_match('/^' . strtolower(rtrim($prefix, '_')) . '_[a-z0-9_]+$/D', $values['NAME'])) {
            throw new RuntimeException('Only the dedicated isolated loopback database is allowed.');
        }
        return $values;
    }
}
