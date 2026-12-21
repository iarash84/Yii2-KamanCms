<?php

declare(strict_types=1);

namespace Kaman\Yii3\Console;

use PDO;
use RuntimeException;

/**
 * Native port of the 22 historical KamanCMS migrations.
 *
 * It creates the same tables, indexes, foreign keys, RBAC rows and migration
 * history as the Yii2 migrations, without loading Yii2 or changing data.
 */
final class History
{
    private const OPTIONS = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    public static function migration(string $version): array
    {
        $method = 'up_' . $version;
        if (!method_exists(self::class, $method)) {
            throw new RuntimeException('Unknown historical migration: ' . $version);
        }
        return ['up' => [self::class, $method], 'down' => static function (PDO $db): void {
            throw new RuntimeException('Historical migration rollback is not automated; restore the tested backup instead.');
        }];
    }

    private static function run(PDO $db, string ...$statements): void
    {
        foreach ($statements as $statement) {
            if (trim($statement) !== '') {
                $db->exec($statement);
            }
        }
    }

    public static function up_m130524_201442_init(PDO $db): void
    {
        self::run($db, <<<'SQL'
CREATE TABLE `user` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `auth_key` varchar(32) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `password_reset_token` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `status` smallint NOT NULL DEFAULT 10,
  `created_at` int NOT NULL,
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `password_reset_token` (`password_reset_token`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public static function up_m260822_000001_create_application_schema(PDO $db): void
    {
        $o = self::OPTIONS;
        self::run(
            $db,
            "CREATE TABLE `auth_rule` (`name` varchar(64) NOT NULL, `data` blob, `created_at` int DEFAULT NULL, `updated_at` int DEFAULT NULL, PRIMARY KEY (`name`)) $o",
            "CREATE TABLE `auth_item` (`name` varchar(64) NOT NULL, `type` int NOT NULL, `description` text, `rule_name` varchar(64) DEFAULT NULL, `data` blob, `created_at` int DEFAULT NULL, `updated_at` int DEFAULT NULL, PRIMARY KEY (`name`), KEY `idx-auth-item-type` (`type`), KEY `idx-auth-item-rule-name` (`rule_name`), CONSTRAINT `fk-auth-item-rule` FOREIGN KEY (`rule_name`) REFERENCES `auth_rule` (`name`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            "CREATE TABLE `auth_item_child` (`parent` varchar(64) NOT NULL, `child` varchar(64) NOT NULL, PRIMARY KEY (`parent`,`child`), KEY `idx-auth-item-child-child` (`child`), CONSTRAINT `fk-auth-child-parent` FOREIGN KEY (`parent`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE, CONSTRAINT `fk-auth-child-child` FOREIGN KEY (`child`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE) $o",
            "CREATE TABLE `auth_assignment` (`item_name` varchar(64) NOT NULL, `user_id` int unsigned NOT NULL, `created_at` int DEFAULT NULL, PRIMARY KEY (`item_name`,`user_id`), KEY `idx-auth-assignment-user-id` (`user_id`), CONSTRAINT `fk-auth-assignment-item` FOREIGN KEY (`item_name`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE, CONSTRAINT `fk-auth-assignment-user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE) $o",
            "CREATE TABLE `tbl_blog_category` (`id` int unsigned NOT NULL AUTO_INCREMENT, `user_id` int unsigned DEFAULT NULL, `title` varchar(255) DEFAULT NULL, `createDatetime` timestamp NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `idx-blog-category-user-id` (`user_id`), CONSTRAINT `fk-blog-category-user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            "CREATE TABLE `tbl_blog_post` (`id` int unsigned NOT NULL AUTO_INCREMENT, `user_id` int unsigned DEFAULT NULL, `category_id` int unsigned DEFAULT NULL, `title` varchar(255) DEFAULT NULL, `description` text, `content` text, `keyWord` varchar(255) DEFAULT NULL, `createDatetime` timestamp NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `idx-blog-post-user-id` (`user_id`), KEY `idx-blog-post-category-id` (`category_id`), CONSTRAINT `fk-blog-post-user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE, CONSTRAINT `fk-blog-post-category` FOREIGN KEY (`category_id`) REFERENCES `tbl_blog_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE) $o",
            "CREATE TABLE `tbl_carousel` (`id` int unsigned NOT NULL AUTO_INCREMENT, `user_id` int unsigned DEFAULT NULL, `image` varchar(255) NOT NULL, `link` varchar(255) NOT NULL DEFAULT '', `title` varchar(128) DEFAULT NULL, `text` text, `order_num` int DEFAULT NULL, `status` smallint NOT NULL DEFAULT 1, PRIMARY KEY (`id`), KEY `idx-carousel-user-id` (`user_id`), KEY `idx-carousel-status-order` (`status`,`order_num`), CONSTRAINT `fk-carousel-user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            "CREATE TABLE `tbl_contact_us` (`id` int unsigned NOT NULL AUTO_INCREMENT, `name` varchar(255) DEFAULT NULL, `phoneNumber` varchar(20) DEFAULT NULL, `email` varchar(255) DEFAULT NULL, `subject` varchar(255) DEFAULT NULL, `body` text, `createDateTime` timestamp NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `idx-contact-created-at` (`createDateTime`)) $o",
            "CREATE TABLE `tbl_faqs` (`id` int unsigned NOT NULL AUTO_INCREMENT, `userId` int unsigned DEFAULT NULL, `question` varchar(150) DEFAULT NULL, `respons` text, `createDateTime` timestamp NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `idx-faq-user-id` (`userId`), CONSTRAINT `fk-faq-user` FOREIGN KEY (`userId`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            "CREATE TABLE `tbl_log` (`id` int unsigned NOT NULL AUTO_INCREMENT, `user` varchar(50) DEFAULT NULL, `password` varchar(100) DEFAULT NULL, `success` smallint DEFAULT NULL, `ip` varchar(45) DEFAULT NULL, `userAgent` text, `createDateTime` timestamp NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `idx-log-created-at` (`createDateTime`)) $o",
            "CREATE TABLE `tbl_opportunity` (`id` int unsigned NOT NULL AUTO_INCREMENT, `name` varchar(255) DEFAULT NULL, `phoneNumber` varchar(20) DEFAULT NULL, `resume` varchar(255) DEFAULT NULL, `email` varchar(255) DEFAULT NULL, `createDateTime` timestamp NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `idx-opportunity-created-at` (`createDateTime`)) $o",
            "CREATE TABLE `tbl_order` (`id` int unsigned NOT NULL AUTO_INCREMENT, `name` varchar(255) DEFAULT NULL, `company` varchar(255) DEFAULT NULL, `phoneNumber` varchar(20) DEFAULT NULL, `website` varchar(255) DEFAULT NULL, `email` varchar(255) DEFAULT NULL, `description` text, `createDateTime` timestamp NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `idx-order-created-at` (`createDateTime`)) $o",
            "CREATE TABLE `tbl_sample` (`id` int unsigned NOT NULL AUTO_INCREMENT, `user_id` int unsigned DEFAULT NULL, `title` varchar(150) DEFAULT NULL, `content` text, `url_link` varchar(255) DEFAULT NULL, `url_display_name` varchar(100) DEFAULT NULL, `image` varchar(255) DEFAULT NULL, `createDateTime` timestamp NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `idx-sample-user-id` (`user_id`), CONSTRAINT `fk-sample-user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            "CREATE TABLE `tbl_setting` (`id` int unsigned NOT NULL AUTO_INCREMENT, `user_id` int unsigned DEFAULT NULL, `type` varchar(32) DEFAULT NULL, `content` text, `updateDateTime` timestamp NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `idx-setting-user-id` (`user_id`), KEY `idx-setting-type` (`type`), CONSTRAINT `fk-setting-user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            'ALTER TABLE `migration` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            'ALTER TABLE `user` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        );
    }

    public static function up_m260823_000001_create_security_rbac(PDO $db): void
    {
        self::run($db, "UPDATE auth_item SET type = 1 WHERE name = 'superAdmin'");
        foreach (
            [
            'accessAdmin' => 'ورود به پنل مدیریت',
            'manageContent' => 'مدیریت محتوای سایت',
            'manageSettings' => 'مدیریت تنظیمات سایت',
            'viewSubmissions' => 'مشاهده و مدیریت درخواست‌های کاربران',
            'manageUsers' => 'مدیریت کاربران و نقش‌ها',
            ] as $name => $description
        ) {
            MigrationSupport::addAuthItem($db, $name, 2, $description);
        }
        foreach (['editor', 'admin', 'superAdmin'] as $name) {
            MigrationSupport::addAuthItem($db, $name, 1);
        }
        foreach ([['editor', 'accessAdmin'], ['editor', 'manageContent'], ['admin', 'editor'], ['admin', 'manageSettings'], ['admin', 'viewSubmissions'], ['superAdmin', 'admin'], ['superAdmin', 'manageUsers']] as [$parent, $child]) {
            MigrationSupport::addChild($db, $parent, $child);
        }
        $hasAssignment = $db->query("SELECT COUNT(*) FROM auth_assignment WHERE item_name = 'superAdmin'")->fetchColumn();
        if ((int) $hasAssignment === 0) {
            $userId = $db->query('SELECT id FROM user WHERE status = 10 ORDER BY id ASC LIMIT 1')->fetchColumn();
            if ($userId !== false) {
                $statement = $db->prepare('INSERT INTO auth_assignment (item_name, user_id, created_at) VALUES (:item, :user, :time)');
                $statement->execute([':item' => 'superAdmin', ':user' => (int) $userId, ':time' => time()]);
            }
        }
    }

    public static function up_m260823_000002_remove_logged_passwords(PDO $db): void
    {
        self::run($db, 'UPDATE tbl_log SET password = NULL');
    }

    public static function up_m260824_000001_finalize_install_schema(PDO $db): void
    {
        MigrationSupport::dropColumnIfExists($db, 'tbl_log', 'password');
        self::run($db, 'ALTER TABLE `migration` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }

    public static function up_m260824_000002_create_content_translation(PDO $db): void
    {
        $o = self::OPTIONS;
        self::run($db, "CREATE TABLE `content_translation` (`id` int unsigned NOT NULL AUTO_INCREMENT, `entity_type` varchar(64) NOT NULL, `entity_id` int unsigned NOT NULL, `language` varchar(12) NOT NULL, `attribute` varchar(64) NOT NULL, `value` text, `updated_at` int NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq-content-translation-entity-language-attribute` (`entity_type`,`entity_id`,`language`,`attribute`), KEY `idx-content-translation-language` (`language`)) $o");
    }

    public static function up_m260824_000003_create_menu_management(PDO $db): void
    {
        $o = self::OPTIONS;
        self::run($db, "CREATE TABLE `menu_item` (`id` int unsigned NOT NULL AUTO_INCREMENT, `parent_id` int unsigned DEFAULT NULL, `label` varchar(120) NOT NULL, `url` varchar(500) NOT NULL, `location` varchar(32) NOT NULL DEFAULT 'main', `target` varchar(16) NOT NULL DEFAULT '_self', `sort_order` int NOT NULL DEFAULT 0, `status` tinyint(1) NOT NULL DEFAULT 1, `created_by` int unsigned DEFAULT NULL, `created_at` int NOT NULL, `updated_at` int NOT NULL, PRIMARY KEY (`id`), KEY `idx-menu-item-parent` (`parent_id`), KEY `fk-menu-item-user` (`created_by`), KEY `idx-menu-item-location-status-order` (`location`,`status`,`sort_order`), CONSTRAINT `fk-menu-item-parent` FOREIGN KEY (`parent_id`) REFERENCES `menu_item` (`id`) ON DELETE CASCADE ON UPDATE CASCADE, CONSTRAINT `fk-menu-item-user` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o");
        MigrationSupport::addAuthItem($db, 'manageMenus', 2, 'مدیریت منوهای سایت');
        MigrationSupport::addChild($db, 'editor', 'manageMenus');
    }

    public static function up_m260824_000004_create_pages_media_and_seo(PDO $db): void
    {
        $o = self::OPTIONS;
        self::run(
            $db,
            "CREATE TABLE `media` (`id` int unsigned NOT NULL AUTO_INCREMENT, `path` varchar(255) NOT NULL, `original_name` varchar(255) NOT NULL, `mime_type` varchar(100) NOT NULL, `extension` varchar(16) NOT NULL, `size` bigint unsigned NOT NULL, `alt_text` varchar(255) DEFAULT NULL, `created_by` int unsigned DEFAULT NULL, `created_at` int NOT NULL, `updated_at` int NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `path` (`path`), KEY `idx-media-mime-created` (`mime_type`,`created_at`), KEY `fk-media-user` (`created_by`), CONSTRAINT `fk-media-user` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            "CREATE TABLE `page` (`id` int unsigned NOT NULL AUTO_INCREMENT, `title` varchar(255) NOT NULL, `slug` varchar(180) NOT NULL, `summary` text, `content` text, `status` varchar(20) NOT NULL DEFAULT 'draft', `publish_at` int DEFAULT NULL, `unpublish_at` int DEFAULT NULL, `featured_media_id` int unsigned DEFAULT NULL, `seo_title` varchar(255) DEFAULT NULL, `seo_description` varchar(320) DEFAULT NULL, `seo_keywords` varchar(500) DEFAULT NULL, `canonical_url` varchar(500) DEFAULT NULL, `robots` varchar(50) NOT NULL DEFAULT 'index,follow', `created_by` int unsigned DEFAULT NULL, `updated_by` int unsigned DEFAULT NULL, `created_at` int NOT NULL, `updated_at` int NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `slug` (`slug`), KEY `idx-page-publication` (`status`,`publish_at`,`unpublish_at`), KEY `idx-page-featured-media` (`featured_media_id`), CONSTRAINT `fk-page-media` FOREIGN KEY (`featured_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL ON UPDATE CASCADE, CONSTRAINT `fk-page-created-user` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE, CONSTRAINT `fk-page-updated-user` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
        );
        foreach (['managePages' => 'مدیریت صفحات پویا', 'manageMedia' => 'مدیریت رسانه‌ها'] as $name => $description) {
            MigrationSupport::addAuthItem($db, $name, 2, $description);
            MigrationSupport::addChild($db, 'editor', $name);
        }
    }

    public static function up_m260824_000005_create_operations_and_notifications(PDO $db): void
    {
        $o = self::OPTIONS;
        self::run(
            $db,
            "CREATE TABLE `system_setting` (`key` varchar(100) NOT NULL, `value` text, `is_secret` tinyint(1) NOT NULL DEFAULT 0, `updated_by` int unsigned DEFAULT NULL, `created_at` int NOT NULL, `updated_at` int NOT NULL, PRIMARY KEY (`key`), KEY `fk-system-setting-user` (`updated_by`), CONSTRAINT `fk-system-setting-user` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            "CREATE TABLE `admin_audit` (`id` bigint unsigned NOT NULL AUTO_INCREMENT, `user_id` int unsigned DEFAULT NULL, `route` varchar(180) NOT NULL, `action` varchar(80) NOT NULL, `method` varchar(10) NOT NULL, `details` text, `ip` varchar(45) DEFAULT NULL, `user_agent` varchar(500) DEFAULT NULL, `created_at` int NOT NULL, PRIMARY KEY (`id`), KEY `idx-admin-audit-user-created` (`user_id`,`created_at`), KEY `idx-admin-audit-route-created` (`route`,`created_at`), CONSTRAINT `fk-admin-audit-user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            'ALTER TABLE `tbl_faqs` ADD COLUMN `status` tinyint(1) NOT NULL DEFAULT 1, ADD COLUMN `sort_order` int NOT NULL DEFAULT 0',
            'CREATE INDEX `idx-faq-status-order` ON `tbl_faqs` (`status`,`sort_order`)',
        );
        foreach (['viewAudit' => 'مشاهده گزارش فعالیت مدیران', 'exportData' => 'خروجی داده‌ها', 'manageSystem' => 'مدیریت عملیات سیستم', 'manageBackup' => 'مدیریت پشتیبان‌گیری'] as $name => $description) {
            MigrationSupport::addAuthItem($db, $name, 2, $description);
        }
        foreach (['viewAudit', 'exportData', 'manageSystem'] as $name) {
            MigrationSupport::addChild($db, 'admin', $name);
        }
        MigrationSupport::addChild($db, 'superAdmin', 'manageBackup');
    }

    public static function up_m260824_000006_create_blog_tags(PDO $db): void
    {
        $o = self::OPTIONS;
        self::run(
            $db,
            "CREATE TABLE `blog_tag` (`id` int unsigned NOT NULL AUTO_INCREMENT, `name` varchar(80) NOT NULL, `slug` varchar(80) NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `slug` (`slug`)) $o",
            "CREATE TABLE `blog_post_tag` (`post_id` int unsigned NOT NULL, `tag_id` int unsigned NOT NULL, PRIMARY KEY (`post_id`,`tag_id`), KEY `idx-blog-post-tag-tag` (`tag_id`), CONSTRAINT `fk-blog-post-tag-post` FOREIGN KEY (`post_id`) REFERENCES `tbl_blog_post` (`id`) ON DELETE CASCADE ON UPDATE CASCADE, CONSTRAINT `fk-blog-post-tag-tag` FOREIGN KEY (`tag_id`) REFERENCES `blog_tag` (`id`) ON DELETE CASCADE ON UPDATE CASCADE) $o",
        );
    }

    public static function up_m260824_000007_create_visitor_analytics(PDO $db): void
    {
        $o = self::OPTIONS;
        self::run(
            $db,
            "CREATE TABLE `visitor_daily` (`visit_date` date NOT NULL, `page_views` bigint unsigned NOT NULL DEFAULT 0, `visitors` bigint unsigned NOT NULL DEFAULT 0, PRIMARY KEY (`visit_date`), KEY `idx-visitor-daily-views` (`visit_date`,`page_views`)) $o",
            "CREATE TABLE `visitor_country_daily` (`visit_date` date NOT NULL, `country_code` varchar(2) NOT NULL, `page_views` bigint unsigned NOT NULL DEFAULT 0, `visitors` bigint unsigned NOT NULL DEFAULT 0, PRIMARY KEY (`visit_date`,`country_code`), KEY `idx-visitor-country-views` (`visit_date`,`page_views`)) $o",
            "CREATE TABLE `visitor_page_daily` (`visit_date` date NOT NULL, `path` varchar(500) NOT NULL, `page_views` bigint unsigned NOT NULL DEFAULT 0, `visitors` bigint unsigned NOT NULL DEFAULT 0, PRIMARY KEY (`visit_date`,`path`), KEY `idx-visitor-page-views` (`visit_date`,`page_views`)) $o",
            "CREATE TABLE `visitor_unique` (`visit_date` date NOT NULL, `visitor_hash` char(64) NOT NULL, `dimension_type` varchar(12) NOT NULL, `dimension_value` varchar(500) NOT NULL, PRIMARY KEY (`visit_date`,`visitor_hash`,`dimension_type`,`dimension_value`)) $o",
        );
        MigrationSupport::addAuthItem($db, 'viewAnalytics', 2, 'مشاهده آمار تجمیعی بازدیدکنندگان');
        MigrationSupport::addChild($db, 'admin', 'viewAnalytics');
    }

    public static function up_m260825_000001_standardize_database_names(PDO $db): void
    {
        $tables = [
            'tbl_blog_category' => 'blog_category',
            'tbl_blog_post' => 'blog_post',
            'tbl_carousel' => 'carousel',
            'tbl_contact_us' => 'contact_submission',
            'tbl_faqs' => 'faq',
            'tbl_log' => 'login_attempt',
            'tbl_opportunity' => 'opportunity_submission',
            'tbl_order' => 'order_submission',
            'tbl_sample' => 'portfolio_item',
            'tbl_setting' => 'site_setting',
        ];
        foreach ($tables as $old => $new) {
            $db->exec('RENAME TABLE `' . $old . '` TO `' . $new . '`');
        }
        $columns = [
            'blog_category' => ['createDatetime' => 'created_at'],
            'blog_post' => ['keyWord' => 'keywords', 'createDatetime' => 'created_at'],
            'carousel' => ['order_num' => 'sort_order'],
            'contact_submission' => ['phoneNumber' => 'phone_number', 'createDateTime' => 'created_at'],
            'faq' => ['userId' => 'user_id', 'respons' => 'answer', 'createDateTime' => 'created_at'],
            'login_attempt' => ['user' => 'username', 'userAgent' => 'user_agent', 'createDateTime' => 'created_at'],
            'opportunity_submission' => ['phoneNumber' => 'phone_number', 'createDateTime' => 'created_at'],
            'order_submission' => ['phoneNumber' => 'phone_number', 'createDateTime' => 'created_at'],
            'portfolio_item' => ['url_link' => 'link_url', 'url_display_name' => 'link_label', 'createDateTime' => 'created_at'],
            'site_setting' => ['updateDateTime' => 'updated_at'],
        ];
        foreach ($columns as $table => $renames) {
            foreach ($renames as $old => $new) {
                $db->exec('ALTER TABLE `' . $table . '` RENAME COLUMN `' . $old . '` TO `' . $new . '`');
            }
        }
    }

    public static function up_m260825_000002_create_home_sections_and_dashboard_preferences(PDO $db): void
    {
        $o = self::OPTIONS;
        self::run(
            $db,
            "CREATE TABLE `home_section` (`id` int unsigned NOT NULL AUTO_INCREMENT, `type` varchar(32) NOT NULL DEFAULT 'content', `title` varchar(255) NOT NULL, `subtitle` varchar(500) DEFAULT NULL, `content` text, `sort_order` int NOT NULL DEFAULT 0, `status` tinyint(1) NOT NULL DEFAULT 1, `created_by` int unsigned DEFAULT NULL, `updated_by` int unsigned DEFAULT NULL, `created_at` int NOT NULL, `updated_at` int NOT NULL, PRIMARY KEY (`id`), KEY `idx-home-section-status-order` (`status`,`sort_order`), CONSTRAINT `fk-home-section-created-by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE, CONSTRAINT `fk-home-section-updated-by` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE) $o",
            "CREATE TABLE `dashboard_preference` (`user_id` int unsigned NOT NULL, `layout_json` text NOT NULL, `updated_at` int NOT NULL, PRIMARY KEY (`user_id`), CONSTRAINT `fk-dashboard-preference-user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE) $o",
        );
    }

    public static function up_m260831_000001_add_submission_read_state(PDO $db): void
    {
        $now = time();
        foreach (['contact_submission', 'order_submission', 'opportunity_submission'] as $table) {
            $db->exec("ALTER TABLE `$table` ADD COLUMN `read_at` int DEFAULT NULL");
            $db->exec("UPDATE `$table` SET `read_at` = $now");
            $db->exec("CREATE INDEX `idx-{$table}-read-created` ON `$table` (`read_at`,`created_at`)");
        }
    }

    public static function up_m260831_000002_add_carousel_content_controls(PDO $db): void
    {
        self::run(
            $db,
            "ALTER TABLE `carousel` ADD COLUMN `show_content` tinyint(1) NOT NULL DEFAULT 0 AFTER `text`, ADD COLUMN `eyebrow` varchar(128) NOT NULL DEFAULT '' AFTER `show_content`, ADD COLUMN `primary_button_label` varchar(128) NOT NULL DEFAULT '' AFTER `link`, ADD COLUMN `secondary_link` varchar(255) NOT NULL DEFAULT '' AFTER `primary_button_label`, ADD COLUMN `secondary_button_label` varchar(128) NOT NULL DEFAULT '' AFTER `secondary_link`",
        );
        $firstId = $db->query('SELECT id FROM carousel WHERE status = 1 ORDER BY sort_order, id LIMIT 1')->fetchColumn();
        if ($firstId !== false) {
            $statement = $db->prepare('UPDATE carousel SET show_content = 1 WHERE id = :id');
            $statement->execute([':id' => (int) $firstId]);
        }
    }

    public static function up_m260901_000001_enforce_unique_site_setting_type(PDO $db): void
    {
        $duplicates = $db->query('SELECT type FROM site_setting GROUP BY type HAVING COUNT(*) > 1')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($duplicates as $type) {
            $keep = $db->prepare('SELECT MAX(id) FROM site_setting WHERE type = :type');
            $keep->execute([':type' => $type]);
            $keepId = (int) $keep->fetchColumn();
            $delete = $db->prepare('DELETE FROM site_setting WHERE type = :type AND id <> :id');
            $delete->execute([':type' => $type, ':id' => $keepId]);
        }
        self::run(
            $db,
            'ALTER TABLE `site_setting` DROP INDEX `idx-setting-type`',
            'ALTER TABLE `site_setting` ADD UNIQUE KEY `uq-site-setting-type` (`type`)',
        );
    }

    public static function up_m260908_000001_add_user_profile_fields(PDO $db): void
    {
        self::run(
            $db,
            "ALTER TABLE `user` ADD COLUMN `full_name` varchar(160) DEFAULT NULL AFTER `username`, ADD COLUMN `avatar` varchar(255) DEFAULT NULL AFTER `email`, ADD COLUMN `job_title` varchar(120) DEFAULT NULL AFTER `avatar`, ADD COLUMN `phone` varchar(32) DEFAULT NULL AFTER `job_title`, ADD COLUMN `location` varchar(160) DEFAULT NULL AFTER `phone`, ADD COLUMN `website` varchar(255) DEFAULT NULL AFTER `location`, ADD COLUMN `bio` text AFTER `website`",
        );
    }

    public static function up_m260908_000002_repair_initial_administrator_role(PDO $db): void
    {
        MigrationSupport::repairSingleAdministrator($db, false);
    }

    public static function up_m260908_000003_cleanup_initial_administrator_roles(PDO $db): void
    {
        MigrationSupport::repairSingleAdministrator($db, true);
    }

    public static function up_m260912_000001_add_media_folders(PDO $db): void
    {
        self::run(
            $db,
            "ALTER TABLE `media` ADD COLUMN `folder` varchar(120) NOT NULL DEFAULT ''",
            'CREATE INDEX `idx-media-folder-created` ON `media` (`folder`,`created_at`)',
        );
    }

    public static function up_m260912_000002_optimize_public_content_indexes(PDO $db): void
    {
        self::run(
            $db,
            'CREATE INDEX `idx-portfolio-created-id` ON `portfolio_item` (`created_at`,`id`)',
            'CREATE INDEX `idx-blog-post-created-id` ON `blog_post` (`created_at`,`id`)',
            'CREATE INDEX `idx-blog-post-category-created-id` ON `blog_post` (`category_id`,`created_at`,`id`)',
            'ALTER TABLE `carousel` DROP INDEX `idx-carousel-status-order`, ADD INDEX `idx-carousel-status-order` (`status`,`sort_order`,`id`)',
            'ALTER TABLE `faq` DROP INDEX `idx-faq-status-order`, ADD INDEX `idx-faq-status-order` (`status`,`sort_order`,`id`)',
            'ALTER TABLE `home_section` DROP INDEX `idx-home-section-status-order`, ADD INDEX `idx-home-section-status-order` (`status`,`sort_order`,`id`)',
            'ALTER TABLE `menu_item` DROP INDEX `idx-menu-item-location-status-order`, ADD INDEX `idx-menu-item-location-status-order` (`location`,`status`,`sort_order`,`id`)',
        );
    }

    public static function up_m260920_000001_add_resume_download_permission(PDO $db): void
    {
        MigrationSupport::addAuthItem($db, 'downloadResumes', 2, 'دانلود رزومه درخواست‌های استخدامی');
        MigrationSupport::addChild($db, 'admin', 'downloadResumes');
    }
}
