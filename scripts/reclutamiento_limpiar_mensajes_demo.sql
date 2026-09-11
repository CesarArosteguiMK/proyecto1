-- Elimina exclusivamente mensajes creados por la carga masiva de demostración.
-- Conserva prospectos, vacantes, publicaciones y mensajes recibidos desde canales reales.
DELETE FROM reclutamiento_mensaje
WHERE texto LIKE '%[PRUEBA MASIVA]%'
   OR JSON_EXTRACT(datos_originales_json, '$.demo') = true;

UPDATE reclutamiento_conversacion c
SET ultimo_mensaje_en = (
    SELECT MAX(COALESCE(m.enviado_en, m.recibido_en, m.created_at))
    FROM reclutamiento_mensaje m
    WHERE m.conversacion_id = c.id
)
WHERE c.id IS NOT NULL;
