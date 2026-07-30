<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class CashSession extends Model
{
    protected string $table = 'cash_sessions';

    /**
     * Retorna a sessão de caixa aberta do usuário, se houver.
     *
     * @return array<string, mixed>|null
     */
    public function openForUser(int $userId): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM cash_sessions WHERE user_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1",
            [$userId]
        );
    }

    /**
     * Soma das movimentações de caixa por direção.
     */
    public function computeExpected(int $sessionId): float
    {
        $row = $this->db->fetch(
            "SELECT
                COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE 0 END), 0) AS total_in,
                COALESCE(SUM(CASE WHEN direction = 'out' THEN amount ELSE 0 END), 0) AS total_out
             FROM cash_movements WHERE cash_session_id = ?",
            [$sessionId]
        );
        return (float) ($row['total_in'] ?? 0) - (float) ($row['total_out'] ?? 0);
    }

    /** @return array<int, array<string, mixed>> */
    public function movements(int $sessionId): array
    {
        return $this->db->fetchAll(
            "SELECT cm.*, u.name AS user_name FROM cash_movements cm
             LEFT JOIN users u ON u.id = cm.user_id
             WHERE cm.cash_session_id = ? ORDER BY cm.id ASC",
            [$sessionId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function history(int $limit = 50): array
    {
        return $this->db->fetchAll(
            "SELECT cs.*, u.name AS user_name FROM cash_sessions cs
             LEFT JOIN users u ON u.id = cs.user_id
             ORDER BY cs.id DESC LIMIT ?",
            [$limit]
        );
    }
}
