<?php
declare(strict_types=1);

/**
 * Database configuration.
 *
 * driver:
 *   - 'auto'   : Try MySQL (XAMPP default) first, fall back to SQLite automatically.
 *   - 'mysql'  : Force MySQL / MariaDB connection.
 *   - 'sqlite' : Force local SQLite file (database/thai_lottery.sqlite).
 */
return [
    'driver' => getenv('LOTTERY_DB_DRIVER') ?: 'auto',
    'mysql' => [
        'host' => getenv('LOTTERY_DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('LOTTERY_DB_PORT') ?: 3306),
        'database' => getenv('LOTTERY_DB_NAME') ?: 'thai_lottery',
        'username' => getenv('LOTTERY_DB_USER') ?: 'root',
        'password' => getenv('LOTTERY_DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'sqlite' => [
        'path' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'thai_lottery.sqlite',
    ],
];
