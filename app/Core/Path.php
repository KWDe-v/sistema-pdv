<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Resolução de caminhos absolutos dentro do projeto.
 */
final class Path
{
    private static string $root = '';

    public static function boot(string $root): void
    {
        self::$root = rtrim($root, '/\\');
    }

    public static function root(string $sub = ''): string
    {
        return self::join(self::$root, $sub);
    }

    public static function app(string $sub = ''): string
    {
        return self::join(self::$root . DIRECTORY_SEPARATOR . 'app', $sub);
    }

    public static function views(string $sub = ''): string
    {
        return self::join(self::$root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Views', $sub);
    }

    public static function storage(string $sub = ''): string
    {
        return self::join(self::$root . DIRECTORY_SEPARATOR . 'storage', $sub);
    }

    public static function uploads(string $sub = ''): string
    {
        return self::join(self::$root . DIRECTORY_SEPARATOR . 'uploads', $sub);
    }

    public static function database(string $sub = ''): string
    {
        return self::join(self::$root . DIRECTORY_SEPARATOR . 'database', $sub);
    }

    public static function config(string $sub = ''): string
    {
        return self::join(self::$root . DIRECTORY_SEPARATOR . 'config', $sub);
    }

    private static function join(string $base, string $sub): string
    {
        $sub = trim($sub, '/\\');
        return $sub === '' ? $base : $base . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $sub);
    }
}
