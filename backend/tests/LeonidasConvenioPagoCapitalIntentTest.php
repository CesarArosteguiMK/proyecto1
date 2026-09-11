<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/services/LeonidasAgentService.php';

final class LeonidasConvenioPagoCapitalIntentTest extends TestCase
{
    private \Services\LeonidasAgentService $service;

    protected function setUp(): void
    {
        $this->service = new \Services\LeonidasAgentService();
    }

    private function invoke(string $method, array $arguments = [])
    {
        $reflection = new ReflectionClass($this->service);
        $privateMethod = $reflection->getMethod($method);
        $privateMethod->setAccessible(true);

        return $privateMethod->invokeArgs($this->service, $arguments);
    }

    public function testReconocePagoACapitalComoConvenioDeExcepcion(): void
    {
        $mensaje = 'Crea un convenio de pago a capital para el credito 2072686 con un pago de 500 pesos realizado el dia 15 de agosto del 2026.';
        $normalizado = $this->invoke('normalizar', [$mensaje]);

        self::assertTrue($this->invoke('solicitaConvenioExcepcion', [$normalizado]));
        self::assertSame([
            'id_credito' => 2072686,
            'fecha_pago' => '2026-08-15',
            'monto' => 500.0,
            'detalle' => 'Pago a capital',
        ], $this->invoke('extraerDatosConvenioExcepcion', [$mensaje]));
    }

    public function testNoConvierteUnConvenioOrdinarioEnExcepcion(): void
    {
        $mensaje = 'Crea un convenio para el credito 2072686 con las ofertas vigentes.';
        self::assertFalse($this->invoke(
            'solicitaConvenioExcepcion',
            [$this->invoke('normalizar', [$mensaje])]
        ));
    }

    public function testReconocePagoEspecialComoDetalleDelConvenio(): void
    {
        $mensaje = 'Ayúdame a crear un convenio de pago especial para el ID crédito 1444898 con un pago de 26926 pesos realizado el día 15 de agosto del 2026.';
        $normalizado = $this->invoke('normalizar', [$mensaje]);

        self::assertTrue($this->invoke('solicitaConvenioExcepcion', [$normalizado]));
        self::assertSame([
            'id_credito' => 1444898,
            'fecha_pago' => '2026-08-15',
            'monto' => 26926.0,
            'detalle' => 'Pago especial',
        ], $this->invoke('extraerDatosConvenioExcepcion', [$mensaje]));
    }

    public function testPreparaLaPropuestaSinCrearElConvenio(): void
    {
        $service = new \Services\LeonidasAgentService([
            'convenio_excepcion_preparar' => static fn(int $credito, string $fecha, float $monto): array => [
                'success' => true,
                'datos' => [
                    'id_credito' => $credito,
                    'cliente' => 'SAMANTA LIVIER MORALES RONQUILLO',
                    'producto' => 'Convenio Pago Mixto',
                    'fecha_pago' => $fecha,
                    'monto' => $monto,
                    'adeudo_s2' => 1398.00,
                    'descuento_monto' => 898.00,
                    'porcentaje_descuento' => 64.23,
                    'monto_adicional' => 0.0,
                    'status_credito_s2' => 'Activo',
                ],
            ],
            'convenio_asignacion_actual' => static fn(int $credito): array => [
                'id_persona' => 81,
                'id_celula' => 1,
                'nombre_completo' => 'Responsable de prueba',
            ],
        ]);

        $respuesta = $service->resolver(
            'Crea un convenio de pago a capital para el credito 2072686 con un pago de 500 pesos realizado el dia 15 de agosto del 2026.',
            '',
            ['actor_id' => 990001, 'permisos_agente' => ['convenio' => true]]
        );

        self::assertSame('agente_propuesta', $respuesta['tipo']);
        self::assertSame('convenio_crear_excepcion', $respuesta['propuesta_especificacion']['accion']);
        self::assertSame([
            'id_credito' => 2072686,
            'fecha_pago' => '2026-08-15',
            'monto' => 500.0,
            'detalle' => 'Pago a capital',
        ], $respuesta['propuesta_especificacion']['payload']);
        self::assertStringContainsString('Confirma para registrarlo', $respuesta['mensaje']);
    }
}
