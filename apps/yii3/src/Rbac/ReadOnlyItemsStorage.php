<?php

declare(strict_types=1);

namespace Kaman\Yii3\Rbac;

use LogicException;
use Yiisoft\Rbac\Permission;
use Yiisoft\Rbac\Role;
use Yiisoft\Rbac\SimpleItemsStorage;

final class ReadOnlyItemsStorage extends SimpleItemsStorage
{
    public function __construct(array $items, array $edges)
    {
        foreach ($items as $item) {
            parent::add($item);
        }
        foreach ($edges as [$parent, $child]) {
            parent::addChild($parent, $child);
        }
    }

    public function add(Permission|Role $item): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function addChild(string $parentName, string $childName): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function removeChild(string $parentName, string $childName): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function removeChildren(string $parentName): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function remove(string $name): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function update(string $name, Permission|Role $item): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function clear(): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function clearPermissions(): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function clearRoles(): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
}
