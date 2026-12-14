<?php

declare(strict_types=1);

namespace Kaman\Yii3\Rbac;

use RuntimeException;
use Stringable;
use Yiisoft\Access\AccessCheckerInterface;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Rbac\Assignment;
use Yiisoft\Rbac\Item;
use Yiisoft\Rbac\Manager;
use Yiisoft\Rbac\Permission;
use Yiisoft\Rbac\Role;

final class Yii2RbacBridge implements AccessCheckerInterface
{
    private ?Manager $manager = null;

    public function __construct(private readonly ConnectionInterface $db)
    {
    }

    public function userHasPermission(
        int|string|Stringable|null $userId,
        string $permissionName,
        array $parameters = [],
    ): bool {
        return $this->manager()->userHasPermission($userId, $permissionName, $parameters);
    }

    private function manager(): Manager
    {
        if ($this->manager !== null) {
            return $this->manager;
        }

        $itemList = [];
        $edges = [];
        $rows = $this->db->createCommand(
            'SELECT name, type, rule_name FROM auth_item ORDER BY name',
        )->queryAll();

        foreach ($rows as $row) {
            if ($row['rule_name'] !== null && $row['rule_name'] !== '') {
                throw new RuntimeException('Yii2 RBAC rules are not supported by this read-only sample bridge.');
            }

            $item = match ((int) $row['type']) {
                1 => new Role((string) $row['name']),
                2 => new Permission((string) $row['name']),
                default => throw new RuntimeException('Unsupported Yii2 RBAC item type.'),
            };
            $itemList[$item->getName()] = $item;
        }

        foreach ($this->db->createCommand(
            'SELECT parent, child FROM auth_item_child ORDER BY parent, child',
        )->queryAll() as $row) {
            $parent = (string) $row['parent'];
            $child = (string) $row['child'];
            if (!isset($itemList[$parent], $itemList[$child])) {
                throw new RuntimeException('Yii2 RBAC hierarchy references an unknown item.');
            }
            $edges[] = [$parent, $child];
        }

        $items = new ReadOnlyItemsStorage($itemList, $edges);
        $assignmentList = [];
        foreach ($this->db->createCommand(
            'SELECT item_name, user_id, created_at FROM auth_assignment ORDER BY user_id, item_name',
        )->queryAll() as $row) {
            $itemName = (string) $row['item_name'];
            if (!$items->exists($itemName)) {
                throw new RuntimeException('Yii2 RBAC assignment references an unknown item.');
            }
            $assignmentList[] = new Assignment(
                (string) $row['user_id'],
                $itemName,
                (int) $row['created_at'],
            );
        }

        $assignments = new ReadOnlyAssignmentsStorage($assignmentList);
        $this->manager = new Manager($items, $assignments, enableDirectPermissions: true);

        return $this->manager;
    }
}
