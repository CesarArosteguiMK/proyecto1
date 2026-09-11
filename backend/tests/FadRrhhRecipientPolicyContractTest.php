<?php

use PHPUnit\Framework\TestCase;
use Services\FadRrhhService;

/**
 * Contrato de destinatarios del flujo FAD RRHH.
 *
 * Estas pruebas no llaman al proveedor ni envian correos. Protegen los canales
 * de invitacion y el aviso interno que se genera al concluir las dos firmas.
 * No afirman que notification/sendSMS controlen la copia final del proveedor.
 */
final class FadRrhhRecipientPolicyContractTest extends TestCase
{
    private string $service;
    private string $controller;
    private string $cron;
    private string $storage;

    protected function setUp(): void
    {
        $this->service = (string) file_get_contents(__DIR__ . '/../services/FadRrhhService.php');
        $this->controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
        $this->cron = (string) file_get_contents(__DIR__ . '/../cronjobs/sincronizar_contratos_fad_rrhh.php');
        $this->storage = (string) file_get_contents(__DIR__ . '/../services/RrhhSignedContractStorage.php');
    }

    public function testProveedorConservaCanalInicialDelColaborador(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'qrDelivery');
        $method->setAccessible(true);

        $collaborator = $method->invoke($service, false);

        self::assertTrue(
            $collaborator['sendSMS'],
            'FAD exige un canal inicial habilitado para entregar la invitacion o QR al colaborador.'
        );
        self::assertFalse(
            $collaborator['notification'],
            'La notificacion se desactiva como canal inicial; este valor no garantiza excluir la copia final.'
        );

        $collaboratorSecond = $method->invoke($service, false, false);
        self::assertTrue($collaboratorSecond['notification']);
        self::assertFalse(
            $collaboratorSecond['sendSMS'],
            'El colaborador segundo no debe recibir SMS antes de que Juridico firme; la notificacion llega al alias protegido.'
        );
    }

    public function testJuridicoRecibeCorreoDelProveedorSoloCuandoFirmaPrimero(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'qrDelivery');
        $method->setAccessible(true);

        $legal = $method->invoke($service, true, true);

        self::assertTrue(
            $legal['notification'],
            'Juridico debe conservar la notificacion de invitacion de FAD.'
        );
        self::assertFalse(
            $legal['sendSMS'],
            'No debe agregarse un SMS redundante a la responsable legal.'
        );

        $legalSecond = $method->invoke($service, true, false);
        self::assertFalse(
            $legalSecond['notification'],
            'Juridico no debe recibir una invitacion inicial por correo mientras el colaborador no firme.'
        );
        self::assertTrue($legalSecond['sendSMS']);
    }

    /** @dataProvider flujosQueCreanSolicitudProvider */
    public function testCadaSolicitudAplicaLaPoliticaAlFirmanteCorrecto(string $start, string $end): void
    {
        $method = $this->section($this->service, $start, $end);

        self::assertStringContainsString("\$workerDelivery = \$this->qrDelivery(false, \$signingOrder === 'WORKER_FIRST');", $method);
        self::assertStringContainsString("\$legalDelivery = \$this->qrDelivery(true, \$signingOrder === 'LEGAL_FIRST');", $method);
        self::assertStringContainsString("'notification' => \$workerDelivery['notification']", $method);
        self::assertStringContainsString("'sendSMS' => \$workerDelivery['sendSMS']", $method);
        self::assertStringContainsString("'notification' => \$legalDelivery['notification']", $method);
        self::assertStringContainsString("'sendSMS' => \$legalDelivery['sendSMS']", $method);
    }

    public function flujosQueCreanSolicitudProvider(): array
    {
        return [
            'nuevo ingreso' => ['public function enviarContrato(', 'public function enviarContratoPersona('],
            'actualizacion de colaborador' => ['public function enviarContratoPersona(', 'public function sincronizar('],
        ];
    }

    public function testCierreLocalSeDirigeSoloACapitalHumanoSinAdjuntarElContrato(): void
    {
        $method = $this->section(
            $this->controller,
            'public function notificarFinalizacionFadCapitalHumano(',
            'private function procesarNotificacionFinalFad('
        );

        self::assertStringContainsString("getenv('FAD_RRHH_COMPLETION_RECIPIENTS')", $this->controller);
        self::assertStringContainsString('$destinatarios = $this->obtenerDestinatariosFinalizacionFad();', $method);
        self::assertStringContainsString('foreach ($destinatarios as $correo)', $method);
        self::assertStringContainsString('Contrato FAD firmado por todas las partes', $method);
        self::assertStringContainsString('Confirmacion final enviada solo a Capital Humano.', $method);
        self::assertStringNotContainsString('correo_firma_colaborador', $method);
        self::assertStringNotContainsString('signing_url', $method);
        self::assertStringNotContainsString('legal_signing_url', $method);
        self::assertStringNotContainsString('pdf_firmado_ruta', $method);
        self::assertStringNotContainsString('addAttachment', $method);
    }

    public function testTareaDeCierreNotificaCapitalHumanoEnAmbosAlcances(): void
    {
        self::assertSame(
            2,
            substr_count($this->cron, 'notificarFinalizacionFadCapitalHumano(['),
            'La tarea debe cubrir tanto candidatos como colaboradores activos.'
        );
        self::assertStringContainsString("'tipo' => 'CANDIDATE'", $this->cron);
        self::assertStringContainsString("'tipo' => 'EMPLOYEE'", $this->cron);
        self::assertGreaterThanOrEqual(2, substr_count($this->cron, "STATUS_SIGNED"));
        self::assertStringContainsString('FadRrhh::registrarNotificacionRrhh(', $this->cron);
        self::assertStringContainsString('FadRrhhPersona::registrarNotificacionRrhh(', $this->cron);
    }

    public function testContratoFirmadoSeGuardaEnExpedienteAntesDelAvisoFinal(): void
    {
        $candidateSync = $this->section(
            $this->service,
            'public function sincronizar(int $idCandidato',
            'public function sincronizarPersona('
        );
        self::assertStringContainsString('/manifest/complete-embedded-v3.pdf', $candidateSync);
        self::assertStringContainsString('Candidatos::guardarContratoFirmadoFadUnaVez(', $candidateSync);
        self::assertStringContainsString("['notificacion_rrhh_pendiente']", $candidateSync);
        self::assertTrue(
            strpos($candidateSync, 'Candidatos::guardarContratoFirmadoFadUnaVez(')
                < strpos($candidateSync, "['notificacion_rrhh_pendiente']"),
            'El PDF del candidato debe quedar registrado antes de habilitar el aviso a Capital Humano.'
        );

        $employeeSync = $this->section(
            $this->service,
            'public function sincronizarPersona(',
            'private function sincronizarEvidenciasPersona('
        );
        self::assertStringContainsString('(new RrhhSignedContractStorage())->store(', $employeeSync);
        self::assertStringContainsString("['notificacion_rrhh_pendiente']", $employeeSync);
        self::assertTrue(
            strpos($employeeSync, '(new RrhhSignedContractStorage())->store(')
                < strpos($employeeSync, "['notificacion_rrhh_pendiente']"),
            'El contrato sensible del colaborador debe resguardarse antes del aviso de cierre.'
        );

        self::assertStringContainsString('public const DOCUMENT_TYPE_ID = 28;', $this->storage);
        self::assertStringContainsString("public const DOCUMENT_TYPE_NAME = 'Contrato firmado';", $this->storage);
        self::assertStringContainsString("openssl_encrypt(\$plain, 'aes-256-gcm'", $this->storage);
        self::assertStringContainsString('registrarAuditoriaDocumentoSensible([', $this->storage);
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
