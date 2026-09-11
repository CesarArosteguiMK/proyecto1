<?php

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/controllers/CapHum.php';

use Controllers\CapHum;
use PHPUnit\Framework\TestCase;

final class CapHumDocumentRescueTest extends TestCase
{
    private CapHum $controller;
    private string $archivoFiscal;

    protected function setUp(): void
    {
        $reflection = new ReflectionClass(CapHum::class);
        $this->controller = $reflection->newInstanceWithoutConstructor();
        $this->archivoFiscal = tempnam(sys_get_temp_dir(), 'csf_rescate_');
        file_put_contents($this->archivoFiscal, "%PDF-1.4\nlectura de prueba\n%%EOF");
    }

    protected function tearDown(): void
    {
        @unlink($this->archivoFiscal);
    }

    public function testConstanciaSinIdentificadoresSolicitaRescatePdf(): void
    {
        self::assertTrue($this->invoke('lecturaExpedienteNecesitaRescatePdf', [
            'constancia_fiscal',
            ['constancia_fiscal' => ['validacion_previa' => ['mensaje' => 'Sin lectura útil']]],
        ]));
    }

    public function testAdjuntaSoloLaConstanciaQueNecesitaRescate(): void
    {
        $payload = ['solo_lecturas_guardadas' => true];
        $method = (new ReflectionClass($this->controller))->getMethod('agregarArchivosRescatePayloadLigero');
        $method->setAccessible(true);
        $arguments = [
            &$payload,
            ['constancia_fiscal' => $this->archivoFiscal],
            ['constancia_fiscal' => ['validacion_previa' => ['mensaje' => 'Sin lectura útil']]],
        ];

        $agregados = $method->invokeArgs($this->controller, $arguments);

        self::assertSame(1, $agregados);
        self::assertSame(basename($this->archivoFiscal), $payload['constancia_fiscal']['filename']);
        self::assertNotEmpty($payload['constancia_fiscal']['b64']);
    }

    public function testCvMalClasificadoSolicitaRescatePdf(): void
    {
        self::assertTrue($this->invoke('lecturaExpedienteNecesitaRescatePdf', [
            'cv',
            ['cv' => ['validacion_previa' => [
                'tipo_documento_detectado' => 'solicitud_interna',
                'nombre' => 'CLAUDIA NORMA HERNANDEZ TORIZ',
            ]]],
        ]));
    }

    private function invoke(string $method, array $arguments)
    {
        $reflection = new ReflectionClass($this->controller);
        $privateMethod = $reflection->getMethod($method);
        $privateMethod->setAccessible(true);

        return $privateMethod->invokeArgs($this->controller, $arguments);
    }
}
