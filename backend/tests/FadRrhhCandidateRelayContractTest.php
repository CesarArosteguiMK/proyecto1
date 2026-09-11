<?php

use PHPUnit\Framework\TestCase;
use Services\FadRrhhService;

/**
 * Contrato de seguridad para el relay de correo del colaborador.
 *
 * No usa transporte HTTP ni invoca FAD. El objetivo es impedir que el correo
 * real del colaborador se entregue al proveedor, sin perder la invitacion
 * inicial local ni cambiar el comportamiento del representante legal.
 */
final class FadRrhhCandidateRelayContractTest extends TestCase
{
    private const ENV_ENABLED = 'FAD_RRHH_CANDIDATE_RELAY_ENABLED';
    private const ENV_DOMAIN = 'FAD_RRHH_CANDIDATE_RELAY_DOMAIN';
    private const ENV_MAILBOX = 'FAD_RRHH_CANDIDATE_RELAY_MAILBOX';
    private const ENV_SECRET = 'FAD_RRHH_CANDIDATE_RELAY_SECRET';

    private string $service;
    private string $controller;
    private string $candidateModel;
    private string $employeeModel;
    private string $cron;
    private string $documentation;
    /** @var array<string,string|false> */
    private array $originalEnv = [];

    protected function setUp(): void
    {
        $this->service = (string) file_get_contents(__DIR__ . '/../services/FadRrhhService.php');
        $this->controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
        $this->candidateModel = (string) file_get_contents(__DIR__ . '/../models/FadRrhh.php');
        $this->employeeModel = (string) file_get_contents(__DIR__ . '/../models/FadRrhhPersona.php');
        $this->cron = (string) file_get_contents(__DIR__ . '/../cronjobs/sincronizar_contratos_fad_rrhh.php');
        $this->documentation = (string) file_get_contents(__DIR__ . '/../../docs/FAD_RRHH_INTEGRACION.md');
        foreach ([self::ENV_ENABLED, self::ENV_DOMAIN, self::ENV_MAILBOX, self::ENV_SECRET] as $name) {
            $this->originalEnv[$name] = getenv($name);
            putenv($name);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->originalEnv as $name => $value) {
            putenv($value === false ? $name : ($name . '=' . $value));
        }
    }

    public function testRelayEsOptInYFallaCerradoSiFaltaDominioOSecreto(): void
    {
        $service = new FadRrhhService();
        $enabled = new ReflectionMethod($service, 'candidateRelayEnabled');
        $enabled->setAccessible(true);
        $address = new ReflectionMethod($service, 'candidateRelayAddress');
        $address->setAccessible(true);

        putenv(self::ENV_ENABLED);
        self::assertFalse($enabled->invoke($service), 'El relay debe permanecer apagado si no se habilita expresamente.');

        putenv(self::ENV_ENABLED . '=1');
        putenv(self::ENV_DOMAIN);
        putenv(self::ENV_SECRET);

        $this->expectException(RuntimeException::class);
        $address->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 1);
    }

    public function testConfiguracionPublicaMantieneFlowReadyApagadoSinRelay(): void
    {
        putenv(self::ENV_ENABLED . '=1');
        putenv(self::ENV_DOMAIN);
        putenv(self::ENV_SECRET);

        $config = (new FadRrhhService())->configuracion();

        self::assertFalse($config['candidate_relay_ready']);
        self::assertFalse($config['flow_ready']);
        self::assertContains('candidate_relay', $config['flow_missing']);
        self::assertArrayNotHasKey('candidate_relay_secret', $config);
        self::assertArrayNotHasKey('candidate_relay_domain', $config);
    }

    /** @dataProvider configuracionRelayInvalidaProvider */
    public function testRelayRechazaConfiguracionInsegura(string $domain, string $secret): void
    {
        putenv(self::ENV_ENABLED . '=1');
        putenv(self::ENV_DOMAIN . '=' . $domain);
        putenv(self::ENV_SECRET . '=' . $secret);

        $service = new FadRrhhService();
        $address = new ReflectionMethod($service, 'candidateRelayAddress');
        $address->setAccessible(true);

        $this->expectException(RuntimeException::class);
        $address->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 1);
    }

    public function configuracionRelayInvalidaProvider(): array
    {
        return [
            'secreto corto' => ['relay-fad.maxikash.mx', 'corto'],
            'dominio con esquema' => ['https://relay-fad.maxikash.mx', str_repeat('s', 32)],
            'dominio con ruta' => ['relay-fad.maxikash.mx/buzon', str_repeat('s', 32)],
            'dominio con arroba' => ['capital.humano@maxikash.mx', str_repeat('s', 32)],
        ];
    }

    public function testMailboxGeneraPlusAddressingUnicoSinExponerAlColaborador(): void
    {
        putenv(self::ENV_ENABLED . '=1');
        putenv(self::ENV_DOMAIN . '=relay-fad.maxikash.mx');
        putenv(self::ENV_MAILBOX . '=capital.humano@maxikash.mx');
        putenv(self::ENV_SECRET . '=prueba-unitaria-relay-fad-32-bytes-minimo-2026');

        $service = new FadRrhhService();
        $address = new ReflectionMethod($service, 'candidateRelayAddress');
        $address->setAccessible(true);

        $first = $address->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 1);
        $same = $address->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 1);
        $otherCycle = $address->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 2);

        self::assertSame($first, $same);
        self::assertNotSame($first, $otherCycle);
        self::assertMatchesRegularExpression(
            '/^capital\.humano\+fad-[a-f0-9]{32}@maxikash\.mx$/',
            $first
        );
        [$local] = explode('@', $first, 2);
        self::assertLessThanOrEqual(64, strlen($local), 'El local-part resultante debe cumplir RFC 5321.');
        self::assertStringNotContainsString('246', $first);
    }

    /** @dataProvider mailboxRelayInvalidoProvider */
    public function testMailboxRechazaFormatoInseguro(string $mailbox): void
    {
        putenv(self::ENV_ENABLED . '=1');
        putenv(self::ENV_DOMAIN . '=relay-fad.maxikash.mx');
        putenv(self::ENV_MAILBOX . '=' . $mailbox);
        putenv(self::ENV_SECRET . '=prueba-unitaria-relay-fad-32-bytes-minimo-2026');

        $service = new FadRrhhService();
        $address = new ReflectionMethod($service, 'candidateRelayAddress');
        $address->setAccessible(true);

        $this->expectException(RuntimeException::class);
        $address->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 1);
    }

    public function mailboxRelayInvalidoProvider(): array
    {
        return [
            'no es correo' => ['capital.humano'],
            'ya contiene plus addressing' => ['capital.humano+otro@maxikash.mx'],
            'local no ASCII' => ['capital.húmano@maxikash.mx'],
            'dominio no ASCII' => ['capital.humano@máxikash.mx'],
            'local resultante excede 64 caracteres' => [str_repeat('a', 28) . '@maxikash.mx'],
        ];
    }

    public function testDomainPermaneceComoFallbackCuandoMailboxNoEstaConfigurado(): void
    {
        putenv(self::ENV_ENABLED . '=1');
        putenv(self::ENV_DOMAIN . '=relay-fad.maxikash.mx');
        putenv(self::ENV_MAILBOX);
        putenv(self::ENV_SECRET . '=prueba-unitaria-relay-fad-32-bytes-minimo-2026');

        $service = new FadRrhhService();
        $address = new ReflectionMethod($service, 'candidateRelayAddress');
        $address->setAccessible(true);

        $relay = $address->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 1);
        self::assertMatchesRegularExpression('/^fad-[a-f0-9]{32}@relay-fad\.maxikash\.mx$/', $relay);
    }

    /** @dataProvider creationFlowsProvider */
    public function testFailClosedOcurreAntesDeTokenCargaYCreacionRemota(
        string $start,
        string $end,
        string $contextRegistration = ''
    ): void {
        $method = $this->section($this->service, $start, $end);
        $relay = strpos($method, '$this->candidateRelayAddress(');
        self::assertNotFalse($relay, 'El flujo debe resolver y validar el relay antes de usar FAD.');

        foreach (['$this->token()', 'uploadDocument(', 'createRequisition('] as $remoteMarker) {
            $remote = strpos($method, $remoteMarker);
            self::assertNotFalse($remote, 'No se encontro la operacion remota: ' . $remoteMarker);
            self::assertLessThan(
                $remote,
                $relay,
                'La configuracion relay debe fallar antes de token, carga o creacion remota.'
            );
        }
    }

    public function testRelayEsDeterministaYUnicoPorSujetoYCicloSinPii(): void
    {
        putenv(self::ENV_ENABLED . '=1');
        putenv(self::ENV_DOMAIN . '=relay-fad.maxikash.mx');
        putenv(self::ENV_SECRET . '=prueba-unitaria-relay-fad-32-bytes-minimo-2026');

        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'candidateRelayAddress');
        $method->setAccessible(true);

        $first = $method->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 1);
        $same = $method->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 1);
        $otherCycle = $method->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 2);
        $otherSubject = $method->invoke($service, 'CANDIDATE', 247, 'AMIGO_GENERAL_NUEVO', 1);
        $employee = $method->invoke($service, 'EMPLOYEE', 246, 'AMIGO_ACTUALIZACION', 1);

        self::assertSame($first, $same, 'Reintentar el mismo ciclo debe resolver exactamente el mismo relay.');
        self::assertCount(4, array_unique([$first, $otherCycle, $otherSubject, $employee]));
        self::assertMatchesRegularExpression('/^fad-[a-f0-9]{32}@relay-fad\.maxikash\.mx$/', $first);
        self::assertStringNotContainsString('persona.real', $first);
        self::assertStringNotContainsString('246', $first, 'El alias no debe revelar el identificador interno sin proteccion.');

        putenv(self::ENV_SECRET . '=otro-secreto-unitario-relay-fad-32-bytes-minimo-2026');
        $otherSecret = $method->invoke($service, 'CANDIDATE', 246, 'AMIGO_GENERAL_NUEVO', 1);
        self::assertNotSame($first, $otherSecret, 'El alias debe ser un HMAC dependiente del secreto.');
    }

    /** @dataProvider creationFlowsProvider */
    public function testCorreoRealNuncaEntraAlPayloadFad(
        string $start,
        string $end,
        string $contextRegistration
    ): void {
        $method = $this->section($this->service, $start, $end);

        self::assertStringContainsString('$fadEmail = $this->candidateRelayAddress(', $method);
        self::assertStringContainsString("'email' => \$fadEmail", $method);
        self::assertStringContainsString("'companyEmail' => \$fadEmail", $method);
        self::assertStringNotContainsString("'email' => \$email", $method);
        self::assertStringNotContainsString("'companyEmail' => \$email", $method);
        self::assertStringContainsString($contextRegistration, $method);
        self::assertMatchesRegularExpression(
            '/' . preg_quote($contextRegistration, '/') . '[\s\S]{0,300}\$email/',
            $method,
            'El correo real solo debe persistirse localmente para la invitacion Sparta.'
        );
    }

    public function creationFlowsProvider(): array
    {
        return [
            'nuevo ingreso' => [
                'public function enviarContrato(',
                'public function enviarContratoPersona(',
                'FadRrhh::registrarContextoInvitacion(',
            ],
            'actualizacion' => [
                'public function enviarContratoPersona(',
                'public function sincronizar(',
                'FadRrhhPersona::registrarContextoInvitacion(',
            ],
        ];
    }

    public function testCorreoRealNoSePublicaEnEstadoFadNiEnResultadoDeInvitacion(): void
    {
        $publicRecord = $this->section(
            $this->service,
            'private function publicRecord(',
            'private function nextSteps('
        );
        self::assertStringNotContainsString('correo_firma_colaborador', $publicRecord);
        self::assertStringNotContainsString('relay_email', $publicRecord);

        $mailer = $this->section(
            $this->controller,
            'private function enviarLigasFirmaFadPorCorreo(',
            'private static function registrarVistaPreviaFad('
        );
        self::assertStringNotContainsString("'correo' => \$correo", $mailer);
        self::assertStringNotContainsString('error_log($correo', $mailer);
        self::assertStringNotContainsString('error_log($email', $mailer);
        self::assertStringNotContainsString('error_log($fadEmail', $this->service);
        self::assertStringNotContainsString('error_log($email', $this->service);
    }

    public function testAliasYCorreoRealSePersistenEnColumnasSeparadas(): void
    {
        foreach ([$this->candidateModel, $this->employeeModel] as $model) {
            self::assertStringContainsString('correo_fad_relay', $model);
            self::assertStringContainsString('correo_firma_colaborador', $model);
            self::assertMatchesRegularExpression(
                '/registrarContextoInvitacion\([\s\S]{0,300}\$correoFadRelay/',
                $model,
                'El contexto debe recibir el alias como dato separado del correo real.'
            );
            self::assertMatchesRegularExpression(
                '/correo_fad_relay[\s\S]{0,180}correo_firma_colaborador|correo_firma_colaborador[\s\S]{0,180}correo_fad_relay/',
                $model
            );
        }

        foreach ($this->creationFlowsProvider() as [$start, $end]) {
            $method = $this->section($this->service, $start, $end);
            self::assertStringContainsString('$fadEmail = $this->candidateRelayAddress(', $method);
            self::assertMatchesRegularExpression(
                '/registrarContextoInvitacion\([\s\S]{0,350}\$email[\s\S]{0,150}\$fadEmail/',
                $method,
                'El servicio debe persistir el correo real y el alias antes de continuar.'
            );
        }
    }

    public function testInvitacionLocalAutomaticaSeEmiteUnaSolaVezPorCiclo(): void
    {
        $candidateCreate = $this->section(
            $this->controller,
            'public function enviarContratoFadGenerado()',
            'public function datosActualizacionContratoFadPersona()'
        );
        $employeeCreate = $this->section(
            $this->controller,
            'public function enviarActualizacionContratoFadPersona()',
            'public function vincularSolicitudFad()'
        );
        self::assertSame(1, substr_count($candidateCreate, '$this->procesarEntregaAutomaticaLigaFad($data)'));
        self::assertSame(1, substr_count($employeeCreate, '$this->procesarEntregaAutomaticaLigaFad($result)'));

        foreach ([$this->candidateModel, $this->employeeModel] as $model) {
            self::assertStringContainsString('notificacion_firma_colaborador_en', $model);
            self::assertStringContainsString('registrarNotificacionFirmaInicial(', $model);
        }

        $mailer = $this->section(
            $this->controller,
            'private function enviarLigasFirmaFadPorCorreo(',
            'private static function registrarVistaPreviaFad('
        );
        self::assertStringContainsString("'SPARTA_RELAY'", $mailer);
        self::assertStringContainsString("['automatic_delivery']", $mailer);
        self::assertStringContainsString('notificacion_firma_colaborador_en', $mailer);
        self::assertStringContainsString('manual_resend', $mailer);
        self::assertStringContainsString('GET_LOCK(', $mailer);
        self::assertStringContainsString('coincideCicloActual(', $mailer);
        self::assertStringContainsString('registrarNotificacionFirmaInicial(', $mailer);
    }

    public function testInvitacionAutomaticaContieneSoloAlFirmanteDeTurno(): void
    {
        $mailer = $this->section(
            $this->controller,
            'private function enviarLigasFirmaFadPorCorreo(',
            'private function procesarEntregaAutomaticaLigaFad('
        );

        self::assertStringContainsString('$destinos[\'colaborador\']', $mailer);
        self::assertStringContainsString('$contexto[\'legal\']', $mailer);
        self::assertStringContainsString('ROL_LEGAL', $mailer);
        self::assertStringContainsString('$campoNotificacion', $mailer);

        foreach ($this->creationFlowsProvider() as [$start, $end]) {
            $method = $this->section($this->service, $start, $end);
            self::assertStringContainsString('$this->relayStateWithAutomaticContext(', $method);
        }

        $context = $this->section(
            $this->service,
            'private function relayStateWithAutomaticContext(',
            'private function positiveId('
        );
        self::assertStringContainsString('$role => $recipient', $context);
        self::assertStringContainsString("return 'legal'", $context);
        self::assertStringContainsString('$workerSigned', $context);
        self::assertStringContainsString('$legalSigned', $context);
        self::assertStringContainsString("'channel_owner' => 'SPARTA_RELAY'", $context);
        self::assertStringContainsString("'automatic_delivery' => true", $context);
    }

    public function testColaboradorSegundoSeEntregaTrasSincronizarSinDuplicar(): void
    {
        foreach ([
            ['public function sincronizarContratacionFad()', 'public function confirmarAltaNomina()'],
            ['public function sincronizarActualizacionContratoFadPersona()', 'public function previsualizarActualizacionContratoFadPersona()'],
        ] as [$start, $end]) {
            $sync = $this->section($this->controller, $start, $end);
            self::assertStringContainsString(
                '$this->procesarEntregaAutomaticaLigaFad(',
                $sync,
                'La sincronizacion debe intentar la entrega cuando FAD habilite la liga del segundo turno.'
            );
        }

        self::assertStringContainsString('entregarInvitacionFadCapitalHumano(', $this->cron);
        self::assertStringContainsString("'LEGAL_FIRST'", $this->service);
        self::assertStringContainsString("'pendiente_turno'", $this->controller);
        self::assertStringContainsString('notificacion_firma_colaborador_en', $this->controller);
    }

    public function testJuridicoSoloConservaNotificacionDelProveedorCuandoFirmaPrimero(): void
    {
        foreach ($this->creationFlowsProvider() as [$start, $end]) {
            $method = $this->section($this->service, $start, $end);
            self::assertStringContainsString("\$legalDelivery = \$this->qrDelivery(true, \$signingOrder === 'LEGAL_FIRST');", $method);
            self::assertStringContainsString("'notification' => \$legalDelivery['notification']", $method);
            self::assertStringContainsString('$this->legalPhone($legalSigner)', $method);
            self::assertStringNotContainsString('candidateRelayAddress(', $this->legalSignerSlice($method));
        }
    }

    public function testCierreLocalSoloNotificaCapitalHumanoYNoReenviaAlColaborador(): void
    {
        $completion = $this->section(
            $this->controller,
            'public function notificarFinalizacionFadCapitalHumano(',
            'private function procesarNotificacionFinalFad('
        );
        self::assertStringContainsString('$this->obtenerDestinatariosFinalizacionFad()', $completion);
        self::assertStringContainsString('Confirmacion final enviada solo a Capital Humano.', $completion);
        self::assertStringNotContainsString('correo_firma_colaborador', $completion);
        self::assertStringNotContainsString('signing_url', $completion);
        self::assertStringNotContainsString('enviarLigasFirmaFadPorCorreo', $completion);

        $service = new FadRrhhService();
        $delivery = new ReflectionMethod($service, 'qrDelivery');
        $delivery->setAccessible(true);
        self::assertFalse($delivery->invoke($service, false)['notification']);
        self::assertTrue($delivery->invoke($service, true)['notification']);
    }

    public function testDocumentacionNoPrometeCorregirSolicitudesHistoricas(): void
    {
        self::assertStringContainsString('dominio *catch-all*', $this->documentation);
        self::assertStringContainsString('exclusivamente a un buzón controlado por Capital Humano', $this->documentation);
        self::assertStringContainsString('Nunca debe reenviar', $this->documentation);
        self::assertStringContainsString('no se corrigen retroactivamente', $this->documentation);
        self::assertStringContainsString('mantener bloqueados los nuevos envíos', $this->documentation);
        self::assertStringContainsString('no se hace ninguna', $this->documentation);
        self::assertStringContainsString('petición de escritura a FAD', $this->documentation);
    }

    private function legalSignerSlice(string $method): string
    {
        $start = strpos($method, "'signerId' => \$legalSignerId");
        self::assertNotFalse($start, 'No se encontro el bloque del firmante legal.');
        return substr($method, (int) $start, 900);
    }

    private function section(string $source, string $startMarker, string $endMarker): string
    {
        $start = strpos($source, $startMarker);
        self::assertNotFalse($start, 'No se encontro el inicio: ' . $startMarker);
        $end = strpos($source, $endMarker, (int) $start + strlen($startMarker));
        self::assertNotFalse($end, 'No se encontro el final: ' . $endMarker);
        return substr($source, (int) $start, (int) $end - (int) $start);
    }
}
