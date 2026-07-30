<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\Product;
use App\Models\Sale;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        if (!Auth::can('dashboard.view')) {
            $this->fail('Acesso negado.', 403);
        }
        $service = new DashboardService();

        $this->render('dashboard/index', [
            '_title'       => 'Dashboard',
            '_scripts'     => ['dashboard.js'],
            'metrics'      => $service->metrics(),
            'chart'        => $service->last7Days(),
            'topProducts'  => $service->topProducts(),
            'recentSales'  => (new Sale())->recent(8),
            'lowStock'     => (new Product())->lowStock(),
            'outStock'     => (new Product())->outOfStock(),
        ]);
    }

    public function data(Request $request): void
    {
        $service = new DashboardService();
        $this->json([
            'ok'      => true,
            'metrics' => $service->metrics(),
            'chart'   => $service->last7Days(),
        ]);
    }
}
