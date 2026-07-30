<?php
/** @var int $code @var string $title */
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
?>
<!doctype html>
<html lang="pt-br" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= (int) $code ?> — <?= $e($title) ?></title>
    <link rel="stylesheet" href="<?= $e(Url::asset('css/tailwind.min.css')) ?>">
    <script>(function(){var t=localStorage.getItem('pdv-theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>
</head>
<body>
<div class="min-h-screen flex items-center justify-center p-4">
    <div class="card text-center" style="max-width:440px">
        <div class="card-body">
            <div class="text-4xl font-bold text-primary" style="font-size:5rem"><?= (int) $code ?></div>
            <h1 class="text-xl font-bold mb-2"><?= $e($title) ?></h1>
            <p class="text-muted mb-4">
                <?php
                echo match ((int) $code) {
                    403 => 'Você não tem permissão para acessar esta página.',
                    404 => 'A página que você procura não foi encontrada.',
                    405 => 'Método não permitido para este recurso.',
                    default => 'Ocorreu um erro ao processar sua solicitação.',
                };
                ?>
            </p>
            <a href="<?= $e(Url::to('/dashboard')) ?>" class="btn btn-primary">Voltar ao início</a>
        </div>
    </div>
</div>
</body>
</html>
