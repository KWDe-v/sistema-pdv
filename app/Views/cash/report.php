<?php
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $session @var array $movements @var float $expected @var array $company */
$typeLabels = ['opening'=>'Abertura','sale'=>'Venda','sangria'=>'Sangria','suprimento'=>'Suprimento','reforco'=>'Reforço','retirada'=>'Retirada','adjust'=>'Ajuste'];
?>
<!doctype html>
<html lang="pt-br" data-theme="light">
<head>
    <meta charset="utf-8">
    <title>Relatório de Caixa #<?= (int) $session['id'] ?></title>
    <link rel="stylesheet" href="<?= $e(Url::asset('css/tailwind.min.css')) ?>">
    <link rel="stylesheet" href="<?= $e(Url::asset('css/print.css')) ?>">
</head>
<body style="background:#fff">
<div class="no-print" style="text-align:center;padding:1rem">
    <button class="btn btn-primary" onclick="window.print()">🖨️ Imprimir</button>
    <button class="btn btn-outline" onclick="window.close()">Fechar</button>
</div>
<div class="receipt size-a4 receipt-page">
    <div class="center bold lg"><?= $e($company['company_name'] ?? 'Empresa') ?></div>
    <div class="center">Relatório de Caixa #<?= (int) $session['id'] ?></div>
    <hr>
    <div class="row"><span>Operador:</span><span><?= $e($session['user_id']) ?></span></div>
    <div class="row"><span>Abertura:</span><span><?= Format::date($session['opened_at']) ?></span></div>
    <div class="row"><span>Fechamento:</span><span><?= Format::date($session['closed_at']) ?></span></div>
    <div class="row"><span>Valor inicial:</span><span><?= Format::money($session['opening_amount']) ?></span></div>
    <hr>
    <table style="width:100%">
        <thead><tr><th align="left">Hora</th><th align="left">Tipo</th><th align="right">Valor</th></tr></thead>
        <tbody>
        <?php foreach ($movements as $m): ?>
            <tr>
                <td><?= Format::date($m['created_at'], 'H:i') ?></td>
                <td><?= $e($typeLabels[$m['type']] ?? $m['type']) ?></td>
                <td align="right"><?= $m['direction'] === 'out' ? '-' : '+' ?><?= Format::money($m['amount']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <hr>
    <div class="row bold"><span>Valor Esperado:</span><span><?= Format::money($session['expected_amount'] ?? $expected) ?></span></div>
    <?php if ($session['closing_amount'] !== null): ?>
        <div class="row"><span>Valor Informado:</span><span><?= Format::money($session['closing_amount']) ?></span></div>
        <div class="row bold"><span>Diferença:</span><span><?= Format::money($session['difference'] ?? 0) ?></span></div>
    <?php endif; ?>
</div>
</body>
</html>
