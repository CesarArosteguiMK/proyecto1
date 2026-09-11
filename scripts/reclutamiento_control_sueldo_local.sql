-- Sólo sparta_ddl_prueba. No modifica estado_cuenta.
ALTER TABLE reclutamiento_vacante
    ADD COLUMN IF NOT EXISTS sueldo_visible TINYINT(1) NOT NULL DEFAULT 1 AFTER rango_salarial_texto,
    ADD COLUMN IF NOT EXISTS sueldo_editado_por_persona_id INT UNSIGNED NULL AFTER sueldo_visible,
    ADD COLUMN IF NOT EXISTS sueldo_editado_en DATETIME NULL AFTER sueldo_editado_por_persona_id;

CREATE TABLE IF NOT EXISTS reclutamiento_permiso_sueldo (
    persona_id INT UNSIGNED NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (persona_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CAROSTEGUI: permiso local inicial para administrar sueldo y visibilidad.
INSERT INTO reclutamiento_permiso_sueldo (persona_id, activo) VALUES (2329, 1)
ON DUPLICATE KEY UPDATE activo = 1;
