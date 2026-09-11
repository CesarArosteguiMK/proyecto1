-- Limpieza obligatoria antes de producción de los datos creados por
-- reclutamiento_perfiles_puesto_datos_prueba.sql.

DELETE FROM reclutamiento_puesto_competencia WHERE puesto_id IN (80, 24, 358, 59);
DELETE FROM reclutamiento_puesto_requisito WHERE puesto_id IN (80, 24, 358, 59);

DELETE FROM reclutamiento_competencia_catalogo
WHERE clave IN ('COMUNICACION_EFECTIVA', 'NEGOCIACION', 'ORIENTACION_CLIENTE', 'ORIENTACION_RESULTADOS', 'ORGANIZACION', 'EXCEL_BASICO', 'PROGRAMACION', 'BASES_DATOS_SQL', 'CONTROL_VERSIONES_GIT', 'RESOLUCION_PROBLEMAS')
  AND NOT EXISTS (SELECT 1 FROM reclutamiento_puesto_competencia pc WHERE pc.competencia_id = reclutamiento_competencia_catalogo.id);

DELETE FROM reclutamiento_requisito_catalogo
WHERE clave IN ('ESCOLARIDAD_MEDIA_SUPERIOR', 'ESCOLARIDAD_LICENCIATURA_TI', 'EXPERIENCIA_COMERCIAL', 'EXPERIENCIA_DESARROLLO', 'DISPONIBILIDAD_HORARIO', 'DOCUMENTACION_LABORAL')
  AND NOT EXISTS (SELECT 1 FROM reclutamiento_puesto_requisito pr WHERE pr.requisito_id = reclutamiento_requisito_catalogo.id);
