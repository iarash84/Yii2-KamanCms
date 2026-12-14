<?php

// Deliberately does not load tests/bootstrap.php, local DB configuration, or application bootstraps.
$root = dirname(__DIR__, 2);
$dependencyApp = $argv[1] ?? '';
if (!is_file($dependencyApp . '/vendor/autoload.php')) {
    fwrite(STDERR, "Usage: php tests/bin/stage02-characterize.php <installed-disposable-app>\n");
    exit(1);
}
foreach (['composer.lock', 'frontend/config/main.php', 'frontend/config/params.php', 'common/config/params.php'] as $file) {
    if (hash_file('sha256', $root . '/' . $file) !== hash_file('sha256', $dependencyApp . '/' . $file)) {
        throw new RuntimeException('Dependency/config copy differs: ' . $file);
    }
}
foreach (['common/config/params-local.php', 'frontend/config/params-local.php'] as $file) {
    if ((require $dependencyApp . '/' . $file) !== []) {
        throw new RuntimeException('Expected empty disposable local params: ' . $file);
    }
}
define('YII_ENV', 'test');
define('YII_DEBUG', false);
define('YII_ENABLE_ERROR_HANDLER', false);
require $dependencyApp . '/vendor/autoload.php';
require $dependencyApp . '/vendor/yiisoft/yii2/Yii.php';
require $root . '/common/config/bootstrap.php';
// Prefer current workspace classes over Composer's paths in the disposable dependency copy.
spl_autoload_register(static function ($class) use ($root) {
    if (preg_match('/^(common|frontend|console)\\\\/', $class)) {
        $file = $root . '/' . str_replace('\\', '/', $class) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
}, true, true);
$config = require $dependencyApp . '/frontend/config/main.php';
$temp = sys_get_temp_dir() . '/kamancms-stage02-' . bin2hex(random_bytes(8));
if (!mkdir($temp, 0700)) {
    throw new RuntimeException('Cannot create disposable runtime.');
}
$results = [];
$check = static function ($name, $actual, $expected) use (&$results) {
    if ($actual !== $expected) {
        throw new RuntimeException($name . ': ' . json_encode(['actual' => $actual, 'expected' => $expected]));
    }
    $results[$name] = $actual;
};
try {
    $app = new yii\web\Application([
        'id' => 'stage02-characterization', 'basePath' => $root . '/frontend',
        'runtimePath' => $temp, 'vendorPath' => $dependencyApp . '/vendor',
        'modules' => $config['modules'],
        'components' => [
            'request' => ['class' => yii\web\Request::class, 'scriptFile' => __FILE__, 'scriptUrl' => '/index.php', 'cookieValidationKey' => 'synthetic-stage02-only'],
            'urlManager' => $config['components']['urlManager'],
        ],
    ]);
    $check('DB component absent', $app->has('db'), false);
    $check('Mailer component absent', $app->has('mailer'), false);
    foreach ([
        '/admin' => 'admin/dashboard/index', '/admin/users' => 'admin/user/index',
        '/admin/settings' => 'admin/setting/index', '/changepass' => 'admin/user/change',
        '/fa/contact' => 'site/contact', '/contact' => 'site/contact',
        '/en/custom-page' => 'page/view', '/blog' => 'blog/index',
        '/samples' => 'sample/index', '/sample/12' => 'sample/view',
        '/blog/12/delete' => 'blog/delete', '/blog/12/example' => 'blog/view',
        '/blog/12/example/' => 'blog/12/example/',
        '/site/reset-password' => 'site/reset-password', '/unknown/path' => 'unknown/path',
    ] as $url => $route) {
        $app->request->setUrl($url);
        $app->request->setPathInfo(ltrim($url, '/'));
        $parsed = $app->urlManager->parseRequest($app->request);
        $check('parse ' . $url, $parsed[0], $route);
    }
    foreach (['sample/view', 'admin/media/update-alt', 'admin/category/create', 'admin/contact/update', 'admin/user/signup', 'admin/analytics/index'] as $route) {
        $controller = $app->createController($route);
        $action = $controller === false ? null : $controller[0]->createAction($controller[1]);
        $check('missing action ' . $route, $action === null, true);
    }
    foreach ([frontend\models\ContactForm::class, frontend\models\OrderForm::class, frontend\models\OpportunityForm::class] as $class) {
        $form = new $class();
        $form->verifyCode = '';
        $check('empty CAPTCHA ' . $class, $form->validate(['verifyCode']), true);
        $form->verifyCode = 'wrong';
        $check('wrong CAPTCHA ' . $class, $form->validate(['verifyCode']), false);
    }
    $pagination = new yii\data\Pagination();
    $check('default page size', $pagination->defaultPageSize, 20);
    $check('page size limits', $pagination->pageSizeLimit, [1, 50]);
    $check('CSRF default enabled', $app->request->enableCsrfValidation, true);
    $queue = new common\components\AnalyticsQueue($temp . '/queue');
    $check('empty queue', $queue->claim(), null);
    $queue->enqueue(['event_id' => 'synthetic-stage02']);
    $claimed = $queue->claim();
    $check('claim file exists', is_file($claimed), true);
    $check('claim consumes pending queue', $queue->claim(), null);
    $check('orphan processing remains', is_file($claimed), true);
    $queue->complete($claimed);
    $check('complete removes processing', is_file($claimed), false);
    echo json_encode(['php' => PHP_VERSION, 'yii' => Yii::getVersion(), 'php_timezone' => date_default_timezone_get(), 'checks' => count($results), 'results' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} finally {
    $remove = static function ($path) use (&$remove) {
        foreach (new DirectoryIterator($path) as $entry) {
            if ($entry->isDot()) {
                continue;
            }
            $entry->isDir() ? $remove($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($path);
    };
    $remove($temp);
}
