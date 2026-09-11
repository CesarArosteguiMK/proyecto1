-- Sólo para sparta_ddl_prueba. No crea ni modifica personas corporativas.
ALTER TABLE reclutamiento_usuario_rol
    ADD COLUMN IF NOT EXISTS nombre_simulado VARCHAR(160) NULL AFTER persona_id,
    ADD COLUMN IF NOT EXISTS catalogo_puesto_vacante_id BIGINT UNSIGNED NULL AFTER rol_id,
    ADD KEY IF NOT EXISTS ix_reclutamiento_usuario_rol_simulado (nombre_simulado, activo),
    ADD KEY IF NOT EXISTS ix_reclutamiento_usuario_rol_catalogo (catalogo_puesto_vacante_id);

UPDATE reclutamiento_usuario_rol ur
INNER JOIN reclutamiento_rol r ON r.id = ur.rol_id AND r.clave = 'gestor'
SET ur.nombre_simulado = CASE ur.persona_id
        WHEN 1900000001 THEN 'Directivo TI'
        WHEN 1900000002 THEN 'Directivo Cobranza'
        WHEN 1900000003 THEN 'Directivo Comercial'
    END,
    ur.catalogo_puesto_vacante_id = CASE ur.persona_id
        WHEN 1900000001 THEN 1
        WHEN 1900000002 THEN 98
        WHEN 1900000003 THEN 9
    END,
    ur.activo = 1,
    ur.fecha_fin = NULL
WHERE ur.persona_id IN (1900000001, 1900000002, 1900000003);

INSERT INTO reclutamiento_usuario_rol
    (persona_id, nombre_simulado, rol_id, catalogo_puesto_vacante_id, activo, asignado_por_persona_id)
SELECT simulados.persona_id, simulados.nombre, r.id, simulados.catalogo_puesto_vacante_id, 1, NULL
FROM (
    SELECT 1900000001 AS persona_id, 'Directivo TI' AS nombre, 1 AS catalogo_puesto_vacante_id
    UNION ALL SELECT 1900000002, 'Directivo Cobranza', 98
    UNION ALL SELECT 1900000003, 'Directivo Comercial', 9
) simulados
INNER JOIN reclutamiento_rol r ON r.clave = 'gestor' AND r.activo = 1
WHERE NOT EXISTS (
    SELECT 1 FROM reclutamiento_usuario_rol existente
    WHERE existente.persona_id = simulados.persona_id AND existente.rol_id = r.id
);
