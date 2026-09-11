<?php

use PHPUnit\Framework\TestCase;
use Services\FadRrhhService;

require_once __DIR__ . '/../models/FadRrhh.php';
require_once __DIR__ . '/../services/FadRrhhPortalClient.php';
require_once __DIR__ . '/../services/FadRrhhTemplateCatalog.php';
require_once __DIR__ . '/../services/FadRrhhService.php';

final class FadRrhhServiceFakeTransport implements \Services\FadRrhhHttpTransport
{
    public array $requests = [];
    public function __construct(private array $responses = []) {}
    public function request(string $method, string $url, array $headers = [], $body = null): array
    {
        $this->requests[] = compact('method', 'url', 'headers', 'body');
        if (!$this->responses) throw new RuntimeException('No se esperaba una llamada adicional a FAD.');
        return array_shift($this->responses);
    }
}

final class FadRrhhServiceTest extends TestCase
{
    public function testPreparacionNoRompeFlujoHeredado(): void
    {
        $result = FadRrhhService::evaluarEvidencia(
            ['enabled' => false, 'enforce_signed' => false, 'api_ready' => false],
            null
        );

        self::assertTrue($result['permitido']);
        self::assertSame('NOT_STARTED', $result['estatus']);
    }

    public function testConfiguracionObligatoriaIncompletaBloqueaAlta(): void
    {
        $result = FadRrhhService::evaluarEvidencia(
            ['enabled' => true, 'enforce_signed' => true, 'api_ready' => false],
            ['estatus' => 'PENDING']
        );

        self::assertFalse($result['permitido']);
        self::assertStringContainsString('configuración API', $result['motivo']);
    }

    public function testFirmaSinPdfVerificadoNoEsSuficiente(): void
    {
        $result = FadRrhhService::evaluarEvidencia(
            ['enabled' => true, 'enforce_signed' => true, 'api_ready' => true],
            ['estatus' => 'SIGNED', 'pdf_firmado_ruta' => null, 'pdf_firmado_sha256' => null]
        );

        self::assertFalse($result['permitido']);
        self::assertStringContainsString('PDF final', $result['motivo']);
    }

    public function testFirmaYPdfVerificadoPermitenAlta(): void
    {
        $result = FadRrhhService::evaluarEvidencia(
            ['enabled' => true, 'enforce_signed' => true, 'api_ready' => true],
            [
                'estatus' => 'SIGNED',
                'pdf_firmado_ruta' => 'fad-rrhh://solicitud/manifest/complete-embedded-v3.pdf',
                'pdf_firmado_sha256' => str_repeat('a', 64),
            ]
        );

        self::assertTrue($result['permitido']);
        self::assertSame('SIGNED', $result['estatus']);
    }

    public function testPdfHeredadoFueraDelManifiestoNoSeConsideraFirmado(): void
    {
        $record = [
            'estatus' => 'SIGNED',
            'pdf_firmado_ruta' => 'fad-rrhh://solicitud/signed.pdf',
            'pdf_firmado_sha256' => str_repeat('b', 64),
        ];

        self::assertFalse(FadRrhhService::pdfFirmadoFinalVerificado($record));
        $result = FadRrhhService::evaluarEvidencia(
            ['enabled' => true, 'enforce_signed' => true, 'api_ready' => true],
            $record
        );
        self::assertFalse($result['permitido']);
        self::assertStringContainsString('manifiesto de evidencias', $result['motivo']);
    }

    public function testPdfVisualAnteriorSeRegeneraPorqueNoIncluyeVideosNiConstancia(): void
    {
        self::assertFalse(FadRrhhService::pdfFirmadoFinalVerificado([
            'estatus' => 'SIGNED',
            'pdf_firmado_ruta' => 'fad-rrhh://solicitud/manifest/visible-signed.pdf',
            'pdf_firmado_sha256' => str_repeat('c', 64),
        ]));
        self::assertFalse(FadRrhhService::pdfFirmadoFinalVerificado([
            'estatus' => 'SIGNED',
            'pdf_firmado_ruta' => 'fad-rrhh://solicitud/manifest/complete-visible-v2.pdf',
            'pdf_firmado_sha256' => str_repeat('d', 64),
        ]));
    }

    public function testSincronizacionArchivaSoloElPdfFinalDelManifiestoSinDuplicarlo(): void
    {
        $candidateSync = $this->serviceMethodSection(
            'public function sincronizar(',
            'public function sincronizarPersona('
        );
        $employeeSync = $this->serviceMethodSection(
            'public function sincronizarPersona(',
            'private function sincronizarEvidenciasPersona('
        );
        foreach ([$candidateSync, $employeeSync] as $source) {
            self::assertStringContainsString('downloadVisiblySignedPdfFromManifest(', $source);
            self::assertStringNotContainsString('downloadSignedPdf($token', $source);
        }
        self::assertStringContainsString('guardarContratoFirmadoFadUnaVez(', $candidateSync);
        self::assertStringContainsString('/manifest/complete-embedded-v3.pdf', $candidateSync);

        $candidateModel = (string) file_get_contents(__DIR__ . '/../models/Candidatos.php');
        self::assertStringContainsString('public static function guardarContratoFirmadoFadUnaVez(', $candidateModel);
        self::assertStringContainsString('SELECT GET_LOCK(', $candidateModel);
        self::assertStringContainsString('SELECT RELEASE_LOCK(', $candidateModel);
        self::assertStringContainsString("DELETE FROM candidato_documento", $candidateModel);
    }

    public function testConfiguracionNoAceptaEtiquetasComoIdsNiJson(): void
    {
        $names = [
            'FAD_RRHH_ENABLED', 'FAD_RRHH_USERNAME', 'FAD_RRHH_PASSWORD',
            'FAD_RRHH_COUNTRY_ID', 'FAD_RRHH_REQUISITION_TYPE_ID', 'FAD_RRHH_SIGN_TIME_ID',
            'FAD_RRHH_TEMPLATE_AMIGO_GENERAL_APPROVED',
            'FAD_RRHH_TEMPLATE_AMIGO_ACTUALIZACION_APPROVED',
            'FAD_RRHH_TEMPLATE_PENSIONAMAX_APPROVED',
            'FAD_RRHH_TEMPLATE_GESTOR_COBRANZA_APPROVED',
        ];
        $previous = [];
        foreach ($names as $name) {
            $previous[$name] = getenv($name);
        }
        try {
            putenv('FAD_RRHH_ENABLED=1');
            putenv('FAD_RRHH_USERNAME=cuenta');
            putenv('FAD_RRHH_PASSWORD=secreto');
            putenv('FAD_RRHH_COUNTRY_ID=Mexico');
            putenv('FAD_RRHH_REQUISITION_TYPE_ID=laboral');
            putenv('FAD_RRHH_SIGN_TIME_ID=vigencia');

            $config = (new FadRrhhService())->configuracion();

            self::assertTrue($config['api_ready']);
            self::assertFalse($config['flow_ready']);
            self::assertSame(
                ['country_id', 'requisition_type_id', 'sign_time_id', 'approved_template', 'candidate_relay'],
                $config['flow_missing']
            );
        } finally {
            foreach ($previous as $name => $value) {
                $value === false ? putenv($name) : putenv($name . '=' . $value);
            }
        }
    }

    public function testCatalogoSeparaEmpresaFirmanteLegalYPaginacion(): void
    {
        $catalog = new \Services\FadRrhhTemplateCatalog();
        $amigo = $catalog->get('AMIGO_GENERAL_NUEVO');
        $pensionamax = $catalog->get('PENSIONAMAX_NUEVO');
        $actualizacion = $catalog->get('AMIGO_ACTUALIZACION');
        $gestor = $catalog->get('AMIGO_GESTOR_COBRANZA');

        self::assertSame(8, $amigo['expected_pages']);
        self::assertCount(8, $amigo['worker_signatures']);
        self::assertCount(8, $amigo['legal_signatures']);
        self::assertSame(8, $amigo['worker_signatures'][7]['page']);
        self::assertSame(0.52, $amigo['worker_signatures'][7]['positionX1']);
        self::assertSame(0.594, $amigo['legal_signatures'][7]['positionY1']);
        self::assertSame(0.654, $amigo['worker_signatures'][7]['positionY2']);
        self::assertSame('MARIA DEL CARMEN JARAMILLO CAMACHO', $pensionamax['legal_signer_name']);
        self::assertSame(9, $pensionamax['expected_pages']);
        self::assertCount(9, $pensionamax['worker_signatures']);
        self::assertCount(9, $pensionamax['legal_signatures']);
        self::assertSame(9, $pensionamax['worker_signatures'][8]['page']);
        self::assertSame(0.15, $pensionamax['legal_signatures'][8]['positionX1']);
        self::assertSame(0.455, $pensionamax['legal_signatures'][8]['positionY1']);
        self::assertSame(0.515, $pensionamax['worker_signatures'][8]['positionY2']);
        self::assertSame('GABRIELA LUCERO SANCHEZ', $actualizacion['legal_signer_name']);
        self::assertSame(8, $actualizacion['expected_pages']);
        self::assertSame('EMPLOYEE', $actualizacion['subject_scope']);
        self::assertCount(8, $actualizacion['worker_signatures']);
        self::assertCount(8, $actualizacion['legal_signatures']);
        self::assertSame(0.632, $actualizacion['legal_signatures'][7]['positionY1']);
        self::assertSame(0.692, $actualizacion['worker_signatures'][7]['positionY2']);
        self::assertSame('CANDIDATE', $pensionamax['subject_scope']);
        self::assertTrue($pensionamax['generator_supported']);
        self::assertSame(1, $pensionamax['beneficiaries_min']);
        self::assertSame(8, $pensionamax['beneficiaries_max']);
        self::assertTrue($actualizacion['generator_supported']);
        self::assertSame(1, $actualizacion['beneficiaries_min']);
        self::assertSame(8, $actualizacion['beneficiaries_max']);
        self::assertTrue($gestor['generator_supported']);
        self::assertSame(8, $gestor['expected_pages']);
        self::assertSame(1, $gestor['beneficiaries_min']);
        self::assertSame(8, $gestor['beneficiaries_max']);
        self::assertSame(0.657, $gestor['legal_signatures'][7]['positionY1']);
        self::assertSame(0.722, $gestor['worker_signatures'][7]['positionY2']);
    }

    public function testTodasLasHojasSalvoLaUltimaConservanFirmasLaterales(): void
    {
        $catalog = new \Services\FadRrhhTemplateCatalog();
        foreach ([
            \Services\FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO,
            \Services\FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION,
            \Services\FadRrhhTemplateCatalog::PENSIONAMAX_NUEVO,
            \Services\FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA,
        ] as $code) {
            $template = $catalog->get($code);
            $pages = (int) $template['expected_pages'];
            for ($page = 1; $page < $pages; $page++) {
                $legal = array_values(array_filter(
                    $template['legal_signatures'],
                    static fn(array $box): bool => (int) $box['page'] === $page
                        && (float) $box['positionX1'] === 0.88
                        && (float) $box['positionX2'] === 0.985
                        && (float) $box['positionY1'] === 0.35
                        && (float) $box['positionY2'] === 0.44
                ));
                $worker = array_values(array_filter(
                    $template['worker_signatures'],
                    static fn(array $box): bool => (int) $box['page'] === $page
                        && (float) $box['positionX1'] === 0.88
                        && (float) $box['positionX2'] === 0.985
                        && (float) $box['positionY1'] === 0.46
                        && (float) $box['positionY2'] === 0.55
                ));
                self::assertCount(1, $legal, $code . ' debe incluir M lateral en la pagina ' . $page);
                self::assertCount(1, $worker, $code . ' debe incluir C lateral en la pagina ' . $page);
            }
            $lastLegalLateral = array_filter(
                $template['legal_signatures'],
                static fn(array $box): bool => (int) $box['page'] === $pages && (float) $box['positionX1'] >= 0.85
            );
            $lastWorkerLateral = array_filter(
                $template['worker_signatures'],
                static fn(array $box): bool => (int) $box['page'] === $pages && (float) $box['positionX1'] >= 0.85
            );
            self::assertCount(0, $lastLegalLateral, $code . ' no debe incluir M lateral en la ultima pagina');
            self::assertCount(0, $lastWorkerLateral, $code . ' no debe incluir C lateral en la ultima pagina');
            self::assertSame($pages, (int) $template['certificate']['page']);
            self::assertSame(0.15, (float) $template['certificate']['positionX1']);
            self::assertSame(0.33, (float) $template['certificate']['positionX2']);
            $expectedCertificateY = match ($code) {
                \Services\FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION => [0.76, 0.79],
                \Services\FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA => [0.80, 0.83],
                \Services\FadRrhhTemplateCatalog::PENSIONAMAX_NUEVO => [0.61, 0.64],
                default => [0.76, 0.79],
            };
            self::assertSame($expectedCertificateY[0], (float) $template['certificate']['positionY1']);
            self::assertSame($expectedCertificateY[1], (float) $template['certificate']['positionY2']);
        }
    }

    public function testContratoDeActualizacionNoApareceEnFlujoDeCandidato(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'withCandidateTemplates');
        $method->setAccessible(true);

        $state = $method->invoke($service, [], ['id_empresa' => 1, 'nombre_puesto' => 'ANALISTA']);
        $codes = array_column($state['plantillas_disponibles'], 'code');

        self::assertContains('AMIGO_GENERAL_NUEVO', $codes);
        self::assertNotContains('AMIGO_GESTOR_COBRANZA', $codes);
        self::assertNotContains('AMIGO_ACTUALIZACION', $codes);
    }

    /** @dataProvider puestosGestorProvider */
    public function testPuestosGestorUsanExclusivamenteMachoteDeCobranza(string $position): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'withCandidateTemplates');
        $method->setAccessible(true);

        $state = $method->invoke($service, [], ['id_empresa' => 1, 'nombre_puesto' => $position]);

        self::assertSame(
            ['AMIGO_GESTOR_COBRANZA'],
            array_column($state['plantillas_disponibles'], 'code')
        );
    }

    public function puestosGestorProvider(): array
    {
        return [
            'gestor simple' => ['Gestor'],
            'gestor 1 a 7' => ['Gestor 1 - 7'],
            'gestor 8 a 30' => ['GESTOR 8-30'],
            'gestor 30 mas' => ['Gestor 30+'],
            'gestor de cobranza' => ['Gestor de Cobranza'],
        ];
    }

    public function testRepresentanteLegalPermiteUnaDiferenciaTipograficaUnica(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'findLegalSigner');
        $method->setAccessible(true);

        $result = $method->invoke($service, [
            ['signerId' => 'legal-1', 'fullName' => 'GABRIELA LUCERO SANCHEZ.'],
            ['signerId' => 'otro', 'fullName' => 'PERSONA COMPLETAMENTE DISTINTA'],
        ], 'GABRIELA LUCERO SANCHEZ');

        self::assertSame('legal-1', $result['signerId']);
    }

    public function testReintentoReutilizaFirmanteYaCreadoSinDuplicarlo(): void
    {
        $transport = new FadRrhhServiceFakeTransport();
        $service = new FadRrhhService(new \Services\FadRrhhPortalClient($transport));
        $method = new ReflectionMethod($service, 'resolveOrCreateWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke($service, 'token', 'user', [[
            'signerId' => 'firmante-existente',
            'fullName' => 'FRIDA XIMENA SEGURA CADENA',
            'companyEmail' => 'frida@example.com',
            'phone' => '+52 5521531988',
        ]], [], 'Frida Ximena Segura Cadena', 'FRIDA@example.com', '5521531988');

        self::assertSame('firmante-existente', $id);
        self::assertCount(0, $transport->requests, 'No debe volver a crear al colaborador en FAD.');
    }

    public function testCorreccionReutilizaFirmanteDelCicloAnteriorConMismoRelayTelefonoYNombre(): void
    {
        $transport = new FadRrhhServiceFakeTransport();
        $service = new FadRrhhService(new \Services\FadRrhhPortalClient($transport));
        $method = new ReflectionMethod($service, 'resolveOrCreateWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke($service, 'token', 'user', [[
            'signerId' => 'firmante-ciclo-anterior',
            'fullName' => 'FRIDA XIMENA SEGURA CADENA',
            'companyEmail' => 'capital.humano+fad-' . str_repeat('a', 32) . '@maxikash.mx',
            'phone' => '+52 5521531988',
        ]], [], 'Frida Ximena Segura Cadena',
            'capital.humano+fad-' . str_repeat('b', 32) . '@maxikash.mx',
            '5521531988', true);

        self::assertSame('firmante-ciclo-anterior', $id);
        self::assertCount(0, $transport->requests, 'Una correccion no debe duplicar el telefono en FAD.');
    }

    public function testCorreccionReutilizaFirmanteLegadoDeIngridConIdentidadExacta(): void
    {
        $transport = new FadRrhhServiceFakeTransport();
        $service = new FadRrhhService(new \Services\FadRrhhPortalClient($transport));
        $method = new ReflectionMethod($service, 'resolveOrCreateWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke($service, 'token', 'user', [[
            'signerId' => 'firmante-legado-ingrid',
            'fullName' => 'INGRID GISELLE RUISECO JIMENEZ',
            'email' => 'igiseller@icloud.com',
            'phone' => '+52 5562185167',
        ]], [], 'INGRID GISELLE RUISECO JIMENEZ',
            'capital.humano+fad-' . str_repeat('b', 32) . '@maxikash.mx',
            '5562185167', true, 'igiseller@icloud.com');

        self::assertSame('firmante-legado-ingrid', $id);
        self::assertCount(0, $transport->requests, 'No debe intentar registrar nuevamente el telefono de Ingrid.');
    }

    /** @dataProvider identidadLegadaDistintaProvider */
    public function testCorreccionNoReutilizaFirmanteLegadoSiLaIdentidadNoCoincide(
        string $name,
        string $email,
        string $phone
    ): void {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'findWorkerSigner');
        $method->setAccessible(true);
        $signers = [[
            'signerId' => 'firmante-ajeno',
            'fullName' => $name,
            'email' => $email,
            'phone' => $phone,
        ]];

        $result = $method->invoke(
            $service,
            $signers,
            'INGRID GISELLE RUISECO JIMENEZ',
            'capital.humano+fad-' . str_repeat('b', 32) . '@maxikash.mx',
            '5562185167',
            true,
            'igiseller@icloud.com'
        );

        self::assertNull($result);
    }

    public static function identidadLegadaDistintaProvider(): array
    {
        return [
            'nombre distinto' => ['OTRA PERSONA', 'igiseller@icloud.com', '5562185167'],
            'correo distinto' => ['INGRID GISELLE RUISECO JIMENEZ', 'otra@icloud.com', '5562185167'],
            'telefono distinto' => ['INGRID GISELLE RUISECO JIMENEZ', 'igiseller@icloud.com', '5511111111'],
        ];
    }

    public function testCorreccionReconoceRespuestaRealDeFadSinFullNameNiSegundoNombre(): void
    {
        $oldRelay = 'capital.humano+fad-8fc20a7b24cd50bcba4c083abf8c385e@maxikash.mx';
        $newRelay = 'capital.humano+fad-' . str_repeat('b', 32) . '@maxikash.mx';
        $transport = new FadRrhhServiceFakeTransport();
        $service = new FadRrhhService(new \Services\FadRrhhPortalClient($transport));
        $method = new ReflectionMethod($service, 'resolveOrCreateWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke($service, 'token', 'user', [[
            'signerId' => '11f928c5-aef9-4193-81ac-2175a931278d',
            'name' => 'INGRID',
            'lastName' => 'RUISECO',
            'secondLastName' => 'JIMENEZ',
            'email' => $oldRelay,
            'countryCode' => '+52',
            'phone' => '5562185167',
            'fullName' => null,
        ]], [], 'INGRID GISELLE RUISECO JIMENEZ', $newRelay,
            '5562185167', true, 'igiseller@icloud.com', 'INGRID RUISECO JIMENEZ');

        self::assertSame('11f928c5-aef9-4193-81ac-2175a931278d', $id);
        self::assertCount(0, $transport->requests, 'La respuesta real de FAD debe reutilizar el firmante sin crear otro.');
    }

    public function testConflictoDeTelefonoRecuperaFirmanteTrasActualizarCatalogo(): void
    {
        $oldRelay = 'capital.humano+fad-' . str_repeat('a', 32) . '@maxikash.mx';
        $newRelay = 'capital.humano+fad-' . str_repeat('b', 32) . '@maxikash.mx';
        $transport = new FadRrhhServiceFakeTransport([
            ['status' => 200, 'headers' => [], 'body' => json_encode([
                'success' => false,
                'message' => 'El número de teléfono ya existe',
            ])],
            ['status' => 200, 'headers' => [], 'body' => json_encode(['success' => true, 'data' => [[
                'signerId' => 'firmante-recuperado',
                'fullName' => 'FRIDA XIMENA SEGURA CADENA',
                'companyEmail' => $oldRelay,
                'phone' => '5521531988',
            ]]])],
        ]);
        $service = new FadRrhhService(new \Services\FadRrhhPortalClient($transport));
        $method = new ReflectionMethod($service, 'resolveOrCreateWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke(
            $service,
            'token',
            'user',
            [],
            ['name' => 'FRIDA', 'email' => $newRelay, 'phone' => '5521531988'],
            'FRIDA XIMENA SEGURA CADENA',
            $newRelay,
            '5521531988',
            true
        );

        self::assertSame('firmante-recuperado', $id);
        self::assertCount(2, $transport->requests);
        self::assertSame('POST', $transport->requests[0]['method']);
        self::assertSame('GET', $transport->requests[1]['method']);
    }

    public function testConflictoDeTelefonoRecuperaFirmanteLegadoTrasActualizarCatalogo(): void
    {
        $newRelay = 'capital.humano+fad-' . str_repeat('b', 32) . '@maxikash.mx';
        $transport = new FadRrhhServiceFakeTransport([
            ['status' => 200, 'headers' => [], 'body' => json_encode([
                'success' => false,
                'message' => 'El número de teléfono ya existe',
            ])],
            ['status' => 200, 'headers' => [], 'body' => json_encode(['success' => true, 'data' => [[
                'signerId' => 'firmante-legado-recuperado',
                'fullName' => 'INGRID GISELLE RUISECO JIMENEZ',
                'email' => 'igiseller@icloud.com',
                'phone' => '5562185167',
            ]]])],
        ]);
        $service = new FadRrhhService(new \Services\FadRrhhPortalClient($transport));
        $method = new ReflectionMethod($service, 'resolveOrCreateWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke(
            $service,
            'token',
            'user',
            [],
            ['name' => 'INGRID', 'email' => $newRelay, 'phone' => '5562185167'],
            'INGRID GISELLE RUISECO JIMENEZ',
            $newRelay,
            '5562185167',
            true,
            'igiseller@icloud.com'
        );

        self::assertSame('firmante-legado-recuperado', $id);
        self::assertCount(2, $transport->requests);
        self::assertSame('POST', $transport->requests[0]['method']);
        self::assertSame('GET', $transport->requests[1]['method']);
    }

    public function testCorreccionRecuperaFirmanteDelContratoCanceladoActual(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'candidateHistoricalWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke($service, [
            'estatus' => 'CANCELLED',
            'worker_signer_id' => 'firmante-contrato-cancelado',
        ], [], 'CORRECTION');

        self::assertSame('firmante-contrato-cancelado', $id);
    }

    public function testCorreccionReintentadaRecuperaFirmanteDesdeHistorial(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'candidateHistoricalWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke($service, ['estatus' => 'DRAFT'], [[
            'tipo_nuevo_ciclo' => 'CORRECTION',
            'estatus' => 'CANCELLED',
            'snapshot_json' => json_encode([
                'estatus' => 'CANCELLED',
                'worker_signer_id' => 'firmante-desde-historial',
            ]),
        ]], 'CORRECTION');

        self::assertSame('firmante-desde-historial', $id);
    }

    public function testBorradorDeCorreccionConIntencionPerdidaRecuperaFirmanteDesdeHistorial(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'candidateHistoricalWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke($service, [
            'estatus' => 'DRAFT',
            'ciclo' => 2,
        ], [[
            'ciclo' => 1,
            'tipo_nuevo_ciclo' => 'CORRECTION',
            'estatus' => 'CANCELLED',
            'snapshot_json' => json_encode([
                'estatus' => 'CANCELLED',
                'worker_signer_id' => '11f928c5-aef9-4193-81ac-2175a931278d',
            ]),
        ]], 'UPDATE');

        self::assertSame('11f928c5-aef9-4193-81ac-2175a931278d', $id);
    }

    public function testCorreccionTerminalIncompletaTambienConsultaElHistorial(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'candidateHistoricalWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke($service, ['estatus' => 'ERROR'], [[
            'tipo_nuevo_ciclo' => 'CORRECTION',
            'estatus' => 'CANCELLED',
            'snapshot_json' => json_encode([
                'estatus' => 'CANCELLED',
                'signer_id' => 'firmante-rescatado',
            ]),
        ]], 'CORRECTION');

        self::assertSame('firmante-rescatado', $id);
    }

    public function testActualizacionNormalNoReutilizaFirmanteHistorico(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'candidateHistoricalWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke($service, [
            'estatus' => 'CANCELLED',
            'worker_signer_id' => 'firmante-anterior',
        ], [], 'UPDATE');

        self::assertSame('', $id);
    }

    public function testFirmanteHistoricoSoloSeReutilizaConMismaIdentidadYTelefono(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'validatedHistoricalSignerId');
        $method->setAccessible(true);
        $signers = [[
            'signerId' => 'firmante-historico',
            'fullName' => 'INGRID GISELLE RUISECO JIMENEZ',
            'phone' => '+52 5562185167',
        ]];

        self::assertSame(
            'firmante-historico',
            $method->invoke(
                $service,
                $signers,
                'firmante-historico',
                '5562185167',
                'INGRID GISELLE RUISECO JIMENEZ'
            )
        );
        self::assertSame(
            '',
            $method->invoke(
                $service,
                $signers,
                'firmante-historico',
                '5511111111',
                'INGRID GISELLE RUISECO JIMENEZ'
            )
        );
        self::assertSame(
            '',
            $method->invoke(
                $service,
                $signers,
                'otro-firmante',
                '5562185167',
                'INGRID GISELLE RUISECO JIMENEZ'
            )
        );
        self::assertSame(
            '',
            $method->invoke(
                $service,
                $signers,
                'firmante-historico',
                '5562185167',
                'INGRID RUISECO JIMENEZ'
            )
        );
    }

    public function testFirmanteCandidatoIncluyeSegundoNombreYApellidosCorrectos(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'candidateSignerPayload');
        $method->setAccessible(true);

        $payload = $method->invoke($service, [
            'nombres' => 'CRISTIAN',
            'segundo_nombre' => 'EDUARDO',
            'apellidop' => 'ANGUIANO',
            'apellidom' => 'MURGUIA',
        ], 'capital.humano+fad-prueba@maxikash.mx', '3332521225');

        self::assertSame('CRISTIAN EDUARDO', $payload['name']);
        self::assertSame('ANGUIANO', $payload['lastName']);
        self::assertSame('MURGUIA', $payload['secondLastName']);
        self::assertSame('1225', $payload['securityCode']);
    }

    public function testRecuperaFirmanteDelCatalogoCuandoPostNoDevuelveId(): void
    {
        $transport = new FadRrhhServiceFakeTransport([
            ['status' => 200, 'headers' => [], 'body' => '{"success":true}'],
            ['status' => 200, 'headers' => [], 'body' => json_encode(['success' => true, 'data' => [[
                'signer_id' => 'firmante-recuperado',
                'fullName' => 'FRIDA XIMENA SEGURA CADENA',
                'email' => 'frida@example.com',
                'phoneNumber' => '5521531988',
            ]]])],
        ]);
        $service = new FadRrhhService(new \Services\FadRrhhPortalClient($transport));
        $method = new ReflectionMethod($service, 'resolveOrCreateWorkerSignerId');
        $method->setAccessible(true);

        $id = $method->invoke(
            $service, 'token', 'user', [],
            ['name' => 'FRIDA', 'email' => 'frida@example.com', 'phone' => '5521531988'],
            'FRIDA XIMENA SEGURA CADENA', 'frida@example.com', '5521531988'
        );

        self::assertSame('firmante-recuperado', $id);
        self::assertCount(2, $transport->requests);
        self::assertStringEndsWith('/signers', $transport->requests[0]['url']);
        self::assertSame('POST', $transport->requests[0]['method']);
        self::assertSame('GET', $transport->requests[1]['method']);
    }

    public function testNombrePdfEsUnicoPorPersonaYVistaPrevia(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'safePdfName');
        $method->setAccessible(true);

        self::assertSame(
            'Contrato_AMIGO_ACTUALIZACION_2363_abcdef1234567890.pdf',
            $method->invoke($service, 'Contrato_AMIGO_ACTUALIZACION.pdf', 2363, 'abcdef1234567890ZZZZ')
        );
    }

    public function testReferenciaFadEliminaGuionesBajosYSimbolosNoAdmitidos(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'safeFadReference');
        $method->setAccessible(true);

        self::assertSame(
            'SPARTA-RRHH-PER-2363-AMIGO-ACTUALIZACION',
            $method->invoke(
                $service,
                'SPARTA-RRHH-PER-2363-AMIGO_ACTUALIZACION',
                'SPARTA-RRHH-PER-2363'
            )
        );
    }

    public function testRecuperaDocumentoPorNombreExactoCuandoElPostNoDevuelveFolio(): void
    {
        $transport = new FadRrhhServiceFakeTransport([[
            'status' => 200,
            'headers' => [],
            'body' => json_encode(['success' => true, 'data' => [[
                'documentId' => 'documento-recuperado',
                'name' => 'Contrato_AMIGO_ACTUALIZACION_2363_token.pdf',
                'creationDate' => '2026-08-10T23:40:00.000+00:00',
            ], [
                'documentId' => 'documento-ajeno',
                'name' => 'Contrato_AMIGO_ACTUALIZACION_9999_token.pdf',
                'creationDate' => '2026-08-10T23:41:00.000+00:00',
            ]]])
        ]]);
        $service = new FadRrhhService(new \Services\FadRrhhPortalClient($transport));
        $method = new ReflectionMethod($service, 'findExistingDocumentId');
        $method->setAccessible(true);

        $id = $method->invoke(
            $service,
            'token',
            'usuario',
            'Contrato_AMIGO_ACTUALIZACION_2363_token.pdf'
        );

        self::assertSame('documento-recuperado', $id);
        self::assertCount(1, $transport->requests);
        self::assertSame('GET', $transport->requests[0]['method']);
    }

    public function testRecuperaLigasRealesDesdeSignersDataDeFad(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'findSigningUrlForSigner');
        $method->setAccessible(true);
        $response = ['data' => ['signersData' => [
            ['signerId' => 'worker-1', 'order' => 1, 'link' => 'https://mobile.firmaautografa.com/firma/worker-ticket'],
            ['signerId' => 'legal-1', 'order' => 2, 'link' => 'https://mobile.firmaautografa.com/firma/legal-ticket'],
        ]]];

        self::assertSame(
            'https://mobile.firmaautografa.com/firma/worker-ticket',
            $method->invoke($service, $response, 'worker-1')
        );
        self::assertSame(
            'https://mobile.firmaautografa.com/firma/legal-ticket',
            $method->invoke($service, $response, 'legal-1')
        );
    }

    public function testConvierteCoordenadasNormalizadasAPorcentajesQueUsaElVisorFad(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'formatBox');
        $method->setAccessible(true);

        $box = $method->invoke($service, [
            'page' => 1,
            'positionX1' => 0.88,
            'positionX2' => 0.985,
            'positionY1' => 0.40,
            'positionY2' => 0.47,
        ], true);

        self::assertSame('88.0000', $box['positionX1']);
        self::assertSame('98.5000', $box['positionX2']);
        self::assertSame('40.0000', $box['positionY1']);
        self::assertSame('47.0000', $box['positionY2']);
        self::assertSame('93.2500', $box['centerX']);
        self::assertSame('43.5000', $box['centerY']);
    }

    public function testEmpresaDeSpartaResuelveRazonSocialSinPreguntaManual(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'candidateCompany');
        $method->setAccessible(true);

        $maxikash = $method->invoke($service, ['id_empresa' => 1]);
        $furia = $method->invoke($service, ['id_empresa' => 2]);

        self::assertSame('AMIGO_EFECTIVO', $maxikash['company_code']);
        self::assertSame('Amigo Efectivo S.A.P.I. de C.V.', $maxikash['legal_name']);
        self::assertSame('PENSIONAMAX', $furia['company_code']);
        self::assertSame('Pensionamax S.A.P.I. de C.V.', $furia['legal_name']);
    }

    public function testCatalogoRealDeFadConservaNombreLegible(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'safeCatalog');
        $method->setAccessible(true);

        $result = $method->invoke($service, [
            ['requisitionTypeId' => 2, 'requisitionType' => 'Contrato'],
            ['signTimeId' => 15, 'signTime' => '10 dias'],
        ]);

        self::assertSame([
            ['id' => '2', 'nombre' => 'Contrato'],
            ['id' => '15', 'nombre' => '10 dias'],
        ], $result);
    }

    public function testLeyendaFadIncluyeColaboradorYFechaEnEspanol(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'acceptanceLegend');
        $method->setAccessible(true);

        $legend = $method->invoke(
            $service,
            'EDUARDO LONGINOS MANUEL',
            new DateTimeImmutable('2026-08-05', new DateTimeZone('America/Mexico_City'))
        );

        self::assertSame(
            'Yo (EDUARDO LONGINOS MANUEL), firmo el presente contrato de forma digital, mediante FAD, reconociendo y produciendo los mismos efectos que firma autógrafa, dicha firma se realiza en fecha 05 de agosto de 2026.',
            $legend
        );
    }

    public function testOrdenDeFirmaEsIntercambiableYPorDefectoEsColaboradorPrimero(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'orderedSigners');
        $method->setAccessible(true);

        $default = $method->invoke($service, ['signerId' => 'candidato'], ['signerId' => 'responsable'], 'WORKER_FIRST');
        self::assertSame('candidato', $default[0]['signerId']);
        self::assertSame(1, $default[0]['order']);
        self::assertSame('responsable', $default[1]['signerId']);
        self::assertSame(2, $default[1]['order']);

        $reversed = $method->invoke($service, ['signerId' => 'candidato'], ['signerId' => 'responsable'], 'LEGAL_FIRST');
        self::assertSame('responsable', $reversed[0]['signerId']);
        self::assertSame(1, $reversed[0]['order']);
        self::assertSame('candidato', $reversed[1]['signerId']);
        self::assertSame(2, $reversed[1]['order']);
    }

    public function testEntregaQrConfiguraCanalesDistintosParaCandidatoYJuridico(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'qrDelivery');
        $method->setAccessible(true);

        $workerDelivery = $method->invoke($service, false);
        self::assertFalse(
            $workerDelivery['notification'],
            'La notificacion del proveedor se desactiva como canal de invitacion; esto no controla la copia final.'
        );
        self::assertTrue(
            $workerDelivery['sendSMS'],
            'Debe conservarse un canal inicial para que la invitacion no quede bloqueada.'
        );

        self::assertSame(
            ['notification' => false, 'sendSMS' => true],
            $workerDelivery
        );
        self::assertSame(
            ['notification' => true, 'sendSMS' => false],
            $method->invoke($service, false, false),
            'Si el colaborador firma segundo, FAD solo debe escribir al alias protegido y no enviarle SMS antes de turno.'
        );
        self::assertSame(
            ['notification' => true, 'sendSMS' => false],
            $method->invoke($service, true, true)
        );
        self::assertSame(
            ['notification' => false, 'sendSMS' => true],
            $method->invoke($service, true, false),
            'Juridico no debe recibir correo del proveedor mientras sea segundo turno.'
        );
    }

    public function testServicioPreparaSoloElFirmanteCuyoTurnoEstaDisponible(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../services/FadRrhhService.php');
        self::assertStringNotContainsString(
            'private function emailContext(',
            $source,
            'No debe sobrevivir el contexto legado sin control de turno.'
        );

        $context = $this->serviceMethodSection(
            'private function relayStateWithAutomaticContext(',
            'private function positiveId('
        );
        self::assertStringContainsString("'channel_owner' => 'SPARTA_RELAY'", $context);
        self::assertStringContainsString("'automatic_delivery' => true", $context);
        self::assertStringContainsString('$role => $recipient', $context);
        self::assertStringContainsString("'legal'", $context);
        self::assertStringContainsString('$workerSigned', $context);
        self::assertStringContainsString('$legalSigned', $context);
        self::assertStringContainsString("return 'legal'", $context);
        self::assertStringContainsString("return 'worker'", $context);
    }

    public function testFirmaIndividualSeDetectaPorSignDateSinConfundirAlOtroFirmante(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'signerHasSigned');
        $method->setAccessible(true);
        $info = ['data' => ['signersData' => [
            ['signerId' => 'worker-1', 'status' => 'ACTIVE', 'signDate' => '2026-08-14T12:30:00'],
            ['signerId' => 'legal-1', 'status' => 'ACTIVE', 'signDate' => null],
        ]]];

        self::assertTrue($method->invoke($service, $info, 'worker-1'));
        self::assertFalse($method->invoke($service, $info, 'legal-1'));
    }

    public function testOrdenEstrictoNoHabilitaAlSegundoHastaQuePrimeroTieneSignDate(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'automaticRelayRole');
        $method->setAccessible(true);
        $baseRecord = [
            'notificacion_firma_colaborador_en' => null,
            'notificacion_firma_legal_en' => null,
        ];
        $unsigned = ['data' => ['signersData' => [
            ['signerId' => 'worker-1', 'status' => 'ACTIVE', 'signDate' => null],
            ['signerId' => 'legal-1', 'status' => 'ACTIVE', 'signDate' => null],
        ]]];
        $workerSigned = $unsigned;
        $workerSigned['data']['signersData'][0]['signDate'] = '2026-08-14T12:00:00';
        $legalSigned = $unsigned;
        $legalSigned['data']['signersData'][1]['signDate'] = '2026-08-14T12:00:00';

        self::assertSame('worker', $method->invoke(
            $service, 'WORKER_FIRST', $baseRecord, $unsigned, 'worker-1', 'legal-1'
        ));
        self::assertSame('legal', $method->invoke(
            $service, 'WORKER_FIRST', $baseRecord, $workerSigned, 'worker-1', 'legal-1'
        ));
        self::assertNull($method->invoke(
            $service, 'LEGAL_FIRST', $baseRecord, $unsigned, 'worker-1', 'legal-1'
        ));
        self::assertSame('worker', $method->invoke(
            $service, 'LEGAL_FIRST', $baseRecord, $legalSigned, 'worker-1', 'legal-1'
        ));

        $alreadyDelivered = $baseRecord;
        $alreadyDelivered['notificacion_firma_legal_en'] = '2026-08-14 12:01:00';
        self::assertNull($method->invoke(
            $service, 'WORKER_FIRST', $alreadyDelivered, $workerSigned, 'worker-1', 'legal-1'
        ));
    }

    /** @dataProvider flujosDeReutilizacionProvider */
    public function testServicioReutilizaPendientesYRotaTerminalesAntesDeLlamarAFad(
        string $startMarker,
        string $endMarker,
        string $pendingConstant,
        string $draftConstant,
        string $newCycleCall,
        string $claimCall,
        string $confirmCall
    ): void {
        $method = $this->serviceMethodSection($startMarker, $endMarker);

        self::assertStringContainsString("\$status === {$pendingConstant}", $method);
        self::assertStringContainsString($draftConstant, $method);
        self::assertStringContainsString('$this->assertNewCycleAuthorized(', $method);
        self::assertStringContainsString($newCycleCall, $method);
        self::assertStringContainsString($claimCall, $method);
        self::assertStringContainsString($confirmCall, $method);
        self::assertStringContainsString('$this->assertCandidateRelayConfigured();', $method);
        self::assertStringContainsString('$this->candidateRelayAddress(', $method);
        self::assertStringContainsString('$this->assertStoredCandidateRelay(', $method);
        self::assertStringContainsString('$this->relayStateWithAutomaticContext(', $method);

        $relayConfiguration = strpos($method, '$this->assertCandidateRelayConfigured();');
        $cycleAuthorization = strpos($method, '$this->assertNewCycleAuthorized(');
        $newCycle = strpos($method, $newCycleCall);
        $relayAddress = strpos($method, '$this->candidateRelayAddress(');
        $pendingRelayGuard = strpos($method, '$this->assertStoredCandidateRelay(');
        $claim = strpos($method, $claimCall);
        $networkStart = strpos($method, '$token = $this->token()');
        $payload = strpos($method, '$requisitionPayload = [');
        $attempted = strpos($method, '$requisitionAttempted = true;');
        $create = strpos($method, '->createRequisition(');
        $confirm = strpos($method, $confirmCall);
        $resolveUrls = strpos($method, '$this->resolveSigningUrls(');
        self::assertNotFalse($relayConfiguration);
        self::assertNotFalse($cycleAuthorization);
        self::assertNotFalse($newCycle);
        self::assertNotFalse($relayAddress);
        self::assertNotFalse($pendingRelayGuard);
        self::assertNotFalse($claim);
        self::assertNotFalse($networkStart);
        self::assertNotFalse($payload);
        self::assertNotFalse($attempted);
        self::assertNotFalse($create);
        self::assertNotFalse($confirm);
        self::assertNotFalse($resolveUrls);
        self::assertTrue(
            $relayConfiguration < $networkStart
                && $cycleAuthorization < $networkStart
                && $newCycle < $networkStart
                && $relayAddress < $networkStart
                && $pendingRelayGuard < $networkStart
                && $claim < $networkStart
                && $claim < $create
                && $payload < $attempted
                && $attempted < $create
                && $create < $confirm
                && $confirm < $resolveUrls,
            'Debe reservar antes de FAD y guardar el folio antes de resolver ligas.'
        );
        self::assertStringContainsString('marcarCreacionAmbigua(', $method);
        self::assertStringContainsString('liberarCreacion(', $method);
    }

    public function flujosDeReutilizacionProvider(): array
    {
        return [
            'candidato' => [
                'public function enviarContrato(',
                'public function enviarContratoPersona(',
                'FadRrhh::STATUS_PENDING',
                'FadRrhh::STATUS_DRAFT',
                'FadRrhh::iniciarNuevoCiclo(',
                'FadRrhh::reclamarCreacion(',
                'FadRrhh::confirmarCreacion(',
            ],
            'colaborador activo' => [
                'public function enviarContratoPersona(',
                'public function sincronizar(',
                'FadRrhhPersona::STATUS_PENDING',
                'FadRrhhPersona::STATUS_DRAFT',
                'FadRrhhPersona::iniciarNuevoCiclo(',
                'FadRrhhPersona::reclamarCreacion(',
                'FadRrhhPersona::confirmarCreacion(',
            ],
        ];
    }

    /** @dataProvider modelosConCiclosProvider */
    public function testModeloReservaElEnvioYBloqueaLaRespuestaAmbigua(
        string $modelFile,
        string $tableName
    ): void {
        $source = (string) file_get_contents(__DIR__ . '/../models/' . $modelFile);
        self::assertStringContainsString("public const STATUS_CREATING = 'CREATING'", $source);
        self::assertStringContainsString('public static function reclamarCreacion(', $source);
        self::assertStringContainsString('public static function liberarCreacion(', $source);
        self::assertStringContainsString('public static function marcarCreacionAmbigua(', $source);
        self::assertStringContainsString('public static function confirmarCreacion(', $source);
        self::assertStringContainsString($tableName, $source);
        self::assertStringContainsString('FOR UPDATE', $source);
        self::assertStringContainsString('creacion_ambigua = 1', $source);
        self::assertStringContainsString("estatus = :pendiente", $source);
        self::assertStringContainsString('pdf_firmado_sha256', $source);
        self::assertStringContainsString('ON DUPLICATE KEY UPDATE', $source);
        self::assertStringContainsString('id = id', $source);
    }

    public function modelosConCiclosProvider(): array
    {
        return [
            'candidato' => ['FadRrhh.php', 'candidato_fad_rrhh_solicitud'],
            'colaborador activo' => ['FadRrhhPersona.php', 'persona_fad_rrhh_solicitud'],
        ];
    }

    public function testIdentificadorDeIntentoEsSeguroUnicoYNoSeExponeCompleto(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'creationAttemptId');
        $method->setAccessible(true);
        $first = $method->invoke($service, 'EMPLOYEE', 77, 'AMIGO_ACTUALIZACION', 2);
        $second = $method->invoke($service, 'EMPLOYEE', 77, 'AMIGO_ACTUALIZACION', 2);

        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $second);
        self::assertNotSame($first, $second);

        $publicRecord = new ReflectionMethod($service, 'publicRecord');
        $publicRecord->setAccessible(true);
        $public = $publicRecord->invoke($service, [
            'intento_creacion_id' => $first,
            'creacion_iniciada_en' => '2026-08-11 12:00:00',
            'creacion_ambigua' => 1,
            'creacion_error' => 'Debe reconciliarse.',
        ]);
        self::assertArrayNotHasKey('intento_creacion_id', $public);
        self::assertSame(1, $public['creacion_ambigua']);
    }

    public function testNuevoCicloExigeConfirmacionExplicitaYMotivoValido(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'assertNewCycleAuthorized');
        $method->setAccessible(true);

        try {
            $method->invoke($service, [], 'Corrección contractual suficientemente clara');
            self::fail('No debe rotar un contrato sin confirmación explícita.');
        } catch (\ReflectionException $e) {
            throw $e;
        } catch (\Throwable $e) {
            self::assertStringContainsString('confirma explícitamente', $e->getPrevious()?->getMessage() ?? $e->getMessage());
        }

        try {
            $method->invoke($service, ['force_new_cycle' => true], 'corto');
            self::fail('No debe rotar un contrato sin un motivo suficiente.');
        } catch (\ReflectionException $e) {
            throw $e;
        } catch (\Throwable $e) {
            self::assertStringContainsString('entre 10 y 500', $e->getPrevious()?->getMessage() ?? $e->getMessage());
        }

        $method->invoke(
            $service,
            ['force_new_cycle' => true],
            'Se corrige un dato contractual capturado incorrectamente.'
        );
        self::addToAssertionCount(1);
    }

    public function testNormalizaVariantesDeCancelacionDevueltasPorFad(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'normalizeStatus');
        $method->setAccessible(true);

        foreach (['CANCEL', 'CANCELED', 'CANCELLED', 'CANCELADO', 'CANCELADA', 'VOID', 'VOIDED'] as $status) {
            self::assertSame(
                \Models\FadRrhh::STATUS_CANCELLED,
                $method->invoke($service, $status),
                'FAD debe reconocer como cancelado el estado remoto ' . $status
            );
        }
    }

    public function testTipoDeNuevoCicloAceptaUpdateSinMotivoYCorrectionExplicita(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'cycleIntent');
        $method->setAccessible(true);

        self::assertSame(
            \Models\FadRrhh::CYCLE_TYPE_UPDATE,
            $method->invoke($service, ['cycle_intent' => 'UPDATE'], null)
        );
        self::assertSame(
            \Models\FadRrhh::CYCLE_TYPE_UPDATE,
            $method->invoke($service, [], null),
            'Sin motivo, los clientes compatibles deben abrir una actualización normal.'
        );
        self::assertSame(
            \Models\FadRrhh::CYCLE_TYPE_CORRECTION,
            $method->invoke(
                $service,
                ['cycle_intent' => 'CORRECTION'],
                'Se corrige el sueldo bruto del contrato anterior.'
            )
        );
        self::assertSame(
            \Models\FadRrhh::CYCLE_TYPE_CORRECTION,
            $method->invoke($service, [], 'Se corrige un dato del contrato anterior.'),
            'Un cliente anterior que manda motivo conserva la intención de corrección.'
        );
    }

    /** @dataProvider flujosDeNuevoCicloProvider */
    public function testServicioAceptaUpdateNormalYPropagaElTipoAlNuevoCiclo(
        string $startMarker,
        string $endMarker,
        string $updateConstant,
        string $newCycleCall
    ): void {
        $method = $this->serviceMethodSection($startMarker, $endMarker);

        self::assertStringContainsString('$cycleIntent = $this->cycleIntent($signerOverrides, $correctionReason);', $method);
        self::assertStringContainsString("\$cycleIntent === {$updateConstant} && \$correctionReason === null", $method);
        self::assertStringContainsString("\$correctionReason = 'Nueva actualización contractual';", $method);
        self::assertStringContainsString($newCycleCall, $method);
        self::assertStringContainsString('$cycleIntent', $method);

        $defaultReason = strpos($method, "\$correctionReason = 'Nueva actualización contractual';");
        $authorization = strpos($method, '$this->assertNewCycleAuthorized(');
        $newCycle = strpos($method, $newCycleCall);
        $network = strpos($method, '$token = $this->token()');
        self::assertNotFalse($defaultReason);
        self::assertNotFalse($authorization);
        self::assertNotFalse($newCycle);
        self::assertNotFalse($network);
        self::assertTrue(
            $defaultReason < $authorization && $authorization < $newCycle && $newCycle < $network,
            'La actualización normal debe tipificarse y archivarse antes de contactar a FAD.'
        );
    }

    public function flujosDeNuevoCicloProvider(): array
    {
        return [
            'candidato' => [
                'public function enviarContrato(',
                'public function enviarContratoPersona(',
                'FadRrhh::CYCLE_TYPE_UPDATE',
                'FadRrhh::iniciarNuevoCiclo($idCandidato, $idUsuario, $correctionReason, $cycleIntent)',
            ],
            'colaborador activo' => [
                'public function enviarContratoPersona(',
                'public function sincronizar(',
                'FadRrhhPersona::CYCLE_TYPE_UPDATE',
                'FadRrhhPersona::iniciarNuevoCiclo(',
            ],
        ];
    }

    /** @dataProvider modelosConCiclosProvider */
    public function testHistorialPersisteElTipoDeCadaNuevoCiclo(string $modelFile, string $tableName): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../models/' . $modelFile);

        self::assertStringContainsString("public const CYCLE_TYPE_UPDATE = 'UPDATE'", $source);
        self::assertStringContainsString("public const CYCLE_TYPE_CORRECTION = 'CORRECTION'", $source);
        self::assertStringContainsString('tipo_nuevo_ciclo VARCHAR(20)', $source);
        self::assertStringContainsString('tipo_nuevo_ciclo, snapshot_json, motivo', $source);
        self::assertStringContainsString("'tipo_nuevo_ciclo' => \$tipoNuevoCiclo", $source);
        self::assertStringContainsString('normalizarTipoNuevoCiclo($tipoNuevoCiclo)', $source);
    }

    public function testMotivoDeCorreccionAceptaNombreCanonicoYAliasEnEspanol(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'correctionReason');
        $method->setAccessible(true);

        self::assertSame(
            'Corrección de salario bruto',
            $method->invoke($service, ['correction_reason' => "  Corrección   de salario bruto  "])
        );
        self::assertSame(
            'Corrección de puesto',
            $method->invoke($service, ['motivo_correccion' => 'Corrección de puesto'])
        );
        self::assertNull($method->invoke($service, []));
    }

    public function testRegistroPublicoNoExponeIdentificadoresNiLigasInternasDeFad(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'publicRecord');
        $method->setAccessible(true);

        $public = $method->invoke($service, [
            'id' => 1,
            'ciclo' => 3,
            'requisition_id' => 'req-publica',
            'estatus' => 'PENDING',
            'signing_url' => 'https://mobile.firmaautografa.com/firma/worker-secret',
            'legal_signing_url' => 'https://mobile.firmaautografa.com/firma/legal-secret',
            'signer_id' => 'signer-legacy-secret',
            'worker_signer_id' => 'worker-secret',
            'legal_signer_id' => 'legal-secret',
            'document_id' => 'document-secret',
        ]);

        self::assertSame('req-publica', $public['requisition_id']);
        self::assertSame('PENDING', $public['estatus']);
        self::assertSame(3, $public['ciclo']);
        foreach ([
            'signing_url',
            'legal_signing_url',
            'signer_id',
            'worker_signer_id',
            'legal_signer_id',
            'document_id',
        ] as $sensitiveKey) {
            self::assertArrayNotHasKey($sensitiveKey, $public);
        }
    }

    /** @dataProvider flujosDeSincronizacionProvider */
    public function testSincronizacionConsultaFadYDespuesDecideSiEntregaPorRelayOEsHistorica(
        string $startMarker,
        string $endMarker,
        string $modelCall
    ): void {
        $method = $this->serviceMethodSection($startMarker, $endMarker);

        self::assertStringContainsString('$this->findSigningUrlForSigner($info', $method);
        self::assertStringContainsString($modelCall, $method);
        self::assertStringContainsString('$this->candidateRelayAddress(', $method);
        self::assertStringContainsString('$this->storedCandidateRelayMatches(', $method);
        self::assertStringContainsString('$this->relayStateWithAutomaticContext(', $method);
        self::assertStringContainsString('$this->historicalUnprotectedSyncState($record)', $method);
        self::assertStringNotContainsString("\$state['canal_invitacion'] = 'FAD';", $method);

        $relay = strpos($method, '$this->candidateRelayAddress(');
        $relayMatch = strpos($method, '$this->storedCandidateRelayMatches(');
        $network = strpos($method, '$token = $this->token()');
        $context = strpos($method, '$this->relayStateWithAutomaticContext(');
        $historical = strpos($method, '$this->historicalUnprotectedSyncState($record)');
        self::assertNotFalse($relay);
        self::assertNotFalse($relayMatch);
        self::assertNotFalse($network);
        self::assertNotFalse($context);
        self::assertNotFalse($historical);
        self::assertStringNotContainsString(
            '$this->assertStoredCandidateRelay(',
            substr($method, 0, (int) $network),
            'Una solicitud historica sin alias debe poder consultar su estado remoto antes de decidir el canal.'
        );
        self::assertTrue(
            $relay < $network
                && $relayMatch < $network
                && $network < $context
                && $network < $historical,
            'Primero se consulta el estado remoto; solo despues se prepara relay o se publica el estado historico.'
        );
    }

    public function testEstadoHistoricoNuncaPreparaCorreoRelay(): void
    {
        $method = $this->serviceMethodSection(
            'private function historicalUnprotectedSyncState(',
            'private function relayStateWithAutomaticContext('
        );

        self::assertStringContainsString("'HISTORICO_SIN_RELAY'", $method);
        self::assertStringContainsString("\$state['correo_automatico_sparta'] = false", $method);
        self::assertStringContainsString("\$state['solicitud_historica_sin_proteccion'] = true", $method);
        self::assertStringNotContainsString('_fad_email_context', $method);
        self::assertStringNotContainsString("'worker' =>", $method);
    }

    public function flujosDeSincronizacionProvider(): array
    {
        return [
            'candidato' => [
                'public function sincronizar(',
                'public function sincronizarPersona(',
                'FadRrhh::guardarContextoFirma(',
            ],
            'colaborador activo' => [
                'public function sincronizarPersona(',
                'private function sincronizarEvidenciasPersona(',
                'FadRrhhPersona::guardarContextoFirma(',
            ],
        ];
    }

    public function testLigaDeFirmaExigeHttpsYUnDominioRealDeFirmaAutografa(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'validatedSigningUrl');
        $method->setAccessible(true);

        self::assertSame(
            'https://mobile.firmaautografa.com/firma/ticket-seguro',
            $method->invoke($service, 'https://mobile.firmaautografa.com/firma/ticket-seguro')
        );
        self::assertNull($method->invoke($service, 'http://mobile.firmaautografa.com/firma/inseguro'));
        self::assertNull($method->invoke($service, 'https://firmaautografa.com.evil.example/firma/falso'));
        self::assertNull($method->invoke($service, 'javascript:alert(1)'));
    }

    public function testVerificacionIneSolicitaDocumentosYComparacionesBiometricas(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'identityVerification');
        $method->setAccessible(true);

        self::assertSame([
            'inePictureFront' => true,
            'inePictureBack' => true,
            'compareIneSelfie' => true,
            'compareSelfieProof' => true,
        ], $method->invoke($service, true));
        self::assertSame([], $method->invoke($service, false));
    }

    public function testCheckboxControlaLaVerificacionIneDelColaborador(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'ineVerificationRequested');
        $method->setAccessible(true);

        self::assertTrue($method->invoke($service, ['verify_ine' => true]));
        self::assertFalse($method->invoke($service, ['verify_ine' => false]));
        self::assertFalse($method->invoke($service, ['verify_ine' => '0']));
    }

    public function testVerificacionIneDeJuridicoSiempreIniciaDesactivada(): void
    {
        $service = new FadRrhhService();
        $method = new ReflectionMethod($service, 'legalIneVerificationRequested');
        $method->setAccessible(true);

        self::assertFalse($method->invoke($service, []));
        self::assertFalse($method->invoke($service, ['verify_ine_legal' => false]));
        self::assertTrue($method->invoke($service, ['verify_ine_legal' => true]));
        self::assertTrue($method->invoke($service, ['verify_ine_legal' => '1']));
    }

    /** @dataProvider plantillasFadProvider */
    public function testUnaSolaFirmaDelColaboradorSeReplicaEnTodasSusAreas(string $templateCode): void
    {
        $service = new FadRrhhService();
        $catalog = new \Services\FadRrhhTemplateCatalog();
        $template = $catalog->get($templateCode);

        $formatBox = new ReflectionMethod($service, 'formatBox');
        $formatBox->setAccessible(true);
        $workerAreas = array_map(
            static fn(array $box): array => $formatBox->invoke($service, $box, true),
            $template['worker_signatures']
        );

        $orderedSigners = new ReflectionMethod($service, 'orderedSigners');
        $orderedSigners->setAccessible(true);
        $signers = $orderedSigners->invoke($service, [
            'signerId' => 'colaborador-unico',
            'signatures' => $workerAreas,
        ], [
            'signerId' => 'responsable-legal',
            'signatures' => [],
        ], 'WORKER_FIRST');

        $workers = array_values(array_filter(
            $signers,
            static fn(array $signer): bool => $signer['signerId'] === 'colaborador-unico'
        ));
        self::assertCount(1, $workers, 'El colaborador debe enviarse una sola vez a FAD.');
        self::assertCount(
            (int) $template['expected_pages'],
            $workers[0]['signatures'],
            'El mismo firmante debe contener la firma final y una replica lateral por cada hoja anterior.'
        );

        $lastPage = (string) $template['expected_pages'];
        $finalAreas = array_values(array_filter(
            $workers[0]['signatures'],
            static fn(array $area): bool => $area['page'] === $lastPage
        ));
        self::assertCount(1, $finalAreas, 'La ultima hoja solo debe tener la firma final del colaborador.');
        $configuredFinalArea = $template['worker_signatures'][array_key_last($template['worker_signatures'])];
        $expectedFinalX = number_format(
            (float) $configuredFinalArea['positionX1'] * 100,
            4,
            '.',
            ''
        );
        self::assertSame($expectedFinalX, $finalAreas[0]['positionX1']);

        for ($page = 1; $page < (int) $template['expected_pages']; $page++) {
            $lateralAreas = array_values(array_filter(
                $workers[0]['signatures'],
                static fn(array $area): bool => $area['page'] === (string) $page
                    && $area['positionX1'] === '88.0000'
            ));
            self::assertCount(
                1,
                $lateralAreas,
                'La firma unica debe replicarse en el costado de la pagina ' . $page . '.'
            );
        }
    }

    public function plantillasFadProvider(): array
    {
        return [
            'nuevo ingreso general' => [\Services\FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO],
            'actualizacion' => [\Services\FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION],
            'gestor de cobranza' => [\Services\FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA],
            'pensionamax' => [\Services\FadRrhhTemplateCatalog::PENSIONAMAX_NUEVO],
        ];
    }

    private function serviceMethodSection(string $startMarker, string $endMarker): string
    {
        $source = (string) file_get_contents(__DIR__ . '/../services/FadRrhhService.php');
        $start = strpos($source, $startMarker);
        self::assertNotFalse($start, 'No se encontro el inicio del metodo: ' . $startMarker);

        $end = strpos($source, $endMarker, (int) $start + strlen($startMarker));
        self::assertNotFalse($end, 'No se encontro el final del metodo antes de: ' . $endMarker);

        return substr($source, (int) $start, (int) $end - (int) $start);
    }
}
