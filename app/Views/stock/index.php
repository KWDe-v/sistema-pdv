<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $lowStock @var array $outStock @var array $movements */
$typeLabels = ['entrada'=>'Entrada','saida'=>'Saída','venda'=>'Venda','cancelamento'=>'Cancelamento','devolucao'=>'Devolução','perda'=>'Perda','avaria'=>'Avaria','uso_interno'=>'Uso interno','inventario'=>'Inventário','ajuste'=>'Ajuste'];
?>
<h2 class="text-lg font-bold mb-4">Controle de Estoque</h2>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
    <div class="card">
        <div class="card-header">Movimentar Estoque</div>
        <div class="card-body">
            <form method="post" action="<?= $e(Url::to('/estoque/ajuste')) ?>">
                <?= Csrf::field() ?>
                <div class="form-group"><label class="label">ID do Produto *</label><input class="input" type="number" name="product_id" required placeholder="Ex.: 1"></div>
                <div class="form-group"><label class="label">Tipo *</label>
                    <select class="select" name="type" required>
                        <option value="entrada">Entrada</option>
                        <option value="saida">Saída</option>
                        <option value="devolucao">Devolução</option>
                        <option value="perda">Perda</option>
                        <option value="avaria">Avaria</option>
                        <option value="uso_interno">Uso interno</option>
                        <option value="ajuste">Ajuste (valor absoluto)</option>
                    </select>
                </div>
                <div class="form-group"><label class="label">Quantidade *</label><input class="input" type="number" step="0.001" name="quantity" required></div>
                <div class="form-group"><label class="label">Motivo</label><input class="input" name="reason"></div>
                <button class="btn btn-primary btn-block">Registrar</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">⚠️ Estoque Baixo <span class="badge badge-warning"><?= count($lowStock) ?></span></div>
        <div class="card-body" style="max-height:320px;overflow-y:auto">
            <?php if (empty($lowStock)): ?><p class="text-muted text-sm">Nenhum.</p><?php else: foreach ($lowStock as $p): ?>
                <div class="flex justify-between border-b py-2">
                    <span class="text-sm"><?= $e($p['name']) ?></span>
                    <span class="text-danger font-semibold"><?= Format::number((float) $p['stock'], 0) ?> / <?= Format::number((float) $p['stock_min'], 0) ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">❌ Sem Estoque <span class="badge badge-danger"><?= count($outStock) ?></span></div>
        <div class="card-body" style="max-height:320px;overflow-y:auto">
            <?php if (empty($outStock)): ?><p class="text-muted text-sm">Nenhum.</p><?php else: foreach ($outStock as $p): ?>
                <div class="flex justify-between border-b py-2"><span class="text-sm"><?= $e($p['name']) ?></span><span class="badge badge-danger">0</span></div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Movimentações Recentes</div>
    <div class="overflow-x-auto">
        <table class="table table-striped">
            <thead><tr><th>Data</th><th>Produto</th><th>Tipo</th><th class="text-right">Anterior</th><th class="text-right">Mov.</th><th class="text-right">Posterior</th><th>Operador</th></tr></thead>
            <tbody>
            <?php if (empty($movements)): ?>
                <tr><td colspan="7" class="text-center text-muted p-4">Nenhuma movimentação.</td></tr>
            <?php else: foreach ($movements as $m): ?>
                <tr>
                    <td class="text-sm"><?= Format::date($m['created_at'], 'd/m H:i') ?></td>
                    <td><?= $e($m['product_name'] ?? '-') ?></td>
                    <td><span class="badge badge-muted"><?= $e($typeLabels[$m['type']] ?? $m['type']) ?></span></td>
                    <td class="text-right"><?= Format::number((float) $m['quantity_before'], 0) ?></td>
                    <td class="text-right <?= (float) $m['quantity'] < 0 ? 'text-danger' : 'text-success' ?>"><?= Format::number((float) $m['quantity'], 0) ?></td>
                    <td class="text-right font-semibold"><?= Format::number((float) $m['quantity_after'], 0) ?></td>
                    <td class="text-sm"><?= $e($m['user_name'] ?? '-') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
