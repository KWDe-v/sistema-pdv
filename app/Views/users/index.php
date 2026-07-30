<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $users */
$roleLabels = ['admin' => 'Administrador', 'manager' => 'Gerente', 'cashier' => 'Caixa'];
?>
<div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-bold m-0">Usuários</h2>
    <a href="<?= $e(Url::to('/usuarios/novo')) ?>" class="btn btn-primary btn-sm">+ Novo Usuário</a>
</div>
<div class="card"><div class="overflow-x-auto">
    <table class="table table-striped">
        <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Status</th><th>Último acesso</th><th class="text-right">Ações</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td class="font-semibold"><?= $e($u['name']) ?></td>
                <td><?= $e($u['email']) ?></td>
                <td><span class="badge badge-muted"><?= $e($roleLabels[$u['role']] ?? $u['role']) ?></span></td>
                <td><?= (int) $u['active'] ? '<span class="badge badge-success">Ativo</span>' : '<span class="badge badge-danger">Inativo</span>' ?></td>
                <td class="text-sm"><?= Format::date($u['last_login_at']) ?></td>
                <td class="text-right">
                    <a href="<?= $e(Url::to('/usuarios/' . $u['id'] . '/editar')) ?>" class="btn btn-outline btn-sm">✏️</a>
                    <form method="post" action="<?= $e(Url::to('/usuarios/' . $u['id'] . '/excluir')) ?>" style="display:inline" data-confirm="Excluir usuário?">
                        <?= Csrf::field() ?><button class="btn btn-danger btn-sm">🗑</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div></div>
