<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Sale extends Model
{
    protected string $table = 'sales';

    /**
     * @return array<string, mixed>|null
     */
    public function findFull(int $id): ?array
    {
        $sale = $this->db->fetch(
            "SELECT s.*, u.name AS user_name, c.name AS customer_name,
                    c.document AS customer_document
             FROM sales s
             LEFT JOIN users u ON u.id = s.user_id
             LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.id = ?",
            [$id]
        );
        if ($sale === null) {
            return null;
        }
        $sale['items'] = $this->db->fetchAll(
            "SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id",
            [$id]
        );
        $sale['payments'] = $this->db->fetchAll(
            "SELECT sp.*, pm.name AS method_name FROM sale_payments sp
             JOIN payment_methods pm ON pm.id = sp.payment_method_id
             WHERE sp.sale_id = ? ORDER BY sp.id",
            [$id]
        );
        return $sale;
    }

    /** @return array<int, array<string, mixed>> */
    public function recent(int $limit = 10): array
    {
        return $this->db->fetchAll(
            "SELECT s.id, s.total, s.status, s.created_at, u.name AS user_name, c.name AS customer_name
             FROM sales s
             LEFT JOIN users u ON u.id = s.user_id
             LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.status = 'completed'
             ORDER BY s.id DESC LIMIT ?",
            [$limit]
        );
    }

    /**
     * Vendas suspensas do operador (para recuperação).
     * @return array<int, array<string, mixed>>
     */
    public function suspended(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT id, total, note, created_at FROM sales
             WHERE status = 'suspended' AND user_id = ? ORDER BY id DESC",
            [$userId]
        );
    }
}
