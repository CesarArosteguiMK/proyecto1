<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/controllers/Atlas.php';

final class AtlasCoverageSummaryTest extends TestCase
{
    public function testNormalizesTheSameCoverageSummaryContractUsedByTheApp(): void
    {
        $reflection = new ReflectionClass(\controllers\Atlas::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('normalizarResumenCoberturaAsistencia');
        $method->setAccessible(true);

        $result = $method->invoke($controller, [
            'resumen' => [
                'mes' => '2026-07',
                'agencias_asignadas' => 19,
                'total_agencias_en_ruta' => 10,
                'agencias_visitadas' => 9,
                'agencias_pendientes' => 1,
                'porcentaje_cobertura' => 90,
                'total_visitas_programadas' => 27,
                'visitas_realizadas' => 9,
                'visitas_vencidas' => 12,
            ],
            'dias' => [[
                'visitas' => [
                    ['fk_sucursal' => 190, 'estatus_visita' => 'vencida', 'checkin_at' => null],
                    ['fk_sucursal' => 190, 'estatus_visita' => 'vencida', 'checkin_at' => null],
                    ['fk_sucursal' => 191, 'estatus_visita' => 'vencida', 'checkin_at' => null],
                    ['fk_sucursal' => 192, 'estatus_visita' => 'vencida', 'checkin_at' => '2026-07-10T09:00:00'],
                    ['fk_sucursal' => 193, 'estatus_visita' => 'pendiente', 'checkin_at' => null],
                ],
            ]],
        ], '2026-07');

        $this->assertSame([
            'mes' => '2026-07',
            'agencias_asignadas' => 19,
            'agencias_en_ruta' => 10,
            'agencias_visitadas' => 9,
            'agencias_pendientes' => 1,
            'porcentaje_cobertura' => 90,
            'total_visitas_programadas' => 27,
            'visitas_realizadas' => 9,
            'visitas_vencidas' => 12,
            'agencias_agendadas_sin_checkin' => 2,
        ], $result);
    }

    public function testAssignedAgenciesCannotBeLowerThanAgenciesAlreadyInRoutes(): void
    {
        $reflection = new ReflectionClass(\controllers\Atlas::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('normalizarResumenCoberturaAsistencia');
        $method->setAccessible(true);

        $result = $method->invoke($controller, [
            'resumen' => [
                'agencias_asignadas' => 3,
                'total_agencias_en_ruta' => 5,
            ],
        ], '2026-07');

        $this->assertSame(5, $result['agencias_asignadas']);
        $this->assertSame(5, $result['agencias_en_ruta']);
    }

    public function testDetailUsesOnlyTheMobileCoverageSummary(): void
    {
        $view = (string)file_get_contents(dirname(__DIR__) . '/views/atlas_asistencias.php');
        $coverageStart = strpos($view, 'const renderCoverageSummary = (data)');
        $coverageEnd = strpos($view, 'const loadCoverageSummary = async');
        $coverageCode = substr($view, $coverageStart, $coverageEnd - $coverageStart);

        $this->assertStringContainsString('data?.agencias_asignadas', $coverageCode);
        $this->assertStringContainsString('data?.agencias_en_ruta', $coverageCode);
        $this->assertStringContainsString('data?.agencias_visitadas', $coverageCode);
        $this->assertStringContainsString('data?.visitas_vencidas', $coverageCode);
        $this->assertStringContainsString('data?.porcentaje_cobertura', $coverageCode);
        $this->assertStringContainsString('role="progressbar"', $coverageCode);
        $this->assertStringNotContainsString('atlasAttendanceDetailSummary', $view);
        $this->assertStringNotContainsString('Sucursales faltantes por visitar', $view);
        $this->assertStringNotContainsString('Sucursales agendadas sin check-in', $view);
    }

    public function testRouteMapUsesLoadedCoordinatesAndKeepsAControlledServerFallback(): void
    {
        $backend = dirname(__DIR__);
        $view = (string)file_get_contents($backend . '/views/atlas_asistencias.php');
        $controller = (string)file_get_contents($backend . '/controllers/Atlas.php');

        $this->assertStringContainsString('const routeMapPoints = (route)', $view);
        $this->assertStringContainsString('const renderInteractiveRouteMap =', $view);
        $this->assertStringContainsString("leaflet.tileLayer('https://{s}.tile.openstreetmap.org", $view);
        $this->assertStringContainsString('routeMapPointsById.set(routeId, points)', $view);
        $this->assertStringContainsString('loadStaticRouteMapPreview(routeId, state, button, originalHtml)', $view);
        $this->assertStringContainsString('22000', $view);
        $this->assertStringContainsString("['fecha_inicio_visita', 'fecha_programada', 'fecha_visita']", $view);
        $this->assertStringContainsString("['estatus_visita', 'estatus', 'estado']", $view);
        $this->assertStringContainsString('data-atlas-route-branch-index', $view);
        $this->assertStringContainsString('map.flyTo([point.latitude, point.longitude]', $view);
        $this->assertStringContainsString('marker.openPopup()', $view);
        $this->assertStringContainsString('id="atlasAttendanceRoutesSearch"', $view);
        $this->assertStringContainsString("routesSearch.addEventListener('input', filterSpartanRoutes)", $view);
        $this->assertStringContainsString('routeSearchIndexById.set(searchKey', $view);
        $this->assertStringContainsString("point.label, point.branchId ? `FK \${point.branchId}` : ''", $view);
        $this->assertStringContainsString('aria-expanded="false" aria-controls="${monitorId}"', $view);
        $this->assertStringContainsString('data-atlas-route-monitor-body hidden', $view);
        $this->assertStringNotContainsString('const isExpanded = routeIndex === 0', $view);
        $this->assertStringNotContainsString('loadRouteMapPreview(firstRoute)', $view);
        $this->assertStringContainsString('session_write_close();', substr(
            $controller,
            strpos($controller, 'public function verMapaRutaAsistencia()'),
            strpos($controller, 'public function descargarReporteAsistencias()')
                - strpos($controller, 'public function verMapaRutaAsistencia()')
        ));
        $this->assertStringContainsString("'/mapa-estatico',\n            20", $controller);
    }

    public function testNormalizesMobileCreditStatusesByBranchAndMonth(): void
    {
        $reflection = new ReflectionClass(\controllers\Atlas::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('normalizarCreditosSucursalesAsistencia');
        $method->setAccessible(true);

        $result = $method->invoke($controller, [
            'periodo' => [
                'fecha_inicio' => '2026-07-01',
                'fecha_fin' => '2026-07-31',
            ],
            'total_formula' => 'COUNT DISTINCT id_oferta',
            'registros' => [
                [
                    'fk_sucursal' => 1895,
                    'sucursal' => 'ITALIKA TAPACHULA',
                    'mes' => '2026-07',
                    'creditos_pendientes' => 45,
                    'creditos_rezagados' => 3,
                    'creditos_gestionados' => 0,
                    'creditos_dictaminados' => 0,
                    'creditos_vendidos' => 8,
                    'total_creditos' => 56,
                ],
                [
                    'fk_sucursal' => 0,
                    'mes' => '2026-07',
                ],
                [
                    'fk_sucursal' => 190,
                    'mes' => 'julio',
                ],
            ],
        ]);

        $this->assertSame([
            'periodo' => [
                'fecha_inicio' => '2026-07-01',
                'fecha_fin' => '2026-07-31',
            ],
            'registros' => [[
                'fk_sucursal' => 1895,
                'sucursal' => 'ITALIKA TAPACHULA',
                'mes' => '2026-07',
                'creditos_pendientes' => 45,
                'creditos_rezagados' => 3,
                'creditos_gestionados' => 0,
                'creditos_dictaminados' => 0,
                'creditos_vendidos' => 8,
                'total_creditos' => 56,
            ]],
            'total' => 1,
            'total_formula' => 'COUNT DISTINCT id_oferta',
        ], $result);

        $differentStatuses = $method->invoke($controller, [
            'registros' => [[
                'fk_sucursal' => 190,
                'mes' => '2026-07',
                'creditos_gestionados' => 4,
                'creditos_dictaminados' => 2,
            ]],
        ]);
        $this->assertSame(4, $differentStatuses['registros'][0]['creditos_gestionados']);
        $this->assertSame(2, $differentStatuses['registros'][0]['creditos_dictaminados']);
    }

    public function testGroupsAttendanceByCollaboratorAndCountsOneAttendancePerDay(): void
    {
        $reflection = new ReflectionClass(\controllers\Atlas::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('agruparAsistenciasPorColaborador');
        $method->setAccessible(true);

        $result = $method->invoke($controller, [
            [
                'colaborador_persona_id' => 10,
                'colaborador' => 'ANA GESTORA',
                'numero_empleado' => 'A-10',
                'puesto' => 'ASESOR',
                'fecha' => '2026-07-20',
                'fk_sucursal' => 190,
                'hora_llegada' => null,
                'gestiones_realizadas' => 2,
                'pendientes_por_gestionar' => 5,
                'es_visita' => true,
            ],
            [
                'colaborador_persona_id' => 10,
                'colaborador' => 'ANA GESTORA',
                'fecha' => '2026-07-20',
                'fk_sucursal' => 191,
                'hora_llegada' => '09:30:00',
                'gestiones_realizadas' => 3,
                'pendientes_por_gestionar' => 7,
                'es_visita' => true,
            ],
            [
                'colaborador_persona_id' => 10,
                'colaborador' => 'ANA GESTORA',
                'fecha' => '2026-07-21',
                'fk_sucursal' => 190,
                'hora_llegada' => null,
                'gestiones_realizadas' => 0,
                'pendientes_por_gestionar' => 6,
                'es_visita' => true,
            ],
            [
                'colaborador_persona_id' => 10,
                'colaborador' => 'ANA GESTORA',
                'fecha' => '2026-07-22',
                'fk_sucursal' => 190,
                'hora_gestion' => '11:00:00',
                'gestiones_realizadas' => 1,
                'pendientes_por_gestionar' => 99,
                'es_visita' => false,
            ],
        ]);

        $this->assertCount(1, $result);
        $this->assertSame(1, $result[0]['dias_con_asistencia']);
        $this->assertSame(1, $result[0]['dias_sin_asistencia']);
        $this->assertSame(6, $result[0]['gestiones_realizadas']);
        $this->assertSame(13, $result[0]['gestiones_pendientes']);
    }

    public function testAttendanceMinimumCountsDistinctAgenciesPerDay(): void
    {
        $reflection = new ReflectionClass(\controllers\Atlas::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('agruparAsistenciasPorColaborador');
        $method->setAccessible(true);

        $result = $method->invoke($controller, [
            [
                'colaborador_persona_id' => 10,
                'colaborador' => 'ANA GESTORA',
                'fecha' => '2026-08-10',
                'fk_sucursal' => 190,
                'hora_llegada' => '09:00:00',
                'es_visita' => true,
            ],
            [
                'colaborador_persona_id' => 10,
                'colaborador' => 'ANA GESTORA',
                'fecha' => '2026-08-10',
                'fk_sucursal' => 190,
                'hora_llegada' => '10:00:00',
                'es_visita' => true,
            ],
            [
                'colaborador_persona_id' => 10,
                'colaborador' => 'ANA GESTORA',
                'fecha' => '2026-08-11',
                'fk_sucursal' => 190,
                'hora_llegada' => '09:00:00',
                'es_visita' => true,
            ],
            [
                'colaborador_persona_id' => 10,
                'colaborador' => 'ANA GESTORA',
                'fecha' => '2026-08-11',
                'fk_sucursal' => 191,
                'hora_llegada' => '11:00:00',
                'es_visita' => true,
            ],
        ], 2);

        $this->assertCount(1, $result);
        $this->assertSame(1, $result[0]['dias_con_asistencia']);
        $this->assertSame(1, $result[0]['dias_sin_asistencia']);
    }

    public function testBudgetedCollaboratorWithoutActivityIsIncludedWithZeroes(): void
    {
        $reflection = new ReflectionClass(\controllers\Atlas::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('agruparAsistenciasPorColaborador');
        $method->setAccessible(true);

        $result = $method->invoke($controller, [], 1, [[
            'colaborador_persona_id' => 22,
            'colaborador' => 'LUIS SIN ACTIVIDAD',
            'numero_empleado' => 'E-22',
            'puesto' => 'ASESOR',
            'rol' => 'COMERCIAL',
            'divisional' => 'SUR',
        ]]);

        $this->assertCount(1, $result);
        $this->assertSame('LUIS SIN ACTIVIDAD', $result[0]['colaborador']);
        $this->assertSame(0, $result[0]['dias_con_asistencia']);
        $this->assertSame(0, $result[0]['dias_sin_asistencia']);
        $this->assertSame(0, $result[0]['gestiones_realizadas']);
        $this->assertSame(0, $result[0]['gestiones_pendientes']);
    }

    public function testDownloadUsesAnExplicitDateRangeModal(): void
    {
        $view = (string)file_get_contents(dirname(__DIR__) . '/views/atlas_asistencias.php');

        $this->assertStringContainsString('id="atlasAttendanceDownloadStart"', $view);
        $this->assertStringContainsString('id="atlasAttendanceDownloadEnd"', $view);
        $this->assertStringContainsString('Descargar archivo', $view);
        $this->assertStringContainsString('exportQuery(downloadStartInput.value, downloadEndInput.value)', $view);
        $this->assertStringContainsString('const downloadAttendanceReport = async ()', $view);
        $this->assertStringContainsString("title: 'Reuniendo asistencias...'", $view);
        $this->assertStringContainsString('await fetch(`/Atlas/descargarReporteAsistencias?', $view);
        $this->assertStringContainsString('response.blob()', $view);
        $this->assertStringContainsString('attendanceExportFilename(', $view);
        $this->assertStringNotContainsString('window.location.href = `/Atlas/descargarReporteAsistencias?', $view);
    }

    public function testVisitImageActionExistsOnlyInAttendanceDetail(): void
    {
        $backend = dirname(__DIR__);
        $view = (string)file_get_contents($backend . '/views/atlas_asistencias.php');
        $controller = (string)file_get_contents($backend . '/controllers/Atlas.php');
        $exportStart = strpos($controller, 'public function descargarReporteAsistencias');
        $exportEnd = strpos($controller, 'private function normalizarReporteAsistencias');
        $exportMethod = substr($controller, $exportStart, $exportEnd - $exportStart);

        $this->assertStringContainsString('const rowImageEvidences = (row)', $view);
        $this->assertStringContainsString('Ver imagen', $view);
        $this->assertStringContainsString('Sin imagen', $view);
        $this->assertStringContainsString('/Atlas/verEvidenciaAsistencia?id=', $view);
        $this->assertStringContainsString('id="atlasAttendanceImageViewer"', $view);
        $this->assertStringContainsString('data-atlas-image-ids=', $view);
        $this->assertStringContainsString('openAttendanceImageViewer(', $view);
        $this->assertStringContainsString('moveAttendanceImageViewer(-1)', $view);
        $this->assertStringContainsString('Regresar a las asistencias', $view);
        $this->assertStringContainsString('id="atlasAttendanceImageViewerFilmstrip"', $view);
        $this->assertStringContainsString('data-atlas-image-index', $view);
        $this->assertStringContainsString('paintImageViewerThumbnail(', $view);
        $this->assertStringContainsString('context.drawImage(', $view);
        $this->assertStringContainsString('preloadImageViewerFilmstrip(', $view);
        $this->assertSame(1, substr_count($view, 'img.src = `/Atlas/verEvidenciaAsistencia?id='));
        $this->assertStringNotContainsString('data-atlas-image-viewer-close aria-label="Cerrar imágenes"', $view);
        $this->assertStringNotContainsString('target="_blank"', substr(
            $view,
            strpos($view, 'const rowImageActionHtml = (row)'),
            strpos($view, 'const collaboratorGroups = (rows)') - strpos($view, 'const rowImageActionHtml = (row)')
        ));
        $this->assertStringNotContainsString('id="atlasAttendanceEvidenceGrid"', $view);
        $this->assertStringNotContainsString('id="atlasAttendanceEvidenceSectionMeta"', $view);
        $this->assertStringNotContainsString('aria-label="Evidencias"', $view);
        $this->assertStringNotContainsString('Este colaborador no tiene evidencias cargadas en el periodo filtrado.', $view);
        $this->assertStringNotContainsString("['Imagen'", $exportMethod);
        $this->assertStringNotContainsString("['Fotografía'", $exportMethod);
    }

    public function testAttendanceDetailConsolidatesManagementColumnsWithoutPortfolioSection(): void
    {
        $backend = dirname(__DIR__);
        $view = (string)file_get_contents($backend . '/views/atlas_asistencias.php');
        $controller = (string)file_get_contents($backend . '/controllers/Atlas.php');
        $detailStart = strpos($view, 'const attendanceDetailTableHtml = (rows)');
        $detailEnd = strpos($view, "const routeField = (route, keys, fallback = '')");
        $detailCode = substr($view, $detailStart, $detailEnd - $detailStart);

        $this->assertStringContainsString('Gestiones realizadas', $detailCode);
        $this->assertStringContainsString('Pendientes', $detailCode);
        $this->assertStringContainsString('Totales', $detailCode);
        $this->assertStringContainsString('creditMetricCellsHtml(agency.rows)', $detailCode);
        $this->assertStringContainsString('const attendanceAgencyGroups = (rows)', $view);
        $this->assertStringContainsString('const uniqueAttendanceActivities = (rows)', $view);
        $this->assertStringContainsString("['visita_id', 'checkin_id', 'asistencia_id'", $view);
        $this->assertStringContainsString('activities.set(key, mergeAttendanceActivityRows(', $view);
        $this->assertStringContainsString('const creditMetricsForRows = (rows)', $view);
        $this->assertStringContainsString("if (key && metric && !metrics.has(key))", $view);
        $this->assertStringContainsString('data-atlas-agency-history=', $detailCode);
        $this->assertStringContainsString('Histórico diario', $view);
        $this->assertStringContainsString('realizadas', $detailCode);
        $this->assertStringContainsString('no realizadas', $detailCode);
        $this->assertStringContainsString('metric.creditos_pendientes', $view);
        $this->assertStringContainsString('metric.creditos_rezagados', $view);
        $this->assertStringContainsString('metric.creditos_dictaminados', $view);
        $this->assertStringContainsString('metric.creditos_vendidos', $view);
        $this->assertStringContainsString('/Atlas/getCreditosSucursalesAsistencia?', $view);
        $this->assertStringContainsString(
            '/api/atlas/admin/reportes/asistencias/creditos-sucursales',
            $controller
        );
        $this->assertStringNotContainsString('pendientes_por_gestionar', $detailCode);
        $this->assertStringNotContainsString('localStorage', substr(
            $view,
            strpos($view, 'const loadAttendanceCreditMetrics = async'),
            strpos($view, 'const attendanceDetailTableHtml = (rows)') - strpos($view, 'const loadAttendanceCreditMetrics = async')
        ));
        $this->assertStringNotContainsString('Cartera por sucursal', $view);
        $this->assertStringNotContainsString('atlasAttendancePortfolioSection', $view);
        $this->assertStringNotContainsString('portfolioDetailHtml', $view);
    }

    public function testAttendanceDetailRequestsOnlyVisibleBranchesAndDoesNotSerializeReadActions(): void
    {
        $backend = dirname(__DIR__);
        $view = (string)file_get_contents($backend . '/views/atlas_asistencias.php');
        $controller = (string)file_get_contents($backend . '/controllers/Atlas.php');

        $this->assertStringContainsString("params.append('fk_sucursal[]', String(branchId))", $view);
        $this->assertStringContainsString('creditosSucursalesAsistenciaEnParalelo', $controller);
        $this->assertStringContainsString('$concurrency = min(8, $total)', $controller);
        $this->assertStringContainsString("'fk_sucursal' => \$sucursalId", $controller);
        $this->assertStringContainsString("queryDetail('creditos_sucursal'", $controller);
        $this->assertStringContainsString("queryDetail('rutas_usuario'", $controller);
        $this->assertStringContainsString("['modo' => 'STALE'", $controller);

        foreach ([
            ['public function getCreditosSucursalesAsistencia()', 'public function getRutasUsuarioSpartan()'],
            ['public function getRutasUsuarioSpartan()', 'public function getResumenCoberturaAsistencia()'],
            ['public function getResumenCoberturaAsistencia()', 'private function sucursalesCreditosAsistencia('],
        ] as [$startMarker, $endMarker]) {
            $start = strpos($controller, $startMarker);
            $end = strpos($controller, $endMarker, $start + strlen($startMarker));
            $this->assertNotFalse($start);
            $this->assertNotFalse($end);
            $this->assertStringContainsString(
                'session_write_close();',
                substr($controller, $start, $end - $start)
            );
        }

        $routeMethodStart = strpos($controller, 'private function rutasUsuarioSpartanApiResponse(');
        $routeMethodEnd = strpos($controller, 'private function normalizarRutasSpartan(', $routeMethodStart);
        $routeMethod = substr($controller, $routeMethodStart, $routeMethodEnd - $routeMethodStart);
        $this->assertStringContainsString("'/api/atlas/admin/reportes/asistencias/rutas'", $routeMethod);
        $this->assertMatchesRegularExpression('/\$query,\s*120\s*\)/', $routeMethod);

        $routeQueryStart = strpos($controller, 'private function rutasUsuarioSpartanQuery()');
        $routeQueryEnd = strpos($controller, 'private function rutasUsuarioSpartanApiResponse(', $routeQueryStart);
        $routeQuery = substr($controller, $routeQueryStart, $routeQueryEnd - $routeQueryStart);
        $this->assertStringContainsString("\$query['gestor_persona_id'] = \$personaId", $routeQuery);
        $this->assertStringNotContainsString('new Database()', $routeQuery);
        $this->assertStringNotContainsString('numeroEmpleadoPersona(', $routeQuery);
    }

    public function testParallelCreditResponseParserKeepsTheAdminApiContract(): void
    {
        $reflection = new ReflectionClass(\controllers\Atlas::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('respuestaAtlasAdminCruda');
        $method->setAccessible(true);
        $raw = json_encode([
            'success' => true,
            'message' => 'ok',
            'data' => [
                'registros' => [[
                    'fk_sucursal' => 287,
                    'mes' => '2026-08',
                    'creditos_pendientes' => 4,
                ]],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertIsString($raw);

        $result = $method->invoke($controller, $raw, 200, '');

        $this->assertTrue($result['success']);
        $this->assertSame(200, $result['status']);
        $this->assertSame(287, $result['datos']['registros'][0]['fk_sucursal']);
    }

    public function testAttendanceDetailUsesTheSelectedDateRangeInsteadOfRecordDates(): void
    {
        $view = (string)file_get_contents(dirname(__DIR__) . '/views/atlas_asistencias.php');

        $this->assertStringContainsString('const selectedDateRange = () => ({', $view);
        $this->assertStringContainsString('start: String(startInput.value || initialStart).trim()', $view);
        $this->assertStringContainsString('end: String(endInput.value || initialEnd).trim()', $view);
        $this->assertStringContainsString('const selectedPeriodText = () => {', $view);
        $this->assertStringContainsString('selectedPeriodText(),', $view);
        $this->assertStringContainsString("params.set('fecha_inicio', dateStart)", $view);
        $this->assertStringContainsString("params.set('fecha_fin', dateEnd)", $view);
        $this->assertStringNotContainsString('groupPeriodText(group)', $view);

        $creditStart = strpos($view, 'const loadAttendanceCreditMetrics = async');
        $creditEnd = strpos($view, 'const attendanceDetailTableHtml = (rows)', $creditStart);
        $creditCode = substr($view, $creditStart, $creditEnd - $creditStart);
        $this->assertStringContainsString(
            'const { start: dateStart, end: dateEnd } = selectedDateRange();',
            $creditCode
        );
        $this->assertStringNotContainsString('group?.earliestDate', $creditCode);
        $this->assertStringNotContainsString('group?.latestDate', $creditCode);
    }

    public function testAttendanceJsonEndpointsDoNotRenderTheDatabaseOfflinePage(): void
    {
        $backend = dirname(__DIR__);
        $frontController = (string)file_get_contents(dirname($backend) . '/public/index.php');
        $database = (string)file_get_contents($backend . '/core/Database.php');
        $support = (string)file_get_contents($backend . '/core/DatabaseCliSupport.php');
        $controller = (string)file_get_contents($backend . '/controllers/Atlas.php');
        $view = (string)file_get_contents($backend . '/views/atlas_asistencias.php');

        $this->assertStringContainsString('DatabaseCliSupport::esAtlasAsistenciasJsonRequest()', $database);
        $this->assertStringContainsString("'[SessionGuard] Database unavailable", $frontController);
        $this->assertStringContainsString("'status' => 503", $frontController);
        $this->assertStringContainsString("'Cache-Control: no-store'", $frontController);
        $this->assertStringNotContainsString('__SPARTA_SECRET_REDACTED__', $frontController);
        $this->assertStringContainsString('public static function esAtlasAsistenciasJsonRequest()', $support);
        $this->assertStringContainsString('atlas/getcreditossucursalesasistencia', $support);
        $this->assertStringContainsString('atlas/getrutasusuariospartan', $support);
        $this->assertStringContainsString('atlas/getresumencoberturaasistencia', $support);
        $this->assertStringContainsString("\$_SESSION['atlas_admin_api_key_server']", $controller);
        $this->assertStringContainsString('session_status() === PHP_SESSION_ACTIVE', $controller);
        $this->assertStringNotContainsString('localStorage.api_token', $view);
    }

    public function testAdminCredentialCanBeReusedFromTheServerSession(): void
    {
        $previousSession = $_SESSION ?? [];
        $previousKeys = [
            'ATLAS_ADMIN_API_KEYS' => getenv('ATLAS_ADMIN_API_KEYS'),
            'ATLAS_ADMIN_API_KEY' => getenv('ATLAS_ADMIN_API_KEY'),
        ];
        putenv('ATLAS_ADMIN_API_KEYS');
        putenv('ATLAS_ADMIN_API_KEY');
        $_SESSION['atlas_admin_api_key_server'] = 'server-session-test-key';
        $_SESSION['atlas_admin_api_key_server_at'] = time();
        try {
            $reflection = new ReflectionClass(\controllers\Atlas::class);
            $controller = $reflection->newInstanceWithoutConstructor();
            $method = $reflection->getMethod('atlasAdminApiKey');
            $method->setAccessible(true);

            $this->assertSame('server-session-test-key', $method->invoke($controller));
        } finally {
            $_SESSION = $previousSession;
            foreach ($previousKeys as $name => $value) {
                putenv($value === false ? $name : $name . '=' . $value);
            }
        }
    }
}
