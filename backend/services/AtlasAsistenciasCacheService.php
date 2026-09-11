<?php

namespace Services;

use Core\Database;

final class AtlasAsistenciasCacheService
{
    private const TABLE = 'atlas_asistencias_sparta_cache_dias';
    private const MAX_RANGE_DAYS = 366;

    private ?Database $db;
    private string $detailCacheDirectory;
    private bool $schemaReady = false;

    public function __construct(?Database $db = null, ?string $detailCacheDirectory = null)
    {
        $this->db = $db;
        $this->detailCacheDirectory = rtrim(
            $detailCacheDirectory ?? (__DIR__ . '/../storage/cache/atlas_asistencias_detalles'),
            '/\\'
        );
    }

    public function queryRange(string $start, string $end): array
    {
        $dates = $this->rangeDates($start, $end);
        $db = null;
        try {
            $db = $this->database();
            $records = $db->queryAll(
                'SELECT fecha, row_count, payload, payload_encoding, source_generated_at, updated_at
                 FROM ' . self::TABLE . '
                 WHERE fecha BETWEEN :fecha_inicio AND :fecha_fin
                 ORDER BY fecha ASC',
                ['fecha_inicio' => $start, 'fecha_fin' => $end]
            );
        } catch (\Throwable $e) {
            if ($db instanceof Database) {
                try {
                    $this->ensureSchema();
                } catch (\Throwable $schemaError) {
                    error_log('[Atlas asistencias cache esquema] ' . $schemaError->getMessage());
                }
            }
            return [
                'ready' => false,
                'missing_dates' => $dates,
            ];
        }

        $recordsByDate = [];
        foreach ($records as $record) {
            $date = trim((string)($record['fecha'] ?? ''));
            if ($date !== '') {
                $recordsByDate[$date] = $record;
            }
        }
        $missingDates = array_values(array_filter(
            $dates,
            static fn(string $date): bool => !isset($recordsByDate[$date])
        ));
        if ($missingDates !== []) {
            return [
                'ready' => false,
                'missing_dates' => $missingDates,
                'cached_days' => count($recordsByDate),
            ];
        }

        $rows = [];
        $metadata = [];
        $updatedAt = null;
        $sourceGeneratedAt = null;
        foreach ($dates as $date) {
            $record = $recordsByDate[$date];
            $decoded = $this->decodePayload(
                (string)($record['payload'] ?? ''),
                (string)($record['payload_encoding'] ?? '')
            );
            foreach (($decoded['filas'] ?? []) as $row) {
                if (is_array($row)) {
                    $rows[] = $row;
                }
            }
            if ($metadata === [] && is_array($decoded['metadata'] ?? null)) {
                $metadata = $decoded['metadata'];
            }
            $recordUpdatedAt = trim((string)($record['updated_at'] ?? ''));
            if ($recordUpdatedAt !== '' && ($updatedAt === null || $recordUpdatedAt < $updatedAt)) {
                $updatedAt = $recordUpdatedAt;
            }
            $recordSourceGeneratedAt = trim((string)($record['source_generated_at'] ?? ''));
            if (
                $recordSourceGeneratedAt !== ''
                && ($sourceGeneratedAt === null || $recordSourceGeneratedAt > $sourceGeneratedAt)
            ) {
                $sourceGeneratedAt = $recordSourceGeneratedAt;
            }
        }

        return [
            'ready' => true,
            'data' => array_merge($metadata, [
                'periodo' => ['fecha_inicio' => $start, 'fecha_fin' => $end],
                'filas' => $rows,
            ]),
            'cache' => [
                'fuente' => 'sparta_mysql',
                'dias_indexados' => count($dates),
                'filas_indexadas' => count($rows),
                'actualizada_en' => $updatedAt,
                'fuente_generada_en' => $sourceGeneratedAt,
            ],
        ];
    }

    public function replaceRange(string $start, string $end, array $data): array
    {
        $dates = $this->rangeDates($start, $end);
        $this->ensureSchema();
        $rowsByDate = array_fill_keys($dates, []);
        foreach (($data['filas'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $date = trim((string)($row['fecha'] ?? ''));
            if (isset($rowsByDate[$date])) {
                $rowsByDate[$date][] = $row;
            }
        }
        $metadata = $data;
        unset($metadata['filas'], $metadata['catalogos'], $metadata['resumen'], $metadata['cache']);
        $sourceGeneratedAt = trim((string)($data['generado_at'] ?? '')) ?: null;

        $db = $this->database();
        $db->beginTransaction();
        try {
            foreach ($dates as $date) {
                [$payload, $encoding] = $this->encodePayload([
                    'metadata' => $metadata,
                    'filas' => $rowsByDate[$date],
                ]);
                $db->CRUD(
                    'INSERT INTO ' . self::TABLE . ' (
                        fecha, row_count, payload, payload_encoding, source_generated_at, updated_at
                    ) VALUES (
                        :fecha, :row_count, :payload, :payload_encoding, :source_generated_at, NOW()
                    ) ON DUPLICATE KEY UPDATE
                        row_count = VALUES(row_count),
                        payload = VALUES(payload),
                        payload_encoding = VALUES(payload_encoding),
                        source_generated_at = VALUES(source_generated_at),
                        updated_at = VALUES(updated_at)',
                    [
                        'fecha' => $date,
                        'row_count' => count($rowsByDate[$date]),
                        'payload' => $payload,
                        'payload_encoding' => $encoding,
                        'source_generated_at' => $sourceGeneratedAt,
                    ]
                );
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            throw $e;
        }

        return [
            'dias_indexados' => count($dates),
            'filas_indexadas' => array_sum(array_map('count', $rowsByDate)),
            'fuente_generada_en' => $sourceGeneratedAt,
        ];
    }

    public function queryDetail(string $type, array $identity, int $freshSeconds): array
    {
        $cacheKey = $this->detailCacheKey($type, $identity);
        $path = $this->detailCachePath($cacheKey);
        if (!is_file($path)) {
            return [
                'ready' => false,
                'cache_key' => $cacheKey,
            ];
        }

        $raw = @file_get_contents($path);
        $record = is_string($raw) ? json_decode($raw, true) : null;
        $payload = is_array($record)
            ? base64_decode((string)($record['payload'] ?? ''), true)
            : false;
        if (!is_array($record) || !is_string($payload)) {
            return [
                'ready' => false,
                'cache_key' => $cacheKey,
            ];
        }

        $updatedAt = trim((string)($record['updated_at'] ?? ''));
        $updatedTimestamp = (int)($record['updated_timestamp'] ?? 0);
        if ($updatedTimestamp <= 0 && $updatedAt !== '') {
            $updatedTimestamp = (int)strtotime($updatedAt);
        }
        $ageSeconds = $updatedTimestamp > 0 ? max(0, time() - $updatedTimestamp) : null;

        try {
            $data = $this->decodePayload(
                $payload,
                (string)($record['payload_encoding'] ?? '')
            );
        } catch (\Throwable $e) {
            return [
                'ready' => false,
                'cache_key' => $cacheKey,
            ];
        }

        return [
            'ready' => true,
            'fresh' => $ageSeconds !== null && $ageSeconds <= max(1, $freshSeconds),
            'data' => $data,
            'cache_key' => $cacheKey,
            'cache' => [
                'fuente' => 'sparta_archivo',
                'actualizada_en' => $updatedAt !== '' ? $updatedAt : null,
                'edad_segundos' => $ageSeconds,
            ],
        ];
    }

    public function replaceDetail(string $type, array $identity, array $data): array
    {
        $cacheKey = $this->detailCacheKey($type, $identity);
        [$payload, $encoding] = $this->encodePayload($data);
        $updatedAt = date('Y-m-d H:i:s');
        $record = json_encode([
            'version' => 1,
            'cache_type' => trim($type),
            'identity' => $this->sortIdentity($identity),
            'payload' => base64_encode($payload),
            'payload_encoding' => $encoding,
            'updated_at' => $updatedAt,
            'updated_timestamp' => time(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($record)) {
            throw new \RuntimeException('No se pudo preparar el cache auxiliar de Asistencias.');
        }

        $this->ensureDetailCacheDirectory();
        if (@file_put_contents($this->detailCachePath($cacheKey), $record, LOCK_EX) === false) {
            throw new \RuntimeException('No se pudo guardar el cache auxiliar de Asistencias.');
        }

        return [
            'cache_key' => $cacheKey,
            'actualizada_en' => $updatedAt,
        ];
    }

    private function ensureSchema(): void
    {
        if ($this->schemaReady) {
            return;
        }
        $this->database()->CRUD(
            'CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' (
                fecha DATE NOT NULL,
                row_count INT UNSIGNED NOT NULL DEFAULT 0,
                payload LONGBLOB NOT NULL,
                payload_encoding VARCHAR(12) NOT NULL DEFAULT \'gzip\',
                source_generated_at VARCHAR(40) NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (fecha),
                KEY idx_atlas_asistencias_cache_updated (updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $this->schemaReady = true;
    }

    private function database(): Database
    {
        if (!$this->db instanceof Database) {
            $this->db = new Database();
        }
        return $this->db;
    }

    private function ensureDetailCacheDirectory(): void
    {
        if (is_dir($this->detailCacheDirectory)) {
            return;
        }
        if (!@mkdir($this->detailCacheDirectory, 0755, true) && !is_dir($this->detailCacheDirectory)) {
            throw new \RuntimeException('No se pudo crear el directorio de cache auxiliar de Asistencias.');
        }
    }

    private function detailCachePath(string $cacheKey): string
    {
        return $this->detailCacheDirectory . DIRECTORY_SEPARATOR . $cacheKey . '.json';
    }

    private function detailCacheKey(string $type, array $identity): string
    {
        $normalized = $this->sortIdentity($identity);
        $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            throw new \RuntimeException('No se pudo generar la llave del cache de Asistencias.');
        }
        return hash('sha256', trim($type) . '|' . $json);
    }

    private function sortIdentity(array $identity): array
    {
        ksort($identity);
        foreach ($identity as $key => $value) {
            if (is_array($value)) {
                $identity[$key] = $this->sortIdentity($value);
            }
        }
        return $identity;
    }

    private function rangeDates(string $start, string $end): array
    {
        $startDate = $this->strictDate($start);
        $endDate = $this->strictDate($end);
        if ($startDate === null || $endDate === null || $endDate < $startDate) {
            throw new \InvalidArgumentException('El rango de asistencias no es valido.');
        }
        $days = (int)$startDate->diff($endDate)->days + 1;
        if ($days > self::MAX_RANGE_DAYS) {
            throw new \InvalidArgumentException('El rango de asistencias excede 366 dias.');
        }

        $dates = [];
        for ($date = $startDate; $date <= $endDate; $date = $date->modify('+1 day')) {
            $dates[] = $date->format('Y-m-d');
        }
        return $dates;
    }

    private function strictDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }
        return $date->format('Y-m-d') === $value ? $date : null;
    }

    private function encodePayload(array $payload): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            throw new \RuntimeException('No se pudo preparar la instantanea de Asistencias.');
        }
        if (function_exists('gzencode')) {
            $gzip = gzencode($json, 6);
            if (is_string($gzip)) {
                return [$gzip, 'gzip'];
            }
        }
        return [$json, 'json'];
    }

    private function decodePayload(string $payload, string $encoding): array
    {
        if ($encoding === 'gzip') {
            $decoded = function_exists('gzdecode') ? gzdecode($payload) : false;
            if (!is_string($decoded)) {
                throw new \RuntimeException('La instantanea de Asistencias esta danada.');
            }
            $payload = $decoded;
        }
        $decoded = json_decode($payload, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('La instantanea de Asistencias no contiene JSON valido.');
        }
        return $decoded;
    }
}
