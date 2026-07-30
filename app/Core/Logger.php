<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Logger simples baseado em arquivo (storage/logs).
 */
final class Logger
{
    private static string $dir = '';

    public static function boot(string $dir): void
    {
        self::$dir = rtrim($dir, '/\\');
    }

    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    public static function warning(string $message): void
    {
        self::write('WARNING', $message);
    }

    public static function info(string $message): void
    {
        self::write('INFO', $message);
    }

    private static function write(string $level, string $message): void
    {
        if (self::$dir === '' || !is_dir(self::$dir)) {
            return;
        }
        $line = sprintf(
            "[%s] %s: %s%s",
            date('Y-m-d H:i:s'),
            $level,
            str_replace(["\r", "\n"], ' ', $message),
            PHP_EOL
        );
        @file_put_contents(
            self::$dir . DIRECTORY_SEPARATOR . 'app-' . date('Y-m-d') . '.log',
            $line,
            FILE_APPEND | LOCK_EX
        );
    }
}
