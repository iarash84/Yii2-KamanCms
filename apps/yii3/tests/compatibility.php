<?php

declare(strict_types=1);

use Kaman\Yii3\Infrastructure\DataCompatibility;
use Yiisoft\Db\Expression\Expression;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;

require dirname(__DIR__) . '/vendor/autoload.php';

// Standalone/offline: never use the application's configured database.
if (getenv('STAGE06_ISOLATED_TARGET') !== '1') {
    fwrite(STDERR, "Refusing DB access: set STAGE06_ISOLATED_TARGET=1 for the dedicated loopback test instance.\n");
    exit(2);
}
$admin = new PDO('mysql:host=127.0.0.1;port=13362;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$actual = strtolower(rtrim(str_replace('\\', '/', (string) $admin->query('SELECT @@datadir')->fetchColumn()), '/'));
if ($actual !== (getenv('STAGE05_EXPECTED_DATADIR') ?: 'c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db')) {
    throw new RuntimeException('Not the dedicated stage06 test instance.');
}
$name = 'stage06_compat_' . bin2hex(random_bytes(8));
$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void {
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
};
$reject = static function (callable $call, string $label) use ($check): void {
    try {
        $call();
    } catch (InvalidArgumentException|RuntimeException $exception) {
        $check(true, $label);
        return;
    }
    throw new LogicException('FAIL: accepted ' . $label);
};
$admin->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db = null;
try {
    $db = new Connection(new Driver("mysql:host=127.0.0.1;port=13362;dbname=$name;charset=utf8mb4", 'root', ''));
    $db->createCommand("SET time_zone = '+00:00'")->execute();
    $ddl = 'CREATE TABLE sample (
        id INT UNSIGNED NOT NULL PRIMARY KEY,
        counter BIGINT UNSIGNED NULL,
        signed_value BIGINT NULL,
        title VARCHAR(8) NOT NULL,
        legacy VARCHAR(8) CHARACTER SET utf8mb3 NULL,
        body TEXT NULL,
        payload BLOB NULL,
        fixed BINARY(3) NULL,
        day DATE NULL,
        moment DATETIME NULL,
        stamp TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB';
    $db->createCommand($ddl)->execute();
    $contract = ['sample' => array_map(
        DataCompatibility::columnSignature(...),
        $db->getTableSchema('sample', true)->getColumns(),
    )];
    $guard = new DataCompatibility($db, $contract);
    $guard->assertSchema();
    $check(true, 'freshly refreshed native metadata matches, including expression defaults');
    $valid = [
        'id' => '4294967295', 'counter' => '18446744073709551615',
        'signed_value' => '-9223372036854775808', 'title' => 'فارسی🙂',
        'legacy' => 'فارسی', 'body' => "text\0🙂", 'payload' => "\0\xff\xfe",
        'fixed' => "\0\xffx", 'day' => '2024-02-29', 'moment' => '2026-12-14 08:09:10',
        'stamp' => '2038-01-19 03:14:07',
    ];
    $guard->assertCompatibleValues('sample', $valid);
    $db->createCommand()->insert('sample', $valid)->execute();
    $row = $db->createCommand('SELECT * FROM sample')->queryOne();
    foreach ($valid as $column => $value) {
        $stored = $row[$column];
        if (is_resource($stored)) {
            $stored = stream_get_contents($stored);
        }
        $check((string) $stored === $value, 'lossless valid ' . $column);
    }
    foreach (['counter', 'signed_value', 'legacy', 'body', 'payload', 'fixed', 'day', 'moment', 'stamp'] as $column) {
        $guard->assertCompatibleValues('sample', [$column => null]);
        $check(true, 'nullable ' . $column);
    }
    foreach ([
        ['id', '-1'], ['id', '4294967296'], ['id', null], ['id', 1.5], ['id', true],
        ['id', '1e2'], ['id', '01'], ['counter', '18446744073709551616'],
        ['signed_value', '9223372036854775808'], ['signed_value', '-9223372036854775809'],
        ['title', null], ['title', '123456789'], ['title', "\xff"], ['legacy', '🙂'],
        ['body', str_repeat('🙂', 16384)], ['payload', str_repeat('x', 65536)],
        ['payload', new Expression('NULL')], ['fixed', 'x'],
        ['day', '2023-02-29'], ['day', '0000-00-00'], ['day', '0999-01-01'],
        ['moment', '2026-02-30 00:00:00'], ['moment', '2026-12-14T08:09:10'],
        ['stamp', '2038-01-19 03:14:08'], ['stamp', '1970-01-01 00:00:00'],
        ['renamed_title', 'x'],
    ] as [$column, $value]) {
        $reject(static fn() => $guard->assertCompatibleValues('sample', [$column => $value]), 'invalid ' . $column);
    }
    $stream = fopen('php://memory', 'r+');
    try {
        $reject(static fn() => $guard->assertCompatibleValues('sample', ['payload' => $stream]), 'stream is not consumed or coerced');
    } finally {
        fclose($stream);
    }
    $reject(static fn() => $guard->assertCompatibleValues('migration', ['version' => 'anything']), 'migration history write');
    $reject(static fn() => $guard->assertCompatibleValues('ALTER TABLE sample', []), 'SQL is not a table contract');
    $reject(static fn() => new DataCompatibility($db, []), 'empty contract');
    $reject(static fn() => new DataCompatibility($db, ['migration' => $contract['sample']]), 'migration contract');
    $check((int) $db->createCommand('SELECT COUNT(*) FROM sample')->queryScalar() === 1, 'validation did not write');

    foreach ([
        'ALTER TABLE sample CHANGE title renamed_title VARCHAR(8) NOT NULL',
        'ALTER TABLE sample DROP COLUMN title',
        'ALTER TABLE sample MODIFY title VARCHAR(2) NOT NULL',
        'ALTER TABLE sample MODIFY counter BIGINT NULL',
        'ALTER TABLE sample MODIFY title VARCHAR(8) NULL',
        'ALTER TABLE sample MODIFY title VARCHAR(8) CHARACTER SET utf8mb3 NOT NULL',
        'ALTER TABLE sample ADD unexpected INT NULL',
        'DROP TABLE sample',
    ] as $alter) {
        $db->createCommand('DROP TABLE sample')->execute();
        $db->createCommand($ddl)->execute();
        $db->createCommand($alter)->execute();
        $reject(static fn() => $guard->assertSchema(), $alter);
        $writeReached = false;
        $reject(static function () use ($guard, &$writeReached): void {
            $guard->assertCompatibleValues('sample', ['id' => 1, 'title' => 'ok']);
            $writeReached = true;
        }, 'schema drift refuses even fitting values before write');
        $check(!$writeReached, 'write unreachable');
        if ($alter === 'DROP TABLE sample') {
            $db->createCommand($ddl)->execute();
        }
    }
    // Real callers use the default approved artifact, not a contract learned from their target.
    $approved = require dirname(__DIR__) . '/config/data-contract.php';
    $check(count($approved) === 29 && !isset($approved['migration']), 'approved legacy29 application tables only');
    $definitions = [
        'page' => "id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL,
            slug VARCHAR(180) NOT NULL, summary TEXT NULL, content TEXT NULL, status VARCHAR(20) NOT NULL DEFAULT 'draft',
            publish_at INT NULL, unpublish_at INT NULL, featured_media_id INT UNSIGNED NULL,
            seo_title VARCHAR(255) NULL, seo_description VARCHAR(320) NULL, seo_keywords VARCHAR(500) NULL,
            canonical_url VARCHAR(500) NULL, robots VARCHAR(50) NOT NULL DEFAULT 'index,follow',
            created_by INT UNSIGNED NULL, updated_by INT UNSIGNED NULL, created_at INT NOT NULL, updated_at INT NOT NULL",
        'content_translation' => 'id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, entity_type VARCHAR(64) NOT NULL,
            entity_id INT UNSIGNED NOT NULL, language VARCHAR(12) NOT NULL, attribute VARCHAR(64) NOT NULL,
            value TEXT NULL, updated_at INT NOT NULL',
        'system_setting' => '`key` VARCHAR(100) NOT NULL PRIMARY KEY, value TEXT NULL, is_secret TINYINT NOT NULL DEFAULT 0,
            updated_by INT UNSIGNED NULL, created_at INT NOT NULL, updated_at INT NOT NULL',
    ];
    foreach ($definitions as $table => $definition) {
        $db->createCommand("CREATE TABLE `$table` ($definition) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
    }
    $db->createCommand()->insert('page', ['id' => 1, 'title' => 'before', 'slug' => 'before', 'created_at' => 1, 'updated_at' => 1])->execute();
    $pages = new Kaman\Yii3\Content\PageRepository($db);
    $form = new Kaman\Yii3\Content\PageEditForm();
    $form->title = 'فارسی🙂';
    $form->slug = 'compatible';
    $form->enTitle = 'English';
    $pages->save(1, $form, '1');
    $check($db->createCommand('SELECT title FROM page WHERE id=1')->queryScalar() === $form->title, 'page caller accepts approved columns without unrelated tables or indexes');
    $settings = new Kaman\Yii3\Infrastructure\SystemSettings($db, new Yiisoft\Security\Crypt());
    $check($settings->put('compat', 'فارسی🙂') && $settings->getValue('compat') === 'فارسی🙂', 'settings caller accepts approved contract');
    $snapshot = static fn(): array => [
        $db->createCommand('SELECT * FROM page')->queryAll(),
        $db->createCommand('SELECT * FROM content_translation')->queryAll(),
        $db->createCommand('SELECT * FROM system_setting')->queryAll(),
    ];
    $before = $snapshot();
    $form->title = 'must not write';
    $form->enContent = str_repeat('🙂', 16384);
    $reject(static fn() => $pages->save(1, $form, '1'), 'oversized later translation blocks complete save');
    $check($before === $snapshot() && $db->getTransaction() === null, 'invalid translation leaves all rows unchanged without transaction');
    $form->enContent = '';
    $reject(static fn() => $pages->save(1, $form, '4294967296'), 'page rejects oversized author');
    $reject(static fn() => $settings->put('compat', str_repeat('x', 65536)), 'settings rejects oversized value');
    $check($before === $snapshot(), 'invalid values leave both callers unchanged');
    $db->createCommand('ALTER TABLE content_translation MODIFY value VARCHAR(8) NULL')->execute();
    $before = $snapshot();
    $reject(static fn() => $pages->save(1, $form, '1'), 'translation drift blocks page update even for empty translation');
    $check($before === $snapshot() && $db->getTransaction() === null, 'translation schema checked before any write transaction');
    $db->createCommand('ALTER TABLE system_setting MODIFY value VARCHAR(32) NULL')->execute();
    $reject(static fn() => $settings->put('compat', 'fits'), 'settings drift rejects even fitting values');
    $check($before === $snapshot(), 'settings drift does not write');
    $reject(static fn() => (new DataCompatibility($db))->assertCompatibleValues('migration', []), 'default artifact denies migration writes');
    echo "Compatibility: $checks checks passed.\n";
} finally {
    $db?->close();
    $admin->exec("DROP DATABASE `$name`");
}
