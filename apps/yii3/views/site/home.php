<?php

declare(strict_types=1);

use Kaman\Yii3\Content\PublicIcon;

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$homepageDescription = $slides[0]['text'] ?? $t('From product strategy to secure delivery, we turn complex ideas into clear digital experiences.');
?>
<h1 class="sr-only"><?= $escape($layout['pageTitle']) ?></h1>
<section class="hero-slider" data-hero-slider aria-roledescription="carousel" aria-label="<?= $escape($t('Carousel')) ?>">
    <div class="hero-slides">
        <?php foreach ($slides ?: [null] as $index => $slide): ?>
            <?php
            $showContent = $slide === null || (int) $slide['show_content'] === 1;
            $title = $slide ? (string) ($slide['title'] ?? '') : $t('Digital products built for confident growth');
            $text = $slide ? (string) ($slide['text'] ?? '') : $homepageDescription;
            $eyebrow = $slide ? (string) ($slide['eyebrow'] ?? '') : $t('Strategy, design and engineering');
            $primaryLabel = trim((string) ($slide['primary_button_label'] ?? ''));
            $secondaryLabel = trim((string) ($slide['secondary_button_label'] ?? ''));
            $primaryUrl = (string) ($slide['link'] ?? '');
            $secondaryUrl = (string) ($slide['secondary_link'] ?? '');
            $hasPrimary = $slide && $primaryLabel !== '' && preg_match('~^(?:https?://|/|#|mailto:).+~i', $primaryUrl);
            $hasSecondary = $slide && $secondaryLabel !== '' && preg_match('~^(?:https?://|/|#|mailto:).+~i', $secondaryUrl);
            ?>
            <article class="hero hero-slide<?= $index === 0 ? ' is-active' : '' ?><?= !$showContent ? ' hero-slide-image-only' : '' ?>" data-hero-slide aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                <img src="<?= $escape((string) ($slide['imageUrl'] ?? '/img/portfolio/hero-studio.webp')) ?>"
                     alt="<?= $showContent ? '' : $escape($title) ?>" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>"
                     fetchpriority="<?= $index === 0 ? 'high' : 'auto' ?>" width="1536" height="1024">
                <?php if ($showContent): ?>
                    <div class="hero-content">
                        <?php if (trim($eyebrow) !== ''): ?><p class="text-overline"><?= $escape($eyebrow) ?></p><?php endif; ?>
                        <?php if (trim($title) !== ''): ?><h2><?= $escape($title) ?></h2><?php endif; ?>
                        <?php if (trim($text) !== ''): ?><?= $html->clean($text) ?><?php endif; ?>
                        <div class="hero-actions">
                            <a class="d-btn d-btn-primary" href="<?= $escape($hasPrimary ? $primaryUrl : $url('/order')) ?>"><?= $escape($hasPrimary ? $primaryLabel : $t('Request a service')) ?></a>
                            <a class="d-btn d-btn-outline hero-secondary-action" href="<?= $escape($hasSecondary ? $secondaryUrl : $url('/sample')) ?>"><?= $escape($hasSecondary ? $secondaryLabel : $t('View selected work')) ?></a>
                        </div>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (count($slides) > 1): ?>
        <div class="hero-slider-controls">
            <button class="d-btn d-btn-circle d-btn-ghost" type="button" data-hero-previous aria-label="<?= $escape($t('Previous slide')) ?>"><?= PublicIcon::show('chevron-left') ?></button>
            <div class="hero-slider-dots">
                <?php foreach ($slides as $index => $slide): ?>
                    <button type="button" data-hero-dot="<?= $index ?>" aria-label="<?= $escape($t('Go to slide {number}', ['number' => $index + 1])) ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>"></button>
                <?php endforeach; ?>
            </div>
            <button class="d-btn d-btn-circle d-btn-ghost" type="button" data-hero-next aria-label="<?= $escape($t('Next slide')) ?>"><?= PublicIcon::show('chevron-right') ?></button>
        </div>
    <?php endif; ?>
</section>

<ul class="home-trust-strip" aria-label="<?= $escape($t('How we work')) ?>">
    <li><?= PublicIcon::show('check') ?><span><strong><?= $escape($t('Clear scope')) ?></strong><small><?= $escape($t('Shared goals before delivery starts')) ?></small></span></li>
    <li><?= PublicIcon::show('activity') ?><span><strong><?= $escape($t('Measurable outcomes')) ?></strong><small><?= $escape($t('Decisions tied to product signals')) ?></small></span></li>
    <li><?= PublicIcon::show('settings') ?><span><strong><?= $escape($t('Security by design')) ?></strong><small><?= $escape($t('Risk considered throughout delivery')) ?></small></span></li>
</ul>

<?php foreach ($sections as $section): ?>
    <section class="section home-section home-section-<?= $escape((string) $section['type']) ?>" aria-labelledby="home-section-<?= (int) $section['id'] ?>">
        <div class="section-heading">
            <p class="text-overline"><?= $escape((string) ($section['subtitle'] ?? '')) ?></p>
            <h2 id="home-section-<?= (int) $section['id'] ?>"><?= $escape((string) $section['title']) ?></h2>
        </div>
        <?php if (!empty($section['content'])): ?><div class="home-section-intro prose"><?= $html->clean((string) $section['content']) ?></div><?php endif; ?>
        <?php if ($section['type'] === 'features'): ?>
            <div class="card-grid home-feature-grid">
                <article class="card"><span class="card-icon">01</span><h3><?= $escape($t('Product strategy')) ?></h3><p><?= $escape($t('Align user needs, business value and a focused delivery roadmap.')) ?></p></article>
                <article class="card"><span class="card-icon">02</span><h3><?= $escape($t('Web development')) ?></h3><p><?= $escape($t('Build fast, accessible experiences on a maintainable foundation.')) ?></p></article>
                <article class="card"><span class="card-icon">03</span><h3><?= $escape($t('Ongoing support')) ?></h3><p><?= $escape($t('Learn from real usage and improve the product after launch.')) ?></p></article>
            </div>
        <?php elseif ($section['type'] === 'stats'): ?>
            <div class="home-stats">
                <div><strong><?= $escape($stats['projects']) ?></strong><span><?= $escape($t('Completed projects')) ?></span></div>
                <div><strong><?= $escape($stats['articles']) ?></strong><span><?= $escape($t('Published articles')) ?></span></div>
                <div><strong><?= $escape($stats['answers']) ?></strong><span><?= $escape($t('Helpful answers')) ?></span></div>
            </div>
        <?php elseif ($section['type'] === 'portfolio'): ?>
            <div class="card-grid">
                <?php foreach ($portfolio as $item): ?>
                    <article class="card content-card home-portfolio-card">
                        <div class="home-portfolio-image"><img src="<?= $escape((string) $item['imageUrl']) ?>" alt="<?= $escape((string) $item['title']) ?>" loading="lazy" width="768" height="512"></div>
                        <div class="home-portfolio-body"><h3><?= $escape((string) $item['title']) ?></h3><div class="content-card-summary"><?= $html->clean((string) ($item['content'] ?? '')) ?></div></div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="section-action"><a class="d-btn d-btn-outline" href="<?= $escape($url('/sample')) ?>"><?= $escape($t('View all')) ?></a></p>
        <?php elseif ($section['type'] === 'posts'): ?>
            <div class="card-grid">
                <?php foreach ($posts as $post): ?>
                    <article class="card content-card"><h3><a href="<?= $escape($url('/blog/' . (int) $post['id'] . '/' . rawurlencode((string) $post['subject']))) ?>"><?= $escape((string) $post['title']) ?></a></h3><p class="content-card-summary"><?= $escape((string) ($post['description'] ?? '')) ?></p></article>
                <?php endforeach; ?>
            </div>
            <p class="section-action"><a class="d-btn d-btn-outline" href="<?= $escape($url('/blog')) ?>"><?= $escape($t('View all')) ?></a></p>
        <?php elseif ($section['type'] === 'faqs'): ?>
            <div class="faq-list">
                <?php foreach ($faqs as $faq): ?>
                    <details class="card faq-item"><summary><span><?= $escape((string) $faq['question']) ?></span><span class="faq-toggle" aria-hidden="true"><?= PublicIcon::show('chevron-down') ?></span></summary><div class="faq-answer"><?= $html->clean((string) ($faq['answer'] ?? '')) ?></div></details>
                <?php endforeach; ?>
            </div>
        <?php elseif ($section['type'] === 'cta'): ?>
            <div class="home-cta-actions"><a class="d-btn d-btn-primary" href="<?= $escape($url('/contact')) ?>"><?= $escape($t('Contact')) ?></a><a class="d-btn d-btn-outline" href="<?= $escape($url('/order')) ?>"><?= $escape($t('Service request')) ?></a></div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php if (trim($homeContent) !== ''): ?>
    <section class="card prose" aria-label="<?= $escape($t('About')) ?>"><?= $html->clean($homeContent) ?></section>
<?php endif; ?>
