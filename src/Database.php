<?php
declare(strict_types=1);

namespace ThaiLottery;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $pdo = null;
    private static string $activeDriver = '';

    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
        $driver = $config['driver'] ?? 'auto';
        $cfg = $config['mysql'];

        if ($driver === 'mysql' || $driver === 'auto') {
            $canTryMySql = ($driver === 'mysql') || self::isPortOpen(
                (string) $cfg['host'],
                (int) $cfg['port'],
                0.15
            );

            if ($canTryMySql) {
                try {
                    $pdo = self::connectMySql($cfg);
                    self::ensureSchema($pdo, 'mysql');
                    // Verify core tables are readable and not blocked by a stale lock
                    $pdo->query('SELECT 1 FROM draws LIMIT 1');
                    $pdo->query('SELECT 1 FROM draw_numbers LIMIT 1');
                    self::$pdo = $pdo;
                    self::$activeDriver = 'mysql';
                    return self::$pdo;
                } catch (PDOException $e) {
                    if ($driver === 'mysql') {
                        throw new RuntimeException('ไม่สามารถเชื่อมต่อ MySQL ได้: ' . $e->getMessage(), 0, $e);
                    }
                    // Fallback to SQLite when driver is 'auto'
                }
            }
        }

        self::$pdo = self::connectSqlite($config['sqlite']);
        self::$activeDriver = 'sqlite';
        self::ensureSchema(self::$pdo, 'sqlite');

        return self::$pdo;
    }

    public static function getActiveDriver(): string
    {
        if (self::$pdo === null) {
            self::getConnection();
        }
        return self::$activeDriver;
    }

    private static function isPortOpen(string $host, int $port, float $timeoutSec = 0.15): bool
    {
        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($host, $port, $errno, $errstr, $timeoutSec);
        if (is_resource($fp)) {
            fclose($fp);
            return true;
        }
        return false;
    }

    private static function connectMySql(array $cfg): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 2,
        ];

        $dsnBase = sprintf(
            'mysql:host=%s;port=%d;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['charset']
        );
        $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $cfg['database']);
        $dsn = sprintf('%s;dbname=%s', $dsnBase, $dbName);

        try {
            // Fast path: connect directly to the target database without running DDL
            $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], $options);
            $pdo->exec('SET SESSION lock_wait_timeout = 2');
            return $pdo;
        } catch (PDOException $e) {
            // Error 1049 = Unknown database -> create it once, then connect
            if (str_contains($e->getMessage(), '1049') || str_contains($e->getMessage(), 'Unknown database')) {
                $rootPdo = new PDO($dsnBase, $cfg['username'], $cfg['password'], $options);
                $rootPdo->exec('SET SESSION lock_wait_timeout = 2');
                $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], $options);
                $pdo->exec('SET SESSION lock_wait_timeout = 2');
                return $pdo;
            }
            throw $e;
        }
    }

    private static function connectSqlite(array $cfg): PDO
    {
        $path = $cfg['path'];
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');

        return $pdo;
    }

    private static function ensureSchema(PDO $pdo, string $driver): void
    {
        $schemaFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR
            . ($driver === 'mysql' ? 'schema.mysql.sql' : 'schema.sqlite.sql');

        if (!is_file($schemaFile)) {
            return;
        }

        // Fast check if both core tables already exist
        if ($driver === 'sqlite') {
            $cnt = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name IN ('draws','draw_numbers')")->fetchColumn();
        } else {
            $cnt = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('draws','draw_numbers')")->fetchColumn();
        }

        if ($cnt >= 2) {
            return;
        }

        $sql = (string) file_get_contents($schemaFile);
        // Strip single-line SQL comments first so they never get glued onto the next statement
        $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
        // Strip CREATE DATABASE / USE statements when executing over an active DB connection
        $sql = (string) preg_replace('/^\s*(CREATE\s+DATABASE|USE)\b.*?;/ims', '', $sql);

        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($statements as $stmt) {
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }
    }
}
