-- Simulación local: se solicitó CV y el chat quedó sin respuesta por más de ocho días.
INSERT INTO reclutamiento_prospecto (nombre, apellido_paterno, telefono, email, origen_principal, acepta_aviso_privacidad, fecha_aceptacion_aviso)
SELECT 'Caso', 'SinCV', '525511111111', 'caso.sin.cv@example.invalid', 'whatsapp', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM reclutamiento_prospecto WHERE email = 'caso.sin.cv@example.invalid');

SET @prospecto_sin_cv = (SELECT id FROM reclutamiento_prospecto WHERE email = 'caso.sin.cv@example.invalid' ORDER BY id DESC LIMIT 1);
SET @vacante_sin_cv = (SELECT id FROM reclutamiento_vacante ORDER BY id LIMIT 1);

INSERT INTO reclutamiento_prospecto_vacante (prospecto_id, vacante_id, etapa, origen_detalle, fecha_postulacion)
SELECT @prospecto_sin_cv, @vacante_sin_cv, 'recibido', 'Simulación de chat sin CV', DATE_SUB(NOW(), INTERVAL 9 DAY)
WHERE NOT EXISTS (SELECT 1 FROM reclutamiento_prospecto_vacante WHERE prospecto_id = @prospecto_sin_cv AND vacante_id = @vacante_sin_cv);

INSERT INTO reclutamiento_conversacion (prospecto_id, canal, externo_id, nombre_contacto, estado, ultimo_mensaje_en)
SELECT @prospecto_sin_cv, 'whatsapp', 'sim-chat-sin-cv-8-dias', 'Caso SinCV', 'abierta', DATE_SUB(NOW(), INTERVAL 9 DAY)
WHERE NOT EXISTS (SELECT 1 FROM reclutamiento_conversacion WHERE canal = 'whatsapp' AND externo_id = 'sim-chat-sin-cv-8-dias');

SET @chat_sin_cv = (SELECT id FROM reclutamiento_conversacion WHERE canal = 'whatsapp' AND externo_id = 'sim-chat-sin-cv-8-dias');
INSERT INTO reclutamiento_mensaje (conversacion_id, direccion, texto, enviado_en, estado_entrega)
SELECT @chat_sin_cv, 'salida', 'Comparte tu CV en PDF para continuar con el proceso.', DATE_SUB(NOW(), INTERVAL 9 DAY), 'enviado'
WHERE NOT EXISTS (SELECT 1 FROM reclutamiento_mensaje WHERE conversacion_id = @chat_sin_cv);
