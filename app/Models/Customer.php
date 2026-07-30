<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Customer extends Model
{
    protected string $table = 'customers';
    protected bool $softDelete = true;
    protected array $fillable = [
        'name', 'document', 'email', 'phone', 'birthdate', 'zipcode',
        'address', 'number', 'complement', 'district', 'city', 'state',
        'notes', 'credit_limit', 'active',
    ];

    /** @return array<int, array<string, mixed>> */
    public function search(string $term, int $limit = 20): array
    {
        $like = '%' . $term . '%';
        return $this->db->fetchAll(
            "SELECT id, name, document, phone FROM customers
             WHERE deleted_at IS NULL AND active = 1 AND (name LIKE ? OR document LIKE ?)
             ORDER BY name LIMIT ?",
            [$like, $like, $limit]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function searchList(string $search): array
    {
        if ($search === '') {
            return $this->db->fetchAll(
                "SELECT * FROM customers WHERE deleted_at IS NULL ORDER BY name LIMIT 200"
            );
        }
        $like = '%' . $search . '%';
        return $this->db->fetchAll(
            "SELECT * FROM customers WHERE deleted_at IS NULL AND (name LIKE ? OR document LIKE ? OR phone LIKE ?)
             ORDER BY name LIMIT 200",
            [$like, $like, $like]
        );
    }
}
