<?php

use PHPUnit\Framework\TestCase;

final class FadRrhhInvitationControllerContractTest extends TestCase
{
    private string $controller;
    private string $employeeView;

    protected function setUp(): void
    {
        $this->controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
        $this->employeeView = (string) file_get_contents(__DIR__ . '/../views/all_gestores.php');
    }

    public function testControladorExponeReenvioLocalSinCrearOtraRequisicionFad(): void
    {
        $method = $this->methodSection(
            'public function reenviarInvitacionFirmaFad()',
            'public function datosContratoFad()'
        );

        self::assertStringContainsString('public function reenviarInvitacionFirmaFad()', $method);
        self::assertStringContainsString("'reused_request' => true", $method);
        self::assertStringContainsString('$this->enviarLigasFirmaFadPorCorreo($result)', $method);
        self::assertStringContainsString("'solicitud_reutilizada' => true", $method);
        self::assertStringNotContainsString('createRequisition', $method);
        self::assertStringNotContainsString('->enviarContrato(', $method);
        self::assertStringNotContainsString('->enviarContratoPersona(', $method);
        self::assertStringContainsString("'worker' => [", $method);
        self::assertStringNotContainsString("'legal' => [", $method);
        self::assertStringContainsString("'requisition_id' => (string) (\$record['requisition_id'] ?? '')", $method);
        self::assertStringContainsString("'url' => (string) (\$record['signing_url'] ?? '')", $method);
    }

    public function testReenvioExigeTotpYDevuelveElChallengeAntesDeEnviarElCorreo(): void
    {
        $method = $this->methodSection(
            'public function reenviarInvitacionFirmaFad()',
            'public function datosContratoFad()'
        );

        self::assertStringContainsString("\$body['totp_code']", $method);
        self::assertStringContainsString('self::autorizarEnvioContratoFad($codigoTotp)', $method);
        self::assertStringContainsString('$authorization[\'requiere_totp\']', $method);
        self::assertStringContainsString('Autoriza el reenv', $method);

        $authorization = strpos($method, 'self::autorizarEnvioContratoFad($codigoTotp)');
        $challenge = strpos($method, '$authorization[\'requiere_totp\']');
        $mail = strpos($method, '$this->enviarLigasFirmaFadPorCorreo($result)');
        self::assertNotFalse($authorization);
        self::assertNotFalse($challenge);
        self::assertNotFalse($mail);
        self::assertTrue(
            $authorization < $challenge && $challenge < $mail,
            'El challenge TOTP debe resolverse antes de intentar cualquier correo.'
        );
    }

    public function testReenvioUsaCorreoYOrdenPersistidosEnLaSolicitudOriginal(): void
    {
        $method = $this->methodSection(
            'public function reenviarInvitacionFirmaFad()',
            'public function datosContratoFad()'
        );

        self::assertStringContainsString('$record[\'correo_firma_colaborador\']', $method);
        self::assertStringContainsString('$record[\'orden_firma\']', $method);
        self::assertStringContainsString("'signing_order' => \$storedOrder", $method);
        self::assertStringContainsString("'email' => \$storedEmail", $method);
        self::assertStringContainsString("\$status !== 'PENDING'", $method);
    }

    public function testAmbosFrontendsReintentanElReenvioConTotpCuandoElServidorLoSolicita(): void
    {
        $candidate = $this->sourceSection(
            $this->controller,
            'function seleccionarYEnviarContratoFadRevisado(idCandidato, btn)',
            'function fadLimpiarVistaPrevia()'
        );
        self::assertStringContainsString('body.totp_code = codigo', $candidate);
        self::assertStringContainsString('resendResult.datos.requiere_totp', $candidate);
        self::assertStringContainsString('fadSolicitarCodigoAuthenticator(resendResult.datos)', $candidate);
        self::assertStringContainsString('resendResult = await reenviarConCodigo(codigoReenvio)', $candidate);

        $employee = $this->sourceSection(
            $this->employeeView,
            'window.abrirActualizacionContratoFadPersona = async function (idPersona)',
            "document.getElementById('fadActAgregarBeneficiario')"
        );
        self::assertStringContainsString('body.totp_code = code', $employee);
        self::assertStringContainsString('resendResult.datos.requiere_totp', $employee);
        self::assertStringContainsString('requestFadAuthenticatorCode(resendResult.datos)', $employee);
        self::assertStringContainsString('resendResult = await resendWithCode(code)', $employee);
    }

    public function testResultadoDeCadaInvitacionSePersisteSegunElRolYElAlcance(): void
    {
        $method = $this->methodSection(
            'private function enviarLigasFirmaFadPorCorreo(array &$resultado): array',
            'private static function registrarVistaPreviaFad('
        );

        self::assertStringContainsString("FadRrhh::ROL_COLABORADOR", $method);
        self::assertStringContainsString("FadRrhh::ROL_LEGAL", $method);
        self::assertStringContainsString("'juridico'", $method);
        self::assertStringContainsString('FadRrhhPersona::registrarNotificacionFirmaInicial(', $method);
        self::assertStringContainsString('FadRrhh::registrarNotificacionFirmaInicial(', $method);
        self::assertStringContainsString('$registrarResultado($rol, false, $motivo);', $method);
        self::assertStringContainsString('$registrarResultado($rol, $ok, $ok ? null :', $method);
    }

    public function testEnviosNuevosProcesanUnaSolaEntregaAutomaticaDesdeCapitalHumano(): void
    {
        foreach ([
            'contrato generado de candidato' => [
                'public function enviarContratoFadGenerado()',
                'public function datosActualizacionContratoFadPersona()',
            ],
            'actualizacion de colaborador' => [
                'public function enviarActualizacionContratoFadPersona()',
                'public function vincularSolicitudFad()',
            ],
            'carga manual de candidato' => [
                'public function enviarContratoFad()',
                'public function sincronizarContratacionFad()',
            ],
        ] as $flujo => [$inicio, $fin]) {
            $method = $this->methodSection($inicio, $fin);
            self::assertStringContainsString(
                '$this->procesarEntregaAutomaticaLigaFad(',
                $method,
                $flujo . ' debe procesar el contexto relay exactamente una vez.'
            );
            self::assertSame(1, substr_count($method, '$this->procesarEntregaAutomaticaLigaFad('));
            self::assertStringNotContainsString('$this->enviarLigasFirmaFadPorCorreo(', $method);
        }
    }

    public function testSincronizacionesIntentanEntregarElSegundoTurnoSinCrearOtraSolicitud(): void
    {
        foreach ([
            'sincronizacion de actualizacion' => [
                'public function sincronizarActualizacionContratoFadPersona()',
                'public function previsualizarActualizacionContratoFadPersona()',
            ],
            'sincronizacion de candidato' => [
                'public function sincronizarContratacionFad()',
                'public function confirmarAltaNomina()',
            ],
        ] as $flujo => [$inicio, $fin]) {
            $method = $this->methodSection($inicio, $fin);
            self::assertStringContainsString(
                '$this->procesarEntregaAutomaticaLigaFad(',
                $method,
                $flujo . ' debe entregar la liga cuando FAD habilite al colaborador segundo.'
            );
            self::assertStringNotContainsString('createRequisition(', $method);
        }
    }

    public function testMailerLocalSoloEsInvocadoPorRelayAutomaticoOReenvioManual(): void
    {
        self::assertSame(
            2,
            substr_count($this->controller, '$this->enviarLigasFirmaFadPorCorreo('),
            'Solo el wrapper relay y Reenviar liga pueden invocar el mailer local.'
        );

        $automatic = $this->methodSection(
            'private function procesarEntregaAutomaticaLigaFad(',
            'public function entregarInvitacionFadCapitalHumano('
        );
        self::assertStringContainsString('$this->enviarLigasFirmaFadPorCorreo($resultado)', $automatic);
        self::assertStringContainsString("'SPARTA_RELAY'", $automatic);

        $resend = $this->methodSection(
            'public function reenviarInvitacionFirmaFad()',
            'public function datosContratoFad()'
        );
        self::assertStringContainsString('$this->enviarLigasFirmaFadPorCorreo($result)', $resend);
        self::assertStringContainsString("'solicitud_reutilizada' => true", $resend);
    }

    public function testInterfacesReportanLaEntregaPorCapitalHumano(): void
    {
        $candidate = $this->sourceSection(
            $this->controller,
            'document.getElementById("btnAutorizarEnviarContratoFad")?.addEventListener("click", async function()',
            'function seleccionarYEnviarContratoFad(idCandidato, btn)'
        );
        $candidateSuccess = $this->sourceSection(
            $candidate,
            'var fadGestionaInvitacion',
            '} catch (error)'
        );
        self::assertStringContainsString('canal_invitacion', $candidateSuccess);
        self::assertStringContainsString('CAPITAL_HUMANO', $candidateSuccess);
        self::assertStringContainsString('Capital Humano', $candidateSuccess);
        self::assertStringContainsString('icon: requiereReenvioLiga ? "warning" : "success"', $candidateSuccess);
        self::assertStringNotContainsString('correo pendiente', mb_strtolower($candidateSuccess));

        $employee = $this->sourceSection(
            $this->employeeView,
            "document.getElementById('fadActEnviar').addEventListener('click', async function ()",
            "previewEl.addEventListener('hidden.bs.modal'"
        );
        $employeeSuccess = $this->sourceSection(
            $employee,
            'const fadManagesInvitation',
            '} catch (error)'
        );
        self::assertStringContainsString('canal_invitacion', $employeeSuccess);
        self::assertStringContainsString('CAPITAL_HUMANO', $employeeSuccess);
        self::assertStringContainsString('Capital Humano', $employeeSuccess);
        self::assertStringContainsString("icon:requiresLinkResend ? 'warning' : 'success'", $employeeSuccess);
        self::assertStringNotContainsString('correo pendiente', mb_strtolower($employeeSuccess));
    }

    public function testAmbosFrontendsMuestranProgresoNoCerrableDuranteElEnvioAutorizado(): void
    {
        $candidate = $this->sourceSection(
            $this->controller,
            'function fadMostrarProcesandoEnvio()',
            'document.getElementById("btnAgregarContactoEmergenciaFad")'
        );
        self::assertStringContainsString('Procesando y enviando a FAD', $candidate);
        self::assertStringContainsString('allowOutsideClick: false', $candidate);
        self::assertStringContainsString('allowEscapeKey: false', $candidate);
        self::assertStringContainsString('allowEnterKey: false', $candidate);
        self::assertStringContainsString('Swal.showLoading()', $candidate);
        self::assertStringContainsString('fadMostrarProcesandoEnvio();', $candidate);
        self::assertStringContainsString('result = await enviar(codigo)', $candidate);
        self::assertStringContainsString('Swal.close();', $candidate);

        $employee = $this->sourceSection(
            $this->employeeView,
            'function showFadSendingProgress()',
            'function monitorSignedContractArchive('
        );
        self::assertStringContainsString('Procesando y enviando a FAD', $employee);
        self::assertStringContainsString('allowOutsideClick:false', $employee);
        self::assertStringContainsString('allowEscapeKey:false', $employee);
        self::assertStringContainsString('allowEnterKey:false', $employee);
        self::assertStringContainsString('Swal.showLoading()', $employee);
    }

    public function testCierreSeNotificaSoloACapitalHumanoSinCopiaNiAdjuntoParaFirmantes(): void
    {
        $method = $this->methodSection(
            'public function notificarFinalizacionFadCapitalHumano(',
            'private function procesarNotificacionFinalFad('
        );

        self::assertStringContainsString('$destinatarios = $this->obtenerDestinatariosFinalizacionFad();', $method);
        self::assertStringContainsString('foreach ($destinatarios as $correo)', $method);
        self::assertStringContainsString('Confirmacion final enviada solo a Capital Humano.', $method);
        self::assertStringNotContainsString('correo_firma_colaborador', $method);
        self::assertStringNotContainsString('signing_url', $method);
        self::assertStringNotContainsString('legal_signing_url', $method);
        self::assertStringNotContainsString('addAttachment', $method);
        self::assertStringNotContainsString("\$evento['email']", $method);
        self::assertStringNotContainsString("\$evento['correo']", $method);
    }

    public function testEstadosDeCreacionBloqueanCapturaReenvioYNuevoEnvio(): void
    {
        $guard = $this->methodSection(
            'private static function contextoCorreccionFad(',
            'private static function registrarVistaPreviaFad('
        );
        self::assertStringContainsString("['CREATING', 'PROCESSING']", $guard);
        self::assertStringContainsString('No lo repitas', $guard);
        self::assertStringContainsString('revisa o sincroniza', $guard);

        $candidate = $this->sourceSection(
            $this->controller,
            'function seleccionarYEnviarContratoFadRevisado(idCandidato, btn)',
            'function fadLimpiarVistaPrevia()'
        );
        self::assertStringContainsString('["CREATING", "PROCESSING"]', $candidate);
        self::assertStringContainsString('No repitas el env&iacute;o y no generes otro contrato.', $candidate);

        $employee = $this->sourceSection(
            $this->employeeView,
            'window.abrirActualizacionContratoFadPersona = async function (idPersona)',
            "document.getElementById('fadActAgregarBeneficiario')"
        );
        self::assertStringContainsString("['CREATING','PROCESSING']", $employee);
        self::assertStringContainsString('No repitas el env&iacute;o y no generes otro contrato.', $employee);
    }

    public function testEstadosFadYMotivoDeCorreccionSeMuestranEnEspanolClaro(): void
    {
        self::assertStringContainsString('SIGNED: "firmado"', $this->controller);
        self::assertStringContainsString('PENDING: "pendiente de firma"', $this->controller);
        self::assertStringContainsString('DRAFT: "en preparación"', $this->controller);
        self::assertStringContainsString('NOT_STARTED: "sin iniciar"', $this->controller);
        self::assertStringContainsString('inputLabel: "Motivo obligatorio de la corrección"', $this->controller);
        self::assertStringNotContainsString('inputLabel: "Motivo obligatorio de la correcci&oacute;n"', $this->controller);
        self::assertStringNotContainsString('Estado FAD: " + estatus', $this->controller);
        self::assertStringNotContainsString('" + estatusExistente + "', $this->controller);

        self::assertStringContainsString("SIGNED:'firmado'", $this->employeeView);
        self::assertStringContainsString("PENDING:'pendiente de firma'", $this->employeeView);
        self::assertStringContainsString("DRAFT:'en preparación'", $this->employeeView);
        self::assertStringContainsString("NOT_STARTED:'sin iniciar'", $this->employeeView);
        self::assertStringContainsString('Motivo de la correcci&oacute;n *', $this->employeeView);
        self::assertStringNotContainsString("inputLabel:'Motivo obligatorio de la corrección'", $this->employeeView);
        self::assertStringNotContainsString("inputLabel:'Motivo obligatorio de la correcci&oacute;n'", $this->employeeView);
        self::assertStringNotContainsString('${escapeHtml(existingStatus)}', $this->employeeView);
    }

    public function testDatosDeActualizacionSincronizanAntesDePublicarElEstadoQueDecideLaInterfaz(): void
    {
        $method = $this->methodSection(
            'public function datosActualizacionContratoFadPersona()',
            'public function sincronizarActualizacionContratoFadPersona()'
        );

        self::assertStringContainsString('$fadState = $fadService->estadoPersona(', $method);
        self::assertStringContainsString('$fadService->sincronizarPersona(', $method);
        self::assertStringContainsString("\$fadStatus === 'PENDING'", $method);
        self::assertStringContainsString("'fad_rrhh' => \$fadState", $method);

        $read = strpos($method, '$fadState = $fadService->estadoPersona(');
        $sync = strpos($method, '$fadService->sincronizarPersona(');
        $response = strpos($method, "'fad_rrhh' => \$fadState");
        self::assertNotFalse($read);
        self::assertNotFalse($sync);
        self::assertNotFalse($response);
        self::assertTrue(
            $read < $sync && $sync < $response,
            'El servidor debe intentar refrescar PENDING con FAD antes de devolver el estado que usa la interfaz.'
        );
    }

    public function testEmpleadoFirmadoNoConservaAccionesDeLigaPendiente(): void
    {
        $employee = $this->sourceSection(
            $this->employeeView,
            'window.abrirActualizacionContratoFadPersona = async function (idPersona)',
            "document.getElementById('fadActAgregarBeneficiario')"
        );

        self::assertStringContainsString("existingStatus === 'SIGNED'", $employee);
        self::assertStringContainsString('Contrato firmado', $employee);

        $signedStart = strpos($employee, "existingStatus === 'SIGNED'");
        $pendingStart = strpos($employee, "existingStatus === 'PENDING'");
        self::assertNotFalse($signedStart);
        self::assertNotFalse($pendingStart);
        self::assertTrue(
            $signedStart < $pendingStart,
            'SIGNED debe resolverse antes que PENDING para que un estado remoto actualizado no muestre acciones de firma.'
        );

        $signedBranch = substr($employee, (int) $signedStart, (int) $pendingStart - (int) $signedStart);
        self::assertStringNotContainsString('Copiar liga de firma', $signedBranch);
        self::assertStringNotContainsString('Reenviar por correo', $signedBranch);
        self::assertStringNotContainsString('/caphum/copiarLigaFirmaFad', $signedBranch);
        self::assertStringNotContainsString('/caphum/reenviarInvitacionFirmaFad', $signedBranch);
        self::assertStringContainsString('Cerrar', $signedBranch);
    }

    public function testEmpleadoDistingueActualizacionNormalDeCorreccionExplicita(): void
    {
        $employee = $this->sourceSection(
            $this->employeeView,
            'window.abrirActualizacionContratoFadPersona = async function (idPersona)',
            "document.getElementById('fadActAgregarBeneficiario')"
        );

        self::assertStringContainsString('<option value="UPDATE" selected>Nueva actualización contractual</option>', $this->employeeView);
        self::assertStringContainsString('<option value="CORRECTION">Corregir el contrato anterior</option>', $this->employeeView);
        self::assertStringContainsString("inputOptions:{UPDATE:'Nueva actualización contractual',CORRECTION:'Corregir el contrato anterior'}", $employee);
        self::assertStringContainsString("inputValue:'UPDATE'", $employee);
        self::assertStringContainsString("intent = prepare.value === 'CORRECTION' ? 'CORRECTION' : 'UPDATE'", $employee);
        self::assertStringContainsString('cycleIntent:intent', $employee);
        self::assertStringContainsString("cycle_intent:cycleIntent()", $this->employeeView);
        self::assertGreaterThanOrEqual(
            2,
            substr_count($this->employeeView, 'cycle_intent:cycleIntent()'),
            'La vista previa y el envío deben conservar el tipo de nuevo ciclo.'
        );
        self::assertStringContainsString("if (cycleIntent() !== 'CORRECTION') return '';", $this->employeeView);
        self::assertStringContainsString("if (context.previousStatus && cycleIntent() === 'CORRECTION')", $this->employeeView);
    }

    public function testCandidatoMantieneLaCorreccionExplicitaParaUnContratoTerminal(): void
    {
        $candidate = $this->sourceSection(
            $this->controller,
            'function seleccionarYEnviarContratoFadRevisado(idCandidato, btn)',
            'function fadLimpiarVistaPrevia()'
        );

        self::assertStringContainsString('var estadosTerminales = ["SIGNED", "CANCELLED", "EXPIRED", "REJECTED", "ERROR"]', $candidate);
        self::assertStringContainsString('title: "Preparar contrato corregido"', $candidate);
        self::assertStringContainsString('inputLabel: "Motivo obligatorio de la corrección"', $candidate);
        self::assertStringContainsString('cycleIntent: estadosTerminales.indexOf(estatusExistente) !== -1 ? "CORRECTION" : ""', $candidate);
        self::assertStringContainsString('cycle_intent: fadContratoContexto.cycleIntent || ""', $this->controller);
    }

    public function testConfirmacionesDeEnvioUsanUnMensajeProfesionalOrientadoALaFirma(): void
    {
        $candidate = $this->sourceSection(
            $this->controller,
            'document.getElementById("btnAutorizarEnviarContratoFad")?.addEventListener("click", async function()',
            'function seleccionarYEnviarContratoFad(idCandidato, btn)'
        );
        $employee = $this->sourceSection(
            $this->employeeView,
            "document.getElementById('fadActEnviar').addEventListener('click', async function ()",
            "previewEl.addEventListener('hidden.bs.modal', () =>"
        );

        foreach ([$candidate, $employee] as $confirmation) {
            self::assertStringContainsString('Confirme que revis&oacute; el PDF', $confirmation);
            self::assertStringContainsString('para recabar sus firmas', $confirmation);
            self::assertStringContainsString('Enviar para firma', $confirmation);
            self::assertStringNotContainsString('Esta acci&oacute;n no debe repetirse', $confirmation);
            self::assertStringNotContainsString('se consumir&aacute;n firmas', $confirmation);
        }

        self::assertStringContainsString('se enviar&aacute; al candidato y al representante legal', $candidate);
        self::assertStringContainsString('se enviar&aacute; al colaborador y al representante legal', $employee);
    }

    public function testServidorPermiteUpdateSinMotivoYExigeMotivoSoloParaCorrection(): void
    {
        $guard = $this->methodSection(
            'private static function contextoCorreccionFad(',
            'private static function registrarVistaPreviaFad('
        );

        self::assertStringContainsString(
            "\$tipoSolicitado = \$motivoCapturado !== '' ? 'CORRECTION' : 'UPDATE';",
            $guard
        );
        self::assertStringContainsString(
            "\$esCorreccion = \$esNuevoCiclo && \$tipoNuevoCiclo === 'CORRECTION';",
            $guard
        );
        self::assertStringContainsString('if ($esCorreccion && mb_strlen($motivoCapturado) < 10)', $guard);
        self::assertStringContainsString('if ($esCorreccion && mb_strlen($motivoCapturado) > 500)', $guard);
        self::assertStringContainsString("\$esCorreccion ? \$motivoCapturado : 'Nueva actualización contractual'", $guard);
        self::assertStringContainsString("'motivo_correccion' => \$esCorreccion ? \$motivoCapturado : ''", $guard);
    }

    public function testVistaPreviaSeLigaAlCicloYEsDeUnSoloUso(): void
    {
        $tokens = $this->methodSection(
            'private static function registrarVistaPreviaFad(',
            'private static function cuentaTotpDocumentosSensibles()'
        );
        self::assertStringContainsString("'delivery_state' => 'ready'", $tokens);
        self::assertStringContainsString("'request_status'", $tokens);
        self::assertStringContainsString("'request_cycle'", $tokens);
        self::assertStringContainsString("'request_reference'", $tokens);
        self::assertStringContainsString("'request_requisition_id'", $tokens);
        self::assertStringContainsString("['delivery_state'] ?? 'ready') === 'ready'", $tokens);
        self::assertStringContainsString("['delivery_state'] = 'sending'", $tokens);
        self::assertStringContainsString('La vista previa no está disponible', $tokens);
        self::assertGreaterThanOrEqual(2, substr_count($tokens, "'new_cycle' =>"));
        self::assertGreaterThanOrEqual(2, substr_count($tokens, "'cycle_intent' =>"));
        self::assertGreaterThanOrEqual(2, substr_count($tokens, "['cycle_intent'] ?? ''"));
    }

    public function testErroresFadSeparanDetalleTecnicoDelMensajeParaElUsuario(): void
    {
        self::assertStringContainsString('private static function errorPublicoFad(', $this->controller);
        self::assertStringContainsString("'codigo_error' => 'FAD_PHONE_CONFLICT'", $this->controller);
        self::assertStringContainsString("'codigo_error' => 'FAD_STATUS_UNCERTAIN'", $this->controller);
        self::assertStringContainsString('errorEnvio.fadCode', $this->controller);
        self::assertStringNotContainsString('title: noRepetir ? "No repitas el envío"', $this->controller);
        self::assertStringNotContainsString("Swal.fire(doNotRepeat ? 'No repitas el envío'", $this->employeeView);
        self::assertStringContainsString("title: requiresRefresh ? 'Actualice el estado del contrato'", $this->employeeView);
    }

    public function testTokenSeReservaDespuesDelChallengeYAntesDeLlamarAFad(): void
    {
        $candidate = $this->methodSection(
            'public function enviarContratoFadGenerado()',
            'public function datosActualizacionContratoFadPersona()'
        );
        $candidateChallenge = strpos($candidate, "\$autorizacion['requiere_totp']");
        $candidateReserve = strpos($candidate, "self::marcarVistaPreviaFadEnEnvio(\$previewToken, 'CANDIDATE'");
        $candidateService = strpos($candidate, '$fadService->enviarContrato(');
        self::assertNotFalse($candidateChallenge);
        self::assertNotFalse($candidateReserve);
        self::assertNotFalse($candidateService);
        self::assertTrue($candidateChallenge < $candidateReserve && $candidateReserve < $candidateService);

        $employee = $this->methodSection(
            'public function enviarActualizacionContratoFadPersona()',
            'public function vincularSolicitudFad()'
        );
        $employeeChallenge = strpos($employee, "\$authorization['requiere_totp']");
        $employeeReserve = strpos($employee, "self::marcarVistaPreviaFadEnEnvio(\$previewToken, 'EMPLOYEE'");
        $employeeService = strpos($employee, '$service->enviarContratoPersona(');
        self::assertNotFalse($employeeChallenge);
        self::assertNotFalse($employeeReserve);
        self::assertNotFalse($employeeService);
        self::assertTrue($employeeChallenge < $employeeReserve && $employeeReserve < $employeeService);
    }

    public function testAmbosFormulariosExigenFechaProgramadaDentroDelRangoPermitido(): void
    {
        $candidateView = (string) file_get_contents(__DIR__ . '/../views/candidatos.php');
        $employeeView = (string) file_get_contents(__DIR__ . '/../views/all_gestores.php');

        self::assertStringContainsString('data-fad-field="signature_date"', $candidateView);
        self::assertStringContainsString('"signature_date"]', $this->controller);
        self::assertStringContainsString('firma.min = fadHoyMexico()', $this->controller);
        self::assertStringContainsString('firma.max = ingreso.value', $this->controller);
        self::assertStringContainsString("['signature_date','Fecha programada de firma','date'", $employeeView);
        self::assertStringContainsString("signatureDate.min = todayMexico()", $employeeView);
        self::assertStringContainsString("signatureDate.max = effectiveDate.value", $employeeView);
        self::assertStringContainsString("data.signature_date > data.start_date", $employeeView);
    }

    private function methodSection(string $startMarker, string $endMarker): string
    {
        return $this->sourceSection($this->controller, $startMarker, $endMarker);
    }

    private function sourceSection(string $source, string $startMarker, string $endMarker): string
    {
        $start = strpos($source, $startMarker);
        self::assertNotFalse($start, 'No se encontro el inicio del metodo: ' . $startMarker);

        $end = strpos($source, $endMarker, (int) $start + strlen($startMarker));
        self::assertNotFalse($end, 'No se encontro el final del metodo antes de: ' . $endMarker);

        return substr($source, (int) $start, (int) $end - (int) $start);
    }
}
