<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class AuditLog
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    public function log(
        ?int $userId,
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $details = null,
        ?string $ip = null,
        ?string $ua = null
    ): void {
        $this->db->execute(
            "INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$userId, $action, $entity, $entityId, $details, $ip, $ua]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function recent(int $limit = 100): array
    {
        return $this->db->fetchAll(
            "SELECT a.*, u.name AS user_name FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC LIMIT ?",
            [$limit]
        );
    }
}
