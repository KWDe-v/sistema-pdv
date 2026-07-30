<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Brand extends Model
{
    protected string $table = 'brands';
    protected bool $softDelete = true;
    protected array $fillable = ['name', 'active'];

    /** @return array<int, array<string, mixed>> */
    public function active(): array
    {
        return $this->db->fetchAll(
            "SELECT id, name FROM brands WHERE deleted_at IS NULL AND active = 1 ORDER BY name"
        );
    }
}
