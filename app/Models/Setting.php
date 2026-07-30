<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Setting
{
    private Database $db;

    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    /** @return array<string, string> */
    public function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $rows = $this->db->fetchAll("SELECT skey, svalue FROM settings");
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['skey']] = (string) ($row['svalue'] ?? '');
        }
        return self::$cache = $out;
    }

    public function get(string $key, string $default = ''): string
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, string $value): void
    {
        $this->db->execute(
            "INSERT INTO settings (skey, svalue) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)",
            [$key, $value]
        );
        self::$cache = null;
    }
}
