-- Sólo base local de pruebas: notificaciones internas del módulo Reclutamiento.
USE sparta_ddl_prueba;

CREATE TABLE IF NOT EXISTS reclutamiento_notificacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    persona_id INT NULL,
    tipo VARCHAR(80) NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    mensaje TEXT NOT NULL,
    canal ENUM('interna','email','whatsapp') NOT NULL DEFAULT 'interna',
    estado ENUM('pendiente','enviada','leida','fallida','cancelada') NOT NULL DEFAULT 'pendiente',
    programada_en DATETIME NULL,
    enviada_en DATETIME NULL,
    leida_en DATETIME NULL,
    referencia_tipo VARCHAR(80) NULL,
    referencia_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_recl_notificacion_persona_lectura (persona_id, leida_en, enviada_en),
    KEY idx_recl_notificacion_postulacion (referencia_tipo, referencia_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
