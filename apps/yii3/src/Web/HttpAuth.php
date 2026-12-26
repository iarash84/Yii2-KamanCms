<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Kaman\Yii3\Auth\AdminIdentity;
use Kaman\Yii3\Auth\IdentityRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Session\SessionInterface;
use Yiisoft\User\CurrentUser;

/** Yii2 wire/storage compatibility; authentication and RBAC remain native Yii3. */
final class HttpAuth
{
    private ?string $cookie = null;

    public function __construct(
        private readonly CurrentUser $user,
        private readonly SessionInterface $session,
        private readonly IdentityRepository $identities,
        private readonly string $cookieKey,
        private readonly bool $secure = false,
    ) {
        if (strlen($cookieKey) < 32) {
            throw new \RuntimeException('An explicit cookie validation key of at least 32 bytes is required.');
        }
    }

    public function restore(ServerRequestInterface $request): void
    {
        $this->cookie = null;
        $this->user->clear();
        $this->session->remove('__auth_id');
        $id = $this->session->get('__id');
        $identity = is_string($id) || is_int($id) ? $this->identities->findIdentity((string) $id) : null;
        $key = $this->session->get('__authKey');
        // Yii2 accepts legacy sessions without __authKey; a present key must validate.
        if ($identity !== null && ($key === null || is_string($key) && $identity->validateAuthKey($key))) {
            $this->user->overrideIdentity($identity);
        } else {
            $this->session->remove('__id');
            $this->session->remove('__authKey');
        }
        $data = $this->decode($request->getCookieParams()['_identity'] ?? null);
        if ($this->user->isGuest() && $data !== null) {
            $candidate = $this->identities->findIdentity((string) $data[0]);
            if ($candidate !== null && $candidate->validateAuthKey($data[1])) {
                $this->login($candidate, $data[2]);
            } else {
                $this->expireCookie();
            }
        } elseif (!$this->user->isGuest() && $data !== null) {
            // Yii2 autoRenewCookie refreshes the browser expiry, not a server-side timestamp.
            $this->writeCookie($data);
        } elseif (isset($request->getCookieParams()['_identity'])) {
            $this->expireCookie();
        }
    }

    public function login(AdminIdentity $identity, int $duration = 2592000): bool
    {
        $this->user->clearIdentityOverride();
        if (!$this->user->login($identity)) {
            return false;
        }
        $this->session->regenerateID();
        $this->session->set('__id', (int) $identity->getId());
        $this->session->set('__authKey', $identity->getAuthKey());
        $this->session->remove('__auth_id');
        $this->expireCookie();
        if ($duration > 0) {
            $this->writeCookie([(int) $identity->getId(), $identity->getAuthKey(), $duration]);
        }
        return true;
    }

    public function logout(): void
    {
        $this->user->clearIdentityOverride();
        $this->user->logout();
        $this->session->destroy();
        $this->user->clear();
        $this->expireCookie();
    }

    public function apply(ResponseInterface $response): ResponseInterface
    {
        return $this->cookie === null ? $response : $response->withAddedHeader('Set-Cookie', $this->cookie);
    }

    private function decode(mixed $value): ?array
    {
        if (!is_string($value) || strlen($value) > 4096 || strlen($value) < 64) {
            return null;
        }
        $payload = substr($value, 64);
        if (!hash_equals(hash_hmac('sha256', $payload, $this->cookieKey), substr($value, 0, 64))) {
            return null;
        }
        // Yii2 signs serialize([cookie name, JSON identity tuple]), not the JSON alone.
        $outer = @unserialize($payload, ['allowed_classes' => false]);
        if (!is_array($outer) || count($outer) !== 2 || ($outer[0] ?? null) !== '_identity' || !is_string($outer[1] ?? null)) {
            return null;
        }
        $data = json_decode($outer[1], true);
        return is_array($data) && array_keys($data) === [0, 1, 2]
            && (is_int($data[0]) || is_string($data[0])) && is_string($data[1])
            && is_int($data[2]) && $data[2] > 0 ? $data : null;
    }

    private function writeCookie(array $data): void
    {
        $payload = serialize(['_identity', json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
        $this->cookie = '_identity=' . rawurlencode(hash_hmac('sha256', $payload, $this->cookieKey) . $payload)
            . '; Expires=' . gmdate('D, d M Y H:i:s', time() + $data[2]) . ' GMT; Path=/; HttpOnly; SameSite=Lax'
            . ($this->secure ? '; Secure' : '');
    }

    private function expireCookie(): void
    {
        $this->cookie = '_identity=; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Max-Age=0; Path=/; HttpOnly; SameSite=Lax'
            . ($this->secure ? '; Secure' : '');
    }
}
