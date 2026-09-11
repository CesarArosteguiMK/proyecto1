CREATE TABLE IF NOT EXISTS conect_wa_mensaje (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wa_message_id VARCHAR(191) NOT NULL,
  phone_number_id VARCHAR(64) NOT NULL DEFAULT '',
  direccion ENUM('entrante','saliente') NOT NULL,
  telefono VARCHAR(32) NOT NULL DEFAULT '',
  contacto_nombre VARCHAR(160) NOT NULL DEFAULT '',
  tipo VARCHAR(32) NOT NULL DEFAULT 'text',
  cuerpo TEXT NOT NULL,
  estado_entrega VARCHAR(32) NULL,
  payload_json LONGTEXT NULL,
  recibido_en DATETIME NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_conect_wa_message_id (wa_message_id),
  KEY idx_conect_wa_mensaje_linea_contacto_fecha (phone_number_id, telefono, recibido_en),
  KEY idx_conect_wa_mensaje_contacto_fecha (telefono, recibido_en),
  KEY idx_conect_wa_mensaje_fecha (recibido_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conect_wa_evento (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payload_json LONGTEXT NOT NULL,
  recibido_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_conect_wa_evento_fecha (recibido_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conect_wa_archivo (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wa_message_id VARCHAR(191) NOT NULL,
  media_id VARCHAR(191) NOT NULL,
  nombre_original VARCHAR(255) NOT NULL DEFAULT 'documento.pdf',
  mime_type VARCHAR(100) NOT NULL DEFAULT '',
  tamano_bytes BIGINT UNSIGNED NULL,
  ruta_privada VARCHAR(500) NULL,
  estado ENUM('pendiente','descargado','rechazado','error') NOT NULL DEFAULT 'pendiente',
  detalle_error VARCHAR(500) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  descargado_en DATETIME NULL,
  UNIQUE KEY uq_conect_wa_archivo_mensaje (wa_message_id),
  KEY idx_conect_wa_archivo_media (media_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS conect_wa_contacto (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  telefono VARCHAR(32) NOT NULL,
  nombre VARCHAR(160) NOT NULL DEFAULT '',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_conect_wa_contacto_telefono (telefono),
  KEY idx_conect_wa_contacto_actualizado (actualizado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO conect_wa_contacto (telefono, nombre, creado_en, actualizado_en)
SELECT telefono, MAX(contacto_nombre), MIN(creado_en), MAX(creado_en)
FROM conect_wa_mensaje
WHERE telefono <> ''
GROUP BY telefono
ON DUPLICATE KEY UPDATE nombre = CASE WHEN VALUES(nombre) <> '' THEN VALUES(nombre) ELSE nombre END;
