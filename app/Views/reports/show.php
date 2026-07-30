<?php
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
/** @var string $type @var array $report @var array $reports @var string $from @var string $to */
$needsDate = !in_array($type, ['estoque-atual', 'estoque-baixo', 'estoque-sem', 'contas-pagar', 'contas-receber'], true);
$query = $needsDate ? ('?from=' . urlencode($from) . '&to=' . urlencode($to)) : '';
?>
<div class="flex justify-between items-center flex-wrap gap-2 mb-4 no-print">
    <h2 class="text-lg font-bold m-0"><?= $e($report['title']) ?></h2>
    <div class="flex gap-2">
        <a href="<?= $e(Url::to('/relatorios')) ?>" class="btn btn-outline btn-sm">← Relatórios</a>
        <a href="<?= $e(Url::to('/relatorios/' . $type . '/csv') . $query) ?>" class="btn btn-outline btn-sm">⬇ CSV</a>
        <button class="btn btn-primary btn-sm" onclick="window.print()">🖨️ Imprimir</button>
    </div>
</div>

<?php if ($needsDate): ?>
<div class="card mb-4 no-print"><div class="card-body">
    <form method="get" class="flex gap-2 flex-wrap items-end">
        <div><label class="label">De</label><input class="input" type="date" name="from" value="<?= $e($from) ?>"></div>
        <div><label class="label">Até</label><input class="input" type="date" name="to" value="<?= $e($to) ?>"></div>
        <button class="btn btn-primary">Filtrar</button>
    </form>
</div></div>
<?php endif; ?>

<div class="card"><div class="overflow-x-auto">
    <table class="table table-striped">
        <thead><tr><?php foreach ($report['headers'] as $h): ?><th><?= $e($h) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php if (empty($report['rows'])): ?>
            <tr><td colspan="<?= max(1, count($report['headers'])) ?>" class="text-center text-muted p-4">Nenhum dado encontrado.</td></tr>
        <?php else: foreach ($report['rows'] as $row): ?>
            <tr><?php foreach ($row as $cell): ?><td><?= $e($cell) ?></td><?php endforeach; ?></tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div></div>
<p class="text-muted text-sm mt-2"><?= count($report['rows']) ?> registro(s).</p>
