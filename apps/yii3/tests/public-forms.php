<?php

declare(strict_types=1);

define('STAGE05_HELPERS_ONLY', true);
require __DIR__ . '/contract.php';

function stage09CreateSchema(PDO $db, string $database): void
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
    UNIQUE KEY `uq-stage09-setting-type` (`type`)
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
        $db->exec(sprintf($sql, $database));
    }
}

function stage09Insert(PDO $db, string $database, string $table, array $values): void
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

function stage09UpdateSetting(PDO $db, string $database, string $key, string $value): void
{
    $statement = $db->prepare('UPDATE `' . $database . '`.`system_setting` SET `value` = :value WHERE `key` = :key');
    $statement->execute([':value' => $value, ':key' => $key]);
}

function stage09Seed(PDO $db, string $database): void
{
    $now = time();
    $settings = [
        'CompanyName' => 'نمونهٔ کمان',
        'Address' => 'آدرس آزمایشی',
        'Email' => 'stage09@example.invalid',
        'PhoneNumber' => '+1 555 0109',
        'About' => '<p>دربارهٔ آزمایشی</p>',
        'Opportunity' => '<p>متن معرفی <strong>همکاری</strong></p><script>stage09_intro_script()</script>',
    ];
    foreach ($settings as $type => $content) {
        stage09Insert($db, $database, 'site_setting', [
            'user_id' => 1,
            'type' => $type,
            'content' => $content,
            'updated_at' => gmdate('Y-m-d H:i:s', $now),
        ]);
    }
    $systemSettings = [
        'date_calendar' => 'jalali',
        'notification_email' => 'stage09-notify@example.invalid',
        'notify_admins' => '0',
        'notify_contact' => '1',
        'notify_order' => '1',
        'notify_opportunity' => '1',
        'mail_file_transport' => '1',
        'mail_from_email' => 'stage09-from@example.invalid',
        'mail_from_name' => 'Stage09 Sender',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_username' => '',
        'smtp_password' => '',
        'smtp_encryption' => 'tls',
    ];
    foreach ($systemSettings as $key => $value) {
        stage09Insert($db, $database, 'system_setting', [
            'key' => $key,
            'value' => $value,
            'is_secret' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
    foreach ([
        [1, null, 'خانه', '/', 'main', 1, 1],
        [2, null, 'تماس', '/contact', 'main', 2, 1],
    ] as [$id, $parent, $label, $url, $location, $order, $status]) {
        stage09Insert($db, $database, 'menu_item', [
            'id' => $id,
            'parent_id' => $parent,
            'label' => $label,
            'url' => $url,
            'location' => $location,
            'target' => '_self',
            'sort_order' => $order,
            'status' => $status,
            'created_by' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

function stage09Check(array &$checks, string $name, bool $passed, array $details = []): void
{
    $checks[] = ['name' => $name, 'passed' => $passed, 'details' => $details];
    if (!$passed) {
        throw new RuntimeException(
            'Stage 09 assertion failed: ' . $name . ' ' . json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }
}

function stage09AsciiDigits(string $value): string
{
    return strtr($value, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

function stage09LocationPath(array $response): string
{
    $location = $response['headers']['location'][0] ?? '';
    $path = parse_url($location, PHP_URL_PATH);

    return is_string($path) && $path !== '' ? $path : $location;
}

function stage09Count(PDO $db, string $database, string $table): int
{
    return (int) $db->query("SELECT COUNT(*) FROM `$database`.`$table`")->fetchColumn();
}

function stage09LastRow(PDO $db, string $database, string $table): array
{
    $row = $db->query("SELECT * FROM `$database`.`$table` ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

    return is_array($row) ? $row : [];
}

function stage09ResetRateLimit(string $runtime, string $target): void
{
    $directory = rtrim($runtime, '/\\') . ($target === 'yii2' ? '/cache' : '/yii3-cache');
    if (is_dir($directory)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
    }
    if (!is_dir($directory)) {
        @mkdir($directory, 0700, true);
    }
}

function stage09MailFiles(string $directory): array
{
    $files = glob(rtrim($directory, '/\\') . '/*.eml') ?: [];
    sort($files);

    return $files;
}

function stage09ParseMail(string $file): array
{
    $raw = (string) file_get_contents($file);
    $parts = preg_split("/\r?\n\r?\n/", $raw, 2);
    $headerBlock = $parts[0] ?? '';
    $body = $parts[1] ?? '';
    $headers = [];
    $current = '';
    foreach (preg_split("/\r?\n/", $headerBlock) ?: [] as $line) {
        if (preg_match('/^[ \t]/', $line) && $current !== '') {
            $headers[$current] .= ' ' . trim($line);
        } elseif (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $current = strtolower(trim($name));
            $headers[$current] = trim($value);
        }
    }
    $encoding = strtolower($headers['content-transfer-encoding'] ?? '');
    if ($encoding === 'quoted-printable') {
        $decoded = quoted_printable_decode($body);
    } elseif ($encoding === 'base64') {
        $decodedBody = base64_decode(preg_replace('/\s+/', '', $body) ?? '', true);
        $decoded = is_string($decodedBody) ? $decodedBody : $body;
    } else {
        $decoded = $body;
    }
    $to = $headers['to'] ?? '';
    if (preg_match('/<([^>]+)>/', $to, $match)) {
        $to = $match[1];
    }
    $subject = $headers['subject'] ?? '';
    if (function_exists('iconv_mime_decode')) {
        $decodedSubject = iconv_mime_decode($subject, 0, 'UTF-8');
        if (is_string($decodedSubject) && $decodedSubject !== '') {
            $subject = $decodedSubject;
        }
    }

    return [
        'file' => basename($file),
        'to' => strtolower(trim($to)),
        'subject' => $subject,
        'body' => str_replace("\r\n", "\n", $decoded),
    ];
}

function stage09NewMails(string $directory, array $before): array
{
    $new = [];
    foreach (array_diff(stage09MailFiles($directory), $before) as $file) {
        $new[] = stage09ParseMail($file);
    }

    return $new;
}

function stage09FindMarkerInTree(string $directory, string $marker): array
{
    if (!is_dir($directory)) {
        return [];
    }
    $found = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
    );
    foreach ($iterator as $item) {
        if (!$item->isFile() || $item->getSize() > 8 * 1024 * 1024) {
            continue;
        }
        $contents = @file_get_contents($item->getPathname());
        if (is_string($contents) && str_contains($contents, $marker)) {
            $found[] = str_replace('\\', '/', $item->getPathname());
        }
    }

    return $found;
}

function stage09StorageSnapshot(string $directory): array
{
    if (!is_dir($directory)) {
        return [];
    }
    $entries = [];
    foreach (new DirectoryIterator($directory) as $item) {
        if ($item->isDot()) {
            continue;
        }
        $entries[] = $item->getFilename() . ':' . $item->getSize();
    }
    sort($entries);

    return $entries;
}

function stage09CaptchaAnswer(string $target, string $html): string
{
    if ($target === 'yii2') {
        return 'testme';
    }
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $document->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) {
        throw new RuntimeException('Yii3 form HTML is not parseable.');
    }
    $nodes = (new DOMXPath($document))->query('//*[@id="captcha-question"]');
    $question = $nodes !== false && $nodes->length > 0 ? (string) $nodes->item(0)->textContent : '';
    $question = stage09AsciiDigits($question);
    if (!preg_match('/(\d+)\s*\+\s*(\d+)/', $question, $match)) {
        throw new RuntimeException('Unable to parse the Yii3 CAPTCHA question: ' . $question);
    }

    return (string) ((int) $match[1] + (int) $match[2]);
}

final class Stage09Client
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $cookieFile,
    ) {
        file_put_contents($this->cookieFile, '');
    }

    public function get(string $path): array
    {
        return $this->send('GET', $path, null);
    }

    public function post(string $path, array $form): array
    {
        return $this->send('POST', $path, $form);
    }

    public function multipart(string $path, array $fields, ?array $file = null): array
    {
        $payload = $fields;
        if ($file !== null) {
            $payload[$file['field']] = new CURLFile($file['path'], $file['mime'], $file['name']);
        }

        return $this->send('POST', $path, $payload, true);
    }

    private function send(string $method, string $path, ?array $payload, bool $multipart = false): array
    {
        $responseHeaders = [];
        $handle = curl_init($this->baseUrl . $path);
        $headers = ['User-Agent: stage09-forms-fixture/1.0'];
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_COOKIEJAR => $this->cookieFile,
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
                $headers[] = 'Expect:';
                curl_setopt($handle, CURLOPT_POSTFIELDS, $payload);
            } else {
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
                curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($payload));
            }
        }
        curl_setopt($handle, CURLOPT_HTTPHEADER, $headers);
        $body = curl_exec($handle);
        if ($body === false) {
            $message = curl_error($handle);
            curl_close($handle);
            throw new RuntimeException('Stage 09 loopback HTTP request failed: ' . $message);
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

function stage09RunTarget(
    string $name,
    string $baseUrl,
    string $cookiePath,
    PDO $adminDb,
    string $database,
    string $seedPassword,
    string $runtime,
    string $repositoryRoot,
): array {
    $checks = [];
    $facts = [];
    $client = new Stage09Client($baseUrl, $cookiePath);
    $other = $name === 'yii2' ? 'yii3' : 'yii2';
    $mailDir = $runtime . '/mail';
    $resumeDir = $name === 'yii2' ? $runtime . '/storage/resumes' : $runtime . '/resumes';
    $logFile = $name === 'yii2' ? $runtime . '/logs/app.log' : $runtime . '/logs/stage05.log';
    $captcha = static function (string $html) use ($name): string {
        return stage09CaptchaAnswer($name, $html);
    };
    $formPage = static function (Stage09Client $http, string $path) use ($captcha): array {
        $page = $http->get($path);
        if ($page['status'] !== 200) {
            throw new RuntimeException('GET ' . $path . ' returned ' . $page['status']);
        }
        return [
            'csrf' => stage05CsrfToken($page),
            'answer' => $captcha($page['body']),
            'body' => $page['body'],
        ];
    };
    $filesInDirectory = static function (string $directory): array {
        if (!is_dir($directory)) {
            return [];
        }
        $names = [];
        foreach (new DirectoryIterator($directory) as $item) {
            if ($item->isFile()) {
                $names[] = $item->getFilename();
            }
        }
        sort($names);

        return $names;
    };
    $contactFields = [
        'name' => 'Contact Stage09',
        'email' => 'contact-stage09@example.invalid',
        'phoneNumber' => '۰۹۱۲ ۳۴۵ ۶۷۸۹',
        'subject' => 'Stage09 contact subject',
        'body' => 'Stage09 contact body',
    ];
    $orderFields = [
        'name' => 'Order Stage09',
        'email' => 'order-stage09@example.invalid',
        'company' => '  Company Stage09  ',
        'phoneNumber' => '+1 (555) 010-9090',
        'website' => 'example.invalid/order-path',
        'description' => 'Stage09 order description',
    ];
    $opportunityFields = [
        'name' => 'Opportunity Stage09',
        'email' => 'opportunity-stage09@example.invalid',
        'phoneNumber' => '۰۹۱۲ ۰۰۰ ۰۰۰۰',
    ];

    // A. Routes and markup.
    foreach ([
        '/fa/contact', '/en/contact', '/contact',
        '/fa/order', '/en/order', '/order',
        '/fa/opportunity', '/en/opportunity', '/opportunity',
    ] as $path) {
        $response = $client->get($path);
        stage09Check($checks, $name . '.route.' . str_replace('/', '-', trim($path, '/')), $response['status'] === 200, [
            'path' => $path,
            'status' => $response['status'],
        ]);
    }
    if ($name === 'yii3') {
        foreach (['/site/contact', '/site/order', '/site/opportunity'] as $path) {
            $response = $client->get($path);
            stage09Check($checks, $name . '.route.legacy.' . trim($path, '/'), $response['status'] === 200, [
                'status' => $response['status'],
            ]);
        }
    }
    $contactPage = $client->get('/fa/contact');
    $contactMarkup = true;
    foreach (['ContactForm[name]', 'ContactForm[phoneNumber]', 'ContactForm[email]', 'ContactForm[subject]', 'ContactForm[body]', 'ContactForm[verifyCode]', '_csrf'] as $field) {
        $contactMarkup = $contactMarkup && str_contains($contactPage['body'], 'name="' . $field . '"');
    }
    stage09Check($checks, $name . '.markup.contact', $contactMarkup
        && str_contains($contactPage['body'], 'id="captcha-question"')
        && str_contains($contactPage['body'], 'id="contact-form"'), [
        'status' => $contactPage['status'],
    ]);
    $orderPage = $client->get('/fa/order');
    $orderMarkup = true;
    foreach (['OrderForm[name]', 'OrderForm[phoneNumber]', 'OrderForm[company]', 'OrderForm[website]', 'OrderForm[email]', 'OrderForm[description]', 'OrderForm[verifyCode]', '_csrf'] as $field) {
        $orderMarkup = $orderMarkup && str_contains($orderPage['body'], 'name="' . $field . '"');
    }
    stage09Check($checks, $name . '.markup.order', $orderMarkup && str_contains($orderPage['body'], 'id="captcha-question"'));
    $opportunityPage = $client->get('/fa/opportunity');
    $opportunityMarkup = true;
    foreach (['OpportunityForm[name]', 'OpportunityForm[phoneNumber]', 'OpportunityForm[email]', 'OpportunityForm[resume]', 'OpportunityForm[verifyCode]', '_csrf'] as $field) {
        $opportunityMarkup = $opportunityMarkup && str_contains($opportunityPage['body'], 'name="' . $field . '"');
    }
    stage09Check($checks, $name . '.markup.opportunity', $opportunityMarkup
        && str_contains($opportunityPage['body'], 'enctype="multipart/form-data"')
        && str_contains($opportunityPage['body'], 'accept="application/pdf"')
        && str_contains($opportunityPage['body'], 'id="captcha-question"'), [
        'status' => $opportunityPage['status'],
    ]);
    stage09Check($checks, $name . '.opportunity.intro-sanitized', str_contains($opportunityPage['body'], '<strong>همکاری</strong>')
        && !str_contains($opportunityPage['body'], 'stage09_intro_script'));
    $englishOrder = $client->get('/en/order');
    stage09Check($checks, $name . '.markup.en-order', $englishOrder['status'] === 200
        && str_contains($englishOrder['body'], 'dir="ltr"')
        && !str_contains($englishOrder['body'], 'dir="rtl"'), [
        'status' => $englishOrder['status'],
    ]);

    // B. CSRF missing/invalid on all three forms, including multipart upload.
    stage09ResetRateLimit($runtime, $name);
    $resumeFixturePath = $runtime . '/stage09-fixture-resume.pdf';
    $resumeMarker = 'STAGE09_RESUME_MARKER_' . bin2hex(random_bytes(8));
    $resumeBytes = "%PDF-1.4\n% {$resumeMarker}\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
    file_put_contents($resumeFixturePath, $resumeBytes);
    $beforeContact = stage09Count($adminDb, $database, 'contact_submission');
    $beforeOrder = stage09Count($adminDb, $database, 'order_submission');
    $beforeOpportunity = stage09Count($adminDb, $database, 'opportunity_submission');
    $beforeMails = stage09MailFiles($mailDir);
    $beforeResumeFiles = $filesInDirectory($resumeDir);
    $csrfCases = [
        'contact.missing' => ['/fa/contact', null],
        'contact.invalid' => ['/fa/contact', 'invalid-stage09-csrf'],
        'order.missing' => ['/fa/order', null],
        'order.invalid' => ['/fa/order', 'invalid-stage09-csrf'],
    ];
    foreach ($csrfCases as $label => [$path, $token]) {
        $payload = [
            'ContactForm' => $contactFields + ['verifyCode' => 'testme'],
            'OrderForm' => $orderFields + ['verifyCode' => 'testme'],
        ];
        if ($token !== null) {
            $payload['_csrf'] = $token;
        }
        $response = $client->post($path, $payload);
        stage09Check($checks, $name . '.csrf.' . $label, $response['status'] >= 400 && $response['status'] < 500, [
            'status' => $response['status'],
        ]);
    }
    $multipartCsrf = $client->multipart('/fa/opportunity', [
        '_csrf' => 'invalid-stage09-csrf',
        'OpportunityForm[name]' => $opportunityFields['name'],
        'OpportunityForm[email]' => $opportunityFields['email'],
        'OpportunityForm[phoneNumber]' => $opportunityFields['phoneNumber'],
        'OpportunityForm[verifyCode]' => 'testme',
    ], [
        'field' => 'OpportunityForm[resume]',
        'path' => $resumeFixturePath,
        'mime' => 'application/pdf',
        'name' => 'stage09-resume.pdf',
    ]);
    stage09Check($checks, $name . '.csrf.opportunity.multipart-invalid', $multipartCsrf['status'] >= 400 && $multipartCsrf['status'] < 500, [
        'status' => $multipartCsrf['status'],
    ]);
    stage09Check($checks, $name . '.csrf.no-side-effects',
        stage09Count($adminDb, $database, 'contact_submission') === $beforeContact
        && stage09Count($adminDb, $database, 'order_submission') === $beforeOrder
        && stage09Count($adminDb, $database, 'opportunity_submission') === $beforeOpportunity
        && stage09MailFiles($mailDir) === $beforeMails
        && $filesInDirectory($resumeDir) === $beforeResumeFiles);

    // C. Invalid contact input: errors shown, escaped, no side effects.
    stage09ResetRateLimit($runtime, $name);
    $form = $formPage($client, '/fa/contact');
    $xss = "<script>stage09_xss()</script>";
    $invalidContact = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => [
            'name' => $xss,
            'email' => 'not-an-email',
            'phoneNumber' => '12-abc',
            'subject' => '  Stage09 invalid  ',
            'body' => 'Body',
            'verifyCode' => 'wrong-answer',
        ],
    ]);
    stage09Check($checks, $name . '.contact.invalid.status', $invalidContact['status'] === 200, [
        'status' => $invalidContact['status'],
    ]);
    stage09Check($checks, $name . '.contact.invalid.errors-visible', str_contains($invalidContact['body'], 'has-error')
        && str_contains($invalidContact['body'], 'help-block'), [
        'hasError' => str_contains($invalidContact['body'], 'has-error'),
    ]);
    stage09Check($checks, $name . '.contact.invalid.xss-escaped',
        !str_contains($invalidContact['body'], $xss)
        && str_contains($invalidContact['body'], '&lt;script&gt;stage09_xss()&lt;/script&gt;'), [
        'raw' => str_contains($invalidContact['body'], $xss),
    ]);
    stage09Check($checks, $name . '.contact.invalid.value-preserved', str_contains($invalidContact['body'], 'Stage09 invalid'));
    stage09Check($checks, $name . '.contact.invalid.captcha-message', str_contains($invalidContact['body'], 'پاسخ اعتبارسنجی صحیح نیست.'), [
        'target' => $name,
    ]);
    stage09Check($checks, $name . '.contact.invalid.no-side-effects',
        stage09Count($adminDb, $database, 'contact_submission') === $beforeContact
        && stage09MailFiles($mailDir) === $beforeMails);
    $form = $formPage($client, '/fa/contact');
    $blankContact = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => [
            'name' => '', 'email' => '', 'phoneNumber' => '', 'subject' => '', 'body' => '', 'verifyCode' => '',
        ],
    ]);
    stage09Check($checks, $name . '.contact.blank-rejected', $blankContact['status'] === 200
        && str_contains($blankContact['body'], 'has-error')
        && stage09Count($adminDb, $database, 'contact_submission') === $beforeContact
        && stage09MailFiles($mailDir) === $beforeMails);

    // D. D02 explicit decision: empty CAPTCHA answer.
    stage09ResetRateLimit($runtime, $name);
    $form = $formPage($client, '/fa/contact');
    $emptyCaptchaRows = stage09Count($adminDb, $database, 'contact_submission');
    $emptyCaptchaMails = stage09MailFiles($mailDir);
    $emptyCaptcha = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => [
            'name' => 'Empty Captcha',
            'email' => 'empty-captcha@example.invalid',
            'phoneNumber' => '',
            'subject' => 'Empty captcha',
            'body' => 'Empty captcha body',
            'verifyCode' => '',
        ],
    ]);
    $d02 = [
        'status' => $emptyCaptcha['status'],
        'rowsAdded' => stage09Count($adminDb, $database, 'contact_submission') - $emptyCaptchaRows,
        'mailsAdded' => count(stage09MailFiles($mailDir)) - count($emptyCaptchaMails),
    ];
    $facts['d02'] = $d02;
    if ($name === 'yii2') {
        stage09Check($checks, $name . '.captcha.d02-baseline-accepts-empty',
            $d02['status'] === 302 && $d02['rowsAdded'] === 1 && $d02['mailsAdded'] === 1, $d02);
    } else {
        stage09Check($checks, $name . '.captcha.d02-rejects-empty',
            $d02['status'] === 200 && $d02['rowsAdded'] === 0 && $d02['mailsAdded'] === 0
            && str_contains($emptyCaptcha['body'], 'پاسخ اعتبارسنجی صحیح نیست.'), $d02);
    }

    // E. Contact success, side effects, flash, duplicate submit.
    stage09ResetRateLimit($runtime, $name);
    $form = $formPage($client, '/fa/contact');
    $rowsBefore = stage09Count($adminDb, $database, 'contact_submission');
    $mailsBefore = stage09MailFiles($mailDir);
    $success = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => $contactFields + ['verifyCode' => $form['answer']],
    ]);
    stage09Check($checks, $name . '.contact.success.redirect', $success['status'] === 302
        && stage09LocationPath($success) === '/fa/contact', [
        'status' => $success['status'],
        'location' => $success['headers']['location'][0] ?? '',
    ]);
    $row = stage09LastRow($adminDb, $database, 'contact_submission');
    $contactRow = [
        'name' => (string) $row['name'],
        'phone_number' => (string) $row['phone_number'],
        'email' => (string) $row['email'],
        'subject' => (string) $row['subject'],
        'body' => (string) $row['body'],
    ];
    stage09Check($checks, $name . '.contact.success.persisted',
        stage09Count($adminDb, $database, 'contact_submission') === $rowsBefore + 1
        && $contactRow === [
            'name' => 'Contact Stage09',
            'phone_number' => '09123456789',
            'email' => 'contact-stage09@example.invalid',
            'subject' => 'Stage09 contact subject',
            'body' => 'Stage09 contact body',
        ], $contactRow);
    $newMails = stage09NewMails($mailDir, $mailsBefore);
    $stage09 = [
        'to' => $newMails[0]['to'] ?? '',
        'subject' => $newMails[0]['subject'] ?? '',
        'body' => $newMails[0]['body'] ?? '',
    ];
    stage09Check($checks, $name . '.contact.success.mail',
        count($newMails) === 1
        && $stage09['to'] === 'stage09-notify@example.invalid'
        && $stage09['subject'] === 'New contact submission'
        && str_contains($stage09['body'], 'contact-stage09@example.invalid')
        && str_contains($stage09['body'], 'Contact Stage09')
        && str_contains($stage09['body'], 'Stage09 contact body')
        && !str_contains($stage09['body'], 'verifyCode'), [
        'count' => count($newMails),
        'to' => $stage09['to'],
        'subject' => $stage09['subject'],
    ]);
    $flashPage = $client->get('/fa/contact');
    stage09Check($checks, $name . '.contact.success.flash',
        str_contains($flashPage['body'], 'alert-success')
        && str_contains($flashPage['body'], 'از این که ما را در جریان قرار دادید بسیار سپاسگزاریم'), [
        'hasAlert' => str_contains($flashPage['body'], 'alert-success'),
    ]);
    $flashAgain = $client->get('/fa/contact');
    stage09Check($checks, $name . '.contact.success.flash-consumed', !str_contains($flashAgain['body'], 'alert-success'));
    $form = $formPage($client, '/fa/contact');
    $duplicate = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => $contactFields + ['verifyCode' => $form['answer']],
    ]);
    $facts['contact_duplicate'] = [
        'status' => $duplicate['status'],
        'rowsAdded' => stage09Count($adminDb, $database, 'contact_submission') - $rowsBefore,
    ];
    stage09Check($checks, $name . '.contact.duplicate.accepted-like-baseline',
        $duplicate['status'] === 302
        && stage09Count($adminDb, $database, 'contact_submission') === $rowsBefore + 2
        && count(stage09MailFiles($mailDir)) === count($mailsBefore) + 2, $facts['contact_duplicate']);

    // F. Contact DB failure: no row, no mail, error surfaced.
    stage09ResetRateLimit($runtime, $name);
    $adminDb->exec("CREATE TRIGGER `$database`.`stage09_fail_contact` BEFORE INSERT ON `$database`.`contact_submission` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stage09 forced contact failure'");
    $rowsBeforeFailure = stage09Count($adminDb, $database, 'contact_submission');
    $mailsBeforeFailure = stage09MailFiles($mailDir);
    $form = $formPage($client, '/fa/contact');
    $contactFailure = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => $contactFields + ['verifyCode' => $form['answer']],
    ]);
    $adminDb->exec("DROP TRIGGER IF EXISTS `$database`.`stage09_fail_contact`");
    $facts['contact_db_failure'] = ['status' => $contactFailure['status']];
    stage09Check($checks, $name . '.contact.db-failure.no-partial',
        stage09Count($adminDb, $database, 'contact_submission') === $rowsBeforeFailure
        && stage09MailFiles($mailDir) === $mailsBeforeFailure, $facts['contact_db_failure']);
    if ($name === 'yii2') {
        stage09Check($checks, $name . '.contact.db-failure.baseline-500', $contactFailure['status'] === 500, $facts['contact_db_failure']);
    } else {
        stage09Check($checks, $name . '.contact.db-failure.handled-error',
            $contactFailure['status'] === 302 && stage09LocationPath($contactFailure) === '/fa/contact', $facts['contact_db_failure']);
        $errorPage = $client->get('/fa/contact');
        stage09Check($checks, $name . '.contact.db-failure.error-flash',
            str_contains($errorPage['body'], 'alert-danger')
            && str_contains($errorPage['body'], 'هنگام ثبت اطلاعات خطایی رخ داد.'));
    }

    // G. Order invalid input.
    stage09ResetRateLimit($runtime, $name);
    $orderRowsBefore = stage09Count($adminDb, $database, 'order_submission');
    $orderMailsBefore = stage09MailFiles($mailDir);
    $form = $formPage($client, '/fa/order');
    $invalidOrder = $client->post('/fa/order', [
        '_csrf' => $form['csrf'],
        'OrderForm' => [
            'name' => '', 'email' => 'bad-email', 'company' => '', 'phoneNumber' => '123',
            'website' => 'not a url', 'description' => '', 'verifyCode' => 'wrong-answer',
        ],
    ]);
    stage09Check($checks, $name . '.order.invalid',
        $invalidOrder['status'] === 200
        && str_contains($invalidOrder['body'], 'has-error')
        && stage09Count($adminDb, $database, 'order_submission') === $orderRowsBefore
        && stage09MailFiles($mailDir) === $orderMailsBefore, [
        'status' => $invalidOrder['status'],
        'hasError' => str_contains($invalidOrder['body'], 'has-error'),
    ]);

    // H. Order success, flush normalization, notification disabled, DB failure.
    stage09ResetRateLimit($runtime, $name);
    $form = $formPage($client, '/fa/order');
    $orderMailsBefore = stage09MailFiles($mailDir);
    $orderRowsBefore = stage09Count($adminDb, $database, 'order_submission');
    $orderSuccess = $client->post('/fa/order', [
        '_csrf' => $form['csrf'],
        'OrderForm' => $orderFields + ['verifyCode' => $form['answer']],
    ]);
    stage09Check($checks, $name . '.order.success.redirect',
        $orderSuccess['status'] === 302 && stage09LocationPath($orderSuccess) === '/fa/order', [
        'status' => $orderSuccess['status'],
        'location' => $orderSuccess['headers']['location'][0] ?? '',
    ]);
    $row = stage09LastRow($adminDb, $database, 'order_submission');
    $orderRow = [
        'name' => (string) $row['name'],
        'company' => (string) $row['company'],
        'phone_number' => (string) $row['phone_number'],
        'website' => (string) $row['website'],
        'email' => (string) $row['email'],
        'description' => (string) $row['description'],
    ];
    stage09Check($checks, $name . '.order.success.persisted',
        stage09Count($adminDb, $database, 'order_submission') === $orderRowsBefore + 1
        && $orderRow === [
            'name' => 'Order Stage09',
            'company' => 'Company Stage09',
            'phone_number' => '+15550109090',
            'website' => 'https://example.invalid/order-path',
            'email' => 'order-stage09@example.invalid',
            'description' => 'Stage09 order description',
        ], $orderRow);
    $orderNewMails = stage09NewMails($mailDir, $orderMailsBefore);
    stage09Check($checks, $name . '.order.success.mail',
        count($orderNewMails) === 1
        && $orderNewMails[0]['subject'] === 'New service request submission'
        && $orderNewMails[0]['to'] === 'stage09-notify@example.invalid'
        && str_contains($orderNewMails[0]['body'], 'order-stage09@example.invalid')
        && str_contains($orderNewMails[0]['body'], 'Stage09 order description'), [
        'count' => count($orderNewMails),
        'subject' => $orderNewMails[0]['subject'] ?? '',
    ]);
    $flashOrder = $client->get('/fa/order');
    stage09Check($checks, $name . '.order.success.flash',
        str_contains($flashOrder['body'], 'alert-success')
        && str_contains($flashOrder['body'], 'درخواست شما با موفقیت ثبت شد'));
    stage09UpdateSetting($adminDb, $database, 'notify_order', '0');
    $form = $formPage($client, '/fa/order');
    $mailCountBeforeDisabled = count(stage09MailFiles($mailDir));
    $rowCountBeforeDisabled = stage09Count($adminDb, $database, 'order_submission');
    $orderDisabled = $client->post('/fa/order', [
        '_csrf' => $form['csrf'],
        'OrderForm' => [
            'name' => 'Order Disabled Mail', 'email' => 'order-disabled@example.invalid',
            'company' => '', 'phoneNumber' => '09120000000', 'website' => '',
            'description' => 'No mail expected', 'verifyCode' => $form['answer'],
        ],
    ]);
    stage09UpdateSetting($adminDb, $database, 'notify_order', '1');
    stage09Check($checks, $name . '.order.notify-disabled',
        $orderDisabled['status'] === 302
        && stage09Count($adminDb, $database, 'order_submission') === $rowCountBeforeDisabled + 1
        && count(stage09MailFiles($mailDir)) === $mailCountBeforeDisabled, [
        'status' => $orderDisabled['status'],
    ]);
    stage09ResetRateLimit($runtime, $name);
    $adminDb->exec("CREATE TRIGGER `$database`.`stage09_fail_order` BEFORE INSERT ON `$database`.`order_submission` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stage09 forced order failure'");
    $rowsBeforeFailure = stage09Count($adminDb, $database, 'order_submission');
    $mailsBeforeFailure = stage09MailFiles($mailDir);
    $form = $formPage($client, '/fa/order');
    $orderFailure = $client->post('/fa/order', [
        '_csrf' => $form['csrf'],
        'OrderForm' => $orderFields + ['verifyCode' => $form['answer']],
    ]);
    $adminDb->exec("DROP TRIGGER IF EXISTS `$database`.`stage09_fail_order`");
    $facts['order_db_failure'] = ['status' => $orderFailure['status']];
    stage09Check($checks, $name . '.order.db-failure.no-partial',
        stage09Count($adminDb, $database, 'order_submission') === $rowsBeforeFailure
        && stage09MailFiles($mailDir) === $mailsBeforeFailure, $facts['order_db_failure']);
    if ($name === 'yii2') {
        stage09Check($checks, $name . '.order.db-failure.baseline-500', $orderFailure['status'] === 500, $facts['order_db_failure']);
    } else {
        stage09Check($checks, $name . '.order.db-failure.handled-error', $orderFailure['status'] === 302, $facts['order_db_failure']);
        $errorPage = $client->get('/fa/order');
        stage09Check($checks, $name . '.order.db-failure.error-flash', str_contains($errorPage['body'], 'alert-danger'));
    }

    // I. Opportunity invalid resumes and fields.
    stage09ResetRateLimit($runtime, $name);
    $oppRowsBefore = stage09Count($adminDb, $database, 'opportunity_submission');
    $oppMailsBefore = stage09MailFiles($mailDir);
    $oppFilesBefore = $filesInDirectory($resumeDir);
    $textFixture = $runtime . '/stage09-fixture-text.txt';
    file_put_contents($textFixture, 'STAGE09_TEXT_FIXTURE not a pdf');
    $bigFixture = $runtime . '/stage09-fixture-big.pdf';
    file_put_contents($bigFixture, "%PDF-1.4\n% STAGE09_BIG_FIXTURE\n" . str_repeat('A', 5 * 1024 * 1024 + 128) . "\n%%EOF\n");
    $fakePdfFixture = $runtime . '/stage09-fixture-fake.pdf';
    file_put_contents($fakePdfFixture, 'STAGE09_FAKE_PDF this is plain text with a pdf extension');
    $invalidUploads = [
        'wrong-extension' => ['path' => $textFixture, 'mime' => 'text/plain', 'name' => 'stage09-resume.txt'],
        'fake-pdf' => ['path' => $fakePdfFixture, 'mime' => 'application/pdf', 'name' => 'stage09-fake.pdf'],
        'oversize' => ['path' => $bigFixture, 'mime' => 'application/pdf', 'name' => 'stage09-big.pdf'],
    ];
    foreach ($invalidUploads as $label => $file) {
        $form = $formPage($client, '/fa/opportunity');
        $response = $client->multipart('/fa/opportunity', [
            '_csrf' => $form['csrf'],
            'OpportunityForm[name]' => $opportunityFields['name'],
            'OpportunityForm[email]' => $opportunityFields['email'],
            'OpportunityForm[phoneNumber]' => $opportunityFields['phoneNumber'],
            'OpportunityForm[verifyCode]' => $form['answer'],
        ], [
            'field' => 'OpportunityForm[resume]',
            'path' => $file['path'],
            'mime' => $file['mime'],
            'name' => $file['name'],
        ]);
        stage09Check($checks, $name . '.opportunity.invalid-file.' . $label,
            $response['status'] === 200
            && str_contains($response['body'], 'has-error')
            && stage09Count($adminDb, $database, 'opportunity_submission') === $oppRowsBefore
            && stage09MailFiles($mailDir) === $oppMailsBefore
            && $filesInDirectory($resumeDir) === $oppFilesBefore, [
            'status' => $response['status'],
            'hasError' => str_contains($response['body'], 'has-error'),
        ]);
    }
    $form = $formPage($client, '/fa/opportunity');
    $invalidOpp = $client->multipart('/fa/opportunity', [
        '_csrf' => $form['csrf'],
        'OpportunityForm[name]' => '',
        'OpportunityForm[email]' => 'bad-email',
        'OpportunityForm[phoneNumber]' => '123',
        'OpportunityForm[verifyCode]' => 'wrong-answer',
    ], [
        'field' => 'OpportunityForm[resume]',
        'path' => $resumeFixturePath,
        'mime' => 'application/pdf',
        'name' => 'stage09-resume.pdf',
    ]);
    stage09Check($checks, $name . '.opportunity.invalid-fields',
        $invalidOpp['status'] === 200
        && str_contains($invalidOpp['body'], 'has-error')
        && stage09Count($adminDb, $database, 'opportunity_submission') === $oppRowsBefore
        && stage09MailFiles($mailDir) === $oppMailsBefore
        && $filesInDirectory($resumeDir) === $oppFilesBefore);

    // J. Opportunity success without resume.
    stage09ResetRateLimit($runtime, $name);
    $form = $formPage($client, '/fa/opportunity');
    $mailsBefore = stage09MailFiles($mailDir);
    $rowsBefore = stage09Count($adminDb, $database, 'opportunity_submission');
    $noResume = $client->multipart('/fa/opportunity', [
        '_csrf' => $form['csrf'],
        'OpportunityForm[name]' => $opportunityFields['name'],
        'OpportunityForm[email]' => $opportunityFields['email'],
        'OpportunityForm[phoneNumber]' => $opportunityFields['phoneNumber'],
        'OpportunityForm[verifyCode]' => $form['answer'],
    ]);
    stage09Check($checks, $name . '.opportunity.no-resume.redirect',
        $noResume['status'] === 302 && stage09LocationPath($noResume) === '/fa/opportunity', [
        'status' => $noResume['status'],
        'location' => $noResume['headers']['location'][0] ?? '',
    ]);
    $row = stage09LastRow($adminDb, $database, 'opportunity_submission');
    stage09Check($checks, $name . '.opportunity.no-resume.persisted',
        stage09Count($adminDb, $database, 'opportunity_submission') === $rowsBefore + 1
        && $row['name'] === 'Opportunity Stage09'
        && $row['email'] === 'opportunity-stage09@example.invalid'
        && $row['phone_number'] === '09120000000'
        && $row['resume'] === null, [
        'resume' => $row['resume'] ?? 'missing-row',
    ]);
    $newMails = stage09NewMails($mailDir, $mailsBefore);
    stage09Check($checks, $name . '.opportunity.no-resume.mail',
        count($newMails) === 1
        && $newMails[0]['subject'] === 'New job application submission'
        && $newMails[0]['to'] === 'stage09-notify@example.invalid'
        && str_contains($newMails[0]['body'], 'opportunity-stage09@example.invalid'), [
        'count' => count($newMails),
        'subject' => $newMails[0]['subject'] ?? '',
    ]);
    $flashOpp = $client->get('/fa/opportunity');
    stage09Check($checks, $name . '.opportunity.success.flash', str_contains($flashOpp['body'], 'alert-success'));

    // K. Opportunity success with private PDF resume.
    stage09ResetRateLimit($runtime, $name);
    $form = $formPage($client, '/fa/opportunity');
    $mailsBefore = stage09MailFiles($mailDir);
    $rowsBefore = stage09Count($adminDb, $database, 'opportunity_submission');
    $filesBefore = $filesInDirectory($resumeDir);
    $withResume = $client->multipart('/fa/opportunity', [
        '_csrf' => $form['csrf'],
        'OpportunityForm[name]' => 'Resume Stage09',
        'OpportunityForm[email]' => 'resume-stage09@example.invalid',
        'OpportunityForm[phoneNumber]' => '09121112233',
        'OpportunityForm[verifyCode]' => $form['answer'],
    ], [
        'field' => 'OpportunityForm[resume]',
        'path' => $resumeFixturePath,
        'mime' => 'application/pdf',
        'name' => 'my-stage09-resume.pdf',
    ]);
    stage09Check($checks, $name . '.opportunity.resume.redirect',
        $withResume['status'] === 302 && stage09LocationPath($withResume) === '/fa/opportunity', [
        'status' => $withResume['status'],
        'location' => $withResume['headers']['location'][0] ?? '',
    ]);
    $row = stage09LastRow($adminDb, $database, 'opportunity_submission');
    $storedName = (string) ($row['resume'] ?? '');
    $storedPath = $resumeDir . '/' . $storedName;
    stage09Check($checks, $name . '.opportunity.resume.persisted',
        stage09Count($adminDb, $database, 'opportunity_submission') === $rowsBefore + 1
        && $row['name'] === 'Resume Stage09'
        && $row['email'] === 'resume-stage09@example.invalid'
        && preg_match('/^[A-Za-z0-9_-]{40}\.pdf$/', $storedName) === 1
        && !str_contains($storedName, '/')
        && is_file($storedPath)
        && hash_equals($resumeBytes, (string) file_get_contents($storedPath)), [
        'stored' => $storedName,
        'exists' => is_file($storedPath),
    ]);
    stage09Check($checks, $name . '.opportunity.resume.only-new-private-file',
        array_values(array_diff($filesInDirectory($resumeDir), $filesBefore)) === [$storedName], [
        'before' => count($filesBefore),
        'after' => count($filesInDirectory($resumeDir)),
    ]);
    $newMails = stage09NewMails($mailDir, $mailsBefore);
    stage09Check($checks, $name . '.opportunity.resume.mail',
        count($newMails) === 1
        && $newMails[0]['subject'] === 'New job application submission'
        && str_contains($newMails[0]['body'], 'resume-stage09@example.invalid')
        && !str_contains($newMails[0]['body'], $storedName)
        && !str_contains($newMails[0]['body'], 'STAGE09_RESUME_MARKER')
        && !str_contains($newMails[0]['body'], 'verifyCode'), [
        'count' => count($newMails),
        'leaksStoredName' => str_contains($newMails[0]['body'] ?? '', $storedName),
    ]);
    $publicLeaks = array_merge(
        stage09FindMarkerInTree($repositoryRoot . '/frontend/web/upload', $resumeMarker),
        stage09FindMarkerInTree($repositoryRoot . '/apps/yii3/public/upload', $resumeMarker),
    );
    stage09Check($checks, $name . '.opportunity.resume.not-publicly-stored', $publicLeaks === [], [
        'publicMatches' => $publicLeaks,
    ]);
    $flashOpp = $client->get('/fa/opportunity');
    stage09Check($checks, $name . '.opportunity.resume.flash',
        str_contains($flashOpp['body'], 'alert-success')
        && str_contains($flashOpp['body'], 'درخواست همکاری شما با موفقیت در سیستم ثبت گردید'), [
        'success' => str_contains($flashOpp['body'], 'alert-success'),
    ]);

    // L. Opportunity DB failure: no row/mail, cleanup of stored resume.
    stage09ResetRateLimit($runtime, $name);
    $adminDb->exec("CREATE TRIGGER `$database`.`stage09_fail_opportunity` BEFORE INSERT ON `$database`.`opportunity_submission` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stage09 forced opportunity failure'");
    $rowsBeforeFailure = stage09Count($adminDb, $database, 'opportunity_submission');
    $mailsBeforeFailure = stage09MailFiles($mailDir);
    $filesBeforeFailure = $filesInDirectory($resumeDir);
    $form = $formPage($client, '/fa/opportunity');
    $oppFailure = $client->multipart('/fa/opportunity', [
        '_csrf' => $form['csrf'],
        'OpportunityForm[name]' => 'Failure Stage09',
        'OpportunityForm[email]' => 'failure-stage09@example.invalid',
        'OpportunityForm[phoneNumber]' => '09120000000',
        'OpportunityForm[verifyCode]' => $form['answer'],
    ], [
        'field' => 'OpportunityForm[resume]',
        'path' => $resumeFixturePath,
        'mime' => 'application/pdf',
        'name' => 'failure-stage09.pdf',
    ]);
    $failureFiles = $filesInDirectory($resumeDir);
    $adminDb->exec("DROP TRIGGER IF EXISTS `$database`.`stage09_fail_opportunity`");
    $facts['opportunity_db_failure'] = [
        'status' => $oppFailure['status'],
        'newFiles' => array_values(array_diff($failureFiles, $filesBeforeFailure)),
    ];
    stage09Check($checks, $name . '.opportunity.db-failure.no-row-no-mail',
        stage09Count($adminDb, $database, 'opportunity_submission') === $rowsBeforeFailure
        && stage09MailFiles($mailDir) === $mailsBeforeFailure, $facts['opportunity_db_failure']);
    if ($name === 'yii2') {
        stage09Check($checks, $name . '.opportunity.db-failure.baseline-500-orphan-file',
            $oppFailure['status'] === 500 && count($facts['opportunity_db_failure']['newFiles']) === 1, $facts['opportunity_db_failure']);
    } else {
        stage09Check($checks, $name . '.opportunity.db-failure.handled-cleanup',
            $oppFailure['status'] === 200
            && str_contains($oppFailure['body'], 'درخواست شما ذخیره نشد')
            && $failureFiles === $filesBeforeFailure, $facts['opportunity_db_failure']);
    }

    // M. Logged-in GET /opportunity redirects to admin (baseline contract).
    $loginClient = new Stage09Client($baseUrl, $cookiePath . '-login');
    $loginPage = $loginClient->get('/fa/login');
    $loginCsrf = stage05CsrfToken($loginPage);
    $login = $loginClient->post('/fa/login', [
        '_csrf' => $loginCsrf,
        'LoginForm' => ['username' => 'stage05-editor', 'password' => $seedPassword],
        'returnUrl' => '/admin/page/update?id=1',
    ]);
    $loggedInOpportunity = $loginClient->get('/fa/opportunity');
    $facts['logged_in_opportunity'] = [
        'loginStatus' => $login['status'],
        'status' => $loggedInOpportunity['status'],
        'location' => $loggedInOpportunity['headers']['location'][0] ?? '',
    ];
    stage09Check($checks, $name . '.opportunity.logged-in-redirect',
        $login['status'] === 302
        && $loggedInOpportunity['status'] === 302
        && str_contains($loggedInOpportunity['headers']['location'][0] ?? '', '/admin/opportunity/index'), $facts['logged_in_opportunity']);

    // N. Admin recipients and deduplication.
    stage09ResetRateLimit($runtime, $name);
    $adminDb->exec("INSERT INTO `$database`.`auth_assignment` (item_name, user_id, created_at) VALUES ('admin', 1, " . time() . ')');
    stage09UpdateSetting($adminDb, $database, 'notify_admins', '1');
    $form = $formPage($client, '/fa/contact');
    $mailsBefore = stage09MailFiles($mailDir);
    $adminRecipient = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => [
            'name' => 'Admin Recipient', 'email' => 'admin-recipient@example.invalid', 'phoneNumber' => '',
            'subject' => 'Admin recipients', 'body' => 'Body', 'verifyCode' => $form['answer'],
        ],
    ]);
    $adminMails = stage09NewMails($mailDir, $mailsBefore);
    $adminRecipients = array_map(static fn(array $mail): string => $mail['to'], $adminMails);
    sort($adminRecipients);
    stage09Check($checks, $name . '.notify.admin-recipients',
        $adminRecipient['status'] === 302
        && $adminRecipients === ['stage05-editor@example.invalid', 'stage09-notify@example.invalid'], [
        'status' => $adminRecipient['status'],
        'recipients' => $adminRecipients,
    ]);
    stage09UpdateSetting($adminDb, $database, 'notification_email', 'stage05-editor@example.invalid');
    $form = $formPage($client, '/fa/contact');
    $mailsBefore = stage09MailFiles($mailDir);
    $dedup = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => [
            'name' => 'Dedup Recipient', 'email' => 'dedup-recipient@example.invalid', 'phoneNumber' => '',
            'subject' => 'Dedup recipients', 'body' => 'Body', 'verifyCode' => $form['answer'],
        ],
    ]);
    $dedupMails = stage09NewMails($mailDir, $mailsBefore);
    stage09UpdateSetting($adminDb, $database, 'notification_email', 'stage09-notify@example.invalid');
    stage09UpdateSetting($adminDb, $database, 'notify_admins', '0');
    stage09Check($checks, $name . '.notify.admin-recipients-dedup',
        $dedup['status'] === 302
        && count($dedupMails) === 1
        && $dedupMails[0]['to'] === 'stage05-editor@example.invalid', [
        'count' => count($dedupMails),
        'recipients' => array_map(static fn(array $mail): string => $mail['to'], $dedupMails),
    ]);

    // O. SMTP failure: form still succeeds with DB row and no captured mail.
    stage09ResetRateLimit($runtime, $name);
    stage09UpdateSetting($adminDb, $database, 'smtp_host', '127.0.0.1');
    stage09UpdateSetting($adminDb, $database, 'smtp_port', '1');
    stage09UpdateSetting($adminDb, $database, 'smtp_encryption', '');
    stage09UpdateSetting($adminDb, $database, 'mail_file_transport', '0');
    $rowsBefore = stage09Count($adminDb, $database, 'contact_submission');
    $mailsBefore = stage09MailFiles($mailDir);
    $form = $formPage($client, '/fa/contact');
    $smtpFailure = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => [
            'name' => 'SMTP Failure', 'email' => 'smtp-failure@example.invalid', 'phoneNumber' => '',
            'subject' => 'SMTP failure', 'body' => 'Body', 'verifyCode' => $form['answer'],
        ],
    ]);
    stage09UpdateSetting($adminDb, $database, 'smtp_host', '');
    stage09UpdateSetting($adminDb, $database, 'smtp_encryption', 'tls');
    stage09UpdateSetting($adminDb, $database, 'mail_file_transport', '1');
    $logContents = is_file($logFile) ? (string) file_get_contents($logFile) : '';
    $facts['smtp_failure'] = [
        'status' => $smtpFailure['status'],
        'rowsAdded' => stage09Count($adminDb, $database, 'contact_submission') - $rowsBefore,
        'mailsAdded' => count(stage09MailFiles($mailDir)) - count($mailsBefore),
        'logged' => str_contains($logContents, 'Form notification failed'),
    ];
    stage09Check($checks, $name . '.smtp-failure.form-succeeds',
        $smtpFailure['status'] === 302
        && $facts['smtp_failure']['rowsAdded'] === 1
        && $facts['smtp_failure']['mailsAdded'] === 0, $facts['smtp_failure']);
    stage09Check($checks, $name . '.smtp-failure.logged', $facts['smtp_failure']['logged'], $facts['smtp_failure']);
    $smtpFlash = $client->get('/fa/contact');
    stage09Check($checks, $name . '.smtp-failure.success-flash', str_contains($smtpFlash['body'], 'alert-success'));

    // P. Rate limit: 5 POSTs allowed, 6th is 429, scopes independent, GET unaffected.
    stage09ResetRateLimit($runtime, $name);
    $rateStatuses = [];
    for ($i = 0; $i < 5; $i++) {
        $form = $formPage($client, '/fa/contact');
        $result = $client->post('/fa/contact', [
            '_csrf' => $form['csrf'],
            'ContactForm' => [
                'name' => '', 'email' => '', 'phoneNumber' => '', 'subject' => '', 'body' => '',
                'verifyCode' => 'wrong-answer',
            ],
        ]);
        $rateStatuses[] = $result['status'];
    }
    $form = $formPage($client, '/fa/contact');
    $limited = $client->post('/fa/contact', [
        '_csrf' => $form['csrf'],
        'ContactForm' => [
            'name' => '', 'email' => '', 'phoneNumber' => '', 'subject' => '', 'body' => '',
            'verifyCode' => 'wrong-answer',
        ],
    ]);
    $rateStatuses[] = $limited['status'];
    $rateGet = $client->get('/fa/contact');
    $facts['rate_limit'] = [
        'statuses' => $rateStatuses,
        'getAfterLimit' => $rateGet['status'],
    ];
    stage09Check($checks, $name . '.rate-limit.five-then-429',
        $rateStatuses === [200, 200, 200, 200, 200, 429], $facts['rate_limit']);
    stage09Check($checks, $name . '.rate-limit.get-still-allowed', $rateGet['status'] === 200, $facts['rate_limit']);
    $orderForm = $formPage($client, '/fa/order');
    $orderIndependent = $client->post('/fa/order', [
        '_csrf' => $orderForm['csrf'],
        'OrderForm' => [
            'name' => 'Scope Order', 'email' => 'scope-order@example.invalid', 'company' => '',
            'phoneNumber' => '09120000000', 'website' => '', 'description' => 'Independent scope',
            'verifyCode' => $orderForm['answer'],
        ],
    ]);
    stage09Check($checks, $name . '.rate-limit.scope-independent', $orderIndependent['status'] === 302, [
        'status' => $orderIndependent['status'],
    ]);

    $facts['success_rows'] = [
        'contact' => isset($contactRow) ? $contactRow : [],
        'order' => isset($orderRow) ? $orderRow : [],
        'opportunity' => [
            'name' => 'Resume Stage09',
            'email' => 'resume-stage09@example.invalid',
            'phone_number' => '09121112233',
        ],
    ];
    $facts['success_mail_contract'] = [
        'contact' => ['to' => $stage09['to'] ?? '', 'subject' => $stage09['subject'] ?? ''],
        'order' => [
            'to' => $orderNewMails[0]['to'] ?? '',
            'subject' => $orderNewMails[0]['subject'] ?? '',
        ],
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
    $seedPassword = 'Stage09-' . bin2hex(random_bytes(8));
    $token = bin2hex(random_bytes(6));
    $sourceDatabase = 'stage05_forms_seed_' . $token;
    $yii2Database = 'stage05_forms_yii2_' . $token;
    $yii3Database = 'stage05_forms_yii3_' . $token;
    $databaseNames = [$sourceDatabase, $yii2Database, $yii3Database];
    $yii2User = 'stage05_forms_y2_' . $token;
    $yii3User = 'stage05_forms_y3_' . $token;
    $yii2Password = bin2hex(random_bytes(24));
    $yii3Password = bin2hex(random_bytes(24));
    $applicationUsers = [$yii2User, $yii3User];
    $yii2Runtime = stage05CreateRuntime('stage05-yii2-forms-', $token);
    $yii3Runtime = stage05CreateRuntime('stage05-yii3-forms-', $token);
    $runtimePaths = [$yii2Runtime, $yii3Runtime];
    $repositoryRoot = dirname(__DIR__, 3);
    $realStorageSnapshotBefore = stage09StorageSnapshot($repositoryRoot . '/storage/resumes');

    stage05PortAvailable(STAGE05_YII2_PORT);
    stage05PortAvailable(STAGE05_YII3_PORT);
    stage05CreateSchema($adminDb, $sourceDatabase);
    stage09CreateSchema($adminDb, $sourceDatabase);
    stage05Seed($adminDb, $sourceDatabase, $seedPassword);
    stage09Seed($adminDb, $sourceDatabase);
    stage05CloneDatabase($adminDb, $sourceDatabase, $yii2Database);
    stage05CloneDatabase($adminDb, $sourceDatabase, $yii3Database);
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
            'STAGE08_PUBLIC' => '1',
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
            'STAGE08_PUBLIC_UPLOAD_PATH' => $yii3Runtime . '/public-upload',
            'APP_LANGUAGE' => 'fa',
        ],
        $yii3Runtime . '/yii3-server.log',
    );
    $servers[] = $yii3Process;

    stage05WaitForPage($yii2Base, '/fa/contact', 60);
    stage05WaitForPage($yii3Base, '/fa/contact', 60);

    $yii2Result = stage09RunTarget(
        'yii2', $yii2Base, $yii2Runtime . '/cookies-forms',
        $adminDb, $yii2Database, $seedPassword, $yii2Runtime, $repositoryRoot,
    );
    $yii3Result = stage09RunTarget(
        'yii3', $yii3Base, $yii3Runtime . '/cookies-forms',
        $adminDb, $yii3Database, $seedPassword, $yii3Runtime, $repositoryRoot,
    );

    $checks = array_merge($yii2Result['checks'], $yii3Result['checks']);
    $y2 = $yii2Result['facts'];
    $y3 = $yii3Result['facts'];

    stage09Check($checks, 'cross-target.captcha.d02-target-specific',
        $y2['d02']['status'] === 302 && $y2['d02']['rowsAdded'] === 1
        && $y3['d02']['status'] === 200 && $y3['d02']['rowsAdded'] === 0, [
        'yii2' => $y2['d02'],
        'yii3' => $y3['d02'],
    ]);
    stage09Check($checks, 'cross-target.contact.success-row-equal', $y2['success_rows']['contact'] === $y3['success_rows']['contact'], [
        'yii2' => $y2['success_rows']['contact'],
        'yii3' => $y3['success_rows']['contact'],
    ]);
    stage09Check($checks, 'cross-target.order.success-row-equal', $y2['success_rows']['order'] === $y3['success_rows']['order'], [
        'yii2' => $y2['success_rows']['order'],
        'yii3' => $y3['success_rows']['order'],
    ]);
    stage09Check($checks, 'cross-target.opportunity.success-row-equal',
        $y2['success_rows']['opportunity'] === $y3['success_rows']['opportunity']);
    stage09Check($checks, 'cross-target.mail-contract-equal',
        $y2['success_mail_contract'] === $y3['success_mail_contract'], [
        'yii2' => $y2['success_mail_contract'],
        'yii3' => $y3['success_mail_contract'],
    ]);
    stage09Check($checks, 'cross-target.duplicate-submit-equal',
        $y2['contact_duplicate'] === $y3['contact_duplicate'], [
        'yii2' => $y2['contact_duplicate'],
        'yii3' => $y3['contact_duplicate'],
    ]);
    stage09Check($checks, 'cross-target.contact-db-failure-difference',
        $y2['contact_db_failure']['status'] === 500 && $y3['contact_db_failure']['status'] === 302);
    stage09Check($checks, 'cross-target.order-db-failure-difference',
        $y2['order_db_failure']['status'] === 500 && $y3['order_db_failure']['status'] === 302);
    stage09Check($checks, 'cross-target.opportunity-db-failure-cleanup',
        $y2['opportunity_db_failure']['status'] === 500
        && count($y2['opportunity_db_failure']['newFiles']) === 1
        && $y3['opportunity_db_failure']['status'] === 200
        && $y3['opportunity_db_failure']['newFiles'] === [], [
        'yii2' => $y2['opportunity_db_failure'],
        'yii3' => $y3['opportunity_db_failure'],
    ]);
    stage09Check($checks, 'cross-target.logged-in-opportunity-redirect',
        str_contains($y2['logged_in_opportunity']['location'], '/admin/opportunity/index')
        && str_contains($y3['logged_in_opportunity']['location'], '/admin/opportunity/index'));
    stage09Check($checks, 'cross-target.smtp-failure-equal',
        $y2['smtp_failure']['status'] === $y3['smtp_failure']['status']
        && $y2['smtp_failure']['rowsAdded'] === 1 && $y3['smtp_failure']['rowsAdded'] === 1
        && $y2['smtp_failure']['mailsAdded'] === 0 && $y3['smtp_failure']['mailsAdded'] === 0
        && $y2['smtp_failure']['logged'] && $y3['smtp_failure']['logged'], [
        'yii2' => $y2['smtp_failure'],
        'yii3' => $y3['smtp_failure'],
    ]);
    stage09Check($checks, 'cross-target.rate-limit-equal',
        $y2['rate_limit']['statuses'] === $y3['rate_limit']['statuses']
        && $y2['rate_limit']['getAfterLimit'] === 200
        && $y3['rate_limit']['getAfterLimit'] === 200, [
        'yii2' => $y2['rate_limit'],
        'yii3' => $y3['rate_limit'],
    ]);
    $realStorageSnapshotAfter = stage09StorageSnapshot($repositoryRoot . '/storage/resumes');
    stage09Check($checks, 'isolation.real-storage-unchanged', $realStorageSnapshotAfter === $realStorageSnapshotBefore, [
        'before' => count($realStorageSnapshotBefore),
        'after' => count($realStorageSnapshotAfter),
    ]);

    fwrite(STDOUT, json_encode([
        'status' => 'passed',
        'yii2_checks' => count($yii2Result['checks']),
        'yii3_checks' => count($yii3Result['checks']),
        'checks' => $checks,
        'facts' => ['yii2' => $y2, 'yii3' => $y3],
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL);
} catch (Throwable $exception) {
    $failed = true;
    fwrite(STDERR, 'Stage 09 public forms test failed: ' . $exception->getMessage() . PHP_EOL);
    foreach ($runtimePaths as $runtimePath) {
        foreach (['yii2-server.log', 'yii3-server.log', 'logs/app.log', 'logs/stage05.log'] as $logName) {
            $logPath = $runtimePath . DIRECTORY_SEPARATOR . $logName;
            if (is_file($logPath)) {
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
        fwrite(STDOUT, "Isolated Stage 09 databases, app users, sessions, mail captures, resume fixtures, logs, and runtime directories were removed.\n");
    } else {
        fwrite(STDERR, "Isolated Stage 09 fixtures and runtimes were removed after the failure.\n");
    }
}
