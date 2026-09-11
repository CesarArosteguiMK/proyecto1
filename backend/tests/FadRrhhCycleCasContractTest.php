<?php

use PHPUnit\Framework\TestCase;
use Models\FadRrhh;
use Models\FadRrhhPersona;
use Services\FadRrhhService;

require_once __DIR__ . '/../models/FadRrhh.php';
require_once __DIR__ . '/../models/FadRrhhPersona.php';
require_once __DIR__ . '/../services/FadRrhhPortalClient.php';
require_once __DIR__ . '/../services/FadRrhhTemplateCatalog.php';
require_once __DIR__ . '/../services/FadRrhhService.php';

/**
 * Contratos de concurrencia del flujo FAD RRHH.
 *
 * Estas pruebas no abren conexiones ni llaman a FAD. Verifican que una
 * respuesta tardia del ciclo N nunca pueda escribir sobre el ciclo N+1.
 */
final class FadRrhhCycleCasContractTest extends TestCase
{
    private string $controllerSource;
    private string $cronSource;

    protected function setUp(): void
    {
        $this->controllerSource = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
        $this->cronSource = (string) file_get_contents(
            __DIR__ . '/../cronjobs/sincronizar_contratos_fad_rrhh.php'
        );
    }

    /** @dataProvider modelosCasProvider */
    public function testCasExigeJuntosCicloYFolioYComparaAmbos(
        string $modelClass,
        array $matchingRecord
    ): void {
        $builder = new ReflectionMethod($modelClass, 'casSincronizacion');
        $builder->setAccessible(true);
        $cas = $builder->invoke(null, 7, 'req-ciclo-7');

        self::assertSame(
            ' AND ciclo = :expected_cycle AND requisition_id = :expected_requisition_id',
            $cas['sql']
        );
        self::assertSame(7, $cas['params']['expected_cycle']);
        self::assertSame('req-ciclo-7', $cas['params']['expected_requisition_id']);

        $matches = new ReflectionMethod($modelClass, 'registroCoincideCas');
        $matches->setAccessible(true);
        self::assertTrue($matches->invoke(null, $matchingRecord, 7, 'req-ciclo-7'));
        self::assertFalse($matches->invoke(null, $matchingRecord, 8, 'req-ciclo-7'));
        self::assertFalse($matches->invoke(null, $matchingRecord, 7, 'req-otro'));
        self::assertFalse($matches->invoke(null, null, 7, 'req-ciclo-7'));
    }

    /** @dataProvider modelosCasProvider */
    public function testCasRechazaUnaExpectativaParcial(
        string $modelClass,
        array $matchingRecord
    ): void {
        unset($matchingRecord);
        $builder = new ReflectionMethod($modelClass, 'casSincronizacion');
        $builder->setAccessible(true);

        try {
            $builder->invoke(null, 7, null);
            self::fail('No debe aceptarse ciclo sin requisition_id.');
        } catch (ReflectionException $e) {
            throw $e;
        } catch (Throwable $e) {
            self::assertInstanceOf(InvalidArgumentException::class, $e->getPrevious() ?? $e);
        }

        try {
            $builder->invoke(null, null, 'req-ciclo-7');
            self::fail('No debe aceptarse requisition_id sin ciclo.');
        } catch (ReflectionException $e) {
            throw $e;
        } catch (Throwable $e) {
            self::assertInstanceOf(InvalidArgumentException::class, $e->getPrevious() ?? $e);
        }
    }

    /** @dataProvider escriturasCasProvider */
    public function testTodaEscrituraDeSincronizacionAplicaCas(
        string $modelClass,
        string $methodName,
        bool $mustAssertCurrent
    ): void {
        $method = new ReflectionMethod($modelClass, $methodName);
        $parameters = array_map(
            static fn(ReflectionParameter $parameter): string => $parameter->getName(),
            $method->getParameters()
        );
        $source = $this->reflectionMethodSource($method);

        self::assertContains('expectedCycle', $parameters, $modelClass . '::' . $methodName);
        self::assertContains('expectedRequisitionId', $parameters, $modelClass . '::' . $methodName);
        self::assertStringContainsString('casSincronizacion(', $source);
        self::assertStringContainsString('{$cas[\'sql\']}', $source);
        if ($mustAssertCurrent) {
            self::assertStringContainsString('asegurarCasActual(', $source);
        }
    }

    /** @dataProvider modelosVinculacionProvider */
    public function testVinculacionManualSoloAceptaBorradorSinFolio(
        string $modelClass
    ): void {
        $method = new ReflectionMethod($modelClass, 'vincularSolicitud');
        $source = $this->reflectionMethodSource($method);
        $parameters = array_map(
            static fn(ReflectionParameter $parameter): string => $parameter->getName(),
            $method->getParameters()
        );

        self::assertContains('expectedCycle', $parameters);
        self::assertStringContainsString('beginTransaction()', $source);
        self::assertStringContainsString('FOR UPDATE', $source);
        self::assertStringContainsString('self::STATUS_DRAFT', $source);
        self::assertStringContainsString("['requisition_id']", $source);
        self::assertStringContainsString('AND ciclo = :ciclo AND estatus = :borrador', $source);
        self::assertStringContainsString("AND (requisition_id IS NULL OR requisition_id = '')", $source);
        self::assertStringNotContainsString('self::preparar(', $source);
    }

    public function testServicioDescartaSincronizacionTardiaDeCandidato(): void
    {
        $source = $this->reflectionMethodSource(new ReflectionMethod(FadRrhhService::class, 'sincronizar'));
        $snapshot = strpos($source, '$expectedCycle =');
        $network = strpos($source, 'getRequisitionInfo(');

        self::assertNotFalse($snapshot);
        self::assertNotFalse($network);
        self::assertLessThan($network, $snapshot, 'El ciclo debe capturarse antes de consultar FAD.');
        self::assertStringContainsString('assertCandidateSyncActual(', $source);
        self::assertMatchesRegularExpression(
            '/FadRrhh::actualizarEstado\([\s\S]*?\$expectedCycle,\s*\$requisitionId\s*\)/',
            $source
        );
        self::assertStringContainsString('(int) $e->getCode() === 40901', $source);
        self::assertStringContainsString('discardedSyncState(', $source);
    }

    public function testServicioDescartaSincronizacionTardiaDeColaboradorYEvidencias(): void
    {
        $sync = $this->reflectionMethodSource(new ReflectionMethod(FadRrhhService::class, 'sincronizarPersona'));
        $evidence = $this->reflectionMethodSource(
            new ReflectionMethod(FadRrhhService::class, 'sincronizarEvidenciasPersona')
        );
        $snapshot = strpos($sync, '$expectedCycle =');
        $network = strpos($sync, 'getRequisitionInfo(');

        self::assertNotFalse($snapshot);
        self::assertNotFalse($network);
        self::assertLessThan($network, $snapshot, 'El ciclo debe capturarse antes de consultar FAD.');
        self::assertStringContainsString('assertPersonaSyncActual(', $sync);
        self::assertMatchesRegularExpression(
            '/FadRrhhPersona::actualizarEstado\([\s\S]*?\$expectedCycle,\s*\$requisitionId\s*\)/',
            $sync
        );
        self::assertStringContainsString('(int) $e->getCode() === 40901', $sync);
        self::assertStringContainsString('discardedSyncState(', $sync);

        self::assertStringContainsString('assertPersonaSyncActual(', $evidence);
        self::assertMatchesRegularExpression(
            '/FadRrhhPersona::registrarEvidencias\([\s\S]*?\$expectedCycle,\s*\$expectedRequisitionId\s*\)/',
            $evidence
        );
    }

    public function testEstadoDeSincronizacionDescartadaConservaElCicloActual(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'discardedSyncState');
        $method->setAccessible(true);
        $state = $method->invoke($service, [
            'id_persona' => 42,
            'ciclo' => 9,
            'requisition_id' => 'req-actual-9',
            'estatus' => FadRrhhPersona::STATUS_PENDING,
        ]);

        self::assertTrue($state['sincronizacion_descartada']);
        self::assertSame(9, $state['solicitud']['ciclo']);
        self::assertSame('req-actual-9', $state['solicitud']['requisition_id']);
        self::assertStringContainsString('ciclo FAD anterior', $state['mensaje_sincronizacion']);
    }

    public function testReenvioManualRevalidaElCicloAntesDeEnviarYMarcaConCas(): void
    {
        $source = $this->sourceSection(
            $this->controllerSource,
            'private function enviarLigasFirmaFadPorCorreo(array &$resultado): array',
            'private static function registrarVistaPreviaFad('
        );

        self::assertStringContainsString('$contexto[\'ciclo\']', $source);
        self::assertStringContainsString('$contexto[\'requisition_id\']', $source);
        self::assertStringContainsString('coincideCicloActual(', $source);
        self::assertStringContainsString('$contextoSigueActual()', $source);
        self::assertStringContainsString('FadRrhh::registrarNotificacionFirmaInicial(', $source);
        self::assertStringContainsString('FadRrhhPersona::registrarNotificacionFirmaInicial(', $source);
        self::assertMatchesRegularExpression(
            '/registrarNotificacionFirmaInicial\([\s\S]*?\$expectedCycle,\s*\$expectedRequisitionId\s*\)/',
            $source
        );

        $guard = strpos($source, 'if (!$contextoSigueActual())');
        $mail = strpos($source, '$this->enviarCorreo(');
        self::assertNotFalse($guard);
        self::assertNotFalse($mail);
        self::assertLessThan($mail, $guard, 'La vigencia debe comprobarse antes de enviar el correo.');
    }

    public function testNotificacionFinalControladorRevalidaYMarcaElMismoCiclo(): void
    {
        $source = $this->sourceSection(
            $this->controllerSource,
            'private function procesarNotificacionFinalFad(',
            '/** @return string Ruta temporal del XLSX;'
        );

        self::assertStringContainsString('$solicitud[\'ciclo\']', $source);
        self::assertStringContainsString('$solicitud[\'requisition_id\']', $source);
        self::assertStringContainsString('FadRrhh::coincideCicloActual(', $source);
        self::assertStringContainsString('FadRrhhPersona::coincideCicloActual(', $source);
        self::assertMatchesRegularExpression(
            '/registrarNotificacionRrhh\([\s\S]*?\$expectedCycle,\s*\$expectedRequisitionId\s*\)/',
            $source
        );

        $guard = strpos($source, 'coincideCicloActual(');
        $mail = strpos($source, '$this->notificarFinalizacionFadCapitalHumano(');
        self::assertNotFalse($guard);
        self::assertNotFalse($mail);
        self::assertLessThan($mail, $guard, 'El ciclo debe revalidarse antes del aviso final.');
    }

    public function testCronRevalidaCadaCicloAntesDelAvisoFinal(): void
    {
        foreach ([
            'FadRrhh::coincideCicloActual(',
            'FadRrhhPersona::coincideCicloActual(',
            'FadRrhh::registrarNotificacionRrhh(',
            'FadRrhhPersona::registrarNotificacionRrhh(',
            '$expectedCycle',
            '$expectedRequisitionId',
        ] as $expected) {
            self::assertStringContainsString($expected, $this->cronSource);
        }
        self::assertGreaterThanOrEqual(2, substr_count($this->cronSource, 'coincideCicloActual('));
        self::assertGreaterThanOrEqual(2, substr_count($this->cronSource, '$expectedCycle'));
        self::assertGreaterThanOrEqual(2, substr_count($this->cronSource, '$expectedRequisitionId'));
    }

    public function testControladorPasaElCicloEsperadoAlVincular(): void
    {
        $source = $this->sourceSection(
            $this->controllerSource,
            'public function vincularSolicitudFad()',
            '/** Prueba autenticaci'
        );

        self::assertStringContainsString('$body[\'ciclo\']', $source);
        self::assertStringContainsString(
            'isset($body[\'ciclo\']) ? (int) $body[\'ciclo\'] : null',
            $source
        );
    }

    public function modelosCasProvider(): array
    {
        return [
            'candidato' => [FadRrhh::class, [
                'ciclo' => 7,
                'requisition_id' => 'req-ciclo-7',
            ]],
            'colaborador' => [FadRrhhPersona::class, [
                'ciclo' => 7,
                'requisition_id' => 'req-ciclo-7',
            ]],
        ];
    }

    public function escriturasCasProvider(): array
    {
        return [
            'candidato contexto de firma' => [FadRrhh::class, 'guardarContextoFirma', true],
            'candidato estado' => [FadRrhh::class, 'actualizarEstado', true],
            'candidato aviso final' => [FadRrhh::class, 'registrarNotificacionRrhh', false],
            'candidato aviso inicial' => [FadRrhh::class, 'registrarNotificacionFirmaInicial', false],
            'colaborador contexto de firma' => [FadRrhhPersona::class, 'guardarContextoFirma', true],
            'colaborador estado' => [FadRrhhPersona::class, 'actualizarEstado', true],
            'colaborador evidencias' => [FadRrhhPersona::class, 'registrarEvidencias', true],
            'colaborador aviso final' => [FadRrhhPersona::class, 'registrarNotificacionRrhh', false],
            'colaborador aviso inicial' => [FadRrhhPersona::class, 'registrarNotificacionFirmaInicial', false],
        ];
    }

    public function modelosVinculacionProvider(): array
    {
        return [
            'candidato' => [FadRrhh::class],
            'colaborador' => [FadRrhhPersona::class],
        ];
    }

    private function reflectionMethodSource(ReflectionMethod $method): string
    {
        $file = (string) $method->getFileName();
        $lines = file($file);
        self::assertIsArray($lines, 'No se pudo leer ' . $file);
        return implode('', array_slice(
            $lines,
            $method->getStartLine() - 1,
            $method->getEndLine() - $method->getStartLine() + 1
        ));
    }

    private function sourceSection(string $source, string $startMarker, string $endMarker): string
    {
        $start = strpos($source, $startMarker);
        self::assertNotFalse($start, 'No se encontro el inicio: ' . $startMarker);
        $end = strpos($source, $endMarker, (int) $start + strlen($startMarker));
        self::assertNotFalse($end, 'No se encontro el final: ' . $endMarker);
        return substr($source, (int) $start, (int) $end - (int) $start);
    }
}
