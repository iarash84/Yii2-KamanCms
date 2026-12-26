<?php

declare(strict_types=1);

define('STAGE05_HELPERS_ONLY', true);
require __DIR__ . '/contract.php';
require dirname(__DIR__) . '/vendor/autoload.php';

use Kaman\Yii3\Console\AnalyticsQueue;

const STAGE12_WEB_PORT = 8141;

$checks = 0;
function stage12Check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
    fwrite(STDOUT, "OK {$label}\n");
}

function stage12Env(array $overrides = []): array
{
    $env = getenv();
    if (!is_array($env)) {
        $env = [];
    }
    $removePrefixes = ['STAGE05_DB_', 'STAGE06_DB_', 'STAGE07_', 'STAGE08_', 'STAGE10_', 'STAGE12_', 'TEST_DB_'];
    $removeExact = [
        'STAGE05_ISOLATED_TARGET', 'STAGE05_RUNTIME_PATH', 'STAGE05_ADMIN_DSN', 'STAGE05_ADMIN_USER', 'STAGE05_ADMIN_PASSWORD',
        'STAGE06_ISOLATED_TARGET', 'STAGE06_RUNTIME',
        'APP_ENV_FILE', 'INSTALL_LOCK_FILE', 'APP_ANALYTICS_QUEUE_PATH', 'APP_COOKIE_VALIDATION_KEY',
        'APP_DATA_ENCRYPTION_KEY', 'APP_ANALYTICS_KEY', 'APP_LANGUAGE', 'ADMIN_LANGUAGE', 'APP_URL', 'APP_ENV',
        'YII_ENV', 'YII_DEBUG', 'ADMIN_USERNAME', 'ADMIN_EMAIL', 'ADMIN_PASSWORD', 'SITE_NAME', 'SITE_ADDRESS',
        'PHP_CLI_BINARY', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD',
    ];
    foreach (array_keys($env) as $key) {
        $remove = in_array($key, $removeExact, true);
        foreach ($removePrefixes as $prefix) {
            if (str_starts_with($key, $prefix)) {
                $remove = true;
            }
        }
        if ($remove) {
            unset($env[$key]);
        }
    }
    return array_merge($env, $overrides);
}

function stage12Run(array $arguments, array $environment, ?string $cwd = null): array
{
    $root = dirname(__DIR__, 3);
    $process = proc_open(
        array_merge([PHP_BINARY], $arguments),
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $cwd ?? $root,
        $environment,
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start isolated PHP process.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);
    return ['code' => $status, 'out' => (string) $stdout, 'err' => (string) $stderr];
}

function stage12Http(string $baseUrl, string $method, string $path, ?array $form, string $cookieFile, array $headers = []): array
{
    $responseHeaders = [];
    $handle = curl_init($baseUrl . $path);
    $defaultHeaders = array_merge(['User-Agent: Stage12Browser/1.0'], $headers);
    curl_setopt_array($handle, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_HTTPHEADER => $defaultHeaders,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
            $length = strlen($line);
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $responseHeaders[strtolower(trim($parts[0]))][] = trim($parts[1]);
            }
            return $length;
        },
    ]);
    if ($form !== null) {
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($form));
        curl_setopt($handle, CURLOPT_HTTPHEADER, array_merge($defaultHeaders, ['Content-Type: application/x-www-form-urlencoded']));
    }
    $body = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $error = curl_error($handle);
    curl_close($handle);
    if ($body === false) {
        throw new RuntimeException('HTTP request failed: ' . $path . ' ' . $error);
    }
    return ['status' => $status, 'headers' => $responseHeaders, 'body' => (string) $body];
}

function stage12StartServer(array $command, array $environment, string $logPath, string $waitPath): array
{
    $process = proc_open(
        $command,
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'ab'], 2 => ['file', $logPath, 'ab']],
        $pipes,
        dirname(__DIR__),
        $environment,
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start isolated Stage 12 HTTP server.');
    }
    fclose($pipes[0]);
    $baseUrl = $command[5] ?? '';
    $deadline = microtime(true) + 20;
    while (microtime(true) < $deadline) {
        $status = proc_get_status($process);
        if (!$status['running']) {
            break;
        }
        $context = stream_context_create(['http' => ['timeout' => 1, 'ignore_errors' => true, 'header' => "User-Agent: Stage12Wait/1.0 (monitor)\r\n"]]);
        @file_get_contents('http://127.0.0.1:' . STAGE12_WEB_PORT . $waitPath, false, $context);
        $line = $http_response_header[0] ?? '';
        if (preg_match('/\s200\s/', $line) === 1) {
            return [$process, 'http://127.0.0.1:' . STAGE12_WEB_PORT];
        }
        usleep(120000);
    }
    stage05StopServer($process);
    $log = is_file($logPath) ? (string) file_get_contents($logPath) : '';
    throw new RuntimeException('Isolated Stage 12 HTTP server did not become ready: ' . substr($log, -1500));
}

function stage12Schema(PDO $db, string $database): array
{
    $result = [];
    foreach ($db->query("SHOW TABLES FROM `$database`")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $ddl = $db->query("SHOW CREATE TABLE `$database`.`$table`")->fetch(PDO::FETCH_NUM)[1];
        $ddl = str_replace('`' . $database . '`.', '', $ddl);
        $ddl = str_replace(' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', ' COLLATE utf8mb4_unicode_ci', $ddl);
        $result[$table] = preg_replace('/ AUTO_INCREMENT=\d+/', '', $ddl);
    }
    ksort($result);
    return $result;
}

function stage12Db(PDO $admin, string $database): PDO
{
    $dsn = "mysql:host=127.0.0.1;port=13362;dbname=$database;charset=utf8mb4";
    $db = new PDO($dsn, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec("SET time_zone = '+00:00'");
    return $db;
}

function stage12LegacyMigrate(PDO $admin, string $database): void
{
    $db = stage12Db($admin, $database);
    $db->exec("CREATE TABLE IF NOT EXISTS `migration` (`version` varchar(180) NOT NULL, `apply_time` int DEFAULT NULL, PRIMARY KEY (`version`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $insert = $db->prepare('INSERT INTO migration (version, apply_time) VALUES (:version, :time)');
    $insert->execute([':version' => 'm000000_000000_base', ':time' => time()]);
    $files = glob(dirname(__DIR__) . '/src/Console/Migrations/m*.php') ?: [];
    sort($files);
    foreach ($files as $file) {
        $version = basename($file, '.php');
        $migration = require $file;
        $migration['up']($db);
        $insert->execute([':version' => $version, ':time' => time()]);
    }
}

function stage12Insert(PDO $db, string $table, array $row): int
{
    $columns = array_keys($row);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES (:'
        . implode(', :', $columns) . ')';
    $statement = $db->prepare($sql);
    foreach ($row as $column => $value) {
        $statement->bindValue(':' . $column, $value);
    }
    $statement->execute();
    return (int) $db->lastInsertId();
}

function stage12Counts(PDO $db, array $tables): array
{
    $counts = [];
    foreach ($tables as $table) {
        $counts[$table] = (int) $db->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
    }
    return $counts;
}

function stage12Rows(PDO $db, string $table, string $where = '1=1'): array
{
    return $db->query('SELECT * FROM `' . $table . '` WHERE ' . $where . ' ORDER BY 1')->fetchAll();
}

function stage12EnvWrite(string $path, array $values): void
{
    $lines = ["# Stage 12 isolated test environment\n"];
    foreach ($values as $name => $value) {
        $value = str_replace(["\r", "\n"], '', (string) $value);
        $lines[] = $name . '="' . addcslashes($value, "\\\"") . "\"\n";
    }
    file_put_contents($path, implode('', $lines), LOCK_EX);
}

if (getenv('STAGE05_ISOLATED_TARGET') !== '1') {
    fwrite(STDERR, "Refusing DB access: set STAGE05_ISOLATED_TARGET=1 for the dedicated loopback test instance.\n");
    exit(2);
}
$admin = stage05ValidateTarget();
$token = bin2hex(random_bytes(8));
$freshDb = 'stage05_stage12_' . $token;
$webDb = 'stage05_stage12_' . $token . '_w';
$yii2RefDb = 'stage06_' . $token . '_a';
$upgradeDb = 'stage06_' . $token . '_b';
$userRef = 's06_' . $token . '_a';
$userUp = 's06_' . $token . '_b';
$passwordRef = bin2hex(random_bytes(20));
$passwordUp = bin2hex(random_bytes(20));
$adminPassword = 'Stage12Admin!Pass9';
$legacyPassword = 'LegacyAdmin!Pass8';
$tempRoot = rtrim(sys_get_temp_dir(), '\\/') . '/stage12-test-' . $token;
$ownedDatabases = [$freshDb, $webDb, $yii2RefDb, $upgradeDb];
$ownedUsers = [$userRef, $userUp];
$userHost = stage05ClientHost($admin);
$quotedHost = $admin->quote($userHost);
$servers = [];
$failed = false;

try {
    mkdir($tempRoot, 0700, true);
    foreach ($ownedDatabases as $database) {
        $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    foreach ([[$userRef, $passwordRef, $yii2RefDb], [$userUp, $passwordUp, $upgradeDb]] as [$username, $password, $database]) {
        $admin->exec('CREATE USER ' . $admin->quote($username) . '@' . $quotedHost . ' IDENTIFIED BY ' . $admin->quote($password));
        $admin->exec("GRANT ALL PRIVILEGES ON `$database`.* TO " . $admin->quote($username) . '@' . $quotedHost);
    }

    // Historical 22-migration legacy installs on two isolated databases: a reference and an existing install to upgrade.
    foreach ([$yii2RefDb, $upgradeDb] as $database) {
        stage12LegacyMigrate($admin, $database);
    }
    $referenceSchema = stage12Schema($admin, $yii2RefDb);
    stage12Check(count($referenceSchema) === 30 && isset($referenceSchema['migration']), 'legacy reference schema has 30 tables including migration');

    // 1. Fresh native CLI installation.
    $freshEnvPath = $tempRoot . '/fresh.env';
    $freshLockPath = $tempRoot . '/fresh.install.lock';
    $freshBaseEnv = stage12Env([
        'APP_ENV_FILE' => $freshEnvPath, 'INSTALL_LOCK_FILE' => $freshLockPath,
        'DB_HOST' => '127.0.0.1', 'DB_PORT' => '13362', 'DB_NAME' => $freshDb,
        'DB_USER' => 'root', 'DB_PASSWORD' => '',
        'ADMIN_USERNAME' => 'installadmin', 'ADMIN_EMAIL' => 'installadmin@example.invalid',
        'ADMIN_PASSWORD' => $adminPassword, 'SITE_NAME' => 'Native Fresh Site',
        'SITE_ADDRESS' => 'Fresh address 12', 'SITE_URL' => 'http://127.0.0.1:' . STAGE12_WEB_PORT,
        'APP_LANGUAGE' => 'fa', 'ADMIN_LANGUAGE' => 'fa',
    ]);
    $install = stage12Run(['apps/yii3/yii', 'install', '--interactive=0'], $freshBaseEnv);
    stage12Check($install['code'] === 0, 'CLI fresh install exit=0 (' . trim($install['err']) . ')');
    stage12Check(str_contains($install['out'], '22 migrations were applied.') && str_contains($install['out'], 'Migrated up successfully.'), 'CLI fresh install applied 22 migrations');
    stage12Check(str_contains($install['out'], 'Seed data installed successfully.'), 'CLI fresh install seeded administrator');
    stage12Check(str_contains($install['out'], 'Installation completed.'), 'CLI fresh install reports completion');
    stage12Check(is_file($freshEnvPath) && is_file($freshLockPath), 'CLI fresh install writes env and lock files');
    $freshEnvText = (string) file_get_contents($freshEnvPath);
    stage12Check(!str_contains($freshEnvText, 'ADMIN_PASSWORD') && !str_contains($freshEnvText, $adminPassword), 'CLI env excludes administrator password');
    stage12Check(preg_match('/^APP_COOKIE_VALIDATION_KEY="[a-f0-9]{64}"$/m', $freshEnvText) === 1
        && preg_match('/^APP_ANALYTICS_KEY="[a-f0-9]{64}"$/m', $freshEnvText) === 1
        && preg_match('/^APP_DATA_ENCRYPTION_KEY="[a-f0-9]{64}"$/m', $freshEnvText) === 1, 'CLI env has random 64-hex application keys');
    $freshLock = json_decode((string) file_get_contents($freshLockPath), true);
    stage12Check(is_array($freshLock) && ($freshLock['language'] ?? '') === 'fa' && !empty($freshLock['installed_at']), 'CLI lock contains installation metadata');
    $freshDbPdo = stage12Db($admin, $freshDb);
    $freshSchema = stage12Schema($admin, $freshDb);
    stage12Check($freshSchema === $referenceSchema, 'native fresh schema is byte-identical (normalized) to legacy 22-migration install');
    $freshHistory = $freshDbPdo->query('SELECT version FROM migration ORDER BY version')->fetchAll(PDO::FETCH_COLUMN);
    $referenceHistory = stage12Db($admin, $yii2RefDb)->query('SELECT version FROM migration ORDER BY version')->fetchAll(PDO::FETCH_COLUMN);
    stage12Check($freshHistory === $referenceHistory && count($freshHistory) === 23, 'native migration history matches legacy install (base + 22 versions)');
    $freshAdmin = $freshDbPdo->query("SELECT * FROM user WHERE username = 'installadmin'")->fetch();
    stage12Check(is_array($freshAdmin) && password_verify($adminPassword, (string) $freshAdmin['password_hash']), 'CLI install creates administrator with verified password');
    $freshRole = $freshDbPdo->query("SELECT COUNT(*) FROM auth_assignment WHERE item_name = 'superAdmin' AND user_id = " . (int) $freshAdmin['id'])->fetchColumn();
    stage12Check((int) $freshRole === 1, 'CLI install assigns superAdmin to fresh administrator');
    $freshCompany = $freshDbPdo->query("SELECT content FROM site_setting WHERE type = 'CompanyName'")->fetchColumn();
    stage12Check($freshCompany === 'Native Fresh Site', 'CLI install configures site name');
    stage12Check((int) $freshDbPdo->query('SELECT COUNT(*) FROM page')->fetchColumn() === 0
        && (int) $freshDbPdo->query('SELECT COUNT(*) FROM visitor_daily')->fetchColumn() === 0, 'CLI install does not seed demo content or demo analytics');

    // Install lock protects the installed application.
    $locked = stage12Run(['apps/yii3/yii', 'install', '--interactive=0'], $freshBaseEnv);
    stage12Check($locked['code'] === 77 && str_contains($locked['err'] . $locked['out'], 'Installation is locked.'), 'second CLI install is refused by lock');
    $lockedForce = stage12Run(['apps/yii3/yii', 'install', '--force', '--interactive=0'], $freshBaseEnv);
    stage12Check($lockedForce['code'] === 77, 'non-interactive --force install still respects lock');
    stage12Check(password_verify($adminPassword, (string) $freshDbPdo->query("SELECT password_hash FROM user WHERE username = 'installadmin'")->fetchColumn()), 'refused reinstall does not change administrator');

    // CLI commands and errors on the fresh install.
    $freshCliEnv = stage12Env(['APP_ENV_FILE' => $freshEnvPath, 'APP_ANALYTICS_QUEUE_PATH' => $tempRoot . '/queue-fresh', 'ADMIN_USERNAME' => 'installadmin', 'ADMIN_EMAIL' => 'installadmin@example.invalid']);
    $migrate = stage12Run(['apps/yii3/yii', 'migrate', '--interactive=0'], $freshCliEnv);
    stage12Check($migrate['code'] === 0 && str_contains($migrate['out'], 'No new migrations found'), 'repeated migrate reports no new migrations');
    stage12Check(str_contains($migrate['out'], 'Migrated up successfully.'), 'repeated migrate reports success');
    $historyOut = stage12Run(['apps/yii3/yii', 'migrate/history'], $freshCliEnv);
    stage12Check($historyOut['code'] === 0 && str_contains($historyOut['out'], 'm000000_000000_base') && str_contains($historyOut['out'], 'm260824_000001'), 'migrate/history lists base and historical versions');
    $newOut = stage12Run(['apps/yii3/yii', 'migrate/new'], $freshCliEnv);
    stage12Check($newOut['code'] === 0 && str_contains($newOut['out'], 'No new migrations found'), 'migrate/new reports no pending migrations');
    $check = stage12Run(['apps/yii3/yii', 'install/check'], $freshCliEnv);
    stage12Check($check['code'] === 0 && str_contains($check['out'], 'ready'), 'install/check succeeds after installation');
    $help = stage12Run(['apps/yii3/yii', 'help'], $freshCliEnv);
    stage12Check($help['code'] === 0 && str_contains($help['out'], 'analytics/process') && str_contains($help['out'], 'install/check'), 'CLI help lists native commands');
    $unknown = stage12Run(['apps/yii3/yii', 'unknown-command'], $freshCliEnv);
    stage12Check($unknown['code'] === 64 && str_contains($unknown['err'], 'Unknown command'), 'CLI rejects unknown command with usage code');
    $badCleanup = stage12Run(['apps/yii3/yii', 'analytics/cleanup', '0'], $freshCliEnv);
    stage12Check($badCleanup['code'] === 64, 'analytics/cleanup rejects non-positive retention');
    $missingDb = stage12Run(['apps/yii3/yii', 'migrate', '--interactive=0'], stage12Env(['APP_ENV_FILE' => $tempRoot . '/missing.env']));
    stage12Check($missingDb['code'] === 1 && str_contains($missingDb['err'], 'Database configuration is missing'), 'CLI fails clearly when database configuration is missing');

    // 2. Seed is insert-only and does not overwrite existing content or repeat rows.
    $freshDbPdo->exec("UPDATE site_setting SET content = 'Existing Company' WHERE type = 'CompanyName'");
    $freshDbPdo->prepare("UPDATE site_setting SET content = 'Existing About' WHERE type = 'About'")->execute();
    if ((int) $freshDbPdo->query("SELECT COUNT(*) FROM site_setting WHERE type = 'About'")->fetchColumn() === 0) {
        stage12Insert($freshDbPdo, 'site_setting', ['user_id' => (int) $freshAdmin['id'], 'type' => 'About', 'content' => 'Existing About']);
    }
    $now = time();
    stage12Insert($freshDbPdo, 'page', [
        'title' => 'Existing Page', 'slug' => 'existing-page', 'summary' => 'Existing summary', 'content' => '<p>Existing</p>',
        'status' => 'published', 'robots' => 'index,follow', 'created_by' => (int) $freshAdmin['id'],
        'updated_by' => (int) $freshAdmin['id'], 'created_at' => $now, 'updated_at' => $now,
    ]);
    $seedZero = stage12Run(['apps/yii3/yii', 'seed', '0'], $freshCliEnv);
    stage12Check($seedZero['code'] === 0 && str_contains($seedZero['out'], 'Seed data installed successfully.'), 'seed 0 succeeds (code=' . $seedZero['code'] . '; err=' . trim($seedZero['err']) . ')');
    stage12Check((int) $freshDbPdo->query('SELECT COUNT(*) FROM page')->fetchColumn() === 1, 'seed 0 does not add demo content');
    $adminHash = (string) $freshDbPdo->query("SELECT password_hash FROM user WHERE username = 'installadmin'")->fetchColumn();
    $seedTables = ['user', 'auth_assignment', 'site_setting', 'page', 'blog_post', 'portfolio_item', 'carousel', 'home_section',
        'media', 'menu_item', 'faq', 'blog_tag', 'blog_post_tag', 'contact_submission', 'order_submission',
        'opportunity_submission', 'visitor_daily', 'visitor_page_daily', 'visitor_country_daily', 'visitor_unique'];
    $seedDemo = stage12Run(['apps/yii3/yii', 'seed', '1'], $freshCliEnv);
    stage12Check($seedDemo['code'] === 0, 'seed 1 installs demo content');
    stage12Check($freshDbPdo->query("SELECT content FROM site_setting WHERE type = 'CompanyName'")->fetchColumn() === 'Existing Company'
        && $freshDbPdo->query("SELECT content FROM site_setting WHERE type = 'About'")->fetchColumn() === 'Existing About', 'seed preserves existing settings');
    stage12Check((int) $freshDbPdo->query("SELECT COUNT(*) FROM page WHERE slug = 'existing-page'")->fetchColumn() === 1
        && (int) $freshDbPdo->query('SELECT COUNT(*) FROM visitor_daily')->fetchColumn() > 0, 'seed keeps existing page and seeds demo analytics only when empty');
    $afterFirstSeed = stage12Counts($freshDbPdo, $seedTables);
    $seedAgain = stage12Run(['apps/yii3/yii', 'seed', '1'], $freshCliEnv);
    stage12Check($seedAgain['code'] === 0, 'second seed 1 succeeds');
    $afterSecondSeed = stage12Counts($freshDbPdo, $seedTables);
    stage12Check($afterFirstSeed === $afterSecondSeed, 'repeated seed does not duplicate any seeded table row');
    stage12Check($freshDbPdo->query("SELECT content FROM site_setting WHERE type = 'CompanyName'")->fetchColumn() === 'Existing Company'
        && (int) $freshDbPdo->query("SELECT COUNT(*) FROM page WHERE slug = 'existing-page'")->fetchColumn() === 1, 'repeated seed does not overwrite or remove existing content');
    stage12Check($freshDbPdo->query("SELECT password_hash FROM user WHERE username = 'installadmin'")->fetchColumn() === $adminHash, 'seed without ADMIN_PASSWORD keeps existing password');
    $seedZeroAgain = stage12Run(['apps/yii3/yii', 'seed', '0'], $freshCliEnv);
    $afterZeroSeed = stage12Counts($freshDbPdo, $seedTables);
    stage12Check($seedZeroAgain['code'] === 0 && $afterZeroSeed === $afterSecondSeed, 'seed 0 after demo seed is a no-op');

    // 3. Upgrade an existing Yii2-migrated database without re-seeding or overwriting data.
    $upgradeDbPdo = stage12Db($admin, $upgradeDb);
    $upgradeRuntime = $tempRoot . '/yii2-upgrade-runtime';
    $upgradeNow = time();
    $legacyUserId = stage12Insert($upgradeDbPdo, 'user', [
        'username' => 'admin', 'full_name' => 'Legacy Admin', 'auth_key' => bin2hex(random_bytes(16)),
        'password_hash' => password_hash($legacyPassword, PASSWORD_DEFAULT), 'email' => 'legacy@example.invalid',
        'status' => 10, 'created_at' => $upgradeNow, 'updated_at' => $upgradeNow,
    ]);
    stage12Insert($upgradeDbPdo, 'auth_assignment', ['item_name' => 'superAdmin', 'user_id' => (string) $legacyUserId, 'created_at' => $upgradeNow]);
    stage12Insert($upgradeDbPdo, 'site_setting', ['user_id' => $legacyUserId, 'type' => 'CompanyName', 'content' => 'Legacy Company']);
    stage12Insert($upgradeDbPdo, 'site_setting', ['user_id' => $legacyUserId, 'type' => 'About', 'content' => 'Legacy About']);
    stage12Insert($upgradeDbPdo, 'page', [
        'title' => 'Legacy Page', 'slug' => 'legacy-page', 'summary' => 'Legacy summary', 'content' => '<p>Legacy</p>',
        'status' => 'published', 'robots' => 'index,follow', 'created_by' => $legacyUserId, 'updated_by' => $legacyUserId,
        'created_at' => $upgradeNow, 'updated_at' => $upgradeNow,
    ]);
    stage12Insert($upgradeDbPdo, 'contact_submission', [
        'name' => 'Legacy Contact', 'phone_number' => '02100000009', 'email' => 'legacy@example.invalid',
        'subject' => 'Legacy', 'body' => 'Legacy message',
    ]);
    stage12Insert($upgradeDbPdo, 'visitor_daily', ['visit_date' => '2024-01-01', 'page_views' => 5, 'visitors' => 2]);
    $upgradeSchemaBefore = stage12Schema($admin, $upgradeDb);
    $upgradeHistoryBefore = $upgradeDbPdo->query('SELECT version, apply_time FROM migration ORDER BY version')->fetchAll();
    $legacySnapshot = [
        'user' => stage12Rows($upgradeDbPdo, 'user'),
        'site_setting' => stage12Rows($upgradeDbPdo, 'site_setting'),
        'page' => stage12Rows($upgradeDbPdo, 'page'),
        'contact_submission' => stage12Rows($upgradeDbPdo, 'contact_submission'),
        'visitor_daily' => stage12Rows($upgradeDbPdo, 'visitor_daily'),
        'auth_assignment' => stage12Rows($upgradeDbPdo, 'auth_assignment'),
    ];
    $upgradeEnvPath = $tempRoot . '/upgrade.env';
    stage12EnvWrite($upgradeEnvPath, [
        'DB_HOST' => '127.0.0.1', 'DB_PORT' => '13362', 'DB_NAME' => $upgradeDb,
        'DB_USER' => $userUp, 'DB_PASSWORD' => $passwordUp,
        'APP_COOKIE_VALIDATION_KEY' => bin2hex(random_bytes(32)),
        'APP_DATA_ENCRYPTION_KEY' => bin2hex(random_bytes(32)),
        'APP_ANALYTICS_KEY' => bin2hex(random_bytes(32)),
        'APP_ANALYTICS_QUEUE_PATH' => $tempRoot . '/queue-upgrade',
    ]);
    $upgradeEnv = stage12Env(['APP_ENV_FILE' => $upgradeEnvPath, 'ADMIN_USERNAME' => 'admin']);
    $upgradeMigrate = stage12Run(['apps/yii3/yii', 'migrate', '--interactive=0'], $upgradeEnv);
    stage12Check($upgradeMigrate['code'] === 0 && str_contains($upgradeMigrate['out'], 'No new migrations found'), 'upgrade migrate recognizes existing Yii2 history');
    stage12Check(stage12Schema($admin, $upgradeDb) === $upgradeSchemaBefore, 'upgrade migrate does not alter schema');
    stage12Check($upgradeDbPdo->query('SELECT version, apply_time FROM migration ORDER BY version')->fetchAll() === $upgradeHistoryBefore, 'upgrade migrate preserves migration history');
    $upgradeSeed = stage12Run(['apps/yii3/yii', 'seed', '1'], $upgradeEnv);
    stage12Check($upgradeSeed['code'] === 0, 'upgrade seed succeeds on existing data');
    $legacySnapshot['user'] = stage12Rows($upgradeDbPdo, 'user');
    $legacySnapshot['auth_assignment'] = stage12Rows($upgradeDbPdo, 'auth_assignment');
    foreach (['site_setting', 'page', 'contact_submission', 'visitor_daily'] as $table) {
        $statement = $upgradeDbPdo->query('SELECT * FROM `' . $table . '` ORDER BY 1');
        $rows = $statement->fetchAll();
        $before = $table === 'site_setting'
            ? array_values(array_filter($legacySnapshot[$table], static fn(array $row): bool => in_array($row['type'], ['CompanyName', 'About'], true)))
            : $legacySnapshot[$table];
        $match = true;
        foreach ($before as $expected) {
            $found = false;
            foreach ($rows as $actual) {
                if ($actual == $expected) {
                    $found = true;
                    break;
                }
            }
            $match = $match && $found;
        }
        stage12Check($match, 'upgrade seed preserves existing ' . $table . ' rows');
    }
    stage12Check(password_verify($legacyPassword, (string) $upgradeDbPdo->query("SELECT password_hash FROM user WHERE username = 'admin'")->fetchColumn()), 'upgrade seed does not reset existing administrator password');
    stage12Check((int) $upgradeDbPdo->query('SELECT COUNT(*) FROM user')->fetchColumn() === 1
        && (int) $upgradeDbPdo->query('SELECT COUNT(*) FROM auth_assignment WHERE user_id = ' . $legacyUserId)->fetchColumn() === 1, 'upgrade seed does not duplicate existing administrator or assignment');
    $upgradeCounts = stage12Counts($upgradeDbPdo, $seedTables);
    $upgradeSeedAgain = stage12Run(['apps/yii3/yii', 'seed', '1'], $upgradeEnv);
    stage12Check($upgradeSeedAgain['code'] === 0 && stage12Counts($upgradeDbPdo, $seedTables) === $upgradeCounts, 'repeated upgrade seed is idempotent');

    // 4. Web installer workflow, CSRF, validation, and install lock.
    stage05PortAvailable(STAGE12_WEB_PORT);
    $webEnvPath = $tempRoot . '/web.env';
    $webLockPath = $tempRoot . '/web.install.lock';
    $webInstallEnv = stage12Env([
        'APP_ENV_FILE' => $webEnvPath, 'INSTALL_LOCK_FILE' => $webLockPath,
        'APP_ANALYTICS_QUEUE_PATH' => $tempRoot . '/queue-install',
        'STAGE12_RUNTIME_PATH' => $tempRoot . '/stage12-runtime-install',
    ]);
    $webLog = $tempRoot . '/web-install-server.log';
    [$installerProcess, $installerBase] = stage12StartServer(
        [PHP_BINARY, '-d', 'date.timezone=UTC', '-S', '127.0.0.1:' . STAGE12_WEB_PORT,
            '-t', dirname(__DIR__) . '/public', dirname(__DIR__) . '/public/router.php'],
        $webInstallEnv,
        $webLog,
        '/install.php',
    );
    $servers[] = $installerProcess;
    $installerJar = $tempRoot . '/installer.cookies';
    $getInstall = stage12Http($installerBase, 'GET', '/install.php', null, $installerJar);
    stage12Check($getInstall['status'] === 200 && str_contains($getInstall['body'], 'data-installer-form')
        && str_contains($getInstall['body'], 'data-installer-loading'), 'web installer step 1 renders form and AJAX loading markers');
    $csp = implode('; ', $getInstall['headers']['content-security-policy'] ?? []);
    stage12Check(str_contains($csp, "script-src 'nonce-") && str_contains($csp, "connect-src 'self'"),
        'web installer serves nonce CSP without unsafe-inline script');
    preg_match('/name="_csrf" value="([^"]+)"/', $getInstall['body'], $csrfMatch);
    $csrf = $csrfMatch[1] ?? '';
    stage12Check(strlen($csrf) >= 32, 'web installer provides CSRF token');
    $badCsrf = stage12Http($installerBase, 'POST', '/install.php', ['_csrf' => 'bad', 'language' => 'en'], $installerJar);
    stage12Check($badCsrf['status'] === 400, 'web installer rejects invalid CSRF token');
    $step = stage12Http($installerBase, 'POST', '/install.php', ['_csrf' => $csrf, 'language' => 'en'], $installerJar);
    stage12Check($step['status'] === 200 && str_contains($step['body'], 'PHP requirements'), 'web installer step 1 normalizes to step 2');
    $step = stage12Http($installerBase, 'POST', '/install.php', ['_csrf' => $csrf, 'action' => 'next'], $installerJar);
    stage12Check(str_contains($step['body'], 'Directory permissions'), 'web installer step 2 advances to step 3');
    $step = stage12Http($installerBase, 'POST', '/install.php', ['_csrf' => $csrf, 'action' => 'next'], $installerJar);
    stage12Check(str_contains($step['body'], 'Database settings'), 'web installer step 3 advances to step 4');
    $step = stage12Http($installerBase, 'POST', '/install.php', [
        '_csrf' => $csrf, 'action' => 'next', 'host' => '127.0.0.1', 'port' => '13362',
        'name' => $webDb, 'user' => 'root', 'password' => '',
    ], $installerJar);
    stage12Check(str_contains($step['body'], 'Test database connection'), 'web installer database step advances to connection test');
    $step = stage12Http($installerBase, 'POST', '/install.php', ['_csrf' => $csrf, 'action' => 'next'], $installerJar);
    stage12Check(str_contains($step['body'], 'Create database schema'), 'web installer connection test advances to migrations');
    $step = stage12Http($installerBase, 'POST', '/install.php', ['_csrf' => $csrf, 'action' => 'next'], $installerJar);
    stage12Check(str_contains($step['body'], 'Primary administrator'), 'web installer migrations advance to administrator');
    $weak = stage12Http($installerBase, 'POST', '/install.php', [
        '_csrf' => $csrf, 'action' => 'next', 'username' => 'webadmin',
        'email' => 'webadmin@example.invalid', 'password' => 'short',
    ], $installerJar);
    stage12Check($weak['status'] === 200 && str_contains($weak['body'], 'Administrator password must contain')
        && str_contains($weak['body'], 'Primary administrator'), 'web installer rejects weak administrator password');
    $webAdminPassword = 'WebAdmin!Stage12#9';
    $step = stage12Http($installerBase, 'POST', '/install.php', [
        '_csrf' => $csrf, 'action' => 'next', 'username' => 'webadmin',
        'email' => 'webadmin@example.invalid', 'password' => $webAdminPassword,
    ], $installerJar);
    stage12Check(str_contains($step['body'], 'Site settings'), 'web installer administrator step advances to site settings');
    $step = stage12Http($installerBase, 'POST', '/install.php', [
        '_csrf' => $csrf, 'action' => 'next', 'name' => 'Web Installed Site', 'address' => 'Web address 12',
        'url' => 'http://127.0.0.1:' . STAGE12_WEB_PORT, 'language' => 'fa', 'admin_language' => 'en',
    ], $installerJar);
    stage12Check(str_contains($step['body'], 'Installation completed successfully'), 'web installer completes installation');
    stage12Check(is_file($webEnvPath) && is_file($webLockPath), 'web installer writes environment and lock files');
    $webEnvText = (string) file_get_contents($webEnvPath);
    stage12Check(!str_contains($webEnvText, 'ADMIN_PASSWORD') && !str_contains($webEnvText, $webAdminPassword), 'web installer environment excludes administrator password');
    $webDbPdo = stage12Db($admin, $webDb);
    stage12Check(count(stage12Schema($admin, $webDb)) === 30, 'web installer creates all 30 tables');
    $webAdmin = $webDbPdo->query("SELECT * FROM user WHERE username = 'webadmin'")->fetch();
    stage12Check(is_array($webAdmin) && password_verify($webAdminPassword, (string) $webAdmin['password_hash']), 'web installer creates administrator');
    stage12Check($webDbPdo->query("SELECT content FROM site_setting WHERE type = 'CompanyName'")->fetchColumn() === 'Web Installed Site'
        && $webDbPdo->query("SELECT content FROM site_setting WHERE type = 'Address'")->fetchColumn() === 'Web address 12', 'web installer stores site settings');
    $lockedWeb = stage12Http($installerBase, 'GET', '/install.php', null, $installerJar);
    stage12Check($lockedWeb['status'] === 403 && str_contains($lockedWeb['body'], 'Installer is locked.'), 'web installer is blocked after lock file exists');
    stage05StopServer($installerProcess);
    $servers = [];
    $webCliEnv = stage12Env(['APP_ENV_FILE' => $webEnvPath, 'APP_ANALYTICS_QUEUE_PATH' => $tempRoot . '/queue-web']);
    $webCheck = stage12Run(['apps/yii3/yii', 'install/check'], $webCliEnv);
    stage12Check($webCheck['code'] === 0, 'install/check succeeds for web-installed environment');

    // 5. Visitor analytics from HTTP through queue, worker, dedupe, failure recovery, lock, and cleanup.
    $queueDir = $tempRoot . '/queue-web';
    $analyticsEnv = stage12Env([
        'APP_ENV_FILE' => $webEnvPath,
        'APP_ANALYTICS_QUEUE_PATH' => $queueDir,
        'STAGE12_RUNTIME_PATH' => $tempRoot . '/stage12-runtime-web',
    ]);
    [$webProcess, $webBase] = stage12StartServer(
        [PHP_BINARY, '-d', 'date.timezone=UTC', '-S', '127.0.0.1:' . STAGE12_WEB_PORT,
            '-t', dirname(__DIR__) . '/public', dirname(__DIR__) . '/public/router.php'],
        $analyticsEnv,
        $tempRoot . '/web-analytics-server.log',
        '/fa',
    );
    $servers[] = $webProcess;
    $webJar = $tempRoot . '/web.cookies';
    $visitOne = stage12Http($webBase, 'GET', '/fa', null, $webJar, ['User-Agent: Mozilla/5.0 Stage12AnalyticsBrowser']);
    $visitTwo = stage12Http($webBase, 'GET', '/fa', null, $webJar, ['User-Agent: Mozilla/5.0 Stage12AnalyticsBrowser']);
    stage12Check($visitOne['status'] === 200 && $visitTwo['status'] === 200, 'native web app serves public page for analytics');
    $queueFile = $queueDir . '/events.jsonl';
    stage12Check(is_file($queueFile), 'middleware creates events.jsonl queue file');
    $queuedLines = array_values(array_filter(explode("\n", trim((string) file_get_contents($queueFile)))));
    stage12Check(count($queuedLines) === 2, 'middleware enqueues one event per public GET');
    $event = json_decode($queuedLines[0], true);
    stage12Check(is_array($event) && array_keys($event) === ['event_id', 'date', 'path', 'country', 'visitor_hash']
        && preg_match('/^[a-f0-9]{32}$/', (string) $event['event_id']) === 1
        && preg_match('/^[a-f0-9]{64}$/', (string) $event['visitor_hash']) === 1
        && $event['path'] === '/fa' && $event['date'] === gmdate('Y-m-d'), 'queue event matches Yii2 format without personal data');
    $eventTwo = json_decode($queuedLines[1], true);
    stage12Check($eventTwo['visitor_hash'] === $event['visitor_hash'] && $eventTwo['event_id'] !== $event['event_id'], 'same visitor gets same daily hash and unique event id');
    $beforeCount = count($queuedLines);
    stage12Http($webBase, 'POST', '/fa', ['x' => '1'], $webJar, ['User-Agent: Mozilla/5.0 Stage12AnalyticsBrowser']);
    stage12Http($webBase, 'GET', '/admin/users', null, $webJar, ['User-Agent: Mozilla/5.0 Stage12AnalyticsBrowser']);
    stage12Http($webBase, 'GET', '/fa', null, $webJar, ['User-Agent: Googlebot/2.1']);
    stage12Http($webBase, 'GET', '/does-not-exist-' . $token, null, $webJar, ['User-Agent: Mozilla/5.0 Stage12AnalyticsBrowser']);
    $afterExcluded = array_values(array_filter(explode("\n", trim((string) file_get_contents($queueFile)))));
    stage12Check(count($afterExcluded) === $beforeCount, 'POST, admin, bot, and error responses are not queued');
    stage12Check(is_file($queueDir . '/.lock'), 'queue lock file exists');
    stage05StopServer($webProcess);
    $servers = [];

    $process = stage12Run(['apps/yii3/yii', 'analytics/process', '1'], $analyticsEnv);
    stage12Check($process['code'] === 0 && str_contains($process['out'], 'Processed 2 analytics events.'), 'worker processes queued events once');
    stage12Check(!is_file($queueFile) && glob($queueDir . '/events-*.processing') === [], 'worker clears queue and processing files on success');
    $daily = $webDbPdo->query("SELECT page_views, visitors FROM visitor_daily WHERE visit_date = '" . gmdate('Y-m-d') . "'")->fetch();
    $page = $webDbPdo->query("SELECT page_views, visitors FROM visitor_page_daily WHERE path = '/fa' AND visit_date = '" . gmdate('Y-m-d') . "'")->fetch();
    $country = $webDbPdo->query("SELECT page_views, visitors FROM visitor_country_daily WHERE country_code = 'ZZ' AND visit_date = '" . gmdate('Y-m-d') . "'")->fetch();
    stage12Check((int) ($daily['page_views'] ?? -1) === 2 && (int) ($daily['visitors'] ?? -1) === 1, 'worker aggregates page views and unique visitors');
    stage12Check((int) ($page['page_views'] ?? -1) === 2 && (int) ($page['visitors'] ?? -1) === 1
        && (int) ($country['page_views'] ?? -1) === 2 && (int) ($country['visitors'] ?? -1) === 1, 'worker aggregates page and country dimensions');
    stage12Check((int) $webDbPdo->query('SELECT COUNT(*) FROM visitor_unique')->fetchColumn() === 5, 'worker writes dedupe markers for event, site, country, page');
    $repeat = stage12Run(['apps/yii3/yii', 'analytics/process', '1'], $analyticsEnv);
    stage12Check($repeat['code'] === 0 && trim($repeat['out']) === '', 'repeated worker run with empty queue is a no-op');
    stage12Check((int) $webDbPdo->query("SELECT page_views FROM visitor_daily WHERE visit_date = '" . gmdate('Y-m-d') . "'")->fetchColumn() === 2, 'repeated worker does not double count');

    $duplicateEvent = [
        'event_id' => bin2hex(random_bytes(16)), 'date' => gmdate('Y-m-d'), 'path' => '/duplicate',
        'country' => 'DE', 'visitor_hash' => hash('sha256', 'duplicate-visitor'),
    ];
    file_put_contents($queueFile, json_encode($duplicateEvent) . "\n" . json_encode($duplicateEvent) . "\n");
    $duplicateRun = stage12Run(['apps/yii3/yii', 'analytics/process', '1'], $analyticsEnv);
    stage12Check($duplicateRun['code'] === 0 && str_contains($duplicateRun['out'], 'Processed 2 analytics events.'), 'worker reads duplicate event lines');
    $dupPage = $webDbPdo->query("SELECT page_views, visitors FROM visitor_page_daily WHERE path = '/duplicate'")->fetch();
    stage12Check((int) $dupPage['page_views'] === 1 && (int) $dupPage['visitors'] === 1, 'duplicate event id is counted once');
    stage12Check((int) $webDbPdo->query("SELECT page_views FROM visitor_daily WHERE visit_date = '" . gmdate('Y-m-d') . "'")->fetchColumn() === 3, 'duplicate event does not inflate site totals');

    // Half-processed file: one valid event, one malformed line, one valid event.
    $beforeDaily = (int) $webDbPdo->query("SELECT page_views FROM visitor_daily WHERE visit_date = '" . gmdate('Y-m-d') . "'")->fetchColumn();
    $recoverOne = [
        'event_id' => bin2hex(random_bytes(16)), 'date' => gmdate('Y-m-d'), 'path' => '/recover-one',
        'country' => 'FR', 'visitor_hash' => hash('sha256', 'recover-one'),
    ];
    $recoverTwo = [
        'event_id' => bin2hex(random_bytes(16)), 'date' => gmdate('Y-m-d'), 'path' => '/recover-two',
        'country' => 'FR', 'visitor_hash' => hash('sha256', 'recover-two'),
    ];
    file_put_contents($queueFile, json_encode($recoverOne) . "\n{broken-json\n" . json_encode($recoverTwo) . "\n");
    $brokenRun = stage12Run(['apps/yii3/yii', 'analytics/process', '1'], $analyticsEnv);
    stage12Check($brokenRun['code'] !== 0, 'worker fails on malformed event line');
    stage12Check(!is_file($queueFile), 'failed queue claim moved events.jsonl out of the live queue');
    $processingFiles = glob($queueDir . '/events-*.processing') ?: [];
    stage12Check(count($processingFiles) === 1 && str_contains((string) file_get_contents($processingFiles[0]), '{broken-json'),
        'half-processed file is preserved with all original lines');
    stage12Check((int) $webDbPdo->query("SELECT page_views FROM visitor_daily WHERE visit_date = '" . gmdate('Y-m-d') . "'")->fetchColumn() === $beforeDaily + 1,
        'valid event before malformed line is committed');
    stage12Check((int) $webDbPdo->query("SELECT COUNT(*) FROM visitor_page_daily WHERE path = '/recover-two'")->fetchColumn() === 0,
        'event after malformed line is not silently dropped or counted');
    $recoveryLines = array_values(array_filter(explode("\n", (string) file_get_contents($processingFiles[0])),
        static fn(string $line): bool => trim($line) !== '' && $line[0] === '{' && $line !== '{broken-json' && str_contains($line, '"event_id"')));
    file_put_contents($queueFile, implode("\n", $recoveryLines) . "\n");
    unlink($processingFiles[0]);
    $recoverRun = stage12Run(['apps/yii3/yii', 'analytics/process', '1'], $analyticsEnv);
    stage12Check($recoverRun['code'] === 0 && str_contains($recoverRun['out'], 'Processed 2 analytics events.'), 'repaired queue file processes after failure');
    stage12Check((int) $webDbPdo->query("SELECT page_views FROM visitor_page_daily WHERE path = '/recover-one'")->fetchColumn() === 1
        && (int) $webDbPdo->query("SELECT page_views FROM visitor_page_daily WHERE path = '/recover-two'")->fetchColumn() === 1,
        'recovery does not double count first event and completes second event');
    stage12Check((int) $webDbPdo->query("SELECT page_views FROM visitor_daily WHERE visit_date = '" . gmdate('Y-m-d') . "'")->fetchColumn() === $beforeDaily + 2,
        'site total reflects exactly the two recovered events');

    // Worker lock prevents a concurrent worker from claiming or processing the queue.
    $lockEvent = [
        'event_id' => bin2hex(random_bytes(16)), 'date' => gmdate('Y-m-d'), 'path' => '/locked',
        'country' => 'IR', 'visitor_hash' => hash('sha256', 'locked'),
    ];
    file_put_contents($queueFile, json_encode($lockEvent) . "\n");
    $queueForLock = new AnalyticsQueue($queueDir);
    $workerLock = $queueForLock->acquireWorkerLock();
    stage12Check(is_resource($workerLock), 'worker lock can be acquired');
    $blockedRun = stage12Run(['apps/yii3/yii', 'analytics/process', '1'], $analyticsEnv);
    stage12Check($blockedRun['code'] === 1 && str_contains($blockedRun['err'], 'Another analytics worker is already running.'), 'second worker is refused while lock is held');
    stage12Check(is_file($queueFile) && (int) $webDbPdo->query("SELECT COUNT(*) FROM visitor_page_daily WHERE path = '/locked'")->fetchColumn() === 0,
        'blocked worker consumes no queue event');
    $queueForLock->releaseWorkerLock($workerLock);
    $unlockedRun = stage12Run(['apps/yii3/yii', 'analytics/process', '1'], $analyticsEnv);
    stage12Check($unlockedRun['code'] === 0 && str_contains($unlockedRun['out'], 'Processed 1 analytics events.'), 'worker resumes after lock release');
    stage12Check((int) $webDbPdo->query("SELECT page_views FROM visitor_page_daily WHERE path = '/locked'")->fetchColumn() === 1, 'resumed worker processes locked event once');

    // Two simultaneous workers on one queue: event is counted exactly once, never twice.
    $parallelEvent = [
        'event_id' => bin2hex(random_bytes(16)), 'date' => gmdate('Y-m-d'), 'path' => '/parallel',
        'country' => 'IR', 'visitor_hash' => hash('sha256', 'parallel'),
    ];
    file_put_contents($queueFile, json_encode($parallelEvent) . "\n");
    $parallels = [];
    for ($i = 0; $i < 2; ++$i) {
        $parallels[] = proc_open(
            [PHP_BINARY, 'apps/yii3/yii', 'analytics/process', '1'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $parallelPipes[$i],
            dirname(__DIR__, 3),
            $analyticsEnv,
        );
        fclose($parallelPipes[$i][0]);
    }
    $parallelCodes = [];
    foreach ($parallels as $i => $parallelProcess) {
        stream_get_contents($parallelPipes[$i][1]);
        stream_get_contents($parallelPipes[$i][2]);
        fclose($parallelPipes[$i][1]);
        fclose($parallelPipes[$i][2]);
        $parallelCodes[] = proc_close($parallelProcess);
    }
    $parallelPage = (int) $webDbPdo->query("SELECT page_views FROM visitor_page_daily WHERE path = '/parallel'")->fetchColumn();
    stage12Check(!in_array(2, $parallelCodes, true) && $parallelPage === 1 && !is_file($queueFile),
        'simultaneous workers never count the same event twice (codes=' . implode(',', $parallelCodes) . ', views=' . $parallelPage . ')');

    // Cleanup removes only expired dedupe markers and is idempotent.
    $oldDate = gmdate('Y-m-d', strtotime('-200 days'));
    $newDate = gmdate('Y-m-d');
    stage12Insert($webDbPdo, 'visitor_unique', [
        'visit_date' => $oldDate, 'visitor_hash' => hash('sha256', 'expired'),
        'dimension_type' => 'event', 'dimension_value' => bin2hex(random_bytes(16)),
    ]);
    stage12Insert($webDbPdo, 'visitor_unique', [
        'visit_date' => $newDate, 'visitor_hash' => hash('sha256', 'recent'),
        'dimension_type' => 'event', 'dimension_value' => bin2hex(random_bytes(16)),
    ]);
    $recentBefore = (int) $webDbPdo->query("SELECT COUNT(*) FROM visitor_unique WHERE visit_date = '$newDate'")->fetchColumn();
    $cleanup = stage12Run(['apps/yii3/yii', 'analytics/cleanup', '90'], $analyticsEnv);
    stage12Check($cleanup['code'] === 0 && str_contains($cleanup['out'], 'Removed 1 expired analytics markers.'), 'analytics cleanup removes only expired dedupe markers');
    $recentAfter = (int) $webDbPdo->query("SELECT COUNT(*) FROM visitor_unique WHERE visit_date = '$newDate'")->fetchColumn();
    stage12Check((int) $webDbPdo->query("SELECT COUNT(*) FROM visitor_unique WHERE visit_date = '$oldDate'")->fetchColumn() === 0
        && $recentAfter === $recentBefore,
        'cleanup keeps recent markers');
    stage12Check((int) $webDbPdo->query("SELECT COUNT(*) FROM visitor_daily")->fetchColumn() > 0, 'cleanup preserves aggregate reports');
    $cleanupAgain = stage12Run(['apps/yii3/yii', 'analytics/cleanup', '90'], $analyticsEnv);
    stage12Check($cleanupAgain['code'] === 0 && str_contains($cleanupAgain['out'], 'Removed 0 expired analytics markers.'), 'repeated cleanup is idempotent');

    fwrite(STDOUT, json_encode(['status' => 'passed', 'checks' => $checks], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL);
} catch (Throwable $exception) {
    $failed = true;
    fwrite(STDERR, 'Stage 12 console operations test failed: ' . $exception->getMessage() . PHP_EOL);
    foreach ($servers as $server) {
        stage05StopServer($server);
    }
    foreach ([$tempRoot . '/web-install-server.log', $tempRoot . '/web-analytics-server.log'] as $log) {
        if (is_file($log)) {
            fwrite(STDERR, basename($log) . ":\n" . substr((string) file_get_contents($log), -2500) . PHP_EOL);
        }
    }
    throw $exception;
} finally {
    foreach (array_reverse($servers) as $server) {
        stage05StopServer($server);
    }
    foreach ($ownedDatabases as $database) {
        if (preg_match('/^(stage05_stage12_|stage06_)[a-z0-9_]+$/D', $database)) {
            $admin->exec("DROP DATABASE IF EXISTS `$database`");
        }
    }
    foreach ($ownedUsers as $username) {
        if (preg_match('/^s06_[a-f0-9]{16}_[ab]$/D', $username)) {
            $admin->exec('DROP USER IF EXISTS ' . $admin->quote($username) . '@' . $quotedHost);
        }
    }
    if (is_dir($tempRoot)) {
        stage05DeleteTree($tempRoot);
    }
    if (!$failed) {
        fwrite(STDOUT, "Isolated Stage 12 databases, users, queues, sessions, logs, env files, and runtime directories were removed.\n");
    } else {
        fwrite(STDERR, "Isolated Stage 12 fixtures and runtimes were removed after the failure.\n");
    }
}
