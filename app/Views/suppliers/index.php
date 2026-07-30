<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $suppliers @var string $search */
?>
<div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-bold m-0">Fornecedores</h2>
    <a href="<?= $e(Url::to('/fornecedores/novo')) ?>" class="btn btn-primary btn-sm">+ Novo Fornecedor</a>
</div>

<div class="card mb-4"><div class="card-body">
    <form method="get" class="flex gap-2">
        <input class="input" name="q" placeholder="Buscar por nome ou documento..." value="<?= $e($search) ?>">
        <button class="btn btn-primary">Buscar</button>
    </form>
</div></div>

<div class="card"><div class="overflow-x-auto">
    <table class="table table-striped">
        <thead><tr><th>Nome</th><th>Documento</th><th>Telefone</th><th>Cidade/UF</th><th>Status</th><th class="text-right">Ações</th></tr></thead>
        <tbody>
        <?php if (empty($suppliers)): ?>
            <tr><td colspan="6" class="text-center text-muted p-4">Nenhum fornecedor.</td></tr>
        <?php else: foreach ($suppliers as $s): ?>
            <tr>
                <td class="font-semibold"><?= $e($s['name']) ?></td>
                <td><?= $e(Format::document($s['document'] ?? '')) ?></td>
                <td><?= $e(Format::phone($s['phone'] ?? '')) ?></td>
                <td><?= $e(trim(($s['city'] ?? '') . ' / ' . ($s['state'] ?? ''), ' /')) ?></td>
                <td><?= (int) $s['active'] ? '<span class="badge badge-success">Ativo</span>' : '<span class="badge badge-muted">Inativo</span>' ?></td>
                <td class="text-right">
                    <a href="<?= $e(Url::to('/fornecedores/' . $s['id'] . '/editar')) ?>" class="btn btn-outline btn-sm">✏️</a>
                    <form method="post" action="<?= $e(Url::to('/fornecedores/' . $s['id'] . '/excluir')) ?>" style="display:inline" data-confirm="Excluir fornecedor?">
                        <?= Csrf::field() ?><button class="btn btn-danger btn-sm">🗑</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div></div>
