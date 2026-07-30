<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class LoginAttempt
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    public function record(?string $email, string $ip, bool $success): void
    {
        $this->db->execute(
            "INSERT INTO login_attempts (email, ip, success) VALUES (?, ?, ?)",
            [$email, $ip, $success ? 1 : 0]
        );
    }

    /**
     * Conta tentativas falhas recentes por IP dentro da janela de minutos.
     */
    public function recentFailures(string $ip, int $minutes): int
    {
        return (int) $this->db->scalar(
            "SELECT COUNT(*) FROM login_attempts
             WHERE ip = ? AND success = 0 AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)",
            [$ip, $minutes]
        );
    }
}
