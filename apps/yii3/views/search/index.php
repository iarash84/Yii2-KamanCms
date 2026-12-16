<?php

declare(strict_types=1);

use Kaman\Yii3\Content\PublicIcon;
use Kaman\Yii3\Content\PublicPagination;

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="search-page">
    <div class="page-header"><p class="text-overline"><?= $escape($t('Site search')) ?></p><h1><?= $escape($layout['pageTitle']) ?></h1></div>
    <form action="<?= $escape('/' . $layout['language'] . '/search') ?>" method="get" class="search-form">
        <label for="site-search-query"><?= $escape($t('Search phrase')) ?></label>
        <div class="search-input-row">
            <input id="site-search-query" class="d-input d-input-bordered" type="text" name="q" value="<?= $escape($query) ?>" minlength="2" maxlength="100" required>
            <button type="submit" class="d-btn d-btn-primary"><?= PublicIcon::show('search') ?><?= $escape($t('Search')) ?></button>
        </div>
    </form>
    <?php if ($query !== ''): ?>
        <p class="search-count"><?= $escape($t('{count} results found.', ['count' => (string) $count])) ?></p>
        <div class="search-results">
            <?php foreach ($items as $result): ?>
                <?php
                $resultUrl = $result['type'] === 'page'
                    ? $url('/' . (string) $result['slug'])
                    : $url('/blog/' . (int) $result['id'] . '/' . rawurlencode(str_replace(' ', '_', (string) $result['title'])));
                ?>
                <article class="search-result">
                    <p class="text-overline"><?= $escape($t($result['type'] === 'page' ? 'Page' : 'Blog')) ?></p>
                    <h2><a href="<?= $escape($resultUrl) ?>"><?= $escape((string) $result['title']) ?></a></h2>
                    <div class="text-muted"><?= $html->clean(mb_substr(strip_tags((string) $result['summary']), 0, 240)) ?></div>
                </article>
            <?php endforeach; ?>
            <?php if ($items === []): ?><div class="card empty-state"><h2><?= $escape($t('No results found')) ?></h2><p><?= $escape($t('Try a different search phrase.')) ?></p></div><?php endif; ?>
        </div>
        <?= PublicPagination::render($layout) ?>
    <?php endif; ?>
</div>
