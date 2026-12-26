<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Kaman\Yii3\Security\TextCaptcha;
use Kaman\Yii3\Web\FormNotifier;
use Kaman\Yii3\Web\PublicRateLimiter;
use Kaman\Yii3\Web\TemplateRenderer;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\User\CurrentUser;

final class PublicFormsAction
{
    private const MAX_RESUME_SIZE = 5 * 1024 * 1024;

    public function __construct(
        private readonly PublicSiteAction $siteAction,
        private readonly PublicSiteRepository $site,
        private readonly PublicHtml $html,
        private readonly CurrentRoute $route,
        private readonly CurrentUser $user,
        private readonly TranslatorInterface $translator,
        private readonly TemplateRenderer $views,
        private readonly ResponseFactoryInterface $responses,
        private readonly StreamFactoryInterface $streams,
        private readonly ConnectionInterface $db,
        private readonly SessionInterface $session,
        private readonly TextCaptcha $captcha,
        private readonly PublicRateLimiter $limiter,
        private readonly FormNotifier $notifier,
        private readonly LoggerInterface $logger,
        private readonly string $resumePath,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $routeName = (string) $this->route->getName();
        $form = str_starts_with($routeName, 'site-contact') ? 'contact'
            : (str_starts_with($routeName, 'site-order') ? 'order' : 'opportunity');
        $defaultLanguage = $this->defaultLanguage();
        $language = $this->language($defaultLanguage);
        $path = $request->getUri()->getPath();
        if ($path === '') {
            $path = '/' . $language . '/' . $form;
        }
        $isPost = $request->getMethod() === 'POST';
        if ($isPost && !$this->limiter->allow($form, $request)) {
            return $this->rateLimited($request, $language, $defaultLanguage);
        }

        $modelName = $form === 'contact' ? 'ContactForm' : ($form === 'order' ? 'OrderForm' : 'OpportunityForm');
        $defaults = match ($form) {
            'contact' => ['name' => null, 'email' => null, 'phoneNumber' => null, 'subject' => null, 'body' => null, 'verifyCode' => null],
            'order' => ['name' => null, 'email' => null, 'company' => null, 'phoneNumber' => null, 'website' => null, 'description' => null, 'verifyCode' => null],
            default => ['name' => null, 'email' => null, 'phoneNumber' => null, 'verifyCode' => null],
        };
        $values = $defaults;
        $errors = [];
        $loaded = false;
        $upload = null;

        if ($isPost) {
            $body = $request->getParsedBody();
            $raw = is_array($body) ? ($body[$modelName] ?? null) : null;
            if (is_array($raw)) {
                $loaded = true;
                foreach ($values as $field => $unused) {
                    if (array_key_exists($field, $raw)) {
                        $value = $raw[$field];
                        $values[$field] = is_scalar($value) ? (string) $value : '';
                    }
                }
                if ($form === 'opportunity') {
                    $upload = $this->uploadedResume($request, $modelName);
                }
            }
        }

        if ($form === 'contact') {
            if ($isPost && $loaded) {
                [$values, $errors] = $this->validateContact($values, $language);
                if ($errors === []) {
                    try {
                        $this->db->createCommand()->insert('{{%contact_submission}}', [
                            'name' => (string) $values['name'],
                            'phone_number' => (string) $values['phoneNumber'],
                            'email' => (string) $values['email'],
                            'subject' => (string) $values['subject'],
                            'body' => (string) $values['body'],
                        ])->execute();
                        $this->notifier->formSubmitted('contact', [
                            'name' => $values['name'],
                            'email' => $values['email'],
                            'phoneNumber' => $values['phoneNumber'],
                            'subject' => $values['subject'],
                            'body' => $values['body'],
                            'verifyCode' => $values['verifyCode'],
                        ]);
                        $this->flash('success', $this->t('Thank you for contacting us. We will respond to you as soon as possible.', $language));
                    } catch (\Throwable $e) {
                        $this->logger->error('Contact submission failed: ' . $e->getMessage());
                        $this->flash('error', $this->t('There was an error when adding your contact.', $language));
                    }
                    return $this->redirect($path);
                }
            }
            return $this->renderForm($request, 'contact', $language, $defaultLanguage, $values, $errors, $path);
        }

        if ($form === 'order') {
            if ($isPost && $loaded) {
                [$values, $errors] = $this->validateOrder($values, $language);
                if ($errors === []) {
                    try {
                        $this->db->createCommand()->insert('{{%order_submission}}', [
                            'name' => (string) $values['name'],
                            'company' => (string) $values['company'],
                            'phone_number' => (string) $values['phoneNumber'],
                            'website' => (string) $values['website'],
                            'email' => (string) $values['email'],
                            'description' => (string) $values['description'],
                        ])->execute();
                        $this->notifier->formSubmitted('order', [
                            'name' => $values['name'],
                            'email' => $values['email'],
                            'company' => $values['company'],
                            'phoneNumber' => $values['phoneNumber'],
                            'website' => $values['website'],
                            'description' => $values['description'],
                            'verifyCode' => $values['verifyCode'],
                        ]);
                        $this->flash('success', $this->t('Thank you for your request. We will respond to you as soon as possible.', $language));
                    } catch (\Throwable $e) {
                        $this->logger->error('Service request submission failed: ' . $e->getMessage());
                        $this->flash('error', $this->t('There was an error when adding your contact.', $language));
                    }
                    return $this->redirect($path);
                }
            }
            return $this->renderForm($request, 'order', $language, $defaultLanguage, $values, $errors, $path);
        }

        [$values, $errors] = $this->validateOpportunity($values, $upload, $language);
        if ($errors !== []) {
            if (!$this->user->isGuest()) {
                return $this->redirect('/admin/opportunity/index');
            }
            return $this->renderForm($request, 'opportunity', $language, $defaultLanguage, $values, $errors, $path);
        }
        $stored = null;
        try {
            if ($upload !== null) {
                $stored = $this->storeResume($upload);
            }
            $this->db->createCommand()->insert('{{%opportunity_submission}}', [
                'name' => (string) $values['name'],
                'email' => (string) $values['email'],
                'phone_number' => (string) $values['phoneNumber'],
                'resume' => $stored,
            ])->execute();
            $this->notifier->formSubmitted('opportunity', [
                'name' => $values['name'],
                'email' => $values['email'],
                'phoneNumber' => $values['phoneNumber'],
                'resume' => $upload,
                'verifyCode' => $values['verifyCode'],
            ]);
            $this->flash('success', $this->t('Your resume uploaded successfully. We will respond to you as soon as possible.', $language));
            return $this->redirect($path);
        } catch (\Throwable $e) {
            if ($stored !== null) {
                $resume = rtrim($this->resumePath, '/\\') . DIRECTORY_SEPARATOR . $stored;
                if (is_file($resume)) {
                    @unlink($resume);
                }
            }
            $this->logger->error('Opportunity submission failed: ' . $e->getMessage());
            $this->flash('error', $this->t('Your request could not be saved. Please try again.', $language));
            return $this->renderForm($request, 'opportunity', $language, $defaultLanguage, $values, [], $path);
        }
    }

    /** @return array{0: array<string, ?string>, 1: array<string, string>} */
    private function validateContact(array $values, string $language): array
    {
        $errors = [];
        $labels = $this->labels([
            'name' => 'Name and family',
            'email' => 'Email',
            'phoneNumber' => 'Phone Number',
            'subject' => 'Subject',
            'body' => 'Body',
            'verifyCode' => 'Verify Code',
        ], $language);
        foreach (['name', 'email', 'subject', 'body'] as $field) {
            if ($this->blank($values[$field])) {
                $errors[$field] = $this->labelMessage('{attribute} cannot be blank.', $labels[$field], $language);
            }
        }
        foreach (['name', 'email', 'phoneNumber', 'subject'] as $field) {
            if (!isset($errors[$field]) && $values[$field] !== null) {
                $values[$field] = trim((string) $values[$field]);
            }
        }
        foreach (['name' => 255, 'subject' => 255, 'body' => 5000] as $field => $max) {
            if (!isset($errors[$field]) && $values[$field] !== null && mb_strlen((string) $values[$field]) > $max) {
                $errors[$field] = $this->t('{attribute} should contain at most {max} characters.', $language, [
                    'attribute' => $labels[$field],
                    'max' => $max,
                ]);
            }
        }
        if (!isset($errors['email']) && $values['email'] !== null) {
            if (!$this->validEmail((string) $values['email'])) {
                $errors['email'] = $this->labelMessage('{attribute} is not a valid email address.', $labels['email'], $language);
            } elseif (mb_strlen((string) $values['email']) > 255) {
                $errors['email'] = $this->t('{attribute} should contain at most {max} characters.', $language, [
                    'attribute' => $labels['email'],
                    'max' => 255,
                ]);
            }
        }
        if (!$this->captchaValid($values['verifyCode'])) {
            $errors['verifyCode'] = $this->t('The verification answer is incorrect.', $language);
        }
        if (!isset($errors['phoneNumber'])) {
            $values['phoneNumber'] = $this->normalizePhone((string) ($values['phoneNumber'] ?? ''));
            if ($values['phoneNumber'] !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $values['phoneNumber'])) {
                $errors['phoneNumber'] = $this->t('Enter a valid phone number.', $language);
            }
        }
        return [$values, $errors];
    }

    /** @return array{0: array<string, ?string>, 1: array<string, string>} */
    private function validateOrder(array $values, string $language): array
    {
        $errors = [];
        $labels = $this->labels([
            'name' => 'Name and family',
            'email' => 'Email',
            'company' => 'Company',
            'phoneNumber' => 'Phone Number',
            'website' => 'Website',
            'description' => 'Request details',
            'verifyCode' => 'Verify Code',
        ], $language);
        foreach (['name', 'email', 'description', 'phoneNumber'] as $field) {
            if ($this->blank($values[$field])) {
                $errors[$field] = $this->labelMessage('{attribute} cannot be blank.', $labels[$field], $language);
            }
        }
        foreach (['name', 'email', 'company', 'phoneNumber', 'website'] as $field) {
            if (!isset($errors[$field]) && $values[$field] !== null) {
                $values[$field] = trim((string) $values[$field]);
            }
        }
        foreach (['name' => 255, 'company' => 255, 'description' => 5000] as $field => $max) {
            if (!isset($errors[$field]) && $values[$field] !== null && mb_strlen((string) $values[$field]) > $max) {
                $errors[$field] = $this->t('{attribute} should contain at most {max} characters.', $language, [
                    'attribute' => $labels[$field],
                    'max' => $max,
                ]);
            }
        }
        if (!isset($errors['website'])) {
            $website = trim((string) ($values['website'] ?? ''));
            if ($website !== '' && !preg_match('~^https?://~i', $website)) {
                $website = 'https://' . $website;
            }
            $values['website'] = $website;
            if ($website !== '' && !$this->validUrl($website)) {
                $errors['website'] = $this->labelMessage('{attribute} is not a valid URL.', $labels['website'], $language);
            }
        }
        foreach (['website' => 255, 'email' => 255] as $field => $max) {
            if (!isset($errors[$field]) && $values[$field] !== null && mb_strlen((string) $values[$field]) > $max) {
                $errors[$field] = $this->t('{attribute} should contain at most {max} characters.', $language, [
                    'attribute' => $labels[$field],
                    'max' => $max,
                ]);
            }
        }
        if (!isset($errors['email']) && $values['email'] !== null && !$this->validEmail((string) $values['email'])) {
            $errors['email'] = $this->labelMessage('{attribute} is not a valid email address.', $labels['email'], $language);
        }
        if (!$this->captchaValid($values['verifyCode'])) {
            $errors['verifyCode'] = $this->t('The verification answer is incorrect.', $language);
        }
        if (!isset($errors['phoneNumber'])) {
            $values['phoneNumber'] = $this->normalizePhone((string) ($values['phoneNumber'] ?? ''));
            if ($values['phoneNumber'] !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $values['phoneNumber'])) {
                $errors['phoneNumber'] = $this->t('Enter a valid phone number.', $language);
            }
        }
        return [$values, $errors];
    }

    /** @return array{0: array<string, ?string>, 1: array<string, string>} */
    private function validateOpportunity(array $values, ?UploadedFileInterface $upload, string $language): array
    {
        $errors = [];
        $labels = $this->labels([
            'name' => 'Name and family',
            'email' => 'Email',
            'phoneNumber' => 'Phone Number',
            'resume' => 'Resume',
            'verifyCode' => 'Verify Code',
        ], $language);
        foreach (['name', 'email'] as $field) {
            if ($this->blank($values[$field])) {
                $errors[$field] = $this->labelMessage('{attribute} cannot be blank.', $labels[$field], $language);
            }
        }
        foreach (['name', 'email', 'phoneNumber'] as $field) {
            if (!isset($errors[$field]) && $values[$field] !== null) {
                $values[$field] = trim((string) $values[$field]);
            }
        }
        if (!isset($errors['name']) && $values['name'] !== null && mb_strlen((string) $values['name']) > 255) {
            $errors['name'] = $this->t('{attribute} should contain at most {max} characters.', $language, [
                'attribute' => $labels['name'],
                'max' => 255,
            ]);
        }
        if ($upload !== null) {
            $fileError = $this->validateResume($upload, $language);
            if ($fileError !== null) {
                $errors['resume'] = $fileError;
            }
        }
        if (!isset($errors['email']) && $values['email'] !== null) {
            if (!$this->validEmail((string) $values['email'])) {
                $errors['email'] = $this->labelMessage('{attribute} is not a valid email address.', $labels['email'], $language);
            } elseif (mb_strlen((string) $values['email']) > 255) {
                $errors['email'] = $this->t('{attribute} should contain at most {max} characters.', $language, [
                    'attribute' => $labels['email'],
                    'max' => 255,
                ]);
            }
        }
        if (!$this->captchaValid($values['verifyCode'])) {
            $errors['verifyCode'] = $this->t('The verification answer is incorrect.', $language);
        }
        if (!isset($errors['phoneNumber'])) {
            $values['phoneNumber'] = $this->normalizePhone((string) ($values['phoneNumber'] ?? ''));
            if ($values['phoneNumber'] !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $values['phoneNumber'])) {
                $errors['phoneNumber'] = $this->t('Enter a valid phone number.', $language);
            }
        }
        return [$values, $errors];
    }

    private function captchaValid(?string $value): bool
    {
        // Stage 02 D02 explicit fix: the public CAPTCHA answer is mandatory in Yii3.
        if ($value === null || trim($value) === '') {
            return false;
        }
        return $this->captcha->validate($value);
    }

    private function validateResume(UploadedFileInterface $file, string $language): ?string
    {
        $name = (string) ($file->getClientFilename() ?? '');
        $error = $file->getError();
        if ($error !== UPLOAD_ERR_OK) {
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                return $this->tooBig($name, $language);
            }
            return $this->t('File upload failed.', $language);
        }
        $size = $file->getSize();
        if ($size !== null && $size > self::MAX_RESUME_SIZE) {
            return $this->tooBig($name, $language);
        }
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = $this->uploadedMime($file);
        if ($extension !== 'pdf' || !in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            return $this->t('Only files with these extensions are allowed: {extensions}.', $language, ['extensions' => 'pdf']);
        }
        return null;
    }

    private function tooBig(string $name, string $language): string
    {
        return $this->t('The file "{file}" is too big. Its size cannot exceed {formattedLimit}.', $language, [
            'file' => $name,
            'formattedLimit' => '5 MiB',
        ]);
    }

    private function uploadedMime(UploadedFileInterface $file): string
    {
        $stream = $file->getStream();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        $bytes = $stream->getContents();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        if ($bytes === '') {
            return '';
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return '';
        }
        $mime = finfo_buffer($finfo, $bytes);
        if (PHP_VERSION_ID < 80500) {
            finfo_close($finfo);
        }
        return is_string($mime) ? strtolower(trim($mime)) : '';
    }

    private function storeResume(UploadedFileInterface $file): string
    {
        $directory = rtrim($this->resumePath, '/\\');
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to prepare the private resume directory.');
        }
        $name = bin2hex(random_bytes(20)) . '.pdf';
        $target = $directory . DIRECTORY_SEPARATOR . $name;
        try {
            $file->moveTo($target);
            if (!is_file($target)) {
                throw new \RuntimeException('Resume upload did not produce a file.');
            }
            @chmod($target, 0640);
        } catch (\Throwable $e) {
            if (is_file($target)) {
                @unlink($target);
            }
            throw $e;
        }
        return $name;
    }

    private function uploadedResume(ServerRequestInterface $request, string $modelName): ?UploadedFileInterface
    {
        $files = $request->getUploadedFiles();
        $nested = $files[$modelName] ?? null;
        if (!is_array($nested)) {
            return null;
        }
        $file = $nested['resume'] ?? null;
        if (!$file instanceof UploadedFileInterface || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $file;
    }

    private function renderForm(
        ServerRequestInterface $request,
        string $form,
        string $language,
        string $defaultLanguage,
        array $values,
        array $errors,
        string $path,
    ): ResponseInterface {
        $titles = ['contact' => 'Contact', 'order' => 'Service request', 'opportunity' => 'Job opportunity'];
        $title = $this->t($titles[$form], $language);
        $layout = $this->siteAction->layout($request, $language, $defaultLanguage, [
            'route' => 'site-' . $form,
            'pageTitle' => $title,
            'breadcrumbs' => [$title],
        ]);
        $locale = $this->locale($language);
        $parameters = [
            'layout' => $layout,
            'values' => $values,
            'errors' => $errors,
            'formAction' => $path,
            'captchaQuestion' => $this->captcha->question($locale),
            't' => fn(string $message, array $messageParameters = []): string => $this->t($message, $language, $messageParameters),
        ];
        if ($form === 'opportunity') {
            $settings = $this->site->settings(['Opportunity'], $language, $defaultLanguage);
            $parameters['opportunityIntro'] = $this->html->clean((string) ($settings['Opportunity'] ?? ''));
        }
        return $this->htmlResponse($this->views->render('site/' . $form, $parameters, $locale));
    }

    private function rateLimited(ServerRequestInterface $request, string $language, string $defaultLanguage): ResponseInterface
    {
        $name = 'Too Many Requests (#429)';
        $layout = $this->siteAction->layout($request, $language, $defaultLanguage, [
            'route' => 'site-home',
            'pageTitle' => $name,
            'robots' => 'noindex,follow',
        ]);
        return $this->htmlResponse($this->views->render('site/error', [
            'layout' => $layout,
            'errorCode' => 429,
            'errorName' => $name,
            'errorMessage' => $this->t('Too many requests. Please try again later.', $language),
            't' => fn(string $message, array $parameters = []): string => $this->t($message, $language, $parameters),
        ], $this->locale($language)), 429);
    }

    private function flash(string $type, string $message): void
    {
        $flash = $this->session->get('publicForm.flash');
        $flash = is_array($flash) ? $flash : [];
        $flash[] = ['type' => $type, 'message' => $message];
        $this->session->set('publicForm.flash', $flash);
    }

    private function blank(?string $value): bool
    {
        return $value === null || trim($value) === '';
    }

    private function validEmail(string $value): bool
    {
        if (strlen($value) > 254) {
            return false;
        }
        $pattern = '/^[a-zA-Z0-9!#$%&\'*+\\/=?^_`{|}~-]+(?:\.[a-zA-Z0-9!#$%&\'*+\\/=?^_`{|}~-]+)*@(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]*[a-zA-Z0-9])?\.)+[a-zA-Z0-9](?:[a-zA-Z0-9-]*[a-zA-Z0-9])?$/';
        if (preg_match($pattern, $value) !== 1) {
            return false;
        }
        $at = strrpos($value, '@');
        return $at !== false && strlen(substr($value, 0, $at)) <= 64;
    }

    private function validUrl(string $value): bool
    {
        if (strlen($value) >= 2000) {
            return false;
        }
        $pattern = '/^(?:http|https):\/\/((?:[A-Z0-9][A-Z0-9_-]*)(?:\.[A-Z0-9][A-Z0-9_-]*)+)(?::\d{1,5})?(?:$|[?\/#])/i';
        return preg_match($pattern, $value) === 1;
    }

    private function normalizePhone(string $value): string
    {
        $value = strtr(trim($value), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        return (string) preg_replace('/[\s().-]+/u', '', $value);
    }

    private function labels(array $labels, string $language): array
    {
        $translated = [];
        foreach ($labels as $field => $label) {
            $translated[$field] = $this->t($label, $language);
        }
        return $translated;
    }

    private function labelMessage(string $message, string $label, string $language): string
    {
        return $this->t($message, $language, ['attribute' => $label]);
    }

    private function t(string $message, string $language, array $parameters = []): string
    {
        return $this->translator->translate($message, $parameters, 'app', $this->locale($language));
    }

    private function language(string $defaultLanguage): string
    {
        $language = $this->route->getArgument('language');
        return is_string($language) && in_array($language, ['fa', 'en'], true) ? $language : $defaultLanguage;
    }

    private function defaultLanguage(): string
    {
        $language = getenv('APP_LANGUAGE');
        return is_string($language) && in_array($language, ['fa', 'en'], true) ? $language : 'fa';
    }

    private function locale(string $language): string
    {
        return $language === 'fa' ? 'fa-IR' : 'en-US';
    }

    private function htmlResponse(string $html, int $status = 200): ResponseInterface
    {
        return $this->responses->createResponse($status)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withBody($this->streams->createStream($html));
    }

    private function redirect(string $location): ResponseInterface
    {
        return $this->responses->createResponse(302)->withHeader('Location', $location);
    }
}
