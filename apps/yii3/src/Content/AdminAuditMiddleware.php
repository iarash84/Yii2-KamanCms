<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\User\CurrentUser;

final class AdminAuditMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly CurrentUser $currentUser,
        private readonly LoggerInterface $logger,
        private readonly CurrentRoute $currentRoute,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        $resolved = AdminRoute::resolve($this->currentRoute->getName());
        if ($resolved === null) {
            return $response;
        }
        [$controller, $action] = $resolved;
        $route = 'admin/' . $controller . '/' . $action;

        try {
            $userId = $this->currentUser->getId();
            if ($userId !== null) {
                $query = array_intersect_key($request->getQueryParams(), array_flip(['id', 'page', 'language', 'filter', 'folder', 'type', 'sort']));
                $query = array_filter($query, static fn($value): bool => is_string($value) && strlen($value) <= 100);
                $details = json_encode(['query' => (object) $query], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $this->db->createCommand(
                    'INSERT INTO admin_audit (user_id, route, action, method, details, ip, user_agent, created_at)
                     VALUES (:user_id, :route, :action, :method, :details, :ip, :user_agent, :created_at)',
                    [
                        ':user_id' => $userId,
                        ':route' => $route,
                        ':action' => $action,
                        ':method' => $request->getMethod(),
                        ':details' => $details,
                        ':ip' => $request->getServerParams()['REMOTE_ADDR'] ?? null,
                        ':user_agent' => mb_substr($request->getHeaderLine('User-Agent'), 0, 500),
                        ':created_at' => time(),
                    ],
                )->execute();
            }
        } catch (Throwable $exception) {
            $this->logger->warning('Admin audit could not be recorded.', [
                'exception' => $exception,
                'route' => $route,
            ]);
        }

        return $response;
    }
}
