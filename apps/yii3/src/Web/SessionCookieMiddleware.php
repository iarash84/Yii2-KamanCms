<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Session\SessionMiddleware;

/** Preserve Yii2's host-only cookie scope around native session handling. */
final class SessionCookieMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly SessionMiddleware $middleware, private readonly SessionInterface $session)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $this->middleware->process($request, $handler);
        $cookies = $response->getHeader('Set-Cookie');
        foreach ($cookies as &$cookie) {
            if (str_starts_with($cookie, $this->session->getName() . '=')) {
                $cookie = preg_replace('/;\s*Domain=[^;]*/i', '', $cookie);
            }
        }
        unset($cookie);
        if ($this->session->getId() === null && isset($request->getCookieParams()[$this->session->getName()])) {
            $options = $this->session->getCookieParameters();
            $cookies[] = $this->session->getName() . '=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Path=/'
                . '; HttpOnly; SameSite=Lax' . ($options['secure'] ? '; Secure' : '');
        }
        return $cookies === [] ? $response : $response->withHeader('Set-Cookie', $cookies);
    }
}
