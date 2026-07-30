<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Agrega métricas para o dashboard.
 */
final class DashboardService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    /**
     * @return array<string, mixed>
     */
    public function metrics(): array
    {
        $today = $this->db->fetch(
            "SELECT COUNT(*) AS qty, COALESCE(SUM(total),0) AS total, COALESCE(SUM(profit),0) AS profit
             FROM sales WHERE status = 'completed' AND DATE(created_at) = CURDATE()"
        ) ?? [];

        $yesterday = $this->db->fetch(
            "SELECT COUNT(*) AS qty, COALESCE(SUM(total),0) AS total
             FROM sales WHERE status = 'completed' AND DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)"
        ) ?? [];

        $month = $this->db->fetch(
            "SELECT COUNT(*) AS qty, COALESCE(SUM(total),0) AS total, COALESCE(SUM(profit),0) AS profit
             FROM sales WHERE status = 'completed'
               AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())"
        ) ?? [];

        $qtyToday = (int) ($today['qty'] ?? 0);
        $totalToday = (float) ($today['total'] ?? 0);
        $ticket = $qtyToday > 0 ? $totalToday / $qtyToday : 0.0;

        $totalYesterday = (float) ($yesterday['total'] ?? 0);
        $variation = $totalYesterday > 0
            ? (($totalToday - $totalYesterday) / $totalYesterday) * 100
            : ($totalToday > 0 ? 100.0 : 0.0);

        // Caixa atual (soma de todas as sessões abertas).
        $cashCurrent = (float) $this->db->scalar(
            "SELECT COALESCE(SUM(CASE WHEN direction='in' THEN amount ELSE -amount END),0)
             FROM cash_movements cm
             JOIN cash_sessions cs ON cs.id = cm.cash_session_id
             WHERE cs.status = 'open'"
        );

        $lowStock = (int) $this->db->scalar(
            "SELECT COUNT(*) FROM products
             WHERE deleted_at IS NULL AND active = 1 AND control_stock = 1 AND stock <= stock_min AND stock > 0"
        );
        $outStock = (int) $this->db->scalar(
            "SELECT COUNT(*) FROM products
             WHERE deleted_at IS NULL AND active = 1 AND control_stock = 1 AND stock <= 0"
        );

        return [
            'today_total'   => $totalToday,
            'today_qty'     => $qtyToday,
            'ticket'        => $ticket,
            'today_profit'  => (float) ($today['profit'] ?? 0),
            'cash_current'  => $cashCurrent,
            'low_stock'     => $lowStock,
            'out_stock'     => $outStock,
            'month_total'   => (float) ($month['total'] ?? 0),
            'month_qty'     => (int) ($month['qty'] ?? 0),
            'month_profit'  => (float) ($month['profit'] ?? 0),
            'variation'     => $variation,
        ];
    }

    /**
     * Vendas dos últimos 7 dias (para o gráfico).
     *
     * @return array{labels: array<int,string>, values: array<int,float>}
     */
    public function last7Days(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT DATE(created_at) AS d, COALESCE(SUM(total),0) AS total
             FROM sales
             WHERE status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)"
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['d']] = (float) $row['total'];
        }

        $labels = [];
        $values = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('d/m', strtotime($date));
            $values[] = $map[$date] ?? 0.0;
        }
        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function topProducts(int $limit = 5): array
    {
        return $this->db->fetchAll(
            "SELECT si.description, SUM(si.quantity) AS qty, SUM(si.total) AS total
             FROM sale_items si
             JOIN sales s ON s.id = si.sale_id
             WHERE s.status = 'completed'
               AND s.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             GROUP BY si.description
             ORDER BY qty DESC LIMIT ?",
            [$limit]
        );
    }
}
