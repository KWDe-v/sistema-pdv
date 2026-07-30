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
                    <div style="font-size:2.5rem">🧾</div>
                    <h1 class="text-2xl font-bold">PDV — Ponto de Venda</h1>
                    <p class="text-muted text-sm">Faça login para continuar</p>
                </div>

                <?php foreach ($_flash ?? [] as $type => $messages): ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="alert alert-<?= $type === 'error' ? 'danger' : $e($type) ?>"><?= $e($msg) ?></div>
                    <?php endforeach; ?>
                <?php endforeach; ?>

                <form method="post" action="<?= $e(Url::to('/login')) ?>">
                    <?= Csrf::field() ?>
                    <div class="form-group">
                        <label class="label" for="email">E-mail</label>
                        <input class="input" type="email" id="email" name="email" required autofocus placeholder="admin@pdv.local">
                    </div>
                    <div class="form-group">
                        <label class="label" for="password">Senha</label>
                        <input class="input" type="password" id="password" name="password" required placeholder="••••••••">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Entrar</button>
                </form>

                <div class="text-center mt-4">
                    <a href="<?= $e(Url::to('/forgot')) ?>" class="text-sm text-primary">Esqueci minha senha</a>
                </div>
            </div>
        </div>
        <div class="text-center mt-4">
            <button class="theme-toggle mx-auto" data-theme-toggle title="Alternar tema"><span data-theme-icon>🌙</span></button>
        </div>
        <p class="text-center text-xs text-muted mt-4">
            Acesso padrão: <strong>admin@pdv.local</strong> / <strong>admin123</strong>
        </p>
    </div>
</div>
