<?php

declare(strict_types=1);

namespace Kaman\Yii3\Security;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Translator\TranslatorInterface;

final class CaptchaAction
{
    public function __construct(
        private readonly TextCaptcha $captcha,
        private readonly CsrfTokenInterface $csrf,
        private readonly CurrentRoute $route,
        private readonly TranslatorInterface $translator,
        private readonly ResponseFactoryInterface $responses,
        private readonly StreamFactoryInterface $streams,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $locale = $this->route->getArgument('language') === 'en' ? 'en-US' : 'fa-IR';
        if ($request->getMethod() === 'POST') {
            $body = $request->getParsedBody();
            $valid = $this->captcha->validate(is_array($body) ? ($body['verifyCode'] ?? null) : null);
            $data = ['valid' => $valid];
            if (!$valid) {
                $data['error'] = $this->translator->translate('The verification answer is incorrect.', [], 'app', $locale);
            }
            $status = $valid ? 200 : 422;
        } else {
            $data = ['question' => $this->captcha->question($locale), '_csrf' => $this->csrf->getValue()];
            $status = 200;
        }
        return $this->responses->createResponse($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store')
            ->withBody($this->streams->createStream(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)));
    }
}
