CREATE TABLE IF NOT EXISTS conect_facebook_publicacion (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  facebook_post_id VARCHAR(100) NULL,
  contenido TEXT NOT NULL,
  imagen_nombre VARCHAR(255) NULL,
  estado ENUM('publicada','error') NOT NULL,
  detalle_error TEXT NULL,
  respuesta_json LONGTEXT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  publicado_en DATETIME NULL,
  UNIQUE KEY uq_conect_facebook_publicacion_id (facebook_post_id),
  KEY idx_conect_facebook_publicacion_estado_fecha (estado, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
