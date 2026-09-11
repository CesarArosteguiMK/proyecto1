-- Relación estable entre el source_id entregado por Meta y la vacante de Sparta.
-- Se llena al publicar/configurar un anuncio; no contiene datos de demostración.
CREATE TABLE IF NOT EXISTS conect_wa_referencia_anuncio (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    source_id VARCHAR(255) NOT NULL,
    source_type VARCHAR(40) NOT NULL DEFAULT 'ad',
    vacante_id BIGINT UNSIGNED NOT NULL,
    publicacion_id BIGINT UNSIGNED NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_conect_wa_referencia_source (source_id, source_type),
    KEY ix_conect_wa_referencia_vacante (vacante_id),
    CONSTRAINT fk_conect_wa_referencia_vacante FOREIGN KEY (vacante_id) REFERENCES reclutamiento_vacante(id),
    CONSTRAINT fk_conect_wa_referencia_publicacion FOREIGN KEY (publicacion_id) REFERENCES reclutamiento_publicacion(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
