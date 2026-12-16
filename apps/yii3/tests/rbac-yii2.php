<?php

declare(strict_types=1);

// Separate autoloaders: this process runs actual Yii2, never the native bridge.
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
define('YII_DEBUG', false);
define('YII_ENV', 'test');
require $root . '/vendor/yiisoft/yii2/Yii.php';
require $root . '/common/config/bootstrap.php';

final class Stage07OwnerRule extends yii\rbac\Rule
{
    public $name = 'fixtureOwner';
    public $ownerKey = 'owner_id';
    public function execute($user, $item, $params)
    {
        return $user !== null && isset($params[$this->ownerKey]) && (string) $params[$this->ownerKey] === (string) $user
            && $item->description === 'Synthetic owner constraint' && $item->data === ['fixture' => true];
    }
}
final class Stage07GateRule extends yii\rbac\Rule
{
    public $name = 'fixtureGate';
    public function execute($user, $item, $params)
    {
        return ($params['gate'] ?? false) === true;
    }
}

$name = getenv('STAGE07_RBAC_DB');
if (!is_string($name) || !preg_match('/^stage05_rbac_[a-f0-9]{16}$/D', $name)) {
    throw new RuntimeException('Refusing unowned RBAC schema.');
}
$db = new yii\db\Connection([
    'dsn' => "mysql:host=127.0.0.1;port=13362;dbname=$name;charset=utf8mb4",
    'username' => 'root', 'password' => '',
]);
$actual = strtolower(rtrim(str_replace('\\', '/', (string) $db->createCommand('SELECT @@datadir')->queryScalar()), '/'));
if ($actual !== 'c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db') {
    throw new RuntimeException('Unexpected isolated MySQL data directory.');
}
$app = new yii\console\Application([
    'id' => 'stage07-rbac', 'basePath' => $root, 'runtimePath' => getenv('STAGE07_RBAC_RUNTIME'),
    'components' => ['db' => $db, 'cache' => ['class' => yii\caching\ArrayCache::class],
        'authManager' => ['class' => yii\rbac\DbManager::class, 'defaultRoles' => ['guest']]],
    'controllerMap' => ['migrate' => ['class' => yii\console\controllers\MigrateController::class,
        'migrationPath' => $root . '/console/migrations', 'interactive' => false, 'color' => false]],
]);
$app->errorHandler->unregister();
$auth = $app->authManager;
if (($argv[1] ?? '') === 'migrate') {
    exit($app->runAction('migrate/up', ['interactive' => false]));
}
if (($argv[1] ?? '') === 'seed') {
    for ($id = 1; $id <= 8; ++$id) {
        $db->createCommand()->insert('user', [
            'id' => $id, 'username' => 'rbac-fixture-' . $id, 'email' => 'rbac-' . $id . '@example.invalid',
            'auth_key' => bin2hex(random_bytes(16)), 'password_hash' => 'not-a-login-hash',
            'status' => 10, 'created_at' => time(), 'updated_at' => time(),
        ])->execute();
    }
    foreach (['guest', 'user'] as $role) {
        if ($auth->getRole($role) === null) {
            $auth->add($auth->createRole($role));
        }
    }
    foreach (['guest', 'user', 'editor', 'admin', 'superAdmin'] as $i => $role) {
        $auth->assign($auth->getRole($role), (string) ($i + 1));
    }
    $auth->assign($auth->getPermission('manageUsers'), '6'); // direct permission without accessAdmin
    $auth->add(new Stage07OwnerRule());
    $auth->add(new Stage07GateRule());
    $own = $auth->createPermission('fixtureOwn');
    $own->ruleName = 'fixtureOwner';
    $own->description = 'Synthetic owner constraint';
    $own->data = ['fixture' => true];
    $auth->add($own);
    $gate = $auth->createRole('fixtureGated');
    $gate->ruleName = 'fixtureGate';
    $auth->add($gate);
    $auth->addChild($gate, $own);
    $auth->assign($gate, '7');
    $auth->assign($own, '8');
    $public = $auth->createPermission('fixtureDefault');
    $auth->add($public);
    $auth->addChild($auth->getRole('guest'), $public);
    echo "Synthetic RBAC fixtures seeded.\n";
    exit(0);
}
$requests = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$results = [];
if (($argv[1] ?? '') === 'routes') {
    $module = new frontend\modules\admin\Module('admin');
    $method = new ReflectionMethod($module, 'requiredPermission');
    foreach ($requests as [$controller, $action]) {
        $results[] = $method->invoke($module, $controller, $action);
    }
    echo json_encode($results, JSON_THROW_ON_ERROR);
    exit(0);
}
foreach ($requests as [$id, $permission, $params]) {
    try {
        $results[] = $auth->checkAccess($id, $permission, $params);
    } catch (Throwable) {
        $results[] = 'error';
    }
}
echo json_encode($results, JSON_THROW_ON_ERROR);
