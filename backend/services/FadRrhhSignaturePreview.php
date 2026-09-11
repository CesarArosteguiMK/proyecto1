<?php

namespace Services;

use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * Genera una copia local del contrato con las areas de firma FAD dibujadas.
 * No consume la API: usa las mismas coordenadas normalizadas del catalogo.
 */
final class FadRrhhSignaturePreview
{
    public function render(string $sourcePdf, array $template, ?string $outputPdf = null): string
    {
        if (!is_file($sourcePdf) || !is_readable($sourcePdf)) {
            throw new \RuntimeException('No se encontro el PDF que se usara para simular las firmas.');
        }
        $expectedPages = (int) ($template['expected_pages'] ?? 0);
        if ($expectedPages <= 0) {
            throw new \RuntimeException('La plantilla FAD no tiene un numero de paginas valido.');
        }
        $outputPdf = $outputPdf ?: $this->temporaryOutputPath();
        if (!is_dir(dirname($outputPdf)) || !is_writable(dirname($outputPdf))) {
            throw new \RuntimeException('No existe una carpeta temporal disponible para simular las firmas.');
        }

        $this->validateBoxes($template, $expectedPages);
        $mpdf = new Mpdf([
            'tempDir' => sys_get_temp_dir(),
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'autoPageBreak' => false,
        ]);
        $pageCount = $mpdf->setSourceFile($sourcePdf);
        if ($pageCount !== $expectedPages) {
            throw new \RuntimeException(sprintf(
                'La simulacion se bloqueo: el PDF tiene %d paginas, pero la plantilla FAD espera %d.',
                $pageCount,
                $expectedPages
            ));
        }

        for ($page = 1; $page <= $pageCount; $page++) {
            $templateId = $mpdf->importPage($page);
            $size = $mpdf->getTemplateSize($templateId);
            if (!is_array($size) || empty($size['width']) || empty($size['height'])) {
                throw new \RuntimeException("No se pudo medir la pagina {$page} del contrato.");
            }
            $width = (float) $size['width'];
            $height = (float) $size['height'];
            $mpdf->AddPageByArray([
                'orientation' => (string) ($size['orientation'] ?? ($width > $height ? 'L' : 'P')),
                'sheet-size' => [$width, $height],
                'margin-left' => 0,
                'margin-right' => 0,
                'margin-top' => 0,
                'margin-bottom' => 0,
                'margin-header' => 0,
                'margin-footer' => 0,
            ]);
            $mpdf->useTemplate($templateId, 0, 0, $width, $height);
            $this->drawPageBoxes($mpdf, $page, $width, $height, $template['legal_signatures'] ?? [], true);
            $this->drawPageBoxes($mpdf, $page, $width, $height, $template['worker_signatures'] ?? [], false);
            $this->drawCertificateBox($mpdf, $page, $width, $height, $template['certificate'] ?? []);
        }

        $mpdf->Output($outputPdf, Destination::FILE);
        if (!is_file($outputPdf) || filesize($outputPdf) < 100) {
            throw new \RuntimeException('No fue posible crear la simulacion local de firmas.');
        }
        return $outputPdf;
    }

    private function drawPageBoxes(Mpdf $mpdf, int $page, float $pageWidth, float $pageHeight, array $boxes, bool $legal): void
    {
        foreach ($boxes as $box) {
            if ((int) ($box['page'] ?? 0) !== $page) continue;
            $x = (float) $box['positionX1'] * $pageWidth;
            $y = (float) $box['positionY1'] * $pageHeight;
            $width = ((float) $box['positionX2'] - (float) $box['positionX1']) * $pageWidth;
            $height = ((float) $box['positionY2'] - (float) $box['positionY1']) * $pageHeight;
            if ($legal) {
                $mpdf->SetDrawColor(0, 102, 204);
                $mpdf->SetTextColor(0, 80, 170);
                $label = 'M - LEGAL';
            } else {
                $mpdf->SetDrawColor(230, 88, 0);
                $mpdf->SetTextColor(190, 60, 0);
                $label = 'C - COLAB.';
            }
            $mpdf->SetLineWidth(0.65);
            $mpdf->Rect($x, $y, $width, $height, 'D');
            $mpdf->SetFont('dejavusans', 'B', max(4.5, min(6.5, $height * 0.22)));
            $mpdf->SetXY($x + 0.8, $y + 0.7);
            $mpdf->Cell(max(1, $width - 1.6), min(4, $height * 0.35), $label, 0, 0, 'L', false);
        }
        $mpdf->SetTextColor(0, 0, 0);
    }

    private function drawCertificateBox(Mpdf $mpdf, int $page, float $pageWidth, float $pageHeight, array $box): void
    {
        if ((int) ($box['page'] ?? 0) !== $page) return;
        $x = (float) $box['positionX1'] * $pageWidth;
        $y = (float) $box['positionY1'] * $pageHeight;
        $width = ((float) $box['positionX2'] - (float) $box['positionX1']) * $pageWidth;
        $height = ((float) $box['positionY2'] - (float) $box['positionY1']) * $pageHeight;
        $mpdf->SetDrawColor(22, 130, 92);
        $mpdf->SetTextColor(16, 100, 70);
        $mpdf->SetLineWidth(0.65);
        $mpdf->Rect($x, $y, $width, $height, 'D');
        $mpdf->SetFont('dejavusans', 'B', max(4.2, min(5.2, $height * 0.24)));
        $mpdf->SetXY($x + 1, $y + 1);
        $mpdf->Cell(max(1, $width - 2), 3, 'V - VERIFICACION', 0, 0, 'L', false);
        $mpdf->SetTextColor(0, 0, 0);
    }

    private function validateBoxes(array $template, int $expectedPages): void
    {
        foreach (['legal_signatures', 'worker_signatures'] as $key) {
            $boxes = $template[$key] ?? null;
            if (!is_array($boxes) || !$boxes) {
                throw new \RuntimeException('La plantilla FAD no contiene todas las areas de firma requeridas.');
            }
            $lateralPages = [];
            $finalBoxFound = false;
            foreach ($boxes as $box) {
                $page = (int) ($box['page'] ?? 0);
                $x1 = (float) ($box['positionX1'] ?? -1);
                $x2 = (float) ($box['positionX2'] ?? -1);
                $y1 = (float) ($box['positionY1'] ?? -1);
                $y2 = (float) ($box['positionY2'] ?? -1);
                if ($page < 1 || $page > $expectedPages || $x1 < 0 || $y1 < 0 || $x2 > 1 || $y2 > 1 || $x2 <= $x1 || $y2 <= $y1) {
                    throw new \RuntimeException('La plantilla FAD contiene un area de firma fuera de la pagina.');
                }
                if ($x1 >= 0.85) {
                    $lateralPages[$page] = true;
                }
                if ($page === $expectedPages && $x1 < 0.85) {
                    $finalBoxFound = true;
                }
            }
            for ($page = 1; $page < $expectedPages; $page++) {
                if (empty($lateralPages[$page])) {
                    throw new \RuntimeException("La pagina {$page} no tiene area lateral para ambos firmantes.");
                }
            }
            if (!empty($lateralPages[$expectedPages])) {
                throw new \RuntimeException('La ultima pagina no debe contener areas laterales de firma.');
            }
            if (!$finalBoxFound) {
                throw new \RuntimeException('La ultima pagina no contiene las firmas finales del contrato.');
            }
        }
        $certificate = $template['certificate'] ?? [];
        $required = ['page', 'positionX1', 'positionX2', 'positionY1', 'positionY2'];
        if (!is_array($certificate) || array_diff($required, array_keys($certificate))) {
            throw new \RuntimeException('La plantilla FAD no contiene el area de autenticidad y verificacion.');
        }
        $page = (int) $certificate['page'];
        $x1 = (float) $certificate['positionX1'];
        $x2 = (float) $certificate['positionX2'];
        $y1 = (float) $certificate['positionY1'];
        $y2 = (float) $certificate['positionY2'];
        if ($page < 1 || $page > $expectedPages || $x1 < 0 || $y1 < 0 || $x2 > 1 || $y2 > 1 || $x2 <= $x1 || $y2 <= $y1) {
            throw new \RuntimeException('El area de autenticidad y verificacion esta fuera de la pagina.');
        }
    }

    private function temporaryOutputPath(): string
    {
        $base = tempnam(sys_get_temp_dir(), 'fad_signatures_');
        if ($base === false) throw new \RuntimeException('No fue posible reservar el archivo temporal de la simulacion.');
        @unlink($base);
        return $base . '.pdf';
    }
}
