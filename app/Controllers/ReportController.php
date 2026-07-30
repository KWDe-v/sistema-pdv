<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Helpers\Csv;
use App\Services\ReportService;

final class ReportController extends Controller
{
    private const REPORTS = [
        'vendas-periodo'   => 'Vendas por Período',
        'vendas-operador'  => 'Vendas por Operador',
        'vendas-produto'   => 'Vendas por Produto',
        'vendas-categoria' => 'Vendas por Categoria',
        'pagamentos'       => 'Formas de Pagamento',
        'descontos'        => 'Descontos',
        'cancelamentos'    => 'Cancelamentos',
        'caixa'            => 'Movimentações de Caixa',
        'estoque-atual'    => 'Estoque Atual',
        'estoque-baixo'    => 'Estoque Baixo',
        'estoque-sem'      => 'Sem Estoque',
        'movimentacoes'    => 'Movimentações de Estoque',
        'contas-pagar'     => 'Contas a Pagar',
        'contas-receber'   => 'Contas a Receber',
    ];

    public function index(Request $request): void
    {
        if (!Auth::can('reports.view')) {
            $this->fail('Acesso negado.', 403);
        }
        $this->render('reports/index', ['_title' => 'Relatórios', 'reports' => self::REPORTS]);
    }

    public function show(Request $request): void
    {
        if (!Auth::can('reports.view')) {
            $this->fail('Acesso negado.', 403);
        }
        $type = (string) $request->param('tipo');
        if (!isset(self::REPORTS[$type])) {
            $this->fail('Relatório não encontrado.', 404);
        }
        [$from, $to] = $this->range($request);
        $report = (new ReportService())->build($type, $from, $to);

        $this->render('reports/show', [
            '_title'  => $report['title'],
            'type'    => $type,
            'report'  => $report,
            'reports' => self::REPORTS,
            'from'    => $from,
            'to'      => $to,
        ]);
    }

    public function exportCsv(Request $request): void
    {
        if (!Auth::can('reports.view')) {
            $this->fail('Acesso negado.', 403);
        }
        $type = (string) $request->param('tipo');
        if (!isset(self::REPORTS[$type])) {
            $this->fail('Relatório não encontrado.', 404);
        }
        [$from, $to] = $this->range($request);
        $report = (new ReportService())->build($type, $from, $to);
        Csv::download($type . '.csv', $report['headers'], $report['rows']);
    }

    /**
     * @return array{0:string,1:string}
     */
    private function range(Request $request): array
    {
        $from = $request->string('from', date('Y-m-01'));
        $to = $request->string('to', date('Y-m-d'));
        // Sanitiza formato de data.
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : date('Y-m-01');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : date('Y-m-d');
        return [$from, $to];
    }
}
