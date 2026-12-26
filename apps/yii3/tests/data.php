<?php

declare(strict_types=1);

// Standalone/offline. Opt in with STAGE06_ISOLATED_TARGET=1 on the dedicated instance only.
require dirname(__DIR__) . '/vendor/autoload.php';

use Kaman\Yii3\Console\Migrator;
use Kaman\Yii3\Content\PageEditForm;
use Kaman\Yii3\Content\PageRepository;
use Kaman\Yii3\Infrastructure\DataCompatibility;
use Kaman\Yii3\Infrastructure\SystemSettings;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;
use Yiisoft\Security\Crypt;

$root = dirname(__DIR__, 3);
$checks = 0;
function stage06Check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
}
function stage06Process(array $arguments, array $environment): string
{
    global $root;
    $process = proc_open(array_merge([PHP_BINARY], $arguments), [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $root, array_merge(getenv(), $environment));
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start isolated PHP process.');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $status = proc_close($process);
    echo $output;
    stage06Check($status === 0, 'child process ' . basename($arguments[0]) . ' exit=' . $status);
    return $output;
}
function stage06Schema(PDO $db, string $name): array
{
    $result = [];
    foreach ($db->query("SHOW TABLES FROM `$name`")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $ddl = $db->query("SHOW CREATE TABLE `$name`.`$table`")->fetch(PDO::FETCH_NUM)[1];
        $ddl = str_replace('`' . $name . '`.', '', $ddl);
        $ddl = str_replace(' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', ' COLLATE utf8mb4_unicode_ci', $ddl);
        $result[$table] = preg_replace('/ AUTO_INCREMENT=\d+/', '', $ddl);
    }
    ksort($result);
    return $result;
}
function stage06Remove(string $path): void
{
    if (is_dir($path)) {
        foreach (new FilesystemIterator($path) as $item) {
            stage06Remove($item->getPathname());
        }
        rmdir($path);
    } elseif (is_file($path)) {
        unlink($path);
    }
}

if (getenv('STAGE06_ISOLATED_TARGET') !== '1') {
    fwrite(STDERR, "Refusing DB access: set STAGE06_ISOLATED_TARGET=1 for the dedicated loopback test instance.\n");
    exit(2);
}
$admin = new PDO('mysql:host=127.0.0.1;port=13362;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
$admin->exec("SET time_zone = '+00:00'");
$expected = getenv('STAGE05_EXPECTED_DATADIR') ?: 'c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db';
$actual = strtolower(rtrim(str_replace('\\', '/', (string) $admin->query('SELECT @@datadir')->fetchColumn()), '/'));
stage06Check($actual === strtolower(rtrim(str_replace('\\', '/', (string) $expected), '/')), 'dedicated MySQL @@datadir');
$clientHost = (string) $admin->query("SELECT SUBSTRING_INDEX(USER(), '@', -1)")->fetchColumn();
stage06Check($clientHost !== '' && preg_match('/^[A-Za-z0-9_.:%-]+$/', $clientHost) === 1, 'dedicated MySQL client host detected');
$quotedHost = $admin->quote($clientHost);
$token = bin2hex(random_bytes(8));
$names = ['stage06_' . $token . '_a', 'stage06_' . $token . '_b'];
$users = ['s06_' . $token . '_a', 's06_' . $token . '_b'];
$password = bin2hex(random_bytes(24));
$runtime = sys_get_temp_dir() . '/stage06-data-' . $token;
mkdir($runtime, 0700);
$ownedDatabases = $ownedUsers = $connections = [];
$environment = [
    'STAGE06_ISOLATED_TARGET' => '1', 'STAGE06_DB_HOST' => '127.0.0.1', 'STAGE06_DB_PORT' => '13362',
    'STAGE06_DB_NAME' => $names[0], 'STAGE06_DB_USER' => $users[0], 'STAGE06_DB_PASSWORD' => $password,
    'STAGE06_RUNTIME' => $runtime,
];
try {
    foreach ($names as $i => $name) {
        $admin->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $ownedDatabases[] = $name;
        $admin->exec("CREATE USER '{$users[$i]}'@{$quotedHost} IDENTIFIED BY '$password'");
        $ownedUsers[] = $users[$i];
        $admin->exec("GRANT ALL PRIVILEGES ON `$name`.* TO '{$users[$i]}'@{$quotedHost}");
    }
    echo "Owned isolated databases: " . implode(', ', $names) . "\n";
    $pdo = new PDO("mysql:host=127.0.0.1;port=13362;dbname={$names[0]};charset=utf8mb4", $users[0], $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    $migrator = new Migrator($pdo);
    $first = $migrator->up();
    stage06Check(count($first['applied']) === 22, 'fresh native migration applies 22 historical migrations');
    $schema = stage06Schema($admin, $names[0]);
    $history = $admin->query("SELECT * FROM `{$names[0]}`.`migration` ORDER BY version")->fetchAll(PDO::FETCH_ASSOC);
    $migrationFiles = glob(dirname(__DIR__) . '/src/Console/Migrations/m*.php') ?: [];
    $versions = array_column($history, 'version');
    $expectedVersions = array_map(static fn(string $file): string => basename($file, '.php'), $migrationFiles);
    $expectedVersions[] = 'm000000_000000_base';
    sort($versions);
    sort($expectedVersions);
    stage06Check($versions === $expectedVersions, 'history contains every historical migration exactly once');
    stage06Check(count($schema) === 30 && isset($schema['migration']), 'fresh schema has 29 application tables plus migration history');
    $second = $migrator->up();
    stage06Check($second['applied'] === [], 'second migrate up does not rerun history');
    stage06Check($history === $admin->query("SELECT * FROM `{$names[0]}`.`migration` ORDER BY version")->fetchAll(PDO::FETCH_ASSOC), 'second migration preserves history');
    stage06Check($schema === stage06Schema($admin, $names[0]), 'second migration preserves complete schema');

    $connection = new Connection(new Driver("mysql:host=127.0.0.1;port=13362;dbname={$names[0]};charset=utf8mb4", $users[0], $password, attributes: [PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00', SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"]));
    $connections[] = $connection;
    stage06Check($connection->createCommand('SELECT @@session.time_zone')->queryScalar() === '+00:00', 'shared infrastructure initializes UTC session');
    stage06Check($connection->createCommand('SELECT @@character_set_connection')->queryScalar() === 'utf8mb4', 'shared infrastructure initializes utf8mb4');
    stage06Check(str_contains($connection->createCommand('SELECT @@session.sql_mode')->queryScalar(), 'STRICT_TRANS_TABLES'), 'shared infrastructure rejects lossy SQL coercions');
    try {
        $connection->createCommand('SELECT * FROM mysql.user LIMIT 1')->queryAll();
        throw new LogicException('Restricted fixture user can read administrator tables.');
    } catch (Yiisoft\Db\Exception\Exception) {
        stage06Check(true, 'restricted user cannot read mysql.user');
    }
    $contract = require dirname(__DIR__) . '/config/data-contract.php';
    stage06Check(count($contract) === 29, 'approved legacy29 contract has 29 tables');
    $guard = new DataCompatibility($connection, $contract);
    $guard->assertSchema();
    stage06Check(true, 'fresh schema matches approved legacy29 column contract');

    // Domain-level native write/read paths.
    $now = time();
    $connection->createCommand()->insert('user', [
        'username' => 'data-owner', 'email' => 'owner@example.invalid', 'auth_key' => bin2hex(random_bytes(16)),
        'password_hash' => 'not-a-login-hash', 'status' => 10, 'created_at' => $now, 'updated_at' => $now,
    ])->execute();
    $userId = (int) $connection->getLastInsertId();
    $connection->createCommand()->insert('page', [
        'id' => 1, 'title' => 'old', 'slug' => 'old', 'summary' => '', 'content' => '', 'status' => 'draft',
        'created_by' => $userId, 'updated_by' => $userId, 'created_at' => $now, 'updated_at' => $now,
    ])->execute();
    $pages = new PageRepository($connection);
    $form = new PageEditForm();
    $form->title = 'دادهٔ آزمایشی';
    $form->slug = 'stage16-data';
    $form->status = 'published';
    $pages->save(1, $form, (string) $userId);
    stage06Check($connection->createCommand("SELECT title FROM page WHERE id = 1 AND slug = 'stage16-data'")->queryScalar() === $form->title, 'PageRepository writes and reads approved schema');
    $settings = new SystemSettings($connection, new Crypt());
    putenv('APP_DATA_ENCRYPTION_KEY=stage16-data-test-key');
    stage06Check($settings->put('data_key', 'secret-data', true) && $settings->getValue('data_key') === 'secret-data', 'SystemSettings encrypts and reads secret');
    stage06Check(stage06Schema($admin, $names[0]) === $schema, 'domain writes leave schema unchanged');

    $sourceSnapshot = stage06Schema($admin, $names[0]);
    stage06Process([__DIR__ . '/settings.php'], $environment);
    stage06Check(stage06Schema($admin, $names[0]) === $sourceSnapshot, 'settings test preserves schema');
    echo "PASS: $checks data harness checks; historical migrations=" . count($migrationFiles) . "; application tables=29.\n";
} finally {
    foreach ($connections as $connection) {
        $connection->close();
    }
    $cleanupErrors = [];
    foreach (array_reverse($ownedDatabases) as $name) {
        try {
            $admin->exec("DROP DATABASE `$name`");
        } catch (Throwable $error) {
            $cleanupErrors[] = $error->getMessage();
        }
    }
    foreach (array_reverse($ownedUsers) as $user) {
        try {
            $admin->exec("DROP USER '$user'@{$quotedHost}");
        } catch (Throwable $error) {
            $cleanupErrors[] = $error->getMessage();
        }
    }
    stage06Remove($runtime);
    if ($cleanupErrors !== []) {
        throw new RuntimeException('Owned resource cleanup failed: ' . implode('; ', $cleanupErrors));
    }
    foreach ($ownedDatabases as $name) {
        $statement = $admin->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $statement->execute([$name]);
        stage06Check((int) $statement->fetchColumn() === 0, 'owned database removed');
    }
    foreach ($ownedUsers as $user) {
        $statement = $admin->prepare('SELECT COUNT(*) FROM mysql.user WHERE User = ? AND Host = ?');
        $statement->execute([$user, $clientHost]);
        stage06Check((int) $statement->fetchColumn() === 0, 'owned restricted user removed');
    }
    stage06Check(!file_exists($runtime), 'owned runtime removed');
    echo "Cleanup verified: only this run's generated databases, users and runtime removed; $checks total harness checks including cleanup.\n";
}
