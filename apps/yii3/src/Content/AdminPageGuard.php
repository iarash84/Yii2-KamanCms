<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\User\CurrentUser;

final class AdminPageGuard implements MiddlewareInterface
{
    public function __construct(
        private readonly CurrentUser $currentUser,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->currentUser->isGuest()) {
            $language = $request->getQueryParams()['language'] ?? 'fa';
            $language = in_array($language, ['fa', 'en'], true) ? $language : 'fa';
            $returnUrl = $request->getUri()->getPath();
            if ($request->getUri()->getQuery() !== '') {
                $returnUrl .= '?' . $request->getUri()->getQuery();
            }

            return $this->responseFactory->createResponse(302)
                ->withHeader('Location', '/' . $language . '/login?returnUrl=' . rawurlencode($returnUrl));
        }

        if (!$this->currentUser->can('accessAdmin') || !$this->currentUser->can('managePages')) {
            return $this->responseFactory->createResponse(403)
                ->withHeader('Content-Type', 'text/plain; charset=utf-8')
                ->withBody($this->streamFactory->createStream('Forbidden'));
        }

        return $handler->handle($request);
    }
}
