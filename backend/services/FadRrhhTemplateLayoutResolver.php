<?php

namespace Services;

/**
 * Ajusta solamente las posiciones finales que dependen de la paginacion real
 * del PDF. Las firmas laterales y las coordenadas horizontales siguen siendo
 * las aprobadas en el catalogo.
 */
final class FadRrhhTemplateLayoutResolver
{
    private const SIGNATURE_HEIGHT = 0.06;
    private const CERTIFICATE_HEIGHT = 0.03;
    // El ancla se inserta al comienzo del texto subrayado; su linea visible se
    // dibuja aproximadamente 3.75 mm mas abajo por la metrica de la fuente.
    private const SIGNATURE_BASELINE_OFFSET_MM = 3.75;
    private const CERTIFICATE_TOP_GAP_MM = 3.0;

    public function resolve(array $template, array $layout): array
    {
        $page = (int) ($layout['signature_page'] ?? 0);
        $pageHeight = (float) ($layout['page_height_mm'] ?? 0);
        $lineY = (float) ($layout['signature_line_y_mm'] ?? 0);
        $tableEndY = (float) ($layout['signature_table_end_y_mm'] ?? 0);
        $expectedPage = (int) ($template['expected_pages'] ?? 0);
        if ($page !== $expectedPage) {
            throw new \RuntimeException(
                'El contenido del contrato desplazó la sección de firmas fuera de la página '
                . $expectedPage
                . ' aprobada. Corrige los datos y genera una nueva vista previa; no se enviará nada a FAD.'
            );
        }
        if ($pageHeight <= 0 || $lineY <= 0 || $tableEndY <= $lineY || $tableEndY >= $pageHeight) {
            throw new \RuntimeException('No fue posible alinear las firmas con la ultima hoja del contrato.');
        }

        $signatureY2 = ($lineY + self::SIGNATURE_BASELINE_OFFSET_MM) / $pageHeight;
        $signatureY1 = $signatureY2 - self::SIGNATURE_HEIGHT;
        $certificateY1 = ($tableEndY + self::CERTIFICATE_TOP_GAP_MM) / $pageHeight;
        $certificateY2 = $certificateY1 + self::CERTIFICATE_HEIGHT;
        if ($signatureY1 < 0 || $signatureY2 > 1
            || $certificateY1 <= $signatureY2 || $certificateY2 > 0.95
        ) {
            throw new \RuntimeException('La seccion final no tiene espacio suficiente para las firmas FAD.');
        }

        foreach (['worker_signatures', 'legal_signatures'] as $key) {
            if (!isset($template[$key]) || !is_array($template[$key])) {
                throw new \RuntimeException('La plantilla FAD no contiene sus areas de firma.');
            }
            $resolved = false;
            foreach ($template[$key] as &$box) {
                if ((int) ($box['page'] ?? 0) !== $expectedPage
                    || (float) ($box['positionX1'] ?? 1) >= 0.85
                ) {
                    continue;
                }
                $box['positionY1'] = round($signatureY1, 6);
                $box['positionY2'] = round($signatureY2, 6);
                $resolved = true;
            }
            unset($box);
            if (!$resolved) {
                throw new \RuntimeException('La plantilla FAD no contiene su firma final.');
            }
        }

        if (!isset($template['certificate']) || !is_array($template['certificate'])) {
            throw new \RuntimeException('La plantilla FAD no contiene el area de verificacion.');
        }
        $template['certificate']['positionY1'] = round($certificateY1, 6);
        $template['certificate']['positionY2'] = round($certificateY2, 6);
        $template['layout_source'] = 'generated_pdf';
        $template['layout_fingerprint'] = $this->fingerprint($template);
        return $template;
    }

    public function fingerprint(array $template): string
    {
        $coordinates = [
            'code' => (string) ($template['code'] ?? ''),
            'expected_pages' => (int) ($template['expected_pages'] ?? 0),
            'worker_signatures' => array_values($template['worker_signatures'] ?? []),
            'legal_signatures' => array_values($template['legal_signatures'] ?? []),
            'certificate' => $template['certificate'] ?? [],
        ];
        return hash('sha256', json_encode(
            $coordinates,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION
        ));
    }
}
