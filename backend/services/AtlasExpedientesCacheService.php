<?php

namespace Services;

use Core\Database;

final class AtlasExpedientesCacheService
{
    private const TABLE = 'atlas_expedientes_sparta_cache';
    private const META_TABLE = 'atlas_expedientes_sparta_cache_meta';
    private const META_KEY = 'historico_s2credit';
    private const BATCH_SIZE = 1000;
    private const LOCAL_CHANGE_ORIGINS = ['sparta_layout', 'sparta_manual'];
    private const COLUMNS = [
        'credito_id',
        'numero_credito',
        'cliente_id',
        'cliente_nombre',
        'gestor_persona_id',
        'gestor_nombre',
        'fk_sucursal',
        'sucursal',
        'etapa_credito',
        'oferta_estatus',
        'fecha_activacion_s2',
        'monto_financiar',
        'estatus',
        'estatus_label',
        'origen_cambio',
        'fecha_estado',
    ];

    private Database $db;
    private bool $schemaReady = false;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? new Database();
    }

    public function isReady(): bool
    {
        return $this->metadata() !== null;
    }

    public function replaceSnapshot(array $data): array
    {
        $this->ensureSchema();
        $sourceRows = is_array($data['filas'] ?? null) ? $data['filas'] : [];
        $columns = is_array($data['columnas'] ?? null) ? $data['columnas'] : [];
        $columnar = ($data['formato'] ?? '') === 'columnar' && $columns !== [];
        $columnIndexes = $columnar ? array_flip($columns) : [];

        foreach (self::COLUMNS as $column) {
            if ($columnar && !array_key_exists($column, $columnIndexes)) {
                throw new \RuntimeException('La instantanea de Expedientes no contiene la columna ' . $column . '.');
            }
        }

        $metadata = [
            'periodo' => is_array($data['periodo'] ?? null) ? $data['periodo'] : [],
            'resumen' => is_array($data['resumen'] ?? null) ? $data['resumen'] : [],
            'catalogos' => is_array($data['catalogos'] ?? null) ? $data['catalogos'] : [],
            'instantanea' => is_array($data['instantanea'] ?? null) ? $data['instantanea'] : [],
        ];
        $this->db->beginTransaction();
        try {
            $localOverrides = $this->localMovementOverrides();
            $this->db->CRUD('DELETE FROM ' . self::TABLE);
            foreach (array_chunk($sourceRows, self::BATCH_SIZE) as $batchIndex => $batch) {
                $this->insertBatch($batch, $batchIndex, $columnar, $columnIndexes, $localOverrides);
            }
            $metadata['catalogos'] = $this->buildFilterCatalogs($metadata['catalogos']);
            $metadataJson = json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($metadataJson)) {
                throw new \RuntimeException('No se pudo preparar la metadata de Expedientes.');
            }
            $this->db->CRUD(
                'INSERT INTO ' . self::META_TABLE . ' (
                    cache_key, row_count, metadata_json, source_updated_at, updated_at
                ) VALUES (
                    :cache_key, :row_count, :metadata_json, :source_updated_at, NOW()
                ) ON DUPLICATE KEY UPDATE
                    row_count = VALUES(row_count),
                    metadata_json = VALUES(metadata_json),
                    source_updated_at = VALUES(source_updated_at),
                    updated_at = VALUES(updated_at)',
                [
                    'cache_key' => self::META_KEY,
                    'row_count' => count($sourceRows),
                    'metadata_json' => $metadataJson,
                    'source_updated_at' => $metadata['instantanea']['actualizada_en'] ?? null,
                ]
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $e;
        }

        return [
            'filas_indexadas' => count($sourceRows),
            'actualizada_en' => $metadata['instantanea']['actualizada_en'] ?? null,
        ];
    }

    public function query(array $filters): array
    {
        $metadataRow = $this->metadata();
        if ($metadataRow === null) {
            return ['ready' => false];
        }

        $page = max(1, (int)($filters['page'] ?? 1));
        $pageSize = max(10, min(100, (int)($filters['page_size'] ?? 25)));
        [$periodWhere, $periodParams] = $this->buildWhere($filters, true);
        [$where, $params] = $this->buildWhere($filters, false);

        $totalRow = $this->db->queryOne(
            'SELECT COUNT(*) AS total FROM ' . self::TABLE . $periodWhere,
            $periodParams
        ) ?: [];
        $summary = $this->db->queryOne(
            'SELECT
                COUNT(*) AS total,
                COALESCE(SUM(estatus = \'pendiente\'), 0) AS pendientes,
                COALESCE(SUM(estatus = \'entregado\'), 0) AS entregados,
                COALESCE(SUM(estatus = \'no_entregado\'), 0) AS no_entregados,
                COALESCE(SUM(estatus = \'incidencia\'), 0) AS incidencias,
                COALESCE(SUM(estatus = \'en_corporativo\'), 0) AS en_corporativo
             FROM ' . self::TABLE . $where,
            $params
        ) ?: [];

        $filteredTotal = (int)($summary['total'] ?? 0);
        $offset = ($page - 1) * $pageSize;
        $rows = $this->db->queryAll(
            'SELECT ' . implode(', ', self::COLUMNS) . '
             FROM ' . self::TABLE . $where . '
             ORDER BY fecha_activacion_s2 DESC, credito_id DESC
             LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params
        );

        $metadata = json_decode((string)($metadataRow['metadata_json'] ?? ''), true);
        if (!is_array($metadata)) {
            $metadata = [];
        }
        $metadata = $this->ensureFilterCatalogs($metadata, (string)($metadataRow['metadata_json'] ?? ''));
        $period = is_array($metadata['periodo'] ?? null) ? $metadata['periodo'] : [];
        $period['fecha_inicio'] = $filters['fecha_inicio'] ?? ($period['fecha_inicio'] ?? null);
        $period['fecha_fin'] = $filters['fecha_fin'] ?? ($period['fecha_fin'] ?? null);

        return [
            'ready' => true,
            'data' => [
                'periodo' => $period,
                'filas' => $rows,
                'resumen' => [
                    'total' => $filteredTotal,
                    'pendientes' => (int)($summary['pendientes'] ?? 0),
                    'entregados' => (int)($summary['entregados'] ?? 0),
                    'no_entregados' => (int)($summary['no_entregados'] ?? 0),
                    'incidencias' => (int)($summary['incidencias'] ?? 0),
                    'en_corporativo' => (int)($summary['en_corporativo'] ?? 0),
                ],
                'paginacion' => [
                    'pagina' => $page,
                    'tamano' => $pageSize,
                    'total_registros' => (int)($totalRow['total'] ?? 0),
                    'total_filtrados' => $filteredTotal,
                    'total_paginas' => max(1, (int)ceil($filteredTotal / $pageSize)),
                ],
                'catalogos' => is_array($metadata['catalogos'] ?? null) ? $metadata['catalogos'] : [],
                'cache' => [
                    'fuente' => 'sparta_mysql',
                    'actualizada_en' => $metadataRow['updated_at'] ?? null,
                    'fuente_actualizada_en' => $metadataRow['source_updated_at'] ?? null,
                    'filas_indexadas' => (int)($metadataRow['row_count'] ?? 0),
                ],
            ],
        ];
    }

    public function exportRows(array $filters, int $batchSize = 2000): \Generator
    {
        if ($this->metadata() === null) {
            throw new \RuntimeException('El indice historico de Expedientes aun no esta disponible.');
        }

        [$where, $params] = $this->buildWhere($filters, false);
        $batchSize = max(250, min(5000, $batchSize));
        $offset = 0;
        $ownsTransaction = !$this->db->inTransaction();
        $completed = false;
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            do {
                $rows = $this->db->queryAll(
                    'SELECT ' . implode(', ', self::COLUMNS) . '
                     FROM ' . self::TABLE . $where . '
                     ORDER BY fecha_activacion_s2 DESC, credito_id DESC
                     LIMIT ' . $batchSize . ' OFFSET ' . $offset,
                    $params
                );
                foreach ($rows as $row) {
                    yield $row;
                }
                $count = count($rows);
                $offset += $count;
            } while ($count === $batchSize);
            $completed = true;
        } finally {
            if ($ownsTransaction && $this->db->inTransaction()) {
                if ($completed) {
                    $this->db->commit();
                } else {
                    $this->db->rollback();
                }
            }
        }
    }

    public function updateMovements(array $movements, string $origin): void
    {
        if ($movements === [] || !$this->isReady()) {
            return;
        }

        $labels = [
            'pendiente' => 'Pendiente',
            'entregado' => 'Recolectado',
            'no_entregado' => 'No recolectado',
            'incidencia' => 'Incidencia',
            'en_corporativo' => 'Expediente en corporativo',
        ];
        $this->db->beginTransaction();
        try {
            foreach ($movements as $movement) {
                $creditId = (int)($movement['credito_id'] ?? 0);
                $status = trim((string)($movement['accion'] ?? ''));
                if ($creditId <= 0 || !isset($labels[$status])) {
                    continue;
                }
                $this->db->CRUD(
                    'UPDATE ' . self::TABLE . '
                     SET estatus = :estatus,
                         estatus_label = :estatus_label,
                         origen_cambio = :origen_cambio,
                         fecha_estado = NOW()
                     WHERE credito_id = :credito_id',
                    [
                        'estatus' => $status,
                        'estatus_label' => $labels[$status],
                        'origen_cambio' => $origin,
                        'credito_id' => $creditId,
                    ]
                );
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $e;
        }
    }

    public function syncStatuses(array $details): array
    {
        if ($details === [] || !$this->isReady()) {
            return [];
        }

        $labels = [
            'pendiente' => 'Pendiente',
            'entregado' => 'Recolectado',
            'no_entregado' => 'No recolectado',
            'incidencia' => 'Incidencia',
            'en_corporativo' => 'Expediente en corporativo',
        ];
        $updates = [];
        $this->db->beginTransaction();
        try {
            foreach ($details as $detail) {
                $expediente = is_array($detail['expediente'] ?? null) ? $detail['expediente'] : $detail;
                if (!is_array($expediente)) {
                    continue;
                }
                $creditId = (int)($expediente['credito_id'] ?? 0);
                $status = strtolower(trim((string)($expediente['estatus'] ?? '')));
                if ($creditId <= 0 || !isset($labels[$status])) {
                    continue;
                }

                $current = $this->db->queryOne(
                    'SELECT credito_id, estatus, estatus_label, origen_cambio, fecha_estado
                     FROM ' . self::TABLE . '
                     WHERE credito_id = :credito_id
                     LIMIT 1',
                    ['credito_id' => $creditId]
                );
                if (!is_array($current) || $this->shouldPreserveLocalMovement($expediente, $current)) {
                    continue;
                }

                $statusLabel = trim((string)($expediente['estatus_label'] ?? '')) ?: $labels[$status];
                $origin = strtolower(trim((string)($expediente['origen_cambio'] ?? '')));
                if ($origin === '') {
                    $origin = strtolower(trim((string)($current['origen_cambio'] ?? 'legacy'))) ?: 'legacy';
                }
                $changedAt = trim((string)($expediente['fecha_estado'] ?? ''));
                if ($changedAt === '') {
                    $changedAt = trim((string)($current['fecha_estado'] ?? ''));
                }

                $sameStatus = (string)($current['estatus'] ?? '') === $status
                    && (string)($current['estatus_label'] ?? '') === $statusLabel
                    && strtolower(trim((string)($current['origen_cambio'] ?? ''))) === $origin
                    && trim((string)($current['fecha_estado'] ?? '')) === $changedAt;
                if ($sameStatus) {
                    continue;
                }

                $affected = $this->db->CRUD(
                    'UPDATE ' . self::TABLE . '
                     SET estatus = :estatus,
                         estatus_label = :estatus_label,
                         origen_cambio = :origen_cambio,
                         fecha_estado = :fecha_estado
                     WHERE credito_id = :credito_id',
                    [
                        'estatus' => $status,
                        'estatus_label' => $statusLabel,
                        'origen_cambio' => $origin,
                        'fecha_estado' => $changedAt !== '' ? $changedAt : null,
                        'credito_id' => $creditId,
                    ]
                );
                if ($affected <= 0) {
                    continue;
                }
                $updates[] = [
                    'credito_id' => $creditId,
                    'estatus' => $status,
                    'estatus_label' => $statusLabel,
                    'origen_cambio' => $origin,
                    'fecha_estado' => $changedAt !== '' ? $changedAt : null,
                ];
            }
            if ($updates !== []) {
                $this->db->CRUD(
                    'UPDATE ' . self::META_TABLE . '
                     SET source_updated_at = NOW(), updated_at = NOW()
                     WHERE cache_key = :cache_key',
                    ['cache_key' => self::META_KEY]
                );
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $e;
        }

        return $updates;
    }

    private function metadata(): ?array
    {
        try {
            return $this->db->queryOne(
                'SELECT row_count, metadata_json, source_updated_at, updated_at
                 FROM ' . self::META_TABLE . '
                 WHERE cache_key = :cache_key
                 LIMIT 1',
                ['cache_key' => self::META_KEY]
            );
        } catch (\Throwable $e) {
            $this->ensureSchema();
            return null;
        }
    }

    private function ensureSchema(): void
    {
        if ($this->schemaReady) {
            return;
        }
        $this->db->CRUD(
            'CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' (
                credito_id BIGINT UNSIGNED NOT NULL,
                numero_credito VARCHAR(100) NULL,
                cliente_id VARCHAR(100) NULL,
                cliente_nombre VARCHAR(255) NULL,
                gestor_persona_id BIGINT NULL,
                gestor_nombre VARCHAR(255) NULL,
                fk_sucursal BIGINT NULL,
                sucursal VARCHAR(255) NULL,
                etapa_credito VARCHAR(80) NULL,
                oferta_estatus VARCHAR(100) NULL,
                fecha_activacion_s2 VARCHAR(40) NULL,
                monto_financiar DECIMAL(18,2) NOT NULL DEFAULT 0,
                estatus VARCHAR(30) NOT NULL DEFAULT \'pendiente\',
                estatus_label VARCHAR(80) NULL,
                origen_cambio VARCHAR(40) NULL,
                fecha_estado VARCHAR(40) NULL,
                search_text TEXT NOT NULL,
                PRIMARY KEY (credito_id),
                KEY idx_atlas_exp_fecha (fecha_activacion_s2, credito_id),
                KEY idx_atlas_exp_estatus_fecha (estatus, fecha_activacion_s2),
                KEY idx_atlas_exp_sucursal_fecha (fk_sucursal, fecha_activacion_s2),
                KEY idx_atlas_exp_gestor_fecha (gestor_persona_id, fecha_activacion_s2),
                KEY idx_atlas_exp_etapa_fecha (etapa_credito, fecha_activacion_s2)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->db->CRUD(
            'CREATE TABLE IF NOT EXISTS ' . self::META_TABLE . ' (
                cache_key VARCHAR(64) NOT NULL,
                row_count INT UNSIGNED NOT NULL DEFAULT 0,
                metadata_json LONGTEXT NOT NULL,
                source_updated_at VARCHAR(40) NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (cache_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->schemaReady = true;
    }

    private function insertBatch(
        array $batch,
        int $batchIndex,
        bool $columnar,
        array $columnIndexes,
        array $localOverrides = []
    ): void
    {
        $insertColumns = array_merge(self::COLUMNS, ['search_text']);
        $values = [];
        $placeholders = [];
        foreach ($batch as $rowIndex => $sourceRow) {
            if (!is_array($sourceRow)) {
                continue;
            }
            $row = [];
            foreach (self::COLUMNS as $column) {
                $row[$column] = $columnar
                    ? ($sourceRow[$columnIndexes[$column]] ?? null)
                    : ($sourceRow[$column] ?? null);
            }
            $row['credito_id'] = (int)($row['credito_id'] ?? 0);
            if ($row['credito_id'] <= 0) {
                continue;
            }
            $override = $localOverrides[$row['credito_id']] ?? null;
            if (is_array($override) && $this->shouldPreserveLocalMovement($row, $override)) {
                foreach (['estatus', 'estatus_label', 'origen_cambio', 'fecha_estado'] as $column) {
                    $row[$column] = $override[$column] ?? $row[$column];
                }
            }
            $row['monto_financiar'] = (float)($row['monto_financiar'] ?? 0);
            $row['search_text'] = $this->normalizeSearch(implode(' ', array_filter([
                $row['credito_id'],
                $row['numero_credito'],
                $row['cliente_id'],
                $row['cliente_nombre'],
                $row['gestor_persona_id'],
                $row['gestor_nombre'],
                $row['fk_sucursal'],
                $row['sucursal'],
                $row['etapa_credito'],
                $row['oferta_estatus'],
                $row['estatus_label'],
            ], static fn($value) => $value !== null && $value !== '')));

            $prefix = 'b' . $batchIndex . '_r' . $rowIndex . '_';
            $rowPlaceholders = [];
            foreach ($insertColumns as $column) {
                $key = $prefix . $column;
                $rowPlaceholders[] = ':' . $key;
                $values[$key] = $row[$column] ?? null;
            }
            $placeholders[] = '(' . implode(', ', $rowPlaceholders) . ')';
        }
        if ($placeholders === []) {
            return;
        }

        $this->db->CRUD(
            'INSERT INTO ' . self::TABLE . ' (' . implode(', ', $insertColumns) . ') VALUES '
            . implode(', ', $placeholders),
            $values
        );
    }

    private function localMovementOverrides(): array
    {
        $rows = $this->db->queryAll(
            'SELECT credito_id, estatus, estatus_label, origen_cambio, fecha_estado
             FROM ' . self::TABLE . '
             WHERE origen_cambio IN (:layout_origin, :manual_origin)
               AND fecha_estado IS NOT NULL',
            [
                'layout_origin' => self::LOCAL_CHANGE_ORIGINS[0],
                'manual_origin' => self::LOCAL_CHANGE_ORIGINS[1],
            ]
        );

        $overrides = [];
        foreach ($rows as $row) {
            $creditId = (int)($row['credito_id'] ?? 0);
            if ($creditId > 0) {
                $overrides[$creditId] = $row;
            }
        }
        return $overrides;
    }

    private function shouldPreserveLocalMovement(array $snapshotRow, array $localRow): bool
    {
        $origin = strtolower(trim((string)($localRow['origen_cambio'] ?? '')));
        if (!in_array($origin, self::LOCAL_CHANGE_ORIGINS, true)) {
            return false;
        }

        $localTimestamp = $this->movementTimestamp($localRow['fecha_estado'] ?? null);
        if ($localTimestamp === null) {
            return false;
        }
        $snapshotTimestamp = $this->movementTimestamp($snapshotRow['fecha_estado'] ?? null);
        return $snapshotTimestamp === null || $localTimestamp >= $snapshotTimestamp;
    }

    private function movementTimestamp($value): ?int
    {
        $text = trim((string)($value ?? ''));
        if ($text === '') {
            return null;
        }
        $timestamp = strtotime($text);
        return $timestamp === false ? null : $timestamp;
    }

    private function buildWhere(array $filters, bool $periodOnly): array
    {
        $where = [];
        $params = [];
        $start = trim((string)($filters['fecha_inicio'] ?? ''));
        $end = trim((string)($filters['fecha_fin'] ?? ''));
        if ($start !== '') {
            $where[] = 'fecha_activacion_s2 >= :fecha_inicio';
            $params['fecha_inicio'] = $start;
        }
        if ($end !== '') {
            $nextDay = date('Y-m-d', strtotime($end . ' +1 day'));
            $where[] = 'fecha_activacion_s2 < :fecha_fin_exclusiva';
            $params['fecha_fin_exclusiva'] = $nextDay;
        }
        if (!$periodOnly) {
            $status = trim((string)($filters['estatus'] ?? ''));
            if ($status !== '') {
                $where[] = 'estatus = :estatus';
                $params['estatus'] = $status;
            }
            $branchId = (int)($filters['fk_sucursal'] ?? 0);
            if ($branchId > 0) {
                $where[] = 'fk_sucursal = :fk_sucursal';
                $params['fk_sucursal'] = $branchId;
            }
            $managerId = (int)($filters['gestor_persona_id'] ?? 0);
            if ($managerId > 0) {
                $where[] = 'gestor_persona_id = :gestor_persona_id';
                $params['gestor_persona_id'] = $managerId;
            }
            $changeOrigin = strtolower(trim((string)($filters['origen_cambio'] ?? '')));
            if ($changeOrigin !== '') {
                $where[] = "LOWER(COALESCE(NULLIF(TRIM(origen_cambio), ''), 'legacy')) = :origen_cambio";
                $params['origen_cambio'] = $changeOrigin;
            }
            $search = $this->normalizeSearch((string)($filters['search'] ?? ''));
            if ($search !== '') {
                $where[] = 'search_text LIKE :search';
                $params['search'] = '%' . $search . '%';
            }
        }

        return [$where === [] ? '' : ' WHERE ' . implode(' AND ', $where), $params];
    }

    private function ensureFilterCatalogs(array $metadata, string $storedMetadataJson): array
    {
        $catalogs = is_array($metadata['catalogos'] ?? null) ? $metadata['catalogos'] : [];
        if (is_array($catalogs['gestores'] ?? null) && is_array($catalogs['origenes_cambio'] ?? null)) {
            return $metadata;
        }

        $metadata['catalogos'] = $this->buildFilterCatalogs($catalogs);
        $metadataJson = json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($metadataJson) || $storedMetadataJson === '') {
            return $metadata;
        }

        try {
            $this->db->CRUD(
                'UPDATE ' . self::META_TABLE . '
                 SET metadata_json = :metadata_json
                 WHERE cache_key = :cache_key
                   AND metadata_json = :stored_metadata_json',
                [
                    'metadata_json' => $metadataJson,
                    'cache_key' => self::META_KEY,
                    'stored_metadata_json' => $storedMetadataJson,
                ]
            );
        } catch (\Throwable $e) {
            error_log('[Atlas expedientes catalogos] ' . $e->getMessage());
        }

        return $metadata;
    }

    private function buildFilterCatalogs(array $catalogs): array
    {
        $catalogs['gestores'] = $this->db->queryAll(
            'SELECT
                gestor_persona_id,
                MAX(COALESCE(NULLIF(TRIM(gestor_nombre), \'\'), CONCAT(\'Gestor #\', gestor_persona_id))) AS nombre
             FROM ' . self::TABLE . '
             WHERE gestor_persona_id IS NOT NULL
               AND gestor_persona_id > 0
             GROUP BY gestor_persona_id
             ORDER BY nombre ASC, gestor_persona_id ASC'
        );
        $originRows = $this->db->queryAll(
            "SELECT DISTINCT LOWER(COALESCE(NULLIF(TRIM(origen_cambio), ''), 'legacy')) AS valor
             FROM " . self::TABLE . "
             ORDER BY valor ASC"
        );
        $catalogs['origenes_cambio'] = array_values(array_map(
            static fn(array $row): string => (string)($row['valor'] ?? ''),
            $originRows
        ));

        return $catalogs;
    }

    private function normalizeSearch(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        if (function_exists('iconv')) {
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if (is_string($ascii)) {
                $value = $ascii;
            }
        }
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '';
        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }
}
