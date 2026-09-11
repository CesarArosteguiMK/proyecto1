-- Perfil maestro de puesto para Reclutamiento.
-- EJECUTAR ÚNICAMENTE EN LA BASE LOCAL sparta_ddl_prueba.
-- puesto_id y departamento_id son referencias lógicas a estado_cuenta;
-- no llevan llave foránea porque el catálogo corporativo vive en otra base.

CREATE TABLE IF NOT EXISTS reclutamiento_perfil_puesto (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    puesto_id INT UNSIGNED NOT NULL,
    departamento_id INT UNSIGNED NULL,
    puesto_nombre_referencia VARCHAR(180) NULL,
    departamento_nombre_referencia VARCHAR(180) NULL,
    version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    objetivo_puesto TEXT NOT NULL,
    descripcion_general TEXT NULL,
    funciones_principales TEXT NULL,
    responsabilidades TEXT NULL,
    indicadores_exito TEXT NULL,
    nivel_jerarquico ENUM('operativo', 'especialista', 'coordinacion', 'jefatura', 'gerencia', 'direccion', 'otro') NOT NULL DEFAULT 'otro',
    reporta_a_puesto_id INT UNSIGNED NULL,
    reporta_a_nombre_referencia VARCHAR(180) NULL,
    personal_a_cargo_min SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    personal_a_cargo_max SMALLINT UNSIGNED NULL,
    modalidad ENUM('presencial', 'hibrida', 'remota', 'campo', 'por_definir') NOT NULL DEFAULT 'por_definir',
    tipo_jornada ENUM('tiempo_completo', 'medio_tiempo', 'por_horas', 'temporal', 'por_definir') NOT NULL DEFAULT 'por_definir',
    horario_referencia VARCHAR(300) NULL,
    disponibilidad_viajar TINYINT(1) NOT NULL DEFAULT 0,
    disponibilidad_rol_turnos TINYINT(1) NOT NULL DEFAULT 0,
    escolaridad_minima VARCHAR(180) NULL,
    carrera_o_area_estudio TEXT NULL,
    experiencia_anos_min DECIMAL(4,1) NULL,
    experiencia_requerida TEXT NULL,
    conocimientos_tecnicos TEXT NULL,
    herramientas_y_sistemas TEXT NULL,
    idiomas TEXT NULL,
    certificaciones TEXT NULL,
    condiciones_trabajo TEXT NULL,
    rango_salarial_referencia VARCHAR(180) NULL,
    observaciones TEXT NULL,
    fuente VARCHAR(120) NOT NULL DEFAULT 'local_reclutamiento',
    revisado_en DATE NULL,
    proxima_revision_en DATE NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_por_persona_id INT UNSIGNED NULL,
    actualizado_por_persona_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_reclutamiento_perfil_puesto_puesto (puesto_id),
    KEY ix_reclutamiento_perfil_puesto_departamento_activo (departamento_id, activo),
    KEY ix_reclutamiento_perfil_puesto_estado_revision (activo, proxima_revision_en),
    KEY ix_reclutamiento_perfil_puesto_reporta_a (reporta_a_puesto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Integración prevista:
--   reclutamiento_perfil_puesto.puesto_id           -> estado_cuenta.puesto.id
--   reclutamiento_perfil_puesto.departamento_id     -> estado_cuenta.departamento.id
--   reclutamiento_puesto_competencia.puesto_id      -> mismo puesto_id
--   reclutamiento_puesto_requisito.puesto_id        -> mismo puesto_id
