<?php
namespace Models\ReclutamientoData;
use Services\ConectMessengerCloudApi;
use Services\ConectWaCloudApi;
class ConversacionRepositorio { public function __construct(private \Core\DatabaseReclutamiento $db) {} 
    /** Datos mínimos para preparar, sin enviar, una respuesta de vacante por WhatsApp. */
    public function destinatarioWhatsApp(int $conversacionId): array
    {
        $destinatario = $this->db->one("SELECT c.id, COALESCE(p.nombre, c.nombre_contacto, '') AS nombre
             FROM reclutamiento_conversacion c
             LEFT JOIN reclutamiento_prospecto p ON p.id = c.prospecto_id
             WHERE c.id = :id AND c.canal = 'whatsapp' LIMIT 1", ['id' => $conversacionId]);
        if (!$destinatario) throw new \DomainException('Selecciona una conversación de WhatsApp para preparar este mensaje.');
        return $destinatario;
    }
    public function enviarMensaje(int $conversacionId, string $texto, int $personaId): int
    {
        $conversacion = $this->db->one(
            "SELECT c.id, c.canal, c.externo_id, p.telefono
             FROM reclutamiento_conversacion c
             LEFT JOIN reclutamiento_prospecto p ON p.id = c.prospecto_id
             WHERE c.id = :id LIMIT 1",
            ['id' => $conversacionId]
        );
        if (!$conversacion) throw new \RuntimeException('La conversación ya no está disponible.');

        $externoIdMensaje = null;
        $canal = strtolower((string) $conversacion['canal']);
        if ($canal === 'whatsapp') {
            $telefono = $this->normalizarTelefonoWhatsApp((string) ($conversacion['telefono'] ?? ''));
            if ($telefono === '') throw new \RuntimeException('El prospecto no tiene un teléfono para responder por WhatsApp.');
            $respuesta = (new ConectWaCloudApi())->enviarTexto($telefono, $texto);
            $externoIdMensaje = (string) (($respuesta['messages'][0]['id'] ?? '') ?: '');
        } elseif ($canal === 'facebook') {
            $contacto = trim((string) ($conversacion['externo_id'] ?? ''));
            if ($contacto === '') throw new \RuntimeException('Falta el identificador de Messenger para esta conversación.');
            $respuesta = (new ConectMessengerCloudApi())->enviarTexto($contacto, $texto);
            $externoIdMensaje = (string) (($respuesta['message_id'] ?? '') ?: '');
        } else {
            throw new \RuntimeException('El envío desde Reclutamiento aún no está habilitado para este canal.');
        }

        $id = $this->db->insert(
            "INSERT INTO reclutamiento_mensaje (conversacion_id, direccion, texto, enviado_por_persona_id, enviado_en, estado_entrega, externo_id)
             VALUES (:conversacion, 'salida', :texto, :persona, NOW(), 'enviado', :externo)",
            ['conversacion' => $conversacionId, 'texto' => $texto, 'persona' => $personaId, 'externo' => $externoIdMensaje ?: null]
        );
        $this->db->execute('UPDATE reclutamiento_conversacion SET ultimo_mensaje_en = NOW() WHERE id = :id', ['id' => $conversacionId]);
        return $id;
    }

    /** Sincroniza sólo los hilos de canal que ya están vinculados a un prospecto. */
    public function sincronizarMensajesVinculados(): int
    {
        $conversaciones = $this->db->all(
            "SELECT c.id, c.canal, c.externo_id, p.telefono
             FROM reclutamiento_conversacion c
             INNER JOIN reclutamiento_prospecto p ON p.id = c.prospecto_id
             WHERE c.canal IN ('whatsapp', 'facebook')"
        );
        $registrados = 0;
        $wa = null;
        $messenger = null;
        foreach ($conversaciones as $conversacion) {
            $canal = (string) $conversacion['canal'];
            if ($canal === 'whatsapp') {
                $wa ??= new \Models\ConectWa();
                $telefono = $this->normalizarTelefonoWhatsApp((string) ($conversacion['telefono'] ?? ''));
                if ($telefono === '') continue;
                foreach ($wa->mensajesDeTelefono($telefono) as $mensaje) {
                    $registrados += $this->importarMensajeCanal((int) $conversacion['id'], 'whatsapp', $mensaje, (string) ($mensaje['wa_message_id'] ?? ''));
                }
            }
            if ($canal === 'facebook' && trim((string) $conversacion['externo_id']) !== '') {
                $messenger ??= new \Models\ConectMessenger();
                foreach ($messenger->mensajesDeContacto((string) $conversacion['externo_id']) as $mensaje) {
                    $registrados += $this->importarMensajeCanal((int) $conversacion['id'], 'facebook', $mensaje, (string) ($mensaje['messenger_message_id'] ?? ''));
                }
            }
        }
        return $registrados;
    }

    /** Marca como leídos los mensajes entrantes de una conversación abierta por el usuario. */
    public function marcarMensajesLeidos(int $conversacionId): void
    {
        $this->db->execute(
            "UPDATE reclutamiento_mensaje SET estado_entrega = 'leido'
             WHERE conversacion_id = :conversacion AND direccion = 'entrada' AND COALESCE(estado_entrega, 'recibido') <> 'leido'",
            ['conversacion' => $conversacionId]
        );
    }

    /** Inserta un mensaje de un conector sin duplicar el identificador externo. */
    private function importarMensajeCanal(int $conversacionId, string $canal, array $mensaje, string $externoId): int
    {
        if ($externoId === '') return 0;
        if ($this->db->one('SELECT id FROM reclutamiento_mensaje WHERE conversacion_id = :conversacion AND externo_id = :externo LIMIT 1', ['conversacion' => $conversacionId, 'externo' => $externoId])) return 0;
        $salida = in_array((string) ($mensaje['direccion'] ?? ''), ['saliente', 'salida'], true);
        $texto = (string) ($mensaje['cuerpo'] ?? '');
        $fecha = (string) ($mensaje['recibido_en'] ?? $mensaje['creado_en'] ?? '');
        $this->db->insert(
            "INSERT INTO reclutamiento_mensaje (conversacion_id, direccion, texto, externo_id, recibido_en, enviado_en, estado_entrega, datos_originales_json)
             VALUES (:conversacion, :direccion, :texto, :externo, :recibido, :enviado, :estado, :datos)",
            [
                'conversacion' => $conversacionId,
                'direccion' => $salida ? 'salida' : 'entrada',
                'texto' => $texto,
                'externo' => $externoId,
                'recibido' => $salida ? null : ($fecha !== '' ? $fecha : null),
                'enviado' => $salida ? ($fecha !== '' ? $fecha : null) : null,
                'estado' => $salida ? ((string) ($mensaje['estado_entrega'] ?? '') ?: 'enviado') : 'recibido',
                'datos' => json_encode(['origen' => $canal, 'sincronizado' => true], JSON_UNESCAPED_UNICODE),
            ]
        );
        $this->db->execute('UPDATE reclutamiento_conversacion SET ultimo_mensaje_en = COALESCE(:fecha, NOW()) WHERE id = :id', ['fecha' => $fecha !== '' ? $fecha : null, 'id' => $conversacionId]);
        return 1;
    }

    /** Normaliza teléfonos mexicanos al formato internacional usado por ConectWa. */
    private function normalizarTelefonoWhatsApp(string $telefono): string
    {
        $telefono = preg_replace('/\D+/', '', $telefono) ?: '';
        if (preg_match('/^521\d{10}$/', $telefono) === 1) return '52' . substr($telefono, 3);
        if (preg_match('/^\d{10}$/', $telefono) === 1) return '52' . $telefono;
        return $telefono;
    }

    /** Devuelve el CV y la última evaluación ya guardada para evitar llamadas repetidas a IA. */
}
