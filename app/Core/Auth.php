<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Autenticação, controle de sessão do usuário e permissões por perfil.
 */
final class Auth
{
    private const KEY = '_auth_user';

    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        // Regenera o ID para prevenir fixação de sessão.
        Session::regenerate();
        Session::set(self::KEY, [
            'id'    => (int) $user['id'],
            'name'  => (string) $user['name'],
            'email' => (string) $user['email'],
            'role'  => (string) $user['role'],
        ]);
        self::$cache = null;
    }

    public static function logout(): void
    {
        Session::forget(self::KEY);
        Session::destroy();
        self::$cache = null;
    }

    public static function check(): bool
    {
        return Session::has(self::KEY);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        return self::$cache = Session::get(self::KEY);
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user['role'] ?? null;
    }

    public static function is(string $role): bool
    {
        return self::role() === $role;
    }

    /**
     * Verifica se o perfil atual está entre os informados.
     */
    public static function hasRole(string ...$roles): bool
    {
        return in_array((string) self::role(), $roles, true);
    }

    /**
     * Matriz de permissões por perfil. Validada sempre no backend.
     */
    public static function can(string $ability): bool
    {
        $role = self::role();
        if ($role === null) {
            return false;
        }
        if ($role === 'admin') {
            return true; // acesso completo
        }

        $map = [
            'manager' => [
                'dashboard.view', 'products.view', 'products.manage',
                'categories.manage', 'suppliers.manage', 'customers.view',
                'customers.manage', 'stock.view', 'stock.manage',
                'reports.view', 'cash.view', 'cash.manage', 'pdv.use',
                'sales.view', 'sales.cancel', 'discount.authorize',
            ],
            'cashier' => [
                'dashboard.view', 'pdv.use', 'cash.view', 'cash.manage',
                'products.view', 'customers.view', 'customers.manage',
                'sales.view',
            ],
        ];

        return in_array($ability, $map[$role] ?? [], true);
    }
}
