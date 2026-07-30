<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\StockMovement;

final class StockController extends Controller
{
    /** Tipos de movimentação e o sinal aplicado ao estoque. */
    private const TYPES = [
        'entrada'     => 1,
        'saida'       => -1,
        'devolucao'   => 1,
        'perda'       => -1,
        'avaria'      => -1,
        'uso_interno' => -1,
        'ajuste'      => 0, // define o valor absoluto
    ];

    public function index(Request $request): void
    {
        $this->render('stock/index', [
            '_title'    => 'Estoque',
            'lowStock'  => (new Product())->lowStock(),
            'outStock'  => (new Product())->outOfStock(),
            'movements' => (new StockMovement())->recent(100),
        ]);
    }

    public function history(Request $request): void
    {
        $id = (int) $request->param('id');
        $product = (new Product())->find($id);
        if ($product === null) {
            $this->fail('Produto não encontrado.', 404);
        }
        $this->render('stock/history', [
            '_title'    => 'Histórico de Estoque',
            'product'   => $product,
            'movements' => (new StockMovement())->forProduct($id, 200),
        ]);
    }

    public function adjust(Request $request): void
    {
        $this->requireCsrf($request);
        if (!Auth::can('stock.manage')) {
            $this->fail('Acesso negado.', 403);
        }

        $productId = $request->int('product_id');
        $type = $request->string('type');
        $quantity = abs($request->float('quantity'));
        $reason = $request->string('reason') ?: null;

        if (!isset(self::TYPES[$type])) {
            Session::flash('error', 'Tipo de movimentação inválido.');
            $this->redirect('/estoque');
        }

        $product = (new Product())->find($productId);
        if ($product === null) {
            Session::flash('error', 'Produto não encontrado.');
            $this->redirect('/estoque');
        }

        $current = (float) $product['stock'];
        $stock = new StockMovement();

        try {
            $this->db->begin();
            if ($type === 'ajuste' || $type === 'inventario') {
                // Ajuste para valor absoluto informado.
                $delta = $quantity - $current;
                $stock->move($productId, 'ajuste', $delta, (int) Auth::id(), $reason ?? 'Ajuste manual');
            } else {
                $sign = self::TYPES[$type];
                $delta = $sign * $quantity;
                if ($delta < 0 && $current + $delta < 0) {
                    throw new \RuntimeException('Movimentação deixaria o estoque negativo.');
                }
                $stock->move($productId, $type, $delta, (int) Auth::id(), $reason);
            }
            (new AuditLog())->log((int) Auth::id(), 'stock.adjust', 'product', $productId, "{$type} {$quantity}", $request->ip(), $request->userAgent());
            $this->db->commit();
            Session::flash('success', 'Movimentação de estoque registrada.');
        } catch (\Throwable $e) {
            $this->db->rollback();
            Session::flash('error', $e->getMessage());
        }

        $this->redirect('/estoque');
    }
}
