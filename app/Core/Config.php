<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Carregador e acesso central às configurações do projeto.
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $cache = [];

    private static string $configPath = '';

    public static function boot(string $configPath): void
    {
        self::$configPath = rtrim($configPath, '/\\');
    }

    /**
     * Recupera um valor usando notação de ponto: Config::get('app.name').
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        [$file, $path] = array_pad(explode('.', $key, 2), 2, null);

        if (!isset(self::$cache[$file])) {
            $full = self::$configPath . DIRECTORY_SEPARATOR . $file . '.php';
            self::$cache[$file] = is_file($full) ? require $full : [];
        }

        $value = self::$cache[$file];

        if ($path === null) {
            return $value;
        }

        foreach (explode('.', $path) as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }

        return $value;
    }
}
