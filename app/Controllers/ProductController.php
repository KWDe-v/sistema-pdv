<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Csv;
use App\Helpers\Upload;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;

final class ProductController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): void
    {
        $search = $request->string('q');
        $categoryId = $request->int('category');
        $page = max(1, $request->int('page', 1));
        $order = $request->string('order', 'name ASC');

        $result = (new Product())->paginate($search, $categoryId ?: null, $page, self::PER_PAGE, $order);
        $pages = (int) ceil($result['total'] / self::PER_PAGE);

        $this->render('products/index', [
            '_title'     => 'Produtos',
            'products'   => $result['rows'],
            'total'      => $result['total'],
            'page'       => $page,
            'pages'      => $pages,
            'search'     => $search,
            'order'      => $order,
            'categories' => (new Category())->active(),
            'categoryId' => $categoryId,
        ]);
    }

    public function create(Request $request): void
    {
        $this->render('products/form', [
            '_title'    => 'Novo Produto',
            '_scripts'  => ['products.js'],
            'product'   => null,
            'categories'=> (new Category())->active(),
            'brands'    => (new Brand())->active(),
            'suppliers' => (new Supplier())->active(),
        ]);
    }

    public function edit(Request $request): void
    {
        $product = (new Product())->find((int) $request->param('id'));
        if ($product === null) {
            $this->fail('Produto não encontrado.', 404);
        }
        $this->render('products/form', [
            '_title'    => 'Editar Produto',
            '_scripts'  => ['products.js'],
            'product'   => $product,
            'categories'=> (new Category())->active(),
            'brands'    => (new Brand())->active(),
            'suppliers' => (new Supplier())->active(),
        ]);
    }

    public function store(Request $request): void
    {
        $this->requireCsrf($request);
        $data = $this->validated($request);
        if ($data === null) {
            $this->redirect('/produtos/novo');
        }

        // Upload de imagem (opcional).
        if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? 4) === 0) {
            $up = Upload::image($_FILES['image'], 'products');
            if (!$up['ok']) {
                Session::flash('error', $up['error']);
                $this->redirect('/produtos/novo');
            }
            $data['image'] = $up['file'];
        }

        // Cria com estoque zero e registra o estoque inicial como movimentação
        // (mantém histórico consistente).
        $initialStock = (float) $data['stock'];
        $data['stock'] = 0;

        $model = new Product();
        $id = $model->create($data);

        if ($initialStock != 0.0) {
            (new StockMovement())->move(
                $id,
                'inventario',
                $initialStock,
                (int) Auth::id(),
                'Estoque inicial (cadastro)'
            );
        }

        (new AuditLog())->log((int) Auth::id(), 'product.create', 'product', $id, (string) $data['name'], $request->ip(), $request->userAgent());
        Session::flash('success', 'Produto cadastrado com sucesso.');
        $this->redirect('/produtos');
    }

    public function update(Request $request): void
    {
        $this->requireCsrf($request);
        $id = (int) $request->param('id');
        $product = (new Product())->find($id);
        if ($product === null) {
            $this->fail('Produto não encontrado.', 404);
        }

        $data = $this->validated($request);
        if ($data === null) {
            $this->redirect("/produtos/{$id}/editar");
        }

        if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? 4) === 0) {
            $up = Upload::image($_FILES['image'], 'products');
            if (!$up['ok']) {
                Session::flash('error', $up['error']);
                $this->redirect("/produtos/{$id}/editar");
            }
            Upload::remove($product['image'] ?? null);
            $data['image'] = $up['file'];
        } else {
            unset($data['stock']); // estoque só via ajuste, não pela edição direta
        }

        (new Product())->update($id, $data);
        (new AuditLog())->log((int) Auth::id(), 'product.update', 'product', $id, (string) $data['name'], $request->ip(), $request->userAgent());
        Session::flash('success', 'Produto atualizado com sucesso.');
        $this->redirect('/produtos');
    }

    public function destroy(Request $request): void
    {
        $this->requireCsrf($request);
        $id = (int) $request->param('id');
        (new Product())->delete($id);
        (new AuditLog())->log((int) Auth::id(), 'product.delete', 'product', $id, 'Exclusão lógica', $request->ip(), $request->userAgent());
        Session::flash('success', 'Produto removido.');
        $this->redirect('/produtos');
    }

    public function exportCsv(Request $request): void
    {
        $rows = $this->db->fetchAll(
            "SELECT p.name, p.code, p.sku, p.barcode, c.name AS category, p.unit,
                    p.cost_price, p.price, p.stock, p.stock_min
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL ORDER BY p.name"
        );
        $data = array_map(static fn ($r): array => array_values($r), $rows);
        Csv::download('produtos.csv',
            ['Nome', 'Código', 'SKU', 'Código de Barras', 'Categoria', 'Unidade', 'Custo', 'Preço', 'Estoque', 'Estoque Mín.'],
            $data
        );
    }

    public function importCsv(Request $request): void
    {
        $this->requireCsrf($request);
        if (!isset($_FILES['file']) || ($_FILES['file']['error'] ?? 4) !== 0) {
            Session::flash('error', 'Selecione um arquivo CSV.');
            $this->redirect('/produtos');
        }
        $rows = Csv::read((string) $_FILES['file']['tmp_name']);
        array_shift($rows); // cabeçalho

        $model = new Product();
        $imported = 0;
        foreach ($rows as $row) {
            if (count($row) < 3 || trim($row[0]) === '') {
                continue;
            }
            $model->create([
                'name'       => mb_substr($row[0], 0, 150),
                'code'       => $row[1] ?? null,
                'sku'        => $row[2] ?? null,
                'barcode'    => ($row[3] ?? '') !== '' ? $row[3] : null,
                'unit'       => ($row[5] ?? 'UN') ?: 'UN',
                'cost_price' => (float) str_replace(',', '.', $row[6] ?? '0'),
                'price'      => (float) str_replace(',', '.', $row[7] ?? '0'),
                'stock'      => (float) str_replace(',', '.', $row[8] ?? '0'),
                'stock_min'  => (float) str_replace(',', '.', $row[9] ?? '0'),
                'active'     => 1,
            ]);
            $imported++;
        }
        Session::flash('success', "{$imported} produto(s) importado(s).");
        $this->redirect('/produtos');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function validated(Request $request): ?array
    {
        $input = [
            'name'           => $request->string('name'),
            'description'    => $request->string('description'),
            'code'           => $request->string('code') ?: null,
            'sku'            => $request->string('sku') ?: null,
            'barcode'        => $request->string('barcode') ?: null,
            'category_id'    => $request->int('category_id') ?: null,
            'brand_id'       => $request->int('brand_id') ?: null,
            'supplier_id'    => $request->int('supplier_id') ?: null,
            'unit'           => $request->string('unit', 'UN') ?: 'UN',
            'cost_price'     => $request->float('cost_price'),
            'price'          => $request->float('price'),
            'stock'          => $request->float('stock'),
            'stock_min'      => $request->float('stock_min'),
            'stock_max'      => $request->float('stock_max'),
            'location'       => $request->string('location') ?: null,
            'favorite'       => $request->int('favorite') ? 1 : 0,
            'allow_discount' => $request->int('allow_discount') ? 1 : 0,
            'control_stock'  => $request->int('control_stock') ? 1 : 0,
            'active'         => $request->int('active') ? 1 : 0,
        ];

        $v = Validator::make($input);
        if (!$v->validate([
            'name'  => 'required|max:150',
            'price' => 'required|numeric|minval:0',
            'cost_price' => 'numeric|minval:0',
        ], ['name' => 'Nome', 'price' => 'Preço', 'cost_price' => 'Custo'])) {
            Session::flash('error', $v->firstError());
            return null;
        }

        return $input;
    }
}
