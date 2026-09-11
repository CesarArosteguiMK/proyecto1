-- Datos operativos propios de la ficha de vacante.
ALTER TABLE reclutamiento_vacante
    ADD COLUMN IF NOT EXISTS area_nombre VARCHAR(150) NULL AFTER titulo,
    ADD COLUMN IF NOT EXISTS numero_plazas SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER rango_salarial_texto,
    ADD COLUMN IF NOT EXISTS motivo_solicitud VARCHAR(120) NULL AFTER numero_plazas,
    ADD COLUMN IF NOT EXISTS solicitante_persona_id INT NULL AFTER jefe_responsable_persona_id,
    ADD COLUMN IF NOT EXISTS publicado_por_persona_id INT NULL AFTER creado_por_persona_id,
    ADD COLUMN IF NOT EXISTS publicado_en DATETIME NULL AFTER publicado_por_persona_id;

ALTER TABLE reclutamiento_vacante
    MODIFY COLUMN estatus ENUM('borrador','pendiente_autorizacion','autorizada','publicada','en_revision','activa','pausada','cubierta','cancelada','cerrada') NOT NULL DEFAULT 'borrador';

CREATE TABLE IF NOT EXISTS reclutamiento_vacante_autorizacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    vacante_id BIGINT UNSIGNED NOT NULL,
    dictamen ENUM('pendiente','autorizada','rechazada') NOT NULL DEFAULT 'pendiente',
    autorizado_por_persona_id INT NULL,
    autorizado_en DATETIME NULL,
    comentario TEXT NULL,
    creado_por_persona_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_reclutamiento_vacante_autorizacion_vacante (vacante_id, created_at),
    KEY ix_reclutamiento_vacante_autorizacion_dictamen (dictamen),
    CONSTRAINT fk_reclutamiento_vacante_autorizacion_vacante
        FOREIGN KEY (vacante_id) REFERENCES reclutamiento_vacante(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
