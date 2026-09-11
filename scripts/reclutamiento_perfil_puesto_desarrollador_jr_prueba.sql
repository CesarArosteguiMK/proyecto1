-- Dato de prueba local. Ejecutar sólo en sparta_ddl_prueba.
-- Puesto corporativo 59: Desarrollador Jr / departamento 11: Admin Sistemas.

INSERT INTO reclutamiento_perfil_puesto (
    puesto_id, departamento_id, puesto_nombre_referencia, departamento_nombre_referencia,
    objetivo_puesto, descripcion_general, funciones_principales, responsabilidades,
    indicadores_exito, nivel_jerarquico, reporta_a_nombre_referencia,
    modalidad, tipo_jornada, horario_referencia, escolaridad_minima,
    carrera_o_area_estudio, experiencia_anos_min, experiencia_requerida,
    conocimientos_tecnicos, herramientas_y_sistemas, idiomas, condiciones_trabajo,
    rango_salarial_referencia, observaciones, fuente, activo
) VALUES (
    59, 11, 'Desarrollador Jr', 'Admin Sistemas',
    'Apoyar en el desarrollo, mantenimiento y mejora continua de aplicaciones internas bajo supervisión técnica.',
    'Perfil de prueba local para visualizar la información que puede heredarse a una vacante de tecnología.',
    'Desarrollar funcionalidades asignadas; corregir incidencias; realizar pruebas básicas; documentar cambios; participar en revisiones de código.',
    'Cumplir entregables acordados, conservar la calidad del código, registrar avances y escalar bloqueos oportunamente.',
    'Historias entregadas en tiempo, incidencias resueltas, cobertura de pruebas básicas y documentación actualizada.',
    'especialista', 'Líder de Desarrollo',
    'hibrida', 'tiempo_completo', 'Lunes a viernes, horario de oficina', 'Licenciatura o ingeniería en curso o concluida',
    'Sistemas, Tecnologías de la Información, Desarrollo de Software o área afín.', 0.5,
    'Seis meses de prácticas, proyectos académicos o experiencia inicial en desarrollo de software.',
    'Fundamentos de programación orientada a objetos, bases de datos relacionales, APIs REST, control de versiones y pruebas unitarias básicas.',
    'Git, SQL, PHP o JavaScript, editor de código y herramientas de seguimiento de incidencias.',
    'Lectura técnica básica de inglés.',
    'Trabajo colaborativo, aprendizaje continuo, comunicación clara y disposición para recibir retroalimentación.',
    '$18,000 mensuales', 'Dato temporal de prueba local; eliminar o sustituir antes de Producción.', 'prueba_local', 1
)
ON DUPLICATE KEY UPDATE
    departamento_id = VALUES(departamento_id), puesto_nombre_referencia = VALUES(puesto_nombre_referencia),
    departamento_nombre_referencia = VALUES(departamento_nombre_referencia), objetivo_puesto = VALUES(objetivo_puesto),
    descripcion_general = VALUES(descripcion_general), funciones_principales = VALUES(funciones_principales),
    responsabilidades = VALUES(responsabilidades), indicadores_exito = VALUES(indicadores_exito),
    nivel_jerarquico = VALUES(nivel_jerarquico), reporta_a_nombre_referencia = VALUES(reporta_a_nombre_referencia),
    modalidad = VALUES(modalidad), tipo_jornada = VALUES(tipo_jornada), horario_referencia = VALUES(horario_referencia),
    escolaridad_minima = VALUES(escolaridad_minima), carrera_o_area_estudio = VALUES(carrera_o_area_estudio),
    experiencia_anos_min = VALUES(experiencia_anos_min), experiencia_requerida = VALUES(experiencia_requerida),
    conocimientos_tecnicos = VALUES(conocimientos_tecnicos), herramientas_y_sistemas = VALUES(herramientas_y_sistemas),
    idiomas = VALUES(idiomas), condiciones_trabajo = VALUES(condiciones_trabajo), rango_salarial_referencia = VALUES(rango_salarial_referencia),
    observaciones = VALUES(observaciones), fuente = VALUES(fuente), activo = 1;
