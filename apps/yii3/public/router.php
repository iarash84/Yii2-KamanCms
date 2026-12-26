<?php

declare(strict_types=1);

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$file = str_contains($path, "\0") ? false : realpath(__DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $path));
$publicRoot = realpath(__DIR__);
$allowedExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico', 'woff', 'woff2', 'ttf', 'txt'];

if (
    $file !== false && $publicRoot !== false && is_file($file)
    && str_starts_with($file, $publicRoot . DIRECTORY_SEPARATOR)
    && !str_starts_with(basename($file), '.')
    && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), $allowedExtensions, true)
) {
    return false;
}

if ($path === '/install.php') {
    require __DIR__ . '/install.php';
    return true;
}

require __DIR__ . '/index.php';
