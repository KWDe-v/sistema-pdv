<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Category;

final class CategoryController extends Controller
{
    public function index(Request $request): void
    {
        $this->render('categories/index', [
            '_title'     => 'Categorias',
            'categories' => (new Category())->all('name'),
        ]);
    }

    public function store(Request $request): void
    {
        $this->requireCsrf($request);
        $name = $request->string('name');
        if ($name === '') {
            Session::flash('error', 'Informe o nome da categoria.');
            $this->redirect('/categorias');
        }
        (new Category())->create(['name' => mb_substr($name, 0, 100), 'active' => 1]);
        Session::flash('success', 'Categoria criada.');
        $this->redirect('/categorias');
    }

    public function update(Request $request): void
    {
        $this->requireCsrf($request);
        $id = (int) $request->param('id');
        (new Category())->update($id, [
            'name'   => mb_substr($request->string('name'), 0, 100),
            'active' => $request->int('active') ? 1 : 0,
        ]);
        Session::flash('success', 'Categoria atualizada.');
        $this->redirect('/categorias');
    }

    public function destroy(Request $request): void
    {
        $this->requireCsrf($request);
        (new Category())->delete((int) $request->param('id'));
        Session::flash('success', 'Categoria removida.');
        $this->redirect('/categorias');
    }
}
