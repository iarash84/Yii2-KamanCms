<?php

declare(strict_types=1);

// Package/API probe only: no CMS bootstrap, environment, database connection or application migration.
$root = $argv[1] ?? '';
if (!is_file($root . '/vendor/autoload.php') || !is_file($root . '/composer.lock')) {
    fwrite(STDERR, "Usage: php tests/bin/stage03-evaluate.php <isolated-evaluation-directory>\n");
    exit(2);
}
require $root . '/vendor/autoload.php';

$checks = [];
$check = static function (string $name, bool $passed) use (&$checks): void {
    if (!$passed) {
        throw new RuntimeException($name);
    }
    $checks[] = $name;
};

try {
    $lock = json_decode(file_get_contents($root . '/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($lock['packages'] as $package) {
        $check(
            'installed version: ' . $package['name'],
            Composer\InstalledVersions::getPrettyVersion($package['name']) === $package['version']
        );
    }
    $container = new Yiisoft\Di\Container(Yiisoft\Di\ContainerConfig::create());
    $check('DI builds validator', $container->get(Yiisoft\Validator\Validator::class) instanceof Yiisoft\Validator\Validator);

    $form = new class extends Yiisoft\FormModel\FormModel {
        #[Yiisoft\Validator\Rule\Required]
        public string $title = '';
        public string $role = 'unchanged';

        public function getFormName(): string
        {
            return 'Page';
        }
    };
    $hydrator = new Yiisoft\FormModel\FormHydrator(new Yiisoft\Hydrator\Hydrator(), new Yiisoft\Validator\Validator());
    $check('legacy Page scope hydrates', $hydrator->populateAndValidate(
        $form,
        ['Page' => ['title' => 'Synthetic page', 'role' => 'superAdmin']],
        ['title' => 'title'],
        true
    ));
    $check('explicit allowlist rejects overposting', $form->role === 'unchanged');
    $check('required title rejected', !$hydrator->populateAndValidate($form, ['Page' => ['title' => '']], ['title' => 'title'], true));
    $check('wrong scope rejected', !$hydrator->populate($form, ['Other' => ['title' => 'wrong']]));

    // Compile a parameterized SELECT only. Driver construction must not open a socket.
    $db = new Yiisoft\Db\Mysql\Connection(
        new Yiisoft\Db\Mysql\Driver('mysql:host=127.0.0.1;port=1;dbname=never_connect', '', ''),
        new Yiisoft\Db\Cache\SchemaCache(new Yiisoft\Cache\ArrayCache())
    );
    $query = (new Yiisoft\Db\Query\Query($db))->select(['id', 'slug', 'title'])->from('page')
        ->where(['slug' => "synthetic' OR 1=1 --"])->limit(1);
    $command = $query->createCommand();
    $check('page SELECT has placeholder', str_contains($command->getSql(), ':qp'));
    $check('untrusted slug not interpolated', !str_contains($command->getSql(), 'OR 1=1'));
    $check('SQL generation did not open DB', !$db->isActive());

    $factory = new HttpSoft\Message\ResponseFactory();
    $token = new class implements Yiisoft\Csrf\CsrfTokenInterface {
        public function getValue(): string
        {
            return 'synthetic-only';
        }

        public function validate(string $token): bool
        {
            return hash_equals($this->getValue(), $token);
        }
    };
    $handler = new class implements Psr\Http\Server\RequestHandlerInterface {
        public function handle(Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface
        {
            return new HttpSoft\Message\Response(204);
        }
    };
    $middleware = new Yiisoft\Csrf\CsrfTokenMiddleware($factory, $token);
    $post = (new HttpSoft\Message\ServerRequest())->withMethod('POST');
    $check('CSRF default rejects missing token with 422', $middleware->process($post, $handler)->getStatusCode() === 422);
    $check('CSRF accepts valid token', $middleware->process($post->withParsedBody(['_csrf' => 'synthetic-only']), $handler)->getStatusCode() === 204);
    $check('CSRF rejects incorrect token', $middleware->process($post->withParsedBody(['_csrf' => 'wrong']), $handler)->getStatusCode() === 422);
    $check('CSRF safe GET passes', $middleware->process($post->withMethod('GET'), $handler)->getStatusCode() === 204);
    $check('RBAC role representation differs from Yii2 integer', Yiisoft\Rbac\Item::TYPE_ROLE === 'role');
    $check('RBAC permission representation differs from Yii2 integer', Yiisoft\Rbac\Item::TYPE_PERMISSION === 'permission');
    $check('RBAC compatibility storage interfaces exist', interface_exists(Yiisoft\Rbac\ItemsStorageInterface::class)
        && interface_exists(Yiisoft\Rbac\AssignmentsStorageInterface::class));
    $password = 'Synthetic-Probe-Only-934!';
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
    $check('Yii3 verifies standard existing bcrypt format', (new Yiisoft\Security\PasswordHasher())->validate($password, $hash));
    $check('wrong password rejected', !(new Yiisoft\Security\PasswordHasher())->validate('wrong', $hash));
    echo json_encode(['status' => 'passed', 'php' => PHP_VERSION, 'count' => count($checks), 'checks' => $checks], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), "\n";
} catch (Throwable $exception) {
    fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage() . "\n");
    exit(1);
}
