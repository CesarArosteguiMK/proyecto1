ALTER TABLE reclutamiento_prospecto_vacante
    ADD COLUMN IF NOT EXISTS publicacion_id BIGINT UNSIGNED NULL AFTER vacante_id,
    ADD KEY IF NOT EXISTS ix_reclutamiento_prospecto_vacante_publicacion (publicacion_id),
    ADD CONSTRAINT fk_reclutamiento_prospecto_vacante_publicacion
        FOREIGN KEY (publicacion_id) REFERENCES reclutamiento_publicacion(id);
