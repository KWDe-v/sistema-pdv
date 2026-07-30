<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Geração de URLs e detecção da URL base, suportando instalação
 * na raiz do domínio ou em subpasta.
 */
final class Url
{
    private static ?string $basePath = null;

    /**
     * Caminho base (subpasta) sem barra final. Ex.: "/pdv" ou "".
     */
    public static function basePath(): string
    {
        if (self::$basePath !== null) {
            return self::$basePath;
        }

        $configured = (string) Config::get('app.base_url', 'auto');
        if ($configured !== 'auto' && $configured !== '') {
            $path = parse_url($configured, PHP_URL_PATH) ?: '';
            return self::$basePath = rtrim($path, '/');
        }

        // Deriva a partir do local do index.php (SCRIPT_NAME).
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = rtrim(str_replace('/index.php', '', $script), '/');
        // Se o instalador estiver rodando, remove /install do caminho.
        $dir = preg_replace('#/install$#', '', $dir) ?? $dir;

        return self::$basePath = $dir;
    }

    /**
     * URL base completa (com esquema e host), sem barra final.
     */
    public static function base(): string
    {
        $configured = (string) Config::get('app.base_url', 'auto');
        if ($configured !== 'auto' && $configured !== '') {
            return rtrim($configured, '/');
        }

        $scheme = (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['SERVER_PORT'] ?? '') === '443') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . self::basePath();
    }

    /**
     * Gera uma URL para uma rota interna.
     */
    public static function to(string $path = ''): string
    {
        $path = '/' . ltrim($path, '/');
        return self::base() . ($path === '/' ? '' : $path);
    }

    /**
     * URL para um asset (css, js, imagem).
     */
    public static function asset(string $path): string
    {
        return self::base() . '/assets/' . ltrim($path, '/');
    }

    /**
     * URL para um arquivo de upload.
     */
    public static function upload(string $path): string
    {
        return self::base() . '/uploads/' . ltrim($path, '/');
    }
}
