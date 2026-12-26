<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Kaman\Yii3\Web\AuthAction;

$reflection = new ReflectionClass(AuthAction::class);
$action = $reflection->newInstanceWithoutConstructor();
$method = $reflection->getMethod('isLocalPath');
$cases = [
    '/admin/page/update?id=1' => true,
    'https://example.invalid/' => false,
    '//example.invalid/' => false,
    '/\\example.invalid/' => false,
    '/%5cexample.invalid/' => false,
    "/test\r\nLocation: https://example.invalid" => false,
    '/test%0d%0aLocation:test' => false,
    'relative/path' => false,
];
foreach ($cases as $path => $expected) {
    if ($method->invoke($action, $path) !== $expected) {
        throw new RuntimeException('Return URL validation failed.');
    }
}
echo "8 local return URL checks passed.\n";
