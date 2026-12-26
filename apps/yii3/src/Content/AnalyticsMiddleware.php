<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Kaman\Yii3\Console\AnalyticsQueue;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/** Enqueues anonymous public GET visits in the same event format as Yii2 VisitorAnalytics. */
final class AnalyticsMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AnalyticsQueue $queue,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        try {
            $this->record($request, $response);
        } catch (Throwable $exception) {
            $this->logger->warning('Visitor statistics could not be recorded: ' . $exception->getMessage());
        }
        return $response;
    }

    private function record(ServerRequestInterface $request, ResponseInterface $response): void
    {
        if (strtoupper($request->getMethod()) !== 'GET') {
            return;
        }
        if ($request->hasHeader('X-Requested-With')) {
            return;
        }
        $path = $request->getUri()->getPath();
        if ($path === '' || $path === '/admin' || str_starts_with($path, '/admin/')) {
            return;
        }
        if ($response->getStatusCode() >= 400) {
            return;
        }
        $userAgent = trim($request->getHeaderLine('User-Agent'));
        if ($userAgent === '' || preg_match('/bot|crawl|spider|slurp|preview|monitor/i', $userAgent) === 1) {
            return;
        }
        $secret = trim((string) getenv('APP_ANALYTICS_KEY'));
        if ($secret === '') {
            throw new \RuntimeException('APP_ANALYTICS_KEY is not configured.');
        }
        $date = gmdate('Y-m-d');
        $normalized = '/' . ltrim($path, '/');
        $normalized = mb_substr($normalized === '/' ? '/' : rtrim($normalized, '/'), 0, 500);
        $server = $request->getServerParams();
        $ip = (string) ($server['REMOTE_ADDR'] ?? '');
        $country = 'ZZ';
        foreach (['CF-IPCountry', 'X-Country-Code'] as $header) {
            $code = strtoupper(trim($request->getHeaderLine($header)));
            if (preg_match('/^[A-Z]{2}$/', $code) === 1) {
                $country = $code;
                break;
            }
        }
        $this->queue->enqueue([
            'event_id' => bin2hex(random_bytes(16)),
            'date' => $date,
            'path' => $normalized,
            'country' => $country,
            'visitor_hash' => hash_hmac('sha256', $date . '|' . $ip . '|' . $userAgent, $secret),
        ]);
    }
}
