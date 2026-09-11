<?php

namespace Models\ReclutamientoData;

use Core\DatabaseReclutamiento;

class ProspectoRepositorio
{
    public function __construct(private DatabaseReclutamiento $db)
    {
    }

    public function crearProspecto(array $data, ?array $archivo, int $personaId, ?int $conversacionId = null): int
    {
        $uuid = strtolower(trim((string) ($data['vacante_uuid'] ?? '')));
        $vacante = $uuid !== ''
            ? $this->db->one("SELECT id, vacante_uuid, prioridad FROM reclutamiento_vacante WHERE vacante_uuid = :uuid AND estatus IN ('publicada', 'activa') LIMIT 1", ['uuid' => $uuid])
            : $this->db->one("SELECT id, vacante_uuid, prioridad FROM reclutamiento_vacante WHERE id = :id AND estatus IN ('publicada', 'activa') LIMIT 1", ['id' => (int) ($data['vacante_id'] ?? 0)]);
        if (!$vacante) throw new \DomainException('La vacante no está disponible para recibir prospectos.');
        $responsableId = (int) ($data['responsable_persona_id'] ?? 0);
        if ($responsableId <= 0) throw new \InvalidArgumentException('Indica un responsable para el prospecto.');
        return $this->db->transaction(function () use ($data, $archivo, $personaId, $conversacionId, $vacante, $responsableId): int {
        $prospectoId = $this->db->insert(
            "INSERT INTO reclutamiento_prospecto (nombre, apellido_paterno, apellido_materno, telefono, email, curp, origen_principal, acepta_aviso_privacidad, fecha_aceptacion_aviso)
             VALUES (:nombre, :paterno, :materno, :telefono, :email, :curp, :origen, 1, NOW())",
            ['nombre' => $data['nombre'], 'paterno' => $data['apellido_paterno'], 'materno' => $data['apellido_materno'] ?: null, 'telefono' => $data['telefono'] ?: null, 'email' => $data['email'] ?: null, 'curp' => $data['curp'] ?: null, 'origen' => $conversacionId ? 'mensaje' : 'registro_manual']
        );
        $postulacionId = $this->db->insert(
            "INSERT INTO reclutamiento_prospecto_vacante (prospecto_id, vacante_id, vacante_uuid, publicacion_id, etapa, origen_detalle, fecha_postulacion)
             VALUES (:prospecto, :vacante, :vacante_uuid, :publicacion, 'recibido', :origen, NOW())",
            ['prospecto' => $prospectoId, 'vacante' => $vacante['id'], 'vacante_uuid' => $vacante['vacante_uuid'], 'publicacion' => (int) ($data['publicacion_id'] ?? 0) ?: null, 'origen' => $conversacionId ? 'Registro desde conversación con CV' : 'Registro manual']
        );
        $dias = match (strtolower((string) $vacante['prioridad'])) { 'urgente' => 2, 'alta' => 3, default => 4 };
        $this->db->insert("INSERT INTO reclutamiento_asignacion_lider (prospecto_vacante_id, lider_persona_id, asignado_por_persona_id, fecha_asignacion, fecha_limite, estatus, created_at) VALUES (:postulacion, :lider, :asignador, NOW(), DATE_ADD(NOW(), INTERVAL {$dias} DAY), 'pendiente', NOW())", ['postulacion' => $postulacionId, 'lider' => $responsableId, 'asignador' => $personaId]);
        $this->db->execute("UPDATE reclutamiento_prospecto_vacante SET etapa = 'asignado_lider', asignado_por_persona_id = :asignador WHERE id = :id", ['id' => $postulacionId, 'asignador' => $personaId]);
        if ($archivo) $this->registrarCv($prospectoId, $archivo, $personaId);
        if ($conversacionId) $this->db->execute('UPDATE reclutamiento_conversacion SET prospecto_id = :prospecto WHERE id = :id AND prospecto_id IS NULL', ['prospecto' => $prospectoId, 'id' => $conversacionId]);
        $this->bitacora($personaId, 'prospecto_registrado', 'prospecto', $prospectoId, ['origen' => $conversacionId ? 'mensaje' : 'manual', 'vacante_uuid' => $vacante['vacante_uuid'], 'responsable_persona_id' => $responsableId, 'dias_revision' => $dias]);
        return $prospectoId;
        });
    }

    /** Descarta y cierra la conversación vinculada dejando evidencia de la decisión. */
    public function descartarProspecto(int $prospectoVacanteId, string $motivo, string $origen, int $personaId): void
    {
        $motivo = trim($motivo);
        if ($motivo === '') throw new \InvalidArgumentException('Indica el motivo del descarte.');
        $this->db->transaction(function () use ($prospectoVacanteId, $motivo, $origen, $personaId): void {
            $detalle = $this->db->one('SELECT prospecto_id FROM reclutamiento_prospecto_vacante WHERE id = :id LIMIT 1', ['id' => $prospectoVacanteId]);
            if (!$detalle) throw new \InvalidArgumentException('No se encontró el prospecto.');
            $this->db->execute("UPDATE reclutamiento_prospecto_vacante SET etapa = 'descartado' WHERE id = :id", ['id' => $prospectoVacanteId]);
            $this->db->execute(
                "INSERT INTO reclutamiento_descarte (prospecto_vacante_id, motivo, origen, descartado_por_persona_id, descartado_en)
                 VALUES (:pv, :motivo, :origen, :persona, NOW())
                 ON DUPLICATE KEY UPDATE motivo = VALUES(motivo), origen = VALUES(origen), descartado_por_persona_id = VALUES(descartado_por_persona_id), descartado_en = NOW()",
                ['pv' => $prospectoVacanteId, 'motivo' => $motivo, 'origen' => $origen, 'persona' => $personaId]
            );
            $asignacion = $this->asignacionActual($prospectoVacanteId);
            if ($asignacion && $asignacion['estatus'] !== 'cancelada') {
                $this->db->execute("UPDATE reclutamiento_asignacion_lider SET estatus = 'respondida' WHERE id = :id", ['id' => $asignacion['id']]);
            }
            if ($asignacion && $origen === 'lider') {
                $this->db->insert(
                    "INSERT INTO reclutamiento_decision_lider (asignacion_lider_id, decision, comentario, decidido_en, creado_por_persona_id)
                     VALUES (:asignacion, 'descartado', :comentario, NOW(), :persona)",
                    ['asignacion' => $asignacion['id'], 'comentario' => $motivo, 'persona' => $personaId]
                );
            }
            $this->db->execute("UPDATE reclutamiento_conversacion SET estado = 'cerrada' WHERE prospecto_id = :prospecto", ['prospecto' => $detalle['prospecto_id']]);
            $this->bitacora($personaId, 'prospecto_descartado', 'prospecto_vacante', $prospectoVacanteId, ['motivo' => $motivo, 'origen' => $origen]);
        });
    }

    /** Aplica los plazos configurados a chats donde se solicitó CV sin recibirlo. */
    public function procesarChatsVencidos(int $personaId = 0): int
    {
        $dias = (int) (($this->db->one("SELECT valor_entero FROM reclutamiento_parametro WHERE clave = 'chat_dias_sin_cv_para_descarte'")['valor_entero'] ?? 8));
        $vencidos = $this->db->all(
            "SELECT pv.id FROM reclutamiento_conversacion c INNER JOIN reclutamiento_prospecto_vacante pv ON pv.prospecto_id = c.prospecto_id
             LEFT JOIN reclutamiento_archivo a ON a.prospecto_id = c.prospecto_id AND a.tipo = 'cv' AND a.activo = 1
             WHERE c.estado = 'abierta' AND a.id IS NULL AND c.ultimo_mensaje_en < DATE_SUB(NOW(), INTERVAL {$dias} DAY)
             AND EXISTS (SELECT 1 FROM reclutamiento_mensaje m WHERE m.conversacion_id = c.id AND m.direccion = 'salida' AND LOWER(m.texto) LIKE '%cv%')"
        );
        foreach ($vencidos as $fila) $this->descartarProspecto((int) $fila['id'], 'No se recibió el CV dentro del plazo configurado.', 'chat_sin_cv', $personaId);
        return count($vencidos);
    }

    private function bitacora(int $personaId, string $accion, string $entidad, int $entidadId, array $detalle): void
    {
        $this->db->insert('INSERT INTO reclutamiento_bitacora (persona_id, accion, entidad_tipo, entidad_id, detalle_json) VALUES (:persona, :accion, :entidad, :id, :detalle)', ['persona' => $personaId ?: null, 'accion' => $accion, 'entidad' => $entidad, 'id' => $entidadId, 'detalle' => json_encode($detalle, JSON_UNESCAPED_UNICODE)]);
    }


    public function registrarCv(int $prospectoId, array $archivo, int $personaId): int
    {
        return $this->db->insert(
            "INSERT INTO reclutamiento_archivo (prospecto_id, tipo, nombre_original, mime_type, tamano_bytes, ruta_storage, hash_archivo, cargado_por_persona_id)
             VALUES (:prospecto, 'cv', :nombre, :mime, :tamano, :ruta, :hash, :persona)",
            ['prospecto' => $prospectoId, 'nombre' => $archivo['nombre'], 'mime' => $archivo['mime'], 'tamano' => $archivo['tamano'], 'ruta' => $archivo['ruta'], 'hash' => $archivo['hash'], 'persona' => $personaId]
        );
    }


    public function encolarAnalisisCv(int $prospectoVacanteId, int $archivoId, int $personaId): int
    {
        $pendiente = $this->db->one("SELECT id FROM reclutamiento_extraccion_cv WHERE prospecto_vacante_id = :postulacion AND estado IN ('pendiente', 'procesando') ORDER BY id DESC LIMIT 1", ['postulacion' => $prospectoVacanteId]);
        if ($pendiente) return (int) $pendiente['id'];
        $id = $this->db->insert("INSERT INTO reclutamiento_extraccion_cv (archivo_id, prospecto_vacante_id, estado, version_prompt, created_at) VALUES (:archivo, :postulacion, 'pendiente', 'reclutamiento-cv-v2', NOW())", ['archivo' => $archivoId, 'postulacion' => $prospectoVacanteId]);
        $this->bitacora($personaId, 'analisis_cv_encolado', 'prospecto_vacante', $prospectoVacanteId, ['extraccion_cv_id' => $id]);
        return $id;
    }

    public function tomarAnalisisCvPendiente(): ?array
    {
        return $this->db->transaction(function (): ?array {
            $trabajo = $this->db->one("SELECT x.id AS extraccion_id, x.prospecto_vacante_id, a.id AS archivo_id, a.ruta_storage, a.mime_type, pv.vacante_id FROM reclutamiento_extraccion_cv x INNER JOIN reclutamiento_archivo a ON a.id = x.archivo_id AND a.activo = 1 INNER JOIN reclutamiento_prospecto_vacante pv ON pv.id = x.prospecto_vacante_id WHERE x.estado = 'pendiente' ORDER BY x.created_at, x.id LIMIT 1 FOR UPDATE");
            if (!$trabajo) return null;
            $this->db->execute("UPDATE reclutamiento_extraccion_cv SET estado = 'procesando', error_detalle = NULL WHERE id = :id", ['id' => $trabajo['extraccion_id']]);
            return $trabajo;
        });
    }

    public function fallarAnalisisCvPendiente(int $extraccionId, string $mensaje): void
    {
        $this->db->execute("UPDATE reclutamiento_extraccion_cv SET estado = 'error', error_detalle = :mensaje, procesado_en = NOW() WHERE id = :id", ['id' => $extraccionId, 'mensaje' => mb_substr(trim($mensaje), 0, 2000)]);
    }

    public function finalizarAnalisisCvPendiente(int $extraccionId, int $prospectoVacanteId, int $archivoId, array $analisis, string $modelo): int
    {
        $this->db->execute("UPDATE reclutamiento_extraccion_cv SET estado = 'completado', texto_extraido = :texto, datos_estructurados_json = :datos, modelo_ia = :modelo, version_prompt = 'reclutamiento-cv-v2', error_detalle = NULL, procesado_en = NOW() WHERE id = :id", ['id' => $extraccionId, 'texto' => (string) ($analisis['resumen'] ?? ''), 'datos' => json_encode($analisis, JSON_UNESCAPED_UNICODE), 'modelo' => $modelo]);
        return $this->guardarEvaluacionCv($prospectoVacanteId, $extraccionId, $analisis, $modelo, 0);
    }

    public function detalleCv(int $prospectoVacanteId): ?array
    {
        $detalle = $this->db->one(
            "SELECT pv.id AS prospecto_vacante_id, pv.etapa, pv.conect_wa_archivo_id, p.id AS prospecto_id,
                    CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS candidato, p.telefono, p.email,
                    v.id AS vacante_id, v.vacante_uuid, v.titulo AS vacante, v.ubicacion_texto AS vacante_ubicacion,
                    a.id AS archivo_id, a.nombre_original, a.mime_type, a.ruta_storage,
                    al.id AS asignacion_lider_id, al.lider_persona_id, al.estatus AS asignacion_estatus,
                    e.id AS evaluacion_id, e.porcentaje_general, e.resumen, e.fortalezas_json,
                    e.brechas_json, e.recomendacion, e.modelo_ia, e.evaluado_en,
                    x.id AS extraccion_id, x.estado AS analisis_estado, x.error_detalle AS analisis_error, x.texto_extraido, x.datos_estructurados_json,
                    wam.phone_number_id AS whatsapp_phone_number_id, wam.telefono AS whatsapp_telefono,
                    COALESCE(wam.recibido_en, wam.creado_en) AS whatsapp_cv_recibido_en,
                    (
                        SELECT COALESCE(um.recibido_en, um.creado_en)
                        FROM conect_wa_mensaje um
                        WHERE um.phone_number_id = wam.phone_number_id AND um.telefono = wam.telefono
                        ORDER BY COALESCE(um.recibido_en, um.creado_en) DESC, um.id DESC LIMIT 1
                    ) AS whatsapp_ultima_interaccion_en,
                    (
                        SELECT COALESCE(um.recibido_en, um.creado_en)
                        FROM conect_wa_mensaje um
                        WHERE um.phone_number_id = wam.phone_number_id AND um.telefono = wam.telefono AND um.direccion = 'entrante'
                        ORDER BY COALESCE(um.recibido_en, um.creado_en) DESC, um.id DESC LIMIT 1
                    ) AS whatsapp_ultimo_entrante_en
             FROM reclutamiento_prospecto_vacante pv
             INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
             INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
             LEFT JOIN conect_wa_archivo waa ON waa.id = pv.conect_wa_archivo_id
             LEFT JOIN conect_wa_mensaje wam ON wam.wa_message_id = waa.wa_message_id
             LEFT JOIN reclutamiento_archivo a ON a.id = (
                SELECT a2.id FROM reclutamiento_archivo a2
                WHERE a2.prospecto_id = p.id AND a2.tipo = 'cv' AND a2.activo = 1
                ORDER BY a2.fecha_carga DESC, a2.id DESC LIMIT 1
             )
             LEFT JOIN reclutamiento_asignacion_lider al ON al.id = (
                SELECT al2.id FROM reclutamiento_asignacion_lider al2
                WHERE al2.prospecto_vacante_id = pv.id AND al2.estatus <> 'cancelada'
                ORDER BY al2.fecha_asignacion DESC, al2.id DESC LIMIT 1
             )
             LEFT JOIN reclutamiento_extraccion_cv x ON x.id = (
                SELECT x2.id FROM reclutamiento_extraccion_cv x2
                WHERE x2.prospecto_vacante_id = pv.id ORDER BY x2.created_at DESC, x2.id DESC LIMIT 1
             )
             LEFT JOIN reclutamiento_evaluacion_ia e ON e.id = (
                SELECT e2.id FROM reclutamiento_evaluacion_ia e2
                WHERE e2.prospecto_vacante_id = pv.id ORDER BY e2.evaluado_en DESC, e2.id DESC LIMIT 1
             )
             WHERE pv.id = :id LIMIT 1",
            ['id' => $prospectoVacanteId]
        );
        if (!$detalle) return null;
        $detalle['fortalezas'] = $this->jsonArray($detalle['fortalezas_json'] ?? null);
        $detalle['brechas'] = $this->jsonArray($detalle['brechas_json'] ?? null);
        $datosAnalisis = is_string($detalle['datos_estructurados_json'] ?? null) ? json_decode($detalle['datos_estructurados_json'], true) : [];
        $detalle['texto_filtrado'] = is_array($datosAnalisis) ? (string) ($datosAnalisis['texto_filtrado'] ?? '') : '';
        $personales = is_array($datosAnalisis) ? (array) ($datosAnalisis['datos_personales'] ?? $datosAnalisis['candidato'] ?? []) : [];
        // La extracción normalizada usa datos_personales.residencia. También se
        // aceptan las variantes de raíz y candidato para no romper CV ya procesados.
        $residenciaBruta = is_array($datosAnalisis) && array_key_exists('residencia', $datosAnalisis)
            ? $datosAnalisis['residencia']
            : ($personales['residencia'] ?? $personales['ubicacion'] ?? $personales['ciudad'] ?? null);
        $residencia = is_array($residenciaBruta) ? $residenciaBruta : [];
        $residenciaTexto = is_array($residenciaBruta)
            ? trim((string) ($residencia['texto'] ?? $residencia['valor'] ?? $residencia['direccion'] ?? ''))
            : trim((string) $residenciaBruta);
        $residenciaEncontrada = is_array($residenciaBruta)
            ? !empty($residencia['encontrada'])
            : $residenciaTexto !== '';
        $detalle['datos_personales'] = [
            'nombre' => trim((string) ($detalle['candidato'] ?? '')),
            'residencia' => $residenciaTexto,
            'residencia_encontrada' => $residenciaEncontrada,
            'residencia_precision' => trim((string) ($residencia['precision'] ?? ($residenciaTexto !== '' ? 'declarada' : 'no_indicada'))),
            'residencia_evidencia' => trim((string) ($residencia['evidencia'] ?? '')),
            'telefono' => trim((string) ($personales['telefono'] ?? $detalle['telefono'] ?? '')),
            'email' => trim((string) ($personales['email'] ?? $personales['correo'] ?? $detalle['email'] ?? '')),
            'edad' => trim((string) ($personales['edad'] ?? '')),
        ];
        $detalle['preguntas_entrevista'] = is_array($datosAnalisis) ? array_values((array) ($datosAnalisis['preguntas_entrevista'] ?? [])) : [];
        // El teléfono de WhatsApp pertenece a la conversación, no al perfil personal:
        // un mismo teléfono puede representar a más de una persona o postulación.
        $telefonoWhatsapp = preg_replace('/\D+/', '', (string) ($detalle['whatsapp_telefono'] ?? '')) ?: '';
        $phoneNumberId = trim((string) ($detalle['whatsapp_phone_number_id'] ?? ''));
        $ultimoEntrante = trim((string) ($detalle['whatsapp_ultimo_entrante_en'] ?? ''));
        $marcaUltimoEntrante = $ultimoEntrante !== '' ? strtotime($ultimoEntrante) : false;
        $ventanaAbierta = $marcaUltimoEntrante !== false && $marcaUltimoEntrante >= (time() - 86400);
        $lineaWhatsapp = '';
        if ($phoneNumberId !== '') {
            try {
                $linea = (new \Services\ConectWaCloudApi())->lineaPorPhoneNumberId($phoneNumberId);
                $lineaWhatsapp = trim((string) ($linea['nombre'] ?? $linea['id'] ?? ''));
            } catch (\Throwable) {
                // La ficha de Prospectos debe seguir disponible aunque la configuración del canal no esté cargada.
            }
        }
        $detalle['whatsapp_vinculado'] = [
            'activo' => $phoneNumberId !== '' && $telefonoWhatsapp !== '',
            'linea' => $lineaWhatsapp ?: 'Línea de WhatsApp configurada',
            'telefono_mascarado' => $telefonoWhatsapp !== '' ? '•••• ' . substr($telefonoWhatsapp, -4) : '',
            'cv_recibido_en' => (string) ($detalle['whatsapp_cv_recibido_en'] ?? ''),
            'ultima_interaccion_en' => (string) ($detalle['whatsapp_ultima_interaccion_en'] ?? ''),
            'ultimo_entrante_en' => $ultimoEntrante,
            'ventana_24h_abierta' => $ventanaAbierta,
            'comentario_ventana' => $ventanaAbierta
                ? 'El contacto escribió dentro de las últimas 24 horas; se pueden enviar mensajes de texto libres por WhatsApp.'
                : 'No hay una ventana activa de 24 horas. Para reanudar la comunicación se requiere una plantilla aprobada por Meta.',
        ];
        $detalle['criterios'] = $detalle['evaluacion_id'] ? $this->db->all(
            "SELECT c.requisito_id, r.nombre AS criterio, c.porcentaje, c.evidencia_texto, c.resultado
             FROM reclutamiento_evaluacion_criterio c
             INNER JOIN reclutamiento_requisito r ON r.id = c.requisito_id
             WHERE c.evaluacion_ia_id = :id ORDER BY c.orden, c.id",
            ['id' => $detalle['evaluacion_id']]
        ) : [];
        return $detalle;
    }

    /** @return array<int, array<string, mixed>> */

    public function requisitosVacante(int $vacanteId): array
    {
        return $this->db->all(
            "SELECT id, nombre, descripcion, peso, obligatorio, orden
             FROM reclutamiento_requisito WHERE vacante_id = :vacante AND activo = 1 ORDER BY orden, id",
            ['vacante' => $vacanteId]
        );
    }


    public function guardarAnalisisCv(int $prospectoVacanteId, int $archivoId, array $analisis, string $modelo, int $personaId): int
    {
        $extraccionId = $this->db->insert(
            "INSERT INTO reclutamiento_extraccion_cv (archivo_id, prospecto_vacante_id, estado, texto_extraido, datos_estructurados_json, modelo_ia, version_prompt, procesado_en)
             VALUES (:archivo, :postulacion, 'completado', :texto, :datos, :modelo, 'reclutamiento-cv-v3', NOW())",
            ['archivo' => $archivoId, 'postulacion' => $prospectoVacanteId, 'texto' => (string) ($analisis['resumen'] ?? ''), 'datos' => json_encode($analisis, JSON_UNESCAPED_UNICODE), 'modelo' => $modelo]
        );
        return $this->guardarEvaluacionCv($prospectoVacanteId, $extraccionId, $analisis, $modelo, $personaId);
    }

    /** Persiste una evaluación sobre la extracción ya existente; nunca genera una segunda extracción. */
    private function guardarEvaluacionCv(int $prospectoVacanteId, int $extraccionId, array $analisis, string $modelo, int $personaId): int
    {
        $evaluacionId = $this->db->insert(
            "INSERT INTO reclutamiento_evaluacion_ia (prospecto_vacante_id, extraccion_cv_id, porcentaje_general, resumen, fortalezas_json, brechas_json, recomendacion, modelo_ia, version_prompt, revisado_por_persona_id)
             VALUES (:pv, :extraccion, :porcentaje, :resumen, :fortalezas, :brechas, :recomendacion, :modelo, 'reclutamiento-cv-v1', :persona)",
            ['pv' => $prospectoVacanteId, 'extraccion' => $extraccionId, 'porcentaje' => $analisis['porcentaje_general'], 'resumen' => $analisis['resumen'], 'fortalezas' => json_encode($analisis['fortalezas'], JSON_UNESCAPED_UNICODE), 'brechas' => json_encode($analisis['brechas'], JSON_UNESCAPED_UNICODE), 'recomendacion' => $analisis['recomendacion'], 'modelo' => $modelo, 'persona' => $personaId]
        );
        foreach ((array) ($analisis['criterios'] ?? []) as $orden => $criterio) {
            $requisitoId = (int) ($criterio['requisito_id'] ?? 0);
            if ($requisitoId <= 0) continue;
            $resultado = (string) ($criterio['resultado'] ?? 'sin_evidencia');
            if (!in_array($resultado, ['cumple', 'parcial', 'no_cumple', 'sin_evidencia'], true)) $resultado = 'sin_evidencia';
            $this->db->execute(
                "INSERT INTO reclutamiento_evaluacion_criterio (evaluacion_ia_id, requisito_id, porcentaje, evidencia_texto, resultado, orden)
                 VALUES (:evaluacion, :requisito, :porcentaje, :evidencia, :resultado, :orden)",
                ['evaluacion' => $evaluacionId, 'requisito' => $requisitoId, 'porcentaje' => max(0, min(100, (float) ($criterio['porcentaje'] ?? 0))), 'evidencia' => (string) ($criterio['evidencia_texto'] ?? ''), 'resultado' => $resultado, 'orden' => $orden + 1]
            );
        }
        $this->asignarAutomaticamentePorCoincidencia(
            $prospectoVacanteId,
            (float) ($analisis['porcentaje_general'] ?? 0),
            $personaId
        );
        return $evaluacionId;
    }

    /**
     * Aplica la regla configurada en la vacante después de que Gemini concluye
     * el análisis. NULL significa que no existe regla; cero, que no hay mínimo.
     * Nunca reemplaza una asignación vigente hecha por una persona.
     */
    private function asignarAutomaticamentePorCoincidencia(int $prospectoVacanteId, float $porcentajeGeneral, int $personaId): bool
    {
        return $this->db->transaction(function () use ($prospectoVacanteId, $porcentajeGeneral, $personaId): bool {
            $detalle = $this->db->one(
                "SELECT pv.id, pv.etapa, v.prioridad, v.titulo AS vacante_titulo,
                        v.jefe_responsable_persona_id AS lider_persona_id,
                        v.porcentaje_minimo_asignacion_lider AS porcentaje_minimo,
                        v.catalogo_puesto_vacante_id,
                        cp.direccion_organizacional_nombre,
                        CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS candidato,
                        a.estatus AS asignacion_estatus
                 FROM reclutamiento_prospecto_vacante pv
                 INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id AND v.estatus IN ('publicada', 'activa')
                 INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
                 INNER JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id AND cp.activo = 1
                 LEFT JOIN reclutamiento_asignacion_lider a ON a.id = (
                     SELECT a2.id FROM reclutamiento_asignacion_lider a2
                     WHERE a2.prospecto_vacante_id = pv.id
                     ORDER BY a2.fecha_asignacion DESC, a2.id DESC LIMIT 1
                 )
                 WHERE pv.id = :id AND pv.etapa <> 'descartado'
                 LIMIT 1 FOR UPDATE",
                ['id' => $prospectoVacanteId]
            );
            if (!$detalle || $detalle['lider_persona_id'] === null || $detalle['porcentaje_minimo'] === null) return false;
            if (!empty($detalle['asignacion_estatus']) && $detalle['asignacion_estatus'] !== 'cancelada') return false;

            $liderPersonaId = (int) $detalle['lider_persona_id'];
            $porcentajeMinimo = (int) $detalle['porcentaje_minimo'];
            $porcentajeGeneral = max(0, min(100, $porcentajeGeneral));
            if ($liderPersonaId <= 0 || ($porcentajeMinimo > 0 && $porcentajeGeneral < $porcentajeMinimo)) return false;

            $liderVigente = $this->db->one(
                "SELECT l.id FROM reclutamiento_lider_prueba l
                 WHERE l.persona_id = :lider AND l.activo = 1
                   AND UPPER(TRIM(l.direccion_organizacional_nombre)) = UPPER(TRIM(:direccion))
                 LIMIT 1",
                ['lider' => $liderPersonaId, 'direccion' => (string) $detalle['direccion_organizacional_nombre']]
            );
            if (!$liderVigente) return false;

            $dias = match (strtolower((string) $detalle['prioridad'])) { 'urgente' => 2, 'alta' => 3, default => 4 };
            $asignador = $personaId > 0 ? $personaId : null;
            $this->db->insert(
                "INSERT INTO reclutamiento_asignacion_lider
                    (prospecto_vacante_id, lider_persona_id, asignado_por_persona_id, fecha_asignacion, fecha_limite, estatus, created_at)
                 VALUES (:postulacion, :lider, :asignador, NOW(), DATE_ADD(NOW(), INTERVAL {$dias} DAY), 'pendiente', NOW())",
                ['postulacion' => $prospectoVacanteId, 'lider' => $liderPersonaId, 'asignador' => $asignador]
            );
            $this->db->execute(
                "UPDATE reclutamiento_prospecto_vacante
                 SET etapa = 'asignado_lider', asignado_por_persona_id = :asignador
                 WHERE id = :id",
                ['id' => $prospectoVacanteId, 'asignador' => $asignador]
            );
            $this->db->insert(
                "INSERT INTO reclutamiento_notificacion
                    (persona_id, tipo, titulo, mensaje, canal, estado, enviada_en, referencia_tipo, referencia_id)
                 VALUES (:persona, 'asignacion_prospecto', :titulo, :mensaje, 'interna', 'enviada', NOW(), 'prospecto_vacante', :referencia)",
                [
                    'persona' => $liderPersonaId,
                    'titulo' => 'Nuevo prospecto asignado automáticamente',
                    'mensaje' => trim((string) $detalle['candidato']) . ' · ' . trim((string) $detalle['vacante_titulo'])
                        . ' · coincidencia ' . rtrim(rtrim(number_format($porcentajeGeneral, 2, '.', ''), '0'), '.')
                        . '% · revisión en ' . $dias . ' día(s).',
                    'referencia' => $prospectoVacanteId,
                ]
            );
            $this->bitacora($personaId, 'prospecto_asignado_automaticamente_por_coincidencia', 'prospecto_vacante', $prospectoVacanteId, [
                'lider_persona_id' => $liderPersonaId,
                'porcentaje_general' => $porcentajeGeneral,
                'porcentaje_minimo_asignacion_lider' => $porcentajeMinimo,
                'sin_limite' => $porcentajeMinimo === 0,
                'dias_revision' => $dias,
            ]);
            return true;
        });
    }


    public function estaAsignadoALider(int $prospectoVacanteId, int $personaId): bool
    {
        $asignacion = $this->asignacionActual($prospectoVacanteId);
        return $asignacion !== null
            && (int) $asignacion['lider_persona_id'] === $personaId
            && $asignacion['estatus'] !== 'cancelada';
    }

    /** Datos mínimos para autorizar el descarte sin depender de la interfaz. */
    public function contextoDescarte(int $prospectoVacanteId): ?array
    {
        return $this->db->one(
            "SELECT pv.id, pv.etapa, a.lider_persona_id, a.estatus AS asignacion_estatus,
                    CASE WHEN UPPER(TRIM(COALESCE(cp.direccion_organizacional_nombre, ''))) = 'COBRANZA' THEN 1 ELSE 0 END AS es_cobranza
             FROM reclutamiento_prospecto_vacante pv
             INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
             LEFT JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id
             LEFT JOIN reclutamiento_asignacion_lider a ON a.id = (
                 SELECT a2.id FROM reclutamiento_asignacion_lider a2
                 WHERE a2.prospecto_vacante_id = pv.id ORDER BY a2.fecha_asignacion DESC, a2.id DESC LIMIT 1
             )
             WHERE pv.id = :id AND pv.etapa <> 'descartado' LIMIT 1",
            ['id' => $prospectoVacanteId]
        );
    }

    public function vacantePorUuidParaAsignacion(string $vacanteUuid): ?array
    {
        return $this->db->one(
            "SELECT vacante_uuid, departamento_id, catalogo_puesto_vacante_id, titulo FROM reclutamiento_vacante
             WHERE vacante_uuid = :uuid AND estatus IN ('publicada', 'activa') LIMIT 1",
            ['uuid' => strtolower(trim($vacanteUuid))]
        );
    }

    private function expresionNivelPosicion(string $campo): string
    {
        return "CASE LOWER(TRIM(COALESCE({$campo}, '')))\n"
            . "WHEN 'operativo' THEN 10 WHEN 'analista' THEN 20 WHEN 'ejecutivo' THEN 20\n"
            . "WHEN 'especialista' THEN 30 WHEN 'supervision' THEN 40 WHEN 'supervisión' THEN 40\n"
            . "WHEN 'coordinacion' THEN 50 WHEN 'coordinación' THEN 50 WHEN 'jefatura' THEN 60\n"
            . "WHEN 'gerencia' THEN 70 WHEN 'direccion' THEN 80 WHEN 'dirección' THEN 80 ELSE 0 END";
    }

    /** Líderes principales locales disponibles para la dirección del puesto de la vacante. */
    public function lideresPruebaParaVacante(string $vacanteUuid, string $texto = ''): array
    {
        $busqueda = '%' . trim($texto) . '%';
        return $this->db->all(
            "SELECT l.persona_id AS id, l.nombre, l.clave, l.direccion_organizacional_nombre,
                    l.area_organizacional_nombre, l.departamento_nombre, l.nivel_posicion,
                    CONCAT('Líder de Reclutamiento · ', l.nivel_posicion) AS puesto_nombre,
                    CONCAT('PRB-', l.persona_id) AS numero_empleado
             FROM reclutamiento_lider_prueba l
             INNER JOIN reclutamiento_vacante v ON v.vacante_uuid = :uuid AND v.estatus IN ('publicada', 'activa')
             INNER JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id AND cp.activo = 1
             WHERE l.activo = 1
               AND UPPER(TRIM(l.direccion_organizacional_nombre)) = UPPER(TRIM(cp.direccion_organizacional_nombre))
               AND (l.nombre LIKE :busqueda OR l.clave LIKE :busqueda OR l.direccion_organizacional_nombre LIKE :busqueda)
             ORDER BY l.nombre",
            ['uuid' => strtolower(trim($vacanteUuid)), 'busqueda' => $busqueda]
        );
    }

    /** Opciones de líder para una vacante todavía pendiente de autorización. */
    public function lideresPruebaParaCatalogoPuesto(int $catalogoPuestoId): array
    {
        if ($catalogoPuestoId <= 0) return [];
        return $this->db->all(
            "SELECT l.persona_id AS id, l.nombre, l.clave, l.direccion_organizacional_nombre,
                    l.area_organizacional_nombre, l.departamento_nombre, l.nivel_posicion,
                    CONCAT('Líder de Reclutamiento · ', l.nivel_posicion) AS puesto_nombre,
                    CONCAT('PRB-', l.persona_id) AS numero_empleado
             FROM reclutamiento_lider_prueba l
             INNER JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = :catalogo AND cp.activo = 1
             WHERE l.activo = 1
               AND UPPER(TRIM(l.direccion_organizacional_nombre)) = UPPER(TRIM(cp.direccion_organizacional_nombre))
             ORDER BY l.nombre",
            ['catalogo' => $catalogoPuestoId]
        );
    }

    public function liderPruebaElegibleParaCatalogoPuesto(int $catalogoPuestoId, int $personaId): bool
    {
        if ($catalogoPuestoId <= 0 || $personaId <= 0) return false;
        return (bool) $this->db->one(
            "SELECT l.id FROM reclutamiento_lider_prueba l
             INNER JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = :catalogo AND cp.activo = 1
             WHERE l.persona_id = :persona AND l.activo = 1
               AND UPPER(TRIM(l.direccion_organizacional_nombre)) = UPPER(TRIM(cp.direccion_organizacional_nombre))
             LIMIT 1",
            ['catalogo' => $catalogoPuestoId, 'persona' => $personaId]
        );
    }

    /** Responsables alternos de la misma estructura, siempre con nivel superior a la vacante. */
    public function otrosResponsablesParaVacante(string $vacanteUuid): array
    {
        $nivelLider = $this->expresionNivelPosicion('l.nivel_posicion');
        $nivelVacante = $this->expresionNivelPosicion('cp.nivel_posicion');
        return $this->db->all(
            "SELECT l.persona_id AS id, l.nombre, l.clave, l.direccion_organizacional_nombre,
                    l.area_organizacional_nombre, l.departamento_nombre, l.nivel_posicion,
                    CONCAT('Responsable de ', CASE
                        WHEN TRIM(COALESCE(cp.departamento_nombre, '')) <> '' AND UPPER(TRIM(l.departamento_nombre)) = UPPER(TRIM(cp.departamento_nombre)) THEN 'departamento'
                        WHEN TRIM(COALESCE(cp.area_organizacional_nombre, '')) <> '' AND UPPER(TRIM(l.area_organizacional_nombre)) = UPPER(TRIM(cp.area_organizacional_nombre)) THEN 'área'
                        ELSE 'dirección'
                    END, ' · ', l.nivel_posicion) AS puesto_nombre,
                    CASE
                        WHEN TRIM(COALESCE(cp.departamento_nombre, '')) <> '' AND UPPER(TRIM(l.departamento_nombre)) = UPPER(TRIM(cp.departamento_nombre)) THEN 'Departamento'
                        WHEN TRIM(COALESCE(cp.area_organizacional_nombre, '')) <> '' AND UPPER(TRIM(l.area_organizacional_nombre)) = UPPER(TRIM(cp.area_organizacional_nombre)) THEN 'Área'
                        ELSE 'Dirección'
                    END AS alcance,
                    CONCAT('PRB-', l.persona_id) AS numero_empleado
             FROM reclutamiento_lider_prueba l
             INNER JOIN reclutamiento_vacante v ON v.vacante_uuid = :uuid AND v.estatus IN ('publicada', 'activa')
             INNER JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id AND cp.activo = 1
             WHERE l.activo = 1 AND l.es_lider_principal = 0
               AND {$nivelLider} > {$nivelVacante}
               AND (
                    (TRIM(COALESCE(cp.departamento_nombre, '')) <> '' AND UPPER(TRIM(l.departamento_nombre)) = UPPER(TRIM(cp.departamento_nombre)))
                    OR (TRIM(COALESCE(cp.area_organizacional_nombre, '')) <> '' AND UPPER(TRIM(l.area_organizacional_nombre)) = UPPER(TRIM(cp.area_organizacional_nombre)))
                    OR (TRIM(COALESCE(cp.direccion_organizacional_nombre, '')) <> '' AND UPPER(TRIM(l.direccion_organizacional_nombre)) = UPPER(TRIM(cp.direccion_organizacional_nombre)))
               )
             ORDER BY {$nivelLider}, l.nombre",
            ['uuid' => strtolower(trim($vacanteUuid))]
        );
    }

    public function liderPruebaElegibleParaVacante(string $vacanteUuid, int $personaId): bool
    {
        if ($personaId <= 0) return false;
        $nivelLider = $this->expresionNivelPosicion('l.nivel_posicion');
        $nivelVacante = $this->expresionNivelPosicion('cp.nivel_posicion');
        return (bool) $this->db->one(
            "SELECT l.id FROM reclutamiento_lider_prueba l
             INNER JOIN reclutamiento_vacante v ON v.vacante_uuid = :uuid AND v.estatus IN ('publicada', 'activa')
             INNER JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id AND cp.activo = 1
             WHERE l.persona_id = :persona AND l.activo = 1
               AND (
                    (UPPER(TRIM(l.direccion_organizacional_nombre)) = UPPER(TRIM(cp.direccion_organizacional_nombre)) )
                    OR (l.es_lider_principal = 0 AND {$nivelLider} > {$nivelVacante} AND (
                        (TRIM(COALESCE(cp.departamento_nombre, '')) <> '' AND UPPER(TRIM(l.departamento_nombre)) = UPPER(TRIM(cp.departamento_nombre)))
                        OR (TRIM(COALESCE(cp.area_organizacional_nombre, '')) <> '' AND UPPER(TRIM(l.area_organizacional_nombre)) = UPPER(TRIM(cp.area_organizacional_nombre)))
                        OR (TRIM(COALESCE(cp.direccion_organizacional_nombre, '')) <> '' AND UPPER(TRIM(l.direccion_organizacional_nombre)) = UPPER(TRIM(cp.direccion_organizacional_nombre)))
                    ))
               ) LIMIT 1",
            ['uuid' => strtolower(trim($vacanteUuid)), 'persona' => $personaId]
        );
    }

    public function lideresPrueba(): array
    {
        return $this->db->all("SELECT persona_id, clave, nombre, direccion_organizacional_nombre FROM reclutamiento_lider_prueba WHERE activo = 1 ORDER BY nombre");
    }

    public function liderPruebaPorPersona(int $personaId): ?array
    {
        return $personaId > 0 ? $this->db->one("SELECT persona_id, clave, nombre, direccion_organizacional_nombre FROM reclutamiento_lider_prueba WHERE persona_id = :persona AND activo = 1 LIMIT 1", ['persona' => $personaId]) : null;
    }

    /** Contexto local del CV para compararlo contra vacantes abiertas. */
    public function contextoCompatibilidad(int $prospectoVacanteId): ?array
    {
        return $this->db->one(
            "SELECT pv.id AS prospecto_vacante_id, pv.prospecto_id, pv.vacante_id AS vacante_origen_id,
                    a.id AS archivo_id, a.ruta_storage, a.mime_type
             FROM reclutamiento_prospecto_vacante pv
             LEFT JOIN reclutamiento_archivo a ON a.id = (
                SELECT a2.id FROM reclutamiento_archivo a2 WHERE a2.prospecto_id = pv.prospecto_id
                AND a2.tipo = 'cv' AND a2.activo = 1 ORDER BY a2.fecha_carga DESC, a2.id DESC LIMIT 1
             ) WHERE pv.id = :id AND pv.etapa <> 'descartado' LIMIT 1",
            ['id' => $prospectoVacanteId]
        );
    }

    public function vacantesAbiertasParaCompatibilidad(int $prospectoId, int $vacanteOrigenId): array
    {
        return $this->db->all(
            "SELECT v.id, v.vacante_uuid, v.titulo, COALESCE(v.area_nombre, '') AS area,
                    EXISTS(SELECT 1 FROM reclutamiento_prospecto_vacante pv WHERE pv.prospecto_id = :prospecto AND pv.vacante_id = v.id) AS ya_postulado
             FROM reclutamiento_vacante v
             WHERE v.id <> :origen AND v.estatus IN ('publicada','activa') ORDER BY v.fecha_apertura DESC, v.id DESC LIMIT 8",
            ['prospecto' => $prospectoId, 'origen' => $vacanteOrigenId]
        );
    }

    public function crearPostulacionCompatible(int $prospectoVacanteOrigenId, string $vacanteUuid, int $personaId): int
    {
        $vacanteUuid = strtolower(trim($vacanteUuid));
        return $this->db->transaction(function () use ($prospectoVacanteOrigenId, $vacanteUuid, $personaId): int {
            $origen = $this->db->one('SELECT prospecto_id FROM reclutamiento_prospecto_vacante WHERE id = :id AND etapa <> \'descartado\' LIMIT 1 FOR UPDATE', ['id' => $prospectoVacanteOrigenId]);
            $vacante = $this->db->one("SELECT id, vacante_uuid FROM reclutamiento_vacante WHERE vacante_uuid = :uuid AND estatus IN ('publicada','activa') LIMIT 1 FOR UPDATE", ['uuid' => $vacanteUuid]);
            if (!$origen || !$vacante) throw new \DomainException('La compatibilidad ya no está disponible.');
            $existente = $this->db->one('SELECT id FROM reclutamiento_prospecto_vacante WHERE prospecto_id = :prospecto AND vacante_id = :vacante LIMIT 1', ['prospecto' => $origen['prospecto_id'], 'vacante' => $vacante['id']]);
            if ($existente) throw new \DomainException('El prospecto ya tiene una postulación para esta vacante.');
            $id = $this->db->insert("INSERT INTO reclutamiento_prospecto_vacante (prospecto_id, vacante_id, vacante_uuid, etapa, origen_detalle, fecha_postulacion) VALUES (:prospecto, :vacante, :uuid, 'recibido', 'Compatibilidad de CV', NOW())", ['prospecto' => $origen['prospecto_id'], 'vacante' => $vacante['id'], 'uuid' => $vacante['vacante_uuid']]);
            $this->bitacora($personaId, 'postulacion_creada_por_compatibilidad', 'prospecto_vacante', $id, ['origen_prospecto_vacante_id' => $prospectoVacanteOrigenId, 'vacante_uuid' => $vacante['vacante_uuid']]);
            return $id;
        });
    }

    public function asignarProspectosALider(array $postulaciones, int $liderPersonaId, int $asignadoPorPersonaId, string $vacanteUuidEsperada = ''): int
    {
        if ($liderPersonaId <= 0) throw new \InvalidArgumentException('Indica un líder válido.');
        $postulaciones = array_values(array_unique(array_filter(array_map('intval', $postulaciones), static fn (int $id): bool => $id > 0)));
        if (!$postulaciones) throw new \InvalidArgumentException('Selecciona al menos un prospecto.');
        $vacanteUuidEsperada = strtolower(trim($vacanteUuidEsperada));
        return $this->db->transaction(function () use ($postulaciones, $liderPersonaId, $asignadoPorPersonaId, $vacanteUuidEsperada): int {
            $uuidVacante = null;
            $detalles = [];
            foreach ($postulaciones as $id) {
                $detalle = $this->db->one(
                    "SELECT pv.id, pv.vacante_uuid, v.prioridad, v.titulo AS vacante_titulo,
                            CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS candidato,
                            a.estatus AS asignacion_estatus
                     FROM reclutamiento_prospecto_vacante pv
                     INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
                     INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
                     LEFT JOIN reclutamiento_asignacion_lider a ON a.id = (
                         SELECT a2.id FROM reclutamiento_asignacion_lider a2
                         WHERE a2.prospecto_vacante_id = pv.id ORDER BY a2.fecha_asignacion DESC, a2.id DESC LIMIT 1
                     )
                     WHERE pv.id = :id AND pv.etapa <> 'descartado' LIMIT 1 FOR UPDATE",
                    ['id' => $id]
                );
                if (!$detalle) throw new \InvalidArgumentException('Uno de los prospectos ya no está disponible para asignación.');
                $uuid = strtolower(trim((string) ($detalle['vacante_uuid'] ?? '')));
                if ($uuid === '') throw new \DomainException('El prospecto no tiene una UUID de vacante válida.');
                if ($vacanteUuidEsperada !== '' && $uuid !== $vacanteUuidEsperada) throw new \DomainException('La UUID indicada no corresponde a los prospectos seleccionados.');
                if ($uuidVacante !== null && $uuidVacante !== $uuid) throw new \DomainException('La asignación múltiple sólo admite prospectos de la misma vacante (UUID).');
                if (!empty($detalle['asignacion_estatus']) && $detalle['asignacion_estatus'] !== 'cancelada') throw new \DomainException('Uno de los prospectos ya tiene un líder asignado.');
                $uuidVacante = $uuid;
                $detalles[$id] = $detalle;
            }
            $total = 0;
            foreach ($postulaciones as $id) {
                $detalle = $detalles[$id];
                $dias = match (strtolower((string) $detalle['prioridad'])) { 'urgente' => 2, 'alta' => 3, default => 4 };
                $this->db->insert("INSERT INTO reclutamiento_asignacion_lider (prospecto_vacante_id, lider_persona_id, asignado_por_persona_id, fecha_asignacion, fecha_limite, estatus, created_at) VALUES (:postulacion, :lider, :asignador, NOW(), DATE_ADD(NOW(), INTERVAL {$dias} DAY), 'pendiente', NOW())", ['postulacion' => $id, 'lider' => $liderPersonaId, 'asignador' => $asignadoPorPersonaId]);
                $this->db->execute("UPDATE reclutamiento_prospecto_vacante SET etapa = 'asignado_lider', asignado_por_persona_id = :asignador WHERE id = :id", ['id' => $id, 'asignador' => $asignadoPorPersonaId]);
                $this->db->insert("INSERT INTO reclutamiento_notificacion (persona_id, tipo, titulo, mensaje, canal, estado, enviada_en, referencia_tipo, referencia_id) VALUES (:persona, 'asignacion_prospecto', :titulo, :mensaje, 'interna', 'enviada', NOW(), 'prospecto_vacante', :referencia)", ['persona' => $liderPersonaId, 'titulo' => 'Nuevo prospecto asignado', 'mensaje' => trim((string) $detalle['candidato']) . ' · ' . trim((string) $detalle['vacante_titulo']) . ' · revisión en ' . $dias . ' día(s).', 'referencia' => $id]);
                $this->bitacora($asignadoPorPersonaId, 'prospecto_asignado_lider', 'prospecto_vacante', $id, ['lider_persona_id' => $liderPersonaId, 'dias_revision' => $dias]);
                $total++;
            }
            return $total;
        });
    }

    public function notificacionesLider(int $personaId): array
    {
        return $this->db->all("SELECT id, titulo, mensaje, referencia_id AS prospecto_vacante_id, DATE_FORMAT(enviada_en, '%Y-%m-%d %H:%i') AS enviada_en FROM reclutamiento_notificacion WHERE persona_id = :persona AND canal = 'interna' AND estado = 'enviada' ORDER BY enviada_en DESC, id DESC LIMIT 20", ['persona' => $personaId]);
    }

    public function marcarNotificacionLeida(int $notificacionId, int $personaId): void
    {
        $this->db->execute("UPDATE reclutamiento_notificacion SET estado = 'leida', leida_en = COALESCE(leida_en, NOW()) WHERE id = :id AND persona_id = :persona AND canal = 'interna'", ['id' => $notificacionId, 'persona' => $personaId]);
    }

    public function registrarRevisionLider(int $prospectoVacanteId, int $personaId): void
    {
        $this->db->transaction(function () use ($prospectoVacanteId, $personaId): void {
            $asignacion = $this->asignacionActual($prospectoVacanteId);
            if (!$asignacion) throw new \InvalidArgumentException('El prospecto no tiene una asignación de líder activa.');
            $this->db->execute("UPDATE reclutamiento_prospecto_vacante SET etapa = 'en_revision' WHERE id = :id", ['id' => $prospectoVacanteId]);
            $this->db->execute(
                "UPDATE reclutamiento_asignacion_lider
                 SET estatus = 'en_revision', abierto_en = COALESCE(abierto_en, NOW())
                 WHERE id = :id",
                ['id' => $asignacion['id']]
            );
            $this->bitacora($personaId, 'prospecto_en_revision', 'prospecto_vacante', $prospectoVacanteId, ['asignacion_lider_id' => (int) $asignacion['id']]);
        });
    }

    public function registrarDecisionLider(int $prospectoVacanteId, string $decision, string $comentario, int $personaId): void
    {
        if (!in_array($decision, ['entrevista', 'descartado'], true)) throw new \InvalidArgumentException('Decisión no válida.');
        $comentario = trim($comentario);
        if ($decision === 'descartado' && $comentario === '') throw new \InvalidArgumentException('Indica el motivo del descarte.');
        $this->db->transaction(function () use ($prospectoVacanteId, $decision, $comentario, $personaId): void {
            $asignacion = $this->asignacionActual($prospectoVacanteId);
            if (!$asignacion) throw new \InvalidArgumentException('El prospecto no tiene una asignación de líder activa.');
            $this->db->execute('UPDATE reclutamiento_prospecto_vacante SET etapa = :etapa WHERE id = :id', ['etapa' => $decision, 'id' => $prospectoVacanteId]);
            $this->db->execute("UPDATE reclutamiento_asignacion_lider SET estatus = 'respondida', abierto_en = COALESCE(abierto_en, NOW()) WHERE id = :id", ['id' => $asignacion['id']]);
            $this->db->insert(
                "INSERT INTO reclutamiento_decision_lider (asignacion_lider_id, decision, comentario, decidido_en, creado_por_persona_id)
                 VALUES (:asignacion, :decision, :comentario, NOW(), :persona)",
                ['asignacion' => $asignacion['id'], 'decision' => $decision, 'comentario' => $comentario ?: null, 'persona' => $personaId]
            );
            $this->bitacora($personaId, 'decision_lider_registrada', 'prospecto_vacante', $prospectoVacanteId, ['asignacion_lider_id' => (int) $asignacion['id'], 'decision' => $decision]);
        });
    }

    private function asignacionActual(int $prospectoVacanteId): ?array
    {
        return $this->db->one(
            "SELECT id, lider_persona_id, estatus
             FROM reclutamiento_asignacion_lider
             WHERE prospecto_vacante_id = :prospectoVacante
             ORDER BY fecha_asignacion DESC, id DESC LIMIT 1",
            ['prospectoVacante' => $prospectoVacanteId]
        );
    }

    /** Crea una campaña agrupadora y una publicación individual por vacante seleccionada. */

    private function jsonArray($value): array
    {
        $data = is_string($value) ? json_decode($value, true) : $value;
        return is_array($data) ? array_values($data) : [];
    }

}
