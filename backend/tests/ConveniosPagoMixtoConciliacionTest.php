<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/core/Model.php';
require_once dirname(__DIR__) . '/models/Convenios.php';

final class ConveniosPagoMixtoConciliacionTest extends TestCase
{
    private function invokePrivate(string $metodo, array $argumentos = [])
    {
        $reflection = new ReflectionClass(\Models\Convenios::class);
        $method = $reflection->getMethod($metodo);
        $method->setAccessible(true);
        return $method->invokeArgs(null, $argumentos);
    }

    private function convenioExcepcion(): array
    {
        return [
            'nombre_producto' => 'Convenio Pago Mixto',
            'tipo_calendario' => 'libre',
        ];
    }

    private function cuotaExcepcion(): array
    {
        return [[
            'numero_semana' => 1,
            'fecha_pago' => '2026-08-09',
            'pago_semanal' => 3340.0,
            'capital' => 3340.0,
            'estatus_pago' => 'pendiente_conciliar',
            'comentario_gestor' => 'Convenio de excepción autorizado y registrado por Leónidas.',
        ]];
    }

    public function testIdentificaSolamenteLaExcepcionDeLeonidasDeUnaCuota(): void
    {
        self::assertTrue($this->invokePrivate(
            '_esPagoMixtoExcepcionLeonidas',
            [$this->convenioExcepcion(), $this->cuotaExcepcion()]
        ));

        $normal = $this->cuotaExcepcion();
        $normal[0]['comentario_gestor'] = 'Convenio capturado manualmente.';
        self::assertFalse($this->invokePrivate(
            '_esPagoMixtoExcepcionLeonidas',
            [$this->convenioExcepcion(), $normal]
        ));
    }

    public function testPriorizaElPagoUnicoConFechaYMontoExactos(): void
    {
        $pagos = [
            ['idPago' => 4800001, 'fechaValor' => '2026-08-02', 'montoPago' => 313.0],
            ['idPago' => 4800002, 'fechaValor' => '2026-08-05', 'montoPago' => 1000.0],
            ['idPago' => 4911117, 'fechaValor' => '2026-08-09', 'montoPago' => 3340.0],
        ];

        $mapa = $this->invokePrivate(
            '_mapearPagoExactoExcepcionLeonidas',
            [$pagos, $this->cuotaExcepcion()]
        );

        self::assertSame(4911117, $mapa['mapa'][1]);
        self::assertSame(3340.0, $mapa['montos'][1]);
        self::assertSame([], $mapa['secundarios']);
        self::assertSame(1, $mapa['coincidencias']);
    }

    public function testConciliaUnSobrepagoUnicoDeLaFechaAcordada(): void
    {
        $cuota = $this->cuotaExcepcion();
        $cuota[0]['fecha_pago'] = '2026-08-12';
        $cuota[0]['pago_semanal'] = 5200.0;
        $cuota[0]['capital'] = 5200.0;

        $mapa = $this->invokePrivate(
            '_mapearPagoExactoExcepcionLeonidas',
            [[[
                'idPago' => 4954530,
                'fechaValor' => '2026-08-12',
                'fechaDeposito' => '2026-08-12',
                'fechaRegistro' => '2026-08-12 21:07:04',
                'montoPago' => 5300.0,
                'numeroCuotaSemanal' => '95,96,97,98,99,100,101,102,103',
            ]], $cuota]
        );

        self::assertSame(4954530, $mapa['mapa'][1]);
        self::assertSame(5200.0, $mapa['montos'][1]);
        self::assertSame([], $mapa['secundarios']);
        self::assertSame(1, $mapa['coincidencias']);
    }

    public function testDesglosaPagoS2AplicadoYExcedenteEnConvenioDeExcepcion(): void
    {
        $cuota = $this->cuotaExcepcion();
        $cuota[0]['fecha_pago'] = '2026-08-12';
        $cuota[0]['pago_semanal'] = 5200.0;
        $cuota[0]['capital'] = 5200.0;

        $resultado = $this->invokePrivate(
            '_mapearPagoExactoExcepcionLeonidas',
            [[[
                'idPago' => 4954530,
                'fechaValor' => '2026-08-12',
                'montoPago' => 5300.0,
            ]], $cuota]
        );

        self::assertArrayHasKey('desglose', $resultado);
        self::assertCount(1, $resultado['desglose']);

        $pago = $resultado['desglose'][0];
        self::assertSame(4954530, $pago['idPago']);
        self::assertSame(5300.0, $pago['montoPago']);
        self::assertSame(5200.0, $pago['aplicadoConvenio']);
        self::assertSame(100.0, $pago['excedenteConvenio']);
        self::assertSame(
            [['numero_semana' => 1, 'monto_aplicado' => 5200.0]],
            $pago['aplicaciones']
        );
    }

    public function testDesglosaExcedenteSoloEnElPagoQueRebasaElTotalDelConvenio(): void
    {
        $amortizacion = [[
            'numero_semana' => 1,
            'fecha_pago' => '2026-08-12',
            'pago_semanal' => 12500.0,
            'capital' => 12500.0,
            'estatus_pago' => 'pendiente',
        ]];
        $pagos = [
            ['idPago' => 1, 'fechaValor' => '2026-08-10', 'montoPago' => 10000.0],
            ['idPago' => 2, 'fechaValor' => '2026-08-11', 'montoPago' => 1000.0],
            ['idPago' => 3, 'fechaValor' => '2026-08-12', 'montoPago' => 2000.0],
        ];

        $resultado = $this->invokePrivate('_mapearPagosS2Waterfall', [$pagos, $amortizacion]);

        self::assertArrayHasKey('desglose', $resultado);
        self::assertCount(3, $resultado['desglose']);
        $porId = array_column($resultado['desglose'], null, 'idPago');

        self::assertSame(10000.0, $porId[1]['montoPago']);
        self::assertSame(10000.0, $porId[1]['aplicadoConvenio']);
        self::assertSame(0.0, $porId[1]['excedenteConvenio']);
        self::assertSame(1000.0, $porId[2]['montoPago']);
        self::assertSame(1000.0, $porId[2]['aplicadoConvenio']);
        self::assertSame(0.0, $porId[2]['excedenteConvenio']);
        self::assertSame(2000.0, $porId[3]['montoPago']);
        self::assertSame(1500.0, $porId[3]['aplicadoConvenio']);
        self::assertSame(500.0, $porId[3]['excedenteConvenio']);
        self::assertSame(12500.0, array_sum(array_column($resultado['desglose'], 'aplicadoConvenio')));
        self::assertSame(500.0, array_sum(array_column($resultado['desglose'], 'excedenteConvenio')));
    }

    public function testDesglosaUnPagoMultiSemanaSinDuplicarExcedenteNiTomarPagosPosteriores(): void
    {
        $amortizacion = [
            [
                'numero_semana' => 1,
                'fecha_pago' => '2026-08-12',
                'pago_semanal' => 3000.0,
                'capital' => 3000.0,
                'estatus_pago' => 'pendiente',
            ],
            [
                'numero_semana' => 2,
                'fecha_pago' => '2026-08-19',
                'pago_semanal' => 3000.0,
                'capital' => 3000.0,
                'estatus_pago' => 'pendiente',
            ],
        ];
        $pagos = [
            ['idPago' => 10, 'fechaValor' => '2026-08-12', 'montoPago' => 7000.0],
            // El convenio ya quedo cubierto; este movimiento no debe atribuirse como excedente.
            ['idPago' => 11, 'fechaValor' => '2026-08-13', 'montoPago' => 2000.0],
        ];

        $resultado = $this->invokePrivate('_mapearPagosS2Waterfall', [$pagos, $amortizacion]);

        self::assertCount(1, $resultado['desglose']);
        $pago = $resultado['desglose'][0];
        self::assertSame(10, $pago['idPago']);
        self::assertSame(7000.0, $pago['montoPago']);
        self::assertSame(6000.0, $pago['aplicadoConvenio']);
        self::assertSame(1000.0, $pago['excedenteConvenio']);
        self::assertSame(
            [
                ['numero_semana' => 1, 'monto_aplicado' => 3000.0],
                ['numero_semana' => 2, 'monto_aplicado' => 3000.0],
            ],
            $pago['aplicaciones']
        );
        self::assertNotContains(11, array_column($resultado['desglose'], 'idPago'));

        $porPrimeraSemana = $this->invokePrivate(
            '_indexarDesglosePagosS2PorPrimeraSemana',
            [$resultado['desglose']]
        );
        self::assertSame([1], array_keys($porPrimeraSemana));
        self::assertSame(10, $porPrimeraSemana[1][0]['idPago']);
    }

    public function testLaConsultaRenderizaPagoAplicadoYExcedentePorSeparado(): void
    {
        $vista = file_get_contents(dirname(__DIR__) . '/views/convenios_consulta.php');

        self::assertIsString($vista);
        self::assertStringContainsString('fila.desglose_pagos_s2 || []', $vista);
        self::assertStringContainsString('Pago S2: <strong>', $vista);
        self::assertStringContainsString('Aplicado: <strong>', $vista);
        self::assertStringContainsString('Excedente: <strong>+', $vista);
        self::assertStringContainsString('body.dark-mode .convenio-pago-s2-excedente', $vista);
    }

    public function testNoConciliaUnPagoMenorAunqueSeaDeLaFechaAcordada(): void
    {
        $mapa = $this->invokePrivate(
            '_mapearPagoExactoExcepcionLeonidas',
            [[[
                'idPago' => 4911117,
                'fechaValor' => '2026-08-09',
                'montoPago' => 3339.98,
            ]], $this->cuotaExcepcion()]
        );

        self::assertSame([], $mapa['mapa']);
        self::assertSame(0, $mapa['coincidencias']);
    }

    public function testNoCombinaPagosDeOtrosDiasAunqueCompletenElMonto(): void
    {
        $pagos = [
            ['idPago' => 4800001, 'fechaValor' => '2026-08-02', 'montoPago' => 313.0],
            ['idPago' => 4800002, 'fechaValor' => '2026-08-05', 'montoPago' => 1000.0],
            ['idPago' => 4911117, 'fechaValor' => '2026-08-09', 'montoPago' => 2027.0],
        ];

        $mapa = $this->invokePrivate(
            '_mapearPagoExactoExcepcionLeonidas',
            [$pagos, $this->cuotaExcepcion()]
        );

        self::assertSame([], $mapa['mapa']);
        self::assertSame(0, $mapa['coincidencias']);
    }

    public function testDosPagosExactosSeConsideranAmbiguos(): void
    {
        $pagos = [
            ['idPago' => 4911117, 'fechaValor' => '2026-08-09', 'montoPago' => 3340.0],
            ['idPago' => 4911118, 'fechaValor' => '2026-08-09', 'montoPago' => 3340.0],
        ];

        $mapa = $this->invokePrivate(
            '_mapearPagoExactoExcepcionLeonidas',
            [$pagos, $this->cuotaExcepcion()]
        );

        self::assertSame([], $mapa['mapa']);
        self::assertSame(2, $mapa['coincidencias']);
    }

    public function testElWaterfallNormalPermaneceSinCambios(): void
    {
        $pagos = [
            ['idPago' => 1, 'fechaValor' => '2026-08-02', 'montoPago' => 313.0],
            ['idPago' => 2, 'fechaValor' => '2026-08-05', 'montoPago' => 1000.0],
            ['idPago' => 3, 'fechaValor' => '2026-08-09', 'montoPago' => 3340.0],
        ];

        $mapa = $this->invokePrivate('_mapearPagosS2Waterfall', [$pagos, $this->cuotaExcepcion()]);

        self::assertSame(1, $mapa['mapa'][1]);
        self::assertSame(313.0, $mapa['montos'][1]);
        self::assertSame(3027.0, array_sum(array_column($mapa['secundarios'][1], 'montoPago')));
    }

    public function testConservaElOrigenLeonidasAlAgregarComentario(): void
    {
        $actual = $this->cuotaExcepcion()[0]['comentario_gestor'];
        $comentario = $this->invokePrivate(
            '_comentarioGestorPreservandoOrigenLeonidas',
            [$actual, 'Comprobante revisado por el gestor.']
        );

        self::assertStringStartsWith($actual, $comentario);
        self::assertStringContainsString('Comprobante revisado por el gestor.', $comentario);
        self::assertSame(
            'Comentario normal.',
            $this->invokePrivate(
                '_comentarioGestorPreservandoOrigenLeonidas',
                ['Texto anterior sin marcador.', 'Comentario normal.']
            )
        );
    }

    public function testIndexaElPagoAunqueS2NoDevuelvaNumeroDeCuota(): void
    {
        $indices = $this->invokePrivate('_indexarPagosS2Movil', [[[
            'idPago' => 4911117,
            'fechaValor' => '2026-08-09',
            'montoPago' => 3340.0,
            'capital' => 3136.18,
        ]]]);

        self::assertSame([], $indices['indexado']);
        self::assertSame('2026-08-09', $indices['porIdPago'][4911117]['fechaValor']);
        self::assertSame(3340.0, $indices['porIdPago'][4911117]['montoPago']);
    }
}
