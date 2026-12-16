<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<article class="site-about longform-page">
    <header class="page-header">
        <p class="text-overline"><?= $escape($t('About')) ?></p>
        <h1><?= $escape($layout['pageTitle']) ?></h1>
    </header>
    <div class="prose rich-content" itemprop="articleBody"><?= $html->clean($aboutContent) ?></div>
</article>
