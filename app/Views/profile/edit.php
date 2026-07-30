<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array<string,mixed>|null $user */
$roleLabels = ['admin' => 'Administrador', 'manager' => 'Gerente', 'cashier' => 'Caixa'];
?>
<h2 class="text-lg font-bold mb-4">Meu Perfil</h2>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4" style="max-width:820px">
    <div class="card"><div class="card-header">Dados</div><div class="card-body">
        <div class="text-muted text-sm">Nome</div><div class="font-semibold mb-2"><?= $e($user['name'] ?? '') ?></div>
        <div class="text-muted text-sm">E-mail</div><div class="font-semibold mb-2"><?= $e($user['email'] ?? '') ?></div>
        <div class="text-muted text-sm">Perfil</div><div class="mb-2"><span class="badge badge-muted"><?= $e($roleLabels[$user['role'] ?? ''] ?? '') ?></span></div>
        <div class="text-muted text-sm">Último acesso</div><div class="font-semibold"><?= Format::date($user['last_login_at'] ?? null) ?></div>
        <?php if (!empty($user['last_login_ip'])): ?>
            <div class="text-muted text-sm mt-2">IP do último acesso</div><div class="text-sm"><?= $e($user['last_login_ip']) ?></div>
        <?php endif; ?>
    </div></div>

    <div class="card"><div class="card-header">Alterar Senha</div><div class="card-body">
        <form method="post" action="<?= $e(Url::to('/perfil/senha')) ?>">
            <?= Csrf::field() ?>
            <div class="form-group"><label class="label">Senha atual</label><input class="input" type="password" name="current_password" required></div>
            <div class="form-group"><label class="label">Nova senha</label><input class="input" type="password" name="new_password" required minlength="6"></div>
            <div class="form-group"><label class="label">Confirmar nova senha</label><input class="input" type="password" name="confirm_password" required minlength="6"></div>
            <button class="btn btn-primary btn-block">Alterar Senha</button>
        </form>
    </div></div>
</div>
