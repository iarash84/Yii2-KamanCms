<?php

declare(strict_types=1);

use Kaman\Yii3\Auth\IdentityRepository;
use Kaman\Yii3\Auth\NullEventDispatcher;
use Kaman\Yii3\Config\AppErrorMiddleware;
use Kaman\Yii3\Config\RuntimePath;
use Kaman\Yii3\Config\SecurityHeadersMiddleware;
use Kaman\Yii3\Content\AdminAuditMiddleware;
use Kaman\Yii3\Content\AdminPageGuard;
use Kaman\Yii3\Content\PageAction;
use Kaman\Yii3\Content\PageRepository;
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
                'name' => 'KamanYii3Stage05',
                'cookie_secure' => false,
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true,
                'cookie_path' => '/',
            ],
        ],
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
    PageAction::class => PageAction::class,
    AuthAction::class => AuthAction::class,
    AdminPageGuard::class => AdminPageGuard::class,
    AdminAuditMiddleware::class => AdminAuditMiddleware::class,
    CurrentIdentityMiddleware::class => CurrentIdentityMiddleware::class,
    SecurityHeadersMiddleware::class => SecurityHeadersMiddleware::class,
    AppErrorMiddleware::class => AppErrorMiddleware::class,
    RouteCollectorInterface::class => [
        'class' => RouteCollector::class,
        'addRoute()' => [
            Route::get('/{language:fa|en}/login')
                ->name('login-form')
                ->action([AuthAction::class, 'showLogin']),
            Route::post('/{language:fa|en}/login')
                ->name('login-submit')
                ->action([AuthAction::class, 'login']),
            Route::get('/admin/page/update')
                ->name('page-edit-form')
                ->middleware(AdminPageGuard::class, AdminAuditMiddleware::class)
                ->action([PageAction::class, 'edit']),
            Route::post('/admin/page/update')
                ->name('page-edit-submit')
                ->middleware(AdminPageGuard::class, AdminAuditMiddleware::class)
                ->action([PageAction::class, 'edit']),
            Route::get('/{language:fa|en}/{slug:[a-z0-9][a-z0-9-]*}')
                ->name('content-view')
                ->action([PageAction::class, 'view']),
        ],
    ],
    RouteCollectionInterface::class => RouteCollection::class,
    UrlMatcherInterface::class => UrlMatcher::class,
    MiddlewareDispatcher::class => [
        'withMiddlewares()' => [[
            AppErrorMiddleware::class,
            SecurityHeadersMiddleware::class,
            SessionMiddleware::class,
            CurrentIdentityMiddleware::class,
            CsrfTokenMiddleware::class,
            Yiisoft\Router\Middleware\Router::class,
        ]],
    ],
    Application::class => [
        '__construct()' => [
            'dispatcher' => Reference::to(MiddlewareDispatcher::class),
        ],
    ],
];

return $definitions;
