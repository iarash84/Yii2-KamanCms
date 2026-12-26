<?php

declare(strict_types=1);

use Kaman\Yii3\Content\PublicIcon;

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<header class="faq-hero">
    <div><p class="text-overline"><?= $escape($t('Help center')) ?></p><h1><?= $escape($layout['pageTitle']) ?></h1><p><?= $escape($t('Find clear answers to the most common questions.')) ?></p></div>
    <span class="faq-count"><?= count($models) ?><small><?= $escape($t('Answers')) ?></small></span>
</header>
<div class="faq-list" data-faq-list>
    <?php if ($models === []): ?><div class="card empty-state"><?= $escape($t('No content is available yet.')) ?></div><?php endif; ?>
    <?php foreach ($models as $model): ?>
        <details class="card faq-item">
            <summary><span><?= $escape((string) $model['question']) ?></span><span class="faq-toggle" aria-hidden="true"><?= PublicIcon::show('chevron-down') ?></span></summary>
            <div class="faq-answer"><?= $html->clean((string) ($model['answer'] ?? '')) ?></div>
        </details>
    <?php endforeach; ?>
</div>
