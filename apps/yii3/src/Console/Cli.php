<?php

declare(strict_types=1);

namespace Kaman\Yii3\Console;

use Kaman\Yii3\Infrastructure\Environment;
use Throwable;

/** Small native console runner for migrate, seed, install and analytics commands. */
final class Cli
{
    public const OK = 0;
    public const ERROR = 1;
    public const USAGE = 64;
    public const NOPERM = 77;
    public const CONFIG = 78;

    private bool $interactive;

    /** @param list<string> $argv */
    public function run(array $argv): int
    {
        $command = (string) ($argv[1] ?? 'help');
        $arguments = array_slice($argv, 2);
        $this->interactive = $this->detectInteractive($arguments);
        try {
            Environment::loadEnvFile();
            return match ($command) {
                'migrate', 'migrate/up' => $this->migrateUp(),
                'migrate/history' => $this->migrateHistory(),
                'migrate/new' => $this->migrateNew(),
                'seed' => $this->seed($arguments),
                'analytics/process' => $this->analyticsProcess($arguments),
                'analytics/cleanup' => $this->analyticsCleanup($arguments),
                'install' => $this->install($arguments),
                'install/check' => $this->installCheck(),
                'help', '--help', '-h' => $this->help(),
                default => $this->fail("Unknown command: {$command}\n", self::USAGE),
            };
        } catch (Throwable $exception) {
            fwrite(STDERR, $exception->getMessage() . "\n");
            return self::ERROR;
        }
    }

    /** @param list<string> $arguments */
    private function detectInteractive(array $arguments): bool
    {
        foreach ($arguments as $argument) {
            if ($argument === '--interactive=0') {
                return false;
            }
            if ($argument === '--interactive=1' || $argument === '--interactive') {
                return true;
            }
        }
        return function_exists('stream_isatty') ? @stream_isatty(STDIN) : true;
    }

    private function migrateUp(): int
    {
        $result = (new Migrator(Environment::pdo()))->up();
        if ($result['applied'] === []) {
            fwrite(STDOUT, "No new migrations found. Your system is up-to-date.\n");
            fwrite(STDOUT, "Migrated up successfully.\n");
            return self::OK;
        }
        foreach ($result['applied'] as $version) {
            fwrite(STDOUT, "*** applying {$version}\n");
        }
        $count = count($result['applied']);
        fwrite(STDOUT, ($count === 1 ? '1 migration was applied.' : "{$count} migrations were applied.") . "\n\n");
        fwrite(STDOUT, "Migrated up successfully.\n");
        return self::OK;
    }

    private function migrateHistory(): int
    {
        $history = (new Migrator(Environment::pdo()))->history();
        fwrite(STDOUT, "Yii Migration Tool\n\n");
        fwrite(STDOUT, "Version                     Apply Time\n");
        foreach ($history as $version => $time) {
            fwrite(STDOUT, sprintf("%-27s %s\n", $version, $time === null ? 'null' : gmdate('Y-m-d H:i:s', $time)));
        }
        return self::OK;
    }

    private function migrateNew(): int
    {
        $migrator = new Migrator(Environment::pdo());
        $history = $migrator->history();
        $new = array_values(array_diff(array_keys($migrator->all()), array_keys($history)));
        if ($new === []) {
            fwrite(STDOUT, "No new migrations found. Your system is up-to-date.\n");
            return self::OK;
        }
        foreach ($new as $version) {
            fwrite(STDOUT, "    {$version}\n");
        }
        return self::OK;
    }

    /** @param list<string> $arguments */
    private function seed(array $arguments): int
    {
        $demo = true;
        foreach ($arguments as $argument) {
            if (str_starts_with($argument, '--demo=')) {
                $demo = filter_var(substr($argument, 7), FILTER_VALIDATE_BOOLEAN);
                continue;
            }
            if ($argument !== '' && $argument[0] !== '-') {
                $demo = filter_var($argument, FILTER_VALIDATE_BOOLEAN);
            }
        }
        (new Seeder(Environment::pdo(), Environment::rootPath()))->run($demo);
        fwrite(STDOUT, "Seed data installed successfully.\n");
        return self::OK;
    }

    /** @param list<string> $arguments */
    private function analyticsProcess(array $arguments): int
    {
        $once = false;
        foreach ($arguments as $argument) {
            if ($argument === '--once') {
                $once = true;
            } elseif ($argument !== '' && $argument[0] !== '-') {
                $once = filter_var($argument, FILTER_VALIDATE_BOOLEAN);
            }
        }
        $worker = new AnalyticsWorker(
            AnalyticsQueue::fromEnvironment(Environment::rootPath()),
            new AnalyticsProcessor(Environment::pdo()),
        );
        return $worker->run(
            $once,
            static function (string $message): void {
                fwrite(STDOUT, $message);
            },
            static function (string $message): void {
                fwrite(STDERR, $message);
            },
        );
    }

    /** @param list<string> $arguments */
    private function analyticsCleanup(array $arguments): int
    {
        $retentionDays = 90;
        foreach ($arguments as $argument) {
            if ($argument !== '' && $argument[0] !== '-') {
                $retentionDays = (int) $argument;
                break;
            }
        }
        if ($retentionDays < 1) {
            fwrite(STDERR, "retentionDays must be greater than zero.\n");
            return self::USAGE;
        }
        $deleted = (new AnalyticsProcessor(Environment::pdo()))->cleanup($retentionDays);
        fwrite(STDOUT, "Removed {$deleted} expired analytics markers.\n");
        return self::OK;
    }

    /** @param list<string> $arguments */
    private function install(array $arguments): int
    {
        $force = in_array('--force', $arguments, true);
        $installer = new InstallerService(Environment::rootPath());
        if ($installer->isInstalled()) {
            if (!$force || !$this->interactive || !$this->confirm('Installation is locked. Do you want to run it again?')) {
                fwrite(STDERR, "Installation is locked.\n");
                return self::NOPERM;
            }
        }
        foreach ($installer->requirements() as $label => $passed) {
            fwrite(STDOUT, ($passed ? '[OK] ' : '[ERROR] ') . $label . "\n");
        }
        if (!$installer->isReady()) {
            return self::CONFIG;
        }
        $database = [
            'host' => $this->readValue('DB_HOST', 'Database host', '127.0.0.1'),
            'port' => (int) $this->readValue('DB_PORT', 'Database port', '3306'),
            'name' => $this->readValue('DB_NAME', 'Database name', 'kamancms'),
            'user' => $this->readValue('DB_USER', 'Database user', 'root'),
            'password' => $this->readSecret('DB_PASSWORD', 'Database password'),
        ];
        $admin = [
            'username' => $this->readValue('ADMIN_USERNAME', 'Administrator username', 'admin'),
            'email' => $this->readValue('ADMIN_EMAIL', 'Administrator email', 'admin@example.com'),
            'password' => $this->readSecret('ADMIN_PASSWORD', 'Administrator password'),
        ];
        $site = [
            'name' => $this->readValue('SITE_NAME', 'Site name', 'My website'),
            'address' => $this->readValue('SITE_ADDRESS', 'Site address', ''),
            'url' => $this->readValue('APP_URL', 'Site URL', 'http://127.0.0.1:8138'),
            'language' => $this->readValue('APP_LANGUAGE', 'Site language (fa/en)', 'fa'),
            'admin_language' => $this->readValue('ADMIN_LANGUAGE', 'Admin language (fa/en)', 'fa'),
        ];
        $installer->prepareDirectories();
        fwrite(STDOUT, "Testing database connection...\n");
        $installer->ensureDatabase($database);
        fwrite(STDOUT, $installer->migrate($database) . "\n");
        fwrite(STDOUT, $installer->createAdministrator($database, $admin) . "\n");
        $installer->configureSite($database, $site, $admin);
        $installer->writeEnvironment($database, $site);
        $installer->lock($site);
        fwrite(STDOUT, "Installation completed. Open /fa/login to sign in.\n");
        return self::OK;
    }

    private function installCheck(): int
    {
        $errors = [];
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER'] as $variable) {
            if (getenv($variable) === false || getenv($variable) === '') {
                $errors[] = "Environment variable {$variable} is not configured.";
            }
        }
        $installer = new InstallerService(Environment::rootPath());
        foreach ($installer->requirements() as $label => $passed) {
            if (str_starts_with($label, 'Writable:') && !$passed) {
                $errors[] = "Directory is not writable: {$label}";
            }
        }
        if ($errors === []) {
            try {
                $pdo = Environment::pdo();
                $pdo->query('SELECT 1')->fetchColumn();
            } catch (Throwable $exception) {
                $errors[] = 'Database connection failed: ' . $exception->getMessage();
            }
        }
        if ($errors !== []) {
            foreach ($errors as $error) {
                fwrite(STDERR, "[ERROR] {$error}\n");
            }
            return self::CONFIG;
        }
        fwrite(STDOUT, "Environment, database and writable directories are ready.\n");
        return self::OK;
    }

    private function readValue(string $environment, string $label, string $default): string
    {
        $value = getenv($environment);
        if ($value !== false && $value !== '') {
            return (string) $value;
        }
        return $this->interactive ? $this->prompt($label, $default) : $default;
    }

    private function readSecret(string $environment, string $label): string
    {
        $value = getenv($environment);
        if ($value !== false) {
            return (string) $value;
        }
        return $this->interactive ? $this->prompt($label, '') : '';
    }

    private function prompt(string $label, string $default): string
    {
        fwrite(STDOUT, $label . ($default !== '' ? " [{$default}]" : '') . ': ');
        $line = fgets(STDIN);
        $value = trim($line === false ? '' : $line);
        return $value === '' ? $default : $value;
    }

    private function confirm(string $question): bool
    {
        $answer = strtolower($this->prompt($question . ' (yes/no)', 'no'));
        return in_array($answer, ['y', 'yes'], true);
    }

    private function fail(string $message, int $code): int
    {
        fwrite(STDERR, $message);
        return $code;
    }

    private function help(): int
    {
        fwrite(STDOUT, "KamanCMS Yii3 console\n\n");
        fwrite(STDOUT, "php yii migrate [--interactive=0]\n");
        fwrite(STDOUT, "php yii migrate/history\n");
        fwrite(STDOUT, "php yii seed [0|1]\n");
        fwrite(STDOUT, "php yii analytics/process [1]\n");
        fwrite(STDOUT, "php yii analytics/cleanup [90]\n");
        fwrite(STDOUT, "php yii install [--force]\n");
        fwrite(STDOUT, "php yii install/check\n");
        return self::OK;
    }
}
