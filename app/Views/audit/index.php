<?php
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $logs */
?>
<h2 class="text-lg font-bold mb-4">Auditoria</h2>
<div class="card"><div class="overflow-x-auto">
    <table class="table table-striped">
        <thead><tr><th>Data</th><th>Usuário</th><th>Ação</th><th>Entidade</th><th>Detalhes</th><th>IP</th></tr></thead>
        <tbody>
        <?php if (empty($logs)): ?>
            <tr><td colspan="6" class="text-center text-muted p-4">Nenhum registro.</td></tr>
        <?php else: foreach ($logs as $l): ?>
            <tr>
                <td class="text-sm"><?= Format::date($l['created_at']) ?></td>
                <td><?= $e($l['user_name'] ?? '-') ?></td>
                <td><span class="badge badge-muted"><?= $e($l['action']) ?></span></td>
                <td class="text-sm"><?= $e($l['entity'] ?? '-') ?><?= $l['entity_id'] ? ' #' . (int) $l['entity_id'] : '' ?></td>
                <td class="text-sm"><?= $e($l['details'] ?? '-') ?></td>
                <td class="text-sm text-muted"><?= $e($l['ip'] ?? '-') ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div></div>
