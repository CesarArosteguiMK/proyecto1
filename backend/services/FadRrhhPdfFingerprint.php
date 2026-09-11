<?php

namespace Services;

/**
 * Calcula una huella estable del contenido contractual de un PDF generado por
 * mPDF. mPDF crea un UUID, fechas de metadatos y un ID de trailer nuevos en
 * cada render, aunque el documento visible sea exactamente el mismo. Esos
 * valores no forman parte del contrato y provocaban falsos rechazos entre la
 * vista previa y el envio.
 */
final class FadRrhhPdfFingerprint
{
    public function calculate(string $pdfPath): string
    {
        if (!is_file($pdfPath) || filesize($pdfPath) < 1000) {
            throw new \RuntimeException('No fue posible validar el PDF contractual generado.');
        }

        $pdf = file_get_contents($pdfPath);
        if (!is_string($pdf) || !str_starts_with($pdf, '%PDF')) {
            throw new \RuntimeException('El archivo contractual generado no es un PDF valido.');
        }

        $patterns = [
            // UUID XMP aleatorio creado por MetadataWriter de mPDF.
            '/uuid:[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i',
            // Fechas XMP de creacion, modificacion y metadatos.
            '/(?<=<xmp:CreateDate>)[^<]*(?=<\/xmp:CreateDate>)/',
            '/(?<=<xmp:ModifyDate>)[^<]*(?=<\/xmp:ModifyDate>)/',
            '/(?<=<xmp:MetadataDate>)[^<]*(?=<\/xmp:MetadataDate>)/',
            // Fechas del diccionario Info del PDF.
            '/(?<=\/CreationDate \(D:)[^)]*(?=\))/',
            '/(?<=\/ModDate \(D:)[^)]*(?=\))/',
            // Identificador volatil del trailer de mPDF.
            '/(?<=\/ID \[<)[0-9a-f]{32}(?=> <[0-9a-f]{32}>\])/' . 'i',
            '/(?<=\/ID \[<[0-9a-f]{32}> <)[0-9a-f]{32}(?=>\])/' . 'i',
        ];

        foreach ($patterns as $pattern) {
            $normalized = preg_replace_callback(
                $pattern,
                static fn(array $match): string => str_repeat('0', strlen($match[0])),
                $pdf
            );
            if (!is_string($normalized)) {
                throw new \RuntimeException('No fue posible normalizar el PDF contractual.');
            }
            $pdf = $normalized;
        }

        return hash('sha256', $pdf);
    }
}
