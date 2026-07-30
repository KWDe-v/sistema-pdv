<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class PaymentMethod extends Model
{
    protected string $table = 'payment_methods';
    protected array $fillable = ['name', 'code', 'change_allowed', 'active', 'sort'];

    /** @return array<int, array<string, mixed>> */
    public function active(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM payment_methods WHERE active = 1 ORDER BY sort, name"
        );
    }
}
