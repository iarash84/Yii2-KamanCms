<?php

declare(strict_types=1);

const STAGE05_HELPERS_ONLY = true;
require __DIR__ . '/contract.php';
require dirname(__DIR__) . '/vendor/autoload.php';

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

$checks = 0;
function rbacCheck(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
}
function rbacYii2(string $mode, array $requests = []): string
{
    $process = proc_open([PHP_BINARY, __DIR__ . '/rbac-yii2.php', $mode],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 3));
    if (!is_resource($process)) {
        throw new RuntimeException('Cannot start actual Yii2 comparator.');
    }
    fwrite($pipes[0], json_encode($requests, JSON_THROW_ON_ERROR));
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException($out . $err);
    }
    return $out;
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

// Same helper and exact guard as auth-http.php, BEFORE creating any schema/runtime.
putenv('STAGE05_ISOLATED_TARGET=1');
putenv('STAGE05_ADMIN_DSN=mysql:host=127.0.0.1;port=13362;charset=utf8mb4');
putenv('STAGE05_ADMIN_USER=root');
putenv('STAGE05_ADMIN_PASSWORD=');
$admin = stage05ValidateTarget();
$token = bin2hex(random_bytes(8));
$name = 'stage05_rbac_' . $token;
$runtime = stage05CreateRuntime('stage05-rbac-', $token);
putenv('STAGE07_RBAC_DB=' . $name);
putenv('STAGE07_RBAC_RUNTIME=' . $runtime);
$db = null;
try {
    $admin->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    rbacCheck(str_contains(rbacYii2('migrate'), 'Migrated up successfully.'), 'historical migration command');
    $seed = rbacYii2('seed');
    rbacCheck(str_contains($seed, 'Synthetic RBAC fixtures seeded.'), 'actual historical migrations and seed: ' . $seed);
    $versions = $admin->query("SELECT version FROM `$name`.migration WHERE version <> 'm000000_000000_base'")->fetchAll(PDO::FETCH_COLUMN);
    $expectedVersions = array_map(static fn(string $f): string => basename($f, '.php'), glob(dirname(__DIR__, 3) . '/console/migrations/m*.php'));
    sort($versions);
    sort($expectedVersions);
    rbacCheck($versions === $expectedVersions, 'all historical migrations ran');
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
    $items = $admin->query("SELECT name FROM `$name`.auth_item ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    $requests = [];
    foreach ([null, '1', '2', '3', '4', '5', '6', '7', '8', '999', '0', ''] as $id) {
        foreach ([...$items, 'unknown', '__deny_unmapped_admin_action__'] as $item) {
            foreach ([[], ['owner_id' => $id, 'gate' => true], ['owner_id' => 'other', 'gate' => true], ['owner_id' => $id, 'gate' => false]] as $params) {
                $requests[] = [$id, $item, $params];
            }
        }
    }
    $yii2 = json_decode(rbacYii2('compare', $requests), true, 512, JSON_THROW_ON_ERROR);
    foreach ($requests as $i => [$id, $permission, $params]) {
        rbacCheck($bridge->userHasPermission($id, $permission, $params) === $yii2[$i], 'Yii2 parity ' . json_encode($requests[$i]));
    }
    $decisionCount = count($requests);
    rbacCheck($bridge->userHasPermission(null, 'fixtureDefault') && $bridge->userHasPermission('999', 'fixtureDefault'), 'default guest role applies to everyone');
    rbacCheck($bridge->userHasPermission('5', 'editor') && !$bridge->userHasPermission('3', 'admin'), 'inherited role-name compatibility');
    rbacCheck($bridge->userHasPermission('6', 'manageUsers') && !$route->allows('6', 'user', 'index'), 'direct permission does not bypass accessAdmin');
    rbacCheck($bridge->userHasPermission('7', 'fixtureOwn', ['owner_id' => '7', 'gate' => true]), 'stored permission and ancestor rules allow owner');
    rbacCheck(!$bridge->userHasPermission('7', 'fixtureOwn', ['owner_id' => '7', 'gate' => false]), 'ancestor rule denies owner');
    rbacCheck(!$bridge->userHasPermission('8', 'fixtureOwn', ['owner_id' => 'other']), 'direct permission still evaluates ownership rule');

    // Use real Yii2's private route policy as an independent permission-map oracle.
    $routeRequests = [];
    foreach (RouteAuthorization::ACTIONS as $controller => $actions) {
        $file = dirname(__DIR__, 3) . '/frontend/modules/admin/controllers/' . str_replace(' ', '', ucwords(str_replace('-', ' ', $controller))) . 'Controller.php';
        preg_match_all('/public function action([A-Z][A-Za-z0-9]*)\(/', file_get_contents($file), $matches);
        // Some Yii3 actions are pseudo-actions handled inside a Yii2 action (documented divergence).
        $pseudoActions = ['media' => ['update-alt']];
        $actualActions = array_map(static fn(string $a): string => strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $a)), $matches[1]);
        sort($actualActions);
        $expectedActions = array_values(array_diff($actions, $pseudoActions[$controller] ?? []));
        sort($expectedActions);
        rbacCheck($actualActions === $expectedActions, 'all current controller actions covered: ' . $controller);
        foreach ($actions as $action) {
            $routeRequests[] = [$controller, $action];
        }
    }
    $routePermissions = json_decode(rbacYii2('routes', $routeRequests), true, 512, JSON_THROW_ON_ERROR);
    $routeCount = 0;
    foreach ($routeRequests as $i => [$controller, $action]) {
        $permission = RouteAuthorization::requiredPermission($controller, $action);
        rbacCheck($permission === $routePermissions[$i], 'actual Yii2 route policy: ' . $controller . '/' . $action);
        $accessRequests = [];
        foreach ([null, '1', '2', '3', '4', '5', '6', '999'] as $id) {
            $accessRequests[] = [$id, 'accessAdmin', []];
            $accessRequests[] = [$id, $permission, []];
        }
        $oracle = json_decode(rbacYii2('compare', $accessRequests), true, 512, JSON_THROW_ON_ERROR);
        foreach ([null, '1', '2', '3', '4', '5', '6', '999'] as $j => $id) {
            rbacCheck($route->allows($id, $controller, $action) === ($id !== null && $oracle[$j * 2] && $oracle[$j * 2 + 1]), 'route parity ' . $controller . '/' . $action . ' user=' . ($id ?? 'guest'));
            ++$routeCount;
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
    echo "$checks RBAC DB checks passed; $decisionCount actual Yii2 DbManager decisions; $routeCount route/identity decisions; " . count($routeRequests) . ' actions; ' . count($versions) . " historical migrations; 14 current permissions.\n";
} finally {
    $db?->close();
    stage05RemoveDatabase($admin, $name);
    stage05DeleteTree($runtime);
    putenv('STAGE07_RBAC_DB');
    putenv('STAGE07_RBAC_RUNTIME');
}
