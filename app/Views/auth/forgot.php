<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
$e = fn ($v) => View::e($v);
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="card">
            <div class="card-body">
                <div class="text-center mb-4">
                    <div style="font-size:2.5rem">🔑</div>
                    <h1 class="text-xl font-bold">Recuperar senha</h1>
                    <p class="text-muted text-sm">Informe seu e-mail. O administrador poderá redefinir sua senha.</p>
                </div>
                <?php foreach ($_flash ?? [] as $type => $messages): ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="alert alert-<?= $type === 'error' ? 'danger' : $e($type) ?>"><?= $e($msg) ?></div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <form method="post" action="<?= $e(Url::to('/forgot')) ?>">
                    <?= Csrf::field() ?>
                    <div class="form-group">
                        <label class="label" for="email">E-mail</label>
                        <input class="input" type="email" id="email" name="email" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Enviar</button>
                </form>
                <div class="text-center mt-4">
                    <a href="<?= $e(Url::to('/login')) ?>" class="text-sm text-primary">Voltar ao login</a>
                </div>
            </div>
        </div>
    </div>
</div>
