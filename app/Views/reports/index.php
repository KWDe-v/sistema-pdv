<?php
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
/** @var array<string,string> $reports */
$groups = [
    'Vendas' => ['vendas-periodo', 'vendas-operador', 'vendas-produto', 'vendas-categoria', 'pagamentos', 'descontos', 'cancelamentos'],
    'Caixa' => ['caixa'],
    'Estoque' => ['estoque-atual', 'estoque-baixo', 'estoque-sem', 'movimentacoes'],
    'Financeiro' => ['contas-pagar', 'contas-receber'],
];
?>
<h2 class="text-lg font-bold mb-4">Relatórios</h2>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <?php foreach ($groups as $group => $types): ?>
        <div class="card">
            <div class="card-header"><?= $e($group) ?></div>
            <div class="card-body flex flex-col gap-2">
                <?php foreach ($types as $t): ?>
                    <a href="<?= $e(Url::to('/relatorios/' . $t)) ?>" class="btn btn-outline btn-sm text-left"><?= $e($reports[$t] ?? $t) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
