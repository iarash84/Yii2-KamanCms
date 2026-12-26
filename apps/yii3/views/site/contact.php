<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$modelName = 'ContactForm';
$idPrefix = 'contactform';
$fieldValue = static fn(string $name): mixed => array_key_exists($name, $values) ? $values[$name] : null;
$fieldError = static fn(string $name): ?string => isset($errors[$name]) && $errors[$name] !== '' ? (string) $errors[$name] : null;
?>
<div class="site-contact public-form-card">
    <header class="public-form-header"><p class="text-overline"><?= $escape($t('Talk to the team')) ?></p><h1><?= $escape($t('Contact')) ?></h1><p><?= $escape($t('Send a question or share the context you would like us to understand.')) ?></p></header>

    <?php include __DIR__ . '/_submission_expectation.php'; ?>

    <form id="contact-form" action="<?= $escape($formAction) ?>" method="post">
<input type="hidden" name="_csrf" value="<?= $escape((string) ($layout['csrfToken'] ?? '')) ?>">
        <?php
        $fields = [
            ['name' => 'name', 'label' => $t('Name and family'), 'type' => 'text', 'required' => true,
                'attrs' => ['autofocus' => true, 'autocomplete' => 'name']],
            ['name' => 'phoneNumber', 'label' => $t('Phone Number'), 'type' => 'tel', 'required' => false,
                'attrs' => ['autocomplete' => 'tel', 'inputmode' => 'tel', 'dir' => 'ltr', 'placeholder' => '+98 912 000 0000']],
            ['name' => 'email', 'label' => $t('Email'), 'type' => 'email', 'required' => true,
                'attrs' => ['autocomplete' => 'email', 'dir' => 'ltr']],
            ['name' => 'subject', 'label' => $t('Subject'), 'type' => 'text', 'required' => true, 'attrs' => []],
            ['name' => 'body', 'label' => $t('Body'), 'type' => 'textarea', 'required' => true, 'textarea' => true,
                'attrs' => ['rows' => 6]],
        ];
        foreach ($fields as $item) {
            $field = $item + ['value' => $fieldValue($item['name']), 'error' => $fieldError($item['name'])];
            include __DIR__ . '/_field.php';
        }
        ?>
        <div class="captcha-panel">
            <p id="captcha-question" class="captcha-question"><?= $escape($captchaQuestion) ?></p>
            <?php
            $field = [
                'name' => 'verifyCode',
                'label' => $t('Verify Code'),
                'type' => 'text',
                'required' => false,
                'value' => $fieldValue('verifyCode'),
                'error' => $fieldError('verifyCode'),
                'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'off', 'aria-describedby' => 'captcha-question'],
            ];
            include __DIR__ . '/_field.php';
            ?>
        </div>

        <div class="form-group">
            <button type="submit" class="d-btn d-btn-primary" name="contact-button"><?= $escape($t('Send message')) ?></button>
        </div>

    </form>
</div>
