<?php

declare(strict_types=1);

namespace App\Core;

use mysqli;
use mysqli_sql_exception;
use mysqli_stmt;

/**
 * Camada de conexão e consulta usando MySQLi (orientado a objetos)
 * com prepared statements.
 */
final class Database
{
    private static ?Database $instance = null;

    private mysqli $mysqli;

    private function __construct()
    {
        $config = Config::get('database');

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->mysqli = new mysqli(
                (string) ($config['host'] ?? 'localhost'),
                (string) ($config['username'] ?? ''),
                (string) ($config['password'] ?? ''),
                (string) ($config['database'] ?? ''),
                (int) ($config['port'] ?? 3306)
            );
            $this->mysqli->set_charset((string) ($config['charset'] ?? 'utf8mb4'));
        } catch (mysqli_sql_exception $e) {
            // Nunca expor detalhes técnicos ao usuário final.
            Logger::error('DB connection failed: ' . $e->getMessage());
            throw new \RuntimeException('Não foi possível conectar ao banco de dados.');
        }
    }

    public static function instance(): Database
    {
        return self::$instance ??= new self();
    }

    public function connection(): mysqli
    {
        return $this->mysqli;
    }

    /**
     * Executa uma consulta preparada.
     *
     * @param array<int, mixed> $params
     */
    public function query(string $sql, array $params = []): mysqli_stmt
    {
        $stmt = $this->mysqli->prepare($sql);

        if ($params !== []) {
            $stmt->bind_param($this->types($params), ...$params);
        }

        $stmt->execute();

        return $stmt;
    }

    /**
     * Retorna uma única linha como array associativo.
     *
     * @param array<int, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetch(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        return $row ?: null;
    }

    /**
     * Retorna todas as linhas.
     *
     * @param array<int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        return $rows;
    }

    /**
     * Retorna um único valor escalar.
     *
     * @param array<int, mixed> $params
     */
    public function scalar(string $sql, array $params = []): mixed
    {
        $row = $this->fetch($sql, $params);
        if ($row === null) {
            return null;
        }
        return array_values($row)[0] ?? null;
    }

    /**
     * Executa INSERT/UPDATE/DELETE e retorna linhas afetadas.
     *
     * @param array<int, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->query($sql, $params);
        $affected = $stmt->affected_rows;
        $stmt->close();

        return $affected;
    }

    public function insertId(): int
    {
        return (int) $this->mysqli->insert_id;
    }

    public function begin(): void
    {
        $this->mysqli->begin_transaction();
    }

    public function commit(): void
    {
        $this->mysqli->commit();
    }

    public function rollback(): void
    {
        $this->mysqli->rollback();
    }

    /**
     * Deduz a string de tipos para bind_param a partir dos valores.
     *
     * @param array<int, mixed> $params
     */
    private function types(array $params): string
    {
        $types = '';
        foreach ($params as $param) {
            $types .= match (true) {
                is_int($param)   => 'i',
                is_float($param) => 'd',
                is_null($param)  => 's',
                default          => 's',
            };
        }
        return $types;
    }
}
