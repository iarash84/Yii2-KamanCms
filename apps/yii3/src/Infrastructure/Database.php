<?php

declare(strict_types=1);

namespace Kaman\Yii3\Infrastructure;

use PDO;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;

final class Database
{
    public static function driver(): Driver
    {
        $env = Environment::database();
        date_default_timezone_set('UTC');
        return new Driver(
            "mysql:host={$env['HOST']};port={$env['PORT']};dbname={$env['NAME']};charset=utf8mb4",
            $env['USER'],
            $env['PASSWORD'],
            // Installed schema queries reuse named parameters and require PDO's default emulated prepares.
            attributes: [PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00', SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"],
        );
    }

    public static function connection(): Connection
    {
        return new Connection(self::driver());
    }
}
