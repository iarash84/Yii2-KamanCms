<?php

declare(strict_types=1);

// Runs the isolated Yii3 test suite sequentially against the dedicated test MySQL instance.
$root = dirname(__DIR__, 3);
$environment = array_merge(getenv(), [
    'STAGE05_ISOLATED_TARGET' => '1',
    'STAGE05_ADMIN_DSN' => getenv('STAGE05_ADMIN_DSN') ?: 'mysql:host=127.0.0.1;port=13362;charset=utf8mb4',
    'STAGE05_ADMIN_USER' => getenv('STAGE05_ADMIN_USER') ?: 'root',
    'STAGE05_ADMIN_PASSWORD' => getenv('STAGE05_ADMIN_PASSWORD') !== false ? (string) getenv('STAGE05_ADMIN_PASSWORD') : '',
    'STAGE06_ISOLATED_TARGET' => '1',
]);
$tests = [
    'security-slice', 'contract', 'public-contract', 'public-forms', 'admin-content',
    'admin-operations', 'auth-http', 'rbac-db', 'identity', 'compatibility', 'data',
    'console-operations', 'errors', 'infrastructure', 'rbac', 'security',
];
$failed = [];
foreach ($tests as $test) {
    $script = __DIR__ . '/' . $test . '.php';
    echo "== $test ==\n";
    $process = proc_open([PHP_BINARY, $script], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, $root, $environment);
    if (!is_resource($process)) {
        fwrite(STDERR, "Could not start $test\n");
        exit(1);
    }
    fclose($pipes[0]);
    $status = proc_close($process);
    if ($status !== 0) {
        $failed[] = $test . '=' . $status;
    }
}
if ($failed !== []) {
    fwrite(STDERR, 'Failed: ' . implode(', ', $failed) . "\n");
    exit(1);
}
echo "All Yii3 tests passed (" . count($tests) . " scripts).\n";
