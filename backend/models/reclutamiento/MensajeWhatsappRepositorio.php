<?php

namespace Models\ReclutamientoData;

use Core\DatabaseReclutamiento;
use Services\ConectWaCloudApi;

/** Bandeja de Reclutamiento sobre conversaciones reales iniciadas con un CV. */
final class MensajeWhatsappRepositorio
{
    public function __construct(private DatabaseReclutamiento $db) {}

    /** Una conversación se presenta por postulación para conservar su vacante. */
    public function conversaciones(): array
    {
        $rows = $this->db->all(
            "SELECT pv.id, pv.prospecto_id, pv.vacante_id, pv.etapa,
                    CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS nombre,
                    v.titulo AS vacante, m.phone_number_id, m.telefono,
                    COALESCE(ultimo.cuerpo, '') AS preview,
                    COALESCE(DATE_FORMAT(COALESCE(ultimo.recibido_en, ultimo.creado_en), '%Y-%m-%d %H:%i'), '') AS fecha
             FROM reclutamiento_prospecto_vacante pv
             INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
             INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
             INNER JOIN conect_wa_archivo a ON a.id = pv.conect_wa_archivo_id
             INNER JOIN conect_wa_mensaje m ON m.wa_message_id = a.wa_message_id
             LEFT JOIN conect_wa_mensaje ultimo ON ultimo.id = (
                 SELECT um.id FROM conect_wa_mensaje um
                 WHERE um.phone_number_id = m.phone_number_id AND um.telefono = m.telefono
                 ORDER BY COALESCE(um.recibido_en, um.creado_en) DESC, um.id DESC LIMIT 1
             )
             ORDER BY COALESCE(ultimo.recibido_en, ultimo.creado_en, pv.updated_at) DESC, pv.id DESC"
        );
        $api = new ConectWaCloudApi();
        return array_values(array_filter(array_map(static function (array $row) use ($api): ?array {
            $linea = $api->lineaPorPhoneNumberId((string) $row['phone_number_id']);
            if ($linea === null || trim((string) $row['telefono']) === '') return null;
            return [
                'id' => (int) $row['id'], 'candidateId' => (int) $row['id'],
                'name' => trim((string) $row['nombre']) ?: 'Prospecto', 'vacancy' => (string) $row['vacante'],
                'stage' => (string) $row['etapa'], 'channel' => 'whatsapp', 'linea' => $linea['id'],
                'preview' => (string) $row['preview'], 'time' => (string) $row['fecha'], 'unread' => false,
            ];
        }, $rows)));
    }

    /** Resuelve el origen seguro de una postulación antes de leer o enviar mensajes. */
    public function destino(int $postulacionId): ?array
    {
        $row = $this->db->one(
            "SELECT pv.id, pv.prospecto_id, CONCAT_WS(' ', p.nombre, p.apellido_paterno, p.apellido_materno) AS nombre,
                    v.titulo AS vacante, m.phone_number_id, m.telefono
             FROM reclutamiento_prospecto_vacante pv
             INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
             INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
             INNER JOIN conect_wa_archivo a ON a.id = pv.conect_wa_archivo_id
             INNER JOIN conect_wa_mensaje m ON m.wa_message_id = a.wa_message_id
             WHERE pv.id = :id LIMIT 1", ['id' => $postulacionId]
        );
        if (!$row || trim((string) $row['telefono']) === '') return null;
        $linea = (new ConectWaCloudApi())->lineaPorPhoneNumberId((string) $row['phone_number_id']);
        if ($linea === null) return null;
        $row['linea'] = $linea['id'];
        return $row;
    }

    public function mensajes(int $postulacionId): array
    {
        $destino = $this->destino($postulacionId);
        if ($destino === null) throw new \RuntimeException('No hay una conversación de WhatsApp vinculada a esta postulación.');
        $mensajes = $this->db->all(
            "SELECT direccion, cuerpo, estado_entrega, COALESCE(DATE_FORMAT(COALESCE(recibido_en, creado_en), '%Y-%m-%d %H:%i'), '') AS fecha,
                    tipo, (SELECT a.id FROM conect_wa_archivo a WHERE a.wa_message_id = m.wa_message_id LIMIT 1) AS archivo_id,
                    (SELECT a.nombre_original FROM conect_wa_archivo a WHERE a.wa_message_id = m.wa_message_id LIMIT 1) AS archivo_nombre
             FROM conect_wa_mensaje m
             WHERE phone_number_id = :phone AND telefono = :telefono
             ORDER BY COALESCE(recibido_en, creado_en) ASC, id ASC LIMIT 500",
            ['phone' => $destino['phone_number_id'], 'telefono' => $destino['telefono']]
        );
        return ['destino' => $destino, 'mensajes' => $mensajes];
    }
}
