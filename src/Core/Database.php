<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Singleton PDO database connection factory with native prepared statements.
 */
final class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];

    private function __construct()
    {
    }

    public static function configure(array $dbConfig): void
    {
        self::$config = $dbConfig;
    }

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        if (empty(self::$config)) {
            throw new RuntimeException('Database configuration has not been initialized.');
        }

        $host = (string) (self::$config['host'] ?? '127.0.0.1');
        $port = (int) (self::$config['port'] ?? 3306);
        $name = (string) (self::$config['name'] ?? '');
        $user = (string) (self::$config['user'] ?? '');
        $pass = (string) (self::$config['pass'] ?? '');
        $charset = (string) (self::$config['charset'] ?? 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

        try {
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('[FlowState DB Error] ' . $e->getMessage());
            throw new RuntimeException(
                'Unable to connect to the MySQL database. Please verify your database server and config/config.local.php settings.'
            );
        }

        return self::$instance;
    }
}
