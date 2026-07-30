<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Consultas dos relatórios. Todas com prepared statements.
 */
final class ReportService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    /**
     * @return array{title:string, headers:array<int,string>, rows:array<int,array<int,mixed>>}
     */
    public function build(string $type, string $from, string $to): array
    {
        return match ($type) {
            'vendas-periodo'   => $this->salesByPeriod($from, $to),
            'vendas-operador'  => $this->salesByOperator($from, $to),
            'vendas-produto'   => $this->salesByProduct($from, $to),
            'vendas-categoria' => $this->salesByCategory($from, $to),
            'pagamentos'       => $this->paymentsReport($from, $to),
            'descontos'        => $this->discountsReport($from, $to),
            'cancelamentos'    => $this->cancellationsReport($from, $to),
            'caixa'            => $this->cashReport($from, $to),
            'estoque-atual'    => $this->currentStock(),
            'estoque-baixo'    => $this->lowStock(),
            'estoque-sem'      => $this->outOfStock(),
            'movimentacoes'    => $this->stockMovements($from, $to),
            'contas-pagar'     => $this->financial('despesa'),
            'contas-receber'   => $this->financial('receita'),
            default            => ['title' => 'Relatório', 'headers' => [], 'rows' => []],
        };
    }

    private function salesByPeriod(string $from, string $to): array
    {
        $rows = $this->db->fetchAll(
            "SELECT DATE(created_at) AS dia, COUNT(*) AS qtd, SUM(total) AS total,
                    SUM(discount) AS descontos, SUM(profit) AS lucro
             FROM sales WHERE status='completed' AND DATE(created_at) BETWEEN ? AND ?
             GROUP BY DATE(created_at) ORDER BY dia",
            [$from, $to]
        );
        return [
            'title'   => 'Vendas por Período',
            'headers' => ['Dia', 'Qtd', 'Total', 'Descontos', 'Lucro'],
            'rows'    => array_map(fn ($r) => [
                date('d/m/Y', strtotime((string) $r['dia'])),
                (int) $r['qtd'],
                number_format((float) $r['total'], 2, ',', '.'),
                number_format((float) $r['descontos'], 2, ',', '.'),
                number_format((float) $r['lucro'], 2, ',', '.'),
            ], $rows),
        ];
    }

    private function salesByOperator(string $from, string $to): array
    {
        $rows = $this->db->fetchAll(
            "SELECT u.name, COUNT(*) AS qtd, SUM(s.total) AS total, AVG(s.total) AS ticket
             FROM sales s JOIN users u ON u.id = s.user_id
             WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ?
             GROUP BY u.id, u.name ORDER BY total DESC",
            [$from, $to]
        );
        return [
            'title'   => 'Vendas por Operador',
            'headers' => ['Operador', 'Qtd', 'Total', 'Ticket Médio'],
            'rows'    => array_map(fn ($r) => [
                (string) $r['name'], (int) $r['qtd'],
                number_format((float) $r['total'], 2, ',', '.'),
                number_format((float) $r['ticket'], 2, ',', '.'),
            ], $rows),
        ];
    }

    private function salesByProduct(string $from, string $to): array
    {
        $rows = $this->db->fetchAll(
            "SELECT si.description, SUM(si.quantity) AS qtd, SUM(si.total) AS total
             FROM sale_items si JOIN sales s ON s.id = si.sale_id
             WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ?
             GROUP BY si.description ORDER BY total DESC LIMIT 200",
            [$from, $to]
        );
        return [
            'title'   => 'Vendas por Produto',
            'headers' => ['Produto', 'Quantidade', 'Total'],
            'rows'    => array_map(fn ($r) => [
                (string) $r['description'],
                number_format((float) $r['qtd'], 3, ',', '.'),
                number_format((float) $r['total'], 2, ',', '.'),
            ], $rows),
        ];
    }

    private function salesByCategory(string $from, string $to): array
    {
        $rows = $this->db->fetchAll(
            "SELECT COALESCE(c.name,'Sem categoria') AS cat, SUM(si.quantity) AS qtd, SUM(si.total) AS total
             FROM sale_items si
             JOIN sales s ON s.id = si.sale_id
             LEFT JOIN products p ON p.id = si.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ?
             GROUP BY cat ORDER BY total DESC",
            [$from, $to]
        );
        return [
            'title'   => 'Vendas por Categoria',
            'headers' => ['Categoria', 'Quantidade', 'Total'],
            'rows'    => array_map(fn ($r) => [
                (string) $r['cat'],
                number_format((float) $r['qtd'], 3, ',', '.'),
                number_format((float) $r['total'], 2, ',', '.'),
            ], $rows),
        ];
    }

    private function paymentsReport(string $from, string $to): array
    {
        $rows = $this->db->fetchAll(
            "SELECT pm.name, COUNT(*) AS qtd, SUM(sp.amount) AS total
             FROM sale_payments sp
             JOIN payment_methods pm ON pm.id = sp.payment_method_id
             JOIN sales s ON s.id = sp.sale_id
             WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ?
             GROUP BY pm.id, pm.name ORDER BY total DESC",
            [$from, $to]
        );
        return [
            'title'   => 'Formas de Pagamento',
            'headers' => ['Forma', 'Qtd', 'Total'],
            'rows'    => array_map(fn ($r) => [
                (string) $r['name'], (int) $r['qtd'],
                number_format((float) $r['total'], 2, ',', '.'),
            ], $rows),
        ];
    }

    private function discountsReport(string $from, string $to): array
    {
        $rows = $this->db->fetchAll(
            "SELECT s.id, s.created_at, u.name AS operador, s.subtotal, s.discount, s.total
             FROM sales s JOIN users u ON u.id = s.user_id
             WHERE s.status='completed' AND s.discount > 0 AND DATE(s.created_at) BETWEEN ? AND ?
             ORDER BY s.discount DESC LIMIT 300",
            [$from, $to]
        );
        return [
            'title'   => 'Descontos Concedidos',
            'headers' => ['Venda', 'Data', 'Operador', 'Subtotal', 'Desconto', 'Total'],
            'rows'    => array_map(fn ($r) => [
                str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT),
                date('d/m/Y H:i', strtotime((string) $r['created_at'])),
                (string) $r['operador'],
                number_format((float) $r['subtotal'], 2, ',', '.'),
                number_format((float) $r['discount'], 2, ',', '.'),
                number_format((float) $r['total'], 2, ',', '.'),
            ], $rows),
        ];
    }

    private function cancellationsReport(string $from, string $to): array
    {
        $rows = $this->db->fetchAll(
            "SELECT s.id, s.created_at, s.cancelled_at, s.total, u.name AS operador, cu.name AS cancelou
             FROM sales s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN users cu ON cu.id = s.cancelled_by
             WHERE s.status='cancelled' AND DATE(s.created_at) BETWEEN ? AND ?
             ORDER BY s.cancelled_at DESC LIMIT 300",
            [$from, $to]
        );
        return [
            'title'   => 'Cancelamentos',
            'headers' => ['Venda', 'Data', 'Cancelada em', 'Total', 'Operador', 'Cancelada por'],
            'rows'    => array_map(fn ($r) => [
                str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT),
                date('d/m/Y H:i', strtotime((string) $r['created_at'])),
                $r['cancelled_at'] ? date('d/m/Y H:i', strtotime((string) $r['cancelled_at'])) : '-',
                number_format((float) $r['total'], 2, ',', '.'),
                (string) $r['operador'],
                (string) ($r['cancelou'] ?? '-'),
            ], $rows),
        ];
    }

    private function cashReport(string $from, string $to): array
    {
        $rows = $this->db->fetchAll(
            "SELECT cs.id, u.name, cs.opening_amount, cs.expected_amount, cs.closing_amount,
                    cs.difference, cs.status, cs.opened_at, cs.closed_at
             FROM cash_sessions cs JOIN users u ON u.id = cs.user_id
             WHERE DATE(cs.opened_at) BETWEEN ? AND ? ORDER BY cs.id DESC",
            [$from, $to]
        );
        return [
            'title'   => 'Movimentações de Caixa',
            'headers' => ['Caixa', 'Operador', 'Abertura', 'Esperado', 'Informado', 'Diferença', 'Status'],
            'rows'    => array_map(fn ($r) => [
                (int) $r['id'], (string) $r['name'],
                number_format((float) $r['opening_amount'], 2, ',', '.'),
                number_format((float) ($r['expected_amount'] ?? 0), 2, ',', '.'),
                number_format((float) ($r['closing_amount'] ?? 0), 2, ',', '.'),
                number_format((float) ($r['difference'] ?? 0), 2, ',', '.'),
                $r['status'] === 'open' ? 'Aberto' : 'Fechado',
            ], $rows),
        ];
    }

    private function currentStock(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT name, unit, stock, stock_min, cost_price, price,
                    (stock * cost_price) AS valor_custo
             FROM products WHERE deleted_at IS NULL AND active=1 ORDER BY name"
        );
        return [
            'title'   => 'Estoque Atual',
            'headers' => ['Produto', 'Un', 'Estoque', 'Mínimo', 'Custo', 'Preço', 'Valor em Custo'],
            'rows'    => array_map(fn ($r) => [
                (string) $r['name'], (string) $r['unit'],
                number_format((float) $r['stock'], 3, ',', '.'),
                number_format((float) $r['stock_min'], 3, ',', '.'),
                number_format((float) $r['cost_price'], 2, ',', '.'),
                number_format((float) $r['price'], 2, ',', '.'),
                number_format((float) $r['valor_custo'], 2, ',', '.'),
            ], $rows),
        ];
    }

    private function lowStock(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT name, unit, stock, stock_min FROM products
             WHERE deleted_at IS NULL AND active=1 AND control_stock=1 AND stock <= stock_min AND stock > 0
             ORDER BY stock ASC"
        );
        return [
            'title'   => 'Estoque Baixo',
            'headers' => ['Produto', 'Un', 'Estoque', 'Mínimo'],
            'rows'    => array_map(fn ($r) => [
                (string) $r['name'], (string) $r['unit'],
                number_format((float) $r['stock'], 3, ',', '.'),
                number_format((float) $r['stock_min'], 3, ',', '.'),
            ], $rows),
        ];
    }

    private function outOfStock(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT name, unit FROM products
             WHERE deleted_at IS NULL AND active=1 AND control_stock=1 AND stock <= 0 ORDER BY name"
        );
        return [
            'title'   => 'Produtos Sem Estoque',
            'headers' => ['Produto', 'Un'],
            'rows'    => array_map(fn ($r) => [(string) $r['name'], (string) $r['unit']], $rows),
        ];
    }

    private function stockMovements(string $from, string $to): array
    {
        $rows = $this->db->fetchAll(
            "SELECT sm.created_at, p.name, sm.type, sm.quantity_before, sm.quantity, sm.quantity_after, u.name AS operador
             FROM stock_movements sm
             LEFT JOIN products p ON p.id = sm.product_id
             LEFT JOIN users u ON u.id = sm.user_id
             WHERE DATE(sm.created_at) BETWEEN ? AND ? ORDER BY sm.id DESC LIMIT 500",
            [$from, $to]
        );
        return [
            'title'   => 'Movimentações de Estoque',
            'headers' => ['Data', 'Produto', 'Tipo', 'Anterior', 'Movimento', 'Posterior', 'Operador'],
            'rows'    => array_map(fn ($r) => [
                date('d/m/Y H:i', strtotime((string) $r['created_at'])),
                (string) $r['name'], (string) $r['type'],
                number_format((float) $r['quantity_before'], 3, ',', '.'),
                number_format((float) $r['quantity'], 3, ',', '.'),
                number_format((float) $r['quantity_after'], 3, ',', '.'),
                (string) ($r['operador'] ?? '-'),
            ], $rows),
        ];
    }

    private function financial(string $type): array
    {
        $rows = $this->db->fetchAll(
            "SELECT description, category, amount, due_date, status, created_at
             FROM financial_movements WHERE type = ? ORDER BY created_at DESC LIMIT 500",
            [$type]
        );
        $statusMap = ['open' => 'Em aberto', 'paid' => 'Pago', 'cancelled' => 'Cancelado'];
        return [
            'title'   => $type === 'despesa' ? 'Contas a Pagar' : 'Contas a Receber',
            'headers' => ['Descrição', 'Categoria', 'Valor', 'Vencimento', 'Status'],
            'rows'    => array_map(fn ($r) => [
                (string) $r['description'], (string) ($r['category'] ?? '-'),
                number_format((float) $r['amount'], 2, ',', '.'),
                $r['due_date'] ? date('d/m/Y', strtotime((string) $r['due_date'])) : '-',
                $statusMap[(string) $r['status']] ?? (string) $r['status'],
            ], $rows),
        ];
    }
}
