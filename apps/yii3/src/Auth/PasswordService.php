<?php

declare(strict_types=1);

namespace Kaman\Yii3\Auth;

use InvalidArgumentException;

/** Yii2 storage formats and password rules, without loading Yii2. */
final class PasswordService
{
    public static function hash(string $password): string
    {
        self::assertPassword($password);
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 13]);
    }

    public static function assertPassword(string $password): void
    {
        if (preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).{12,72}$/', $password) !== 1) {
            throw new InvalidArgumentException('Password must contain 12–72 characters, lowercase, uppercase, a number and a symbol.');
        }
    }

    public static function randomKey(): string
    {
        return strtr(base64_encode(random_bytes(24)), '+/', '-_');
    }

    public static function isResetTokenValid(?string $token, int $expire = 3600, ?int $now = null): bool
    {
        if (empty($token)) {
            return false;
        }
        // Match User::isPasswordResetTokenValid(), including its inclusive expiry boundary.
        $timestamp = (int) substr($token, strrpos($token, '_') + 1);
        return $timestamp + $expire >= ($now ?? time());
    }
}
