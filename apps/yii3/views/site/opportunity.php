<?php

declare(strict_types=1);

use Kaman\Yii3\Content\PublicIcon;

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$modelName = 'OpportunityForm';
$idPrefix = 'opportunityform';
$fieldValue = static fn(string $name): mixed => array_key_exists($name, $values) ? $values[$name] : null;
$fieldError = static fn(string $name): ?string => isset($errors[$name]) && $errors[$name] !== '' ? (string) $errors[$name] : null;
$resumeError = $fieldError('resume');
?>
<div class="site-opportunity public-form-card">
    <header class="public-form-header">
        <p class="text-overline"><?= $escape($t('Join the team')) ?></p>
        <h1><?= $escape($t('Job opportunity')) ?></h1>
        <p><?= $escape($t('Tell us about yourself and attach your resume so the team can get back to you.')) ?></p>
    </header>
    <div class="prose public-form-intro">
        <?= $opportunityIntro ?>
    </div>

    <?php include __DIR__ . '/_submission_expectation.php'; ?>

    <form id="opportunity-form" class="opportunity-form" action="<?= $escape($formAction) ?>" method="post" enctype="multipart/form-data">
<input type="hidden" name="_csrf" value="<?= $escape((string) ($layout['csrfToken'] ?? '')) ?>">
    <fieldset class="opportunity-form-fieldset">
        <legend><?= $escape($t('Applicant information')) ?></legend>
        <div class="form-grid">
            <?php
            $field = [
                'name' => 'name', 'label' => $t('Name and family'), 'type' => 'text', 'required' => true,
                'value' => $fieldValue('name'), 'error' => $fieldError('name'),
                'attrs' => ['autofocus' => true, 'autocomplete' => 'name'],
            ];
            include __DIR__ . '/_field.php';
            $field = [
                'name' => 'phoneNumber', 'label' => $t('Phone Number'), 'type' => 'tel', 'required' => false,
                'value' => $fieldValue('phoneNumber'), 'error' => $fieldError('phoneNumber'),
                'attrs' => ['autocomplete' => 'tel', 'inputmode' => 'tel', 'dir' => 'ltr', 'placeholder' => '+98 912 000 0000'],
            ];
            include __DIR__ . '/_field.php';
            ?>
        </div>
        <?php
        $field = [
            'name' => 'email', 'label' => $t('Email'), 'type' => 'email', 'required' => true,
            'value' => $fieldValue('email'), 'error' => $fieldError('email'),
            'attrs' => ['autocomplete' => 'email', 'dir' => 'ltr'],
        ];
        include __DIR__ . '/_field.php';
        ?>
    </fieldset>

    <fieldset class="opportunity-form-fieldset">
        <legend><?= $escape($t('Resume')) ?></legend>
        <div class="resume-upload-panel">
            <span class="resume-upload-icon" aria-hidden="true"><?= PublicIcon::show('upload') ?></span>
            <div class="resume-upload-text">
                <strong><?= $escape($t('Attach your resume (PDF)')) ?></strong>
                <p><?= $escape($t('Drag the file here or choose it from your device. Maximum allowed size applies.')) ?></p>
            </div>
            <div class="resume-upload-field field-opportunityform-resume<?= $resumeError !== null ? ' has-error' : '' ?>">
<label class="resume-upload-button" data-replace-label="<?= $escape($t('Replace file')) ?>" for="opportunityform-resume"><?= $escape($t('Choose file')) ?></label>
<input type="hidden" name="OpportunityForm[resume]" value=""><input type="file" id="opportunityform-resume" name="OpportunityForm[resume]" accept="application/pdf" aria-describedby="resume-help" data-resume-input<?= $resumeError !== null ? ' aria-invalid="true"' : '' ?>>

<div class="help-block"><?= $escape($resumeError ?? '') ?></div>
</div>
            <p class="resume-upload-filename" data-resume-filename hidden></p>
            <p id="resume-help" class="resume-upload-help"><?= $escape($t('PDF format, up to 5 MB.')) ?></p>
        </div>
    </fieldset>


    <div class="captcha-panel">
        <p id="captcha-question" class="captcha-question"><?= $escape($captchaQuestion) ?></p>
        <?php
        $field = [
            'name' => 'verifyCode', 'label' => $t('Verify Code'), 'type' => 'text', 'required' => false,
            'value' => $fieldValue('verifyCode'), 'error' => $fieldError('verifyCode'),
            'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'off', 'aria-describedby' => 'captcha-question'],
        ];
        include __DIR__ . '/_field.php';
        ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="d-btn d-btn-primary" name="opportunity-button"><?= $escape($t('Submit application')) ?></button>
    </div>

    </form>
</div>
