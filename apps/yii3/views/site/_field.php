<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$fieldName = (string) $field['name'];
$idPrefix = (string) $idPrefix;
$modelName = (string) $modelName;
$required = !empty($field['required']);
$error = isset($field['error']) && $field['error'] !== null && $field['error'] !== '' ? (string) $field['error'] : '';
$value = array_key_exists('value', $field) ? $field['value'] : null;
$textarea = !empty($field['textarea']);
$id = $idPrefix . '-' . strtolower($fieldName);
$classes = 'form-group field-' . $idPrefix . '-' . strtolower($fieldName)
    . ($required ? ' required' : '') . ($error !== '' ? ' has-error' : '');
$attributes = [];
if (!$textarea) {
    $attributes[] = 'type="' . $escape((string) ($field['type'] ?? 'text')) . '"';
}
$attributes[] = 'id="' . $escape($id) . '"';
$attributes[] = 'class="form-control"';
$attributes[] = 'name="' . $escape($modelName . '[' . $fieldName . ']') . '"';
if (!$textarea && $value !== null) {
    $attributes[] = 'value="' . $escape((string) $value) . '"';
}
foreach (($field['attrs'] ?? []) as $attribute => $attributeValue) {
    if ($attributeValue === true) {
        $attributes[] = (string) $attribute;
    } elseif ($attributeValue !== false && $attributeValue !== null) {
        $attributes[] = $attribute . '="' . $escape((string) $attributeValue) . '"';
    }
}
if ($required) {
    $attributes[] = 'aria-required="true"';
}
if ($error !== '') {
    $attributes[] = 'aria-invalid="true"';
}
?>
<div class="<?= $escape($classes) ?>">
<label class="control-label" for="<?= $escape($id) ?>"><?= $escape((string) $field['label']) ?></label>
<?php if ($textarea): ?>
<textarea <?= implode(' ', $attributes) ?>><?= $escape($value === null ? '' : (string) $value) ?></textarea>
<?php else: ?>
<input <?= implode(' ', $attributes) ?>>
<?php endif; ?>
<div class="help-block"><?= $escape($error) ?></div>
</div>
