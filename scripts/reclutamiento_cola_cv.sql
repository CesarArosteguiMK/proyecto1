-- Aplicar únicamente en sparta_ddl_prueba.
ALTER TABLE reclutamiento_extraccion_cv
    ADD COLUMN IF NOT EXISTS prospecto_vacante_id BIGINT UNSIGNED NULL AFTER archivo_id,
    ADD KEY IF NOT EXISTS ix_reclutamiento_extraccion_postulacion_estado (prospecto_vacante_id, estado, created_at);

UPDATE reclutamiento_extraccion_cv x
INNER JOIN reclutamiento_evaluacion_ia e ON e.extraccion_cv_id = x.id
SET x.prospecto_vacante_id = e.prospecto_vacante_id
WHERE x.prospecto_vacante_id IS NULL;
