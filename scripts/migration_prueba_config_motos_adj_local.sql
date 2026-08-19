-- Migracion de prueba local para validar el flujo de DDL fuera del modelo.
-- Ejecutar solo con la base activa: sparta_ddl_prueba.
-- En DBeaver: seleccionar la base sparta_ddl_prueba antes de correr este script.

SET @sparta_guard_sql = IF(
    DATABASE() = 'sparta_ddl_prueba',
    'SELECT ''Base local validada: sparta_ddl_prueba'' AS resultado',
    'SIGNAL SQLSTATE ''45000'' SET MESSAGE_TEXT = ''Abortado: esta migracion de prueba solo debe ejecutarse en sparta_ddl_prueba'''
);

PREPARE sparta_guard_stmt FROM @sparta_guard_sql;
EXECUTE sparta_guard_stmt;
DEALLOCATE PREPARE sparta_guard_stmt;

CREATE TABLE IF NOT EXISTS config_motos_adj (
    id_config INT NOT NULL AUTO_INCREMENT,
    clave VARCHAR(120) NOT NULL,
    valor TEXT NULL,
    tipo_dato ENUM('int','string','bool','json') NOT NULL DEFAULT 'string',
    descripcion VARCHAR(255) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    actualizado_por INT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_config),
    UNIQUE KEY uq_config_motos_adj_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO config_motos_adj (
    clave,
    valor,
    tipo_dato,
    descripcion,
    activo
)
SELECT
    'tracking_ruta_dias_minimos',
    '2',
    'int',
    'Dias minimos para considerar ruta tracking',
    1
WHERE NOT EXISTS (
    SELECT 1
    FROM config_motos_adj
    WHERE clave = 'tracking_ruta_dias_minimos'
);
