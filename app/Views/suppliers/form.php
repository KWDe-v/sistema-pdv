<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
/** @var array<string,mixed>|null $supplier */
$s = $supplier;
$val = fn (string $k, $d = '') => $e($s[$k] ?? $d);
$isEdit = $s !== null;
$action = $isEdit ? Url::to('/fornecedores/' . $s['id']) : Url::to('/fornecedores');
?>
<div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-bold m-0"><?= $isEdit ? 'Editar Fornecedor' : 'Novo Fornecedor' ?></h2>
    <a href="<?= $e(Url::to('/fornecedores')) ?>" class="btn btn-outline btn-sm">← Voltar</a>
</div>
<form method="post" action="<?= $e($action) ?>">
    <?= Csrf::field() ?>
    <div class="card"><div class="card-body">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="form-group"><label class="label">Nome *</label><input class="input" name="name" required value="<?= $val('name') ?>"></div>
            <div class="form-group"><label class="label">CNPJ/CPF</label><input class="input" name="document" value="<?= $val('document') ?>"></div>
            <div class="form-group"><label class="label">E-mail</label><input class="input" type="email" name="email" value="<?= $val('email') ?>"></div>
            <div class="form-group"><label class="label">Telefone</label><input class="input" name="phone" value="<?= $val('phone') ?>"></div>
            <div class="form-group"><label class="label">Contato</label><input class="input" name="contact" value="<?= $val('contact') ?>"></div>
            <div class="form-group"><label class="label">Endereço</label><input class="input" name="address" value="<?= $val('address') ?>"></div>
            <div class="form-group"><label class="label">Cidade</label><input class="input" name="city" value="<?= $val('city') ?>"></div>
            <div class="form-group"><label class="label">UF</label><input class="input" name="state" maxlength="2" value="<?= $val('state') ?>"></div>
        </div>
        <div class="form-group"><label class="label">Observações</label><textarea class="textarea" name="notes"><?= $val('notes') ?></textarea></div>
        <label class="flex items-center gap-2"><input type="checkbox" name="active" value="1" <?= ($s['active'] ?? 1) ? 'checked' : '' ?>> Ativo</label>
    </div></div>
    <div class="flex gap-2 justify-end mt-4">
        <a href="<?= $e(Url::to('/fornecedores')) ?>" class="btn btn-outline">Cancelar</a>
        <button class="btn btn-primary">💾 Salvar</button>
    </div>
</form>
