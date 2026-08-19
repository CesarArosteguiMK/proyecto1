-- Entorno local únicamente. No contiene ni importa datos productivos.
-- Tabla puente local: el modelo verifica esta columna en el esquema principal
-- antes de consultar las tablas documentales de estado_cuenta.
CREATE TABLE IF NOT EXISTS sparta_ddl_prueba.persona (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo_contpac VARCHAR(30) NOT NULL DEFAULT '',
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE DATABASE IF NOT EXISTS estado_cuenta
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE estado_cuenta;

CREATE TABLE IF NOT EXISTS rrhh_empresas (
    id INT UNSIGNED NOT NULL,
    nombre_comercial VARCHAR(150) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS departamento (
    id INT UNSIGNED NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS puesto (
    id INT UNSIGNED NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    departamento_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_puesto_departamento (departamento_id),
    CONSTRAINT fk_local_puesto_departamento
        FOREIGN KEY (departamento_id) REFERENCES departamento (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS persona (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    numero_empleado VARCHAR(30) NOT NULL,
    codigo_contpac VARCHAR(30) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    segundo_nombre VARCHAR(100) NULL,
    apellidop VARCHAR(100) NOT NULL,
    apellidom VARCHAR(100) NULL,
    correo VARCHAR(180) NOT NULL,
    estatus VARCHAR(30) NOT NULL DEFAULT 'Activo',
    id_empresa INT UNSIGNED NULL,
    es_externo TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_local_persona_numero_empleado (numero_empleado),
    UNIQUE KEY uq_local_persona_codigo_contpac (codigo_contpac),
    KEY idx_local_persona_expediente (estatus, es_externo, id_empresa),
    CONSTRAINT fk_local_persona_empresa
        FOREIGN KEY (id_empresa) REFERENCES rrhh_empresas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS asigna_puesto (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_persona INT UNSIGNED NOT NULL,
    id_puesto INT UNSIGNED NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_local_asigna_puesto_persona (id_persona, activo),
    CONSTRAINT fk_local_asigna_puesto_persona
        FOREIGN KEY (id_persona) REFERENCES persona (id),
    CONSTRAINT fk_local_asigna_puesto_puesto
        FOREIGN KEY (id_puesto) REFERENCES puesto (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS documento (
    id INT UNSIGNED NOT NULL,
    clave VARCHAR(100) NOT NULL,
    nombre VARCHAR(180) NOT NULL,
    obligatorio TINYINT(1) NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_local_documento_clave (clave),
    KEY idx_local_documento_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS carga_documento_persona (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_persona INT UNSIGNED NOT NULL,
    id_documento INT UNSIGNED NOT NULL,
    archivo VARCHAR(255) NOT NULL,
    fecha_carga DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_local_carga_documento_persona (id_persona, id_documento, fecha_carga),
    CONSTRAINT fk_local_carga_persona
        FOREIGN KEY (id_persona) REFERENCES persona (id),
    CONSTRAINT fk_local_carga_documento
        FOREIGN KEY (id_documento) REFERENCES documento (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO rrhh_empresas (id, nombre_comercial) VALUES
    (1, 'MaxiKash Pruebas');

INSERT IGNORE INTO departamento (id, nombre) VALUES
    (1, 'Capital Humano Pruebas');

INSERT IGNORE INTO puesto (id, nombre, departamento_id) VALUES
    (1, 'Colaborador de Pruebas', 1);

INSERT IGNORE INTO persona
    (id, numero_empleado, codigo_contpac, nombres, segundo_nombre, apellidop, apellidom, correo, estatus, id_empresa, es_externo)
VALUES
    (900001, 'TEST-0001', 'TEST-0001', 'Colaborador', 'Completo', 'Prueba', NULL, 'colaborador.completo@example.test', 'Activo', 1, 0),
    (900002, 'TEST-0002', 'TEST-0002', 'Colaborador', 'Parcial', 'Prueba', NULL, 'colaborador.parcial@example.test', 'Activo', 1, 0),
    (900003, 'TEST-0003', 'TEST-0003', 'Colaborador', 'SinDocumentos', 'Prueba', NULL, 'colaborador.vacio@example.test', 'Activo', 1, 0);

INSERT IGNORE INTO asigna_puesto (id_persona, id_puesto, activo) VALUES
    (900001, 1, 1), (900002, 1, 1), (900003, 1, 1);

INSERT IGNORE INTO documento (id, clave, nombre, obligatorio, activo) VALUES
    (8, 'CURP', 'CURP', 1, 1),
    (9, 'IDENTIFICACION_OFICIAL', 'Identificacion Oficial', 1, 1),
    (11, 'COMPROBANTE_DOMICILIO', 'Comprobante de Domicilio', 1, 1),
    (12, 'ACTA_NACIMIENTO', 'Acta de Nacimiento', 1, 1),
    (17, 'SOLICITUD_INTERNA', 'Solicitud interna', 1, 1),
    (18, 'CV_SOLICITUD_TRABAJO', 'CV o Solicitud de Trabajo', 1, 1),
    (22, 'CONSTANCIA_SITUACION_FISCAL', 'Constancia de Situacion Fiscal', 1, 1),
    (23, 'NUMERO_SEGURIDAD_SOCIAL', 'Numero de Seguridad Social', 1, 1),
    (24, 'HOJA_RETENCION', 'Hoja de Retencion FONACOT o INFONAVIT', 1, 1),
    (25, 'ESTADO_CUENTA', 'Estado de Cuenta', 1, 1),
    (28, 'CONTRATO_FIRMADO', 'Contrato firmado', 1, 1),
    (29, 'ARCHIVO_FAD', 'Archivo .FAD', 1, 1),
    (30, 'VALIDACION_SAT', 'Validacion SAT', 1, 1),
    (31, 'LLAVE_VECTOR', 'Llave vector', 1, 1),
    (32, 'PRUEBA_CENTAVO', 'Prueba centavo', 1, 1),
    (33, 'SEMANAS_COTIZADAS_IMSS_SEGUNDOS_PATRONES', 'Semanas cotizadas IMSS', 1, 1);

INSERT IGNORE INTO carga_documento_persona (id_persona, id_documento, archivo, fecha_carga)
SELECT 900001, d.id, CONCAT('fixture-', d.id, '.pdf'), '2026-08-07 12:00:00'
FROM documento d
WHERE d.id IN (8, 9, 11, 12, 17, 18, 22, 23, 24, 25, 28, 29, 30, 31, 32, 33);

INSERT IGNORE INTO carga_documento_persona (id_persona, id_documento, archivo, fecha_carga) VALUES
    (900002, 8, 'fixture-curp.pdf', '2026-08-07 12:00:00'),
    (900002, 9, 'fixture-identificacion.pdf', '2026-08-07 12:01:00'),
    (900002, 11, 'fixture-domicilio.pdf', '2026-08-07 12:02:00');
