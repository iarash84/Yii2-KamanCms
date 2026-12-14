<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\User\CurrentUser;

final class CurrentIdentityMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly CurrentUser $currentUser)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->currentUser->getIdentity();

        return $handler->handle($request);
    }
}
