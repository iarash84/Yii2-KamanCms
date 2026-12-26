<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php if ($errors !== []): ?>
    <div class="errors" role="alert">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $escape((string) $error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form method="post" action="/<?= $escape($language) ?>/login" class="login-form">
    <input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
    <input type="hidden" name="returnUrl" value="<?= $escape($returnUrl) ?>">
    <label for="username"><?= $escape($usernameLabel) ?></label>
    <input id="username" name="LoginForm[username]" autocomplete="username" maxlength="255" required value="<?= $escape($form->username) ?>">
    <label for="password"><?= $escape($passwordLabel) ?></label>
    <input id="password" type="password" name="LoginForm[password]" autocomplete="current-password" maxlength="4096" required>
    <input type="hidden" name="LoginForm[rememberMe]" value="0">
    <label><input type="checkbox" name="LoginForm[rememberMe]" value="1"<?= in_array($form->rememberMe, [true, 1, '1'], true) ? ' checked' : '' ?>> Remember me</label>
    <button type="submit"><?= $escape($submitLabel) ?></button>
</form>
