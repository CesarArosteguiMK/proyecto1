-- Catálogo independiente de ubicaciones reutilizables para las vacantes.
CREATE TABLE IF NOT EXISTS reclutamiento_ubicacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ciudad VARCHAR(120) NOT NULL,
    estado VARCHAR(120) NULL,
    municipio_alcaldia VARCHAR(120) NULL,
    zona_operativa VARCHAR(100) NULL,
    sucursal VARCHAR(150) NULL,
    sede VARCHAR(150) NULL,
    direccion VARCHAR(255) NULL,
    responsable_sede VARCHAR(180) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_reclutamiento_ubicacion_ciudad (ciudad),
    KEY ix_reclutamiento_ubicacion_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE reclutamiento_vacante
    ADD COLUMN IF NOT EXISTS ubicacion_id BIGINT UNSIGNED NULL AFTER ubicacion_texto,
    ADD KEY IF NOT EXISTS ix_reclutamiento_vacante_ubicacion (ubicacion_id),
    ADD CONSTRAINT fk_reclutamiento_vacante_ubicacion
        FOREIGN KEY (ubicacion_id) REFERENCES reclutamiento_ubicacion(id);

INSERT INTO reclutamiento_ubicacion (ciudad, estado, municipio_alcaldia, zona_operativa, activo)
SELECT 'Monterrey', 'Nuevo León', 'Monterrey', 'Norte', 1
WHERE NOT EXISTS (SELECT 1 FROM reclutamiento_ubicacion WHERE ciudad = 'Monterrey' AND municipio_alcaldia = 'Monterrey');

INSERT INTO reclutamiento_ubicacion (ciudad, estado, municipio_alcaldia, zona_operativa, activo)
SELECT 'Ciudad de México', 'Ciudad de México', 'Iztapalapa', 'Centro', 1
WHERE NOT EXISTS (SELECT 1 FROM reclutamiento_ubicacion WHERE ciudad = 'Ciudad de México' AND municipio_alcaldia = 'Iztapalapa');

INSERT INTO reclutamiento_ubicacion (ciudad, estado, municipio_alcaldia, zona_operativa, activo)
SELECT 'Puebla', 'Puebla', NULL, 'Centro', 1
WHERE NOT EXISTS (SELECT 1 FROM reclutamiento_ubicacion WHERE ciudad = 'Puebla' AND municipio_alcaldia IS NULL);
