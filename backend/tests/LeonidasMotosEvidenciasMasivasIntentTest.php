<?php

require_once dirname(__DIR__) . '/services/LeonidasMotosAdjudicadasService.php';

use PHPUnit\Framework\TestCase;
use Services\LeonidasMotosAdjudicadasService;

final class LeonidasMotosEvidenciasMasivasFake extends LeonidasMotosAdjudicadasService
{
    public array $acciones = [];

    public function ejecutar(string $accion, array $payload, array $contexto): array
    {
        $this->acciones[] = [$accion, (int) ($payload['id_credito'] ?? 0)];
        if ((int) ($payload['id_credito'] ?? 0) === 1444898) {
            throw new RuntimeException('La operación cambió después de la vista previa.');
        }
        return ['tipo' => 'agente_ejecutado'];
    }
}

final class LeonidasMotosEvidenciasMasivasSinOperacionFake extends LeonidasMotosAdjudicadasService
{
    public function diagnosticar(int $idCredito): array
    {
        return [
            'id_credito' => $idCredito,
            'operacion' => null,
            'asignacion_local' => null,
            'legacy' => [
                'disponible' => true,
                'tasks' => [],
                'motos_task' => [
                    'task_id' => 88001,
                    'campaign_id' => 72,
                    'client_name' => 'CLIENTE PRUEBA',
                    'task_status' => 'active',
                ],
                'otra_task_activa' => null,
            ],
        ];
    }
}

final class LeonidasMotosEvidenciasMasivasIntentTest extends TestCase
{
    private LeonidasMotosAdjudicadasService $service;

    protected function setUp(): void
    {
        $reflection = new ReflectionClass(LeonidasMotosAdjudicadasService::class);
        $this->service = $reflection->newInstanceWithoutConstructor();
    }

    public function testReconoceVariosCreditosSinDuplicarlos(): void
    {
        self::assertSame(
            [910120, 1444898, 2032447],
            $this->invoke('extraerCreditos', [
                'Mueve los créditos 910120, 1444898 y 2032447; 910120 no debe repetirse, a Evidencias.',
            ])
        );
    }

    public function testRegistraLaAccionMasivaComoConfirmable(): void
    {
        self::assertTrue(
            LeonidasMotosAdjudicadasService::puedeEjecutar(
                LeonidasMotosAdjudicadasService::ACTION_MOVER_EVIDENCIAS_MASIVO
            )
        );
    }

    public function testElLoteContinuaCuandoUnCreditoNoPuedeMoverse(): void
    {
        $reflection = new ReflectionClass(LeonidasMotosEvidenciasMasivasFake::class);
        /** @var LeonidasMotosEvidenciasMasivasFake $service */
        $service = $reflection->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(LeonidasMotosAdjudicadasService::class, 'ejecutarMovimientoEvidenciasMasivo');
        $method->setAccessible(true);

        $resultado = $method->invoke($service, [
            'creditos' => [
                ['id_credito' => 910120, 'modo' => 'normal'],
                ['id_credito' => 1444898, 'modo' => 'forzar'],
                ['id_credito' => 2032447, 'modo' => 'normal'],
            ],
        ], ['permisos_agente' => ['motos' => true]]);

        self::assertSame('agente_ejecutado', $resultado['tipo']);
        self::assertSame([910120, 2032447], $resultado['ejecucion']['movidos']);
        self::assertCount(1, $resultado['ejecucion']['errores']);
        self::assertSame([
            [LeonidasMotosAdjudicadasService::ACTION_ENVIAR_EVIDENCIAS, 910120],
            [LeonidasMotosAdjudicadasService::ACTION_FORZAR_EVIDENCIAS, 1444898],
            [LeonidasMotosAdjudicadasService::ACTION_ENVIAR_EVIDENCIAS, 2032447],
        ], $service->acciones);
    }

    public function testLotePuedePrepararCreacionSeguraDeOperacionLocal(): void
    {
        $reflection = new ReflectionClass(LeonidasMotosEvidenciasMasivasSinOperacionFake::class);
        /** @var LeonidasMotosEvidenciasMasivasSinOperacionFake $service */
        $service = $reflection->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(LeonidasMotosAdjudicadasService::class, 'resolverMovimientoEvidenciasMasivo');
        $method->setAccessible(true);

        $resultado = $method->invoke($service, [2047946], [
            'permisos_agente' => [
                'motos' => true,
                'motos_override_estatus' => true,
            ],
        ]);

        self::assertSame('agente_propuesta', $resultado['tipo']);
        $credito = $resultado['propuesta_especificacion']['payload']['creditos'][0];
        self::assertSame('crear', $credito['modo']);
        self::assertTrue($credito['crear_operacion_local']);
        self::assertSame(88001, $credito['legacy_task_id_fuente']);
        self::assertSame(72, $credito['legacy_campaign_id_fuente']);
        self::assertStringContainsString('crear su operación local', $resultado['mensaje']);
    }

    public function testEjecutorMasivoTrataCrearComoMovimientoForzadoConfirmado(): void
    {
        $reflection = new ReflectionClass(LeonidasMotosEvidenciasMasivasFake::class);
        /** @var LeonidasMotosEvidenciasMasivasFake $service */
        $service = $reflection->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(LeonidasMotosAdjudicadasService::class, 'ejecutarMovimientoEvidenciasMasivo');
        $method->setAccessible(true);

        $resultado = $method->invoke($service, [
            'creditos' => [[
                'id_credito' => 2047946,
                'modo' => 'crear',
                'crear_operacion_local' => true,
            ]],
        ], ['permisos_agente' => ['motos' => true, 'motos_override_estatus' => true]]);

        self::assertSame([2047946], $resultado['ejecucion']['movidos']);
        self::assertSame([
            [LeonidasMotosAdjudicadasService::ACTION_FORZAR_EVIDENCIAS, 2047946],
        ], $service->acciones);
    }

    private function invoke(string $method, array $arguments)
    {
        $reflection = new ReflectionClass($this->service);
        $privateMethod = $reflection->getMethod($method);
        $privateMethod->setAccessible(true);

        return $privateMethod->invokeArgs($this->service, $arguments);
    }
}
