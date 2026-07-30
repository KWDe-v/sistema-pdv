<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Model base com operações CRUD comuns usando prepared statements.
 *
 * Protege contra mass assignment através da lista $fillable.
 */
abstract class Model
{
    protected string $table = '';
    protected string $primaryKey = 'id';

    /** @var array<int, string> Campos permitidos para escrita em massa. */
    protected array $fillable = [];

    /** Se true, exclusão é lógica (coluna deleted_at). */
    protected bool $softDelete = false;

    protected Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?";
        if ($this->softDelete) {
            $sql .= " AND deleted_at IS NULL";
        }
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(string $orderBy = null): array
    {
        $sql = "SELECT * FROM `{$this->table}`";
        if ($this->softDelete) {
            $sql .= " WHERE deleted_at IS NULL";
        }
        if ($orderBy !== null) {
            $sql .= " ORDER BY {$orderBy}";
        }
        return $this->db->fetchAll($sql);
    }

    /**
     * Filtra apenas os campos permitidos (mass assignment protection).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function filterFillable(array $data): array
    {
        if ($this->fillable === []) {
            return $data;
        }
        return array_intersect_key($data, array_flip($this->fillable));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $data = $this->filterFillable($data);
        if ($data === []) {
            throw new \InvalidArgumentException('Nenhum campo válido para inserir.');
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $sql = sprintf(
            "INSERT INTO `%s` (`%s`) VALUES (%s)",
            $this->table,
            implode('`, `', $columns),
            implode(', ', $placeholders)
        );
        $this->db->execute($sql, array_values($data));
        return $this->db->insertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): int
    {
        $data = $this->filterFillable($data);
        if ($data === []) {
            return 0;
        }

        $sets = array_map(static fn (string $c): string => "`{$c}` = ?", array_keys($data));
        $sql = sprintf(
            "UPDATE `%s` SET %s WHERE `%s` = ?",
            $this->table,
            implode(', ', $sets),
            $this->primaryKey
        );
        $params = array_values($data);
        $params[] = $id;
        return $this->db->execute($sql, $params);
    }

    public function delete(int $id): int
    {
        if ($this->softDelete) {
            $sql = "UPDATE `{$this->table}` SET deleted_at = NOW() WHERE `{$this->primaryKey}` = ?";
            return $this->db->execute($sql, [$id]);
        }
        $sql = "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?";
        return $this->db->execute($sql, [$id]);
    }

    public function count(string $where = '', array $params = []): int
    {
        $sql = "SELECT COUNT(*) FROM `{$this->table}`";
        $conds = [];
        if ($this->softDelete) {
            $conds[] = 'deleted_at IS NULL';
        }
        if ($where !== '') {
            $conds[] = $where;
        }
        if ($conds !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conds);
        }
        return (int) $this->db->scalar($sql, $params);
    }
}
