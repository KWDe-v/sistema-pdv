<?php
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array<string,mixed>|null $session @var array $favorites @var array $categories @var array $payments */
?>
<div id="pdv-app" class="pdv-layout">
    <!-- Coluna esquerda: busca + produtos -->
    <div class="pdv-left">
        <?php if ($session === null): ?>
            <div class="alert alert-warning">
                ⚠️ Nenhum caixa aberto. <a href="<?= $e(Url::to('/caixa')) ?>" class="font-semibold">Abrir caixa</a> para efetivar vendas.
            </div>
        <?php endif; ?>

        <div class="autocomplete">
            <div class="pdv-search-bar">
                <input id="pdv-search" class="input" autocomplete="off"
                       placeholder="🔍 Buscar por nome, código, SKU ou código de barras... (F2)">
            </div>
            <div class="autocomplete-list" id="pdv-results"></div>
        </div>

        <div class="card pdv-products">
            <div class="card-header flex justify-between items-center">
                <span>Produtos em destaque</span>
                <span class="text-xs text-muted">Clique para adicionar</span>
            </div>
            <div class="card-body">
                <?php if (empty($favorites)): ?>
                    <p class="text-muted text-sm">Nenhum produto favorito. Marque produtos como favoritos no cadastro.</p>
                <?php else: ?>
                    <div class="product-grid">
                        <?php foreach ($favorites as $p): ?>
                            <?php
                            $favJson = json_encode([
                                'id' => (int) $p['id'], 'name' => $p['name'], 'code' => $p['code'] ?? '',
                                'price' => (float) $p['price'], 'stock' => (float) $p['stock'],
                                'control_stock' => 1, 'allow_discount' => 1,
                            ], JSON_UNESCAPED_UNICODE);
                            ?>
                            <div class="product-tile" data-fav='<?= $e($favJson) ?>'>
                                <div class="name truncate"><?= $e($p['name']) ?></div>
                                <div class="price"><?= Format::money($p['price']) ?></div>
                                <div class="stock">Estoque: <?= Format::number((float) $p['stock'], 0) ?> <?= $e($p['unit']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex gap-2 flex-wrap text-xs text-muted">
            <span><span class="kbd">F2</span> Buscar</span>
            <span><span class="kbd">F4</span> Cliente</span>
            <span><span class="kbd">F7</span> Desconto</span>
            <span><span class="kbd">F8</span> Pagamento</span>
            <span><span class="kbd">F9</span> Suspender</span>
            <span><span class="kbd">F10</span> Finalizar</span>
            <span><span class="kbd">ESC</span> Fechar</span>
        </div>
    </div>

    <!-- Coluna direita: carrinho -->
    <div class="pdv-cart">
        <div class="cart-header">
            <div>
                <strong>🛒 Carrinho</strong>
                <span class="badge badge-muted" id="cart-count">0</span>
            </div>
            <button class="btn btn-ghost btn-sm" id="btn-customer" title="Selecionar cliente (F4)">
                👤 <span id="customer-label">Consumidor Final</span>
            </button>
        </div>

        <div class="cart-items" id="cart-items"></div>

        <div class="cart-footer">
            <div class="cart-total-row"><span>Subtotal</span><span id="cart-subtotal">R$ 0,00</span></div>
            <div class="cart-total-row"><span>Desconto</span><span id="cart-discount" class="text-danger">− R$ 0,00</span></div>
            <div class="cart-total-row"><span>Acréscimo</span><span id="cart-addition">+ R$ 0,00</span></div>
            <div class="cart-total-row grand"><span>Total</span><span id="cart-total">R$ 0,00</span></div>

            <div class="grid grid-cols-2 gap-2 mt-3">
                <button class="btn btn-outline btn-sm" id="btn-discount">% Desconto (F7)</button>
                <button class="btn btn-outline btn-sm" id="btn-suspend">⏸ Suspender (F9)</button>
                <button class="btn btn-outline btn-sm" id="btn-suspended-list">📂 Recuperar</button>
                <button class="btn btn-outline btn-sm" id="btn-cancel-sale">🗑 Cancelar</button>
            </div>
            <button class="btn btn-success btn-block btn-lg mt-2" id="btn-finalize" disabled>💳 Finalizar (F10)</button>
        </div>
    </div>
</div>

<script>
    window.PDV_CONFIG = {
        payments: <?= json_encode(array_map(fn ($p) => [
            'id' => (int) $p['id'], 'name' => $p['name'],
            'change_allowed' => (int) $p['change_allowed'],
        ], $payments), JSON_UNESCAPED_UNICODE) ?>,
        maxDiscount: <?= json_encode((float) $maxDiscount) ?>,
        hasSession: <?= $session !== null ? 'true' : 'false' ?>
    };
</script>
