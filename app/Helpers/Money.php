<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Aritmética monetária segura, evitando problemas de ponto flutuante
 * ao arredondar sempre para 2 casas.
 */
final class Money
{
    public static function round(float $value): float
    {
        return round($value, 2);
    }

    public static function add(float ...$values): float
    {
        return self::round(array_sum($values));
    }

    public static function mul(float $a, float $b): float
    {
        return self::round($a * $b);
    }

    public static function sub(float $a, float $b): float
    {
        return self::round($a - $b);
    }

    /**
     * Compara dois valores monetários com tolerância de 1 centavo.
     */
    public static function equals(float $a, float $b): bool
    {
        return abs(self::round($a) - self::round($b)) < 0.005;
    }
}
