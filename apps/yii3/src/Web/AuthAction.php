<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Kaman\Yii3\Auth\IdentityRepository;
use Kaman\Yii3\Content\LoginForm;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\User\CurrentUser;
use Yiisoft\Validator\Result;

final class AuthAction
{
    public function __construct(
        private readonly CurrentRoute $currentRoute,
        private readonly IdentityRepository $identities,
        private readonly HttpAuth $auth,
        private readonly AuthLimiter $limiter,
        private readonly CurrentUser $currentUser,
        private readonly FormHydrator $formHydrator,
        private readonly CsrfTokenInterface $csrfToken,
        private readonly TranslatorInterface $translator,
        private readonly TemplateRenderer $views,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    public function showLogin(ServerRequestInterface $request): ResponseInterface
    {
        return $this->renderLogin(new LoginForm(), [], $request);
    }

    public function login(ServerRequestInterface $request): ResponseInterface
    {
        $form = new LoginForm();
        $body = $request->getParsedBody();
        $post = is_array($body) ? $body : [];

        if ($this->formHydrator->populate($form, $post, strict: true)) {
            $form->processValidationResult($this->formHydrator->validate($form));
        } else {
            $form->processValidationResult(new Result());
            $form->addError('The submitted form data is missing or malformed.');
        }

        $identity = $this->limiter->login($form->username, $request, fn() => $form->isValid()
            ? $this->identities->authenticate($form->username, $form->password) : null);
        if ($identity === null) {
            $form->addError('Too many login attempts. Please try again later.');
        } elseif ($form->isValid()) {
            $remember = $post['LoginForm']['rememberMe'] ?? true;
            if ($identity !== false && $this->auth->login($identity, in_array($remember, [true, 1, '1'], true) ? 2592000 : 0)) {
                $returnUrl = $post['returnUrl'] ?? null;
                if (!is_string($returnUrl) || !$this->isLocalPath($returnUrl)) {
                    $returnUrl = '/admin/page/update?id=1';
                }

                return $this->responseFactory->createResponse(302)->withHeader('Location', $returnUrl);
            }

            $form->addError('Invalid username or password.');
        }

        return $this->renderLogin($form, $form->getValidationResult()->getErrorMessages(), $request);
    }

    public function logout(ServerRequestInterface $request): ResponseInterface
    {
        $this->auth->logout();
        return $this->responseFactory->createResponse(302)->withHeader('Location', '/');
    }

    private function renderLogin(LoginForm $form, array $errors, ServerRequestInterface $request): ResponseInterface
    {
        $language = (string) $this->currentRoute->getArgument('language');
        $locale = $language === 'fa' ? 'fa-IR' : 'en-US';
        $returnUrl = $request->getQueryParams()['returnUrl'] ?? null;
        if ($request->getMethod() === 'POST') {
            $body = $request->getParsedBody();
            $returnUrl = is_array($body) ? ($body['returnUrl'] ?? $returnUrl) : $returnUrl;
        }
        if (!is_string($returnUrl) || !$this->isLocalPath($returnUrl)) {
            $returnUrl = '';
        }

        $html = $this->views->render('auth/login', [
            'form' => $form,
            'errors' => $errors,
            'csrfToken' => $this->csrfToken->getValue(),
            'returnUrl' => $returnUrl,
            'language' => $language,
            'direction' => $language === 'fa' ? 'rtl' : 'ltr',
            'pageTitle' => $this->translator->translate('Administrator sign in', [], 'app', $locale),
            'usernameLabel' => $this->translator->translate('Username', [], 'app', $locale),
            'passwordLabel' => $this->translator->translate('Password', [], 'app', $locale),
            'submitLabel' => $this->translator->translate('Sign in', [], 'app', $locale),
        ], $locale);

        return $this->responseFactory->createResponse(200)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withBody($this->streamFactory->createStream($html));
    }

    private function isLocalPath(string $path): bool
    {
        return str_starts_with($path, '/')
            && !str_starts_with($path, '//')
            && parse_url($path, PHP_URL_HOST) === null
            && parse_url($path, PHP_URL_SCHEME) === null
            && !str_contains($path, '\\')
            && !preg_match('/%0[ad]|%5c/i', $path)
            && !str_contains($path, "\r")
            && !str_contains($path, "\n");
    }
}
