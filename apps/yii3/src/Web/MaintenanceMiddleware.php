<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Kaman\Yii3\Infrastructure\SystemSettings;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\User\CurrentUser;

final class MaintenanceMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly SystemSettings $settings,
        private readonly CurrentUser $user,
        private readonly ResponseFactoryInterface $responses,
        private readonly StreamFactoryInterface $streams
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            $enabled = filter_var($this->settings->getValue('maintenance_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
            $message = (string) $this->settings->getValue('maintenance_message', 'The site is temporarily under maintenance.');
        } catch (\Throwable) {
            // Preserve Yii2's fail-open behavior when settings storage is unavailable.
            return $handler->handle($request);
        }
        $path = ltrim($request->getUri()->getPath(), '/');
        if ($enabled && $this->user->isGuest() && !str_starts_with($path, 'admin') && !preg_match('#(^|/)(login|error)$#', $path)) {
            return $this->responses->createResponse(503)->withHeader('Retry-After', '3600')
                ->withHeader('Content-Type', 'text/plain; charset=utf-8')->withBody($this->streams->createStream($message));
        }
        return $handler->handle($request);
    }
}
