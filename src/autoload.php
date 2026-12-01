<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Bangkok');

spl_autoload_register(static function (string $class): void {
    $prefix = 'ThaiLottery\\';
    $baseDir = __DIR__ . DIRECTORY_SEPARATOR;

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});
