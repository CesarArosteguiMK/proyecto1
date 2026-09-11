-- Catálogo reutilizable de sedes/direcciones para entrevistas de Reclutamiento.
CREATE TABLE IF NOT EXISTS reclutamiento_direccion_entrevista (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(150) NOT NULL,
    direccion VARCHAR(500) NOT NULL,
    ciudad VARCHAR(120) NOT NULL,
    estado VARCHAR(120) NULL,
    referencia VARCHAR(500) NULL,
    enlace_maps VARCHAR(1000) NULL,
    indicaciones TEXT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_reclutamiento_direccion_entrevista_activo (activo),
    KEY ix_reclutamiento_direccion_entrevista_ciudad (ciudad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE reclutamiento_entrevista
    ADD COLUMN IF NOT EXISTS direccion_entrevista_id BIGINT UNSIGNED NULL AFTER ubicacion_o_liga,
    ADD KEY IF NOT EXISTS ix_reclutamiento_entrevista_direccion (direccion_entrevista_id);
