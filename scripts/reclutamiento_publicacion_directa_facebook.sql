-- Publicaciones inmediatas de una vacante. No forman parte de una campaña.
CREATE TABLE IF NOT EXISTS reclutamiento_publicacion_directa (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    vacante_id BIGINT UNSIGNED NOT NULL,
    canal ENUM('facebook') NOT NULL DEFAULT 'facebook',
    facebook_post_id VARCHAR(255) NULL,
    contenido MEDIUMTEXT NOT NULL,
    imagen_nombre VARCHAR(255) NULL,
    estado ENUM('publicada','error') NOT NULL,
    detalle_error TEXT NULL,
    respuesta_json LONGTEXT NULL,
    publicado_por_persona_id INT NULL,
    publicado_en DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_reclutamiento_publicacion_directa_vacante (vacante_id, created_at),
    KEY ix_reclutamiento_publicacion_directa_facebook (facebook_post_id),
    CONSTRAINT fk_reclutamiento_publicacion_directa_vacante
        FOREIGN KEY (vacante_id) REFERENCES reclutamiento_vacante(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
