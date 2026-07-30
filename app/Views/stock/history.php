<?php
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $product @var array $movements */
?>
<div class="flex justify-between items-center mb-4">
    <div>
        <h2 class="text-lg font-bold m-0"><?= $e($product['name']) ?></h2>
        <span class="text-muted text-sm">Estoque atual: <strong><?= Format::number((float) $product['stock'], 0) ?> <?= $e($product['unit']) ?></strong></span>
    </div>
    <a href="<?= $e(Url::to('/estoque')) ?>" class="btn btn-outline btn-sm">← Voltar</a>
</div>

<div class="card"><div class="overflow-x-auto">
    <table class="table table-striped">
        <thead><tr><th>Data</th><th>Tipo</th><th class="text-right">Anterior</th><th class="text-right">Mov.</th><th class="text-right">Posterior</th><th>Motivo</th><th>Operador</th></tr></thead>
        <tbody>
        <?php if (empty($movements)): ?>
            <tr><td colspan="7" class="text-center text-muted p-4">Sem histórico.</td></tr>
        <?php else: foreach ($movements as $m): ?>
            <tr>
                <td class="text-sm"><?= Format::date($m['created_at']) ?></td>
                <td><span class="badge badge-muted"><?= $e($m['type']) ?></span></td>
                <td class="text-right"><?= Format::number((float) $m['quantity_before'], 0) ?></td>
                <td class="text-right <?= (float) $m['quantity'] < 0 ? 'text-danger' : 'text-success' ?>"><?= Format::number((float) $m['quantity'], 0) ?></td>
                <td class="text-right font-semibold"><?= Format::number((float) $m['quantity_after'], 0) ?></td>
                <td class="text-sm"><?= $e($m['reason'] ?? '-') ?></td>
                <td class="text-sm"><?= $e($m['user_name'] ?? '-') ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div></div>
