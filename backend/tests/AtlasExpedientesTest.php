<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/controllers/Atlas.php';
require_once dirname(__DIR__) . '/services/AtlasExpedientesCacheService.php';
require_once dirname(__DIR__) . '/services/AtlasExpedientesReportService.php';

final class AtlasExpedientesTest extends TestCase
{
    private string $view;
    private string $controllerSource;
    private string $cacheSource;
    private string $reportSource;
    private string $darknightSource;

    protected function setUp(): void
    {
        $backend = dirname(__DIR__);
        $this->view = (string)file_get_contents($backend . '/views/atlas_expedientes.php');
        $this->controllerSource = (string)file_get_contents($backend . '/controllers/Atlas.php');
        $this->cacheSource = (string)file_get_contents($backend . '/services/AtlasExpedientesCacheService.php');
        $this->reportSource = (string)file_get_contents($backend . '/services/AtlasExpedientesReportService.php');
        $this->darknightSource = (string)file_get_contents(dirname($backend) . '/public/assets/css/darknight.css');
    }

    public function testListRequestsHistoricalS2CreditWithManagerAndChangeOriginSelectors(): void
    {
        $this->assertStringContainsString('Hist&oacute;rico de activaciones desde el inicio de Maxikash.', $this->view);
        $this->assertStringContainsString('Cr&eacute;ditos activos en S2Credit', $this->view);
        $this->assertStringContainsString('id="atlasExpedientesManager"', $this->view);
        $this->assertStringContainsString('id="atlasExpedientesOrigin"', $this->view);
        $this->assertStringContainsString("params.set('gestor_persona_id', managerSelect.value)", $this->view);
        $this->assertStringContainsString("params.set('origen_cambio', originSelect.value)", $this->view);
        $this->assertStringContainsString('[statusSelect, branchSelect, managerSelect, originSelect]', $this->view);
        $this->assertStringContainsString("params.set('fecha_inicio', startInput.value)", $this->view);
        $this->assertStringContainsString("params.set('fecha_fin', endInput.value)", $this->view);
        $this->assertStringContainsString("'gestor_persona_id', 'origen_cambio', 'search'", $this->controllerSource);
    }

    public function testListingUsesCancelableServerPaginationAndSearch(): void
    {
        $this->assertStringNotContainsString("fetch('/Atlas/getExpedientes?all=1'", $this->view);
        $this->assertStringContainsString('serverSide: true', $this->view);
        $this->assertStringContainsString('deferRender: true', $this->view);
        $this->assertStringContainsString('ajax: fetchListing', $this->view);
        $this->assertStringContainsString('searchDelay: 300', $this->view);
        $this->assertStringContainsString('new AbortController()', $this->view);
        $this->assertStringContainsString('listRequest?.abort()', $this->view);
        $this->assertStringContainsString('table.ajax.reload', $this->view);
        $this->assertStringContainsString("params.set('estatus'", $this->view);
        $this->assertStringContainsString("params.set('fk_sucursal'", $this->view);
        $this->assertStringContainsString("params.set('gestor_persona_id'", $this->view);
        $this->assertStringContainsString("params.set('origen_cambio'", $this->view);
        $this->assertStringContainsString("params.set('search'", $this->view);
        $this->assertStringNotContainsString('expedienteMatchesFilters', $this->view);
        $this->assertStringNotContainsString("Consultando expedientes...", $this->view);
        $this->assertStringNotContainsString('showExpedientesLoading', $this->view);
    }

    public function testCompleteSnapshotFeedsAPersistentSpartaIndex(): void
    {
        $this->assertStringContainsString("(int)(\$_GET['all'] ?? 0) === 1", $this->controllerSource);
        $this->assertStringContainsString("'completo' => 1", $this->controllerSource);
        $this->assertStringContainsString("'compacto' => 1", $this->controllerSource);
        $this->assertStringContainsString("'actualizar' => \$forceRefresh ? 1 : 0", $this->controllerSource);
        $this->assertStringContainsString('new AtlasExpedientesCacheService()', $this->controllerSource);
        $this->assertStringContainsString('replaceSnapshot', $this->controllerSource);
        $this->assertStringContainsString('normalizeListingRows', $this->view);
        $this->assertStringContainsString('payload.datos || payload.data || {}', $this->view);
        $this->assertStringContainsString("CURLOPT_ENCODING => ''", $this->controllerSource);
        $this->assertStringContainsString('streamAtlasExpedientesSnapshot($bulkQuery)', $this->controllerSource);
        $this->assertStringContainsString('atlas_expedientes_sparta_cache', $this->cacheSource);
        $this->assertStringContainsString('idx_atlas_exp_fecha', $this->cacheSource);
        $this->assertStringContainsString('LIMIT \' . $pageSize . \' OFFSET \' . $offset', $this->cacheSource);
        $this->assertStringContainsString('search_text LIKE :search', $this->cacheSource);
        $this->assertStringContainsString('gestor_persona_id = :gestor_persona_id', $this->cacheSource);
        $this->assertStringContainsString("LOWER(COALESCE(NULLIF(TRIM(origen_cambio), ''), 'legacy')) = :origen_cambio", $this->cacheSource);
        $this->assertStringContainsString("'gestores'", $this->cacheSource);
        $this->assertStringContainsString("'origenes_cambio'", $this->cacheSource);
        $this->assertStringContainsString('La tabla ya muestra el resultado del layout.', $this->view);
        $this->assertStringContainsString('table?.ajax.reload(null, false)', $this->view);
        $this->assertStringContainsString('localMovementOverrides', $this->cacheSource);
    }

    public function testCacheCombinesManagerAndChangeOriginWithTheExistingFilters(): void
    {
        $reflection = new ReflectionClass(\Services\AtlasExpedientesCacheService::class);
        $service = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('buildWhere');
        $method->setAccessible(true);
        $filters = [
            'gestor_persona_id' => '314',
            'origen_cambio' => 'SPARTA_LAYOUT',
            'estatus' => 'pendiente',
            'fk_sucursal' => '27',
            'search' => 'Jose Nunez',
        ];

        [$where, $params] = $method->invoke($service, $filters, false);

        $this->assertStringContainsString('estatus = :estatus', $where);
        $this->assertStringContainsString('fk_sucursal = :fk_sucursal', $where);
        $this->assertStringContainsString('gestor_persona_id = :gestor_persona_id', $where);
        $this->assertStringContainsString("LOWER(COALESCE(NULLIF(TRIM(origen_cambio), ''), 'legacy')) = :origen_cambio", $where);
        $this->assertStringContainsString('search_text LIKE :search', $where);
        $this->assertSame(314, $params['gestor_persona_id']);
        $this->assertSame('sparta_layout', $params['origen_cambio']);
        $this->assertSame('%jose nunez%', $params['search']);

        [$periodWhere, $periodParams] = $method->invoke($service, $filters, true);
        $this->assertSame('', $periodWhere);
        $this->assertSame([], $periodParams);
    }

    public function testFilterCatalogsComeFromTheCompleteCache(): void
    {
        $db = new class extends \Core\Database {
            public function __construct()
            {
            }

            public function queryAll($sql, $values = null)
            {
                if (strpos($sql, 'GROUP BY gestor_persona_id') !== false) {
                    return [
                        ['gestor_persona_id' => '12', 'nombre' => 'Ana Gestora'],
                        ['gestor_persona_id' => '34', 'nombre' => 'Luis Gestor'],
                    ];
                }

                return [['valor' => 'legacy'], ['valor' => 'sparta_layout']];
            }
        };
        $service = new \Services\AtlasExpedientesCacheService($db);
        $reflection = new ReflectionClass($service);
        $method = $reflection->getMethod('buildFilterCatalogs');
        $method->setAccessible(true);

        $catalogs = $method->invoke($service, [
            'sucursales' => [['fk_sucursal' => 1, 'nombre' => 'Centro']],
        ]);

        $this->assertCount(2, $catalogs['gestores']);
        $this->assertSame('Ana Gestora', $catalogs['gestores'][0]['nombre']);
        $this->assertSame(['legacy', 'sparta_layout'], $catalogs['origenes_cambio']);
        $this->assertSame('Centro', $catalogs['sucursales'][0]['nombre']);
    }

    public function testNewerSpartaMovementWinsOverAnOlderSnapshot(): void
    {
        $reflection = new ReflectionClass(\Services\AtlasExpedientesCacheService::class);
        $service = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('shouldPreserveLocalMovement');
        $method->setAccessible(true);

        $localCorporate = [
            'estatus' => 'en_corporativo',
            'origen_cambio' => 'sparta_layout',
            'fecha_estado' => '2026-08-14 11:55:43',
        ];
        $staleSnapshot = ['estatus' => 'pendiente', 'fecha_estado' => null];
        $newerMobileSnapshot = [
            'estatus' => 'incidencia',
            'fecha_estado' => '2026-08-14 12:10:00',
        ];

        $this->assertTrue($method->invoke($service, $staleSnapshot, $localCorporate));
        $this->assertFalse($method->invoke($service, $newerMobileSnapshot, $localCorporate));
    }

    public function testVisibleStatusesRefreshFromMobileWithoutReplacingANewerSpartaMovement(): void
    {
        $db = new class extends \Core\Database {
            public array $rows = [
                101 => [
                    'credito_id' => 101,
                    'estatus' => 'pendiente',
                    'estatus_label' => 'Pendiente',
                    'origen_cambio' => 'legacy',
                    'fecha_estado' => '2026-08-18 10:00:00',
                ],
                102 => [
                    'credito_id' => 102,
                    'estatus' => 'entregado',
                    'estatus_label' => 'Recolectado',
                    'origen_cambio' => 'sparta_manual',
                    'fecha_estado' => '2026-08-18 12:00:00',
                ],
            ];
            private bool $transaction = false;

            public function __construct()
            {
            }

            public function queryOne($sql, $values = null)
            {
                if (strpos($sql, 'atlas_expedientes_sparta_cache_meta') !== false) {
                    return [
                        'row_count' => count($this->rows),
                        'metadata_json' => '{}',
                        'source_updated_at' => null,
                        'updated_at' => null,
                    ];
                }
                return $this->rows[(int)($values['credito_id'] ?? 0)] ?? null;
            }

            public function CRUD($sql, $values = null, &$return = null)
            {
                if (strpos($sql, 'SET estatus = :estatus') === false) {
                    return 1;
                }
                $creditId = (int)$values['credito_id'];
                if (!isset($this->rows[$creditId])) {
                    return 0;
                }
                $this->rows[$creditId] = array_merge($this->rows[$creditId], [
                    'estatus' => $values['estatus'],
                    'estatus_label' => $values['estatus_label'],
                    'origen_cambio' => $values['origen_cambio'],
                    'fecha_estado' => $values['fecha_estado'],
                ]);
                return 1;
            }

            public function beginTransaction()
            {
                $this->transaction = true;
            }

            public function commit()
            {
                $this->transaction = false;
            }

            public function rollback()
            {
                $this->transaction = false;
            }

            public function inTransaction(): bool
            {
                return $this->transaction;
            }
        };
        $service = new \Services\AtlasExpedientesCacheService($db);

        $updates = $service->syncStatuses([
            [
                'credito_id' => 101,
                'estatus' => 'entregado',
                'estatus_label' => 'Recolectado',
                'origen_cambio' => 'app_movil',
                'fecha_estado' => '2026-08-18 11:00:00',
            ],
            [
                'credito_id' => 102,
                'estatus' => 'no_entregado',
                'estatus_label' => 'No recolectado',
                'origen_cambio' => 'app_movil',
                'fecha_estado' => '2026-08-18 11:30:00',
            ],
        ]);

        $this->assertCount(1, $updates);
        $this->assertSame(101, $updates[0]['credito_id']);
        $this->assertSame('entregado', $db->rows[101]['estatus']);
        $this->assertSame('app_movil', $db->rows[101]['origen_cambio']);
        $this->assertSame('entregado', $db->rows[102]['estatus']);
        $this->assertSame('sparta_manual', $db->rows[102]['origen_cambio']);
    }

    public function testVisibleRowsAreSynchronizedWithoutReloadingTheCompleteSnapshot(): void
    {
        $this->assertStringContainsString('const syncVisibleStatuses = async', $this->view);
        $this->assertStringContainsString("fetch('/Atlas/sincronizarExpedientesVisibles'", $this->view);
        $this->assertStringContainsString('visibleStatusSyncInterval = 5000', $this->view);
        $this->assertStringContainsString("document.addEventListener('visibilitychange'", $this->view);
        $this->assertStringContainsString("window.addEventListener('focus'", $this->view);
        $this->assertStringContainsString('public function sincronizarExpedientesVisibles()', $this->controllerSource);
        $this->assertStringContainsString('atlasExpedientesDetallesEnParalelo($creditIds)', $this->controllerSource);
        $this->assertStringContainsString('curl_multi_init()', $this->controllerSource);
        $this->assertStringContainsString('syncStatuses($details)', $this->controllerSource);
        $this->assertStringContainsString('public function syncStatuses(array $details): array', $this->cacheSource);
        $this->assertStringNotContainsString('all=1', substr(
            $this->view,
            strpos($this->view, 'const syncVisibleStatuses = async'),
            strpos($this->view, 'const scheduleVisibleStatusSync')
                - strpos($this->view, 'const syncVisibleStatuses = async')
        ));
    }

    public function testLayoutUploadStaysServerToServer(): void
    {
        $this->assertStringContainsString("fetch('/Atlas/importarExpedientes'", $this->view);
        $this->assertStringContainsString(
            "'/api/atlas/admin/expedientes/importaciones'",
            $this->controllerSource
        );
        $this->assertStringNotContainsString('localStorage.api_token', $this->view);
        $this->assertStringContainsString('atlasExpedientesApiResponse', $this->controllerSource);
        $this->assertStringContainsString('/Atlas/descargarTemplateExpedientes', $this->view);
        $this->assertStringContainsString('function descargarTemplateExpedientes()', $this->controllerSource);
    }

    public function testHistoricalReportUsesEveryVisibleFilterAndTheCurrentSearch(): void
    {
        $this->assertStringContainsString('id="atlasExpedientesDownload"', $this->view);
        $this->assertStringContainsString('id="atlasExpedientesDownloadProgress"', $this->view);
        $this->assertStringContainsString('id="atlasExpedientesDownloadBarFill"', $this->view);
        $this->assertStringContainsString('const downloadHistoricalReport = async () =>', $this->view);
        $this->assertStringContainsString("params.set('fecha_inicio', startInput.value)", $this->view);
        $this->assertStringContainsString("params.set('fecha_fin', endInput.value)", $this->view);
        $this->assertStringContainsString("params.set('estatus', statusSelect.value)", $this->view);
        $this->assertStringContainsString("params.set('fk_sucursal', branchSelect.value)", $this->view);
        $this->assertStringContainsString("params.set('gestor_persona_id', managerSelect.value)", $this->view);
        $this->assertStringContainsString("params.set('origen_cambio', originSelect.value)", $this->view);
        $this->assertStringContainsString("params.set('search', search)", $this->view);
        $this->assertStringContainsString('/Atlas/descargarReporteHistoricoExpedientes', $this->view);
        $this->assertStringContainsString('response.body?.getReader', $this->view);
        $this->assertStringContainsString("response.headers.get('Content-Length')", $this->view);
        $this->assertStringContainsString("response.headers.get('X-Sparta-Report-Rows')", $this->view);
        $this->assertStringContainsString('updateEstimatedDownloadProgress', $this->view);
        $this->assertStringNotContainsString('window.location.assign(`/Atlas/descargarReporteHistoricoExpedientes', $this->view);
        $this->assertStringContainsString('public function descargarReporteHistoricoExpedientes()', $this->controllerSource);
        $this->assertStringContainsString("header('X-Sparta-Report-Rows: '", $this->controllerSource);
        $this->assertStringContainsString('$cache->exportRows($filters)', $this->controllerSource);
        $this->assertStringContainsString('public function exportRows(', $this->cacheSource);
        $this->assertStringContainsString('LIMIT \' . $batchSize . \' OFFSET \' . $offset', $this->cacheSource);
        $this->assertStringContainsString('TableStyleMedium4', $this->reportSource);
        $this->assertStringNotContainsString('page_size', substr(
            $this->controllerSource,
            strpos($this->controllerSource, 'public function descargarReporteHistoricoExpedientes()'),
            strpos($this->controllerSource, 'public function descargarTemplateExpedientes()')
                - strpos($this->controllerSource, 'public function descargarReporteHistoricoExpedientes()')
        ));
    }

    public function testHistoricalReportWriterCreatesAReadableAtlasWorkbook(): void
    {
        if (!class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive no esta disponible en este entorno.');
        }

        $result = (new \Services\AtlasExpedientesReportService())->crear([
            [
                'credito_id' => 101,
                'numero_credito' => '000101',
                'cliente_id' => '5001',
                'cliente_nombre' => 'Cliente Prueba',
                'gestor_persona_id' => 12,
                'gestor_nombre' => 'Gestor Uno',
                'fk_sucursal' => 34,
                'sucursal' => 'Sucursal Centro',
                'etapa_credito' => 'S2CREDIT',
                'oferta_estatus' => '1',
                'fecha_activacion_s2' => '2026-08-18 10:30:00',
                'monto_financiar' => 24950.50,
                'estatus' => 'entregado',
                'origen_cambio' => 'app_movil',
                'fecha_estado' => '2026-08-18 11:00:00',
            ],
        ], ['search' => '000101']);

        $path = (string)($result['path'] ?? '');
        $this->assertFileExists($path);
        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($path));
            $workbookXml = (string)$zip->getFromName('xl/workbook.xml');
            $zip->close();

            $this->assertStringContainsString('<workbookPr codeName="ThisWorkbook"/>', $workbookXml);
            $this->assertStringNotContainsString('<workbookPr date1904="0"/>', $workbookXml);

            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertSame('Historico expedientes', $sheet->getTitle());
            $this->assertSame('Reporte historico de expedientes Atlas', (string)$sheet->getCell('A1')->getValue());
            $this->assertStringContainsString('Busqueda: 000101', (string)$sheet->getCell('A2')->getValue());
            $this->assertSame(101, $sheet->getCell('A6')->getValue());
            $this->assertSame('000101', (string)$sheet->getCell('B6')->getValue());
            $this->assertSame('Recolectado', (string)$sheet->getCell('M6')->getValue());
            $this->assertSame('Actualizado desde la app movil', (string)$sheet->getCell('N6')->getValue());
            $this->assertCount(1, $sheet->getTableCollection());
            $spreadsheet->disconnectWorksheets();
        } finally {
            @unlink($path);
        }
    }

    public function testExcelLayoutNormalizesTheFourBusinessStatuses(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['ID crédito', 'Estatus expediente', 'Motivo / incidencia', 'Comentarios'],
            [1001, 'Expediente recolectado', '', 'Completo'],
            [1002, 'Expediente no recolectado', 'No estaba disponible', 'Reintentar'],
            [1003, 'Incidencia', 'Factura con moto diferente', 'Validar con sucursal'],
            [1004, 'Expediente en corporativo', '', 'Recibido en corporativo'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'atlas_exp_test_');
        $this->assertNotFalse($path);
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        try {
            $reflection = new ReflectionClass(\controllers\Atlas::class);
            $controller = $reflection->newInstanceWithoutConstructor();
            $method = $reflection->getMethod('leerExpedientesExcel');
            $method->setAccessible(true);
            $rows = $method->invoke($controller, $path);

            $this->assertSame(['entregado', 'no_entregado', 'incidencia', 'en_corporativo'], array_column($rows, 'accion'));
            $this->assertSame([1001, 1002, 1003, 1004], array_column($rows, 'credito_id'));
            $this->assertSame('Factura con moto diferente', $rows[2]['motivo']);
        } finally {
            @unlink($path);
        }
    }

    public function testLayoutRejectsAnIncidentWithoutAReason(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['ID credito', 'Estatus expediente'],
            [1001, 'Incidencia'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'atlas_exp_test_');
        $this->assertNotFalse($path);
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        try {
            $reflection = new ReflectionClass(\controllers\Atlas::class);
            $controller = $reflection->newInstanceWithoutConstructor();
            $method = $reflection->getMethod('leerExpedientesExcel');
            $method->setAccessible(true);

            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('captura el motivo o incidencia');
            $method->invoke($controller, $path);
        } finally {
            @unlink($path);
        }
    }

    public function testChangeOriginIsDisplayedAndCannotBeSpoofedFromSparta(): void
    {
        $this->assertStringContainsString('const changeOriginDefinition', $this->view);
        $this->assertStringContainsString('Cambio realizado mediante carga de layout', $this->view);
        $this->assertStringContainsString("data: 'origen_cambio'", $this->view);
        $this->assertStringContainsString("defaultContent: 'legacy'", $this->view);
        $this->assertStringContainsString('changeOriginBadge(event.origen_cambio)', $this->view);
        $this->assertStringContainsString('changeOriginBadge(expediente.origen_cambio)', $this->view);
        $this->assertStringContainsString(
            "unset(\$payload['credito_id'], \$payload['origen_cambio'], \$payload['document_change_source']);",
            $this->controllerSource
        );
    }

    public function testListingShowsTheManagerAndKeepsTheClientInsideTheDetailModal(): void
    {
        $this->assertStringContainsString('<th>Gestor a cargo</th>', $this->view);
        $this->assertStringNotContainsString('<th>Cliente</th>', $this->view);
        $this->assertStringContainsString("row.gestor_nombre || 'Sin gestor asignado'", $this->view);
        $this->assertStringContainsString('id="atlasExpedientesDetailGestor"', $this->view);
        $this->assertStringContainsString("detailItem('Cliente', expediente.cliente_nombre)", $this->view);
        $this->assertStringContainsString("expediente.gestor_nombre || 'Sin gestor asignado'", $this->view);
    }

    public function testDetailModalOmitsThePhotographicEvidenceGallery(): void
    {
        $this->assertStringNotContainsString('Evidencias fotogr&aacute;ficas', $this->view);
        $this->assertStringNotContainsString('renderEvidenceGallery', $this->view);
        $this->assertStringNotContainsString('data-exp-evidence-image', $this->view);
        $this->assertStringContainsString('Bitacora de movimientos', $this->view);
        $this->assertStringContainsString('safeEvidenceLink(event.evidencia_url)', $this->view);
    }

    public function testDarknightCoversTheExpedientesPanelsTableAndModals(): void
    {
        $this->assertStringContainsString('body.dark-mode.darknight-mode .atlas-expedientes-page', $this->darknightSource);
        $this->assertStringContainsString('.atlas-expedientes-filter-panel', $this->darknightSource);
        $this->assertStringContainsString('.atlas-expedientes-table > tbody > tr > td', $this->darknightSource);
        $this->assertStringContainsString('#atlasExpedientesDetailModal', $this->darknightSource);
        $this->assertStringContainsString('#atlasExpedientesMovementModal', $this->darknightSource);
        $this->assertStringContainsString('#atlasExpedientesImportModal', $this->darknightSource);
        $this->assertStringContainsString('.atlas-expedientes-download-progress', $this->darknightSource);
    }
}
