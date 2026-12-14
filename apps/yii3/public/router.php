<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, (string) $path);

if (is_file($file) && str_starts_with((string) $path, '/assets/')) {
    return false;
}

require __DIR__ . '/index.php';
