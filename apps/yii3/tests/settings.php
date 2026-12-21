<?php

declare(strict_types=1);

use Kaman\Yii3\Infrastructure\SystemSettings;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;
use Yiisoft\Security\AuthenticationException;
use Yiisoft\Security\Crypt;

// Standalone: --no-db checks crypt behavior; default runs isolated DB checks with STAGE06_DB_*.
require dirname(__DIR__) . '/vendor/autoload.php';

$checks = 0;
$check = static function (bool $condition, string $label) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
};
$originalKey = getenv('APP_DATA_ENCRYPTION_KEY');
$crypt = new Crypt();
$testKey = 'stage06-settings-test-key-not-for-production';
$password = hash('sha256', $testKey);

try {
    foreach (['secret-123', 'رمز عبور 🔐', "binary\0value"] as $plain) {
        $check($crypt->decryptByPassword($crypt->encryptByPassword($plain, $password), $password) === $plain, 'crypt roundtrip');
    }
    $ciphertext = $crypt->encryptByPassword('secret', $password);
    $tampered = $ciphertext;
    $tampered[strlen($tampered) - 1] = chr(ord($tampered[strlen($tampered) - 1]) ^ 1);
    foreach ([[$ciphertext, hash('sha256', 'wrong-key')], [$tampered, $password], ['', $password]] as [$data, $key]) {
        try {
            $crypt->decryptByPassword($data, $key);
            throw new RuntimeException('FAIL: accepted unauthenticated data.');
        } catch (AuthenticationException) {
            $check(true, 'crypt authentication failure');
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
    $db = new Connection(new Driver($dsn, $user, $dbPassword));
    $settings = new SystemSettings($db, $crypt);
    $prefix = 'stage06_settings_' . bin2hex(random_bytes(8));
    $key = $prefix . '_yii3';
    $dbChecks = $checks;
    try {
        $check($settings->getValue($prefix . '_missing', 'fallback') === 'fallback', 'missing setting uses default');
        putenv('APP_DATA_ENCRYPTION_KEY=  ' . $testKey . '  ');
        $plain = "two-way رمز\0secret";
        $check($settings->put($key, $plain, true), 'secret write');
        $row = $db->createCommand('SELECT * FROM system_setting WHERE `key` = :key', [':key' => $key])->queryOne();
        $check($row !== null && (int) $row['is_secret'] === 1 && $row['value'] !== $plain && base64_decode((string) $row['value'], true) !== false, 'encrypted base64 at rest');
        $check($settings->getValue($key, 'fallback') === $plain, 'native reads secret');
        $createdAt = (int) $row['created_at'];
        $stored = (string) $row['value'];
        foreach ([null, '', '   ', 'wrong-key'] as $badKey) {
            putenv($badKey === null ? 'APP_DATA_ENCRYPTION_KEY' : 'APP_DATA_ENCRYPTION_KEY=' . $badKey);
            $expected = $badKey === 'wrong-key' ? false : 'fallback';
            $check($settings->getValue($key, 'fallback') === $expected, 'missing/empty/wrong key');
            if ($badKey !== 'wrong-key') {
                try {
                    $settings->put($key, 'must-not-be-saved', true);
                    throw new LogicException('Secret write without a key succeeded.');
                } catch (RuntimeException $exception) {
                    $check($exception->getMessage() === 'APP_DATA_ENCRYPTION_KEY is not configured.', 'missing/empty key rejects write');
                }
                $after = $db->createCommand('SELECT value FROM system_setting WHERE `key` = :key', [':key' => $key])->queryScalar();
                $check((string) $after === $stored, 'rejected write preserves ciphertext');
            }
        }
        putenv('APP_DATA_ENCRYPTION_KEY=' . $testKey);
        $bytes = base64_decode($stored);
        $bytes[strlen($bytes) - 1] = chr(ord($bytes[strlen($bytes) - 1]) ^ 1);
        $db->createCommand('UPDATE system_setting SET value = :value WHERE `key` = :key', [':value' => base64_encode($bytes), ':key' => $key])->execute();
        $check($settings->getValue($key, 'fallback') === false, 'native rejects tampered ciphertext');
        $check($settings->put($key, '', true), 'empty secret write');
        $check((string) $db->createCommand('SELECT value FROM system_setting WHERE `key` = :key', [':key' => $key])->queryScalar() === '', 'empty secret remains unencrypted');
        $check($settings->getValue($key, 'fallback') === false, 'empty secret with key');
        putenv('APP_DATA_ENCRYPTION_KEY');
        $check($settings->getValue($key, 'fallback') === 'fallback', 'empty secret without key');
        $check($settings->put($key, '', true), 'empty secret write needs no key');
        $check($settings->put($key, 'plain text', false), 'plain write needs no key');
        $check($settings->getValue($key) === 'plain text', 'native plain read');
        $check($settings->put($key, '', false), 'empty plain write');
        $check($settings->getValue($key, 'fallback') === '', 'native empty plain read');
        $row = $db->createCommand('SELECT * FROM system_setting WHERE `key` = :key', [':key' => $key])->queryOne();
        $check((int) $row['is_secret'] === 0 && $row['updated_by'] === null && (int) $row['created_at'] === $createdAt, 'update preserves creation time and stores metadata');
    } finally {
        $db->createCommand('DELETE FROM system_setting WHERE `key` = :key', [':key' => $key])->execute();
        $db->close();
    }
    echo ($checks - $dbChecks) . " isolated DB checks passed; $checks total checks passed.\n";
} finally {
    putenv($originalKey === false ? 'APP_DATA_ENCRYPTION_KEY' : 'APP_DATA_ENCRYPTION_KEY=' . $originalKey);
}
