<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = dirname(__DIR__, 3) . '/frontend/web' . str_replace('/', DIRECTORY_SEPARATOR, (string) $path);
if (is_file($file) && str_starts_with((string) $path, '/assets/')) {
    return false;
}

require __DIR__ . '/yii2-app.php';
