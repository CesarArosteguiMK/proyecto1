CREATE TABLE IF NOT EXISTS conect_messenger_mensaje (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  messenger_message_id VARCHAR(191) NOT NULL,
  direccion ENUM('entrante','saliente') NOT NULL,
  contacto_id VARCHAR(191) NOT NULL,
  nombre_contacto VARCHAR(191) NULL,
  cuerpo TEXT NOT NULL,
  payload_json LONGTEXT NULL,
  recibido_en DATETIME NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_conect_messenger_message_id (messenger_message_id),
  KEY idx_conect_messenger_contacto_fecha (contacto_id, recibido_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conect_messenger_evento (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payload_json LONGTEXT NOT NULL,
  recibido_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_conect_messenger_evento_fecha (recibido_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
