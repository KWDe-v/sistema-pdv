<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
/** @var array $categories */
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="card">
        <div class="card-header">Nova Categoria</div>
        <div class="card-body">
            <form method="post" action="<?= $e(Url::to('/categorias')) ?>">
                <?= Csrf::field() ?>
                <div class="form-group"><label class="label">Nome *</label><input class="input" name="name" required maxlength="100"></div>
                <button class="btn btn-primary btn-block">+ Adicionar</button>
            </form>
        </div>
    </div>

    <div class="card lg:col-span-2">
        <div class="card-header">Categorias</div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Nome</th><th>Status</th><th class="text-right">Ações</th></tr></thead>
                <tbody>
                <?php if (empty($categories)): ?>
                    <tr><td colspan="3" class="text-center text-muted p-4">Nenhuma categoria.</td></tr>
                <?php else: foreach ($categories as $c): ?>
                    <tr>
                        <td>
                            <form method="post" action="<?= $e(Url::to('/categorias/' . $c['id'])) ?>" class="flex gap-2 items-center">
                                <?= Csrf::field() ?>
                                <input class="input" name="name" value="<?= $e($c['name']) ?>" style="max-width:220px">
                                <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="active" value="1" <?= (int) $c['active'] ? 'checked' : '' ?>> Ativo</label>
                                <button class="btn btn-outline btn-sm">💾</button>
                            </form>
                        </td>
                        <td><?= (int) $c['active'] ? '<span class="badge badge-success">Ativa</span>' : '<span class="badge badge-muted">Inativa</span>' ?></td>
                        <td class="text-right">
                            <form method="post" action="<?= $e(Url::to('/categorias/' . $c['id'] . '/excluir')) ?>" data-confirm="Excluir categoria?">
                                <?= Csrf::field() ?>
                                <button class="btn btn-danger btn-sm">🗑</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
