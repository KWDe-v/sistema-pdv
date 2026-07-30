<?php
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array<string,mixed> $metrics @var array $chart */
$m = $metrics;
$variation = (float) $m['variation'];
?>
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
    <div class="stat-card flex justify-between items-start">
        <div>
            <div class="stat-label">Vendas do Dia</div>
            <div class="stat-value"><?= Format::money($m['today_total']) ?></div>
            <div class="text-xs <?= $variation >= 0 ? 'text-success' : 'text-danger' ?>">
                <?= $variation >= 0 ? '▲' : '▼' ?> <?= number_format(abs($variation), 1, ',', '.') ?>% vs ontem
            </div>
        </div>
        <div class="stat-icon" style="background:var(--success-bg);color:var(--success)">💵</div>
    </div>
    <div class="stat-card flex justify-between items-start">
        <div>
            <div class="stat-label">Nº de Vendas</div>
            <div class="stat-value"><?= (int) $m['today_qty'] ?></div>
            <div class="text-xs text-muted">Ticket médio: <?= Format::money($m['ticket']) ?></div>
        </div>
        <div class="stat-icon" style="background:color-mix(in srgb,var(--primary) 15%,transparent);color:var(--primary)">🧾</div>
    </div>
    <div class="stat-card flex justify-between items-start">
        <div>
            <div class="stat-label">Lucro Estimado (dia)</div>
            <div class="stat-value"><?= Format::money($m['today_profit']) ?></div>
            <div class="text-xs text-muted">Mês: <?= Format::money($m['month_profit']) ?></div>
        </div>
        <div class="stat-icon" style="background:var(--warning-bg);color:var(--warning)">📈</div>
    </div>
    <div class="stat-card flex justify-between items-start">
        <div>
            <div class="stat-label">Caixa Atual</div>
            <div class="stat-value"><?= Format::money($m['cash_current']) ?></div>
            <div class="text-xs text-muted">Em caixas abertos</div>
        </div>
        <div class="stat-icon" style="background:color-mix(in srgb,var(--info) 15%,transparent);color:var(--info)">💰</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="card lg:col-span-2">
        <div class="card-header flex justify-between">
            <span>Vendas dos últimos 7 dias</span>
            <span class="text-sm text-muted">Mês: <?= Format::money($m['month_total']) ?> (<?= (int) $m['month_qty'] ?> vendas)</span>
        </div>
        <div class="card-body">
            <div class="bar-chart" id="sales-chart"></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Alertas de Estoque</div>
        <div class="card-body">
            <div class="flex justify-between items-center mb-3">
                <span>⚠️ Estoque baixo</span>
                <span class="badge badge-warning"><?= (int) $m['low_stock'] ?></span>
            </div>
            <div class="flex justify-between items-center mb-3">
                <span>❌ Sem estoque</span>
                <span class="badge badge-danger"><?= (int) $m['out_stock'] ?></span>
            </div>
            <?php if (!empty($lowStock) || !empty($outStock)): ?>
                <a href="<?= $e(Url::to('/estoque')) ?>" class="btn btn-outline btn-block btn-sm mt-2">Ver estoque</a>
            <?php else: ?>
                <p class="text-muted text-sm">Nenhum alerta no momento. 👍</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
    <div class="card">
        <div class="card-header">Últimas Vendas</div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Venda</th><th>Cliente</th><th>Operador</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                <?php if (empty($recentSales)): ?>
                    <tr><td colspan="4" class="text-center text-muted">Nenhuma venda registrada.</td></tr>
                <?php else: foreach ($recentSales as $s): ?>
                    <tr>
                        <td><a class="text-primary" href="<?= $e(Url::to('/vendas/' . $s['id'])) ?>">#<?= Format::saleNumber((int) $s['id']) ?></a><br><span class="text-xs text-muted"><?= Format::date($s['created_at'], 'd/m H:i') ?></span></td>
                        <td><?= $e($s['customer_name'] ?? 'Consumidor Final') ?></td>
                        <td><?= $e($s['user_name']) ?></td>
                        <td class="text-right font-semibold"><?= Format::money($s['total']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Produtos Mais Vendidos (30 dias)</div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Produto</th><th class="text-right">Qtd</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                <?php if (empty($topProducts)): ?>
                    <tr><td colspan="3" class="text-center text-muted">Sem dados suficientes.</td></tr>
                <?php else: foreach ($topProducts as $p): ?>
                    <tr>
                        <td><?= $e($p['description']) ?></td>
                        <td class="text-right"><?= number_format((float) $p['qty'], 0, ',', '.') ?></td>
                        <td class="text-right font-semibold"><?= Format::money($p['total']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    window.PDV_CHART = <?= json_encode($chart, JSON_UNESCAPED_UNICODE) ?>;
</script>
