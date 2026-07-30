<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\AuditLog;
use App\Models\User;

final class ProfileController extends Controller
{
    public function edit(Request $request): void
    {
        $user = (new User())->find((int) Auth::id());
        $this->render('profile/edit', ['_title' => 'Meu Perfil', 'user' => $user]);
    }

    public function changePassword(Request $request): void
    {
        $this->requireCsrf($request);
        $model = new User();
        $user = $model->find((int) Auth::id());
        if ($user === null) {
            $this->fail('Usuário não encontrado.', 404);
        }

        $current = $request->string('current_password');
        $new = $request->string('new_password');
        $confirm = $request->string('confirm_password');

        if (!password_verify($current, (string) $user['password'])) {
            Session::flash('error', 'Senha atual incorreta.');
            $this->redirect('/perfil');
        }
        if (mb_strlen($new) < 6) {
            Session::flash('error', 'A nova senha deve ter ao menos 6 caracteres.');
            $this->redirect('/perfil');
        }
        if ($new !== $confirm) {
            Session::flash('error', 'A confirmação da senha não confere.');
            $this->redirect('/perfil');
        }

        $model->updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
        (new AuditLog())->log((int) Auth::id(), 'user.password', 'user', (int) $user['id'], 'Senha alterada', $request->ip(), $request->userAgent());
        Session::flash('success', 'Senha alterada com sucesso.');
        $this->redirect('/perfil');
    }
}
