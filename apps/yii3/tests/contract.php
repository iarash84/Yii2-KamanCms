<?php

declare(strict_types=1);

const STAGE05_YII2_PORT = 8137;
const STAGE05_YII3_PORT = 8138;

function stage05RequiredEnv(string $name): string
{
    $value = getenv($name);
    if ($value === false) {
        throw new RuntimeException('Required isolated test setting is missing: ' . $name);
    }

    return $value;
}

function stage05ValidateTarget(): PDO
{
    if (getenv('STAGE05_ISOLATED_TARGET') !== '1') {
        throw new RuntimeException('Set STAGE05_ISOLATED_TARGET=1 only for the dedicated loopback test MySQL.');
    }

    $dsn = stage05RequiredEnv('STAGE05_ADMIN_DSN');
    $username = stage05RequiredEnv('STAGE05_ADMIN_USER');
    $password = getenv('STAGE05_ADMIN_PASSWORD');
    $password = $password === false ? '' : $password;
    if (
        $username !== 'root'
        || !preg_match('/^mysql:host=127\.0\.0\.1;port=13362;charset=utf8mb4$/i', $dsn)
    ) {
        throw new RuntimeException('Stage 05 fixtures may only use the dedicated MySQL instance on 127.0.0.1:13362.');
    }

    $db = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $actual = strtolower(rtrim(str_replace('\\', '/', (string) $db->query('SELECT @@datadir')->fetchColumn()), '/'));
    if ($actual !== 'c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db') {
        throw new RuntimeException('Unexpected isolated MySQL data directory.');
    }
    return $db;
}

function stage05CreateSchema(PDO $db, string $database): void
{
    $db->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $tables = [
        'user' => <<<'SQL'
CREATE TABLE `%s`.`user` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `username` varchar(255) NOT NULL,
    `full_name` varchar(160) DEFAULT NULL,
    `auth_key` varchar(32) NOT NULL,
    `password_hash` varchar(255) NOT NULL,
    `password_reset_token` varchar(255) DEFAULT NULL,
    `email` varchar(255) NOT NULL,
    `status` smallint NOT NULL DEFAULT 10,
    `created_at` int NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq-stage05-username` (`username`),
    UNIQUE KEY `uq-stage05-email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'auth_rule' => <<<'SQL'
CREATE TABLE `%s`.`auth_rule` (
    `name` varchar(64) NOT NULL,
    `data` blob,
    `created_at` int DEFAULT NULL,
    `updated_at` int DEFAULT NULL,
    PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'auth_item' => <<<'SQL'
CREATE TABLE `%s`.`auth_item` (
    `name` varchar(64) NOT NULL,
    `type` smallint NOT NULL,
    `description` text,
    `rule_name` varchar(64) DEFAULT NULL,
    `data` blob,
    `created_at` int DEFAULT NULL,
    `updated_at` int DEFAULT NULL,
    PRIMARY KEY (`name`),
    KEY `idx-stage05-auth-rule` (`rule_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'auth_item_child' => <<<'SQL'
CREATE TABLE `%s`.`auth_item_child` (
    `parent` varchar(64) NOT NULL,
    `child` varchar(64) NOT NULL,
    PRIMARY KEY (`parent`, `child`),
    KEY `idx-stage05-auth-child` (`child`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'auth_assignment' => <<<'SQL'
CREATE TABLE `%s`.`auth_assignment` (
    `item_name` varchar(64) NOT NULL,
    `user_id` varchar(64) NOT NULL,
    `created_at` int DEFAULT NULL,
    PRIMARY KEY (`item_name`, `user_id`),
    KEY `idx-stage05-assignment-user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'media' => <<<'SQL'
CREATE TABLE `%s`.`media` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `path` varchar(255) NOT NULL,
    `original_name` varchar(255) NOT NULL,
    `mime_type` varchar(100) NOT NULL,
    `extension` varchar(16) NOT NULL,
    `size` bigint unsigned NOT NULL,
    `alt_text` varchar(255) DEFAULT NULL,
    `folder` varchar(120) DEFAULT NULL,
    `created_by` int unsigned DEFAULT NULL,
    `created_at` int NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq-stage05-media-path` (`path`),
    KEY `idx-stage05-media-mime` (`mime_type`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'page' => <<<'SQL'
CREATE TABLE `%s`.`page` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `title` varchar(255) NOT NULL,
    `slug` varchar(180) NOT NULL,
    `summary` text,
    `content` text,
    `status` varchar(20) NOT NULL DEFAULT 'draft',
    `publish_at` int DEFAULT NULL,
    `unpublish_at` int DEFAULT NULL,
    `featured_media_id` int unsigned DEFAULT NULL,
    `seo_title` varchar(255) DEFAULT NULL,
    `seo_description` varchar(320) DEFAULT NULL,
    `seo_keywords` varchar(500) DEFAULT NULL,
    `canonical_url` varchar(500) DEFAULT NULL,
    `robots` varchar(50) NOT NULL DEFAULT 'index,follow',
    `created_by` int unsigned DEFAULT NULL,
    `updated_by` int unsigned DEFAULT NULL,
    `created_at` int NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq-stage05-page-slug` (`slug`),
    KEY `idx-stage05-page-publication` (`status`, `publish_at`, `unpublish_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'content_translation' => <<<'SQL'
CREATE TABLE `%s`.`content_translation` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `entity_type` varchar(64) NOT NULL,
    `entity_id` int unsigned NOT NULL,
    `language` varchar(12) NOT NULL,
    `attribute` varchar(64) NOT NULL,
    `value` text,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq-stage05-translation` (`entity_type`, `entity_id`, `language`, `attribute`),
    KEY `idx-stage05-translation-language` (`language`),
    KEY `idx-stage05-translation-value` (`entity_type`, `language`, `attribute`, `value`(180))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'admin_audit' => <<<'SQL'
CREATE TABLE `%s`.`admin_audit` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned DEFAULT NULL,
    `route` varchar(180) NOT NULL,
    `action` varchar(80) NOT NULL,
    `method` varchar(10) NOT NULL,
    `details` text,
    `ip` varchar(45) DEFAULT NULL,
    `user_agent` varchar(500) DEFAULT NULL,
    `created_at` int NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx-stage05-audit-user` (`user_id`, `created_at`),
    KEY `idx-stage05-audit-route` (`route`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'login_attempt' => <<<'SQL'
CREATE TABLE `%s`.`login_attempt` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `username` varchar(50) DEFAULT NULL,
    `success` tinyint NOT NULL DEFAULT 0,
    `ip` varchar(45) DEFAULT NULL,
    `user_agent` text,
    `created_at` int NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx-stage05-login-user` (`username`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    ];

    foreach ($tables as $sql) {
        $db->exec(sprintf($sql, $database));
    }
}

function stage05Seed(PDO $db, string $database, string $password): void
{
    $now = time();
    $users = [
        ['stage05-editor', 'Editor fixture', password_hash($password, PASSWORD_DEFAULT), 'stage05-editor@example.invalid'],
        ['stage05-member', 'Member fixture', password_hash($password, PASSWORD_DEFAULT), 'stage05-member@example.invalid'],
    ];
    $insertUser = $db->prepare(
        "INSERT INTO `$database`.`user` (username, full_name, auth_key, password_hash, email, status, created_at, updated_at)
         VALUES (:username, :full_name, :auth_key, :password_hash, :email, 10, :created_at, :updated_at)",
    );
    foreach ($users as [$name, $fullName, $hash, $email]) {
        $insertUser->execute([
            ':username' => $name,
            ':full_name' => $fullName,
            ':auth_key' => bin2hex(random_bytes(16)),
            ':password_hash' => $hash,
            ':email' => $email,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }

    $items = [
        ['guest', 1], ['editor', 1], ['admin', 1], ['superAdmin', 1],
        ['accessAdmin', 2], ['managePages', 2], ['manageMedia', 2],
    ];
    $insertItem = $db->prepare(
        "INSERT INTO `$database`.`auth_item` (name, type, description, rule_name, created_at, updated_at)
         VALUES (:name, :type, :description, NULL, :created_at, :updated_at)",
    );
    foreach ($items as [$name, $type]) {
        $insertItem->execute([
            ':name' => $name,
            ':type' => $type,
            ':description' => 'Synthetic Stage 05 ' . $name,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }

    $children = [
        ['editor', 'accessAdmin'], ['editor', 'managePages'], ['editor', 'manageMedia'],
        ['admin', 'editor'], ['superAdmin', 'admin'],
    ];
    $insertChild = $db->prepare(
        "INSERT INTO `$database`.`auth_item_child` (parent, child) VALUES (:parent, :child)",
    );
    foreach ($children as [$parent, $child]) {
        $insertChild->execute([':parent' => $parent, ':child' => $child]);
    }
    $db->prepare(
        "INSERT INTO `$database`.`auth_assignment` (item_name, user_id, created_at)
         SELECT 'editor', id, :created_at FROM `$database`.`user` WHERE username = 'stage05-editor'",
    )->execute([':created_at' => $now]);

    $db->prepare(
        "INSERT INTO `$database`.`page`
         (id, title, slug, summary, content, status, publish_at, unpublish_at, seo_title, seo_description, seo_keywords, canonical_url, robots, created_by, updated_by, created_at, updated_at)
         VALUES (1, :title, 'stage05-about', :summary, :content, 'published', NULL, NULL, NULL, :description, NULL, NULL, 'index,follow', NULL, NULL, :created_at, :updated_at)",
    )->execute([
        ':title' => 'دربارهٔ آزمایشی',
        ':summary' => 'خلاصهٔ مصنوعی',
        ':content' => 'محتوای آزمایشی برای مقایسه',
        ':description' => 'توضیحات آزمایشی',
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
    $db->prepare(
        "INSERT INTO `$database`.`page`
         (id, title, slug, summary, content, status, robots, created_at, updated_at)
         VALUES (2, 'Draft fixture', 'stage05-draft', NULL, NULL, 'draft', 'noindex,follow', :created_at, :updated_at)",
    )->execute([':created_at' => $now, ':updated_at' => $now]);

    $insertTranslation = $db->prepare(
        "INSERT INTO `$database`.`content_translation`
         (entity_type, entity_id, language, attribute, value, updated_at)
         VALUES ('Page', 1, 'en', :attribute, :value, :updated_at)",
    );
    foreach ([
        'title' => 'About sample',
        'slug' => 'stage05-about-en',
        'summary' => 'Synthetic summary',
        'content' => 'Synthetic content for comparison',
    ] as $attribute => $value) {
        $insertTranslation->execute([
            ':attribute' => $attribute,
            ':value' => $value,
            ':updated_at' => $now,
        ]);
    }
}

function stage05CloneDatabase(PDO $db, string $source, string $destination): void
{
    $db->exec("CREATE DATABASE `$destination` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $tables = $db->query("SHOW TABLES FROM `$source`")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $db->exec("CREATE TABLE `$destination`.`$table` LIKE `$source`.`$table`");
        $db->exec("INSERT INTO `$destination`.`$table` SELECT * FROM `$source`.`$table`");
    }
}

function stage05CreateAppUser(PDO $db, string $username, string $password, string $database): void
{
    $quotedUser = $db->quote($username);
    $quotedPassword = $db->quote($password);
    $db->exec("CREATE USER {$quotedUser}@'127.0.0.1' IDENTIFIED BY {$quotedPassword}");
    $db->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `$database`.* TO {$quotedUser}@'127.0.0.1'");
}

function stage05RemoveDatabase(PDO $db, string $database): void
{
    if (preg_match('/^stage05_[a-z0-9_]+$/i', $database)) {
        $db->exec("DROP DATABASE IF EXISTS `$database`");
    }
}

function stage05RemoveUser(PDO $db, string $username): void
{
    if (preg_match('/^stage05_[a-z0-9_]+$/i', $username)) {
        $db->exec("DROP USER IF EXISTS " . $db->quote($username) . "@'127.0.0.1'");
    }
}

function stage05CreateRuntime(string $prefix, string $token): string
{
    $path = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . $prefix . $token;
    if (!mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('Unable to create isolated Stage 05 runtime.');
    }

    return $path;
}

function stage05DeleteTree(string $path): void
{
    $root = realpath($path);
    $temp = realpath(sys_get_temp_dir());
    if (
        $root === false
        || $temp === false
        || !str_starts_with(strtolower($root), strtolower(rtrim($temp, '\\/') . DIRECTORY_SEPARATOR))
        || !str_starts_with(strtolower(basename($root)), 'stage05-')
    ) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($root);
}

function stage05PortAvailable(int $port): void
{
    $socket = @stream_socket_server('tcp://127.0.0.1:' . $port, $errorCode, $errorMessage);
    if ($socket === false) {
        throw new RuntimeException('Required loopback HTTP port is unavailable: ' . $port . ' (' . $errorMessage . ')');
    }
    fclose($socket);
}

function stage05StartServer(array $command, array $environment, string $logPath): array
{
    $environment = array_merge(getenv(), $environment);
    $process = proc_open(
        $command,
        [
            0 => ['pipe', 'r'],
            1 => ['file', $logPath, 'ab'],
            2 => ['file', $logPath, 'ab'],
        ],
        $pipes,
        dirname(__DIR__),
        $environment,
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start an isolated Stage 05 HTTP server.');
    }
    fclose($pipes[0]);

    return [$process, proc_get_status($process)['pid']];
}

function stage05StopServer(mixed $process): void
{
    if (!is_resource($process)) {
        return;
    }
    $status = proc_get_status($process);
    if ($status['running']) {
        proc_terminate($process);
    }
    proc_close($process);
}

function stage05WaitForPage(string $baseUrl, string $path, int $timeoutSeconds = 15): void
{
    $deadline = microtime(true) + $timeoutSeconds;
    $lastStatus = '';
    $lastBody = '';
    do {
        $context = stream_context_create(['http' => ['timeout' => 1, 'ignore_errors' => true]]);
        $response = @file_get_contents($baseUrl . $path, false, $context);
        $statusLine = $http_response_header[0] ?? '';
        if ($response !== false && preg_match('/\s200\s/', $statusLine)) {
            return;
        }
        $lastStatus = $statusLine;
        $lastBody = is_string($response) ? substr(trim(preg_replace('/\s+/', ' ', strip_tags($response))), 0, 1200) : '';
        usleep(100000);
    } while (microtime(true) < $deadline);

    throw new RuntimeException(
        'Isolated HTTP server did not serve its seeded public page: ' . $baseUrl
        . '; response=' . $lastStatus . '; body=' . $lastBody,
    );
}

final class Stage05HttpClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $cookieFile,
    ) {
        file_put_contents($cookieFile, '');
    }

    public function request(string $method, string $path, ?array $form = null): array
    {
        $responseHeaders = [];
        $handle = curl_init($this->baseUrl . $path);
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_HTTPHEADER => ['User-Agent: stage05-contract-fixture/1.0'],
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
            curl_setopt($handle, CURLOPT_HTTPHEADER, [
                'User-Agent: stage05-contract-fixture/1.0',
                'Content-Type: application/x-www-form-urlencoded',
            ]);
        }

        $body = curl_exec($handle);
        if ($body === false) {
            $message = curl_error($handle);
            curl_close($handle);
            throw new RuntimeException('Stage 05 loopback HTTP request failed: ' . $message);
        }
        $result = [
            'status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
            'headers' => $responseHeaders,
            'body' => (string) $body,
        ];
        curl_close($handle);

        return $result;
    }
}

function stage05CsrfToken(array $response): string
{
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $document->loadHTML($response['body']);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) {
        throw new RuntimeException('A login or edit form did not return parseable HTML.');
    }
    $nodes = (new DOMXPath($document))->query('//input[@name="_csrf"]/@value');
    if ($nodes === false || $nodes->length !== 1) {
        throw new RuntimeException('Expected exactly one real CSRF token field in the response.');
    }

    return (string) $nodes->item(0)->nodeValue;
}

function stage05Check(array &$checks, string $name, bool $passed, array $details = []): void
{
    $checks[] = ['name' => $name, 'passed' => $passed, 'details' => $details];
    if (!$passed) {
        throw new RuntimeException('Contract assertion failed: ' . $name);
    }
}

function stage05PageState(PDO $db, string $database): array
{
    $page = $db->query(
        "SELECT title, slug, summary, content, status, publish_at, unpublish_at, created_by, updated_by
         FROM `$database`.`page` WHERE id = 1",
    )->fetch(PDO::FETCH_ASSOC);
    $translations = $db->query(
        "SELECT language, attribute, value FROM `$database`.`content_translation`
         WHERE entity_type = 'Page' AND entity_id = 1 ORDER BY language, attribute",
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($page as $key => $value) {
        if (in_array($key, ['publish_at', 'unpublish_at', 'created_by', 'updated_by'], true) && $value !== null) {
            $page[$key] = (int) $value;
        }
    }
    foreach ($translations as &$translation) {
        $translation['value'] = (string) $translation['value'];
    }
    unset($translation);

    return ['page' => $page, 'translations' => $translations];
}

function stage05AdminAuditCount(PDO $db, string $database): int
{
    return (int) $db->query(
        "SELECT COUNT(*) FROM `$database`.`admin_audit` WHERE route = 'admin/page/update'",
    )->fetchColumn();
}

function stage05LoginAttempts(PDO $db, string $database): int
{
    return (int) $db->query("SELECT COUNT(*) FROM `$database`.`login_attempt`")->fetchColumn();
}

function stage05RunTarget(
    string $name,
    string $baseUrl,
    string $cookiePath,
    PDO $adminDb,
    string $database,
    string $password,
): array {
    $checks = [];
    $client = new Stage05HttpClient($baseUrl, $cookiePath . '-editor');
    $fa = $client->request('GET', '/fa/stage05-about');
    stage05Check($checks, $name . '.public.fa', $fa['status'] === 200 && str_contains($fa['body'], 'دربارهٔ آزمایشی'), [
        'status' => $fa['status'],
    ]);
    $en = $client->request('GET', '/en/stage05-about-en');
    stage05Check($checks, $name . '.public.en', $en['status'] === 200 && str_contains($en['body'], 'About sample'), [
        'status' => $en['status'],
    ]);
    if ($name === 'yii3') {
        stage05Check($checks, $name . '.language.direction-and-navigation',
            str_contains($fa['body'], 'lang="fa-IR" dir="rtl"')
            && str_contains($en['body'], 'lang="en-US" dir="ltr"')
            && str_contains($fa['body'], 'href="/en/stage05-about-en"')
            && str_contains($en['body'], 'href="/fa/stage05-about"'));
        $asset = $client->request('GET', '/assets/copied/css/fonts.css');
        stage05Check($checks, $name . '.copied-assets-served', $asset['status'] === 200 && str_contains($asset['body'], 'IranSansZ'));
    }
    $draft = $client->request('GET', '/fa/stage05-draft');
    stage05Check($checks, $name . '.draft.hidden', $draft['status'] === 404, ['status' => $draft['status']]);

    $guest = $client->request('GET', '/admin/page/update?id=1');
    $guestLocation = $guest['headers']['location'][0] ?? '';
    stage05Check($checks, $name . '.guest.redirect', $guest['status'] === 302 && str_contains($guestLocation, '/fa/login'), [
        'status' => $guest['status'],
        'location' => $guestLocation,
    ]);

    $loginPage = $client->request('GET', '/fa/login');
    $csrf = stage05CsrfToken($loginPage);
    $baselineState = stage05PageState($adminDb, $database);
    $auditBeforeCsrf = stage05AdminAuditCount($adminDb, $database);
    $withoutToken = $client->request('POST', '/fa/login', [
        'LoginForm' => ['username' => 'stage05-editor', 'password' => $password],
    ]);
    $stage05CsrfRejected = $withoutToken['status'] >= 400 && $withoutToken['status'] < 500;
    stage05Check($checks, $name . '.csrf.missing-rejected', $stage05CsrfRejected, [
        'status' => $withoutToken['status'],
    ]);
    $badToken = $client->request('POST', '/fa/login', [
        '_csrf' => 'invalid-stage05-token',
        'LoginForm' => ['username' => 'stage05-editor', 'password' => $password],
    ]);
    stage05Check($checks, $name . '.csrf.invalid-rejected', $badToken['status'] >= 400 && $badToken['status'] < 500, [
        'status' => $badToken['status'],
    ]);
    stage05Check(
        $checks,
        $name . '.csrf.no-domain-write',
        stage05PageState($adminDb, $database) === $baselineState
            && stage05AdminAuditCount($adminDb, $database) === $auditBeforeCsrf,
    );

    $badLogin = $client->request('POST', '/fa/login', [
        '_csrf' => $csrf,
        'LoginForm' => ['username' => 'stage05-editor', 'password' => 'incorrect-stage05-password'],
    ]);
    stage05Check($checks, $name . '.login.bad-password-rejected', $badLogin['status'] === 200, [
        'status' => $badLogin['status'],
        'genericError' => str_contains(strtolower($badLogin['body']), 'incorrect')
            || str_contains(strtolower($badLogin['body']), 'invalid'),
    ]);
    $unknownLogin = $client->request('POST', '/fa/login', [
        '_csrf' => $csrf,
        'LoginForm' => ['username' => 'stage05-unknown', 'password' => 'not-a-real-password'],
    ]);
    stage05Check($checks, $name . '.login.unknown-denied', $unknownLogin['status'] === 200 && !str_contains($unknownLogin['body'], 'password_hash'));
    $guestWrite = $client->request('POST', '/admin/page/update?id=1', ['_csrf' => $csrf, 'Page' => ['title' => 'Guest write']]);
    stage05Check($checks, $name . '.guest.post-denied-no-write', $guestWrite['status'] === 302 && stage05PageState($adminDb, $database) === $baselineState);
    $login = $client->request('POST', '/fa/login', [
        '_csrf' => $csrf,
        'LoginForm' => ['username' => 'stage05-editor', 'password' => $password],
        'returnUrl' => '/admin/page/update?id=1',
    ]);
    $loginLocation = $login['headers']['location'][0] ?? '';
    stage05Check($checks, $name . '.login.valid', $login['status'] === 302 && str_contains($loginLocation, '/admin/page/update'), [
        'status' => $login['status'],
        'location' => $loginLocation,
    ]);

    $editorPage = $client->request('GET', '/admin/page/update?id=1');
    $editorCsrf = stage05CsrfToken($editorPage);
    stage05Check($checks, $name . '.editor.page-form', $editorPage['status'] === 200, [
        'status' => $editorPage['status'],
        'hasCsrf' => true,
    ]);
    stage05Check($checks, $name . '.editor.field-contract', str_contains($editorPage['body'], 'name="Page[title]"') && str_contains($editorPage['body'], 'name="translations[en][title]"'));
    $beforeInvalid = stage05PageState($adminDb, $database);
    $beforeEditCsrfAudit = stage05AdminAuditCount($adminDb, $database);
    foreach ([null, 'invalid-stage05-edit-token'] as $token) {
        $payload = ['Page' => ['title' => 'Must not save', 'slug' => 'must-not-save', 'status' => 'published']];
        if ($token !== null) {
            $payload['_csrf'] = $token;
        }
        $rejected = $client->request('POST', '/admin/page/update?id=1', $payload);
        stage05Check($checks, $name . '.edit.csrf.' . ($token === null ? 'missing' : 'invalid'), $rejected['status'] >= 400 && $rejected['status'] < 500 && stage05PageState($adminDb, $database) === $beforeInvalid && stage05AdminAuditCount($adminDb, $database) === $beforeEditCsrfAudit);
    }
    $invalidPost = $client->request('POST', '/admin/page/update?id=1', [
        '_csrf' => $editorCsrf,
        'Page' => [
            'title' => 'Invalid edit',
            'slug' => 'admin',
            'status' => 'published',
            'summary' => 'must not persist',
            'content' => 'must not persist',
            'publish_at' => '',
            'unpublish_at' => '',
        ],
        'translations' => [
            'en' => ['title' => 'Invalid edit', 'slug' => 'admin', 'summary' => '', 'content' => ''],
        ],
    ]);
    stage05Check($checks, $name . '.validation.reserved-slug', $invalidPost['status'] === 200 && (str_contains($invalidPost['body'], 'error-summary') || str_contains($invalidPost['body'], 'role="alert"')), [
        'status' => $invalidPost['status'],
        'errorVisible' => str_contains(strtolower($invalidPost['body']), 'reserved')
            || str_contains(strtolower($invalidPost['body']), 'invalid'),
    ]);
    stage05Check($checks, $name . '.validation.no-write', stage05PageState($adminDb, $database) === $beforeInvalid);

    foreach ([
        'required-title' => ['title' => '', 'slug' => 'stage05-about', 'status' => 'published'],
        'duplicate-slug' => ['title' => 'Duplicate', 'slug' => 'stage05-draft', 'status' => 'published'],
        'invalid-status' => ['title' => 'Invalid', 'slug' => 'stage05-about', 'status' => 'unknown'],
        'scheduled-without-date' => ['title' => 'Invalid schedule', 'slug' => 'stage05-about', 'status' => 'scheduled', 'publish_at' => ''],
    ] as $case => $pageInput) {
        $invalid = $client->request('POST', '/admin/page/update?id=1', ['_csrf' => $editorCsrf, 'Page' => $pageInput]);
        stage05Check($checks, $name . '.validation.' . $case, $invalid['status'] === 200 && stage05PageState($adminDb, $database) === $beforeInvalid);
    }
    $validPost = $client->request('POST', '/admin/page/update?id=1', [
        '_csrf' => $editorCsrf,
        'Page' => [
            'title' => 'به‌روزرسانی آزمایشی',
            'slug' => 'stage05-about-updated',
            'summary' => 'خلاصهٔ به‌روزشده',
            'content' => 'متن به‌روزشدهٔ مصنوعی',
            'status' => 'published',
            'publish_at' => '',
            'unpublish_at' => '',
        ],
        'translations' => [
            'en' => [
                'title' => 'Updated synthetic page',
                'slug' => 'stage05-about-updated-en',
                'summary' => 'Updated synthetic summary',
                'content' => 'Updated synthetic content',
            ],
        ],
    ]);
    $saveLocation = $validPost['headers']['location'][0] ?? '';
    stage05Check($checks, $name . '.edit.valid-saved', $validPost['status'] === 302 && str_contains($saveLocation, '/admin/page/index'), [
        'status' => $validPost['status'],
        'location' => $saveLocation,
    ]);

    $state = stage05PageState($adminDb, $database);
    stage05Check(
        $checks,
        $name . '.edit.persisted',
        $state['page']['title'] === 'به‌روزرسانی آزمایشی'
            && $state['page']['slug'] === 'stage05-about-updated'
            && $state['page']['status'] === 'published'
            && $state['page']['created_by'] === 1
            && $state['page']['updated_by'] === 1
            && in_array(
                ['language' => 'en', 'attribute' => 'title', 'value' => 'Updated synthetic page'],
                $state['translations'],
                true,
            ),
    );
    $publicAfterSave = $client->request('GET', '/en/stage05-about-updated-en');
    stage05Check(
        $checks,
        $name . '.edit.public-after-save',
        $publicAfterSave['status'] === 200 && str_contains($publicAfterSave['body'], 'Updated synthetic page'),
        ['status' => $publicAfterSave['status']],
    );
    $beforeTranslationFailure = stage05PageState($adminDb, $database);
    $translationFailure = $client->request('POST', '/admin/page/update?id=1', [
        '_csrf' => $editorCsrf,
        'Page' => ['title' => 'Must roll back', 'slug' => 'stage05-rollback', 'status' => 'published'],
        'translations' => ['en' => ['slug' => 'admin']],
    ]);
    stage05Check($checks, $name . '.translation.failure-atomic', $translationFailure['status'] === 200 && stage05PageState($adminDb, $database) === $beforeTranslationFailure);
    $auditCount = stage05AdminAuditCount($adminDb, $database);
    stage05Check($checks, $name . '.audit.editor-requests', $auditCount >= 3, ['count' => $auditCount]);

    $memberClient = new Stage05HttpClient($baseUrl, $cookiePath . '-member');
    $memberGate = $memberClient->request('GET', '/admin/page/update?id=1');
    stage05Check(
        $checks,
        $name . '.member.guest-gate',
        $memberGate['status'] === 302 && str_contains($memberGate['headers']['location'][0] ?? '', '/fa/login'),
        ['status' => $memberGate['status']],
    );
    $memberLoginPage = $memberClient->request('GET', '/fa/login');
    $memberCsrf = stage05CsrfToken($memberLoginPage);
    $memberLogin = $memberClient->request('POST', '/fa/login', [
        '_csrf' => $memberCsrf,
        'LoginForm' => ['username' => 'stage05-member', 'password' => $password],
        'returnUrl' => '/admin/page/update?id=1',
    ]);
    stage05Check($checks, $name . '.member.login', $memberLogin['status'] === 302, ['status' => $memberLogin['status']]);
    $memberAdmin = $memberClient->request('GET', '/admin/page/update?id=1');
    stage05Check($checks, $name . '.member.denied', $memberAdmin['status'] === 403, ['status' => $memberAdmin['status']]);
    $memberToken = $memberCsrf;
    $memberPost = $memberClient->request('POST', '/admin/page/update?id=1', ['_csrf' => $memberToken, 'Page' => ['title' => 'Forbidden write']]);
    stage05Check($checks, $name . '.member.post-denied-no-write', $memberPost['status'] === 403 && stage05PageState($adminDb, $database) === $state);
    $missing = $client->request('GET', '/fa/stage05-does-not-exist');
    stage05Check($checks, $name . '.public.missing', $missing['status'] === 404);
    $missingEdit = $client->request('GET', '/admin/page/update?id=999999');
    stage05Check($checks, $name . '.edit.missing', $missingEdit['status'] === 404);

    return [
        'checks' => $checks,
        'finalState' => $state,
        'csrfStatuses' => [
            'missing' => $withoutToken['status'],
            'invalid' => $badToken['status'],
        ],
        'guestLocation' => $guestLocation,
        'loginAttempts' => stage05LoginAttempts($adminDb, $database),
        'auditCount' => $auditCount,
        'cookieHeaders' => $login['headers']['set-cookie'] ?? [],
    ];
}

// Share fixture and HTTP helpers without starting the original contract runner.
if (defined('STAGE05_HELPERS_ONLY') && STAGE05_HELPERS_ONLY) {
    return;
}

$adminDb = null;
$databaseNames = [];
$applicationUsers = [];
$runtimePaths = [];
$servers = [];
$testFailed = false;

try {
    $adminDb = stage05ValidateTarget();
    $seedPassword = bin2hex(random_bytes(16));
    $token = bin2hex(random_bytes(6));
    $sourceDatabase = 'stage05_seed_' . $token;
    $yii2Database = 'stage05_yii2_' . $token;
    $yii3Database = 'stage05_yii3_' . $token;
    $databaseNames = [$sourceDatabase, $yii2Database, $yii3Database];
    $yii2User = 'stage05_y2_' . $token;
    $yii3User = 'stage05_y3_' . $token;
    $yii2Password = bin2hex(random_bytes(24));
    $yii3Password = bin2hex(random_bytes(24));
    $applicationUsers = [$yii2User, $yii3User];
    $yii2Runtime = stage05CreateRuntime('stage05-yii2-', $token);
    $yii3Runtime = stage05CreateRuntime('stage05-yii3-', $token);
    $runtimePaths = [$yii2Runtime, $yii3Runtime];

    stage05PortAvailable(STAGE05_YII2_PORT);
    stage05PortAvailable(STAGE05_YII3_PORT);
    stage05CreateSchema($adminDb, $sourceDatabase);
    stage05Seed($adminDb, $sourceDatabase, $seedPassword);
    $adminDb->exec("ALTER TABLE `$sourceDatabase`.user ADD avatar VARCHAR(255), ADD job_title VARCHAR(120), ADD phone VARCHAR(32), ADD location VARCHAR(160), ADD website VARCHAR(255), ADD bio TEXT");
    $adminDb->exec("CREATE TABLE `$sourceDatabase`.system_setting (`key` VARCHAR(100) PRIMARY KEY, value TEXT, is_secret TINYINT NOT NULL DEFAULT 0)");
    $adminDb->exec("CREATE TABLE `$sourceDatabase`.site_setting (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, type VARCHAR(32) NULL, content TEXT NULL, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP)");
    $adminDb->exec("CREATE TABLE `$sourceDatabase`.menu_item (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, parent_id INT UNSIGNED NULL, label VARCHAR(120) NOT NULL, url VARCHAR(500) NOT NULL, location VARCHAR(32) NOT NULL, sort_order INT NOT NULL DEFAULT 0, status TINYINT NOT NULL DEFAULT 1)");
    stage05CloneDatabase($adminDb, $sourceDatabase, $yii2Database);
    stage05CloneDatabase($adminDb, $sourceDatabase, $yii3Database);
    stage05CreateAppUser($adminDb, $yii2User, $yii2Password, $yii2Database);
    stage05CreateAppUser($adminDb, $yii3User, $yii3Password, $yii3Database);

    $repositoryRoot = dirname(__DIR__, 3);
    $yii2Base = 'http://127.0.0.1:' . STAGE05_YII2_PORT;
    $yii3Base = 'http://127.0.0.1:' . STAGE05_YII3_PORT;
    [$yii2Process, $yii2Pid] = stage05StartServer(
        [
            PHP_BINARY, '-d', 'date.timezone=UTC', '-S', '127.0.0.1:' . STAGE05_YII2_PORT,
            '-t', $repositoryRoot . '/frontend/web', __DIR__ . '/yii2-router.php',
        ],
        [
            'STAGE05_YII2_DB_DSN' => "mysql:host=127.0.0.1;port=13362;dbname={$yii2Database};charset=utf8mb4",
            'STAGE05_YII2_DB_USER' => $yii2User,
            'STAGE05_YII2_DB_PASSWORD' => $yii2Password,
            'STAGE05_YII2_RUNTIME_PATH' => $yii2Runtime,
        ],
        $yii2Runtime . '/yii2-server.log',
    );
    $servers[] = $yii2Process;
    [$yii3Process, $yii3Pid] = stage05StartServer(
        [
            PHP_BINARY, '-d', 'date.timezone=UTC', '-S', '127.0.0.1:' . STAGE05_YII3_PORT,
            '-t', $repositoryRoot . '/apps/yii3/public', $repositoryRoot . '/apps/yii3/public/router.php',
        ],
        [
            'STAGE05_DB_HOST' => '127.0.0.1',
            'STAGE05_DB_PORT' => '13362',
            'STAGE05_DB_NAME' => $yii3Database,
            'STAGE05_DB_USER' => $yii3User,
            'STAGE05_DB_PASSWORD' => $yii3Password,
            'STAGE05_RUNTIME_PATH' => $yii3Runtime,
            'STAGE07_COOKIE_KEY' => bin2hex(random_bytes(32)),
        ],
        $yii3Runtime . '/yii3-server.log',
    );
    $servers[] = $yii3Process;

    stage05WaitForPage($yii2Base, '/fa/stage05-about');
    stage05WaitForPage($yii3Base, '/fa/stage05-about');

    $yii2Result = stage05RunTarget(
        'yii2',
        $yii2Base,
        $yii2Runtime . '/cookies',
        $adminDb,
        $yii2Database,
        $seedPassword,
    );
    $yii3Result = stage05RunTarget(
        'yii3',
        $yii3Base,
        $yii3Runtime . '/cookies',
        $adminDb,
        $yii3Database,
        $seedPassword,
    );

    $stateParity = $yii2Result['finalState'] === $yii3Result['finalState'];
    $result = [
        'status' => $stateParity ? 'passed' : 'failed',
        'yii2_checks' => count($yii2Result['checks']),
        'yii3_checks' => count($yii3Result['checks']),
        'yii2_failed_checks' => array_values(array_filter($yii2Result['checks'], static fn(array $check): bool => !$check['passed'])),
        'yii3_failed_checks' => array_values(array_filter($yii3Result['checks'], static fn(array $check): bool => !$check['passed'])),
        'final_database_state_equal' => $stateParity,
        'known_contract_differences' => [
            'csrf_status' => ['yii2' => $yii2Result['csrfStatuses'], 'yii3' => $yii3Result['csrfStatuses']],
            'guest_redirect' => ['yii2' => $yii2Result['guestLocation'], 'yii3' => $yii3Result['guestLocation']],
            'login_attempt_rows' => ['yii2' => $yii2Result['loginAttempts'], 'yii3' => $yii3Result['loginAttempts']],
            'admin_audit_rows' => ['yii2' => $yii2Result['auditCount'], 'yii3' => $yii3Result['auditCount']],
            'session_set_cookie' => [
                'yii2' => array_map(static fn(string $cookie): string => preg_replace('/=[^;]*/', '=REDACTED', $cookie), $yii2Result['cookieHeaders']),
                'yii3' => array_map(static fn(string $cookie): string => preg_replace('/=[^;]*/', '=REDACTED', $cookie), $yii3Result['cookieHeaders']),
            ],
        ],
    ];
    if (!$stateParity) {
        $testFailed = true;
        throw new RuntimeException('Yii2/Yii3 synthetic persisted content and translation state differ.');
    }

    fwrite(STDOUT, json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL);

    $holdSeconds = 0;
    foreach ($argv as $argument) {
        if (preg_match('/^--hold-seconds=(\d+)$/', $argument, $match)) {
            $holdSeconds = min((int) $match[1], 300);
        }
    }
    if ($holdSeconds > 0) {
        fwrite(STDOUT, 'Visual smoke endpoints remain on loopback for ' . $holdSeconds . ' seconds; temporary fixtures will then be removed.' . PHP_EOL);
        sleep($holdSeconds);
    }
} catch (Throwable $exception) {
    $testFailed = true;
    fwrite(STDERR, 'Stage 05 contract failed: ' . $exception->getMessage() . PHP_EOL);
    foreach ($runtimePaths as $runtimePath) {
        foreach (['yii2-server.log', 'yii3-server.log', 'logs/app.log', 'logs/stage05.log'] as $logName) {
            $logPath = $runtimePath . DIRECTORY_SEPARATOR . $logName;
            if (is_file($logPath)) {
                $lines = file($logPath, FILE_IGNORE_NEW_LINES);
                fwrite(STDERR, basename($runtimePath) . '/' . $logName . ':' . PHP_EOL);
                $diagnostics = array_filter($lines ?: [], static fn(string $line): bool => preg_match('/Exception|Error|Invalid|not exist|not found|alias/i', $line) === 1);
                fwrite(STDERR, implode(PHP_EOL, array_slice($diagnostics, -12)) . PHP_EOL);
            }
        }
    }
    throw $exception;
} finally {
    foreach (array_reverse($servers) as $server) {
        stage05StopServer($server);
    }
    if ($adminDb instanceof PDO) {
        foreach (array_reverse($databaseNames) as $database) {
            stage05RemoveDatabase($adminDb, $database);
        }
        foreach ($applicationUsers as $username) {
            stage05RemoveUser($adminDb, $username);
        }
    }
    foreach ($runtimePaths as $runtimePath) {
        stage05DeleteTree($runtimePath);
    }
    if (!$testFailed) {
        fwrite(STDOUT, "Isolated Stage 05 databases, app users, sessions, logs, and runtime directories were removed.\n");
    } else {
        fwrite(STDERR, "Isolated Stage 05 fixtures and runtimes were removed after the failure.\n");
    }
}
