<?php

declare(strict_types=1);

namespace Kaman\Yii3\Auth;

use DomainException;
use InvalidArgumentException;
use Kaman\Yii3\Infrastructure\DataCompatibility;
use OutOfBoundsException;
use Yiisoft\Db\Connection\ConnectionInterface;

/** Callers authorize account administration; profile updates always use the authenticated user's ID. */
final class AccountService
{
    private readonly DataCompatibility $guard;
    private const PROFILE = ['full_name', 'email', 'job_title', 'phone', 'location', 'website', 'bio'];

    public function __construct(private readonly ConnectionInterface $db, ?DataCompatibility $guard = null)
    {
        $this->guard = $guard ?? new DataCompatibility($db);
    }

    /** Safe account data for forms; credentials and tokens never leave this API. */
    public function find(string $id): ?array
    {
        return $this->db->createCommand(
            'SELECT id, username, full_name, email, avatar, job_title, phone, location, website, bio, status, created_at, updated_at FROM user WHERE id = :id',
            [':id' => $id],
        )->queryOne();
    }

    /** Safe, bounded listing; secret columns are never selected or searchable. */
    public function search(array $filters, int $page = 1): array
    {
        $where = [];
        $params = [];
        foreach (['id', 'status', 'created_at', 'updated_at', 'username', 'full_name', 'email', 'job_title', 'phone', 'location', 'website', 'bio'] as $field) {
            $value = $filters[$field] ?? '';
            if (!is_string($value) || mb_strlen($value) > 1000) {
                throw new InvalidArgumentException('Invalid search filter.');
            }
            if ($value === '') {
                continue;
            }
            if (in_array($field, ['id', 'status', 'created_at', 'updated_at'], true)) {
                if (!ctype_digit($value)) {
                    throw new InvalidArgumentException('Invalid search filter.');
                }
                $where[] = "u.$field = :$field";
                $params[":$field"] = $value;
            } else {
                $where[] = "LOCATE(:$field, u.$field) > 0";
                $params[":$field"] = $value;
            }
        }
        $sql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = (int) $this->db->createCommand('SELECT COUNT(*) FROM user u' . $sql, $params)->queryScalar();
        $page = max(1, min($page, max(1, (int) ceil($total / 20))));
        $rows = $this->db->createCommand(
            'SELECT u.id, u.username, u.full_name, u.email, u.avatar, u.job_title, u.status, u.created_at,
             (SELECT a.item_name FROM auth_assignment a WHERE a.user_id=u.id AND a.item_name IN (\'editor\',\'admin\',\'superAdmin\') ORDER BY FIELD(a.item_name,\'superAdmin\',\'admin\',\'editor\') LIMIT 1) AS role
             FROM user u' . $sql . ' ORDER BY u.id LIMIT 20 OFFSET ' . (($page - 1) * 20),
            $params,
        )->queryAll();
        return ['rows' => $rows, 'total' => $total, 'page' => $page];
    }

    public function loginAttempts(int $page): array
    {
        $total = (int) $this->db->createCommand('SELECT COUNT(*) FROM login_attempt')->queryScalar();
        $page = max(1, min($page, max(1, (int) ceil($total / 20))));
        $rows = $this->db->createCommand('SELECT username, success, ip, user_agent, created_at FROM login_attempt ORDER BY id DESC LIMIT 20 OFFSET ' . (($page - 1) * 20))->queryAll();
        return ['rows' => $rows, 'total' => $total, 'page' => $page];
    }

    public function assignedRole(string $id): string
    {
        return (string) ($this->db->createCommand(
            "SELECT item_name FROM auth_assignment WHERE user_id=:id AND item_name IN ('editor','admin','superAdmin') ORDER BY FIELD(item_name,'superAdmin','admin','editor') LIMIT 1",
            [':id' => $id],
        )->queryScalar() ?: 'editor');
    }

    /** Keeps profile, role and avatar reference atomic; caller deletes files only after commit. */
    public function editWithAvatar(string $operation, ?string $id, array $input, ?string $avatar, bool $remove): array
    {
        return $this->db->transaction(function () use ($operation, $id, $input, $avatar, $remove): array {
            if ($operation !== 'account-profile') {
                $this->lockRoles(null);
            }
            $old = $id === null ? null : $this->requireUser($id)['avatar'];
            switch ($operation) {
                case 'account-create':
                    $id = $this->create($input);
                    break;
                case 'account-profile':
                    $this->updateProfile($id, $input);
                    break;
                case 'account-update':
                    $this->update($id, $input);
                    break;
                case 'account-delete':
                    $this->delete($id);
                    return [$id, $old];
                default:
                    throw new InvalidArgumentException('Invalid account operation.');
            }
            if ($avatar !== null || $remove) {
                $this->setAvatar($id, $avatar);
            }
            return [$id, ($avatar !== null || $remove) ? $old : null];
        });
    }

    public function create(array $input): string
    {
        $values = $this->validated($input, true, false);
        $password = $input['password'] ?? null;
        if (!is_string($password)) {
            throw new InvalidArgumentException('Password is required.');
        }
        $values += ['password_hash' => PasswordService::hash($password), 'auth_key' => PasswordService::randomKey(),
            'status' => 10, 'created_at' => time(), 'updated_at' => time()];
        $role = $this->role($input['role'] ?? 'editor');
        return $this->db->transaction(function () use ($values, $role): string {
            $this->lockRoles($role);
            $this->unique($values);
            $this->guard->assertCompatibleValues('user', $values);
            $this->db->createCommand()->insert('user', $values)->execute();
            $id = $this->db->getLastInsertId();
            $this->assign($id, $role);
            return $id;
        });
    }

    public function update(string $id, array $input): void
    {
        $values = $this->validated($input, false, false);
        $role = array_key_exists('role', $input) ? $this->role($input['role']) : null;
        if (isset($input['password']) && $input['password'] !== '') {
            if (!is_string($input['password'])) {
                throw new InvalidArgumentException('Invalid password.');
            }
            $values += ['password_hash' => PasswordService::hash($input['password']), 'auth_key' => PasswordService::randomKey()];
        }
        $this->db->transaction(function () use ($id, $values, $role): void {
            $this->lockRoles($role);
            $this->requireUser($id);
            $this->guardLastSuperAdmin($id, $role, ($values['status'] ?? 10) === 0);
            $this->unique($values, $id);
            $this->save($id, $values);
            if ($role !== null) {
                $this->assign($id, $role);
            }
        });
    }

    /** Like Yii2's profile scenario, silently ignores username, role, status and credential fields. */
    public function updateProfile(string $id, array $input): void
    {
        $values = $this->validated(array_intersect_key($input, array_flip(self::PROFILE)), false, true);
        $this->db->transaction(function () use ($id, $values): void {
            $this->requireUser($id);
            $this->unique($values, $id);
            $this->save($id, $values);
        });
    }

    /** The caller stores/removes files; only SecureUpload-compatible relative paths enter account storage. */
    public function setAvatar(string $id, ?string $path): void
    {
        if ($path !== null && preg_match('#^upload/avatar/[A-Za-z0-9_-]{32}\\.(?:png|jpe?g|webp)$#iD', $path) !== 1) {
            throw new InvalidArgumentException('Invalid avatar path.');
        }
        $this->db->transaction(function () use ($id, $path): void {
            $this->requireUser($id);
            $this->save($id, ['avatar' => $path]);
        });
    }

    public function delete(string $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $this->lockRoles(null);
            $this->requireUser($id);
            $this->guardLastSuperAdmin($id, null, true);
            $this->guard->assertCompatibleValues('user', []);
            $this->guard->assertCompatibleValues('auth_assignment', []);
            $this->db->createCommand()->delete('auth_assignment', ['user_id' => $id])->execute();
            $this->db->createCommand()->delete('user', ['id' => $id])->execute();
        });
    }

    public function changePassword(string $id, string $oldPassword, string $newPassword, string $repeatPassword): void
    {
        PasswordService::assertPassword($newPassword);
        if ($newPassword !== $repeatPassword || $newPassword === $oldPassword) {
            throw new InvalidArgumentException('Passwords must match and differ from the old password.');
        }
        $this->db->transaction(function () use ($id, $oldPassword, $newPassword): void {
            $row = $this->requireUser($id);
            if ((int) $row['status'] !== 10 || !password_verify($oldPassword, $row['password_hash'])) {
                throw new InvalidArgumentException('Old password is wrong.');
            }
            $this->save($id, ['password_hash' => PasswordService::hash($newPassword), 'auth_key' => PasswordService::randomKey()]);
        });
    }

    /** Returns null for unknown/inactive email; the HTTP layer must keep its response non-enumerating. */
    public function requestPasswordReset(string $email, int $expire = 3600): ?string
    {
        $email = trim($email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Invalid email.');
        }
        return $this->db->transaction(function () use ($email, $expire): ?string {
            $row = $this->db->createCommand('SELECT * FROM user WHERE email = :email AND status = 10 FOR UPDATE', [':email' => $email])->queryOne();
            if ($row === null) {
                return null;
            }
            $token = $row['password_reset_token'];
            if (!PasswordService::isResetTokenValid($token, $expire)) {
                $token = PasswordService::randomKey() . '_' . time();
            }
            $this->save((string) $row['id'], ['password_reset_token' => $token]);
            return $token;
        });
    }

    public function resetPassword(string $token, string $password, int $expire = 3600): bool
    {
        PasswordService::assertPassword($password);
        return $this->db->transaction(function () use ($token, $password, $expire): bool {
            $row = $this->db->createCommand('SELECT * FROM user WHERE password_reset_token = :token AND status = 10 FOR UPDATE', [':token' => $token])->queryOne();
            if ($row === null || !hash_equals((string) $row['password_reset_token'], $token) || !PasswordService::isResetTokenValid($token, $expire)) {
                return false;
            }
            $this->save((string) $row['id'], ['password_hash' => PasswordService::hash($password),
                'auth_key' => PasswordService::randomKey(), 'password_reset_token' => null]);
            return true;
        });
    }

    private function save(string $id, array $values): void
    {
        $values['updated_at'] = time();
        $this->guard->assertCompatibleValues('user', $values);
        $this->db->createCommand()->update('user', $values, ['id' => $id])->execute();
    }

    private function requireUser(string $id): array
    {
        return $this->db->createCommand('SELECT * FROM user WHERE id = :id FOR UPDATE', [':id' => $id])->queryOne()
            ?? throw new OutOfBoundsException('Account not found.');
    }

    private function role(mixed $role): string
    {
        if (!in_array($role, ['editor', 'admin', 'superAdmin'], true)) {
            throw new InvalidArgumentException('Invalid role.');
        }
        return $role;
    }

    private function lockRoles(?string $role): void
    {
        // Serialize role mutations on one stable row, preventing concurrent last-admin demotions.
        $this->guard->assertCompatibleValues('auth_assignment', []);
        $super = $this->db->createCommand("SELECT name FROM auth_item WHERE name = 'superAdmin' AND type = 1 FOR UPDATE")->queryScalar();
        if (
            $super === false || ($role !== null && $this->db->createCommand(
                'SELECT name FROM auth_item WHERE name = :role AND type = 1',
                [':role' => $role],
            )->queryScalar() === false)
        ) {
            throw new InvalidArgumentException('Invalid role.');
        }
    }

    private function guardLastSuperAdmin(string $id, ?string $role, bool $removing): void
    {
        $assignments = $this->db->createCommand("SELECT user_id FROM auth_assignment WHERE item_name = 'superAdmin' FOR UPDATE")->queryColumn();
        if (in_array($id, array_map('strval', $assignments), true) && ($removing || ($role !== null && $role !== 'superAdmin')) && count($assignments) <= 1) {
            throw new DomainException('The last super administrator cannot be removed or demoted.');
        }
    }

    private function assign(string $id, string $role): void
    {
        $values = ['item_name' => $role, 'user_id' => (int) $id, 'created_at' => time()];
        $this->guard->assertCompatibleValues('auth_assignment', $values);
        $this->db->createCommand()->delete('auth_assignment', ['user_id' => $id])->execute();
        $this->db->createCommand()->insert('auth_assignment', $values)->execute();
    }

    private function unique(array $values, ?string $id = null): void
    {
        foreach (['username', 'email'] as $field) {
            if (!isset($values[$field])) {
                continue;
            }
            $found = $this->db->createCommand("SELECT id FROM user WHERE $field = :value", [':value' => $values[$field]])->queryScalar();
            if ($found !== false && (string) $found !== $id) {
                throw new InvalidArgumentException("$field has already been taken.");
            }
        }
    }

    private function validated(array $input, bool $create, bool $profile): array
    {
        $limits = ['username' => 255, 'email' => 255, 'full_name' => 160, 'job_title' => 120,
            'phone' => 32, 'location' => 160, 'website' => 255, 'bio' => 1000];
        $values = [];
        foreach ($limits as $field => $limit) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            if (!is_string($input[$field]) && $input[$field] !== null) {
                throw new InvalidArgumentException("Invalid $field.");
            }
            $value = $field === 'bio' ? (string) $input[$field] : trim((string) $input[$field]);
            if (mb_strlen($value) > $limit) {
                throw new InvalidArgumentException("$field is too long.");
            }
            if ($field === 'phone') {
                $value = strtr($value, array_combine(preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY), str_split('01234567890123456789')));
                $value = preg_replace('/[\s().-]+/u', '', $value);
                if ($value !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $value)) {
                    throw new InvalidArgumentException('Invalid phone number.');
                }
            }
            if ($field === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException('Invalid email.');
            }
            if ($field === 'website' && $value !== '') {
                if (!str_contains($value, '://')) {
                    $value = 'https://' . $value;
                }
                if (filter_var($value, FILTER_VALIDATE_URL) === false || !in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)) {
                    throw new InvalidArgumentException('Invalid website.');
                }
            }
            $values[$field] = $value;
        }
        foreach ($create ? ['username', 'email', 'full_name'] : ($profile ? ['full_name'] : []) as $required) {
            if (($values[$required] ?? '') === '') {
                throw new InvalidArgumentException("$required is required.");
            }
        }
        if (isset($values['username']) && mb_strlen($values['username']) < ($create ? 2 : 1)) {
            throw new InvalidArgumentException('Invalid username.');
        }
        if (!$profile && array_key_exists('status', $input)) {
            if (!in_array($input['status'], [0, 10, '0', '10'], true)) {
                throw new InvalidArgumentException('Invalid status.');
            }
            $values['status'] = (int) $input['status'];
        }
        return $values;
    }
}
