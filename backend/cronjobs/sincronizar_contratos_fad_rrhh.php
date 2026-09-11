<?php

use Core\Database;
use Controllers\CapHum as CapHumController;
use Models\Candidatos;
use Models\FadRrhh;
use Models\FadRrhhPersona;
use Services\FadRrhhService;

if (PHP_SAPI !== 'cli') exit(1);

define('RAIZ', dirname(__DIR__));
require_once RAIZ . '/config/config.php';
spl_autoload_register(static function (string $class): void {
    $parts = explode('\\', $class);
    if ($parts) $parts[0] = strtolower($parts[0]);
    $path = RAIZ . '/' . implode('/', $parts) . '.php';
    if (is_readable($path)) require_once $path;
});

$enabled = in_array(strtolower(trim((string) getenv('FAD_RRHH_ENABLED'))), ['1', 'true', 'yes', 'on'], true);
if (!$enabled) {
    fwrite(STDOUT, "FAD RRHH deshabilitado; no se sincronizo nada.\n");
    exit(0);
}

$db = new Database();
$lock = $db->queryOne("SELECT GET_LOCK('fad_rrhh_signed_documents_sync', 1) AS adquirido");
if ((int) ($lock['adquirido'] ?? 0) !== 1) exit(0);

$summary = [
    'candidatos' => 0,
    'colaboradores' => 0,
    'firmados' => 0,
    'invitaciones_enviadas' => 0,
    'invitaciones_pendientes' => 0,
    'errores' => [],
];
try {
    $service = new FadRrhhService();
    $controller = new CapHumController();
    $registrarEntrega = static function (array $entrega, string $tipo, int $id) use (&$summary): void {
        if (empty($entrega['aplica'])) return;
        if (!empty($entrega['enviada'])) {
            $summary['invitaciones_enviadas']++;
            return;
        }
        if (!empty($entrega['pendiente'])) {
            $summary['invitaciones_pendientes']++;
            return;
        }
        $summary['errores'][] = [
            'tipo' => $tipo,
            'id' => $id,
            'mensaje' => mb_substr(
                (string) ($entrega['mensaje'] ?? 'No se pudo enviar la invitación del colaborador. Usa Reenviar liga; no crees otra solicitud.'),
                0,
                300
            ),
        ];
    };
    foreach (FadRrhh::pendientesSincronizacion(100) as $row) {
        $id = (int) ($row['id_candidato'] ?? 0);
        if ($id <= 0) continue;
        try {
            $state = $service->sincronizar($id, null);
            $summary['candidatos']++;
            $registrarEntrega(
                $controller->entregarInvitacionFadCapitalHumano($state, true),
                'invitacion_candidato',
                $id
            );
            if (($state['solicitud']['estatus'] ?? '') === FadRrhh::STATUS_SIGNED) {
                $summary['firmados']++;
                if (!empty($state['notificacion_rrhh_pendiente'])) {
                    $expectedCycle = max(1, (int) ($state['solicitud']['ciclo'] ?? 1));
                    $expectedRequisitionId = trim((string) ($state['solicitud']['requisition_id'] ?? ''));
                    if ($expectedRequisitionId === ''
                        || !FadRrhh::coincideCicloActual($id, $expectedCycle, $expectedRequisitionId)) {
                        continue;
                    }
                    $candidate = Candidatos::getById($id);
                    $data = is_array($candidate['datos'] ?? null) ? $candidate['datos'] : [];
                    $nombre = trim(implode(' ', array_filter([
                        $data['nombres'] ?? '', $data['segundo_nombre'] ?? '',
                        $data['apellidop'] ?? '', $data['apellidom'] ?? '',
                    ])));
                    $notification = $controller->notificarFinalizacionFadCapitalHumano([
                        'tipo' => 'CANDIDATE',
                        'nombre' => $nombre,
                        'referencia' => (string) ($state['solicitud']['referencia'] ?? ''),
                    ], true);
                    FadRrhh::registrarNotificacionRrhh(
                        $id,
                        !empty($notification['success']),
                        (string) ($notification['mensaje'] ?? ''),
                        $expectedCycle,
                        $expectedRequisitionId
                    );
                }
            }
        } catch (Throwable $e) {
            $summary['errores'][] = ['tipo' => 'candidato', 'id' => $id, 'mensaje' => mb_substr($e->getMessage(), 0, 300)];
        }
    }
    foreach (FadRrhhPersona::pendientesSincronizacion(100) as $row) {
        $id = (int) ($row['id_persona'] ?? 0);
        $template = (string) ($row['template_code'] ?? '');
        if ($id <= 0 || $template === '') continue;
        try {
            $state = $service->sincronizarPersona($id, $template, null, ['usuario_nombre' => 'Tarea automatica FAD RRHH']);
            $summary['colaboradores']++;
            $registrarEntrega(
                $controller->entregarInvitacionFadCapitalHumano($state, true),
                'invitacion_colaborador',
                $id
            );
            if (($state['solicitud']['estatus'] ?? '') === FadRrhhPersona::STATUS_SIGNED) {
                $summary['firmados']++;
                if (!empty($state['notificacion_rrhh_pendiente'])) {
                    $expectedCycle = max(1, (int) ($state['solicitud']['ciclo'] ?? 1));
                    $expectedRequisitionId = trim((string) ($state['solicitud']['requisition_id'] ?? ''));
                    if ($expectedRequisitionId === ''
                        || !FadRrhhPersona::coincideCicloActual(
                            $id,
                            $template,
                            $expectedCycle,
                            $expectedRequisitionId
                        )) {
                        continue;
                    }
                    $person = $db->queryOne(
                        "SELECT TRIM(CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom)) AS nombre
                         FROM estado_cuenta.persona WHERE id = :id LIMIT 1",
                        ['id' => $id]
                    );
                    $notification = $controller->notificarFinalizacionFadCapitalHumano([
                        'tipo' => 'EMPLOYEE',
                        'nombre' => (string) ($person['nombre'] ?? ''),
                        'referencia' => (string) ($state['solicitud']['referencia'] ?? ''),
                    ], true);
                    FadRrhhPersona::registrarNotificacionRrhh(
                        $id,
                        $template,
                        !empty($notification['success']),
                        (string) ($notification['mensaje'] ?? ''),
                        $expectedCycle,
                        $expectedRequisitionId
                    );
                }
            }
        } catch (Throwable $e) {
            $summary['errores'][] = ['tipo' => 'colaborador', 'id' => $id, 'mensaje' => mb_substr($e->getMessage(), 0, 300)];
        }
    }
    fwrite(STDOUT, json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
} finally {
    try { $db->queryOne("SELECT RELEASE_LOCK('fad_rrhh_signed_documents_sync')"); } catch (Throwable $ignored) {}
}

exit(empty($summary['errores']) ? 0 : 2);
