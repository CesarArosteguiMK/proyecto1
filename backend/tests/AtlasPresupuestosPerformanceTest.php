<?php

use PHPUnit\Framework\TestCase;

final class AtlasPresupuestosPerformanceTest extends TestCase
{
    private string $index;
    private string $controller;
    private string $model;
    private string $view;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 2);
        $backend = dirname(__DIR__);
        $this->index = (string)file_get_contents($root . '/public/index.php');
        $this->controller = (string)file_get_contents($backend . '/controllers/Atlas.php');
        $this->model = (string)file_get_contents($backend . '/models/Atlas.php');
        $this->view = (string)file_get_contents($backend . '/views/atlas_presupuestos.php');
    }

    public function testAnnualReadDoesNotRunSchemaDdlAndLimitsAuditAggregationByYear(): void
    {
        $start = strpos($this->model, 'public static function getPresupuestos(int $anio)');
        $end = strpos($this->model, 'public static function getPresupuestoDetalle', $start);

        $this->assertNotFalse($start);
        $this->assertNotFalse($end);
        $method = substr($this->model, $start, $end - $start);

        $this->assertStringNotContainsString('asegurarPresupuestosAtlas', $method);
        $this->assertStringContainsString('WHERE anio = :anio_bitacora', $method);
        $this->assertStringContainsString("'anio_bitacora' => \$anio", $method);
    }

    public function testInitialAtlasReadsReleaseTheSessionBeforeDatabaseWork(): void
    {
        $guard = strpos($this->index, '\\Core\\SessionGuard::validar();');
        $release = strpos($this->index, 'session_write_close();', $guard);

        $this->assertNotFalse($guard);
        $this->assertNotFalse($release);
        $this->assertGreaterThan($guard, $release);
        $this->assertStringContainsString("'getpresupuestos'", $this->index);
        $this->assertStringContainsString("'getsucursalesasignadas'", $this->index);
        $this->assertStringContainsString("'getnotificaciondocumentalobligatoriapendiente'", $this->index);
    }

    public function testBudgetRequestsHaveAFiveSecondLimitWithoutAutomaticRetries(): void
    {
        $methods = [
            ['            cargar() {', '            obtenerCalendarioImportacion(anio) {'],
            ['            obtenerCalendarioImportacion(anio) {', '            actualizarMesesImportacion() {'],
        ];

        foreach ($methods as [$methodName, $nextMethodName]) {
            $start = strpos($this->view, $methodName);
            $nextMethod = strpos($this->view, $nextMethodName, $start);

            $this->assertNotFalse($start);
            $this->assertNotFalse($nextMethod);
            $method = substr($this->view, $start, $nextMethod - $start);
            $this->assertStringContainsString('timeout: 5000,', $method);
            $this->assertStringContainsString('retry: 0,', $method);
        }
    }

    public function testEndpointPublishesServerTimingForFieldVerification(): void
    {
        $this->assertStringContainsString('atlas-presupuestos-db;dur=', $this->controller);
        $this->assertStringContainsString('atlas-presupuestos-total;dur=', $this->controller);
    }
}
