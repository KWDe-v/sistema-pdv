<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
/** @var array<string,mixed>|null $customer */
$c = $customer;
$val = fn (string $k, $d = '') => $e($c[$k] ?? $d);
$isEdit = $c !== null;
$action = $isEdit ? Url::to('/clientes/' . $c['id']) : Url::to('/clientes');
?>
<div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-bold m-0"><?= $isEdit ? 'Editar Cliente' : 'Novo Cliente' ?></h2>
    <a href="<?= $e(Url::to('/clientes')) ?>" class="btn btn-outline btn-sm">← Voltar</a>
</div>
<form method="post" action="<?= $e($action) ?>">
    <?= Csrf::field() ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="card"><div class="card-header">Dados Pessoais</div><div class="card-body">
            <div class="form-group"><label class="label">Nome *</label><input class="input" name="name" required value="<?= $val('name') ?>"></div>
            <div class="grid grid-cols-2 gap-3">
                <div class="form-group"><label class="label">CPF/CNPJ</label><input class="input" name="document" value="<?= $val('document') ?>"></div>
                <div class="form-group"><label class="label">Nascimento</label><input class="input" type="date" name="birthdate" value="<?= $val('birthdate') ?>"></div>
                <div class="form-group"><label class="label">E-mail</label><input class="input" type="email" name="email" value="<?= $val('email') ?>"></div>
                <div class="form-group"><label class="label">Telefone</label><input class="input" name="phone" value="<?= $val('phone') ?>"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="form-group"><label class="label">Limite de Crédito (R$)</label><input class="input" type="number" step="0.01" name="credit_limit" value="<?= $val('credit_limit', '0') ?>"></div>
                <div class="form-group"><label class="label">&nbsp;</label>
                    <label class="flex items-center gap-2" style="padding-top:.6rem"><input type="checkbox" name="active" value="1" <?= ($c['active'] ?? 1) ? 'checked' : '' ?>> Ativo</label></div>
            </div>
            <div class="form-group"><label class="label">Observações</label><textarea class="textarea" name="notes"><?= $val('notes') ?></textarea></div>
        </div></div>

        <div class="card"><div class="card-header">Endereço</div><div class="card-body">
            <div class="form-group"><label class="label">CEP</label>
                <div class="flex gap-2">
                    <input class="input" id="cep" name="zipcode" value="<?= $val('zipcode') ?>" placeholder="00000-000">
                    <button type="button" class="btn btn-outline" id="btn-cep">🔍 Buscar</button>
                </div>
            </div>
            <div class="form-group"><label class="label">Endereço</label><input class="input" id="address" name="address" value="<?= $val('address') ?>"></div>
            <div class="grid grid-cols-2 gap-3">
                <div class="form-group"><label class="label">Número</label><input class="input" name="number" value="<?= $val('number') ?>"></div>
                <div class="form-group"><label class="label">Complemento</label><input class="input" id="complement" name="complement" value="<?= $val('complement') ?>"></div>
            </div>
            <div class="form-group"><label class="label">Bairro</label><input class="input" id="district" name="district" value="<?= $val('district') ?>"></div>
            <div class="grid grid-cols-2 gap-3">
                <div class="form-group"><label class="label">Cidade</label><input class="input" id="city" name="city" value="<?= $val('city') ?>"></div>
                <div class="form-group"><label class="label">UF</label><input class="input" id="state" name="state" maxlength="2" value="<?= $val('state') ?>"></div>
            </div>
        </div></div>
    </div>
    <div class="flex gap-2 justify-end mt-4">
        <a href="<?= $e(Url::to('/clientes')) ?>" class="btn btn-outline">Cancelar</a>
        <button class="btn btn-primary">💾 Salvar</button>
    </div>
</form>

<script>
document.getElementById('btn-cep').addEventListener('click', async function () {
    var cep = document.getElementById('cep').value.replace(/\D/g, '');
    if (cep.length !== 8) { PDV.toast('CEP inválido.', 'warning'); return; }
    var res = await PDV.get('ajax/cep/' + cep);
    if (res.ok) {
        document.getElementById('address').value = res.address || '';
        document.getElementById('district').value = res.district || '';
        document.getElementById('city').value = res.city || '';
        document.getElementById('state').value = res.state || '';
    } else {
        PDV.toast(res.message || 'CEP não encontrado.', 'warning');
    }
});
</script>
