-- Prospecto local para validar la revisión de un CV con baja afinidad al puesto.
INSERT INTO reclutamiento_prospecto (nombre, apellido_paterno, telefono, email, origen_principal, acepta_aviso_privacidad, fecha_aceptacion_aviso)
SELECT 'Jorge', 'Ramírez', '525500000000', 'jorge.ramirez@example.invalid', 'registro_directo', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM reclutamiento_prospecto WHERE email = 'jorge.ramirez@example.invalid');

SET @prospecto_jorge = (SELECT id FROM reclutamiento_prospecto WHERE email = 'jorge.ramirez@example.invalid' ORDER BY id DESC LIMIT 1);
SET @vacante_principal = (SELECT id FROM reclutamiento_vacante WHERE titulo = 'Ejecutivo de cobranza' ORDER BY id LIMIT 1);

INSERT INTO reclutamiento_prospecto_vacante (prospecto_id, vacante_id, etapa, origen_detalle, fecha_postulacion)
SELECT @prospecto_jorge, @vacante_principal, 'recibido', 'Registro directo para revisión de CV', NOW()
WHERE @vacante_principal IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM reclutamiento_prospecto_vacante WHERE prospecto_id = @prospecto_jorge AND vacante_id = @vacante_principal);

INSERT INTO reclutamiento_archivo (prospecto_id, tipo, nombre_original, mime_type, tamano_bytes, ruta_storage, fecha_carga, activo)
SELECT @prospecto_jorge, 'cv', 'cv_jorge_ramirez_perfil_inicial.pdf', 'application/pdf', 0,
       'C:/xampp/htdocs/sparta_proyecto/backend/storage/reclutamiento/cvs/cv_jorge_ramirez_perfil_inicial.pdf', NOW(), 1
WHERE NOT EXISTS (
    SELECT 1 FROM reclutamiento_archivo
    WHERE prospecto_id = @prospecto_jorge AND nombre_original = 'cv_jorge_ramirez_perfil_inicial.pdf' AND activo = 1
);
