<?php

declare(strict_types=1);

use Core\Database;
use Core\EnvLoader;
use Services\FadRrhhService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../backend/core/EnvLoader.php';
require_once __DIR__ . '/../backend/core/Database.php';
require_once __DIR__ . '/../backend/models/FadRrhh.php';
require_once __DIR__ . '/../backend/models/FadRrhhPersona.php';
require_once __DIR__ . '/../backend/services/FadRrhhPortalClient.php';
require_once __DIR__ . '/../backend/services/FadRrhhTemplateCatalog.php';
require_once __DIR__ . '/../backend/services/FadRrhhService.php';

EnvLoader::load();

$result = [
    'configuracion' => null,
    'base_de_datos' => [
        'conexion' => 'NO_VERIFICADA',
        'tabla_seguimiento_existe' => false,
        'tabla_historial_existe' => false,
        'tabla_persona_existe' => false,
        'tabla_persona_historial_existe' => false,
        'estructura_completa' => false,
    ],
];
$liveCheck = in_array('--live', $argv ?? [], true);

try {
    $config = (new FadRrhhService())->configuracion();
    $result['configuracion'] = [
        'enabled' => $config['enabled'],
        'api_ready' => $config['api_ready'],
        'flow_ready' => $config['flow_ready'],
        'flow_missing' => $config['flow_missing'],
        'enforce_signed' => $config['enforce_signed'],
    ];
} catch (Throwable $e) {
    $result['configuracion'] = ['error' => 'No fue posible validar la configuracion.'];
}

if ($liveCheck) {
    try {
        $probe = (new FadRrhhService())->probarConexion();
        $result['conexion_fad'] = [
            'conexion' => $probe['conexion'] ?? 'ERROR',
            'representantes_legales' => $probe['representantes_legales'] ?? [],
            'escritura_realizada' => false,
        ];
    } catch (Throwable $e) {
        $result['conexion_fad'] = [
            'conexion' => 'ERROR',
            'representantes_legales' => [],
            'escritura_realizada' => false,
        ];
    }
}

try {
    \Models\FadRrhh::asegurarEsquema();
    \Models\FadRrhhPersona::asegurarEsquema();
    $db = new Database();
    $tables = $db->queryAll(
        "SELECT table_name
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN (
               'candidato_fad_rrhh_solicitud',
               'candidato_fad_rrhh_solicitud_historial',
               'persona_fad_rrhh_solicitud',
               'persona_fad_rrhh_solicitud_historial'
           )"
    ) ?: [];
    // INFORMATION_SCHEMA puede devolver las etiquetas en mayusculas segun el
    // driver/servidor (TABLE_NAME). Normalizamos las claves para no reportar
    // falsamente que una tabla no existe.
    $tableNames = array_map(
        static function (array $row): string {
            $row = array_change_key_case($row, CASE_LOWER);
            return strtolower((string) ($row['table_name'] ?? ''));
        },
        $tables
    );
    $exists = in_array('candidato_fad_rrhh_solicitud', $tableNames, true);
    $historyExists = in_array('candidato_fad_rrhh_solicitud_historial', $tableNames, true);
    $personaExists = in_array('persona_fad_rrhh_solicitud', $tableNames, true);
    $personaHistoryExists = in_array('persona_fad_rrhh_solicitud_historial', $tableNames, true);
    $structureComplete = false;
    if ($exists && $historyExists && $personaExists && $personaHistoryExists) {
        $columns = $db->queryOne(
            "SELECT COUNT(DISTINCT column_name) AS total
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'candidato_fad_rrhh_solicitud'
               AND column_name IN (
                   'id', 'id_candidato', 'referencia', 'ciclo', 'template_code', 'company_code',
                   'document_id', 'signer_id', 'worker_signer_id', 'legal_signer_id',
                   'requisition_id', 'signing_url', 'legal_signing_url', 'estatus', 'pdf_firmado_ruta',
                   'pdf_firmado_sha256', 'fad_archivo_ruta', 'ultimo_error',
                   'notificacion_firma_colaborador_en', 'notificacion_firma_colaborador_error',
                   'notificacion_firma_legal_en', 'notificacion_firma_legal_error',
                   'correo_firma_colaborador', 'orden_firma',
                   'intento_creacion_id', 'creacion_iniciada_en', 'creacion_por',
                   'creacion_ambigua', 'creacion_error',
                   'intentos_sync', 'creado_por', 'actualizado_por', 'enviado_en',
                   'firmado_en', 'ultima_sync_en', 'creado_en', 'actualizado_en'
               )"
        );
        $uniqueIndexes = $db->queryOne(
            "SELECT COUNT(DISTINCT index_name) AS total
             FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name = 'candidato_fad_rrhh_solicitud'
               AND non_unique = 0
               AND index_name IN (
                   'uq_fad_rrhh_candidato', 'uq_fad_rrhh_referencia', 'uq_fad_rrhh_requisition'
               )"
        );
        $personaColumns = $db->queryOne(
            "SELECT COUNT(DISTINCT column_name) AS total
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'persona_fad_rrhh_solicitud'
               AND column_name IN (
                   'id', 'id_persona', 'template_code', 'ciclo', 'referencia',
                   'requisition_id', 'estatus', 'pdf_firmado_ruta', 'pdf_firmado_sha256',
                   'fad_archivo_ruta', 'llave_vector_ruta', 'correo_firma_colaborador',
                   'orden_firma', 'intento_creacion_id', 'creacion_iniciada_en',
                   'creacion_por', 'creacion_ambigua', 'creacion_error'
               )"
        );
        $columns = array_change_key_case((array) $columns, CASE_LOWER);
        $uniqueIndexes = array_change_key_case((array) $uniqueIndexes, CASE_LOWER);
        $personaColumns = array_change_key_case((array) $personaColumns, CASE_LOWER);
        $structureComplete = (int) ($columns['total'] ?? 0) === 37
            && (int) ($uniqueIndexes['total'] ?? 0) === 3
            && (int) ($personaColumns['total'] ?? 0) === 18;
    }
    $result['base_de_datos'] = [
        'conexion' => 'OK',
        'tabla_seguimiento_existe' => $exists,
        'tabla_historial_existe' => $historyExists,
        'tabla_persona_existe' => $personaExists,
        'tabla_persona_historial_existe' => $personaHistoryExists,
        'estructura_completa' => $structureComplete,
    ];
} catch (Throwable $e) {
    $result['base_de_datos'] = [
        'conexion' => 'ERROR',
        'tabla_seguimiento_existe' => false,
        'tabla_historial_existe' => false,
        'tabla_persona_existe' => false,
        'tabla_persona_historial_existe' => false,
        'estructura_completa' => false,
    ];
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
