<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\Sale;
use App\Models\Setting;

final class SaleController extends Controller
{
    public function index(Request $request): void
    {
        if (!Auth::can('sales.view')) {
            $this->fail('Acesso negado.', 403);
        }
        $from = $request->string('from', date('Y-m-01'));
        $to = $request->string('to', date('Y-m-d'));

        $sales = $this->db->fetchAll(
            "SELECT s.id, s.total, s.discount, s.status, s.created_at,
                    u.name AS user_name, c.name AS customer_name
             FROM sales s
             LEFT JOIN users u ON u.id = s.user_id
             LEFT JOIN customers c ON c.id = s.customer_id
             WHERE DATE(s.created_at) BETWEEN ? AND ? AND s.status <> 'suspended'
             ORDER BY s.id DESC LIMIT 500",
            [$from, $to]
        );

        $this->render('sales/index', [
            '_title' => 'Vendas',
            'sales'  => $sales,
            'from'   => $from,
            'to'     => $to,
        ]);
    }

    public function show(Request $request): void
    {
        $sale = (new Sale())->findFull((int) $request->param('id'));
        if ($sale === null) {
            $this->fail('Venda não encontrada.', 404);
        }
        $this->render('sales/show', ['_title' => 'Venda #' . $sale['id'], 'sale' => $sale]);
    }

    public function receipt(Request $request): void
    {
        $sale = (new Sale())->findFull((int) $request->param('id'));
        if ($sale === null) {
            $this->fail('Venda não encontrada.', 404);
        }
        $size = $request->string('size', '80'); // 58, 80 ou a4
        $this->render('sales/receipt', [
            '_title'  => 'Comprovante',
            '_bare'   => true,
            'sale'    => $sale,
            'size'    => in_array($size, ['58', '80', 'a4'], true) ? $size : '80',
            'company' => (new Setting())->all(),
        ]);
    }
}
