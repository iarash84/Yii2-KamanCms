<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class CurrentIdentityMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly HttpAuth $auth)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->auth->restore($request);

        return $this->auth->apply($handler->handle($request));
    }
}
