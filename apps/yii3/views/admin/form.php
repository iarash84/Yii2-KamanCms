<?php

declare(strict_types=1);

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$escape = $e;
$inline = !empty($inline);
$renderField = static function (array $field) use ($e): void {
    $id = $e((string) ($field['id'] ?? ''));
    $name = $e((string) $field['name']);
    $type = (string) ($field['type'] ?? 'text');
    $value = (string) ($field['value'] ?? '');
    $required = !empty($field['required']) ? ' required' : '';
    $maxlength = isset($field['maxlength']) ? ' maxlength="' . (int) $field['maxlength'] . '"' : '';
    $dir = isset($field['dir']) ? ' dir="' . $e((string) $field['dir']) . '"' : '';
    $placeholder = isset($field['placeholder']) ? ' placeholder="' . $e((string) $field['placeholder']) . '"' : '';
    $accept = isset($field['accept']) ? ' accept="' . $e((string) $field['accept']) . '"' : '';
    echo '<div class="form-group">';
    if ($type === 'checkbox') {
        echo '<input type="hidden" name="' . $name . '" value="0">';
        echo '<label for="' . $id . '"><input id="' . $id . '" type="checkbox" name="' . $name . '" value="1"' . ((int) $value === 1 ? ' checked' : '') . '> ' . $e((string) $field['label']) . '</label>';
    } else {
        echo '<label for="' . $id . '">' . $e((string) $field['label']) . '</label>';
        if ($type === 'textarea') {
            $rows = (int) ($field['rows'] ?? 4);
            echo '<textarea id="' . $id . '" name="' . $name . '" rows="' . $rows . '" data-rich-editor' . $maxlength . $required . '>' . $e($value) . '</textarea>';
        } elseif ($type === 'select') {
            echo '<select id="' . $id . '" name="' . $name . '"' . $required . '>';
            foreach (($field['options'] ?? []) as $optionValue => $optionLabel) {
                $selected = (string) $optionValue === $value ? ' selected' : '';
                echo '<option value="' . $e((string) $optionValue) . '"' . $selected . '>' . $e((string) $optionLabel) . '</option>';
            }
            echo '</select>';
        } elseif ($type === 'file') {
            echo '<input id="' . $id . '" type="file" name="' . $name . '"' . $accept . '>';
        } else {
            echo '<input id="' . $id . '" type="' . $e($type) . '" name="' . $name . '" value="' . $e($value) . '"' . $maxlength . $dir . $placeholder . $required . '>';
        }
    }
    echo '</div>';
};
?>
<?php if (!$inline): ?>
<?php require __DIR__ . '/_shell-open.php'; ?>
    <div class="page-header"><h1><?= $e((string) $title) ?></h1></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="errors" role="alert">
        <p>Correct the following errors:</p>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e((string) $error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form method="post" action="<?= $e((string) $actionUrl) ?>"<?= !empty($multipart) ? ' enctype="multipart/form-data"' : '' ?> class="admin-form">
    <input type="hidden" name="_csrf" value="<?= $e((string) $csrfToken) ?>">
    <?php foreach ($fields as $field): ?>
        <?php $renderField($field); ?>
    <?php endforeach; ?>
    <?php if (!empty($translations)): ?>
        <fieldset class="translation-fields" dir="ltr">
            <legend>English</legend>
            <?php foreach ($translations as $field): ?>
                <?php $renderField($field); ?>
            <?php endforeach; ?>
        </fieldset>
    <?php endif; ?>
    <div class="form-actions">
        <button type="submit"><?= $e((string) $saveLabel) ?></button>
        <?php if (!empty($cancelUrl)): ?>
            <a href="<?= $e((string) $cancelUrl) ?>"><?= $e((string) ($cancelLabel ?? 'Cancel')) ?></a>
        <?php endif; ?>
    </div>
</form>
<?php if (!$inline): ?>
<?php require __DIR__ . '/_shell-close.php'; ?>
<?php endif; ?>
