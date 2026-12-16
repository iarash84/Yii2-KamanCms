<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$webRoot = realpath(dirname(__DIR__, 3) . '/frontend/web');
$file = $webRoot === false
    ? false
    : realpath($webRoot . str_replace('/', DIRECTORY_SEPARATOR, (string) $path));
$allowedExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico', 'woff', 'woff2', 'ttf', 'txt'];
if (
    $webRoot !== false
    && $file !== false
    && is_file($file)
    && str_starts_with(strtolower($file), strtolower($webRoot . DIRECTORY_SEPARATOR))
    && !str_starts_with(basename($file), '.')
    && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), $allowedExtensions, true)
) {
    return false;
}

$runtimePath = getenv('STAGE05_YII2_RUNTIME_PATH') ?: '';
if ($runtimePath !== '' && str_starts_with((string) $path, '/assets/')) {
    $runtimeAssets = realpath($runtimePath . DIRECTORY_SEPARATOR . 'assets');
    $assetPath = realpath(
        $runtimePath . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, substr((string) $path, strlen('/assets/'))),
    );
    if (
        $runtimeAssets !== false
        && $assetPath !== false
        && is_file($assetPath)
        && str_starts_with(strtolower($assetPath), strtolower($runtimeAssets . DIRECTORY_SEPARATOR))
    ) {
        $mime = mime_content_type($assetPath);
        header('Content-Type: ' . ($mime !== false ? $mime : 'application/octet-stream'));
        header('Content-Length: ' . (string) filesize($assetPath));
        readfile($assetPath);
        return true;
    }
}

require __DIR__ . '/yii2-app.php';
