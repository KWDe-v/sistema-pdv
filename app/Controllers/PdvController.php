<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;

final class PdvController extends Controller
{
    public function index(Request $request): void
    {
        if (!Auth::can('pdv.use')) {
            $this->fail('Acesso negado.', 403);
        }

        $session = (new CashSession())->openForUser((int) Auth::id());

        $this->render('pdv/index', [
            '_title'     => 'PDV — Frente de Caixa',
            '_pdv'       => true,
            '_scripts'   => ['pdv.js'],
            'session'    => $session,
            'favorites'  => (new Product())->favorites(30),
            'categories' => (new \App\Models\Category())->active(),
            'payments'   => (new PaymentMethod())->active(),
            'maxDiscount'=> (float) (new \App\Models\Setting())->get('max_discount_percent', '20'),
        ]);
    }

    public function search(Request $request): void
    {
        $term = $request->string('q');
        if (mb_strlen($term) < 1) {
            $this->json(['ok' => true, 'products' => []]);
        }
        $products = (new Product())->search($term, 20);
        $this->json(['ok' => true, 'products' => $products]);
    }

    public function searchCustomer(Request $request): void
    {
        $term = $request->string('q');
        $customers = (new Customer())->search($term, 15);
        $this->json(['ok' => true, 'customers' => $customers]);
    }

    public function finalize(Request $request): void
    {
        if (!Csrf::check()) {
            $this->fail('Token de segurança inválido. Recarregue a página.', 419);
        }
        if (!Auth::can('pdv.use')) {
            $this->fail('Acesso negado.', 403);
        }

        $data = $request->json();
        $userId = (int) Auth::id();
        $session = (new CashSession())->openForUser($userId);
        $sessionId = $session ? (int) $session['id'] : null;

        $result = (new SaleService())->finalize($data, $userId, $sessionId);
        $this->json($result, $result['ok'] ? 200 : 400);
    }

    public function suspend(Request $request): void
    {
        if (!Csrf::check()) {
            $this->fail('Token de segurança inválido.', 419);
        }
        $data = $request->json();
        $data['suspend'] = true;
        $result = (new SaleService())->finalize($data, (int) Auth::id(), null);
        $this->json($result, $result['ok'] ? 200 : 400);
    }

    public function suspendedList(Request $request): void
    {
        $sales = (new Sale())->suspended((int) Auth::id());
        $this->json(['ok' => true, 'sales' => $sales]);
    }

    public function resume(Request $request): void
    {
        $id = (int) $request->param('id');
        $sale = (new Sale())->findFull($id);
        if ($sale === null || $sale['status'] !== 'suspended' || (int) $sale['user_id'] !== (int) Auth::id()) {
            $this->fail('Venda suspensa não encontrada.', 404);
        }
        // Remove a venda suspensa (será recarregada no carrinho).
        $this->db->execute("DELETE FROM sales WHERE id = ? AND status = 'suspended'", [$id]);
        $this->json(['ok' => true, 'sale' => $sale]);
    }

    public function cancel(Request $request): void
    {
        if (!Csrf::check()) {
            $this->fail('Token de segurança inválido.', 419);
        }
        if (!Auth::can('sales.cancel')) {
            $this->fail('Acesso negado.', 403);
        }
        $id = (int) $request->param('id');
        $result = (new SaleService())->cancel($id, (int) Auth::id());
        $this->json($result, $result['ok'] ? 200 : 400);
    }
}
