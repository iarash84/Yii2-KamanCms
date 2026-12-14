<?php

declare(strict_types=1);

// Standalone/offline. Opt in with STAGE06_ISOLATED_TARGET=1 on the dedicated instance only.
$root = dirname(__DIR__, 3);
$checks = 0;
function stage06Check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
}
function stage06Process(array $arguments, array $environment): string
{
    global $root;
    $process = proc_open(array_merge([PHP_BINARY], $arguments), [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $root, array_merge(getenv(), $environment));
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start isolated PHP process.');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $status = proc_close($process);
    echo $output;
    stage06Check($status === 0, 'child process ' . basename($arguments[0]) . ' exit=' . $status);
    return $output;
}
function stage06Schema(PDO $db, string $name): array
{
    $result = [];
    foreach ($db->query("SHOW TABLES FROM `$name`")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $ddl = $db->query("SHOW CREATE TABLE `$name`.`$table`")->fetch(PDO::FETCH_NUM)[1];
        $ddl = str_replace('`' . $name . '`.', '', $ddl);
        // MySQL may print redundant column CHARACTER SET after recreating identical DDL.
        $ddl = str_replace(' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', ' COLLATE utf8mb4_unicode_ci', $ddl);
        $result[$table] = preg_replace('/ AUTO_INCREMENT=\d+/', '', $ddl);
    }
    ksort($result);
    return $result;
}
function stage06Rows(object $db, string $table): array
{
    $rows = $db->createCommand("SELECT * FROM `$table`")->queryAll();
    foreach ($rows as &$row) {
        foreach ($row as &$value) {
            if (is_resource($value)) {
                $value = stream_get_contents($value);
            }
            if ($value !== null) {
                $value = (string) $value;
            }
        }
        unset($value);
        ksort($row);
    }
    unset($row);
    usort($rows, static fn(array $a, array $b): int => strcmp(serialize($a), serialize($b)));
    return $rows;
}
function stage06Snapshot(object $db, array $tables): array
{
    $result = [];
    foreach ($tables as $table) {
        $result[$table] = stage06Rows($db, $table);
    }
    return $result;
}
function stage06Remove(string $path): void
{
    if (is_dir($path)) {
        foreach (new FilesystemIterator($path) as $item) {
            stage06Remove($item->getPathname());
        }
        rmdir($path);
    } elseif (is_file($path)) {
        unlink($path);
    }
}

if (getenv('STAGE06_ISOLATED_TARGET') !== '1') {
    fwrite(STDERR, "Refusing DB access: set STAGE06_ISOLATED_TARGET=1 for the dedicated loopback test instance.\n");
    exit(2);
}
$admin = new PDO('mysql:host=127.0.0.1;port=13362;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
$admin->exec("SET time_zone = '+00:00'");
$expected = 'c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db';
$actual = strtolower(rtrim(str_replace('\\', '/', (string) $admin->query('SELECT @@datadir')->fetchColumn()), '/'));
stage06Check($actual === $expected, 'dedicated MySQL @@datadir');
$token = bin2hex(random_bytes(8));
$names = ['stage06_' . $token . '_a', 'stage06_' . $token . '_b'];
$users = ['s06_' . $token . '_a', 's06_' . $token . '_b'];
$password = bin2hex(random_bytes(24));
$runtime = sys_get_temp_dir() . '/stage06-data-' . $token;
mkdir($runtime, 0700);
$ownedDatabases = $ownedUsers = $connections = [];
$environment = [
    'STAGE06_ISOLATED_TARGET' => '1', 'STAGE06_DB_HOST' => '127.0.0.1', 'STAGE06_DB_PORT' => '13362',
    'STAGE06_DB_NAME' => $names[0], 'STAGE06_DB_USER' => $users[0], 'STAGE06_DB_PASSWORD' => $password,
    'STAGE06_RUNTIME' => $runtime,
];
try {
    foreach ($names as $i => $name) {
        $admin->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $ownedDatabases[] = $name;
        $admin->exec("CREATE USER '{$users[$i]}'@'127.0.0.1' IDENTIFIED BY '$password'");
        $ownedUsers[] = $users[$i];
        $admin->exec("GRANT ALL PRIVILEGES ON `$name`.* TO '{$users[$i]}'@'127.0.0.1'");
    }
    echo "Owned isolated databases: " . implode(', ', $names) . "\n";
    stage06Process([__DIR__ . '/stage06-yii2.php'], $environment);
    $schema = stage06Schema($admin, $names[0]);
    $history = $admin->query("SELECT * FROM `{$names[0]}`.`migration` ORDER BY version")->fetchAll(PDO::FETCH_ASSOC);
    $migrationFiles = glob($root . '/console/migrations/m*.php');
    $versions = array_column($history, 'version');
    $expectedVersions = array_map(static fn(string $file): string => basename($file, '.php'), $migrationFiles);
    $expectedVersions[] = 'm000000_000000_base';
    sort($versions);
    sort($expectedVersions);
    stage06Check($versions === $expectedVersions, 'history contains every actual Yii2 migration exactly once');
    $second = stage06Process([__DIR__ . '/stage06-yii2.php'], $environment);
    stage06Check(str_contains($second, 'No new migrations found'), 'second migrate up does not rerun history');
    stage06Check($history === $admin->query("SELECT * FROM `{$names[0]}`.`migration` ORDER BY version")->fetchAll(PDO::FETCH_ASSOC), 'second migration preserves history');
    stage06Check($schema === stage06Schema($admin, $names[0]), 'second migration preserves complete schema');

    $phpunitEnvironment = array_merge($environment, [
        'TEST_DB_HOST' => '127.0.0.1', 'TEST_DB_PORT' => '13362', 'TEST_DB_NAME' => $names[0],
        'TEST_DB_USER' => $users[0], 'TEST_DB_PASSWORD' => $password,
    ]);
    stage06Process([$root . '/vendor/phpunit/phpunit/phpunit', '--configuration', $root . '/phpunit.xml.dist', '--bootstrap', __DIR__ . '/stage06-phpunit.php', '--do-not-cache-result', '--colors=never'], $phpunitEnvironment);
    stage06Check($schema === stage06Schema($admin, $names[0]), 'full PHPUnit preserves fresh-install schema');

    foreach ($names as $i => $name) {
        $admin->exec("REVOKE ALL PRIVILEGES ON `$name`.* FROM '{$users[$i]}'@'127.0.0.1'");
        $admin->exec("GRANT SELECT ON `$name`.* TO '{$users[$i]}'@'127.0.0.1'");
        if ($i === 0) {
            foreach (array_diff(array_keys($schema), ['migration']) as $table) {
                $admin->exec("GRANT INSERT, UPDATE, DELETE ON `$name`.`$table` TO '{$users[$i]}'@'127.0.0.1'");
            }
        }
    }
    require dirname(__DIR__) . '/vendor/autoload.php';
    require $root . '/vendor/autoload.php';
    defined('YII_DEBUG') or define('YII_DEBUG', false);
    defined('YII_ENV') or define('YII_ENV', 'test');
    require $root . '/vendor/yiisoft/yii2/Yii.php';
    require $root . '/common/config/bootstrap.php';
    $yii2 = new yii\db\Connection(['dsn' => "mysql:host=127.0.0.1;port=13362;dbname={$names[0]};charset=utf8mb4", 'username' => $users[0], 'password' => $password]);
    $app = new yii\console\Application([
        'id' => 'stage06-data', 'basePath' => $root, 'runtimePath' => $runtime,
        'components' => [
            'db' => $yii2, 'cache' => ['class' => yii\caching\ArrayCache::class],
            'user' => ['class' => yii\web\User::class, 'identityClass' => common\models\User::class, 'enableSession' => false],
        ],
    ]);
    $app->errorHandler->unregister();
    foreach ($environment as $key => $value) {
        putenv($key . '=' . $value);
    }
    $yii3 = Kaman\Yii3\Infrastructure\Database::connection();
    stage06Check($yii3->createCommand('SELECT @@session.time_zone')->queryScalar() === '+00:00', 'shared infrastructure initializes UTC session');
    stage06Check($yii3->createCommand('SELECT @@character_set_connection')->queryScalar() === 'utf8mb4', 'shared infrastructure initializes utf8mb4');
    stage06Check(str_contains($yii3->createCommand('SELECT @@session.sql_mode')->queryScalar(), 'STRICT_TRANS_TABLES'), 'shared infrastructure rejects lossy SQL coercions');
    $connections = [$yii2, $yii3];
    foreach ($connections as $connection) {
        $connection->createCommand("SET time_zone = '+00:00'")->execute();
    }
    foreach ([$yii2, $yii3] as $client) {
        try {
            $client->createCommand('SELECT * FROM mysql.user LIMIT 1')->queryAll();
            throw new LogicException('Restricted fixture user can read administrator tables.');
        } catch (yii\db\Exception|Yiisoft\Db\Exception\Exception) {
            stage06Check(true, 'restricted user cannot read mysql.user');
        }
    }
    $tables = array_values(array_diff(array_keys($schema), ['migration']));
    stage06Check(count($tables) === 29, 'all 29 application tables present');
    // Capture only the schema produced above by the real Yii2 migrations, before generated writes.
    $contract = [];
    foreach ($tables as $table) {
        foreach ($yii3->getTableSchema($table, true)->getColumns() as $column => $metadata) {
            $contract[$table][$column] = Kaman\Yii3\Infrastructure\DataCompatibility::columnSignature($metadata);
        }
    }
    $artifact = dirname(__DIR__) . '/config/data-contract.php';
    if (getenv('STAGE06_EXPORT_DATA_CONTRACT') === '1') {
        file_put_contents($artifact, "<?php\n\ndeclare(strict_types=1);\n\n// Generated exclusively from fresh Yii2 migrations by tests/data.php (legacy29).\nreturn " . var_export($contract, true) . ";\n");
    }
    stage06Check($contract === require $artifact, 'approved legacy29 column contract matches fresh migrations');
    (new Kaman\Yii3\Infrastructure\DataCompatibility($yii3))->assertSchema();
    $columns = $foreignKeys = [];
    foreach ($tables as $table) {
        $columns[$table] = $admin->query("SHOW FULL COLUMNS FROM `{$names[0]}`.`$table`")->fetchAll(PDO::FETCH_ASSOC);
        $foreignKeys[$table] = $yii2->schema->getTableSchema($table)->foreignKeys;
    }
    // Topological order keeps real FK checking enabled for every generated insert.
    $order = [];
    while (count($order) < count($tables)) {
        $before = count($order);
        foreach ($tables as $table) {
            if (in_array($table, $order, true)) {
                continue;
            }
            $dependencies = array_column($foreignKeys[$table], 0);
            if (array_diff($dependencies, array_merge($order, [$table])) === []) {
                $order[] = $table;
            }
        }
        stage06Check(count($order) > $before, 'schema FK dependency order is resolvable');
    }
    $models = [
        'user' => common\models\User::class, 'login_attempt' => common\models\Log::class,
        'admin_audit' => frontend\models\AdminAudit::class, 'blog_post' => frontend\models\Blog::class,
        'blog_category' => frontend\models\Category::class, 'blog_tag' => frontend\models\BlogTag::class,
        'carousel' => frontend\models\Carousel::class, 'contact_submission' => frontend\models\Contact::class,
        'content_translation' => frontend\models\ContentTranslation::class, 'dashboard_preference' => frontend\models\DashboardPreference::class,
        'faq' => frontend\models\Faqs::class, 'home_section' => frontend\models\HomeSection::class,
        'media' => frontend\models\Media::class, 'menu_item' => frontend\models\MenuItem::class,
        'opportunity_submission' => frontend\models\Opportunity::class, 'order_submission' => frontend\models\Order::class,
        'page' => frontend\models\Page::class, 'portfolio_item' => frontend\models\Sample::class,
        'site_setting' => frontend\models\Setting::class, 'system_setting' => frontend\models\SystemSetting::class,
    ];
    $generated = [];
    $makeRow = static function (string $table, int $variant, bool $nulls) use ($columns, $foreignKeys, &$generated): array {
        $row = [];
        foreach ($columns[$table] as $column) {
            $field = $column['Field'];
            $type = strtolower($column['Type']);
            if ($nulls && $column['Null'] === 'YES') {
                $value = null;
            } elseif (preg_match('/^(tinyint|smallint|mediumint|int|bigint)/', $type)) {
                $value = str_contains($type, 'bigint') ? (string) (9007199254740993 + $variant) : ($field === 'id' || $field === 'entity_id' ? 4000000000 + $variant : $variant);
                if (in_array($field, ['created_at', 'updated_at', 'publish_at', 'unpublish_at', 'read_at'], true)) {
                    $value = 1797200000 + $variant;
                }
            } elseif (preg_match('/^(timestamp|datetime)/', $type)) {
                $value = '2026-12-14 08:09:10';
            } elseif (str_starts_with($type, 'date')) {
                $value = '2026-12-' . (10 + $variant);
            } elseif (str_contains($type, 'blob') || str_contains($type, 'binary')) {
                $value = "stage06\0\xffbinary" . $variant;
            } else {
                $value = 's06_' . $variant . '_' . $field . '_فارسی🙂';
                if (preg_match('/^(?:var)?char\((\d+)\)/', $type, $match)) {
                    $value = mb_substr($value, 0, (int) $match[1], 'UTF-8');
                }
                $value = match ($field) {
                    'status' => 'published', 'method' => 'POST', 'language' => 'en',
                    'country_code' => $variant % 2 ? 'US' : 'IR',
                    'entity_type' => 'Page', 'attribute' => 'title',
                    default => $value,
                };
            }
            $row[$field] = $value;
        }
        foreach ($foreignKeys[$table] as $fk) {
            $parent = $fk[0];
            unset($fk[0]);
            foreach ($fk as $local => $remote) {
                if (!$nulls || $row[$local] !== null) {
                    $row[$local] = ($parent === $table ? $row[$remote] : ($generated[$parent][$remote] ?? null))
                        ?? throw new RuntimeException('Missing generated FK parent ' . $parent);
                }
            }
        }
        return $row;
    };
    $exercise = static function (object $writer, object $reader, int $variant, bool $nulls, bool $modelReads = true) use ($order, $makeRow, &$generated, $yii2, $models, $columns, $foreignKeys): void {
        $generated = [];
        foreach ($order as $table) {
            $row = $makeRow($table, $variant, $nulls);
            $writer->createCommand()->insert($table, $row)->execute();
            $generated[$table] = $row;
            stage06Check(stage06Rows($writer, $table) === stage06Rows($reader, $table), "$table native two-way full-column read variant=$variant");
            $expectedRow = array_map(static fn(mixed $value): ?string => $value === null ? null : (string) $value, $row);
            ksort($expectedRow);
            if (!in_array($expectedRow, stage06Rows($reader, $table), true)) {
                echo "$table expected=" . var_export($expectedRow, true) . "\nactual=" . var_export(stage06Rows($reader, $table), true) . "\n";
            }
            stage06Check(in_array($expectedRow, stage06Rows($reader, $table), true), "$table every native column matches expected null/type/value");
            $condition = [];
            foreach ($yii2->schema->getTableSchema($table)->primaryKey as $key) {
                $condition[$key] = $row[$key];
            }
            if ($modelReads && isset($models[$table])) {
                $model = $models[$table]::findOne($condition);
                stage06Check($model !== null, "$table actual Yii2 model read");
                foreach ($row as $key => $value) {
                    $actual = $model->getAttribute($key);
                    if (is_resource($actual)) {
                        $actual = stream_get_contents($actual);
                    }
                    stage06Check($value === null ? $actual === null : (string) $actual === (string) $value, "$table.$key model type/value fidelity");
                }
            }
            $nonPrimary = array_diff_key($row, $condition);
            if ($nonPrimary !== []) {
                $foreignColumns = [];
                foreach ($foreignKeys[$table] as $fk) {
                    unset($fk[0]);
                    $foreignColumns = array_merge($foreignColumns, array_keys($fk));
                }
                foreach ($columns[$table] as $column) {
                    $field = $column['Field'];
                    if (array_key_exists($field, $nonPrimary) && !in_array($field, $foreignColumns, true)
                        && str_contains(strtolower($column['Type']), 'text')) {
                        $nonPrimary[$field] = 'updated فارسی🙂';
                        $expectedRow[$field] = $nonPrimary[$field];
                        break;
                    }
                }
                $writer->createCommand()->update($table, $nonPrimary, $condition)->execute();
                stage06Check(stage06Rows($writer, $table) === stage06Rows($reader, $table), "$table native full-column update");
                stage06Check(in_array($expectedRow, stage06Rows($reader, $table), true), "$table update expected values preserved");
            }
        }
    };
    $exercise($yii2, $yii3, 1, false);
    echo "Yii2 writes / Yii3 reads: all 29 tables, full populated columns.\n";
    // SHOW CREATE retains every index and FK; LIKE would silently discard FKs.
    $admin->exec("USE `{$names[1]}`");
    $admin->exec('SET FOREIGN_KEY_CHECKS=0');
    try {
        foreach ($schema as $table => $_) {
            $ddl = $admin->query("SHOW CREATE TABLE `{$names[0]}`.`$table`")->fetch(PDO::FETCH_NUM)[1];
            $ddl = str_replace('`' . $names[0] . '`.', '`' . $names[1] . '`.', $ddl);
            $ddl = preg_replace('/^CREATE TABLE `[^`]+`/', "CREATE TABLE `{$names[1]}`.`$table`", $ddl);
            $admin->exec($ddl);
            $admin->exec("INSERT INTO `{$names[1]}`.`$table` SELECT * FROM `{$names[0]}`.`$table`");
        }
    } finally {
        $admin->exec('SET FOREIGN_KEY_CHECKS=1');
    }
    foreach ($tables as $table) {
        $admin->exec("GRANT INSERT, UPDATE, DELETE ON `{$names[1]}`.`$table` TO '{$users[1]}'@'127.0.0.1'");
    }
    $cloneSchema = stage06Schema($admin, $names[1]);
    foreach (stage06Schema($admin, $names[0]) as $table => $ddl) {
        if ($ddl !== $cloneSchema[$table]) {
            echo "Schema difference $table:\nSOURCE: $ddl\nCLONE: {$cloneSchema[$table]}\n";
        }
    }
    stage06Check(stage06Schema($admin, $names[0]) === $cloneSchema, 'clone preserves complete schema, FK and indexes');
    $yii2->close();
    $yii3->close();
    $yii2->dsn = "mysql:host=127.0.0.1;port=13362;dbname={$names[1]};charset=utf8mb4";
    $yii2->username = $users[1];
    $yii3 = new Yiisoft\Db\Mysql\Connection(new Yiisoft\Db\Mysql\Driver($yii2->dsn, $users[1], $password));
    $connections[] = $yii3;
    $source = new Yiisoft\Db\Mysql\Connection(new Yiisoft\Db\Mysql\Driver("mysql:host=127.0.0.1;port=13362;dbname={$names[0]};charset=utf8mb4", $users[0], $password));
    $connections[] = $source;
    foreach ([$yii2, $yii3, $source] as $connection) {
        $connection->createCommand("SET time_zone = '+00:00'")->execute();
    }
    stage06Check(stage06Snapshot($source, array_keys($schema)) === stage06Snapshot($yii3, array_keys($schema)), 'clone preserves all application data and history');
    $exercise($yii3, $yii2, 2, true);
    $exercise($yii3, $yii2, 5, false);
    echo "Yii3 writes / Yii2 reads: all 29 tables, null and populated columns, binary, large integers and actual models.\n";
    // Both clients must reject real SQL errors and roll back every table, not just one row.
    foreach ([$yii2, $yii3] as $index => $db) {
        $before = stage06Snapshot($db, $tables);
        $transaction = $db->beginTransaction();
        try {
            $exercise($db, $db, 3 + $index, false, $index === 0);
            $db->createCommand('INSERT INTO `stage06_deliberately_missing_table` VALUES (1)')->execute();
            throw new LogicException('Injected database error was not raised.');
        } catch (yii\db\Exception|Yiisoft\Db\Exception\Exception $error) {
            $transaction->rollBack();
            stage06Check(str_contains($error->getMessage(), 'stage06_deliberately_missing_table'), 'real injected database exception');
        } finally {
            if ($index === 0 ? $transaction->getIsActive() : $transaction->isActive()) {
                $transaction->rollBack();
            }
        }
        stage06Check($before === stage06Snapshot($db, $tables), 'transaction rollback restores all 29 tables client=' . $index);
    }
    foreach ([$yii2, $yii3] as $db) {
        try {
            $db->createCommand("UPDATE migration SET apply_time = apply_time WHERE version = 'm000000_000000_base'")->execute();
            throw new LogicException('Application credentials can mutate migration history.');
        } catch (yii\db\Exception|Yiisoft\Db\Exception\Exception) {
            stage06Check(true, 'application credentials cannot mutate Yii2-owned history');
        }
        try {
            $db->createCommand('CREATE TABLE stage06_forbidden_ddl (id INT)')->execute();
            throw new LogicException('Application credentials can execute migrations.');
        } catch (yii\db\Exception|Yiisoft\Db\Exception\Exception) {
            stage06Check(true, 'application credentials cannot execute migration DDL');
        }
    }
    // Every declared relationship is checked in the copy, including rows cloned with FK checks disabled.
    foreach ($foreignKeys as $table => $keys) {
        foreach ($keys as $fk) {
            $parent = $fk[0];
            unset($fk[0]);
            $join = $notNull = [];
            foreach ($fk as $local => $remote) {
                $join[] = "c.`$local` = p.`$remote`";
                $notNull[] = "c.`$local` IS NOT NULL";
            }
            $remote = reset($fk);
            $sql = "SELECT COUNT(*) FROM `$table` c LEFT JOIN `$parent` p ON " . implode(' AND ', $join) . ' WHERE ' . implode(' AND ', $notNull) . " AND p.`$remote` IS NULL";
            stage06Check((int) $yii3->createCommand($sql)->queryScalar() === 0, "$table FK has no orphan to $parent");
        }
    }
    // Actual domain-level Yii3 read on populated migrated schema (no Yii2 runtime in the application).
    $pageRepository = new Kaman\Yii3\Content\PageRepository($yii3);
    $page = $yii2->createCommand('SELECT * FROM page ORDER BY id LIMIT 1')->queryOne();
    stage06Check($pageRepository->findForEdit((int) $page['id'])['title'] === $page['title'], 'actual Yii3 PageRepository model read');
    foreach ($names as $name) {
        stage06Check($schema === stage06Schema($admin, $name), 'contracts leave schema unchanged ' . substr($name, -1));
        stage06Check($history === $admin->query("SELECT * FROM `$name`.`migration` ORDER BY version")->fetchAll(PDO::FETCH_ASSOC), 'contracts leave migration history unchanged');
    }
    foreach ($models as $table => $model) {
        stage06Check($model::tableName() === '{{%' . $table . '}}', "$table actual model table mapping");
    }
    $sourceBefore = stage06Snapshot($source, array_keys($schema));
    stage06Process([__DIR__ . '/settings.php'], $environment);
    stage06Check($sourceBefore === stage06Snapshot($source, array_keys($schema)), 'settings test preserves all source fixture rows');
    echo "PASS: $checks data harness checks; historical migrations=" . count($migrationFiles) . "; application tables=29.\n";
} finally {
    foreach ($connections as $connection) {
        $connection->close();
    }
    $cleanupErrors = [];
    foreach (array_reverse($ownedDatabases) as $name) {
        try {
            $admin->exec("DROP DATABASE `$name`");
        } catch (Throwable $error) {
            $cleanupErrors[] = $error->getMessage();
        }
    }
    foreach (array_reverse($ownedUsers) as $user) {
        try {
            $admin->exec("DROP USER '$user'@'127.0.0.1'");
        } catch (Throwable $error) {
            $cleanupErrors[] = $error->getMessage();
        }
    }
    stage06Remove($runtime);
    if ($cleanupErrors !== []) {
        throw new RuntimeException('Owned resource cleanup failed: ' . implode('; ', $cleanupErrors));
    }
    foreach ($ownedDatabases as $name) {
        $statement = $admin->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $statement->execute([$name]);
        stage06Check((int) $statement->fetchColumn() === 0, 'owned database removed');
    }
    foreach ($ownedUsers as $user) {
        $statement = $admin->prepare('SELECT COUNT(*) FROM mysql.user WHERE User = ? AND Host = ?');
        $statement->execute([$user, '127.0.0.1']);
        stage06Check((int) $statement->fetchColumn() === 0, 'owned restricted user removed');
    }
    stage06Check(!file_exists($runtime), 'owned runtime removed');
    echo "Cleanup verified: only this run's generated databases, users and runtime removed; $checks total harness checks including cleanup.\n";
}
