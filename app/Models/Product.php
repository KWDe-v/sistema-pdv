<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Product extends Model
{
    protected string $table = 'products';
    protected bool $softDelete = true;
    protected array $fillable = [
        'name', 'description', 'code', 'sku', 'barcode', 'category_id',
        'brand_id', 'supplier_id', 'unit', 'cost_price', 'price', 'stock',
        'stock_min', 'stock_max', 'location', 'image', 'favorite',
        'allow_discount', 'control_stock', 'active',
    ];

    /**
     * Busca paginada com filtros.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginate(string $search, ?int $categoryId, int $page, int $perPage, string $orderBy = 'name ASC'): array
    {
        $where = ['p.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = '(p.name LIKE ? OR p.code LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($categoryId !== null && $categoryId > 0) {
            $where[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }

        $whereSql = implode(' AND ', $where);
        $allowedOrder = ['name ASC', 'name DESC', 'price ASC', 'price DESC', 'stock ASC', 'stock DESC'];
        if (!in_array($orderBy, $allowedOrder, true)) {
            $orderBy = 'name ASC';
        }

        $total = (int) $this->db->scalar("SELECT COUNT(*) FROM products p WHERE {$whereSql}", $params);

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT p.*, c.name AS category_name, b.name AS brand_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN brands b ON b.id = p.brand_id
                WHERE {$whereSql}
                ORDER BY p.{$orderBy}
                LIMIT {$perPage} OFFSET {$offset}";
        $rows = $this->db->fetchAll($sql, $params);

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Busca para o PDV (nome, código, sku ou código de barras).
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(string $term, int $limit = 20): array
    {
        $like = '%' . $term . '%';
        return $this->db->fetchAll(
            "SELECT id, name, code, sku, barcode, price, stock, unit, allow_discount, control_stock, image
             FROM products
             WHERE deleted_at IS NULL AND active = 1
               AND (name LIKE ? OR code LIKE ? OR sku LIKE ? OR barcode = ?)
             ORDER BY name LIMIT ?",
            [$like, $like, $like, $term, $limit]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByBarcode(string $barcode): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM products WHERE barcode = ? AND deleted_at IS NULL AND active = 1 LIMIT 1",
            [$barcode]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function favorites(int $limit = 24): array
    {
        return $this->db->fetchAll(
            "SELECT id, name, code, price, stock, unit, image
             FROM products
             WHERE deleted_at IS NULL AND active = 1 AND favorite = 1
             ORDER BY name LIMIT ?",
            [$limit]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lowStock(): array
    {
        return $this->db->fetchAll(
            "SELECT id, name, stock, stock_min, unit
             FROM products
             WHERE deleted_at IS NULL AND active = 1 AND control_stock = 1
               AND stock <= stock_min AND stock > 0
             ORDER BY stock ASC"
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function outOfStock(): array
    {
        return $this->db->fetchAll(
            "SELECT id, name, stock, unit
             FROM products
             WHERE deleted_at IS NULL AND active = 1 AND control_stock = 1 AND stock <= 0
             ORDER BY name"
        );
    }
}
