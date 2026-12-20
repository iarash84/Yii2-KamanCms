<?php

declare(strict_types=1);

const STAGE05_HELPERS_ONLY = true;
require __DIR__ . '/contract.php';
require dirname(__DIR__) . '/vendor/autoload.php';

$checks = 0;
function authCheck(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
}
function authCookies(string $jar): array
{
    $result = [];
    foreach (file($jar, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (str_starts_with($line, '#HttpOnly_')) {
            $line = substr($line, 10);
        }
        $parts = explode("\t", $line);
        if (count($parts) === 7) {
            $result[$parts[5]] = $parts[6];
        }
    }
    return $result;
}
function authJar(string $path, array $cookies): void
{
    $text = "# Netscape HTTP Cookie File\n";
    foreach ($cookies as $name => $value) {
        $text .= "127.0.0.1\tFALSE\t/\tFALSE\t0\t$name\t$value\n";
    }
    file_put_contents($path, $text);
}
function accountUpload(string $jar, string $path, array $fields, ?string $file = null, string $filename = 'photo.png', string $scope = 'User'): array
{
    $curl = curl_init('http://127.0.0.1:8138' . $path);
    if ($file !== null) {
        $fields[$scope . '[avatarFile]'] = new CURLFile($file, 'image/png', $filename);
    }
    curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $fields,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15]);
    $body = curl_exec($curl);
    if ($body === false) {
        throw new RuntimeException(curl_error($curl));
    }
    $result = ['status' => (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'body' => $body];
    curl_close($curl);
    return $result;
}

function authLogin(Stage05HttpClient $client, string $username, string $password, mixed $remember = '1'): array
{
    $csrf = stage05CsrfToken($client->request('GET', '/en/login'));
    return $client->request('POST', '/en/login', ['_csrf' => $csrf,
        'LoginForm' => ['username' => $username, 'password' => $password, 'rememberMe' => $remember]]);
}

putenv('STAGE05_ISOLATED_TARGET=1');
putenv('STAGE05_ADMIN_DSN=mysql:host=127.0.0.1;port=13362;charset=utf8mb4');
putenv('STAGE05_ADMIN_USER=root');
putenv('STAGE05_ADMIN_PASSWORD=');
$admin = stage05ValidateTarget(); // Exact datadir guard runs before any DDL.
$token = bin2hex(random_bytes(6));
$name = 'stage05_auth_' . $token;
$appUser = 'stage05_auth_' . $token;
$password = 'ValidPassword!2026';
$appPassword = bin2hex(random_bytes(24));
$key = bin2hex(random_bytes(32));
$runtime = stage05CreateRuntime('stage05-auth-', $token);
$servers = [];
try {
    stage05PortAvailable(8137);
    stage05PortAvailable(8138);
    stage05CreateSchema($admin, $name);
    stage05Seed($admin, $name, $password);
    $admin->exec("ALTER TABLE `$name`.user ADD avatar VARCHAR(255), ADD job_title VARCHAR(120), ADD phone VARCHAR(32), ADD location VARCHAR(160), ADD website VARCHAR(255), ADD bio TEXT");
    $admin->exec("ALTER TABLE `$name`.auth_assignment MODIFY user_id INT UNSIGNED NOT NULL");
    $admin->exec("CREATE TABLE `$name`.system_setting (`key` VARCHAR(100) PRIMARY KEY, value TEXT, is_secret TINYINT NOT NULL DEFAULT 0)");
    $admin->exec("CREATE TABLE `$name`.site_setting (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, type VARCHAR(32) NULL, content TEXT NULL, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP)");
    $admin->exec("CREATE TABLE `$name`.menu_item (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, parent_id INT UNSIGNED NULL, label VARCHAR(120) NOT NULL, url VARCHAR(500) NOT NULL, location VARCHAR(32) NOT NULL, sort_order INT NOT NULL DEFAULT 0, status TINYINT NOT NULL DEFAULT 1)");
    $admin->exec("INSERT INTO `$name`.auth_item (name,type) VALUES ('manageUsers',2)");
    $admin->exec("INSERT INTO `$name`.auth_item_child (parent,child) VALUES ('admin','manageUsers')");
    $admin->exec("CREATE TABLE `$name`.opportunity_submission (id INT UNSIGNED PRIMARY KEY, resume VARCHAR(255) NULL)");
    $admin->exec("INSERT INTO `$name`.auth_item (name,type) VALUES ('downloadResumes',2),('viewSubmissions',2)");
    mkdir($runtime . '/resumes', 0700);
    $pdf = "%PDF-1.4\nSynthetic stage07 resume only\n%%EOF\n";
    file_put_contents($runtime . '/resumes/' . str_repeat('a', 40) . '.pdf', $pdf);
    file_put_contents($runtime . '/outside.pdf', 'OUTSIDE PRIVATE ROOT');
    $admin->exec("INSERT INTO `$name`.opportunity_submission (id,resume) VALUES (1,'" . str_repeat('a', 40) . ".pdf')");
    stage05CreateAppUser($admin, $appUser, $appPassword, $name);
    $environment = ['STAGE05_DB_HOST' => '127.0.0.1', 'STAGE05_DB_PORT' => '13362', 'STAGE05_DB_NAME' => $name,
        'STAGE05_DB_USER' => $appUser, 'STAGE05_DB_PASSWORD' => $appPassword, 'STAGE05_RUNTIME_PATH' => $runtime,
        'STAGE07_COOKIE_KEY' => $key, 'STAGE07_SESSION_NAME' => 'stage07shared', 'STAGE07_COMPAT' => '1',
        'STAGE05_YII2_RUNTIME_PATH' => $runtime, 'STAGE07_RESUME_PATH' => $runtime . '/resumes',
        'STAGE07_AVATAR_PATH' => $runtime . '/avatars',
        'STAGE05_YII2_DB_DSN' => "mysql:host=127.0.0.1;port=13362;dbname=$name;charset=utf8mb4",
        'STAGE05_YII2_DB_USER' => $appUser, 'STAGE05_YII2_DB_PASSWORD' => $appPassword];
    $root = dirname(__DIR__, 3);
    foreach ([8137 => $root . '/apps/yii3/tests/yii2-router.php', 8138 => $root . '/apps/yii3/public/router.php'] as $port => $router) {
        [$server] = stage05StartServer([PHP_BINARY, '-d', 'date.timezone=UTC', '-S', '127.0.0.1:' . $port, $router], $environment, $runtime . '/server-' . $port . '.log');
        $servers[] = $server;
        stage05WaitForPage('http://127.0.0.1:' . $port, '/fa/stage05-about');
    }
    $jar = $runtime . '/cookies';
    $client = new Stage05HttpClient('http://127.0.0.1:8138', $jar);
    // Production arithmetic, not Yii2's testme shortcut; no public forms migrated here.
    $captchaPath = '/en/site/text-captcha';
    $captchaClient = new Stage05HttpClient('http://127.0.0.1:8138', $runtime . '/captcha');
    $emptyClient = new Stage05HttpClient('http://127.0.0.1:8138', $runtime . '/captcha-empty');
    $emptyCsrf = stage05CsrfToken($emptyClient->request('GET', '/en/login'));
    authCheck($emptyClient->request('POST', $captchaPath, ['_csrf' => $emptyCsrf, 'verifyCode' => '3'])['status'] === 422, 'CAPTCHA missing challenge rejected');
    $challengeResponse = $captchaClient->request('GET', $captchaPath);
    $challenge = json_decode($challengeResponse['body'], true, flags: JSON_THROW_ON_ERROR);
    authCheck($challengeResponse['status'] === 200 && $challengeResponse['headers']['cache-control'][0] === 'no-store' && !isset($challenge['answer']), 'CAPTCHA question only, no-store');
    preg_match('/What is ([2-9]) \\+ ([1-9])\\?/', $challenge['question'], $operands);
    authCheck(count($operands) === 3, 'CAPTCHA exact operand ranges and question');
    $answer = (string) ((int) $operands[1] + (int) $operands[2]);
    authCheck(json_decode($captchaClient->request('GET', '/fa/site/text-captcha')['body'], true)['question'] === $challenge['question'], 'CAPTCHA reused across locale and GET');
    authCheck($captchaClient->request('POST', $captchaPath, ['verifyCode' => $answer])['status'] === 400, 'CAPTCHA missing CSRF');
    authCheck($captchaClient->request('POST', $captchaPath, ['_csrf' => 'bad', 'verifyCode' => $answer])['status'] === 400, 'CAPTCHA invalid CSRF');
    foreach (['wrong', '', 'testme', ['nested'], '0' . $answer] as $wrong) {
        authCheck($captchaClient->request('POST', $captchaPath, ['_csrf' => $challenge['_csrf'], 'verifyCode' => $wrong])['status'] === 422, 'CAPTCHA invalid answer rejected without consuming');
    }
    authCheck($emptyClient->request('POST', $captchaPath, ['_csrf' => $emptyCsrf, 'verifyCode' => $answer])['status'] === 422, 'CAPTCHA session isolation');
    authCheck(json_decode($captchaClient->request('GET', $captchaPath)['body'], true)['question'] === $challenge['question'], 'CAPTCHA failure keeps question');
    authCheck($captchaClient->request('PUT', $captchaPath)['status'] === 400, 'CAPTCHA unsafe method CSRF first');
    $methodResponse = $captchaClient->request('OPTIONS', $captchaPath);
    authCheck($methodResponse['status'] === 204 && $methodResponse['headers']['allow'][0] === 'GET, POST' && $methodResponse['body'] === '', 'CAPTCHA OPTIONS advertises methods without running action');
    authCheck($captchaClient->request('POST', $captchaPath, ['_csrf' => $challenge['_csrf'], 'verifyCode' => '  ' . $answer . '  '])['status'] === 200, 'CAPTCHA trimmed correct answer accepted');
    authCheck($captchaClient->request('POST', $captchaPath, ['_csrf' => $challenge['_csrf'], 'verifyCode' => $answer])['status'] === 422, 'CAPTCHA consumed, replay rejected');
    $next = json_decode($captchaClient->request('GET', '/fa/site/text-captcha')['body'], true);
    authCheck(str_contains($next['question'], 'حاصل'), 'CAPTCHA new localized challenge after consume');
    $downloadPath = '/admin/opportunity/download?id=1';
    $guestDownload = $client->request('GET', $downloadPath);
    authCheck($guestDownload['status'] === 302 && str_starts_with($guestDownload['headers']['location'][0], '/fa/login'), 'resume guest login redirect');
    $page = $client->request('GET', '/en/login');
    $csrf = stage05CsrfToken($page);
    $before = authCookies($jar)['stage07shared'];
    authCheck(str_contains($page['body'], ' checked'), 'remember defaults true');
    authCheck($client->request('POST', '/en/login', ['LoginForm' => ['username' => 'stage05-editor', 'password' => $password]])['status'] === 400, 'missing CSRF');
    authCheck($client->request('POST', '/en/login', ['_csrf' => 'bad'])['status'] === 400, 'invalid CSRF');
    authCheck((int) $admin->query("SELECT COUNT(*) FROM `$name`.login_attempt")->fetchColumn() === 0, 'CSRF rejected before limiter/audit');
    $login = $client->request('POST', '/en/login', ['_csrf' => $csrf, 'LoginForm' => ['username' => 'stage05-editor', 'password' => $password]]);
    authCheck($login['status'] === 302, 'login');
    $cookies = authCookies($jar);
    authCheck($cookies['stage07shared'] !== $before, 'session fixation rotation');
    authCheck(!is_file($runtime . '/sessions/sess_' . $before), 'old session destroyed');
    $identityCookie = $cookies['_identity'];
    $header = implode(';', $login['headers']['set-cookie']);
    authCheck(str_contains($header, 'HttpOnly') && str_contains($header, 'SameSite=Lax'), 'cookie attributes');
    authCheck(!str_contains(strtolower($header), 'domain='), 'session and identity cookies remain host-only');
    $raw = rawurldecode($identityCookie);
    $outer = unserialize(substr($raw, 64), ['allowed_classes' => false]);
    $tuple = json_decode($outer[1], true);
    authCheck(hash_equals(hash_hmac('sha256', substr($raw, 64), $key), substr($raw, 0, 64)) && $outer[0] === '_identity' && $tuple[2] === 2592000, 'actual Yii2 signed serialized tuple and 30d duration');
    authCheck($client->request('GET', '/admin/user/profile')['status'] === 200, 'profile allowed');
    authCheck($client->request('GET', '/admin/user/index')['status'] === 403, 'editor cannot manage accounts');
    authCheck($client->request('GET', '/en/logout')['status'] !== 302, 'logout GET cannot mutate');
    authCheck($client->request('GET', $downloadPath)['status'] === 403, 'resume accessAdmin alone denied');
    $admin->exec("INSERT INTO `$name`.auth_item_child (parent,child) VALUES ('editor','viewSubmissions')");
    authCheck($client->request('GET', $downloadPath)['status'] === 403, 'resume viewSubmissions does not grant download');
    $admin->exec("INSERT INTO `$name`.auth_assignment (item_name,user_id,created_at) VALUES ('downloadResumes',1,0)");
    $download = $client->request('GET', $downloadPath);
    authCheck($download['status'] === 200 && $download['body'] === $pdf, 'resume permission authorized real bytes');
    authCheck($download['headers']['content-type'][0] === 'application/pdf' && $download['headers']['content-disposition'][0] === 'attachment; filename="resume-1.pdf"' && $download['headers']['cache-control'][0] === 'private, no-store', 'resume attachment type name and private caching');
    foreach (['999', '0', '-1', '01', '1e0', '1%20OR%201=1', '%2e%2e%2foutside.pdf', ''] as $badId) {
        authCheck($client->request('GET', '/admin/opportunity/download?id=' . $badId)['status'] === 404, 'resume invalid/missing ID ' . $badId);
    }
    authCheck($client->request('GET', '/admin/opportunity/download?id[]=1')['status'] === 404, 'resume array ID');
    foreach (['../outside.pdf', '..\\outside.pdf', '/outside.pdf', 'C:\\outside.pdf', 'file.pdf:stream', '.', '', 'missing.pdf', 'file.php'] as $badName) {
        $admin->exec("UPDATE `$name`.opportunity_submission SET resume=" . $admin->quote($badName) . ' WHERE id=1');
        $denied = $client->request('GET', $downloadPath);
        authCheck($denied['status'] === 404 && !str_contains($denied['body'], 'OUTSIDE'), 'resume unsafe/missing stored path ' . $badName);
    }
    $admin->exec("UPDATE `$name`.opportunity_submission SET resume='" . str_repeat('a', 40) . ".pdf' WHERE id=1");
    authCheck($client->request('POST', $downloadPath, ['_csrf' => $csrf])['status'] === 405, 'resume download GET only');
    $link = $runtime . '/resumes/link.pdf';
    if (@symlink($runtime . '/outside.pdf', $link)) {
        $admin->exec("UPDATE `$name`.opportunity_submission SET resume='link.pdf' WHERE id=1");
        authCheck($client->request('GET', $downloadPath)['status'] === 404, 'resume symlink escape denied over HTTP');
        unlink($link);
        $admin->exec("UPDATE `$name`.opportunity_submission SET resume='" . str_repeat('a', 40) . ".pdf' WHERE id=1");
    } else {
        echo "SKIP: HTTP symlink escape fixture: Windows symlink privilege unavailable; canonical containment remains enforced.\n";
    }
    $admin->exec("DELETE FROM `$name`.auth_assignment WHERE item_name='downloadResumes' AND user_id=1");
    authCheck($client->request('GET', $downloadPath)['status'] === 403, 'resume permission revocation effective next request');
    $otherJar = $runtime . '/other';
    $other = new Stage05HttpClient('http://127.0.0.1:8138', $otherJar);
    authJar($otherJar, ['stage07shared' => $before]);
    authCheck($other->request('GET', '/admin/user/profile')['status'] === 302, 'old SID replay denied');
    authJar($otherJar, ['_identity' => $identityCookie]);
    authCheck($other->request('GET', '/admin/user/profile')['status'] === 200, 'remember cookie-only login');
    authJar($otherJar, ['_identity' => substr($identityCookie, 0, -1) . 'x']);
    authCheck($other->request('GET', '/admin/user/profile')['status'] === 302, 'tampered cookie rejected');

    // Real Yii2 consumes Yii3 cookie, and Yii3 consumes real Yii2 cookie/session files.
    $yii2Jar = $runtime . '/yii2-cookies';
    $yii2 = new Stage05HttpClient('http://127.0.0.1:8137', $yii2Jar);
    authJar($yii2Jar, ['_identity' => $identityCookie]);
    authCheck($yii2->request('GET', '/admin/page/update?id=1')['status'] === 200, 'Yii2 accepts Yii3 remember cookie');
    $yii2Cookies = authCookies($yii2Jar);
    authJar($otherJar, ['stage07shared' => $yii2Cookies['stage07shared']]);
    authCheck($other->request('GET', '/admin/user/profile')['status'] === 200, 'Yii3 accepts Yii2 session');
    authJar($yii2Jar, []);
    authCheck(authLogin($yii2, 'stage05-editor', $password)['status'] === 302, 'real Yii2 login');
    $yii2Cookies = authCookies($yii2Jar);
    authJar($otherJar, ['_identity' => $yii2Cookies['_identity']]);
    authCheck($other->request('GET', '/admin/user/profile')['status'] === 200, 'Yii3 accepts real Yii2 remember cookie');
    authJar($yii2Jar, ['stage07shared' => $cookies['stage07shared']]);
    authCheck($yii2->request('GET', '/admin/page/update?id=1')['status'] === 200, 'Yii2 accepts Yii3 session');

    $renewed = $client->request('GET', '/admin/user/profile');
    authCheck(str_contains(implode(';', $renewed['headers']['set-cookie'] ?? []), '_identity='), 'remember browser expiry automatically renewed');
    $admin->exec("UPDATE `$name`.user SET status=0 WHERE id=1");
    authJar($otherJar, ['_identity' => $identityCookie]);
    authCheck($other->request('GET', '/admin/user/profile')['status'] === 302, 'inactive identity cookie denied');
    authJar($otherJar, ['stage07shared' => $cookies['stage07shared']]);
    authCheck($other->request('GET', '/admin/user/profile')['status'] === 302, 'inactive identity session denied');
    $admin->exec("UPDATE `$name`.user SET status=10 WHERE id=1");
    authCheck(authLogin($client, 'stage05-editor', $password)['status'] === 302, 'reactivated account login');
    $malformed = new Stage05HttpClient('http://127.0.0.1:8138', $runtime . '/malformed');
    $malformedCsrf = stage05CsrfToken($malformed->request('GET', '/en/login'));
    authCheck($malformed->request('POST', '/en/login', ['_csrf' => $malformedCsrf,
        'LoginForm' => ['username' => ['nested'], 'password' => 'wrong']])['status'] === 200, 'malformed login rejected without server error');
    authCheck($malformed->request('POST', '/en/login', ['_csrf' => $malformedCsrf,
        'LoginForm' => ['username' => 'not-a-user', 'password' => 'wrong', 'rememberMe' => 'invalid']])['status'] === 200, 'invalid remember flag rejected');

    $changeCsrf = stage05CsrfToken($client->request('GET', '/admin/user/change'));
    authCheck($client->request('POST', '/admin/user/change', ['_csrf' => $changeCsrf, 'ChangePasswordForm' => ['oldPassword' => 'wrong', 'newPassword' => 'ChangedPassword!2026', 'repeatPassword' => 'ChangedPassword!2026']])['status'] === 200, 'wrong old password rejected');
    authCheck($client->request('POST', '/admin/user/change', ['_csrf' => $changeCsrf, 'ChangePasswordForm' => ['oldPassword' => $password, 'newPassword' => 'ChangedPassword!2026', 'repeatPassword' => 'ChangedPassword!2026']])['status'] === 302, 'password change');
    authCheck($client->request('GET', '/admin/user/profile')['status'] === 302, 'current session invalidated after change like Yii2');
    authJar($otherJar, ['_identity' => $identityCookie]);
    authCheck($other->request('GET', '/admin/user/profile')['status'] === 302, 'old remember key invalidated');
    authCheck(authLogin($client, 'stage05-editor', 'ChangedPassword!2026', '0')['status'] === 302, 'new password session-only login');
    authCheck(!isset(authCookies($jar)['_identity']), 'unchecked remember removes cookie');
    $logoutCsrf = stage05CsrfToken($client->request('GET', '/admin/user/profile'));
    authCheck($client->request('POST', '/en/logout', [])['status'] === 400, 'logout requires CSRF');
    authCheck($client->request('POST', '/en/logout', ['_csrf' => $logoutCsrf])['status'] === 302, 'logout POST');
    authCheck(!isset(authCookies($jar)['stage07shared']), 'logout expires browser session cookie');
    authCheck($client->request('GET', '/admin/user/profile')['status'] === 302, 'logout session denied');

    $resetPath = '/en/site/request-password-reset';
    $resetCsrf = stage05CsrfToken($client->request('GET', $resetPath));
    $unknown = $client->request('POST', $resetPath, ['_csrf' => $resetCsrf, 'PasswordResetRequestForm' => ['email' => 'unknown@example.invalid']]);
    $known = $client->request('POST', $resetPath, ['_csrf' => $resetCsrf, 'PasswordResetRequestForm' => ['email' => 'stage05-editor@example.invalid']]);
    authCheck($unknown['status'] === 302 && $known['status'] === 302 && $unknown['body'] === $known['body'] && $unknown['headers']['location'] === $known['headers']['location'], 'non-enumerating reset response');
    $files = glob($runtime . '/mail/*.json');
    authCheck(count($files) === 1, 'one isolated reset outbox message');
    $message = json_decode(file_get_contents($files[0]), true);
    $consumePath = $message['resetPath'];
    $mimeFiles = glob($runtime . '/mail/*.eml');
    $mime = file_get_contents($mimeFiles[0]);
    authCheck(count($mimeFiles) === 1 && str_contains($mime, 'To: stage05-editor@example.invalid')
        && str_contains($mime, 'Subject: Reset your KamanCMS password') && str_contains(quoted_printable_decode($mime), $consumePath), 'native mail interface captures usable MIME reset message');
    authCheck($client->request('GET', '/runtime/mail/' . basename($mimeFiles[0]))['status'] === 404, 'MIME capture cannot be served publicly');
    authCheck(!str_contains($known['body'], 'token='), 'token not in request response');
    $resetToken = $admin->query("SELECT password_reset_token FROM `$name`.user WHERE id=1")->fetchColumn();
    $client->request('POST', $resetPath, ['_csrf' => $resetCsrf, 'PasswordResetRequestForm' => ['email' => 'stage05-editor@example.invalid']]);
    authCheck($admin->query("SELECT password_reset_token FROM `$name`.user WHERE id=1")->fetchColumn() === $resetToken, 'valid reset token reused');
    authCheck($client->request('POST', $resetPath, ['_csrf' => $resetCsrf, 'PasswordResetRequestForm' => ['email' => 'unknown@example.invalid']])['status'] === 429, 'reset request 3/900 limiter');
    $consumeCsrf = stage05CsrfToken($client->request('GET', $consumePath));
    authCheck($client->request('POST', $consumePath, ['ResetPasswordForm' => ['password' => 'ResetPassword!2026']])['status'] === 400, 'reset consume CSRF');
    authCheck($client->request('POST', $consumePath, ['_csrf' => $consumeCsrf, 'ResetPasswordForm' => ['password' => 'short']])['status'] === 200, 'reset bcrypt policy validation');
    authCheck($client->request('POST', $consumePath, ['_csrf' => $consumeCsrf, 'ResetPasswordForm' => ['password' => 'ResetPassword!2026']])['status'] === 302, 'reset consumed');
    authCheck($client->request('GET', $consumePath)['status'] === 400, 'reset replay rejected');
    $expired = 'expired_' . (time() - 3601);
    $admin->exec("UPDATE `$name`.user SET password_reset_token=" . $admin->quote($expired) . ' WHERE id=1');
    authCheck($client->request('GET', '/en/site/reset-password?token=' . $expired)['status'] === 400, 'expired reset rejected');
    authCheck($client->request('GET', '/en/site/reset-password?token[]=x')['status'] === 400, 'malformed token rejected');

    $rate = new Stage05HttpClient('http://127.0.0.1:8138', $runtime . '/rate');
    for ($i = 0; $i < 5; ++$i) {
        authCheck(authLogin($rate, 'stage05-member', 'wrong')['status'] === 200, 'failed login ' . $i);
    }
    $blocked = authLogin($rate, ' STAGE05-MEMBER ', $password);
    authCheck(str_contains($blocked['body'], 'Too many login attempts'), 'normalized username + IP limiter');
    authCheck(authLogin($rate, 'stage05-member', $password)['status'] === 200, 'correct password blocked after 5');
    $cache = new Kaman\Yii3\Infrastructure\FileCache($runtime);
    $rateKey = 'login:' . hash('sha256', 'stage05-member|127.0.0.1');
    authCheck($cache->get($rateKey) === 5, 'blocked attempts not counted');
    $entryPath = $runtime . '/yii3-cache/' . hash('sha256', $rateKey) . '.json';
    $entry = json_decode(file_get_contents($entryPath), true);
    authCheck($entry['expires'] > microtime(true) + 880 && $entry['expires'] <= microtime(true) + 900, '900 second sliding failure window');
    $entry['expires'] = microtime(true) - 1;
    file_put_contents($entryPath, json_encode($entry));
    authCheck(authLogin($rate, 'stage05-member', $password)['status'] === 302, 'login after window expires');
    authCheck($cache->get($rateKey) === null, 'success clears limiter');
    authCheck($rate->request('GET', '/admin/user/profile')['status'] === 403, 'non-admin profile denied');
    authCheck($rate->request('GET', '/admin/user/index')['status'] === 403, 'non-admin account administration denied');

    $admin->exec("INSERT INTO `$name`.auth_assignment (item_name,user_id,created_at) VALUES ('downloadResumes',2,0)");
    authCheck($rate->request('GET', $downloadPath)['status'] === 403, 'resume download permission without accessAdmin denied');

    authCheck(authLogin($client, 'stage05-editor', 'ResetPassword!2026', '0')['status'] === 302, 'reset password authenticates');
    $profileCsrf = stage05CsrfToken($client->request('GET', '/admin/user/profile?id=2'));
    $profileInput = ['full_name' => 'Updated own profile', 'email' => 'stage05-editor@example.invalid',
        'username' => 'hijacked', 'role' => 'superAdmin', 'status' => '0', 'auth_key' => 'attacker'];
    authCheck($client->request('POST', '/admin/user/profile?id=2', ['_csrf' => $profileCsrf, 'User' => $profileInput])['status'] === 302, 'profile update');
    $own = $admin->query("SELECT * FROM `$name`.user WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    authCheck($own['full_name'] === 'Updated own profile' && $own['username'] === 'stage05-editor' && (int) $own['status'] === 10 && $own['auth_key'] !== 'attacker', 'profile mass assignment filtered');
    authCheck($admin->query("SELECT full_name FROM `$name`.user WHERE id=2")->fetchColumn() === 'Member fixture'
        && $admin->query("SELECT item_name FROM `$name`.auth_assignment WHERE user_id=1")->fetchColumn() === 'editor', 'profile IDOR and role escalation denied');
    authCheck($client->request('POST', '/admin/user/profile', ['_csrf' => $profileCsrf, 'User' => ['full_name' => ['bad']]])['status'] === 200, 'nested form input rejected without server error');
    authCheck($client->request('GET', '/admin/user/unmapped')['status'] === 404, 'unmapped account action fails closed');

    // Elevate only a fixture account, then exercise the native HTTP management boundary.
    $admin->exec("UPDATE `$name`.auth_assignment SET item_name='superAdmin' WHERE user_id=1");
    $manageCsrf = stage05CsrfToken($client->request('GET', '/admin/user/index'));
    $create = ['username' => 'http-created', 'full_name' => 'HTTP created', 'email' => 'http-created@example.invalid', 'password' => $password, 'role' => 'editor'];
    authCheck($client->request('POST', '/admin/user/index', ['SignupForm' => $create])['status'] === 400, 'account create CSRF');
    $createResponse = $client->request('POST', '/admin/user/index', ['_csrf' => $manageCsrf, 'SignupForm' => $create]);
    authCheck($createResponse['status'] === 302, 'account create HTTP status=' . $createResponse['status'] . ' body=' . $createResponse['body']);
    $created = $admin->query("SELECT * FROM `$name`.user WHERE username='http-created'")->fetch(PDO::FETCH_ASSOC);
    authCheck(is_array($created) && password_verify($password, $created['password_hash']) && password_get_info($created['password_hash'])['options']['cost'] === 13, 'account create bcrypt cost 13');
    $createdPath = '/admin/user/update?id=' . $created['id'];
    authCheck(str_contains($client->request('GET', $createdPath)['body'], 'http-created@example.invalid'), 'account update loads current fields');
    authCheck($client->request('GET', '/admin/user/update?id[]=1')['status'] === 404, 'malformed account ID');
    authCheck($client->request('GET', '/admin/user/update?id=999999')['status'] === 404, 'missing account ID');
    authCheck($client->request('POST', $createdPath, ['_csrf' => $manageCsrf, 'User' => ['full_name' => 'Updated HTTP account', 'role' => 'admin']])['status'] === 302, 'account update HTTP');
    authCheck($admin->query("SELECT item_name FROM `$name`.auth_assignment WHERE user_id=" . (int) $created['id'])->fetchColumn() === 'admin', 'account role update persisted');
    authCheck($client->request('POST', '/admin/user/update?id=1', ['_csrf' => $manageCsrf, 'User' => ['role' => 'editor']])['status'] === 200, 'last super administrator demotion denied');
    authCheck($client->request('POST', '/admin/user/delete?id=1', ['_csrf' => $manageCsrf])['status'] === 200, 'last super administrator deletion denied');
    authCheck($client->request('GET', '/admin/user/delete?id=' . $created['id'])['status'] === 405, 'delete POST only');
    authCheck($client->request('POST', '/admin/user/delete?id=' . $created['id'], [])['status'] === 400, 'account delete CSRF');
    authCheck($client->request('POST', '/admin/user/delete?id=' . $created['id'], ['_csrf' => $manageCsrf])['status'] === 302, 'account delete HTTP');
    authCheck((int) $admin->query("SELECT COUNT(*) FROM `$name`.user WHERE id=" . (int) $created['id'])->fetchColumn() === 0, 'account deletion persisted');
    require __DIR__ . '/account-http.php';
    $logoutCsrf = stage05CsrfToken($client->request('GET', '/admin/user/profile'));
    $client->request('POST', '/en/logout', ['_csrf' => $logoutCsrf]);

    foreach (['/../config/di-web.php', '/storage/resumes/private.pdf', '/runtime/mail/test.json', '/assets/../../config/di-web.php', '/assets/%2e%2e/%2e%2e/config/di-web.php'] as $privatePath) {
        $response = $client->request('GET', $privatePath);
        authCheck($response['status'] === 404 && !str_contains($response['body'], '<?php'), 'private path denied ' . $privatePath . ' status=' . $response['status'] . ' body=' . substr($response['body'], 0, 100));
    }
    $admin->exec("INSERT INTO `$name`.system_setting (`key`,value) VALUES ('maintenance_enabled','1'),('maintenance_message','Fixture maintenance')");
    $maintenance = $client->request('GET', '/fa/stage05-about');
    authCheck($maintenance['status'] === 503 && $maintenance['headers']['retry-after'][0] === '3600', 'maintenance guest gate');
    authCheck($client->request('GET', '/en/login')['status'] === 200, 'maintenance login exemption');
    authCheck($rate->request('GET', '/fa/stage05-about')['status'] === 200, 'maintenance authenticated exemption');
    authCheck(isset($maintenance['headers']['content-security-policy']), 'security headers on maintenance');
    authCheck($client->request('GET', $captchaPath)['status'] === 503, 'maintenance CAPTCHA guest gated, no new exemption');
    authCheck($client->request('GET', '/en/site/request-password-reset')['status'] === 503, 'maintenance reset guest gated');
    authCheck($client->request('GET', $downloadPath)['status'] === 302, 'maintenance admin route still authenticates');
    foreach ([$challengeResponse, $download, $guestDownload, $maintenance, $client->request('GET', '/missing/route')] as $secured) {
        authCheck(($secured['headers']['x-content-type-options'][0] ?? '') === 'nosniff'
            && ($secured['headers']['x-frame-options'][0] ?? '') === 'SAMEORIGIN'
            && ($secured['headers']['permissions-policy'][0] ?? '') === 'camera=(), microphone=(), geolocation=()'
            && ($secured['headers']['referrer-policy'][0] ?? '') === 'strict-origin-when-cross-origin'
            && $secured['headers']['content-security-policy'] === $secured['headers']['content-security-policy-report-only']
            && !isset($secured['headers']['x-powered-by']) && !isset($secured['headers']['strict-transport-security']), 'security header parity across response status ' . $secured['status']);
    }
    $admin->exec("UPDATE `$name`.system_setting SET value='0' WHERE `key`='maintenance_enabled'");
    $admin->exec("DROP TABLE `$name`.system_setting");
    authCheck($client->request('GET', '/fa/stage05-about')['status'] === 200, 'maintenance unavailable storage fails open like Yii2');
    $admin->exec("DROP TABLE `$name`.page");
    $error = $client->request('GET', '/fa/stage05-about');
    authCheck($error['status'] === 500 && $error['body'] === 'Internal Server Error' && isset($error['headers']['content-security-policy']), 'safe errors retain security headers');
    echo "$checks real HTTP authentication checks passed; Yii2/Yii3 cookie and session interoperability verified.\n";
} catch (Throwable $e) {
    foreach (glob($runtime . '/server-*.log') ?: [] as $log) {
        fwrite(STDERR, basename($log) . ': ' . substr(file_get_contents($log), -4500) . "\n");
    }
    throw $e;
} finally {
    foreach (array_reverse($servers) as $server) {
        stage05StopServer($server);
    }
    stage05RemoveDatabase($admin, $name);
    stage05RemoveUser($admin, $appUser);
    stage05DeleteTree($runtime);
    echo "Isolated HTTP fixtures, app user, sessions and outbox removed.\n";
}
