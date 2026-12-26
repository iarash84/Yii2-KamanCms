<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$directories = [$root . '/src', $root . '/config', $root . '/public', $root . '/tests', $root . '/views', $root . '/messages'];
$files = [];
foreach ($directories as $directory) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
sort($files);
$failed = 0;
foreach ($files as $file) {
    $output = [];
    $status = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $status);
    if ($status !== 0) {
        $failed++;
        fwrite(STDERR, implode(PHP_EOL, $output) . PHP_EOL);
    }
}
if ($failed > 0) {
    fwrite(STDERR, "{$failed} PHP file(s) failed syntax check." . PHP_EOL);
    exit(1);
}
fwrite(STDOUT, count($files) . " PHP files passed syntax check." . PHP_EOL);
