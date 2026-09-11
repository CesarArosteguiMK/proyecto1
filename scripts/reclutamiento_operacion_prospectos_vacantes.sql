-- Parámetros de operación editables sin cambiar código.
CREATE TABLE IF NOT EXISTS reclutamiento_parametro (
    clave VARCHAR(80) NOT NULL,
    valor_entero INT NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO reclutamiento_parametro (clave, valor_entero, descripcion) VALUES
('chat_dias_sin_cv_para_descarte', 8, 'Días naturales para descartar una conversación cuando se solicitó CV y no se recibió.'),
('chat_dias_maximo_inactividad', 8, 'Días naturales máximos sin actividad permitidos en una conversación abierta.'),
('lider_dias_revision_urgente', 2, 'Días máximos de revisión para vacante urgente.'),
('lider_dias_revision_alta', 3, 'Días máximos de revisión para vacante de prioridad alta.'),
('lider_dias_revision_normal', 4, 'Días máximos de revisión para vacante de prioridad normal.')
ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion);

CREATE TABLE IF NOT EXISTS reclutamiento_descarte (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    prospecto_vacante_id BIGINT UNSIGNED NOT NULL,
    motivo VARCHAR(500) NOT NULL,
    origen ENUM('lider','gestor','chat_sin_cv','chat_inactivo') NOT NULL,
    descartado_por_persona_id INT NULL,
    descartado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_reclutamiento_descarte_pv (prospecto_vacante_id),
    KEY ix_reclutamiento_descarte_fecha (descartado_en),
    CONSTRAINT fk_reclutamiento_descarte_pv FOREIGN KEY (prospecto_vacante_id) REFERENCES reclutamiento_prospecto_vacante(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ajusta asignaciones existentes a la regla de plazo vigente por prioridad.
UPDATE reclutamiento_asignacion_lider a
INNER JOIN reclutamiento_prospecto_vacante pv ON pv.id = a.prospecto_vacante_id
INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
SET a.fecha_limite = DATE_ADD(a.fecha_asignacion, INTERVAL CASE v.prioridad WHEN 'urgente' THEN 2 WHEN 'alta' THEN 3 ELSE 4 END DAY)
WHERE a.estatus IN ('pendiente', 'en_revision');
