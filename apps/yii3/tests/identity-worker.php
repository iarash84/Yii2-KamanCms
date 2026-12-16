<?php

declare(strict_types=1);

use Kaman\Yii3\Auth\AccountService;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;

require dirname(__DIR__) . '/vendor/autoload.php';
$name = $argv[1] ?? '';
if (preg_match('/^stage07_identity_[a-f0-9]{16}$/D', $name) !== 1) {
    throw new RuntimeException('Only disposable identity fixtures are allowed.');
}
$db = new Connection(new Driver("mysql:host=127.0.0.1;port=13362;dbname=$name;charset=utf8mb4", 'root', ''));
$service = new AccountService($db);
echo "READY\n";
fflush(STDOUT);
fgets(STDIN);
try {
    $result = match ($argv[2]) {
        'reset' => $service->resetPassword($argv[3], 'ConcurrentPassword!2026'),
        'demote' => (static function () use ($service, $argv): bool {
            $service->update($argv[3], ['role' => 'editor']);
            return true;
        })(),
        default => throw new RuntimeException('Unknown worker operation.'),
    };
    echo $result ? "SUCCESS\n" : "DENIED\n";
} catch (DomainException) {
    echo "DENIED\n";
} finally {
    $db->close();
}
