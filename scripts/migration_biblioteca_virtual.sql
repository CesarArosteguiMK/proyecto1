-- Biblioteca Virtual. Ejecutable en sparta_ddl_prueba y, tras aprobacion, en produccion.
CREATE TABLE IF NOT EXISTS biblioteca_categoria (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(100) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id), UNIQUE KEY uq_bv_categoria_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS biblioteca_area (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(120) NOT NULL,
  codigo VARCHAR(10) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id), UNIQUE KEY uq_bv_area_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS biblioteca_tipo_documento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(100) NOT NULL,
  codigo VARCHAR(10) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id), UNIQUE KEY uq_bv_tipo_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS biblioteca_codigo_documental (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_area_organizacional INT NOT NULL,
  codigo_proceso CHAR(2) NOT NULL,
  codigo_iso CHAR(2) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bv_codigo_documental_area (id_area_organizacional)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS biblioteca_documento (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo VARCHAR(200) NOT NULL,
  descripcion TEXT NULL,
  id_categoria INT UNSIGNED NOT NULL,
  id_area INT UNSIGNED NOT NULL,
  id_tipo_documento INT UNSIGNED NOT NULL,
  codigo_documento VARCHAR(30) NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'borrador',
  fecha_vigencia_desde DATE NULL,
  fecha_vigencia_hasta DATE NULL,
  id_version_vigente BIGINT UNSIGNED NULL,
  creado_por INT NULL,
  actualizado_por INT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bv_documento_listado (estado, id_categoria, id_area, id_tipo_documento),
  KEY idx_bv_documento_vigencia (fecha_vigencia_desde, fecha_vigencia_hasta),
  UNIQUE KEY uq_bv_documento_codigo (codigo_documento),
  CONSTRAINT fk_bv_documento_categoria FOREIGN KEY (id_categoria) REFERENCES biblioteca_categoria(id),
  CONSTRAINT fk_bv_documento_area FOREIGN KEY (id_area) REFERENCES biblioteca_area(id),
  CONSTRAINT fk_bv_documento_tipo FOREIGN KEY (id_tipo_documento) REFERENCES biblioteca_tipo_documento(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS biblioteca_documento_version (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_documento BIGINT UNSIGNED NOT NULL,
  numero_version INT UNSIGNED NOT NULL,
  nombre_original VARCHAR(255) NOT NULL,
  ruta_archivo VARCHAR(500) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  tamano_bytes BIGINT UNSIGNED NOT NULL,
  hash_sha256 CHAR(64) NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'borrador',
  motivo_reemplazo TEXT NULL,
  publicado_por INT NULL,
  fecha_publicacion DATETIME NULL,
  creado_por INT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_bv_version_numero (id_documento, numero_version),
  KEY idx_bv_version_documento_estado (id_documento, estado),
  CONSTRAINT fk_bv_version_documento FOREIGN KEY (id_documento) REFERENCES biblioteca_documento(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS biblioteca_bitacora (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_documento BIGINT UNSIGNED NOT NULL,
  id_version BIGINT UNSIGNED NULL,
  accion VARCHAR(40) NOT NULL,
  detalle TEXT NULL,
  datos_json LONGTEXT NULL,
  id_usuario INT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_bv_bitacora_documento_fecha (id_documento, fecha_creacion),
  CONSTRAINT fk_bv_bitacora_documento FOREIGN KEY (id_documento) REFERENCES biblioteca_documento(id) ON DELETE RESTRICT,
  CONSTRAINT fk_bv_bitacora_version FOREIGN KEY (id_version) REFERENCES biblioteca_documento_version(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Consultas reales a documentos; una misma persona sólo genera una visita cada cinco minutos por documento.
CREATE TABLE IF NOT EXISTS biblioteca_documento_visita (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_documento BIGINT UNSIGNED NOT NULL,
  id_version BIGINT UNSIGNED NULL,
  id_usuario INT NOT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bv_visita_documento_usuario_fecha (id_documento, id_usuario, fecha_creacion),
  CONSTRAINT fk_bv_visita_documento FOREIGN KEY (id_documento) REFERENCES biblioteca_documento(id) ON DELETE RESTRICT,
  CONSTRAINT fk_bv_visita_version FOREIGN KEY (id_version) REFERENCES biblioteca_documento_version(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bitácora transversal del módulo: diagnósticos y operaciones técnicas, sin duplicar la bitácora por documento.
CREATE TABLE IF NOT EXISTS biblioteca_modulo_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  evento VARCHAR(60) NOT NULL,
  detalle TEXT NULL,
  datos_json LONGTEXT NULL,
  id_usuario INT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bv_modulo_log_evento_fecha (evento, fecha_creacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO biblioteca_categoria (nombre) VALUES ('Política'), ('Procedimiento'), ('Manual'), ('Normativa');
INSERT IGNORE INTO biblioteca_area (nombre) VALUES ('Capital Humano'), ('Operaciones'), ('Cobranza'), ('Corporativo');
INSERT IGNORE INTO biblioteca_tipo_documento (nombre) VALUES ('PDF'), ('Guía'), ('Formato'), ('Lineamiento');

-- Evolución compatible para entornos donde las tablas ya existían.
ALTER TABLE biblioteca_area ADD COLUMN IF NOT EXISTS codigo VARCHAR(10) NULL AFTER nombre;
ALTER TABLE biblioteca_tipo_documento ADD COLUMN IF NOT EXISTS codigo VARCHAR(10) NULL AFTER nombre;
ALTER TABLE biblioteca_documento ADD COLUMN IF NOT EXISTS codigo_documento VARCHAR(30) NULL AFTER id_tipo_documento;
ALTER TABLE biblioteca_documento ADD UNIQUE INDEX IF NOT EXISTS uq_bv_documento_codigo (codigo_documento);

UPDATE biblioteca_area SET codigo = CASE nombre
  WHEN 'Capital Humano' THEN 'CH' WHEN 'Operaciones' THEN 'OP'
  WHEN 'Cobranza' THEN 'COB' WHEN 'Corporativo' THEN 'COR' ELSE codigo END
WHERE codigo IS NULL OR codigo = '';
UPDATE biblioteca_tipo_documento SET codigo = CASE nombre
  WHEN 'PDF' THEN 'PDF' WHEN 'Guía' THEN 'G' WHEN 'Formato' THEN 'F'
  WHEN 'Lineamiento' THEN 'L' ELSE codigo END
WHERE codigo IS NULL OR codigo = '';
INSERT IGNORE INTO biblioteca_tipo_documento (nombre, codigo) VALUES
  ('Manual', 'M'), ('Política', 'PL'), ('Procedimiento', 'PR'), ('Normativa', 'N');

-- Normalización: PDF es un formato de carga, no un tipo documental.
UPDATE biblioteca_tipo_documento SET codigo = CASE nombre
  WHEN 'Guía' THEN 'GU' WHEN 'Formato' THEN 'F' WHEN 'Lineamiento' THEN 'LI'
  WHEN 'Manual' THEN 'MA' WHEN 'Política' THEN 'PL' WHEN 'Procedimiento' THEN 'PR'
  WHEN 'Normativa' THEN 'NO' ELSE codigo END;
-- Si hubiera documentos clasificados como PDF en una instalación anterior, se conservan como Formato.
UPDATE biblioteca_documento
SET id_tipo_documento = (SELECT id FROM biblioteca_tipo_documento WHERE nombre = 'Formato' LIMIT 1)
WHERE id_tipo_documento = (SELECT id FROM biblioteca_tipo_documento WHERE nombre = 'PDF' LIMIT 1);
DELETE FROM biblioteca_tipo_documento WHERE nombre = 'PDF';
ALTER TABLE biblioteca_tipo_documento MODIFY COLUMN codigo VARCHAR(3) NOT NULL;

-- Conserva el consecutivo y normaliza el segmento de tipo en códigos existentes.
UPDATE biblioteca_documento d
INNER JOIN biblioteca_area a ON a.id = d.id_area
INNER JOIN biblioteca_tipo_documento t ON t.id = d.id_tipo_documento
SET d.codigo_documento = CONCAT(a.codigo, '-', t.codigo, '-', SUBSTRING_INDEX(d.codigo_documento, '-', -1))
WHERE d.codigo_documento REGEXP '^[A-Z0-9]+-[A-Z0-9]+-[0-9]+$';
