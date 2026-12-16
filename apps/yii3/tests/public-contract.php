<?php

declare(strict_types=1);

define('STAGE05_HELPERS_ONLY', true);
require __DIR__ . '/contract.php';

function stage08CreatePublicSchema(PDO $db, string $database): void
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
    UNIQUE KEY `uq-stage08-setting-type` (`type`)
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
    `eyebrow` varchar(128) DEFAULT NULL,
    `primary_button_label` varchar(128) DEFAULT NULL,
    `secondary_link` varchar(255) DEFAULT NULL,
    `secondary_button_label` varchar(128) DEFAULT NULL,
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
    UNIQUE KEY `uq-stage08-tag-slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE `%s`.`blog_post_tag` (
    `post_id` int unsigned NOT NULL,
    `tag_id` int unsigned NOT NULL,
    PRIMARY KEY (`post_id`, `tag_id`)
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
    ];

    foreach ($tables as $sql) {
        $db->exec(sprintf($sql, $database));
    }
}

function stage08Insert(PDO $db, string $database, string $table, array $values): void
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
}

function stage08Translate(PDO $db, string $database, string $type, int $id, array $values, int $now): void
{
    foreach ($values as $attribute => $value) {
        stage08Insert($db, $database, 'content_translation', [
            'entity_type' => $type,
            'entity_id' => $id,
            'language' => 'en',
            'attribute' => $attribute,
            'value' => $value,
            'updated_at' => $now,
        ]);
    }
}

function stage08Seed(PDO $db, string $database): void
{
    $now = time();
    $settings = [
        'CompanyName' => 'نمونهٔ کمان',
        'Address' => 'آدرس آزمایشی',
        'Email' => 'stage08@example.invalid',
        'PhoneNumber' => '+1 555 0108',
        'About' => '<p>دربارهٔ آزمایشی <strong>مطمئن</strong></p>',
        'Home' => '<p>خانهٔ آزمایشی</p><script>stage08_private_script_marker()</script>',
    ];
    foreach ($settings as $type => $content) {
        stage08Insert($db, $database, 'site_setting', [
            'user_id' => 1,
            'type' => $type,
            'content' => $content,
            'updated_at' => gmdate('Y-m-d H:i:s', $now),
        ]);
    }
    stage08Translate($db, $database, 'Setting', 1, ['content' => 'Kaman sample'], $now);
    stage08Insert($db, $database, 'system_setting', [
        'key' => 'date_calendar',
        'value' => 'jalali',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    stage08Insert($db, $database, 'carousel', [
        'id' => 1,
        'user_id' => 1,
        'image' => '',
        'link' => '/about',
        'title' => 'عنوان اسلاید',
        'text' => '<p>متن اسلاید</p>',
        'show_content' => 1,
        'eyebrow' => 'نمونه',
        'primary_button_label' => 'بیشتر',
        'secondary_link' => '',
        'secondary_button_label' => '',
        'sort_order' => 1,
        'status' => 1,
    ]);
    stage08Translate($db, $database, 'Carousel', 1, [
        'title' => 'Sample slide',
        'text' => '<p>Slide copy</p>',
        'eyebrow' => 'Sample',
        'primary_button_label' => 'Learn more',
    ], $now);
    stage08Insert($db, $database, 'carousel', [
        'id' => 2,
        'user_id' => 1,
        'image' => '',
        'link' => '',
        'title' => 'PRIVATE_PUBLIC_MARKER',
        'text' => 'PRIVATE_PUBLIC_MARKER',
        'show_content' => 1,
        'sort_order' => 2,
        'status' => 0,
    ]);

    stage08Insert($db, $database, 'home_section', [
        'id' => 1,
        'type' => 'content',
        'title' => 'بخش خانه',
        'subtitle' => 'زیرعنوان',
        'content' => '<p>متن بخش خانه</p>',
        'sort_order' => 1,
        'status' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    stage08Translate($db, $database, 'HomeSection', 1, [
        'title' => 'Home section',
        'subtitle' => 'Subtitle',
        'content' => '<p>Home section content</p>',
    ], $now);
    stage08Insert($db, $database, 'home_section', [
        'id' => 2,
        'type' => 'content',
        'title' => 'PRIVATE_PUBLIC_MARKER',
        'content' => 'PRIVATE_PUBLIC_MARKER',
        'sort_order' => 2,
        'status' => 0,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    stage08Insert($db, $database, 'home_section', [
        'id' => 3,
        'type' => 'stats',
        'title' => 'آمار',
        'subtitle' => '',
        'content' => '',
        'sort_order' => 3,
        'status' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    stage08Insert($db, $database, 'faq', [
        'id' => 1,
        'user_id' => 1,
        'question' => 'پرسش نمونه',
        'answer' => '<p>پاسخ نمونه</p>',
        'created_at' => gmdate('Y-m-d H:i:s', $now),
        'status' => 1,
        'sort_order' => 1,
    ]);
    stage08Translate($db, $database, 'Faqs', 1, [
        'question' => 'Sample question',
        'answer' => '<p>Sample answer</p>',
    ], $now);
    stage08Insert($db, $database, 'faq', [
        'id' => 2,
        'user_id' => 1,
        'question' => 'PRIVATE_PUBLIC_MARKER',
        'answer' => 'PRIVATE_PUBLIC_MARKER',
        'created_at' => gmdate('Y-m-d H:i:s', $now),
        'status' => 0,
        'sort_order' => 2,
    ]);

    for ($id = 1; $id <= 22; $id++) {
        stage08Insert($db, $database, 'portfolio_item', [
            'id' => $id,
            'user_id' => 1,
            'title' => 'نمونه‌کار ' . $id,
            'content' => '<p>توضیح نمونه‌کار ' . $id . '</p>',
            'link_url' => '',
            'link_label' => '',
            'image' => '',
            'created_at' => gmdate('Y-m-d H:i:s', $now - $id * 60),
        ]);
    }
    stage08Translate($db, $database, 'Sample', 1, [
        'title' => 'Portfolio sample',
        'content' => '<p>Portfolio description</p>',
        'link_label' => 'Visit',
    ], $now);

    stage08Insert($db, $database, 'blog_category', [
        'id' => 1,
        'user_id' => 1,
        'title' => 'دستهٔ خبر',
        'created_at' => gmdate('Y-m-d H:i:s', $now),
    ]);
    stage08Translate($db, $database, 'Category', 1, ['title' => 'News category'], $now);
    stage08Insert($db, $database, 'blog_tag', ['id' => 1, 'name' => 'خبر', 'slug' => 'news']);
    stage08Insert($db, $database, 'blog_tag', ['id' => 2, 'name' => 'Unlinked', 'slug' => 'unlinked']);
    for ($id = 1; $id <= 55; $id++) {
        $title = 'Needle blog ' . str_pad((string) $id, 2, '0', STR_PAD_LEFT);
        stage08Insert($db, $database, 'blog_post', [
            'id' => $id,
            'user_id' => 1,
            'category_id' => 1,
            'title' => $title,
            'description' => 'Blog summary ' . $id,
            'content' => '<p>Blog content ' . $id . '</p>',
            'keywords' => 'needle',
            'created_at' => gmdate('Y-m-d H:i:s', strtotime('2024-03-20 12:34:00 UTC') - $id * 60),
        ]);
    }
    stage08Translate($db, $database, 'Blog', 1, [
        'title' => 'English needle article',
        'description' => 'English article summary',
        'content' => '<p>English article content</p>',
        'keywords' => 'news',
    ], $now);
    $db->exec(
        'INSERT INTO `' . $database . '`.`blog_post_tag` (`post_id`, `tag_id`) VALUES (1, 1)',
    );

    foreach ([
        [1, null, 'خانه', '/', 'main', '_self', 1, 1],
        [2, 1, 'اخبار', '/blog', 'main', '_self', 2, 1],
        [3, null, 'PRIVATE_PUBLIC_MARKER', '/about', 'main', '_self', 3, 0],
        [4, null, 'درباره', '/about', 'footer', '_self', 1, 1],
    ] as [$id, $parent, $label, $url, $location, $target, $order, $status]) {
        stage08Insert($db, $database, 'menu_item', [
            'id' => $id,
            'parent_id' => $parent,
            'label' => $label,
            'url' => $url,
            'location' => $location,
            'target' => $target,
            'sort_order' => $order,
            'status' => $status,
            'created_by' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
    stage08Translate($db, $database, 'MenuItem', 1, ['label' => 'Home'], $now);
    stage08Translate($db, $database, 'MenuItem', 2, ['label' => 'News'], $now);

    $db->exec(
        "UPDATE `$database`.`page` SET seo_title = 'SEO stage08 title',
         seo_description = 'SEO stage08 description', seo_keywords = 'stage08, seo',
         canonical_url = 'https://example.invalid/canonical-stage08', robots = 'noindex,follow'
         WHERE id = 1",
    );
    $insertPages = $db->prepare(
        "INSERT INTO `$database`.`page`
         (id, title, slug, summary, content, status, publish_at, unpublish_at, robots, created_at, updated_at)
         VALUES
         (3, 'Scheduled empty time', 'stage08-scheduled-empty', NULL, 'PRIVATE_PUBLIC_MARKER', 'scheduled', NULL, NULL, 'noindex,follow', :created_at_3, :updated_at_3),
         (4, 'Scheduled future', 'stage08-scheduled-future', NULL, 'PRIVATE_PUBLIC_MARKER', 'scheduled', :future_at_4, NULL, 'noindex,follow', :created_at_4, :updated_at_4),
         (5, 'Published future', 'stage08-published-future', NULL, 'PRIVATE_PUBLIC_MARKER', 'published', :future_at_5, NULL, 'noindex,follow', :created_at_5, :updated_at_5),
         (6, 'Expired page', 'stage08-expired', NULL, 'PRIVATE_PUBLIC_MARKER', 'published', NULL, :past_at_6, 'noindex,follow', :created_at_6, :updated_at_6),
         (7, 'Fallback base title', 'stage08-fallback', 'Base summary', '<p>Base language content</p>', 'published', NULL, NULL, 'index,follow', :created_at_7, :updated_at_7)",
    );
    $insertPages->execute([
        ':future_at_4' => $now + 3600,
        ':created_at_4' => $now,
        ':updated_at_4' => $now,
        ':future_at_5' => $now + 3600,
        ':created_at_5' => $now,
        ':updated_at_5' => $now,
        ':past_at_6' => $now - 3600,
        ':created_at_6' => $now,
        ':updated_at_6' => $now,
        ':created_at_3' => $now,
        ':updated_at_3' => $now,
        ':created_at_7' => $now,
        ':updated_at_7' => $now,
    ]);
    stage08Translate($db, $database, 'Page', 7, ['title' => 'Translated fallback title'], $now);
    for ($id = 10; $id <= 61; $id++) {
        stage08Insert($db, $database, 'page', [
            'id' => $id,
            'title' => 'Needle page ' . str_pad((string) $id, 2, '0', STR_PAD_LEFT),
            'slug' => 'stage08-needle-page-' . $id,
            'summary' => 'Synthetic search page',
            'content' => 'Synthetic searchable content',
            'status' => 'published',
            'publish_at' => null,
            'unpublish_at' => null,
            'robots' => 'index,follow',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

function stage08Check(array &$checks, string $name, bool $passed, array $details = []): void
{
    $checks[] = ['name' => $name, 'passed' => $passed, 'details' => $details];
    if (!$passed) {
        throw new RuntimeException(
            'Stage 08 assertion failed: ' . $name . ' ' . json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }
}

function stage08TextByClass(string $html, string $class): string
{
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $document->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) {
        return '';
    }
    $nodes = (new DOMXPath($document))->query(
        '//*[contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")]',
    );
    return $nodes !== false && $nodes->length > 0 ? (string) $nodes->item(0)->textContent : '';
}

function stage08AsciiDigits(string $value): string
{
    return strtr($value, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

function stage08Request(Stage05HttpClient $client, string $path): array
{
    return $client->request('GET', $path);
}

function stage08RunTarget(string $name, string $baseUrl, string $cookiePath): array
{
    $checks = [];
    $client = new Stage05HttpClient($baseUrl, $cookiePath);
    $requests = [
        'home.root' => '/',
        'home.legacy-index' => '/index',
        'home.fa' => '/fa',
        'home.en' => '/en',
        'home.fa-index' => '/fa/index',
        'about.legacy' => '/about',
        'about.fa' => '/fa/about',
        'about.en' => '/en/about',
        'faqs.fa' => '/fa/faqs',
        'portfolio.fa' => '/fa/sample',
        'blog.legacy' => '/blog',
        'blog.legacy-index' => '/blog/index',
        'blog.legacy-plural' => '/blogs',
        'blog.fa' => '/fa/blog',
        'blog.fa-index' => '/fa/blog/index',
        'blog.en' => '/en/blog',
        'blog.view-old-subject' => '/blog/1/legacy-title',
        'blog.view-new-subject' => '/fa/blog/1/legacy-title',
        'blog.view-old-id' => '/blog/1',
        'blog.view-query' => '/blog/view?id=1',
        'blog.category-old-id' => '/blog/category/1',
        'blog.category-query' => '/blog/category?id=1',
        'blog.category-fa' => '/fa/blog/category/1',
        'search.legacy' => '/search?q=Needle',
        'search.fa' => '/fa/search?q=Needle',
        'search.en' => '/en/search?q=Needle',
        'search.fa-index' => '/fa/search/index?q=Needle',
        'page.old-query' => '/page/view?slug=stage05-about',
        'page.fa' => '/fa/stage05-about',
        'page.en' => '/en/stage05-about-en',
        'page.fallback' => '/en/stage08-fallback',
    ];
    $responses = [];
    foreach ($requests as $key => $path) {
        $responses[$key] = stage08Request($client, $path);
        stage08Check($checks, $name . '.route.' . $key, $responses[$key]['status'] === 200, [
            'status' => $responses[$key]['status'],
            'path' => $path,
        ]);
    }
    if ($name === 'yii3') {
        $localizedCategoryQuery = stage08Request($client, '/fa/blog/category?id=1');
        stage08Check($checks, $name . '.route.blog.category-fa-query', $localizedCategoryQuery['status'] === 200);
        $localizedBlogQuery = stage08Request($client, '/fa/blog/view?id=1');
        stage08Check($checks, $name . '.route.blog.view-fa-query', $localizedBlogQuery['status'] === 200);
    }

    stage08Check($checks, $name . '.language.rtl', str_contains($responses['home.fa']['body'], 'dir="rtl"'));
    stage08Check($checks, $name . '.language.ltr', str_contains($responses['home.en']['body'], 'dir="ltr"'));
    stage08Check($checks, $name . '.translation.home', str_contains($responses['home.en']['body'], 'Kaman sample'));
    stage08Check($checks, $name . '.translation.blog', str_contains($responses['blog.en']['body'], 'News category'));
    stage08Check($checks, $name . '.translation.fallback-title', str_contains($responses['page.fallback']['body'], 'Translated fallback title'));
    stage08Check($checks, $name . '.translation.fallback-content', str_contains($responses['page.fallback']['body'], 'Base language content'));
    stage08Check($checks, $name . '.draft-not-exposed',
        !str_contains($responses['home.fa']['body'], 'PRIVATE_PUBLIC_MARKER')
        && !str_contains($responses['faqs.fa']['body'], 'PRIVATE_PUBLIC_MARKER')
        && !str_contains($responses['search.fa']['body'], 'PRIVATE_PUBLIC_MARKER'));
    foreach ([
        '/fa/stage05-draft',
        '/fa/stage08-scheduled-empty',
        '/fa/stage08-scheduled-future',
        '/fa/stage08-published-future',
        '/fa/stage08-expired',
    ] as $path) {
        $response = stage08Request($client, $path);
        stage08Check($checks, $name . '.unpublished.' . str_replace('/', '-', trim($path, '/')), $response['status'] === 404, [
            'status' => $response['status'],
        ]);
    }

    $fallback = $responses['page.fallback']['body'];
    stage08Check($checks, $name . '.seo.title', str_contains($responses['page.fa']['body'], 'SEO stage08 title'));
    stage08Check($checks, $name . '.seo.description', str_contains($responses['page.fa']['body'], 'SEO stage08 description'));
    stage08Check($checks, $name . '.seo.keywords', str_contains($responses['page.fa']['body'], 'stage08, seo'));
    stage08Check($checks, $name . '.seo.canonical', str_contains($responses['page.fa']['body'], 'https://example.invalid/canonical-stage08'));
    stage08Check($checks, $name . '.seo.robots', str_contains($responses['page.fa']['body'], 'noindex,follow'));
    stage08Check($checks, $name . '.menu.localized',
        str_contains($responses['home.fa']['body'], 'href="/fa/about"')
        && str_contains($responses['home.en']['body'], 'href="/en/about"'));
    stage08Check($checks, $name . '.menu.translated', str_contains($responses['home.en']['body'], '>News</'));
    stage08Check($checks, $name . '.menu.hidden',
        !str_contains($responses['home.fa']['body'], 'PRIVATE_PUBLIC_MARKER'));
    stage08Check($checks, $name . '.home-html-sanitized',
        !str_contains($responses['home.fa']['body'], 'stage08_private_script_marker'));
    $statsText = stage08AsciiDigits(stage08TextByClass($responses['home.fa']['body'], 'home-stats'));
    stage08Check($checks, $name . '.numbers.localized-homepage',
        str_contains($statsText, '22') && str_contains($statsText, '55') && str_contains($statsText, '1'), [
            'stats' => trim($statsText),
        ]);

    $blogPage2 = stage08Request($client, '/fa/blog?page=2');
    stage08Check($checks, $name . '.blog.pagination', $blogPage2['status'] === 200
        && str_contains($blogPage2['body'], 'Needle blog 35'));
    $blogFilter = stage08Request($client, '/fa/blog?' . http_build_query([
        'BlogSearch' => ['title' => 'Needle blog 01'],
    ], '', '&', PHP_QUERY_RFC3986));
    stage08Check($checks, $name . '.blog.filter', $blogFilter['status'] === 200
        && str_contains($blogFilter['body'], 'Needle blog 01')
        && !str_contains($blogFilter['body'], 'Needle blog 02'));
    $blogTag = stage08Request($client, '/fa/blog?' . http_build_query([
        'BlogSearch' => ['tag' => 'news'],
    ], '', '&', PHP_QUERY_RFC3986));
    stage08Check($checks, $name . '.blog.tag-filter', $blogTag['status'] === 200
        && str_contains($blogTag['body'], 'Needle blog 01')
        && !str_contains($blogTag['body'], 'Needle blog 02'));
    $missingCategory = stage08Request($client, '/fa/blog/category/999');
    stage08Check($checks, $name . '.blog.unknown-category-is-filter',
        $missingCategory['status'] === 200 && str_contains($missingCategory['body'], 'Unlinked'));
    $categoryPage = stage08Request($client, '/fa/blog/category/1');
    stage08Check($checks, $name . '.blog.category-includes-all-tags',
        $categoryPage['status'] === 200 && str_contains($categoryPage['body'], 'Unlinked'));

    $searchPage2 = stage08Request($client, '/fa/search?q=Needle&page=2');
    stage08Check($checks, $name . '.search.pagination', $searchPage2['status'] === 200
        && str_contains($searchPage2['body'], 'Needle page'));
    $searchCount = stage08Request($client, '/fa/search?q=Needle');
    $searchCountText = stage08AsciiDigits(stage08TextByClass($searchCount['body'], 'search-count'));
    stage08Check($checks, $name . '.search.per-type-ceiling', str_contains($searchCountText, '100'), [
        'count' => trim($searchCountText),
    ]);
    $shortSearch = stage08Request($client, '/fa/search?q=x');
    stage08Check($checks, $name . '.search.minimum-length',
        $shortSearch['status'] === 200 && !str_contains($shortSearch['body'], 'results found'));
    $longSearch = stage08Request($client, '/fa/search?q=' . str_repeat('x', 101));
    stage08Check($checks, $name . '.search.maximum-length',
        $longSearch['status'] === 200 && !str_contains($longSearch['body'], 'results found'));
    $portfolioPage2 = stage08Request($client, '/fa/sample?page=2');
    stage08Check($checks, $name . '.portfolio.pagination',
        $portfolioPage2['status'] === 200
        && str_contains($portfolioPage2['body'], 'نمونه‌کار 21')
        && !str_contains($portfolioPage2['body'], 'نمونه‌کار 20'));

    $blogView = $responses['blog.view-old-subject']['body'];
    $blogDate = stage08AsciiDigits(stage08TextByClass($blogView, 'article-meta'));
    stage08Check($checks, $name . '.blog.date-jalali', str_contains($blogDate, '1403/01/01 12:33'), [
        'date' => trim($blogDate),
    ]);
    stage08Check($checks, $name . '.blog.datetime-attribute',
        str_contains($blogView, 'datetime="2024-03-20 12:33:00"'));
    stage08Check($checks, $name . '.homepage.private-counts-safe',
        !str_contains($responses['home.fa']['body'], 'PRIVATE_PUBLIC_MARKER'));

    $pageNotFound = stage08Request($client, '/fa/stage08-absent');
    stage08Check($checks, $name . '.page.not-found', $pageNotFound['status'] === 404);
    $invalidRoute = stage08Request($client, '/fa/route-that-does-not-exist');
    stage08Check($checks, $name . '.route.unknown-slug', $invalidRoute['status'] === 404);

    $stylesheetAssets = [];
    $stylesheetDetails = [];
    preg_match_all('~<link\b[^>]*>~i', $responses['home.fa']['body'], $linkTags);
    foreach ($linkTags[0] as $linkTag) {
        if (!preg_match('~\brel=(["\'])stylesheet\1~i', $linkTag)
            || !preg_match('~\bhref=(["\'])(.*?)\1~i', $linkTag, $hrefMatch)) {
            continue;
        }
        $href = html_entity_decode($hrefMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $path = parse_url($href, PHP_URL_PATH);
        $assetName = is_string($path) ? basename($path) : '';
        $asset = $assetName === '' ? ['status' => 0, 'body' => ''] : stage08Request($client, $href);
        $stylesheetDetails[$assetName !== '' ? $assetName : $href] = [
            'status' => $asset['status'],
            'path' => $href,
            'bytes' => strlen($asset['body']),
        ];
        if ($assetName !== '' && $asset['status'] === 200 && $asset['body'] !== '') {
            $stylesheetAssets[$assetName] = $asset['body'];
        }
    }
    $expectedStylesheets = ['app.css', 'design-system.css', 'fonts.css'];
    $actualStylesheets = array_keys($stylesheetAssets);
    sort($expectedStylesheets);
    sort($actualStylesheets);
    stage08Check($checks, $name . '.assets.css-served',
        $actualStylesheets === $expectedStylesheets
        && count($stylesheetDetails) === count($expectedStylesheets), $stylesheetDetails);

    return ['checks' => $checks, 'responses' => $responses, 'stylesheets' => $stylesheetAssets];
}

$adminDb = null;
$databaseNames = [];
$applicationUsers = [];
$runtimePaths = [];
$servers = [];
$failed = false;

try {
    $adminDb = stage05ValidateTarget();
    $token = bin2hex(random_bytes(6));
    $sourceDatabase = 'stage05_public_seed_' . $token;
    $yii2Database = 'stage05_public_yii2_' . $token;
    $yii3Database = 'stage05_public_yii3_' . $token;
    $databaseNames = [$sourceDatabase, $yii2Database, $yii3Database];
    $yii2User = 'stage05_public_y2_' . $token;
    $yii3User = 'stage05_public_y3_' . $token;
    $yii2Password = bin2hex(random_bytes(24));
    $yii3Password = bin2hex(random_bytes(24));
    $applicationUsers = [$yii2User, $yii3User];
    $yii2Runtime = stage05CreateRuntime('stage05-yii2-public-', $token);
    $yii3Runtime = stage05CreateRuntime('stage05-yii3-public-', $token);
    $runtimePaths = [$yii2Runtime, $yii3Runtime];
    $uploadPath = $yii3Runtime . DIRECTORY_SEPARATOR . 'public-upload';
    if (!mkdir($uploadPath, 0700, true)) {
        throw new RuntimeException('Unable to prepare isolated public media fixture directory.');
    }
    stage05PortAvailable(STAGE05_YII2_PORT);
    stage05PortAvailable(STAGE05_YII3_PORT);
    stage05CreateSchema($adminDb, $sourceDatabase);
    stage08CreatePublicSchema($adminDb, $sourceDatabase);
    stage05Seed($adminDb, $sourceDatabase, bin2hex(random_bytes(16)));
    stage08Seed($adminDb, $sourceDatabase);
    stage05CloneDatabase($adminDb, $sourceDatabase, $yii2Database);
    stage05CloneDatabase($adminDb, $sourceDatabase, $yii3Database);
    stage05CreateAppUser($adminDb, $yii2User, $yii2Password, $yii2Database);
    stage05CreateAppUser($adminDb, $yii3User, $yii3Password, $yii3Database);

    $repositoryRoot = dirname(__DIR__, 3);
    $yii2Base = 'http://127.0.0.1:' . STAGE05_YII2_PORT;
    $yii3Base = 'http://127.0.0.1:' . STAGE05_YII3_PORT;
    $holdSeconds = 0;
    foreach ($argv as $argument) {
        if (preg_match('/^--hold-seconds=(\d+)$/', $argument, $match)) {
            $holdSeconds = min((int) $match[1], 120);
        }
    }
    [$yii2Process] = stage05StartServer(
        [
            PHP_BINARY, '-d', 'date.timezone=UTC', '-S', '127.0.0.1:' . STAGE05_YII2_PORT,
            '-t', $repositoryRoot . '/frontend/web', __DIR__ . '/yii2-router.php',
        ],
        [
            'STAGE05_YII2_DB_DSN' => "mysql:host=127.0.0.1;port=13362;dbname={$yii2Database};charset=utf8mb4",
            'STAGE05_YII2_DB_USER' => $yii2User,
            'STAGE05_YII2_DB_PASSWORD' => $yii2Password,
            'STAGE05_YII2_RUNTIME_PATH' => $yii2Runtime,
            'STAGE08_PUBLIC' => '1',
            'STAGE07_COOKIE_KEY' => bin2hex(random_bytes(32)),
        ],
        $yii2Runtime . '/yii2-server.log',
    );
    $servers[] = $yii2Process;
    stage05WaitForPage($yii2Base, '/fa/index', 60);
    $yii2Result = stage08RunTarget('yii2', $yii2Base, $yii2Runtime . '/cookies-public');
    if ($holdSeconds > 0) {
        fwrite(STDOUT, "Yii2 synthetic visual endpoint is ready at {$yii2Base}; it will remain available for {$holdSeconds} seconds.\n");
        sleep($holdSeconds);
    }
    stage05StopServer($yii2Process);
    array_pop($servers);

    [$yii3Process] = stage05StartServer(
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
            'STAGE08_PUBLIC_UPLOAD_PATH' => $uploadPath,
            'APP_LANGUAGE' => 'fa',
        ],
        $yii3Runtime . '/yii3-server.log',
    );
    $servers[] = $yii3Process;

    stage05WaitForPage($yii3Base, '/fa/index', 60);
    $yii3Result = stage08RunTarget('yii3', $yii3Base, $yii3Runtime . '/cookies-public');
    if ($holdSeconds > 0) {
        fwrite(STDOUT, "Yii3 synthetic visual endpoint is ready at {$yii3Base}; it will remain available for {$holdSeconds} seconds.\n");
        sleep($holdSeconds);
    }
    $checks = array_merge($yii2Result['checks'], $yii3Result['checks']);
    $stylesheetParity = [];
    foreach (['app.css', 'design-system.css', 'fonts.css'] as $stylesheet) {
        $stylesheetParity[$stylesheet] = isset($yii2Result['stylesheets'][$stylesheet], $yii3Result['stylesheets'][$stylesheet])
            && hash_equals(
                hash('sha256', $yii2Result['stylesheets'][$stylesheet]),
                hash('sha256', $yii3Result['stylesheets'][$stylesheet]),
            );
    }
    stage08Check($checks, 'cross-target.assets.css-identical', !in_array(false, $stylesheetParity, true), $stylesheetParity);
    fwrite(STDOUT, json_encode([
        'status' => 'passed',
        'yii2_checks' => count($yii2Result['checks']),
        'yii3_checks' => count($yii3Result['checks']),
        'results' => $checks,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL);
} catch (Throwable $exception) {
    $failed = true;
    fwrite(STDERR, 'Stage 08 public contract failed: ' . $exception->getMessage() . PHP_EOL);
    foreach ($runtimePaths as $runtimePath) {
        foreach (['yii2-server.log', 'yii3-server.log', 'logs/app.log', 'logs/stage05.log'] as $logName) {
            $logPath = $runtimePath . DIRECTORY_SEPARATOR . $logName;
            if (is_file($logPath)) {
                $lines = file($logPath, FILE_IGNORE_NEW_LINES);
                $diagnostics = array_filter(
                    $lines ?: [],
                    static fn(string $line): bool => preg_match('/Exception|Error|Invalid|not exist|not found|alias/i', $line) === 1,
                );
                fwrite(STDERR, basename($runtimePath) . '/' . $logName . ':' . PHP_EOL);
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
    if (!$failed) {
        fwrite(STDOUT, "Isolated Stage 08 databases, app users, media fixtures, sessions, logs, and runtimes were removed.\n");
    } else {
        fwrite(STDERR, "Isolated Stage 08 resources were removed after the failure.\n");
    }
}
