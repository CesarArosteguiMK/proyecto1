-- Agenda de entrevistas: datos propios de Reclutamiento y trazabilidad del envío real por Conect WA.
CREATE TABLE IF NOT EXISTS reclutamiento_entrevista (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    prospecto_vacante_id BIGINT UNSIGNED NOT NULL,
    responsable_persona_id BIGINT UNSIGNED NOT NULL,
    fecha_programada DATETIME NOT NULL,
    modalidad ENUM('presencial','virtual','telefonica') NOT NULL,
    ubicacion_o_liga VARCHAR(500) NOT NULL,
    enlace_maps VARCHAR(1000) NULL,
    instrucciones_llegada TEXT NULL,
    duracion_minutos SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    observaciones TEXT NULL,
    estado ENUM('programada','aceptada','rechazada','reagendada','cancelada','realizada') NOT NULL DEFAULT 'programada',
    respuesta_en DATETIME NULL,
    motivo_respuesta VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_reclutamiento_entrevista_postulacion (prospecto_vacante_id),
    KEY ix_reclutamiento_entrevista_estado_fecha (estado, fecha_programada),
    CONSTRAINT fk_reclutamiento_entrevista_postulacion FOREIGN KEY (prospecto_vacante_id) REFERENCES reclutamiento_prospecto_vacante(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reclutamiento_comunicacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    prospecto_vacante_id BIGINT UNSIGNED NOT NULL,
    entrevista_id BIGINT UNSIGNED NULL,
    tipo ENUM('entrevista_invitacion','entrevista_recordatorio','entrevista_reprogramacion','entrevista_cancelacion','entrevista_respuesta','postulacion_no_seleccionada') NOT NULL,
    texto_24h TEXT NULL,
    plantilla_nombre VARCHAR(120) NULL,
    plantilla_idioma VARCHAR(16) NULL,
    plantilla_variables_json LONGTEXT NULL,
    wa_message_id VARCHAR(191) NULL,
    estado_envio ENUM('solicitado','enviado','fallido','entregado','leido','recibido','pendiente_plantilla','sin_destino') NOT NULL DEFAULT 'solicitado',
    detalle_error TEXT NULL,
    solicitada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    enviada_en DATETIME NULL,
    referencia_origen VARCHAR(120) NOT NULL,
    PRIMARY KEY (id),
    KEY ix_reclutamiento_comunicacion_postulacion (prospecto_vacante_id),
    KEY ix_reclutamiento_comunicacion_entrevista (entrevista_id),
    KEY ix_reclutamiento_comunicacion_wa (wa_message_id),
    UNIQUE KEY uk_reclutamiento_comunicacion_origen (prospecto_vacante_id, tipo, referencia_origen),
    CONSTRAINT fk_reclutamiento_comunicacion_postulacion FOREIGN KEY (prospecto_vacante_id) REFERENCES reclutamiento_prospecto_vacante(id),
    CONSTRAINT fk_reclutamiento_comunicacion_entrevista FOREIGN KEY (entrevista_id) REFERENCES reclutamiento_entrevista(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aplicar también en instalaciones que ya tenían Prospectos antes de agenda.
ALTER TABLE reclutamiento_prospecto_vacante
    MODIFY etapa ENUM('recibido','en_revision','preseleccionado','asignado_lider','entrevista','entrevista_programada','descartado','enviado_contratacion','contratado') NOT NULL DEFAULT 'recibido';
ALTER TABLE reclutamiento_comunicacion
    MODIFY tipo ENUM('entrevista_invitacion','entrevista_recordatorio','entrevista_reprogramacion','entrevista_cancelacion','entrevista_respuesta','postulacion_no_seleccionada') NOT NULL,
    MODIFY estado_envio ENUM('solicitado','enviado','fallido','entregado','leido','recibido','pendiente_plantilla','sin_destino') NOT NULL DEFAULT 'solicitado';
ALTER TABLE reclutamiento_entrevista
    ADD COLUMN IF NOT EXISTS enlace_maps VARCHAR(1000) NULL AFTER ubicacion_o_liga,
    ADD COLUMN IF NOT EXISTS instrucciones_llegada TEXT NULL AFTER enlace_maps;
