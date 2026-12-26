<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$title = (string) $page['title'];
?>
<article class="dynamic-page">
    <header class="page-header">
        <p class="text-overline"><?= $escape($t('Page')) ?></p>
        <h1><?= $escape($title) ?></h1>
        <?php if (!empty($page['summary'])): ?><p class="page-lead"><?= $escape((string) $page['summary']) ?></p><?php endif; ?>
    </header>
    <?php if ($featuredImage !== null && !str_contains((string) $featuredImage['path'], '..')): ?>
        <img class="page-featured-image" src="/<?= $escape(ltrim(str_replace('\\', '/', (string) $featuredImage['path']), '/')) ?>"
             alt="<?= $escape((string) (($featuredImage['alt_text'] ?? '') ?: $title)) ?>">
    <?php endif; ?>
    <div class="prose rich-content"><?= $html->clean((string) ($page['content'] ?? '')) ?></div>
    <?php if (is_string($editUrl)): ?><p><a class="d-btn d-btn-primary" href="<?= $escape($editUrl) ?>"><?= $escape($t('Edit this page')) ?></a></p><?php endif; ?>
</article>
