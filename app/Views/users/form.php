<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
/** @var array<string,mixed>|null $user */
$u = $user;
$val = fn (string $k, $d = '') => $e($u[$k] ?? $d);
$isEdit = $u !== null;
$action = $isEdit ? Url::to('/usuarios/' . $u['id']) : Url::to('/usuarios');
?>
<div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-bold m-0"><?= $isEdit ? 'Editar Usuário' : 'Novo Usuário' ?></h2>
    <a href="<?= $e(Url::to('/usuarios')) ?>" class="btn btn-outline btn-sm">← Voltar</a>
</div>
<form method="post" action="<?= $e($action) ?>" style="max-width:560px">
    <?= Csrf::field() ?>
    <div class="card"><div class="card-body">
        <div class="form-group"><label class="label">Nome *</label><input class="input" name="name" required value="<?= $val('name') ?>"></div>
        <div class="form-group"><label class="label">E-mail *</label><input class="input" type="email" name="email" <?= $isEdit ? 'value="' . $val('email') . '" readonly' : 'required' ?>></div>
        <div class="form-group"><label class="label">Senha <?= $isEdit ? '(deixe em branco para manter)' : '*' ?></label><input class="input" type="password" name="password" <?= $isEdit ? '' : 'required minlength="6"' ?>></div>
        <div class="form-group"><label class="label">Perfil *</label>
            <select class="select" name="role" required>
                <?php foreach (['admin' => 'Administrador', 'manager' => 'Gerente', 'cashier' => 'Caixa'] as $r => $lbl): ?>
                    <option value="<?= $r ?>" <?= ($u['role'] ?? 'cashier') === $r ? 'selected' : '' ?>><?= $e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <label class="flex items-center gap-2"><input type="checkbox" name="active" value="1" <?= ($u['active'] ?? 1) ? 'checked' : '' ?>> Ativo</label>
    </div></div>
    <div class="flex gap-2 justify-end mt-4">
        <a href="<?= $e(Url::to('/usuarios')) ?>" class="btn btn-outline">Cancelar</a>
        <button class="btn btn-primary">💾 Salvar</button>
    </div>
</form>
