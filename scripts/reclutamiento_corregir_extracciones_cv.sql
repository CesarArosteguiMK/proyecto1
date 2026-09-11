-- Sólo sparta_ddl_prueba. Conserva el historial y repara el vínculo faltante.
USE sparta_ddl_prueba;

UPDATE reclutamiento_extraccion_cv x
INNER JOIN reclutamiento_evaluacion_ia e ON e.extraccion_cv_id = x.id
SET x.prospecto_vacante_id = e.prospecto_vacante_id
WHERE x.prospecto_vacante_id IS NULL
  AND e.prospecto_vacante_id IS NOT NULL;
