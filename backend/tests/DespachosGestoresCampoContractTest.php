<?php

use PHPUnit\Framework\TestCase;

final class DespachosGestoresCampoContractTest extends TestCase
{
    private string $source;

    protected function setUp(): void
    {
        $path = __DIR__ . '/../models/Despachos.php';
        $source = file_get_contents($path);
        self::assertNotFalse($source, 'No fue posible leer el modelo de Despachos.');
        $this->source = (string) $source;
    }

    public function testDatosDelGestorUsanElRegistroActivoSinLimitarIdsDePuestoHistoricos(): void
    {
        $method = $this->methodSource('obtenerDatosDespacho', 'obtenerDespachoImportacionPorIdPersona');

        self::assertStringContainsString("INNER JOIN despachos d ON per.id = d.id_persona AND d.estatus = 'Activo'", $method);
        self::assertStringContainsString('ap.activo = 1', $method);
        self::assertStringNotContainsString('ap.id_puesto IN (24, 36)', $method);
    }

    public function testImportacionAceptaLosMismosGestoresActivosQueElSelector(): void
    {
        $method = $this->methodSource('obtenerDespachoImportacionPorIdPersona', 'obtenerComentarios');

        self::assertStringContainsString("INNER JOIN despachos d ON d.id_persona = per.id AND d.estatus = 'Activo'", $method);
        self::assertStringContainsString('ap.activo = 1', $method);
        self::assertStringNotContainsString('ap.id_puesto IN (24, 36)', $method);
    }

    private function methodSource(string $startMethod, string $nextMethod): string
    {
        $start = strpos($this->source, 'public function ' . $startMethod . '(');
        $end = strpos($this->source, 'public function ' . $nextMethod . '(', $start === false ? 0 : $start + 1);

        self::assertNotFalse($start, 'No se encontró el método ' . $startMethod . '.');
        self::assertNotFalse($end, 'No se encontró el límite del método ' . $startMethod . '.');

        return substr($this->source, (int) $start, (int) $end - (int) $start);
    }
}
