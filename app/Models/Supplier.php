<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Supplier extends Model
{
    protected string $table = 'suppliers';
    protected bool $softDelete = true;
    protected array $fillable = [
        'name', 'document', 'email', 'phone', 'contact',
        'address', 'city', 'state', 'notes', 'active',
    ];

    /** @return array<int, array<string, mixed>> */
    public function active(): array
    {
        return $this->db->fetchAll(
            "SELECT id, name FROM suppliers WHERE deleted_at IS NULL AND active = 1 ORDER BY name"
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function searchList(string $search): array
    {
        if ($search === '') {
            return $this->db->fetchAll(
                "SELECT * FROM suppliers WHERE deleted_at IS NULL ORDER BY name LIMIT 200"
            );
        }
        $like = '%' . $search . '%';
        return $this->db->fetchAll(
            "SELECT * FROM suppliers WHERE deleted_at IS NULL AND (name LIKE ? OR document LIKE ?)
             ORDER BY name LIMIT 200",
            [$like, $like]
        );
    }
}
