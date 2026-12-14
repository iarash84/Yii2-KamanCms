<?php

declare(strict_types=1);

namespace Kaman\Yii3\Config;

use RuntimeException;

final class RuntimePath
{
    public static function resolve(string $rootPath): string
    {
        $configured = getenv('STAGE05_RUNTIME_PATH');
        if ($configured === false || $configured === '') {
            return $rootPath . '/runtime';
        }

        $temporaryRoot = realpath(sys_get_temp_dir());
        $resolved = realpath($configured);
        $prefix = $temporaryRoot === false ? '' : rtrim($temporaryRoot, '\\/') . DIRECTORY_SEPARATOR;
        if (
            $resolved === false
            || $prefix === ''
            || !str_starts_with(strtolower($resolved), strtolower($prefix))
            || !str_starts_with(strtolower(basename($resolved)), 'stage05-')
        ) {
            throw new RuntimeException('Configured Yii3 runtime must be a dedicated stage05 directory in the system temp area.');
        }

        return $resolved;
    }
}
