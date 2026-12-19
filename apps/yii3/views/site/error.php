<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="card empty-state site-error" role="alert">
    <span class="error-code" aria-hidden="true"><?= (int) $errorCode ?></span>
    <h1><?= $escape($errorName) ?></h1>
    <p><?= $escape($errorMessage) ?></p>
    <p class="text-muted"><?= $escape($t('Please try again or contact us if the problem continues.')) ?></p>
    <a class="d-btn d-btn-primary" href="<?= $escape('/' . $layout['language']) ?>"><?= $escape($t('Back to home')) ?></a>
</div>
