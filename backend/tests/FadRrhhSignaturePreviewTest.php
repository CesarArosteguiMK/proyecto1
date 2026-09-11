<?php

use PHPUnit\Framework\TestCase;
use Services\FadRrhhSignaturePreview;
use Services\FadRrhhTemplateCatalog;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

final class FadRrhhSignaturePreviewTest extends TestCase
{
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            if (is_file($file)) @unlink($file);
        }
    }

    public function testDibujaLasMismasAreasDelCatalogoSinConsumirFad(): void
    {
        $template = (new FadRrhhTemplateCatalog())->get(FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO);
        $source = $this->createPdf((int) $template['expected_pages']);
        $output = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fad_signature_preview_test_' . bin2hex(random_bytes(5)) . '.pdf';
        $this->temporaryFiles[] = $output;

        (new FadRrhhSignaturePreview())->render($source, $template, $output);

        self::assertFileExists($output);
        self::assertSame('%PDF', file_get_contents($output, false, null, 0, 4));
        self::assertGreaterThan(filesize($source), filesize($output), 'La capa grafica de firmas debe incrementar el PDF.');
        $reader = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir()]);
        self::assertSame((int) $template['expected_pages'], $reader->setSourceFile($output));
    }

    public function testBloqueaLaSimulacionSiElNumeroDePaginasCambio(): void
    {
        $template = (new FadRrhhTemplateCatalog())->get(FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO);
        $source = $this->createPdf(1);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('el PDF tiene 1 paginas');
        (new FadRrhhSignaturePreview())->render($source, $template);
    }

    public function testActualizacionAlineaFirmasFinalesSobreSusLineasImpresas(): void
    {
        $template = (new FadRrhhTemplateCatalog())->get(FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION);
        $lastPage = (int) $template['expected_pages'];
        $legal = array_values(array_filter(
            $template['legal_signatures'],
            static fn(array $box): bool => (int) $box['page'] === $lastPage
        ));
        $worker = array_values(array_filter(
            $template['worker_signatures'],
            static fn(array $box): bool => (int) $box['page'] === $lastPage
        ));

        self::assertCount(1, $legal);
        self::assertCount(1, $worker);
        self::assertSame(0.14, $legal[0]['positionX1']);
        self::assertSame(0.41, $legal[0]['positionX2']);
        self::assertSame(0.47, $worker[0]['positionX1']);
        self::assertSame(0.74, $worker[0]['positionX2']);

        self::assertSame(
            $legal[0]['positionY1'],
            $worker[0]['positionY1'],
            'Las firmas finales de Legal y del colaborador deben comenzar a la misma altura.'
        );
        self::assertSame(
            $legal[0]['positionY2'],
            $worker[0]['positionY2'],
            'Las firmas finales de Legal y del colaborador deben terminar a la misma altura.'
        );
        self::assertEqualsWithDelta(
            $legal[0]['positionX2'] - $legal[0]['positionX1'],
            $worker[0]['positionX2'] - $worker[0]['positionX1'],
            0.00001,
            'Ambos espacios finales deben tener el mismo ancho.'
        );
        self::assertSame(
            0.632,
            $legal[0]['positionY1'],
            'La firma final debe comenzar debajo del parrafo de consentimiento.'
        );
        self::assertSame(
            0.692,
            $legal[0]['positionY2'],
            'La firma final debe terminar justo sobre la linea impresa.'
        );

        $certificate = $template['certificate'];
        self::assertSame($lastPage, (int) $certificate['page']);
        self::assertLessThanOrEqual(
            0.20,
            $certificate['positionX2'] - $certificate['positionX1'],
            'El espacio de autenticidad debe conservar un ancho pequeno.'
        );
        self::assertLessThanOrEqual(
            0.04,
            $certificate['positionY2'] - $certificate['positionY1'],
            'El espacio de autenticidad debe conservar una altura pequena.'
        );
        self::assertGreaterThanOrEqual(
            max($legal[0]['positionY2'], $worker[0]['positionY2']) + 0.055,
            $certificate['positionY1'],
            'El espacio de autenticidad debe quedar debajo de las firmas y sus nombres, sin solaparlos.'
        );
    }

    /** @dataProvider plantillasFadProvider */
    public function testLaUltimaHojaNoContieneFirmasLaterales(string $templateCode): void
    {
        $template = (new FadRrhhTemplateCatalog())->get($templateCode);
        $lastPage = (int) $template['expected_pages'];

        foreach (['legal_signatures', 'worker_signatures'] as $signatureKey) {
            $lastPageBoxes = array_values(array_filter(
                $template[$signatureKey],
                static fn(array $box): bool => (int) $box['page'] === $lastPage
            ));

            self::assertCount(
                1,
                $lastPageBoxes,
                $templateCode . ' debe tener exactamente una firma final por firmante.'
            );
            self::assertLessThan(
                0.85,
                $lastPageBoxes[0]['positionX1'],
                $templateCode . ' no debe repetir una firma lateral en la ultima hoja.'
            );
        }
    }

    public function plantillasFadProvider(): array
    {
        return [
            'nuevo ingreso general' => [FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO],
            'actualizacion' => [FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION],
            'gestor de cobranza' => [FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA],
            'pensionamax' => [FadRrhhTemplateCatalog::PENSIONAMAX_NUEVO],
        ];
    }

    private function createPdf(int $pages): string
    {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fad_signature_source_test_' . bin2hex(random_bytes(5)) . '.pdf';
        $this->temporaryFiles[] = $file;
        $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir()]);
        for ($page = 1; $page <= $pages; $page++) {
            if ($page > 1) $mpdf->AddPage();
            $mpdf->WriteHTML('<h1>Pagina ' . $page . '</h1><p>Contenido contractual de prueba.</p>');
        }
        $mpdf->Output($file, \Mpdf\Output\Destination::FILE);
        return $file;
    }
}
