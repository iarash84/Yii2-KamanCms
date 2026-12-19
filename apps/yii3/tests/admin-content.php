<?php

declare(strict_types=1);

define('STAGE05_HELPERS_ONLY', true);
require __DIR__ . '/contract.php';

function stage10ExtraSchema(PDO $db, string $database): void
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
    UNIQUE KEY `uq-stage10-setting-type` (`type`)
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
    PRIMARY KEY (`id`),
    KEY `idx-stage10-carousel` (`status`, `sort_order`, `id`)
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
    PRIMARY KEY (`id`),
    KEY `idx-stage10-home-section` (`status`, `sort_order`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`dashboard_preference` (
    `user_id` int unsigned NOT NULL,
    `layout_json` text NOT NULL,
    `updated_at` int NOT NULL,
    PRIMARY KEY (`user_id`)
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
    PRIMARY KEY (`id`),
    KEY `idx-stage10-post-created` (`category_id`, `created_at`, `id`),
    CONSTRAINT `fk-stage10-post-category` FOREIGN KEY (`category_id`) REFERENCES `%s`.`blog_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk-stage10-post-user` FOREIGN KEY (`user_id`) REFERENCES `%s`.`user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`blog_tag` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(80) NOT NULL,
    `slug` varchar(80) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq-stage10-tag-slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`blog_post_tag` (
    `post_id` int unsigned NOT NULL,
    `tag_id` int unsigned NOT NULL,
    PRIMARY KEY (`post_id`, `tag_id`),
    CONSTRAINT `fk-stage10-post-tag-post` FOREIGN KEY (`post_id`) REFERENCES `%s`.`blog_post` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk-stage10-post-tag-tag` FOREIGN KEY (`tag_id`) REFERENCES `%s`.`blog_tag` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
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
    PRIMARY KEY (`id`),
    KEY `idx-stage10-menu` (`location`, `status`, `sort_order`),
    CONSTRAINT `fk-stage10-menu-parent` FOREIGN KEY (`parent_id`) REFERENCES `%s`.`menu_item` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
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
    ];
    foreach ($tables as $sql) {
        $count = substr_count($sql, '%s');
        $args = array_merge([$sql], array_fill(0, $count, $database));
        $db->exec(sprintf(...$args));
    }
    // Profile fields added by migration m260908_000001_add_user_profile_fields, used by the admin layout.
    $db->exec("ALTER TABLE `$database`.`user` ADD COLUMN `avatar` varchar(255) DEFAULT NULL AFTER `email`, ADD COLUMN `job_title` varchar(120) DEFAULT NULL AFTER `avatar`");
}

function stage10AddForeignKeys(PDO $db, string $database): void
{
    // CREATE TABLE ... LIKE used by the shared clone helper does not copy foreign keys; restore them as in migrations.
    $statements = [
        "ALTER TABLE `$database`.`blog_post` ADD CONSTRAINT `fk-stage10-post-category` FOREIGN KEY (`category_id`) REFERENCES `$database`.`blog_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE",
        "ALTER TABLE `$database`.`blog_post` ADD CONSTRAINT `fk-stage10-post-user` FOREIGN KEY (`user_id`) REFERENCES `$database`.`user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE",
        "ALTER TABLE `$database`.`blog_post_tag` ADD CONSTRAINT `fk-stage10-post-tag-post` FOREIGN KEY (`post_id`) REFERENCES `$database`.`blog_post` (`id`) ON DELETE CASCADE ON UPDATE CASCADE",
        "ALTER TABLE `$database`.`blog_post_tag` ADD CONSTRAINT `fk-stage10-post-tag-tag` FOREIGN KEY (`tag_id`) REFERENCES `$database`.`blog_tag` (`id`) ON DELETE CASCADE ON UPDATE CASCADE",
        "ALTER TABLE `$database`.`menu_item` ADD CONSTRAINT `fk-stage10-menu-parent` FOREIGN KEY (`parent_id`) REFERENCES `$database`.`menu_item` (`id`) ON DELETE CASCADE ON UPDATE CASCADE",
    ];
    foreach ($statements as $sql) {
        $db->exec($sql);
    }
}

function stage10Insert(PDO $db, string $database, string $table, array $values): int
{
    $columns = array_keys($values);
    $names = implode(', ', array_map(static fn(string $column): string => '`' . $column . '`', $columns));
    $placeholders = implode(', ', array_map(static fn(string $column): string => ':' . $column, $columns));
    $statement = $db->prepare(
        'INSERT INTO `' . $database . '`.`' . $table . '` (' . $names . ') VALUES (' . $placeholders . ')',
    );
    foreach ($values as $column => $value) {
        $statement->bindValue(':' . $column, $value);
    }
    $statement->execute();

    return (int) $db->lastInsertId();
}

function stage10Translate(PDO $db, string $database, string $type, int $id, array $values, int $now): void
{
    foreach ($values as $attribute => $value) {
        stage10Insert($db, $database, 'content_translation', [
            'entity_type' => $type,
            'entity_id' => $id,
            'language' => 'en',
            'attribute' => $attribute,
            'value' => $value,
            'updated_at' => $now,
        ]);
    }
}

function stage10Seed(PDO $db, string $database, string $password): int
{
    stage05Seed($db, $database, $password);
    $now = time();

    // Extended RBAC matching migrations: editor has content, pages, media, menus.
    $permissions = ['manageContent', 'manageMenus', 'viewSubmissions', 'manageSettings', 'manageUsers', 'viewAnalytics', 'manageSystem'];
    foreach ($permissions as $permission) {
        stage10Insert($db, $database, 'auth_item', [
            'name' => $permission, 'type' => 2, 'description' => 'Synthetic Stage 10 ' . $permission,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    foreach ([['editor', 'manageContent'], ['editor', 'manageMenus'], ['admin', 'viewSubmissions'], ['admin', 'manageSettings']] as [$parent, $child]) {
        $statement = $db->prepare("INSERT INTO `$database`.`auth_item_child` (parent, child) VALUES (:parent, :child)");
        $statement->execute([':parent' => $parent, ':child' => $child]);
    }
    // A custom writer role: accessAdmin + manageContent only.
    stage10Insert($db, $database, 'auth_item', [
        'name' => 'writer', 'type' => 1, 'description' => 'Synthetic writer', 'created_at' => $now, 'updated_at' => $now,
    ]);
    foreach ([['writer', 'accessAdmin'], ['writer', 'manageContent']] as [$parent, $child]) {
        $statement = $db->prepare("INSERT INTO `$database`.`auth_item_child` (parent, child) VALUES (:parent, :child)");
        $statement->execute([':parent' => $parent, ':child' => $child]);
    }
    stage10Insert($db, $database, 'user', [
        'username' => 'stage10-writer', 'full_name' => 'Writer fixture', 'auth_key' => bin2hex(random_bytes(16)),
        'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'email' => 'stage10-writer@example.invalid',
        'status' => 10, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $writerId = (int) $db->lastInsertId();
    $statement = $db->prepare("INSERT INTO `$database`.`auth_assignment` (item_name, user_id, created_at) VALUES ('writer', :id, :created_at)");
    $statement->execute([':id' => $writerId, ':created_at' => $now]);

    // Pages 3..22 for pagination.
    for ($id = 3; $id <= 22; $id++) {
        $stamp = $now - $id * 100;
        stage10Insert($db, $database, 'page', [
            'id' => $id, 'title' => 'Paging Page ' . $id, 'slug' => 'stage10-paging-' . $id, 'summary' => null,
            'content' => null, 'status' => 'draft', 'robots' => 'index,follow',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $stamp, 'updated_at' => $stamp,
        ]);
    }

    // Categories 1..22.
    for ($id = 1; $id <= 22; $id++) {
        stage10Insert($db, $database, 'blog_category', [
            'id' => $id, 'user_id' => 1, 'title' => 'Category ' . sprintf('%02d', $id),
            'created_at' => gmdate('Y-m-d H:i:s', $now),
        ]);
    }
    stage10Translate($db, $database, 'Category', 1, ['title' => 'Category One EN'], $now);
    stage10Translate($db, $database, 'Category', 2, ['title' => 'Category Two EN'], $now);

    stage10Insert($db, $database, 'blog_tag', ['id' => 1, 'name' => 'خبر', 'slug' => 'news']);
    stage10Insert($db, $database, 'blog_tag', ['id' => 2, 'name' => 'Unlinked', 'slug' => 'unlinked']);

    for ($id = 1; $id <= 22; $id++) {
        $title = match ($id) {
            1 => 'Post One',
            2 => 'Post Two',
            default => 'Seed Post ' . sprintf('%02d', $id),
        };
        stage10Insert($db, $database, 'blog_post', [
            'id' => $id, 'user_id' => 1, 'category_id' => $id === 2 ? 2 : 1, 'title' => $title,
            'description' => 'Seed description ' . $id, 'content' => 'Seed content ' . $id,
            'keywords' => 'seed,kw', 'created_at' => gmdate('Y-m-d H:i:s', $now - ($id - 1) * 60),
        ]);
    }
    stage10Insert($db, $database, 'blog_post_tag', ['post_id' => 1, 'tag_id' => 1]);
    stage10Translate($db, $database, 'Blog', 1, [
        'title' => 'Post One EN', 'description' => 'Desc EN', 'content' => 'Content EN', 'keywords' => 'kw en',
    ], $now);

    stage10Insert($db, $database, 'faq', [
        'id' => 1, 'user_id' => 1, 'question' => 'FAQ One', 'answer' => '<p>Answer One</p>',
        'created_at' => gmdate('Y-m-d H:i:s', $now), 'status' => 1, 'sort_order' => 10,
    ]);
    stage10Insert($db, $database, 'faq', [
        'id' => 2, 'user_id' => 1, 'question' => 'FAQ Two', 'answer' => '<p>Answer Two</p>',
        'created_at' => gmdate('Y-m-d H:i:s', $now), 'status' => 1, 'sort_order' => 20,
    ]);
    stage10Translate($db, $database, 'Faqs', 1, ['question' => 'FAQ One EN', 'answer' => 'Answer EN'], $now);

    stage10Insert($db, $database, 'portfolio_item', [
        'id' => 1, 'user_id' => 1, 'title' => 'Sample One', 'content' => '<p>Sample content</p>',
        'link_url' => 'https://example.invalid/sample-one', 'link_label' => 'Sample link',
        'image' => 'upload/image/seed.png', 'created_at' => gmdate('Y-m-d H:i:s', $now),
    ]);
    stage10Translate($db, $database, 'Sample', 1, [
        'title' => 'Sample One EN', 'content' => 'Sample content EN', 'link_label' => 'Sample link EN',
    ], $now);

    foreach ([
        [1, null, 'Home Main', '/', 'main', 10, 1],
        [2, null, 'About Footer', '/about', 'footer', 10, 1],
        [3, 1, 'Home Child', '/child', 'main', 20, 1],
    ] as [$id, $parent, $label, $url, $location, $sort, $status]) {
        stage10Insert($db, $database, 'menu_item', [
            'id' => $id, 'parent_id' => $parent, 'label' => $label, 'url' => $url, 'location' => $location,
            'target' => '_self', 'sort_order' => $sort, 'status' => $status, 'created_by' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    stage10Translate($db, $database, 'MenuItem', 1, ['label' => 'Home EN'], $now);
    stage10Translate($db, $database, 'MenuItem', 2, ['label' => 'About Footer EN'], $now);
    stage10Translate($db, $database, 'MenuItem', 3, ['label' => 'Home Child EN'], $now);

    stage10Insert($db, $database, 'carousel', [
        'id' => 1, 'user_id' => 1, 'image' => 'upload/image/seed-slide.png', 'link' => '/seed',
        'title' => 'Seed Slide', 'text' => '<p>Seed text</p>', 'show_content' => 1, 'eyebrow' => '',
        'primary_button_label' => 'Go', 'secondary_link' => '', 'secondary_button_label' => '',
        'sort_order' => 10, 'status' => 1,
    ]);
    stage10Insert($db, $database, 'carousel', [
        'id' => 2, 'user_id' => 1, 'image' => '', 'link' => '', 'title' => 'Second Slide', 'text' => '',
        'show_content' => 0, 'eyebrow' => '', 'primary_button_label' => '', 'secondary_link' => '',
        'secondary_button_label' => '', 'sort_order' => 20, 'status' => 1,
    ]);
    stage10Translate($db, $database, 'Carousel', 1, [
        'title' => 'Seed Slide EN','text' => '', 'text' => 'Seed text EN', 'eyebrow' => 'Eyebrow EN',
        'primary_button_label' => 'Go EN', 'secondary_button_label' => '',
    ], $now);

    stage10Insert($db, $database, 'home_section', [
        'id' => 1, 'type' => 'content', 'title' => 'Seed Section One', 'subtitle' => '',
        'content' => '<p>Seed section content</p>', 'sort_order' => 10, 'status' => 1,
        'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
    stage10Insert($db, $database, 'home_section', [
        'id' => 2, 'type' => 'faqs', 'title' => 'Seed Section Two', 'subtitle' => '',
        'content' => '', 'sort_order' => 20, 'status' => 1,
        'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
    stage10Translate($db, $database, 'HomeSection', 1, [
        'title' => 'Seed Section One EN', 'subtitle' => 'Sub EN', 'content' => 'Content EN',
    ], $now);

    stage10Insert($db, $database, 'media', [
        'id' => 1, 'path' => 'upload/image/media.png', 'original_name' => 'Media One',
        'mime_type' => 'image/png', 'extension' => 'png', 'size' => 10, 'alt_text' => null,
        'created_by' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
    foreach ([
        'date_calendar' => 'gregorian',
        'maintenance_enabled' => '0',
    ] as $key => $value) {
        stage10Insert($db, $database, 'system_setting', [
            'key' => $key, 'value' => $value, 'is_secret' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    stage10Insert($db, $database, 'contact_submission', [
        'id' => 1, 'name' => 'Contact One', 'email' => 'contact-one@example.invalid',
        'subject' => 'Contact Subject', 'body' => 'Contact body',
        'created_at' => gmdate('Y-m-d H:i:s', $now), 'read_at' => null,
    ]);

    return $writerId;
}

function stage10Check(array &$checks, string $name, bool $passed, array $details = []): void
{
    $checks[] = ['name' => $name, 'passed' => $passed, 'details' => $details];
    if (!$passed) {
        throw new RuntimeException(
            'Stage 10 assertion failed: ' . $name . ' ' . json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }
}

final class Stage10Client
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $cookieFile,
    ) {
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

    /** @param array<string, mixed> $fields flat field names, @param array<string, array{path:string,mime:string,name:string}> $files */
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
        $responseHeaders = [];
        $handle = curl_init($this->baseUrl . $path);
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_HTTPHEADER => ['User-Agent: stage10-admin-fixture/1.0'],
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                $length = strlen($line);
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))][] = trim($parts[1]);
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
                    'User-Agent: stage10-admin-fixture/1.0',
                    'Content-Type: application/x-www-form-urlencoded',
                ]);
            }
        }
        $body = curl_exec($handle);
        if ($body === false) {
            $message = curl_error($handle);
            curl_close($handle);
            throw new RuntimeException('Stage 10 loopback request failed: ' . $message);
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

function stage10Login(Stage10Client $client, string $username, string $password): array
{
    $page = $client->get('/fa/login');
    $csrf = stage05CsrfToken($page);
    return $client->post('/fa/login', [
        '_csrf' => $csrf,
        'LoginForm' => ['username' => $username, 'password' => $password],
        'returnUrl' => '/admin/page/index',
    ]);
}

function stage10Row(PDO $db, string $database, string $table, string $where, array $params = []): ?array
{
    $statement = $db->prepare("SELECT * FROM `$database`.`$table` WHERE $where LIMIT 1");
    $statement->execute($params);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

function stage10Rows(PDO $db, string $database, string $table, string $where = '1=1', string $order = 'id ASC', array $params = []): array
{
    $statement = $db->prepare("SELECT * FROM `$database`.`$table` WHERE $where ORDER BY $order");
    $statement->execute($params);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function stage10Count(PDO $db, string $database, string $table, string $where = '1=1', array $params = []): int
{
    $statement = $db->prepare("SELECT COUNT(*) FROM `$database`.`$table` WHERE $where");
    $statement->execute($params);
    return (int) $statement->fetchColumn();
}

function stage10Translations(PDO $db, string $database, string $type, int $id): array
{
    $rows = stage10Rows($db, $database, 'content_translation',
        'entity_type = :type AND entity_id = :id AND language = :language',
        'attribute ASC',
        [':type' => $type, ':id' => $id, ':language' => 'en'],
    );
    $map = [];
    foreach ($rows as $row) {
        $map[(string) $row['attribute']] = (string) $row['value'];
    }
    return $map;
}

function stage10Location(array $response): string
{
    $location = $response['headers']['location'][0] ?? '';
    $path = parse_url($location, PHP_URL_PATH);
    $query = parse_url($location, PHP_URL_QUERY);
    return (is_string($path) ? $path : $location) . ($query ? '?' . $query : '');
}

function stage10Files(string $directory): array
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

function stage10IsFile(string $path): bool
{
    clearstatcache(true, $path);
    return is_file($path);
}

function stage10NormalizeImage(mixed $path): string
{
    return (string) preg_replace('#^upload/image/[A-Za-z0-9_-]{32}\.([a-z0-9]+)$#', 'upload/image/RANDOM.$1', (string) $path);
}

function stage10RunTarget(
    string $name,
    string $baseUrl,
    string $cookieBase,
    PDO $adminDb,
    string $database,
    string $seedPassword,
    string $runtime,
    string $webroot,
    string $repositoryRoot,
): array {
    $checks = [];
    $facts = [];
    // The Yii2 test baseline boots admin controllers with layout=false, so session flashes are not rendered there.
    $flashVisible = $name === 'yii3';
    $validationErrors = static function (array $response) use ($name): bool {
        return $response['status'] === 200 && (str_contains($response['body'], 'role="alert"')
            || ($name === 'yii2' && (str_contains($response['body'], 'error-summary')
                || str_contains($response['body'], 'has-error') || str_contains($response['body'], 'help-block'))));
    };
    $editor = new Stage10Client($baseUrl, $cookieBase . '-editor');
    $writer = new Stage10Client($baseUrl, $cookieBase . '-writer');
    $member = new Stage10Client($baseUrl, $cookieBase . '-member');
    $guest = new Stage10Client($baseUrl, $cookieBase . '-guest');
    $uploadDir = $webroot . '/upload/image';
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);

    // Guest and login.
    $guestResponse = $guest->get('/admin/page/index');
    stage10Check($checks, $name . '.guest.redirect',
        $guestResponse['status'] === 302 && str_contains($guestResponse['headers']['location'][0] ?? '', '/fa/login'),
        ['status' => $guestResponse['status'], 'location' => $guestResponse['headers']['location'][0] ?? '']);
    $login = stage10Login($editor, 'stage05-editor', $seedPassword);
    stage10Check($checks, $name . '.login.editor', $login['status'] === 302, ['status' => $login['status']]);
    stage10Check($checks, $name . '.login.writer', stage10Login($writer, 'stage10-writer', $seedPassword)['status'] === 302);
    stage10Check($checks, $name . '.login.member', stage10Login($member, 'stage05-member', $seedPassword)['status'] === 302);

    $editorRow = stage10Row($adminDb, $database, 'user', 'username = :u', [':u' => 'stage05-editor']);
    $editorId = (int) $editorRow['id'];
    $writerId = (int) stage10Row($adminDb, $database, 'user', 'username = :u', [':u' => 'stage10-writer'])['id'];

    // RBAC checks. Yii2 baseline reports a denied admin request as an error response (500 via missing error action);
    // Yii3 must return a clean 403.
    $deniedStatus = static fn(int $status): bool => $name === 'yii3' ? $status === 403 : $status >= 400;
    $writerPage = $writer->get('/admin/page/index');
    $writerBlog = $writer->get('/admin/blog/index');
    $writerMenu = $writer->get('/admin/menu/index');
    $writerFaq = $writer->get('/admin/faqs/index');
    $memberBlog = $member->get('/admin/blog/index');
    stage10Check($checks, $name . '.rbac.writer.page-denied', $deniedStatus($writerPage['status']), ['status' => $writerPage['status']]);
    stage10Check($checks, $name . '.rbac.writer.blog-allowed', $writerBlog['status'] === 200, ['status' => $writerBlog['status']]);
    stage10Check($checks, $name . '.rbac.writer.menu-denied', $deniedStatus($writerMenu['status']), ['status' => $writerMenu['status']]);
    stage10Check($checks, $name . '.rbac.writer.faqs-allowed', $writerFaq['status'] === 200, ['status' => $writerFaq['status']]);
    stage10Check($checks, $name . '.rbac.member.denied', $deniedStatus($memberBlog['status']), ['status' => $memberBlog['status']]);
    $facts['rbac'] = [
        'writerPageDenied' => $deniedStatus($writerPage['status']), 'writerBlog' => $writerBlog['status'],
        'writerMenuDenied' => $deniedStatus($writerMenu['status']), 'writerFaq' => $writerFaq['status'], 'memberDenied' => $deniedStatus($memberBlog['status']),
    ];

    // Base CSRF token from page update form.
    $pageForm = $editor->get('/admin/page/update?id=1');
    stage10Check($checks, $name . '.page.form', $pageForm['status'] === 200
        && str_contains($pageForm['body'], 'name="Page[title]"')
        && str_contains($pageForm['body'], 'name="translations[en][title]"'), ['status' => $pageForm['status']]);
    $csrf = stage05CsrfToken($pageForm);

    // ===== PAGE =====
    $pageIndex = $editor->get('/admin/page/index');
    stage10Check($checks, $name . '.page.index',
        $pageIndex['status'] === 200
        && str_contains($pageIndex['body'], 'دربارهٔ آزمایشی')
        && str_contains($pageIndex['body'], '/admin/page/create')
        && str_contains($pageIndex['body'], '/admin/page/update?id=1')
        && !str_contains($pageIndex['body'], 'Paging Page 21'),
        ['status' => $pageIndex['status']]);
    $pageIndex2 = $editor->get('/admin/page/index?page=2');
    stage10Check($checks, $name . '.page.pagination', $pageIndex2['status'] === 200 && str_contains($pageIndex2['body'], 'Paging Page 21'));
    $pageCreateForm = $editor->get('/admin/page/create');
    $pageFieldsOk = $pageCreateForm['status'] === 200;
    foreach (['Page[title]', 'Page[slug]', 'Page[status]', 'Page[featured_media_id]', 'Page[publish_at]', 'Page[unpublish_at]',
                 'Page[summary]', 'Page[content]', 'Page[seo_title]', 'Page[seo_description]', 'Page[seo_keywords]',
                 'Page[canonical_url]', 'Page[robots]', 'translations[en][title]', 'translations[en][slug]',
                 'translations[en][seo_title]', 'translations[en][seo_keywords]'] as $field) {
        $pageFieldsOk = $pageFieldsOk && str_contains($pageCreateForm['body'], 'name="' . $field . '"');
    }
    stage10Check($checks, $name . '.page.create-fields', $pageFieldsOk);
    $pagesBefore = stage10Count($adminDb, $database, 'page');
    $csrfMissing = $editor->post('/admin/page/create', ['Page' => ['title' => 'No CSRF', 'slug' => 'no-csrf', 'status' => 'draft']]);
    stage10Check($checks, $name . '.page.csrf', $csrfMissing['status'] >= 400 && $csrfMissing['status'] < 500
        && stage10Count($adminDb, $database, 'page') === $pagesBefore, ['status' => $csrfMissing['status']]);
    $invalidPage = $editor->post('/admin/page/create', [
        '_csrf' => $csrf,
        'Page' => ['title' => '', 'slug' => 'admin', 'status' => 'scheduled', 'publish_at' => '', 'robots' => 'index,follow'],
        'translations' => ['en' => ['title' => 'Invalid', 'slug' => 'admin']],
    ]);
    stage10Check($checks, $name . '.page.validation',
        $invalidPage['status'] === 200 && $validationErrors($invalidPage)
        && stage10Count($adminDb, $database, 'page') === $pagesBefore, ['status' => $invalidPage['status']]);
    $duplicatePage = $editor->post('/admin/page/create', [
        '_csrf' => $csrf,
        'Page' => ['title' => 'Duplicate', 'slug' => 'stage05-about', 'status' => 'draft', 'robots' => 'index,follow'],
    ]);
    stage10Check($checks, $name . '.page.validation.duplicate',
        $duplicatePage['status'] === 200 && stage10Count($adminDb, $database, 'page') === $pagesBefore);
    $createPage = $editor->post('/admin/page/create', [
        '_csrf' => $csrf,
        'Page' => [
            'title' => 'Created Page Stage10', 'slug' => 'stage10-created-page', 'summary' => 'Page summary',
            'content' => '<p>Page content</p>', 'status' => 'published', 'publish_at' => '', 'unpublish_at' => '',
            'featured_media_id' => '1', 'seo_title' => 'SEO title', 'seo_description' => 'SEO description',
            'seo_keywords' => 'seo,keys', 'canonical_url' => 'https://example.invalid/page', 'robots' => 'noindex,follow',
        ],
        'translations' => ['en' => [
            'title' => 'Created Page EN', 'slug' => 'stage10-created-page-en', 'summary' => 'Summary EN',
            'content' => 'Content EN', 'seo_title' => 'SEO title EN', 'seo_description' => 'SEO desc EN',
            'seo_keywords' => 'en,keys',
        ]],
    ]);
    stage10Check($checks, $name . '.page.create',
        $createPage['status'] === 302 && stage10Location($createPage) === '/admin/page/index',
        ['status' => $createPage['status'], 'location' => stage10Location($createPage)]);
    $pageCreated = stage10Row($adminDb, $database, 'page', 'slug = :s', [':s' => 'stage10-created-page']);
    stage10Check($checks, $name . '.page.create-persisted', $pageCreated !== null
        && (string) $pageCreated['title'] === 'Created Page Stage10'
        && (int) $pageCreated['featured_media_id'] === 1
        && (string) $pageCreated['robots'] === 'noindex,follow'
        && (string) $pageCreated['canonical_url'] === 'https://example.invalid/page'
        && (int) $pageCreated['created_by'] === $editorId && (int) $pageCreated['updated_by'] === $editorId);
    $pageCreatedId = (int) $pageCreated['id'];
    $pageCreatedEn = stage10Translations($adminDb, $database, 'Page', $pageCreatedId);
    stage10Check($checks, $name . '.page.create-translations', ($pageCreatedEn['slug'] ?? '') === 'stage10-created-page-en'
        && ($pageCreatedEn['seo_title'] ?? '') === 'SEO title EN');
    $pageFlash = $editor->get('/admin/page/index');
    $publicPageFa = $editor->get('/fa/stage10-created-page');
    $publicPageEn = $editor->get('/en/stage10-created-page-en');
    stage10Check($checks, $name . '.page.public-effect',
        (!$flashVisible || str_contains($pageFlash['body'], 'صفحه با موفقیت ذخیره شد.'))
        && $publicPageFa['status'] === 200 && str_contains($publicPageFa['body'], 'Created Page Stage10')
        && $publicPageEn['status'] === 200 && str_contains($publicPageEn['body'], 'Created Page EN'),
        ['flash' => (!$flashVisible || str_contains($pageFlash['body'], 'صفحه با موفقیت ذخیره شد.')), 'fa' => $publicPageFa['status'], 'en' => $publicPageEn['status']]);

    $updatePage = $editor->post('/admin/page/update?id=' . $pageCreatedId, [
        '_csrf' => $csrf,
        'Page' => [
            'title' => 'Updated Page Stage10', 'slug' => 'stage10-updated-page', 'summary' => 'Updated summary',
            'content' => '<p>Updated content</p>', 'status' => 'published', 'publish_at' => '', 'unpublish_at' => '',
            'featured_media_id' => '', 'seo_title' => '', 'seo_description' => '', 'seo_keywords' => '',
            'canonical_url' => '', 'robots' => 'index,follow',
        ],
        'translations' => ['en' => [
            'title' => 'Updated Page EN', 'slug' => 'stage10-updated-page-en', 'summary' => 'Summary EN 2',
            'content' => 'Content EN 2', 'seo_title' => '', 'seo_description' => '', 'seo_keywords' => '',
        ]],
    ]);
    stage10Check($checks, $name . '.page.update', $updatePage['status'] === 302 && stage10Location($updatePage) === '/admin/page/index');
    $pageUpdated = stage10Row($adminDb, $database, 'page', 'id = :id', [':id' => $pageCreatedId]);
    $oldPublic = $editor->get('/fa/stage10-created-page');
    $newPublic = $editor->get('/fa/stage10-updated-page');
    $newPublicEn = $editor->get('/en/stage10-updated-page-en');
    stage10Check($checks, $name . '.page.update-persisted',
        (string) $pageUpdated['title'] === 'Updated Page Stage10'
        && (string) $pageUpdated['slug'] === 'stage10-updated-page'
        && $pageUpdated['featured_media_id'] === null
        && (int) $pageUpdated['created_by'] === $editorId && (int) $pageUpdated['updated_by'] === $editorId
        && $oldPublic['status'] === 404
        && $newPublic['status'] === 200 && str_contains($newPublic['body'], 'Updated Page Stage10')
        && $newPublicEn['status'] === 200 && str_contains($newPublicEn['body'], 'Updated Page EN'),
        ['created_by' => $pageUpdated['created_by'], 'old' => $oldPublic['status'], 'new' => $newPublic['status'], 'newEn' => $newPublicEn['status']]);
    $pageDeleteGet = $editor->get('/admin/page/delete?id=' . $pageCreatedId);
    stage10Check($checks, $name . '.page.delete-get-405', $pageDeleteGet['status'] === 405, ['status' => $pageDeleteGet['status']]);
    $pageDelete = $editor->post('/admin/page/delete?id=' . $pageCreatedId, ['_csrf' => $csrf]);
    stage10Check($checks, $name . '.page.delete',
        $pageDelete['status'] === 302 && stage10Location($pageDelete) === '/admin/page/index'
        && stage10Count($adminDb, $database, 'page', 'id = :id', [':id' => $pageCreatedId]) === 0
        && stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'Page', ':id' => $pageCreatedId]) === 0
        && $editor->get('/fa/stage10-updated-page')['status'] === 404,
        ['status' => $pageDelete['status'], 'location' => stage10Location($pageDelete)]);
    $facts['page'] = [
        'create' => $createPage['status'], 'update' => $updatePage['status'], 'delete' => $pageDelete['status'],
        'row' => [
            'title' => $pageUpdated['title'], 'slug' => $pageUpdated['slug'], 'summary' => $pageUpdated['summary'],
            'content' => $pageUpdated['content'], 'status' => $pageUpdated['status'],
            'seo_title' => $pageUpdated['seo_title'], 'robots' => $pageUpdated['robots'],
            'created_by' => (int) $pageUpdated['created_by'], 'updated_by' => (int) $pageUpdated['updated_by'],
        ],
        'translations' => stage10Translations($adminDb, $database, 'Page', $pageCreatedId),
        'public' => [$oldPublic['status'], $newPublic['status'], $newPublicEn['status']],
    ];

    // ===== CATEGORY =====
    $catIndex = $editor->get('/admin/category/index');
    stage10Check($checks, $name . '.category.index',
        $catIndex['status'] === 200 && str_contains($catIndex['body'], 'name="Category[title]"')
        && str_contains($catIndex['body'], 'name="translations[en][title]"')
        && str_contains($catIndex['body'], 'Category 01')
        && !str_contains($catIndex['body'], 'Category 21'),
        ['status' => $catIndex['status']]);
    $catIndex2 = $editor->get('/admin/category/index?page=2');
    stage10Check($checks, $name . '.category.pagination', str_contains($catIndex2['body'], 'Category 21'));
    $catSearch = $editor->get('/admin/category/index?CategorySearch%5Btitle%5D=Category%2022');
    stage10Check($checks, $name . '.category.search',
        $catSearch['status'] === 200 && str_contains($catSearch['body'], 'Category 22')
        && !str_contains($catSearch['body'], 'Category 21'));
    $catsBefore = stage10Count($adminDb, $database, 'blog_category');
    $catNoCsrf = $editor->post('/admin/category/index', ['Category' => ['title' => 'No CSRF Cat']]);
    stage10Check($checks, $name . '.category.csrf', $catNoCsrf['status'] >= 400 && $catNoCsrf['status'] < 500
        && stage10Count($adminDb, $database, 'blog_category') === $catsBefore);
    $catInlineInvalid = $editor->post('/admin/category/index', ['_csrf' => $csrf, 'Category' => ['title' => '']]);
    stage10Check($checks, $name . '.category.inline-invalid-redirect',
        $catInlineInvalid['status'] === 302 && stage10Count($adminDb, $database, 'blog_category') === $catsBefore);
    $catInline = $editor->post('/admin/category/index', [
        '_csrf' => $csrf,
        'Category' => ['title' => 'Inline Category'],
        'translations' => ['en' => ['title' => 'Inline Category EN']],
    ]);
    $catCreated = stage10Row($adminDb, $database, 'blog_category', 'title = :t', [':t' => 'Inline Category']);
    stage10Check($checks, $name . '.category.inline-create',
        $catInline['status'] === 302 && stage10Location($catInline) === '/admin/category/index'
        && $catCreated !== null && (int) $catCreated['user_id'] === $editorId,
        ['status' => $catInline['status'], 'location' => stage10Location($catInline)]);
    $catCreatedId = (int) $catCreated['id'];
    stage10Check($checks, $name . '.category.inline-translation',
        (stage10Translations($adminDb, $database, 'Category', $catCreatedId)['title'] ?? '') === 'Inline Category EN');
    $catUpdateInvalid = $editor->post('/admin/category/update?id=' . $catCreatedId, [
        '_csrf' => $csrf, 'Category' => ['title' => ''],
    ]);
    stage10Check($checks, $name . '.category.update-invalid',
        $catUpdateInvalid['status'] === 200 && $validationErrors($catUpdateInvalid)
        && (string) stage10Row($adminDb, $database, 'blog_category', 'id = :id', [':id' => $catCreatedId])['title'] === 'Inline Category');
    $catUpdate = $editor->post('/admin/category/update?id=' . $catCreatedId, [
        '_csrf' => $csrf,
        'Category' => ['title' => 'Updated Category'],
        'translations' => ['en' => ['title' => 'Updated Category EN']],
    ]);
    $catUpdated = stage10Row($adminDb, $database, 'blog_category', 'id = :id', [':id' => $catCreatedId]);
    $catPublic = $editor->get('/fa/blog');
    stage10Check($checks, $name . '.category.update',
        $catUpdate['status'] === 302 && stage10Location($catUpdate) === '/admin/category/index'
        && (string) $catUpdated['title'] === 'Updated Category'
        && (stage10Translations($adminDb, $database, 'Category', $catCreatedId)['title'] ?? '') === 'Updated Category EN'
        && $catPublic['status'] === 200 && str_contains($catPublic['body'], 'Updated Category'),
        ['status' => $catUpdate['status'], 'public' => $catPublic['status']]);
    // Relationship: category delete cascades posts and post_tag; category translations are removed.
    $tempCatId = stage10Insert($adminDb, $database, 'blog_category', [
        'user_id' => 1, 'title' => 'Temp Cascade Category', 'created_at' => gmdate('Y-m-d H:i:s'),
    ]);
    $tempPostId = stage10Insert($adminDb, $database, 'blog_post', [
        'user_id' => 1, 'category_id' => $tempCatId, 'title' => 'Temp Cascade Post',
        'description' => '', 'content' => '', 'keywords' => '', 'created_at' => gmdate('Y-m-d H:i:s'),
    ]);
    stage10Insert($adminDb, $database, 'blog_post_tag', ['post_id' => $tempPostId, 'tag_id' => 1]);
    $catDelete = $editor->post('/admin/category/delete?id=' . $catCreatedId, ['_csrf' => $csrf]);
    $catCascadeDelete = $editor->post('/admin/category/delete?id=' . $tempCatId, ['_csrf' => $csrf]);
    stage10Check($checks, $name . '.category.delete',
        $catDelete['status'] === 302 && stage10Location($catDelete) === '/admin/category/index'
        && stage10Count($adminDb, $database, 'blog_category', 'id = :id', [':id' => $catCreatedId]) === 0
        && stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'Category', ':id' => $catCreatedId]) === 0
        && $catCascadeDelete['status'] === 302
        && stage10Count($adminDb, $database, 'blog_category', 'id = :id', [':id' => $tempCatId]) === 0
        && stage10Count($adminDb, $database, 'blog_post', 'id = :id', [':id' => $tempPostId]) === 0
        && stage10Count($adminDb, $database, 'blog_post_tag', 'post_id = :id', [':id' => $tempPostId]) === 0,
        ['status' => $catDelete['status'], 'cascade' => $catCascadeDelete['status'],
            'location' => stage10Location($catDelete),
            'cat' => stage10Count($adminDb, $database, 'blog_category', 'id = :id', [':id' => $catCreatedId]),
            'trans' => stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'Category', ':id' => $catCreatedId]),
            'tempcat' => stage10Count($adminDb, $database, 'blog_category', 'id = :id', [':id' => $tempCatId]),
            'temppost' => stage10Count($adminDb, $database, 'blog_post', 'id = :id', [':id' => $tempPostId]),
            'temptag' => stage10Count($adminDb, $database, 'blog_post_tag', 'post_id = :id', [':id' => $tempPostId])]);
    $facts['category'] = [
        'index' => $catIndex['status'], 'update' => $catUpdate['status'], 'delete' => $catDelete['status'],
        'row' => ['title' => $catUpdated['title'], 'user_id' => (int) $catUpdated['user_id']],
        'translations' => stage10Translations($adminDb, $database, 'Category', $catCreatedId),
        'public' => str_contains($catPublic['body'], 'Updated Category'),
        'cascade' => [
            stage10Count($adminDb, $database, 'blog_post', 'id = :id', [':id' => $tempPostId]),
            stage10Count($adminDb, $database, 'blog_post_tag', 'post_id = :id', [':id' => $tempPostId]),
        ],
    ];

    // ===== BLOG =====
    $blogIndex = $editor->get('/admin/blog/index');
    // The Yii2 admin blog index reuses the public listing (tag chips and category filter, no visible title form);
    // the Yii3 admin index also exposes the equivalent BlogSearch GET filters as a form.
    $blogIndexOk = $blogIndex['status'] === 200
        && str_contains($blogIndex['body'], 'Post One')
        && str_contains($blogIndex['body'], '/admin/blog/create')
        && !str_contains($blogIndex['body'], 'Seed Post 21')
        && ($name !== 'yii3' || (str_contains($blogIndex['body'], 'name="BlogSearch[title]"')
            && str_contains($blogIndex['body'], 'name="BlogSearch[tag]"')));
    stage10Check($checks, $name . '.blog.index', $blogIndexOk, ['status' => $blogIndex['status']]);
    $blogIndex2 = $editor->get('/admin/blog/index?page=2');
    stage10Check($checks, $name . '.blog.pagination', str_contains($blogIndex2['body'], 'Seed Post 21'));
    $blogSearchTitle = $editor->get('/admin/blog/index?BlogSearch%5Btitle%5D=Post%20One');
    $blogSearchTag = $editor->get('/admin/blog/index?BlogSearch%5Btag%5D=news');
    $blogCategory = $editor->get('/admin/blog/category?id=2');
    stage10Check($checks, $name . '.blog.search',
        $blogSearchTitle['status'] === 200 && str_contains($blogSearchTitle['body'], 'Post One')
        && !str_contains($blogSearchTitle['body'], 'Post Two')
        && $blogSearchTag['status'] === 200 && str_contains($blogSearchTag['body'], 'Post One')
        && !str_contains($blogSearchTag['body'], 'Post Two'),
        ['title' => $blogSearchTitle['status'], 'tag' => $blogSearchTag['status']]);
    stage10Check($checks, $name . '.blog.category-filter',
        $blogCategory['status'] === 200 && str_contains($blogCategory['body'], 'Post Two')
        && !str_contains($blogCategory['body'], 'Post One'));
    $blogView = $editor->get('/admin/blog/view?id=1');
    stage10Check($checks, $name . '.blog.view',
        $blogView['status'] === 200 && str_contains($blogView['body'], 'Post One')
        && str_contains($blogView['body'], 'Seed content 1')
        && $editor->get('/admin/blog/view?id=999999')['status'] === 404);
    $blogCreateForm = $editor->get('/admin/blog/create');
    $blogFieldsOk = $blogCreateForm['status'] === 200;
    foreach (['Blog[title]', 'Blog[category_id]', 'Blog[description]', 'Blog[content]', 'Blog[keywords]', 'Blog[hashtags]',
                 'translations[en][title]', 'translations[en][description]', 'translations[en][content]', 'translations[en][keywords]'] as $field) {
        $blogFieldsOk = $blogFieldsOk && str_contains($blogCreateForm['body'], 'name="' . $field . '"');
    }
    stage10Check($checks, $name . '.blog.create-fields', $blogFieldsOk);
    $postsBefore = stage10Count($adminDb, $database, 'blog_post');
    $tagsBefore = stage10Count($adminDb, $database, 'blog_tag');
    $blogNoCsrf = $editor->post('/admin/blog/create', ['Blog' => ['title' => 'No CSRF Post', 'category_id' => '1']]);
    stage10Check($checks, $name . '.blog.csrf', $blogNoCsrf['status'] >= 400 && $blogNoCsrf['status'] < 500
        && stage10Count($adminDb, $database, 'blog_post') === $postsBefore);
    $blogInvalid = $editor->post('/admin/blog/create', [
        '_csrf' => $csrf, 'Blog' => ['title' => '', 'category_id' => ''],
    ]);
    // Yii2 actionCreate returns an empty 200 page when a POST fails validation (its load/save branch has no else render);
    // Yii3 renders the form with errors. Both must leave the database unchanged.
    stage10Check($checks, $name . '.blog.validation',
        $blogInvalid['status'] === 200
        && ($name === 'yii2' || $validationErrors($blogInvalid))
        && stage10Count($adminDb, $database, 'blog_post') === $postsBefore
        && stage10Count($adminDb, $database, 'blog_tag') === $tagsBefore);
    $blogCreate = $editor->post('/admin/blog/create', [
        '_csrf' => $csrf,
        'Blog' => [
            'title' => 'Created Post Stage10', 'category_id' => '1', 'description' => 'Post description',
            'content' => '<p>Post content</p>', 'keywords' => 'post,kw', 'hashtags' => '#alpha, beta، #alpha',
        ],
        'translations' => ['en' => [
            'title' => 'Created Post EN', 'description' => 'Post desc EN', 'content' => 'Post content EN',
            'keywords' => 'kw en',
        ]],
    ]);
    $blogCreated = stage10Row($adminDb, $database, 'blog_post', 'title = :t', [':t' => 'Created Post Stage10']);
    $blogCreatedId = $blogCreated === null ? 0 : (int) $blogCreated['id'];
    stage10Check($checks, $name . '.blog.create',
        $blogCreate['status'] === 302 && stage10Location($blogCreate) === '/admin/blog/view?id=' . $blogCreatedId
        && $blogCreated !== null && (int) $blogCreated['user_id'] === $editorId,
        ['status' => $blogCreate['status'], 'location' => stage10Location($blogCreate), 'id' => $blogCreatedId]);
    $createdTags = $adminDb->query(
        "SELECT bt.slug FROM `$database`.`blog_tag` bt INNER JOIN `$database`.`blog_post_tag` bpt ON bpt.tag_id = bt.id
         WHERE bpt.post_id = $blogCreatedId ORDER BY bt.slug ASC",
    )->fetchAll(PDO::FETCH_COLUMN);
    stage10Check($checks, $name . '.blog.tags',
        $createdTags === ['alpha', 'beta']
        && (stage10Translations($adminDb, $database, 'Blog', $blogCreatedId)['title'] ?? '') === 'Created Post EN',
        ['tags' => $createdTags]);
    $blogPublicFa = $editor->get('/fa/blog/' . $blogCreatedId);
    $blogPublicEn = $editor->get('/en/blog/' . $blogCreatedId);
    $blogPublicTag = $editor->get('/fa/blog?BlogSearch%5Btag%5D=alpha');
    stage10Check($checks, $name . '.blog.public-effect',
        $blogPublicFa['status'] === 200 && str_contains($blogPublicFa['body'], 'Created Post Stage10')
        && $blogPublicEn['status'] === 200 && str_contains($blogPublicEn['body'], 'Created Post EN')
        && $blogPublicTag['status'] === 200 && str_contains($blogPublicTag['body'], 'Created Post Stage10'),
        ['fa' => $blogPublicFa['status'], 'en' => $blogPublicEn['status'], 'tag' => $blogPublicTag['status']]);
    $blogUpdate = $editor->post('/admin/blog/update?id=' . $blogCreatedId, [
        '_csrf' => $csrf,
        'Blog' => [
            'title' => 'Updated Post Stage10', 'category_id' => '1', 'description' => 'Updated description',
            'content' => '<p>Updated content</p>', 'keywords' => 'updated', 'hashtags' => 'gamma',
        ],
        'translations' => ['en' => [
            'title' => 'Updated Post EN', 'description' => 'Updated desc EN', 'content' => 'Updated content EN',
            'keywords' => 'updated en',
        ]],
    ]);
    $blogUpdated = stage10Row($adminDb, $database, 'blog_post', 'id = :id', [':id' => $blogCreatedId]);
    $updatedTags = $adminDb->query(
        "SELECT bt.slug FROM `$database`.`blog_tag` bt INNER JOIN `$database`.`blog_post_tag` bpt ON bpt.tag_id = bt.id
         WHERE bpt.post_id = $blogCreatedId ORDER BY bt.slug ASC",
    )->fetchAll(PDO::FETCH_COLUMN);
    $blogAlphaStillExists = stage10Count($adminDb, $database, 'blog_tag', 'slug = :s', [':s' => 'alpha']);
    $blogUpdatedPublic = $editor->get('/en/blog/' . $blogCreatedId);
    stage10Check($checks, $name . '.blog.update',
        $blogUpdate['status'] === 302 && stage10Location($blogUpdate) === '/admin/blog/view?id=' . $blogCreatedId
        && (string) $blogUpdated['title'] === 'Updated Post Stage10'
        && (int) $blogUpdated['user_id'] === $editorId
        && $updatedTags === ['gamma'] && $blogAlphaStillExists === 1
        && (stage10Translations($adminDb, $database, 'Blog', $blogCreatedId)['title'] ?? '') === 'Updated Post EN'
        && $blogUpdatedPublic['status'] === 200 && str_contains($blogUpdatedPublic['body'], 'Updated Post EN'),
        ['status' => $blogUpdate['status'], 'tags' => $updatedTags]);
    $blogDeleteGet = $editor->get('/admin/blog/delete?id=' . $blogCreatedId);
    $blogDelete = $editor->post('/admin/blog/delete?id=' . $blogCreatedId, ['_csrf' => $csrf]);
    stage10Check($checks, $name . '.blog.delete',
        $blogDeleteGet['status'] === 405
        && $blogDelete['status'] === 302 && stage10Location($blogDelete) === '/admin/blog/index'
        && stage10Count($adminDb, $database, 'blog_post', 'id = :id', [':id' => $blogCreatedId]) === 0
        && stage10Count($adminDb, $database, 'blog_post_tag', 'post_id = :id', [':id' => $blogCreatedId]) === 0
        && stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'Blog', ':id' => $blogCreatedId]) === 0
        && $editor->get('/fa/blog/' . $blogCreatedId)['status'] === 404,
        ['status' => $blogDelete['status'], 'get' => $blogDeleteGet['status']]);
    $facts['blog'] = [
        'index' => $blogIndex['status'], 'create' => $blogCreate['status'], 'update' => $blogUpdate['status'], 'delete' => $blogDelete['status'],
        'row' => [
            'title' => $blogUpdated['title'], 'category_id' => (int) $blogUpdated['category_id'],
            'description' => $blogUpdated['description'], 'content' => $blogUpdated['content'],
            'keywords' => $blogUpdated['keywords'], 'user_id' => (int) $blogUpdated['user_id'],
        ],
        'tags' => $updatedTags,
        'translations' => stage10Translations($adminDb, $database, 'Blog', $blogCreatedId),
        'public' => [$blogPublicFa['status'], $blogPublicEn['status'], (int) str_contains($blogPublicTag['body'], 'Created Post Stage10')],
    ];

    // ===== FAQ =====
    $faqIndex = $editor->get('/admin/faqs/index');
    stage10Check($checks, $name . '.faq.index',
        $faqIndex['status'] === 200
        && strpos($faqIndex['body'], 'FAQ One') !== false
        && strpos($faqIndex['body'], 'FAQ Two') !== false
        && strpos($faqIndex['body'], 'FAQ One') < strpos($faqIndex['body'], 'FAQ Two')
        && str_contains($faqIndex['body'], '/admin/faqs/create')
        && str_contains($faqIndex['body'], 'data-faq-sorter'),
        ['status' => $faqIndex['status']]);
    $faqForm = $editor->get('/admin/faqs/create');
    $faqFieldsOk = $faqForm['status'] === 200;
    foreach (['Faqs[question]', 'Faqs[answer]', 'Faqs[sort_order]', 'Faqs[status]',
                 'translations[en][question]', 'translations[en][answer]'] as $field) {
        $faqFieldsOk = $faqFieldsOk && str_contains($faqForm['body'], 'name="' . $field . '"');
    }
    stage10Check($checks, $name . '.faq.create-fields', $faqFieldsOk);
    $faqsBefore = stage10Count($adminDb, $database, 'faq');
    $faqNoCsrf = $editor->post('/admin/faqs/create', ['Faqs' => ['question' => 'No CSRF FAQ', 'answer' => 'Answer']]);
    stage10Check($checks, $name . '.faq.csrf', $faqNoCsrf['status'] >= 400 && $faqNoCsrf['status'] < 500
        && stage10Count($adminDb, $database, 'faq') === $faqsBefore);
    $faqInvalid = $editor->post('/admin/faqs/create', ['_csrf' => $csrf, 'Faqs' => ['question' => '', 'answer' => '']]);
    stage10Check($checks, $name . '.faq.validation',
        $faqInvalid['status'] === 200 && $validationErrors($faqInvalid)
        && stage10Count($adminDb, $database, 'faq') === $faqsBefore);
    $faqCreate = $editor->post('/admin/faqs/create', [
        '_csrf' => $csrf,
        'Faqs' => ['question' => 'Created FAQ', 'answer' => '<p>Created answer</p>', 'sort_order' => '30', 'status' => '1'],
        'translations' => ['en' => ['question' => 'Created FAQ EN', 'answer' => 'Created answer EN']],
    ]);
    $faqCreated = stage10Row($adminDb, $database, 'faq', 'question = :q', [':q' => 'Created FAQ']);
    $faqCreatedId = $faqCreated === null ? 0 : (int) $faqCreated['id'];
    $faqFlash = $editor->get('/admin/faqs/index');
    $faqPublicFa = $editor->get('/fa/faqs');
    $faqPublicEn = $editor->get('/en/faqs');
    stage10Check($checks, $name . '.faq.create',
        $faqCreate['status'] === 302 && stage10Location($faqCreate) === '/admin/faqs/index'
        && $faqCreated !== null && (int) $faqCreated['user_id'] === $editorId
        && (int) $faqCreated['sort_order'] === 30 && (int) $faqCreated['status'] === 1
        && (!$flashVisible || str_contains($faqFlash['body'], 'پرسش متداول ذخیره شد.'))
        && $faqPublicFa['status'] === 200 && str_contains($faqPublicFa['body'], 'Created FAQ')
        && $faqPublicEn['status'] === 200 && str_contains($faqPublicEn['body'], 'Created FAQ EN'),
        ['status' => $faqCreate['status'], 'flash' => (!$flashVisible || str_contains($faqFlash['body'], 'پرسش متداول ذخیره شد.'))]);
    $faqUpdate = $editor->post('/admin/faqs/update?id=' . $faqCreatedId, [
        '_csrf' => $csrf,
        'Faqs' => ['question' => 'Updated FAQ', 'answer' => '<p>Updated answer</p>', 'sort_order' => '5', 'status' => '1'],
        'translations' => ['en' => ['question' => 'Updated FAQ EN', 'answer' => 'Updated answer EN']],
    ]);
    $faqUpdated = stage10Row($adminDb, $database, 'faq', 'id = :id', [':id' => $faqCreatedId]);
    $faqUpdatedPublic = $editor->get('/en/faqs');
    stage10Check($checks, $name . '.faq.update',
        $faqUpdate['status'] === 302 && (string) $faqUpdated['question'] === 'Updated FAQ'
        && (int) $faqUpdated['sort_order'] === 5
        && (stage10Translations($adminDb, $database, 'Faqs', $faqCreatedId)['question'] ?? '') === 'Updated FAQ EN'
        && str_contains($faqUpdatedPublic['body'], 'Updated FAQ EN'),
        ['status' => $faqUpdate['status']]);
    $faqReorder = $editor->post('/admin/faqs/reorder', ['_csrf' => $csrf, 'ids' => json_encode([2, 1])]);
    $faqReorderJson = json_decode($faqReorder['body'], true);
    $faqReorderInvalid = $editor->post('/admin/faqs/reorder', ['_csrf' => $csrf, 'ids' => 'not-json']);
    stage10Check($checks, $name . '.faq.reorder',
        $faqReorder['status'] === 200 && $faqReorderJson === ['success' => true]
        && (int) stage10Row($adminDb, $database, 'faq', 'id = 2')['sort_order'] === 10
        && (int) stage10Row($adminDb, $database, 'faq', 'id = 1')['sort_order'] === 20
        && $faqReorderInvalid['status'] === 400,
        ['status' => $faqReorder['status'], 'invalid' => $faqReorderInvalid['status']]);
    $faqDelete = $editor->post('/admin/faqs/delete?id=' . $faqCreatedId, ['_csrf' => $csrf]);
    stage10Check($checks, $name . '.faq.delete',
        $faqDelete['status'] === 302 && stage10Location($faqDelete) === '/admin/faqs/index'
        && stage10Count($adminDb, $database, 'faq', 'id = :id', [':id' => $faqCreatedId]) === 0
        && stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'Faqs', ':id' => $faqCreatedId]) === 0
        && !str_contains($editor->get('/fa/faqs')['body'], 'Updated FAQ'),
        ['status' => $faqDelete['status']]);
    $facts['faq'] = [
        'create' => $faqCreate['status'], 'update' => $faqUpdate['status'], 'delete' => $faqDelete['status'],
        'row' => [
            'question' => $faqUpdated['question'], 'answer' => $faqUpdated['answer'],
            'sort_order' => (int) $faqUpdated['sort_order'], 'status' => (int) $faqUpdated['status'],
            'user_id' => (int) $faqUpdated['user_id'],
        ],
        'translations' => stage10Translations($adminDb, $database, 'Faqs', $faqCreatedId),
        'reorder' => [
            (int) stage10Row($adminDb, $database, 'faq', 'id = 1')['sort_order'],
            (int) stage10Row($adminDb, $database, 'faq', 'id = 2')['sort_order'],
        ],
        'public' => [str_contains($faqPublicFa['body'], 'Created FAQ'), str_contains($faqPublicEn['body'], 'Created FAQ EN')],
    ];

    // ===== SAMPLE =====
    $sampleIndex = $editor->get('/admin/sample/index');
    stage10Check($checks, $name . '.sample.index',
        $sampleIndex['status'] === 200 && str_contains($sampleIndex['body'], 'Sample One')
        && str_contains($sampleIndex['body'], '/admin/sample/create'));
    $sampleForm = $editor->get('/admin/sample/create');
    $sampleFieldsOk = $sampleForm['status'] === 200 && str_contains($sampleForm['body'], 'enctype="multipart/form-data"');
    foreach (['Sample[image]', 'Sample[title]', 'Sample[content]', 'Sample[link_url]', 'Sample[link_label]',
                 'translations[en][title]', 'translations[en][content]', 'translations[en][link_label]'] as $field) {
        $sampleFieldsOk = $sampleFieldsOk && str_contains($sampleForm['body'], 'name="' . $field . '"');
    }
    stage10Check($checks, $name . '.sample.create-fields', $sampleFieldsOk);
    $badPng = $runtime . '/stage10-fake.png';
    file_put_contents($badPng, 'not an image');
    $validPng1 = $runtime . '/stage10-valid1.png';
    $validPng2 = $runtime . '/stage10-valid2.png';
    file_put_contents($validPng1, $pngBytes . 'ONE');
    file_put_contents($validPng2, $pngBytes . 'TWO');
    $samplesBefore = stage10Count($adminDb, $database, 'portfolio_item');
    $filesBefore = stage10Files($uploadDir);
    $sampleNoCsrf = $editor->multipart('/admin/sample/create', [
        'Sample[title]' => 'No CSRF Sample',
    ], ['Sample[image]' => ['path' => $validPng1, 'mime' => 'image/png', 'name' => 'sample.png']]);
    stage10Check($checks, $name . '.sample.csrf',
        $sampleNoCsrf['status'] >= 400 && $sampleNoCsrf['status'] < 500
        && stage10Count($adminDb, $database, 'portfolio_item') === $samplesBefore
        && stage10Files($uploadDir) === $filesBefore,
        ['status' => $sampleNoCsrf['status']]);
    $sampleBadImage = $editor->multipart('/admin/sample/create', [
        '_csrf' => $csrf, 'Sample[title]' => 'Bad Image Sample',
    ], ['Sample[image]' => ['path' => $badPng, 'mime' => 'image/png', 'name' => 'fake.png']]);
    $sampleBadExt = $editor->multipart('/admin/sample/create', [
        '_csrf' => $csrf, 'Sample[title]' => 'Bad Ext Sample',
    ], ['Sample[image]' => ['path' => $validPng1, 'mime' => 'image/png', 'name' => 'evil.php']]);
    stage10Check($checks, $name . '.sample.upload-rejected',
        $sampleBadImage['status'] === 400 && $sampleBadExt['status'] === 400
        && stage10Count($adminDb, $database, 'portfolio_item') === $samplesBefore
        && stage10Files($uploadDir) === $filesBefore,
        ['fake' => $sampleBadImage['status'], 'ext' => $sampleBadExt['status']]);
    $sampleCreate = $editor->multipart('/admin/sample/create', [
        '_csrf' => $csrf,
        'Sample[title]' => 'Created Sample Stage10',
        'Sample[content]' => '<p>Sample body</p>',
        'Sample[link_url]' => 'https://example.invalid/sample',
        'Sample[link_label]' => 'See sample',
        'translations[en][title]' => 'Created Sample EN',
        'translations[en][content]' => 'Sample body EN',
        'translations[en][link_label]' => 'See sample EN',
    ], ['Sample[image]' => ['path' => $validPng1, 'mime' => 'image/png', 'name' => 'sample.png']]);
    $sampleCreated = stage10Row($adminDb, $database, 'portfolio_item', 'title = :t', [':t' => 'Created Sample Stage10']);
    $sampleCreatedId = $sampleCreated === null ? 0 : (int) $sampleCreated['id'];
    $sampleFlash = $editor->get('/admin/sample/index');
    $sampleImagePath1 = $sampleCreated === null ? '' : $webroot . '/' . $sampleCreated['image'];
    $samplePublicFa = $editor->get('/fa/sample');
    $samplePublicEn = $editor->get('/en/sample');
    stage10Check($checks, $name . '.sample.create',
        $sampleCreate['status'] === 302 && stage10Location($sampleCreate) === '/admin/sample/index'
        && $sampleCreated !== null && (int) $sampleCreated['user_id'] === $editorId
        && preg_match('#^upload/image/[A-Za-z0-9_-]{32}\.png$#', (string) $sampleCreated['image']) === 1
        && stage10IsFile($sampleImagePath1) && file_get_contents($sampleImagePath1) === file_get_contents($validPng1)
        && (!$flashVisible || str_contains($sampleFlash['body'], 'نمونه‌کار با موفقیت ایجاد شد.'))
        && $samplePublicFa['status'] === 200 && str_contains($samplePublicFa['body'], 'Created Sample Stage10')
        && $samplePublicEn['status'] === 200 && str_contains($samplePublicEn['body'], 'Created Sample EN'),
        ['status' => $sampleCreate['status'], 'image' => $sampleCreated['image'] ?? '', 'flash' => (!$flashVisible || str_contains($sampleFlash['body'], 'نمونه‌کار با موفقیت ایجاد شد.'))]);
    $sampleUpdateKeep = $editor->post('/admin/sample/update?id=' . $sampleCreatedId, [
        '_csrf' => $csrf,
        'Sample' => ['title' => 'Updated Sample Stage10', 'content' => 'Updated body', 'link_url' => '', 'link_label' => ''],
        'translations' => ['en' => ['title' => 'Updated Sample EN', 'content' => 'Updated body EN', 'link_label' => '']],
    ]);
    $sampleAfterKeep = stage10Row($adminDb, $database, 'portfolio_item', 'id = :id', [':id' => $sampleCreatedId]);
    stage10Check($checks, $name . '.sample.update-keep-image',
        $sampleUpdateKeep['status'] === 302 && stage10Location($sampleUpdateKeep) === '/admin/sample/index'
        && (string) $sampleAfterKeep['title'] === 'Updated Sample Stage10'
        && (string) $sampleAfterKeep['image'] === (string) $sampleCreated['image']
        && stage10IsFile($sampleImagePath1)
        && (stage10Translations($adminDb, $database, 'Sample', $sampleCreatedId)['title'] ?? '') === 'Updated Sample EN',
        ['status' => $sampleUpdateKeep['status']]);
    $sampleUpdateReplace = $editor->multipart('/admin/sample/update?id=' . $sampleCreatedId, [
        '_csrf' => $csrf,
        'Sample[title]' => 'Replaced Sample Stage10',
        'Sample[content]' => 'Replaced body',
        'Sample[link_url]' => 'https://example.invalid/replaced',
        'Sample[link_label]' => 'Replaced link',
        'translations[en][title]' => 'Replaced Sample EN',
        'translations[en][content]' => 'Replaced body EN',
        'translations[en][link_label]' => 'Replaced link EN',
    ], ['Sample[image]' => ['path' => $validPng2, 'mime' => 'image/png', 'name' => 'sample2.png']]);
    $sampleAfterReplace = stage10Row($adminDb, $database, 'portfolio_item', 'id = :id', [':id' => $sampleCreatedId]);
    $sampleImagePath2 = $webroot . '/' . $sampleAfterReplace['image'];
    stage10Check($checks, $name . '.sample.update-replace-image',
        $sampleUpdateReplace['status'] === 302
        && (string) $sampleAfterReplace['image'] !== (string) $sampleCreated['image']
        && !stage10IsFile($sampleImagePath1) && stage10IsFile($sampleImagePath2)
        && file_get_contents($sampleImagePath2) === file_get_contents($validPng2)
        && str_contains($editor->get('/en/sample')['body'], 'Replaced Sample EN'),
        ['status' => $sampleUpdateReplace['status']]);
    $sampleDelete = $editor->post('/admin/sample/delete?id=' . $sampleCreatedId, ['_csrf' => $csrf]);
    stage10Check($checks, $name . '.sample.delete',
        $sampleDelete['status'] === 302 && stage10Location($sampleDelete) === '/admin/sample/index'
        && stage10Count($adminDb, $database, 'portfolio_item', 'id = :id', [':id' => $sampleCreatedId]) === 0
        && stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'Sample', ':id' => $sampleCreatedId]) === 0
        && !stage10IsFile($sampleImagePath2),
        ['status' => $sampleDelete['status']]);
    $facts['sample'] = [
        'create' => $sampleCreate['status'], 'update' => $sampleUpdateKeep['status'],
        'replace' => $sampleUpdateReplace['status'], 'delete' => $sampleDelete['status'],
        'row' => [
            'title' => $sampleAfterReplace['title'], 'content' => $sampleAfterReplace['content'],
            'link_url' => $sampleAfterReplace['link_url'], 'link_label' => $sampleAfterReplace['link_label'],
            'image' => stage10NormalizeImage($sampleAfterReplace['image']), 'user_id' => (int) $sampleAfterReplace['user_id'],
        ],
        'imageReplaced' => !stage10IsFile($sampleImagePath1),
        'translations' => stage10Translations($adminDb, $database, 'Sample', $sampleCreatedId),
        'public' => [str_contains($samplePublicFa['body'], 'Created Sample Stage10'), str_contains($samplePublicEn['body'], 'Created Sample EN')],
    ];

    // ===== MENU =====
    $menuIndex = $editor->get('/admin/menu/index');
    stage10Check($checks, $name . '.menu.index',
        $menuIndex['status'] === 200
        && strpos($menuIndex['body'], 'About Footer') !== false
        && strpos($menuIndex['body'], 'Home Main') !== false
        && strpos($menuIndex['body'], 'About Footer') < strpos($menuIndex['body'], 'Home Main')
        && str_contains($menuIndex['body'], '/admin/menu/create'),
        ['status' => $menuIndex['status']]);
    $menuForm = $editor->get('/admin/menu/create');
    $menuFieldsOk = $menuForm['status'] === 200;
    foreach (['MenuItem[label]', 'MenuItem[url]', 'MenuItem[parent_id]', 'MenuItem[location]', 'MenuItem[target]',
                 'MenuItem[sort_order]', 'MenuItem[status]', 'translations[en][label]'] as $field) {
        $menuFieldsOk = $menuFieldsOk && str_contains($menuForm['body'], 'name="' . $field . '"');
    }
    stage10Check($checks, $name . '.menu.create-fields', $menuFieldsOk);
    $menusBefore = stage10Count($adminDb, $database, 'menu_item');
    $menuNoCsrf = $editor->post('/admin/menu/create', ['MenuItem' => ['label' => 'No CSRF Menu', 'url' => '/x']]);
    stage10Check($checks, $name . '.menu.csrf', $menuNoCsrf['status'] >= 400 && $menuNoCsrf['status'] < 500
        && stage10Count($adminDb, $database, 'menu_item') === $menusBefore);
    $menuInvalid = $editor->post('/admin/menu/create', [
        '_csrf' => $csrf,
        'MenuItem' => ['label' => '', 'url' => 'javascript:alert(1)', 'location' => 'bad', 'target' => '_self'],
    ]);
    $menuOwnParent = $editor->post('/admin/menu/update?id=1', [
        '_csrf' => $csrf,
        'MenuItem' => ['label' => 'Home Main', 'url' => '/', 'parent_id' => '1', 'location' => 'main', 'target' => '_self'],
    ]);
    stage10Check($checks, $name . '.menu.validation',
        $menuInvalid['status'] === 200 && $validationErrors($menuInvalid)
        && $validationErrors($menuOwnParent)
        && stage10Count($adminDb, $database, 'menu_item') === $menusBefore
        && stage10Row($adminDb, $database, 'menu_item', 'id = 1')['parent_id'] === null,
        ['invalid' => $menuInvalid['status'], 'own' => $menuOwnParent['status']]);
    $menuCreate = $editor->post('/admin/menu/create', [
        '_csrf' => $csrf,
        'MenuItem' => [
            // Under the existing main root (id 1). Yii2's baseline rejects an empty parent_id on create
            // because '' == null triggers its own-parent check, so root creation is asserted in Yii3 separately.
            'label' => 'Blog Link', 'url' => '/blog', 'parent_id' => '1', 'location' => 'main',
            'target' => '_blank', 'sort_order' => '15', 'status' => '1',
        ],
        'translations' => ['en' => ['label' => 'Blog Link EN']],
    ]);
    $menuCreated = stage10Row($adminDb, $database, 'menu_item', 'label = :l', [':l' => 'Blog Link']);
    $menuCreatedId = $menuCreated === null ? 0 : (int) $menuCreated['id'];
    $menuFlash = $editor->get('/admin/menu/index');
    $menuPublicFa = $editor->get('/fa/blog');
    $menuPublicEn = $editor->get('/en/blog');
    stage10Check($checks, $name . '.menu.create',
        $menuCreate['status'] === 302 && stage10Location($menuCreate) === '/admin/menu/index'
        && $menuCreated !== null && (int) $menuCreated['created_by'] === $editorId
        && (string) $menuCreated['location'] === 'main' && (string) $menuCreated['target'] === '_blank'
        && (!$flashVisible || str_contains($menuFlash['body'], 'آیتم منو با موفقیت ذخیره شد.'))
        && $menuPublicFa['status'] === 200 && str_contains($menuPublicFa['body'], 'Blog Link')
        && str_contains($menuPublicFa['body'], '/fa/blog')
        && $menuPublicEn['status'] === 200 && str_contains($menuPublicEn['body'], 'Blog Link EN')
        && str_contains($menuPublicEn['body'], '/en/blog'),
        ['status' => $menuCreate['status'], 'flash' => (!$flashVisible || str_contains($menuFlash['body'], 'آیتم منو با موفقیت ذخیره شد.'))]);
    $menuChildCreate = $editor->post('/admin/menu/create', [
        '_csrf' => $csrf,
        'MenuItem' => [
            'label' => 'Child Menu', 'url' => '/child-menu', 'parent_id' => '1', 'location' => 'main',
            'target' => '_self', 'sort_order' => '30', 'status' => '1',
        ],
        'translations' => ['en' => ['label' => 'Child Menu EN']],
    ]);
    $menuChild = stage10Row($adminDb, $database, 'menu_item', 'label = :l', [':l' => 'Child Menu']);
    $menuChildId = $menuChild === null ? 0 : (int) $menuChild['id'];
    $menuHome = $editor->get('/fa');
    stage10Check($checks, $name . '.menu.child',
        $menuChildCreate['status'] === 302 && $menuChild !== null && (int) $menuChild['parent_id'] === 1
        && $menuHome['status'] === 200 && str_contains($menuHome['body'], 'Child Menu')
        && str_contains($menuHome['body'], '/fa/child-menu'),
        ['status' => $menuChildCreate['status'], 'parent' => $menuChild['parent_id'] ?? null]);
    $menuUpdate = $editor->post('/admin/menu/update?id=' . $menuCreatedId, [
        '_csrf' => $csrf,
        'MenuItem' => [
            'label' => 'Updated Menu Link', 'url' => '/about', 'parent_id' => '', 'location' => 'footer',
            'target' => '_self', 'sort_order' => '25', 'status' => '1',
        ],
        'translations' => ['en' => ['label' => 'Updated Menu EN']],
    ]);
    if ($name === 'yii3') {
        $menuRootCreate = $editor->post('/admin/menu/create', [
            '_csrf' => $csrf,
            'MenuItem' => [
                'label' => 'Root Menu Link', 'url' => '/root-menu', 'parent_id' => '', 'location' => 'footer',
                'target' => '_self', 'sort_order' => '40', 'status' => '1',
            ],
            'translations' => ['en' => ['label' => 'Root Menu EN']],
        ]);
        $menuRoot = stage10Row($adminDb, $database, 'menu_item', 'label = :l', [':l' => 'Root Menu Link']);
        $menuRootId = $menuRoot === null ? 0 : (int) $menuRoot['id'];
        $menuRootDelete = $editor->post('/admin/menu/delete?id=' . $menuRootId, ['_csrf' => $csrf]);
        stage10Check($checks, $name . '.menu.root-create',
            $menuRootCreate['status'] === 302 && stage10Location($menuRootCreate) === '/admin/menu/index'
            && $menuRoot !== null && $menuRoot['parent_id'] === null && (int) $menuRoot['created_by'] === $editorId
            && $menuRootDelete['status'] === 302 && stage10Count($adminDb, $database, 'menu_item', 'id = :id', [':id' => $menuRootId]) === 0,
            ['status' => $menuRootCreate['status'], 'parent' => $menuRoot['parent_id'] ?? null]);
    }
    $menuUpdated = stage10Row($adminDb, $database, 'menu_item', 'id = :id', [':id' => $menuCreatedId]);
    $menuUpdatedPublic = $editor->get('/fa/blog');
    stage10Check($checks, $name . '.menu.update',
        $menuUpdate['status'] === 302
        && (string) $menuUpdated['label'] === 'Updated Menu Link'
        && (string) $menuUpdated['url'] === '/about'
        && (string) $menuUpdated['target'] === '_self'
        && (stage10Translations($adminDb, $database, 'MenuItem', $menuCreatedId)['label'] ?? '') === 'Updated Menu EN'
        && str_contains($menuUpdatedPublic['body'], 'Updated Menu Link')
        && str_contains($menuUpdatedPublic['body'], '/fa/about'),
        ['status' => $menuUpdate['status']]);
    $menuDisable = $editor->post('/admin/menu/update?id=' . $menuCreatedId, [
        '_csrf' => $csrf,
        'MenuItem' => [
            'label' => 'Hidden Menu Link', 'url' => '/hidden-menu', 'parent_id' => '', 'location' => 'footer',
            'target' => '_self', 'sort_order' => '25', 'status' => '0',
        ],
        'translations' => ['en' => ['label' => 'Hidden Menu EN']],
    ]);
    $menuDisabledPublic = $editor->get('/fa/blog');
    stage10Check($checks, $name . '.menu.disabled-hidden',
        $menuDisable['status'] === 302 && !str_contains($menuDisabledPublic['body'], 'Hidden Menu Link'),
        ['status' => $menuDisable['status']]);
    $menuDelete = $editor->post('/admin/menu/delete?id=' . $menuCreatedId, ['_csrf' => $csrf]);
    $menuDeleteFlash = $editor->get('/admin/menu/index');
    stage10Check($checks, $name . '.menu.delete',
        $menuDelete['status'] === 302 && stage10Location($menuDelete) === '/admin/menu/index'
        && stage10Count($adminDb, $database, 'menu_item', 'id = :id', [':id' => $menuCreatedId]) === 0
        && stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'MenuItem', ':id' => $menuCreatedId]) === 0
        && (!$flashVisible || str_contains($menuDeleteFlash['body'], 'آیتم منو با موفقیت حذف شد.')),
        ['status' => $menuDelete['status'], 'flash' => (!$flashVisible || str_contains($menuDeleteFlash['body'], 'آیتم منو با موفقیت حذف شد.'))]);
    $facts['menu'] = [
        'create' => $menuCreate['status'], 'child' => $menuChildCreate['status'],
        'update' => $menuUpdate['status'], 'delete' => $menuDelete['status'],
        'row' => [
            'label' => $menuUpdated['label'], 'url' => $menuUpdated['url'], 'location' => $menuUpdated['location'],
            'target' => $menuUpdated['target'], 'sort_order' => (int) $menuUpdated['sort_order'],
            'status' => (int) $menuUpdated['status'], 'parent_id' => $menuUpdated['parent_id'],
            'created_by' => (int) $menuUpdated['created_by'],
        ],
        'translations' => stage10Translations($adminDb, $database, 'MenuItem', $menuCreatedId),
        'public' => [
            str_contains($menuPublicFa['body'], 'Blog Link'), str_contains($menuPublicEn['body'], 'Blog Link EN'),
            str_contains($menuHome['body'], 'Child Menu'), !str_contains($menuDisabledPublic['body'], 'Hidden Menu Link'),
        ],
    ];

    // ===== CAROUSEL =====
    $carouselIndex = $editor->get('/admin/carousel/index');
    stage10Check($checks, $name . '.carousel.index',
        $carouselIndex['status'] === 200 && str_contains($carouselIndex['body'], 'Seed Slide')
        && str_contains($carouselIndex['body'], 'Second Slide')
        && strpos($carouselIndex['body'], 'Seed Slide') < strpos($carouselIndex['body'], 'Second Slide')
        && str_contains($carouselIndex['body'], 'data-carousel-sorter')
        && str_contains($carouselIndex['body'], '/admin/carousel/create'),
        ['status' => $carouselIndex['status']]);
    $carouselForm = $editor->get('/admin/carousel/create');
    $carouselFieldsOk = $carouselForm['status'] === 200 && str_contains($carouselForm['body'], 'enctype="multipart/form-data"');
    foreach (['Carousel[image]', 'Carousel[title]', 'Carousel[text]', 'Carousel[link]', 'Carousel[eyebrow]',
                 'Carousel[primary_button_label]', 'Carousel[secondary_link]', 'Carousel[secondary_button_label]',
                 'Carousel[show_content]', 'Carousel[status]', 'translations[en][title]', 'translations[en][text]',
                 'translations[en][eyebrow]', 'translations[en][primary_button_label]', 'translations[en][secondary_button_label]'] as $field) {
        $carouselFieldsOk = $carouselFieldsOk && str_contains($carouselForm['body'], 'name="' . $field . '"');
    }
    stage10Check($checks, $name . '.carousel.create-fields', $carouselFieldsOk);
    $carouselsBefore = stage10Count($adminDb, $database, 'carousel');
    $filesBefore = stage10Files($uploadDir);
    $carouselNoImage = $editor->post('/admin/carousel/create', [
        '_csrf' => $csrf, 'Carousel' => ['title' => 'No Image Slide', 'status' => '1'],
    ]);
    stage10Check($checks, $name . '.carousel.image-required',
        $carouselNoImage['status'] === 200 && $validationErrors($carouselNoImage)
        && stage10Count($adminDb, $database, 'carousel') === $carouselsBefore,
        ['status' => $carouselNoImage['status']]);
    $carouselNoCsrf = $editor->multipart('/admin/carousel/create', [
        'Carousel[title]' => 'No CSRF Slide',
    ], ['Carousel[image]' => ['path' => $validPng1, 'mime' => 'image/png', 'name' => 'slide.png']]);
    stage10Check($checks, $name . '.carousel.csrf',
        $carouselNoCsrf['status'] >= 400 && $carouselNoCsrf['status'] < 500
        && stage10Count($adminDb, $database, 'carousel') === $carouselsBefore
        && stage10Files($uploadDir) === $filesBefore);
    $carouselInvalid = $editor->multipart('/admin/carousel/create', [
        '_csrf' => $csrf,
        'Carousel[title]' => 'Invalid Link Slide',
        'Carousel[link]' => 'javascript:alert(1)',
        'Carousel[status]' => '1',
    ], ['Carousel[image]' => ['path' => $validPng1, 'mime' => 'image/png', 'name' => 'slide.png']]);
    $carouselInvalidFiles = stage10Files($uploadDir);
    stage10Check($checks, $name . '.carousel.validation',
        $carouselInvalid['status'] === 200 && $validationErrors($carouselInvalid)
        && stage10Count($adminDb, $database, 'carousel') === $carouselsBefore
        && count($carouselInvalidFiles) === count($filesBefore) + 1,
        ['status' => $carouselInvalid['status'], 'files' => count($carouselInvalidFiles) - count($filesBefore)]);
    $carouselCreate = $editor->multipart('/admin/carousel/create', [
        '_csrf' => $csrf,
        'Carousel[title]' => 'Created Slide',
        'Carousel[text]' => '<p>Slide text</p>',
        'Carousel[link]' => '/created',
        'Carousel[eyebrow]' => 'Eyebrow',
        'Carousel[primary_button_label]' => 'Primary',
        'Carousel[secondary_link]' => 'https://example.invalid/secondary',
        'Carousel[secondary_button_label]' => 'Secondary',
        'Carousel[show_content]' => '1',
        'Carousel[status]' => '1',
        'translations[en][title]' => 'Created Slide EN',
        'translations[en][text]' => 'Slide text EN',
        'translations[en][eyebrow]' => 'Eyebrow EN',
        'translations[en][primary_button_label]' => 'Primary EN',
        'translations[en][secondary_button_label]' => 'Secondary EN',
    ], ['Carousel[image]' => ['path' => $validPng1, 'mime' => 'image/png', 'name' => 'slide.png']]);
    $carouselCreated = stage10Row($adminDb, $database, 'carousel', 'title = :t', [':t' => 'Created Slide']);
    $carouselCreatedId = $carouselCreated === null ? 0 : (int) $carouselCreated['id'];
    $carouselFlash = $editor->get('/admin/carousel/index');
    $carouselImagePath1 = $carouselCreated === null ? '' : $webroot . '/' . $carouselCreated['image'];
    $carouselPublicFa = $editor->get('/fa');
    $carouselPublicEn = $editor->get('/en');
    stage10Check($checks, $name . '.carousel.create',
        $carouselCreate['status'] === 302 && stage10Location($carouselCreate) === '/admin/carousel/index'
        && $carouselCreated !== null && (int) $carouselCreated['user_id'] === $editorId
        && (int) $carouselCreated['sort_order'] === 30 && (int) $carouselCreated['show_content'] === 1
        && preg_match('#^upload/image/[A-Za-z0-9_-]{32}\.png$#', (string) $carouselCreated['image']) === 1
        && stage10IsFile($carouselImagePath1)
        && (int) stage10Row($adminDb, $database, 'carousel', 'id = 1')['show_content'] === 0
        && (!$flashVisible || str_contains($carouselFlash['body'], 'اسلایدشو ایجاد شد'))
        && $carouselPublicFa['status'] === 200 && str_contains($carouselPublicFa['body'], 'Created Slide')
        && str_contains($carouselPublicFa['body'], 'href="/created"')
        && $carouselPublicEn['status'] === 200 && str_contains($carouselPublicEn['body'], 'Created Slide EN'),
        ['status' => $carouselCreate['status'], 'location' => stage10Location($carouselCreate),
            'sort' => $carouselCreated['sort_order'] ?? null, 'show' => $carouselCreated['show_content'] ?? null,
            'user' => (int) ($carouselCreated['user_id'] ?? 0), 'editor' => $editorId,
            'image' => $carouselCreated['image'] ?? '', 'imageExists' => stage10IsFile($carouselImagePath1),
            'seedShow' => (int) stage10Row($adminDb, $database, 'carousel', 'id = 1')['show_content'],
            'fa' => $carouselPublicFa['status'], 'faHas' => str_contains($carouselPublicFa['body'], 'Created Slide'),
            'faLink' => str_contains($carouselPublicFa['body'], 'href="/created"'),
            'en' => $carouselPublicEn['status'], 'enHas' => str_contains($carouselPublicEn['body'], 'Created Slide EN')]);
    $carouselUpdate = $editor->post('/admin/carousel/update?id=' . $carouselCreatedId, [
        '_csrf' => $csrf,
        'Carousel' => [
            'title' => 'Updated Slide', 'text' => '<p>Updated slide text</p>', 'link' => '/updated',
            'eyebrow' => 'Eyebrow 2', 'primary_button_label' => 'Primary 2',
            'secondary_link' => '', 'secondary_button_label' => '', 'show_content' => '0', 'status' => '1',
        ],
        'translations' => ['en' => [
            'title' => 'Updated Slide EN', 'text' => 'Updated slide text EN', 'eyebrow' => 'Eyebrow EN 2',
            'primary_button_label' => 'Primary EN 2', 'secondary_button_label' => '',
        ]],
    ]);
    $carouselUpdated = stage10Row($adminDb, $database, 'carousel', 'id = :id', [':id' => $carouselCreatedId]);
    $carouselUpdateFlash = $editor->get('/admin/carousel/index');
    stage10Check($checks, $name . '.carousel.update',
        $carouselUpdate['status'] === 302 && stage10Location($carouselUpdate) === '/admin/carousel/index'
        && (string) $carouselUpdated['title'] === 'Updated Slide'
        && (string) $carouselUpdated['image'] === (string) $carouselCreated['image']
        && (int) $carouselUpdated['show_content'] === 0
        && stage10IsFile($carouselImagePath1)
        && (!$flashVisible || str_contains($carouselUpdateFlash['body'], 'اسلاید با موفقیت ویرایش شد.'))
        && (stage10Translations($adminDb, $database, 'Carousel', $carouselCreatedId)['title'] ?? '') === 'Updated Slide EN',
        ['status' => $carouselUpdate['status'], 'flash' => (!$flashVisible || str_contains($carouselUpdateFlash['body'], 'اسلاید با موفقیت ویرایش شد.'))]);
    $carouselReplace = $editor->multipart('/admin/carousel/update?id=' . $carouselCreatedId, [
        '_csrf' => $csrf,
        'Carousel[title]' => 'Replaced Slide',
        'Carousel[text]' => '',
        'Carousel[link]' => '',
        'Carousel[eyebrow]' => '',
        'Carousel[primary_button_label]' => '',
        'Carousel[secondary_link]' => '',
        'Carousel[secondary_button_label]' => '',
        'Carousel[show_content]' => '0',
        'Carousel[status]' => '1',
        'translations[en][title]' => 'Replaced Slide EN',
    ], ['Carousel[image]' => ['path' => $validPng2, 'mime' => 'image/png', 'name' => 'slide2.png']]);
    $carouselReplaced = stage10Row($adminDb, $database, 'carousel', 'id = :id', [':id' => $carouselCreatedId]);
    $carouselImagePath2 = $webroot . '/' . $carouselReplaced['image'];
    stage10Check($checks, $name . '.carousel.replace-image',
        $carouselReplace['status'] === 302
        && (string) $carouselReplaced['image'] !== (string) $carouselCreated['image']
        && !stage10IsFile($carouselImagePath1) && stage10IsFile($carouselImagePath2)
        && (stage10Translations($adminDb, $database, 'Carousel', $carouselCreatedId)['title'] ?? '') === 'Replaced Slide EN',
        ['status' => $carouselReplace['status']]);
    $carouselReorder = $editor->post('/admin/carousel/reorder', ['_csrf' => $csrf, 'ids' => json_encode([$carouselCreatedId, 1, 2])]);
    $carouselReorderJson = json_decode($carouselReorder['body'], true);
    $carouselReorderInvalid = $editor->post('/admin/carousel/reorder', ['_csrf' => $csrf, 'ids' => json_encode([1, 2])]);
    stage10Check($checks, $name . '.carousel.reorder',
        $carouselReorder['status'] === 200 && $carouselReorderJson === ['success' => true]
        && (int) stage10Row($adminDb, $database, 'carousel', 'id = :id', [':id' => $carouselCreatedId])['sort_order'] === 10
        && (int) stage10Row($adminDb, $database, 'carousel', 'id = 1')['sort_order'] === 20
        && (int) stage10Row($adminDb, $database, 'carousel', 'id = 2')['sort_order'] === 30
        && $carouselReorderInvalid['status'] === 400,
        ['status' => $carouselReorder['status'], 'invalid' => $carouselReorderInvalid['status']]);
    $carouselDelete = $editor->post('/admin/carousel/delete?id=' . $carouselCreatedId, ['_csrf' => $csrf]);
    stage10Check($checks, $name . '.carousel.delete',
        $carouselDelete['status'] === 302 && stage10Location($carouselDelete) === '/admin/carousel/index'
        && stage10Count($adminDb, $database, 'carousel', 'id = :id', [':id' => $carouselCreatedId]) === 0
        && stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'Carousel', ':id' => $carouselCreatedId]) === 0
        && !stage10IsFile($carouselImagePath2)
        && !str_contains($editor->get('/fa')['body'], 'Replaced Slide'),
        ['status' => $carouselDelete['status'], 'location' => stage10Location($carouselDelete),
            'row' => stage10Count($adminDb, $database, 'carousel', 'id = :id', [':id' => $carouselCreatedId]),
            'trans' => stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'Carousel', ':id' => $carouselCreatedId]),
            'imageFile' => stage10IsFile($carouselImagePath2),
            'publicHas' => str_contains($editor->get('/fa')['body'], 'Replaced Slide')]);
    $facts['carousel'] = [
        'create' => $carouselCreate['status'], 'update' => $carouselUpdate['status'],
        'replace' => $carouselReplace['status'], 'reorder' => $carouselReorder['status'], 'delete' => $carouselDelete['status'],
        'row' => [
            'title' => $carouselReplaced['title'], 'text' => $carouselReplaced['text'], 'link' => $carouselReplaced['link'],
            'show_content' => (int) $carouselReplaced['show_content'], 'status' => (int) $carouselReplaced['status'],
            'user_id' => (int) $carouselReplaced['user_id'], 'image' => stage10NormalizeImage($carouselReplaced['image']),
        ],
        'seedShowContent' => (int) stage10Row($adminDb, $database, 'carousel', 'id = 1')['show_content'],
        'translations' => stage10Translations($adminDb, $database, 'Carousel', $carouselCreatedId),
        'public' => [
            str_contains($carouselPublicFa['body'], 'Created Slide'), str_contains($carouselPublicEn['body'], 'Created Slide EN'),
            stage10IsFile($carouselImagePath1) === false,
        ],
    ];

    // ===== HOME SECTION =====
    $sectionIndex = $editor->get('/admin/home-section/index');
    stage10Check($checks, $name . '.home-section.index',
        $sectionIndex['status'] === 200
        && str_contains($sectionIndex['body'], 'Seed Section One')
        && str_contains($sectionIndex['body'], 'Seed Section Two')
        && strpos($sectionIndex['body'], 'Seed Section One') < strpos($sectionIndex['body'], 'Seed Section Two')
        && str_contains($sectionIndex['body'], 'data-home-section-sorter')
        && str_contains($sectionIndex['body'], '/admin/home-section/create'),
        ['status' => $sectionIndex['status']]);
    $sectionForm = $editor->get('/admin/home-section/create');
    $sectionFieldsOk = $sectionForm['status'] === 200;
    foreach (['HomeSection[type]', 'HomeSection[title]', 'HomeSection[subtitle]', 'HomeSection[content]',
                 'HomeSection[sort_order]', 'HomeSection[status]', 'translations[en][title]',
                 'translations[en][subtitle]', 'translations[en][content]'] as $field) {
        $sectionFieldsOk = $sectionFieldsOk && str_contains($sectionForm['body'], 'name="' . $field . '"');
    }
    stage10Check($checks, $name . '.home-section.create-fields', $sectionFieldsOk);
    $sectionsBefore = stage10Count($adminDb, $database, 'home_section');
    $sectionNoCsrf = $editor->post('/admin/home-section/create', ['HomeSection' => ['type' => 'content', 'title' => 'No CSRF Section']]);
    stage10Check($checks, $name . '.home-section.csrf', $sectionNoCsrf['status'] >= 400 && $sectionNoCsrf['status'] < 500
        && stage10Count($adminDb, $database, 'home_section') === $sectionsBefore);
    $sectionInvalid = $editor->post('/admin/home-section/create', [
        '_csrf' => $csrf, 'HomeSection' => ['type' => 'bogus', 'title' => ''],
    ]);
    stage10Check($checks, $name . '.home-section.validation',
        $sectionInvalid['status'] === 200 && $validationErrors($sectionInvalid)
        && stage10Count($adminDb, $database, 'home_section') === $sectionsBefore);
    $sectionCreate = $editor->post('/admin/home-section/create', [
        '_csrf' => $csrf,
        'HomeSection' => [
            'type' => 'features', 'title' => 'Created Section', 'subtitle' => 'Section subtitle',
            'content' => '<p>Section content</p>', 'sort_order' => '30', 'status' => '1',
        ],
        'translations' => ['en' => [
            'title' => 'Created Section EN', 'subtitle' => 'Section subtitle EN', 'content' => 'Section content EN',
        ]],
    ]);
    $sectionCreated = stage10Row($adminDb, $database, 'home_section', 'title = :t', [':t' => 'Created Section']);
    $sectionCreatedId = $sectionCreated === null ? 0 : (int) $sectionCreated['id'];
    $sectionFlash = $editor->get('/admin/home-section/index');
    $sectionPublicFa = $editor->get('/fa');
    $sectionPublicEn = $editor->get('/en');
    stage10Check($checks, $name . '.home-section.create',
        $sectionCreate['status'] === 302 && stage10Location($sectionCreate) === '/admin/home-section/index'
        && $sectionCreated !== null && (int) $sectionCreated['created_by'] === $editorId
        && (int) $sectionCreated['updated_by'] === $editorId
        && (int) $sectionCreated['created_at'] > 0 && (int) $sectionCreated['updated_at'] > 0
        && (!$flashVisible || str_contains($sectionFlash['body'], 'بخش صفحه اصلی ذخیره شد.'))
        && $sectionPublicFa['status'] === 200 && str_contains($sectionPublicFa['body'], 'Created Section')
        && $sectionPublicEn['status'] === 200 && str_contains($sectionPublicEn['body'], 'Created Section EN'),
        ['status' => $sectionCreate['status'], 'flash' => (!$flashVisible || str_contains($sectionFlash['body'], 'بخش صفحه اصلی ذخیره شد.'))]);
    $sectionUpdate = $editor->post('/admin/home-section/update?id=' . $sectionCreatedId, [
        '_csrf' => $csrf,
        'HomeSection' => [
            'type' => 'portfolio', 'title' => 'Updated Section', 'subtitle' => '',
            'content' => '', 'sort_order' => '15', 'status' => '1',
        ],
        'translations' => ['en' => ['title' => 'Updated Section EN', 'subtitle' => '', 'content' => '']],
    ]);
    $sectionUpdated = stage10Row($adminDb, $database, 'home_section', 'id = :id', [':id' => $sectionCreatedId]);
    $sectionUpdatedPublic = $editor->get('/fa');
    $sectionUpdatedPublicEn = $editor->get('/en');
    stage10Check($checks, $name . '.home-section.update',
        $sectionUpdate['status'] === 302
        && (string) $sectionUpdated['type'] === 'portfolio'
        && (string) $sectionUpdated['title'] === 'Updated Section'
        && (int) $sectionUpdated['sort_order'] === 15
        && (stage10Translations($adminDb, $database, 'HomeSection', $sectionCreatedId)) === ['title' => 'Updated Section EN']
        && str_contains($sectionUpdatedPublic['body'], 'Updated Section')
        && !str_contains($sectionUpdatedPublic['body'], 'Created Section')
        && str_contains($sectionUpdatedPublicEn['body'], 'Updated Section EN'),
        ['status' => $sectionUpdate['status']]);
    $sectionOrganize = $editor->post('/admin/home-section/organize', [
        '_csrf' => $csrf,
        'items' => json_encode([
            ['id' => $sectionCreatedId, 'enabled' => 1],
            ['id' => 1, 'enabled' => 0],
            ['id' => 2, 'enabled' => 1],
        ]),
    ]);
    $sectionOrganizeJson = json_decode($sectionOrganize['body'], true);
    $sectionOrganizeInvalid = $editor->post('/admin/home-section/organize', [
        '_csrf' => $csrf, 'items' => json_encode([['id' => 1, 'enabled' => 1]]),
    ]);
    $sectionOrganizedPublic = $editor->get('/fa');
    stage10Check($checks, $name . '.home-section.organize',
        $sectionOrganize['status'] === 200 && $sectionOrganizeJson === ['success' => true]
        && (int) stage10Row($adminDb, $database, 'home_section', 'id = :id', [':id' => $sectionCreatedId])['sort_order'] === 10
        && (int) stage10Row($adminDb, $database, 'home_section', 'id = 1')['sort_order'] === 20
        && (int) stage10Row($adminDb, $database, 'home_section', 'id = 1')['status'] === 0
        && (int) stage10Row($adminDb, $database, 'home_section', 'id = 2')['sort_order'] === 30
        && $sectionOrganizeInvalid['status'] === 400
        && str_contains($sectionOrganizedPublic['body'], 'Updated Section')
        && str_contains($sectionOrganizedPublic['body'], 'Seed Section Two')
        && !str_contains($sectionOrganizedPublic['body'], 'Seed Section One'),
        ['status' => $sectionOrganize['status'], 'invalid' => $sectionOrganizeInvalid['status']]);
    $sectionDelete = $editor->post('/admin/home-section/delete?id=' . $sectionCreatedId, ['_csrf' => $csrf]);
    $sectionDeleteFlash = $editor->get('/admin/home-section/index');
    stage10Check($checks, $name . '.home-section.delete',
        $sectionDelete['status'] === 302 && stage10Location($sectionDelete) === '/admin/home-section/index'
        && stage10Count($adminDb, $database, 'home_section', 'id = :id', [':id' => $sectionCreatedId]) === 0
        && stage10Count($adminDb, $database, 'content_translation', 'entity_type = :t AND entity_id = :id', [':t' => 'HomeSection', ':id' => $sectionCreatedId]) === 0
        && (!$flashVisible || str_contains($sectionDeleteFlash['body'], 'بخش حذف شد.')),
        ['status' => $sectionDelete['status'], 'flash' => (!$flashVisible || str_contains($sectionDeleteFlash['body'], 'بخش حذف شد.'))]);
    $facts['home-section'] = [
        'create' => $sectionCreate['status'], 'update' => $sectionUpdate['status'],
        'organize' => $sectionOrganize['status'], 'delete' => $sectionDelete['status'],
        'row' => [
            'type' => $sectionUpdated['type'], 'title' => $sectionUpdated['title'],
            'subtitle' => $sectionUpdated['subtitle'], 'content' => $sectionUpdated['content'],
            'sort_order' => (int) $sectionUpdated['sort_order'], 'status' => (int) $sectionUpdated['status'],
            'created_by' => (int) $sectionUpdated['created_by'], 'updated_by' => (int) $sectionUpdated['updated_by'],
        ],
        'translations' => stage10Translations($adminDb, $database, 'HomeSection', $sectionCreatedId),
        'public' => [
            str_contains($sectionPublicFa['body'], 'Created Section'),
            str_contains($sectionPublicEn['body'], 'Created Section EN'),
            str_contains($sectionOrganizedPublic['body'], 'Updated Section'),
            !str_contains($sectionOrganizedPublic['body'], 'Seed Section One'),
        ],
    ];

    // ===== DASHBOARD =====
    $dashboard = $editor->get('/admin/dashboard/index');
    $latestPostTitle = (string) stage10Row($adminDb, $database, 'blog_post', '1=1', [], 'created_at DESC, id DESC')['title'];
    $dashboardOk = $dashboard['status'] === 200
        && str_contains($dashboard['body'], 'data-layout=')
        && str_contains($dashboard['body'], 'data-widget="metrics"')
        && str_contains($dashboard['body'], 'data-widget="recent_activity"')
        && ($name === 'yii3'
            ? str_contains($dashboard['body'], 'data-metric="posts"')
            : str_contains($dashboard['body'], 'metric-card'))
        && !str_contains($dashboard['body'], 'data-widget="analytics"')
        && str_contains($dashboard['body'], 'data-quick-action="create_post"')
        && str_contains($dashboard['body'], 'data-quick-action="pages"')
        && !str_contains($dashboard['body'], 'data-quick-action="settings"');
    stage10Check($checks, $name . '.dashboard.index', $dashboardOk, ['status' => $dashboard['status']]);
    $layoutBefore = stage10Count($adminDb, $database, 'dashboard_preference');
    $layoutNoCsrf = $editor->post('/admin/dashboard/layout', ['layout' => json_encode(['order' => ['metrics']])]);
    stage10Check($checks, $name . '.dashboard.csrf', $layoutNoCsrf['status'] >= 400 && $layoutNoCsrf['status'] < 500
        && stage10Count($adminDb, $database, 'dashboard_preference') === $layoutBefore);
    $layoutInvalid = $editor->post('/admin/dashboard/layout', ['_csrf' => $csrf, 'layout' => 'not-json']);
    stage10Check($checks, $name . '.dashboard.layout-invalid',
        $layoutInvalid['status'] === 400 && stage10Count($adminDb, $database, 'dashboard_preference') === $layoutBefore);
    $layoutPayload = [
        'order' => ['system_status', 'bogus', 'metrics'],
        'hidden' => ['analytics'],
        'collapsed' => ['metrics'],
        'quick_links' => ['faqs', 'menus', 'bogus'],
    ];
    $layoutSave = $editor->post('/admin/dashboard/layout', ['_csrf' => $csrf, 'layout' => json_encode($layoutPayload)]);
    $layoutResponse = json_decode($layoutSave['body'], true);
    $expectedLayout = [
        'order' => ['system_status', 'metrics', 'analytics', 'quick_actions', 'recent_activity'],
        'hidden' => ['analytics'],
        'collapsed' => ['metrics'],
        'quick_links' => ['faqs', 'menus'],
    ];
    $layoutRow = stage10Row($adminDb, $database, 'dashboard_preference', 'user_id = :id', [':id' => $editorId]);
    stage10Check($checks, $name . '.dashboard.layout',
        $layoutSave['status'] === 200 && $layoutResponse === ['success' => true, 'layout' => $expectedLayout]
        && $layoutRow !== null && json_decode((string) $layoutRow['layout_json'], true) === $expectedLayout,
        ['status' => $layoutSave['status'], 'response' => $layoutResponse, 'row' => $layoutRow]);
    $dashboardAfter = $editor->get('/admin/dashboard/index');
    $layoutMatches = false;
    if (preg_match('/data-layout=[\'"]([^\'"]*)[\'"]/', $dashboardAfter['body'], $match) === 1) {
        $layoutMatches = json_decode(html_entity_decode($match[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), true) === $expectedLayout;
    }
    $posSystem = strpos($dashboardAfter['body'], 'data-widget="system_status"');
    $posMetrics = strpos($dashboardAfter['body'], 'data-widget="metrics"');
    $posQuick = strpos($dashboardAfter['body'], 'data-widget="quick_actions"');
    // Yii2 renders widgets in fixed DOM order and applies order/hidden client-side from data-layout; Yii3 applies them server-side.
    $orderOk = $name === 'yii3'
        ? $posSystem !== false && $posMetrics !== false && $posQuick !== false && $posSystem < $posMetrics && $posMetrics < $posQuick
        : $posSystem !== false && $posMetrics !== false && $posQuick !== false
            && str_contains($dashboardAfter['body'], 'data-widget="recent_activity"');
    stage10Check($checks, $name . '.dashboard.layout-reflected',
        $layoutMatches && $orderOk
        && !str_contains($dashboardAfter['body'], 'data-widget="analytics"')
        && preg_match('/data-quick-action="faqs"(?![^>]* hidden)[^>]*>/', $dashboardAfter['body']) === 1
        && preg_match('/data-quick-action="create_post"[^>]* hidden/', $dashboardAfter['body']) === 1,
        ['layout' => $layoutMatches, 'order' => $orderOk]);
    $layoutAllHidden = $editor->post('/admin/dashboard/layout', [
        '_csrf' => $csrf,
        'layout' => json_encode(['order' => [], 'hidden' => ['metrics', 'analytics', 'quick_actions', 'recent_activity', 'system_status']]),
    ]);
    $layoutAllHiddenJson = json_decode($layoutAllHidden['body'], true);
    stage10Check($checks, $name . '.dashboard.hidden-all-fallback',
        $layoutAllHidden['status'] === 200 && ($layoutAllHiddenJson['layout']['hidden'] ?? null) === []
        && ($layoutAllHiddenJson['layout']['order'] ?? null) === ['metrics', 'analytics', 'quick_actions', 'recent_activity', 'system_status']);
    $facts['dashboard'] = [
        'index' => $dashboard['status'], 'layoutSave' => $layoutSave['status'], 'layoutInvalid' => $layoutInvalid['status'],
        'layout' => $expectedLayout,
        'stored' => json_decode((string) $layoutRow['layout_json'], true),
        'latestPost' => str_contains($dashboard['body'], $latestPostTitle),
    ];

    // ===== AUDIT =====
    $auditRows = $adminDb->query(
        "SELECT route, action, method, details FROM `$database`.`admin_audit` WHERE user_id = $editorId ORDER BY id ASC",
    )->fetchAll(PDO::FETCH_ASSOC);
    $routes = array_column($auditRows, 'route');
    $auditOk = in_array('admin/page/update', $routes, true)
        && in_array('admin/page/create', $routes, true)
        && in_array('admin/blog/create', $routes, true)
        && in_array('admin/dashboard/layout', $routes, true);
    stage10Check($checks, $name . '.audit.routes', $auditOk, ['routes' => array_values(array_unique($routes))]);
    $updateAudit = null;
    foreach ($auditRows as $row) {
        if ($row['route'] === 'admin/page/update' && $row['method'] === 'GET') {
            $updateAudit = $row;
            break;
        }
    }
    stage10Check($checks, $name . '.audit.details',
        $updateAudit !== null && $updateAudit['action'] === 'update'
        && json_decode((string) $updateAudit['details'], true) === ['query' => ['id' => '1']],
        ['audit' => $updateAudit]);
    $facts['audit'] = [
        'hasPageUpdate' => in_array('admin/page/update', $routes, true),
        'hasBlogCreate' => in_array('admin/blog/create', $routes, true),
        'details' => $updateAudit === null ? null : json_decode((string) $updateAudit['details'], true),
    ];

    return ['checks' => $checks, 'facts' => $facts];
}

$adminDb = null;
$databaseNames = [];
$applicationUsers = [];
$runtimePaths = [];
$servers = [];
$failed = false;

try {
    $adminDb = stage05ValidateTarget();
    $seedPassword = 'Stage10-' . bin2hex(random_bytes(8));
    $token = bin2hex(random_bytes(6));
    $sourceDatabase = 'stage05_admin_seed_' . $token;
    $yii2Database = 'stage05_admin_yii2_' . $token;
    $yii3Database = 'stage05_admin_yii3_' . $token;
    $databaseNames = [$sourceDatabase, $yii2Database, $yii3Database];
    $yii2User = 'stage05_admin_y2_' . $token;
    $yii3User = 'stage05_admin_y3_' . $token;
    $yii2Password = bin2hex(random_bytes(24));
    $yii3Password = bin2hex(random_bytes(24));
    $applicationUsers = [$yii2User, $yii3User];
    $yii2Runtime = stage05CreateRuntime('stage05-yii2-admin-', $token);
    $yii3Runtime = stage05CreateRuntime('stage05-yii3-admin-', $token);
    $runtimePaths = [$yii2Runtime, $yii3Runtime];
    $repositoryRoot = dirname(__DIR__, 3);
    $yii2Webroot = $yii2Runtime . '/webroot';
    $yii3Webroot = $yii3Runtime . '/webroot';
    foreach ([$yii2Webroot, $yii3Webroot] as $webroot) {
        if (!is_dir($webroot . '/upload/image')) {
            mkdir($webroot . '/upload/image', 0700, true);
        }
    }
    $realUploadBefore = stage10Files($repositoryRoot . '/frontend/web/upload/image');
    $realStorageBefore = stage10Files($repositoryRoot . '/storage/resumes');

    stage05PortAvailable(STAGE05_YII2_PORT);
    stage05PortAvailable(STAGE05_YII3_PORT);
    stage05CreateSchema($adminDb, $sourceDatabase);
    stage10ExtraSchema($adminDb, $sourceDatabase);
    $writerId = stage10Seed($adminDb, $sourceDatabase, $seedPassword);
    stage05CloneDatabase($adminDb, $sourceDatabase, $yii2Database);
    stage05CloneDatabase($adminDb, $sourceDatabase, $yii3Database);
    stage10AddForeignKeys($adminDb, $yii2Database);
    stage10AddForeignKeys($adminDb, $yii3Database);
    stage05CreateAppUser($adminDb, $yii2User, $yii2Password, $yii2Database);
    stage05CreateAppUser($adminDb, $yii3User, $yii3Password, $yii3Database);

    $yii2Base = 'http://127.0.0.1:' . STAGE05_YII2_PORT;
    $yii3Base = 'http://127.0.0.1:' . STAGE05_YII3_PORT;
    [$yii2Process] = stage05StartServer(
        [
            PHP_BINARY, '-d', 'date.timezone=UTC', '-d', 'upload_max_filesize=16M', '-d', 'post_max_size=20M',
            '-S', '127.0.0.1:' . STAGE05_YII2_PORT,
            '-t', $repositoryRoot . '/frontend/web', __DIR__ . '/yii2-router.php',
        ],
        [
            'STAGE05_YII2_DB_DSN' => "mysql:host=127.0.0.1;port=13362;dbname={$yii2Database};charset=utf8mb4",
            'STAGE05_YII2_DB_USER' => $yii2User,
            'STAGE05_YII2_DB_PASSWORD' => $yii2Password,
            'STAGE05_YII2_RUNTIME_PATH' => $yii2Runtime,
            'STAGE05_YII2_DEBUG' => '0',
            'STAGE08_PUBLIC' => '1',
            'STAGE10_WEBROOT' => $yii2Webroot,
            'STAGE07_COOKIE_KEY' => bin2hex(random_bytes(32)),
        ],
        $yii2Runtime . '/yii2-server.log',
    );
    $servers[] = $yii2Process;
    [$yii3Process] = stage05StartServer(
        [
            PHP_BINARY, '-d', 'date.timezone=UTC', '-d', 'upload_max_filesize=16M', '-d', 'post_max_size=20M',
            '-S', '127.0.0.1:' . STAGE05_YII3_PORT,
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
            'STAGE07_RESUME_PATH' => $yii3Runtime . '/resumes',
            'STAGE08_PUBLIC_UPLOAD_PATH' => $yii3Webroot . '/upload',
            'STAGE10_WEBROOT' => $yii3Webroot,
            'APP_LANGUAGE' => 'fa',
            'APP_ENV' => 'test',
        ],
        $yii3Runtime . '/yii3-server.log',
    );
    $servers[] = $yii3Process;

    stage05WaitForPage($yii2Base, '/fa', 60);
    stage05WaitForPage($yii3Base, '/fa', 60);

    $yii2Result = stage10RunTarget(
        'yii2', $yii2Base, $yii2Runtime . '/cookies-admin',
        $adminDb, $yii2Database, $seedPassword, $yii2Runtime, $yii2Webroot, $repositoryRoot,
    );
    $yii3Result = stage10RunTarget(
        'yii3', $yii3Base, $yii3Runtime . '/cookies-admin',
        $adminDb, $yii3Database, $seedPassword, $yii3Runtime, $yii3Webroot, $repositoryRoot,
    );

    $checks = array_merge($yii2Result['checks'], $yii3Result['checks']);
    $y2 = $yii2Result['facts'];
    $y3 = $yii3Result['facts'];

    foreach (array_keys($y2) as $domain) {
        stage10Check($checks, 'cross-target.' . $domain, $y2[$domain] === $y3[$domain], [
            'yii2' => $y2[$domain],
            'yii3' => $y3[$domain],
        ]);
    }
    stage10Check($checks, 'isolation.real-upload-unchanged',
        stage10Files($repositoryRoot . '/frontend/web/upload/image') === $realUploadBefore);
    stage10Check($checks, 'isolation.real-storage-unchanged',
        stage10Files($repositoryRoot . '/storage/resumes') === $realStorageBefore);

    fwrite(STDOUT, json_encode([
        'status' => 'passed',
        'yii2_checks' => count($yii2Result['checks']),
        'yii3_checks' => count($yii3Result['checks']),
        'cross_target_checks' => count($checks) - count($yii2Result['checks']) - count($yii3Result['checks']),
        'facts' => ['yii2' => $y2, 'yii3' => $y3],
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL);
} catch (Throwable $exception) {
    $failed = true;
    fwrite(STDERR, 'Stage 10 admin content test failed: ' . $exception->getMessage() . PHP_EOL);
    foreach ($runtimePaths as $runtimePath) {
        foreach (['yii2-server.log', 'yii3-server.log', 'logs/app.log', 'logs/stage05.log'] as $logName) {
            $logPath = $runtimePath . DIRECTORY_SEPARATOR . $logName;
            if (stage10IsFile($logPath)) {
                $lines = file($logPath, FILE_IGNORE_NEW_LINES);
                fwrite(STDERR, basename($runtimePath) . '/' . $logName . ':' . PHP_EOL);
                $diagnostics = array_filter(
                    $lines ?: [],
                    static fn(string $line): bool => preg_match('/Exception|Error|Invalid|not exist|not found|failed|Fatal/i', $line) === 1,
                );
                fwrite(STDERR, implode(PHP_EOL, array_slice($diagnostics, -15)) . PHP_EOL);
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
    if (!$failed) {
        fwrite(STDOUT, "Isolated Stage 10 databases, app users, uploads, sessions, logs, and runtime directories were removed.\\n");
    } else {
        fwrite(STDERR, "Isolated Stage 10 fixtures and runtimes were removed after the failure.\\n");
    }
}
