<?php
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array<string,mixed>|null $current @var float $expected @var array $movements @var array $history */
$typeLabels = ['opening'=>'Abertura','sale'=>'Venda','sangria'=>'Sangria','suprimento'=>'Suprimento','reforco'=>'Reforço','retirada'=>'Retirada','adjust'=>'Ajuste'];
?>
<h2 class="text-lg font-bold mb-4">Controle de Caixa</h2>

<?php if ($current === null): ?>
    <div class="card" style="max-width:480px">
        <div class="card-header">Abrir Caixa</div>
        <div class="card-body">
            <p class="text-muted text-sm mb-3">Nenhum caixa aberto. Informe o valor inicial (fundo de troco) para começar.</p>
            <div class="form-group"><label class="label">Valor de Abertura (R$)</label><input class="input" type="number" step="0.01" min="0" id="opening-amount" value="0.00"></div>
            <div class="form-group"><label class="label">Observações</label><input class="input" id="opening-notes"></div>
            <button class="btn btn-primary btn-block" id="btn-open">🔓 Abrir Caixa</button>
        </div>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
        <div class="stat-card">
            <div class="stat-label">Valor Esperado em Caixa</div>
            <div class="stat-value text-success" id="expected-value"><?= Format::money($expected) ?></div>
            <div class="text-xs text-muted">Aberto em <?= Format::date($current['opened_at']) ?></div>
        </div>
        <div class="card lg:col-span-2"><div class="card-body">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                <button class="btn btn-outline" data-move="suprimento">➕ Suprimento</button>
                <button class="btn btn-outline" data-move="reforco">💵 Reforço</button>
                <button class="btn btn-warning" data-move="sangria">➖ Sangria</button>
                <button class="btn btn-warning" data-move="retirada">📤 Retirada</button>
            </div>
            <button class="btn btn-danger btn-block mt-3" id="btn-close">🔒 Fechar Caixa</button>
        </div></div>
    </div>

    <div class="card">
        <div class="card-header">Movimentações do Caixa Atual</div>
        <div class="overflow-x-auto">
            <table class="table table-striped">
                <thead><tr><th>Hora</th><th>Tipo</th><th>Descrição</th><th class="text-right">Valor</th></tr></thead>
                <tbody>
                <?php foreach ($movements as $m): ?>
                    <tr>
                        <td class="text-sm"><?= Format::date($m['created_at'], 'H:i') ?></td>
                        <td><span class="badge badge-muted"><?= $e($typeLabels[$m['type']] ?? $m['type']) ?></span></td>
                        <td class="text-sm"><?= $e($m['description'] ?? '-') ?></td>
                        <td class="text-right <?= $m['direction'] === 'out' ? 'text-danger' : 'text-success' ?>">
                            <?= $m['direction'] === 'out' ? '−' : '+' ?> <?= Format::money($m['amount']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="card mt-4">
    <div class="card-header">Histórico de Caixas</div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>#</th><th>Operador</th><th>Abertura</th><th class="text-right">Esperado</th><th class="text-right">Informado</th><th class="text-right">Diferença</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($history as $h): ?>
                <tr>
                    <td><?= (int) $h['id'] ?></td>
                    <td><?= $e($h['user_name']) ?></td>
                    <td class="text-sm"><?= Format::date($h['opened_at']) ?></td>
                    <td class="text-right"><?= $h['expected_amount'] !== null ? Format::money($h['expected_amount']) : '-' ?></td>
                    <td class="text-right"><?= $h['closing_amount'] !== null ? Format::money($h['closing_amount']) : '-' ?></td>
                    <td class="text-right <?= (float) ($h['difference'] ?? 0) < 0 ? 'text-danger' : '' ?>"><?= $h['difference'] !== null ? Format::money($h['difference']) : '-' ?></td>
                    <td><?= $h['status'] === 'open' ? '<span class="badge badge-success">Aberto</span>' : '<span class="badge badge-muted">Fechado</span>' ?></td>
                    <td><a href="<?= $e(Url::to('/caixa/' . $h['id'] . '/relatorio')) ?>" target="_blank" class="btn btn-outline btn-sm">🖨️</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var openBtn = document.getElementById('btn-open');
    if (openBtn) {
        openBtn.addEventListener('click', async function () {
            var res = await PDV.post('ajax/caixa/abrir', {
                opening_amount: PDV.parseMoney(document.getElementById('opening-amount').value),
                notes: document.getElementById('opening-notes').value
            });
            if (res.ok) { PDV.toast(res.message, 'success'); setTimeout(function(){location.reload();}, 600); }
            else PDV.toast(res.message, 'danger');
        });
    }

    document.querySelectorAll('[data-move]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            var type = btn.getAttribute('data-move');
            var amount = prompt('Valor para ' + btn.textContent.trim() + ' (R$):', '0.00');
            if (amount === null) return;
            var desc = prompt('Descrição (opcional):', '');
            var res = await PDV.post('ajax/caixa/movimentar', { type: type, amount: PDV.parseMoney(amount), description: desc || '' });
            if (res.ok) { PDV.toast(res.message, 'success'); setTimeout(function(){location.reload();}, 600); }
            else PDV.toast(res.message, 'danger');
        });
    });

    var closeBtn = document.getElementById('btn-close');
    if (closeBtn) {
        closeBtn.addEventListener('click', async function () {
            var counted = prompt('Valor contado em caixa (R$):', '0.00');
            if (counted === null) return;
            var notes = prompt('Observações do fechamento (opcional):', '');
            var res = await PDV.post('ajax/caixa/fechar', { counted_amount: PDV.parseMoney(counted), notes: notes || '' });
            if (res.ok) {
                PDV.toast(res.message + ' Diferença: ' + PDV.money(res.difference), res.difference == 0 ? 'success' : 'warning');
                setTimeout(function(){location.reload();}, 1200);
            } else PDV.toast(res.message, 'danger');
        });
    }
})();
</script>
