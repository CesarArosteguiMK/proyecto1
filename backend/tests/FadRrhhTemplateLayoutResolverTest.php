<?php

use PHPUnit\Framework\TestCase;
use Services\FadRrhhTemplateCatalog;
use Services\FadRrhhTemplateLayoutResolver;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

final class FadRrhhTemplateLayoutResolverTest extends TestCase
{
    /** @dataProvider remainingTemplateProvider */
    public function testContratoGeneralYPensionamaxSiguenLaLineaRealDelPdf(string $templateCode): void
    {
        $template = (new FadRrhhTemplateCatalog())->get($templateCode);
        $page = (int) $template['expected_pages'];
        $resolved = (new FadRrhhTemplateLayoutResolver())->resolve($template, [
            'signature_page' => $page,
            'page_height_mm' => 342.9,
            'signature_line_y_mm' => 230.0,
            'signature_table_end_y_mm' => 254.0,
        ]);
        $last = $page - 1;

        self::assertSame('generated_pdf', $resolved['layout_source']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $resolved['layout_fingerprint']);
        self::assertEqualsWithDelta((230.0 + 3.75) / 342.9, $resolved['worker_signatures'][$last]['positionY2'], 0.000001);
        self::assertSame($resolved['worker_signatures'][$last]['positionY2'], $resolved['legal_signatures'][$last]['positionY2']);
        self::assertSame($template['worker_signatures'][0], $resolved['worker_signatures'][0]);
        self::assertSame($template['legal_signatures'][0], $resolved['legal_signatures'][0]);
        self::assertSame(
            [$template['worker_signatures'][$last]['positionX1'], $template['worker_signatures'][$last]['positionX2']],
            [$resolved['worker_signatures'][$last]['positionX1'], $resolved['worker_signatures'][$last]['positionX2']]
        );
        self::assertGreaterThan($resolved['worker_signatures'][$last]['positionY2'], $resolved['certificate']['positionY1']);
    }

    public static function remainingTemplateProvider(): array
    {
        return [
            'contrato general' => [FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO],
            'Pensionamax' => [FadRrhhTemplateCatalog::PENSIONAMAX_NUEVO],
        ];
    }

    public function testAlineaElCasoAprobadoSinAlterarLateralesNiCoordenadasHorizontales(): void
    {
        $catalog = new FadRrhhTemplateCatalog();
        $original = $catalog->get(FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION);
        $resolved = (new FadRrhhTemplateLayoutResolver())->resolve($original, [
            'signature_page' => 8,
            'page_height_mm' => 342.9,
            'signature_line_y_mm' => 233.5525014898526,
            'signature_table_end_y_mm' => 257.67640136638937,
        ]);

        self::assertEqualsWithDelta(0.632, $resolved['legal_signatures'][7]['positionY1'], 0.0001);
        self::assertEqualsWithDelta(0.692, $resolved['legal_signatures'][7]['positionY2'], 0.0001);
        self::assertEqualsWithDelta(0.760, $resolved['certificate']['positionY1'], 0.0003);
        self::assertEqualsWithDelta(0.790, $resolved['certificate']['positionY2'], 0.0003);
        self::assertSame($original['legal_signatures'][0], $resolved['legal_signatures'][0]);
        self::assertSame($original['worker_signatures'][0], $resolved['worker_signatures'][0]);
        self::assertSame(
            [$original['legal_signatures'][7]['positionX1'], $original['legal_signatures'][7]['positionX2']],
            [$resolved['legal_signatures'][7]['positionX1'], $resolved['legal_signatures'][7]['positionX2']]
        );
        self::assertSame(
            [$original['worker_signatures'][7]['positionX1'], $original['worker_signatures'][7]['positionX2']],
            [$resolved['worker_signatures'][7]['positionX1'], $resolved['worker_signatures'][7]['positionX2']]
        );
        self::assertSame('generated_pdf', $resolved['layout_source']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $resolved['layout_fingerprint']);
    }

    public function testSigueLaTablaCuandoElContenidoLaDesplaza(): void
    {
        $template = (new FadRrhhTemplateCatalog())->get(FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION);
        $resolver = new FadRrhhTemplateLayoutResolver();
        $first = $resolver->resolve($template, [
            'signature_page' => 8, 'page_height_mm' => 342.9,
            'signature_line_y_mm' => 220.0, 'signature_table_end_y_mm' => 244.0,
        ]);
        $second = $resolver->resolve($template, [
            'signature_page' => 8, 'page_height_mm' => 342.9,
            'signature_line_y_mm' => 250.0, 'signature_table_end_y_mm' => 277.0,
        ]);

        self::assertGreaterThan(
            $first['worker_signatures'][7]['positionY2'],
            $second['worker_signatures'][7]['positionY2']
        );
        self::assertGreaterThan($first['certificate']['positionY1'], $second['certificate']['positionY1']);
        self::assertEqualsWithDelta(
            30 / 342.9,
            $second['worker_signatures'][7]['positionY2'] - $first['worker_signatures'][7]['positionY2'],
            0.00001
        );
        self::assertNotSame($first['layout_fingerprint'], $second['layout_fingerprint']);
    }

    public function testRechazaAnclasDeOtraPaginaOSinEspacio(): void
    {
        $template = (new FadRrhhTemplateCatalog())->get(FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION);
        $resolver = new FadRrhhTemplateLayoutResolver();

        foreach ([
            ['signature_page' => 7, 'page_height_mm' => 342.9, 'signature_line_y_mm' => 220, 'signature_table_end_y_mm' => 245],
            ['signature_page' => 8, 'page_height_mm' => 342.9, 'signature_line_y_mm' => 320, 'signature_table_end_y_mm' => 337],
        ] as $layout) {
            try {
                $resolver->resolve($template, $layout);
                self::fail('Una distribucion insegura no debe producir coordenadas FAD.');
            } catch (RuntimeException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }

    public function testGestorAlineaFirmasFinalesConLaTablaGenerada(): void
    {
        $catalog = new FadRrhhTemplateCatalog();
        $original = $catalog->get(FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA);
        $resolved = (new FadRrhhTemplateLayoutResolver())->resolve($original, [
            'signature_page' => 8,
            'page_height_mm' => 342.9,
            'signature_line_y_mm' => 244.0,
            'signature_table_end_y_mm' => 268.0,
        ]);

        $legal = $resolved['legal_signatures'][7];
        $worker = $resolved['worker_signatures'][7];
        self::assertEqualsWithDelta($legal['positionY1'], $worker['positionY1'], 0.000001);
        self::assertEqualsWithDelta($legal['positionY2'], $worker['positionY2'], 0.000001);
        self::assertEqualsWithDelta((244.0 + 3.75) / 342.9, $legal['positionY2'], 0.000001);
        self::assertGreaterThan($legal['positionY2'], $resolved['certificate']['positionY1']);
        self::assertSame('generated_pdf', $resolved['layout_source']);
    }
}
