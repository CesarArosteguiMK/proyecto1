<?php

namespace Core;

use PDO;

require_once __DIR__ . '/EnvLoader.php';

/**
 * Conexión aislada del Curso de Inducción.
 * Usa INDUCCION_DB_* cuando están configuradas; de otro modo usa DB_*.
 */
class DatabaseInduccion
{
    private PDO $db;

    public function __construct()
    {
        EnvLoader::load();

        // La inducción comparte la conexión principal: no usa datos locales simulados.
        $host = getenv('DB_HOST') ?: getenv('DB_SERVIDOR') ?: '';
        $port = getenv('DB_PUERTO') ?: '3306';
        $name = getenv('DB_NAME') ?: getenv('DB_ESQUEMA') ?: '';
        $user = getenv('DB_USER') ?: getenv('DB_USUARIO') ?: '';
        $password = getenv('DB_PASSWORD');
        if ($password === false || $password === null) $password = getenv('DB_PASS') ?: '';

        if (trim((string) $host) === '' || trim((string) $name) === '' || trim((string) $user) === '') {
            throw new \RuntimeException('Falta configurar la conexión del Curso de Inducción.');
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
        $this->db = new PDO($dsn, $user, (string) $password, [
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5,
            PDO::ATTR_EMULATE_PREPARES => true,
        ]);
    }

    /** Configuración local no versionada, útil para una conexión aislada de pruebas. */
    private static function localConfiguration(): array
    {
        $path = dirname(__DIR__) . '/config/induccion_database.local.php';
        if (!is_file($path)) return [];
        $config = require $path;
        return is_array($config) ? $config : [];
    }

    private function statement(string $sql, ?array $values = null)
    {
        $statement = $this->db->prepare($sql);
        foreach ($values ?? [] as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->execute();
        return $statement;
    }

    public function queryOne(string $sql, ?array $values = null): ?array
    {
        $row = $this->statement($sql, $values)->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function queryAll(string $sql, ?array $values = null): array
    {
        return $this->statement($sql, $values)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function execute(string $sql, ?array $values = null): int
    {
        return $this->statement($sql, $values)->rowCount();
    }
}
