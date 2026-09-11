-- Perfil exclusivo para difusión y marketing de atracción.
INSERT INTO reclutamiento_rol (clave, nombre, descripcion, activo)
VALUES ('marketing', 'Marketing', 'Gestiona campañas, creativos, publicaciones y métricas de atracción.', 1)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), descripcion = VALUES(descripcion), activo = 1;

SET @rol_marketing = (SELECT id FROM reclutamiento_rol WHERE clave = 'marketing' LIMIT 1);

INSERT INTO reclutamiento_rol_permiso (rol_id, permiso_id)
SELECT @rol_marketing, id FROM reclutamiento_permiso
WHERE clave IN ('dashboard', 'vacancies', 'campaigns', 'metrics')
ON DUPLICATE KEY UPDATE permiso_id = VALUES(permiso_id);
