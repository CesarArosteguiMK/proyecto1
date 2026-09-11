<?php

use PHPUnit\Framework\TestCase;

final class FadRrhhDynamicLayoutContractTest extends TestCase
{
    public function testVistaPreviaYEnvioUsanLaDistribucionGeneradaEnServidor(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
        $preview = $this->section(
            $source,
            'public function previsualizarActualizacionContratoFadPersona()',
            'public function enviarActualizacionContratoFadPersona()'
        );
        $send = $this->section(
            $source,
            'public function enviarActualizacionContratoFadPersona()',
            'public function vincularSolicitudFad()'
        );

        self::assertStringContainsString("\$generated['layout']", $preview);
        self::assertStringContainsString('FadRrhhTemplateLayoutResolver', $preview);
        self::assertStringContainsString("\$template['layout_fingerprint']", $preview);
        self::assertStringNotContainsString("\$body['layout']", $preview);

        $generate = strpos($send, '$generated = $generator->generate(');
        $resolve = strpos($send, 'FadRrhhTemplateLayoutResolver())->resolve(');
        $validate = strpos($send, 'self::validarLayoutVistaPreviaFadPersona(');
        $validatePdf = strpos($send, 'self::validarPdfVistaPreviaFadPersona(');
        $reserve = strpos($send, 'self::marcarVistaPreviaFadEnEnvio(');
        $service = strpos($send, '$service->enviarContratoPersona(');
        foreach ([$generate, $resolve, $validate, $validatePdf, $reserve, $service] as $position) {
            self::assertNotFalse($position);
        }
        self::assertTrue(
            $generate < $resolve
                && $resolve < $validate
                && $validate < $validatePdf
                && $validatePdf < $reserve
                && $reserve < $service
        );
        self::assertStringNotContainsString("\$body['layout']", $send);
    }

    public function testTokenVinculaLaVistaPreviaConSusCoordenadasResueltas(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
        $register = $this->section(
            $source,
            'private static function registrarVistaPreviaFadPersona(',
            'private static function validarVistaPreviaFadPersona('
        );
        $validate = $this->section(
            $source,
            'private static function validarLayoutVistaPreviaFadPersona(',
            'private static function marcarVistaPreviaFadEnEnvio('
        );

        self::assertStringContainsString("'layout_fingerprint' => \$layoutFingerprint", $register);
        self::assertStringContainsString("'pdf_fingerprint' => \$pdfFingerprint", $register);
        self::assertStringContainsString("\$entry['layout_fingerprint']", $validate);
        self::assertStringContainsString('hash_equals($expected, $layoutFingerprint)', $validate);

        $pdfValidate = $this->section(
            $source,
            'private static function validarPdfVistaPreviaFadPersona(',
            'private static function marcarVistaPreviaFadEnEnvio('
        );
        self::assertStringContainsString("\$entry['pdf_fingerprint']", $pdfValidate);
        self::assertStringContainsString('hash_equals($expected, $pdfFingerprint)', $pdfValidate);
    }

    public function testServicioSoloResuelveConMetadataRecibidaComoArgumentoInterno(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../services/FadRrhhService.php');
        $method = $this->section(
            $source,
            'public function enviarContratoPersona(',
            'public function sincronizarPersona('
        );

        self::assertStringContainsString('array $generatedLayout = []', $method);
        self::assertStringContainsString('FadRrhhTemplateLayoutResolver())->resolve($template, $generatedLayout)', $method);
        self::assertStringNotContainsString("signerOverrides['layout']", $method);
    }

    private function section(string $source, string $start, string $end): string
    {
        $offset = strpos($source, $start);
        self::assertNotFalse($offset, 'No se encontro el inicio: ' . $start);
        $endOffset = strpos($source, $end, (int) $offset + strlen($start));
        self::assertNotFalse($endOffset, 'No se encontro el final: ' . $end);
        return substr($source, (int) $offset, (int) $endOffset - (int) $offset);
    }
}
