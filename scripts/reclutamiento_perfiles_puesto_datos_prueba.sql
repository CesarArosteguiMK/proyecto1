-- Usa IDs obtenidos por SELECT de puestos corporativos existentes y sólo escribe en sparta_ddl_prueba.
-- No ejecutar en producción. Eliminar con reclutamiento_perfiles_puesto_limpieza_prueba.sql.
-- Referencias corporativas verificadas en estado_cuenta.puesto:
--   80  Estrategas
--   24  Gestor Despacho
--   358 Asesor De Ventas
--   59  Desarrollador Jr

INSERT INTO reclutamiento_competencia_catalogo (clave, nombre, categoria, descripcion) VALUES
    ('COMUNICACION_EFECTIVA', 'Comunicación efectiva', 'blanda', 'Expresa ideas de forma clara y profesional.'),
    ('NEGOCIACION', 'Negociación', 'blanda', 'Busca acuerdos favorables respetando políticas y clientes.'),
    ('ORIENTACION_CLIENTE', 'Orientación al cliente', 'blanda', 'Identifica y atiende necesidades del cliente.'),
    ('ORIENTACION_RESULTADOS', 'Orientación a resultados', 'blanda', 'Da seguimiento a metas y compromisos.'),
    ('ORGANIZACION', 'Organización y seguimiento', 'blanda', 'Administra tareas, prioridades y registros.'),
    ('EXCEL_BASICO', 'Excel básico', 'herramienta', 'Usa hojas de cálculo para registros y seguimiento.'),
    ('PROGRAMACION', 'Programación', 'tecnica', 'Desarrolla y mantiene software con buenas prácticas.'),
    ('BASES_DATOS_SQL', 'Bases de datos SQL', 'tecnica', 'Consulta y modela información relacional.'),
    ('CONTROL_VERSIONES_GIT', 'Control de versiones con Git', 'herramienta', 'Colabora con control de cambios.'),
    ('RESOLUCION_PROBLEMAS', 'Resolución de problemas', 'blanda', 'Analiza causas y propone soluciones viables.')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), categoria = VALUES(categoria), descripcion = VALUES(descripcion), activo = 1;

INSERT INTO reclutamiento_requisito_catalogo (clave, nombre, tipo, descripcion) VALUES
    ('ESCOLARIDAD_MEDIA_SUPERIOR', 'Escolaridad media superior', 'formacion', 'Preparatoria, bachillerato o equivalente.'),
    ('ESCOLARIDAD_LICENCIATURA_TI', 'Licenciatura o ingeniería afín a TI', 'formacion', 'Formación relacionada con desarrollo de software.'),
    ('EXPERIENCIA_COMERCIAL', 'Experiencia comercial o de atención', 'experiencia', 'Experiencia general en ventas, cobranza o atención a clientes.'),
    ('EXPERIENCIA_DESARROLLO', 'Experiencia en desarrollo de software', 'experiencia', 'Experiencia general desarrollando o manteniendo software.'),
    ('DISPONIBILIDAD_HORARIO', 'Disponibilidad de horario', 'disponibilidad', 'Disponibilidad conforme a las necesidades operativas del puesto.'),
    ('DOCUMENTACION_LABORAL', 'Documentación laboral básica', 'documento', 'Documentación necesaria para continuar el proceso de contratación.')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), tipo = VALUES(tipo), descripcion = VALUES(descripcion), activo = 1;

INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 80, id, 3, 4, 1, 'Dato de prueba local temporal: puesto corporativo 80, Estrategas.', 1 FROM reclutamiento_competencia_catalogo WHERE clave = 'COMUNICACION_EFECTIVA'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 80, id, 3, 4, 1, 'Dato de prueba local temporal: puesto corporativo 80, Estrategas.', 2 FROM reclutamiento_competencia_catalogo WHERE clave = 'NEGOCIACION'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 80, id, 2, 3, 1, 'Dato de prueba local temporal: puesto corporativo 80, Estrategas.', 3 FROM reclutamiento_competencia_catalogo WHERE clave = 'ORGANIZACION'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 80, id, 2, 2, 0, 'Dato de prueba local temporal: puesto corporativo 80, Estrategas.', 4 FROM reclutamiento_competencia_catalogo WHERE clave = 'EXCEL_BASICO'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;

INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 358, id, 3, 4, 1, 'Dato de prueba local temporal: puesto corporativo 358, Asesor De Ventas.', 1 FROM reclutamiento_competencia_catalogo WHERE clave = 'COMUNICACION_EFECTIVA'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 358, id, 3, 4, 1, 'Dato de prueba local temporal: puesto corporativo 358, Asesor De Ventas.', 2 FROM reclutamiento_competencia_catalogo WHERE clave = 'ORIENTACION_CLIENTE'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 358, id, 3, 4, 1, 'Dato de prueba local temporal: puesto corporativo 358, Asesor De Ventas.', 3 FROM reclutamiento_competencia_catalogo WHERE clave = 'NEGOCIACION'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 358, id, 3, 3, 1, 'Dato de prueba local temporal: puesto corporativo 358, Asesor De Ventas.', 4 FROM reclutamiento_competencia_catalogo WHERE clave = 'ORIENTACION_RESULTADOS'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;

INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 59, id, 3, 5, 1, 'Dato de prueba local temporal: puesto corporativo 59, Desarrollador Jr.', 1 FROM reclutamiento_competencia_catalogo WHERE clave = 'PROGRAMACION'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 59, id, 3, 4, 1, 'Dato de prueba local temporal: puesto corporativo 59, Desarrollador Jr.', 2 FROM reclutamiento_competencia_catalogo WHERE clave = 'BASES_DATOS_SQL'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 59, id, 2, 3, 1, 'Dato de prueba local temporal: puesto corporativo 59, Desarrollador Jr.', 3 FROM reclutamiento_competencia_catalogo WHERE clave = 'CONTROL_VERSIONES_GIT'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 59, id, 3, 3, 1, 'Dato de prueba local temporal: puesto corporativo 59, Desarrollador Jr.', 4 FROM reclutamiento_competencia_catalogo WHERE clave = 'RESOLUCION_PROBLEMAS'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;

INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 80, id, 1, NULL, 'Preparatoria o equivalente.', 'Dato de prueba local temporal: puesto corporativo 80, Estrategas.', 1 FROM reclutamiento_requisito_catalogo WHERE clave = 'ESCOLARIDAD_MEDIA_SUPERIOR'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 80, id, 1, 1.0, 'Cobranza, atención o seguimiento de clientes.', 'Dato de prueba local temporal: puesto corporativo 80, Estrategas.', 2 FROM reclutamiento_requisito_catalogo WHERE clave = 'EXPERIENCIA_COMERCIAL'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 80, id, 1, NULL, 'Documentación básica vigente.', 'Dato de prueba local temporal: puesto corporativo 80, Estrategas.', 3 FROM reclutamiento_requisito_catalogo WHERE clave = 'DOCUMENTACION_LABORAL'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;

INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 24, id, 3, 4, 1, 'Dato de prueba local temporal: puesto corporativo 24, Gestor Despacho.', 1 FROM reclutamiento_competencia_catalogo WHERE clave = 'COMUNICACION_EFECTIVA'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 24, id, 3, 4, 1, 'Dato de prueba local temporal: puesto corporativo 24, Gestor Despacho.', 2 FROM reclutamiento_competencia_catalogo WHERE clave = 'NEGOCIACION'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 24, id, 2, 3, 1, 'Dato de prueba local temporal: puesto corporativo 24, Gestor Despacho.', 3 FROM reclutamiento_competencia_catalogo WHERE clave = 'ORGANIZACION'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_competencia (puesto_id, competencia_id, nivel_requerido, peso, obligatorio, observacion, orden)
SELECT 24, id, 2, 2, 0, 'Dato de prueba local temporal: puesto corporativo 24, Gestor Despacho.', 4 FROM reclutamiento_competencia_catalogo WHERE clave = 'EXCEL_BASICO'
ON DUPLICATE KEY UPDATE nivel_requerido = VALUES(nivel_requerido), peso = VALUES(peso), obligatorio = VALUES(obligatorio), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 24, id, 1, NULL, 'Preparatoria o equivalente.', 'Dato de prueba local temporal: puesto corporativo 24, Gestor Despacho.', 1 FROM reclutamiento_requisito_catalogo WHERE clave = 'ESCOLARIDAD_MEDIA_SUPERIOR'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 24, id, 1, 1.0, 'Cobranza, atención o seguimiento de clientes.', 'Dato de prueba local temporal: puesto corporativo 24, Gestor Despacho.', 2 FROM reclutamiento_requisito_catalogo WHERE clave = 'EXPERIENCIA_COMERCIAL'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 24, id, 1, NULL, 'Documentación básica vigente.', 'Dato de prueba local temporal: puesto corporativo 24, Gestor Despacho.', 3 FROM reclutamiento_requisito_catalogo WHERE clave = 'DOCUMENTACION_LABORAL'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;

INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 358, id, 1, NULL, 'Preparatoria o equivalente.', 'Dato de prueba local temporal: puesto corporativo 358, Asesor De Ventas.', 1 FROM reclutamiento_requisito_catalogo WHERE clave = 'ESCOLARIDAD_MEDIA_SUPERIOR'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 358, id, 1, 1.0, 'Ventas, atención o seguimiento de clientes.', 'Dato de prueba local temporal: puesto corporativo 358, Asesor De Ventas.', 2 FROM reclutamiento_requisito_catalogo WHERE clave = 'EXPERIENCIA_COMERCIAL'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 358, id, 1, NULL, 'Disponibilidad de horario comercial.', 'Dato de prueba local temporal: puesto corporativo 358, Asesor De Ventas.', 3 FROM reclutamiento_requisito_catalogo WHERE clave = 'DISPONIBILIDAD_HORARIO'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;

INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 59, id, 1, NULL, 'Licenciatura o ingeniería afín; puede estar en curso.', 'Dato de prueba local temporal: puesto corporativo 59, Desarrollador Jr.', 1 FROM reclutamiento_requisito_catalogo WHERE clave = 'ESCOLARIDAD_LICENCIATURA_TI'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 59, id, 1, 1.0, 'Desarrollo o mantenimiento de software.', 'Dato de prueba local temporal: puesto corporativo 59, Desarrollador Jr.', 2 FROM reclutamiento_requisito_catalogo WHERE clave = 'EXPERIENCIA_DESARROLLO'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
INSERT INTO reclutamiento_puesto_requisito (puesto_id, requisito_id, obligatorio, anos_experiencia_min, valor_requerido, observacion, orden)
SELECT 59, id, 1, NULL, 'Documentación básica vigente.', 'Dato de prueba local temporal: puesto corporativo 59, Desarrollador Jr.', 3 FROM reclutamiento_requisito_catalogo WHERE clave = 'DOCUMENTACION_LABORAL'
ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), anos_experiencia_min = VALUES(anos_experiencia_min), valor_requerido = VALUES(valor_requerido), observacion = VALUES(observacion), orden = VALUES(orden), activo = 1;
