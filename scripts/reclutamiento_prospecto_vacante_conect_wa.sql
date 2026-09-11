-- Relación directa entre una postulación y el CV que llegó por Conect WA.
-- Ejecutar una sola vez por ambiente, después de contar con conect_wa_archivo.
ALTER TABLE reclutamiento_prospecto_vacante
    ADD COLUMN conect_wa_archivo_id BIGINT UNSIGNED NULL AFTER publicacion_id,
    ADD KEY ix_reclutamiento_pv_conect_wa_archivo (conect_wa_archivo_id),
    ADD CONSTRAINT fk_reclutamiento_pv_conect_wa_archivo
        FOREIGN KEY (conect_wa_archivo_id) REFERENCES conect_wa_archivo(id);
