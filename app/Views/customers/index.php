<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $customers @var string $search */
$canManage = Auth::can('customers.manage');
?>
<div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-bold m-0">Clientes</h2>
    <?php if ($canManage): ?><a href="<?= $e(Url::to('/clientes/novo')) ?>" class="btn btn-primary btn-sm">+ Novo Cliente</a><?php endif; ?>
</div>

<div class="card mb-4"><div class="card-body">
    <form method="get" class="flex gap-2">
        <input class="input" name="q" placeholder="Buscar por nome, documento ou telefone..." value="<?= $e($search) ?>">
        <button class="btn btn-primary">Buscar</button>
    </form>
</div></div>

<div class="card"><div class="overflow-x-auto">
    <table class="table table-striped">
        <thead><tr><th>Nome</th><th>Documento</th><th>Telefone</th><th>Cidade/UF</th><th>Status</th><?php if ($canManage): ?><th class="text-right">Ações</th><?php endif; ?></tr></thead>
        <tbody>
        <?php if (empty($customers)): ?>
            <tr><td colspan="6" class="text-center text-muted p-4">Nenhum cliente.</td></tr>
        <?php else: foreach ($customers as $c): ?>
            <tr>
                <td class="font-semibold"><?= $e($c['name']) ?></td>
                <td><?= $e(Format::document($c['document'] ?? '')) ?></td>
                <td><?= $e(Format::phone($c['phone'] ?? '')) ?></td>
                <td><?= $e(trim(($c['city'] ?? '') . ' / ' . ($c['state'] ?? ''), ' /')) ?></td>
                <td><?= (int) $c['active'] ? '<span class="badge badge-success">Ativo</span>' : '<span class="badge badge-muted">Inativo</span>' ?></td>
                <?php if ($canManage): ?>
                <td class="text-right">
                    <a href="<?= $e(Url::to('/clientes/' . $c['id'] . '/editar')) ?>" class="btn btn-outline btn-sm">✏️</a>
                    <form method="post" action="<?= $e(Url::to('/clientes/' . $c['id'] . '/excluir')) ?>" style="display:inline" data-confirm="Excluir cliente?">
                        <?= Csrf::field() ?><button class="btn btn-danger btn-sm">🗑</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div></div>
