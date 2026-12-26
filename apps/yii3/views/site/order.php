<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$modelName = 'OrderForm';
$idPrefix = 'orderform';
$fieldValue = static fn(string $name): mixed => array_key_exists($name, $values) ? $values[$name] : null;
$fieldError = static fn(string $name): ?string => isset($errors[$name]) && $errors[$name] !== '' ? (string) $errors[$name] : null;
?>
<div class="site-order public-form-card">
    <header class="public-form-header"><p class="text-overline"><?= $escape($t('Tell us what you need')) ?></p><h1><?= $escape($t('Service request')) ?></h1><p><?= $escape($t('Describe the service you need, your current situation and any constraints. You do not need a complete brief.')) ?></p></header>

    <?php include __DIR__ . '/_submission_expectation.php'; ?>

    <form id="order-form" action="<?= $escape($formAction) ?>" method="post">
<input type="hidden" name="_csrf" value="<?= $escape((string) ($layout['csrfToken'] ?? '')) ?>">
        <?php
        $fields = [
            ['name' => 'name', 'label' => $t('Name and family'), 'type' => 'text', 'required' => true,
                'attrs' => ['autofocus' => true, 'autocomplete' => 'name']],
            ['name' => 'phoneNumber', 'label' => $t('Phone Number'), 'type' => 'tel', 'required' => true,
                'attrs' => ['autocomplete' => 'tel', 'inputmode' => 'tel', 'dir' => 'ltr', 'placeholder' => '+98 912 000 0000']],
            ['name' => 'company', 'label' => $t('Company'), 'type' => 'text', 'required' => false,
                'attrs' => ['autocomplete' => 'organization']],
            ['name' => 'website', 'label' => $t('Website'), 'type' => 'url', 'required' => false,
                'attrs' => ['autocomplete' => 'url', 'dir' => 'ltr', 'placeholder' => 'https://example.com']],
            ['name' => 'email', 'label' => $t('Email'), 'type' => 'email', 'required' => true,
                'attrs' => ['autocomplete' => 'email', 'dir' => 'ltr']],
            ['name' => 'description', 'label' => $t('Request details'), 'type' => 'textarea', 'required' => true, 'textarea' => true,
                'attrs' => ['rows' => 6, 'placeholder' => $t('What outcome do you need, and what is getting in the way today?')]],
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
            <button type="submit" class="d-btn d-btn-primary" name="order-button"><?= $escape($t('Submit service request')) ?></button>
        </div>

    </form>
</div>
