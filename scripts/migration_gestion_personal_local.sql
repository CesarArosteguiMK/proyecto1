-- Entorno local exclusivamente. Estructura mínima para medir Gestión de Personal.
-- No ejecutar en producción.
USE sparta_ddl_prueba;

ALTER TABLE persona
    ADD COLUMN IF NOT EXISTS numero_empleado VARCHAR(30) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS es_externo TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS nombres VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS segundo_nombre VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS apellidop VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS apellidom VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS correo VARCHAR(180) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS estatus VARCHAR(30) NOT NULL DEFAULT 'Activo',
    ADD COLUMN IF NOT EXISTS user_name VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS id_pais INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS fecha_ingreso DATE NULL,
    ADD COLUMN IF NOT EXISTS fecha_registro DATETIME NULL;

CREATE TABLE IF NOT EXISTS perfil (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_persona INT UNSIGNED NOT NULL,
    foto VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_local_perfil_persona (id_persona)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS paises (
    id INT UNSIGNED NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    codigo_iso VARCHAR(10) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS departamento_organizacional (
    id INT UNSIGNED NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    id_empresa INT UNSIGNED NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS direcciones_organizacion (
    id INT UNSIGNED NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    id_empresa INT UNSIGNED NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS asigna_direcciones (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_departamento_organizacional INT UNSIGNED NOT NULL,
    id_direccion INT UNSIGNED NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_local_asigna_direcciones_area (id_departamento_organizacional, activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rrhh_empresas (
    id INT UNSIGNED NOT NULL,
    nombre_comercial VARCHAR(150) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS departamento (
    id INT UNSIGNED NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    id_departamento_organizacional INT UNSIGNED NULL,
    id_empresa INT UNSIGNED NULL,
    id_pais INT UNSIGNED NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS puesto (
    id INT UNSIGNED NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    departamento_id INT UNSIGNED NOT NULL,
    nivel INT NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_local_puesto_departamento (departamento_id, activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS asigna_puesto (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_persona INT UNSIGNED NOT NULL,
    id_puesto INT UNSIGNED NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_local_asigna_puesto (id_persona, id_puesto),
    KEY idx_local_asigna_puesto_persona (id_persona, activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS asigna_jefe (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_persona INT UNSIGNED NOT NULL,
    id_jefe INT UNSIGNED NULL,
    id_vacante_jefe INT UNSIGNED NULL,
    fecha_fin DATE NULL,
    PRIMARY KEY (id),
    KEY idx_local_asigna_jefe_persona (id_persona, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vacantes_personal (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_puesto INT UNSIGNED NULL,
    estatus VARCHAR(30) NOT NULL DEFAULT 'Activa',
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reingresos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_persona INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_local_reingresos_persona (id_persona)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS privilegios_departamento (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    idPersona INT UNSIGNED NOT NULL,
    idPuesto INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_local_privilegio_persona_puesto (idPersona, idPuesto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO paises (id, nombre, codigo_iso) VALUES (1, 'Mexico', 'mx');
INSERT IGNORE INTO rrhh_empresas (id, nombre_comercial) VALUES (1, 'MaxiKash Pruebas');
INSERT IGNORE INTO departamento_organizacional (id, nombre, id_empresa) VALUES (1, 'Capital Humano Pruebas', 1);
INSERT IGNORE INTO direcciones_organizacion (id, nombre, id_empresa) VALUES (1, 'Direccion Pruebas', 1);
INSERT IGNORE INTO asigna_direcciones (id_departamento_organizacional, id_direccion, activo) VALUES (1, 1, 1);

INSERT INTO departamento (id, nombre, activo, id_departamento_organizacional, id_empresa, id_pais)
SELECT id, nombre, 1, 1, 1, 1 FROM estado_cuenta.departamento
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), activo = 1;

INSERT INTO puesto (id, nombre, departamento_id, nivel, activo)
SELECT id, nombre, departamento_id, 1, 1 FROM estado_cuenta.puesto
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), departamento_id = VALUES(departamento_id), activo = 1;

INSERT INTO persona (id, numero_empleado, codigo_contpac, es_externo, nombres, segundo_nombre, apellidop, apellidom, correo, estatus, user_name, id_pais, fecha_ingreso, fecha_registro)
SELECT id, numero_empleado, codigo_contpac, es_externo, nombres, segundo_nombre, apellidop, apellidom, correo, estatus, CONCAT('local_', id), 1, '2026-01-01', '2026-01-01 00:00:00'
FROM estado_cuenta.persona
ON DUPLICATE KEY UPDATE numero_empleado = VALUES(numero_empleado), nombres = VALUES(nombres), segundo_nombre = VALUES(segundo_nombre), apellidop = VALUES(apellidop), apellidom = VALUES(apellidom), correo = VALUES(correo), estatus = VALUES(estatus), es_externo = VALUES(es_externo);

INSERT IGNORE INTO asigna_puesto (id_persona, id_puesto, activo)
SELECT id_persona, id_puesto, activo FROM estado_cuenta.asigna_puesto;

INSERT IGNORE INTO privilegios_departamento (idPersona, idPuesto)
SELECT 1, id FROM puesto;
