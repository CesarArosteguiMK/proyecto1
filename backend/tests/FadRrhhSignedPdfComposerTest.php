<?php

use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use PHPUnit\Framework\TestCase;
use Services\FadRrhhSignedPdfComposer;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

final class FadRrhhSignedPdfComposerTest extends TestCase
{
    public function testIntegraFirmasVideosYCodigoDeVerificacion(): void
    {
        $base = new Mpdf(['tempDir' => sys_get_temp_dir()]);
        $base->AddPage();
        $base->SetFont('dejavusans', '', 10);
        $base->Text(20, 20, 'Contrato de prueba');
        $basePdf = $base->Output('', Destination::STRING_RETURN);
        $template = [
            'expected_pages' => 1,
            'legal_signatures' => [[
                'page' => 1, 'positionX1' => 0.10, 'positionX2' => 0.42,
                'positionY1' => 0.55, 'positionY2' => 0.67,
            ]],
            'worker_signatures' => [[
                'page' => 1, 'positionX1' => 0.55, 'positionX2' => 0.87,
                'positionY1' => 0.55, 'positionY2' => 0.67,
            ]],
            'certificate' => [
                'page' => 1, 'positionX1' => 0.10, 'positionX2' => 0.48,
                'positionY1' => 0.74, 'positionY2' => 0.81,
            ],
        ];

        $pdf = (new FadRrhhSignedPdfComposer())->compose(
            $basePdf,
            $this->rgbPng(120, 60, 30, 70, 160),
            $this->rgbPng(120, 60, 120, 40, 120),
            $template,
            $this->mov('video-trabajador'),
            $this->mov('video-representante'),
            $this->mov('audio-trabajador'),
            $this->mov('audio-representante'),
            $this->mov('trazo-trabajador'),
            $this->mov('trazo-representante'),
            str_repeat('constancia-fad-', 80),
            str_repeat('a', 64)
        );

        self::assertStringStartsWith('%PDF-', $pdf);
        self::assertGreaterThanOrEqual(2, preg_match_all('/\/Subtype\s*\/Image\b/', $pdf));
        self::assertGreaterThanOrEqual(8, preg_match_all('/\/Type\s*\/EmbeddedFile\b/', $pdf));
        self::assertStringContainsString('video-fad-trabajador.mov', $pdf);
        self::assertStringContainsString('video-fad-representante-legal.mov', $pdf);
        self::assertStringContainsString('audio-fad-trabajador.mov', $pdf);
        self::assertStringContainsString('audio-fad-representante-legal.mov', $pdf);
        self::assertStringContainsString('trazo-firma-fad-trabajador.mov', $pdf);
        self::assertStringContainsString('trazo-firma-fad-representante-legal.mov', $pdf);
        self::assertStringContainsString('constancia-conservacion-fad.con', $pdf);
        self::assertStringContainsString('codigo-verificacion-fad.txt', $pdf);
        $reader = new Mpdf(['tempDir' => sys_get_temp_dir()]);
        $file = tempnam(sys_get_temp_dir(), 'fad_complete_pdf_');
        self::assertNotFalse($file);
        file_put_contents($file, $pdf);
        try {
            self::assertSame(1, $reader->setSourceFile($file));
        } finally {
            @unlink($file);
        }
    }

    public function testRechazaCodigoDeVerificacionInvalido(): void
    {
        $base = new Mpdf(['tempDir' => sys_get_temp_dir()]);
        $base->AddPage();
        $basePdf = $base->Output('', Destination::STRING_RETURN);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('codigo de verificacion');
        (new FadRrhhSignedPdfComposer())->compose(
            $basePdf,
            $this->rgbPng(20, 20, 0, 0, 0),
            $this->rgbPng(20, 20, 0, 0, 0),
            ['expected_pages' => 1],
            $this->mov('video-trabajador'),
            $this->mov('video-representante'),
            $this->mov('audio-trabajador'),
            $this->mov('audio-representante'),
            $this->mov('trazo-trabajador'),
            $this->mov('trazo-representante'),
            str_repeat('constancia-fad-', 80),
            'invalido'
        );
    }

    private function mov(string $payload): string
    {
        return pack('N', 24) . 'ftypqt  ' . str_repeat($payload, 80);
    }

    private function rgbPng(int $width, int $height, int $red, int $green, int $blue): string
    {
        $row = "\x00" . str_repeat(chr($red) . chr($green) . chr($blue), $width);
        $raw = str_repeat($row, $height);
        $header = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        return "\x89PNG\r\n\x1a\n"
            . $this->pngChunk('IHDR', $header)
            . $this->pngChunk('IDAT', gzcompress($raw, 9))
            . $this->pngChunk('IEND', '');
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
