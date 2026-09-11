<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/core/EnvLoader.php';
require_once __DIR__ . '/../backend/core/DatabaseReclutamiento.php';
require_once __DIR__ . '/../backend/services/ReclutamientoEntrevistaRespuesta.php';

use Core\DatabaseReclutamiento;
use Services\ReclutamientoEntrevistaRespuesta;

$db = new DatabaseReclutamiento();
if ((getenv('RECLUTAMIENTO_DB_NAME') ?: 'sparta_ddl_prueba') !== 'sparta_ddl_prueba') throw new RuntimeException('La prueba sólo puede ejecutarse en sparta_ddl_prueba.');
$postulacion = 23;
$origen = $db->one('SELECT m.phone_number_id, m.telefono FROM reclutamiento_prospecto_vacante pv INNER JOIN conect_wa_archivo a ON a.id = pv.conect_wa_archivo_id INNER JOIN conect_wa_mensaje m ON m.wa_message_id = a.wa_message_id WHERE pv.id = :id', ['id' => $postulacion]);
if (!$origen) throw new RuntimeException('No existe origen WhatsApp local para la prueba.');
$entrevista = 0;
try {
    $entrevista = $db->insert("INSERT INTO reclutamiento_entrevista (prospecto_vacante_id,responsable_persona_id,fecha_programada,modalidad,ubicacion_o_liga,duracion_minutos,observaciones) VALUES (:p,1,NOW(),'virtual','prueba local',30,'PRUEBA_LOCAL_RESPUESTA')", ['p' => $postulacion]);
    $db->insert("INSERT INTO reclutamiento_comunicacion (prospecto_vacante_id,entrevista_id,tipo,estado_envio,wa_message_id,referencia_origen) VALUES (:p,:e,'entrevista_invitacion','enviado',:mensaje,:referencia)", ['p'=>$postulacion,'e'=>$entrevista,'mensaje'=>'local-invitacion-'.$entrevista,'referencia'=>'prueba-respuesta-'.$entrevista]);
    if (!(new ReclutamientoEntrevistaRespuesta($db))->procesar((string)$origen['phone_number_id'], (string)$origen['telefono'], '1', 'local-respuesta-'.$entrevista)) throw new RuntimeException('La respuesta 1 no se reconoció.');
    $estado = $db->one('SELECT e.estado, pv.etapa FROM reclutamiento_entrevista e INNER JOIN reclutamiento_prospecto_vacante pv ON pv.id=e.prospecto_vacante_id WHERE e.id=:id', ['id'=>$entrevista]);
    if (($estado['estado'] ?? '') !== 'aceptada' || ($estado['etapa'] ?? '') !== 'entrevista_programada') throw new RuntimeException('La respuesta no actualizó entrevista y Prospectos.');
    echo "OK respuesta 1: entrevista aceptada y Prospectos actualizado.\n";
} finally {
    if ($entrevista > 0) {
        $db->execute('DELETE FROM reclutamiento_comunicacion WHERE entrevista_id=:id', ['id'=>$entrevista]);
        $db->execute('DELETE FROM reclutamiento_entrevista WHERE id=:id', ['id'=>$entrevista]);
        $db->execute("UPDATE reclutamiento_prospecto_vacante SET etapa='entrevista' WHERE id=:id", ['id'=>$postulacion]);
    }
}
