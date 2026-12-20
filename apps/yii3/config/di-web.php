<?php

declare(strict_types=1);

use Kaman\Yii3\Auth\IdentityRepository;
use Kaman\Yii3\Auth\NullEventDispatcher;
use Kaman\Yii3\Config\AppErrorMiddleware;
use Kaman\Yii3\Config\RuntimePath;
use Kaman\Yii3\Config\SecurityHeadersMiddleware;
use Kaman\Yii3\Console\AnalyticsQueue;
use Kaman\Yii3\Content\AdminAuditMiddleware;
use Kaman\Yii3\Content\AnalyticsMiddleware;
use Kaman\Yii3\Content\AdminContentAction;
use Kaman\Yii3\Content\AdminContentGuard;
use Kaman\Yii3\Content\AdminOperationsAction;
use Kaman\Yii3\Content\AdminPageGuard;
use Kaman\Yii3\Content\MediaStorage;
use Kaman\Yii3\Content\PageAction;
use Kaman\Yii3\Content\PageRepository;
use Kaman\Yii3\Content\PublicFormsAction;
use Kaman\Yii3\Content\PublicHtml;
use Kaman\Yii3\Content\PublicSiteAction;
use Kaman\Yii3\Content\PublicSiteRepository;
use Kaman\Yii3\Rbac\Yii2RbacBridge;
use Kaman\Yii3\Web\AuthAction;
use Kaman\Yii3\Web\CurrentIdentityMiddleware;
use Kaman\Yii3\Web\TemplateRenderer;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Yiisoft\Access\AccessCheckerInterface;
use Yiisoft\Auth\IdentityRepositoryInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Csrf\CsrfTokenMiddleware;
use Yiisoft\Csrf\MaskedCsrfToken;
use Yiisoft\Csrf\Synchronizer\Generator\RandomCsrfTokenGenerator;
use Yiisoft\Csrf\Synchronizer\Storage\SessionCsrfTokenStorage;
use Yiisoft\Csrf\Synchronizer\SynchronizerCsrfToken;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;
use Yiisoft\Definitions\Reference;
use Yiisoft\ErrorHandler\ErrorHandler;
use Yiisoft\ErrorHandler\Renderer\PlainTextRenderer;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Log\Logger;
use Yiisoft\Log\Target\File\FileTarget;
use Yiisoft\Middleware\Dispatcher\MiddlewareDispatcher;
use Yiisoft\Router\Route;
use Yiisoft\Router\RouteCollection;
use Yiisoft\Router\RouteCollectionInterface;
use Yiisoft\Router\RouteCollector;
use Yiisoft\Router\RouteCollectorInterface;
use Yiisoft\Router\UrlMatcherInterface;
use Yiisoft\Router\FastRoute\UrlMatcher;
use Yiisoft\Security\PasswordHasher;
use Yiisoft\Session\Session;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Session\SessionMiddleware;
use Yiisoft\Translator\CategorySource;
use Yiisoft\Translator\IntlMessageFormatter;
use Yiisoft\Translator\Message\Php\MessageSource;
use Yiisoft\Translator\Translator;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\User\CurrentUser;
use Yiisoft\Validator\Validator;
use Yiisoft\Validator\ValidatorInterface;
use Yiisoft\Yii\Http\Application;
use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequestFactory;
use HttpSoft\Message\StreamFactory;
use HttpSoft\Message\UploadedFileFactory;
use HttpSoft\Message\UriFactory;

$rootPath = dirname(__DIR__);
$runtimePath = RuntimePath::resolve($rootPath);
// Reuse installed Symfony mail/MIME without bootstrapping Yii2 or changing manifests.
if (!interface_exists(Symfony\Component\Mailer\MailerInterface::class)) {
    $installedLoader = require dirname($rootPath, 2) . '/vendor/autoload.php';
    $installedLoader->unregister();
    $installedLoader->register(false); // Native app dependencies keep precedence.
}
Kaman\Yii3\Infrastructure\Environment::database();

$definitions = require $rootPath . '/vendor/yiisoft/form-model/config/di.php';
$definitions += [
    ResponseFactoryInterface::class => ResponseFactory::class,
    ServerRequestFactoryInterface::class => ServerRequestFactory::class,
    StreamFactoryInterface::class => StreamFactory::class,
    UploadedFileFactoryInterface::class => UploadedFileFactory::class,
    UriFactoryInterface::class => UriFactory::class,
    LoggerInterface::class => new Logger([
        new FileTarget(
            $runtimePath . '/logs/stage05.log',
            dirMode: 0700,
            fileMode: 0600,
            levels: [LogLevel::ERROR, LogLevel::WARNING],
        ),
    ]),
    ErrorHandler::class => [
        '__construct()' => [
            'logger' => Reference::to(LoggerInterface::class),
            'defaultRenderer' => Reference::to(PlainTextRenderer::class),
        ],
    ],
    Yiisoft\ErrorHandler\Middleware\ErrorCatcher::class => AppErrorMiddleware::class,
    SessionInterface::class => [
        'class' => Session::class,
        '__construct()' => [
            'options' => [
                'name' => getenv('STAGE07_SESSION_NAME') ?: 'KamanYii3Stage05',
                'save_path' => is_dir($runtimePath . '/sessions') || mkdir($runtimePath . '/sessions', 0700, true) ? $runtimePath . '/sessions' : throw new RuntimeException('Cannot create sessions directory.'),
                'cookie_secure' => getenv('STAGE07_SECURE_COOKIES') === '1',
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true,
                'cookie_path' => '/',
            ],
        ],
    ],
    CsrfTokenMiddleware::class => [
        '__construct()' => ['failureHandler' => Reference::to(Kaman\Yii3\Web\CsrfFailureHandler::class)],
    ],
    CsrfTokenInterface::class => [
        'class' => MaskedCsrfToken::class,
        '__construct()' => [
            'token' => Reference::to(SynchronizerCsrfToken::class),
        ],
    ],
    SynchronizerCsrfToken::class => [
        '__construct()' => [
            'generator' => Reference::to(RandomCsrfTokenGenerator::class),
            'storage' => Reference::to(SessionCsrfTokenStorage::class),
        ],
    ],
    ConnectionInterface::class => [
        'class' => Connection::class,
        '__construct()' => [
            'driver' => Reference::to(Driver::class),
        ],
    ],
    Driver::class => static fn() => Kaman\Yii3\Infrastructure\Database::driver(),
    Kaman\Yii3\Infrastructure\FileCache::class => static fn() => new Kaman\Yii3\Infrastructure\FileCache($runtimePath),
    AnalyticsQueue::class => static fn() => AnalyticsQueue::fromEnvironment($rootPath),
    Kaman\Yii3\Infrastructure\FileLock::class => static fn() => new Kaman\Yii3\Infrastructure\FileLock($runtimePath),
    Kaman\Yii3\Infrastructure\SystemSettings::class => Kaman\Yii3\Infrastructure\SystemSettings::class,
    IdentityRepositoryInterface::class => IdentityRepository::class,
    EventDispatcherInterface::class => NullEventDispatcher::class,
    AccessCheckerInterface::class => Yii2RbacBridge::class,
    CurrentUser::class => [
        '__construct()' => [
            'identityRepository' => Reference::to(IdentityRepositoryInterface::class),
            'eventDispatcher' => Reference::to(EventDispatcherInterface::class),
        ],
        'withSession()' => [Reference::to(SessionInterface::class)],
        'withAccessChecker()' => [Reference::to(AccessCheckerInterface::class)],
    ],
    PasswordHasher::class => PasswordHasher::class,
    ValidatorInterface::class => Validator::class,
    FormHydrator::class => [
        '__construct()' => [
            'validator' => Reference::to(ValidatorInterface::class),
        ],
    ],
    TranslatorInterface::class => [
        'class' => Translator::class,
        '__construct()' => [
            'locale' => 'fa-IR',
            'fallbackLocale' => 'en-US',
            'defaultCategory' => 'app',
        ],
        'addCategorySources()' => [
            new CategorySource(
                'app',
                new MessageSource($rootPath . '/messages'),
                new IntlMessageFormatter(),
            ),
        ],
    ],
    TemplateRenderer::class => [
        '__construct()' => [
            'responseFactory' => Reference::to(ResponseFactoryInterface::class),
            'streamFactory' => Reference::to(StreamFactoryInterface::class),
            'viewPath' => $rootPath . '/views',
        ],
    ],
    PageRepository::class => PageRepository::class,
    PublicSiteRepository::class => PublicSiteRepository::class,
    PublicHtml::class => static fn() => new PublicHtml($runtimePath . '/htmlpurifier'),
    PublicSiteAction::class => PublicSiteAction::class,
    PageAction::class => PageAction::class,
    AuthAction::class => AuthAction::class,
    Kaman\Yii3\Auth\AccountService::class => Kaman\Yii3\Auth\AccountService::class,
    Kaman\Yii3\Web\AccountAction::class => Kaman\Yii3\Web\AccountAction::class,
    Kaman\Yii3\Web\AccountAudit::class => Kaman\Yii3\Web\AccountAudit::class,
    Kaman\Yii3\Web\AvatarStorage::class => [
        '__construct()' => ['directory' => getenv('STAGE07_AVATAR_PATH') ?: $rootPath . '/public/upload/avatar'],
    ],
    Kaman\Yii3\Content\PublicMediaAction::class => [
        '__construct()' => [
    'directory' => getenv('STAGE08_PUBLIC_UPLOAD_PATH') ?: $rootPath . '/public/upload',
        ],
    ],
    Symfony\Component\Mailer\MailerInterface::class => [
        'class' => Kaman\Yii3\Web\CaptureMailer::class,
        '__construct()' => ['directory' => $runtimePath . '/mail'],
    ],
    Kaman\Yii3\Web\AuthLimiter::class => Kaman\Yii3\Web\AuthLimiter::class,
    Kaman\Yii3\Web\PublicRateLimiter::class => Kaman\Yii3\Web\PublicRateLimiter::class,
    Kaman\Yii3\Web\FormNotifier::class => Kaman\Yii3\Web\FormNotifier::class,
    PublicFormsAction::class => [
        '__construct()' => [
            'resumePath' => getenv('STAGE07_RESUME_PATH') ?: $rootPath . '/storage/resumes',
        ],
    ],
    Kaman\Yii3\Web\HttpAuth::class => [
        '__construct()' => [
            'cookieKey' => getenv('STAGE07_COOKIE_KEY') ?: (getenv('APP_COOKIE_VALIDATION_KEY') ?: throw new RuntimeException('STAGE07_COOKIE_KEY or APP_COOKIE_VALIDATION_KEY must be configured explicitly.')),
            'secure' => getenv('STAGE07_SECURE_COOKIES') === '1',
        ],
    ],
    Kaman\Yii3\Security\TextCaptcha::class => Kaman\Yii3\Security\TextCaptcha::class,
    Kaman\Yii3\Security\CaptchaAction::class => Kaman\Yii3\Security\CaptchaAction::class,
    Kaman\Yii3\Rbac\RouteAuthorization::class => Kaman\Yii3\Rbac\RouteAuthorization::class,
    Kaman\Yii3\Security\ResumeAction::class => [
        '__construct()' => [
            'resumePath' => getenv('STAGE07_RESUME_PATH') ?: $rootPath . '/storage/resumes',
        ],
    ],
    AdminPageGuard::class => AdminPageGuard::class,
    AdminContentAction::class => [
        '__construct()' => [
            'webroot' => getenv('STAGE10_WEBROOT') ?: $rootPath . '/public',
        ],
    ],
    MediaStorage::class => [
        '__construct()' => [
            'webroot' => getenv('STAGE10_WEBROOT') ?: $rootPath . '/public',
        ],
    ],
    Kaman\Yii3\Infrastructure\BackupService::class => Kaman\Yii3\Infrastructure\BackupService::class,
    AdminOperationsAction::class => [
        '__construct()' => [
            'webroot' => getenv('STAGE10_WEBROOT') ?: $rootPath . '/public',
            'resumePath' => getenv('STAGE07_RESUME_PATH') ?: $rootPath . '/storage/resumes',
            'runtimePath' => $runtimePath,
        ],
    ],
    AdminContentGuard::class => AdminContentGuard::class,
    AdminAuditMiddleware::class => AdminAuditMiddleware::class,
    CurrentIdentityMiddleware::class => CurrentIdentityMiddleware::class,
    SecurityHeadersMiddleware::class => SecurityHeadersMiddleware::class,
    AppErrorMiddleware::class => AppErrorMiddleware::class,
    RouteCollectorInterface::class => [
        'class' => RouteCollector::class,
        'addRoute()' => [
            Route::methods(['GET', 'POST'], '/{language:fa|en}/site/text-captcha')
                ->name('text-captcha')->action([Kaman\Yii3\Security\CaptchaAction::class, 'handle']),
            Route::get('/upload/avatar/{filename:[A-Za-z0-9_-]+\.(?:png|jpg|jpeg|webp)}')
                ->name('avatar')->action([Kaman\Yii3\Web\AccountAction::class, 'avatar']),
            Route::get('/upload/{path:.+}')
                ->name('legacy-public-media')->action([Kaman\Yii3\Content\PublicMediaAction::class, 'handle']),
            Route::get('/admin/opportunity/download')
                ->name('resume-download')->middleware(AdminContentGuard::class, AdminAuditMiddleware::class)
                ->action([Kaman\Yii3\Security\ResumeAction::class, 'download']),
            Route::get('/{language:fa|en}/login')
                ->name('login-form')
                ->action([AuthAction::class, 'showLogin']),
            Route::post('/{language:fa|en}/login')
                ->name('login-submit')
                ->action([AuthAction::class, 'login']),
            Route::post('/{language:fa|en}/logout')->name('logout')->action([AuthAction::class, 'logout']),
            Route::post('/site/logout')->name('site-logout')->action([AuthAction::class, 'logout']),
            Route::methods(['GET', 'POST'], '/{language:fa|en}/site/request-password-reset')->name('reset-request')->action([Kaman\Yii3\Web\AccountAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/{language:fa|en}/site/reset-password')->name('reset-consume')->action([Kaman\Yii3\Web\AccountAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/changepass')->name('legacy-change-password')->action([Kaman\Yii3\Web\AccountAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/admin/user/change')->name('account-change')->action([Kaman\Yii3\Web\AccountAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/admin/user/profile')->name('account-profile')->action([Kaman\Yii3\Web\AccountAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/admin/user/index')->name('account-create')->action([Kaman\Yii3\Web\AccountAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/admin/user/update')->name('account-update')->action([Kaman\Yii3\Web\AccountAction::class, 'handle']),
            Route::post('/admin/user/delete')->name('account-delete')->action([Kaman\Yii3\Web\AccountAction::class, 'handle']),
            Route::get('/admin/user/log')->name('account-log')->action([Kaman\Yii3\Web\AccountAction::class, 'handle']),
            Route::get('/')->name('site-home-root')->action([PublicSiteAction::class, 'handle']),
            Route::get('/index')->name('site-home-index')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}')->name('site-home-localized')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/index')->name('site-home-localized-index')->action([PublicSiteAction::class, 'handle']),
            Route::get('/about')->name('site-about-root')->action([PublicSiteAction::class, 'handle']),
            Route::get('/faqs')->name('site-faqs-root')->action([PublicSiteAction::class, 'handle']),
            Route::get('/sample')->name('site-sample-root')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/about')->name('site-about-localized')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/faqs')->name('site-faqs-localized')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/sample')->name('site-sample-localized')->action([PublicSiteAction::class, 'handle']),
            Route::get('/blog')->name('blog-index-legacy')->action([PublicSiteAction::class, 'handle']),
            Route::get('/blog/index')->name('blog-index-legacy-index')->action([PublicSiteAction::class, 'handle']),
            Route::get('/blogs')->name('blog-index-legacy-plural')->action([PublicSiteAction::class, 'handle']),
            Route::get('/blog/category/{id:\d+}')->name('blog-category-legacy')->action([PublicSiteAction::class, 'handle']),
            Route::get('/blog/{id:\d+}/{subject:[^/]+}')->name('blog-view-legacy-subject')->action([PublicSiteAction::class, 'handle']),
            Route::get('/blog/{id:\d+}')->name('blog-view-legacy')->action([PublicSiteAction::class, 'handle']),
            Route::get('/blog/view')->name('blog-view-legacy-query')->action([PublicSiteAction::class, 'handle']),
            Route::get('/blog/category')->name('blog-category-legacy-query')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/blog')->name('blog-index-localized')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/blog/index')->name('blog-index-localized-index')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/blog/category/{id:\d+}')->name('blog-category-localized')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/blog/{id:\d+}/{subject:[^/]+}')->name('blog-view-localized-subject')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/blog/{id:\d+}')->name('blog-view-localized')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/blog/view')->name('blog-view-localized-query')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/blog/category')->name('blog-category-localized-query')->action([PublicSiteAction::class, 'handle']),
            Route::get('/search')->name('search-legacy')->action([PublicSiteAction::class, 'handle']),
            Route::get('/search/index')->name('search-legacy-index')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/search')->name('search-localized')->action([PublicSiteAction::class, 'handle']),
            Route::get('/{language:fa|en}/search/index')->name('search-localized-index')->action([PublicSiteAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/{language:fa|en}/contact')->name('site-contact')->action([PublicFormsAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/contact')->name('site-contact-root')->action([PublicFormsAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/site/contact')->name('site-contact-site')->action([PublicFormsAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/{language:fa|en}/order')->name('site-order')->action([PublicFormsAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/order')->name('site-order-root')->action([PublicFormsAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/site/order')->name('site-order-site')->action([PublicFormsAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/{language:fa|en}/opportunity')->name('site-opportunity')->action([PublicFormsAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/opportunity')->name('site-opportunity-root')->action([PublicFormsAction::class, 'handle']),
            Route::methods(['GET', 'POST'], '/site/opportunity')->name('site-opportunity-site')->action([PublicFormsAction::class, 'handle']),
            Route::get('/page/view')->name('page-view-query')->action([PageAction::class, 'view']),
            Route::get('/{language:fa|en}/page/view')->name('page-view-localized-query')->action([PageAction::class, 'view']),
            ...(function (): array {
                $adminRoutes = [];
                $add = static function (array $methods, string $controller, string $action, ?string $name = null) use (&$adminRoutes): void {
                    $suffix = in_array('POST', $methods, true) ? 'post' : 'get';
                    $adminRoutes[] = Route::methods($methods, '/admin/' . $controller . '/' . $action)
                        ->name($name ?? 'admin-' . $controller . '-' . $action . '-' . $suffix)
                        ->middleware(AdminContentGuard::class, AdminAuditMiddleware::class)
                        ->action([AdminContentAction::class, 'handle']);
                };
                $add(['GET'], 'page', 'index');
                $add(['GET', 'POST'], 'page', 'create');
                $add(['GET'], 'page', 'update', 'page-edit-form');
                $add(['POST'], 'page', 'update', 'page-edit-submit');
                $add(['POST'], 'page', 'delete');
                $add(['GET', 'POST'], 'category', 'index');
                $add(['GET', 'POST'], 'category', 'update');
                $add(['POST'], 'category', 'delete');
                $add(['GET'], 'blog', 'index');
                $add(['GET'], 'blog', 'category');
                $add(['GET'], 'blog', 'view');
                $add(['GET', 'POST'], 'blog', 'create');
                $add(['GET', 'POST'], 'blog', 'update');
                $add(['POST'], 'blog', 'delete');
                $add(['GET'], 'faqs', 'index');
                $add(['GET', 'POST'], 'faqs', 'create');
                $add(['GET', 'POST'], 'faqs', 'update');
                $add(['POST'], 'faqs', 'delete');
                $add(['POST'], 'faqs', 'reorder');
                $add(['GET'], 'sample', 'index');
                $add(['GET', 'POST'], 'sample', 'create');
                $add(['GET', 'POST'], 'sample', 'update');
                $add(['POST'], 'sample', 'delete');
                $add(['GET'], 'menu', 'index');
                $add(['GET', 'POST'], 'menu', 'create');
                $add(['GET', 'POST'], 'menu', 'update');
                $add(['POST'], 'menu', 'delete');
                $add(['GET'], 'carousel', 'index');
                $add(['GET', 'POST'], 'carousel', 'create');
                $add(['GET', 'POST'], 'carousel', 'update');
                $add(['POST'], 'carousel', 'delete');
                $add(['POST'], 'carousel', 'reorder');
                $add(['GET'], 'home-section', 'index');
                $add(['GET', 'POST'], 'home-section', 'create');
                $add(['GET', 'POST'], 'home-section', 'update');
                $add(['POST'], 'home-section', 'delete');
                $add(['POST'], 'home-section', 'organize');
                $add(['GET'], 'dashboard', 'index');
                $add(['POST'], 'dashboard', 'layout');
                $addOps = static function (array $methods, string $controller, string $action) use (&$adminRoutes): void {
                    $suffix = in_array('POST', $methods, true) ? 'post' : 'get';
                    $adminRoutes[] = Route::methods($methods, '/admin/' . $controller . '/' . $action)
                        ->name('admin-' . $controller . '-' . $action . '-' . $suffix)
                        ->middleware(AdminContentGuard::class, AdminAuditMiddleware::class)
                        ->action([AdminOperationsAction::class, 'handle']);
                };
                $addOps(['GET', 'POST'], 'media', 'index');
                $addOps(['POST'], 'media', 'update-alt');
                $addOps(['POST'], 'media', 'delete');
                $addOps(['POST'], 'media', 'delete-selected');
                foreach (['index', 'about', 'social', 'home'] as $action) {
                    $addOps(['GET', 'POST'], 'setting', $action);
                }
                $addOps(['GET'], 'setting', 'system');
                $addOps(['GET', 'POST'], 'setting', 'email');
                foreach (['maintenance', 'date-format', 'flush', 'clear'] as $action) {
                    $addOps(['POST'], 'setting', $action);
                }
                foreach (['contact', 'order', 'opportunity'] as $controller) {
                    $addOps($controller === 'opportunity' ? ['GET', 'POST'] : ['GET'], $controller, 'index');
                    $addOps(['GET', 'POST'], $controller, 'create');
                    $addOps(['GET'], $controller, 'view');
                    $addOps(['GET'], $controller, 'detail');
                    $addOps(['POST'], $controller, 'delete');
                }
                $addOps(['GET'], 'notification', 'index');
                $addOps(['POST'], 'notification', 'mark-all-read');
                $addOps(['GET'], 'audit', 'index');
                $addOps(['GET'], 'export', 'index');
                $addOps(['POST'], 'export', 'download');
                $addOps(['GET'], 'backup', 'index');
                $addOps(['POST'], 'backup', 'create');
                $addOps(['POST'], 'backup', 'restore');
                $addOps(['GET'], 'about', 'index');
                return $adminRoutes;
            })(),
            Route::get('/{language:fa|en}/{slug:[a-z0-9][a-z0-9-]*}')
                ->name('content-view')
                ->action([PageAction::class, 'view']),
        ],
    ],
    RouteCollectionInterface::class => RouteCollection::class,
    UrlMatcherInterface::class => UrlMatcher::class,
    MiddlewareDispatcher::class => [
        'withMiddlewares()' => [[
            SecurityHeadersMiddleware::class,
            AppErrorMiddleware::class,
            Kaman\Yii3\Web\SessionCookieMiddleware::class,
            CurrentIdentityMiddleware::class,
            Kaman\Yii3\Web\MaintenanceMiddleware::class,
            CsrfTokenMiddleware::class,
            AnalyticsMiddleware::class,
            Yiisoft\Router\Middleware\Router::class,
        ]],
    ],
    Application::class => [
        '__construct()' => [
            'dispatcher' => Reference::to(MiddlewareDispatcher::class),
            'fallbackHandler' => Reference::to(Kaman\Yii3\Web\NotFoundHandler::class),
        ],
    ],
];

return $definitions;
