<?php

declare(strict_types=1);

use Kaman\Yii3\Config\AppConfig;
use Kaman\Yii3\Config\RuntimePath;
use Yiisoft\Yii\Runner\Http\HttpApplicationRunner;

$rootPath = dirname(__DIR__);
require $rootPath . '/vendor/autoload.php';

$runtimePath = RuntimePath::resolve($rootPath);
$sessionPath = $runtimePath . '/sessions';
foreach ([$runtimePath, $sessionPath] as $path) {
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('Unable to create isolated Yii3 runtime directory.');
    }
}

if (!session_save_path($sessionPath)) {
    throw new RuntimeException('Unable to configure the isolated Yii3 session directory.');
}

(new HttpApplicationRunner(
    rootPath: $rootPath,
    debug: false,
    checkEvents: false,
    environment: 'test',
))->withConfig(new AppConfig($rootPath))->run();
