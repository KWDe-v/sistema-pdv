<?php
/**
 * Layout principal da aplicação.
 *
 * @var string $content
 * @var string $_title
 * @var array<string,mixed>|null $_auth
 * @var array<string,array<int,string>> $_flash
 */
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;

$e = fn ($v) => View::e($v);
$uri = $_SERVER['REQUEST_URI'] ?? '';
$active = fn (string $path): string => str_contains($uri, $path) ? 'active' : '';
$role = Auth::role();
$bare = $_bare ?? false;
$isPdv = $_pdv ?? false;
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($_title ?? 'PDV') ?></title>
    <meta name="base-url" content="<?= $e(Url::base()) ?>">
    <?= Csrf::metaTag() ?>
    <link rel="stylesheet" href="<?= $e(Url::asset('css/tailwind.min.css')) ?>">
    <link rel="stylesheet" href="<?= $e(Url::asset('css/app.css')) ?>">
    <script>
        // Aplica o tema antes da renderização para evitar "flash".
        (function () {
            var t = localStorage.getItem('pdv-theme');
            if (!t) t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
</head>
<body>
<?php if ($bare): ?>
    <?= $content ?>
<?php else: ?>
<div class="app-shell">
    <div class="sidebar-overlay"></div>
    <aside class="sidebar">
        <div class="sidebar-brand">🧾 <span>PDV</span></div>
        <nav class="sidebar-nav">
            <a href="<?= $e(Url::to('/dashboard')) ?>" class="nav-link <?= $active('/dashboard') ?>"><span class="icon">📊</span> Dashboard</a>
            <a href="<?= $e(Url::to('/pdv')) ?>" class="nav-link <?= $active('/pdv') ?>"><span class="icon">🛒</span> Frente de Caixa</a>
            <a href="<?= $e(Url::to('/caixa')) ?>" class="nav-link <?= $active('/caixa') ?>"><span class="icon">💰</span> Caixa</a>
            <a href="<?= $e(Url::to('/vendas')) ?>" class="nav-link <?= $active('/vendas') ?>"><span class="icon">🧾</span> Vendas</a>

            <?php if (Auth::hasRole('admin', 'manager')): ?>
                <div class="nav-section">Cadastros</div>
                <a href="<?= $e(Url::to('/produtos')) ?>" class="nav-link <?= $active('/produtos') ?>"><span class="icon">📦</span> Produtos</a>
                <a href="<?= $e(Url::to('/categorias')) ?>" class="nav-link <?= $active('/categorias') ?>"><span class="icon">🏷️</span> Categorias</a>
                <a href="<?= $e(Url::to('/estoque')) ?>" class="nav-link <?= $active('/estoque') ?>"><span class="icon">📊</span> Estoque</a>
                <a href="<?= $e(Url::to('/fornecedores')) ?>" class="nav-link <?= $active('/fornecedores') ?>"><span class="icon">🚚</span> Fornecedores</a>
            <?php endif; ?>

            <a href="<?= $e(Url::to('/clientes')) ?>" class="nav-link <?= $active('/clientes') ?>"><span class="icon">👥</span> Clientes</a>

            <?php if (Auth::hasRole('admin', 'manager')): ?>
                <a href="<?= $e(Url::to('/relatorios')) ?>" class="nav-link <?= $active('/relatorios') ?>"><span class="icon">📈</span> Relatórios</a>
            <?php endif; ?>

            <?php if (Auth::is('admin')): ?>
                <div class="nav-section">Administração</div>
                <a href="<?= $e(Url::to('/usuarios')) ?>" class="nav-link <?= $active('/usuarios') ?>"><span class="icon">🔐</span> Usuários</a>
                <a href="<?= $e(Url::to('/configuracoes')) ?>" class="nav-link <?= $active('/configuracoes') ?>"><span class="icon">⚙️</span> Configurações</a>
                <a href="<?= $e(Url::to('/auditoria')) ?>" class="nav-link <?= $active('/auditoria') ?>"><span class="icon">📜</span> Auditoria</a>
            <?php endif; ?>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="menu-btn">☰</button>
            <strong class="text-lg"><?= $e($_title ?? 'PDV') ?></strong>
            <div class="ml-auto flex items-center gap-3">
                <button class="theme-toggle" data-theme-toggle title="Alternar tema"><span data-theme-icon>🌙</span></button>
                <div class="dropdown">
                    <button class="btn btn-ghost" data-dropdown="user-menu">
                        👤 <?= $e($_auth['name'] ?? '') ?> ▾
                    </button>
                    <div class="dropdown-menu" id="user-menu">
                        <div class="px-3 py-2 text-xs text-muted border-b">
                            <?= $e($_auth['email'] ?? '') ?><br>
                            <span class="badge badge-muted mt-1"><?= $e(ucfirst((string) $role)) ?></span>
                        </div>
                        <a href="<?= $e(Url::to('/perfil')) ?>" class="dropdown-item">⚙️ Meu Perfil</a>
                        <form method="post" action="<?= $e(Url::to('/logout')) ?>">
                            <?= Csrf::field() ?>
                            <button type="submit" class="dropdown-item">🚪 Sair</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="<?= $isPdv ? '' : 'content' ?>">
            <?php foreach ($_flash ?? [] as $type => $messages): ?>
                <?php foreach ($messages as $msg): ?>
                    <div class="alert alert-<?= $type === 'error' ? 'danger' : $e($type) ?>" data-auto-dismiss><?= $e($msg) ?></div>
                <?php endforeach; ?>
            <?php endforeach; ?>

            <?= $content ?>
        </main>
    </div>
</div>
<?php endif; ?>

<script src="<?= $e(Url::asset('js/theme.js')) ?>"></script>
<script src="<?= $e(Url::asset('js/app.js')) ?>"></script>
<?php foreach (($_scripts ?? []) as $script): ?>
    <script src="<?= $e(Url::asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
<?= $_inlineScript ?? '' ?>
</body>
</html>
