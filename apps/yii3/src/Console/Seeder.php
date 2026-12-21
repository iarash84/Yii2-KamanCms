<?php

declare(strict_types=1);

namespace Kaman\Yii3\Console;

use Kaman\Yii3\Auth\PasswordService;
use PDO;
use RuntimeException;
use Throwable;

/** Native installer seed. It adds missing data only and never overwrites existing site content. */
final class Seeder
{
    public function __construct(
        private readonly PDO $db,
        private readonly string $rootPath,
    ) {
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function run(bool $demo = true): void
    {
        $password = (string) getenv('ADMIN_PASSWORD');
        $this->db->beginTransaction();
        try {
            $userId = $this->seedAdmin($password);
            $this->seedSettings($userId);
            if ($demo) {
                $this->seedDemoContent($userId);
                $this->seedCompleteDemoData($userId);
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function seedAdmin(string $password): int
    {
        $username = getenv('ADMIN_USERNAME') ?: 'admin';
        $email = getenv('ADMIN_EMAIL') ?: 'admin@example.com';
        $statement = $this->db->prepare('SELECT id FROM user WHERE username = :username LIMIT 1');
        $statement->execute([':username' => $username]);
        $existing = $statement->fetchColumn();
        if ($existing !== false) {
            if ($password !== '') {
                PasswordService::assertPassword($password);
                $update = $this->db->prepare(
                    'UPDATE user SET password_hash = :hash, auth_key = :key, updated_at = :time WHERE id = :id',
                );
                $update->execute([
                    ':hash' => PasswordService::hash($password),
                    ':key' => PasswordService::randomKey(),
                    ':time' => time(),
                    ':id' => (int) $existing,
                ]);
            }
            return (int) $existing;
        }
        PasswordService::assertPassword($password);
        $now = time();
        $insert = $this->db->prepare(
            'INSERT INTO user (username, auth_key, password_hash, email, status, created_at, updated_at) '
            . 'VALUES (:username, :key, :hash, :email, 10, :created, :updated)',
        );
        $insert->execute([
            ':username' => $username,
            ':key' => PasswordService::randomKey(),
            ':hash' => PasswordService::hash($password),
            ':email' => $email,
            ':created' => $now,
            ':updated' => $now,
        ]);
        $userId = (int) $this->db->lastInsertId();
        $role = $this->db->query("SELECT name FROM auth_item WHERE name = 'superAdmin' AND type = 1")->fetchColumn();
        if ($role === false) {
            throw new RuntimeException('RBAC migration has not been applied.');
        }
        $assign = $this->db->prepare('INSERT INTO auth_assignment (item_name, user_id, created_at) VALUES (:role, :id, :time)');
        $assign->execute([':role' => 'superAdmin', ':id' => $userId, ':time' => $now]);
        return $userId;
    }

    private function seedSettings(int $userId): void
    {
        $settings = [
            'CompanyName' => 'وب‌سایت من',
            'Address' => 'نشانی شرکت',
            'Email' => getenv('ADMIN_EMAIL') ?: 'admin@example.com',
            'PhoneNumber' => '',
            'FaxNumber' => '',
            'PostalCode' => '',
            'WorkingHours' => 'شنبه تا چهارشنبه، ۸ تا ۱۷',
            'About' => '<p>متن معرفی مجموعه را از پنل مدیریت ویرایش کنید.</p>',
            'Opportunity' => '<p>برای همکاری با ما فرم زیر را تکمیل کنید.</p>',
        ];
        foreach ($settings as $type => $content) {
            if (!$this->exists('site_setting', 'type', $type)) {
                $this->insert('site_setting', ['user_id' => $userId, 'type' => $type, 'content' => $content]);
            }
        }
    }

    private function seedDemoContent(int $userId): void
    {
        if (!$this->exists('blog_category', 'title', 'اخبار')) {
            $this->insert('blog_category', ['user_id' => $userId, 'title' => 'اخبار']);
        }
        $categoryId = $this->scalar('SELECT id FROM blog_category WHERE title = :value LIMIT 1', ['value' => 'اخبار']);
        if ($categoryId !== null && !$this->exists('blog_post', 'title', 'شروع به کار وب‌سایت')) {
            $this->insert('blog_post', [
                'user_id' => $userId, 'category_id' => (int) $categoryId,
                'title' => 'شروع به کار وب‌سایت',
                'description' => '<p>این نوشته نمونه است و می‌توانید آن را حذف یا ویرایش کنید.</p>',
                'content' => '<p>نصب وب‌سایت با موفقیت انجام شد.</p>',
                'keywords' => 'نمونه,نصب',
            ]);
        }
        $portfolio = [
            ['title' => 'پلتفرم تحلیل داده', 'content' => '<p>داشبورد مدیریتی برای پایش شاخص‌های کلیدی و گزارش‌های عملیاتی.</p>', 'image' => 'img/portfolio/analytics-platform.webp', 'link_label' => 'مشاهده جزئیات پروژه'],
            ['title' => 'همراه‌بانک سازمانی', 'content' => '<p>تجربه امن و ساده بانکداری همراه برای مشتریان حقیقی و سازمانی.</p>', 'image' => 'img/portfolio/mobile-banking.webp', 'link_label' => 'مشاهده جزئیات پروژه'],
            ['title' => 'فروشگاه آنلاین', 'content' => '<p>تجربه خرید یکپارچه و سریع برای دسکتاپ، تبلت و موبایل.</p>', 'image' => 'img/portfolio/commerce-experience.webp', 'link_label' => 'مشاهده جزئیات پروژه'],
        ];
        foreach ($portfolio as $item) {
            if (!$this->exists('portfolio_item', 'title', $item['title'])) {
                $this->insert('portfolio_item', $item + ['user_id' => $userId, 'link_url' => '#']);
            }
        }
        $carouselTitle = 'راهکارهای دیجیتال قابل اعتماد';
        $carouselExists = $this->scalar(
            'SELECT id FROM carousel WHERE title = :title OR image = :image LIMIT 1',
            ['title' => $carouselTitle, 'image' => 'img/portfolio/hero-studio.webp'],
        );
        if ($carouselExists === null) {
            $this->insert('carousel', [
                'user_id' => $userId, 'image' => 'img/portfolio/hero-studio.webp', 'link' => '',
                'primary_button_label' => '', 'secondary_link' => '', 'secondary_button_label' => '',
                'title' => $carouselTitle,
                'text' => '<p>طراحی و توسعه محصولاتی که برای رشد کسب‌وکار ساخته شده‌اند.</p>',
                'show_content' => 1, 'eyebrow' => '', 'sort_order' => 1, 'status' => 1,
            ]);
        }
    }

    private function seedCompleteDemoData(int $userId): void
    {
        $now = time();
        $sections = [
            ['features', 'خدماتی برای رشد پایدار', 'از ایده تا محصول قابل اعتماد', '<p>راهکارهای ما بر تجربه کاربر، امنیت و نگهداری‌پذیری تمرکز دارند.</p>', 10],
            ['stats', 'اعتماد در یک نگاه', 'دستاوردهای مجموعه', '<p>آمار این بخش به‌صورت خودکار از محتوای سایت محاسبه می‌شود.</p>', 20],
            ['portfolio', 'منتخب نمونه‌کارها', 'پروژه‌های اخیر', '<p>نگاهی کوتاه به تازه‌ترین تجربه‌های طراحی و توسعه ما.</p>', 30],
            ['posts', 'از وبلاگ', 'تازه‌ترین نوشته‌ها', '<p>دانش و تجربه‌های کاربردی تیم را دنبال کنید.</p>', 40],
            ['faqs', 'پاسخ‌های کوتاه و روشن', 'سؤالات متداول', '', 50],
            ['cta', 'برای شروع آماده‌اید؟', 'همکاری با ما', '<p>درباره هدف و نیاز پروژه صحبت کنیم و مسیر مناسب را پیدا کنیم.</p>', 60],
        ];
        foreach ($sections as [$type, $title, $subtitle, $content, $order]) {
            if (!$this->exists('home_section', 'type', $type)) {
                $this->insert('home_section', [
                    'type' => $type, 'title' => $title, 'subtitle' => $subtitle, 'content' => $content,
                    'sort_order' => $order, 'status' => 1, 'created_by' => $userId, 'updated_by' => $userId,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        $media = [
            'img/portfolio/analytics-platform.webp' => ['analytics-platform.webp', 'داشبورد تحلیل داده'],
            'img/portfolio/mobile-banking.webp' => ['mobile-banking.webp', 'همراه بانک سازمانی'],
            'img/portfolio/commerce-experience.webp' => ['commerce-experience.webp', 'فروشگاه آنلاین'],
            'img/portfolio/hero-studio.webp' => ['hero-studio.webp', 'استودیوی طراحی دیجیتال'],
        ];
        foreach ($media as $path => [$name, $alt]) {
            if (!$this->exists('media', 'path', $path)) {
                $file = $this->rootPath . '/public/' . $path;
                $this->insert('media', [
                    'path' => $path, 'original_name' => $name, 'mime_type' => 'image/webp',
                    'extension' => 'webp', 'size' => is_file($file) ? filesize($file) : 0,
                    'alt_text' => $alt, 'created_by' => $userId, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        if (!$this->exists('page', 'slug', 'services')) {
            $this->insert('page', [
                'title' => 'خدمات ما', 'slug' => 'services',
                'summary' => 'راهکارهای طراحی، توسعه و بهینه‌سازی محصولات دیجیتال.',
                'content' => '<h2>راهکار متناسب با کسب‌وکار شما</h2><p>از تحلیل نیاز تا طراحی و توسعه، در کنار تیم شما هستیم.</p>',
                'status' => 'published', 'seo_title' => 'خدمات طراحی و توسعه وب',
                'seo_description' => 'معرفی خدمات طراحی تجربه کاربری و توسعه نرم‌افزار.',
                'seo_keywords' => 'طراحی وب,توسعه نرم‌افزار', 'robots' => 'index,follow',
                'created_by' => $userId, 'updated_by' => $userId, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        foreach (
            [
            ['خانه', '/', 'main', 10], ['وبلاگ', '/blog', 'main', 20],
            ['نمونه‌کارها', '/sample', 'main', 30], ['خدمات', '/services', 'main', 40],
            ['درباره ما', '/about', 'footer', 10], ['تماس با ما', '/contact', 'footer', 20],
            ['سؤالات متداول', '/faqs', 'footer', 30],
            ] as [$label, $url, $location, $order]
        ) {
            $check = $this->scalar(
                'SELECT id FROM menu_item WHERE label = :label AND location = :location LIMIT 1',
                ['label' => $label, 'location' => $location],
            );
            if ($check === null) {
                $this->insert('menu_item', [
                    'label' => $label, 'url' => $url, 'location' => $location, 'target' => '_self',
                    'sort_order' => $order, 'status' => 1, 'created_by' => $userId,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        foreach (
            [
            ['چطور می‌توانم درخواست خدمات ثبت کنم؟', 'از صفحه درخواست خدمات، مشخصات و جزئیات نیاز خود را ارسال کنید تا کارشناسان با شما تماس بگیرند.'],
            ['زمان پاسخ‌گویی چقدر است؟', 'در روزهای کاری معمولاً کمتر از یک روز کاری پاسخ می‌دهیم.'],
            ['آیا خدمات پشتیبانی ارائه می‌شود؟', 'بله، شرایط پشتیبانی متناسب با نوع پروژه در قرارداد مشخص می‌شود.'],
            ] as $index => [$question, $answer]
        ) {
            if (!$this->exists('faq', 'question', $question)) {
                $this->insert('faq', [
                    'user_id' => $userId, 'question' => $question, 'answer' => $answer,
                    'status' => 1, 'sort_order' => ($index + 1) * 10,
                ]);
            }
        }
        $postId = $this->scalar('SELECT id FROM blog_post ORDER BY id ASC LIMIT 1');
        foreach (['فناوری' => 'technology', 'طراحی' => 'design'] as $name => $slug) {
            $tagId = $this->scalar('SELECT id FROM blog_tag WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
            if ($tagId === null) {
                $this->insert('blog_tag', ['name' => $name, 'slug' => $slug]);
                $tagId = (int) $this->db->lastInsertId();
            }
            if (
                $postId !== null && $this->scalar(
                    'SELECT 1 FROM blog_post_tag WHERE post_id = :post AND tag_id = :tag LIMIT 1',
                    ['post' => (int) $postId, 'tag' => (int) $tagId],
                ) === null
            ) {
                $this->insert('blog_post_tag', ['post_id' => (int) $postId, 'tag_id' => (int) $tagId]);
            }
        }
        foreach (
            [
            ['contact_submission', ['name' => 'کاربر نمونه', 'phone_number' => '02100000000', 'email' => 'contact@example.com', 'subject' => 'درخواست مشاوره', 'body' => 'برای بازطراحی وب‌سایت به مشاوره نیاز دارم.']],
            ['order_submission', ['name' => 'شرکت نمونه', 'company' => 'راهکار نو', 'phone_number' => '02100000001', 'website' => 'https://example.com', 'email' => 'order@example.com', 'description' => 'طراحی و توسعه وب‌سایت شرکتی.']],
            ['opportunity_submission', ['name' => 'متقاضی نمونه', 'phone_number' => '09120000000', 'email' => 'career@example.com']],
            ] as [$table, $data]
        ) {
            if (!$this->exists($table, 'email', $data['email'])) {
                $this->insert($table, $data);
            }
        }
        foreach (['Instagram' => 'https://instagram.com/example', 'Linkedin' => 'https://linkedin.com/company/example', 'Telegram' => 'https://t.me/example'] as $type => $content) {
            if (!$this->exists('site_setting', 'type', $type)) {
                $this->insert('site_setting', ['user_id' => $userId, 'type' => $type, 'content' => $content]);
            }
        }
        if ((int) $this->db->query('SELECT COUNT(*) FROM visitor_daily')->fetchColumn() === 0) {
            $this->seedVisitorAnalytics();
        }
    }

    private function seedVisitorAnalytics(): void
    {
        $countries = ['IR' => 58, 'US' => 15, 'DE' => 10, 'CA' => 7, 'TR' => 6, 'AE' => 4];
        $pages = ['/fa' => 34, '/fa/blog' => 24, '/fa/sample' => 18, '/fa/services' => 12, '/fa/contact' => 8, '/en' => 4];
        for ($offset = 29; $offset >= 0; --$offset) {
            $date = gmdate('Y-m-d', strtotime('-' . $offset . ' days'));
            $factor = 0.72 + ((29 - $offset) / 100) + (($offset % 5) / 25);
            $views = (int) round(110 * $factor);
            $visitors = (int) round($views * 0.62);
            $this->upsertAggregate('visitor_daily', ['visit_date' => $date], $views, $visitors);
            foreach ($countries as $code => $share) {
                $countryViews = max(1, (int) round($views * $share / 100));
                $this->upsertAggregate('visitor_country_daily', ['visit_date' => $date, 'country_code' => $code], $countryViews, (int) round($countryViews * 0.65));
            }
            foreach ($pages as $path => $share) {
                $pageViews = max(1, (int) round($views * $share / 100));
                $this->upsertAggregate('visitor_page_daily', ['visit_date' => $date, 'path' => $path], $pageViews, (int) round($pageViews * 0.7));
            }
        }
    }

    private function upsertAggregate(string $table, array $key, int $views, int $visitors): void
    {
        $values = $key + ['page_views' => $views, 'visitors' => $visitors];
        $this->insertOrUpdate($table, $values, $key, ['page_views' => $views, 'visitors' => $visitors]);
    }

    private function exists(string $table, string $column, string|int $value): bool
    {
        return $this->scalar('SELECT 1 FROM `' . $table . '` WHERE `' . $column . '` = :value LIMIT 1', ['value' => $value]) !== null;
    }

    private function scalar(string $sql, array $parameters = []): mixed
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        $value = $statement->fetchColumn();
        return $value === false ? null : $value;
    }

    private function insert(string $table, array $row): void
    {
        $columns = array_keys($row);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES (:'
            . implode(', :', $columns) . ')';
        $statement = $this->db->prepare($sql);
        foreach ($row as $column => $value) {
            $statement->bindValue(':' . $column, $value);
        }
        $statement->execute();
    }

    private function insertOrUpdate(string $table, array $row, array $key, array $update): void
    {
        $columns = array_keys($row);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES (:'
            . implode(', :', $columns) . ') ON DUPLICATE KEY UPDATE ';
        $sets = [];
        foreach ($update as $column => $value) {
            $sets[] = '`' . $column . '` = VALUES(`' . $column . '`)';
            $row[$column] = $value;
        }
        $statement = $this->db->prepare($sql . implode(', ', $sets));
        foreach ($row as $column => $value) {
            $statement->bindValue(':' . $column, $value);
        }
        $statement->execute();
    }
}
