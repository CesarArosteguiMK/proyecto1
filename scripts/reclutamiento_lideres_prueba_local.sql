-- Perfiles virtuales exclusivos de la base local para probar Asignaciones.
USE sparta_ddl_prueba;

CREATE TABLE IF NOT EXISTS reclutamiento_lider_prueba (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    persona_id INT NOT NULL,
    clave VARCHAR(60) NOT NULL,
    nombre VARCHAR(180) NOT NULL,
    direccion_organizacional_nombre VARCHAR(180) NOT NULL,
    area_organizacional_nombre VARCHAR(180) NULL,
    departamento_nombre VARCHAR(180) NULL,
    nivel_posicion VARCHAR(100) NOT NULL DEFAULT 'Jefatura',
    es_lider_principal TINYINT(1) NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reclutamiento_lider_prueba_persona (persona_id),
    UNIQUE KEY uq_reclutamiento_lider_prueba_clave (clave),
    KEY idx_reclutamiento_lider_prueba_direccion (direccion_organizacional_nombre, activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE reclutamiento_lider_prueba
    ADD COLUMN IF NOT EXISTS area_organizacional_nombre VARCHAR(180) NULL AFTER direccion_organizacional_nombre,
    ADD COLUMN IF NOT EXISTS departamento_nombre VARCHAR(180) NULL AFTER area_organizacional_nombre,
    ADD COLUMN IF NOT EXISTS nivel_posicion VARCHAR(100) NOT NULL DEFAULT 'Jefatura' AFTER departamento_nombre,
    ADD COLUMN IF NOT EXISTS es_lider_principal TINYINT(1) NOT NULL DEFAULT 1 AFTER nivel_posicion,
    ADD KEY IF NOT EXISTS idx_reclutamiento_lider_prueba_estructura (direccion_organizacional_nombre, area_organizacional_nombre, departamento_nombre, activo);

INSERT INTO reclutamiento_lider_prueba (persona_id, clave, nombre, direccion_organizacional_nombre, area_organizacional_nombre, departamento_nombre, nivel_posicion, es_lider_principal, activo)
VALUES
    (910001, 'lider_prueba_cobranza', CONVERT(0x4CC3AD6465722064652070727565626120C2B720436F6272616E7A61 USING utf8mb4), 'COBRANZA', 'COBRANZA', 'CALL CENTER', 'Coordinación', 1, 1),
    (910002, 'lider_prueba_ti', CONVERT(0x4CC3AD6465722064652070727565626120C2B7205449 USING utf8mb4), 'TI', 'TI', 'TI', 'Dirección', 1, 1),
    (910003, 'lider_prueba_comercial', CONVERT(0x4CC3AD6465722064652070727565626120C2B720436F6D65726369616C USING utf8mb4), 'COMERCIAL', 'COMERCIAL', 'OPERACIONES', 'Gerencia', 1, 1)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), direccion_organizacional_nombre = VALUES(direccion_organizacional_nombre), area_organizacional_nombre = VALUES(area_organizacional_nombre), departamento_nombre = VALUES(departamento_nombre), nivel_posicion = VALUES(nivel_posicion), es_lider_principal = VALUES(es_lider_principal), activo = VALUES(activo);

-- Sólo el rol Líder obtiene acceso visual a Prospectos para ver sus propios asignados.
INSERT INTO reclutamiento_rol_permiso (rol_id, permiso_id)
SELECT r.id, p.id
FROM reclutamiento_rol r
INNER JOIN reclutamiento_permiso p ON p.clave = 'candidates'
WHERE r.clave = 'lider'
ON DUPLICATE KEY UPDATE permiso_id = VALUES(permiso_id);
