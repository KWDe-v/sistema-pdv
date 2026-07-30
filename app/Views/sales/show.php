<?php
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $sale */
?>
<div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-bold m-0">Venda #<?= Format::saleNumber((int) $sale['id']) ?></h2>
    <div class="flex gap-2">
        <a href="<?= $e(Url::to('/vendas/' . $sale['id'] . '/comprovante')) ?>" target="_blank" class="btn btn-primary btn-sm">🖨️ Comprovante</a>
        <a href="<?= $e(Url::to('/vendas')) ?>" class="btn btn-outline btn-sm">← Voltar</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
    <div class="card"><div class="card-body">
        <div class="text-muted text-sm">Data</div><div class="font-semibold mb-2"><?= Format::date($sale['created_at']) ?></div>
        <div class="text-muted text-sm">Operador</div><div class="font-semibold mb-2"><?= $e($sale['user_name']) ?></div>
        <div class="text-muted text-sm">Cliente</div><div class="font-semibold"><?= $e($sale['customer_name'] ?? 'Consumidor Final') ?></div>
    </div></div>
    <div class="card lg:col-span-2"><div class="card-body">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div><div class="text-muted text-sm">Subtotal</div><div class="font-semibold"><?= Format::money($sale['subtotal']) ?></div></div>
            <div><div class="text-muted text-sm">Desconto</div><div class="font-semibold text-danger"><?= Format::money($sale['discount']) ?></div></div>
            <div><div class="text-muted text-sm">Acréscimo</div><div class="font-semibold"><?= Format::money($sale['addition']) ?></div></div>
            <div><div class="text-muted text-sm">Total</div><div class="font-bold text-primary text-lg"><?= Format::money($sale['total']) ?></div></div>
        </div>
    </div></div>
</div>

<div class="card mb-4">
    <div class="card-header">Itens</div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Produto</th><th class="text-right">Qtd</th><th class="text-right">Unit.</th><th class="text-right">Desc.</th><th class="text-right">Total</th></tr></thead>
            <tbody>
            <?php foreach ($sale['items'] as $it): ?>
                <tr>
                    <td><?= $e($it['description']) ?><?php if ($it['note']): ?><br><span class="text-xs text-muted">📝 <?= $e($it['note']) ?></span><?php endif; ?></td>
                    <td class="text-right"><?= Format::number((float) $it['quantity'], 0) ?></td>
                    <td class="text-right"><?= Format::money($it['unit_price']) ?></td>
                    <td class="text-right"><?= Format::money($it['discount']) ?></td>
                    <td class="text-right font-semibold"><?= Format::money($it['total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">Pagamentos</div>
    <div class="card-body">
        <?php foreach ($sale['payments'] as $pay): ?>
            <div class="flex justify-between border-b py-2"><span><?= $e($pay['method_name']) ?></span><strong><?= Format::money($pay['amount']) ?></strong></div>
        <?php endforeach; ?>
        <div class="flex justify-between py-2"><span>Pago</span><strong><?= Format::money($sale['paid']) ?></strong></div>
        <div class="flex justify-between"><span>Troco</span><strong class="text-success"><?= Format::money($sale['change_amount']) ?></strong></div>
    </div>
</div>
