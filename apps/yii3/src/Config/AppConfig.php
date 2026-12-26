<?php

declare(strict_types=1);

namespace Kaman\Yii3\Config;

use InvalidArgumentException;
use Yiisoft\Config\ConfigInterface;

final class AppConfig implements ConfigInterface
{
    private array $groups;

    public function __construct(string $rootPath)
    {
        $this->groups = [
            'bootstrap-web' => [],
            'di-web' => require $rootPath . '/config/di-web.php',
            'di-providers-web' => [],
            'di-delegates-web' => [],
            'di-tags-web' => [],
            'events-web' => [],
            'params-web' => [],
        ];
    }

    public function get(string $group): array
    {
        if (!$this->has($group)) {
            throw new InvalidArgumentException('Unknown Yii3 configuration group: ' . $group);
        }

        return $this->groups[$group];
    }

    public function has(string $group): bool
    {
        return array_key_exists($group, $this->groups);
    }
}
