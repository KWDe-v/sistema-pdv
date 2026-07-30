<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\User;

final class AuthController extends Controller
{
    public function redirectRoot(Request $request): void
    {
        Response::redirect(Auth::check() ? '/dashboard' : '/login');
    }

    public function showLogin(Request $request): void
    {
        $this->render('auth/login', ['_title' => 'Entrar', '_bare' => true]);
    }

    public function login(Request $request): void
    {
        $this->requireCsrf($request);

        $email = strtolower($request->string('email'));
        $password = $request->string('password');
        $ip = $request->ip();

        $attempts = new LoginAttempt();
        $maxAttempts = (int) Config::get('app.login_max_attempts', 5);
        $lockMinutes = (int) Config::get('app.login_lockout_minutes', 15);

        // Bloqueio por IP (força bruta).
        if ($attempts->recentFailures($ip, $lockMinutes) >= $maxAttempts * 2) {
            Session::flash('error', 'Muitas tentativas. Tente novamente mais tarde.');
            Response::redirect('/login');
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        // Mensagem genérica para não revelar existência de e-mail.
        $genericFail = function () use ($attempts, $email, $ip): never {
            $attempts->record($email, $ip, false);
            Session::flash('error', 'E-mail ou senha inválidos.');
            Response::redirect('/login');
        };

        if ($user === null) {
            $genericFail();
        }

        if ((int) $user['active'] !== 1) {
            Session::flash('error', 'Usuário inativo. Contate o administrador.');
            Response::redirect('/login');
        }

        if ($userModel->isLocked($user)) {
            Session::flash('error', 'Conta temporariamente bloqueada por tentativas inválidas.');
            Response::redirect('/login');
        }

        if (!password_verify($password, (string) $user['password'])) {
            $userModel->incrementAttempts((int) $user['id'], $maxAttempts, $lockMinutes);
            $genericFail();
        }

        // Reidrata hash se o algoritmo mudou.
        if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
            $userModel->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        Auth::login($user);
        $userModel->registerLoginSuccess((int) $user['id'], $ip, $request->userAgent());
        $attempts->record($email, $ip, true);
        (new AuditLog())->log((int) $user['id'], 'auth.login', 'user', (int) $user['id'], 'Login efetuado', $ip, $request->userAgent());

        $intended = Session::get('_intended', '/dashboard');
        Session::forget('_intended');
        Response::redirect(is_string($intended) ? $intended : '/dashboard');
    }

    public function logout(Request $request): void
    {
        $this->requireCsrf($request);
        $id = Auth::id();
        (new AuditLog())->log($id, 'auth.logout', 'user', $id, 'Logout', $request->ip(), $request->userAgent());
        Auth::logout();
        Response::redirect('/login');
    }

    public function showForgot(Request $request): void
    {
        $this->render('auth/forgot', ['_title' => 'Recuperar senha', '_bare' => true]);
    }

    public function forgot(Request $request): void
    {
        $this->requireCsrf($request);
        // Em hospedagem compartilhada o envio de e-mail é opcional.
        // Geramos um token e o registramos; o administrador redefine a senha.
        $email = strtolower($request->string('email'));
        $user = (new User())->findByEmail($email);
        if ($user !== null) {
            $token = bin2hex(random_bytes(16));
            $this->db->execute(
                "UPDATE users SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?",
                [$token, (int) $user['id']]
            );
        }
        // Mensagem genérica sempre.
        Session::flash('success', 'Se o e-mail existir, o administrador poderá redefinir a senha.');
        Response::redirect('/login');
    }
}
