<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Autoload PSR-4 simples, sem Composer.
 *
 * Mapeia o prefixo de namespace "App\" para a pasta "app/".
 */
final class Autoload
{
    public static function register(): void
    {
        spl_autoload_register(static function (string $class): void {
            $prefix  = 'App\\';
            $baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR; // .../app/

            if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $file = $baseDir
                . str_replace('\\', DIRECTORY_SEPARATOR, $relative)
                . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
