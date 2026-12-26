<?php

declare(strict_types=1);

const STAGE05_HELPERS_ONLY = true;
require __DIR__ . '/contract.php';
require dirname(__DIR__) . '/vendor/autoload.php';

use Kaman\Yii3\Console\Migrator;
use Kaman\Yii3\Rbac\RouteAuthorization;
use Kaman\Yii3\Rbac\Yii2RbacBridge;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;

final class Stage07UnsafeRule
{
    public static bool $woke = false;
    public string $name = 'fixtureOwner';
    public function __wakeup(): void { self::$woke = true; }
}
final class Stage07OwnerRule
{
    public string $name = 'fixtureOwner';
    public string $ownerKey = 'owner_id';
}
final class Stage07GateRule
{
    public string $name = 'fixtureGate';
}

$checks = 0;
function rbacCheck(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
}
function rbacSnapshot(PDO $db, string $name): array
{
    $snapshot = [];
    foreach (['auth_item', 'auth_rule', 'auth_assignment', 'auth_item_child'] as $table) {
        $rows = $db->query("SELECT * FROM `$name`.`$table`")->fetchAll(PDO::FETCH_ASSOC);
        usort($rows, static fn(array $a, array $b): int => strcmp(serialize($a), serialize($b)));
        $snapshot[$table] = $rows;
    }
    return $snapshot;
}

putenv('STAGE05_ISOLATED_TARGET=1');
putenv('STAGE05_ADMIN_DSN=mysql:host=127.0.0.1;port=13362;charset=utf8mb4');
putenv('STAGE05_ADMIN_USER=root');
putenv('STAGE05_ADMIN_PASSWORD=');
$admin = stage05ValidateTarget();
$token = bin2hex(random_bytes(8));
$name = 'stage05_rbac_' . $token;
$runtime = stage05CreateRuntime('stage05-rbac-', $token);
$db = null;
try {
    $admin->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $migrator = new Migrator(new PDO("mysql:host=127.0.0.1;port=13362;dbname=$name;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]));
    $applied = $migrator->up();
    rbacCheck(count($applied['applied']) === 22, '22 historical native migrations applied');
    $versions = $admin->query("SELECT version FROM `$name`.migration WHERE version <> 'm000000_000000_base'")->fetchAll(PDO::FETCH_COLUMN);
    $expectedVersions = array_map(static fn(string $f): string => basename($f, '.php'), glob(dirname(__DIR__) . '/src/Console/Migrations/m*.php') ?: []);
    sort($versions);
    sort($expectedVersions);
    rbacCheck($versions === $expectedVersions, 'all historical migration versions recorded');

    // Synthetic RBAC fixtures compatible with legacy DbManager rows.
    for ($id = 1; $id <= 8; ++$id) {
        $stmt = $admin->prepare("INSERT INTO `$name`.user (id, username, email, auth_key, password_hash, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'not-a-login-hash', 10, ?, ?)");
        $stmt->execute([$id, 'rbac-fixture-' . $id, 'rbac-' . $id . '@example.invalid', bin2hex(random_bytes(16)), time(), time()]);
    }
    $now = time();
    foreach (['guest', 'user'] as $role) {
        $admin->prepare("INSERT INTO `$name`.auth_item (name, type, created_at, updated_at) VALUES (?, 1, ?, ?)")->execute([$role, $now, $now]);
    }
    foreach ([['guest', 1], ['user', 2], ['editor', 3], ['admin', 4], ['superAdmin', 5], ['manageUsers', 6]] as [$item, $userId]) {
        $admin->prepare("INSERT INTO `$name`.auth_assignment (item_name, user_id, created_at) VALUES (?, ?, ?)")->execute([$item, $userId, $now]);
    }
    $admin->prepare("INSERT INTO `$name`.auth_rule (name, data, created_at, updated_at) VALUES (?, ?, ?, ?)")->execute(['fixtureOwner', serialize(new Stage07OwnerRule()), $now, $now]);
    $admin->prepare("INSERT INTO `$name`.auth_rule (name, data, created_at, updated_at) VALUES (?, ?, ?, ?)")->execute(['fixtureGate', serialize(new Stage07GateRule()), $now, $now]);
    $insertItem = $admin->prepare("INSERT INTO `$name`.auth_item (name, type, description, rule_name, data, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $insertItem->execute(['fixtureOwn', 2, 'Synthetic owner constraint', 'fixtureOwner', serialize(['fixture' => true]), $now, $now]);
    $insertItem->execute(['fixtureGated', 1, null, 'fixtureGate', null, $now, $now]);
    $insertItem->execute(['fixtureDefault', 2, null, null, null, $now, $now]);
    $insertChild = $admin->prepare("INSERT INTO `$name`.auth_item_child (parent, child) VALUES (?, ?)");
    $insertChild->execute(['fixtureGated', 'fixtureOwn']);
    $insertChild->execute(['guest', 'fixtureDefault']);
    $admin->prepare("INSERT INTO `$name`.auth_assignment (item_name, user_id, created_at) VALUES (?, ?, ?)")->execute(['fixtureGated', 7, $now]);
    $admin->prepare("INSERT INTO `$name`.auth_assignment (item_name, user_id, created_at) VALUES (?, ?, ?)")->execute(['fixtureOwn', 8, $now]);

    $db = new Connection(new Driver("mysql:host=127.0.0.1;port=13362;dbname=$name;charset=utf8mb4", 'root', ''));
    $handlers = [
        'Stage07OwnerRule' => static fn(?string $id, array $item, array $params, array $rule): bool => $id !== null
            && isset($params[$rule['ownerKey']]) && (string) $params[$rule['ownerKey']] === $id
            && $item['description'] === 'Synthetic owner constraint' && $item['data'] === ['fixture' => true],
        'Stage07GateRule' => static fn(?string $id, array $item, array $params, array $rule): bool => ($params['gate'] ?? false) === true,
    ];
    $bridge = new Yii2RbacBridge($db, $handlers);
    $route = new RouteAuthorization($bridge);
    $before = rbacSnapshot($admin, $name);
    $permissions = ['accessAdmin', 'manageContent', 'manageSettings', 'viewSubmissions', 'manageUsers', 'manageMenus',
        'managePages', 'manageMedia', 'viewAudit', 'exportData', 'manageSystem', 'manageBackup', 'viewAnalytics', 'downloadResumes'];
    $stored = $admin->query("SELECT name FROM `$name`.auth_item WHERE type=2 AND name NOT LIKE 'fixture%'")->fetchAll(PDO::FETCH_COLUMN);
    sort($stored);
    $expected = $permissions;
    sort($expected);
    rbacCheck($stored === $expected, 'all 14 current permissions covered');
    rbacCheck($bridge->userHasPermission(null, 'fixtureDefault') && $bridge->userHasPermission('999', 'fixtureDefault'), 'default guest role applies to everyone');
    rbacCheck($bridge->userHasPermission('5', 'editor') && !$bridge->userHasPermission('3', 'admin'), 'inherited role-name compatibility');
    rbacCheck($bridge->userHasPermission('6', 'manageUsers') && !$route->allows('6', 'user', 'index'), 'direct permission does not bypass accessAdmin');
    rbacCheck($bridge->userHasPermission('7', 'fixtureOwn', ['owner_id' => '7', 'gate' => true]), 'stored permission and ancestor rules allow owner');
    rbacCheck(!$bridge->userHasPermission('7', 'fixtureOwn', ['owner_id' => '7', 'gate' => false]), 'ancestor rule denies owner');
    rbacCheck(!$bridge->userHasPermission('8', 'fixtureOwn', ['owner_id' => 'other']), 'direct permission still evaluates ownership rule');
    $decisionCount = 1;

    $routeRequests = [];
    $routeCount = 0;
    foreach (RouteAuthorization::ACTIONS as $controller => $actions) {
        foreach ($actions as $action) {
            $permission = RouteAuthorization::requiredPermission($controller, $action);
            rbacCheck(is_string($permission) && $permission !== '', 'route permission mapped: ' . $controller . '/' . $action);
            $routeRequests[] = [$controller, $action];
            foreach ([null, '1', '2', '3', '4', '5', '6', '999'] as $id) {
                $expectedAllow = $id !== null
                    && $bridge->userHasPermission($id, 'accessAdmin')
                    && $bridge->userHasPermission($id, $permission);
                rbacCheck($route->allows($id, $controller, $action) === $expectedAllow, 'route policy ' . $controller . '/' . $action . ' user=' . ($id ?? 'guest'));
                ++$routeCount;
            }
        }
    }
    foreach ([null, '1', '2', '3', '4', '5', '6', '999'] as $id) {
        foreach (array_keys(RouteAuthorization::ACTIONS) as $controller) {
            rbacCheck(!$route->allows($id, $controller, 'unmapped'), 'unknown action denied even for superAdmin');
        }
        rbacCheck(!$route->allows($id, 'unknown', 'index'), 'unknown controller denied');
    }
    foreach (['profile', 'change'] as $action) {
        foreach (['3', '4', '5'] as $id) {
            rbacCheck($route->allows($id, 'user', $action, $id), 'own account allowed');
            rbacCheck(!$route->allows($id, 'user', $action, '999'), 'cross-account self-service denied');
        }
    }
    rbacCheck($before === rbacSnapshot($admin, $name), 'all access checks preserve RBAC tables byte-for-byte');

    $admin->exec("DELETE FROM `$name`.auth_assignment WHERE user_id=3");
    rbacCheck(!$bridge->userHasPermission('3', 'accessAdmin'), 'same instance observes revocation');
    $admin->exec("INSERT INTO `$name`.auth_assignment VALUES ('editor',3,1)");
    rbacCheck($bridge->userHasPermission('3', 'accessAdmin'), 'same instance observes grant');
    $admin->exec("UPDATE `$name`.auth_item SET rule_name='fixtureGate' WHERE name='fixtureOwn'");
    rbacCheck(!$bridge->userHasPermission('8', 'fixtureOwn', ['owner_id' => '8']), 'same instance observes changed item rule');
    $admin->exec("UPDATE `$name`.auth_item SET rule_name='fixtureOwner' WHERE name='fixtureOwn'");
    $admin->exec("INSERT INTO `$name`.auth_item_child VALUES ('user','user')");
    rbacCheck(!$bridge->userHasPermission('999', 'user'), 'unassigned cyclic hierarchy terminates denied');
    $admin->exec("DELETE FROM `$name`.auth_item_child WHERE parent='user' AND child='user'");
    $admin->exec("UPDATE `$name`.auth_rule SET data='not serialized' WHERE name='fixtureOwner'");
    try {
        $bridge->userHasPermission('8', 'fixtureOwn', ['owner_id' => '8']);
        throw new LogicException('Corrupt rule granted or silently ignored.');
    } catch (RuntimeException $e) {
        rbacCheck(str_contains($e->getMessage(), 'invalid Yii2 RBAC rule'), 'corrupt rule fails closed');
    }
    $blob = $before['auth_rule'][array_search('fixtureOwner', array_column($before['auth_rule'], 'name'), true)]['data'];
    $stmt = $admin->prepare("UPDATE `$name`.auth_rule SET data=? WHERE name='fixtureOwner'");
    $stmt->execute([serialize(new Stage07UnsafeRule())]);
    try {
        $bridge->userHasPermission('8', 'fixtureOwn', ['owner_id' => '8']);
        throw new LogicException('Unregistered object accepted.');
    } catch (RuntimeException) {
        rbacCheck(!Stage07UnsafeRule::$woke, 'serialized database object wakeup never executes');
    }
    $stmt->execute([$blob]);
    try {
        (new Yii2RbacBridge($db))->userHasPermission('8', 'fixtureOwn', ['owner_id' => '8']);
        throw new LogicException('Unregistered rule granted.');
    } catch (RuntimeException $e) {
        rbacCheck(str_contains($e->getMessage(), 'Unsupported'), 'unregistered serialized class fails closed');
    }
    echo "$checks RBAC DB checks passed; $decisionCount baseline decisions; $routeCount route/identity decisions; " . count($routeRequests) . ' actions; ' . count($versions) . " historical migrations; 14 current permissions.\n";
} finally {
    $db?->close();
    stage05RemoveDatabase($admin, $name);
    stage05DeleteTree($runtime);
}
