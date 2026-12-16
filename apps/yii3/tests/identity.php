<?php

declare(strict_types=1);

use Kaman\Yii3\Auth\AccountService;
use Kaman\Yii3\Auth\IdentityRepository;
use Kaman\Yii3\Auth\PasswordService;
use Kaman\Yii3\Infrastructure\DataCompatibility;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;
use Yiisoft\Security\PasswordHasher;

$root = dirname(__DIR__, 3);
require dirname(__DIR__) . '/vendor/autoload.php';
require $root . '/vendor/autoload.php';
defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');
require $root . '/vendor/yiisoft/yii2/Yii.php';

$checks = 0;
function identityCheck(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
}
function identityReject(callable $call, string $class = InvalidArgumentException::class): void
{
    try {
        $call();
    } catch (Throwable $e) {
        identityCheck($e instanceof $class, 'expected ' . $class . ', got ' . get_class($e) . ': ' . $e->getMessage());
        return;
    }
    throw new RuntimeException('FAIL: operation accepted.');
}

function identityRace(string $name, string $operation, array $arguments): void
{
    $children = [];
    try {
        foreach ($arguments as $argument) {
            $process = proc_open([PHP_BINARY, __DIR__ . '/identity-worker.php', $name, $operation, $argument],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (!is_resource($process)) {
                throw new RuntimeException('Cannot start identity worker.');
            }
            $children[] = [$process, $pipes];
            stream_set_timeout($pipes[1], 30);
            identityCheck(fgets($pipes[1]) === "READY\n", 'worker ready');
        }
        foreach ($children as [$process, $pipes]) {
            fwrite($pipes[0], "GO\n");
            fflush($pipes[0]);
        }
        $results = [];
        foreach ($children as [$process, $pipes]) {
            $results[] = trim(stream_get_contents($pipes[1]));
            identityCheck(stream_get_contents($pipes[2]) === '', 'worker has no errors');
        }
        sort($results);
        identityCheck($results === ['DENIED', 'SUCCESS'], 'exactly one concurrent ' . $operation . ' succeeds');
    } finally {
        foreach ($children as [$process, $pipes]) {
            foreach ($pipes as $pipe) {
                fclose($pipe);
            }
            identityCheck(proc_close($process) === 0, 'worker exit status');
        }
    }
}

$security = new yii\base\Security();
$hasher = new PasswordHasher();
$password = 'ValidPassword!2026';
$newPassword = 'ChangedPassword!2026';
$yii2Hash = $security->generatePasswordHash($password);
identityCheck($hasher->validate($password, $yii2Hash), 'Yii3 validates Yii2 bcrypt');
identityCheck($security->validatePassword($password, PasswordService::hash($password)), 'Yii2 validates native bcrypt');
foreach (['', 'short', 'alllowercase1234!', str_repeat('A', 73) . 'a1!'] as $bad) {
    identityReject(static fn() => PasswordService::hash($bad));
}
identityCheck(PasswordService::isResetTokenValid('abc_1000', 3600, 4600), 'inclusive expiry');
identityCheck(!PasswordService::isResetTokenValid('abc_1000', 3600, 4601), 'expired by one second');
identityCheck(!PasswordService::isResetTokenValid(null), 'null token');
identityCheck(strlen(PasswordService::randomKey()) === 32, 'Yii2 auth key length');
if (in_array('--no-db', $argv, true)) {
    echo "$checks identity checks passed; DB checks skipped.\n";
    return;
}

// Validate the exact disposable datadir before any DDL, using the HTTP fixture guard.
define('STAGE05_HELPERS_ONLY', true);
require __DIR__ . '/contract.php';
putenv('STAGE05_ISOLATED_TARGET=1');
putenv('STAGE05_ADMIN_DSN=mysql:host=127.0.0.1;port=13362;charset=utf8mb4');
putenv('STAGE05_ADMIN_USER=root');
putenv('STAGE05_ADMIN_PASSWORD=');
$admin = stage05ValidateTarget();
$name = 'stage07_identity_' . bin2hex(random_bytes(8));
$db = null;
try {
    $admin->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db = new Connection(new Driver("mysql:host=127.0.0.1;port=13362;dbname=$name;charset=utf8mb4", 'root', ''));
    $db->createCommand('CREATE TABLE user (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, username VARCHAR(255) NOT NULL UNIQUE,
        full_name VARCHAR(160), auth_key VARCHAR(32) NOT NULL, password_hash VARCHAR(255) NOT NULL,
        password_reset_token VARCHAR(255) UNIQUE, email VARCHAR(255) NOT NULL UNIQUE,
        avatar VARCHAR(255), job_title VARCHAR(120), phone VARCHAR(32), location VARCHAR(160),
        website VARCHAR(255), bio TEXT, status SMALLINT NOT NULL DEFAULT 10,
        created_at INT NOT NULL, updated_at INT NOT NULL
    ) ENGINE=InnoDB')->execute();
    $db->createCommand('CREATE TABLE auth_item (
        name VARCHAR(64) NOT NULL PRIMARY KEY, type INT NOT NULL, description TEXT,
        rule_name VARCHAR(64), data BLOB, created_at INT, updated_at INT
    ) ENGINE=InnoDB')->execute();
    $db->createCommand('CREATE TABLE auth_assignment (
        item_name VARCHAR(64) NOT NULL, user_id INT UNSIGNED NOT NULL, created_at INT,
        PRIMARY KEY (item_name, user_id), FOREIGN KEY (item_name) REFERENCES auth_item(name)
    ) ENGINE=InnoDB')->execute();
    foreach (['editor', 'admin', 'superAdmin'] as $role) {
        $db->createCommand()->insert('auth_item', ['name' => $role, 'type' => 1])->execute();
    }
    // Use the approved production signatures, not schema signatures generated from the fixture.
    $contract = require dirname(__DIR__) . '/config/data-contract.php';
    $guard = new DataCompatibility($db, array_intersect_key($contract, array_flip(['user', 'auth_item', 'auth_assignment'])));
    $guard->assertSchema();
    $accounts = new AccountService($db, $guard);
    $identities = new IdentityRepository($db, $hasher);
    $input = ['username' => 'owner', 'email' => 'owner@example.test', 'full_name' => 'Owner', 'password' => $password, 'role' => 'superAdmin'];
    $owner = $accounts->create($input);
    $identity = $identities->authenticate('owner', $password);
    identityCheck($identity !== null && $identity->getId() === $owner, 'create/authenticate');
    $db->createCommand()->update('user', ['password_hash' => $yii2Hash], ['id' => $owner])->execute();
    identityCheck($identities->authenticate('owner', $password) !== null, 'repository accepts stored Yii2 bcrypt');
    identityCheck($identity->validateAuthKey($identity->authKey) && !$identity->validateAuthKey('wrong'), 'auth key validation');
    identityCheck($identities->authenticate('owner', '') === null && $identities->authenticate('owner', 'wrong') === null, 'bad password');
    identityCheck(!isset($accounts->find($owner)['password_hash']), 'safe account projection');
    identityReject(static fn() => $accounts->update($owner, ['role' => 'admin']), DomainException::class);
    identityReject(static fn() => $accounts->update($owner, ['status' => 0]), DomainException::class);
    identityReject(static fn() => $accounts->delete($owner), DomainException::class);
    identityReject(static fn() => $accounts->create($input));
    identityReject(static fn() => $accounts->update($owner, ['role' => 'manageUsers']));
    identityReject(static fn() => $accounts->updateProfile($owner, ['full_name' => '', 'email' => 'bad']));
    identityReject(static fn() => $accounts->update($owner, ['phone' => 'abc']));
    identityReject(static fn() => $accounts->update($owner, ['website' => 'javascript:alert(1)']));
    $accounts->updateProfile($owner, ['full_name' => ' Profile Owner ', 'username' => 'hacked', 'role' => 'editor', 'status' => 0,
        'password_hash' => 'hacked', 'auth_key' => 'hacked', 'email' => 'profile@example.test', 'phone' => '+۹۸ (۹۱۲) ۳۴۵-۶۷۸۹', 'website' => 'example.test']);
    $avatar = 'upload/avatar/' . str_repeat('a', 32) . '.webp';
    $accounts->setAvatar($owner, $avatar);
    identityCheck($accounts->find($owner)['avatar'] === $avatar, 'validated avatar path');
    identityReject(static fn() => $accounts->setAvatar($owner, '../avatar.php'));
    $accounts->setAvatar($owner, null);
    identityCheck($accounts->find($owner)['avatar'] === null, 'avatar removal');
    $profile = $accounts->find($owner);
    identityCheck($profile['username'] === 'owner' && (int) $profile['status'] === 10 && $profile['full_name'] === 'Profile Owner', 'profile scope and trim');
    identityCheck($profile['phone'] === '+989123456789' && $profile['website'] === 'https://example.test', 'phone and website normalization');
    identityCheck($identities->findIdentity($owner)->authKey === $identity->authKey, 'profile preserves credentials');
    identityReject(static fn() => $accounts->delete($owner), DomainException::class);
    identityReject(static fn() => $accounts->changePassword($owner, 'wrong', $newPassword, $newPassword));
    identityReject(static fn() => $accounts->changePassword($owner, $password, $password, $password));
    identityReject(static fn() => $accounts->changePassword($owner, $password, $newPassword, 'different'));
    $accounts->changePassword($owner, $password, $newPassword, $newPassword);
    identityCheck($identities->authenticate('owner', $password) === null && $identities->authenticate('owner', $newPassword) !== null, 'password change');
    identityCheck($identities->findIdentity($owner)->authKey !== $identity->authKey, 'password change rotates auth key');
    identityCheck($accounts->requestPasswordReset('missing@example.test') === null, 'unknown email');
    $token = $accounts->requestPasswordReset('profile@example.test');
    identityCheck($token !== null && $accounts->requestPasswordReset('profile@example.test') === $token, 'reset request reuses valid token');
    identityCheck(preg_match('/^[A-Za-z0-9_-]{32}_[0-9]+$/D', $token) === 1, 'Yii2 token format');
    identityCheck($identities->findByPasswordResetToken($token)?->getId() === $owner, 'reset identity lookup');
    identityCheck($identities->findByPasswordResetToken($token . ' ') === null, 'reset lookup is byte-exact despite DB collation');
    identityCheck(!$accounts->resetPassword($token . ' ', $newPassword), 'reset mutation is byte-exact');
    $key = $identities->findIdentity($owner)->authKey;
    identityCheck($accounts->resetPassword($token, $password), 'reset succeeds');
    identityCheck(!$accounts->resetPassword($token, $newPassword), 'reset single use');
    identityCheck($identities->findByPasswordResetToken($token) === null, 'consumed reset lookup');
    identityCheck($identities->findIdentity($owner)->authKey !== $key, 'reset rotates auth key');
    identityCheck($security->validatePassword($password, $identities->findIdentity($owner)->passwordHash), 'Yii2 verifies stored reset password');
    $expired = 'expired_' . (time() - 3601);
    $db->createCommand()->update('user', ['password_reset_token' => $expired], ['id' => $owner])->execute();
    identityCheck(!$accounts->resetPassword($expired, $newPassword), 'expired reset denied');
    identityCheck($identities->findByPasswordResetToken($expired) === null, 'expired reset lookup');
    identityCheck($accounts->requestPasswordReset('profile@example.test') !== $expired, 'expired token replaced');
    $concurrentToken = $accounts->requestPasswordReset('profile@example.test');
    identityRace($name, 'reset', [$concurrentToken, $concurrentToken]);
    $second = $accounts->create(['username' => 'second', 'email' => 'second@example.test', 'full_name' => 'Second', 'password' => $password, 'role' => 'superAdmin']);
    identityRace($name, 'demote', [$owner, $second]);
    $accounts->update($owner, ['role' => 'superAdmin']);
    $accounts->update($second, ['role' => 'superAdmin']);
    $db->createCommand("CREATE TRIGGER reject_assignment BEFORE INSERT ON auth_assignment FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Synthetic assignment failure'")->execute();
    $beforeFailure = $accounts->find($owner);
    $oldKey = $identities->findIdentity($owner)->authKey;
    identityReject(static fn() => $accounts->update($owner, ['full_name' => 'Must roll back', 'role' => 'admin', 'password' => $newPassword]), Throwable::class);
    identityCheck($accounts->find($owner) === $beforeFailure && $identities->findIdentity($owner)->authKey === $oldKey, 'failed assignment rolls back account and credentials');
    identityCheck($db->createCommand("SELECT COUNT(*) FROM auth_assignment WHERE item_name = 'superAdmin'")->queryScalar() == 2, 'failed assignment restores old role');
    $count = $db->createCommand('SELECT COUNT(*) FROM user')->queryScalar();
    identityReject(static fn() => $accounts->create(['username' => 'rollback', 'email' => 'rollback@example.test', 'full_name' => 'Rollback', 'password' => $password]), Throwable::class);
    identityCheck($db->createCommand('SELECT COUNT(*) FROM user')->queryScalar() === $count, 'failed assignment rolls back account creation');
    $db->createCommand('DROP TRIGGER reject_assignment')->execute();
    $accounts->update($owner, ['role' => 'editor', 'password' => $newPassword]);
    identityCheck($identities->findIdentity($owner)->authKey !== $oldKey, 'admin password update rotates key');
    identityCheck($identities->authenticate('owner', $newPassword) !== null, 'admin password update');
    identityReject(static fn() => $accounts->delete($second), DomainException::class);
    $accounts->update($owner, ['status' => 0]);
    identityCheck($identities->findIdentity($owner) === null && $identities->authenticate('owner', $newPassword) === null, 'inactive identity excluded');
    identityCheck($accounts->requestPasswordReset('profile@example.test') === null, 'inactive reset request ignored');
    $accounts->delete($owner);
    identityCheck($accounts->find($owner) === null, 'account deleted');
    identityCheck($db->createCommand('SELECT COUNT(*) FROM auth_assignment WHERE user_id = :id', [':id' => $owner])->queryScalar() == 0, 'assignments removed');
    $before = $db->createCommand('SELECT COUNT(*) FROM user')->queryScalar();
    $db->createCommand("DELETE FROM auth_item WHERE name = 'admin'")->execute();
    identityReject(static fn() => $accounts->create(['username' => 'invalid', 'email' => 'invalid@example.test', 'full_name' => 'Invalid', 'password' => $password, 'role' => 'admin']));
    identityCheck($db->createCommand('SELECT COUNT(*) FROM user')->queryScalar() === $before, 'invalid stored role leaves no account');
    $db->createCommand('ALTER TABLE user ADD unexpected INT')->execute();
    identityReject(static fn() => $accounts->updateProfile($second, ['full_name' => 'Rejected']), RuntimeException::class);
    identityCheck($accounts->find($second)['full_name'] === 'Second', 'schema guard prevents mutation');
    echo "$checks identity checks passed (Yii2 + native Yii3, disposable MySQL).\n";
} finally {
    $db?->close();
    $admin->exec("DROP DATABASE IF EXISTS `$name`");
}
