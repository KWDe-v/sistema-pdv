<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    protected string $table = 'users';
    protected bool $softDelete = true;
    protected array $fillable = [
        'name', 'email', 'password', 'role', 'active', 'avatar',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1",
            [$email]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allActive(): array
    {
        return $this->db->fetchAll(
            "SELECT id, name, email, role, active, last_login_at FROM users
             WHERE deleted_at IS NULL ORDER BY name"
        );
    }

    public function registerLoginSuccess(int $id, string $ip, string $ua): void
    {
        $this->db->execute(
            "UPDATE users SET last_login_at = NOW(), last_login_ip = ?, last_login_ua = ?,
             login_attempts = 0, locked_until = NULL WHERE id = ?",
            [$ip, $ua, $id]
        );
    }

    public function incrementAttempts(int $id, int $maxAttempts, int $lockMinutes): void
    {
        $this->db->execute(
            "UPDATE users SET login_attempts = login_attempts + 1,
             locked_until = IF(login_attempts + 1 >= ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), locked_until)
             WHERE id = ?",
            [$maxAttempts, $lockMinutes, $id]
        );
    }

    public function isLocked(array $user): bool
    {
        if (empty($user['locked_until'])) {
            return false;
        }
        return strtotime((string) $user['locked_until']) > time();
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->db->execute(
            "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?",
            [$hash, $id]
        );
    }
}
