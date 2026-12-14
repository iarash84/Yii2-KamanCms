<?php

declare(strict_types=1);

namespace Kaman\Yii3\Auth;

use Yiisoft\Auth\IdentityInterface;

final readonly class AdminIdentity implements IdentityInterface
{
    public function __construct(
        private string $id,
        public string $username,
        public string $passwordHash,
    ) {
    }

    public function getId(): ?string
    {
        return $this->id;
    }
}
