<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Customer;

final class CustomerController extends Controller
{
    public function index(Request $request): void
    {
        if (!Auth::can('customers.view')) {
            $this->fail('Acesso negado.', 403);
        }
        $search = $request->string('q');
        $this->render('customers/index', [
            '_title'    => 'Clientes',
            'customers' => (new Customer())->searchList($search),
            'search'    => $search,
        ]);
    }

    public function create(Request $request): void
    {
        $this->guard();
        $this->render('customers/form', ['_title' => 'Novo Cliente', 'customer' => null]);
    }

    public function edit(Request $request): void
    {
        $this->guard();
        $customer = (new Customer())->find((int) $request->param('id'));
        if ($customer === null) {
            $this->fail('Cliente não encontrado.', 404);
        }
        $this->render('customers/form', ['_title' => 'Editar Cliente', 'customer' => $customer]);
    }

    public function store(Request $request): void
    {
        $this->guard();
        $this->requireCsrf($request);
        $data = $this->data($request);
        if ($data === null) {
            $this->redirect('/clientes/novo');
        }
        (new Customer())->create($data);
        Session::flash('success', 'Cliente cadastrado.');
        $this->redirect('/clientes');
    }

    public function update(Request $request): void
    {
        $this->guard();
        $this->requireCsrf($request);
        $id = (int) $request->param('id');
        $data = $this->data($request);
        if ($data === null) {
            $this->redirect("/clientes/{$id}/editar");
        }
        (new Customer())->update($id, $data);
        Session::flash('success', 'Cliente atualizado.');
        $this->redirect('/clientes');
    }

    public function destroy(Request $request): void
    {
        $this->guard();
        $this->requireCsrf($request);
        (new Customer())->delete((int) $request->param('id'));
        Session::flash('success', 'Cliente removido.');
        $this->redirect('/clientes');
    }

    /**
     * Proxy opcional de consulta de CEP (ViaCEP). O formulário funciona
     * normalmente mesmo que esta chamada falhe.
     */
    public function lookupCep(Request $request): void
    {
        $cep = preg_replace('/\D/', '', (string) $request->param('cep')) ?? '';
        if (strlen($cep) !== 8) {
            $this->fail('CEP inválido.', 422);
        }
        $context = stream_context_create(['http' => ['timeout' => 4]]);
        $json = @file_get_contents("https://viacep.com.br/ws/{$cep}/json/", false, $context);
        if ($json === false) {
            $this->json(['ok' => false, 'message' => 'Serviço de CEP indisponível.'], 200);
        }
        $data = json_decode($json, true);
        if (!is_array($data) || isset($data['erro'])) {
            $this->json(['ok' => false, 'message' => 'CEP não encontrado.'], 200);
        }
        $this->json([
            'ok'         => true,
            'address'    => $data['logradouro'] ?? '',
            'district'   => $data['bairro'] ?? '',
            'city'       => $data['localidade'] ?? '',
            'state'      => $data['uf'] ?? '',
            'complement' => $data['complemento'] ?? '',
        ]);
    }

    private function guard(): void
    {
        if (!Auth::can('customers.manage')) {
            $this->fail('Acesso negado.', 403);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function data(Request $request): ?array
    {
        $input = [
            'name'         => $request->string('name'),
            'document'     => preg_replace('/\D/', '', $request->string('document')) ?: null,
            'email'        => $request->string('email') ?: null,
            'phone'        => $request->string('phone') ?: null,
            'birthdate'    => $request->string('birthdate') ?: null,
            'zipcode'      => $request->string('zipcode') ?: null,
            'address'      => $request->string('address') ?: null,
            'number'       => $request->string('number') ?: null,
            'complement'   => $request->string('complement') ?: null,
            'district'     => $request->string('district') ?: null,
            'city'         => $request->string('city') ?: null,
            'state'        => mb_substr($request->string('state'), 0, 2) ?: null,
            'notes'        => $request->string('notes') ?: null,
            'credit_limit' => $request->float('credit_limit'),
            'active'       => $request->int('active') ? 1 : 0,
        ];

        $rules = ['name' => 'required|max:150', 'email' => 'email'];
        if ($input['document'] !== null && $input['document'] !== '') {
            $rules['document'] = 'cpfcnpj';
        }
        $v = Validator::make($input);
        if (!$v->validate($rules, ['name' => 'Nome', 'email' => 'E-mail', 'document' => 'CPF/CNPJ'])) {
            Session::flash('error', $v->firstError());
            return null;
        }
        return $input;
    }
}
