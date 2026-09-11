-- Regla por vacante: NULL no aplica; 0 asigna sin límite; 50-100 son umbrales válidos.
ALTER TABLE reclutamiento_vacante
    ADD COLUMN IF NOT EXISTS porcentaje_minimo_asignacion_lider TINYINT UNSIGNED NULL
    AFTER jefe_responsable_persona_id;
