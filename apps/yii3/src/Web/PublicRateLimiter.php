<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Kaman\Yii3\Infrastructure\FileCache;
use Kaman\Yii3\Infrastructure\FileLock;
use Psr\Http\Message\ServerRequestInterface;

/** Anonymous form rate limit keyed by scope and client IP; fails closed on lock contention. */
final class PublicRateLimiter
{
    public function __construct(private readonly FileCache $cache, private readonly FileLock $lock)
    {
    }

    public function allow(string $scope, ServerRequestInterface $request, int $limit = 5, int $period = 600): bool
    {
        $ip = mb_substr((string) ($request->getServerParams()['REMOTE_ADDR'] ?? ''), 0, 45);
        $key = 'public-rate:' . hash('sha256', $scope . '|' . $ip);
        $result = $this->lock->synchronized($key, function () use ($key, $limit, $period): bool {
            $count = (int) $this->cache->get($key, 0);
            if ($count >= $limit) {
                return false;
            }
            $this->cache->set($key, $count + 1, $period);
            return true;
        });

        return $result === true;
    }
}
