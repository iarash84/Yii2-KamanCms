<?php

declare(strict_types=1);

namespace Kaman\Yii3\Infrastructure;

use RuntimeException;
use Throwable;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Security\AuthenticationException;
use Yiisoft\Security\Crypt;

final class SystemSettings
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly Crypt $crypt,
    ) {
    }

    public function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $row = $this->db->createCommand(
                'SELECT value, is_secret FROM {{%system_setting}} WHERE [[key]] = :key',
                [':key' => $key],
            )->queryOne();
        } catch (\Throwable) {
            return $default;
        }
        if ($row === null) {
            return $default;
        }
        if (!(bool) $row['is_secret']) {
            return $row['value'];
        }
        try {
            return $this->crypt->decryptByPassword(base64_decode((string) $row['value']), self::secret());
        } catch (AuthenticationException) {
            // Yii2 returns false (not the default) when ciphertext authentication fails.
            return false;
        } catch (Throwable) {
            return $default;
        }
    }

    public function put(string $key, string $value, bool $secret = false, ?int $updatedBy = null): bool
    {
        if ($key === '' || trim($key) === '' || mb_strlen($key) > 100) {
            return false;
        }
        $stored = $secret && $value !== ''
            ? base64_encode($this->crypt->encryptByPassword($value, self::secret()))
            : $value;
        $now = time();
        $columns = [
            'value' => $stored,
            'is_secret' => $secret ? 1 : 0,
            'updated_by' => $updatedBy ?: null,
            'updated_at' => $now,
        ];
        (new DataCompatibility($this->db))->assertCompatibleValues(
            'system_setting',
            ['key' => $key, 'created_at' => $now] + $columns,
        );
        $this->db->createCommand()->upsert(
            '{{%system_setting}}',
            ['key' => $key, 'created_at' => $now] + $columns,
            $columns,
        )->execute();
        return true;
    }

    private static function secret(): string
    {
        $secret = trim((string) getenv('APP_DATA_ENCRYPTION_KEY'));
        if ($secret === '') {
            throw new RuntimeException('APP_DATA_ENCRYPTION_KEY is not configured.');
        }
        return hash('sha256', $secret);
    }
}
