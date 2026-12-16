<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="card empty-state">
    <h1><?= $escape($t('The requested page does not exist.')) ?></h1>
    <a class="d-btn d-btn-primary" href="<?= $escape($layout['languageUrls'][$layout['language']] ?? '/') ?>"><?= $escape($t('Home')) ?></a>
</section>
