<?php

declare(strict_types=1);

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
require __DIR__ . '/_shell-open.php';
?>
    <div class="page-header"><h1><?= $e((string) $title) ?></h1></div>
    <?php foreach (($flashMessages ?? []) as $flash): ?>
        <div class="d-alert alert-<?= $e((string) ($flash['type'] ?? 'info')) ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"><?= $e((string) ($flash['message'] ?? '')) ?></div>
    <?php endforeach; ?>
    <dl class="admin-view card">
        <?php foreach ($fields as $field): ?>
            <dt><?= $e((string) $field['label']) ?></dt>
            <dd><?= nl2br($e((string) $field['value'])) ?></dd>
        <?php endforeach; ?>
    </dl>
    <?php if (!empty($english)): ?>
        <section class="translation-view" dir="ltr">
            <h2>English</h2>
            <?php foreach ($english as $attribute => $value): ?>
                <p data-translation="<?= $e((string) $attribute) ?>"><?= $e((string) $value) ?></p>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
    <div class="actions">
        <a class="btn btn-primary" href="<?= $e((string) $editUrl) ?>"><?= $e('Update') ?></a>
        <a class="btn btn-secondary" href="<?= $e((string) $backUrl) ?>"><?= $e('Back') ?></a>
    </div>
<?php require __DIR__ . '/_shell-close.php'; ?>
