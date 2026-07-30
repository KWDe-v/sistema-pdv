<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $sales @var string $from @var string $to */
$canCancel = Auth::can('sales.cancel');
$statusBadge = ['completed' => '<span class="badge badge-success">Concluída</span>', 'cancelled' => '<span class="badge badge-danger">Cancelada</span>'];
?>
<h2 class="text-lg font-bold mb-4">Vendas</h2>
<div class="card mb-4"><div class="card-body">
    <form method="get" class="flex gap-2 flex-wrap items-end">
        <div><label class="label">De</label><input class="input" type="date" name="from" value="<?= $e($from) ?>"></div>
        <div><label class="label">Até</label><input class="input" type="date" name="to" value="<?= $e($to) ?>"></div>
        <button class="btn btn-primary">Filtrar</button>
    </form>
</div></div>

<div class="card"><div class="overflow-x-auto">
    <table class="table table-striped">
        <thead><tr><th>Venda</th><th>Data</th><th>Cliente</th><th>Operador</th><th class="text-right">Desc.</th><th class="text-right">Total</th><th>Status</th><th class="text-right">Ações</th></tr></thead>
        <tbody>
        <?php if (empty($sales)): ?>
            <tr><td colspan="8" class="text-center text-muted p-4">Nenhuma venda no período.</td></tr>
        <?php else: foreach ($sales as $s): ?>
            <tr>
                <td class="font-semibold">#<?= Format::saleNumber((int) $s['id']) ?></td>
                <td class="text-sm"><?= Format::date($s['created_at']) ?></td>
                <td><?= $e($s['customer_name'] ?? 'Consumidor Final') ?></td>
                <td><?= $e($s['user_name']) ?></td>
                <td class="text-right"><?= Format::money($s['discount']) ?></td>
                <td class="text-right font-semibold"><?= Format::money($s['total']) ?></td>
                <td><?= $statusBadge[$s['status']] ?? $e($s['status']) ?></td>
                <td class="text-right">
                    <a href="<?= $e(Url::to('/vendas/' . $s['id'])) ?>" class="btn btn-outline btn-sm">👁</a>
                    <a href="<?= $e(Url::to('/vendas/' . $s['id'] . '/comprovante')) ?>" target="_blank" class="btn btn-outline btn-sm">🖨️</a>
                    <?php if ($canCancel && $s['status'] === 'completed'): ?>
                        <button class="btn btn-danger btn-sm" onclick="cancelSale(<?= (int) $s['id'] ?>)">✕</button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div></div>

<?php if ($canCancel): ?>
<script>
async function cancelSale(id) {
    if (!confirm('Cancelar a venda #' + String(id).padStart(6,'0') + '? O estoque será estornado.')) return;
    var res = await PDV.post('ajax/venda/' + id + '/cancelar', {});
    if (res.ok) { PDV.toast(res.message, 'success'); setTimeout(function(){location.reload();}, 800); }
    else PDV.toast(res.message, 'danger');
}
</script>
<?php endif; ?>
