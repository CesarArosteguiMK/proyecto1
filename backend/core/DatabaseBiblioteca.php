<?php

namespace Core;

use PDO;

/** Conexion aislada para el entorno de Biblioteca Virtual. */
class DatabaseBiblioteca
{
    private $db;

    public function __construct()
    {
        EnvLoader::load();
        $local = self::localConfiguration();
        $host = getenv('BIBLIOTECA_DB_HOST') ?: ($local['host'] ?? '') ?: getenv('DB_HOST') ?: getenv('DB_SERVIDOR') ?: '';
        $port = getenv('BIBLIOTECA_DB_PORT') ?: ($local['port'] ?? '') ?: getenv('DB_PUERTO') ?: '3306';
        $name = getenv('BIBLIOTECA_DB_NAME') ?: ($local['name'] ?? '') ?: getenv('DB_NAME') ?: getenv('DB_ESQUEMA') ?: 'sparta_ddl_prueba';
        $user = getenv('BIBLIOTECA_DB_USER') ?: ($local['user'] ?? '') ?: getenv('DB_USER') ?: getenv('DB_USUARIO') ?: '';
        $pass = getenv('BIBLIOTECA_DB_PASSWORD');
        if ($pass === false) $pass = array_key_exists('password', $local) ? $local['password'] : (getenv('DB_PASSWORD') ?: getenv('DB_PASS') ?: '');

        if ($host === '' || $user === '') {
            throw new \RuntimeException('Falta configurar la conexion de Biblioteca Virtual.');
        }

        $this->db = new PDO(
            "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }

    /** Configuración local no versionada, equivalente al patrón de Inducción. */
    private static function localConfiguration(): array
    {
        $path = dirname(__DIR__) . '/config/biblioteca_database.local.php';
        if (!is_file($path)) return [];
        $config = require $path;
        return is_array($config) ? $config : [];
    }

    public function queryOne(string $sql, array $values = []): ?array
    {
        $stmt = $this->run($sql, $values);
        return $stmt->fetch() ?: null;
    }

    public function queryAll(string $sql, array $values = []): array
    {
        return $this->run($sql, $values)->fetchAll();
    }

    public function execute(string $sql, array $values = []): int
    {
        return $this->run($sql, $values)->rowCount();
    }

    public function lastInsertId(): int { return (int)$this->db->lastInsertId(); }
    public function beginTransaction(): void { $this->db->beginTransaction(); }
    public function commit(): void { $this->db->commit(); }
    public function rollBack(): void { if ($this->db->inTransaction()) $this->db->rollBack(); }

    private function run(string $sql, array $values)
    {
        $stmt = $this->db->prepare($sql);
        foreach ($values as $key => $value) {
            $stmt->bindValue(':' . ltrim((string)$key, ':'), $value);
        }
        $stmt->execute();
        return $stmt;
    }
}
