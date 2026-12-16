<?php

declare(strict_types=1);

// Included by auth-http.php only, after its exact datadir guard and fixture authorization.
if (!isset($admin, $name, $runtime, $client, $manageCsrf)) {
    throw new RuntimeException('Run auth-http.php, not this fixture fragment.');
}
$startChecks = $checks;
$index = $client->request('GET', '/admin/user/index?language=en');
authCheck(str_contains($index['body'], '<table>') && str_contains($index['body'], 'stage05-member')
    && str_contains($index['body'], 'UserSearch[username]') && str_contains($index['body'], '/admin/user/update?id=2'), 'usable listing, search and administration links');
authCheck(str_contains($index['body'], 'lang="en"') && str_contains($index['body'], 'dir="ltr"'), 'English localized account view');
$fa = $client->request('GET', '/admin/user/profile');
authCheck(str_contains($fa['body'], 'dir="rtl"') && str_contains($fa['body'], 'نام کامل'), 'Persian localized account view');
authCheck(($index['headers']['cache-control'][0] ?? '') === 'no-store', 'private account HTML no-store');
$filtered = $client->request('GET', '/admin/user/index?language=en&UserSearch[username]=stage05-member');
authCheck(str_contains($filtered['body'], 'stage05-member@example.invalid') && !str_contains($filtered['body'], 'stage05-editor@example.invalid'), 'bound listing search filters results');
authCheck(!str_contains($client->request('GET', '/admin/user/index?UserSearch[username]=%25')['body'], 'stage05-member@example.invalid'), 'search wildcard treated literally');
authCheck($client->request('GET', '/admin/user/index?UserSearch[username][]=bad')['status'] === 200, 'malformed search safely redisplayed');
$logView = $client->request('GET', '/admin/user/log?language=en');
authCheck($logView['status'] === 200 && str_contains($logView['body'], 'stage05-editor') && !str_contains($logView['body'], 'password_hash'), 'safe usable login-attempt log');
authCheck($rate->request('GET', '/admin/user/log')['status'] === 403 && $client->request('POST', '/admin/user/log', ['_csrf' => $manageCsrf])['status'] === 405, 'login-attempt log permission gated and read only');
for ($fixture = 1; $fixture <= 21; ++$fixture) {
    $admin->exec("INSERT INTO `$name`.user (username,full_name,email,password_hash,auth_key,status,created_at,updated_at) SELECT 'page-$fixture','Pagination fixture','page-$fixture@example.invalid',password_hash,auth_key,10,0,0 FROM `$name`.user WHERE id=1");
}
$pageOne = $client->request('GET', '/admin/user/index?language=en&UserSearch[full_name]=Pagination');
$pageTwo = $client->request('GET', '/admin/user/index?language=en&UserSearch[full_name]=Pagination&page=2');
authCheck(substr_count($pageOne['body'], '<tr>') === 21 && substr_count($pageTwo['body'], '<tr>') === 2
    && str_contains($pageOne['body'], 'page=2') && str_contains($pageTwo['body'], 'page-21@example.invalid'), 'bounded pagination preserves search across pages');
$admin->exec("DELETE FROM `$name`.user WHERE username LIKE 'page-%'");
$faError = $client->request('POST', '/admin/user/profile', ['_csrf' => $manageCsrf, 'User' => ['full_name' => 'Fixture', 'email' => 'bad']]);
authCheck(str_contains($faError['body'], 'ایمیل معتبر نیست.'), 'Persian validation error localized');
$beforeRow = $admin->query("SELECT * FROM `$name`.user WHERE id=1")->fetch(PDO::FETCH_ASSOC);
$redisplay = $client->request('POST', '/admin/user/profile?language=en', ['_csrf' => $manageCsrf, 'User' => ['full_name' => '<Redisplay>', 'email' => 'bad', 'password' => 'SECRET-PASSWORD']]);
authCheck($redisplay['status'] === 200 && str_contains($redisplay['body'], htmlspecialchars('<Redisplay>', ENT_QUOTES, 'UTF-8')) && str_contains($redisplay['body'], 'role="alert"') && !str_contains($redisplay['body'], 'SECRET-PASSWORD'), 'validation redisplays escaped non-secret submitted fields');
authCheck($admin->query("SELECT * FROM `$name`.user WHERE id=1")->fetch(PDO::FETCH_ASSOC) === $beforeRow, 'validation error makes no database change');
$photoBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
$photoFile = $runtime . '/photo.png';
file_put_contents($photoFile, $photoBytes);
$profilePath = '/admin/user/profile';
$profileFields = ['_csrf' => $manageCsrf, 'User[full_name]' => 'Photo profile', 'User[email]' => 'stage05-editor@example.invalid'];
authCheck(accountUpload($jar, $profilePath, $profileFields, $photoFile)['status'] === 302, 'real multipart profile upload');
$avatar = $admin->query("SELECT avatar FROM `$name`.user WHERE id=1")->fetchColumn();
authCheck(preg_match('#^upload/avatar/[a-f0-9]{32}\.png$#D', $avatar) === 1 && file_get_contents($runtime . '/avatars/' . basename($avatar)) === $photoBytes, 'random compatible avatar path and exact bytes');
$served = $client->request('GET', '/' . $avatar);
authCheck($served['status'] === 200 && $served['body'] === $photoBytes && $served['headers']['content-type'][0] === 'image/png', 'avatar UI URL serves image safely');
$unchanged = $admin->query("SELECT * FROM `$name`.user WHERE id=1")->fetch(PDO::FETCH_ASSOC);
foreach ([['photo.php', $photoFile], ['photo.jpg', $photoFile]] as [$filename, $source]) {
    authCheck(accountUpload($jar, $profilePath, $profileFields, $source, $filename)['status'] === 200, 'avatar extension/MIME mismatch rejected ' . $filename);
}
file_put_contents($runtime . '/fake.png', '<?php SECRET-UPLOAD');
authCheck(accountUpload($jar, $profilePath, $profileFields, $runtime . '/fake.png')['status'] === 200, 'spoofed image bytes rejected');
file_put_contents($runtime . '/large.png', $photoBytes . str_repeat('x', 2 * 1024 * 1024));
authCheck(accountUpload($jar, $profilePath, $profileFields, $runtime . '/large.png')['status'] === 200, 'oversize upload rejected');
authCheck(accountUpload($jar, $profilePath, array_replace($profileFields, ['User[removeAvatar]' => 'yes']))['status'] === 200, 'malformed remove boolean rejected');
authCheck(accountUpload($jar, $profilePath, array_replace($profileFields, ['User[email]' => 'stage05-member@example.invalid']), $photoFile)['status'] === 200, 'new upload plus duplicate email rolled back');
authCheck($admin->query("SELECT * FROM `$name`.user WHERE id=1")->fetch(PDO::FETCH_ASSOC) === $unchanged
    && count(glob($runtime . '/avatars/*')) === 1 && is_file($runtime . '/avatars/' . basename($avatar)), 'validation rollback keeps old row and avatar; staged upload removed');
// Fail only the avatar write after the profile save, proving the outer transaction is atomic.
$admin->exec("CREATE TRIGGER `$name`.avatar_failure BEFORE UPDATE ON `$name`.user FOR EACH ROW BEGIN IF NOT (NEW.avatar <=> OLD.avatar) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='SECRET-DB-FAILURE'; END IF; END");
$failed = accountUpload($jar, $profilePath, array_replace($profileFields, ['User[full_name]' => 'Must roll back']), $photoFile);
authCheck($failed['status'] === 500 && $failed['body'] === 'Internal Server Error', 'database failure after profile save produces generic HTTP error');
authCheck($admin->query("SELECT * FROM `$name`.user WHERE id=1")->fetch(PDO::FETCH_ASSOC) === $unchanged
    && count(glob($runtime . '/avatars/*')) === 1, 'database error rolls back all profile fields and retains original photo');
$admin->exec("DROP TRIGGER `$name`.avatar_failure");
authCheck(accountUpload($jar, $profilePath, $profileFields, $photoFile)['status'] === 302, 'avatar replacement succeeds');
$replacement = $admin->query("SELECT avatar FROM `$name`.user WHERE id=1")->fetchColumn();
authCheck($replacement !== $avatar && !is_file($runtime . '/avatars/' . basename($avatar)) && count(glob($runtime . '/avatars/*')) === 1, 'old photo removed only after successful replacement');
authCheck(accountUpload($jar, $profilePath, array_replace($profileFields, ['User[removeAvatar]' => '1']))['status'] === 302, 'explicit avatar removal');
authCheck($admin->query("SELECT avatar FROM `$name`.user WHERE id=1")->fetchColumn() === null && glob($runtime . '/avatars/*') === [], 'removal clears reference and old bytes');
$createFields = ['_csrf' => $manageCsrf, 'SignupForm[username]' => 'avatar-created', 'SignupForm[full_name]' => 'Avatar created',
    'SignupForm[email]' => 'avatar-created@example.invalid', 'SignupForm[password]' => $password, 'SignupForm[role]' => 'admin',
    'SignupForm[job_title]' => 'Engineer', 'SignupForm[phone]' => '+1 (555) 123-4567', 'SignupForm[website]' => 'example.invalid', 'SignupForm[bio]' => 'Biography'];
authCheck(accountUpload($jar, '/admin/user/index', $createFields, $photoFile, 'photo.png', 'SignupForm')['status'] === 302, 'admin create complete profile with avatar');
$createdAvatarUser = $admin->query("SELECT * FROM `$name`.user WHERE username='avatar-created'")->fetch(PDO::FETCH_ASSOC);
$avatarId = $createdAvatarUser['id'];
$avatarPath = '/admin/user/update?id=' . $avatarId;
authCheck($createdAvatarUser['job_title'] === 'Engineer' && $createdAvatarUser['phone'] === '+15551234567'
    && $createdAvatarUser['website'] === 'https://example.invalid' && $createdAvatarUser['bio'] === 'Biography', 'create profile fields validated and normalized');
$edit = $client->request('GET', $avatarPath . '&language=en');
authCheck(str_contains($edit['body'], 'value="admin" selected') && str_contains($edit['body'], 'User[avatarFile]')
    && !str_contains($edit['body'], $createdAvatarUser['password_hash']), 'update shows assigned role, profile/avatar fields, no credentials');
$dupFields = array_replace($createFields, ['SignupForm[email]' => 'another@example.invalid']);
$avatarCount = count(glob($runtime . '/avatars/*'));
authCheck(accountUpload($jar, '/admin/user/index', $dupFields, $photoFile, 'photo.png', 'SignupForm')['status'] === 200
    && count(glob($runtime . '/avatars/*')) === $avatarCount, 'duplicate create removes staged avatar');
$admin->exec("CREATE TRIGGER `$name`.role_failure BEFORE INSERT ON `$name`.auth_assignment FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='SECRET-ROLE-FAILURE'");
$roleFailure = accountUpload($jar, $avatarPath, ['_csrf' => $manageCsrf, 'User[full_name]' => 'Must not persist', 'User[role]' => 'editor'], $photoFile);
authCheck($roleFailure['status'] === 500 && $admin->query("SELECT full_name FROM `$name`.user WHERE id=$avatarId")->fetchColumn() === 'Avatar created'
    && $admin->query("SELECT item_name FROM `$name`.auth_assignment WHERE user_id=$avatarId")->fetchColumn() === 'admin'
    && count(glob($runtime . '/avatars/*')) === $avatarCount, 'role assignment failure restores account role and avatar without data loss');
$admin->exec("DROP TRIGGER `$name`.role_failure");
$oldCreatedPhoto = $createdAvatarUser['avatar'];
authCheck(accountUpload($jar, $avatarPath, ['_csrf' => $manageCsrf, 'User[full_name]' => 'Admin edited', 'User[role]' => 'editor', 'User[status]' => '0'], $photoFile)['status'] === 302, 'admin update role status profile and avatar together');
authCheck($admin->query("SELECT status FROM `$name`.user WHERE id=$avatarId")->fetchColumn() === 0
    && !is_file($runtime . '/avatars/' . basename($oldCreatedPhoto)), 'admin avatar replacement cleanup and status persist');
$deletePhoto = $admin->query("SELECT avatar FROM `$name`.user WHERE id=$avatarId")->fetchColumn();
authCheck($client->request('POST', '/admin/user/delete?id=' . $avatarId, ['_csrf' => $manageCsrf])['status'] === 302
    && !is_file($runtime . '/avatars/' . basename($deletePhoto)), 'account deletion cleans current avatar');
$guardRow = $admin->query("SELECT * FROM `$name`.user WHERE id=1")->fetch(PDO::FETCH_ASSOC);
authCheck(accountUpload($jar, '/admin/user/update?id=1', ['_csrf' => $manageCsrf, 'User[role]' => 'editor'], $photoFile)['status'] === 200
    && $admin->query("SELECT * FROM `$name`.user WHERE id=1")->fetch(PDO::FETCH_ASSOC) === $guardRow
    && glob($runtime . '/avatars/*') === [], 'last-super-admin denial removes staged photo without changing account');
$auditsBefore = (int) $admin->query("SELECT COUNT(*) FROM `$name`.admin_audit WHERE route LIKE 'admin/user/%'")->fetchColumn();
$client->request('POST', '/admin/user/profile', ['User' => ['full_name' => 'No CSRF']]);
authCheck((int) $admin->query("SELECT COUNT(*) FROM `$name`.admin_audit WHERE route LIKE 'admin/user/%'")->fetchColumn() === $auditsBefore, 'CSRF denial does not run audit action');
$client->request('GET', '/admin/user/profile?id=2&password=SECRET-QUERY&token=SECRET-TOKEN');
$audit = $admin->query("SELECT * FROM `$name`.admin_audit ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
authCheck($audit['route'] === 'admin/user/profile' && $audit['action'] === 'profile' && $audit['method'] === 'GET'
    && (int) $audit['user_id'] === 1 && $audit['ip'] === '127.0.0.1' && json_decode($audit['details'], true) === ['query' => ['id' => '2']], 'account audit Yii2 route/action/actor/query envelope with secret filtering');
$allAudits = json_encode($admin->query("SELECT * FROM `$name`.admin_audit WHERE route LIKE 'admin/user/%'")->fetchAll(PDO::FETCH_ASSOC));
authCheck(!str_contains($allAudits, $password) && !str_contains($allAudits, 'SECRET-') && !str_contains($allAudits, 'password_hash'), 'account audit contains no passwords tokens or submitted bodies');
foreach (['index', 'update', 'delete', 'profile', 'change', 'log'] as $action) {
    authCheck((int) $admin->query("SELECT COUNT(*) FROM `$name`.admin_audit WHERE route='admin/user/$action'")->fetchColumn() > 0, 'account audit integrated ' . $action);
}
$admin->exec("RENAME TABLE `$name`.admin_audit TO `$name`.audit_unavailable");
authCheck($client->request('GET', '/admin/user/profile')['status'] === 200, 'audit failure does not break successful action');
$admin->exec("RENAME TABLE `$name`.audit_unavailable TO `$name`.admin_audit");
// Reset request limiter storage remains isolated; clear only its known fixture key.
$cache->delete('public-rate:' . hash('sha256', 'password-reset|127.0.0.1'));
$admin->exec("UPDATE `$name`.user SET status=0 WHERE id=2");
$resetCsrf = stage05CsrfToken($client->request('GET', $resetPath));
$countMail = count(glob($runtime . '/mail/*.eml'));
$inactiveResponse = $client->request('POST', $resetPath, ['_csrf' => $resetCsrf, 'PasswordResetRequestForm' => ['email' => 'stage05-member@example.invalid']]);
$unknownResponse = $client->request('POST', $resetPath, ['_csrf' => $resetCsrf, 'PasswordResetRequestForm' => ['email' => 'unknown@example.invalid']]);
authCheck($inactiveResponse['status'] === 302 && $inactiveResponse['body'] === $unknownResponse['body']
    && $inactiveResponse['headers']['location'] === $unknownResponse['headers']['location'] && count(glob($runtime . '/mail/*.eml')) === $countMail, 'inactive and unknown reset responses identical and neither captures mail');
$admin->exec("UPDATE `$name`.user SET status=10 WHERE id=2");
$cache->delete('public-rate:' . hash('sha256', 'password-reset|127.0.0.1'));
rename($runtime . '/mail', $runtime . '/saved-mail');
file_put_contents($runtime . '/mail', 'blocked directory');
$failedCapture = $client->request('POST', $resetPath, ['_csrf' => $resetCsrf, 'PasswordResetRequestForm' => ['email' => 'stage05-editor@example.invalid']]);
authCheck($failedCapture['status'] === 302 && $failedCapture['body'] === $unknownResponse['body']
    && $failedCapture['headers']['location'] === $unknownResponse['headers']['location'], 'capture I/O failure remains enumeration-neutral');
unlink($runtime . '/mail');
rename($runtime . '/saved-mail', $runtime . '/mail');
$logs = file_get_contents($runtime . '/logs/stage05.log');
authCheck(!str_contains($logs, 'SECRET-') && !str_contains($logs, (string) $resetToken) && !str_contains($logs, $password), 'failure logs exclude account database and reset secrets');
echo ($checks - $startChecks) . " account UI/avatar/audit/reset HTTP checks passed.\n";
