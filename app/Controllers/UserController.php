<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\User;

final class UserController extends Controller
{
    public function index(Request $request): void
    {
        $this->render('users/index', [
            '_title' => 'Usuários',
            'users'  => (new User())->allActive(),
        ]);
    }

    public function create(Request $request): void
    {
        $this->render('users/form', ['_title' => 'Novo Usuário', 'user' => null]);
    }

    public function edit(Request $request): void
    {
        $user = (new User())->find((int) $request->param('id'));
        if ($user === null) {
            $this->fail('Usuário não encontrado.', 404);
        }
        $this->render('users/form', ['_title' => 'Editar Usuário', 'user' => $user]);
    }

    public function store(Request $request): void
    {
        $this->requireCsrf($request);
        $model = new User();

        $email = strtolower($request->string('email'));
        $password = $request->string('password');

        $v = Validator::make([
            'name' => $request->string('name'),
            'email' => $email,
            'password' => $password,
            'role' => $request->string('role'),
        ]);
        if (!$v->validate([
            'name' => 'required|max:120',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,manager,cashier',
        ], ['name' => 'Nome', 'email' => 'E-mail', 'password' => 'Senha', 'role' => 'Perfil'])) {
            Session::flash('error', $v->firstError());
            $this->redirect('/usuarios/novo');
        }

        if ($model->findByEmail($email) !== null) {
            Session::flash('error', 'Já existe um usuário com este e-mail.');
            $this->redirect('/usuarios/novo');
        }

        $id = $model->create([
            'name'     => $request->string('name'),
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role'     => $request->string('role'),
            'active'   => $request->int('active') ? 1 : 0,
        ]);
        (new AuditLog())->log((int) Auth::id(), 'user.create', 'user', $id, $email, $request->ip(), $request->userAgent());
        Session::flash('success', 'Usuário criado.');
        $this->redirect('/usuarios');
    }

    public function update(Request $request): void
    {
        $this->requireCsrf($request);
        $id = (int) $request->param('id');
        $model = new User();
        $user = $model->find($id);
        if ($user === null) {
            $this->fail('Usuário não encontrado.', 404);
        }

        $data = [
            'name'   => $request->string('name'),
            'role'   => $request->string('role'),
            'active' => $request->int('active') ? 1 : 0,
        ];

        $v = Validator::make($data);
        if (!$v->validate(['name' => 'required|max:120', 'role' => 'required|in:admin,manager,cashier'])) {
            Session::flash('error', $v->firstError());
            $this->redirect("/usuarios/{$id}/editar");
        }

        // Evita que o admin remova o próprio acesso.
        if ($id === (int) Auth::id() && ($data['role'] !== 'admin' || $data['active'] !== 1)) {
            Session::flash('error', 'Você não pode alterar seu próprio perfil/status desta forma.');
            $this->redirect("/usuarios/{$id}/editar");
        }

        $model->update($id, $data);

        $password = $request->string('password');
        if ($password !== '') {
            if (mb_strlen($password) < 6) {
                Session::flash('error', 'A nova senha deve ter ao menos 6 caracteres.');
                $this->redirect("/usuarios/{$id}/editar");
            }
            $model->updatePassword($id, password_hash($password, PASSWORD_DEFAULT));
        }

        (new AuditLog())->log((int) Auth::id(), 'user.update', 'user', $id, (string) $data['name'], $request->ip(), $request->userAgent());
        Session::flash('success', 'Usuário atualizado.');
        $this->redirect('/usuarios');
    }

    public function destroy(Request $request): void
    {
        $this->requireCsrf($request);
        $id = (int) $request->param('id');
        if ($id === (int) Auth::id()) {
            Session::flash('error', 'Você não pode excluir o próprio usuário.');
            $this->redirect('/usuarios');
        }
        (new User())->delete($id);
        (new AuditLog())->log((int) Auth::id(), 'user.delete', 'user', $id, 'Exclusão lógica', $request->ip(), $request->userAgent());
        Session::flash('success', 'Usuário removido.');
        $this->redirect('/usuarios');
    }
}
