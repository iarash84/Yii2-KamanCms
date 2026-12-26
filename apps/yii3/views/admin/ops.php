<?php

declare(strict_types=1);

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$escape = $e;
require __DIR__ . '/_shell-open.php';
?>
    <?php foreach (($flashMessages ?? []) as $flash): ?>
        <div class="d-alert alert-<?= $e((string) ($flash['type'] ?? 'info')) ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"><?= $e((string) ($flash['message'] ?? '')) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
<?php require __DIR__ . '/_shell-close.php'; ?>
