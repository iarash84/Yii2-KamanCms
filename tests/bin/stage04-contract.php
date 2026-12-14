<?php

declare(strict_types=1);

require_once __DIR__ . '/stage04/ContractFailure.php';
require_once __DIR__ . '/stage04/ContractHttpClient.php';
require_once __DIR__ . '/stage04/ContractTarget.php';
require_once __DIR__ . '/stage04/HttpResponse.php';

function parseOptions(array $argv): array
{
    $values = [
        'base-url' => getenv('STAGE04_BASE_URL') ?: '',
        'compare-url' => getenv('STAGE04_COMPARE_URL') ?: '',
        'db-dsn' => getenv('STAGE04_DB_DSN') ?: '',
        'db-user' => getenv('STAGE04_DB_USER') ?: '',
        'db-password' => getenv('STAGE04_DB_PASSWORD') ?: '',
        'mail-dir' => getenv('STAGE04_MAIL_DIR') ?: '',
        'resume-dir' => getenv('STAGE04_RESUME_DIR') ?: '',
        'compare-db-dsn' => getenv('STAGE04_COMPARE_DB_DSN') ?: '',
        'compare-db-user' => getenv('STAGE04_COMPARE_DB_USER') ?: '',
        'compare-db-password' => getenv('STAGE04_COMPARE_DB_PASSWORD') ?: '',
        'compare-mail-dir' => getenv('STAGE04_COMPARE_MAIL_DIR') ?: '',
        'compare-resume-dir' => getenv('STAGE04_COMPARE_RESUME_DIR') ?: '',
        'prepare-fixtures' => false,
    ];

    foreach (array_slice($argv, 1) as $argument) {
        if ($argument === '--prepare-fixtures') {
            $values['prepare-fixtures'] = true;
            continue;
        }
        if (strpos($argument, '--') !== 0 || strpos($argument, '=') === false) {
            throw new RuntimeException('Use --name=value options; see docs/testing.md.');
        }
        [$name, $value] = explode('=', substr($argument, 2), 2);
        if (!array_key_exists($name, $values) || $name === 'prepare-fixtures') {
            throw new RuntimeException('Unknown command-line option.');
        }
        $values[$name] = $value;
    }

    return $values;
}

function validateLocalTarget(string $url, string $dsn): void
{
    $parts = parse_url($url);
    if (
        !is_array($parts)
        || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
        || !in_array(strtolower((string) ($parts['host'] ?? '')), ['localhost', '127.0.0.1', '::1'], true)
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])
    ) {
        throw new RuntimeException('Only a loopback HTTP(S) target URL without credentials or query is allowed.');
    }
    if (
        !preg_match('/^mysql:host=(?:127\.0\.0\.1|localhost|::1);port=\d+;dbname=([A-Za-z0-9_]+)(?:;|$)/i', $dsn, $match)
        || !preg_match('/(?:test|contract|fixture|candidate)/i', $match[1])
    ) {
        throw new RuntimeException('The fixture DSN must target a loopback MySQL test/contract database.');
    }
}

function requireIsolatedTargetConfirmation(): void
{
    if (getenv('STAGE04_ISOLATED_TARGET') !== '1') {
        throw new RuntimeException('Set STAGE04_ISOLATED_TARGET=1 only after verifying isolated DB, files and mail capture.');
    }
}

function envValue(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        throw new RuntimeException('Required synthetic fixture environment variable is missing: ' . $name);
    }
    return $value;
}

function fixtureDefinitions(): array
{
    return [
        ['editor', getenv('STAGE04_EDITOR_USERNAME') ?: 'stage04-editor', 'STAGE04_EDITOR_PASSWORD'],
        ['admin', getenv('STAGE04_ADMIN_USERNAME') ?: 'stage04-admin', 'STAGE04_ADMIN_PASSWORD'],
        ['superAdmin', getenv('STAGE04_SUPER_USERNAME') ?: 'stage04-super', 'STAGE04_SUPER_PASSWORD'],
        ['member', getenv('STAGE04_MEMBER_USERNAME') ?: 'stage04-member', 'STAGE04_MEMBER_PASSWORD'],
    ];
}

function prepareFixtures(array $config): void
{
    requireIsolatedTargetConfirmation();
    validateLocalTarget((string) $config['base-url'], (string) $config['db-dsn']);
    $target = new ContractTarget($config);
    $target->db->beginTransaction();
    try {
        $insertUser = $target->db->prepare(
            'INSERT INTO user (username, auth_key, password_hash, email, status, created_at, updated_at) '
            . 'VALUES (:username, :auth_key, :password_hash, :email, 10, :created_at, :updated_at)'
        );
        $assignRole = $target->db->prepare(
            'INSERT INTO auth_assignment (item_name, user_id, created_at) '
            . 'SELECT :role, id, :created_at FROM user WHERE username = :username'
        );
        $now = time();
        foreach (fixtureDefinitions() as [$role, $username, $passwordVariable]) {
            $password = envValue($passwordVariable);
            $insertUser->execute([
                ':username' => $username,
                ':auth_key' => bin2hex(random_bytes(16)),
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':email' => $username . '@example.invalid',
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
            if ($role !== 'member') {
                $assignRole->execute([
                    ':role' => $role,
                    ':created_at' => $now,
                    ':username' => $username,
                ]);
                if ($assignRole->rowCount() !== 1) {
                    throw new RuntimeException('Required RBAC role is missing from the test schema.');
                }
            }
        }
        $target->db->commit();
    } catch (Throwable $exception) {
        if ($target->db->inTransaction()) {
            $target->db->rollBack();
        }
        throw $exception;
    }
    fwrite(STDOUT, "Created four synthetic role fixtures.\n");
}

function fixtureUsers(): array
{
    return [
        'editor' => [
            'username' => getenv('STAGE04_EDITOR_USERNAME') ?: 'stage04-editor',
            'password' => envValue('STAGE04_EDITOR_PASSWORD'),
        ],
        'admin' => [
            'username' => getenv('STAGE04_ADMIN_USERNAME') ?: 'stage04-admin',
            'password' => envValue('STAGE04_ADMIN_PASSWORD'),
        ],
        'super' => [
            'username' => getenv('STAGE04_SUPER_USERNAME') ?: 'stage04-super',
            'password' => envValue('STAGE04_SUPER_PASSWORD'),
        ],
        'member' => [
            'username' => getenv('STAGE04_MEMBER_USERNAME') ?: 'stage04-member',
            'password' => envValue('STAGE04_MEMBER_PASSWORD'),
        ],
    ];
}

function requireCheck(array &$checks, string $name, bool $passed): void
{
    $checks[$name] = $passed;
    if (!$passed) {
        throw new ContractFailure($name);
    }
}

function csrfToken(HttpResponse $response, string $context): array
{
    if (!preg_match('/<input\b[^>]*\bname=(["\'])([^"\']*csrf[^"\']*)\1[^>]*\bvalue=(["\'])([^"\']+)\3/i', $response->body, $match)) {
        throw new ContractFailure('csrf-hidden-input-present:' . $context);
    }
    return [$match[2], html_entity_decode($match[4], ENT_QUOTES | ENT_HTML5, 'UTF-8')];
}

function cookieFlags(HttpResponse $response): array
{
    $cookies = [];
    foreach ($response->headers['set-cookie'] ?? [] as $header) {
        $parts = array_map('trim', explode(';', $header));
        $pair = explode('=', array_shift($parts), 2);
        $name = $pair[0];
        $flags = [];
        foreach ($parts as $part) {
            $flag = explode('=', $part, 2);
            $flags[strtolower($flag[0])] = isset($flag[1]) ? strtolower(trim($flag[1])) : true;
        }
        $cookies[$name] = [
            'httponly' => isset($flags['httponly']),
            'samesite' => $flags['samesite'] ?? '',
            'secure' => isset($flags['secure']),
        ];
    }
    return $cookies;
}

function locationPath(HttpResponse $response): string
{
    $location = $response->headers['location'][0] ?? '';
    if ($location === '') {
        return '';
    }
    $path = parse_url($location, PHP_URL_PATH);
    $query = parse_url($location, PHP_URL_QUERY);
    return (string) $path . ($query === null ? '' : '?' . $query);
}

function normalizeBody(string $body): string
{
    $body = preg_replace_callback('/<input\b[^>]*>/i', static function (array $match): string {
        $tag = $match[0];
        if (!preg_match('/\bname=(["\'])[^"\']*csrf[^"\']*\1/i', $tag)) {
            return $tag;
        }
        return (string) preg_replace('/\bvalue=(["\']).*?\1/i', 'value="$CSRF_TOKEN"', $tag, 1);
    }, $body);
    $body = (string) preg_replace('/(<meta\b[^>]*\bname=["\']csrf-token["\'][^>]*\bcontent=["\']).*?(["\'])/i', '$1$CSRF_TOKEN$2', $body);
    $body = (string) preg_replace('/(<p\b[^>]*\bid=["\']captcha-question["\'][^>]*>).*?(<\/p>)/is', '$1$CAPTCHA_CHALLENGE$2', $body);
    $body = (string) preg_replace('#(/assets/)[A-Fa-f0-9]{8}(/)#i', '$1$ASSET_BUNDLE$2', $body);
    $body = (string) preg_replace('/(\b(?:src|href)=["\'][^"\']*[?&]v=)\d{10}(?=(?:&amp;|&|["\']))/i', '$1$ASSET_MTIME', $body);
    return str_replace(["\r\n", "\r"], "\n", $body);
}

function responseSnapshot(HttpResponse $response, bool $includeBody = true): array
{
    $headers = [];
    foreach (
        [
        'content-type', 'content-security-policy', 'content-security-policy-report-only',
        'x-content-type-options', 'x-frame-options', 'referrer-policy', 'permissions-policy',
        ] as $name
    ) {
        if (isset($response->headers[$name][0])) {
            $headers[$name] = $response->headers[$name][0];
        }
    }
    return [
        'status' => $response->status,
        'location' => locationPath($response),
        'headers' => $headers,
        'cookies' => cookieFlags($response),
        'body' => $includeBody ? normalizeBody($response->body) : null,
    ];
}

function fileCount(string $directory, ?string $extension = null): int
{
    if (!is_dir($directory)) {
        return 0;
    }
    $count = 0;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $entry) {
        if (!$entry->isFile()) {
            continue;
        }
        if ($extension === null || strtolower($entry->getExtension()) === strtolower($extension)) {
            $count++;
        }
    }
    return $count;
}

function rowCount(PDO $db, string $table, string $column, string $value): int
{
    if (!in_array($table, ['contact_submission', 'opportunity_submission'], true)) {
        throw new RuntimeException('Unexpected fixture table.');
    }
    $statement = $db->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $column . ' = :value');
    $statement->execute([':value' => $value]);
    return (int) $statement->fetchColumn();
}

function auditCount(PDO $db, int $userId): int
{
    $statement = $db->prepare('SELECT COUNT(*) FROM admin_audit WHERE user_id = :user_id');
    $statement->execute([':user_id' => $userId]);
    return (int) $statement->fetchColumn();
}

function domainEffects(ContractTarget $target): array
{
    return [
        'contacts' => (int) $target->db->query('SELECT COUNT(*) FROM contact_submission')->fetchColumn(),
        'opportunities' => (int) $target->db->query('SELECT COUNT(*) FROM opportunity_submission')->fetchColumn(),
        'mail-files' => fileCount($target->mailDir),
        'resume-files' => fileCount($target->resumeDir, 'pdf'),
    ];
}

function userId(PDO $db, string $username): int
{
    $statement = $db->prepare('SELECT id FROM user WHERE username = :username AND status = 10');
    $statement->execute([':username' => $username]);
    $id = $statement->fetchColumn();
    if ($id === false) {
        throw new ContractFailure('synthetic-user-fixture-present');
    }
    return (int) $id;
}

function login(ContractHttpClient $client, array $user, array &$checks, string $label): HttpResponse
{
    $page = $client->request('GET', '/fa/login');
    requireCheck($checks, $label . '-login-form-200', $page->status === 200);
    [$csrfName, $csrfValue] = csrfToken($page, $label);
    $response = $client->request('POST', '/fa/login', [
        $csrfName => $csrfValue,
        'LoginForm[username]' => $user['username'],
        'LoginForm[password]' => $user['password'],
        'LoginForm[rememberMe]' => '1',
    ]);
    requireCheck($checks, $label . '-login-redirect', $response->status === 302);
    return $response;
}

function runSuite(ContractTarget $target, string $runId): array
{
    $checks = [];
    $snapshots = [];
    $users = fixtureUsers();
    $client = new ContractHttpClient($target->baseUrl);
    foreach (
        [
        '/' => 'root-home',
        '/fa' => 'fa-home',
        '/en' => 'en-home',
        '/blog' => 'legacy-blog',
        '/fa/contact' => 'fa-contact',
        '/en/contact' => 'en-contact',
        '/fa/login' => 'fa-login',
        '/en/login' => 'en-login',
        ] as $path => $label
    ) {
        $response = $client->request('GET', $path);
        requireCheck($checks, $label . '-200', $response->status === 200);
        $snapshots['GET ' . $path] = responseSnapshot($response);
    }
    $unknownRoute = $client->request('GET', '/fa/not-a-real-page');
    requireCheck($checks, 'unknown-route-404', $unknownRoute->status === 404);
    $snapshots['GET /fa/not-a-real-page'] = responseSnapshot($unknownRoute, false);
    $csrfClient = new ContractHttpClient($target->baseUrl);
    $requireContact = $csrfClient->request('GET', '/fa/contact');
    [$csrfName] = csrfToken($requireContact, 'csrf-probe-contact');
    $securityHeaders = $requireContact->headers;
    requireCheck(
        $checks,
        'security-headers-present',
        ($securityHeaders['x-content-type-options'][0] ?? '') === 'nosniff'
        && ($securityHeaders['x-frame-options'][0] ?? '') === 'SAMEORIGIN'
        && isset($securityHeaders['content-security-policy'][0])
    );
    $sessionCookies = cookieFlags($requireContact);
    requireCheck(
        $checks,
        'session-cookie-http-only-lax',
        isset($sessionCookies['PHPSESSID'])
        && $sessionCookies['PHPSESSID']['httponly']
        && $sessionCookies['PHPSESSID']['samesite'] === 'lax'
    );

    $contactEmail = $runId . '-contact@example.invalid';
    $contactBefore = rowCount($target->db, 'contact_submission', 'email', $contactEmail);
    $mailBefore = fileCount($target->mailDir);
    $resumeBefore = fileCount($target->resumeDir, 'pdf');

    $invalidCsrf = $csrfClient->request('POST', '/fa/contact', [
        'ContactForm[name]' => 'Synthetic contract check',
        'ContactForm[phoneNumber]' => '',
        'ContactForm[email]' => $contactEmail,
        'ContactForm[subject]' => 'Synthetic CSRF rejection',
        'ContactForm[body]' => 'Synthetic data only.',
        'ContactForm[verifyCode]' => 'testme',
    ]);
    requireCheck($checks, 'csrf-missing-rejected', $invalidCsrf->status === 400);
    requireCheck($checks, 'csrf-rejection-no-db-write', rowCount($target->db, 'contact_submission', 'email', $contactEmail) === $contactBefore);
    requireCheck($checks, 'csrf-rejection-no-mail-or-file', fileCount($target->mailDir) === $mailBefore && fileCount($target->resumeDir, 'pdf') === $resumeBefore);

    $validContact = $csrfClient->request('POST', '/fa/contact', [
        $csrfName => 'invalid-token',
        'ContactForm[name]' => 'Synthetic contract check',
        'ContactForm[phoneNumber]' => '',
        'ContactForm[email]' => $contactEmail,
        'ContactForm[subject]' => 'Synthetic CSRF rejection',
        'ContactForm[body]' => 'Synthetic data only.',
        'ContactForm[verifyCode]' => 'testme',
    ]);
    requireCheck($checks, 'csrf-invalid-token-rejected', $validContact->status === 400);
    requireCheck($checks, 'csrf-invalid-token-no-db-write', rowCount($target->db, 'contact_submission', 'email', $contactEmail) === $contactBefore);

    $contactPage = $csrfClient->request('GET', '/fa/contact');
    [$csrfName, $csrfValue] = csrfToken($contactPage, 'valid-contact');
    $contact = $csrfClient->request('POST', '/fa/contact', [
        $csrfName => $csrfValue,
        'ContactForm[name]' => 'Synthetic contract check',
        'ContactForm[phoneNumber]' => '',
        'ContactForm[email]' => $contactEmail,
        'ContactForm[subject]' => 'Synthetic contact contract',
        'ContactForm[body]' => 'Synthetic data only.',
        'ContactForm[verifyCode]' => 'testme',
    ]);
    $contactLocation = (string) parse_url(locationPath($contact), PHP_URL_PATH);
    requireCheck($checks, 'contact-success-redirect-' . $contact->status . '-' . ($contactLocation ?: 'no-location'), $contact->status === 302 && $contactLocation === '/fa/contact');
    requireCheck($checks, 'contact-db-write-once', rowCount($target->db, 'contact_submission', 'email', $contactEmail) === 1);
    $mailAfterContact = fileCount($target->mailDir);
    requireCheck($checks, 'contact-mail-captured', $mailAfterContact > $mailBefore);
    $snapshots['POST /fa/contact success'] = responseSnapshot($contact);

    $opportunityEmail = $runId . '-opportunity@example.invalid';
    $opportunityBefore = rowCount($target->db, 'opportunity_submission', 'email', $opportunityEmail);
    $mailBeforeOpportunity = fileCount($target->mailDir);
    $resumeBeforeOpportunity = fileCount($target->resumeDir, 'pdf');
    $opportunityPage = $client->request('GET', '/fa/opportunity');
    [$csrfName, $csrfValue] = csrfToken($opportunityPage, 'valid-opportunity');
    $pdfPath = tempnam(sys_get_temp_dir(), 'stage04-pdf-');
    if ($pdfPath === false) {
        throw new RuntimeException('Unable to create a synthetic upload fixture.');
    }
    try {
        file_put_contents($pdfPath, "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%%EOF\n");
        $opportunity = $client->request('POST', '/fa/opportunity', [
            $csrfName => $csrfValue,
            'OpportunityForm[name]' => 'Synthetic applicant',
            'OpportunityForm[email]' => $opportunityEmail,
            'OpportunityForm[phoneNumber]' => '09120000000',
            'OpportunityForm[verifyCode]' => 'testme',
        ], $pdfPath);
    } finally {
        if (is_file($pdfPath)) {
            unlink($pdfPath);
        }
    }
    $opportunityLocation = (string) parse_url(locationPath($opportunity), PHP_URL_PATH);
    requireCheck($checks, 'opportunity-success-redirect-' . $opportunity->status . '-' . ($opportunityLocation ?: 'no-location'), $opportunity->status === 302 && $opportunityLocation === '/fa/opportunity');
    requireCheck($checks, 'opportunity-db-write-once', rowCount($target->db, 'opportunity_submission', 'email', $opportunityEmail) === 1);
    requireCheck($checks, 'opportunity-resume-persisted', fileCount($target->resumeDir, 'pdf') === $resumeBeforeOpportunity + 1);
    requireCheck($checks, 'opportunity-mail-captured', fileCount($target->mailDir) > $mailBeforeOpportunity);
    $snapshots['POST /fa/opportunity success'] = responseSnapshot($opportunity);

    $guest = new ContractHttpClient($target->baseUrl);
    $guestEffectsBefore = domainEffects($target);
    $guestDenied = $guest->request('GET', '/admin/dashboard/index');
    requireCheck($checks, 'guest-admin-redirect', $guestDenied->status === 302 && strpos(locationPath($guestDenied), '/fa/login') === 0);
    requireCheck($checks, 'guest-admin-no-domain-effects', domainEffects($target) === $guestEffectsBefore);
    $snapshots['GET /admin/dashboard guest'] = responseSnapshot($guestDenied);
    $legacyGuest = new ContractHttpClient($target->baseUrl);
    $legacyChangePass = $legacyGuest->request('GET', '/changepass');
    requireCheck($checks, 'legacy-changepass-redirect', $legacyChangePass->status === 302 && strpos(locationPath($legacyChangePass), '/fa/login') === 0);
    requireCheck($checks, 'legacy-changepass-no-domain-effects', domainEffects($target) === $guestEffectsBefore);
    $snapshots['GET /changepass guest'] = responseSnapshot($legacyChangePass, false);
    $returnLogin = $guest->request('GET', '/fa/login');
    [$returnCsrfName, $returnCsrfValue] = csrfToken($returnLogin, 'return-url-login');
    $returnResponse = $guest->request('POST', '/fa/login', [
        $returnCsrfName => $returnCsrfValue,
        'LoginForm[username]' => $users['super']['username'],
        'LoginForm[password]' => $users['super']['password'],
        'LoginForm[rememberMe]' => '1',
    ]);
    requireCheck($checks, 'login-restores-return-url', $returnResponse->status === 302 && strpos(locationPath($returnResponse), '/admin/dashboard') === 0);

    $cookieClient = new ContractHttpClient($target->baseUrl);
    $loginPage = $cookieClient->request('GET', '/fa/login');
    [$loginCsrfName, $loginCsrfValue] = csrfToken($loginPage, 'cookie-login');
    $cookieLogin = $cookieClient->request('POST', '/fa/login', [
        $loginCsrfName => $loginCsrfValue,
        'LoginForm[username]' => $users['super']['username'],
        'LoginForm[password]' => $users['super']['password'],
        'LoginForm[rememberMe]' => '1',
    ]);
    $cookies = cookieFlags($cookieLogin);
    requireCheck($checks, 'identity-cookie-http-only-lax', isset($cookies['_identity']) && $cookies['_identity']['httponly'] && $cookies['_identity']['samesite'] === 'lax');
    $snapshots['POST /fa/login remember'] = responseSnapshot($cookieLogin);
    $logoutPage = $cookieClient->request('GET', '/fa/contact');
    [$logoutCsrfName, $logoutCsrfValue] = csrfToken($logoutPage, 'logout');
    $logoutGet = $cookieClient->request('GET', '/fa/logout');
    requireCheck($checks, 'logout-get-method-rejected', $logoutGet->status === 405);
    $logoutPost = $cookieClient->request('POST', '/fa/logout', [
        $logoutCsrfName => $logoutCsrfValue,
    ]);
    requireCheck($checks, 'logout-post-redirect', $logoutPost->status === 302);
    $snapshots['POST /fa/logout'] = responseSnapshot($logoutPost);

    $roleEffects = [];
    foreach (['editor', 'admin', 'super', 'member'] as $role) {
        $roleClient = new ContractHttpClient($target->baseUrl);
        login($roleClient, $users[$role], $checks, $role);
        $id = userId($target->db, $users[$role]['username']);
        $beforeDashboard = auditCount($target->db, $id);
        $effectsBeforeDashboard = domainEffects($target);
        $dashboard = $roleClient->request('GET', '/admin/dashboard/index');
        $expectedDashboard = $role === 'member' ? 403 : 200;
        requireCheck($checks, $role . '-dashboard-authorization', $dashboard->status === $expectedDashboard);
        requireCheck(
            $checks,
            $role . '-dashboard-audit-effect',
            auditCount($target->db, $id) === $beforeDashboard + ($expectedDashboard === 200 ? 1 : 0)
        );
        requireCheck($checks, $role . '-dashboard-domain-effects', domainEffects($target) === $effectsBeforeDashboard);
        $beforeUsers = auditCount($target->db, $id);
        $effectsBeforeUsers = domainEffects($target);
        $userAdmin = $roleClient->request('GET', '/admin/user/index');
        $expectedUsers = $role === 'super' ? 200 : 403;
        requireCheck($checks, $role . '-user-management-authorization', $userAdmin->status === $expectedUsers);
        requireCheck(
            $checks,
            $role . '-denied-action-no-audit',
            $expectedUsers === 200 || auditCount($target->db, $id) === $beforeUsers
        );
        requireCheck($checks, $role . '-user-management-domain-effects', domainEffects($target) === $effectsBeforeUsers);
        $roleEffects[$role] = [
            'dashboard' => $dashboard->status,
            'user-management' => $userAdmin->status,
        ];
        $snapshots['GET /admin/dashboard ' . $role] = responseSnapshot($dashboard, false);
        $snapshots['GET /admin/user/index ' . $role] = responseSnapshot($userAdmin, false);
    }

    $editor = new ContractHttpClient($target->baseUrl);
    login($editor, $users['editor'], $checks, 'editor-submissions');
    $editorId = userId($target->db, $users['editor']['username']);
    $editorAuditBefore = auditCount($target->db, $editorId);
    $editorEffectsBefore = domainEffects($target);
    $editorSubmissions = $editor->request('GET', '/admin/contact/index');
    requireCheck($checks, 'editor-submissions-denied', $editorSubmissions->status === 403);
    requireCheck($checks, 'editor-submissions-no-audit', auditCount($target->db, $editorId) === $editorAuditBefore);
    requireCheck($checks, 'editor-submissions-no-domain-effects', domainEffects($target) === $editorEffectsBefore);
    $snapshots['GET /admin/contact/index editor'] = responseSnapshot($editorSubmissions, false);

    $dbEffects = [
        'contact-created' => rowCount($target->db, 'contact_submission', 'email', $contactEmail),
        'opportunity-created' => rowCount($target->db, 'opportunity_submission', 'email', $opportunityEmail),
        'contact-mail-files' => $mailAfterContact - $mailBefore,
        'opportunity-mail-files' => fileCount($target->mailDir) - $mailBeforeOpportunity,
        'resume-pdf-files' => fileCount($target->resumeDir, 'pdf') - $resumeBeforeOpportunity,
        'role-statuses' => $roleEffects,
    ];

    return [
        'checks' => $checks,
        'snapshots' => $snapshots,
        'effects' => $dbEffects,
    ];
}

function targetConfig(array $options, string $prefix = ''): array
{
    $base = $prefix === '' ? '' : $prefix . '-';
    $config = [
        'base-url' => $prefix === '' ? $options['base-url'] : $options['compare-url'],
        'db-dsn' => $options[$base . 'db-dsn'],
        'db-user' => $options[$base . 'db-user'],
        'db-password' => $options[$base . 'db-password'],
        'mail-dir' => $options[$base . 'mail-dir'],
        'resume-dir' => $options[$base . 'resume-dir'],
    ];
    if (
        $config['db-dsn'] === ''
        || $config['db-user'] === ''
        || $config['mail-dir'] === ''
        || $config['resume-dir'] === ''
    ) {
        throw new RuntimeException('Set mail and resume capture directories for the target.');
    }
    validateLocalTarget((string) $config['base-url'], (string) $config['db-dsn']);
    return $config;
}

function normalizedLocalPath(string $path): string
{
    return strtolower(rtrim(str_replace('/', '\\', $path), '\\'));
}

function compareRuns(array $left, array $right): array
{
    $differences = [];
    if (array_keys($left['snapshots']) !== array_keys($right['snapshots'])) {
        $differences[] = 'response-set';
    } else {
        foreach ($left['snapshots'] as $name => $snapshot) {
            if ($snapshot !== $right['snapshots'][$name]) {
                $differences[] = 'response:' . $name;
            }
        }
    }
    if ($left['effects'] !== $right['effects']) {
        $differences[] = 'side-effects';
    }
    return $differences;
}

try {
    $options = parseOptions($argv);
    if ($options['prepare-fixtures']) {
        prepareFixtures(targetConfig($options));
        exit(0);
    }
    if ($options['base-url'] === '' || $options['db-dsn'] === '' || $options['db-user'] === '') {
        throw new RuntimeException('Set --base-url and STAGE04_DB_DSN/STAGE04_DB_USER/STAGE04_DB_PASSWORD.');
    }
    requireIsolatedTargetConfirmation();
    if ($options['mail-dir'] === '' || $options['resume-dir'] === '') {
        throw new RuntimeException('Set STAGE04_MAIL_DIR and STAGE04_RESUME_DIR.');
    }
    $users = fixtureUsers();
    unset($users);
    $baseConfig = targetConfig($options);
    $runId = 'stage04-' . bin2hex(random_bytes(8));
    $baseline = runSuite(new ContractTarget($baseConfig), $runId . '-base');
    $result = [
        'status' => 'passed',
        'target' => 'selected-loopback-http',
        'checks' => $baseline['checks'],
        'check_count' => count($baseline['checks']),
        'comparison' => null,
    ];

    if ($options['compare-url'] !== '') {
        $candidateConfig = targetConfig($options, 'compare');
        if (
            $candidateConfig['base-url'] === $baseConfig['base-url']
            || strtolower($candidateConfig['db-dsn']) === strtolower($baseConfig['db-dsn'])
            || normalizedLocalPath($candidateConfig['mail-dir']) === normalizedLocalPath($baseConfig['mail-dir'])
            || normalizedLocalPath($candidateConfig['resume-dir']) === normalizedLocalPath($baseConfig['resume-dir'])
        ) {
            throw new RuntimeException('Comparison requires distinct local app, DB, mail and resume targets.');
        }
        $candidate = runSuite(new ContractTarget($candidateConfig), $runId . '-candidate');
        $differences = compareRuns($baseline, $candidate);
        $result['comparison'] = [
            'status' => $differences === [] ? 'equal' : 'different',
            'difference_count' => count($differences),
            'differences' => $differences,
        ];
        if ($differences !== []) {
            $result['status'] = 'failed';
        }
    }

    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit($result['status'] === 'passed' ? 0 : 1);
} catch (ContractFailure $exception) {
    echo json_encode([
        'status' => 'failed',
        'failed_check' => $exception->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(1);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Stage 04 harness error: ' . $exception->getMessage() . PHP_EOL);
    exit(2);
}
