<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class StockMovement
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    /**
     * Registra uma movimentação de estoque e atualiza o produto.
     * Deve ser chamado dentro de uma transação quando fizer parte de uma venda.
     *
     * @param float $quantity Positivo para entrada, negativo para saída.
     */
    public function move(
        int $productId,
        string $type,
        float $quantity,
        ?int $userId,
        ?string $reason = null,
        ?string $refType = null,
        ?int $refId = null
    ): void {
        $before = (float) $this->db->scalar(
            "SELECT stock FROM products WHERE id = ? FOR UPDATE",
            [$productId]
        );
        $after = $before + $quantity;

        $this->db->execute(
            "UPDATE products SET stock = ? WHERE id = ?",
            [$after, $productId]
        );

        $this->db->execute(
            "INSERT INTO stock_movements
                (product_id, type, quantity_before, quantity, quantity_after, reason, user_id, reference_type, reference_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$productId, $type, $before, $quantity, $after, $reason, $userId, $refType, $refId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function forProduct(int $productId, int $limit = 100): array
    {
        return $this->db->fetchAll(
            "SELECT sm.*, u.name AS user_name FROM stock_movements sm
             LEFT JOIN users u ON u.id = sm.user_id
             WHERE sm.product_id = ? ORDER BY sm.id DESC LIMIT ?",
            [$productId, $limit]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function recent(int $limit = 200): array
    {
        return $this->db->fetchAll(
            "SELECT sm.*, p.name AS product_name, u.name AS user_name
             FROM stock_movements sm
             LEFT JOIN products p ON p.id = sm.product_id
             LEFT JOIN users u ON u.id = sm.user_id
             ORDER BY sm.id DESC LIMIT ?",
            [$limit]
        );
    }
}
