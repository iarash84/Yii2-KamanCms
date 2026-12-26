<?php

declare(strict_types=1);

namespace Kaman\Yii3\Config;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // The second hash allows only the exact legacy theme bootstrap inline script in the public layout.
        $policy = "default-src 'self'; script-src 'self' 'sha256-+Y28bn3k4XxT3f5JS41q2RZiFt0LNY4vv2U+ETjXXf4='; style-src 'self'; img-src 'self' data:; form-action 'self'; base-uri 'self'; frame-ancestors 'self'";
        // PHP may emit this outside the PSR response when expose_php is enabled.
        if (!headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response = $handler->handle($request)
            ->withoutHeader('X-Powered-By')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'SAMEORIGIN')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->withHeader('Content-Security-Policy', $policy)
            ->withHeader('Content-Security-Policy-Report-Only', $policy);
        // Do not trust forwarded scheme headers without a configured trusted proxy.
        return $request->getUri()->getScheme() === 'https'
            ? $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
            : $response;
    }
}
