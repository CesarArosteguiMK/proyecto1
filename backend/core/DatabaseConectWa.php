<?php

namespace Core;

use PDO;

/** Conexión aislada del módulo reutilizable Conect WA. */
final class DatabaseConectWa
{
    private PDO $db;

    public function __construct()
    {
        EnvLoader::load();
        $host = getenv('CONECT_WA_DB_HOST') ?: '127.0.0.1';
        $port = getenv('CONECT_WA_DB_PORT') ?: '3306';
        $name = getenv('CONECT_WA_DB_NAME') ?: 'sparta_ddl_prueba';
        $user = getenv('CONECT_WA_DB_USER') ?: 'root';
        $password = getenv('CONECT_WA_DB_PASSWORD');
        if ($password === false) $password = '';
        $this->db = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, (string) $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => true,
        ]);
    }

    public function all(string $sql, array $params = []): array { return $this->run($sql, $params)->fetchAll() ?: []; }
    public function one(string $sql, array $params = []): ?array { $row = $this->run($sql, $params)->fetch(); return $row ?: null; }
    public function execute(string $sql, array $params = []): int { return $this->run($sql, $params)->rowCount(); }
    public function insert(string $sql, array $params = []): int { $this->run($sql, $params); return (int) $this->db->lastInsertId(); }
    private function run(string $sql, array $params): \PDOStatement { $stmt = $this->db->prepare($sql); $stmt->execute($params); return $stmt; }
}
