<?php

declare(strict_types=1);

// Runs historical migrations in Yii2 only, never through the Yii3 autoloader.
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');
require $root . '/vendor/yiisoft/yii2/Yii.php';
require $root . '/common/config/bootstrap.php';
$name = getenv('STAGE06_DB_NAME');
if (getenv('STAGE06_ISOLATED_TARGET') !== '1' || !is_string($name) || !preg_match('/^stage06_[a-f0-9]{16}_[ab]$/D', $name)) {
    throw new RuntimeException('Refusing unowned migration target.');
}
$db = new yii\db\Connection([
    'dsn' => "mysql:host=127.0.0.1;port=13362;dbname=$name;charset=utf8mb4",
    'username' => getenv('STAGE06_DB_USER'),
    'password' => getenv('STAGE06_DB_PASSWORD'),
]);
$expected = 'c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db';
if (strtolower(rtrim(str_replace('\\', '/', (string) $db->createCommand('SELECT @@datadir')->queryScalar()), '/')) !== $expected) {
    throw new RuntimeException('Unexpected MySQL data directory.');
}
$app = new yii\console\Application([
    'id' => 'stage06-migrations',
    'basePath' => $root,
    'runtimePath' => getenv('STAGE06_RUNTIME'),
    'components' => [
        'db' => $db,
        'cache' => ['class' => yii\caching\ArrayCache::class],
        'authManager' => ['class' => yii\rbac\DbManager::class],
    ],
    'controllerMap' => [
        'migrate' => [
            'class' => yii\console\controllers\MigrateController::class,
            'migrationPath' => $root . '/console/migrations',
            'interactive' => false,
            'color' => false,
        ],
    ],
]);
exit($app->runAction('migrate/up', ['interactive' => false]));
