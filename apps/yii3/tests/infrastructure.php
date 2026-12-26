<?php

declare(strict_types=1);

use Kaman\Yii3\Infrastructure\FileCache;
use Kaman\Yii3\Infrastructure\FileLock;

require_once dirname(__DIR__) . '/src/Infrastructure/FileCache.php';
require_once dirname(__DIR__) . '/src/Infrastructure/FileLock.php';

// Child modes belong only to this no-DB test; production has no workers.
if (($argv[1] ?? '') === 'hold') {
    $result = (new FileLock($argv[2]))->synchronized($argv[3], static function (): string {
        echo "READY\n";
        fflush(STDOUT);
        fgets(STDIN);
        return 'released';
    });
    echo $result . "\n";
    exit($result === 'released' ? 0 : 1);
}
if (($argv[1] ?? '') === 'write') {
    $cache = new FileCache($argv[2]);
    echo "READY\n";
    fflush(STDOUT);
    fgets(STDIN);
    for ($i = 0; $i < 200; ++$i) {
        $cache->set('race', ['writer' => $argv[3], 'payload' => str_repeat($argv[3], 8192)]);
        usleep(1000);
    }
    exit(0);
}

$checks = 0;
function infrastructureCheck(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
}
function infrastructureRemove(string $path): void
{
    if (is_dir($path)) {
        foreach (new FilesystemIterator($path) as $item) {
            infrastructureRemove($item->getPathname());
        }
        rmdir($path);
    } else {
        unlink($path);
    }
}
function infrastructureStart(string $mode, string $root, string $key): array
{
    $process = proc_open([PHP_BINARY, __FILE__, $mode, $root, $key],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Cannot start concurrent PHP test process.');
    }
    stream_set_timeout($pipes[1], 10);
    if (fgets($pipes[1]) !== "READY\n") {
        proc_terminate($process);
        foreach ($pipes as $pipe) {
            fclose($pipe);
        }
        proc_close($process);
        throw new RuntimeException('Child process did not become ready.');
    }
    return [$process, $pipes];
}
function infrastructureFinish(array $child): void
{
    [$process, $pipes] = $child;
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    infrastructureCheck(proc_close($process) === 0 && $errors === '', 'child succeeded: ' . $output . $errors);
}

$root = sys_get_temp_dir() . '/stage06-infrastructure-' . bin2hex(random_bytes(8));
$children = [];
mkdir($root, 0700);
try {
    $cache = new FileCache($root);
    $lock = new FileLock($root);
    infrastructureCheck($cache->get('missing', 'fallback') === 'fallback', 'missing entry');
    foreach (['text', '', 0, 1.0, false, null, ['nested' => ['a', 2, null]]] as $index => $value) {
        $cache->set('value-' . $index, $value);
        infrastructureCheck($cache->get('value-' . $index, 'missing') === $value, 'JSON round-trip ' . $index);
    }
    $cache->set('../unsafe/key', 'safe');
    infrastructureCheck($cache->get('../unsafe/key') === 'safe', 'hashed arbitrary key');
    infrastructureCheck(is_file($root . '/yii3-cache/' . hash('sha256', '../unsafe/key') . '.json'), 'cache filename is hashed');
    $cache->delete('../unsafe/key');
    $cache->delete('../unsafe/key');
    infrastructureCheck($cache->get('../unsafe/key', 'gone') === 'gone', 'delete is idempotent');

    $cache->set('ttl', 'expires', 1);
    $cache->set('permanent', 'stays');
    infrastructureCheck($cache->get('ttl') === 'expires', 'live TTL');
    usleep(1100000);
    infrastructureCheck($cache->get('ttl', 'expired') === 'expired', 'TTL expiry');
    infrastructureCheck($cache->get('permanent') === 'stays', 'zero TTL does not expire');
    try {
        $cache->set('permanent', 'wrong', -1);
        throw new RuntimeException('Negative TTL accepted.');
    } catch (InvalidArgumentException) {
        infrastructureCheck($cache->get('permanent') === 'stays', 'negative TTL rejected without overwrite');
    }
    try {
        $cache->set('permanent', NAN);
        throw new RuntimeException('Invalid JSON accepted.');
    } catch (JsonException) {
        infrastructureCheck($cache->get('permanent') === 'stays', 'invalid JSON rejected without overwrite');
    }

    $corruptPath = $root . '/yii3-cache/' . hash('sha256', 'corrupt') . '.json';
    foreach (['{', 'null', '[]', 'a:1:{s:1:"x";s:1:"y";}',
        '{"version":1,"expires":"0","value":"bad"}',
        '{"version":1,"expires":-1,"value":"bad"}',
        '{"version":1,"expires":1e999,"value":"bad"}',
        '{"version":2,"expires":0,"value":"bad"}',
        '{"version":1,"expires":0}'] as $json) {
        file_put_contents($corruptPath, $json);
        infrastructureCheck($cache->get('corrupt', 'miss') === 'miss', 'corrupt entry safely misses');
    }
    $cache->set('corrupt', 'repaired');
    infrastructureCheck($cache->get('corrupt') === 'repaired', 'corrupt entry can be replaced');

    mkdir($root . '/cache');
    $legacy = $root . '/cache/' . hash('sha256', 'legacy') . '.bin';
    $legacyData = 'a:1:{s:5:"value";s:4:"Yii2";}';
    file_put_contents($legacy, $legacyData);
    infrastructureCheck($cache->get('legacy', 'miss') === 'miss', 'Yii2 cache not read');
    $cache->set('legacy', 'Yii3');
    $cache->delete('legacy');
    infrastructureCheck(file_get_contents($legacy) === $legacyData, 'Yii2 cache not changed');
    $otherCache = new FileCache($root . '/other');
    infrastructureCheck($otherCache->get('permanent', 'miss') === 'miss', 'runtime roots isolated');

    infrastructureCheck($lock->synchronized('result', static fn(): string => 'ok') === 'ok', 'callback result returned');
    try {
        $lock->synchronized('exception', static function (): void {
            throw new LogicException('expected');
        });
        throw new RuntimeException('Callback exception swallowed.');
    } catch (LogicException $exception) {
        infrastructureCheck($exception->getMessage() === 'expected', 'callback exception propagated');
    }
    infrastructureCheck($lock->synchronized('exception', static fn(): bool => true) === true, 'exception releases lock');
    infrastructureCheck($lock->synchronized('nested', static fn(): mixed =>
        (new FileLock($root))->synchronized('nested', static fn(): bool => true)) === false, 'same-process contention');

    $children['holder'] = infrastructureStart('hold', $root, '../shared');
    $started = microtime(true);
    infrastructureCheck($lock->synchronized('../shared', static function (): never {
        throw new RuntimeException('Contended callback must not run.');
    }) === false, 'actual process contention');
    infrastructureCheck(microtime(true) - $started < 1, 'contention is nonblocking');
    infrastructureCheck($lock->synchronized('different', static fn(): bool => true) === true, 'different lock keys independent');
    infrastructureCheck((new FileLock($root . '/other'))->synchronized('../shared', static fn(): bool => true) === true, 'lock roots isolated');
    $cache->set('../shared', 'independent');
    infrastructureCheck($cache->get('../shared') === 'independent', 'cache and scoped lock namespaces independent');
    fwrite($children['holder'][1][0], "release\n");
    $child = $children['holder'];
    unset($children['holder']);
    infrastructureFinish($child);
    infrastructureCheck($lock->synchronized('../shared', static fn(): bool => true) === true, 'child release allows reacquisition');
    infrastructureCheck(is_file($root . '/yii3-locks/' . hash('sha256', '../shared') . '.lock'), 'hashed lock file retained for inode safety');

    $cache->set('race', ['writer' => 'A', 'payload' => str_repeat('A', 8192)]);
    foreach (['A', 'B'] as $writer) {
        $children[$writer] = infrastructureStart('write', $root, $writer);
    }
    foreach ($children as $child) {
        fwrite($child[1][0], "start\n");
    }
    for ($i = 0; $i < 200; ++$i) {
        $entry = $cache->get('race');
        infrastructureCheck(is_array($entry) && in_array($entry['writer'] ?? null, ['A', 'B'], true)
            && $entry['payload'] === str_repeat($entry['writer'], 8192), 'concurrent cache reads are whole JSON entries');
        usleep(1000);
    }
    foreach (array_keys($children) as $key) {
        $child = $children[$key];
        unset($children[$key]);
        infrastructureFinish($child);
    }
    infrastructureCheck(glob($root . '/yii3-cache/.write-*') === [], 'atomic write temporary files cleaned');
    echo "PASS: $checks cache/lock checks; real concurrent PHP processes; no database.\n";
} finally {
    foreach ($children as [$process, $pipes]) {
        proc_terminate($process);
        foreach ($pipes as $pipe) {
            fclose($pipe);
        }
        proc_close($process);
    }
    infrastructureRemove($root);
}
