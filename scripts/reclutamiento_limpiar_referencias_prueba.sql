-- Elimina mensajes de prueba de Reclutamiento y de los conectores, para impedir que vuelvan a sincronizarse.
DELETE FROM reclutamiento_mensaje
WHERE LOWER(COALESCE(texto, '')) REGEXP 'prueba|test|demo|simulaci';

DELETE FROM conect_wa_mensaje
WHERE LOWER(COALESCE(cuerpo, '')) REGEXP 'prueba|test|demo|simulaci';

DELETE FROM conect_messenger_mensaje
WHERE LOWER(COALESCE(cuerpo, '')) REGEXP 'prueba|test|demo|simulaci';

UPDATE reclutamiento_conversacion c
SET ultimo_mensaje_en = (
    SELECT MAX(COALESCE(m.enviado_en, m.recibido_en, m.created_at))
    FROM reclutamiento_mensaje m WHERE m.conversacion_id = c.id
);
