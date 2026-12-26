<?php

declare(strict_types=1);

namespace Kaman\Yii3\Rbac;

use LogicException;
use Yiisoft\Rbac\Assignment;
use Yiisoft\Rbac\SimpleAssignmentsStorage;

final class ReadOnlyAssignmentsStorage extends SimpleAssignmentsStorage
{
    public function __construct(array $assignments)
    {
        foreach ($assignments as $assignment) {
            parent::add($assignment);
        }
    }

    public function add(Assignment $assignment): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function renameItem(string $oldName, string $newName): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function remove(string $itemName, string $userId): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function removeByUserId(string $userId): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function removeByItemName(string $itemName): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
    public function clear(): void
    {
        throw new LogicException('Stage 05 RBAC is read-only.');
    }
}
