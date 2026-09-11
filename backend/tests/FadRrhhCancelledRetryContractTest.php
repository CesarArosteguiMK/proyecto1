<?php

use PHPUnit\Framework\TestCase;

final class FadRrhhCancelledRetryContractTest extends TestCase
{
    private string $controller;

    protected function setUp(): void
    {
        $this->controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
    }

    public function testEstadoActivoSeSincronizaAntesDeDecidirSiAbreOtroCiclo(): void
    {
        $helper = $this->section(
            'private static function estadoContratoFadVigente(',
            'private static function contextoCorreccionFad('
        );
        self::assertStringContainsString("['CREATING', 'PROCESSING', 'PENDING']", $helper);
        self::assertStringContainsString('$service->sincronizar($idCandidato, $idUsuario);', $helper);
        self::assertStringContainsString('return $service->estado($idCandidato);', $helper);

        foreach ([
            ['public function previsualizarContratoFad()', 'public function enviarContratoFadGenerado()'],
            ['public function enviarContratoFadGenerado()', 'public function datosActualizacionContratoFadPersona()'],
        ] as [$start, $end]) {
            $method = $this->section($start, $end);
            $sync = strpos($method, 'self::estadoContratoFadVigente(');
            $correction = strpos($method, 'self::contextoCorreccionFad(');
            self::assertNotFalse($sync);
            self::assertNotFalse($correction);
            self::assertLessThan($correction, $sync);
        }
    }

    public function testMotivoDeCorreccionSeValidaAntesDeGenerarLaVistaPrevia(): void
    {
        self::assertStringContainsString('minlength="10"', $this->controller);
        self::assertStringContainsString('if (motivo.length < 10)', $this->controller);
        self::assertStringContainsString('return limpio.length < 10', $this->controller);
        self::assertStringContainsString('mb_strlen($motivoCapturado) < 10', $this->controller);
        self::assertStringContainsString('Describa con al menos 10 caracteres', $this->controller);
    }

    public function testErroresOperativosNoSeOcultanBajoElMensajeGenerico(): void
    {
        $errorMapper = $this->section(
            'private static function errorPublicoFad(',
            'private static function estadoContratoFadVigente('
        );
        self::assertStringContainsString('FAD_CORRECTION_REASON_REQUIRED', $errorMapper);
        self::assertStringContainsString('FAD_REQUEST_ACTIVE', $errorMapper);
        self::assertStringContainsString('FAD_STATUS_UNCERTAIN', $errorMapper);
        self::assertStringContainsString("'requiere_actualizar_estado' => true", $errorMapper);
    }

    private function section(string $start, string $end): string
    {
        $startPosition = strpos($this->controller, $start);
        self::assertNotFalse($startPosition, 'No se encontró: ' . $start);
        $endPosition = strpos($this->controller, $end, $startPosition + strlen($start));
        self::assertNotFalse($endPosition, 'No se encontró: ' . $end);
        return substr($this->controller, $startPosition, $endPosition - $startPosition);
    }
}
