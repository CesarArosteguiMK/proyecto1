<?php

use PHPUnit\Framework\TestCase;
use Services\FadRrhhContractDataService;

require_once __DIR__ . '/../services/FadRrhhContractDataService.php';

final class FadRrhhContractDataServiceTest extends TestCase
{
    private function baseCandidate(): array
    {
        return [
            'nombres' => 'ANA', 'segundo_nombre' => 'MARIA', 'apellidop' => 'LOPEZ', 'apellidom' => 'DIAZ',
            'email' => 'ana@example.com', 'telefono' => '5512345678',
            'domicilio_calle_texto' => 'REFORMA', 'domicilio_num_exterior' => '100',
            'nombre_div_nivel2' => 'CUAUHTEMOC', 'nombre_div_nivel1' => 'CIUDAD DE MEXICO', 'codigo_postal' => '06000',
            'nombre_puesto' => 'ANALISTA', 'nombre_area' => 'OPERACIONES',
            'sueldo_bruto' => '14000', 'sueldo_neto' => '12000', 'fecha_ingreso_programada' => '2026-08-10',
        ];
    }

    public function testConsolidaSeleccionDocumentosYDerivaCurp(): void
    {
        $bundle = [
            'verificacion' => ['resultado' => ['curp' => 'LODA000101MDFPZN09', 'rfc' => 'LODA000101AB1']],
            'documentos' => [
                ['tipo_documento' => 'Solicitud interna', 'verificacion_calidad' => ['datos' => [
                    'nacionalidad' => 'MEXICANA', 'estado_civil' => 'SOLTERA',
                    'contactos_emergencia' => ['MARIA LOPEZ MADRE 5511111111 55 años'],
                    'beneficiarios' => [
                        ['nombre_completo' => 'MARIA LOPEZ', 'parentesco' => 'MADRE', 'porcentaje' => 50],
                        ['nombre_completo' => 'JUAN DIAZ', 'parentesco' => 'PADRE', 'porcentaje' => 50],
                    ],
                    'actividades' => ['Validar expedientes', 'Elaborar reportes', 'Dar seguimiento', 'Documentar incidencias', 'Proponer mejoras'],
                ]]],
                ['tipo_documento' => 'NSS', 'verificacion_calidad' => ['nss' => ['nss' => '12345678901']]],
                ['tipo_documento' => 'Estado de cuenta', 'verificacion_fiscal' => ['banco' => 'BBVA', 'clabe' => '012345678901234567', 'numero_cuenta' => '1234567890']],
            ],
        ];

        $result = FadRrhhContractDataService::consolidate($this->baseCandidate(), $bundle);

        self::assertSame('ANA MARIA LOPEZ DIAZ', $result['data']['full_name']);
        self::assertSame('2000-01-01', $result['data']['birth_date']);
        self::assertSame('FEMENINO', $result['data']['sex']);
        self::assertSame('documento_nss', $result['sources']['nss']);
        self::assertSame('seleccion_personal', $result['sources']['salary']);
        self::assertSame('14000', $result['data']['salary']);
        self::assertSame('ANALISTA, OPERACIONES', $result['data']['position']);
        self::assertSame('MARIA LOPEZ 5511111111', $result['data']['emergency_contacts']);
        self::assertFalse($result['ready'], json_encode($result, JSON_UNESCAPED_UNICODE));
        self::assertContains('signature_date', $result['missing']);
    }

    public function testConservaSeparadosLosDatosDeContactosDeEmergencia(): void
    {
        $result = FadRrhhContractDataService::consolidate([], [], [
            'emergency_contacts' => 'CRISTINA VARGAS | MAMÁ | 3121437659; CRISTIAN GONZALEZ HERMANO 3125956487',
        ]);

        self::assertSame(
            'CRISTINA VARGAS 3121437659; CRISTIAN GONZALEZ 3125956487',
            $result['data']['emergency_contacts']
        );
    }

    public function testFormaPuestoConAreaSinInventarNiDuplicar(): void
    {
        self::assertSame(
            'Subdirector, Recursos Humanos',
            FadRrhhContractDataService::positionWithArea('Subdirector', 'Recursos Humanos')
        );
        self::assertSame(
            'Subdirector, Recursos Humanos',
            FadRrhhContractDataService::positionWithArea('Subdirector, Recursos Humanos', 'Recursos Humanos')
        );
        self::assertSame(
            'Subdirector',
            FadRrhhContractDataService::positionWithArea('Subdirector', '')
        );
    }

    public function testConservaTelefonosDeContactosExtraidosComoArreglo(): void
    {
        $result = FadRrhhContractDataService::consolidate([], [
            'documentos' => [[
                'tipo_documento' => 'Solicitud interna',
                'verificacion_calidad' => ['contactos_emergencia' => [
                    ['nombre' => 'MA. ISABEL CADENA VELAZCO', 'parentesco' => 'MADRE', 'telefono' => '5534475186'],
                    ['nombre' => 'MAYELA FERNANDA SEGURA CADENA', 'parentesco' => 'HERMANA', 'telefono' => '5580664973'],
                ]],
            ]],
        ]);

        self::assertSame(
            'MA. ISABEL CADENA VELAZCO 5534475186; MAYELA FERNANDA SEGURA CADENA 5580664973',
            $result['data']['emergency_contacts']
        );
    }

    public function testContactosDeNuevoContratoEliminanParentescoYConservanNombreTelefono(): void
    {
        $result = FadRrhhContractDataService::consolidate([], [], [
            'emergency_contacts' => 'Angela Carrasco regalado | Madre | 9993905990; Pineda López José Alfredo | Papa | 9994961952',
        ]);

        self::assertSame(
            'Angela Carrasco regalado 9993905990; Pineda López José Alfredo 9994961952',
            $result['data']['emergency_contacts']
        );
        self::assertStringNotContainsString('Madre', $result['data']['emergency_contacts']);
        self::assertStringNotContainsString('Papa', $result['data']['emergency_contacts']);
        self::assertStringNotContainsString('|', $result['data']['emergency_contacts']);
    }

    public function testNormalizaEdadLeidaDesdeDocumentos(): void
    {
        $result = FadRrhhContractDataService::consolidate([], [
            'verificacion' => ['edad' => '25 a&ntilde;os'],
        ]);

        self::assertSame(25, $result['data']['age']);
    }

    public function testCalculaEdadYNormalizaSexoCuandoVienenDeGestionPersonal(): void
    {
        $result = FadRrhhContractDataService::consolidate([], [], [
            'birth_date' => '2000-10-20',
            'sex' => 'F',
            'curp' => 'SECF001020MDFGDRA8',
        ]);

        self::assertSame('FEMENINO', $result['data']['sex']);
        self::assertSame(25, $result['data']['age']);
        self::assertSame('derivado_curp', $result['sources']['age']);
    }

    public function testPredeterminaNacionalidadMexicanaSinInventarSexo(): void
    {
        $result = FadRrhhContractDataService::consolidate($this->baseCandidate(), []);

        self::assertSame('MEXICANA', $result['data']['nationality']);
        self::assertSame('valor_predeterminado', $result['sources']['nationality']);
        self::assertSame('', $result['data']['sex']);
        self::assertNotContains('nationality', $result['missing']);
        self::assertContains('sex', $result['missing']);
        self::assertFalse($result['ready']);
    }

    public function testConservaNacionalidadExtraidaEnLugarDelValorPredeterminado(): void
    {
        $result = FadRrhhContractDataService::consolidate([], [
            'documentos' => [[
                'tipo_documento' => 'Solicitud interna',
                'verificacion_calidad' => ['nacionalidad' => 'canadiense'],
            ]],
        ]);

        self::assertSame('CANADIENSE', $result['data']['nationality']);
        self::assertSame('solicitud_interna', $result['sources']['nationality']);
    }

    public function testBeneficiariosDebenSumarCienYActividadesMinimoCinco(): void
    {
        $validation = FadRrhhContractDataService::validate([
            'full_name' => 'A', 'nationality' => 'MEXICANA', 'sex' => 'FEMENINO', 'age' => 25,
            'marital_status' => 'SOLTERA', 'rfc' => 'LODA000101AB1', 'curp' => 'LODA000101MDFPZN09',
            'nss' => '12345678901', 'address' => 'DOMICILIO', 'email' => 'ana@example.com', 'phone' => '5512345678',
            'emergency_contacts' => 'MARIA', 'clabe' => '012345678901234567', 'account_number' => '123',
            'bank' => 'BBVA', 'position' => 'ANALISTA', 'activities' => ['UNA', 'DOS'], 'salary' => 14000,
            'start_date' => '2026-08-10', 'beneficiaries' => [['name' => 'MARIA', 'relationship' => '', 'percentage' => 90]],
        ]);

        self::assertArrayHasKey('activities', $validation['errors']);
        self::assertArrayHasKey('beneficiaries', $validation['errors']);
    }

    public function testFechaProgramadaDeFirmaDebeEstarEntreHoyYElIngreso(): void
    {
        $today = new DateTimeImmutable('today', new DateTimeZone('America/Mexico_City'));
        $base = [
            'signature_date' => $today->format('Y-m-d'),
            'start_date' => $today->modify('+2 days')->format('Y-m-d'),
        ];
        self::assertArrayNotHasKey('signature_date', FadRrhhContractDataService::validate($base)['errors']);

        $beforeToday = $base;
        $beforeToday['signature_date'] = $today->modify('-1 day')->format('Y-m-d');
        self::assertArrayHasKey('signature_date', FadRrhhContractDataService::validate($beforeToday)['errors']);

        $afterEntry = $base;
        $afterEntry['signature_date'] = $today->modify('+3 days')->format('Y-m-d');
        self::assertArrayHasKey('signature_date', FadRrhhContractDataService::validate($afterEntry)['errors']);
    }

    public function testLasActividadesRepetidasCuentanUnaSolaVez(): void
    {
        $result = FadRrhhContractDataService::consolidate([], [], [
            'activities' => ['Prueba', ' prueba ', 'PRUEBA', 'Otra actividad', 'Otra actividad'],
        ]);

        self::assertSame(['Prueba', 'Otra actividad'], $result['data']['activities']);
        self::assertArrayHasKey('activities', $result['errors']);
    }

    public function testSueldoBrutoNoSeCompletaConSueldoNeto(): void
    {
        $candidate = $this->baseCandidate();
        $candidate['sueldo_bruto'] = '';
        $candidate['sueldo_neto'] = '12000';

        $result = FadRrhhContractDataService::consolidate($candidate, []);

        self::assertSame('', $result['data']['salary']);
        self::assertArrayNotHasKey('salary', $result['sources']);
        self::assertContains('salary', $result['missing']);
    }

    public function testConservaDatosHistoricosParaActualizacionContractual(): void
    {
        $result = FadRrhhContractDataService::consolidate([], [], [
            'original_start_date' => '2021-03-15',
            'original_position' => 'AUXILIAR ADMINISTRATIVO',
            'original_salary' => '12500.00',
        ]);

        self::assertSame('2021-03-15', $result['data']['original_start_date']);
        self::assertSame('AUXILIAR ADMINISTRATIVO', $result['data']['original_position']);
        self::assertSame('12500.00', $result['data']['original_salary']);
    }

    public function testGestionPersonalIncluyeFlujoDeActualizacionFad(): void
    {
        $view = (string) file_get_contents(__DIR__ . '/../views/all_gestores.php');
        $controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');

        self::assertStringContainsString('abrirActualizacionContratoFadPersona', $view);
        self::assertStringContainsString('id="modalActualizacionContratoFad"', $view);
        self::assertStringContainsString('id="modalVistaPreviaActualizacionFad"', $view);
        self::assertStringContainsString('id="fadActSigningOrder"', $view);
        self::assertStringContainsString('WORKER_FIRST', $view);
        self::assertStringContainsString('LEGAL_FIRST', $view);
        self::assertStringContainsString('iniciarActualizacionContratoFad', $view);
        self::assertStringContainsString('!window.bootstrap || !window.bootstrap.Modal', $view);
        self::assertStringContainsString('Puesto del colaborador', $view);
        self::assertStringNotContainsString("['original_position','Puesto original reconocido'", $view);
        self::assertStringContainsString('data.original_position = data.position', $view);
        self::assertStringContainsString("['marital_status','Estado civil','select-marital'", $view);
        self::assertStringContainsString("marital_status:'estado civil'", $view);
        self::assertStringContainsString('Selecciona sexo', $view);
        self::assertStringContainsString("context.data.nationality = 'MEXICANA'", $view);
        self::assertStringContainsString("valor_predeterminado:'Valor predeterminado de RR.HH.'", $view);
        self::assertStringContainsString("['UNI\\u00d3N LIBRE','CONCUBINATO','SOCIEDAD DE CONVIVENCIA']", $view);
        self::assertStringContainsString('Datos bancarios', $view);
        self::assertStringContainsString('Sueldo bruto mensual reconocido al ingreso', $view);
        self::assertStringContainsString('id="fadActContactos"', $view);
        self::assertStringContainsString('fad-act-contact-name', $view);
        self::assertStringContainsString('fad-act-contact-phone', $view);
        self::assertStringContainsString("key === 'age' ? 'readonly'", $view);
        self::assertStringContainsString('previsualizarActualizacionContratoFadPersona', $controller);
        self::assertStringContainsString('enviarActualizacionContratoFadPersona', $controller);
        self::assertStringContainsString('validarVistaPreviaFadPersona', $controller);
        self::assertStringContainsString('mensajeValidacionContratoFad', $controller);
        self::assertStringContainsString('la CLABE debe tener 18 dígitos', $controller);
        self::assertStringContainsString('autorizarEnvioContratoFad', $controller);
        self::assertStringContainsString('requestFadAuthenticatorCode', $view);
        self::assertStringContainsString('id="fadActTotpQr"', $view);
        self::assertStringContainsString('id="fadActTotp"', $view);
        self::assertStringContainsString('hidePreviewForAuthenticator', $view);
        self::assertStringContainsString('Este usuario todav&iacute;a no tiene Google Authenticator configurado', $view);
        self::assertStringContainsString('MODULO_RENOVACION_CONTRATO_FAD = 207', $controller);
        self::assertStringContainsString('puedeRenovarContratoFad()', $controller);
        self::assertStringContainsString('Sin permiso especial 207', $controller);
        self::assertStringContainsString('window.puedeRenovarContratoFad', $view);
        self::assertStringContainsString('!!window.puedeRenovarContratoFad', $view);
    }

    public function testNuevoIngresoUsaSelectoresPersonalesSinSobrescribirDatosExtraidos(): void
    {
        $view = (string) file_get_contents(__DIR__ . '/../views/candidatos.php');
        $controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');

        self::assertStringContainsString('<option value="">Selecciona sexo</option>', $view);
        self::assertStringContainsString('data-fad-field="marital_status"><option value="">Selecciona primero el sexo</option>', $view);
        self::assertStringContainsString('function fadOpcionesEstadoCivil', $controller);
        self::assertStringContainsString('String(valorSeleccionado || "MEXICANA")', $controller);
        self::assertStringContainsString('sources.nationality || "valor_predeterminado"', $controller);
        self::assertStringContainsString('fadInicializarEstadoCivil(sexoContrato ? sexoContrato.value : values.sex, values.marital_status)', $controller);
    }

    /** @dataProvider beneficiaryDistributionProvider */
    public function testDistribuyePorcentajesPredeterminados(int $cantidad, array $esperados): void
    {
        $beneficiarios = [];
        for ($i = 1; $i <= $cantidad; $i++) {
            $beneficiarios[] = ['name' => 'PERSONA ' . $i, 'relationship' => 'FAMILIAR', 'percentage' => 0];
        }

        $result = FadRrhhContractDataService::consolidate([], [], ['beneficiaries' => $beneficiarios]);
        $porcentajes = array_map(static fn(array $row): float => (float) $row['percentage'], $result['data']['beneficiaries']);

        self::assertSame($esperados, $porcentajes);
        self::assertEqualsWithDelta(100.0, array_sum($porcentajes), 0.01);
    }

    public function beneficiaryDistributionProvider(): array
    {
        return [
            'uno' => [1, [100.0]],
            'dos' => [2, [50.0, 50.0]],
            'tres' => [3, [50.0, 25.0, 25.0]],
            'cuatro' => [4, [25.0, 25.0, 25.0, 25.0]],
            'cinco' => [5, [20.0, 20.0, 20.0, 20.0, 20.0]],
        ];
    }

    public function testInterfazIncluyeRevisionCancelacionYConfirmacionEscrita(): void
    {
        $view = (string) file_get_contents(__DIR__ . '/../views/candidatos.php');
        $employeeView = (string) file_get_contents(__DIR__ . '/../views/all_gestores.php');
        $controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');

        self::assertStringContainsString('id="modalDatosContratoFad"', $view);
        self::assertStringContainsString('Revisar PDF y firmas', $view);
        self::assertStringContainsString('id="fadNationality"', $view);
        self::assertStringContainsString('id="fadSigningOrder"', $view);
        self::assertStringContainsString('id="fadVerifyIne"', $view);
        self::assertStringContainsString('id="fadVerifyIneLegal"', $view);
        self::assertStringContainsString('id="fadActVerifyIne"', $employeeView);
        self::assertStringContainsString('id="fadActVerifyIneLegal"', $employeeView);
        self::assertStringContainsString('verify_ine:', $controller);
        self::assertStringContainsString('verify_ine_legal:', $controller);
        self::assertStringContainsString('mínimo cinco', $view);
        self::assertStringContainsString('public function datosContratoFad()', $controller);
        self::assertStringContainsString('public function enviarContratoFadGenerado()', $controller);
        self::assertStringContainsString('public function previsualizarContratoFad()', $controller);
        self::assertStringContainsString('id="modalVistaPreviaContratoFad"', $view);
        self::assertStringContainsString('X-FAD-Preview-Token', $controller);
        self::assertStringContainsString('autorizarEnvioContratoFad', $controller);
        self::assertStringContainsString('ordenFirmaFad', $controller);
        self::assertStringContainsString("'signing_order' => \$signingOrder", $controller);
        self::assertStringContainsString('btnEnviarContratoFadConfirmado', $controller);
        self::assertStringContainsString('sueldo bruto mensual', $controller);
        self::assertStringContainsString('fadMostrarModalSinSuperposicion', $controller);
        self::assertStringContainsString('autenticador_compartido', $controller);
        self::assertStringContainsString('getTotpDocumentoSensible', $controller);
        self::assertStringNotContainsString('CapHumDAO::getTotpFad', $controller);
        self::assertStringNotContainsString('CapHumDAO::guardarTotpFad', $controller);
        self::assertStringNotContainsString('CapHumDAO::confirmarTotpFad', $controller);
        self::assertStringContainsString('autorizarEnvioContratoFad', $controller);
        self::assertStringContainsString('fadOcultarModalAntesDeSwal', $controller);
        self::assertStringContainsString('fadCargarLibreriaQrAuthenticator', $controller);
        self::assertStringContainsString('id="fadTotpQr"', $controller);
        self::assertStringContainsString('id="fadTotpCodigo"', $controller);
        self::assertStringContainsString('Este usuario todavía no tiene activados los documentos sensibles', $controller);
        self::assertStringContainsString('otpauth_url', $controller);
        self::assertStringContainsString('guardarTotpDocumentoSensible', $controller);
        self::assertStringContainsString('auditarSolicitudFadRrhh', $controller);
        self::assertStringContainsString('fad_enviar', $controller);

        $model = (string) file_get_contents(__DIR__ . '/../models/CapHum.php');
        self::assertStringContainsString('rrhh_documentos_sensibles_totp', $model);
        self::assertStringNotContainsString('rrhh_fad_totp', $model);
        self::assertStringContainsString('auditoria_documentos_sensibles_rrhh', $model);

        $auditView = (string) file_get_contents(__DIR__ . '/../views/caphum_auditoria.php');
        self::assertStringContainsString('fad_solicitar_datos', $auditView);
        self::assertStringContainsString('fad_totp', $auditView);
        self::assertStringContainsString('fad_enviar', $auditView);
        self::assertStringContainsString('Operacion FAD controlada', $auditView);
    }
}
