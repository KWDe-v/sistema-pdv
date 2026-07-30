<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Funções utilitárias de formatação (moeda, data, documentos).
 */
final class Format
{
    public static function money(float|int|string $value): string
    {
        return 'R$ ' . number_format((float) $value, 2, ',', '.');
    }

    public static function number(float|int|string $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, ',', '.');
    }

    public static function date(?string $datetime, string $format = 'd/m/Y H:i'): string
    {
        if ($datetime === null || $datetime === '' || str_starts_with($datetime, '0000')) {
            return '-';
        }
        $ts = strtotime($datetime);
        return $ts ? date($format, $ts) : '-';
    }

    public static function document(?string $value): string
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';
        if (strlen($digits) === 11) {
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits) ?? $digits;
        }
        if (strlen($digits) === 14) {
            return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits) ?? $digits;
        }
        return (string) $value;
    }

    public static function phone(?string $value): string
    {
        $d = preg_replace('/\D/', '', (string) $value) ?? '';
        if (strlen($d) === 11) {
            return preg_replace('/(\d{2})(\d{5})(\d{4})/', '($1) $2-$3', $d) ?? $d;
        }
        if (strlen($d) === 10) {
            return preg_replace('/(\d{2})(\d{4})(\d{4})/', '($1) $2-$3', $d) ?? $d;
        }
        return (string) $value;
    }

    public static function saleNumber(int $id): string
    {
        return str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}
