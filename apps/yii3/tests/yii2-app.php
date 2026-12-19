<?php

declare(strict_types=1);

use frontend\components\LanguageBootstrap;
use frontend\components\LanguageManager;
use frontend\components\LocalizedUrlManager;
use frontend\controllers\PageController;
use frontend\controllers\SiteController;
use frontend\modules\admin\controllers\PageController as AdminPageController;
use frontend\modules\admin\Module as AdminModule;
use yii\caching\FileCache;
use yii\db\Connection;
use yii\log\FileTarget;
use yii\rbac\DbManager;
use yii\web\Application;
use yii\web\Request;
use yii\web\Session;

$repositoryRoot = dirname(__DIR__, 3);
$frontendRoot = $repositoryRoot . '/frontend';
$runtimePath = getenv('STAGE05_YII2_RUNTIME_PATH') ?: '';
$dsn = getenv('STAGE05_YII2_DB_DSN') ?: '';
$username = getenv('STAGE05_YII2_DB_USER') ?: '';
$password = getenv('STAGE05_YII2_DB_PASSWORD');
$stage08Public = getenv('STAGE08_PUBLIC') === '1';

if (
    $runtimePath === ''
    || $dsn === ''
    || $username === ''
    || $password === false
    || !preg_match('/^mysql:host=127\.0\.0\.1;port=13362;dbname=stage05_[a-z0-9_]+;charset=utf8mb4$/i', $dsn)
) {
    throw new RuntimeException('Yii2 comparison requires the explicitly isolated stage05 loopback configuration.');
}

$temporaryRoot = realpath(sys_get_temp_dir());
$resolvedRuntime = realpath($runtimePath);
$temporaryPrefix = $temporaryRoot === false ? '' : rtrim($temporaryRoot, '\\/') . DIRECTORY_SEPARATOR;
if (
    $resolvedRuntime === false
    || $temporaryPrefix === ''
    || !str_starts_with(strtolower($resolvedRuntime), strtolower($temporaryPrefix))
    || !str_starts_with(strtolower(basename($resolvedRuntime)), 'stage05-')
) {
    throw new RuntimeException('Yii2 runtime must be a dedicated stage05 directory in the system temp area.');
}

defined('YII_DEBUG') or define('YII_DEBUG', getenv('STAGE05_YII2_DEBUG') === '1');
defined('YII_ENV') or define('YII_ENV', 'test');
require $repositoryRoot . '/vendor/autoload.php';
require $repositoryRoot . '/vendor/yiisoft/yii2/Yii.php';
require $repositoryRoot . '/common/config/bootstrap.php';
require $repositoryRoot . '/frontend/config/bootstrap.php';

Yii::setAlias('@bower', $repositoryRoot . '/vendor/bower-asset');
Yii::setAlias('@npm', $repositoryRoot . '/vendor/npm-asset');
// Keep test uploads inside the isolated runtime, never the real storage directory.
Yii::setAlias('@storage', $runtimePath . '/storage');

$directories = [
    $runtimePath,
    $runtimePath . '/sessions',
    $runtimePath . '/cache',
    $runtimePath . '/assets',
    $runtimePath . '/mail',
    $runtimePath . '/logs',
    $runtimePath . '/storage/resumes',
];
foreach ($directories as $directory) {
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to prepare isolated Yii2 runtime directory.');
    }
}

$languages = [
    'fa' => ['yii' => $stage08Public ? 'fa_IR' : 'fa-IR', 'locale' => 'fa-IR', 'direction' => 'rtl', 'label' => 'فارسی', 'fallback' => 'en'],
    'en' => ['yii' => $stage08Public ? 'en_US' : 'en-US', 'locale' => 'en-US', 'direction' => 'ltr', 'label' => 'English', 'fallback' => 'fa'],
];
$commonParams = require $repositoryRoot . '/common/config/params.php';

$application = new Application([
    'id' => 'stage05-yii2-baseline',
    'basePath' => $frontendRoot,
    'vendorPath' => $repositoryRoot . '/vendor',
    'aliases' => [
        '@bower' => $repositoryRoot . '/vendor/bower-asset',
        '@npm' => $repositoryRoot . '/vendor/npm-asset',
        '@webroot' => $frontendRoot . '/web',
        '@web' => '',
    ],
    'controllerNamespace' => 'frontend\\controllers',
    'language' => $stage08Public ? 'fa_IR' : 'fa-IR',
    'sourceLanguage' => $stage08Public ? 'en_US' : 'en-US',
    'bootstrap' => ['log', 'languageBootstrap'],
    'controllerMap' => [
        'page' => $stage08Public
            ? ['class' => PageController::class]
            : ['class' => PageController::class, 'layout' => false],
        'site' => $stage08Public
            ? ['class' => SiteController::class]
            : ['class' => SiteController::class, 'layout' => false],
    ],
    'modules' => [
        'admin' => [
            'class' => AdminModule::class,
            'controllerMap' => [
                'page' => ['class' => AdminPageController::class, 'layout' => false],
            ],
        ],
    ],
    'components' => [
        'db' => [
            'class' => Connection::class,
            'dsn' => $dsn,
            'username' => $username,
            'password' => $password,
            'charset' => 'utf8mb4',
            'enableSchemaCache' => false,
        ],
        'request' => [
            'class' => Request::class,
            'scriptUrl' => '/index.php',
            'baseUrl' => '',
            'cookieValidationKey' => getenv('STAGE07_COOKIE_KEY') ?: 'stage05-yii2-only-cookie-key',
            'enableCsrfValidation' => true,
            'enableCookieValidation' => true,
            'csrfParam' => '_csrf',
        ],
        'session' => [
            'class' => Session::class,
            'name' => getenv('STAGE07_SESSION_NAME') ?: 'stage05yii2',
            'savePath' => $runtimePath . '/sessions',
            'cookieParams' => ['httponly' => true, 'secure' => false, 'samesite' => 'Lax'],
        ],
        'user' => [
            'identityClass' => common\models\User::class,
            'enableAutoLogin' => getenv('STAGE07_COMPAT') === '1',
            'identityCookie' => ['name' => getenv('STAGE07_COMPAT') === '1' ? '_identity' : '_stage05_identity', 'httpOnly' => true, 'sameSite' => 'Lax'],
            'returnUrl' => '/admin/page/update?id=1',
        ],
        'authManager' => [
            'class' => DbManager::class,
            'defaultRoles' => ['guest'],
        ],
        'languageManager' => [
            'class' => LanguageManager::class,
            'languages' => $languages,
            'defaultLanguage' => 'fa',
            'adminLanguage' => 'fa',
        ],
        'languageBootstrap' => ['class' => LanguageBootstrap::class],
        'formatter' => [
            'class' => $stage08Public
                ? frontend\components\LocalizedFormatter::class
                : yii\i18n\Formatter::class,
            'dateFormat' => 'php:Y/m/d',
            'datetimeFormat' => 'php:Y/m/d H:i',
            'timeFormat' => 'php:H:i',
        ],
        'urlManager' => [
            'class' => LocalizedUrlManager::class,
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => false,
            'rules' => array_merge($stage08Public ? [
                'fa' => 'site/index',
                'en' => 'site/index',
                '<language:fa|en>/blog/category/<id:\d+>' => 'blog/category',
                '<language:fa|en>/blog/<id:\d+>/<subject>' => 'blog/view',
                '<language:fa|en>/blog/<id:\d+>' => 'blog/view',
                '<language:fa|en>/blog/index' => 'blog/index',
                '<language:fa|en>/blog' => 'blog/index',
                '<language:fa|en>/search/index' => 'search/index',
                '<language:fa|en>/search' => 'search/index',
                '<language:fa|en>/<alias:index|contact|about|login|logout|faqs|order|sample|opportunity>' => 'site/<alias>',
                '<language:fa|en>/<slug:[a-z0-9][a-z0-9-]*>' => 'page/view',
                'blog/category/<id:\d+>' => 'blog/category',
                'blog/<id:\d+>/<subject>' => 'blog/view',
                'blog/<id:\d+>' => 'blog/view',
                'blog/category' => 'blog/category',
                'blog/view' => 'blog/view',
                'blog/index' => 'blog/index',
                'blog' => 'blog/index',
                'blogs' => 'blog/index',
                'search/index' => 'search/index',
                'search' => 'search/index',
                '<alias:index|contact|about|login|logout|faqs|order|sample|opportunity>' => 'site/<alias>',
            ] : [], [
                'admin/<controller:[\\w-]+>/<action:[\\w-]+>' => 'admin/<controller>/<action>',
                'admin/<controller:[\\w-]+>' => 'admin/<controller>/index',
                '<language:fa|en>/login' => 'site/login',
                '<language:fa|en>/<slug:[a-z0-9][a-z0-9-]*>' => 'page/view',
            ]),
        ],
        'cache' => [
            'class' => FileCache::class,
            'cachePath' => $runtimePath . '/cache',
            'keyPrefix' => 'stage05-yii2-',
        ],
        'mutex' => [
            'class' => yii\mutex\FileMutex::class,
            'mutexPath' => $runtimePath . '/mutex',
        ],
        'assetManager' => [
            'basePath' => $runtimePath . '/assets',
            'baseUrl' => '/assets',
            'appendTimestamp' => false,
        ],
        'mailer' => [
            'class' => yii\symfonymailer\Mailer::class,
            'useFileTransport' => true,
            'fileTransportPath' => $runtimePath . '/mail',
        ],
        'log' => [
            'targets' => [[
                'class' => FileTarget::class,
                'levels' => ['error', 'warning'],
                'logFile' => $runtimePath . '/logs/app.log',
            ]],
        ],
        'i18n' => [
            'translations' => [
                'app*' => [
                    'class' => yii\i18n\PhpMessageSource::class,
                    'basePath' => $frontendRoot . '/messages',
                    'sourceLanguage' => 'en-US',
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
    ],
    'params' => array_merge($commonParams, [
        'languages' => $languages,
        'defaultLanguage' => 'fa',
        'adminLanguage' => 'fa',
    ]),
]);

// The test router runs from apps/yii3/tests, so Yii2 would infer the wrong @webroot.
// Point it at the real frontend web root, as a normal deployment does, unless a test
// supplies a dedicated isolated webroot for upload tests.
$isolatedWebroot = getenv('STAGE10_WEBROOT') ?: '';
Yii::setAlias('@webroot', $isolatedWebroot !== '' ? $isolatedWebroot : $frontendRoot . '/web');
Yii::setAlias('@web', '');

$application->run();
