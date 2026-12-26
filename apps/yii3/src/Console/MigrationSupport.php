<?php

declare(strict_types=1);

namespace Kaman\Yii3\Console;

use PDO;
use RuntimeException;

final class MigrationSupport
{
    public static function addAuthItem(PDO $db, string $name, int $type, ?string $description = null): void
    {
        $now = time();
        $statement = $db->prepare(
            'INSERT INTO auth_item (name, type, description, created_at, updated_at) '
            . 'SELECT :name, :type, :description, :time, :time2 FROM DUAL '
            . 'WHERE NOT EXISTS (SELECT 1 FROM auth_item WHERE name = :check_name)',
        );
        $statement->execute([
            ':name' => $name, ':type' => $type, ':description' => $description,
            ':time' => $now, ':time2' => $now, ':check_name' => $name,
        ]);
    }

    public static function addChild(PDO $db, string $parent, string $child): void
    {
        $statement = $db->prepare(
            'INSERT INTO auth_item_child (parent, child) '
            . 'SELECT :parent, :child FROM DUAL '
            . 'WHERE NOT EXISTS (SELECT 1 FROM auth_item_child WHERE parent = :check_parent AND child = :check_child)',
        );
        $statement->execute([
            ':parent' => $parent, ':child' => $child,
            ':check_parent' => $parent, ':check_child' => $child,
        ]);
    }

    public static function hasColumn(PDO $db, string $table, string $column): bool
    {
        $statement = $db->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        );
        $statement->execute([':table' => $table, ':column' => $column]);
        return (int) $statement->fetchColumn() > 0;
    }

    public static function dropColumnIfExists(PDO $db, string $table, string $column): void
    {
        if (self::hasColumn($db, $table, $column)) {
            $db->exec('ALTER TABLE `' . $table . '` DROP COLUMN `' . $column . '`');
        }
    }

    /** Keeps the initial installation administrator on superAdmin only as the historical migrations do. */
    public static function repairSingleAdministrator(PDO $db, bool $forceOnlySuperAdmin): void
    {
        $users = $db->query('SELECT id FROM user WHERE status = 10 ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        if (count($users) !== 1) {
            return;
        }
        $userId = (int) $users[0];
        $roles = $db->prepare(
            'SELECT a.item_name FROM auth_assignment a '
            . 'JOIN auth_item i ON i.name = a.item_name AND i.type = 1 '
            . 'WHERE a.user_id = :id ORDER BY a.item_name',
        );
        $roles->execute([':id' => $userId]);
        $assigned = $roles->fetchAll(PDO::FETCH_COLUMN);
        if (!$forceOnlySuperAdmin && in_array('superAdmin', $assigned, true)) {
            return;
        }
        if ($forceOnlySuperAdmin && $assigned === ['superAdmin']) {
            return;
        }
        $role = $db->query("SELECT name FROM auth_item WHERE name = 'superAdmin' AND type = 1")->fetchColumn();
        if ($role === false) {
            throw new RuntimeException('The superAdmin RBAC role is missing.');
        }
        $delete = $db->prepare('DELETE FROM auth_assignment WHERE user_id = :id');
        $delete->execute([':id' => $userId]);
        $insert = $db->prepare('INSERT INTO auth_assignment (item_name, user_id, created_at) VALUES (:role, :id, :time)');
        $insert->execute([':role' => 'superAdmin', ':id' => $userId, ':time' => time()]);
    }
}
