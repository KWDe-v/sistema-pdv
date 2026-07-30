<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
/** @var array<string,string> $settings */
$g = fn (string $k, $d = '') => $e($settings[$k] ?? $d);
?>
<h2 class="text-lg font-bold mb-4">Configurações</h2>
<form method="post" action="<?= $e(Url::to('/configuracoes')) ?>" style="max-width:720px">
    <?= Csrf::field() ?>
    <div class="card mb-4"><div class="card-header">Dados da Empresa</div><div class="card-body">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="form-group"><label class="label">Nome da Empresa</label><input class="input" name="company_name" value="<?= $g('company_name') ?>"></div>
            <div class="form-group"><label class="label">CNPJ/CPF</label><input class="input" name="company_document" value="<?= $g('company_document') ?>"></div>
            <div class="form-group"><label class="label">Telefone</label><input class="input" name="company_phone" value="<?= $g('company_phone') ?>"></div>
            <div class="form-group"><label class="label">Endereço</label><input class="input" name="company_address" value="<?= $g('company_address') ?>"></div>
            <div class="form-group"><label class="label">Cidade</label><input class="input" name="company_city" value="<?= $g('company_city') ?>"></div>
            <div class="form-group"><label class="label">UF</label><input class="input" name="company_state" maxlength="2" value="<?= $g('company_state') ?>"></div>
        </div>
    </div></div>

    <div class="card mb-4"><div class="card-header">Venda e Comprovante</div><div class="card-body">
        <div class="form-group"><label class="label">Limite de Desconto (%)</label><input class="input" type="number" step="0.01" min="0" max="100" name="max_discount_percent" value="<?= $g('max_discount_percent', '20') ?>"></div>
        <div class="form-group"><label class="label">Mensagem do Comprovante</label><textarea class="textarea" name="receipt_message"><?= $g('receipt_message') ?></textarea></div>
    </div></div>

    <div class="flex justify-end"><button class="btn btn-primary">💾 Salvar Configurações</button></div>
</form>
