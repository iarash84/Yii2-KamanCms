<?php

declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="<?= $escape($language) ?>" dir="<?= $escape($direction) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if (!empty($metaDescription)): ?>
        <meta name="description" content="<?= $escape((string) $metaDescription) ?>">
    <?php endif; ?>
    <?php if (!empty($robots)): ?>
        <meta name="robots" content="<?= $escape((string) $robots) ?>">
    <?php endif; ?>
    <title><?= $escape($pageTitle) ?> | KamanCMS</title>
    <link rel="stylesheet" href="/assets/copied/css/fonts.css">
    <link rel="stylesheet" href="/assets/copied/css/app.css">
    <link rel="stylesheet" href="/assets/copied/css/design-system.css">
    <link rel="stylesheet" href="/assets/stage05.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="<?= $escape($languageUrls[$language] ?? '/' . $language . '/login') ?>">KamanCMS</a>
        <nav aria-label="Language">
            <a href="<?= $escape($languageUrls['fa'] ?? '/fa/login') ?>">فارسی</a>
            <a href="<?= $escape($languageUrls['en'] ?? '/en/login') ?>">English</a>
        </nav>
    </header>
    <main class="content">
        <h1><?= $escape($heading ?? $pageTitle) ?></h1>
        <?= $content ?>
    </main>
    <footer class="site-footer">Yii3 isolated stage 05 sample</footer>
</body>
</html>
