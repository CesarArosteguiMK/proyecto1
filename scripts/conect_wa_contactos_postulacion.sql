-- Contacto de WhatsApp utilizado únicamente dentro de una postulación.
-- No actualiza reclutamiento_prospecto.telefono, que permanece como dato
-- oficial confirmado por RH.
CREATE TABLE IF NOT EXISTS reclutamiento_postulacion_contacto_whatsapp (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    prospecto_vacante_id BIGINT UNSIGNED NOT NULL,
    prospecto_id BIGINT UNSIGNED NOT NULL,
    phone_number_id VARCHAR(64) NOT NULL,
    telefono VARCHAR(32) NOT NULL,
    wa_message_id VARCHAR(191) NULL,
    conect_wa_archivo_id BIGINT UNSIGNED NULL,
    origen VARCHAR(40) NOT NULL DEFAULT 'cv_whatsapp',
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    primera_interaccion_en DATETIME NULL,
    ultima_interaccion_en DATETIME NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_postulacion_linea_telefono (prospecto_vacante_id, phone_number_id, telefono),
    KEY ix_contacto_whatsapp_prospecto (prospecto_id),
    KEY ix_contacto_whatsapp_linea_telefono (phone_number_id, telefono),
    KEY ix_contacto_whatsapp_archivo (conect_wa_archivo_id),
    CONSTRAINT fk_contacto_whatsapp_postulacion
        FOREIGN KEY (prospecto_vacante_id) REFERENCES reclutamiento_prospecto_vacante (id),
    CONSTRAINT fk_contacto_whatsapp_prospecto
        FOREIGN KEY (prospecto_id) REFERENCES reclutamiento_prospecto (id),
    CONSTRAINT fk_contacto_whatsapp_archivo
        FOREIGN KEY (conect_wa_archivo_id) REFERENCES conect_wa_archivo (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ramón Javier Lira Morales: relación demostrable por el CV procesado con
-- conect_wa_archivo_id = 2 y la postulación 22. Esta inserción es idempotente.
INSERT INTO reclutamiento_postulacion_contacto_whatsapp
    (prospecto_vacante_id, prospecto_id, phone_number_id, telefono, wa_message_id, conect_wa_archivo_id, primera_interaccion_en, ultima_interaccion_en)
SELECT c.prospecto_vacante_id, c.prospecto_id, m.phone_number_id, m.telefono,
       m.wa_message_id, c.conect_wa_archivo_id, m.recibido_en, m.recibido_en
FROM conect_wa_cv_reclutamiento c
INNER JOIN conect_wa_archivo a ON a.id = c.conect_wa_archivo_id
INNER JOIN conect_wa_mensaje m ON m.wa_message_id = a.wa_message_id
WHERE c.prospecto_id = 22 AND c.prospecto_vacante_id = 22
  AND c.estado IN ('completado', 'duplicado')
ON DUPLICATE KEY UPDATE
    wa_message_id = VALUES(wa_message_id),
    conect_wa_archivo_id = VALUES(conect_wa_archivo_id),
    ultima_interaccion_en = GREATEST(COALESCE(ultima_interaccion_en, VALUES(ultima_interaccion_en)), VALUES(ultima_interaccion_en)),
    estado = 'activo';
