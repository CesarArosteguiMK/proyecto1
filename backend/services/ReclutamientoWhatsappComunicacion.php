<?php

namespace Services;

use Core\DatabaseReclutamiento;
use Core\EnvLoader;
use Models\ReclutamientoData\MensajeWhatsappRepositorio;

require_once dirname(__DIR__) . '/models/reclutamiento/MensajeWhatsappRepositorio.php';
require_once __DIR__ . '/ConectWaCloudApi.php';

/**
 * Regla central para comunicaciones originadas desde Reclutamiento.
 * Nunca elige un teléfono manualmente: parte de la postulación y de su CV
 * vinculado. Esto evita asociar o revelar datos de otra postulación que use
 * el mismo número de WhatsApp.
 */
final class ReclutamientoWhatsappComunicacion
{
    public function __construct(private ?DatabaseReclutamiento $db = null)
    {
        $this->db ??= new DatabaseReclutamiento();
    }

    /**
     * Registra y envía una sola vez el aviso de no selección para una
     * postulación. Fuera de 24 horas sólo intenta una plantilla ya indicada
     * por configuración; nunca manda texto libre en contra de la regla Meta.
     */
    public function notificarNoSeleccionado(int $postulacionId): array
    {
        if ($postulacionId <= 0) throw new \InvalidArgumentException('Postulación inválida para notificación.');
        $referencia = 'descarte:' . $postulacionId;
        $previa = $this->db->one(
            'SELECT id, estado_envio FROM reclutamiento_comunicacion WHERE prospecto_vacante_id = :postulacion AND tipo = \'postulacion_no_seleccionada\' AND referencia_origen = :referencia LIMIT 1',
            ['postulacion' => $postulacionId, 'referencia' => $referencia]
        );
        if ($previa) return ['estado' => (string) $previa['estado_envio'], 'repetido' => true, 'id' => (int) $previa['id']];

        $destino = (new MensajeWhatsappRepositorio($this->db))->destino($postulacionId);
        $contexto = $this->db->one(
            "SELECT CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS nombre, v.titulo AS vacante
             FROM reclutamiento_prospecto_vacante pv
             INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
             INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
             WHERE pv.id = :id LIMIT 1",
            ['id' => $postulacionId]
        );
        if (!$contexto) throw new \RuntimeException('No se encontró la postulación para notificar.');
        $texto = 'Hola' . (trim((string) $contexto['nombre']) !== '' ? ' ' . trim((string) $contexto['nombre']) : '')
            . ". Gracias por tu interés y por compartir tu información para la vacante de *" . trim((string) $contexto['vacante'])
            . "*.\n\nEn esta ocasión continuaremos el proceso con otros perfiles. Agradecemos mucho tu tiempo y te invitamos a consultar futuras oportunidades con nosotros.";
        $plantilla = $this->plantillaNoSeleccionado();
        $id = $this->db->insert(
            "INSERT INTO reclutamiento_comunicacion (prospecto_vacante_id, tipo, texto_24h, plantilla_nombre, plantilla_idioma, plantilla_variables_json, referencia_origen)
             VALUES (:postulacion, 'postulacion_no_seleccionada', :texto, :plantilla, 'es_MX', :variables, :referencia)",
            [
                'postulacion' => $postulacionId, 'texto' => $texto, 'plantilla' => $plantilla ?: null,
                'variables' => json_encode(['nombre' => trim((string) $contexto['nombre']), 'vacante' => trim((string) $contexto['vacante'])], JSON_UNESCAPED_UNICODE),
                'referencia' => $referencia,
            ]
        );
        if ($destino === null) {
            $this->actualizar($id, 'sin_destino', 'No existe un CV de WhatsApp vinculado a esta postulación.');
            return ['estado' => 'sin_destino', 'id' => $id];
        }

        try {
            $api = new ConectWaCloudApi();
            if ($this->ventanaAbierta((string) $destino['phone_number_id'], (string) $destino['telefono'])) {
                $respuesta = $api->enviarTexto((string) $destino['telefono'], $texto, (string) $destino['linea']);
                $this->actualizar($id, 'enviado', null, $this->idMensaje($respuesta));
                return ['estado' => 'enviado', 'id' => $id];
            }
            if ($plantilla === '') {
                $this->actualizar($id, 'pendiente_plantilla', 'Fuera de la ventana de 24 horas; falta configurar la plantilla Meta aprobada.');
                return ['estado' => 'pendiente_plantilla', 'id' => $id];
            }
            $respuesta = $api->enviarPlantilla((string) $destino['telefono'], $plantilla, 'es_MX', [], (string) $destino['linea']);
            $this->actualizar($id, 'enviado', null, $this->idMensaje($respuesta));
            return ['estado' => 'enviado', 'id' => $id, 'plantilla' => true];
        } catch (\Throwable $error) {
            $this->actualizar($id, 'fallido', mb_substr($error->getMessage(), 0, 2000));
            return ['estado' => 'fallido', 'id' => $id];
        }
    }

    /**
     * Agenda entrega sólo el contexto de la entrevista. Este componente decide
     * el canal real: texto dentro de 24 h o plantilla Meta fuera de la ventana.
     */
    public function notificarInvitacionEntrevista(int $postulacionId, int $entrevistaId, array $entrevista): array
    {
        if ($postulacionId <= 0 || $entrevistaId <= 0) throw new \InvalidArgumentException('Entrevista inválida para notificación.');
        $referencia = 'entrevista:' . $entrevistaId;
        $previa = $this->db->one(
            "SELECT id, estado_envio FROM reclutamiento_comunicacion WHERE prospecto_vacante_id = :postulacion AND tipo = 'entrevista_invitacion' AND referencia_origen = :referencia LIMIT 1",
            ['postulacion' => $postulacionId, 'referencia' => $referencia]
        );
        if ($previa) return ['estado' => (string) $previa['estado_envio'], 'repetido' => true, 'id' => (int) $previa['id']];

        $contexto = $this->db->one(
            "SELECT CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS nombre, v.titulo AS vacante
             FROM reclutamiento_prospecto_vacante pv
             INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
             INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
             WHERE pv.id = :id LIMIT 1",
            ['id' => $postulacionId]
        );
        if (!$contexto) throw new \RuntimeException('No se encontró la postulación para invitar a entrevista.');

        $fecha = trim((string) ($entrevista['fecha'] ?? ''));
        $modalidad = trim((string) ($entrevista['modalidad'] ?? ''));
        $ubicacion = trim((string) ($entrevista['ubicacion'] ?? ''));
        $enlaceMaps = trim((string) ($entrevista['enlace_maps'] ?? ''));
        $instrucciones = trim((string) ($entrevista['instrucciones_llegada'] ?? ''));
        $duracion = max(15, min(240, (int) ($entrevista['duracion_minutos'] ?? 30)));
        $variables = [
            'nombre' => trim((string) $contexto['nombre']),
            'vacante' => trim((string) $contexto['vacante']),
            'fecha' => $fecha,
            'modalidad' => $modalidad,
            'ubicacion' => $ubicacion,
            'enlace_maps' => $enlaceMaps,
            'instrucciones_llegada' => $instrucciones,
            'duracion_minutos' => $duracion,
        ];
        $texto = '¡Hola ' . ($variables['nombre'] ?: '') . "! 👋";
        $texto .= "\n\n✨ Queremos invitarte a una entrevista para la vacante de *" . $variables['vacante'] . '*.';
        $texto .= "\n\n📅 *Fecha y hora:* " . $fecha . "\n💼 *Modalidad:* " . ucfirst($modalidad) . "\n⏱️ *Duración estimada:* " . $duracion . ' minutos';
        $texto .= "\n📍 *Ubicación:* " . $ubicacion;
        if ($enlaceMaps !== '') $texto .= "\n🗺️ *Cómo llegar:* " . $enlaceMaps;
        if ($instrucciones !== '') $texto .= "\n\n📝 *Indicaciones:* " . $instrucciones;
        $texto .= "\n\n📩 Por favor confirma tu asistencia:\n1️⃣ Aceptar\n2️⃣ Rechazar\n3️⃣ Reagendar";
        $personalizado = trim((string) ($entrevista['mensaje_personalizado'] ?? ''));
        if ($personalizado !== '') {
            $texto = mb_substr($personalizado, 0, 3000);
            if (!preg_match('/(^|\n)\s*1\.?\s*(aceptar|acepto)/iu', $texto)) {
                $texto .= "\n\nResponde con una opción:\n1. Aceptar\n2. Rechazar\n3. Reagendar";
            }
        }
        $plantilla = $this->plantillaInvitacionEntrevista();
        $comunicacionId = $this->db->insert(
            "INSERT INTO reclutamiento_comunicacion (prospecto_vacante_id, entrevista_id, tipo, texto_24h, plantilla_nombre, plantilla_idioma, plantilla_variables_json, referencia_origen)
             VALUES (:postulacion, :entrevista, 'entrevista_invitacion', :texto, :plantilla, 'es_MX', :variables, :referencia)",
            [
                'postulacion' => $postulacionId, 'entrevista' => $entrevistaId, 'texto' => $texto,
                'plantilla' => $plantilla ?: null, 'variables' => json_encode($variables, JSON_UNESCAPED_UNICODE), 'referencia' => $referencia,
            ]
        );
        return $this->enviarSegunVentana($postulacionId, $comunicacionId, $texto, $plantilla, $this->componentesEntrevista($variables));
    }

    /** Estado de envío sin revelar el teléfono del prospecto al navegador. */
    public function prepararInvitacionEntrevista(int $postulacionId): array
    {
        if ($postulacionId <= 0) throw new \InvalidArgumentException('Postulación inválida para la invitación.');
        $destino = (new MensajeWhatsappRepositorio($this->db))->destino($postulacionId);
        if ($destino === null) return ['destino_disponible' => false, 'ventana_abierta' => false, 'plantilla_configurada' => $this->plantillaInvitacionEntrevista() !== ''];
        return [
            'destino_disponible' => true,
            'ventana_abierta' => $this->ventanaAbierta((string) $destino['phone_number_id'], (string) $destino['telefono']),
            'plantilla_configurada' => $this->plantillaInvitacionEntrevista() !== '',
        ];
    }

    /** @param array<int, array<string, mixed>> $componentes */
    private function enviarSegunVentana(int $postulacionId, int $comunicacionId, string $texto, string $plantilla, array $componentes = []): array
    {
        $destino = (new MensajeWhatsappRepositorio($this->db))->destino($postulacionId);
        if ($destino === null) {
            $this->actualizar($comunicacionId, 'sin_destino', 'No existe un CV de WhatsApp vinculado a esta postulación.');
            return ['estado' => 'sin_destino', 'id' => $comunicacionId];
        }
        try {
            $api = new ConectWaCloudApi();
            if ($this->ventanaAbierta((string) $destino['phone_number_id'], (string) $destino['telefono'])) {
                $respuesta = $api->enviarTexto((string) $destino['telefono'], $texto, (string) $destino['linea']);
                $this->actualizar($comunicacionId, 'enviado', null, $this->idMensaje($respuesta));
                return ['estado' => 'enviado', 'id' => $comunicacionId];
            }
            if ($plantilla === '') {
                $this->actualizar($comunicacionId, 'pendiente_plantilla', 'Fuera de la ventana de 24 horas; falta configurar la plantilla Meta aprobada.');
                return ['estado' => 'pendiente_plantilla', 'id' => $comunicacionId];
            }
            $respuesta = $api->enviarPlantilla((string) $destino['telefono'], $plantilla, 'es_MX', $componentes, (string) $destino['linea']);
            $this->actualizar($comunicacionId, 'enviado', null, $this->idMensaje($respuesta));
            return ['estado' => 'enviado', 'id' => $comunicacionId, 'plantilla' => true];
        } catch (\Throwable $error) {
            $this->actualizar($comunicacionId, 'fallido', mb_substr($error->getMessage(), 0, 2000));
            return ['estado' => 'fallido', 'id' => $comunicacionId];
        }
    }

    private function ventanaAbierta(string $phoneNumberId, string $telefono): bool
    {
        $ultimo = $this->db->one(
            "SELECT COALESCE(recibido_en, creado_en) AS fecha
             FROM conect_wa_mensaje
             WHERE phone_number_id = :linea AND telefono = :telefono AND direccion = 'entrante'
             ORDER BY COALESCE(recibido_en, creado_en) DESC, id DESC LIMIT 1",
            ['linea' => $phoneNumberId, 'telefono' => $telefono]
        );
        return !empty($ultimo['fecha']) && strtotime((string) $ultimo['fecha']) >= (time() - 24 * 60 * 60);
    }

    private function plantillaNoSeleccionado(): string
    {
        EnvLoader::load();
        return trim((string) (getenv('CONECT_WA_TEMPLATE_POSTULACION_NO_SELECCIONADA') ?: ''));
    }

    private function plantillaInvitacionEntrevista(): string
    {
        EnvLoader::load();
        return trim((string) (getenv('CONECT_WA_TEMPLATE_ENTREVISTA_INVITACION') ?: ''));
    }

    /** La plantilla aprobada de entrevista recibe nombre, vacante y fecha en ese orden. */
    private function componentesEntrevista(array $variables): array
    {
        return [[
            'type' => 'body',
            'parameters' => [
                ['type' => 'text', 'text' => (string) ($variables['nombre'] ?? '')],
                ['type' => 'text', 'text' => (string) ($variables['vacante'] ?? '')],
                ['type' => 'text', 'text' => (string) ($variables['fecha'] ?? '')],
            ],
        ]];
    }

    private function actualizar(int $id, string $estado, ?string $detalle = null, ?string $waMessageId = null): void
    {
        $this->db->execute(
            "UPDATE reclutamiento_comunicacion
             SET estado_envio = :estado, detalle_error = :detalle, wa_message_id = COALESCE(:mensaje, wa_message_id), enviada_en = CASE WHEN :estado = 'enviado' THEN NOW() ELSE enviada_en END
             WHERE id = :id",
            ['estado' => $estado, 'detalle' => $detalle, 'mensaje' => $waMessageId, 'id' => $id]
        );
    }

    private function idMensaje(array $respuesta): ?string
    {
        $id = trim((string) ($respuesta['messages'][0]['id'] ?? ''));
        return $id !== '' ? $id : null;
    }
}
