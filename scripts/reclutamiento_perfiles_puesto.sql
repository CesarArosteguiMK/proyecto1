-- Catálogos reutilizables de perfil de puesto para Reclutamiento.
-- Los puestos viven en el esquema corporativo estado_cuenta; por ello puesto_id
-- se conserva como referencia lógica y se valida desde la aplicación.

CREATE TABLE IF NOT EXISTS reclutamiento_competencia_catalogo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave VARCHAR(120) NOT NULL,
    nombre VARCHAR(180) NOT NULL,
    categoria ENUM('tecnica', 'blanda', 'liderazgo', 'idioma', 'herramienta', 'conocimiento') NOT NULL DEFAULT 'tecnica',
    descripcion TEXT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_reclutamiento_competencia_catalogo_clave (clave),
    KEY ix_reclutamiento_competencia_catalogo_categoria_activo (categoria, activo),
    KEY ix_reclutamiento_competencia_catalogo_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reclutamiento_puesto_competencia (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    puesto_id INT UNSIGNED NOT NULL,
    competencia_id BIGINT UNSIGNED NOT NULL,
    nivel_requerido TINYINT UNSIGNED NULL,
    peso TINYINT UNSIGNED NOT NULL DEFAULT 1,
    obligatorio TINYINT(1) NOT NULL DEFAULT 1,
    observacion VARCHAR(500) NULL,
    orden SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_reclutamiento_puesto_competencia (puesto_id, competencia_id),
    KEY ix_reclutamiento_puesto_competencia_puesto_activo (puesto_id, activo, orden),
    KEY ix_reclutamiento_puesto_competencia_competencia (competencia_id),
    CONSTRAINT fk_reclutamiento_puesto_competencia_catalogo
        FOREIGN KEY (competencia_id) REFERENCES reclutamiento_competencia_catalogo(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reclutamiento_requisito_catalogo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave VARCHAR(120) NOT NULL,
    nombre VARCHAR(180) NOT NULL,
    tipo ENUM('formacion', 'experiencia', 'certificacion', 'idioma', 'licencia', 'documento', 'disponibilidad', 'otro') NOT NULL,
    descripcion TEXT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_reclutamiento_requisito_catalogo_clave (clave),
    KEY ix_reclutamiento_requisito_catalogo_tipo_activo (tipo, activo),
    KEY ix_reclutamiento_requisito_catalogo_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reclutamiento_puesto_requisito (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    puesto_id INT UNSIGNED NOT NULL,
    requisito_id BIGINT UNSIGNED NOT NULL,
    obligatorio TINYINT(1) NOT NULL DEFAULT 1,
    anos_experiencia_min DECIMAL(4,1) NULL,
    valor_requerido VARCHAR(500) NULL,
    observacion VARCHAR(500) NULL,
    orden SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_reclutamiento_puesto_requisito (puesto_id, requisito_id),
    KEY ix_reclutamiento_puesto_requisito_puesto_activo (puesto_id, activo, orden),
    KEY ix_reclutamiento_puesto_requisito_requisito (requisito_id),
    CONSTRAINT fk_reclutamiento_puesto_requisito_catalogo
        FOREIGN KEY (requisito_id) REFERENCES reclutamiento_requisito_catalogo(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
