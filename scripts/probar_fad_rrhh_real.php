<?php

declare(strict_types=1);

use Services\FadRrhhContractGenerator;
use Services\FadRrhhContractDataService;
use Services\FadRrhhPortalClient;
use Services\FadRrhhService;
use Services\FadRrhhTemplateCatalog;

require_once dirname(__DIR__) . '/vendor/autoload.php';

const CONFIRMACION_PRUEBA_FAD = 'CREAR_SOLICITUD_REAL';

function abortarPrueba(string $mensaje, int $codigo = 1): never
{
    fwrite(STDERR, $mensaje . PHP_EOL);
    exit($codigo);
}

function cargarEntornoSeguro(string $archivo): void
{
    if (!is_file($archivo) || !is_readable($archivo)) {
        abortarPrueba('No se encontró el archivo seguro de configuración FAD.');
    }
    foreach (file($archivo, FILE_IGNORE_NEW_LINES) ?: [] as $linea) {
        $linea = trim($linea);
        if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) continue;
        [$nombre, $valor] = explode('=', $linea, 2);
        $nombre = trim($nombre);
        if (preg_match('/^[A-Z][A-Z0-9_]+$/', $nombre)) putenv($nombre . '=' . $valor);
    }
}

function privado(object $objeto, string $metodo, array $argumentos = []): mixed
{
    $reflexion = new ReflectionMethod($objeto, $metodo);
    $reflexion->setAccessible(true);
    return $reflexion->invokeArgs($objeto, $argumentos);
}

function datosContratoPrueba(string $correo, string $telefono): array
{
    return [
        'full_name' => 'PRUEBA INTEGRACION FAD RRHH',
        'nationality' => 'MEXICANA',
        'birth_date' => '1995-01-15',
        'sex' => 'MASCULINO',
        'age' => 31,
        'marital_status' => 'SOLTERO',
        'rfc' => 'PIFR950115T00',
        'curp' => 'PIFR950115HDFRRL00',
        'nss' => '00000000000',
        'address' => 'DOMICILIO FICTICIO PARA PRUEBA DE INTEGRACION FAD, CIUDAD DE MEXICO',
        'email' => $correo,
        'phone' => $telefono,
        'emergency_contacts' => 'CONTACTO DE PRUEBA 5500000000',
        'clabe' => '000000000000000000',
        'account_number' => '0000000000',
        'bank' => 'BANCO DE PRUEBA',
        'position' => FadRrhhContractDataService::positionWithArea('SUBDIRECTOR', 'RECURSOS HUMANOS'),
        'salary' => '10000.00',
        'start_date' => date('Y-m-d'),
        'activities' => [
            'Validar la generación del contrato de prueba',
            'Validar el alta del firmante de prueba',
            'Validar la creación de la solicitud FAD',
            'Validar la recuperación de las ligas de firma',
            'Validar las notificaciones de correo y SMS',
        ],
        'beneficiaries' => [
            ['name' => 'BENEFICIARIO FICTICIO', 'relationship' => 'FAMILIAR', 'percentage' => 100],
        ],
    ];
}

$correo = trim((string) ($argv[1] ?? ''));
$telefono = preg_replace('/\D+/', '', (string) ($argv[2] ?? '')) ?? '';
$confirmacion = trim((string) ($argv[3] ?? ''));
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($telefono) !== 10) {
    abortarPrueba('Indica un correo controlado y un teléfono de 10 dígitos.');
}
if ($confirmacion !== CONFIRMACION_PRUEBA_FAD) {
    abortarPrueba('Prueba bloqueada. Escribe la confirmación exacta ' . CONFIRMACION_PRUEBA_FAD . '.');
}

cargarEntornoSeguro(getenv('SPARTA_SECURE_ENV') ?: 'C:\xampp\secure\sparta_ledger.env');
$requeridas = [
    'FAD_RRHH_USERNAME', 'FAD_RRHH_PASSWORD', 'FAD_RRHH_COUNTRY_ID',
    'FAD_RRHH_REQUISITION_TYPE_ID', 'FAD_RRHH_SIGN_TIME_ID',
];
foreach ($requeridas as $requerida) {
    if (trim((string) getenv($requerida)) === '') abortarPrueba('Falta configurar ' . $requerida . '.');
}

$templateCode = FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO;
$datos = datosContratoPrueba($correo, $telefono);
$generator = new FadRrhhContractGenerator();
$generated = [];

try {
    $generated = $generator->generate($templateCode, $datos);
    $client = new FadRrhhPortalClient(
        null,
        getenv('FAD_RRHH_API_BASE') ?: 'https://api.firmaautografa.com',
        getenv('FAD_RRHH_PORTAL_BASE') ?: 'https://clientes.firmaautografa.com'
    );
    $auth = $client->authenticate((string) getenv('FAD_RRHH_USERNAME'), (string) getenv('FAD_RRHH_PASSWORD'));
    $token = (string) ($auth['access_token'] ?? '');
    if ($token === '') throw new RuntimeException('FAD no devolvió un token de acceso.');
    $user = $client->getCurrentUser($token);
    $userId = (string) ($user['userId'] ?? '');
    if ($userId === '') throw new RuntimeException('FAD no devolvió userId.');

    $service = new FadRrhhService($client);
    $template = (new FadRrhhTemplateCatalog())->get($templateCode);
    $signers = $client->getSigners($token, $userId);
    $legal = privado($service, 'findLegalSigner', [$signers, (string) $template['legal_signer_name']]);
    $legalId = (string) privado($service, 'signerIdentifier', [$legal]);
    if ($legalId === '') throw new RuntimeException('La representante legal no tiene identificador FAD.');

    $workerId = (string) privado($service, 'resolveOrCreateWorkerSignerId', [
        $token,
        $userId,
        $signers,
        [
            'name' => 'PRUEBA',
            'lastName' => 'INTEGRACION FAD',
            'secondLastName' => 'RRHH',
            'email' => $correo,
            'companyEmail' => $correo,
            'phone' => $telefono,
            'securityCode' => substr($telefono, -4),
            'countryId' => (string) getenv('FAD_RRHH_COUNTRY_ID'),
            'countryCode' => getenv('FAD_RRHH_COUNTRY_CODE') ?: '+52',
        ],
        (string) $datos['full_name'],
        $correo,
        $telefono,
    ]);

    $upload = $client->uploadDocument(
        $token,
        $userId,
        (string) $generated['pdf_path'],
        'PRUEBA_INTEGRACION_FAD_RRHH_' . date('Ymd_His') . '.pdf'
    );
    $documentId = (string) privado($service, 'findValue', [$upload, ['documentId', 'idDocument', 'id']]);
    if ($documentId === '') throw new RuntimeException('FAD recibió el PDF de prueba pero no devolvió document_id.');

    $workerSignatures = array_map(
        static fn(array $box): array => privado($service, 'formatBox', [$box, true]),
        $template['worker_signatures']
    );
    $legalSignatures = array_map(
        static fn(array $box): array => privado($service, 'formatBox', [$box, true]),
        $template['legal_signatures']
    );
    // La validacion de INE pertenece exclusivamente al candidato. Juridico
    // firma sin captura de identificacion, incluso en esta prueba manual.
    $identityVerification = privado($service, 'identityVerification', [true]);
    $countryCode = getenv('FAD_RRHH_COUNTRY_CODE') ?: '+52';
    $reference = 'SPARTA-RRHH-PRUEBA-' . date('Ymd-His');
    $requisition = $client->createRequisition($token, $userId, [
        'name' => '[PRUEBA] Integración RRHH - ' . date('Y-m-d H:i:s'),
        'requisitionTypeId' => (string) getenv('FAD_RRHH_REQUISITION_TYPE_ID'),
        'reference' => $reference,
        'signTimeId' => (string) getenv('FAD_RRHH_SIGN_TIME_ID'),
        'acceptanceLegend' => privado($service, 'acceptanceLegend', [(string) $datos['full_name']]),
        'documentId' => $documentId,
        'cardId' => null,
        'certificate' => privado($service, 'formatBox', [$template['certificate'], false]),
        'localizationNotRequired' => false,
        'acceptanceVideoNotRequired' => false,
        'isSingleDeviceSignAvailable' => false,
        'signOnWeb' => true,
        'signers' => privado($service, 'orderedSigners', [[
            'signerId' => $workerId,
            'countryCode' => $countryCode,
            'phone' => $telefono,
            'notification' => false,
            'sendSMS' => true,
            'signDevicePhone' => $countryCode . $telefono,
            'status' => 'ACTIVE',
            'signatures' => $workerSignatures,
        ] + $identityVerification, [
            'signerId' => $legalId,
            'countryCode' => privado($service, 'legalCountryCode', [$legal]),
            'phone' => privado($service, 'legalPhone', [$legal]),
            'notification' => true,
            'sendSMS' => false,
            'signDevicePhone' => privado($service, 'legalCountryCode', [$legal]) . privado($service, 'legalPhone', [$legal]),
            'status' => 'ACTIVE',
            'signatures' => $legalSignatures,
        ], 'WORKER_FIRST']),
    ]);
    $requisitionId = (string) privado($service, 'findValue', [$requisition, ['requisitionId', 'idRequisition', 'id']]);
    if ($requisitionId === '') throw new RuntimeException('FAD creó la prueba pero no devolvió requisition_id.');
    [$workerUrl, $legalUrl] = privado($service, 'resolveSigningUrls', [
        $token, $requisition, $requisitionId, $workerId, $legalId, 'WORKER_FIRST',
    ]);

    $legalEmail = (string) privado($service, 'signerEmail', [$legal]);
    $resultadoCorreo = [
        '_fad_email_context' => [
            'requisition_id' => $requisitionId,
            'signing_order' => 'WORKER_FIRST',
            'worker' => ['name' => $datos['full_name'], 'email' => $correo, 'url' => $workerUrl],
            'legal' => ['name' => $template['legal_signer_name'], 'email' => $legalEmail, 'url' => $legalUrl],
        ],
    ];

    if (!defined('RAIZ')) define('RAIZ', dirname(__DIR__) . '/backend');
    if (!defined('LIBRERIAS')) define('LIBRERIAS', RAIZ . '/libs');
    if (!defined('CONFIGURACION')) define('CONFIGURACION', parse_ini_file(RAIZ . '/config/config.ini') ?: []);
    require_once RAIZ . '/core/Controller.php';
    require_once RAIZ . '/controllers/CapHum.php';
    $controller = (new ReflectionClass(Controllers\CapHum::class))->newInstanceWithoutConstructor();
    $correoMetodo = new ReflectionMethod($controller, 'enviarLigasFirmaFadPorCorreo');
    $correoMetodo->setAccessible(true);
    $argumentosCorreo = [&$resultadoCorreo];
    $notificaciones = $correoMetodo->invokeArgs($controller, $argumentosCorreo);

    echo json_encode([
        'success' => true,
        'referencia' => $reference,
        'requisition_id' => $requisitionId,
        'document_id_recibido' => $documentId !== '',
        'firmante_prueba_id_recibido' => $workerId !== '',
        'representante_legal_id_recibido' => $legalId !== '',
        'liga_colaborador_recibida' => is_string($workerUrl) && $workerUrl !== '',
        'liga_representante_recibida' => is_string($legalUrl) && $legalUrl !== '',
        'notificaciones_correo' => $notificaciones,
        'sms_solicitado' => true,
        'orden_firma' => 'colaborador primero, representante legal después',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    abortarPrueba('ERROR PRUEBA FAD: ' . $e->getMessage());
} finally {
    if ($generated) $generator->cleanup($generated);
}
