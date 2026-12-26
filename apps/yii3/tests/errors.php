<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$records = [];
$logger = new class($records) extends Psr\Log\AbstractLogger {
    public array $records = [];
    public function __construct(array $records) {}
    public function log($level, Stringable|string $message, array $context = []): void
    {
        $this->records[] = [$level, (string) $message, $context];
    }
};
$middleware = new Kaman\Yii3\Config\AppErrorMiddleware(new HttpSoft\Message\ResponseFactory(), new HttpSoft\Message\StreamFactory(), $logger);
$handler = new class implements Psr\Http\Server\RequestHandlerInterface {
    public function handle(Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface
    {
        throw new RuntimeException('password=stage06-canary; ciphertext=stage06-canary; SQL secret');
    }
};
$request = (new HttpSoft\Message\ServerRequestFactory())->createServerRequest('POST', 'https://example.invalid/reset/stage06-canary?token=stage06-canary')->withParsedBody(['password' => 'stage06-canary']);
$response = $middleware->process($request, $handler);
if ($response->getStatusCode() !== 500 || (string) $response->getBody() !== 'Internal Server Error' || $logger->records !== [['error', 'Yii3 request failed.', []]] || str_contains(json_encode($logger->records), 'stage06-canary')) {
    throw new RuntimeException('Error response or log disclosed request/exception details.');
}
echo "PASS: injected exception returns generic 500; log excludes exception, trace, URL, body and secrets.\n";
