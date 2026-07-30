<?php
use App\Core\Url;
use App\Core\View;
use App\Helpers\Format;
$e = fn ($v) => View::e($v);
/** @var array $sale @var string $size @var array $company */
?>
<!doctype html>
<html lang="pt-br" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprovante #<?= Format::saleNumber((int) $sale['id']) ?></title>
    <link rel="stylesheet" href="<?= $e(Url::asset('css/tailwind.min.css')) ?>">
    <link rel="stylesheet" href="<?= $e(Url::asset('css/print.css')) ?>">
</head>
<body style="background:#f1f5f9">
<div class="no-print" style="text-align:center;padding:1rem;display:flex;gap:.5rem;justify-content:center;flex-wrap:wrap">
    <button class="btn btn-primary" onclick="window.print()">🖨️ Imprimir</button>
    <a class="btn btn-outline" href="?size=58">58mm</a>
    <a class="btn btn-outline" href="?size=80">80mm</a>
    <a class="btn btn-outline" href="?size=a4">A4</a>
    <button class="btn btn-ghost" onclick="window.close()">Fechar</button>
</div>

<div class="receipt-page">
<div class="receipt size-<?= $e($size) ?>">
    <div class="center bold lg"><?= $e($company['company_name'] ?? 'Empresa') ?></div>
    <?php if (!empty($company['company_document'])): ?><div class="center"><?= $e(Format::document($company['company_document'])) ?></div><?php endif; ?>
    <?php if (!empty($company['company_address'])): ?><div class="center muted"><?= $e($company['company_address']) ?></div><?php endif; ?>
    <?php if (!empty($company['company_phone'])): ?><div class="center muted"><?= $e($company['company_phone']) ?></div><?php endif; ?>
    <hr>
    <div class="center bold">CUPOM NÃO FISCAL</div>
    <div class="row"><span>Venda:</span><span>#<?= Format::saleNumber((int) $sale['id']) ?></span></div>
    <div class="row"><span>Data:</span><span><?= Format::date($sale['created_at']) ?></span></div>
    <div class="row"><span>Operador:</span><span><?= $e($sale['user_name']) ?></span></div>
    <div class="row"><span>Cliente:</span><span><?= $e($sale['customer_name'] ?? 'Consumidor Final') ?></span></div>
    <hr>
    <table>
        <tbody>
        <?php foreach ($sale['items'] as $it): ?>
            <tr><td colspan="2" class="item-name"><?= $e($it['description']) ?></td></tr>
            <tr>
                <td class="muted"><?= Format::number((float) $it['quantity'], 0) ?> x <?= Format::money($it['unit_price']) ?><?= (float) $it['discount'] > 0 ? ' (-' . Format::money($it['discount']) . ')' : '' ?></td>
                <td align="right" class="bold"><?= Format::money($it['total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <hr>
    <div class="row"><span>Subtotal:</span><span><?= Format::money($sale['subtotal']) ?></span></div>
    <?php if ((float) $sale['discount'] > 0): ?><div class="row"><span>Desconto:</span><span>- <?= Format::money($sale['discount']) ?></span></div><?php endif; ?>
    <?php if ((float) $sale['addition'] > 0): ?><div class="row"><span>Acréscimo:</span><span>+ <?= Format::money($sale['addition']) ?></span></div><?php endif; ?>
    <div class="row bold lg"><span>TOTAL:</span><span><?= Format::money($sale['total']) ?></span></div>
    <hr>
    <?php foreach ($sale['payments'] as $pay): ?>
        <div class="row"><span><?= $e($pay['method_name']) ?>:</span><span><?= Format::money($pay['amount']) ?></span></div>
    <?php endforeach; ?>
    <div class="row"><span>Valor Pago:</span><span><?= Format::money($sale['paid']) ?></span></div>
    <?php if ((float) $sale['change_amount'] > 0): ?><div class="row bold"><span>Troco:</span><span><?= Format::money($sale['change_amount']) ?></span></div><?php endif; ?>
    <hr>
    <div class="center"><?= $e($company['receipt_message'] ?? 'Obrigado pela preferência!') ?></div>
    <div class="center muted" style="margin-top:6px">PDV — Ponto de Venda</div>
</div>
</div>

<script>
    // Impressão automática opcional ao abrir (comente se não desejar).
    // window.onload = function () { window.print(); };
</script>
</body>
</html>
