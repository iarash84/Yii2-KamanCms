<?php

declare(strict_types=1);

use Kaman\Yii3\Content\PublicIcon;

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$layout = is_array($layout ?? null) ? $layout : [];
$language = (string) ($layout['language'] ?? $language ?? 'fa');
$direction = (string) ($layout['direction'] ?? $direction ?? ($language === 'fa' ? 'rtl' : 'ltr'));
$locale = (string) ($layout['locale'] ?? ($language === 'fa' ? 'fa-IR' : 'en-US'));
$pageTitle = (string) ($layout['pageTitle'] ?? $pageTitle ?? 'KamanCMS');
$siteName = (string) ($layout['siteName'] ?? 'KamanCMS');
$languageUrls = $layout['languageUrls'] ?? ($languageUrls ?? ['fa' => '/fa', 'en' => '/en']);
$labels = $layout['labels'] ?? [];
$label = static fn(string $key): string => (string) ($labels[$key] ?? $key);
$alternateLocales = $layout['alternateLocales'] ?? ['fa' => 'fa-IR', 'en' => 'en-US'];
$mainMenu = $layout['mainMenu'] ?? [];
$footerMenu = $layout['footerMenu'] ?? [];
$settings = $layout['settings'] ?? [];
$metaDescription = (string) ($layout['metaDescription'] ?? $metaDescription ?? '');
$metaKeywords = (string) ($layout['metaKeywords'] ?? $metaKeywords ?? '');
$robots = (string) ($layout['robots'] ?? $robots ?? '');
$canonicalUrl = (string) ($layout['canonicalUrl'] ?? $canonicalUrl ?? ($languageUrls[$language] ?? '/' . $language));
$identity = $layout['identity'] ?? null;
$breadcrumbs = $layout['breadcrumbs'] ?? [];
$isGuest = (bool) ($layout['isGuest'] ?? true);
?>
<!doctype html>
<html lang="<?= $escape($locale) ?>" dir="<?= $escape($direction) ?>" data-theme="site-light">
<head>
    <script>(function(){try{var k='color-theme',v=localStorage.getItem(k)||'system',a=['system','site-light','site-dark'],m={light:'site-light',dark:'site-dark'};v=m[v]||v;if(a.indexOf(v)<0)v='system';var d=v==='system'?(matchMedia('(prefers-color-scheme: dark)').matches?'site-dark':'site-light'):v;document.documentElement.dataset.theme=d;document.documentElement.dataset.themePreference=v;}catch(e){document.documentElement.dataset.theme='site-light';}}());</script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4f5fd7">
    <meta name="content-language" content="<?= $escape($locale) ?>">
    <?php if ($metaDescription !== ''): ?><meta name="description" content="<?= $escape($metaDescription) ?>"><?php endif; ?>
    <?php if ($metaKeywords !== ''): ?><meta name="keywords" content="<?= $escape($metaKeywords) ?>"><?php endif; ?>
    <?php if ($robots !== ''): ?><meta name="robots" content="<?= $escape($robots) ?>"><?php endif; ?>
    <?php if (!empty($layout['ogTitle'])): ?><meta property="og:title" content="<?= $escape((string) $layout['ogTitle']) ?>"><?php endif; ?>
    <?php if (!empty($layout['ogDescription'])): ?><meta property="og:description" content="<?= $escape((string) $layout['ogDescription']) ?>"><?php endif; ?>
    <?php if (!empty($layout['ogType'])): ?><meta property="og:type" content="<?= $escape((string) $layout['ogType']) ?>"><?php endif; ?>
    <link rel="canonical" href="<?= $escape($canonicalUrl) ?>">
    <?php foreach ($languageUrls as $code => $href): ?>
        <link rel="alternate" hreflang="<?= $escape((string) ($alternateLocales[$code] ?? $code)) ?>" href="<?= $escape((string) $href) ?>">
    <?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= $escape((string) ($layout['defaultUrl'] ?? ($languageUrls['fa'] ?? '/' . $language))) ?>">
    <link rel="stylesheet" href="/assets/copied/css/fonts.css">
    <link rel="stylesheet" href="/assets/copied/css/app.css">
    <link rel="stylesheet" href="/assets/copied/css/design-system.css">
    <title><?= $escape($pageTitle) ?></title>
</head>
<body class="public-interface">
<div class="site-shell">
    <a class="skip-link" href="#main-content"><?= $escape($label('Skip to main content')) ?></a>
    <header class="site-header">
        <div class="container header-row">
            <a class="brand" href="<?= $escape($languageUrls[$language] ?? '/' . $language) ?>" aria-label="<?= $escape($label('Home')) ?>">
                <span class="brand-mark" aria-hidden="true"><?= $escape((string) ($layout['brandInitial'] ?? 'K')) ?></span>
                <span><?= $escape($siteName) ?></span>
            </a>
            <button class="nav-toggle d-btn d-btn-square d-btn-ghost" type="button" data-nav-toggle aria-expanded="false"
                    aria-controls="primary-navigation" aria-label="<?= $escape($label('Open menu')) ?>"><?= PublicIcon::show('menu') ?></button>
            <nav id="primary-navigation" class="primary-nav" data-primary-nav aria-label="<?= $escape($label('Main navigation')) ?>">
                <ul class="nav-list">
                    <?php if ($mainMenu !== []): ?>
                        <?php foreach ($mainMenu as $item): ?>
                            <li class="<?= !empty($item['children']) ? 'nav-menu' : '' ?>">
                                <?php if (!empty($item['children'])): ?>
                                    <details>
                                        <summary class="nav-summary"><?= $escape((string) $item['label']) ?></summary>
                                        <ul class="nav-submenu">
                                            <?php foreach ($item['children'] as $child): ?>
                                                <li><a href="<?= $escape((string) $child['publicUrl']) ?>" target="<?= $escape((string) $child['target']) ?>"<?= ($child['target'] ?? '') === '_blank' ? ' rel="noopener noreferrer"' : '' ?>><?= $escape((string) $child['label']) ?></a></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </details>
                                <?php else: ?>
                                    <a href="<?= $escape((string) $item['publicUrl']) ?>" target="<?= $escape((string) $item['target']) ?>"<?= ($item['target'] ?? '') === '_blank' ? ' rel="noopener noreferrer"' : '' ?>><?= $escape((string) $item['label']) ?></a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li><a href="<?= $escape($languageUrls[$language] ?? '/' . $language) ?>"<?= ($layout['activeRoute'] ?? '') === 'site-home' ? ' aria-current="page"' : '' ?>><?= $escape($label('Home')) ?></a></li>
                        <li><a href="<?= $escape('/' . $language . '/blog') ?>"<?= str_starts_with((string) ($layout['activeRoute'] ?? ''), 'blog-') ? ' aria-current="page"' : '' ?>><?= $escape($label('Blog')) ?></a></li>
                        <li><a href="<?= $escape('/' . $language . '/sample') ?>"><?= $escape($label('Sample Project')) ?></a></li>
                        <li><a href="<?= $escape('/' . $language . '/about') ?>"><?= $escape($label('About')) ?></a></li>
                        <li><a href="<?= $escape('/' . $language . '/contact') ?>"><?= $escape($label('Contact')) ?></a></li>
                    <?php endif; ?>
                    <li class="header-primary-action"><a class="d-btn d-btn-primary d-btn-sm" href="<?= $escape('/' . $language . '/order') ?>"><?= $escape($label('Request a service')) ?></a></li>
                    <li class="header-icon-action"><a href="<?= $escape('/' . $language . '/search/index') ?>" aria-label="<?= $escape($label('Search')) ?>"><?= PublicIcon::show('search') ?><span class="sr-only"><?= $escape($label('Search')) ?></span></a></li>
                    <li class="appearance-control">
                        <details>
                            <summary class="d-btn d-btn-square d-btn-ghost" aria-label="<?= $escape($label('Color theme')) ?>"><span class="theme-current-icon" data-theme-current-icon><span class="theme-icon-light"><?= PublicIcon::show('sun') ?></span><span class="theme-icon-dark"><?= PublicIcon::show('moon') ?></span></span></summary>
                            <div class="appearance-menu" role="group" aria-label="<?= $escape($label('Color theme')) ?>">
                                <?php foreach ([
                                    ['system', 'settings', 'System theme'],
                                    ['site-light', 'sun', 'Site light'],
                                    ['site-dark', 'moon', 'Site dark'],
                                ] as [$value, $iconName, $text]): ?>
                                    <button class="d-btn d-btn-sm d-btn-ghost" type="button" data-theme-option="<?= $escape($value) ?>" title="<?= $escape($label($text)) ?>" aria-label="<?= $escape($label($text)) ?>"><?= PublicIcon::show($iconName) ?><span><?= $escape($label($text)) ?></span></button>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    </li>
                    <?php if ($identity !== null): ?>
                        <li class="nav-menu">
                            <details>
                                <summary class="nav-summary user-account-summary">
                                    <span class="user-account-avatar" aria-hidden="true"><?php if (!empty($identity['avatarUrl'])): ?><img src="<?= $escape((string) $identity['avatarUrl']) ?>" alt=""><?php else: ?><?= $escape(mb_strtoupper(mb_substr((string) (($identity['full_name'] ?? '') ?: ($identity['username'] ?? '')), 0, 1))) ?><?php endif; ?></span>
                                    <span><strong><?= $escape((string) (($identity['full_name'] ?? '') ?: ($identity['username'] ?? ''))) ?></strong><small><?= $escape((string) (($identity['job_title'] ?? '') ?: '@' . ($identity['username'] ?? ''))) ?></small></span>
                                </summary>
                                <ul class="nav-submenu">
                                    <li><a href="/admin"><?= $escape($label('Admin panel')) ?></a></li>
                                    <li><a href="/admin/user/profile"><?= $escape($label('Edit profile')) ?></a></li>
                                    <li><a href="/admin/user/change"><?= $escape($label('Change Password')) ?></a></li>
                                    <li><form method="post" action="/site/logout"><input type="hidden" name="_csrf" value="<?= $escape((string) ($layout['csrfToken'] ?? '')) ?>"><button type="submit" class="link-button"><?= $escape($label('Logout')) ?></button></form></li>
                                </ul>
                            </details>
                        </li>
                    <?php endif; ?>
                    <li class="language-nav" aria-label="<?= $escape($label('Language')) ?>">
                        <a href="<?= $escape((string) ($languageUrls['fa'] ?? '/fa')) ?>" lang="fa-IR" hreflang="fa-IR"<?= $language === 'fa' ? ' class="active" aria-current="true"' : '' ?>>فارسی</a>
                        <a href="<?= $escape((string) ($languageUrls['en'] ?? '/en')) ?>" lang="en-US" hreflang="en-US"<?= $language === 'en' ? ' class="active" aria-current="true"' : '' ?>>English</a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="main-content" class="site-main" tabindex="-1">
        <div class="container content-shell">
            <section>
                <?php if ($breadcrumbs !== []): ?>
                    <ul class="breadcrumbs" aria-label="<?= $escape($label('Breadcrumb')) ?>"><li><a href="<?= $escape('/' . $language) ?>"><?= $escape($label('Home')) ?></a></li>
<?php foreach ($breadcrumbs as $crumb): ?>
<?php if (is_array($crumb) && !empty($crumb['url'])): ?><li><a href="<?= $escape((string) $crumb['url']) ?>"><?= $escape((string) ($crumb['label'] ?? '')) ?></a></li>
<?php else: ?><li class="active"><?= $escape(is_array($crumb) ? (string) ($crumb['label'] ?? '') : (string) $crumb) ?></li>
<?php endif; ?>
<?php endforeach; ?>
</ul>
                <?php endif; ?>
                <?php foreach (($layout['flashMessages'] ?? []) as $flashIndex => $flashMessage): ?>
                    <?php
                    $flashType = (string) ($flashMessage['type'] ?? 'info');
                    $flashClasses = [
                        'error' => 'd-alert d-alert-error alert-danger',
                        'danger' => 'd-alert d-alert-error alert-danger',
                        'success' => 'd-alert d-alert-success alert-success',
                        'info' => 'd-alert d-alert-info alert-info',
                        'warning' => 'd-alert d-alert-warning alert-warning',
                    ][$flashType] ?? 'd-alert d-alert-info alert-info';
                    ?>
                    <div id="public-flash-<?= $escape($flashType) ?>-<?= (int) $flashIndex ?>" class="<?= $escape($flashClasses) ?>" role="<?= $flashType === 'error' ? 'alert' : 'status' ?>"><span><?= $escape((string) ($flashMessage['message'] ?? '')) ?></span><button type="button" class="d-btn d-btn-sm d-btn-circle d-btn-ghost alert-close" aria-label="<?= $escape($label('Close')) ?>" data-dismiss-alert>×</button></div>
                <?php endforeach; ?>
                <?= $content ?>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <section>
                    <h2><?= $escape($siteName) ?></h2>
                    <p><?= $escape((string) ($settings['Address'] ?? '')) ?></p>
                    <p class="ltr"><?= $escape((string) ($settings['Email'] ?? '')) ?><br><?= $escape((string) ($settings['PhoneNumber'] ?? '')) ?></p>
                    <?php if (!empty($layout['socialLinks'])): ?>
                        <ul class="social-links" aria-label="<?= $escape($label('Social Network')) ?>">
                            <?php foreach ($layout['socialLinks'] as $network => $url): ?>
                                <li><a class="social-link" href="<?= $escape((string) $url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $escape($label((string) $network)) ?>"><?= $escape($label((string) $network)) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
                <nav aria-label="<?= $escape($label('Useful links')) ?>">
                    <h2><?= $escape($label('Useful links')) ?></h2>
                    <ul class="footer-links">
                        <?php if ($footerMenu !== []): ?>
                            <?php foreach ($footerMenu as $item): ?>
                                <li><a href="<?= $escape((string) $item['publicUrl']) ?>" target="<?= $escape((string) $item['target']) ?>"<?= ($item['target'] ?? '') === '_blank' ? ' rel="noopener noreferrer"' : '' ?>><?= $escape((string) $item['label']) ?></a></li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php foreach (($layout['footerLinks'] ?? []) as $link): ?>
                                <li><a href="<?= $escape((string) $link['url']) ?>"><?= $escape((string) $link['label']) ?></a></li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($footerMenu !== [] && !array_filter($footerMenu, static fn(array $item): bool => trim((string) ($item['url'] ?? ''), '/') === 'opportunity')): ?>
                            <li><a href="<?= $escape('/' . $language . '/opportunity') ?>"><?= $escape($label('Job opportunity')) ?></a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
            <div class="footer-bottom">
                <span>&copy; <?= $escape((string) ($layout['year'] ?? date('Y'))) ?> <?= $escape($siteName) ?></span>
                <?php if ($isGuest): ?><a href="<?= $escape('/' . $language . '/login') ?>"><?= $escape($label('Admin login')) ?></a><?php endif; ?>
            </div>
        </div>
    </footer>
</div>
<button id="scroll-to-top" class="d-btn d-btn-circle d-btn-primary" type="button" aria-label="<?= $escape($label('Scroll to top')) ?>"><?= PublicIcon::show('arrow-up') ?></button>
<script src="/js/app.js" defer></script>
</body>
</html>
