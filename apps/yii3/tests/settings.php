<?php

declare(strict_types=1);

use frontend\models\SystemSetting;
use Kaman\Yii3\Infrastructure\SystemSettings;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;
use Yiisoft\Security\AuthenticationException;
use Yiisoft\Security\Crypt;

// Standalone: --no-db checks only crypt compatibility; default requires migrated, isolated STAGE06_DB_*.
$root = dirname(__DIR__, 3);
require dirname(__DIR__) . '/vendor/autoload.php';
require $root . '/vendor/autoload.php';
defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');
require $root . '/vendor/yiisoft/yii2/Yii.php';
require $root . '/common/config/bootstrap.php';

$checks = 0;
$check = static function (bool $condition, string $label) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
};
$originalKey = getenv('APP_DATA_ENCRYPTION_KEY');
$crypt = new Crypt();
$security = new yii\base\Security();
$testKey = 'stage06-settings-test-key-not-for-production';
$password = hash('sha256', $testKey);

try {
    foreach (['secret-123', 'رمز عبور 🔐', "binary\0value"] as $plain) {
        $check($crypt->decryptByPassword($security->encryptByPassword($plain, $password), $password) === $plain, 'Yii2 to Yii3 crypt');
        $check($security->decryptByPassword($crypt->encryptByPassword($plain, $password), $password) === $plain, 'Yii3 to Yii2 crypt');
    }
    $ciphertext = $crypt->encryptByPassword('secret', $password);
    $tampered = $ciphertext;
    $tampered[strlen($tampered) - 1] = chr(ord($tampered[strlen($tampered) - 1]) ^ 1);
    foreach ([[$ciphertext, 'wrong-key'], [$tampered, $password], ['', $password]] as [$data, $key]) {
        $check($security->decryptByPassword($data, $key) === false, 'Yii2 authentication failure');
        try {
            $crypt->decryptByPassword($data, $key);
            throw new RuntimeException('FAIL: Yii3 accepted unauthenticated data.');
        } catch (AuthenticationException) {
            $check(true, 'Yii3 authentication failure');
        }
    }
    echo "$checks non-DB crypt checks passed.\n";
    if (in_array('--no-db', $argv, true)) {
        echo "DB checks not run (--no-db).\n";
        return;
    }

    $host = getenv('STAGE06_DB_HOST');
    $port = getenv('STAGE06_DB_PORT');
    $name = getenv('STAGE06_DB_NAME');
    $user = getenv('STAGE06_DB_USER');
    $dbPassword = getenv('STAGE06_DB_PASSWORD');
    if (
        $host !== '127.0.0.1' || $port !== '13362'
        || !is_string($name) || !preg_match('/^stage06_[a-z0-9_]+$/D', $name)
        || !is_string($user) || $user === '' || $dbPassword === false
    ) {
        throw new RuntimeException('Refusing DB access: require STAGE06_DB_HOST=127.0.0.1, PORT=13362, NAME=stage06_*, USER and PASSWORD (empty allowed).');
    }
    $dsn = "mysql:host=127.0.0.1;port=13362;dbname=$name;charset=utf8mb4";
    $app = new yii\console\Application([
        'id' => 'stage06-settings-test',
        'basePath' => $root,
        'runtimePath' => sys_get_temp_dir(),
        'components' => [
            'db' => ['class' => yii\db\Connection::class, 'dsn' => $dsn, 'username' => $user, 'password' => $dbPassword],
            'user' => ['class' => yii\web\User::class, 'identityClass' => common\models\User::class, 'enableSession' => false],
        ],
    ]);
    $db = new Connection(new Driver($dsn, $user, $dbPassword));
    $settings = new SystemSettings($db, $crypt);
    $prefix = 'stage06_settings_' . bin2hex(random_bytes(8));
    $keys = [$prefix . '_yii2', $prefix . '_yii3'];
    $dbChecks = $checks;
    try {
        $check($settings->getValue($prefix . '_missing', 'fallback') === 'fallback', 'missing setting uses default');
        $check(SystemSetting::getValue($prefix . '_missing', 'fallback') === 'fallback', 'Yii2 missing setting uses default');
        foreach ($keys as $index => $key) {
            $put = $index === 0
                ? static fn(string $value, bool $secret): bool => SystemSetting::put($key, $value, $secret)
                : static fn(string $value, bool $secret): bool => $settings->put($key, $value, $secret);
            putenv('APP_DATA_ENCRYPTION_KEY=  ' . $testKey . '  ');
            $plain = "two-way رمز\0secret";
            $check($put($plain, true), 'secret write');
            $row = SystemSetting::findOne($key);
            $check((int) $row->is_secret === 1 && $row->value !== $plain && base64_decode($row->value, true) !== false, 'encrypted base64 at rest');
            $check($settings->getValue($key, 'fallback') === $plain, 'native reads secret');
            $check(SystemSetting::getValue($key, 'fallback') === $plain, 'Yii2 reads secret');
            $createdAt = $row->created_at;
            $stored = $row->value;
            foreach ([null, '', '   ', 'wrong-key'] as $badKey) {
                putenv($badKey === null ? 'APP_DATA_ENCRYPTION_KEY' : 'APP_DATA_ENCRYPTION_KEY=' . $badKey);
                $expected = $badKey === 'wrong-key' ? false : 'fallback';
                $check($settings->getValue($key, 'fallback') === $expected, 'native missing/empty/wrong key');
                $check(SystemSetting::getValue($key, 'fallback') === $expected, 'Yii2 missing/empty/wrong key');
                if ($badKey !== 'wrong-key') {
                    try {
                        $put('must-not-be-saved', true);
                        throw new LogicException('Secret write without a key succeeded.');
                    } catch (RuntimeException $exception) {
                        $check($exception->getMessage() === 'APP_DATA_ENCRYPTION_KEY is not configured.', 'missing/empty key rejects write');
                    }
                    $check(SystemSetting::findOne($key)->value === $stored, 'rejected write preserves ciphertext');
                }
            }
            putenv('APP_DATA_ENCRYPTION_KEY=' . $testKey);
            $bytes = base64_decode($stored);
            $bytes[strlen($bytes) - 1] = chr(ord($bytes[strlen($bytes) - 1]) ^ 1);
            SystemSetting::updateAll(['value' => base64_encode($bytes)], ['key' => $key]);
            $check($settings->getValue($key, 'fallback') === false, 'native rejects tampered ciphertext');
            $check(SystemSetting::getValue($key, 'fallback') === false, 'Yii2 rejects tampered ciphertext');
            $check($put('', true), 'empty secret write');
            $check(SystemSetting::findOne($key)->value === '', 'empty secret remains unencrypted');
            $check($settings->getValue($key, 'fallback') === false, 'native empty secret with key');
            $check(SystemSetting::getValue($key, 'fallback') === false, 'Yii2 empty secret with key');
            putenv('APP_DATA_ENCRYPTION_KEY');
            $check($settings->getValue($key, 'fallback') === 'fallback', 'native empty secret without key');
            $check(SystemSetting::getValue($key, 'fallback') === 'fallback', 'Yii2 empty secret without key');
            $check($put('', true), 'empty secret write needs no key');
            $check($put('plain text', false), 'plain write needs no key');
            $check($settings->getValue($key) === 'plain text', 'native plain read');
            $check(SystemSetting::getValue($key) === 'plain text', 'Yii2 plain read');
            $check($put('', false), 'empty plain write');
            $check($settings->getValue($key, 'fallback') === '', 'native empty plain read');
            $check(SystemSetting::getValue($key, 'fallback') === '', 'Yii2 empty plain read');
            $row = SystemSetting::findOne($key);
            $check((int) $row->is_secret === 0 && $row->updated_by === null && $row->created_at === $createdAt, 'update preserves creation time and stores metadata');
        }
    } finally {
        SystemSetting::deleteAll(['key' => $keys]);
        $app->db->close();
        $db->close();
    }
    echo ($checks - $dbChecks) . " isolated DB checks passed; $checks total checks passed.\n";
} finally {
    putenv($originalKey === false ? 'APP_DATA_ENCRYPTION_KEY' : 'APP_DATA_ENCRYPTION_KEY=' . $originalKey);
}
