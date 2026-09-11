-- Sólo base local sparta_ddl_prueba.
ALTER TABLE reclutamiento_vacante
    ADD COLUMN IF NOT EXISTS comentario_prioridad TEXT NULL AFTER prioridad;

CREATE TABLE IF NOT EXISTS reclutamiento_beneficio_catalogo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(160) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_reclutamiento_beneficio_catalogo_nombre (nombre),
    KEY ix_reclutamiento_beneficio_catalogo_activo (activo, nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reclutamiento_vacante_beneficio (
    vacante_id BIGINT UNSIGNED NOT NULL,
    beneficio_id BIGINT UNSIGNED NOT NULL,
    orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (vacante_id, beneficio_id),
    KEY ix_reclutamiento_vacante_beneficio_beneficio (beneficio_id),
    CONSTRAINT fk_reclutamiento_vacante_beneficio_vacante FOREIGN KEY (vacante_id) REFERENCES reclutamiento_vacante(id),
    CONSTRAINT fk_reclutamiento_vacante_beneficio_catalogo FOREIGN KEY (beneficio_id) REFERENCES reclutamiento_beneficio_catalogo(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO reclutamiento_beneficio_catalogo (nombre) VALUES
    ('Sueldo competitivo'), ('Crecimiento laboral'), ('Prestaciones de ley'),
    ('Comisiones'), ('Capacitación continua'), ('Horario flexible')
ON DUPLICATE KEY UPDATE activo = 1;
