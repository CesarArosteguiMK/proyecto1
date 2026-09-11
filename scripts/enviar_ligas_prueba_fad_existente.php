<?php

declare(strict_types=1);

use Services\FadRrhhPortalClient;
use Services\FadRrhhService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

function terminar(string $mensaje, int $codigo = 1): never
{
    fwrite($codigo === 0 ? STDOUT : STDERR, $mensaje . PHP_EOL);
    exit($codigo);
}

function cargarSeguro(string $archivo): void
{
    if (!is_readable($archivo)) terminar('No se encontró la configuración segura FAD.');
    foreach (file($archivo, FILE_IGNORE_NEW_LINES) ?: [] as $linea) {
        if (!str_contains($linea, '=')) continue;
        [$nombre, $valor] = explode('=', $linea, 2);
        $nombre = trim($nombre);
        if (preg_match('/^[A-Z][A-Z0-9_]+$/', $nombre)) putenv($nombre . '=' . $valor);
    }
}

function invocarPrivado(object $objeto, string $metodo, array $argumentos): mixed
{
    $reflection = new ReflectionMethod($objeto, $metodo);
    $reflection->setAccessible(true);
    return $reflection->invokeArgs($objeto, $argumentos);
}

$requisitionId = trim((string) ($argv[1] ?? ''));
$correoPrueba = trim((string) ($argv[2] ?? ''));
$confirmacion = trim((string) ($argv[3] ?? ''));
if (!preg_match('/^[a-f0-9-]{30,50}$/i', $requisitionId)) terminar('requisition_id inválido.');
if (!filter_var($correoPrueba, FILTER_VALIDATE_EMAIL)) terminar('Correo de prueba inválido.');
if ($confirmacion !== 'ENVIAR_CORREOS_PRUEBA_EXISTENTE') terminar('Confirmación incorrecta.');

cargarSeguro(getenv('SPARTA_SECURE_ENV') ?: 'C:\xampp\secure\sparta_ledger.env');
$client = new FadRrhhPortalClient();
$auth = $client->authenticate((string) getenv('FAD_RRHH_USERNAME'), (string) getenv('FAD_RRHH_PASSWORD'));
$token = (string) ($auth['access_token'] ?? '');
$user = $client->getCurrentUser($token);
$signers = $client->getSigners($token, (string) ($user['userId'] ?? ''));
$service = new FadRrhhService($client);
$legal = invocarPrivado($service, 'findLegalSigner', [$signers, 'GABRIELA LUCERO SANCHEZ']);
$legalId = (string) invocarPrivado($service, 'signerIdentifier', [$legal]);
$info = $client->getRequisitionInfo($token, $requisitionId);
$rows = $info['data']['signersData'] ?? [];
$workerId = '';
foreach ($rows as $row) {
    if (!is_array($row)) continue;
    $id = (string) invocarPrivado($service, 'signerIdentifier', [$row]);
    if ($id !== '' && $id !== $legalId) {
        $workerId = $id;
        break;
    }
}
if ($workerId === '') terminar('No se identificó al firmante ficticio dentro de la solicitud.');
$workerUrl = invocarPrivado($service, 'findSigningUrlForSigner', [$info, $workerId]);
$legalUrl = invocarPrivado($service, 'findSigningUrlForSigner', [$info, $legalId]);
$legalEmail = (string) invocarPrivado($service, 'signerEmail', [$legal]);

if (!defined('RAIZ')) define('RAIZ', dirname(__DIR__) . '/backend');
if (!defined('LIBRERIAS')) define('LIBRERIAS', RAIZ . '/libs');
if (!defined('CONFIGURACION')) define('CONFIGURACION', parse_ini_file(RAIZ . '/config/config.ini') ?: []);
require_once RAIZ . '/core/Controller.php';
require_once RAIZ . '/controllers/CapHum.php';
$controller = (new ReflectionClass(Controllers\CapHum::class))->newInstanceWithoutConstructor();
$resultado = ['_fad_email_context' => [
    'requisition_id' => $requisitionId,
    'signing_order' => 'WORKER_FIRST',
    'worker' => ['name' => 'PRUEBA INTEGRACION FAD RRHH', 'email' => $correoPrueba, 'url' => $workerUrl],
    'legal' => ['name' => 'GABRIELA LUCERO SANCHEZ', 'email' => $legalEmail, 'url' => $legalUrl],
]];
$method = new ReflectionMethod($controller, 'enviarLigasFirmaFadPorCorreo');
$method->setAccessible(true);
$arguments = [&$resultado];
$notificaciones = $method->invokeArgs($controller, $arguments);

echo json_encode([
    'success' => true,
    'requisition_id' => $requisitionId,
    'liga_colaborador_recibida' => is_string($workerUrl) && $workerUrl !== '',
    'liga_representante_recibida' => is_string($legalUrl) && $legalUrl !== '',
    'notificaciones_correo' => $notificaciones,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;

