<?php

namespace Services;

use Core\DatabaseReclutamiento;

/** Prioriza las respuestas 1/2/3 de una entrevista sobre el menú general de WhatsApp. */
final class ReclutamientoEntrevistaRespuesta
{
    public function __construct(private ?DatabaseReclutamiento $db = null)
    {
        $this->db ??= new DatabaseReclutamiento();
    }

    public function procesar(string $phoneNumberId, string $telefono, string $texto, string $waMessageId, ConectWaCloudApi $api, array $linea): bool
    {
        $opcion = trim($texto);
        $mapa = ['1' => 'aceptada', '2' => 'rechazada', '3' => 'reagendada'];
        if (!isset($mapa[$opcion])) return false;

        $pendiente = $this->db->one(
            "SELECT c.id AS comunicacion_id, c.entrevista_id, c.prospecto_vacante_id,
                    e.fecha_programada, e.modalidad, e.ubicacion_o_liga, e.enlace_maps,
                    e.instrucciones_llegada, e.duracion_minutos,
                    CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS candidato,
                    v.titulo AS vacante
             FROM reclutamiento_comunicacion c
             INNER JOIN reclutamiento_entrevista e ON e.id = c.entrevista_id
             INNER JOIN reclutamiento_prospecto_vacante pv ON pv.id = c.prospecto_vacante_id
             INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
             INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
             INNER JOIN conect_wa_archivo a ON a.id = pv.conect_wa_archivo_id
             INNER JOIN conect_wa_mensaje m ON m.wa_message_id = a.wa_message_id
             WHERE c.tipo = 'entrevista_invitacion' AND c.estado_envio = 'enviado' AND e.estado = 'programada'
               AND m.phone_number_id = :linea AND m.telefono = :telefono
             ORDER BY c.solicitada_en DESC, c.id DESC LIMIT 1",
            ['linea' => $phoneNumberId, 'telefono' => $telefono]
        );
        if (!$pendiente) return false;

        // El plazo de la decisión depende de la entrevista, no de la ventana
        // de 24 horas de Meta. Después de una hora antes de la cita no se
        // cambia la agenda automáticamente; Reclutamiento debe revisarla.
        $fechaProgramada = strtotime((string) $pendiente['fecha_programada']);
        $limiteRespuesta = $fechaProgramada === false ? false : ($fechaProgramada - 3600);
        if ($limiteRespuesta !== false && time() >= $limiteRespuesta) {
            $this->db->insert(
                "INSERT INTO reclutamiento_comunicacion (prospecto_vacante_id, entrevista_id, tipo, texto_24h, estado_envio, wa_message_id, referencia_origen, enviada_en)
                 VALUES (:postulacion, :entrevista, 'entrevista_respuesta_fuera_tiempo', :texto, 'recibido', :mensaje, :referencia, NOW())",
                [
                    'postulacion' => (int) $pendiente['prospecto_vacante_id'], 'entrevista' => (int) $pendiente['entrevista_id'],
                    'texto' => $opcion, 'mensaje' => $waMessageId, 'referencia' => 'respuesta_fuera_tiempo:' . $waMessageId,
                ]
            );
            $api->enviarTexto($telefono, '⏱️ El plazo para confirmar o reagendar esta entrevista ya concluyó. El equipo de Reclutamiento revisará tu mensaje y se comunicará contigo por este medio.', (string) ($linea['id'] ?? ''));
            return true;
        }

        $estado = $mapa[$opcion];
        $etapa = $estado === 'rechazada' ? 'descartado' : 'entrevista_programada';
        $this->db->execute(
            'UPDATE reclutamiento_entrevista SET estado = :estado, respuesta_en = NOW(), motivo_respuesta = :motivo WHERE id = :id AND estado = "programada"',
            ['estado' => $estado, 'motivo' => 'Respuesta de WhatsApp: ' . $opcion, 'id' => (int) $pendiente['entrevista_id']]
        );
        $this->db->execute('UPDATE reclutamiento_prospecto_vacante SET etapa = :etapa WHERE id = :id', ['etapa' => $etapa, 'id' => (int) $pendiente['prospecto_vacante_id']]);
        $this->db->insert(
            "INSERT INTO reclutamiento_comunicacion (prospecto_vacante_id, entrevista_id, tipo, texto_24h, estado_envio, wa_message_id, referencia_origen, enviada_en)
             VALUES (:postulacion, :entrevista, 'entrevista_respuesta', :texto, 'recibido', :mensaje, :referencia, NOW())",
            [
                'postulacion' => (int) $pendiente['prospecto_vacante_id'], 'entrevista' => (int) $pendiente['entrevista_id'],
                'texto' => $opcion, 'mensaje' => $waMessageId, 'referencia' => 'respuesta:' . $waMessageId,
            ]
        );
        $this->enviarConfirmacion($api, $linea, $telefono, $opcion, $pendiente);
        return true;
    }

    /** Envía el resultado al candidato sin exponer las notas internas de la agenda. */
    private function enviarConfirmacion(ConectWaCloudApi $api, array $linea, string $telefono, string $opcion, array $entrevista): void
    {
        $nombre = trim((string) ($entrevista['candidato'] ?? '')) ?: 'hola';
        if ($opcion === '1') {
            $mensaje = "✅ ¡Gracias, {$nombre}! Confirmamos tu asistencia a la entrevista para *" . (string) ($entrevista['vacante'] ?? 'la vacante') . "*.";
            $mensaje .= "\n\n📅 *Fecha y hora:* " . (string) ($entrevista['fecha_programada'] ?? '');
            $mensaje .= "\n💼 *Modalidad:* " . ucfirst((string) ($entrevista['modalidad'] ?? 'presencial'));
            $mensaje .= "\n📍 *Dirección:* " . (string) ($entrevista['ubicacion_o_liga'] ?? 'Por confirmar');
            if (trim((string) ($entrevista['enlace_maps'] ?? '')) !== '') $mensaje .= "\n🗺️ *Cómo llegar:* " . trim((string) $entrevista['enlace_maps']);
            if (trim((string) ($entrevista['instrucciones_llegada'] ?? '')) !== '') $mensaje .= "\n\n📝 *Indicaciones:* " . trim((string) $entrevista['instrucciones_llegada']);
            $mensaje .= "\n\n🪪 Para tu registro, presenta una identificación oficial vigente (INE) en recepción.";
            $mensaje .= "\n⏰ Te recomendamos llegar 10 minutos antes. ¡Te esperamos!";
        } elseif ($opcion === '2') {
            $mensaje = "Gracias por avisarnos, {$nombre}. Registramos que no continuarás con la entrevista para *" . (string) ($entrevista['vacante'] ?? 'esta vacante') . ". Te deseamos mucho éxito en tus próximos proyectos. ✨";
        } else {
            $mensaje = "📅 Recibimos tu solicitud para reagendar la entrevista para *" . (string) ($entrevista['vacante'] ?? 'la vacante') . ".";
            $mensaje .= "\n\nEl equipo de Reclutamiento revisará disponibilidad y te compartirá una nueva fecha por este medio. Gracias por avisarnos, {$nombre}.";
        }
        try {
            $api->enviarTexto($telefono, $mensaje, (string) ($linea['id'] ?? ''));
        } catch (\Throwable $error) {
            error_log('Conect WA: no se pudo enviar confirmación de entrevista: ' . $error->getMessage());
        }
    }
}
