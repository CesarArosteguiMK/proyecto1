<?php

namespace Core;

use PDO;

/** Conexión aislada para las tablas propias de Reclutamiento. */
class DatabaseReclutamiento
{
    private PDO $db;
    private static bool $esquemaBeneficiosAsegurado = false;

    public function __construct()
    {
        EnvLoader::load();
        // Las tablas de Reclutamiento viven localmente durante esta etapa.
        // Sólo variables RECLUTAMIENTO_DB_* pueden sustituir este destino;
        // nunca se toma DB_NAME general, que apunta a estado_cuenta.
        $host = getenv('RECLUTAMIENTO_DB_HOST') ?: '127.0.0.1';
        $port = getenv('RECLUTAMIENTO_DB_PUERTO') ?: '3306';
        $name = getenv('RECLUTAMIENTO_DB_NAME') ?: 'sparta_ddl_prueba';
        $user = getenv('RECLUTAMIENTO_DB_USER') ?: 'root';
        $password = getenv('RECLUTAMIENTO_DB_PASSWORD');
        if ($password === false) $password = '';
        $this->db = new PDO(
            "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5,
                PDO::ATTR_EMULATE_PREPARES => true,
            ]
        );

        $this->asegurarEsquemaBeneficiosVacante();
        $this->asegurarColumnasPerfilPuesto();
    }

    /**
     * Mantiene disponible el catalogo de beneficios aunque una instalacion
     * haya recibido el codigo antes que la migracion SQL correspondiente.
     * Todas las sentencias son idempotentes y no alteran vacantes existentes.
     */
    private function asegurarEsquemaBeneficiosVacante(): void
    {
        if (self::$esquemaBeneficiosAsegurado) {
            return;
        }

        $columnaComentario = $this->db->prepare(
            "SELECT 1
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'reclutamiento_vacante'
               AND COLUMN_NAME = 'comentario_prioridad'
             LIMIT 1"
        );
        $columnaComentario->execute();
        if (!$columnaComentario->fetchColumn()) {
            try {
                $this->db->exec(
                    'ALTER TABLE reclutamiento_vacante
                     ADD COLUMN comentario_prioridad TEXT NULL AFTER prioridad'
                );
            } catch (\PDOException $error) {
                // Otra peticion pudo crearla entre la consulta y el ALTER.
                if ((int) ($error->errorInfo[1] ?? 0) !== 1060) {
                    throw $error;
                }
            }
        }

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS reclutamiento_beneficio_catalogo (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(160) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_reclutamiento_beneficio_catalogo_nombre (nombre),
                KEY ix_reclutamiento_beneficio_catalogo_activo (activo, nombre)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS reclutamiento_vacante_beneficio (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                vacante_id BIGINT UNSIGNED NULL,
                catalogo_puesto_vacante_id BIGINT UNSIGNED NULL,
                beneficio_id BIGINT UNSIGNED NOT NULL,
                origen ENUM(\'vacante\', \'puesto\') NOT NULL DEFAULT \'vacante\',
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                creado_por_persona_id INT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_reclutamiento_vacante_beneficio_vacante (vacante_id, beneficio_id),
                UNIQUE KEY uk_reclutamiento_vacante_beneficio_catalogo (catalogo_puesto_vacante_id, beneficio_id),
                KEY ix_reclutamiento_vacante_beneficio_beneficio (beneficio_id),
                KEY ix_reclutamiento_vacante_beneficio_catalogo_activo (catalogo_puesto_vacante_id, activo, orden),
                CONSTRAINT fk_reclutamiento_vacante_beneficio_vacante
                    FOREIGN KEY (vacante_id) REFERENCES reclutamiento_vacante(id),
                CONSTRAINT fk_reclutamiento_vacante_beneficio_catalogo
                    FOREIGN KEY (beneficio_id) REFERENCES reclutamiento_beneficio_catalogo(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $catalogo = [
            'Sueldo competitivo',
            'Crecimiento laboral',
            'Prestaciones de ley',
            'Comisiones',
            'Capacitación continua',
            'Horario flexible',
        ];
        $insertar = $this->db->prepare(
            'INSERT INTO reclutamiento_beneficio_catalogo (nombre)
             VALUES (:nombre)
             ON DUPLICATE KEY UPDATE activo = 1'
        );
        foreach ($catalogo as $nombre) {
            $insertar->execute(['nombre' => $nombre]);
        }

        self::$esquemaBeneficiosAsegurado = true;
    }

    /**
     * Compatibilidad con instalaciones que aun conservan la primera version
     * de reclutamiento_perfil_puesto. El tablero ya consume la ficha ampliada.
     */
    private function asegurarColumnasPerfilPuesto(): void
    {
        $columnas = [
            'departamento_nombre_referencia' => 'VARCHAR(180) NULL AFTER departamento_id',
            'objetivo_puesto' => 'TEXT NULL AFTER departamento_nombre_referencia',
            'descripcion_general' => 'TEXT NULL AFTER objetivo_puesto',
            'funciones_principales' => 'TEXT NULL AFTER descripcion_general',
            'responsabilidades' => 'TEXT NULL AFTER funciones_principales',
            'rango_salarial_referencia' => 'VARCHAR(180) NULL AFTER responsabilidades',
        ];

        $consulta = $this->db->prepare(
            "SELECT COLUMN_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'reclutamiento_perfil_puesto'"
        );
        $consulta->execute();
        $existentes = array_fill_keys($consulta->fetchAll(PDO::FETCH_COLUMN), true);

        foreach ($columnas as $nombre => $definicion) {
            if (isset($existentes[$nombre])) {
                continue;
            }

            try {
                $this->db->exec(
                    sprintf('ALTER TABLE reclutamiento_perfil_puesto ADD COLUMN `%s` %s', $nombre, $definicion)
                );
            } catch (\PDOException $error) {
                // Protege dos solicitudes concurrentes que detecten la misma columna faltante.
                if ((int) ($error->errorInfo[1] ?? 0) !== 1060) {
                    throw $error;
                }
            }
        }

        // Conserva la informacion del campo legado sin sobrescribir capturas nuevas.
        if (isset($existentes['objetivo'])) {
            $this->db->exec(
                "UPDATE reclutamiento_perfil_puesto
                 SET objetivo_puesto = objetivo
                 WHERE (objetivo_puesto IS NULL OR TRIM(objetivo_puesto) = '')
                   AND objetivo IS NOT NULL"
            );
        }
    }

    public function all(string $sql, array $params = []): array
    {
        $stmt = $this->run($sql, $params);
        return $stmt->fetchAll();
    }

    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row ?: null;
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    public function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);
        return (int) $this->db->lastInsertId();
    }

    /** Nombre real de la base conectada; se usa para bloquear herramientas de prueba fuera del entorno local. */
    public function nombreBaseDatos(): string
    {
        return (string) ($this->db->query('SELECT DATABASE()')->fetchColumn() ?: '');
    }

    /** Ejecuta varias escrituras locales como una sola operación atómica. */
    public function transaction(callable $callback): mixed
    {
        // Algunos flujos de Reclutamiento (por ejemplo, un CV recibido por
        // WhatsApp) agrupan varias operaciones y delegan parte del trabajo a
        // repositorios. PDO no admite beginTransaction() anidado: la operación
        // interna debe participar en la transacción ya abierta.
        if ($this->db->inTransaction()) {
            return $callback();
        }
        $this->db->beginTransaction();
        try {
            $result = $callback();
            $this->db->commit();
            return $result;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function run(string $sql, array $params): \PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
