<?php

declare(strict_types=1);

namespace Kaman\Yii3\Auth;

use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Security\PasswordHasher;

final class IdentityRepository implements \Yiisoft\Auth\IdentityRepositoryInterface
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly PasswordHasher $passwordHasher,
    ) {
    }

    public function findIdentity(string $id): ?AdminIdentity
    {
        $row = $this->db->createCommand(
            'SELECT id, username, password_hash, status FROM user WHERE id = :id',
            [':id' => $id],
        )->queryOne();

        return $row === null || (int) $row['status'] !== 10
            ? null
            : new AdminIdentity((string) $row['id'], (string) $row['username'], (string) $row['password_hash']);
    }

    public function authenticate(string $username, string $password): ?AdminIdentity
    {
        $row = $this->db->createCommand(
            'SELECT id, username, password_hash, status FROM user WHERE username = :username',
            [':username' => $username],
        )->queryOne();

        if ($row === null || (int) $row['status'] !== 10) {
            return null;
        }

        $hash = (string) $row['password_hash'];
        if (!$this->passwordHasher->validate($password, $hash)) {
            return null;
        }

        return new AdminIdentity((string) $row['id'], (string) $row['username'], $hash);
    }
}
