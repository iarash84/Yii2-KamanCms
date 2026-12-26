<?php

declare(strict_types=1);

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$shell = is_array($shell ?? null) ? $shell : [];
$active = (string) ($shell['active'] ?? '');
$groups = is_array($shell['groups'] ?? null) ? $shell['groups'] : [];
$user = is_array($shell['user'] ?? null) ? $shell['user'] : ['name' => '', 'username' => '', 'initial' => ''];
$siteName = (string) ($shell['siteName'] ?? 'KamanCMS');
?>
<!DOCTYPE html>
<html lang="fa" dir="<?= $e((string) ($direction ?? 'rtl')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e((string) $title) ?></title>
    <link rel="stylesheet" href="/assets/copied/css/fonts.css">
    <link rel="stylesheet" href="/assets/copied/css/app.css">
    <link rel="stylesheet" href="/assets/copied/css/design-system.css">
    <link rel="stylesheet" href="/assets/copied/css/admin.css">
    <script src="/js/app.js" defer></script>
    <script src="/js/admin.js" defer></script>
</head>
<body class="admin-body" data-csrf-token="<?= $e((string) ($csrfToken ?? '')) ?>">
<a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="site-brand" href="/admin"><?= $e($siteName) ?></a>
        <nav aria-label="حساب مدیریت">
            <ul class="nav-list">
                <li><a href="/admin"><?= $e((string) ($labels['Admin panel'] ?? 'پنل مدیریت')) ?></a></li>
                <?php if ($user['name'] !== ''): ?><li class="user-account-summary"><span class="user-account-avatar" aria-hidden="true"><?= $e((string) $user['initial']) ?></span><span><strong><?= $e((string) $user['name']) ?></strong><small dir="ltr"><?= $e((string) $user['username']) ?></small></span></li><?php endif; ?>
                <li><a href="/site/logout" data-method="post"><?= $e((string) ($labels['Logout'] ?? 'خروج')) ?></a></li>
            </ul>
        </nav>
    </div>
</header>
<main id="main-content" class="site-main" tabindex="-1">
    <div class="container admin-shell">
        <button class="d-btn d-btn-square d-btn-ghost admin-sidebar-toggle" type="button" data-admin-sidebar-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="باز کردن ناوبری مدیریت">☰</button>
        <aside id="admin-sidebar" class="admin-sidebar card" data-admin-sidebar aria-label="پنل مدیریت">
            <div class="admin-sidebar-header">
                <span class="admin-sidebar-mark" aria-hidden="true">K</span>
                <div>
                    <span class="admin-sidebar-context"><?= $e($siteName) ?></span>
                    <h2><?= $e((string) ($labels['Admin panel'] ?? 'پنل مدیریت')) ?></h2>
                </div>
            </div>
            <div class="admin-nav-search">
                <label class="sr-only" for="admin-nav-search">جست‌وجو در منوی مدیریت</label>
                <input id="admin-nav-search" class="d-input d-input-bordered" type="search" data-admin-nav-search placeholder="جست‌وجو در منوی مدیریت" autocomplete="off">
            </div>
            <ul class="admin-nav">
                <?php foreach ($groups as $group): ?>
                    <?php if (!empty($group['label'])): ?><li class="admin-nav-label"><?= $e((string) $group['label']) ?></li><?php endif; ?>
                    <?php foreach (($group['items'] ?? []) as $item): ?>
                        <li><a href="<?= $e((string) $item['href']) ?>"<?= $active === (string) $item['key'] ? ' aria-current="page"' : '' ?>><?= $e((string) $item['label']) ?></a></li>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </ul>
            <p class="admin-nav-empty" data-admin-nav-empty hidden>بخشی پیدا نشد</p>
        </aside>
        <div class="admin-content">
