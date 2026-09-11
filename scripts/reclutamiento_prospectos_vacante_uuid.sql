-- Identificador de negocio estable para ligar prospectos, vacantes y WhatsApp.
-- Se ejecuta únicamente sobre la base local de Reclutamiento.
ALTER TABLE reclutamiento_prospecto_vacante
    ADD COLUMN IF NOT EXISTS vacante_uuid CHAR(36) NULL AFTER vacante_id,
    ADD KEY IF NOT EXISTS ix_reclutamiento_prospecto_vacante_uuid (vacante_uuid);

UPDATE reclutamiento_prospecto_vacante pv
INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
SET pv.vacante_uuid = v.vacante_uuid
WHERE pv.vacante_uuid IS NULL OR pv.vacante_uuid = '';

ALTER TABLE conect_wa_automatizacion_interaccion
    ADD COLUMN IF NOT EXISTS vacante_uuid CHAR(36) NULL AFTER vacante_id,
    ADD KEY IF NOT EXISTS ix_conect_wa_automatizacion_vacante_uuid (vacante_uuid);

UPDATE conect_wa_automatizacion_interaccion i
INNER JOIN reclutamiento_vacante v ON v.id = i.vacante_id
SET i.vacante_uuid = v.vacante_uuid
WHERE i.vacante_id IS NOT NULL AND (i.vacante_uuid IS NULL OR i.vacante_uuid = '');

ALTER TABLE conect_wa_cv_reclutamiento
    ADD COLUMN IF NOT EXISTS vacante_uuid CHAR(36) NULL AFTER vacante_id,
    ADD KEY IF NOT EXISTS ix_conect_wa_cv_vacante_uuid (vacante_uuid);

UPDATE conect_wa_cv_reclutamiento c
INNER JOIN reclutamiento_vacante v ON v.id = c.vacante_id
SET c.vacante_uuid = v.vacante_uuid
WHERE c.vacante_id IS NOT NULL AND (c.vacante_uuid IS NULL OR c.vacante_uuid = '');
