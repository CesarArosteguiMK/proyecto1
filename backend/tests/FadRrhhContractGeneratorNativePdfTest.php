<?php

use PHPUnit\Framework\TestCase;
use Services\FadRrhhContractGenerator;
use Services\FadRrhhPdfFingerprint;
use Services\FadRrhhTemplateCatalog;
use Services\FadRrhhTemplateLayoutResolver;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

final class FadRrhhContractGeneratorNativePdfTest extends TestCase
{
    public function testLaSeccionFinalDeFirmasNoConservaElMarcoDeTabla(): void
    {
        $renderer = (string) file_get_contents(__DIR__ . '/../services/FadRrhhDocxPdfRenderer.php');
        self::assertStringContainsString('isSignatureTable', $renderer);
        self::assertStringContainsString('.contract-table.signature-table td { border: none !important;', $renderer);
        self::assertStringContainsString('.contract-table.signature-table tr:first-child td', $renderer);
    }

    /** @dataProvider templateProvider */
    public function testGeneraPdfNativoSinWordNiLibreOffice(string $templateCode, int $expectedPages, bool $expectsBackgroundImage): void
    {
        $data = $this->contractData();
        if ($templateCode === 'AMIGO_ACTUALIZACION') {
            $data['original_start_date'] = '2023-01-10';
            $data['original_position'] = 'ANALISTA DE OPERACIONES';
            $data['original_salary'] = '18000.25';
        }

        $generator = new FadRrhhContractGenerator();
        $generated = [];
        try {
            $generated = $generator->generate($templateCode, $data);
            self::assertFileExists($generated['pdf_path']);
            self::assertSame('%PDF', file_get_contents($generated['pdf_path'], false, null, 0, 4));
            self::assertGreaterThan(20000, filesize($generated['pdf_path']));
            self::assertSame($expectedPages, (int) ($generated['layout']['signature_page'] ?? 0));
            self::assertGreaterThan(0, (float) ($generated['layout']['page_height_mm'] ?? 0));
            self::assertGreaterThan(
                (float) ($generated['layout']['signature_line_y_mm'] ?? 0),
                (float) ($generated['layout']['signature_table_end_y_mm'] ?? 0)
            );
            if ($expectsBackgroundImage) {
                self::assertStringContainsString(
                    '/Subtype /Image',
                    file_get_contents($generated['pdf_path']),
                    'El PDF debe conservar el logotipo de fondo incluido en el encabezado del Word.'
                );
            }
            $reader = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir()]);
            self::assertSame($expectedPages, $reader->setSourceFile($generated['pdf_path']));
        } finally {
            if ($generated) $generator->cleanup($generated);
        }
    }

    public function templateProvider(): array
    {
        return [
            // Las marcas w:lastRenderedPageBreak del DOCX no son saltos
            // contractuales. El render nativo debe ignorarlas para no crear
            // una hoja extra (o completamente vacía) al volver a paginar.
            'amigo general' => ['AMIGO_GENERAL_NUEVO', 8, true],
            'pensionamax' => ['PENSIONAMAX_NUEVO', 9, true],
            'actualización' => ['AMIGO_ACTUALIZACION', 8, true],
            'gestor de cobranza' => ['AMIGO_GESTOR_COBRANZA', 8, false],
        ];
    }

    public function testPensionamaxUsaLaMarcaDeAguaDeFuriaMotosSinCambiarLosDemasContratos(): void
    {
        $generator = new FadRrhhContractGenerator();
        $method = new ReflectionMethod($generator, 'watermarkOverrideForTemplate');
        $method->setAccessible(true);
        $root = dirname(__DIR__, 2);

        $furia = $method->invoke(
            $generator,
            FadRrhhTemplateCatalog::PENSIONAMAX_NUEVO,
            $root
        );
        self::assertSame(
            $root . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'storage'
                . DIRECTORY_SEPARATOR . 'fad_rrhh_assets' . DIRECTORY_SEPARATOR . 'furia_motos_watermark.png',
            $furia
        );
        self::assertFileExists($furia);
        self::assertSame(
            '6229f8f134503c794773bd3052330c15c278f11c99e5aa9b81df085faf03c76e',
            hash_file('sha256', $furia),
            'El activo autorizado de Furia Motos no debe reemplazarse por el de MaxiKash.'
        );
        foreach ([
            FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO,
            FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION,
            FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA,
        ] as $templateCode) {
            self::assertNull($method->invoke($generator, $templateCode, $root));
        }
    }

    public function testActualizacionAlineaFirmasConDosDistribucionesRealesDistintas(): void
    {
        $short = $this->contractData();
        $short['original_start_date'] = '2023-01-10';
        $short['original_position'] = 'ANALISTA DE OPERACIONES';
        $short['original_salary'] = '18000.25';
        $long = $short;
        $long['full_name'] = 'PERSONA PRUEBA ACTUALIZACION FAD';
        $long['position'] = 'ANALISTA DE GESTION DE TALENTO, RECURSOS HUMANOS';
        $long['activities'] = [
            'Revisar expedientes completos de todas las personas colaboradoras',
            'Validar informacion documental, bancaria y contractual',
            'Elaborar reportes de seguimiento para el area de Capital Humano',
            'Dar seguimiento a incidencias y solicitudes internas del personal',
            'Proponer mejoras continuas en los procesos internos del departamento',
        ];

        $generator = new FadRrhhContractGenerator();
        $generated = [];
        try {
            $generated[] = $generator->generate('AMIGO_ACTUALIZACION', $short);
            $generated[] = $generator->generate('AMIGO_ACTUALIZACION', $long);
            $catalog = (new FadRrhhTemplateCatalog())->get(FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION);
            $resolver = new FadRrhhTemplateLayoutResolver();
            $first = $resolver->resolve($catalog, $generated[0]['layout']);
            $second = $resolver->resolve($catalog, $generated[1]['layout']);

            self::assertSame(8, $generated[0]['layout']['signature_page']);
            self::assertSame(8, $generated[1]['layout']['signature_page']);
            self::assertGreaterThan(
                $first['worker_signatures'][7]['positionY2'],
                $second['worker_signatures'][7]['positionY2'],
                'El recuadro debe seguir la linea impresa cuando los datos desplazan la tabla.'
            );
            self::assertGreaterThan(
                $first['certificate']['positionY1'],
                $second['certificate']['positionY1'],
                'La verificacion debe permanecer debajo de los nombres variables.'
            );
            self::assertNotSame($first['layout_fingerprint'], $second['layout_fingerprint']);
        } finally {
            foreach ($generated as $item) $generator->cleanup($item);
        }
    }

    public function testGestorAlineaFirmasConLaTablaQueGeneraElMachote(): void
    {
        $data = $this->contractData();
        $data['position'] = 'GESTOR 8 - 30';
        $data['full_name'] = 'JORGE ARTURO SOTO FUENTES';

        $generator = new FadRrhhContractGenerator();
        $generated = [];
        try {
            $generated = $generator->generate(FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA, $data);
            $template = (new FadRrhhTemplateCatalog())->get(FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA);
            $resolved = (new FadRrhhTemplateLayoutResolver())->resolve($template, $generated['layout']);
            $last = (int) $template['expected_pages'] - 1;

            self::assertSame(8, (int) $generated['layout']['signature_page']);
            self::assertEqualsWithDelta(
                ((float) $generated['layout']['signature_line_y_mm'] + 3.75)
                    / (float) $generated['layout']['page_height_mm'],
                $resolved['legal_signatures'][$last]['positionY2'],
                0.000001
            );
            self::assertSame(
                $resolved['legal_signatures'][$last]['positionY2'],
                $resolved['worker_signatures'][$last]['positionY2']
            );
            self::assertGreaterThan(
                $resolved['legal_signatures'][$last]['positionY2'],
                $resolved['certificate']['positionY1']
            );
        } finally {
            if ($generated) $generator->cleanup($generated);
        }
    }

    public function testTodosLosContratosUsanLaFechaProgramadaDeFirmaEnLaLeyendaFinal(): void
    {
        $generator = new FadRrhhContractGenerator();
        $method = new ReflectionMethod($generator, 'generatorPayload');
        $method->setAccessible(true);
        $data = $this->contractData();
        $data['start_date'] = '2026-08-20';
        $data['signature_date'] = '2026-08-18';

        $gestor = $method->invoke($generator, FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA, $data);
        self::assertSame('20 de agosto de 2026', $gestor['start_date_text']);
        self::assertSame('18 de agosto de 2026', $gestor['signature_date_text']);

        $general = $method->invoke($generator, FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO, $data);
        self::assertSame('18 de agosto de 2026', $general['signature_date_text']);
        $pensionamax = $method->invoke($generator, FadRrhhTemplateCatalog::PENSIONAMAX_NUEVO, $data);
        self::assertSame('18 de agosto de 2026', $pensionamax['signature_date_text']);
    }

    public function testGestorCalculaLaCuotaDiariaConElDivisorDefinidoPorNominas(): void
    {
        $generator = new FadRrhhContractGenerator();
        $method = new ReflectionMethod($generator, 'generatorPayload');
        $method->setAccessible(true);
        $data = $this->contractData();
        $data['salary'] = '13502.08';

        $payload = $method->invoke($generator, FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA, $data);

        self::assertSame(444.15, $payload['daily_salary']);
        self::assertSame('CUATROCIENTOS CUARENTA Y CUATRO', $payload['daily_salary_words']);
        self::assertSame(15, $payload['daily_salary_cents']);
    }

    public function testHuellaPdfIgnoraSoloMetadatosVolatilesDeMpdf(): void
    {
        $data = $this->contractData();
        $data['position'] = 'GESTOR 8 - 30';
        $data['full_name'] = 'JORGE ARTURO SOTO FUENTES';
        $generator = new FadRrhhContractGenerator();
        $generated = [];

        try {
            $generated[] = $generator->generate(FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA, $data);
            // La revision humana y el TOTP siempre separan ambos renders. El
            // segundo distinto reproduce la fecha tecnica que agrega mPDF.
            sleep(1);
            $generated[] = $generator->generate(FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA, $data);
            $fingerprint = new FadRrhhPdfFingerprint();

            self::assertNotSame(
                hash_file('sha256', $generated[0]['pdf_path']),
                hash_file('sha256', $generated[1]['pdf_path']),
                'mPDF debe evidenciar que sus metadatos tecnicos cambian en cada render.'
            );
            self::assertSame(
                $fingerprint->calculate($generated[0]['pdf_path']),
                $fingerprint->calculate($generated[1]['pdf_path']),
                'Dos contratos visibles iguales deben conservar la misma huella contractual.'
            );

            $changed = $data;
            $changed['full_name'] = 'OTRA PERSONA PARA VALIDAR CAMBIO';
            $generated[] = $generator->generate(FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA, $changed);
            self::assertNotSame(
                $fingerprint->calculate($generated[0]['pdf_path']),
                $fingerprint->calculate($generated[2]['pdf_path']),
                'Un cambio contractual visible debe seguir bloqueando el envio.'
            );
        } finally {
            foreach ($generated as $item) $generator->cleanup($item);
        }
    }

    /** @dataProvider templateProvider */
    public function testVistaPreviaYEnvioRegeneradoConservanLasMismasHuellas(
        string $templateCode,
        int $expectedPages,
        bool $expectsBackgroundImage
    ): void {
        $data = $this->contractData();
        if ($templateCode === FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION) {
            $data['original_start_date'] = '2023-01-10';
            $data['original_position'] = 'ANALISTA DE OPERACIONES';
            $data['original_salary'] = '18000.25';
        }

        $generator = new FadRrhhContractGenerator();
        $generated = [];
        try {
            $generated[] = $generator->generate($templateCode, $data);
            $generated[] = $generator->generate($templateCode, $data);
            $catalog = (new FadRrhhTemplateCatalog())->get($templateCode);
            $resolver = new FadRrhhTemplateLayoutResolver();
            $previewLayout = $resolver->resolve($catalog, $generated[0]['layout']);
            $sendLayout = $resolver->resolve($catalog, $generated[1]['layout']);
            $pdfFingerprint = new FadRrhhPdfFingerprint();

            self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $previewLayout['layout_fingerprint']);
            self::assertSame(
                $previewLayout['layout_fingerprint'],
                $sendLayout['layout_fingerprint'],
                'La misma captura no debe bloquearse al regenerar las posiciones antes de enviar.'
            );
            self::assertSame(
                $pdfFingerprint->calculate($generated[0]['pdf_path']),
                $pdfFingerprint->calculate($generated[1]['pdf_path']),
                'El mismo contrato visible no debe bloquearse por metadatos técnicos de mPDF.'
            );
        } finally {
            foreach ($generated as $item) $generator->cleanup($item);
        }
    }

    public function testActualizacionBloqueaContenidoQueEmpujaFirmasFueraDeLaUltimaHojaAprobada(): void
    {
        $overflow = $this->contractData();
        $overflow['original_start_date'] = '2023-01-10';
        $overflow['original_position'] = 'ANALISTA DE OPERACIONES';
        $overflow['original_salary'] = '18000.25';
        $overflow['activities'] = array_map(
            static fn(int $number): string => 'Actividad ' . $number . ': ' . str_repeat(
                'registrar, validar y documentar detalladamente los procesos internos del area; ',
                3
            ),
            range(1, 8)
        );

        $generator = new FadRrhhContractGenerator();
        $generated = $generator->generate('AMIGO_ACTUALIZACION', $overflow);
        try {
            self::assertSame(
                9,
                (int) ($generated['layout']['signature_page'] ?? 0),
                'El caso de prueba debe desplazar la tabla final a la pagina 9.'
            );
            $catalog = (new FadRrhhTemplateCatalog())->get(FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION);
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage(
                'El contenido del contrato desplazó la sección de firmas fuera de la página 8 aprobada. '
                . 'Corrige los datos y genera una nueva vista previa; no se enviará nada a FAD.'
            );
            (new FadRrhhTemplateLayoutResolver())->resolve($catalog, $generated['layout']);
        } finally {
            $generator->cleanup($generated);
        }
    }

    private function contractData(): array
    {
        return [
            'full_name' => 'EDUARDO LONGINOS MANUEL', 'nationality' => 'MEXICANA', 'birth_date' => '1996-04-21',
            'sex' => 'MASCULINO', 'age' => 30, 'marital_status' => 'SOLTERO', 'rfc' => 'LOME960421Q14',
            'curp' => 'LOME960421HHGNND01', 'nss' => '22169689001',
            'address' => 'Carmen 16, Centro, Cuauhtémoc, Ciudad de México, 06020', 'email' => 'persona@example.com',
            'phone' => '7712443786', 'emergency_contacts' => 'Catalina Manuel Andrade 8338279000',
            'clabe' => '014296566912809031', 'account_number' => '56-69128090-3', 'bank' => 'SANTANDER',
            'position' => 'AUDITOR', 'salary' => '27812.50', 'start_date' => '2026-08-20',
            'signature_date' => '2026-08-18',
            'activities' => ['Revisar expedientes', 'Validar información', 'Elaborar reportes', 'Dar seguimiento', 'Proponer mejoras'],
            'beneficiaries' => [
                ['name' => 'Catalina Manuel Andrade', 'relationship' => 'Madre', 'percentage' => 50],
                ['name' => 'Bernabe Longinos Marcelino', 'relationship' => 'Padre', 'percentage' => 50],
            ],
        ];
    }
}
