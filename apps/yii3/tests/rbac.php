<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Kaman\Yii3\Rbac\ReadOnlyAssignmentsStorage;
use Kaman\Yii3\Rbac\ReadOnlyItemsStorage;
use Yiisoft\Rbac\Assignment;
use Yiisoft\Rbac\Manager;
use Yiisoft\Rbac\Permission;
use Yiisoft\Rbac\Role;

$role = new Role('editor');
$permission = new Permission('managePages');
$items = new ReadOnlyItemsStorage([$role, $permission], [['editor', 'managePages']]);
$assignments = new ReadOnlyAssignmentsStorage([new Assignment('1', 'editor', 1)]);
$manager = new Manager($items, $assignments);
if (!$manager->userHasPermission('1', 'managePages') || $manager->userHasPermission('2', 'managePages')) {
    throw new RuntimeException('Native RBAC inheritance/denial failed.');
}
$mutations = [
    fn() => $items->add($role),
    fn() => $items->addChild('editor', 'managePages'),
    fn() => $items->removeChild('editor', 'managePages'),
    fn() => $items->removeChildren('editor'),
    fn() => $items->remove('editor'),
    fn() => $items->update('editor', $role),
    fn() => $items->clear(),
    fn() => $items->clearPermissions(),
    fn() => $items->clearRoles(),
    fn() => $assignments->add(new Assignment('2', 'editor', 1)),
    fn() => $assignments->renameItem('editor', 'admin'),
    fn() => $assignments->remove('editor', '1'),
    fn() => $assignments->removeByUserId('1'),
    fn() => $assignments->removeByItemName('editor'),
    fn() => $assignments->clear(),
];
foreach ($mutations as $mutation) {
    try {
        $mutation();
    } catch (LogicException) {
        continue;
    }
    throw new RuntimeException('Read-only RBAC accepted a mutation.');
}
if (!$manager->userHasPermission('1', 'managePages') || $manager->userHasPermission('2', 'managePages')) {
    throw new RuntimeException('Rejected mutations changed the RBAC snapshot.');
}
echo "17 RBAC checks passed: inheritance, denial, 15 rejected mutations, unchanged snapshot.\n";
