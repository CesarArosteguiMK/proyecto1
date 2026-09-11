<?php

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/backend/controllers/CapHum.php');

if ($controller === false) {
    fwrite(STDERR, "No se pudo leer el controlador de Capital Humano.\n");
    exit(1);
}

$methodBlock = static function (string $source, string $signature, string $nextSignature): string {
    $start = strpos($source, $signature);
    $end = $start === false ? false : strpos($source, $nextSignature, $start + strlen($signature));
    if ($start === false || $end === false) {
        return '';
    }
    return substr($source, $start, $end - $start);
};

$helper = $methodBlock(
    $controller,
    'private static function liberarSesionParaProcesoLargo(): void',
    'private static function puedeAccionGestion'
);
if ($helper === ''
    || strpos($helper, 'session_status() === PHP_SESSION_ACTIVE') === false
    || strpos($helper, 'session_write_close()') === false) {
    fwrite(STDERR, "El helper de procesos largos no libera correctamente la sesion PHP.\n");
    exit(1);
}

$methods = [
    ['public function getDocumentosCandidatoList()', 'private function encolarVerificacionDocumentalCandidato'],
    ['public function datosPerfilAltaCandidato()', 'public function pasarCandidatoAGestion()'],
    ['public function pasarCandidatoAGestion()', 'public function prepararContratacionFad()'],
    ['public function estadoContratacionFad()', 'public function reenviarInvitacionFirmaFad()'],
    ['public function sincronizarContratacionFad()', 'public function confirmarAltaNomina()'],
    ['public function analizarImportacionDocumentosRrhh()', 'public function importarDocumentosRrhh()'],
    ['public function importarDocumentosRrhh()', 'private static function personaObjetivoImportacionRrhh()'],
    ['public function analizarImportacionDocumentosPersonaRrhh()', 'public function importarDocumentosPersonaRrhh()'],
    ['public function importarDocumentosPersonaRrhh()', 'public function previsualizarImportacionDocumentosRrhh()'],
    ['public function previsualizarImportacionDocumentosRrhh()', 'public function getDocumentosPersona()'],
];

foreach ($methods as [$signature, $nextSignature]) {
    $method = $methodBlock($controller, $signature, $nextSignature);
    if ($method === '' || strpos($method, 'self::liberarSesionParaProcesoLargo();') === false) {
        fwrite(STDERR, "El proceso largo {$signature} todavia retiene la sesion.\n");
        exit(1);
    }
}

$sincronizacionFad = $methodBlock(
    $controller,
    'public function sincronizarContratacionFad()',
    'public function confirmarAltaNomina()'
);
if (strpos($sincronizacionFad, '$usuarioId = (int) ($_SESSION[\'usuario_id\'] ?? 0);') === false
    || strpos($sincronizacionFad, 'sincronizar($idCandidato, $usuarioId)') === false) {
    fwrite(STDERR, "La sincronizacion FAD debe conservar el usuario antes de liberar la sesion.\n");
    exit(1);
}

$alta = $methodBlock(
    $controller,
    'public function pasarCandidatoAGestion()',
    'public function prepararContratacionFad()'
);
foreach (['GET_LOCK(:nombre_bloqueo, 0)', 'RELEASE_LOCK(:nombre_bloqueo)', 'sparta:candidato_alta:'] as $needle) {
    if (strpos($alta, $needle) === false) {
        fwrite(STDERR, "Falta proteccion de idempotencia del alta: {$needle}.\n");
        exit(1);
    }
}

if (substr_count($controller, '$mail->Timeout = $smtpTimeoutSeconds;') < 2
    || substr_count($controller, '$mail->getSMTPInstance()->Timelimit = $smtpTimeoutSeconds;') < 2
    || strpos($controller, "'MAIL_SMTP_TIMEOUT_SECONDS', 'smtp_timeout_seconds', '12'") === false
    || strpos($controller, 'max(5, min(30, $smtpTimeoutSeconds))') === false) {
    fwrite(STDERR, "Los envios SMTP pueden volver a esperar el timeout predeterminado de cinco minutos.\n");
    exit(1);
}

echo "CapHumLongRunningSessionReleaseTest OK\n";
