<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Supplier;

final class SupplierController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->string('q');
        $this->render('suppliers/index', [
            '_title'    => 'Fornecedores',
            'suppliers' => (new Supplier())->searchList($search),
            'search'    => $search,
        ]);
    }

    public function create(Request $request): void
    {
        $this->render('suppliers/form', ['_title' => 'Novo Fornecedor', 'supplier' => null]);
    }

    public function edit(Request $request): void
    {
        $supplier = (new Supplier())->find((int) $request->param('id'));
        if ($supplier === null) {
            $this->fail('Fornecedor não encontrado.', 404);
        }
        $this->render('suppliers/form', ['_title' => 'Editar Fornecedor', 'supplier' => $supplier]);
    }

    public function store(Request $request): void
    {
        $this->requireCsrf($request);
        $data = $this->data($request);
        if ($data === null) {
            $this->redirect('/fornecedores/novo');
        }
        (new Supplier())->create($data);
        Session::flash('success', 'Fornecedor cadastrado.');
        $this->redirect('/fornecedores');
    }

    public function update(Request $request): void
    {
        $this->requireCsrf($request);
        $id = (int) $request->param('id');
        $data = $this->data($request);
        if ($data === null) {
            $this->redirect("/fornecedores/{$id}/editar");
        }
        (new Supplier())->update($id, $data);
        Session::flash('success', 'Fornecedor atualizado.');
        $this->redirect('/fornecedores');
    }

    public function destroy(Request $request): void
    {
        $this->requireCsrf($request);
        (new Supplier())->delete((int) $request->param('id'));
        Session::flash('success', 'Fornecedor removido.');
        $this->redirect('/fornecedores');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function data(Request $request): ?array
    {
        $input = [
            'name'     => $request->string('name'),
            'document' => $request->string('document') ?: null,
            'email'    => $request->string('email') ?: null,
            'phone'    => $request->string('phone') ?: null,
            'contact'  => $request->string('contact') ?: null,
            'address'  => $request->string('address') ?: null,
            'city'     => $request->string('city') ?: null,
            'state'    => mb_substr($request->string('state'), 0, 2) ?: null,
            'notes'    => $request->string('notes') ?: null,
            'active'   => $request->int('active') ? 1 : 0,
        ];
        $v = Validator::make($input);
        if (!$v->validate(['name' => 'required|max:150', 'email' => 'email'], ['name' => 'Nome', 'email' => 'E-mail'])) {
            Session::flash('error', $v->firstError());
            return null;
        }
        return $input;
    }
}
