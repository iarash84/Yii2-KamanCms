<?php

declare(strict_types=1);

namespace Kaman\Yii3\Rbac;

use RuntimeException;
use Stringable;
use Yiisoft\Access\AccessCheckerInterface;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Rbac\Assignment;
use Yiisoft\Rbac\Permission;
use Yiisoft\Rbac\Role;

final class Yii2RbacBridge implements AccessCheckerInterface
{
    /**
     * @param array<class-string, callable> $ruleHandlers Native ports keyed by the exact serialized Yii2 rule class.
     * Each handler receives user ID, Yii2-shaped item attributes, request parameters and stored rule properties.
     * @param list<string> $defaultRoles Yii2 applies these to guests AND authenticated users.
     */
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly array $ruleHandlers = [],
        private readonly array $defaultRoles = ['guest'],
    ) {
    }

    public function userHasPermission(
        int|string|Stringable|null $userId,
        string $permissionName,
        array $parameters = [],
    ): bool {
        // Reload on every check: a long-lived service must not retain revoked assignments or changed rules.
        $itemList = [];
        $attributes = [];
        $edges = [];
        $parents = [];
        foreach ($this->db->createCommand('SELECT * FROM auth_item ORDER BY name')->queryAll() as $row) {
            $item = match ((int) $row['type']) {
                1 => new Role((string) $row['name']),
                2 => new Permission((string) $row['name']),
                default => throw new RuntimeException('Unsupported Yii2 RBAC item type.'),
            };
            $itemList[$item->getName()] = $item->withRuleName($row['rule_name']);
            $row['type'] = (int) $row['type'];
            $row['data'] = $row['data'] === null ? null : @unserialize($this->blob($row['data']), ['allowed_classes' => false]);
            $attributes[$item->getName()] = $row;
        }

        foreach (
            $this->db->createCommand(
                'SELECT parent, child FROM auth_item_child ORDER BY parent, child',
            )->queryAll() as $row
        ) {
            $parent = (string) $row['parent'];
            $child = (string) $row['child'];
            if (!isset($itemList[$parent], $itemList[$child])) {
                throw new RuntimeException('Yii2 RBAC hierarchy references an unknown item.');
            }
            $edges[] = [$parent, $child];
            $parents[$child][] = $parent;
        }

        $items = new ReadOnlyItemsStorage($itemList, $edges);
        $assignmentList = [];
        foreach (
            $this->db->createCommand(
                'SELECT item_name, user_id, created_at FROM auth_assignment ORDER BY user_id, item_name',
            )->queryAll() as $row
        ) {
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
        $id = $userId === null ? null : (string) $userId;
        $assigned = $id === null ? [] : $assignments->getByUserId($id);
        $rules = [];
        foreach ($this->db->createCommand('SELECT name, data FROM auth_rule')->queryAll() as $row) {
            $rules[$row['name']] = $row['data'];
        }
        // Yii2 checks the requested item's rule before assignments, then walks parents (OR branches).
        $check = function (string $name, array $path = []) use (&$check, $items, $attributes, $parents, $assigned, $rules, $id, $parameters): bool {
            $item = $items->get($name);
            if ($item === null || isset($path[$name])) {
                return false;
            }
            $path[$name] = true;
            $ruleName = $item->getRuleName();
            if ($ruleName !== null) {
                if (!isset($rules[$ruleName])) {
                    throw new RuntimeException('Missing Yii2 RBAC rule: ' . $ruleName);
                }
                // Never instantiate objects or run wakeup/autoload hooks from database serialization.
                $rule = @unserialize($this->blob($rules[$ruleName]), ['allowed_classes' => false]);
                $properties = is_object($rule) ? (array) $rule : [];
                $class = $properties['__PHP_Incomplete_Class_Name'] ?? '';
                unset($properties['__PHP_Incomplete_Class_Name']);
                if (!isset($this->ruleHandlers[$class]) || ($properties['name'] ?? null) !== $ruleName) {
                    throw new RuntimeException('Unsupported or invalid Yii2 RBAC rule: ' . $ruleName);
                }
                if (!(($this->ruleHandlers[$class])($id, $attributes[$name], $parameters, $properties))) {
                    return false;
                }
            }
            if (isset($assigned[$name]) || in_array($name, $this->defaultRoles, true)) {
                return true;
            }
            foreach ($parents[$name] ?? [] as $parent) {
                if ($check($parent, $path)) {
                    return true;
                }
            }
            return false;
        };
        return $check($permissionName);
    }

    private function blob(mixed $value): string
    {
        return is_resource($value) ? (string) stream_get_contents($value) : (string) $value;
    }
}
