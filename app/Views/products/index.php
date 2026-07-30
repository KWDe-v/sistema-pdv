<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $products @var int $total @var int $page @var int $pages @var array $categories */
?>
<div class="flex justify-between items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="text-lg font-bold m-0">Produtos <span class="badge badge-muted"><?= (int) $total ?></span></h2>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a href="<?= $e(Url::to('/produtos/exportar')) ?>" class="btn btn-outline btn-sm">⬇ Exportar CSV</a>
        <button class="btn btn-outline btn-sm" data-dropdown="import-menu">⬆ Importar CSV</button>
        <a href="<?= $e(Url::to('/produtos/novo')) ?>" class="btn btn-primary btn-sm">+ Novo Produto</a>
    </div>
</div>

<div class="dropdown" style="position:relative">
    <div class="dropdown-menu" id="import-menu" style="right:auto;left:0;min-width:320px;padding:1rem">
        <form method="post" action="<?= $e(Url::to('/produtos/importar')) ?>" enctype="multipart/form-data">
            <?= Csrf::field() ?>
            <label class="label">Arquivo CSV (Nome;Código;SKU;Barras;Categoria;Unidade;Custo;Preço;Estoque;Mínimo)</label>
            <input type="file" name="file" accept=".csv" class="input mb-2" required>
            <button class="btn btn-primary btn-sm btn-block">Importar</button>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="grid grid-cols-1 md:grid-cols-4 gap-2">
            <input type="text" name="q" class="input" placeholder="Buscar produto..." value="<?= $e($search) ?>">
            <select name="category" class="select">
                <option value="">Todas as categorias</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $categoryId === (int) $c['id'] ? 'selected' : '' ?>><?= $e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="order" class="select">
                <?php foreach (['name ASC' => 'Nome (A-Z)', 'name DESC' => 'Nome (Z-A)', 'price ASC' => 'Menor preço', 'price DESC' => 'Maior preço', 'stock ASC' => 'Menor estoque', 'stock DESC' => 'Maior estoque'] as $val => $lbl): ?>
                    <option value="<?= $e($val) ?>" <?= $order === $val ? 'selected' : '' ?>><?= $e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary">Filtrar</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="table table-striped">
            <thead>
            <tr>
                <th>Produto</th><th>Código / SKU</th><th>Categoria</th>
                <th class="text-right">Preço</th><th class="text-right">Estoque</th><th class="text-right">Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($products)): ?>
                <tr><td colspan="6" class="text-center text-muted p-4">Nenhum produto encontrado.</td></tr>
            <?php else: foreach ($products as $p): ?>
                <?php $low = (int) $p['control_stock'] === 1 && (float) $p['stock'] <= (float) $p['stock_min']; ?>
                <tr>
                    <td>
                        <div class="font-semibold"><?= $e($p['name']) ?>
                            <?php if ((int) $p['favorite'] === 1): ?><span title="Favorito">⭐</span><?php endif; ?>
                            <?php if ((int) $p['active'] === 0): ?><span class="badge badge-muted">Inativo</span><?php endif; ?>
                        </div>
                        <div class="text-xs text-muted"><?= $e($p['barcode'] ?? '') ?></div>
                    </td>
                    <td class="text-sm"><?= $e($p['code'] ?? '-') ?><br><span class="text-muted"><?= $e($p['sku'] ?? '') ?></span></td>
                    <td class="text-sm"><?= $e($p['category_name'] ?? '-') ?></td>
                    <td class="text-right font-semibold"><?= Format::money($p['price']) ?></td>
                    <td class="text-right">
                        <span class="<?= $low ? 'text-danger font-semibold' : '' ?>"><?= Format::number((float) $p['stock'], 0) ?></span>
                        <span class="text-xs text-muted"><?= $e($p['unit']) ?></span>
                    </td>
                    <td class="text-right">
                        <a href="<?= $e(Url::to('/produtos/' . $p['id'] . '/editar')) ?>" class="btn btn-outline btn-sm">✏️</a>
                        <a href="<?= $e(Url::to('/estoque/' . $p['id'] . '/historico')) ?>" class="btn btn-outline btn-sm" title="Histórico">📊</a>
                        <form method="post" action="<?= $e(Url::to('/produtos/' . $p['id'] . '/excluir')) ?>" style="display:inline" data-confirm="Excluir este produto?">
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

<?php if ($pages > 1): ?>
    <div class="flex gap-1 justify-center mt-4 flex-wrap">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="<?= $e(Url::to('/produtos') . '?page=' . $i . '&q=' . urlencode($search) . '&category=' . (int) $categoryId . '&order=' . urlencode($order)) ?>"
               class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-outline' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>
