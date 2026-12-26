<?php

declare(strict_types=1);

namespace Kaman\Yii3\Rbac;

use Stringable;
use Yiisoft\Access\AccessCheckerInterface;

/** Authorization only: callers must still enforce HTTP verbs, CSRF and resource existence. */
final readonly class RouteAuthorization
{
    public const ACTIONS = [
        'about' => ['index'],
        'audit' => ['index'],
        'backup' => ['index', 'create', 'restore'],
        'blog' => ['index', 'view', 'category', 'create', 'update', 'delete'],
        'carousel' => ['index', 'create', 'update', 'reorder', 'delete'],
        'category' => ['index', 'update', 'delete'],
        'contact' => ['index', 'view', 'detail', 'create', 'delete'],
        'dashboard' => ['index', 'layout'],
        'export' => ['index', 'download'],
        'faqs' => ['index', 'create', 'update', 'delete', 'reorder'],
        'home-section' => ['index', 'create', 'update', 'delete', 'organize'],
        'media' => ['index', 'update-alt', 'delete-selected', 'delete'],
        'menu' => ['index', 'create', 'update', 'delete'],
        'notification' => ['index', 'mark-all-read'],
        'opportunity' => ['index', 'view', 'detail', 'download', 'create', 'delete'],
        'order' => ['index', 'view', 'detail', 'create', 'delete'],
        'page' => ['index', 'create', 'update', 'delete'],
        'sample' => ['index', 'create', 'update', 'delete'],
        'setting' => ['index', 'about', 'social', 'home', 'system', 'email', 'maintenance', 'date-format', 'flush', 'clear'],
        'user' => ['index', 'update', 'profile', 'change', 'log', 'delete'],
    ];

    public function __construct(private AccessCheckerInterface $access)
    {
    }

    public static function requiredPermission(string $controller, string $action): ?string
    {
        if (!in_array($action, self::ACTIONS[$controller] ?? [], true)) {
            return null;
        }
        return match ($controller) {
            'dashboard', 'about' => 'accessAdmin',
            'user' => in_array($action, ['profile', 'change'], true) ? 'accessAdmin' : 'manageUsers',
            'notification', 'contact', 'order' => 'viewSubmissions',
            'opportunity' => $action === 'download' ? 'downloadResumes' : 'viewSubmissions',
            'menu' => 'manageMenus',
            'page' => 'managePages',
            'media' => 'manageMedia',
            'audit' => 'viewAudit',
            'export' => 'exportData',
            'backup' => 'manageBackup',
            'setting' => in_array($action, ['index', 'about', 'home', 'social'], true) ? 'manageSettings' : 'manageSystem',
            default => 'manageContent',
        };
    }

    /** Pass the resolved target ID for profile/change; omitted means the caller binds the current identity. */
    public function allows(
        int|string|Stringable|null $userId,
        string $controller,
        string $action,
        int|string|null $targetUserId = null,
        array $parameters = [],
    ): bool {
        $permission = self::requiredPermission($controller, $action);
        if ($userId === null || $permission === null) {
            return false;
        }
        if (
            $controller === 'user' && in_array($action, ['profile', 'change'], true)
            && $targetUserId !== null && (string) $targetUserId !== (string) $userId
        ) {
            return false;
        }
        return $this->access->userHasPermission($userId, 'accessAdmin', $parameters)
            && ($permission === 'accessAdmin' || $this->access->userHasPermission($userId, $permission, $parameters));
    }
}
