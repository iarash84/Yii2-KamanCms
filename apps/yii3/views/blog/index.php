<?php

declare(strict_types=1);

use Kaman\Yii3\Content\PublicIcon;
use Kaman\Yii3\Content\PublicPagination;

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pagination = $layout['pagination'] ?? ['page' => 1, 'pageCount' => 1, 'total' => 0, 'pageSize' => 20];
$tagUrl = static function (string $slug) use ($layout): string {
    $query = $layout['query'];
    $query['BlogSearch']['tag'] = $slug;
    unset($query['page']);
    return '/' . $layout['language'] . '/blog?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
};
$total = (int) ($pagination['total'] ?? 0);
$pageSize = (int) ($pagination['pageSize'] ?? 20);
$currentPage = max(1, (int) ($pagination['page'] ?? 1));
$begin = $total > 0 ? ($currentPage - 1) * $pageSize + 1 : 0;
$end = min($total, $currentPage * $pageSize);
$numberFormatter = new NumberFormatter((string) ($layout['locale'] ?? 'fa-IR'), NumberFormatter::DECIMAL);
$numberFormatter->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);
$formatNumber = static fn(int $number): string => (string) ($numberFormatter->format($number) ?: $number);
?>
<div class="blog-index">
    <div class="page-header page-header-actions"><h1><?= $escape($layout['pageTitle']) ?></h1></div>
    <div class="blog-layout">
        <aside class="blog-sidebar" aria-label="<?= $escape($t('Categories')) ?>">
            <section class="blog-filter">
                <header class="blog-filter-heading"><h2><a href="<?= $escape('/' . $layout['language'] . '/blog/index') ?>"><?= $escape($t('Categories')) ?></a></h2></header>
                <ul class="blog-filter-list">
                    <?php foreach ($categories as $category): ?>
                        <li><a href="<?= $escape('/' . $layout['language'] . '/blog/category/' . (int) $category['id']) ?>"><?= $escape((string) $category['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php if ($tags !== []): ?>
                <section class="blog-filter blog-tags-filter">
                    <header class="blog-filter-heading"><h2><?= $escape($t('Hashtags')) ?></h2></header>
                    <div class="tag-cloud">
                        <?php foreach ($tags as $tag): ?>
                            <a class="tag-chip<?= ($filters['tag'] ?? null) === $tag['slug'] ? ' is-active' : '' ?>" href="<?= $escape($tagUrl((string) $tag['slug'])) ?>">#<?= $escape((string) $tag['name']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </aside>
        <section class="blog-feed" aria-label="<?= $escape($layout['pageTitle']) ?>">
            <div class="list-wrapper" id="list-wrapper"><div class="summary"><?= $t('Showing {begin}-{end} of {total} items.', ['begin' => $formatNumber($begin), 'end' => $formatNumber($end), 'total' => $formatNumber($total)]) ?></div>
                <?php foreach ($items as $post): ?>
<div data-key="<?= (int) $post['id'] ?>"><article class="blog-post content-card">
                        <h2><a href="<?= $escape('/' . $layout['language'] . '/blog/' . (int) $post['id'] . '/' . rawurlencode((string) ($post['subject'] ?? $post['title']))) ?>"><?= $escape((string) $post['title']) ?></a></h2>
                        <div class="article-meta">
                            <span><?= PublicIcon::show('users') ?> <?= $escape((string) ($post['username'] ?? '')) ?></span>
                            <span><time datetime="<?= $escape((string) ($post['created_at'] ?? '')) ?>"><?= $escape((string) ($post['displayDate'] ?? '')) ?></time></span>
                        </div>
                        <div class="content-card-summary"><?= $html->clean((string) ($post['description'] ?? '')) ?></div>
                        <a class="read-more-link" href="<?= $escape('/' . $layout['language'] . '/blog/' . (int) $post['id'] . '/' . rawurlencode((string) ($post['subject'] ?? $post['title']))) ?>"><?= $escape($t('continue reading...')) ?><?= PublicIcon::show('chevron-right') ?></a>
                    </article>
</div>
                <?php endforeach; ?>
                <?php if ($items === []): ?><div class="card empty-state"><h2><?= $escape($t('No content is available yet.')) ?></h2></div><?php endif; ?>
                <?= PublicPagination::render($layout) ?>
            </div>
        </section>
    </div>
</div>
