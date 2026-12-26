<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Kaman\Yii3\Infrastructure\FileCache;
use Kaman\Yii3\Infrastructure\FileLock;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Db\Connection\ConnectionInterface;

final class AuthLimiter
{
    public function __construct(private readonly FileCache $cache, private readonly FileLock $lock, private readonly ConnectionInterface $db)
    {
    }

    /** null means blocked; false means failed; identity means authenticated. */
    public function login(string $username, ServerRequestInterface $request, callable $authenticate): mixed
    {
        $ip = $this->ip($request);
        $key = 'login:' . hash('sha256', mb_strtolower(trim($username)) . '|' . $ip);
        $result = $this->lock->synchronized($key, function () use ($key, $username, $request, $ip, $authenticate): mixed {
            $count = (int) $this->cache->get($key, 0);
            if ($count >= 5) {
                return null;
            }
            $identity = $authenticate();
            $this->db->createCommand()->insert('login_attempt', [
                'username' => mb_substr($username, 0, 50), 'success' => $identity === null ? 0 : 1,
                'ip' => $ip, 'user_agent' => mb_substr($request->getHeaderLine('User-Agent'), 0, 1000), 'created_at' => time(),
            ])->execute();
            if ($identity === null) {
                $this->cache->set($key, $count + 1, 900);
                return false;
            }
            $this->cache->delete($key);
            return $identity;
        });
        // FileLock returns false on contention; fail closed without counting an unprocessed attempt.
        return $result;
    }

    public function resetRequest(ServerRequestInterface $request): bool
    {
        $key = 'public-rate:' . hash('sha256', 'password-reset|' . $this->ip($request));
        return $this->lock->synchronized($key, function () use ($key): bool {
            $count = (int) $this->cache->get($key, 0);
            if ($count >= 3) {
                return false;
            }
            $this->cache->set($key, $count + 1, 900);
            return true;
        }) === true;
    }

    private function ip(ServerRequestInterface $request): string
    {
        return mb_substr((string) ($request->getServerParams()['REMOTE_ADDR'] ?? ''), 0, 45);
    }
}
