-- Vincula un PDF recibido por WhatsApp con su resultado de reclutamiento.
-- El teléfono se utiliza sólo para encontrar la selección previa; no se copia
-- al prospecto ni participa en las reglas de duplicidad.
CREATE TABLE IF NOT EXISTS conect_wa_cv_reclutamiento (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conect_wa_archivo_id BIGINT UNSIGNED NOT NULL,
    vacante_id BIGINT UNSIGNED NULL,
    vacante_uuid CHAR(36) NULL,
    prospecto_id BIGINT UNSIGNED NULL,
    prospecto_vacante_id BIGINT UNSIGNED NULL,
    archivo_reclutamiento_id BIGINT UNSIGNED NULL,
    evaluacion_ia_id BIGINT UNSIGNED NULL,
    estado ENUM('procesando','completado','duplicado','sin_seleccion','error') NOT NULL,
    detalle VARCHAR(1000) NULL,
    intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    disponible_en DATETIME NULL,
    iniciado_en DATETIME NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    procesado_en DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_conect_wa_cv_archivo (conect_wa_archivo_id),
    KEY ix_conect_wa_cv_vacante (vacante_id),
    KEY ix_conect_wa_cv_vacante_uuid (vacante_uuid),
    KEY ix_conect_wa_cv_postulacion (prospecto_vacante_id),
    CONSTRAINT fk_conect_wa_cv_archivo FOREIGN KEY (conect_wa_archivo_id) REFERENCES conect_wa_archivo(id),
    CONSTRAINT fk_conect_wa_cv_vacante FOREIGN KEY (vacante_id) REFERENCES reclutamiento_vacante(id),
    CONSTRAINT fk_conect_wa_cv_prospecto FOREIGN KEY (prospecto_id) REFERENCES reclutamiento_prospecto(id),
    CONSTRAINT fk_conect_wa_cv_postulacion FOREIGN KEY (prospecto_vacante_id) REFERENCES reclutamiento_prospecto_vacante(id),
    CONSTRAINT fk_conect_wa_cv_archivo_reclutamiento FOREIGN KEY (archivo_reclutamiento_id) REFERENCES reclutamiento_archivo(id),
    CONSTRAINT fk_conect_wa_cv_evaluacion FOREIGN KEY (evaluacion_ia_id) REFERENCES reclutamiento_evaluacion_ia(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
