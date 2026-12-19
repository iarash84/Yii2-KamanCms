<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

final class AdminRoute
{
    private const LEGACY = [
        'page-edit-form' => ['page', 'update'],
        'page-edit-submit' => ['page', 'update'],
    ];

    /** @return array{0: string, 1: string}|null */
    public static function resolve(?string $name): ?array
    {
        if ($name === null || $name === '') {
            return null;
        }
        if (isset(self::LEGACY[$name])) {
            return self::LEGACY[$name];
        }
        if (preg_match('/^admin-([a-z][a-z-]*)-(index|create|update|delete|view|category|reorder|organize|layout)-(?:get|post)$/', $name, $match) === 1) {
            return [$match[1], $match[2]];
        }

        return null;
    }
}
