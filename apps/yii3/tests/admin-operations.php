<?php

declare(strict_types=1);

define('STAGE05_HELPERS_ONLY', true);
require __DIR__ . '/contract.php';
require dirname(__DIR__) . '/vendor/autoload.php';

function stage11Schema(PDO $db, string $database): void
{
    $tables = [
        <<<'SQL'
CREATE TABLE `%s`.`site_setting` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned DEFAULT NULL,
    `type` varchar(32) DEFAULT NULL,
    `content` text,
    `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq-stage11-setting-type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`system_setting` (
    `key` varchar(100) NOT NULL,
    `value` text,
    `is_secret` tinyint NOT NULL DEFAULT 0,
    `updated_by` int unsigned DEFAULT NULL,
    `created_at` int NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`contact_submission` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(255) DEFAULT NULL,
    `phone_number` varchar(20) DEFAULT NULL,
    `email` varchar(255) DEFAULT NULL,
    `subject` varchar(255) DEFAULT NULL,
    `body` text,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at` int DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`order_submission` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(255) DEFAULT NULL,
    `company` varchar(255) DEFAULT NULL,
    `phone_number` varchar(20) DEFAULT NULL,
    `website` varchar(255) DEFAULT NULL,
    `email` varchar(255) DEFAULT NULL,
    `description` text,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at` int DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`opportunity_submission` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(255) DEFAULT NULL,
    `phone_number` varchar(20) DEFAULT NULL,
    `resume` varchar(255) DEFAULT NULL,
    `email` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at` int DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`carousel` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned DEFAULT NULL,
    `image` varchar(255) NOT NULL,
    `link` varchar(255) NOT NULL DEFAULT '',
    `title` varchar(128) DEFAULT NULL,
    `text` text,
    `show_content` tinyint NOT NULL DEFAULT 0,
    `eyebrow` varchar(128) NOT NULL DEFAULT '',
    `primary_button_label` varchar(128) NOT NULL DEFAULT '',
    `secondary_link` varchar(255) NOT NULL DEFAULT '',
    `secondary_button_label` varchar(128) NOT NULL DEFAULT '',
    `sort_order` int DEFAULT NULL,
    `status` smallint NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`home_section` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `type` varchar(32) NOT NULL DEFAULT 'content',
    `title` varchar(255) NOT NULL,
    `subtitle` varchar(500) DEFAULT NULL,
    `content` text,
    `sort_order` int NOT NULL DEFAULT 0,
    `status` tinyint NOT NULL DEFAULT 1,
    `created_by` int unsigned DEFAULT NULL,
    `updated_by` int unsigned DEFAULT NULL,
    `created_at` int NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`faq` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned DEFAULT NULL,
    `question` varchar(150) DEFAULT NULL,
    `answer` text,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `status` tinyint NOT NULL DEFAULT 1,
    `sort_order` int NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`portfolio_item` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned DEFAULT NULL,
    `title` varchar(150) DEFAULT NULL,
    `content` text,
    `link_url` varchar(255) DEFAULT NULL,
    `link_label` varchar(100) DEFAULT NULL,
    `image` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`menu_item` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `parent_id` int unsigned DEFAULT NULL,
    `label` varchar(120) NOT NULL,
    `url` varchar(500) NOT NULL,
    `location` varchar(32) NOT NULL DEFAULT 'main',
    `target` varchar(16) NOT NULL DEFAULT '_self',
    `sort_order` int NOT NULL DEFAULT 0,
    `status` tinyint NOT NULL DEFAULT 1,
    `created_by` int unsigned DEFAULT NULL,
    `created_at` int NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`blog_category` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned DEFAULT NULL,
    `title` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`blog_post` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned DEFAULT NULL,
    `category_id` int unsigned DEFAULT NULL,
    `title` varchar(255) DEFAULT NULL,
    `description` text,
    `content` text,
    `keywords` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`blog_tag` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(80) NOT NULL,
    `slug` varchar(80) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq-stage11-tag-slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`blog_post_tag` (
    `post_id` int unsigned NOT NULL,
    `tag_id` int unsigned NOT NULL,
    PRIMARY KEY (`post_id`, `tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    ];
    foreach ($tables as $sql) {
        $db->exec(sprintf($sql, $database));
    }
    $db->exec("ALTER TABLE `$database`.`user` ADD COLUMN `avatar` varchar(255) DEFAULT NULL AFTER `email`, ADD COLUMN `job_title` varchar(120) DEFAULT NULL AFTER `avatar`, ADD COLUMN `phone` varchar(32) DEFAULT NULL AFTER `job_title`, ADD COLUMN `location` varchar(160) DEFAULT NULL AFTER `phone`, ADD COLUMN `website` varchar(255) DEFAULT NULL AFTER `location`, ADD COLUMN `bio` text AFTER `website`");
    $db->exec("ALTER TABLE `$database`.`auth_assignment` MODIFY COLUMN `user_id` int unsigned NOT NULL");
}

function stage11Insert(PDO $db, string $database, string $table, array $values): int
{
    $columns = array_keys($values);
    $names = implode(', ', array_map(static fn(string $c): string => '`' . $c . '`', $columns));
    $params = implode(', ', array_map(static fn(string $c): string => ':' . $c, $columns));
    $statement = $db->prepare("INSERT INTO `$database`.`$table` ($names) VALUES ($params)");
    foreach ($values as $column => $value) {
        $statement->bindValue(':' . $column, $value);
    }
    $statement->execute();
    return (int) $db->lastInsertId();
}

function stage11Seed(PDO $db, string $database, string $password, string $resumeName): void
{
    stage05Seed($db, $database, $password);
    $now = time();
    foreach (['stage11-admin' => 'Admin fixture', 'stage11-super' => 'Super fixture'] as $username => $fullName) {
        $id = stage11Insert($db, $database, 'user', [
            'username' => $username, 'full_name' => $fullName, 'auth_key' => bin2hex(random_bytes(16)),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'email' => $username . '@example.invalid',
            'status' => 10, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    $permissions = ['manageContent', 'manageMenus', 'viewSubmissions', 'manageSettings', 'manageUsers',
        'manageSystem', 'manageBackup', 'exportData', 'viewAudit', 'downloadResumes', 'viewAnalytics'];
    foreach ($permissions as $permission) {
        stage11Insert($db, $database, 'auth_item', [
            'name' => $permission, 'type' => 2, 'description' => 'Stage11 ' . $permission,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    $children = [
        ['editor', 'manageContent'], ['editor', 'manageMenus'],
        ['admin', 'viewSubmissions'], ['admin', 'manageSettings'], ['admin', 'manageUsers'], ['admin', 'downloadResumes'],
        ['superAdmin', 'manageSystem'], ['superAdmin', 'manageBackup'], ['superAdmin', 'exportData'], ['superAdmin', 'viewAudit'],
    ];
    foreach ($children as [$parent, $child]) {
        $db->prepare("INSERT INTO `$database`.`auth_item_child` (parent, child) VALUES (:parent, :child)")
            ->execute([':parent' => $parent, ':child' => $child]);
    }
    foreach (['stage11-admin' => 'admin', 'stage11-super' => 'superAdmin'] as $username => $role) {
        $id = (int) $db->query("SELECT id FROM `$database`.`user` WHERE username = " . $db->quote($username))->fetchColumn();
        $db->prepare("INSERT INTO `$database`.`auth_assignment` (item_name, user_id, created_at) VALUES (:role, :id, :created_at)")
            ->execute([':role' => $role, ':id' => (string) $id, ':created_at' => $now]);
    }

    foreach (['CompanyName' => 'Old Company', 'Address' => 'Old Address', 'WorkingHours' => 'Old Hours',
                 'PostalCode' => '11111', 'PhoneNumber' => '000', 'FaxNumber' => '000', 'Email' => 'old@example.invalid',
                 'About' => '<p>Old about</p>', 'Home' => '<p>Old home</p>', 'Opportunity' => '<p>Old intro</p>'] as $type => $content) {
        stage11Insert($db, $database, 'site_setting', [
            'user_id' => 1, 'type' => $type, 'content' => $content, 'updated_at' => gmdate('Y-m-d H:i:s', $now),
        ]);
    }
    foreach (['date_calendar' => 'gregorian', 'maintenance_enabled' => '0', 'maintenance_message' => '',
                 'notification_email' => 'notify@example.invalid', 'notify_admins' => '0', 'notify_contact' => '1',
                 'notify_order' => '1', 'notify_opportunity' => '1', 'mail_file_transport' => '1',
                 'mail_from_email' => 'from@example.invalid', 'mail_from_name' => 'Stage11 Sender',
                 'smtp_host' => '', 'smtp_port' => '587', 'smtp_username' => '', 'smtp_password' => '',
                 'smtp_encryption' => 'tls'] as $key => $value) {
        stage11Insert($db, $database, 'system_setting', [
            'key' => $key, 'value' => $value, 'is_secret' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    stage11Insert($db, $database, 'contact_submission', [
        'id' => 1, 'name' => 'Contact One', 'phone_number' => '09120000001', 'email' => 'contact-one@example.invalid',
        'subject' => 'Subject One', 'body' => 'Contact body one', 'created_at' => gmdate('Y-m-d H:i:s', $now - 300), 'read_at' => null,
    ]);
    stage11Insert($db, $database, 'contact_submission', [
        'id' => 2, 'name' => '=1+1', 'phone_number' => '+123', 'email' => 'formula@example.invalid',
        'subject' => '@cmd', 'body' => "\tTabbed formula", 'created_at' => gmdate('Y-m-d H:i:s', $now - 200), 'read_at' => null,
    ]);
    stage11Insert($db, $database, 'contact_submission', [
        'id' => 3, 'name' => 'Read Contact', 'phone_number' => '-10', 'email' => 'read@example.invalid',
        'subject' => 'Already read', 'body' => 'Old read body', 'created_at' => gmdate('Y-m-d H:i:s', $now - 400), 'read_at' => $now - 50,
    ]);
    stage11Insert($db, $database, 'order_submission', [
        'id' => 1, 'name' => 'Order One', 'company' => 'Company One', 'phone_number' => '09120000002',
        'website' => 'https://order.example.invalid', 'email' => 'order-one@example.invalid',
        'description' => 'Order description one', 'created_at' => gmdate('Y-m-d H:i:s', $now - 250), 'read_at' => null,
    ]);
    stage11Insert($db, $database, 'opportunity_submission', [
        'id' => 1, 'name' => 'Applicant One', 'phone_number' => '09120000003', 'resume' => $resumeName,
        'email' => 'applicant-one@example.invalid', 'created_at' => gmdate('Y-m-d H:i:s', $now - 150), 'read_at' => null,
    ]);
    stage11Insert($db, $database, 'opportunity_submission', [
        'id' => 2, 'name' => 'Applicant Traversal', 'phone_number' => '09120000004', 'resume' => '../outside.pdf',
        'email' => 'applicant-two@example.invalid', 'created_at' => gmdate('Y-m-d H:i:s', $now - 260), 'read_at' => null,
    ]);
    stage11Insert($db, $database, 'opportunity_submission', [
        'id' => 3, 'name' => 'Applicant Missing', 'phone_number' => '09120000005', 'resume' => 'missing-file.pdf',
        'email' => 'applicant-three@example.invalid', 'created_at' => gmdate('Y-m-d H:i:s', $now - 360), 'read_at' => null,
    ]);
    stage11Insert($db, $database, 'admin_audit', [
        'user_id' => 999999, 'route' => 'admin/legacy/index', 'action' => 'index', 'method' => 'GET',
        'details' => '{"query":{}}', 'ip' => '127.0.0.1', 'user_agent' => 'seed', 'created_at' => $now + 100,
    ]);
}

function stage11Check(array &$checks, string $name, bool $passed, array $details = []): void
{
    $checks[] = ['name' => $name, 'passed' => $passed, 'details' => $details];
    if (!$passed) {
        throw new RuntimeException('Stage 11 assertion failed: ' . $name . ' ' . json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
}

final class Stage11Client
{
    public function __construct(private readonly string $baseUrl, private readonly string $cookieFile)
    {
        file_put_contents($this->cookieFile, '');
    }

    public function get(string $path): array
    {
        return $this->send('GET', $path, null, false);
    }

    public function post(string $path, array $form): array
    {
        return $this->send('POST', $path, $form, false);
    }

    public function multipart(string $path, array $fields, array $files): array
    {
        $payload = [];
        foreach ($fields as $name => $value) {
            $payload[$name] = (string) $value;
        }
        foreach ($files as $name => $file) {
            $payload[$name] = new CURLFile($file['path'], $file['mime'], $file['name']);
        }
        return $this->send('POST', $path, $payload, true);
    }

    private function send(string $method, string $path, ?array $payload, bool $multipart): array
    {
        $headers = [];
        $handle = curl_init($this->baseUrl . $path);
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 20,
            CURLOPT_COOKIEFILE => $this->cookieFile, CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_HTTPHEADER => ['User-Agent: stage11-admin-fixture/1.0', 'Accept: */*'],
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers): int {
                $length = strlen($line);
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))][] = trim($parts[1]);
                }
                return $length;
            },
        ]);
        if ($payload !== null) {
            if ($multipart) {
                curl_setopt($handle, CURLOPT_POSTFIELDS, $payload);
            } else {
                curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($payload));
                curl_setopt($handle, CURLOPT_HTTPHEADER, [
                    'User-Agent: stage11-admin-fixture/1.0', 'Content-Type: application/x-www-form-urlencoded',
                ]);
            }
        }
        $body = curl_exec($handle);
        if ($body === false) {
            $message = curl_error($handle);
            curl_close($handle);
            throw new RuntimeException('Stage 11 loopback request failed: ' . $message);
        }
        $result = ['status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), 'headers' => $headers, 'body' => (string) $body];
        curl_close($handle);
        return $result;
    }
}

function stage11Csrf(array $response): string
{
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $document->loadHTML($response['body']);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $nodes = $loaded ? (new DOMXPath($document))->query('//input[@name="_csrf"]/@value') : false;
    if ($nodes === false || $nodes->length < 1) {
        throw new RuntimeException('No CSRF token field was found in the response: status=' . ($response['status'] ?? '?') . ' body=' . substr(preg_replace('/\s+/', ' ', strip_tags($response['body'] ?? '')), 0, 500));
    }
    return (string) $nodes->item(0)->nodeValue;
}

function stage11Login(Stage11Client $client, string $username, string $password, string $return = '/admin/media/index'): array
{
    $page = $client->get('/fa/login');
    return $client->post('/fa/login', [
        '_csrf' => stage11Csrf($page),
        'LoginForm' => ['username' => $username, 'password' => $password],
        'returnUrl' => $return,
    ]);
}

function stage11Row(PDO $db, string $database, string $table, string $where, array $params = []): ?array
{
    $statement = $db->prepare("SELECT * FROM `$database`.`$table` WHERE $where LIMIT 1");
    $statement->execute($params);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

function stage11Rows(PDO $db, string $database, string $table, string $where = '1=1', string $order = 'id ASC', array $params = []): array
{
    $statement = $db->prepare("SELECT * FROM `$database`.`$table` WHERE $where ORDER BY $order");
    $statement->execute($params);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function stage11Count(PDO $db, string $database, string $table, string $where = '1=1', array $params = []): int
{
    $statement = $db->prepare("SELECT COUNT(*) FROM `$database`.`$table` WHERE $where");
    $statement->execute($params);
    return (int) $statement->fetchColumn();
}

function stage11Location(array $response): string
{
    $location = $response['headers']['location'][0] ?? '';
    $path = parse_url($location, PHP_URL_PATH);
    $query = parse_url($location, PHP_URL_QUERY);
    return (is_string($path) ? $path : $location) . ($query ? '?' . $query : '');
}

function stage11Files(string $directory): array
{
    if (!is_dir($directory)) {
        return [];
    }
    $files = [];
    foreach (new DirectoryIterator($directory) as $item) {
        if ($item->isFile()) {
            $files[] = $item->getFilename();
        }
    }
    sort($files);
    return $files;
}

function stage11MultipartBackup(Stage11Client $client, string $path, string $csrf, string $json, string $name, string $mime): array
{
    $file = sys_get_temp_dir() . '/stage11-backup-' . bin2hex(random_bytes(6)) . '-' . $name;
    file_put_contents($file, $json);
    try {
        return $client->multipart($path, ['_csrf' => $csrf], ['backupFile' => ['path' => $file, 'mime' => $mime, 'name' => $name]]);
    } finally {
        @unlink($file);
    }
}

$failed = false;
$servers = [];
$databaseNames = [];
$applicationUsers = [];
$runtimePaths = [];
$adminDb = null;
try {
    $adminDb = stage05ValidateTarget();
    stage05PortAvailable(STAGE05_YII2_PORT);
    stage05PortAvailable(STAGE05_YII3_PORT);
    $token = bin2hex(random_bytes(6));
    $source = 'stage05_stage11_source_' . $token;
    $yii3Database = 'stage05_stage11_yii3_' . $token;
    $yii2Database = 'stage05_stage11_yii2_' . $token;
    $databaseNames = [$source, $yii3Database, $yii2Database];
    $yii3User = 'stage05_s11_y3_' . $token;
    $yii2User = 'stage05_s11_y2_' . $token;
    $applicationUsers = [$yii3User, $yii2User];
    $yii3Password = bin2hex(random_bytes(16));
    $yii2Password = bin2hex(random_bytes(16));
    $seedPassword = 'Stage11-Seed!Pass9';
    $secretKey = 'stage11-encryption-key-' . bin2hex(random_bytes(12));
    $yii3Runtime = stage05CreateRuntime('stage05-', 's11-y3-' . $token);
    $yii2Runtime = stage05CreateRuntime('stage05-', 's11-y2-' . $token);
    $runtimePaths = [$yii3Runtime, $yii2Runtime];
    foreach ([$yii3Runtime . '/resumes', $yii3Runtime . '/cache', $yii3Runtime . '/mail', $yii3Runtime . '/logs',
                 $yii3Runtime . '/webroot/upload/media', $yii2Runtime . '/storage/resumes', $yii2Runtime . '/logs',
                 $yii2Runtime . '/mail', $yii2Runtime . '/webroot/upload/media'] as $dir) {
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Unable to create test directory: ' . $dir);
        }
    }
    $yii3Webroot = $yii3Runtime . '/webroot';
    $yii2Webroot = $yii2Runtime . '/webroot';
    $resumeBytes = "%PDF-1.4\n% stage11-private-marker-" . $token . "\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
    $resumeName = 'stage11resume' . $token . '.pdf';
    file_put_contents($yii3Runtime . '/resumes/' . $resumeName, $resumeBytes);
    $outsidePdf = $yii3Runtime . '/outside.pdf';
    file_put_contents($outsidePdf, "%PDF-1.4\n% outside must survive\n%%EOF\n");
    $outsideText = $yii3Runtime . '/outside-media.txt';
    file_put_contents($outsideText, 'do not delete');

    stage05CreateSchema($adminDb, $source);
    stage11Schema($adminDb, $source);
    stage11Seed($adminDb, $source, $seedPassword, $resumeName);
    stage05CloneDatabase($adminDb, $source, $yii3Database);
    stage05CloneDatabase($adminDb, $source, $yii2Database);
    stage05CreateAppUser($adminDb, $yii3User, $yii3Password, $yii3Database);
    stage05CreateAppUser($adminDb, $yii2User, $yii2Password, $yii2Database);

    $yii3Base = 'http://127.0.0.1:' . STAGE05_YII3_PORT;
    $yii2Base = 'http://127.0.0.1:' . STAGE05_YII2_PORT;
    [$yii3Process] = stage05StartServer(
        [PHP_BINARY, '-d', 'date.timezone=UTC', '-d', 'upload_max_filesize=16M', '-d', 'post_max_size=20M',
            '-S', '127.0.0.1:' . STAGE05_YII3_PORT, '-t', dirname(__DIR__) . '/public', dirname(__DIR__) . '/public/router.php'],
        [
            'STAGE05_DB_HOST' => '127.0.0.1', 'STAGE05_DB_PORT' => '13362', 'STAGE05_DB_NAME' => $yii3Database,
            'STAGE05_DB_USER' => $yii3User, 'STAGE05_DB_PASSWORD' => $yii3Password,
            'STAGE05_RUNTIME_PATH' => $yii3Runtime, 'STAGE07_COOKIE_KEY' => bin2hex(random_bytes(32)),
            'STAGE07_RESUME_PATH' => $yii3Runtime . '/resumes',
            'STAGE08_PUBLIC_UPLOAD_PATH' => $yii3Webroot . '/upload',
            'STAGE10_WEBROOT' => $yii3Webroot, 'APP_DATA_ENCRYPTION_KEY' => $secretKey,
            'APP_LANGUAGE' => 'fa', 'APP_ENV' => 'test',
        ],
        $yii3Runtime . '/yii3-server.log',
    );
    $servers[] = $yii3Process;
    stage05WaitForPage($yii3Base, '/fa', 60);

    $repositoryRoot = dirname(__DIR__, 3);
    $realImageBefore = stage11Files($repositoryRoot . '/frontend/web/upload/image');
    $realMediaBefore = stage11Files($repositoryRoot . '/frontend/web/upload/media');
    $realResumeBefore = stage11Files($repositoryRoot . '/storage/resumes');
    $realAvatarBefore = stage11Files($repositoryRoot . '/apps/yii3/public/upload/avatar');
    $copiedCss = $repositoryRoot . '/apps/yii3/public/assets/copied/css/app.css';
    $copiedCssBefore = is_file($copiedCss) ? hash_file('sha256', $copiedCss) : '';
    $checks = [];

    $editor = new Stage11Client($yii3Base, $yii3Runtime . '/cookies-editor');
    $admin = new Stage11Client($yii3Base, $yii3Runtime . '/cookies-admin');
    $super = new Stage11Client($yii3Base, $yii3Runtime . '/cookies-super');
    $member = new Stage11Client($yii3Base, $yii3Runtime . '/cookies-member');
    $guest = new Stage11Client($yii3Base, $yii3Runtime . '/cookies-guest');

    // ===== Access matrix =====
    $guestMedia = $guest->get('/admin/media/index');
    stage11Check($checks, 'rbac.guest.redirect', $guestMedia['status'] === 302 && str_contains($guestMedia['headers']['location'][0] ?? '', '/fa/login'));
    stage11Check($checks, 'rbac.login.editor', stage11Login($editor, 'stage05-editor', $seedPassword)['status'] === 302);
    stage11Check($checks, 'rbac.login.admin', stage11Login($admin, 'stage11-admin', $seedPassword)['status'] === 302);
    stage11Check($checks, 'rbac.login.super', stage11Login($super, 'stage11-super', $seedPassword)['status'] === 302);
    stage11Check($checks, 'rbac.login.member', stage11Login($member, 'stage05-member', $seedPassword)['status'] === 302);

    $matrix = [
        // endpoint => [editor expected, admin expected, super expected]
        '/admin/media/index' => [200, 200, 200],
        '/admin/setting/index' => [403, 200, 200],
        '/admin/setting/about' => [403, 200, 200],
        '/admin/setting/social' => [403, 200, 200],
        '/admin/setting/home' => [403, 200, 200],
        '/admin/setting/email' => [403, 403, 200],
        '/admin/setting/system' => [403, 403, 200],
        '/admin/contact/index' => [403, 200, 200],
        '/admin/order/index' => [403, 200, 200],
        '/admin/opportunity/index' => [403, 200, 200],
        '/admin/notification/index' => [403, 200, 200],
        '/admin/backup/index' => [403, 403, 200],
        '/admin/export/index' => [403, 403, 200],
        '/admin/audit/index' => [403, 403, 200],
        '/admin/about/index' => [200, 200, 200],
        '/admin/user/index' => [403, 200, 200],
        '/admin/user/profile' => [200, 200, 200],
        '/admin/user/change' => [200, 200, 200],
        '/admin/user/log' => [403, 200, 200],
    ];
    foreach ($matrix as $path => [$editorCode, $adminCode, $superCode]) {
        $e = $editor->get($path);
        $a = $admin->get($path);
        $s = $super->get($path);
        stage11Check($checks, 'rbac.editor.' . str_replace('/', '.', trim($path, '/')), $e['status'] === $editorCode,
            ['status' => $e['status'], 'expected' => $editorCode]);
        stage11Check($checks, 'rbac.admin.' . str_replace('/', '.', trim($path, '/')), $a['status'] === $adminCode,
            ['status' => $a['status'], 'expected' => $adminCode]);
        stage11Check($checks, 'rbac.super.' . str_replace('/', '.', trim($path, '/')), $s['status'] === $superCode,
            ['status' => $s['status'], 'expected' => $superCode]);
    }
    foreach (['/admin/media/index', '/admin/setting/index', '/admin/contact/index', '/admin/backup/index',
                 '/admin/export/index', '/admin/audit/index', '/admin/user/index', '/admin/user/profile'] as $path) {
        $r = $member->get($path);
        stage11Check($checks, 'rbac.member.' . str_replace('/', '.', trim($path, '/')), $r['status'] === 403, ['status' => $r['status']]);
    }
    $getCreate = $super->get('/admin/backup/create');
    stage11Check($checks, 'rbac.method.backup-create-get-rejected', $getCreate['status'] !== 200 && $getCreate['status'] >= 400, ['status' => $getCreate['status']]);
    $getExportDownload = $super->get('/admin/export/download?type=pages');
    stage11Check($checks, 'rbac.method.export-download-get-rejected', $getExportDownload['status'] !== 200 && $getExportDownload['status'] >= 400);
    // Wrong method for a route that exists with POST only; also ensure CSRF is enforced on a real POST.
    $mediaForm = $editor->get('/admin/media/index');
    $csrf = stage11Csrf($mediaForm);
    $adminCsrf = stage11Csrf($admin->get('/admin/media/index'));
    $noCsrf = $editor->post('/admin/media/delete?id=999999', []);
    stage11Check($checks, 'csrf.media-delete-missing-token', $noCsrf['status'] >= 400 && $noCsrf['status'] !== 404, ['status' => $noCsrf['status']]);

    // ===== Media =====
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
    $tmp = $yii3Runtime . '/uploads';
    mkdir($tmp, 0700, true);
    $pngFile = $tmp . '/pixel.png';
    file_put_contents($pngFile, $pngBytes);
    $upload = $editor->multipart('/admin/media/index', [
        '_csrf' => $csrf, 'folder' => '../My Folder/é!', 'altText' => 'Initial alt',
    ], ['mediaFile' => ['path' => $pngFile, 'mime' => 'image/png', 'name' => '../evil name.png']]);
    $mediaRow = stage11Row($adminDb, $yii3Database, 'media', 'original_name = :n', [':n' => 'evil name.png']);
    stage11Check($checks, 'media.upload.redirect', $upload['status'] === 302 && str_starts_with(stage11Location($upload), '/admin/media/index?folder=My-Folder'),
        ['status' => $upload['status'], 'location' => stage11Location($upload)]);
    stage11Check($checks, 'media.upload.row', $mediaRow !== null
        && preg_match('#^upload/media/My-Folder/[a-f0-9]{40}\.png$#D', (string) $mediaRow['path']) === 1
        && (string) $mediaRow['folder'] === 'My-Folder'
        && (string) $mediaRow['mime_type'] === 'image/png' && (string) $mediaRow['extension'] === 'png'
        && (int) $mediaRow['size'] === strlen($pngBytes) && (string) $mediaRow['alt_text'] === 'Initial alt'
        && (int) $mediaRow['created_by'] === (int) stage11Row($adminDb, $yii3Database, 'user', 'username = :u', [':u' => 'stage05-editor'])['id'],
        ['row' => $mediaRow]);
    $mediaFile = $yii3Webroot . '/' . $mediaRow['path'];
    stage11Check($checks, 'media.upload.file-meta', is_file($mediaFile) && hash_equals($pngBytes, (string) file_get_contents($mediaFile)));
    $mediaPublic = $guest->get('/' . $mediaRow['path']);
    stage11Check($checks, 'media.upload.public-url', $mediaPublic['status'] === 200
        && str_starts_with($mediaPublic['headers']['content-type'][0] ?? '', 'image/png')
        && $mediaPublic['body'] === $pngBytes
        && strtolower($mediaPublic['headers']['x-content-type-options'][0] ?? '') === 'nosniff');

    // Invalid uploads and malicious paths.
    $phpFile = $tmp . '/shell.php';
    file_put_contents($phpFile, '<?php echo "owned";');
    $beforeMediaCount = stage11Count($adminDb, $yii3Database, 'media');
    $beforeFiles = stage11Files($yii3Webroot . '/upload/media/My-Folder');
    foreach ([
        'php-extension' => ['file' => $phpFile, 'mime' => 'application/x-php', 'name' => 'shell.php'],
        'php-content-png-name' => ['file' => $phpFile, 'mime' => 'image/png', 'name' => 'fake.png'],
        'text-content-png-name' => ['file' => $outsideText, 'mime' => 'image/png', 'name' => 'fake.png'],
        'wrong-pdf-content' => ['file' => $pngFile, 'mime' => 'application/pdf', 'name' => 'fake.pdf'],
    ] as $label => $case) {
        $r = $editor->multipart('/admin/media/index', ['_csrf' => $csrf, 'folder' => 'bad', 'altText' => 'x'],
            ['mediaFile' => ['path' => $case['file'], 'mime' => $case['mime'], 'name' => $case['name']]]);
        stage11Check($checks, 'media.invalid.' . $label, $r['status'] === 400, ['status' => $r['status']]);
    }
    $big = $tmp . '/big.png';
    file_put_contents($big, $pngBytes . str_repeat('A', 10 * 1024 * 1024));
    $bigResponse = $editor->multipart('/admin/media/index', ['_csrf' => $csrf, 'folder' => 'big'],
        ['mediaFile' => ['path' => $big, 'mime' => 'image/png', 'name' => 'big.png']]);
    stage11Check($checks, 'media.invalid.too-large', $bigResponse['status'] === 400, ['status' => $bigResponse['status']]);
    @unlink($big);
    stage11Check($checks, 'media.invalid.no-db-or-file', stage11Count($adminDb, $yii3Database, 'media') === $beforeMediaCount
        && stage11Files($yii3Webroot . '/upload/media/My-Folder') === $beforeFiles && !is_file($yii3Webroot . '/upload/media/bad/shell.php'));

    // Valid PDF media, served inline without execution.
    $pdfFile = $tmp . '/doc.pdf';
    $pdfBytes = "%PDF-1.4\n% media pdf marker\n%%EOF\n";
    file_put_contents($pdfFile, $pdfBytes);
    $pdfUpload = $editor->multipart('/admin/media/index', ['_csrf' => $csrf, 'folder' => 'docs', 'altText' => 'Doc'],
        ['mediaFile' => ['path' => $pdfFile, 'mime' => 'application/pdf', 'name' => 'doc.pdf']]);
    $pdfRow = stage11Row($adminDb, $yii3Database, 'media', 'folder = :f', [':f' => 'docs']);
    $pdfPublic = $pdfRow === null ? ['status' => 0, 'headers' => [], 'body' => ''] : $guest->get('/' . $pdfRow['path']);
    stage11Check($checks, 'media.pdf.upload-and-public', $pdfUpload['status'] === 302 && $pdfRow !== null
        && preg_match('#^upload/media/docs/[a-f0-9]{40}\.pdf$#D', (string) $pdfRow['path']) === 1
        && (string) $pdfRow['mime_type'] === 'application/pdf'
        && $pdfPublic['status'] === 200 && str_starts_with($pdfPublic['headers']['content-type'][0] ?? '', 'application/pdf')
        && str_contains($pdfPublic['headers']['content-disposition'][0] ?? '', 'inline')
        && $pdfPublic['body'] === $pdfBytes && !str_contains($pdfPublic['body'], '<?php'));

    // Folder filtering, alt updates, deletion and malicious DB path safety.
    $filtered = $editor->get('/admin/media/index?folder=My-Folder');
    $rootFolder = $editor->get('/admin/media/index?folder=__root__');
    stage11Check($checks, 'media.folder-filter', $filtered['status'] === 200 && str_contains($filtered['body'], 'evil name.png')
        && !str_contains($filtered['body'], 'doc.pdf')
        && $rootFolder['status'] === 200 && !str_contains($rootFolder['body'], 'evil name.png')
        && str_contains($filtered['body'], 'assets/copied/css/admin.css'));
    $mediaId = (int) $mediaRow['id'];
    $altSave = $editor->post('/admin/media/index', ['_csrf' => $csrf, 'saveAlt' => '1', 'folder' => 'My-Folder', 'alt_text' => [$mediaId => 'Updated alt']]);
    stage11Check($checks, 'media.alt-save', $altSave['status'] === 302
        && (string) stage11Row($adminDb, $yii3Database, 'media', 'id = :id', [':id' => $mediaId])['alt_text'] === 'Updated alt');
    $altSingle = $editor->post('/admin/media/update-alt', ['_csrf' => $csrf, 'updateAlt' => (string) $mediaId, 'folder' => 'My-Folder', 'alt_text' => [$mediaId => 'Single alt']]);
    stage11Check($checks, 'media.alt-update-alt', $altSingle['status'] === 302
        && (string) stage11Row($adminDb, $yii3Database, 'media', 'id = :id', [':id' => $mediaId])['alt_text'] === 'Single alt');
    $traversalRowId = stage11Insert($adminDb, $yii3Database, 'media', [
        'path' => '../outside-media.txt', 'original_name' => 'outside.txt', 'mime_type' => 'text/plain', 'extension' => 'txt',
        'size' => 13, 'alt_text' => null, 'created_by' => 1, 'created_at' => time(), 'updated_at' => time(), 'folder' => '',
    ]);
    $delete = $editor->post('/admin/media/delete?id=' . $mediaId, ['_csrf' => $csrf]);
    $deleteSelected = $editor->post('/admin/media/delete-selected', ['_csrf' => $csrf, 'folder' => 'docs', 'mediaIds' => [(int) $pdfRow['id'], $traversalRowId]]);
    stage11Check($checks, 'media.delete.single-and-selected', $delete['status'] === 302
        && stage11Count($adminDb, $yii3Database, 'media', 'id = :id', [':id' => $mediaId]) === 0 && !is_file($mediaFile)
        && $deleteSelected['status'] === 302
        && stage11Count($adminDb, $yii3Database, 'media', 'id = :id', [':id' => (int) $pdfRow['id']]) === 0
        && !is_file($yii3Webroot . '/' . $pdfRow['path'])
        && stage11Count($adminDb, $yii3Database, 'media', 'id = :id', [':id' => $traversalRowId]) === 0
        && is_file($outsideText), ['delete' => $delete['status'], 'bulk' => $deleteSelected['status']]);
    $traversalPublic = $guest->get('/upload/media/..%2Foutside-media.txt');
    $phpUploadPath = $guest->get('/upload/media/My-Folder/shell.php');
    stage11Check($checks, 'media.malicious-public-path', $traversalPublic['status'] === 404 && $phpUploadPath['status'] === 404);

    // ===== Private resumes =====
    $guestResume = $guest->get('/admin/opportunity/download?id=1');
    $memberResume = $member->get('/admin/opportunity/download?id=1');
    $editorResume = $editor->get('/admin/opportunity/download?id=1');
    $adminResume = $admin->get('/admin/opportunity/download?id=1');
    stage11Check($checks, 'resume.rbac.matrix', $guestResume['status'] === 302
        && str_contains($guestResume['headers']['location'][0] ?? '', '/fa/login')
        && $memberResume['status'] === 403 && $editorResume['status'] === 403);
    stage11Check($checks, 'resume.download.private', $adminResume['status'] === 200
        && str_starts_with($adminResume['headers']['content-type'][0] ?? '', 'application/pdf')
        && ($adminResume['headers']['content-disposition'][0] ?? '') === 'attachment; filename="resume-1.pdf"'
        && str_contains(strtolower($adminResume['headers']['cache-control'][0] ?? ''), 'private')
        && str_contains(strtolower($adminResume['headers']['cache-control'][0] ?? ''), 'no-store')
        && $adminResume['body'] === $resumeBytes, ['headers' => $adminResume['headers']]);
    $traversalResume = $admin->get('/admin/opportunity/download?id=2');
    $missingResume = $admin->get('/admin/opportunity/download?id=3');
    $badResumeId = $admin->get('/admin/opportunity/download?id=1%20OR%201=1');
    stage11Check($checks, 'resume.download.rejects-malicious', $traversalResume['status'] === 404
        && $missingResume['status'] === 404 && $badResumeId['status'] === 404);
    $publicResume = $guest->get('/upload/' . $resumeName);
    $scan = static function (string $dir, string $marker) use (&$scan): array {
        if (!is_dir($dir)) {
            return [];
        }
        $found = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $item) {
            if ($item->isFile() && !$item->isLink() && str_contains((string) @file_get_contents($item->getPathname(), false, null, 0, 4096), $marker)) {
                $found[] = $item->getPathname();
            }
        }
        return $found;
    };
    stage11Check($checks, 'resume.download.not-public', $publicResume['status'] === 404
        && $scan($yii3Webroot, 'stage11-private-marker-' . $token) === []
        && $scan($repositoryRoot . '/frontend/web/upload', 'stage11-private-marker-' . $token) === []);

    // Submission view/detail/read/delete and opportunity intro update.
    $contactView = $admin->get('/admin/contact/view?id=1');
    $contactReadAfter = stage11Row($adminDb, $yii3Database, 'contact_submission', 'id = 1');
    $contactDetail = $admin->get('/admin/contact/detail?id=2');
    $contactRead2 = stage11Row($adminDb, $yii3Database, 'contact_submission', 'id = 2');
    stage11Check($checks, 'submissions.view-marks-read', $contactView['status'] === 200 && str_contains($contactView['body'], 'Contact One')
        && str_contains($contactView['body'], 'Contact body one')
        && $contactReadAfter['read_at'] !== null && $contactDetail['status'] === 200
        && str_contains($contactDetail['body'], '@cmd') && $contactRead2['read_at'] !== null);
    $searchContact = $admin->get('/admin/contact/index?ContactSearch[name]=Contact%20One');
    $orderIndex = $admin->get('/admin/order/index');
    $opportunityIndex = $admin->get('/admin/opportunity/index?OpportunitySearch[name]=Applicant%20One');
    stage11Check($checks, 'submissions.index-search', $searchContact['status'] === 200
        && str_contains($searchContact['body'], 'Contact One') && !str_contains($searchContact['body'], 'Read Contact')
        && $orderIndex['status'] === 200 && str_contains($orderIndex['body'], 'Order One')
        && $opportunityIndex['status'] === 200 && str_contains($opportunityIndex['body'], 'Applicant One')
        && !str_contains($opportunityIndex['body'], 'Applicant Missing')
        && str_contains($opportunityIndex['body'], 'Setting[content]'));
    $opportunityView = $admin->get('/admin/opportunity/view?id=1');
    stage11Check($checks, 'submissions.opportunity-view-resume', $opportunityView['status'] === 200
        && str_contains($opportunityView['body'], '/admin/opportunity/download?id=1')
        && str_contains($opportunityView['body'], 'Applicant One')
        && stage11Row($adminDb, $yii3Database, 'opportunity_submission', 'id = 1')['read_at'] !== null);
    $opportunityIntro = $admin->post('/admin/opportunity/index', [
        '_csrf' => $adminCsrf, 'Setting' => ['content' => '<p>New intro</p>'], 'translations' => ['en' => ['content' => 'New intro EN']],
    ]);
    $introRow = stage11Row($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'Opportunity']);
    $introTranslation = stage11Row($adminDb, $yii3Database, 'content_translation',
        "entity_type = 'Setting' AND entity_id = :id AND language = 'en' AND attribute = 'content'", [':id' => (int) $introRow['id']]);
    stage11Check($checks, 'submissions.opportunity-intro-save', $opportunityIntro['status'] === 302
        && stage11Location($opportunityIntro) === '/admin/opportunity/index'
        && $introRow['content'] === '<p>New intro</p>'
        && $introTranslation !== null && $introTranslation['value'] === 'New intro EN');
    // Opportunity delete removes its private resume, but a traversal path must never delete outside files.
    $deleteOpportunity = $admin->post('/admin/opportunity/delete?id=1', ['_csrf' => $adminCsrf]);
    $deleteTraversal = $admin->post('/admin/opportunity/delete?id=2', ['_csrf' => $adminCsrf]);
    stage11Check($checks, 'submissions.delete-and-resume-cleanup', $deleteOpportunity['status'] === 302
        && stage11Count($adminDb, $yii3Database, 'opportunity_submission', 'id = 1') === 0
        && !is_file($yii3Runtime . '/resumes/' . $resumeName)
        && $deleteTraversal['status'] === 302 && is_file($outsidePdf),
        ['delete' => $deleteOpportunity['status'], 'traversal' => $deleteTraversal['status']]);
    $deleteContact = $admin->post('/admin/contact/delete?id=3', ['_csrf' => $adminCsrf]);
    stage11Check($checks, 'submissions.delete-contact', $deleteContact['status'] === 302
        && stage11Count($adminDb, $yii3Database, 'contact_submission', 'id = 3') === 0);
    $createContactForm = $admin->get('/admin/contact/create');
    $createContact = $admin->post('/admin/contact/create', ['_csrf' => $adminCsrf, 'Contact' => [
        'name' => 'Admin Created', 'phone_number' => '0912', 'email' => 'admin-created@example.invalid',
        'subject' => 'Created subject', 'body' => 'Created body',
    ]]);
    $createdContact = stage11Row($adminDb, $yii3Database, 'contact_submission', 'email = :e', [':e' => 'admin-created@example.invalid']);
    stage11Check($checks, 'submissions.create-contact', $createContactForm['status'] === 200
        && str_contains($createContactForm['body'], 'name="Contact[name]"')
        && $createContact['status'] === 302 && $createdContact !== null && $createdContact['name'] === 'Admin Created'
        && str_contains(stage11Location($createContact), '/admin/contact/view?id=' . (int) $createdContact['id']));

    // ===== Notifications =====
    $notificationAll = $admin->get('/admin/notification/index');
    $notificationUnread = $admin->get('/admin/notification/index?filter=unread');
    stage11Check($checks, 'notification.list-and-unread', $notificationAll['status'] === 200
        && str_contains($notificationAll['body'], 'Order One')
        && str_contains($notificationAll['body'], '@cmd')
        && !str_contains($notificationAll['body'], 'Read Contact')
        && $notificationUnread['status'] === 200
        && str_contains($notificationUnread['body'], 'Order One')
        && !str_contains($notificationUnread['body'], 'Read Contact'),
        ['allStatus' => $notificationAll['status'], 'allHasOrder' => str_contains($notificationAll['body'], 'Order One'),
            'allHasAt' => str_contains($notificationAll['body'], '@cmd'), 'allHasRead' => str_contains($notificationAll['body'], 'Read Contact'),
            'unreadStatus' => $notificationUnread['status'], 'unreadHasOrder' => str_contains($notificationUnread['body'], 'Order One'),
            'unreadBody' => substr(strip_tags($notificationUnread['body']), 0, 500)]);
    $markAll = $admin->post('/admin/notification/mark-all-read', ['_csrf' => $adminCsrf]);
    $afterRead = $admin->get('/admin/notification/index?filter=unread');
    stage11Check($checks, 'notification.mark-all-read', $markAll['status'] === 302
        && stage11Location($markAll) === '/admin/notification/index'
        && stage11Count($adminDb, $yii3Database, 'contact_submission', 'read_at IS NULL') === 0
        && stage11Count($adminDb, $yii3Database, 'order_submission', 'read_at IS NULL') === 0
        && stage11Count($adminDb, $yii3Database, 'opportunity_submission', 'read_at IS NULL') === 0
        && str_contains($afterRead['body'], 'اعلانی پیدا نشد.'));
    $orderDetail = $admin->get('/admin/order/detail?id=1');
    stage11Check($checks, 'submissions.order-detail', $orderDetail['status'] === 200
        && str_contains($orderDetail['body'], 'Order description one'), ['status' => $orderDetail['status']]);

    // ===== Users =====
    $userIndex = $admin->get('/admin/user/index?language=en');
    $userSearch = $admin->get('/admin/user/index?language=en&UserSearch[username]=stage11-admin');
    $userLog = $admin->get('/admin/user/log?language=en');
    $profile = $admin->get('/admin/user/profile?language=en');
    stage11Check($checks, 'users.listing-search-log-profile', $userIndex['status'] === 200
        && str_contains($userIndex['body'], 'stage11-admin') && str_contains($userIndex['body'], 'stage11-super')
        && $userSearch['status'] === 200 && str_contains($userSearch['body'], 'stage11-admin')
        && !str_contains($userSearch['body'], 'stage11-super')
        && $userLog['status'] === 200 && str_contains($userLog['body'], 'stage11-admin')
        && $profile['status'] === 200 && str_contains($profile['body'], 'profile'));
    $userCsrf = stage11Csrf($admin->get('/admin/user/index?language=en'));
    $createdUserResponse = $admin->post('/admin/user/index', [
        '_csrf' => $userCsrf, 'SignupForm[username]' => 'stage11-created', 'SignupForm[full_name]' => 'Created Person',
        'SignupForm[email]' => 'stage11-created@example.invalid', 'SignupForm[password]' => 'Stage11-Create!Pass9',
        'SignupForm[role]' => 'editor', 'SignupForm[job_title]' => 'Tester',
    ]);
    $createdUser = stage11Row($adminDb, $yii3Database, 'user', 'username = :u', [':u' => 'stage11-created']);
    $createdRole = $createdUser === null ? null : stage11Row($adminDb, $yii3Database, 'auth_assignment', 'user_id = :id', [':id' => (string) $createdUser['id']]);
    stage11Check($checks, 'users.create-role', $createdUserResponse['status'] === 302 && $createdUser !== null
        && (string) $createdUser['email'] === 'stage11-created@example.invalid'
        && $createdRole !== null && $createdRole['item_name'] === 'editor', ['status' => $createdUserResponse['status']]);
    $updateUserResponse = $admin->post('/admin/user/update?id=' . (int) $createdUser['id'], [
        '_csrf' => $userCsrf, 'User[full_name]' => 'Updated Person', 'User[role]' => 'admin', 'User[status]' => '10',
    ]);
    $updatedUser = stage11Row($adminDb, $yii3Database, 'user', 'id = :id', [':id' => (int) $createdUser['id']]);
    $updatedRole = stage11Row($adminDb, $yii3Database, 'auth_assignment', 'user_id = :id', [':id' => (string) $createdUser['id']]);
    stage11Check($checks, 'users.update-role', $updateUserResponse['status'] === 302
        && $updatedUser['full_name'] === 'Updated Person' && $updatedRole['item_name'] === 'admin');
    $superId = (int) stage11Row($adminDb, $yii3Database, 'user', 'username = :u', [':u' => 'stage11-super'])['id'];
    $superCsrf = stage11Csrf($super->get('/admin/user/index?language=en'));
    $demote = $super->post('/admin/user/update?id=' . $superId, ['_csrf' => $superCsrf, 'User[role]' => 'editor']);
    $superRoleAfter = stage11Row($adminDb, $yii3Database, 'auth_assignment', 'user_id = :id AND item_name = :r', [':id' => (string) $superId, ':r' => 'superAdmin']);
    stage11Check($checks, 'users.last-superadmin-protected', $demote['status'] === 200 && $superRoleAfter !== null);
    $deleteUser = $admin->post('/admin/user/delete?id=' . (int) $createdUser['id'], ['_csrf' => $userCsrf]);
    stage11Check($checks, 'users.delete', $deleteUser['status'] === 302
        && stage11Count($adminDb, $yii3Database, 'user', 'id = :id', [':id' => (int) $createdUser['id']]) === 0);

    // ===== Settings =====
    $settingIndex = $admin->get('/admin/setting/index');
    stage11Check($checks, 'settings.index-form', $settingIndex['status'] === 200
        && str_contains($settingIndex['body'], 'name="Footer[companyName]"')
        && str_contains($settingIndex['body'], 'name="settingTranslations[CompanyName][en][content]"')
        && str_contains($settingIndex['body'], 'Old Company'));
    $adminCsrf = stage11Csrf($settingIndex); // same admin session token
    $footerSave = $admin->post('/admin/setting/index', [
        '_csrf' => $adminCsrf,
        'Footer' => ['companyName' => 'New Company', 'address' => 'New Address', 'postalCode' => '22222',
            'phoneNumber' => '021', 'faxNumber' => '021-2', 'email' => 'new@example.invalid', 'workingHours' => '9-17'],
        'settingTranslations' => ['CompanyName' => ['en' => ['content' => 'New Company EN']],
            'Address' => ['en' => ['content' => 'New Address EN']], 'WorkingHours' => ['en' => ['content' => 'Hours EN']]],
    ]);
    $companyRow = stage11Row($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'CompanyName']);
    $companyTrans = stage11Row($adminDb, $yii3Database, 'content_translation',
        "entity_type = 'Setting' AND entity_id = :id AND language = 'en' AND attribute = 'content'", [':id' => (int) $companyRow['id']]);
    stage11Check($checks, 'settings.footer-save-and-translation', $footerSave['status'] === 200
        && $companyRow['content'] === 'New Company' && $companyTrans !== null && $companyTrans['value'] === 'New Company EN'
        && stage11Row($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'Email'])['content'] === 'new@example.invalid'
        && stage11Count($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'CompanyName']) === 1);
    $footerInvalid = $admin->post('/admin/setting/index', ['_csrf' => $adminCsrf, 'Footer' => ['companyName' => '']]);
    stage11Check($checks, 'settings.footer-invalid', $footerInvalid['status'] === 200
        && str_contains($footerInvalid['body'], 'role="alert"')
        && stage11Row($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'CompanyName'])['content'] === 'New Company');
    $aboutSave = $admin->post('/admin/setting/about', [
        '_csrf' => $adminCsrf, 'Setting' => ['content' => '<p>About <strong>new</strong></p><script>window.stage11xss=1</script>'],
        'translations' => ['en' => ['content' => 'About EN']],
    ]);
    $aboutRow = stage11Row($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'About']);
    $aboutGet = $admin->get('/admin/setting/about');
    stage11Check($checks, 'settings.about-save-safe-preview', $aboutSave['status'] === 302
        && stage11Location($aboutSave) === '/admin/setting/about'
        && str_contains((string) $aboutRow['content'], '<strong>new</strong>')
        && $aboutGet['status'] === 200 && !str_contains($aboutGet['body'], '<script>window.stage11xss')
        && str_contains($aboutGet['body'], 'About EN'));
    $homeSave = $admin->post('/admin/setting/home', [
        '_csrf' => $adminCsrf, 'HtmlForm' => ['pageContent' => '<p>Home new</p>'], 'translations' => ['en' => ['content' => 'Home EN']],
    ]);
    $homeRow = stage11Row($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'Home']);
    stage11Check($checks, 'settings.home-save', $homeSave['status'] === 302 && stage11Location($homeSave) === '/admin/setting/home'
        && $homeRow['content'] === '<p>Home new</p>'
        && stage11Row($adminDb, $yii3Database, 'content_translation',
            "entity_type = 'Setting' AND entity_id = :id AND language = 'en' AND attribute = 'content'", [':id' => (int) $homeRow['id']])['value'] === 'Home EN');
    $socialBad = $admin->post('/admin/setting/social', ['_csrf' => $adminCsrf, 'SocialForm' => ['facebook' => 'javascript:alert(1)']]);
    $socialRowBefore = stage11Row($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'Facebook']);
    stage11Check($checks, 'settings.social-invalid', $socialBad['status'] === 200
        && str_contains($socialBad['body'], 'role="alert"') && $socialRowBefore === null);
    $socialGood = $admin->post('/admin/setting/social', ['_csrf' => $adminCsrf,
        'SocialForm' => ['facebook' => 'https://facebook.example.invalid/page', 'instagram' => 'https://instagram.example.invalid/x',
            'twitter' => '', 'linkedin' => '', 'aparat' => '', 'telegram' => '', 'youtube' => '']]);
    stage11Check($checks, 'settings.social-save', $socialGood['status'] === 200
        && stage11Row($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'Facebook'])['content'] === 'https://facebook.example.invalid/page'
        && stage11Row($adminDb, $yii3Database, 'site_setting', 'type = :t', [':t' => 'Twitter'])['content'] === '');

    // System tools.
    $systemPage = $super->get('/admin/setting/system');
    $superCsrf = stage11Csrf($systemPage);
    $dateBad = $super->post('/admin/setting/date-format', ['_csrf' => $superCsrf, 'calendar' => 'hijri']);
    stage11Check($checks, 'system.date-format-invalid', $dateBad['status'] === 400
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'date_calendar'")['value'] === 'gregorian');
    $dateGood = $super->post('/admin/setting/date-format', ['_csrf' => $superCsrf, 'calendar' => 'jalali']);
    stage11Check($checks, 'system.date-format-save', $dateGood['status'] === 302
        && stage11Location($dateGood) === '/admin/setting/system'
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'date_calendar'")['value'] === 'jalali');
    $maintenance = $super->post('/admin/setting/maintenance', ['_csrf' => $superCsrf, 'enabled' => '1', 'message' => 'Stage11 maintenance body']);
    $guestHome = $guest->get('/fa');
    $adminHome = $admin->get('/admin/media/index');
    $maintenanceOff = $super->post('/admin/setting/maintenance', ['_csrf' => $superCsrf, 'enabled' => '0', 'message' => '']);
    stage11Check($checks, 'system.maintenance', $maintenance['status'] === 302 && $guestHome['status'] === 503
        && str_contains($guestHome['body'], 'Stage11 maintenance body') && $adminHome['status'] === 200
        && $maintenanceOff['status'] === 302
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'maintenance_enabled'")['value'] === '0',
        ['save' => $maintenance['status'], 'guest' => $guestHome['status'], 'guestBody' => substr($guestHome['body'], 0, 200),
            'admin' => $adminHome['status'], 'off' => $maintenanceOff['status'],
            'stored' => stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'maintenance_enabled'")['value'] ?? null]);
    $flush = $super->post('/admin/setting/flush', ['_csrf' => $superCsrf]);
    $clear = $super->post('/admin/setting/clear', ['_csrf' => $superCsrf]);
    stage11Check($checks, 'system.flush-and-clear-safe', $flush['status'] === 302 && $clear['status'] === 302
        && stage11Location($clear) === '/admin/setting/system'
        && is_file($copiedCss) && hash_file('sha256', $copiedCss) === $copiedCssBefore);

    // Email settings and secret protection.
    $emailGet = $super->get('/admin/setting/email');
    $emailCsrf = stage11Csrf($emailGet);
    stage11Check($checks, 'email.form', $emailGet['status'] === 200
        && str_contains($emailGet['body'], 'name="EmailSettingsForm[smtpHost]"')
        && str_contains($emailGet['body'], 'name="EmailSettingsForm[smtpPassword]"')
        && str_contains($emailGet['body'], 'autocomplete="new-password"'));
    $secret = 'Stage11-Smtp-Secret!42';
    $saveEmail = $super->post('/admin/setting/email', ['_csrf' => $emailCsrf, 'EmailSettingsForm' => [
        'smtpHost' => 'smtp.example.invalid', 'smtpPort' => '2525', 'smtpUsername' => 'mailer',
        'smtpPassword' => $secret, 'smtpEncryption' => 'tls', 'fromEmail' => 'sender@example.invalid',
        'fromName' => 'Stage11 Sender', 'notificationEmail' => 'notify@example.invalid',
        'fileTransport' => '0', 'notifyContact' => '0', 'notifyOrder' => '1', 'notifyOpportunity' => '0', 'notifyAdmins' => '1',
    ]]);
    $secretRow = stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_password'");
    $crypt = new Yiisoft\Security\Crypt();
    $decrypted = $crypt->decryptByPassword((string) base64_decode((string) $secretRow['value']), hash('sha256', $secretKey));
    stage11Check($checks, 'email.secret-encrypted-at-rest', $saveEmail['status'] === 302
        && stage11Location($saveEmail) === '/admin/setting/email'
        && (int) $secretRow['is_secret'] === 1
        && !str_contains((string) $secretRow['value'], $secret)
        && base64_decode((string) $secretRow['value'], true) !== false
        && $decrypted === $secret
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_host'")['value'] === 'smtp.example.invalid'
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_port'")['value'] === '2525'
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'notify_contact'")['value'] === ''
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'notify_order'")['value'] === '1'
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'notify_admins'")['value'] === '1',
        ['status' => $saveEmail['status'], 'isSecret' => $secretRow['is_secret'] ?? null]);
    $emailAfter = $super->get('/admin/setting/email');
    stage11Check($checks, 'email.secret-hidden-in-form', $emailAfter['status'] === 200
        && !str_contains($emailAfter['body'], $secret)
        && str_contains($emailAfter['body'], 'برای حفظ رمز فعلی خالی بگذارید')
        && preg_match('/name="EmailSettingsForm\[smtpPassword\]"[^>]*value=""/', $emailAfter['body']) === 1);
    $cipherBefore = (string) $secretRow['value'];
    $saveEmptyPassword = $super->post('/admin/setting/email', ['_csrf' => $emailCsrf, 'EmailSettingsForm' => [
        'smtpHost' => 'smtp2.example.invalid', 'smtpPort' => '587', 'smtpUsername' => 'mailer2',
        'smtpPassword' => '', 'smtpEncryption' => 'ssl', 'fromEmail' => 'sender2@example.invalid',
        'fromName' => 'Stage11 Sender 2', 'notificationEmail' => 'notify2@example.invalid',
        'fileTransport' => '1', 'notifyContact' => '1', 'notifyOrder' => '1', 'notifyOpportunity' => '1', 'notifyAdmins' => '0',
    ]]);
    stage11Check($checks, 'email.blank-password-kept', $saveEmptyPassword['status'] === 302
        && (string) stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_password'")['value'] === $cipherBefore
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_host'")['value'] === 'smtp2.example.invalid'
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_encryption'")['value'] === 'ssl');
    $invalidEmail = $super->post('/admin/setting/email', ['_csrf' => $emailCsrf, 'EmailSettingsForm' => [
        'smtpHost' => 'x', 'smtpPort' => '99999', 'smtpEncryption' => 'bad',
        'fromEmail' => 'not-an-email', 'notificationEmail' => 'bad',
    ]]);
    stage11Check($checks, 'email.validation', $invalidEmail['status'] === 200 && str_contains($invalidEmail['body'], 'role="alert"')
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_host'")['value'] === 'smtp2.example.invalid');
    $testEmptyHost = $super->post('/admin/setting/email', ['_csrf' => $emailCsrf, 'test-email' => '1', 'EmailSettingsForm' => [
        'smtpHost' => '', 'smtpPort' => '587', 'smtpEncryption' => 'tls', 'fromEmail' => '', 'notificationEmail' => '',
        'fileTransport' => '1', 'notifyContact' => '1', 'notifyOrder' => '1', 'notifyOpportunity' => '1', 'notifyAdmins' => '0',
    ]]);
    stage11Check($checks, 'email.test-connection-errors-without-saving', $testEmptyHost['status'] === 200
        && str_contains($testEmptyHost['body'], 'role="alert"')
        && stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_host'")['value'] === 'smtp2.example.invalid');
    $newSecret = 'Stage11-New-Smtp!99';
    $changeSecret = $super->post('/admin/setting/email', ['_csrf' => $emailCsrf, 'EmailSettingsForm' => [
        'smtpHost' => 'smtp2.example.invalid', 'smtpPort' => '587', 'smtpUsername' => 'mailer2',
        'smtpPassword' => $newSecret, 'smtpEncryption' => 'ssl', 'fromEmail' => 'sender2@example.invalid',
        'fromName' => 'Stage11 Sender 2', 'notificationEmail' => 'notify2@example.invalid',
        'fileTransport' => '1', 'notifyContact' => '1', 'notifyOrder' => '1', 'notifyOpportunity' => '1', 'notifyAdmins' => '0',
    ]]);
    $secretRow2 = stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_password'");
    stage11Check($checks, 'email.secret-change-encrypts-new-value', $changeSecret['status'] === 302
        && (string) $secretRow2['value'] !== $cipherBefore && (string) $secretRow2['value'] !== $newSecret
        && $crypt->decryptByPassword((string) base64_decode((string) $secretRow2['value']), hash('sha256', $secretKey)) === $newSecret);

    // ===== Audit =====
    $auditIndex = $super->get('/admin/audit/index');
    $auditRow = stage11Row($adminDb, $yii3Database, 'admin_audit',
        "route = 'admin/setting/email' AND method = 'POST' ORDER BY id DESC");
    $auditRows = stage11Rows($adminDb, $yii3Database, 'admin_audit');
    $auditText = json_encode($auditRows, JSON_UNESCAPED_UNICODE);
    stage11Check($checks, 'audit.index-and-record', $auditIndex['status'] === 200
        && str_contains($auditIndex['body'], 'کاربر حذف‌شده') && str_contains($auditIndex['body'], 'admin/legacy/index')
        && str_contains($auditIndex['body'], 'admin/setting/email')
        && $auditRow !== null && (int) $auditRow['user_id'] === $superId
        && (string) $auditRow['details'] === '{"query":{}}'
        && $auditText !== false && !str_contains($auditText, $secret) && !str_contains($auditText, $newSecret),
        ['status' => $auditIndex['status'], 'row' => $auditRow]);
    $userAudit = stage11Count($adminDb, $yii3Database, 'admin_audit', "route LIKE 'admin/user/%'");
    $resumeAudit = stage11Count($adminDb, $yii3Database, 'admin_audit', "route = 'admin/opportunity/download' AND action = 'download'");
    stage11Check($checks, 'audit.user-actions-recorded', $userAudit > 0);
    stage11Check($checks, 'audit.resume-download-recorded', $resumeAudit > 0);

    // ===== Export =====
    $exportIndex = $super->get('/admin/export/index');
    $exportCsrf = stage11Csrf($exportIndex);
    stage11Check($checks, 'export.index', $exportIndex['status'] === 200
        && str_contains($exportIndex['body'], '/admin/export/download?type=contacts')
        && str_contains($exportIndex['body'], '/admin/export/download?type=pages'));
    $contactExport = $super->post('/admin/export/download?type=contacts', ['_csrf' => $exportCsrf]);
    stage11Check($checks, 'export.contacts.format', $contactExport['status'] === 200
        && str_starts_with($contactExport['body'], "\xEF\xBB\xBF")
        && str_starts_with($contactExport['headers']['content-type'][0] ?? '', 'text/csv')
        && preg_match('/attachment; filename="contacts-\d{8}-\d{6}\.csv"/', $contactExport['headers']['content-disposition'][0] ?? '') === 1,
        ['status' => $contactExport['status'], 'headers' => $contactExport['headers']]);
    $csv = substr($contactExport['body'], 3);
    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $csv);
    rewind($stream);
    $csvRows = [];
    while (($line = fgetcsv($stream, null, ',', '"', '\\')) !== false) {
        $csvRows[] = $line;
    }
    fclose($stream);
    $header = $csvRows[0] ?? [];
    $rowsBySubject = [];
    foreach (array_slice($csvRows, 1) as $row) {
        if (count($row) === count($header)) {
            $rowsBySubject[array_combine($header, $row)['subject'] ?? ''] = array_combine($header, $row);
        }
    }
    stage11Check($checks, 'export.contacts.header-and-values', $header === ['id', 'name', 'phone_number', 'email', 'subject', 'body', 'created_at', 'read_at']
        && isset($rowsBySubject['Subject One']) && $rowsBySubject['Subject One']['name'] === 'Contact One'
        && $rowsBySubject['Subject One']['email'] === 'contact-one@example.invalid');
    // Locate the formula row by email; its fields include =1+1, +123, @cmd and a tab-prefixed body.
    $formulaRow = null;
    foreach ($csvRows as $row) {
        if (in_array('formula@example.invalid', $row, true)) {
            $formulaRow = array_combine($header, $row);
        }
    }
    stage11Check($checks, 'export.csv-formula-row', $formulaRow !== null
        && $formulaRow['name'] === "'=1+1" && $formulaRow['phone_number'] === "'+123"
        && $formulaRow['subject'] === "'@cmd" && $formulaRow['body'] === "'\tTabbed formula");
    foreach (['orders', 'opportunities', 'pages'] as $type) {
        $r = $super->post('/admin/export/download?type=' . $type, ['_csrf' => $exportCsrf]);
        stage11Check($checks, 'export.' . $type, $r['status'] === 200 && str_starts_with($r['body'], "\xEF\xBB\xBF")
            && preg_match('/attachment; filename="' . $type . '-\d{8}-\d{6}\.csv"/', $r['headers']['content-disposition'][0] ?? '') === 1);
    }
    $badExport = $super->post('/admin/export/download?type=users', ['_csrf' => $exportCsrf]);
    stage11Check($checks, 'export.unknown-type', $badExport['status'] === 400);
    $noCsrfExport = $super->post('/admin/export/download?type=pages', []);
    stage11Check($checks, 'export.csrf', $noCsrfExport['status'] >= 400);

    // ===== Backup and restore =====
    $backupIndex = $super->get('/admin/backup/index');
    $backupCsrf = stage11Csrf($backupIndex);
    $backupCreate = $super->post('/admin/backup/create', ['_csrf' => $backupCsrf]);
    $backupJson = $backupCreate['body'];
    $backupData = json_decode($backupJson, true);
    stage11Check($checks, 'backup.create.format', $backupCreate['status'] === 200
        && str_starts_with($backupCreate['headers']['content-type'][0] ?? '', 'application/json')
        && preg_match('/attachment; filename="database-backup-\d{8}-\d{6}\.json"/', $backupCreate['headers']['content-disposition'][0] ?? '') === 1
        && is_array($backupData) && ($backupData['format'] ?? '') === 'yii2-kamancms-backup'
        && ($backupData['version'] ?? 0) === 3 && is_int($backupData['created_at'] ?? null)
        && is_array($backupData['tables'] ?? null)
        && isset($backupData['tables']['contact_submission'], $backupData['tables']['system_setting'], $backupData['tables']['page']),
        ['status' => $backupCreate['status'], 'headers' => $backupCreate['headers']]);
    $backupText = json_encode($backupData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    stage11Check($checks, 'backup.secret-not-plaintext', $backupText !== false
        && !str_contains($backupText, $secret) && !str_contains($backupText, $newSecret)
        && str_contains($backupText, (string) $secretRow2['value']));
    $backupTableKeys = array_keys($backupData['tables']);
    $knownTables = ['user', 'auth_rule', 'auth_item', 'auth_item_child', 'auth_assignment', 'blog_category', 'blog_post',
        'blog_tag', 'blog_post_tag', 'carousel', 'contact_submission', 'faq', 'login_attempt', 'opportunity_submission',
        'order_submission', 'portfolio_item', 'site_setting', 'content_translation', 'menu_item', 'media', 'page',
        'system_setting', 'admin_audit', 'visitor_daily', 'visitor_country_daily', 'visitor_page_daily', 'visitor_unique',
        'home_section', 'dashboard_preference'];
    stage11Check($checks, 'backup.only-known-tables', array_diff($backupTableKeys, $knownTables) === []);

    // Mutate the live database massively, then restore and verify real data recovery.
    $adminDb->prepare("DELETE FROM `$yii3Database`.`contact_submission` WHERE id = 1")->execute();
    $adminDb->prepare("UPDATE `$yii3Database`.`page` SET title = 'MUTATED TITLE' WHERE id = 1")->execute();
    stage11Insert($adminDb, $yii3Database, 'contact_submission', [
        'name' => 'Extra after backup', 'email' => 'extra@example.invalid', 'subject' => 'Extra', 'body' => 'Extra',
        'created_at' => gmdate('Y-m-d H:i:s'), 'read_at' => null,
    ]);
    $adminDb->prepare("UPDATE `$yii3Database`.`system_setting` SET `value` = 'tampered' WHERE `key` = 'smtp_host'")->execute();
    // Add an existing media/resume file that must remain untouched by database restore.
    $resumeAfterBackup = 'stage11-after-backup.pdf';
    file_put_contents($yii3Runtime . '/resumes/' . $resumeAfterBackup, "%PDF-1.4\n% keep file\n%%EOF\n");
    $mediaAfterBackup = $yii3Webroot . '/upload/media/keep.bin';
    file_put_contents($mediaAfterBackup, 'keep');
    $restore = stage11MultipartBackup($super, '/admin/backup/restore', $backupCsrf, $backupJson, 'backup.json', 'application/json');
    $restoredContact = stage11Row($adminDb, $yii3Database, 'contact_submission', 'id = 1');
    $restoredPage = stage11Row($adminDb, $yii3Database, 'page', 'id = 1');
    $restoredSecret = stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_password'");
    $restoredHost = stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_host'");
    $restoredFlash = $super->get('/admin/backup/index');
    stage11Check($checks, 'backup.restore.real-roundtrip', $restore['status'] === 302
        && stage11Location($restore) === '/admin/backup/index'
        && $restoredContact !== null && (string) $restoredContact['name'] === 'Contact One'
        && stage11Count($adminDb, $yii3Database, 'contact_submission', 'email = :e', [':e' => 'extra@example.invalid']) === 0
        && (string) $restoredPage['title'] !== 'MUTATED TITLE'
        && (string) $restoredHost['value'] === 'smtp2.example.invalid'
        && (string) $restoredSecret['value'] === (string) $secretRow2['value']
        && is_file($yii3Runtime . '/resumes/' . $resumeAfterBackup) && is_file($mediaAfterBackup)
        && $restoredFlash['status'] === 200,
        ['status' => $restore['status'], 'location' => stage11Location($restore), 'contact' => $restoredContact['name'] ?? null,
            'extra' => stage11Count($adminDb, $yii3Database, 'contact_submission', 'email = :e', [':e' => 'extra@example.invalid'])]);
    // Restore from a real Yii2 backup file (cross-version compatibility, below) and legacy format version 2.
    $legacy = ['format' => 'yii2-website-backup', 'version' => 2, 'created_at' => time(),
        'tables' => ['page' => [['id' => 1, 'title' => 'Legacy Restored Title', 'slug' => 'stage05-about', 'summary' => 'Legacy summary',
            'content' => 'Legacy content', 'status' => 'published', 'publish_at' => null, 'unpublish_at' => null, 'seo_title' => null,
            'seo_description' => null, 'seo_keywords' => null, 'canonical_url' => null, 'robots' => 'index,follow',
            'created_by' => null, 'updated_by' => null, 'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s')]]]];
    $legacyRestore = stage11MultipartBackup($super, '/admin/backup/restore', $backupCsrf, json_encode($legacy, JSON_THROW_ON_ERROR), 'legacy.json', 'application/json');
    stage11Check($checks, 'backup.restore.legacy-v2-format', $legacyRestore['status'] === 302
        && stage11Row($adminDb, $yii3Database, 'page', 'id = 1')['title'] === 'Legacy Restored Title');

    // Invalid backup files leave data intact and report 400.
    $snapshotContact = stage11Rows($adminDb, $yii3Database, 'contact_submission');
    $snapshotPage = stage11Row($adminDb, $yii3Database, 'page', 'id = 1');
    $invalidBackups = [
        'wrong-format' => json_encode(['format' => 'other', 'version' => 3, 'tables' => []], JSON_THROW_ON_ERROR),
        'wrong-version' => json_encode(['format' => 'yii2-kamancms-backup', 'version' => 4, 'tables' => []], JSON_THROW_ON_ERROR),
        'unknown-table' => json_encode(['format' => 'yii2-kamancms-backup', 'version' => 3, 'tables' => ['evil_table' => []]], JSON_THROW_ON_ERROR),
        'malformed-row' => json_encode(['format' => 'yii2-kamancms-backup', 'version' => 3,
            'tables' => ['page' => [['id' => 1]], 'contact_submission' => ['not-list']]], JSON_THROW_ON_ERROR),
        'column-mismatch' => json_encode(['format' => 'yii2-kamancms-backup', 'version' => 3,
            'tables' => ['page' => [['id' => 1, 'missing_column' => 'x']], 'contact_submission' => [$snapshotContact[0]]]], JSON_THROW_ON_ERROR),
        'row-shape-mismatch' => json_encode(['format' => 'yii2-kamancms-backup', 'version' => 3,
            'tables' => ['page' => [['id' => 1]], 'contact_submission' => [['id' => 9]]]], JSON_THROW_ON_ERROR),
        'not-json' => '{broken json',
        'empty' => '   ',
    ];
    foreach ($invalidBackups as $label => $json) {
        $r = stage11MultipartBackup($super, '/admin/backup/restore', $backupCsrf, $json, 'invalid.json', 'application/json');
        $snapshotContactAfter = stage11Rows($adminDb, $yii3Database, 'contact_submission');
        $pageAfter = stage11Row($adminDb, $yii3Database, 'page', 'id = 1');
        stage11Check($checks, 'backup.invalid.' . $label, $r['status'] === 400
            && $snapshotContactAfter === $snapshotContact && $pageAfter === $snapshotPage,
            ['status' => $r['status'], 'count' => count($snapshotContactAfter)]);
    }
    $wrongExtension = stage11MultipartBackup($super, '/admin/backup/restore', $backupCsrf, json_encode(['format' => 'yii2-kamancms-backup', 'version' => 3, 'tables' => []], JSON_THROW_ON_ERROR), 'backup.txt', 'text/plain');
    stage11Check($checks, 'backup.invalid.extension', $wrongExtension['status'] === 400
        && stage11Rows($adminDb, $yii3Database, 'contact_submission') === $snapshotContact);
    $noCsrfRestore = $super->post('/admin/backup/restore', []);
    stage11Check($checks, 'backup.csrf', $noCsrfRestore['status'] >= 400);

    // Cross-version: restore a Yii3 backup in Yii2, then restore a Yii2 backup in Yii3.
    [$yii2Process] = stage05StartServer(
        [PHP_BINARY, '-d', 'date.timezone=UTC', '-d', 'upload_max_filesize=16M', '-d', 'post_max_size=20M',
            '-S', '127.0.0.1:' . STAGE05_YII2_PORT, '-t', $repositoryRoot . '/frontend/web', __DIR__ . '/yii2-router.php'],
        [
            'STAGE05_YII2_DB_DSN' => "mysql:host=127.0.0.1;port=13362;dbname={$yii2Database};charset=utf8mb4",
            'STAGE05_YII2_DB_USER' => $yii2User, 'STAGE05_YII2_DB_PASSWORD' => $yii2Password,
            'STAGE05_YII2_RUNTIME_PATH' => $yii2Runtime, 'STAGE05_YII2_DEBUG' => '0', 'STAGE08_PUBLIC' => '1',
            'STAGE10_WEBROOT' => $yii2Webroot, 'APP_DATA_ENCRYPTION_KEY' => $secretKey,
            'STAGE07_COOKIE_KEY' => bin2hex(random_bytes(32)),
        ],
        $yii2Runtime . '/yii2-server.log',
    );
    $servers[] = $yii2Process;
    stage05WaitForPage($yii2Base, '/fa', 60);
    $yii2Super = new Stage11Client($yii2Base, $yii2Runtime . '/cookies-super');
    stage11Check($checks, 'cross.yii2-login', stage11Login($yii2Super, 'stage11-super', $seedPassword, '/admin/backup/index')['status'] === 302);
    $currentYii3Backup = json_decode($super->post('/admin/backup/create', ['_csrf' => $backupCsrf])['body'], true, 512, JSON_THROW_ON_ERROR);
    $yii2BackupIndex = $yii2Super->get('/admin/backup/index');
    $yii2Csrf = stage11Csrf($yii2BackupIndex);
    $crossRestore = stage11MultipartBackup($yii2Super, '/admin/backup/restore', $yii2Csrf, json_encode($currentYii3Backup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), 'from-yii3.json', 'application/json');
    $yii2Contact = stage11Row($adminDb, $yii2Database, 'contact_submission', 'id = 1');
    $yii2Secret = stage11Row($adminDb, $yii2Database, 'system_setting', "`key` = 'smtp_password'");
    $yii2Translation = stage11Row($adminDb, $yii2Database, 'content_translation', "entity_type = 'Setting' AND language = 'en' AND attribute = 'content' ORDER BY id DESC");
    stage11Check($checks, 'cross.yii2-restores-yii3-backup', $crossRestore['status'] === 302
        && $yii2Contact !== null && (string) $yii2Contact['name'] === 'Contact One'
        && (string) $yii2Secret['value'] === (string) $secretRow2['value']
        && $yii2Translation !== null
        && stage11Row($adminDb, $yii2Database, 'page', 'id = 1')['title'] === (string) stage11Row($adminDb, $yii3Database, 'page', 'id = 1')['title'],
        ['status' => $crossRestore['status']]);
    $yii2BackupResponse = $yii2Super->post('/admin/backup/create', ['_csrf' => $yii2Csrf]);
    $yii2BackupDecoded = json_decode($yii2BackupResponse['body'], true);
    $yii3RestoresYii2 = stage11MultipartBackup($super, '/admin/backup/restore', $backupCsrf, $yii2BackupResponse['body'], 'from-yii2.json', 'application/json');
    stage11Check($checks, 'cross.yii3-restores-yii2-backup', $yii2BackupResponse['status'] === 200
        && is_array($yii2BackupDecoded) && ($yii2BackupDecoded['format'] ?? '') === 'yii2-kamancms-backup'
        && $yii3RestoresYii2['status'] === 302
        && (string) stage11Row($adminDb, $yii3Database, 'contact_submission', 'id = 1')['name'] === 'Contact One'
        && (string) stage11Row($adminDb, $yii3Database, 'system_setting', "`key` = 'smtp_password'")['value'] === (string) $secretRow2['value'],
        ['status' => $yii3RestoresYii2['status']]);

    // ===== Isolation and no secret leakage =====
    stage11Check($checks, 'isolation.real-uploads-unchanged',
        stage11Files($repositoryRoot . '/frontend/web/upload/image') === $realImageBefore
        && stage11Files($repositoryRoot . '/frontend/web/upload/media') === $realMediaBefore
        && stage11Files($repositoryRoot . '/storage/resumes') === $realResumeBefore
        && stage11Files($repositoryRoot . '/apps/yii3/public/upload/avatar') === $realAvatarBefore);
    $logs = '';
    foreach ([$yii3Runtime . '/yii3-server.log', $yii3Runtime . '/logs/app.log', $yii3Runtime . '/logs/stage05.log',
                 $yii2Runtime . '/yii2-server.log', $yii2Runtime . '/logs/app.log'] as $logFile) {
        if (is_file($logFile)) {
            $logs .= (string) file_get_contents($logFile);
        }
    }
    $pagesText = $emailAfter['body'] . $emailGet['body'] . $auditIndex['body'] . $backupIndex['body'] . $exportIndex['body'];
    stage11Check($checks, 'secret.no-leak-in-logs-pages-export', !str_contains($logs, $secret) && !str_contains($logs, $newSecret)
        && !str_contains($pagesText, $secret) && !str_contains($pagesText, $newSecret)
        && !str_contains($contactExport['body'], $secret) && !str_contains($contactExport['body'], $newSecret));

    fwrite(STDOUT, json_encode(['status' => 'passed', 'checks' => count($checks)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL);
} catch (Throwable $exception) {
    $failed = true;
    fwrite(STDERR, 'Stage 11 admin operations test failed: ' . $exception->getMessage() . PHP_EOL);
    foreach ($runtimePaths as $runtimePath) {
        foreach (['yii3-server.log', 'yii2-server.log', 'logs/app.log', 'logs/stage05.log'] as $logName) {
            $logPath = $runtimePath . DIRECTORY_SEPARATOR . $logName;
            if (is_file($logPath)) {
                $lines = file($logPath, FILE_IGNORE_NEW_LINES) ?: [];
                $diagnostics = array_filter($lines, static fn(string $line): bool => preg_match('/Exception|Error|Invalid|not exist|not found|failed|Fatal/i', $line) === 1);
                if ($diagnostics !== []) {
                    fwrite(STDERR, basename($runtimePath) . '/' . $logName . ':' . PHP_EOL . implode(PHP_EOL, array_slice($diagnostics, -12)) . PHP_EOL);
                }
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
    fwrite(!$failed ? STDOUT : STDERR, $failed
        ? "Isolated Stage 11 fixtures were removed after failure.\\n"
        : "Isolated Stage 11 databases, users, files, sessions and runtimes were removed.\\n");
}
