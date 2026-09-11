<?php

declare(strict_types=1);

require dirname(__DIR__) . '/backend/core/EnvLoader.php';
require dirname(__DIR__) . '/backend/core/DatabaseBiblioteca.php';

use Core\DatabaseBiblioteca;

/**
 * Crea y completa de forma idempotente la estructura de Biblioteca virtual.
 * Usa exclusivamente la conexión configurada para el módulo.
 */
function constraintExists(DatabaseBiblioteca $database, string $name): bool
{
    return (bool) $database->queryOne(
        'SELECT constraint_name FROM information_schema.table_constraints
         WHERE constraint_schema = DATABASE() AND constraint_name = :name LIMIT 1',
        ['name' => $name]
    );
}

$database = new DatabaseBiblioteca();
$connection = $database->queryOne('SELECT DATABASE() AS nombre_base');

$tables = [
    "CREATE TABLE IF NOT EXISTS biblioteca_categoria (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT, nombre VARCHAR(100) NOT NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (id),
        UNIQUE KEY uq_bv_categoria_nombre (nombre)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS biblioteca_area (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT, nombre VARCHAR(120) NOT NULL, codigo VARCHAR(10) NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (id),
        UNIQUE KEY uq_bv_area_nombre (nombre)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS biblioteca_tipo_documento (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT, nombre VARCHAR(100) NOT NULL, codigo VARCHAR(2) NOT NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (id),
        UNIQUE KEY uq_bv_tipo_nombre (nombre), UNIQUE KEY uq_bv_tipo_codigo (codigo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS biblioteca_documento (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, titulo VARCHAR(200) NOT NULL, descripcion TEXT NULL,
        id_categoria INT UNSIGNED NOT NULL, id_area INT UNSIGNED NOT NULL, id_tipo_documento INT UNSIGNED NOT NULL,
        codigo_documento VARCHAR(30) NOT NULL, estado VARCHAR(20) NOT NULL DEFAULT 'borrador',
        fecha_vigencia_desde DATE NULL, fecha_vigencia_hasta DATE NULL, id_version_vigente BIGINT UNSIGNED NULL,
        creado_por INT NULL, actualizado_por INT NULL, fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        fecha_actualizacion DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id), UNIQUE KEY uq_bv_documento_codigo (codigo_documento),
        KEY idx_bv_documento_listado (estado,id_categoria,id_area,id_tipo_documento),
        KEY idx_bv_documento_vigencia (fecha_vigencia_desde,fecha_vigencia_hasta),
        KEY idx_bv_documento_version_vigente (id_version_vigente)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS biblioteca_documento_version (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, id_documento BIGINT UNSIGNED NOT NULL, numero_version INT UNSIGNED NOT NULL,
        nombre_original VARCHAR(255) NOT NULL, ruta_archivo VARCHAR(500) NOT NULL, mime_type VARCHAR(100) NOT NULL,
        tamano_bytes BIGINT UNSIGNED NOT NULL, hash_sha256 CHAR(64) NOT NULL, estado VARCHAR(20) NOT NULL DEFAULT 'borrador',
        motivo_reemplazo TEXT NULL, publicado_por INT NULL, fecha_publicacion DATETIME NULL, creado_por INT NULL,
        fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
        UNIQUE KEY uq_bv_version_numero (id_documento,numero_version),
        KEY idx_bv_version_documento_estado (id_documento,estado)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS biblioteca_bitacora (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, id_documento BIGINT UNSIGNED NOT NULL, id_version BIGINT UNSIGNED NULL,
        accion VARCHAR(40) NOT NULL, detalle TEXT NULL, datos_json LONGTEXT NULL, id_usuario INT NULL,
        fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
        KEY idx_bv_bitacora_documento_fecha (id_documento,fecha_creacion), KEY idx_bv_bitacora_version (id_version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS biblioteca_documento_visita (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, id_documento BIGINT UNSIGNED NOT NULL, id_version BIGINT UNSIGNED NULL,
        id_usuario INT NOT NULL, fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
        KEY idx_bv_visita_documento_usuario_fecha (id_documento,id_usuario,fecha_creacion), KEY idx_bv_visita_version (id_version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS biblioteca_modulo_log (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, evento VARCHAR(60) NOT NULL, detalle TEXT NULL, datos_json LONGTEXT NULL,
        id_usuario INT NULL, fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
        KEY idx_bv_modulo_log_evento_fecha (evento,fecha_creacion)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

foreach ($tables as $statement) {
    $database->execute($statement);
}

$constraints = [
    'fk_bv_documento_categoria' => 'ALTER TABLE biblioteca_documento ADD CONSTRAINT fk_bv_documento_categoria FOREIGN KEY (id_categoria) REFERENCES biblioteca_categoria(id)',
    'fk_bv_documento_area' => 'ALTER TABLE biblioteca_documento ADD CONSTRAINT fk_bv_documento_area FOREIGN KEY (id_area) REFERENCES biblioteca_area(id)',
    'fk_bv_documento_tipo' => 'ALTER TABLE biblioteca_documento ADD CONSTRAINT fk_bv_documento_tipo FOREIGN KEY (id_tipo_documento) REFERENCES biblioteca_tipo_documento(id)',
    'fk_bv_version_documento' => 'ALTER TABLE biblioteca_documento_version ADD CONSTRAINT fk_bv_version_documento FOREIGN KEY (id_documento) REFERENCES biblioteca_documento(id) ON DELETE RESTRICT',
    'fk_bv_documento_version_vigente' => 'ALTER TABLE biblioteca_documento ADD CONSTRAINT fk_bv_documento_version_vigente FOREIGN KEY (id_version_vigente) REFERENCES biblioteca_documento_version(id) ON DELETE SET NULL',
    'fk_bv_bitacora_documento' => 'ALTER TABLE biblioteca_bitacora ADD CONSTRAINT fk_bv_bitacora_documento FOREIGN KEY (id_documento) REFERENCES biblioteca_documento(id) ON DELETE RESTRICT',
    'fk_bv_bitacora_version' => 'ALTER TABLE biblioteca_bitacora ADD CONSTRAINT fk_bv_bitacora_version FOREIGN KEY (id_version) REFERENCES biblioteca_documento_version(id) ON DELETE SET NULL',
    'fk_bv_visita_documento' => 'ALTER TABLE biblioteca_documento_visita ADD CONSTRAINT fk_bv_visita_documento FOREIGN KEY (id_documento) REFERENCES biblioteca_documento(id) ON DELETE RESTRICT',
    'fk_bv_visita_version' => 'ALTER TABLE biblioteca_documento_visita ADD CONSTRAINT fk_bv_visita_version FOREIGN KEY (id_version) REFERENCES biblioteca_documento_version(id) ON DELETE SET NULL',
];

foreach ($constraints as $name => $statement) {
    if (!constraintExists($database, $name)) {
        $database->execute($statement);
    }
}

$database->execute("INSERT IGNORE INTO biblioteca_categoria (nombre) VALUES ('Política'),('Procedimiento'),('Manual'),('Normativa')");
$database->execute("INSERT IGNORE INTO biblioteca_area (nombre,codigo) VALUES ('Capital Humano','CH'),('Operaciones','OP'),('Cobranza','COB'),('Corporativo','COR')");
$database->execute("INSERT IGNORE INTO biblioteca_tipo_documento (nombre,codigo) VALUES ('Guía','GU'),('Formato','FO'),('Instructivo','IN'),('Lineamiento','LI'),('Manual','MA'),('Normativa','NO'),('Política','PO'),('Procedimiento','PR')");

$tableNames = [];
foreach ($database->queryAll('SHOW TABLES') as $row) {
    foreach ($row as $name) {
        if (str_starts_with((string) $name, 'biblioteca_')) {
            $tableNames[] = (string) $name;
        }
    }
}
$missingTables = array_values(array_filter([
    'biblioteca_categoria', 'biblioteca_area', 'biblioteca_tipo_documento', 'biblioteca_documento',
    'biblioteca_documento_version', 'biblioteca_bitacora', 'biblioteca_documento_visita', 'biblioteca_modulo_log',
], static fn(string $table): bool => !in_array($table, $tableNames, true)));
$missingConstraints = array_values(array_filter(array_keys($constraints), static fn(string $name): bool => !constraintExists($database, $name)));
if ($missingTables !== [] || $missingConstraints !== []) {
    throw new RuntimeException('La verificación de Biblioteca virtual quedó incompleta.');
}

echo json_encode([
    'success' => true,
    'database' => $connection['nombre_base'] ?? null,
    'tables' => count($tableNames),
    'foreign_keys' => count($constraints) - count($missingConstraints),
    'catalogs' => [
        'categorias' => (int) ($database->queryOne('SELECT COUNT(*) AS total FROM biblioteca_categoria')['total'] ?? 0),
        'areas' => (int) ($database->queryOne('SELECT COUNT(*) AS total FROM biblioteca_area')['total'] ?? 0),
        'tipos_documento' => (int) ($database->queryOne('SELECT COUNT(*) AS total FROM biblioteca_tipo_documento')['total'] ?? 0),
    ],
], JSON_UNESCAPED_UNICODE) . PHP_EOL;
