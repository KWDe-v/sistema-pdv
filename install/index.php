<?php

declare(strict_types=1);

/**
 * PDV — Instalador Web (opcional).
 *
 * Fluxo: requisitos → banco de dados → administrador → conclusão.
 * Autossuficiente: não depende do framework da aplicação.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$rootPath   = dirname(__DIR__);
$configFile = $rootPath . '/config/database.php';
$lockFile   = $rootPath . '/storage/installed.lock';
$sqlFile    = $rootPath . '/database/pdv.sql';

$assetsBase = '../assets';

// ---------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------
function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

function layout(string $title, string $body): void
{
    global $assetsBase;
    ?>
<!doctype html>
<html lang="pt-br" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalação — <?= e($title) ?></title>
    <link rel="stylesheet" href="<?= e($assetsBase) ?>/css/tailwind.min.css">
    <link rel="stylesheet" href="<?= e($assetsBase) ?>/css/app.css">
</head>
<body>
<div class="min-h-screen flex items-center justify-center p-4">
    <div style="width:100%;max-width:640px">
        <div class="text-center mb-4">
            <div style="font-size:2.5rem">🧾</div>
            <h1 class="text-2xl font-bold">Instalação do PDV</h1>
            <p class="text-muted text-sm"><?= e($title) ?></p>
        </div>
        <div class="card"><div class="card-body"><?= $body ?></div></div>
        <p class="text-center text-xs text-muted mt-4">PDV — Ponto de Venda · Instalador</p>
    </div>
</div>
</body>
</html>
    <?php
}

/**
 * Importa um arquivo SQL usando multi_query.
 */
function importSql(mysqli $mysqli, string $file): array
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        return [false, 'Não foi possível ler o arquivo database/pdv.sql.'];
    }
    try {
        if ($mysqli->multi_query($sql)) {
            do {
                if ($result = $mysqli->store_result()) {
                    $result->free();
                }
            } while ($mysqli->more_results() && $mysqli->next_result());
        }
        if ($mysqli->errno) {
            return [false, 'Erro ao importar SQL: ' . $mysqli->error];
        }
        return [true, 'Banco de dados importado com sucesso.'];
    } catch (\Throwable $ex) {
        return [false, 'Erro ao importar SQL: ' . $ex->getMessage()];
    }
}

// ---------------------------------------------------------------------
// Se já instalado, bloqueia o instalador.
// ---------------------------------------------------------------------
if (file_exists($lockFile)) {
    layout('Concluída', '
        <div class="alert alert-success">✅ O sistema já está instalado.</div>
        <p class="mb-3">Por segurança, <strong>remova a pasta <code>install/</code></strong> do servidor.</p>
        <a href="../" class="btn btn-primary btn-block">Ir para o sistema</a>
    ');
    exit;
}

$step = $_GET['step'] ?? 'requirements';

// ---------------------------------------------------------------------
// PASSO 1 — Requisitos
// ---------------------------------------------------------------------
if ($step === 'requirements') {
    $checks = [
        ['PHP 8.1 ou superior', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION, true],
        ['Extensão MySQLi', extension_loaded('mysqli'), extension_loaded('mysqli') ? 'OK' : 'Ausente', true],
        ['Extensão mbstring', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'OK' : 'Ausente', true],
        ['Extensão JSON', extension_loaded('json'), extension_loaded('json') ? 'OK' : 'Ausente', true],
        ['Extensão fileinfo', extension_loaded('fileinfo'), extension_loaded('fileinfo') ? 'OK' : 'Ausente', false],
        ['Extensão session', extension_loaded('session'), extension_loaded('session') ? 'OK' : 'Ausente', true],
        ['Pasta config/ gravável', is_writable($rootPath . '/config'), is_writable($rootPath . '/config') ? 'OK' : 'Sem permissão', true],
        ['Pasta storage/ gravável', is_writable($rootPath . '/storage'), is_writable($rootPath . '/storage') ? 'OK' : 'Sem permissão', true],
        ['Pasta uploads/ gravável', is_writable($rootPath . '/uploads'), is_writable($rootPath . '/uploads') ? 'OK' : 'Sem permissão', false],
        ['Arquivo database/pdv.sql', file_exists($sqlFile), file_exists($sqlFile) ? 'OK' : 'Ausente', true],
    ];

    $rows = '';
    $blocked = false;
    foreach ($checks as [$label, $ok, $detail, $required]) {
        if (!$ok && $required) { $blocked = true; }
        $icon = $ok ? '✅' : ($required ? '❌' : '⚠️');
        $cls = $ok ? 'text-success' : ($required ? 'text-danger' : 'text-warning');
        $rows .= '<tr><td>' . e($label) . '</td><td class="text-right ' . $cls . '">' . $icon . ' ' . e($detail) . '</td></tr>';
    }

    $button = $blocked
        ? '<div class="alert alert-danger">Corrija os itens obrigatórios (❌) antes de continuar.</div><a href="?step=requirements" class="btn btn-outline btn-block">Verificar novamente</a>'
        : '<a href="?step=database" class="btn btn-primary btn-block">Continuar →</a>';

    layout('Passo 1 de 3 — Requisitos do Servidor',
        '<table class="table mb-4"><tbody>' . $rows . '</tbody></table>' . $button);
    exit;
}

// ---------------------------------------------------------------------
// PASSO 2 — Banco de dados
// ---------------------------------------------------------------------
if ($step === 'database') {
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $host = trim($_POST['host'] ?? 'localhost');
        $port = (int) ($_POST['port'] ?? 3306);
        $database = trim($_POST['database'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $mysqli = new mysqli($host, $username, $password, $database, $port);
            $mysqli->set_charset('utf8mb4');

            // Importa o SQL.
            [$ok, $msg] = importSql($mysqli, $sqlFile);
            if (!$ok) {
                $error = $msg;
            } else {
                // Grava o arquivo de configuração.
                $config = "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n"
                    . "    'host'     => " . var_export($host, true) . ",\n"
                    . "    'port'     => " . $port . ",\n"
                    . "    'database' => " . var_export($database, true) . ",\n"
                    . "    'username' => " . var_export($username, true) . ",\n"
                    . "    'password' => " . var_export($password, true) . ",\n"
                    . "    'charset'  => 'utf8mb4',\n];\n";

                if (@file_put_contents($configFile, $config) === false) {
                    $error = 'Não foi possível gravar config/database.php. Verifique as permissões.';
                } else {
                    header('Location: ?step=admin');
                    exit;
                }
            }
            $mysqli->close();
        } catch (\Throwable $ex) {
            $error = 'Falha na conexão: ' . $ex->getMessage();
        }
    }

    $err = $error ? '<div class="alert alert-danger">' . e($error) . '</div>' : '';
    layout('Passo 2 de 3 — Banco de Dados', $err . '
        <p class="text-muted text-sm mb-4">Informe os dados do banco MySQL já criado no painel da hospedagem. O instalador irá importar as tabelas automaticamente.</p>
        <form method="post">
            <div class="grid grid-cols-2 gap-3">
                <div class="form-group"><label class="label">Host</label><input class="input" name="host" value="' . e($_POST['host'] ?? 'localhost') . '" required></div>
                <div class="form-group"><label class="label">Porta</label><input class="input" name="port" value="' . e($_POST['port'] ?? '3306') . '" required></div>
            </div>
            <div class="form-group"><label class="label">Nome do Banco</label><input class="input" name="database" value="' . e($_POST['database'] ?? '') . '" required></div>
            <div class="form-group"><label class="label">Usuário</label><input class="input" name="username" value="' . e($_POST['username'] ?? '') . '" required></div>
            <div class="form-group"><label class="label">Senha</label><input class="input" type="password" name="password" value=""></div>
            <button class="btn btn-primary btn-block">Testar conexão e importar →</button>
        </form>
    ');
    exit;
}

// ---------------------------------------------------------------------
// PASSO 3 — Administrador
// ---------------------------------------------------------------------
if ($step === 'admin') {
    if (!file_exists($configFile)) {
        header('Location: ?step=database');
        exit;
    }
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $error = 'Preencha nome, e-mail válido e senha com ao menos 6 caracteres.';
        } else {
            $cfg = require $configFile;
            try {
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                $mysqli = new mysqli($cfg['host'], $cfg['username'], $cfg['password'], $cfg['database'], (int) $cfg['port']);
                $mysqli->set_charset('utf8mb4');

                $hash = password_hash($password, PASSWORD_DEFAULT);
                // Atualiza o administrador padrão criado pelo SQL.
                $stmt = $mysqli->prepare(
                    "UPDATE users SET name = ?, email = ?, password = ?, active = 1
                     WHERE role = 'admin' ORDER BY id LIMIT 1"
                );
                $stmt->bind_param('sss', $name, $email, $hash);
                $stmt->execute();
                $stmt->close();

                // Remove usuários de exemplo (gerente/caixa com senha padrão) por segurança.
                $mysqli->query("DELETE FROM users WHERE email IN ('gerente@pdv.local','caixa@pdv.local')");

                $mysqli->close();

                // Cria o arquivo de bloqueio.
                @file_put_contents($lockFile, 'installed ' . date('c'));

                header('Location: ?step=done');
                exit;
            } catch (\Throwable $ex) {
                $error = 'Erro ao configurar o administrador: ' . $ex->getMessage();
            }
        }
    }

    $err = $error ? '<div class="alert alert-danger">' . e($error) . '</div>' : '';
    layout('Passo 3 de 3 — Administrador', $err . '
        <p class="text-muted text-sm mb-4">Crie a conta do administrador. Os usuários de exemplo (gerente/caixa) serão removidos por segurança.</p>
        <form method="post">
            <div class="form-group"><label class="label">Nome</label><input class="input" name="name" value="' . e($_POST['name'] ?? 'Administrador') . '" required></div>
            <div class="form-group"><label class="label">E-mail</label><input class="input" type="email" name="email" value="' . e($_POST['email'] ?? '') . '" required></div>
            <div class="form-group"><label class="label">Senha (mín. 6 caracteres)</label><input class="input" type="password" name="password" required minlength="6"></div>
            <button class="btn btn-primary btn-block">Concluir instalação →</button>
        </form>
    ');
    exit;
}

// ---------------------------------------------------------------------
// Conclusão
// ---------------------------------------------------------------------
if ($step === 'done') {
    layout('Instalação concluída', '
        <div class="alert alert-success">✅ Instalação concluída com sucesso!</div>
        <div class="alert alert-warning">⚠️ Por segurança, <strong>remova a pasta <code>install/</code></strong> do servidor agora.</div>
        <a href="../" class="btn btn-primary btn-block">Acessar o sistema →</a>
    ');
    exit;
}

header('Location: ?step=requirements');
exit;
