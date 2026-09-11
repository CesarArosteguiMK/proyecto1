<?php

namespace Models;

use Core\DatabaseConectWa;

/** Estado aislado de la futura integración de Facebook Messenger. */
final class ConectMessenger
{
    public function __construct(private ?DatabaseConectWa $db = null) { $this->db ??= new DatabaseConectWa(); }

    public function estado(): array
    {
        return [
            'canal' => 'Facebook Messenger',
            'ruta' => '/conectmessenger',
            'configurado' => (bool) (getenv('CONECT_MESSENGER_PAGE_ID') && getenv('CONECT_MESSENGER_ACCESS_TOKEN')),
            'descripcion' => 'Bandeja independiente para mensajes recibidos en una Página de Facebook.',
        ];
    }

    /** Guarda cada evento de Messenger y separa mensajes entrantes/salientes por la Página configurada. */
    public function guardarWebhook(array $payload): void
    {
        $this->db->insert('INSERT INTO conect_messenger_evento (payload_json, recibido_en) VALUES (:payload, NOW())', ['payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        $pageId = (string) (getenv('CONECT_MESSENGER_PAGE_ID') ?: '');
        foreach ((array) ($payload['entry'] ?? []) as $entry) foreach ((array) ($entry['messaging'] ?? []) as $event) {
            $message = (array) ($event['message'] ?? []);
            $mid = trim((string) ($message['mid'] ?? ''));
            if ($mid === '') continue;
            $sender = (string) (($event['sender']['id'] ?? ''));
            $recipient = (string) (($event['recipient']['id'] ?? ''));
            $contacto = $sender === $pageId ? $recipient : $sender;
            $direccion = $sender === $pageId ? 'saliente' : 'entrante';
            $cuerpo = (string) ($message['text'] ?? '[' . ((string) ($message['attachments'][0]['type'] ?? 'mensaje')) . ']');
            $this->db->execute(
                'INSERT INTO conect_messenger_mensaje (messenger_message_id, direccion, contacto_id, cuerpo, payload_json, recibido_en)
                 VALUES (:id, :direccion, :contacto, :cuerpo, :payload, NOW())
                 ON DUPLICATE KEY UPDATE payload_json = VALUES(payload_json)',
                ['id' => $mid, 'direccion' => $direccion, 'contacto' => $contacto, 'cuerpo' => $cuerpo, 'payload' => json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
            );
        }
    }

    public function conversaciones(): array
    {
        return $this->db->all('SELECT contacto_id, MAX(nombre_contacto) AS nombre_contacto, MAX(COALESCE(recibido_en, creado_en)) AS ultima_fecha, SUBSTRING_INDEX(GROUP_CONCAT(cuerpo ORDER BY COALESCE(recibido_en, creado_en) DESC SEPARATOR "\n"), "\n", 1) AS ultimo_mensaje FROM conect_messenger_mensaje GROUP BY contacto_id ORDER BY MAX(COALESCE(recibido_en, creado_en)) DESC');
    }

    public function contactosSinNombre(): array
    {
        return $this->db->all('SELECT contacto_id FROM conect_messenger_mensaje GROUP BY contacto_id HAVING MAX(nombre_contacto) IS NULL OR MAX(nombre_contacto) = "" LIMIT 25');
    }

    public function guardarPerfil(string $contactoId, string $nombre): void
    {
        if ($contactoId === '' || $nombre === '') return;
        $this->db->execute('UPDATE conect_messenger_mensaje SET nombre_contacto = :nombre WHERE contacto_id = :contacto AND (nombre_contacto IS NULL OR nombre_contacto = "")', ['nombre' => $nombre, 'contacto' => $contactoId]);
    }

    public function mensajesDeContacto(string $contactoId): array
    {
        return $this->db->all('SELECT messenger_message_id, direccion, contacto_id, cuerpo, recibido_en, creado_en FROM conect_messenger_mensaje WHERE contacto_id = :contacto ORDER BY COALESCE(recibido_en, creado_en) ASC', ['contacto' => $contactoId]);
    }

    public function guardarSaliente(string $messageId, string $contactoId, string $cuerpo): void
    {
        $this->db->execute('INSERT INTO conect_messenger_mensaje (messenger_message_id, direccion, contacto_id, cuerpo, recibido_en) VALUES (:id, "saliente", :contacto, :cuerpo, NOW()) ON DUPLICATE KEY UPDATE cuerpo = VALUES(cuerpo)', ['id' => $messageId, 'contacto' => $contactoId, 'cuerpo' => $cuerpo]);
    }
}
