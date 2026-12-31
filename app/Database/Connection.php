<?php

declare(strict_types=1);

namespace App\Database;

use Config\DatabaseConfig;
use App\Services\AdminNotificationService;
use PDO;
use Throwable;

final class Connection
{
    private static ?PDO $connection = null;

    public static function get(): ?PDO
    {
        if (self::$connection === null) {
            try {
                self::$connection = DatabaseConfig::connect();
            } catch (Throwable $error) {
                AdminNotificationService::queueDatabaseFailure();
                throw $error;
            }
            if (self::$connection instanceof PDO) AdminNotificationService::flushDatabaseFailure(self::$connection);
        }
        return self::$connection;
    }
}
