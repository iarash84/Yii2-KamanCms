<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequestFactory;
use Kaman\Yii3\Config\SecurityHeadersMiddleware;
use Kaman\Yii3\Security\TextCaptcha;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Session\Session;
use Yiisoft\Translator\Translator;

$checks = 0;
function securityCheck(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
}
$handler = new class implements RequestHandlerInterface {
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return (new ResponseFactory())->createResponse(403)->withHeader('X-Powered-By', 'secret');
    }
};
$headers = new SecurityHeadersMiddleware();
$requests = new ServerRequestFactory();
$https = $headers->process($requests->createServerRequest('GET', 'https://example.invalid/'), $handler);
securityCheck($https->getHeaderLine('Strict-Transport-Security') === 'max-age=31536000; includeSubDomains', 'HTTPS HSTS');
securityCheck(!$https->hasHeader('X-Powered-By'), 'remove PSR powered-by');
$http = $headers->process($requests->createServerRequest('GET', 'http://example.invalid/')->withHeader('X-Forwarded-Proto', 'https'), $handler);
securityCheck(!$http->hasHeader('Strict-Transport-Security'), 'forwarded scheme not trusted');
securityCheck(str_contains($https->getHeaderLine('Content-Security-Policy'), "frame-ancestors 'self'")
    && !str_contains($https->getHeaderLine('Content-Security-Policy'), 'unsafe-inline'), 'same-origin frames with strict native asset CSP');

$path = sys_get_temp_dir() . '/stage07-security-' . bin2hex(random_bytes(8));
mkdir($path, 0700);
$session = new Session(['save_path' => $path, 'use_cookies' => false, 'use_strict_mode' => true]);
try {
    $session->open();
    $captcha = new TextCaptcha($session, new Translator('en-US'));
    // Yii2 has no challenge timestamp/TTL; preserve old challenges, including legacy session keys.
    $session->set('publicForm.textCaptcha', ['question' => 'Legacy question', 'answer' => '12', 'created_at' => 1]);
    securityCheck($captcha->question('en-US') === 'Legacy question', 'existing Yii2 session challenge reused without expiry');
    securityCheck(!$captcha->validate('12.0') && !$captcha->validate('۱۲'), 'exact ASCII answer comparison');
    securityCheck($captcha->validate(' 12 ') && $session->get('publicForm.textCaptcha') === null, 'success removes exact Yii2 key');
    securityCheck(!$captcha->validate('12'), 'consumed answer replay fails');
    $session->set('publicForm.textCaptcha', 'malformed');
    securityCheck(!$captcha->validate('testme'), 'malformed state fails closed, no test bypass');
    securityCheck(str_starts_with($captcha->question('en-US'), 'What is '), 'malformed state replaced on question');
} finally {
    $session->destroy();
    foreach (glob($path . '/*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($path);
}
echo "$checks security slice checks passed.\n";
