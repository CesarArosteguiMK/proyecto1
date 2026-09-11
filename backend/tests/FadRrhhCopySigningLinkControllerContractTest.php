<?php

use PHPUnit\Framework\TestCase;

/**
 * Contrato de seguridad para la accion manual "Copiar liga".
 *
 * Estas pruebas son deliberadamente locales: inspeccionan el controlador y las
 * dos interfaces, sin conectarse a FAD, enviar correos ni consumir firmas.
 */
final class FadRrhhCopySigningLinkControllerContractTest extends TestCase
{
    private string $controller;
    private string $employeeView;

    protected function setUp(): void
    {
        $this->controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
        $this->employeeView = (string) file_get_contents(__DIR__ . '/../views/all_gestores.php');
    }

    public function testEndpointAdmiteCandidatoYEmpleadoConSusPermisosCorrespondientes(): void
    {
        $method = $this->copyMethod();

        self::assertStringContainsString('public function copiarLigaFirmaFad()', $method);
        self::assertStringContainsString("['CANDIDATE', 'EMPLOYEE']", $method);
        self::assertStringContainsString('self::puedeRenovarContratoFad()', $method);
        self::assertStringContainsString('self::puedeConsultarGestionPersonal()', $method);
        self::assertStringContainsString('self::puedeValidarFinalCandidatos()', $method);
        self::assertStringContainsString('http_response_code(403)', $method);
        self::assertStringContainsString('No tienes permiso', $method);
    }

    public function testEndpointSoloAceptaPostYProhibeCachearLaRespuestaSensible(): void
    {
        $method = $this->copyMethod();

        self::assertStringContainsString('REQUEST_METHOD', $method);
        self::assertStringContainsString("'POST'", $method);
        self::assertStringContainsString('http_response_code(405)', $method);
        self::assertStringContainsString('Allow: POST', $method);
        self::assertMatchesRegularExpression('/Cache-Control:[^\r\n]*(?:no-store|private)/i', $method);
    }

    public function testClienteDebeFijarCicloYFolioEsperadosAntesDelChallengeTotp(): void
    {
        $method = $this->copyMethod();

        self::assertStringContainsString("\$body['expected_cycle']", $method);
        self::assertStringContainsString("\$body['expected_requisition_id']", $method);
        self::assertStringContainsString('expected_cycle', $method);
        self::assertStringContainsString('expected_requisition_id', $method);

        $expectedCycleInput = strpos($method, "\$body['expected_cycle']");
        $expectedRequisitionInput = strpos($method, "\$body['expected_requisition_id']");
        $authorization = strpos($method, 'self::autorizarEnvioContratoFad($codigoTotp)');
        self::assertNotFalse($expectedCycleInput);
        self::assertNotFalse($expectedRequisitionInput);
        self::assertNotFalse($authorization);
        self::assertTrue(
            $expectedCycleInput < $authorization && $expectedRequisitionInput < $authorization,
            'El ciclo y folio vistos por la UI deben recibirse antes de iniciar el challenge TOTP.'
        );
    }

    public function testCicloYFolioEsperadosSeComparanAntesYDespuesDelTotp(): void
    {
        $method = $this->copyMethod();

        $authorization = strpos($method, 'self::autorizarEnvioContratoFad($codigoTotp)');
        self::assertNotFalse($authorization);
        $beforeTotp = substr($method, 0, (int) $authorization);
        $afterTotp = substr($method, (int) $authorization);

        foreach (['antes' => $beforeTotp, 'despues' => $afterTotp] as $momento => $section) {
            self::assertMatchesRegularExpression(
                '/(?:\$[A-Za-z_][A-Za-z0-9_]*Cycle\s*!==\s*\$expectedCycle|\$expectedCycle\s*!==\s*\$[A-Za-z_][A-Za-z0-9_]*Cycle)/',
                $section,
                'Debe comparar el ciclo esperado ' . $momento . ' del TOTP.'
            );
            self::assertMatchesRegularExpression(
                '/hash_equals\([^;\n]*\$expectedRequisitionId[^;\n]*\)/',
                $section,
                'Debe comparar el folio esperado ' . $momento . ' del TOTP.'
            );
        }
    }

    public function testTotpSeResuelveAntesDeLeerODevolverLaLiga(): void
    {
        $method = $this->copyMethod();

        self::assertStringContainsString("\$body['totp_code']", $method);
        self::assertStringContainsString('self::autorizarEnvioContratoFad($codigoTotp)', $method);
        self::assertStringContainsString("\$authorization['requiere_totp']", $method);
        self::assertStringContainsString('Google Authenticator', $method);

        $authorization = strpos($method, 'self::autorizarEnvioContratoFad($codigoTotp)');
        $challenge = strpos($method, "\$authorization['requiere_totp']");
        $storedUrl = strpos($method, "\$current['signing_url']");
        $responseUrl = strpos($method, "'liga_firma'");

        self::assertNotFalse($authorization);
        self::assertNotFalse($challenge);
        self::assertNotFalse($storedUrl);
        self::assertNotFalse($responseUrl);
        self::assertTrue(
            $authorization < $challenge && $challenge < $storedUrl && $storedUrl < $responseUrl,
            'La liga no puede leerse ni revelarse antes de completar el challenge TOTP.'
        );
    }

    public function testTotpInvalidoTerminaLaOperacionSinExponerLaLiga(): void
    {
        $method = $this->copyMethod();
        $invalidGuard = strpos($method, "empty(\$authorization['success'])");
        if ($invalidGuard === false) {
            $invalidGuard = strpos($method, "!(\$authorization['success'] ?? false)");
        }
        $invalidReturn = $invalidGuard === false ? false : strpos($method, 'return;', $invalidGuard);
        $storedUrl = strpos($method, "\$current['signing_url']");

        self::assertNotFalse($invalidGuard, 'Debe existir una salida explicita para TOTP invalido.');
        self::assertNotFalse($invalidReturn);
        self::assertNotFalse($storedUrl);
        self::assertTrue(
            $invalidGuard < $invalidReturn && $invalidReturn < $storedUrl,
            'Un TOTP invalido debe terminar la peticion antes de acceder a la liga.'
        );
    }

    public function testSoloDevuelveLigaDelColaboradorParaSolicitudPendienteYConFolio(): void
    {
        $method = $this->copyMethod();

        self::assertStringContainsString("\$status !== 'PENDING'", $method);
        self::assertStringContainsString("\$record['requisition_id']", $method);
        self::assertStringContainsString("\$current['signing_url']", $method);
        self::assertStringNotContainsString("\$current['legal_signing_url']", $method);
        self::assertStringContainsString("'liga_firma' =>", $method);
        self::assertStringContainsString("'rol' => 'COLABORADOR'", $method);
        self::assertStringContainsString("'solicitud_reutilizada' => true", $method);
    }

    public function testCopiarYReenviarSiguenBloqueadosParaSolicitudHistoricaSinRelay(): void
    {
        $copy = $this->copyMethod();
        $resend = $this->sourceSection(
            $this->controller,
            'public function reenviarInvitacionFirmaFad()',
            'public function datosContratoFad()'
        );

        foreach (['copiar' => $copy, 'reenviar' => $resend] as $action => $method) {
            self::assertStringContainsString("\$record['correo_fad_relay']", $method);
            self::assertStringContainsString('solicitud FAD es hist', $method);
            self::assertStringContainsString('no cuenta con el alias de correo protegido', $method);
            self::assertStringContainsString('No copies ni reenv', $method);

            $pendingGuard = strpos($method, "'PENDING'");
            $relayGuard = strpos($method, "\$record['correo_fad_relay']");
            $authorization = strpos($method, 'self::autorizarEnvioContratoFad(');
            self::assertNotFalse($pendingGuard, $action . ' debe verificar que la solicitud siga pendiente.');
            self::assertNotFalse($relayGuard, $action . ' debe bloquear historicos sin relay.');
            self::assertNotFalse($authorization, $action . ' debe mantener TOTP para solicitudes protegidas.');
            self::assertTrue(
                $pendingGuard < $relayGuard && $relayGuard < $authorization,
                $action . ' debe bloquear historicos antes del challenge y antes de revelar o enviar una liga.'
            );
        }
    }

    public function testLigaDebeSerHttpsYDelDominioSeguroDeFad(): void
    {
        $method = $this->copyMethod();

        self::assertStringContainsString('parse_url(', $method);
        self::assertTrue(
            str_contains($method, 'PHP_URL_SCHEME') || str_contains($method, "\$urlParts['scheme']"),
            'Debe validar explicitamente el esquema de la URL.'
        );
        self::assertStringContainsString("=== 'https'", $method);
        self::assertTrue(
            str_contains($method, 'PHP_URL_HOST') || str_contains($method, "\$urlParts['host']"),
            'Debe validar explicitamente el host de la URL.'
        );
        self::assertStringContainsString("'firmaautografa.com'", $method);
        self::assertStringContainsString("'.firmaautografa.com'", $method);
        self::assertStringContainsString('FILTER_VALIDATE_URL', $method);
        self::assertTrue(
            str_contains($method, 'PHP_URL_USER') || str_contains($method, "\$urlParts['user']"),
            'La URL no debe aceptar usuario embebido.'
        );
        self::assertTrue(
            str_contains($method, 'PHP_URL_PASS') || str_contains($method, "\$urlParts['pass']"),
            'La URL no debe aceptar contrasena embebida.'
        );
        self::assertTrue(
            str_contains($method, 'PHP_URL_PORT') || str_contains($method, "\$urlParts['port']"),
            'La URL no debe aceptar un puerto arbitrario.'
        );
        self::assertMatchesRegularExpression('/(?:\\x00|control)/i', $method);
    }

    public function testCopiarLigaEsSoloLecturaYNoContactaFadNiEnviaCorreos(): void
    {
        $method = $this->copyMethod();

        foreach ([
            'createRequisition',
            'uploadDocument',
            'enviarContrato(',
            'enviarContratoPersona(',
            'sincronizar(',
            'enviarLigasFirmaFadPorCorreo(',
            'registrarContextoInvitacion(',
            'PHPMailer',
            'mail(',
            'FadRrhhPortalClient',
        ] as $forbidden) {
            self::assertStringNotContainsString(
                $forbidden,
                $method,
                'Copiar liga no debe crear, sincronizar, mutar ni notificar: ' . $forbidden
            );
        }
    }

    public function testOperacionYTotpQuedanAuditadosSinGuardarLaLiga(): void
    {
        $method = $this->copyMethod();

        self::assertStringContainsString("'fad_copiar_liga_totp_solicitado'", $method);
        self::assertStringContainsString("'fad_copiar_liga_totp'", $method);
        self::assertStringContainsString("'fad_copiar_liga'", $method);
        self::assertStringContainsString("'autorizado'", $method);
        self::assertStringContainsString("'denegado'", $method);

        $auditSuccess = $this->sourceSection(
            $method,
            "'fad_copiar_liga'",
            'echo json_encode('
        );
        self::assertStringContainsString('requisition_id', $auditSuccess);
        self::assertStringNotContainsString('signing_url', $auditSuccess);
        self::assertStringNotContainsString('liga_firma', $auditSuccess);
    }

    public function testEstadoPublicoContinuaSinExponerLasLigasPersistidas(): void
    {
        $service = (string) file_get_contents(__DIR__ . '/../services/FadRrhhService.php');
        $publicRecord = $this->sourceSection(
            $service,
            'private function publicRecord(array $record): array',
            'private function nextSteps('
        );

        self::assertStringContainsString('array_intersect_key', $publicRecord);
        self::assertStringNotContainsString("'signing_url'", $publicRecord);
        self::assertStringNotContainsString("'legal_signing_url'", $publicRecord);
    }

    public function testCandidatoOfreceCopiarConTotpPortapapelesYFallback(): void
    {
        $candidate = $this->sourceSection(
            $this->controller,
            'function seleccionarYEnviarContratoFadRevisado(idCandidato, btn)',
            'function fadLimpiarVistaPrevia()'
        );

        $this->assertCopyUiContract($candidate, $this->controller, 'CANDIDATE');
    }

    public function testEmpleadoOfreceCopiarConTotpPortapapelesYFallback(): void
    {
        $employee = $this->sourceSection(
            $this->employeeView,
            'window.abrirActualizacionContratoFadPersona = async function (idPersona)',
            "document.getElementById('fadActAgregarBeneficiario')"
        );

        $this->assertCopyUiContract($employee, $this->employeeView, 'EMPLOYEE');
    }

    public function testCancelarChallengeNoCopiaNiHaceUnaSegundaPeticion(): void
    {
        foreach ([
            'candidato' => $this->sourceSection(
                $this->controller,
                'function seleccionarYEnviarContratoFadRevisado(idCandidato, btn)',
                'function fadLimpiarVistaPrevia()'
            ),
            'empleado' => $this->sourceSection(
                $this->employeeView,
                'window.abrirActualizacionContratoFadPersona = async function (idPersona)',
                "document.getElementById('fadActAgregarBeneficiario')"
            ),
        ] as $scope => $source) {
            self::assertMatchesRegularExpression(
                '/(?:if\s*\(\s*!\s*(?:codigo|code)[A-Za-z0-9_]*\s*\)|if\s*\(\s*(?:codigo|code)[A-Za-z0-9_]*\s*===?\s*(?:null|[\'\"]{2})\s*\))\s*return\s*;/i',
                $source,
                'Al cancelar Google Authenticator, ' . $scope . ' debe terminar sin copiar ni repetir el fetch.'
            );
        }
    }

    public function testCancelarAccionOConfirmacionNoCopiaYDescartaLaLigaTemporal(): void
    {
        foreach ([
            'candidato' => $this->sourceSection(
                $this->controller,
                'function seleccionarYEnviarContratoFadRevisado(idCandidato, btn)',
                'function fadLimpiarVistaPrevia()'
            ),
            'empleado' => $this->sourceSection(
                $this->employeeView,
                'window.abrirActualizacionContratoFadPersona = async function (idPersona)',
                "document.getElementById('fadActAgregarBeneficiario')"
            ),
        ] as $scope => $source) {
            $dismissed = strpos($source, '.isDismissed');
            $endpoint = strpos($source, '/caphum/copiarLigaFirmaFad');
            self::assertNotFalse($dismissed, $scope . ' debe permitir cerrar el selector sin consultar la liga.');
            self::assertNotFalse($endpoint);
            self::assertTrue($dismissed < $endpoint);
            self::assertMatchesRegularExpression(
                '/if\s*\(\s*!\s*[A-Za-z_][A-Za-z0-9_]*\.isConfirmed\s*\)\s*\{[^}]*[A-Za-z_][A-Za-z0-9_]*\s*=\s*[\'\"]{2}\s*;[^}]*return\s*;/is',
                $source,
                'Si se cancela la confirmacion final, ' . $scope . ' debe borrar la liga temporal y no copiarla.'
            );
        }
    }

    private function assertCopyUiContract(string $source, string $completeSource, string $scope): void
    {
        self::assertStringContainsString('/caphum/copiarLigaFirmaFad', $source);
        self::assertMatchesRegularExpression('/scope\s*:\s*[\'\"]' . preg_quote($scope, '/') . '[\'\"]/i', $source);
        self::assertStringContainsString('requiere_totp', $source);
        self::assertStringContainsString('expected_cycle', $source);
        self::assertStringContainsString('expected_requisition_id', $source);
        self::assertMatchesRegularExpression('/expected_cycle\s*:\s*(?:Number\s*\()?[^,;\n]*\.ciclo/i', $source);
        self::assertMatchesRegularExpression('/expected_requisition_id\s*:\s*(?:String\s*\()?[^,;\n]*\.requisition_id/i', $source);
        self::assertStringContainsString('liga_firma', $source);
        $clipboardIsInline = str_contains($source, 'navigator.clipboard')
            && str_contains($source, 'writeText')
            && str_contains($source, 'document.execCommand');
        $usesSecureHelper = str_contains($source, 'fadCopiarTextoSeguro(')
            && str_contains($completeSource, 'function fadCopiarTextoSeguro(')
            && str_contains($completeSource, 'navigator.clipboard')
            && str_contains($completeSource, 'writeText')
            && str_contains($completeSource, 'document.execCommand');
        $usesEmployeeSecureHelper = str_contains($source, 'copyFadSigningLinkToClipboard(')
            && str_contains($completeSource, 'function copyFadSigningLinkToClipboard(')
            && str_contains($completeSource, 'navigator.clipboard')
            && str_contains($completeSource, 'writeText')
            && str_contains($completeSource, 'document.execCommand');
        self::assertTrue(
            $clipboardIsInline || $usesSecureHelper || $usesEmployeeSecureHelper,
            'La interfaz debe usar Clipboard API y conservar execCommand como fallback local.'
        );
        self::assertStringContainsString('copy', strtolower($source));
        self::assertStringContainsString('Copiar liga', $source);
    }

    private function copyMethod(): string
    {
        return $this->sourceSection(
            $this->controller,
            'public function copiarLigaFirmaFad()',
            'public function datosContratoFad()'
        );
    }

    private function sourceSection(string $source, string $startMarker, string $endMarker): string
    {
        $start = strpos($source, $startMarker);
        self::assertNotFalse($start, 'No se encontro el inicio: ' . $startMarker);

        $end = strpos($source, $endMarker, (int) $start + strlen($startMarker));
        self::assertNotFalse($end, 'No se encontro el final antes de: ' . $endMarker);

        return substr($source, (int) $start, (int) $end - (int) $start);
    }
}
