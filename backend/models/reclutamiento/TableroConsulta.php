<?php

namespace Models\ReclutamientoData;

use Core\DatabaseReclutamiento;

/** Lecturas agregadas para las secciones operativas del tablero. */
final class TableroConsulta
{
    public function __construct(private DatabaseReclutamiento $db)
    {
    }

    public function obtener(): array
    {
        // Completa las asociaciones mínimas del catálogo local sin alterar las
        // que ya haya definido Reclutamiento para un puesto.
        (new VacanteRepositorio($this->db))->sincronizarReglasBaseDePuestos();
        $vacantes = $this->db->all(
            "SELECT v.id, v.vacante_uuid, v.titulo AS role, v.ubicacion_id, v.departamento_id, v.puesto_id, v.catalogo_puesto_vacante_id, COALESCE(v.ubicacion_texto, '') AS location, COALESCE(u.estado, '') AS state, v.prioridad AS priority,
                    v.estatus AS status, COALESCE(DATE_FORMAT(COALESCE(v.fecha_apertura, v.created_at), '%Y-%m-%d'), '') AS requested_at,
                    GREATEST(0, TIMESTAMPDIFF(DAY, COALESCE(v.fecha_apertura, v.created_at), NOW())) AS days_open,
                    COALESCE(v.area_nombre, '') AS area, COALESCE(v.descripcion, '') AS description, COALESCE(v.requisitos_texto, '') AS requirements,
                    COALESCE(v.rango_salarial_texto, '') AS salary_range, v.numero_plazas AS openings, COALESCE(v.plazas_cubiertas, 0) AS covered_openings, COALESCE(v.motivo_cierre, '') AS closing_reason, COALESCE(v.motivo_solicitud, '') AS request_reason,
                    v.solicitante_persona_id AS requester_person_id, v.jefe_responsable_persona_id AS responsible_leader_person_id, v.porcentaje_minimo_asignacion_lider AS leader_assignment_threshold, v.publicado_por_persona_id AS published_by_person_id, COALESCE(cp.direccion_organizacional_nombre, '') AS direccion_organizacional_nombre,
                    EXISTS(SELECT 1 FROM reclutamiento_catalogo_puesto_vacante cp WHERE cp.id = v.catalogo_puesto_vacante_id AND cp.activo = 1 AND UPPER(TRIM(cp.direccion_organizacional_nombre)) = 'COBRANZA') AS is_cobranza,
                    COALESCE(DATE_FORMAT(v.publicado_en, '%Y-%m-%d %H:%i'), '') AS published_at,
                    COALESCE(MAX(va.dictamen), 'pendiente') AS authorization_status, MAX(va.autorizado_por_persona_id) AS autorizado_por_persona_id, COALESCE(DATE_FORMAT(MAX(va.autorizado_en), '%Y-%m-%d %H:%i'), '') AS authorized_at, COALESCE(MAX(va.comentario), '') AS authorization_comment,
                    COUNT(CASE WHEN pv.etapa <> 'descartado' THEN pv.id END) AS candidates,
                    COUNT(CASE WHEN pv.etapa = 'descartado' THEN pv.id END) AS rejected,
                    ((SELECT COUNT(*) FROM reclutamiento_publicacion_directa pd WHERE pd.vacante_id = v.id AND pd.estado = 'publicada') +
                     (SELECT COUNT(*) FROM reclutamiento_publicacion rp WHERE rp.vacante_id = v.id AND rp.estado = 'publicada')) AS publications
             FROM reclutamiento_vacante v
             LEFT JOIN reclutamiento_ubicacion u ON u.id = v.ubicacion_id
             LEFT JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id
             LEFT JOIN reclutamiento_prospecto_vacante pv ON pv.vacante_id = v.id
             LEFT JOIN reclutamiento_vacante_autorizacion va ON va.id = (SELECT va2.id FROM reclutamiento_vacante_autorizacion va2 WHERE va2.vacante_id = v.id ORDER BY va2.created_at DESC, va2.id DESC LIMIT 1)
             GROUP BY v.id ORDER BY v.created_at DESC"
        );
        $candidatos = $this->db->all(
            "SELECT pv.id, CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS name,
                    v.titulo AS role, v.vacante_uuid, COALESCE(v.area_nombre, '') AS area, COALESCE(cp.direccion_organizacional_nombre, '') AS direccion_organizacional_nombre, COALESCE(e.porcentaje_general, 0) AS score, pv.etapa AS stage,
                    p.origen_principal AS source,
                    CASE WHEN a.estatus <> 'cancelada' THEN a.lider_persona_id ELSE NULL END AS leader_person_id,
                    a.estatus AS assignment_status, a.fecha_limite AS assignment_due_at,
                    EXISTS(SELECT 1 FROM reclutamiento_archivo cv WHERE cv.prospecto_id = p.id AND cv.tipo = 'cv' AND cv.activo = 1) AS has_cv,
                    (a.fecha_limite IS NOT NULL AND a.fecha_limite < NOW() AND a.estatus IN ('pendiente', 'en_revision')) AS is_overdue,
                    EXISTS(SELECT 1 FROM reclutamiento_prospecto p2 WHERE p2.id <> p.id AND ((p.email IS NOT NULL AND p.email <> '' AND p2.email = p.email) OR (p.telefono IS NOT NULL AND p.telefono <> '' AND p2.telefono = p.telefono))) AS possible_duplicate,
                    d.motivo AS discard_reason, d.descartado_en, d.descartado_por_persona_id
             FROM reclutamiento_prospecto_vacante pv
             INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
             INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
             LEFT JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id
             LEFT JOIN reclutamiento_evaluacion_ia e ON e.id = (
                 SELECT e2.id FROM reclutamiento_evaluacion_ia e2 WHERE e2.prospecto_vacante_id = pv.id ORDER BY e2.evaluado_en DESC, e2.id DESC LIMIT 1
             )
             LEFT JOIN reclutamiento_asignacion_lider a ON a.id = (
                 SELECT a2.id FROM reclutamiento_asignacion_lider a2 WHERE a2.prospecto_vacante_id = pv.id ORDER BY a2.fecha_asignacion DESC, a2.id DESC LIMIT 1
             ) LEFT JOIN reclutamiento_descarte d ON d.prospecto_vacante_id = pv.id
             WHERE pv.etapa <> 'descartado' AND p.estado = 'activo' ORDER BY pv.updated_at DESC LIMIT 100"
        );
        $descartados = $this->db->all(
            "SELECT pv.id, CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS name, v.titulo AS role, COALESCE(v.area_nombre, '') AS area, COALESCE(cp.direccion_organizacional_nombre, '') AS direccion_organizacional_nombre,
                    d.motivo, d.origen, DATE_FORMAT(d.descartado_en, '%Y-%m-%d %H:%i') AS discarded_at, d.descartado_por_persona_id
             FROM reclutamiento_descarte d INNER JOIN reclutamiento_prospecto_vacante pv ON pv.id = d.prospecto_vacante_id
             INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id LEFT JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id
             ORDER BY d.descartado_en DESC LIMIT 100"
        );
        $campanias = $this->db->all(
            "SELECT c.id, c.nombre AS name, GROUP_CONCAT(DISTINCT p.canal ORDER BY p.canal SEPARATOR ', ') AS channel,
                    COALESCE(DATE_FORMAT(MIN(p.programada_para), '%Y-%m-%d %H:%i'), 'Pendiente') AS date, c.estatus AS status,
                    COUNT(DISTINCT p.id) AS publication_count,
                    COALESCE(SUM(atribucion.prospects), 0) AS prospects, COALESCE(SUM(atribucion.interviews), 0) AS interviews,
                    COALESCE(SUM(m.alcance), 0) AS reach, COALESCE(SUM(m.impresiones), 0) AS impressions,
                    COALESCE(SUM(m.interacciones), 0) AS interactions, COALESCE(SUM(m.mensajes_iniciados), 0) AS conversations
             FROM reclutamiento_campania c
             LEFT JOIN reclutamiento_publicacion p ON p.campania_id = c.id
             LEFT JOIN (
                 SELECT publicacion_id, COUNT(*) AS prospects,
                        SUM(CASE WHEN etapa = 'entrevista' THEN 1 ELSE 0 END) AS interviews
                 FROM reclutamiento_prospecto_vacante
                 WHERE publicacion_id IS NOT NULL
                 GROUP BY publicacion_id
             ) atribucion ON atribucion.publicacion_id = p.id
             LEFT JOIN reclutamiento_metrica_publicacion m ON m.id = (
                 SELECT m2.id FROM reclutamiento_metrica_publicacion m2
                 WHERE m2.publicacion_id = p.id ORDER BY m2.capturada_en DESC, m2.id DESC LIMIT 1
             )
             GROUP BY c.id ORDER BY c.created_at DESC"
        );
        $plantillasCanva = $this->db->all(
            "SELECT id, nombre, canal, formato, canva_url, campos_permitidos_json, estado
             FROM reclutamiento_plantilla_canva ORDER BY estado, canal, nombre"
        );
        $metaAds = $this->db->all("SELECT a.id, a.meta_ad_id, a.nombre, a.nombre_campania, a.nombre_conjunto, a.estado_meta, COALESCE(DATE_FORMAT(a.sincronizada_en, '%Y-%m-%d %H:%i'), '') AS sincronizada_en, m.vacante_id, COALESCE(v.titulo, '') AS vacante_titulo, m.plantilla_canva_id FROM reclutamiento_meta_anuncio a LEFT JOIN reclutamiento_meta_anuncio_vacante m ON m.meta_anuncio_id = a.id AND m.estado = 'activa' LEFT JOIN reclutamiento_vacante v ON v.id = m.vacante_id WHERE a.estado_meta = 'ACTIVE' AND a.nombre_campania REGEXP '^RH[[:space:]]*-[[:space:]]*Reclutamiento' ORDER BY a.nombre_campania, a.nombre");
        $plantillasFlyer = $this->db->all('SELECT id,nombre,tipo,canal,formato,version,ruta_maestra,nombre_original,ancho_px,alto_px,zonas_json,estado FROM reclutamiento_plantilla_flyer ORDER BY nombre,version DESC');
        $mensajes = $this->db->all(
            "SELECT c.id, c.prospecto_id AS candidateId, COALESCE(CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno), c.nombre_contacto, 'Contacto') AS name,
                    c.canal AS channel, COALESCE((SELECT m.texto FROM reclutamiento_mensaje m WHERE m.conversacion_id = c.id ORDER BY m.created_at DESC LIMIT 1), '') AS preview,
                    COALESCE(DATE_FORMAT(c.ultimo_mensaje_en, '%Y-%m-%d %H:%i'), '') AS time,
                    EXISTS(SELECT 1 FROM reclutamiento_mensaje um WHERE um.conversacion_id = c.id AND um.direccion = 'entrada' AND COALESCE(um.estado_entrega, 'recibido') <> 'leido') AS unread
             FROM reclutamiento_conversacion c
             LEFT JOIN reclutamiento_prospecto p ON p.id = c.prospecto_id
             WHERE c.estado = 'abierta' AND EXISTS (SELECT 1 FROM reclutamiento_mensaje hm WHERE hm.conversacion_id = c.id)
             ORDER BY c.ultimo_mensaje_en DESC, c.id DESC"
        );
        foreach ($mensajes as &$mensaje) {
            $mensaje['unread'] = (bool) $mensaje['unread'];
            $mensaje['items'] = $this->db->all(
                "SELECT CASE WHEN direccion = 'salida' THEN 'out' ELSE 'in' END AS side, COALESCE(texto, '') AS text,
                        COALESCE(DATE_FORMAT(COALESCE(enviado_en, recibido_en, created_at), '%Y-%m-%d %H:%i'), '') AS time
                 FROM reclutamiento_mensaje WHERE conversacion_id = :id ORDER BY created_at",
                ['id' => $mensaje['id']]
            );
        }
        unset($mensaje);

        $publicacionesDirectas = $this->db->all(
            "SELECT id, vacante_id, facebook_post_id, contenido, imagen_nombre, estado,
                    COALESCE(DATE_FORMAT(publicado_en, '%Y-%m-%d %H:%i'), DATE_FORMAT(created_at, '%Y-%m-%d %H:%i')) AS fecha
             FROM reclutamiento_publicacion_directa ORDER BY created_at DESC LIMIT 100"
        );

        $actividad = $this->db->all(
            "SELECT titulo, detalle, fecha, tipo FROM (
                SELECT 'Prospecto registrado' AS titulo, CONCAT_WS(' ', nombre, apellido_paterno, apellido_materno) AS detalle, created_at AS fecha, 'prospecto' AS tipo FROM reclutamiento_prospecto
                UNION ALL
                SELECT 'Mensaje recibido', LEFT(COALESCE(texto, 'Mensaje sin texto'), 120), COALESCE(recibido_en, created_at), 'mensaje' FROM reclutamiento_mensaje WHERE direccion = 'entrada'
                UNION ALL
                SELECT 'Publicación en Facebook', LEFT(contenido, 120), COALESCE(publicado_en, created_at), 'publicacion' FROM reclutamiento_publicacion_directa WHERE estado = 'publicada'
                UNION ALL
                SELECT 'Decisión de líder', decision, decidido_en, 'decision' FROM reclutamiento_decision_lider
            ) actividad ORDER BY fecha DESC LIMIT 8"
        );

        $roles = $this->db->all('SELECT id, clave, nombre, descripcion, es_base FROM reclutamiento_rol WHERE activo = 1 ORDER BY es_base DESC, id');
        $permisos = $this->db->all('SELECT id, clave, nombre, seccion, tipo FROM reclutamiento_permiso WHERE activo = 1 ORDER BY seccion, tipo, nombre');
        $rolPermisos = $this->db->all('SELECT rol_id, permiso_id FROM reclutamiento_rol_permiso');
        $parametros = $this->db->all('SELECT clave, valor_entero, descripcion FROM reclutamiento_parametro ORDER BY clave');
        $ubicaciones = $this->db->all(
            'SELECT id, ciudad, estado, municipio_alcaldia, colonia, zona_operativa, sucursal, sede, direccion, responsable_sede FROM reclutamiento_ubicacion WHERE activo = 1 ORDER BY ciudad, estado, municipio_alcaldia, colonia'
        );
        $beneficiosVacante = $this->db->all('SELECT id, nombre FROM reclutamiento_beneficio_catalogo WHERE activo = 1 ORDER BY nombre');
        $requisitosCatalogo = $this->db->all('SELECT id, nombre, tipo FROM reclutamiento_requisito_catalogo WHERE activo = 1 ORDER BY nombre');
        $perfilesPuesto = $this->db->all("SELECT puesto_id, COALESCE(departamento_nombre_referencia, '') AS area, COALESCE(objetivo_puesto, '') AS objetivo, COALESCE(descripcion_general, '') AS descripcion, COALESCE(funciones_principales, '') AS funciones, COALESCE(responsabilidades, '') AS responsabilidades, COALESCE(rango_salarial_referencia, '') AS salario FROM reclutamiento_perfil_puesto WHERE activo = 1");
        $requisitosPuesto = $this->db->all("SELECT pr.puesto_id, GROUP_CONCAT(c.nombre ORDER BY pr.orden, pr.id SEPARATOR '\\n') AS requisitos FROM reclutamiento_puesto_requisito pr INNER JOIN reclutamiento_requisito_catalogo c ON c.id = pr.requisito_id AND c.activo = 1 WHERE pr.activo = 1 GROUP BY pr.puesto_id");
        $catalogoPuestosVacante = $this->db->all("SELECT id, codigo, direccion_organizacional_nombre, area_organizacional_nombre, departamento_nombre, puesto_homologado, nivel_gestion, nivel_posicion, ubicacion_tipo, seniority_perfil, experiencia_requerida, funciones_especificas FROM reclutamiento_catalogo_puesto_vacante WHERE activo = 1 ORDER BY direccion_organizacional_nombre, area_organizacional_nombre, departamento_nombre, puesto_homologado");
        $requisitosCatalogoPuesto = $this->db->all("SELECT pr.catalogo_puesto_vacante_id, pr.requisito_id, c.nombre FROM reclutamiento_puesto_requisito pr INNER JOIN reclutamiento_requisito_catalogo c ON c.id = pr.requisito_id AND c.activo = 1 WHERE pr.catalogo_puesto_vacante_id IS NOT NULL AND pr.tipo_uso = 'difusion' AND pr.activo = 1 ORDER BY pr.orden, pr.id");
        $beneficiosCatalogoPuesto = $this->db->all("SELECT vb.catalogo_puesto_vacante_id, vb.beneficio_id, b.nombre FROM reclutamiento_vacante_beneficio vb INNER JOIN reclutamiento_beneficio_catalogo b ON b.id = vb.beneficio_id AND b.activo = 1 WHERE vb.catalogo_puesto_vacante_id IS NOT NULL AND vb.origen = 'puesto' AND vb.activo = 1 ORDER BY vb.orden, vb.id");
        return compact('vacantes', 'candidatos', 'descartados', 'campanias', 'plantillasCanva', 'metaAds', 'plantillasFlyer', 'mensajes', 'publicacionesDirectas', 'actividad', 'parametros', 'roles', 'permisos', 'rolPermisos', 'ubicaciones', 'beneficiosVacante', 'requisitosCatalogo', 'perfilesPuesto', 'requisitosPuesto', 'catalogoPuestosVacante', 'requisitosCatalogoPuesto', 'beneficiosCatalogoPuesto');
    }
}
