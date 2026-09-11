<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/services/AtlasAsistenciasCacheService.php';
require_once dirname(__DIR__) . '/controllers/Atlas.php';

final class AtlasAsistenciasCacheTest extends TestCase
{
    private string $controllerSource;
    private string $serviceSource;
    private string $viewSource;
    private string $detailCacheDirectory;

    protected function setUp(): void
    {
        $backend = dirname(__DIR__);
        $this->controllerSource = (string)file_get_contents($backend . '/controllers/Atlas.php');
        $this->serviceSource = (string)file_get_contents($backend . '/services/AtlasAsistenciasCacheService.php');
        $this->viewSource = (string)file_get_contents($backend . '/views/atlas_asistencias.php');
        $this->detailCacheDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'sparta_atlas_asistencias_' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->detailCacheDirectory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->detailCacheDirectory);
    }

    public function testNormalRequestsUsePersistentDailyCacheAndRefreshIsExplicit(): void
    {
        $this->assertStringContainsString('atlas_asistencias_sparta_cache_dias', $this->serviceSource);
        $this->assertStringContainsString('PRIMARY KEY (fecha)', $this->serviceSource);
        $this->assertStringNotContainsString('CACHE_TTL', $this->serviceSource);
        $this->assertStringContainsString('$cache->queryRange($start, $end)', $this->controllerSource);
        $this->assertStringContainsString('if ($cacheReady && !$forceRefresh)', $this->controllerSource);
        $this->assertStringContainsString("'STALE'", $this->controllerSource);
        $this->assertStringContainsString('X-Sparta-Asistencias-Cache', $this->controllerSource);
        $this->assertStringContainsString('Server-Timing: atlas-asistencias', $this->controllerSource);
        $this->assertStringContainsString("params.set('actualizar', '1')", $this->viewSource);
        $this->assertStringContainsString('loadReport({ forceRefresh: true })', $this->viewSource);
    }

    public function testDailyCacheComposesACompleteRange(): void
    {
        $payloads = [
            '2026-08-01' => $this->encodedDay('2026-08-01', 101),
            '2026-08-02' => $this->encodedDay('2026-08-02', 102),
        ];
        $db = new class($payloads) extends \Core\Database {
            private array $payloads;

            public function __construct(array $payloads)
            {
                $this->payloads = $payloads;
            }

            public function queryAll($sql, $values = null)
            {
                $rows = [];
                foreach ($this->payloads as $date => $payload) {
                    $rows[] = [
                        'fecha' => $date,
                        'row_count' => 1,
                        'payload' => $payload,
                        'payload_encoding' => 'gzip',
                        'source_generated_at' => '2026-08-18T12:00:00-06:00',
                        'updated_at' => '2026-08-18 12:01:00',
                    ];
                }
                return $rows;
            }
        };

        $result = (new \Services\AtlasAsistenciasCacheService($db))
            ->queryRange('2026-08-01', '2026-08-02');

        $this->assertTrue($result['ready']);
        $this->assertSame([101, 102], array_column($result['data']['filas'], 'ruta_sucursal_id'));
        $this->assertSame(2, $result['cache']['dias_indexados']);
        $this->assertSame('2026-08-01', $result['data']['periodo']['fecha_inicio']);
        $this->assertSame('2026-08-02', $result['data']['periodo']['fecha_fin']);
    }

    public function testDailyCacheRejectsAnIncompleteRange(): void
    {
        $payload = $this->encodedDay('2026-08-01', 101);
        $db = new class($payload) extends \Core\Database {
            private string $payload;

            public function __construct(string $payload)
            {
                $this->payload = $payload;
            }

            public function queryAll($sql, $values = null)
            {
                return [[
                    'fecha' => '2026-08-01',
                    'row_count' => 1,
                    'payload' => $this->payload,
                    'payload_encoding' => 'gzip',
                    'source_generated_at' => null,
                    'updated_at' => '2026-08-18 12:01:00',
                ]];
            }
        };

        $result = (new \Services\AtlasAsistenciasCacheService($db))
            ->queryRange('2026-08-01', '2026-08-02');

        $this->assertFalse($result['ready']);
        $this->assertSame(['2026-08-02'], $result['missing_dates']);
    }

    public function testDetailCacheReportsFreshAndStalePayloads(): void
    {
        $cache = new \Services\AtlasAsistenciasCacheService(null, $this->detailCacheDirectory);
        $identity = [
            'gestor_persona_id' => 1277,
            'fecha_inicio' => '2026-08-01',
            'fecha_fin' => '2026-08-31',
            'fk_sucursal' => 287,
        ];
        $write = $cache->replaceDetail('creditos_sucursal', $identity, [
            'registros' => [[
                'fk_sucursal' => 287,
                'mes' => '2026-08',
                'creditos_pendientes' => 3,
            ]],
        ]);

        $fresh = $cache->queryDetail('creditos_sucursal', $identity, 600);
        $this->assertTrue($fresh['ready']);
        $this->assertTrue($fresh['fresh']);
        $this->assertSame(3, $fresh['data']['registros'][0]['creditos_pendientes']);
        $this->assertSame('sparta_archivo', $fresh['cache']['fuente']);

        $path = $this->detailCacheDirectory . DIRECTORY_SEPARATOR . $write['cache_key'] . '.json';
        $record = json_decode((string)file_get_contents($path), true);
        $this->assertIsArray($record);
        $record['updated_at'] = date('Y-m-d H:i:s', time() - 601);
        $record['updated_timestamp'] = time() - 601;
        file_put_contents($path, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        $stale = $cache->queryDetail('creditos_sucursal', $identity, 600);
        $this->assertTrue($stale['ready']);
        $this->assertFalse($stale['fresh']);
        $this->assertSame($fresh['cache_key'], $stale['cache_key']);
    }

    public function testDetailCacheKeyDoesNotDependOnIdentityFieldOrder(): void
    {
        $cache = new \Services\AtlasAsistenciasCacheService(null, $this->detailCacheDirectory);

        $first = $cache->replaceDetail('rutas_usuario', [
            'gestor_persona_id' => 1277,
            'fecha_inicio' => '2026-08-01',
        ], ['rutas' => []]);
        $second = $cache->replaceDetail('rutas_usuario', [
            'fecha_inicio' => '2026-08-01',
            'gestor_persona_id' => 1277,
        ], ['rutas' => []]);

        $this->assertSame($first['cache_key'], $second['cache_key']);
        $this->assertStringContainsString('atlas_asistencias_detalles', $this->serviceSource);
        $this->assertStringNotContainsString('atlas_asistencias_sparta_cache_detalles', $this->serviceSource);
    }

    public function testCachedRowsKeepApiFiltersAndCatalogContract(): void
    {
        $reflection = new ReflectionClass(\controllers\Atlas::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('filtrarReporteAsistenciasLocalmente');
        $method->setAccessible(true);
        $data = [
            'filas' => [
                [
                    'fecha' => '2026-08-01',
                    'ruta_sucursal_id' => 11,
                    'fk_sucursal' => 190,
                    'colaborador_persona_id' => 10,
                    'colaborador' => 'ANA GESTORA',
                    'distribuidor_id' => 1,
                    'distribuidor' => 'DISTRIBUIDOR UNO',
                    'estatus_visita' => 'Cumplida',
                    'divisional' => 'Centro',
                    'gestiones_realizadas' => 2,
                    'es_visita' => true,
                ],
                [
                    'fecha' => '2026-08-02',
                    'ruta_sucursal_id' => 12,
                    'fk_sucursal' => 191,
                    'colaborador_persona_id' => 20,
                    'colaborador' => 'LUIS GESTOR',
                    'distribuidor_id' => 2,
                    'distribuidor' => 'DISTRIBUIDOR DOS',
                    'estatus_visita' => 'Programada',
                    'divisional' => 'Norte',
                    'gestiones_realizadas' => 0,
                    'es_visita' => true,
                ],
            ],
        ];

        $result = $method->invoke($controller, $data, [
            'fecha_inicio' => '2026-08-01',
            'fecha_fin' => '2026-08-02',
            'gestor_persona_id' => 10,
            'estatus' => 'cumplida',
            'divisional' => 'CENTRO',
        ]);

        $this->assertCount(1, $result['filas']);
        $this->assertSame(10, $result['filas'][0]['colaborador_persona_id']);
        $this->assertCount(2, $result['catalogos']['colaboradores']);
        $this->assertSame(1, $result['resumen']['cumplidas']);
        $this->assertSame(2, $result['resumen']['gestiones_realizadas']);
    }

    public function testCacheRangeMatchesApiMaximum(): void
    {
        $reflection = new ReflectionClass(\controllers\Atlas::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('rangoReporteAsistencias');
        $method->setAccessible(true);

        $valid = $method->invoke($controller, [
            'fecha_inicio' => '2025-08-19',
            'fecha_fin' => '2026-08-18',
        ]);
        $invalid = $method->invoke($controller, [
            'fecha_inicio' => '2025-08-17',
            'fecha_fin' => '2026-08-18',
        ]);

        $this->assertTrue($valid['success']);
        $this->assertFalse($invalid['success']);
        $this->assertSame(422, $invalid['status']);
    }

    private function encodedDay(string $date, int $routeBranchId): string
    {
        $json = json_encode([
            'metadata' => [
                'perimetro_metros' => 200,
                'generado_at' => '2026-08-18T12:00:00-06:00',
            ],
            'filas' => [[
                'fecha' => $date,
                'ruta_sucursal_id' => $routeBranchId,
            ]],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertIsString($json);
        $payload = gzencode($json, 6);
        $this->assertIsString($payload);
        return $payload;
    }
}
