-- Automatización conversacional de reclutamiento para Conect WA.
-- Conserva el menú exacto enviado a cada contacto para que una respuesta
-- posterior se resuelva contra esa fotografía, no contra el catálogo actual.

CREATE TABLE IF NOT EXISTS conect_wa_automatizacion_interaccion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    wa_message_id VARCHAR(191) NOT NULL,
    phone_number_id VARCHAR(64) NOT NULL,
    telefono VARCHAR(32) NOT NULL,
    tipo ENUM('saludo', 'menu_enviado', 'seleccion_vacante', 'referencia_vacante') NOT NULL,
    texto_entrada TEXT NULL,
    menu_id BIGINT UNSIGNED NULL,
    vacante_id BIGINT UNSIGNED NULL,
    detalle_json LONGTEXT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_conect_wa_automatizacion_mensaje (wa_message_id),
    KEY ix_conect_wa_automatizacion_contacto (phone_number_id, telefono, creado_en),
    KEY ix_conect_wa_automatizacion_menu (menu_id),
    KEY ix_conect_wa_automatizacion_vacante (vacante_id),
    CONSTRAINT fk_conect_wa_automatizacion_vacante
        FOREIGN KEY (vacante_id) REFERENCES reclutamiento_vacante(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conect_wa_automatizacion_menu (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    phone_number_id VARCHAR(64) NOT NULL,
    telefono VARCHAR(32) NOT NULL,
    mensaje_origen_id VARCHAR(191) NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_conect_wa_automatizacion_menu_origen (mensaje_origen_id),
    KEY ix_conect_wa_automatizacion_menu_contacto (phone_number_id, telefono, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conect_wa_automatizacion_menu_opcion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    menu_id BIGINT UNSIGNED NOT NULL,
    opcion TINYINT UNSIGNED NOT NULL,
    vacante_id BIGINT UNSIGNED NOT NULL,
    titulo_vacante VARCHAR(180) NOT NULL,
    estatus_vacante_al_enviar VARCHAR(40) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_conect_wa_automatizacion_opcion (menu_id, opcion),
    KEY ix_conect_wa_automatizacion_opcion_vacante (vacante_id),
    CONSTRAINT fk_conect_wa_automatizacion_opcion_menu
        FOREIGN KEY (menu_id) REFERENCES conect_wa_automatizacion_menu(id) ON DELETE CASCADE,
    CONSTRAINT fk_conect_wa_automatizacion_opcion_vacante
        FOREIGN KEY (vacante_id) REFERENCES reclutamiento_vacante(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
