<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pagination = $layout['pagination'] ?? ['page' => 1, 'pageCount' => 1, 'query' => []];
$pageUrl = static function (int $page) use ($layout): string {
    $query = $layout['query'];
    if ($page <= 1) {
        unset($query['page']);
    } else {
        $query['page'] = $page;
    }
    return $layout['path'] . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
};
?>
<div class="page-header page-header-actions">
    <div><p class="text-overline"><?= $escape($t('Selected work')) ?></p><h1><?= $escape($layout['pageTitle']) ?></h1></div>
</div>
<?php if ($items === []): ?>
    <section class="card empty-state">
        <span class="icon empty-state-icon" aria-hidden="true">▧</span>
        <h2><?= $escape($t('No portfolio items yet')) ?></h2>
        <p><?= $escape($t('Portfolio items will be displayed here after they are added.')) ?></p>
    </section>
<?php else: ?>
    <div class="portfolio-grid">
        <?php foreach ($items as $item): ?>
            <article class="portfolio-card card">
                <div class="portfolio-media">
                    <img src="<?= $escape((string) $item['imageUrl']) ?>" alt="<?= $escape((string) $item['title']) ?>" loading="lazy" width="768" height="512">
                </div>
                <div class="portfolio-body">
                    <h2><?= $escape((string) $item['title']) ?></h2>
                    <div class="text-muted"><?= $html->clean((string) ($item['content'] ?? '')) ?></div>
                    <?php if (!empty($item['link_url'])): ?>
                        <a class="portfolio-link" href="<?= $escape((string) $item['link_url']) ?>" rel="noopener noreferrer"><?= $escape((string) (($item['link_label'] ?? '') ?: $t('View project'))) ?> ↗</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
