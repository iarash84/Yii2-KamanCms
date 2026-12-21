<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use DomainException;
use InvalidArgumentException;
use Kaman\Yii3\Auth\AccountService;
use Kaman\Yii3\Auth\IdentityRepository;
use Kaman\Yii3\Content\PublicMediaAction;
use OutOfBoundsException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\User\CurrentUser;

final class AccountAction
{
    public function __construct(
        private readonly AccountService $accounts,
        private readonly IdentityRepository $identities,
        private readonly CurrentUser $user,
        private readonly AuthLimiter $limiter,
        private readonly CurrentRoute $route,
        private readonly CsrfTokenInterface $csrf,
        private readonly ResponseFactoryInterface $responses,
        private readonly StreamFactoryInterface $streams,
        private readonly AvatarStorage $avatars,
        private readonly AccountAudit $audit,
        private readonly \Kaman\Yii3\Rbac\RouteAuthorization $authorization,
        private readonly \Symfony\Component\Mailer\MailerInterface $mailer,
        private readonly TemplateRenderer $templates,
        private readonly \Psr\Log\LoggerInterface $logger,
        private readonly PublicMediaAction $legacyPublicMedia,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $operation = (string) $this->route->getName();
        if ($operation === 'legacy-change-password') {
            $operation = 'account-change';
        }
        $public = in_array($operation, ['reset-request', 'reset-consume'], true);
        if (!$public) {
            if ($this->user->isGuest()) {
                return $this->redirect('/fa/login?returnUrl=' . rawurlencode($request->getUri()->getPath()));
            }
            $action = $operation === 'account-create' ? 'index' : substr($operation, 8);
            if (!$this->authorization->allows((string) $this->user->getId(), 'user', $action)) {
                return $this->text(403, 'Forbidden');
            }
        }
        $response = $this->execute($request, $operation);
        if (!$public) {
            $this->audit->record($request, (string) $this->user->getId(), $action);
        }
        return $response->withHeader('Cache-Control', 'no-store');
    }

    private function execute(ServerRequestInterface $request, string $operation): ResponseInterface
    {
        $post = $request->getParsedBody();
        $post = is_array($post) ? $post : [];
        $token = $request->getQueryParams()['token'] ?? '';
        if ($operation === 'reset-consume' && (!is_string($token) || $this->identities->findByPasswordResetToken($token) === null)) {
            return $this->text(400, 'Invalid password reset token.');
        }
        $fields = match ($operation) {
            'reset-request' => ['PasswordResetRequestForm' => ['email']],
            'reset-consume' => ['ResetPasswordForm' => ['password']],
            'account-change' => ['ChangePasswordForm' => ['oldPassword', 'newPassword', 'repeatPassword']],
            'account-profile' => ['User' => ['full_name', 'email', 'job_title', 'phone', 'location', 'website', 'bio']],
            'account-create' => ['SignupForm' => ['username', 'full_name', 'email', 'password', 'role', 'job_title', 'phone', 'location', 'website', 'bio']],
            'account-update' => ['User' => ['username', 'full_name', 'email', 'password', 'role', 'status', 'job_title', 'phone', 'location', 'website', 'bio']],
            'account-delete', 'account-log' => ['User' => []],
            default => throw new \LogicException('Unmapped account operation.'),
        };
        $values = [];
        if (in_array($operation, ['account-profile', 'account-update'], true)) {
            $id = $operation === 'account-profile' ? (string) $this->user->getId() : ($request->getQueryParams()['id'] ?? '');
            if (!is_string($id) || !ctype_digit($id) || ($values = $this->accounts->find($id)) === null) {
                return $this->text(404, 'Account not found.');
            }
            $values['role'] = $this->accounts->assignedRole($id);
        }
        $error = '';
        if ($request->getMethod() === 'POST') {
            if ($operation === 'reset-request' && !$this->limiter->resetRequest($request)) {
                return $this->text(429, 'Too many requests. Please try again later.');
            }
            try {
                $input = $operation === 'account-delete' ? [] : ($post[array_key_first($fields)] ?? null);
                if (!is_array($input)) {
                    throw new InvalidArgumentException('Invalid form data.');
                }
                foreach ($input as $value) {
                    if (!is_scalar($value) && $value !== null) {
                        throw new InvalidArgumentException('Invalid form data.');
                    }
                }
                $id = $request->getQueryParams()['id'] ?? '';
                if (in_array($operation, ['account-update', 'account-delete'], true) && (!is_string($id) || !ctype_digit($id))) {
                    return $this->text(404, 'Account not found.');
                }
                switch ($operation) {
                    case 'reset-request':
                        $email = $this->string($input, 'email');
                        try {
                            $resetToken = $this->accounts->requestPasswordReset($email);
                            if ($resetToken !== null) {
                                $this->deliverReset(trim($email), $resetToken);
                            }
                        } catch (\InvalidArgumentException $e) {
                            throw $e;
                        } catch (\Throwable) {
                            // Delivery/storage failure must not reveal whether the account exists.
                            $this->logger->error('Password reset capture failed.');
                        }
                        return $this->redirect('/');
                    case 'reset-consume':
                        if (!$this->accounts->resetPassword($token, $this->string($input, 'password'))) {
                            return $this->text(400, 'Invalid password reset token.');
                        }
                        return $this->redirect('/');
                    case 'account-change':
                        $this->accounts->changePassword(
                            (string) $this->user->getId(),
                            $this->string($input, 'oldPassword'),
                            $this->string($input, 'newPassword'),
                            $this->string($input, 'repeatPassword')
                        );
                        // Like Yii2, do not refresh __authKey: the next request invalidates this session.
                        return $this->redirect('/admin/user/change');
                    case 'account-profile':
                    case 'account-create':
                    case 'account-update':
                    case 'account-delete':
                        $remove = $input['removeAvatar'] ?? '0';
                        if (!in_array($remove, ['0', '1', 0, 1, false, true], true)) {
                            throw new InvalidArgumentException('Invalid removeAvatar.');
                        }
                        $scope = array_key_first($fields);
                        $uploads = $request->getUploadedFiles()[$scope] ?? [];
                        if (!is_array($uploads)) {
                            throw new InvalidArgumentException('Invalid profile photo.');
                        }
                        $new = $operation === 'account-delete' ? null : $this->avatars->store($uploads['avatarFile'] ?? null);
                        try {
                            [, $old] = $this->accounts->editWithAvatar(
                                $operation,
                                $operation === 'account-create' ? null : ($operation === 'account-profile' ? (string) $this->user->getId() : $id),
                                $input,
                                $new,
                                (bool) $remove
                            );
                        } catch (\Throwable $e) {
                            $this->avatars->delete($new);
                            throw $e;
                        }
                        try {
                            $this->avatars->delete($old);
                        } catch (\Throwable) {
                            // The committed account remains valid; never roll back by deleting the new photo.
                            $this->logger->warning('Old avatar cleanup failed.');
                        }
                        return $this->redirect($operation === 'account-profile' ? '/admin/user/profile' : '/admin/user/index');
                }
            } catch (InvalidArgumentException | DomainException $e) {
                $error = $e->getMessage();
                if (isset($input) && is_array($input)) {
                    $safe = array_intersect_key($input, array_flip([...current($fields), 'removeAvatar']));
                    $values = array_replace($values, array_filter($safe, static fn($value): bool => is_scalar($value) || $value === null));
                }
            } catch (OutOfBoundsException) {
                return $this->text(404, 'Account not found.');
            }
        }
        $listing = null;
        $query = $request->getQueryParams();
        if (in_array($operation, ['account-create', 'account-log'], true)) {
            try {
                $filters = $query['UserSearch'] ?? [];
                $page = $query['page'] ?? '1';
                if (!is_array($filters) || !is_string($page) || !ctype_digit($page) || strlen($page) > 8) {
                    throw new InvalidArgumentException('Invalid search filter.');
                }
                $listing = $operation === 'account-log' ? $this->accounts->loginAttempts((int) $page) : $this->accounts->search($filters, (int) $page);
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
                $listing = ['rows' => [], 'total' => 0, 'page' => 1];
            }
        }
        $language = ($query['language'] ?? null) === 'en' || str_starts_with($request->getUri()->getPath(), '/en/') ? 'en' : 'fa';
        $html = $this->templates->render('account/form', [
            'language' => $language, 'direction' => $language === 'fa' ? 'rtl' : 'ltr', 'pageTitle' => $language === 'fa' ? 'حساب کاربری' : 'Account',
            'fields' => $fields, 'values' => $values, 'error' => $error, 'operation' => $operation,
            'csrf' => $this->csrf->getValue(), 'listing' => $listing, 'query' => $query,
        ], $language === 'fa' ? 'fa-IR' : 'en-US');
        return $this->responses->createResponse(200)->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withBody($this->streams->createStream($html));
    }

    public function avatar(): ResponseInterface
    {
        $path = 'upload/avatar/' . (string) $this->route->getArgument('filename');
        $file = $this->avatars->file($path);
        if ($file === null) {
            return $this->legacyPublicMedia->handlePath($path);
        }
        $type = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'png' => 'image/png', 'webp' => 'image/webp', default => 'image/jpeg',
        };
        return $this->responses->createResponse(200)->withHeader('Content-Type', $type)
            ->withHeader('Cache-Control', 'no-store')->withBody($this->streams->createStreamFromFile($file));
    }

    private function string(array $input, string $key): string
    {
        if (!isset($input[$key]) || !is_string($input[$key])) {
            throw new InvalidArgumentException('Invalid ' . $key . '.');
        }
        return $input[$key];
    }

    private function deliverReset(string $email, string $token): void
    {
        $path = '/en/site/reset-password?token=' . rawurlencode($token);
        $this->mailer->send((new \Symfony\Component\Mime\Email())
            ->from('no-reply@example.invalid')->to($email)->subject('Reset your KamanCMS password')
            ->text("A password reset was requested. Open this path on your trusted KamanCMS site:\n" . $path
                . "\nIf you did not request this, ignore this message."));
    }

    private function redirect(string $path): ResponseInterface
    {
        return $this->responses->createResponse(302)->withHeader('Location', $path);
    }

    private function text(int $status, string $body): ResponseInterface
    {
        return $this->responses->createResponse($status)->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withBody($this->streams->createStream($body));
    }
}
