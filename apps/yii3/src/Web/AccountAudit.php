<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Db\Connection\ConnectionInterface;

final class AccountAudit
{
    public function __construct(private readonly ConnectionInterface $db, private readonly LoggerInterface $logger)
    {
    }

    public function record(ServerRequestInterface $request, string $userId, string $action): void
    {
        try {
            // Query only, like Yii2 Module::afterAction; allowlisting also excludes injected secrets.
            $query = array_intersect_key($request->getQueryParams(), array_flip(['id', 'page', 'language']));
            $query = array_filter($query, static fn($value): bool => is_string($value) && strlen($value) <= 100);
            $details = json_encode(['query' => (object) $query], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $this->db->createCommand()->insert('admin_audit', [
                'user_id' => (int) $userId, 'route' => 'admin/user/' . $action, 'action' => $action,
                'method' => $request->getMethod(), 'details' => $details,
                'ip' => $request->getServerParams()['REMOTE_ADDR'] ?? null,
                'user_agent' => mb_substr($request->getHeaderLine('User-Agent'), 0, 500), 'created_at' => time(),
            ])->execute();
        } catch (\Throwable) {
            $this->logger->warning('Admin audit could not be recorded.');
        }
    }
}
