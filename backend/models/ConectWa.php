<?php

namespace Models;

use Core\DatabaseConectWa;

/** Persistencia independiente de los mensajes y eventos de WhatsApp Cloud API. */
final class ConectWa
{
    public function __construct(private ?DatabaseConectWa $db = null) { $this->db ??= new DatabaseConectWa(); }

    public function mensajes(string $phoneNumberId, int $limit = 100): array
    {
        if (trim($phoneNumberId) === '') return [];
        return $this->db->all('SELECT m.id, m.wa_message_id, m.phone_number_id, m.direccion, m.telefono, m.contacto_nombre, m.tipo, m.cuerpo, m.estado_entrega, m.recibido_en, m.creado_en, a.id AS archivo_id, a.nombre_original AS archivo_nombre, a.estado AS archivo_estado FROM conect_wa_mensaje m LEFT JOIN conect_wa_archivo a ON a.wa_message_id = m.wa_message_id WHERE m.phone_number_id = :phone_number_id ORDER BY COALESCE(m.recibido_en, m.creado_en) DESC LIMIT ' . max(1, min(250, $limit)), ['phone_number_id' => trim($phoneNumberId)]);
    }

    public function conversaciones(string $phoneNumberId, int $limit = 100): array
    {
        if (trim($phoneNumberId) === '') return [];
        return $this->db->all(
            'SELECT m.telefono, COALESCE(NULLIF(MAX(m.contacto_nombre), ""), MAX(c.nombre), m.telefono) AS contacto_nombre,
                    MAX(COALESCE(m.recibido_en, m.creado_en)) AS ultima_fecha,
                    SUBSTRING_INDEX(GROUP_CONCAT(m.cuerpo ORDER BY COALESCE(m.recibido_en, m.creado_en) DESC SEPARATOR "\\n"), "\\n", 1) AS ultimo_mensaje
             FROM conect_wa_mensaje m
             LEFT JOIN conect_wa_contacto c ON c.telefono = m.telefono
             WHERE m.phone_number_id = :phone_number_id
             GROUP BY m.telefono
             ORDER BY MAX(COALESCE(m.recibido_en, m.creado_en)) DESC
             LIMIT ' . max(1, min(250, $limit)),
            ['phone_number_id' => trim($phoneNumberId)]
        );
    }

    public function guardarContacto(string $telefono, string $nombre = ''): void
    {
        $telefono = $this->normalizarTelefono($telefono);
        if ($telefono === '') return;
        $this->db->execute(
            'INSERT INTO conect_wa_contacto (telefono, nombre, creado_en, actualizado_en)
             VALUES (:telefono, :nombre, NOW(), NOW())
             ON DUPLICATE KEY UPDATE nombre = CASE WHEN VALUES(nombre) <> "" THEN VALUES(nombre) ELSE nombre END, actualizado_en = NOW()',
            ['telefono' => $telefono, 'nombre' => trim($nombre)]
        );
    }

    public function mensajesDeTelefono(string $phoneNumberId, string $telefono, int $limit = 250): array
    {
        $telefono = $this->normalizarTelefono($telefono);
        if (trim($phoneNumberId) === '' || $telefono === '') return [];
        return $this->db->all(
            'SELECT m.id, m.wa_message_id, m.phone_number_id, m.direccion, m.telefono, m.contacto_nombre, m.tipo, m.cuerpo, m.estado_entrega, m.recibido_en, m.creado_en, a.id AS archivo_id, a.nombre_original AS archivo_nombre, a.estado AS archivo_estado
             FROM conect_wa_mensaje m LEFT JOIN conect_wa_archivo a ON a.wa_message_id = m.wa_message_id WHERE m.phone_number_id = :phone_number_id AND m.telefono = :telefono
             ORDER BY COALESCE(m.recibido_en, m.creado_en) ASC
             LIMIT ' . max(1, min(500, $limit)),
            ['phone_number_id' => trim($phoneNumberId), 'telefono' => $telefono]
        );
    }

    public function guardarMensaje(array $message, string $direction, ?string $status = null): void
    {
        $id = trim((string) ($message['id'] ?? ''));
        $phoneNumberId = trim((string) ($message['_phone_number_id'] ?? ''));
        if ($id === '' || $phoneNumberId === '') return;
        $contact = (array) ($message['_contact'] ?? []);
        $telefono = $this->normalizarTelefono((string) ($message['from'] ?? $message['to'] ?? ''));
        // El documento se guarda en la tabla privada de archivos; el payload
        // de la bitácora no conserva sus metadatos ni identificador de descarga.
        $payloadSeguro = $message;
        unset($payloadSeguro['document']);
        $this->guardarContacto($telefono, (string) ($contact['profile']['name'] ?? ''));
        $body = (string) ($message['text']['body'] ?? $message['button']['text'] ?? $message['interactive']['button_reply']['title'] ?? '');
        if ($body === '') $body = '[' . ((string) ($message['type'] ?? 'mensaje')) . ']';
        $this->db->execute(
            'INSERT INTO conect_wa_mensaje (wa_message_id, phone_number_id, direccion, telefono, contacto_nombre, tipo, cuerpo, estado_entrega, payload_json, recibido_en)
             VALUES (:id, :phone_number_id, :direccion, :telefono, :nombre, :tipo, :cuerpo, :estado, :payload, NOW())
             ON DUPLICATE KEY UPDATE phone_number_id = VALUES(phone_number_id), estado_entrega = COALESCE(VALUES(estado_entrega), estado_entrega), payload_json = VALUES(payload_json)',
            ['id' => $id, 'phone_number_id' => $phoneNumberId, 'direccion' => $direction, 'telefono' => $telefono, 'nombre' => (string) ($contact['profile']['name'] ?? ''), 'tipo' => (string) ($message['type'] ?? 'text'), 'cuerpo' => $body, 'estado' => $status, 'payload' => json_encode($payloadSeguro, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
        );
        $documento = (array) ($message['document'] ?? []);
        $mediaId = trim((string) ($documento['id'] ?? ''));
        $mime = strtolower(trim((string) ($documento['mime_type'] ?? '')));
        if ($mediaId !== '' && $mime === 'application/pdf') {
            $this->db->execute(
                'INSERT INTO conect_wa_archivo (wa_message_id, media_id, nombre_original, mime_type, estado, creado_en) VALUES (:mensaje, :media, :nombre, :mime, "pendiente", NOW()) ON DUPLICATE KEY UPDATE media_id = VALUES(media_id), nombre_original = VALUES(nombre_original), mime_type = VALUES(mime_type)',
                ['mensaje' => $id, 'media' => $mediaId, 'nombre' => trim((string) ($documento['filename'] ?? 'documento.pdf')) ?: 'documento.pdf', 'mime' => $mime]
            );
        }
    }

    public function archivosPendientes(string $phoneNumberId, int $limit = 10): array
    {
        if (trim($phoneNumberId) === '') return [];
        return $this->db->all('SELECT a.id, a.media_id, a.nombre_original, a.mime_type, m.telefono FROM conect_wa_archivo a INNER JOIN conect_wa_mensaje m ON m.wa_message_id = a.wa_message_id WHERE a.estado = "pendiente" AND m.phone_number_id = :phone_number_id ORDER BY a.id ASC LIMIT ' . max(1, min(25, $limit)), ['phone_number_id' => trim($phoneNumberId)]);
    }

    public function marcarArchivo(int $id, string $estado, ?string $ruta = null, ?int $tamano = null, string $detalle = ''): void
    {
        $this->db->execute('UPDATE conect_wa_archivo SET estado = :estado, ruta_privada = :ruta, tamano_bytes = :tamano, detalle_error = :detalle, descargado_en = CASE WHEN :estado = "descargado" THEN NOW() ELSE descargado_en END WHERE id = :id', ['estado' => $estado, 'ruta' => $ruta, 'tamano' => $tamano, 'detalle' => $detalle, 'id' => $id]);
    }

    /** El rechazo no conserva referencia ni copia de un documento no aceptado. */
    public function eliminarArchivoPendiente(int $id): void
    {
        $this->db->execute('DELETE FROM conect_wa_archivo WHERE id = :id AND estado = "pendiente"', ['id' => $id]);
    }

    public function archivo(string $phoneNumberId, int $id): ?array
    {
        return $this->db->one('SELECT a.id, a.nombre_original, a.mime_type, a.ruta_privada, a.estado FROM conect_wa_archivo a INNER JOIN conect_wa_mensaje m ON m.wa_message_id = a.wa_message_id WHERE a.id = :id AND m.phone_number_id = :phone_number_id', ['id' => $id, 'phone_number_id' => trim($phoneNumberId)]);
    }

    public function guardarEvento(array $payload): void
    {
        $this->db->insert('INSERT INTO conect_wa_evento (payload_json, recibido_en) VALUES (:payload, NOW())', ['payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }

    /** Meta puede entregar móviles de México como 521XXXXXXXXXX; Sparta usa 52XXXXXXXXXX. */
    private function normalizarTelefono(string $telefono): string
    {
        $telefono = preg_replace('/\D+/', '', $telefono) ?? '';
        return preg_match('/^521\d{10}$/', $telefono) === 1
            ? '52' . substr($telefono, 3)
            : $telefono;
    }
}
