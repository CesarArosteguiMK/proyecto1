-- Plantillas corporativas de Canva. La URL es directa: no se integra la API de Canva.
CREATE TABLE IF NOT EXISTS reclutamiento_plantilla_canva (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(180) NOT NULL,
    canal ENUM('facebook','instagram','whatsapp','x','tiktok','otro') NOT NULL,
    formato VARCHAR(30) NULL,
    canva_url VARCHAR(700) NOT NULL,
    campos_permitidos_json LONGTEXT NULL,
    estado ENUM('activa','inactiva') NOT NULL DEFAULT 'activa',
    creado_por_persona_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_reclutamiento_plantilla_canva_canal (canal, estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE reclutamiento_publicacion
    ADD COLUMN IF NOT EXISTS plantilla_canva_id BIGINT UNSIGNED NULL AFTER archivo_id,
    ADD KEY IF NOT EXISTS ix_reclutamiento_publicacion_plantilla_canva (plantilla_canva_id),
    ADD CONSTRAINT fk_reclutamiento_publicacion_plantilla_canva
        FOREIGN KEY (plantilla_canva_id) REFERENCES reclutamiento_plantilla_canva(id);
