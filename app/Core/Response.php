<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Respostas HTTP: JSON, redirecionamento e códigos de status.
 */
final class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(string $message, array $data = [], int $status = 200): never
    {
        self::json(['ok' => true, 'message' => $message] + $data, $status);
    }

    public static function error(string $message, int $status = 400, array $extra = []): never
    {
        self::json(['ok' => false, 'message' => $message] + $extra, $status);
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . Url::to($path));
        exit;
    }

    public static function redirectUrl(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}
