<?php

namespace Services;

use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * Integra en el PDF base las firmas, los videos, audios, trazos, la constancia
 * y el codigo de verificacion que FAD publica como evidencias separadas. El
 * archivo .FAD continua siendo la evidencia criptografica completa.
 */
final class FadRrhhSignedPdfComposer
{
    public function compose(
        string $basePdf,
        string $workerSignature,
        string $legalSignature,
        array $template,
        string $workerVideo,
        string $legalVideo,
        string $workerAudio,
        string $legalAudio,
        string $workerSignatureTrace,
        string $legalSignatureTrace,
        string $constancy,
        string $verificationCode
    ): string {
        if (!str_starts_with($basePdf, '%PDF-')) {
            throw new \RuntimeException('FAD no devolvio un PDF base valido para integrar las firmas.');
        }
        $expectedPages = (int) ($template['expected_pages'] ?? 0);
        if ($expectedPages <= 0) {
            throw new \RuntimeException('La plantilla FAD no define sus paginas para integrar las firmas.');
        }
        $verificationCode = strtolower(trim($verificationCode));
        if (preg_match('/^[a-f0-9]{64}$/', $verificationCode) !== 1) {
            throw new \RuntimeException('El codigo de verificacion FAD no es valido.');
        }
        $this->assertVideo($workerVideo, 'trabajador');
        $this->assertVideo($legalVideo, 'representante legal');
        $this->assertMovEvidence($workerAudio, 'audio del trabajador');
        $this->assertMovEvidence($legalAudio, 'audio del representante legal');
        $this->assertMovEvidence($workerSignatureTrace, 'trazo de firma del trabajador');
        $this->assertMovEvidence($legalSignatureTrace, 'trazo de firma del representante legal');
        if (strlen($constancy) < 512) {
            throw new \RuntimeException('La constancia de conservacion FAD esta incompleta.');
        }

        $temporary = [];
        try {
            $pdfFile = $this->temporaryFile('fad_base_', '.pdf', $basePdf);
            $workerSignature = $this->flattenPngAlpha($workerSignature);
            $legalSignature = $this->flattenPngAlpha($legalSignature);
            $workerImage = $this->signatureInfo($workerSignature);
            $legalImage = $this->signatureInfo($legalSignature);
            $temporary = [$pdfFile];

            $mpdf = new Mpdf([
                'tempDir' => sys_get_temp_dir(),
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
                'autoPageBreak' => false,
            ]);
            // Las rutas temporales de Windows no siempre son resueltas por el
            // procesador interno de imagenes de mPDF. Las evidencias se pasan
            // directamente en memoria para que queden embebidas en el PDF.
            $mpdf->imageVars['fad_worker_signature'] = $workerSignature;
            $mpdf->imageVars['fad_legal_signature'] = $legalSignature;
            $mpdf->SetAssociatedFiles([
                [
                    'content' => $workerVideo,
                    'name' => 'video-fad-trabajador.mov',
                    'mime' => 'video/quicktime',
                    'description' => 'Video FAD del trabajador',
                    'AFRelationship' => 'Supplement',
                ],
                [
                    'content' => $workerAudio,
                    'name' => 'audio-fad-trabajador.mov',
                    'mime' => 'video/quicktime',
                    'description' => 'Audio FAD del trabajador',
                    'AFRelationship' => 'Supplement',
                ],
                [
                    'content' => $legalAudio,
                    'name' => 'audio-fad-representante-legal.mov',
                    'mime' => 'video/quicktime',
                    'description' => 'Audio FAD del representante legal',
                    'AFRelationship' => 'Supplement',
                ],
                [
                    'content' => $workerSignatureTrace,
                    'name' => 'trazo-firma-fad-trabajador.mov',
                    'mime' => 'video/quicktime',
                    'description' => 'Trazo de firma FAD del trabajador',
                    'AFRelationship' => 'Supplement',
                ],
                [
                    'content' => $legalSignatureTrace,
                    'name' => 'trazo-firma-fad-representante-legal.mov',
                    'mime' => 'video/quicktime',
                    'description' => 'Trazo de firma FAD del representante legal',
                    'AFRelationship' => 'Supplement',
                ],
                [
                    'content' => $legalVideo,
                    'name' => 'video-fad-representante-legal.mov',
                    'mime' => 'video/quicktime',
                    'description' => 'Video FAD del representante legal',
                    'AFRelationship' => 'Supplement',
                ],
                [
                    'content' => $constancy,
                    'name' => 'constancia-conservacion-fad.con',
                    'mime' => 'application/octet-stream',
                    'description' => 'Constancia de conservacion FAD',
                    'AFRelationship' => 'Data',
                ],
                [
                    'content' => $verificationCode . "\n",
                    'name' => 'codigo-verificacion-fad.txt',
                    'mime' => 'text/plain',
                    'description' => 'Codigo de identidad y verificacion FAD',
                    'AFRelationship' => 'Data',
                ],
            ]);
            $pageCount = $mpdf->setSourceFile($pdfFile);
            if ($pageCount !== $expectedPages) {
                throw new \RuntimeException(sprintf(
                    'El PDF final de FAD tiene %d paginas y la plantilla espera %d.',
                    $pageCount,
                    $expectedPages
                ));
            }

            for ($page = 1; $page <= $pageCount; $page++) {
                $templateId = $mpdf->importPage($page);
                $size = $mpdf->getTemplateSize($templateId);
                if (!is_array($size) || empty($size['width']) || empty($size['height'])) {
                    throw new \RuntimeException("No se pudo medir la pagina {$page} del PDF final FAD.");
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
                $this->placeSignature(
                    $mpdf,
                    $page,
                    $width,
                    $height,
                    (array) ($template['legal_signatures'] ?? []),
                    'var:fad_legal_signature',
                    $legalImage,
                    $page === $expectedPages
                );
                $this->placeSignature(
                    $mpdf,
                    $page,
                    $width,
                    $height,
                    (array) ($template['worker_signatures'] ?? []),
                    'var:fad_worker_signature',
                    $workerImage,
                    $page === $expectedPages
                );
                $this->placeVerificationCertificate(
                    $mpdf,
                    $page,
                    $width,
                    $height,
                    (array) ($template['certificate'] ?? []),
                    $verificationCode
                );
            }

            $output = $mpdf->Output('', Destination::STRING_RETURN);
            if (!is_string($output) || !str_starts_with($output, '%PDF-') || strlen($output) < 500) {
                throw new \RuntimeException('No fue posible integrar visualmente las firmas FAD.');
            }
            return $output;
        } finally {
            foreach ($temporary as $file) {
                if (is_string($file) && is_file($file)) @unlink($file);
            }
        }
    }

    private function placeSignature(
        Mpdf $mpdf,
        int $page,
        float $pageWidth,
        float $pageHeight,
        array $boxes,
        string $imageSource,
        array $image,
        bool $showMediaIcons = false
    ): void {
        $naturalWidth = (float) $image[0];
        $naturalHeight = (float) $image[1];
        foreach ($boxes as $box) {
            if ((int) ($box['page'] ?? 0) !== $page) continue;
            $x1 = (float) ($box['positionX1'] ?? -1);
            $x2 = (float) ($box['positionX2'] ?? -1);
            $y1 = (float) ($box['positionY1'] ?? -1);
            $y2 = (float) ($box['positionY2'] ?? -1);
            if ($x1 < 0 || $y1 < 0 || $x2 > 1 || $y2 > 1 || $x2 <= $x1 || $y2 <= $y1) {
                throw new \RuntimeException('Una posicion de firma FAD esta fuera de la pagina.');
            }
            $boxX = $x1 * $pageWidth;
            $boxY = $y1 * $pageHeight;
            $boxWidth = ($x2 - $x1) * $pageWidth;
            $boxHeight = ($y2 - $y1) * $pageHeight;
            $paddingX = min(1.2, $boxWidth * 0.03);
            // La imagen FAD trae fondo blanco. Se reserva una franja vertical
            // suficiente para no borrar la linea impresa bajo la firma.
            $paddingY = min(4.0, $boxHeight * 0.18);
            $mediaWidth = 0.0;
            $mediaGap = 0.0;
            $mediaIconSize = 0.0;
            if ($showMediaIcons) {
                $mediaGap = min(0.75, $boxWidth * 0.015);
                $mediaIconSize = min($boxHeight * 0.36, $boxWidth * 0.075);
                $mediaWidth = ($mediaIconSize * 2) + $mediaGap + 1.0;
            }
            $availableWidth = max(1.0, $boxWidth - ($paddingX * 2) - $mediaWidth - $mediaGap);
            $availableHeight = max(1.0, $boxHeight - ($paddingY * 2));
            $scale = min($availableWidth / $naturalWidth, $availableHeight / $naturalHeight);
            $drawWidth = $naturalWidth * $scale;
            $drawHeight = $naturalHeight * $scale;
            $signatureAreaWidth = $boxWidth - $mediaWidth - $mediaGap;
            $drawX = $boxX + (($signatureAreaWidth - $drawWidth) / 2);
            $drawY = $boxY + (($boxHeight - $drawHeight) / 2);
            $placed = $mpdf->Image(
                $imageSource,
                $drawX,
                $drawY,
                $drawWidth,
                $drawHeight,
                '',
                '',
                true,
                true,
                false,
                false
            );
            if ($placed === false) {
                throw new \RuntimeException('No fue posible dibujar una evidencia de firma FAD.');
            }
            if ($showMediaIcons && $mediaIconSize > 0) {
                $iconsWidth = ($mediaIconSize * 2) + $mediaGap;
                $iconsX = min(
                    $drawX + $drawWidth + 0.9,
                    $boxX + $boxWidth - $paddingX - $iconsWidth
                );
                $iconsY = $boxY + (($boxHeight - $mediaIconSize) / 2);
                $this->drawMediaIcon($mpdf, $iconsX, $iconsY, $mediaIconSize, 'video');
                $this->drawMediaIcon(
                    $mpdf,
                    $iconsX + $mediaIconSize + $mediaGap,
                    $iconsY,
                    $mediaIconSize,
                    'audio'
                );
                $mpdf->SetDrawColor(55, 190, 92);
                $mpdf->SetLineWidth(0.3);
                $separatorX = $iconsX - 0.8;
                $mpdf->Line($separatorX, $iconsY, $separatorX, $iconsY + $mediaIconSize);
            }
        }
    }

    private function drawMediaIcon(Mpdf $mpdf, float $x, float $y, float $size, string $kind): void
    {
        $mpdf->SetDrawColor(220, 53, 84);
        $mpdf->SetLineWidth(0.3);
        $mpdf->Rect($x, $y, $size, $size, 'D');
        if ($kind === 'video') {
            $mpdf->Line($x + ($size * 0.38), $y + ($size * 0.28), $x + ($size * 0.38), $y + ($size * 0.72));
            $mpdf->Line($x + ($size * 0.38), $y + ($size * 0.28), $x + ($size * 0.70), $y + ($size * 0.50));
            $mpdf->Line($x + ($size * 0.70), $y + ($size * 0.50), $x + ($size * 0.38), $y + ($size * 0.72));
            return;
        }
        $centerX = $x + ($size * 0.50);
        $mpdf->Circle($centerX, $y + ($size * 0.39), $size * 0.14, 'D');
        $mpdf->Line($centerX, $y + ($size * 0.53), $centerX, $y + ($size * 0.70));
        $mpdf->Line($x + ($size * 0.37), $y + ($size * 0.70), $x + ($size * 0.63), $y + ($size * 0.70));
    }

    private function placeVerificationCertificate(
        Mpdf $mpdf,
        int $page,
        float $pageWidth,
        float $pageHeight,
        array $box,
        string $verificationCode
    ): void {
        if ((int) ($box['page'] ?? 0) !== $page) return;
        $x1 = (float) ($box['positionX1'] ?? -1);
        $x2 = (float) ($box['positionX2'] ?? -1);
        $y1 = (float) ($box['positionY1'] ?? -1);
        $y2 = (float) ($box['positionY2'] ?? -1);
        if ($x1 < 0 || $y1 < 0 || $x2 > 1 || $y2 > 1 || $x2 <= $x1 || $y2 <= $y1) {
            throw new \RuntimeException('La posicion del certificado FAD esta fuera de la pagina.');
        }

        $x = $x1 * $pageWidth;
        $y = $y1 * $pageHeight;
        $width = ($x2 - $x1) * $pageWidth;
        $height = ($y2 - $y1) * $pageHeight;
        $padding = min(0.9, $height * 0.08);
        $mpdf->SetDrawColor(55, 190, 92);
        $mpdf->SetLineWidth(0.35);
        $mpdf->Rect($x, $y, $width, $height, 'D');
        $mpdf->SetTextColor(25, 25, 25);
        $mpdf->SetFont('dejavusans', 'B', max(2.8, min(4.0, $height * 0.34)));
        $mpdf->Text($x + $padding, $y + ($height * 0.25), 'Código de identidad y verificación:');
        $mpdf->SetFont('courier', '', max(2.0, min(2.8, $height * 0.22)));
        $mpdf->Text($x + $padding, $y + ($height * 0.49), $verificationCode);
        $mpdf->SetFont('dejavusans', '', max(2.4, min(3.4, $height * 0.28)));
        $mpdf->Text(
            $x + $padding,
            $y + ($height * 0.78),
            'Certificado de Constancia de Conservación (.con)'
        );
        $iconSize = min(3.0, $height * 0.28);
        $iconX = $x + $width - $padding - $iconSize;
        $iconY = $y + $height - $padding - $iconSize;
        $mpdf->SetDrawColor(220, 53, 84);
        $mpdf->Rect($iconX, $iconY, $iconSize, $iconSize, 'D');
        $mpdf->SetTextColor(220, 53, 84);
        $mpdf->SetFont('dejavusans', 'B', max(2.0, $iconSize * 0.55));
        $mpdf->Text($iconX + 0.35, $iconY + ($iconSize * 0.72), 'FAD');
        $mpdf->SetTextColor(0, 0, 0);
    }

    private function signatureInfo(string $content): array
    {
        $info = @getimagesizefromstring($content);
        if (!is_array($info) || ($info['mime'] ?? '') !== 'image/png'
            || (int) ($info[0] ?? 0) < 10 || (int) ($info[1] ?? 0) < 10) {
            throw new \RuntimeException('FAD no publico una imagen PNG valida para una de las firmas.');
        }
        return $info;
    }

    private function assertVideo(string $content, string $signer): void
    {
        $this->assertMovEvidence($content, "video del {$signer}");
    }

    private function assertMovEvidence(string $content, string $label): void
    {
        if (strlen($content) < 512 || strpos(substr($content, 0, 64), 'ftyp') === false) {
            throw new \RuntimeException("FAD no publico una evidencia MOV valida para {$label}.");
        }
    }

    /**
     * mPDF necesita GD para PNG RGBA. Los servidores Sparta no dependen de
     * esa extension, por lo que se aplana el alfa sobre blanco usando solo
     * zlib y el formato PNG estandar de 8 bits.
     */
    private function flattenPngAlpha(string $png): string
    {
        if (!str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
            throw new \RuntimeException('La evidencia de firma FAD no es PNG.');
        }
        $offset = 8;
        $ihdr = null;
        $idat = '';
        $length = strlen($png);
        while ($offset + 12 <= $length) {
            $chunkLength = unpack('N', substr($png, $offset, 4))[1];
            $type = substr($png, $offset + 4, 4);
            $data = substr($png, $offset + 8, $chunkLength);
            if (strlen($data) !== $chunkLength) break;
            if ($type === 'IHDR') $ihdr = $data;
            if ($type === 'IDAT') $idat .= $data;
            $offset += 12 + $chunkLength;
            if ($type === 'IEND') break;
        }
        if ($ihdr === null || strlen($ihdr) !== 13 || $idat === '') {
            throw new \RuntimeException('La evidencia PNG FAD esta incompleta.');
        }
        $header = unpack('Nwidth/Nheight/Cbit/Ccolor/Ccompression/Cfilter/Cinterlace', $ihdr);
        $width = (int) $header['width'];
        $height = (int) $header['height'];
        if ($width < 10 || $height < 10 || $width * $height > 12000000
            || (int) $header['bit'] !== 8 || (int) $header['color'] !== 6
            || (int) $header['compression'] !== 0 || (int) $header['filter'] !== 0
            || (int) $header['interlace'] !== 0) {
            // Los PNG RGB ya son compatibles con mPDF y no requieren cambio.
            if ((int) $header['bit'] === 8 && (int) $header['color'] === 2
                && (int) $header['interlace'] === 0) return $png;
            throw new \RuntimeException('El formato de imagen de firma FAD no es compatible.');
        }
        $raw = @gzuncompress($idat);
        $rowBytes = $width * 4;
        if (!is_string($raw) || strlen($raw) !== ($rowBytes + 1) * $height) {
            throw new \RuntimeException('No se pudo descomprimir la imagen de firma FAD.');
        }
        $previous = array_fill(0, $rowBytes, 0);
        $rgb = '';
        $cursor = 0;
        for ($y = 0; $y < $height; $y++) {
            $filter = ord($raw[$cursor++]);
            $scan = substr($raw, $cursor, $rowBytes);
            $cursor += $rowBytes;
            $decoded = [];
            for ($x = 0; $x < $rowBytes; $x++) {
                $value = ord($scan[$x]);
                $left = $x >= 4 ? $decoded[$x - 4] : 0;
                $up = $previous[$x] ?? 0;
                $upLeft = $x >= 4 ? ($previous[$x - 4] ?? 0) : 0;
                $decoded[$x] = match ($filter) {
                    0 => $value,
                    1 => ($value + $left) & 0xff,
                    2 => ($value + $up) & 0xff,
                    3 => ($value + intdiv($left + $up, 2)) & 0xff,
                    4 => ($value + $this->paeth($left, $up, $upLeft)) & 0xff,
                    default => throw new \RuntimeException('La imagen de firma FAD usa un filtro PNG desconocido.'),
                };
            }
            $rgb .= "\x00";
            for ($x = 0; $x < $rowBytes; $x += 4) {
                $alpha = $decoded[$x + 3];
                for ($channel = 0; $channel < 3; $channel++) {
                    $color = $decoded[$x + $channel];
                    $composite = intdiv(($color * $alpha) + (255 * (255 - $alpha)) + 127, 255);
                    $rgb .= chr($composite);
                }
            }
            $previous = $decoded;
        }
        $compressed = gzcompress($rgb, 9);
        if ($compressed === false) {
            throw new \RuntimeException('No se pudo preparar la imagen visible de firma FAD.');
        }
        $newHeader = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        return "\x89PNG\r\n\x1a\n"
            . $this->pngChunk('IHDR', $newHeader)
            . $this->pngChunk('IDAT', $compressed)
            . $this->pngChunk('IEND', '');
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }

    private function paeth(int $left, int $up, int $upLeft): int
    {
        $estimate = $left + $up - $upLeft;
        $leftDistance = abs($estimate - $left);
        $upDistance = abs($estimate - $up);
        $upLeftDistance = abs($estimate - $upLeft);
        if ($leftDistance <= $upDistance && $leftDistance <= $upLeftDistance) return $left;
        return $upDistance <= $upLeftDistance ? $up : $upLeft;
    }

    private function temporaryFile(string $prefix, string $suffix, string $content): string
    {
        $base = tempnam(sys_get_temp_dir(), $prefix);
        if ($base === false) throw new \RuntimeException('No fue posible reservar un archivo temporal FAD.');
        @unlink($base);
        $file = $base . $suffix;
        if (file_put_contents($file, $content, LOCK_EX) !== strlen($content)) {
            @unlink($file);
            throw new \RuntimeException('No fue posible preparar una evidencia temporal FAD.');
        }
        return $file;
    }
}
