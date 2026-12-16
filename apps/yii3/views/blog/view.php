<?php

declare(strict_types=1);

use Kaman\Yii3\Content\PublicIcon;

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="blog-view">
    <?php if ($canManageContent): ?>
        <div class="page-actions"><a class="d-btn d-btn-sm d-btn-circle icon-button" href="/admin/blog/update?id=<?= (int) $post['id'] ?>" aria-label="<?= $escape($t('Update')) ?>"><?= $escape($t('Update')) ?></a></div>
    <?php endif; ?>
    <article class="article-page">
        <header class="article-header">
            <p class="text-overline"><?= $escape($t('Blog')) ?></p>
            <h1><?= $escape((string) $post['title']) ?></h1>
            <div class="article-meta">
                <span><?= PublicIcon::show('users') ?> <?= $escape((string) ($post['username'] ?? '')) ?></span>
                <span><time datetime="<?= $escape((string) $post['created_at']) ?>"><?= $escape((string) $post['displayDate']) ?></time></span>
            </div>
        </header>
        <div class="prose rich-content"><?= $html->clean((string) ($post['content'] ?? '')) ?></div>
        <?php if ($post['tags'] !== []): ?>
            <div class="tag-cloud" aria-label="<?= $escape($t('Hashtags')) ?>">
                <?php foreach ($post['tags'] as $tag): ?>
                    <a class="tag-chip" href="<?= $escape('/' . $layout['language'] . '/blog/index?BlogSearch%5Btag%5D=' . rawurlencode((string) $tag['slug'])) ?>">#<?= $escape((string) $tag['name']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</div>
