<?php

declare(strict_types=1);

namespace Kaman\Yii3\Config;

use RuntimeException;

final class RuntimePath
{
    public static function resolve(string $rootPath): string
    {
        $configured = getenv('STAGE12_RUNTIME_PATH');
        $requiredPrefix = 'stage12-';
        if ($configured === false || $configured === '') {
            $configured = getenv('STAGE05_RUNTIME_PATH');
            $requiredPrefix = 'stage05-';
        }
        if ($configured === false || $configured === '') {
            return $rootPath . '/runtime';
        }

        $temporaryRoot = realpath(sys_get_temp_dir());
        $resolved = realpath($configured);
        if ($resolved === false) {
            $parent = realpath(dirname($configured));
            if ($parent !== false) {
                $resolved = rtrim($parent, '\\/') . DIRECTORY_SEPARATOR . basename($configured);
            }
        }
        $prefix = $temporaryRoot === false ? '' : rtrim($temporaryRoot, '\\/') . DIRECTORY_SEPARATOR;
        if (
            $resolved === false
            || $prefix === ''
            || !str_starts_with(strtolower($resolved), strtolower($prefix))
            || !str_starts_with(strtolower(basename($resolved)), $requiredPrefix)
        ) {
            throw new RuntimeException('Configured Yii3 runtime must be a dedicated ' . rtrim($requiredPrefix, '-') . ' directory in the system temp area.');
        }

        return $resolved;
    }
}
