-- Materializa el perfil local de puesto como requisitos evaluables por vacante.
-- Exclusivamente para sparta_ddl_prueba; no sustituye requisitos ya definidos en una vacante.
INSERT INTO reclutamiento_requisito (vacante_id, categoria, nombre, descripcion, peso, obligatorio, orden)
SELECT
    v.id,
    c.tipo,
    c.nombre,
    CONCAT_WS(' ', c.descripcion,
        CASE WHEN pr.anos_experiencia_min IS NOT NULL THEN CONCAT('Experiencia mínima: ', pr.anos_experiencia_min, ' años.') END,
        NULLIF(pr.valor_requerido, ''),
        NULLIF(pr.observacion, '')
    ),
    1,
    pr.obligatorio,
    pr.orden
FROM reclutamiento_vacante v
INNER JOIN reclutamiento_puesto_requisito pr ON pr.puesto_id = v.puesto_id AND pr.activo = 1
INNER JOIN reclutamiento_requisito_catalogo c ON c.id = pr.requisito_id AND c.activo = 1
WHERE NOT EXISTS (
    SELECT 1 FROM reclutamiento_requisito r WHERE r.vacante_id = v.id AND r.activo = 1
)
ORDER BY v.id, pr.orden, pr.id;
