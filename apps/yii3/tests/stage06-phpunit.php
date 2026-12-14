<?php

declare(strict_types=1);

$runtime = getenv('STAGE06_RUNTIME');
if (getenv('STAGE06_ISOLATED_TARGET') !== '1' || !is_string($runtime) || !is_dir($runtime)
    || !preg_match('/^stage06_[a-f0-9]{16}_[ab]$/D', (string) getenv('TEST_DB_NAME'))
    || getenv('TEST_DB_HOST') !== '127.0.0.1' || getenv('TEST_DB_PORT') !== '13362'
    || !preg_match('/^s06_[a-f0-9]{16}_[ab]$/D', (string) getenv('TEST_DB_USER'))) {
    throw new RuntimeException('Refusing PHPUnit without owned isolated resources.');
}
foreach (['HOST', 'PORT', 'NAME', 'USER', 'PASSWORD'] as $setting) {
    if (getenv('TEST_DB_' . $setting) !== getenv('STAGE06_DB_' . $setting)) {
        throw new RuntimeException('PHPUnit connection differs from the owned database.');
    }
}
$root = dirname(__DIR__, 3);
$temporaryConfigs = [];
try {
    foreach (['common/config/params-local.php', 'frontend/config/params-local.php'] as $file) {
        $path = $root . '/' . $file;
        if (file_exists($path)) {
            continue;
        }
        // Exclusive creation never truncates an existing developer configuration.
        $handle = fopen($path, 'x');
        if ($handle === false) {
            throw new RuntimeException('Could not create temporary PHPUnit configuration: ' . $file);
        }
        $temporaryConfigs[] = $path;
        try {
            $content = "<?php\nreturn [];\n";
            if (fwrite($handle, $content) !== strlen($content)) {
                throw new RuntimeException('Could not write temporary PHPUnit configuration: ' . $file);
            }
        } finally {
            fclose($handle);
        }
    }
    require $root . '/tests/bootstrap.php';
} finally {
    foreach ($temporaryConfigs as $path) {
        if (!unlink($path)) {
            throw new RuntimeException('Could not remove temporary PHPUnit configuration: ' . $path);
        }
    }
}
$expected = 'c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db';
if (strtolower(rtrim(str_replace('\\', '/', (string) Yii::$app->db->createCommand('SELECT @@datadir')->queryScalar()), '/')) !== $expected) {
    throw new RuntimeException('Unexpected MySQL data directory.');
}
foreach (['web/assets', 'web/upload', 'storage/resumes', 'runtime', 'mutex', 'mail'] as $directory) {
    mkdir($runtime . '/' . $directory, 0700, true);
}
// Copy read-only public assets needed by rendering/existence tests; uploads stay isolated.
$copy = static function (string $source, string $target) use (&$copy): void {
    if (!is_dir($target)) {
        mkdir($target, 0700, true);
    }
    foreach (new FilesystemIterator($source) as $entry) {
        if ($entry->isDir()) {
            $copy($entry->getPathname(), $target . '/' . $entry->getFilename());
        } else {
            copy($entry->getPathname(), $target . '/' . $entry->getFilename());
        }
    }
};
$root = dirname(__DIR__, 3);
foreach (['img', 'css', 'js', 'fonts'] as $directory) {
    if (is_dir($root . '/frontend/web/' . $directory)) {
        $copy($root . '/frontend/web/' . $directory, $runtime . '/web/' . $directory);
    }
}
Yii::$app->setRuntimePath($runtime . '/runtime');
Yii::setAlias('@webroot', $runtime . '/web');
Yii::setAlias('@storage', $runtime . '/storage');
Yii::$app->set('cache', ['class' => yii\caching\ArrayCache::class]);
Yii::$app->set('session', ['class' => yii\web\Session::class, 'savePath' => $runtime . '/runtime']);
Yii::$app->set('mutex', ['class' => yii\mutex\FileMutex::class, 'mutexPath' => $runtime . '/mutex']);
Yii::$app->assetManager->basePath = $runtime . '/web/assets';
Yii::$app->mailer->fileTransportPath = $runtime . '/mail';
foreach (Yii::$app->log->targets as $target) {
    if ($target instanceof yii\log\FileTarget) {
        $target->logFile = $runtime . '/runtime/app.log';
    }
}
