<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Kaman\Yii3\Rbac\RouteAuthorization;

final class AdminRoute
{
    private const LEGACY = [
        'page-edit-form' => ['page', 'update'],
        'page-edit-submit' => ['page', 'update'],
        'resume-download' => ['opportunity', 'download'],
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
        foreach (array_keys(RouteAuthorization::ACTIONS) as $controller) {
            $prefix = 'admin-' . $controller . '-';
            if (!str_starts_with($name, $prefix)) {
                continue;
            }
            $action = preg_replace('/-(?:get|post)$/', '', substr($name, strlen($prefix)));
            if (is_string($action) && $action !== '') {
                return [$controller, $action];
            }
        }

        return null;
    }
}
