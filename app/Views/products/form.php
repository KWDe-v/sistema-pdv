<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
/** @var array<string,mixed>|null $product @var array $categories @var array $brands @var array $suppliers */
$p = $product;
$val = fn (string $k, $d = '') => $e($p[$k] ?? $d);
$isEdit = $p !== null;
$action = $isEdit ? Url::to('/produtos/' . $p['id']) : Url::to('/produtos');
$checked = fn (string $k, $default = 1) => (($p[$k] ?? $default)) ? 'checked' : '';
?>
<div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-bold m-0"><?= $isEdit ? 'Editar Produto' : 'Novo Produto' ?></h2>
    <a href="<?= $e(Url::to('/produtos')) ?>" class="btn btn-outline btn-sm">← Voltar</a>
</div>

<form method="post" action="<?= $e($action) ?>" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="card lg:col-span-2">
            <div class="card-header">Dados do Produto</div>
            <div class="card-body">
                <div class="form-group">
                    <label class="label">Nome *</label>
                    <input class="input" name="name" required maxlength="150" value="<?= $val('name') ?>">
                </div>
                <div class="form-group">
                    <label class="label">Descrição</label>
                    <textarea class="textarea" name="description"><?= $val('description') ?></textarea>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    <div class="form-group"><label class="label">Código</label><input class="input" name="code" value="<?= $val('code') ?>"></div>
                    <div class="form-group"><label class="label">SKU</label><input class="input" name="sku" value="<?= $val('sku') ?>"></div>
                    <div class="form-group"><label class="label">Código de Barras</label><input class="input" name="barcode" value="<?= $val('barcode') ?>"></div>
                    <div class="form-group">
                        <label class="label">Categoria</label>
                        <select class="select" name="category_id">
                            <option value="">—</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) ($p['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= $e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="label">Marca</label>
                        <select class="select" name="brand_id">
                            <option value="">—</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= (int) ($p['brand_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>><?= $e($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="label">Fornecedor</label>
                        <select class="select" name="supplier_id">
                            <option value="">—</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?= (int) $s['id'] ?>" <?= (int) ($p['supplier_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= $e($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label class="label">Unidade</label><input class="input" name="unit" value="<?= $val('unit', 'UN') ?>"></div>
                    <div class="form-group"><label class="label">Localização</label><input class="input" name="location" value="<?= $val('location') ?>"></div>
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-4">
            <div class="card">
                <div class="card-header">Preços e Margem</div>
                <div class="card-body">
                    <div class="form-group"><label class="label">Custo (R$)</label><input class="input" type="number" step="0.01" min="0" id="cost_price" name="cost_price" value="<?= $val('cost_price', '0') ?>"></div>
                    <div class="form-group"><label class="label">Preço de Venda (R$) *</label><input class="input" type="number" step="0.01" min="0" id="price" name="price" required value="<?= $val('price', '0') ?>"></div>
                    <div class="flex justify-between"><span class="text-muted">Margem:</span><strong id="margin-display">—</strong></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Estoque</div>
                <div class="card-body">
                    <div class="form-group"><label class="label"><?= $isEdit ? 'Estoque atual (ajuste pelo módulo de estoque)' : 'Estoque inicial' ?></label>
                        <input class="input" type="number" step="0.001" name="stock" value="<?= $val('stock', '0') ?>" <?= $isEdit ? 'readonly' : '' ?>></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="form-group"><label class="label">Mínimo</label><input class="input" type="number" step="0.001" name="stock_min" value="<?= $val('stock_min', '0') ?>"></div>
                        <div class="form-group"><label class="label">Máximo</label><input class="input" type="number" step="0.001" name="stock_max" value="<?= $val('stock_max', '0') ?>"></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Imagem e Opções</div>
                <div class="card-body">
                    <?php if ($isEdit && !empty($p['image'])): ?>
                        <img src="<?= $e(Url::upload($p['image'])) ?>" alt="" style="max-width:100%;border-radius:8px;margin-bottom:.5rem">
                    <?php endif; ?>
                    <input type="file" name="image" id="image" accept="image/*" class="input mb-2">
                    <img id="image-preview" style="display:none;max-width:100%;border-radius:8px;margin-bottom:.5rem">
                    <label class="flex items-center gap-2 mb-2"><input type="checkbox" name="favorite" value="1" <?= $checked('favorite', 0) ?>> Produto favorito (PDV)</label>
                    <label class="flex items-center gap-2 mb-2"><input type="checkbox" name="allow_discount" value="1" <?= $checked('allow_discount') ?>> Permite desconto</label>
                    <label class="flex items-center gap-2 mb-2"><input type="checkbox" name="control_stock" value="1" <?= $checked('control_stock') ?>> Controla estoque</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="active" value="1" <?= $checked('active') ?>> Ativo</label>
                </div>
            </div>
        </div>
    </div>

    <div class="flex gap-2 justify-end mt-4">
        <a href="<?= $e(Url::to('/produtos')) ?>" class="btn btn-outline">Cancelar</a>
        <button type="submit" class="btn btn-primary">💾 Salvar Produto</button>
    </div>
</form>
