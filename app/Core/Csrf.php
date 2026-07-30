<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Proteção CSRF baseada em token de sessão.
 */
final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        if (!Session::has(self::KEY)) {
            Session::set(self::KEY, bin2hex(random_bytes(32)));
        }
        return (string) Session::get(self::KEY);
    }

    /**
     * Campo oculto pronto para formulários HTML.
     */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function metaTag(): string
    {
        return '<meta name="csrf-token" content="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verify(?string $token): bool
    {
        if ($token === null || !Session::has(self::KEY)) {
            return false;
        }
        return hash_equals((string) Session::get(self::KEY), $token);
    }

    /**
     * Extrai o token de POST ou do cabeçalho X-CSRF-Token e valida.
     */
    public static function check(): bool
    {
        $token = $_POST['_csrf']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? null;
        return self::verify(is_string($token) ? $token : null);
    }
}
