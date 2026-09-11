<?php

namespace Models;

use Core\Database;

final class FadRrhh
{
    public const ROL_COLABORADOR = 'COLABORADOR';
    public const ROL_LEGAL = 'LEGAL';

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_CREATING = 'CREATING';
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_SIGNED = 'SIGNED';
    public const STATUS_CANCELLED = 'CANCELLED';
    public const STATUS_EXPIRED = 'EXPIRED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_ERROR = 'ERROR';

    public const CYCLE_TYPE_UPDATE = 'UPDATE';
    public const CYCLE_TYPE_CORRECTION = 'CORRECTION';

    private static function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('America/Mexico_City')))
            ->format('Y-m-d H:i:s');
    }

    private static function ensureSchema(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }

        $db = new Database();
        $db->CRUD(
            "CREATE TABLE IF NOT EXISTS candidato_fad_rrhh_solicitud (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                id_candidato INT NOT NULL,
                referencia VARCHAR(120) NOT NULL,
                ciclo INT UNSIGNED NOT NULL DEFAULT 1,
                template_code VARCHAR(80) NULL,
                company_code VARCHAR(40) NULL,
                document_id VARCHAR(120) NULL,
                signer_id VARCHAR(120) NULL,
                worker_signer_id VARCHAR(120) NULL,
                legal_signer_id VARCHAR(120) NULL,
                requisition_id VARCHAR(120) NULL,
                signing_url VARCHAR(700) NULL,
                legal_signing_url VARCHAR(700) NULL,
                correo_firma_colaborador VARCHAR(254) NULL,
                correo_fad_relay VARCHAR(254) NULL,
                orden_firma VARCHAR(20) NULL,
                notificacion_firma_colaborador_en DATETIME NULL,
                notificacion_firma_colaborador_error VARCHAR(1000) NULL,
                notificacion_firma_legal_en DATETIME NULL,
                notificacion_firma_legal_error VARCHAR(1000) NULL,
                intento_creacion_id CHAR(64) NULL,
                creacion_iniciada_en DATETIME NULL,
                creacion_por INT NULL,
                creacion_ambigua TINYINT(1) NOT NULL DEFAULT 0,
                creacion_error VARCHAR(1000) NULL,
                estatus VARCHAR(30) NOT NULL DEFAULT 'DRAFT',
                pdf_firmado_ruta VARCHAR(700) NULL,
                pdf_firmado_sha256 CHAR(64) NULL,
                fad_archivo_ruta VARCHAR(700) NULL,
                ultimo_error VARCHAR(1000) NULL,
                intentos_sync INT UNSIGNED NOT NULL DEFAULT 0,
                creado_por INT NULL,
                actualizado_por INT NULL,
                enviado_en DATETIME NULL,
                firmado_en DATETIME NULL,
                ultima_sync_en DATETIME NULL,
                creado_en DATETIME NOT NULL,
                actualizado_en DATETIME NOT NULL,
                UNIQUE KEY uq_fad_rrhh_candidato (id_candidato),
                UNIQUE KEY uq_fad_rrhh_referencia (referencia),
                UNIQUE KEY uq_fad_rrhh_requisition (requisition_id),
                INDEX idx_fad_rrhh_estatus (estatus),
                INDEX idx_fad_rrhh_actualizado (actualizado_en)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        self::ensureColumns($db);
        $db->CRUD(
            "CREATE TABLE IF NOT EXISTS candidato_fad_rrhh_solicitud_historial (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                id_solicitud BIGINT UNSIGNED NOT NULL,
                id_candidato INT NOT NULL,
                ciclo INT UNSIGNED NOT NULL,
                referencia VARCHAR(120) NOT NULL,
                requisition_id VARCHAR(120) NULL,
                estatus VARCHAR(30) NOT NULL,
                tipo_nuevo_ciclo VARCHAR(20) NOT NULL DEFAULT 'CORRECTION',
                snapshot_json LONGTEXT NOT NULL,
                motivo VARCHAR(500) NOT NULL,
                archivado_por INT NULL,
                archivado_en DATETIME NOT NULL,
                UNIQUE KEY uq_candidato_fad_historial_ciclo (id_solicitud, ciclo),
                INDEX idx_candidato_fad_historial (id_candidato, ciclo),
                INDEX idx_candidato_fad_historial_requisition (requisition_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $db->CRUD(
            "CREATE TABLE IF NOT EXISTS candidato_fad_rrhh_captura_borrador (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                id_candidato INT NOT NULL,
                ciclo_base INT UNSIGNED NOT NULL DEFAULT 0,
                estatus_base VARCHAR(30) NOT NULL DEFAULT 'NOT_STARTED',
                template_code VARCHAR(80) NULL,
                orden_firma VARCHAR(20) NOT NULL DEFAULT 'WORKER_FIRST',
                verificar_ine TINYINT(1) NOT NULL DEFAULT 1,
                verificar_ine_legal TINYINT(1) NOT NULL DEFAULT 0,
                tipo_ciclo VARCHAR(20) NULL,
                motivo_correccion VARCHAR(500) NULL,
                datos_json LONGTEXT NOT NULL,
                guardado_por INT NULL,
                creado_en DATETIME NOT NULL,
                actualizado_en DATETIME NOT NULL,
                UNIQUE KEY uq_fad_rrhh_captura_candidato (id_candidato),
                INDEX idx_fad_rrhh_captura_actualizado (actualizado_en)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        self::ensureHistoryColumns($db);
        $ready = true;
    }

    public static function asegurarEsquema(): void
    {
        self::ensureSchema();
    }

    private static function ensureColumns(Database $db): void
    {
        $columns = [
            'ciclo' => 'INT UNSIGNED NOT NULL DEFAULT 1 AFTER referencia',
            'template_code' => 'VARCHAR(80) NULL AFTER referencia',
            'company_code' => 'VARCHAR(40) NULL AFTER template_code',
            'worker_signer_id' => 'VARCHAR(120) NULL AFTER signer_id',
            'legal_signer_id' => 'VARCHAR(120) NULL AFTER worker_signer_id',
            'legal_signing_url' => 'VARCHAR(700) NULL AFTER signing_url',
            'correo_firma_colaborador' => 'VARCHAR(254) NULL AFTER legal_signing_url',
            'correo_fad_relay' => 'VARCHAR(254) NULL AFTER correo_firma_colaborador',
            'orden_firma' => 'VARCHAR(20) NULL AFTER correo_fad_relay',
            'notificacion_firma_colaborador_en' => 'DATETIME NULL AFTER orden_firma',
            'notificacion_firma_colaborador_error' => 'VARCHAR(1000) NULL AFTER notificacion_firma_colaborador_en',
            'notificacion_firma_legal_en' => 'DATETIME NULL AFTER notificacion_firma_colaborador_error',
            'notificacion_firma_legal_error' => 'VARCHAR(1000) NULL AFTER notificacion_firma_legal_en',
            'intento_creacion_id' => 'CHAR(64) NULL AFTER notificacion_firma_legal_error',
            'creacion_iniciada_en' => 'DATETIME NULL AFTER intento_creacion_id',
            'creacion_por' => 'INT NULL AFTER creacion_iniciada_en',
            'creacion_ambigua' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER creacion_por',
            'creacion_error' => 'VARCHAR(1000) NULL AFTER creacion_ambigua',
            'notificacion_rrhh_en' => 'DATETIME NULL AFTER ultima_sync_en',
            'notificacion_rrhh_error' => 'VARCHAR(1000) NULL AFTER notificacion_rrhh_en',
        ];
        foreach ($columns as $name => $definition) {
            $exists = $db->queryOne(
                "SELECT COUNT(*) AS total
                 FROM information_schema.columns
                 WHERE table_schema = DATABASE()
                   AND table_name = 'candidato_fad_rrhh_solicitud'
                   AND column_name = :column_name",
                ['column_name' => $name]
            );
            if ((int) ($exists['total'] ?? 0) === 0) {
                $db->CRUD("ALTER TABLE candidato_fad_rrhh_solicitud ADD COLUMN {$name} {$definition}");
            }
        }
    }

    private static function ensureHistoryColumns(Database $db): void
    {
        $exists = $db->queryOne(
            "SELECT COUNT(*) AS total
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'candidato_fad_rrhh_solicitud_historial'
               AND column_name = 'tipo_nuevo_ciclo'"
        );
        if ((int) ($exists['total'] ?? 0) === 0) {
            $db->CRUD(
                "ALTER TABLE candidato_fad_rrhh_solicitud_historial
                 ADD COLUMN tipo_nuevo_ciclo VARCHAR(20) NOT NULL DEFAULT 'CORRECTION' AFTER estatus"
            );
        }
    }

    public static function preparar(int $idCandidato, ?int $idUsuario = null): array
    {
        if ($idCandidato <= 0) {
            throw new \InvalidArgumentException('ID de candidato inválido.');
        }

        self::ensureSchema();
        $db = new Database();
        $now = self::now();
        $reference = sprintf('SPARTA-RRHH-CAND-%d', $idCandidato);
        $db->CRUD(
            "INSERT INTO candidato_fad_rrhh_solicitud
                (id_candidato, referencia, estatus, creado_por, actualizado_por, creado_en, actualizado_en)
             VALUES
                (:id_candidato, :referencia, :estatus, :creado_por, :actualizado_por, :creado_en, :actualizado_en)
             ON DUPLICATE KEY UPDATE
                id = id",
            [
                'id_candidato' => $idCandidato,
                'referencia' => $reference,
                'estatus' => self::STATUS_DRAFT,
                'creado_por' => $idUsuario,
                'actualizado_por' => $idUsuario,
                'creado_en' => $now,
                'actualizado_en' => $now,
            ]
        );

        return self::obtenerPorCandidato($idCandidato) ?? [];
    }

    public static function obtenerPorCandidato(int $idCandidato): ?array
    {
        if ($idCandidato <= 0) {
            return null;
        }
        self::ensureSchema();
        $db = new Database();
        return $db->queryOne(
            'SELECT * FROM candidato_fad_rrhh_solicitud WHERE id_candidato = :id LIMIT 1',
            ['id' => $idCandidato]
        );
    }

    /** Guarda la captura humana sin crear ni modificar una solicitud remota en FAD. */
    public static function guardarCapturaBorrador(
        int $idCandidato,
        array $captura,
        ?int $idUsuario = null
    ): array {
        if ($idCandidato <= 0) {
            throw new \InvalidArgumentException('ID de candidato inválido.');
        }
        self::ensureSchema();
        $db = new Database();
        $contexto = self::contextoCapturaBorrador($db, $idCandidato);
        $datos = self::normalizarDatosCapturaBorrador(
            is_array($captura['datos'] ?? null) ? $captura['datos'] : []
        );
        if (!$datos) {
            throw new \InvalidArgumentException('No hay información contractual para guardar.');
        }
        $datosJson = json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
        if (strlen($datosJson) > 262144) {
            throw new \InvalidArgumentException('El avance del contrato supera el tamaño permitido.');
        }
        $templateCode = strtoupper(trim((string) ($captura['template_code'] ?? '')));
        if ($templateCode !== '' && !preg_match('/^[A-Z0-9_-]{2,80}$/', $templateCode)) {
            throw new \InvalidArgumentException('El tipo de contrato no es válido.');
        }
        $ordenFirma = self::validarOrdenFirma((string) ($captura['signing_order'] ?? 'WORKER_FIRST'));
        $tipoCiclo = strtoupper(trim((string) ($captura['cycle_intent'] ?? '')));
        if ($tipoCiclo !== '' && !in_array($tipoCiclo, [self::CYCLE_TYPE_UPDATE, self::CYCLE_TYPE_CORRECTION], true)) {
            throw new \InvalidArgumentException('El tipo de ciclo contractual no es válido.');
        }
        $motivo = trim((string) ($captura['correction_reason'] ?? ''));
        $motivo = preg_replace('/\s+/u', ' ', $motivo) ?? $motivo;
        if (mb_strlen($motivo, 'UTF-8') > 500) {
            throw new \InvalidArgumentException('El motivo de la corrección no puede superar 500 caracteres.');
        }
        $ahora = self::now();
        $db->CRUD(
            "INSERT INTO candidato_fad_rrhh_captura_borrador
                (id_candidato, ciclo_base, estatus_base, template_code, orden_firma,
                 verificar_ine, verificar_ine_legal, tipo_ciclo, motivo_correccion,
                 datos_json, guardado_por, creado_en, actualizado_en)
             VALUES
                (:id_candidato, :ciclo_base, :estatus_base, :template_code, :orden_firma,
                 :verificar_ine, :verificar_ine_legal, :tipo_ciclo, :motivo_correccion,
                 :datos_json, :guardado_por, :creado_en, :actualizado_en)
             ON DUPLICATE KEY UPDATE
                ciclo_base = VALUES(ciclo_base),
                estatus_base = VALUES(estatus_base),
                template_code = VALUES(template_code),
                orden_firma = VALUES(orden_firma),
                verificar_ine = VALUES(verificar_ine),
                verificar_ine_legal = VALUES(verificar_ine_legal),
                tipo_ciclo = VALUES(tipo_ciclo),
                motivo_correccion = VALUES(motivo_correccion),
                datos_json = VALUES(datos_json),
                guardado_por = VALUES(guardado_por),
                actualizado_en = VALUES(actualizado_en)",
            [
                'id_candidato' => $idCandidato,
                'ciclo_base' => $contexto['ciclo'],
                'estatus_base' => $contexto['estatus'],
                'template_code' => $templateCode !== '' ? $templateCode : null,
                'orden_firma' => $ordenFirma,
                'verificar_ine' => !empty($captura['verify_ine']) ? 1 : 0,
                'verificar_ine_legal' => !empty($captura['verify_ine_legal']) ? 1 : 0,
                'tipo_ciclo' => $tipoCiclo !== '' ? $tipoCiclo : null,
                'motivo_correccion' => $motivo !== '' ? $motivo : null,
                'datos_json' => $datosJson,
                'guardado_por' => $idUsuario,
                'creado_en' => $ahora,
                'actualizado_en' => $ahora,
            ]
        );
        return self::obtenerCapturaBorrador($idCandidato) ?? [];
    }

    /** Devuelve el borrador únicamente si todavía pertenece al mismo ciclo local. */
    public static function obtenerCapturaBorrador(int $idCandidato): ?array
    {
        if ($idCandidato <= 0) return null;
        self::ensureSchema();
        $db = new Database();
        $row = $db->queryOne(
            'SELECT * FROM candidato_fad_rrhh_captura_borrador WHERE id_candidato = :id LIMIT 1',
            ['id' => $idCandidato]
        );
        if (!$row) return null;
        $contexto = self::contextoCapturaBorrador($db, $idCandidato);
        if ((int) ($row['ciclo_base'] ?? -1) !== $contexto['ciclo']
            || strtoupper(trim((string) ($row['estatus_base'] ?? ''))) !== $contexto['estatus']
        ) {
            self::eliminarCapturaBorrador($idCandidato);
            return null;
        }
        $datos = json_decode((string) ($row['datos_json'] ?? ''), true);
        if (!is_array($datos)) {
            self::eliminarCapturaBorrador($idCandidato);
            return null;
        }
        return [
            'id_candidato' => $idCandidato,
            'ciclo_base' => $contexto['ciclo'],
            'estatus_base' => $contexto['estatus'],
            'template_code' => (string) ($row['template_code'] ?? ''),
            'signing_order' => (string) ($row['orden_firma'] ?? 'WORKER_FIRST'),
            'verify_ine' => !empty($row['verificar_ine']),
            'verify_ine_legal' => !empty($row['verificar_ine_legal']),
            'cycle_intent' => (string) ($row['tipo_ciclo'] ?? ''),
            'correction_reason' => (string) ($row['motivo_correccion'] ?? ''),
            'datos' => $datos,
            'guardado_en' => (string) ($row['actualizado_en'] ?? ''),
        ];
    }

    public static function eliminarCapturaBorrador(int $idCandidato): void
    {
        if ($idCandidato <= 0) return;
        self::ensureSchema();
        (new Database())->CRUD(
            'DELETE FROM candidato_fad_rrhh_captura_borrador WHERE id_candidato = :id',
            ['id' => $idCandidato]
        );
    }

    /** @return array{ciclo:int,estatus:string} */
    private static function contextoCapturaBorrador(Database $db, int $idCandidato): array
    {
        $actual = $db->queryOne(
            'SELECT ciclo, estatus FROM candidato_fad_rrhh_solicitud WHERE id_candidato = :id LIMIT 1',
            ['id' => $idCandidato]
        );
        return [
            'ciclo' => $actual ? max(1, (int) ($actual['ciclo'] ?? 1)) : 0,
            'estatus' => $actual ? strtoupper(trim((string) ($actual['estatus'] ?? self::STATUS_DRAFT))) : 'NOT_STARTED',
        ];
    }

    private static function normalizarDatosCapturaBorrador(array $datos): array
    {
        $camposTexto = [
            'full_name', 'nationality', 'birth_date', 'age', 'sex', 'marital_status',
            'curp', 'rfc', 'nss', 'address', 'phone', 'email', 'emergency_contacts',
            'bank', 'clabe', 'account_number', 'position', 'salary', 'start_date',
            'signature_date',
        ];
        $normalizados = [];
        foreach ($camposTexto as $campo) {
            if (!array_key_exists($campo, $datos)) continue;
            $normalizados[$campo] = self::normalizarTextoUtf8(
                $datos[$campo],
                $campo === 'address' ? 2000 : 500
            );
        }
        $normalizados['activities'] = array_slice(array_values(array_filter(array_map(
            static fn($item): string => self::normalizarTextoUtf8($item, 1000),
            is_array($datos['activities'] ?? null) ? $datos['activities'] : []
        ), static fn(string $item): bool => $item !== '')), 0, 50);
        $normalizados['emergency_contacts_rows'] = self::normalizarFilasCapturaBorrador(
            $datos['emergency_contacts_rows'] ?? [],
            ['name', 'phone'],
            20
        );
        $normalizados['beneficiaries'] = self::normalizarFilasCapturaBorrador(
            $datos['beneficiaries'] ?? [],
            ['name', 'relationship', 'percentage'],
            30
        );
        return $normalizados;
    }

    private static function normalizarFilasCapturaBorrador($filas, array $campos, int $limite): array
    {
        if (!is_array($filas)) return [];
        $resultado = [];
        foreach (array_slice($filas, 0, $limite) as $fila) {
            if (!is_array($fila)) continue;
            $item = [];
            foreach ($campos as $campo) {
                $item[$campo] = self::normalizarTextoUtf8($fila[$campo] ?? '', 500);
            }
            if (implode('', $item) !== '') $resultado[] = $item;
        }
        return $resultado;
    }

    /**
     * Conserva texto UTF-8 válido y corrige únicamente mojibake latin1 típico
     * (por ejemplo, "PeÃ±a" recibido desde un cliente/proxy antiguo).
     *
     * La reparación se hace antes de guardar el borrador FAD; así el mismo
     * contacto no vuelve a contaminar el contrato ni el alta a plantilla.
     */
    private static function normalizarTextoUtf8($valor, int $limite): string
    {
        $texto = trim((string) $valor);
        if ($texto === '') return '';

        if (function_exists('mb_convert_encoding')
            && function_exists('mb_check_encoding')
            && mb_check_encoding($texto, 'UTF-8')
            && preg_match_all('/(?:Ã[\x{0080}-\x{00BF}]|Â[\x{0080}-\x{00BF}]|â[\x{0080}-\x{00BF}]{1,2})/u', $texto, $antes) > 0
        ) {
            // Primero recupera los bytes latin1 originales y después los lee
            // como UTF-8; convertir directamente a UTF-8 los duplicaría.
            $bytesLatin1 = @mb_convert_encoding($texto, 'ISO-8859-1', 'UTF-8');
            $corregido = @mb_convert_encoding($bytesLatin1, 'UTF-8', 'UTF-8');
            if (is_string($corregido) && mb_check_encoding($corregido, 'UTF-8')
                && preg_match_all('/(?:Ã[\x{0080}-\x{00BF}]|Â[\x{0080}-\x{00BF}]|â[\x{0080}-\x{00BF}]{1,2})/u', $corregido, $despues) < count($antes[0])
            ) {
                $texto = $corregido;
            }
        }

        return mb_substr($texto, 0, $limite, 'UTF-8');
    }

    /**
     * Abre un nuevo ciclo contractual sin perder la solicitud anterior.
     *
     * La fila principal conserva su id para no romper referencias externas. El
     * ciclo terminado se archiva completo antes de limpiar el estado operativo.
     * Una repetición posterior encuentra DRAFT y se rechaza sin duplicar el
     * historial ni incrementar nuevamente el consecutivo.
     */
    public static function iniciarNuevoCiclo(
        int $idCandidato,
        ?int $idUsuario = null,
        ?string $motivo = null,
        string $tipoNuevoCiclo = self::CYCLE_TYPE_CORRECTION
    ): array {
        if ($idCandidato <= 0) {
            throw new \InvalidArgumentException('ID de candidato inválido.');
        }

        self::ensureSchema();
        $db = new Database();
        $db->beginTransaction();

        try {
            $actual = $db->queryOne(
                'SELECT * FROM candidato_fad_rrhh_solicitud WHERE id_candidato = :id LIMIT 1 FOR UPDATE',
                ['id' => $idCandidato]
            );
            if (!$actual) {
                throw new \DomainException('No existe una solicitud FAD previa para iniciar un nuevo ciclo.');
            }

            $estatus = strtoupper(trim((string) ($actual['estatus'] ?? '')));
            if ($estatus === self::STATUS_DRAFT) {
                throw new \DomainException(
                    'La solicitud FAD actual está en borrador; no existe un ciclo terminal que archivar.'
                );
            }
            if ($estatus === self::STATUS_PENDING) {
                throw new \DomainException(
                    'La solicitud FAD actual sigue pendiente de firma; no se puede abrir otro ciclo.'
                );
            }
            if (!in_array($estatus, self::terminalStatuses(), true)) {
                throw new \DomainException('El estado FAD actual no permite iniciar un nuevo ciclo.');
            }
            if ($estatus === self::STATUS_SIGNED
                && (trim((string) ($actual['pdf_firmado_ruta'] ?? '')) === ''
                    || !preg_match('/^[a-f0-9]{64}$/i', trim((string) ($actual['pdf_firmado_sha256'] ?? ''))))
            ) {
                throw new \DomainException(
                    'El contrato firmado aún no está resguardado. Sincroniza FAD antes de iniciar un nuevo ciclo contractual.'
                );
            }

            $cicloActual = max(1, (int) ($actual['ciclo'] ?? 1));
            $nuevoCiclo = $cicloActual + 1;
            $ahora = self::now();
            $motivoNormalizado = self::normalizarMotivoCiclo($motivo);
            $tipoNuevoCiclo = self::normalizarTipoNuevoCiclo($tipoNuevoCiclo);
            $snapshot = json_encode(
                $actual,
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                    | JSON_INVALID_UTF8_SUBSTITUTE
                    | JSON_THROW_ON_ERROR
            );

            $db->CRUD(
                "INSERT INTO candidato_fad_rrhh_solicitud_historial
                    (id_solicitud, id_candidato, ciclo, referencia, requisition_id, estatus,
                     tipo_nuevo_ciclo, snapshot_json, motivo, archivado_por, archivado_en)
                 VALUES
                    (:id_solicitud, :id_candidato, :ciclo, :referencia, :requisition_id, :estatus,
                     :tipo_nuevo_ciclo, :snapshot_json, :motivo, :archivado_por, :archivado_en)",
                [
                    'id_solicitud' => (int) $actual['id'],
                    'id_candidato' => $idCandidato,
                    'ciclo' => $cicloActual,
                    'referencia' => substr((string) $actual['referencia'], 0, 120),
                    'requisition_id' => self::nullable($actual['requisition_id'] ?? null, 120),
                    'estatus' => $estatus,
                    'tipo_nuevo_ciclo' => $tipoNuevoCiclo,
                    'snapshot_json' => $snapshot,
                    'motivo' => $motivoNormalizado,
                    'archivado_por' => $idUsuario,
                    'archivado_en' => $ahora,
                ]
            );

            $referencia = sprintf('SPARTA-RRHH-CAND-%d-C%d', $idCandidato, $nuevoCiclo);
            $actualizados = $db->CRUD(
                "UPDATE candidato_fad_rrhh_solicitud SET
                    ciclo = :nuevo_ciclo,
                    referencia = :referencia,
                    document_id = NULL,
                    signer_id = NULL,
                    worker_signer_id = NULL,
                    legal_signer_id = NULL,
                    requisition_id = NULL,
                    signing_url = NULL,
                    legal_signing_url = NULL,
                    correo_firma_colaborador = NULL,
                    correo_fad_relay = NULL,
                    orden_firma = NULL,
                    notificacion_firma_colaborador_en = NULL,
                    notificacion_firma_colaborador_error = NULL,
                    notificacion_firma_legal_en = NULL,
                    notificacion_firma_legal_error = NULL,
                    intento_creacion_id = NULL,
                    creacion_iniciada_en = NULL,
                    creacion_por = NULL,
                    creacion_ambigua = 0,
                    creacion_error = NULL,
                    estatus = :estatus,
                    pdf_firmado_ruta = NULL,
                    pdf_firmado_sha256 = NULL,
                    fad_archivo_ruta = NULL,
                    ultimo_error = NULL,
                    intentos_sync = 0,
                    enviado_en = NULL,
                    firmado_en = NULL,
                    ultima_sync_en = NULL,
                    notificacion_rrhh_en = NULL,
                    notificacion_rrhh_error = NULL,
                    actualizado_por = :actualizado_por,
                    actualizado_en = :actualizado_en
                 WHERE id = :id AND ciclo = :ciclo_actual AND estatus = :estatus_actual",
                [
                    'nuevo_ciclo' => $nuevoCiclo,
                    'referencia' => $referencia,
                    'estatus' => self::STATUS_DRAFT,
                    'actualizado_por' => $idUsuario,
                    'actualizado_en' => $ahora,
                    'id' => (int) $actual['id'],
                    'ciclo_actual' => $cicloActual,
                    'estatus_actual' => $estatus,
                ]
            );
            if ($actualizados !== 1) {
                throw new \RuntimeException('No se pudo abrir el nuevo ciclo contractual de forma segura.');
            }

            $nuevo = $db->queryOne(
                'SELECT * FROM candidato_fad_rrhh_solicitud WHERE id = :id LIMIT 1',
                ['id' => (int) $actual['id']]
            );
            $db->commit();
            return $nuevo ?? [];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            throw $e;
        }
    }

    public static function historial(int $idCandidato): array
    {
        if ($idCandidato <= 0) {
            return [];
        }
        self::ensureSchema();
        return (new Database())->queryAll(
            "SELECT * FROM candidato_fad_rrhh_solicitud_historial
             WHERE id_candidato = :id ORDER BY ciclo DESC, id DESC",
            ['id' => $idCandidato]
        ) ?: [];
    }

    /**
     * Reserva atomica del ciclo actual antes de cualquier llamada de escritura a FAD.
     * Solo una sesion puede cambiar DRAFT -> CREATING; las demas se detienen.
     */
    public static function reclamarCreacion(
        int $idCandidato,
        string $intentoId,
        ?int $idUsuario = null
    ): array {
        if ($idCandidato <= 0) {
            throw new \InvalidArgumentException('ID de candidato invalido.');
        }
        $intentoId = self::validarIntentoCreacion($intentoId);
        self::ensureSchema();
        $db = new Database();
        $db->beginTransaction();

        try {
            $actual = $db->queryOne(
                'SELECT * FROM candidato_fad_rrhh_solicitud WHERE id_candidato = :id LIMIT 1 FOR UPDATE',
                ['id' => $idCandidato]
            );
            if (!$actual) {
                throw new \DomainException('No existe el borrador FAD que se intenta enviar.');
            }
            $estatus = strtoupper(trim((string) ($actual['estatus'] ?? '')));
            if ($estatus === self::STATUS_CREATING) {
                if (!empty($actual['creacion_ambigua'])) {
                    throw new \DomainException(
                        'El intento anterior puede haber creado una solicitud en FAD. '
                        . 'No reintentes: sincroniza o reconcilia la referencia antes de continuar.'
                    );
                }
                throw new \DomainException('El envio a FAD ya esta en proceso en otra sesion.');
            }
            if ($estatus === self::STATUS_PENDING || trim((string) ($actual['requisition_id'] ?? '')) !== '') {
                throw new \DomainException('La solicitud FAD ya fue creada; sincronizala en lugar de volver a enviarla.');
            }
            if ($estatus !== self::STATUS_DRAFT) {
                throw new \DomainException('El ciclo contractual actual no esta disponible para envio.');
            }

            $ahora = self::now();
            $actualizados = $db->CRUD(
                "UPDATE candidato_fad_rrhh_solicitud SET
                    estatus = :estatus,
                    intento_creacion_id = :intento,
                    creacion_iniciada_en = :iniciada_en,
                    creacion_por = :usuario,
                    creacion_ambigua = 0,
                    creacion_error = NULL,
                    ultimo_error = NULL,
                    actualizado_por = :usuario,
                    actualizado_en = :actualizado_en
                 WHERE id = :id AND ciclo = :ciclo AND estatus = :borrador
                   AND (requisition_id IS NULL OR requisition_id = '')",
                [
                    'estatus' => self::STATUS_CREATING,
                    'intento' => $intentoId,
                    'iniciada_en' => $ahora,
                    'usuario' => $idUsuario,
                    'actualizado_en' => $ahora,
                    'id' => (int) $actual['id'],
                    'ciclo' => max(1, (int) ($actual['ciclo'] ?? 1)),
                    'borrador' => self::STATUS_DRAFT,
                ]
            );
            if ($actualizados !== 1) {
                throw new \RuntimeException('No fue posible reservar atomicamente el envio a FAD.');
            }
            $reservado = $db->queryOne(
                'SELECT * FROM candidato_fad_rrhh_solicitud WHERE id = :id LIMIT 1',
                ['id' => (int) $actual['id']]
            );
            $db->commit();
            return $reservado ?? [];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            throw $e;
        }
    }

    /** Libera una reserva solo cuando aun no se intento crear la solicitud remota. */
    public static function liberarCreacion(
        int $idCandidato,
        string $intentoId,
        ?string $error = null,
        ?int $idUsuario = null
    ): array {
        $intentoId = self::validarIntentoCreacion($intentoId);
        self::ensureSchema();
        $db = new Database();
        $actualizados = $db->CRUD(
            "UPDATE candidato_fad_rrhh_solicitud SET
                estatus = :borrador,
                intento_creacion_id = NULL,
                creacion_iniciada_en = NULL,
                creacion_por = NULL,
                creacion_ambigua = 0,
                creacion_error = :error,
                ultimo_error = :error,
                actualizado_por = :usuario,
                actualizado_en = :ahora
             WHERE id_candidato = :id AND estatus = :creando
               AND intento_creacion_id = :intento
               AND creacion_ambigua = 0
               AND (requisition_id IS NULL OR requisition_id = '')",
            [
                'borrador' => self::STATUS_DRAFT,
                'error' => self::nullable($error, 1000),
                'usuario' => $idUsuario,
                'ahora' => self::now(),
                'id' => $idCandidato,
                'creando' => self::STATUS_CREATING,
                'intento' => $intentoId,
            ]
        );
        if ($actualizados !== 1) {
            throw new \DomainException(
                'La reserva FAD ya no puede liberarse automaticamente; sincroniza el estado antes de reintentar.'
            );
        }
        return self::obtenerPorCandidato($idCandidato) ?? [];
    }

    /** Bloquea el ciclo cuando FAD pudo crear la solicitud pero no confirmo un folio. */
    public static function marcarCreacionAmbigua(
        int $idCandidato,
        string $intentoId,
        string $error,
        ?int $idUsuario = null
    ): array {
        $intentoId = self::validarIntentoCreacion($intentoId);
        $error = self::nullable($error, 1000) ?? 'Respuesta ambigua de FAD al crear la solicitud.';
        self::ensureSchema();
        $actualizados = (new Database())->CRUD(
            "UPDATE candidato_fad_rrhh_solicitud SET
                creacion_ambigua = 1,
                creacion_error = :error,
                ultimo_error = :error,
                actualizado_por = :usuario,
                actualizado_en = :ahora
             WHERE id_candidato = :id AND estatus = :creando
               AND intento_creacion_id = :intento
               AND (requisition_id IS NULL OR requisition_id = '')",
            [
                'error' => $error,
                'usuario' => $idUsuario,
                'ahora' => self::now(),
                'id' => $idCandidato,
                'creando' => self::STATUS_CREATING,
                'intento' => $intentoId,
            ]
        );
        if ($actualizados !== 1) {
            throw new \DomainException('No fue posible inmovilizar el intento ambiguo de FAD.');
        }
        return self::obtenerPorCandidato($idCandidato) ?? [];
    }

    /**
     * Confirma de inmediato el requisition_id. Debe ejecutarse antes de resolver
     * ligas para que un fallo posterior nunca provoque otra solicitud pagada.
     */
    public static function confirmarCreacion(
        int $idCandidato,
        string $intentoId,
        string $requisitionId,
        ?string $documentId,
        ?string $signerId,
        ?int $idUsuario = null
    ): array {
        $intentoId = self::validarIntentoCreacion($intentoId);
        $requisitionId = trim($requisitionId);
        if ($idCandidato <= 0 || $requisitionId === '') {
            throw new \InvalidArgumentException('Candidato y requisition_id son obligatorios.');
        }
        self::ensureSchema();
        $db = new Database();
        $db->beginTransaction();
        try {
            $actual = $db->queryOne(
                'SELECT * FROM candidato_fad_rrhh_solicitud WHERE id_candidato = :id LIMIT 1 FOR UPDATE',
                ['id' => $idCandidato]
            );
            if (!$actual) {
                throw new \DomainException('No existe el intento FAD que se quiere confirmar.');
            }
            if (strtoupper((string) ($actual['estatus'] ?? '')) === self::STATUS_PENDING
                && trim((string) ($actual['requisition_id'] ?? '')) === $requisitionId
                && hash_equals((string) ($actual['intento_creacion_id'] ?? ''), $intentoId)) {
                $db->commit();
                return $actual;
            }
            if (strtoupper((string) ($actual['estatus'] ?? '')) !== self::STATUS_CREATING
                || !hash_equals((string) ($actual['intento_creacion_id'] ?? ''), $intentoId)) {
                throw new \DomainException('El intento FAD ya no pertenece al ciclo reservado.');
            }
            $ahora = self::now();
            $actualizados = $db->CRUD(
                "UPDATE candidato_fad_rrhh_solicitud SET
                    requisition_id = :requisition_id,
                    document_id = COALESCE(:document_id, document_id),
                    signer_id = COALESCE(:signer_id, signer_id),
                    worker_signer_id = COALESCE(:signer_id, worker_signer_id),
                    signing_url = NULL,
                    legal_signing_url = NULL,
                    estatus = :pendiente,
                    creacion_ambigua = 0,
                    creacion_error = NULL,
                    ultimo_error = NULL,
                    enviado_en = COALESCE(enviado_en, :ahora),
                    actualizado_por = :usuario,
                    actualizado_en = :ahora
                 WHERE id = :id AND estatus = :creando AND intento_creacion_id = :intento",
                [
                    'requisition_id' => substr($requisitionId, 0, 120),
                    'document_id' => self::nullable($documentId, 120),
                    'signer_id' => self::nullable($signerId, 120),
                    'pendiente' => self::STATUS_PENDING,
                    'ahora' => $ahora,
                    'usuario' => $idUsuario,
                    'id' => (int) $actual['id'],
                    'creando' => self::STATUS_CREATING,
                    'intento' => $intentoId,
                ]
            );
            if ($actualizados !== 1) {
                throw new \RuntimeException('No se pudo resguardar el folio FAD de forma atomica.');
            }
            $confirmado = $db->queryOne(
                'SELECT * FROM candidato_fad_rrhh_solicitud WHERE id = :id LIMIT 1',
                ['id' => (int) $actual['id']]
            );
            $db->commit();
            return $confirmado ?? [];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            throw $e;
        }
    }

    public static function pendientesSincronizacion(int $limite = 100): array
    {
        self::ensureSchema();
        $limite = max(1, min(500, $limite));
        return (new Database())->queryAll(
            "SELECT * FROM candidato_fad_rrhh_solicitud
             WHERE requisition_id IS NOT NULL AND requisition_id <> ''
               AND (estatus = 'PENDING' OR (estatus = 'SIGNED' AND (
                    pdf_firmado_sha256 IS NULL OR pdf_firmado_sha256 = '' OR notificacion_rrhh_en IS NULL
               )))
             ORDER BY COALESCE(ultima_sync_en, enviado_en, creado_en) ASC
             LIMIT {$limite}"
        ) ?: [];
    }

    public static function vincularSolicitud(
        int $idCandidato,
        string $requisitionId,
        ?string $documentId,
        ?string $signerId,
        ?string $signingUrl,
        ?int $idUsuario = null,
        ?int $expectedCycle = null
    ): array {
        $requisitionId = trim($requisitionId);
        if ($idCandidato <= 0 || $requisitionId === '') {
            throw new \InvalidArgumentException('Candidato y requisition_id son obligatorios.');
        }

        self::ensureSchema();
        $db = new Database();
        $db->beginTransaction();
        try {
            $actual = $db->queryOne(
                'SELECT * FROM candidato_fad_rrhh_solicitud WHERE id_candidato = :id LIMIT 1 FOR UPDATE',
                ['id' => $idCandidato]
            );
            if (!$actual) throw new \DomainException('No existe un borrador FAD para vincular.');
            $cycle = max(1, (int) ($actual['ciclo'] ?? 1));
            if ($expectedCycle !== null && $expectedCycle !== $cycle) {
                throw new \DomainException('La pantalla pertenece a un ciclo FAD anterior; recarga antes de vincular.');
            }
            if (strtoupper(trim((string) ($actual['estatus'] ?? ''))) !== self::STATUS_DRAFT
                || trim((string) ($actual['requisition_id'] ?? '')) !== '') {
                throw new \DomainException(
                    'Solo puede vincularse una solicitud manual sobre un borrador sin folio FAD.'
                );
            }
            $now = self::now();
            $updated = $db->CRUD(
                "UPDATE candidato_fad_rrhh_solicitud SET
                    requisition_id = :requisition_id,
                    document_id = :document_id,
                    signer_id = :signer_id,
                    worker_signer_id = COALESCE(:signer_id, worker_signer_id),
                    signing_url = :signing_url,
                    estatus = :estatus,
                    enviado_en = COALESCE(enviado_en, :enviado_en),
                    actualizado_por = :actualizado_por,
                    actualizado_en = :actualizado_en,
                    ultimo_error = NULL
                 WHERE id = :id AND ciclo = :ciclo AND estatus = :borrador
                   AND (requisition_id IS NULL OR requisition_id = '')",
                [
                    'requisition_id' => substr($requisitionId, 0, 120),
                    'document_id' => self::nullable($documentId, 120),
                    'signer_id' => self::nullable($signerId, 120),
                    'signing_url' => self::nullable($signingUrl, 700),
                    'estatus' => self::STATUS_PENDING,
                    'enviado_en' => $now,
                    'actualizado_por' => $idUsuario,
                    'actualizado_en' => $now,
                    'id' => (int) $actual['id'],
                    'ciclo' => $cycle,
                    'borrador' => self::STATUS_DRAFT,
                ]
            );
            if ($updated !== 1) throw new \RuntimeException('La vinculacion manual perdio la reserva del ciclo.');
            $linked = $db->queryOne(
                'SELECT * FROM candidato_fad_rrhh_solicitud WHERE id = :id LIMIT 1',
                ['id' => (int) $actual['id']]
            );
            $db->commit();
            return $linked ?? [];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollback();
            throw $e;
        }
    }

    public static function guardarProgreso(
        int $idCandidato,
        ?string $documentId,
        ?string $signerId,
        ?int $idUsuario = null
    ): array {
        self::preparar($idCandidato, $idUsuario);
        $db = new Database();
        $db->CRUD(
            "UPDATE candidato_fad_rrhh_solicitud
             SET document_id = COALESCE(:document_id, document_id),
                 signer_id = COALESCE(:signer_id, signer_id),
                 actualizado_por = :actualizado_por,
                 actualizado_en = :actualizado_en,
                 ultimo_error = NULL
             WHERE id_candidato = :id_candidato",
            [
                'document_id' => self::nullable($documentId, 120),
                'signer_id' => self::nullable($signerId, 120),
                'actualizado_por' => $idUsuario,
                'actualizado_en' => self::now(),
                'id_candidato' => $idCandidato,
            ]
        );
        return self::obtenerPorCandidato($idCandidato) ?? [];
    }

    public static function guardarContextoFirma(
        int $idCandidato,
        string $templateCode,
        string $companyCode,
        ?string $workerSignerId,
        ?string $legalSignerId,
        ?string $workerSigningUrl = null,
        ?string $legalSigningUrl = null,
        ?int $idUsuario = null,
        ?int $expectedCycle = null,
        ?string $expectedRequisitionId = null
    ): array {
        if ($expectedCycle === null && $expectedRequisitionId === null) {
            self::preparar($idCandidato, $idUsuario);
        } else {
            self::ensureSchema();
        }
        $db = new Database();
        $cas = self::casSincronizacion($expectedCycle, $expectedRequisitionId);
        $db->CRUD(
            "UPDATE candidato_fad_rrhh_solicitud
             SET template_code = :template_code,
                 company_code = :company_code,
                 signer_id = COALESCE(:worker_signer_id, signer_id),
                 worker_signer_id = COALESCE(:worker_signer_id, worker_signer_id),
                 legal_signer_id = COALESCE(:legal_signer_id, legal_signer_id),
                 signing_url = COALESCE(:worker_signing_url, signing_url),
                 legal_signing_url = COALESCE(:legal_signing_url, legal_signing_url),
                 actualizado_por = :actualizado_por,
                 actualizado_en = :actualizado_en,
                  ultimo_error = NULL
              WHERE id_candidato = :id_candidato{$cas['sql']}",
            array_merge([
                'template_code' => substr(strtoupper(trim($templateCode)), 0, 80),
                'company_code' => substr(strtoupper(trim($companyCode)), 0, 40),
                'worker_signer_id' => self::nullable($workerSignerId, 120),
                'legal_signer_id' => self::nullable($legalSignerId, 120),
                'worker_signing_url' => self::nullable($workerSigningUrl, 700),
                'legal_signing_url' => self::nullable($legalSigningUrl, 700),
                'actualizado_por' => $idUsuario,
                'actualizado_en' => self::now(),
                'id_candidato' => $idCandidato,
            ], $cas['params'])
        );
        $actual = self::obtenerPorCandidato($idCandidato) ?? [];
        self::asegurarCasActual($actual, $expectedCycle, $expectedRequisitionId);
        return $actual;
    }

    public static function actualizarEstado(
        int $idCandidato,
        string $status,
        ?string $signedPdfPath = null,
        ?string $signedPdfSha256 = null,
        ?string $fadPath = null,
        ?string $error = null,
        ?int $idUsuario = null,
        ?int $expectedCycle = null,
        ?string $expectedRequisitionId = null
    ): array {
        $allowed = [
            self::STATUS_DRAFT,
            self::STATUS_PENDING,
            self::STATUS_SIGNED,
            self::STATUS_CANCELLED,
            self::STATUS_EXPIRED,
            self::STATUS_REJECTED,
            self::STATUS_ERROR,
        ];
        $status = strtoupper(trim($status));
        if (!in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('Estado FAD no reconocido.');
        }

        if ($expectedCycle === null && $expectedRequisitionId === null) {
            self::preparar($idCandidato, $idUsuario);
        } else {
            self::ensureSchema();
        }
        $db = new Database();
        $now = self::now();
        $cas = self::casSincronizacion($expectedCycle, $expectedRequisitionId);
        $db->CRUD(
            "UPDATE candidato_fad_rrhh_solicitud
             SET estatus = :estatus,
                 pdf_firmado_ruta = COALESCE(:pdf_ruta, pdf_firmado_ruta),
                 pdf_firmado_sha256 = COALESCE(:pdf_hash, pdf_firmado_sha256),
                 fad_archivo_ruta = COALESCE(:fad_ruta, fad_archivo_ruta),
                 ultimo_error = :ultimo_error,
                 intentos_sync = intentos_sync + 1,
                 ultima_sync_en = :ultima_sync_en,
                 firmado_en = CASE WHEN :estatus_firmado = 'SIGNED' THEN COALESCE(firmado_en, :firmado_en) ELSE firmado_en END,
                 actualizado_por = :actualizado_por,
                  actualizado_en = :actualizado_en
              WHERE id_candidato = :id_candidato{$cas['sql']}",
            array_merge([
                'estatus' => $status,
                'pdf_ruta' => self::nullable($signedPdfPath, 700),
                'pdf_hash' => self::validHash($signedPdfSha256),
                'fad_ruta' => self::nullable($fadPath, 700),
                'ultimo_error' => self::nullable($error, 1000),
                'ultima_sync_en' => $now,
                'estatus_firmado' => $status,
                'firmado_en' => $now,
                'actualizado_por' => $idUsuario,
                'actualizado_en' => $now,
                'id_candidato' => $idCandidato,
            ], $cas['params'])
        );
        $actual = self::obtenerPorCandidato($idCandidato) ?? [];
        self::asegurarCasActual($actual, $expectedCycle, $expectedRequisitionId);
        return $actual;
    }

    public static function registrarNotificacionRrhh(
        int $idCandidato,
        bool $enviada,
        ?string $error = null,
        ?int $expectedCycle = null,
        ?string $expectedRequisitionId = null
    ): bool {
        self::ensureSchema();
        $cas = self::casSincronizacion($expectedCycle, $expectedRequisitionId);
        (new Database())->CRUD(
            "UPDATE candidato_fad_rrhh_solicitud SET
                notificacion_rrhh_en = CASE WHEN :enviada = 1 THEN COALESCE(notificacion_rrhh_en, :ahora) ELSE notificacion_rrhh_en END,
                notificacion_rrhh_error = :error,
                 actualizado_en = :ahora
              WHERE id_candidato = :id{$cas['sql']}",
            array_merge([
                'enviada' => $enviada ? 1 : 0,
                'ahora' => self::now(),
                'error' => $enviada ? null : self::nullable($error, 1000),
                'id' => $idCandidato,
            ], $cas['params'])
        );
        return self::coincideCicloActual($idCandidato, $expectedCycle, $expectedRequisitionId);
    }

    public static function coincideCicloActual(
        int $idCandidato,
        ?int $expectedCycle,
        ?string $expectedRequisitionId
    ): bool {
        if ($expectedCycle === null && $expectedRequisitionId === null) {
            return self::obtenerPorCandidato($idCandidato) !== null;
        }
        $actual = self::obtenerPorCandidato($idCandidato);
        return self::registroCoincideCas($actual, $expectedCycle, $expectedRequisitionId);
    }

    /**
     * Registra de forma idempotente el resultado del correo inicial de firma.
     * Un envío exitoso conserva para siempre su primera fecha y prevalece sobre
     * cualquier error reportado posteriormente por un reintento concurrente.
     */
    public static function registrarNotificacionFirmaInicial(
        int $idCandidato,
        string $rol,
        bool $enviada,
        ?string $error = null,
        ?int $expectedCycle = null,
        ?string $expectedRequisitionId = null
    ): bool {
        if ($idCandidato <= 0) {
            throw new \InvalidArgumentException('ID de candidato inválido.');
        }

        [$campoFecha, $campoError] = self::camposNotificacionFirma($rol);
        self::ensureSchema();
        $ahora = self::now();
        $cas = self::casSincronizacion($expectedCycle, $expectedRequisitionId);
        (new Database())->CRUD(
            "UPDATE candidato_fad_rrhh_solicitud SET
                {$campoFecha} = CASE
                    WHEN :enviada = 1 THEN COALESCE({$campoFecha}, :ahora)
                    ELSE {$campoFecha}
                END,
                {$campoError} = CASE
                    WHEN :enviada = 1 THEN NULL
                    WHEN {$campoFecha} IS NULL THEN :error
                    ELSE NULL
                END,
                actualizado_en = :ahora
             WHERE id_candidato = :id{$cas['sql']}",
            array_merge([
                'enviada' => $enviada ? 1 : 0,
                'ahora' => $ahora,
                'error' => $enviada ? null : self::nullable($error, 1000),
                'id' => $idCandidato,
            ], $cas['params'])
        );
        return self::coincideCicloActual($idCandidato, $expectedCycle, $expectedRequisitionId);
    }

    /**
     * Conserva por separado el correo real (solo para Sparta) y el alias que se
     * entrega a FAD. Si cambia el alias de un borrador sin folio, invalida el
     * signer_id historico para impedir reutilizar un firmante con correo real.
     */
    public static function registrarContextoInvitacion(
        int $idCandidato,
        string $correoColaborador,
        string $ordenFirma,
        ?int $idUsuario = null,
        ?string $correoFadRelay = null
    ): array {
        if ($idCandidato <= 0) {
            throw new \InvalidArgumentException('ID de candidato inválido.');
        }
        $correoColaborador = self::validarCorreoFirma($correoColaborador);
        $ordenFirma = self::validarOrdenFirma($ordenFirma);
        $correoFadRelay = $correoFadRelay === null
            ? null
            : self::validarCorreoFirma($correoFadRelay);

        self::preparar($idCandidato, $idUsuario);
        $relaySql = $correoFadRelay === null
            ? ''
            : ",\n                signer_id = CASE\n                    WHEN estatus = 'DRAFT' AND COALESCE(requisition_id, '') = ''\n                     AND LOWER(COALESCE(correo_fad_relay, '')) <> LOWER(:correo_fad_relay)\n                    THEN NULL ELSE signer_id END,\n                worker_signer_id = CASE\n                    WHEN estatus = 'DRAFT' AND COALESCE(requisition_id, '') = ''\n                     AND LOWER(COALESCE(correo_fad_relay, '')) <> LOWER(:correo_fad_relay)\n                    THEN NULL ELSE worker_signer_id END,\n                correo_fad_relay = :correo_fad_relay";
        $params = [
            'correo' => $correoColaborador,
            'orden' => $ordenFirma,
            'usuario' => $idUsuario,
            'ahora' => self::now(),
            'id' => $idCandidato,
        ];
        if ($correoFadRelay !== null) {
            $params['correo_fad_relay'] = $correoFadRelay;
        }
        (new Database())->CRUD(
            "UPDATE candidato_fad_rrhh_solicitud SET
                correo_firma_colaborador = :correo,
                orden_firma = :orden{$relaySql},
                actualizado_por = :usuario,
                actualizado_en = :ahora
             WHERE id_candidato = :id",
            $params
        );

        return self::obtenerPorCandidato($idCandidato) ?? [];
    }

    private static function camposNotificacionFirma(string $rol): array
    {
        $rol = strtoupper(trim($rol));
        if (in_array($rol, [self::ROL_COLABORADOR, 'CANDIDATO', 'WORKER'], true)) {
            return ['notificacion_firma_colaborador_en', 'notificacion_firma_colaborador_error'];
        }
        if (in_array($rol, [self::ROL_LEGAL, 'JURIDICO', 'JURÍDICO', 'RESPONSABLE_LEGAL'], true)) {
            return ['notificacion_firma_legal_en', 'notificacion_firma_legal_error'];
        }

        throw new \InvalidArgumentException('Rol de firmante FAD no reconocido.');
    }

    private static function validarCorreoFirma(string $correo): string
    {
        $correo = trim($correo);
        if (strlen($correo) > 254 || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Correo de firma del colaborador inválido.');
        }
        return $correo;
    }

    private static function validarOrdenFirma(string $orden): string
    {
        $orden = strtoupper(trim($orden));
        if (!in_array($orden, ['WORKER_FIRST', 'LEGAL_FIRST'], true)) {
            throw new \InvalidArgumentException('Orden de firma FAD no reconocido.');
        }
        return $orden;
    }

    private static function terminalStatuses(): array
    {
        return [
            self::STATUS_SIGNED,
            self::STATUS_CANCELLED,
            self::STATUS_EXPIRED,
            self::STATUS_REJECTED,
            self::STATUS_ERROR,
        ];
    }

    private static function normalizarMotivoCiclo(?string $motivo): string
    {
        $motivo = trim((string) $motivo);
        $motivo = preg_replace('/\s+/u', ' ', $motivo) ?? $motivo;
        $longitud = function_exists('mb_strlen') ? mb_strlen($motivo, 'UTF-8') : strlen($motivo);
        if ($longitud < 10 || $longitud > 500) {
            throw new \InvalidArgumentException('El motivo del nuevo ciclo es obligatorio y debe tener entre 10 y 500 caracteres.');
        }
        return $motivo;
    }

    private static function normalizarTipoNuevoCiclo(string $tipo): string
    {
        $tipo = strtoupper(trim($tipo));
        if (!in_array($tipo, [self::CYCLE_TYPE_UPDATE, self::CYCLE_TYPE_CORRECTION], true)) {
            throw new \InvalidArgumentException(
                'El tipo de nuevo ciclo contractual debe ser UPDATE o CORRECTION.'
            );
        }
        return $tipo;
    }

    private static function validarIntentoCreacion(string $intentoId): string
    {
        $intentoId = strtolower(trim($intentoId));
        if (!preg_match('/^[a-f0-9]{64}$/', $intentoId)) {
            throw new \InvalidArgumentException('Identificador de intento FAD invalido.');
        }
        return $intentoId;
    }

    /** @return array{sql:string,params:array<string,mixed>} */
    private static function casSincronizacion(?int $expectedCycle, ?string $expectedRequisitionId): array
    {
        if ($expectedCycle === null && $expectedRequisitionId === null) {
            return ['sql' => '', 'params' => []];
        }
        $expectedRequisitionId = trim((string) $expectedRequisitionId);
        if (($expectedCycle ?? 0) <= 0 || $expectedRequisitionId === '') {
            throw new \InvalidArgumentException('El CAS de sincronizacion requiere ciclo y requisition_id.');
        }
        return [
            'sql' => ' AND ciclo = :expected_cycle AND requisition_id = :expected_requisition_id',
            'params' => [
                'expected_cycle' => $expectedCycle,
                'expected_requisition_id' => substr($expectedRequisitionId, 0, 120),
            ],
        ];
    }

    private static function asegurarCasActual(
        array $actual,
        ?int $expectedCycle,
        ?string $expectedRequisitionId
    ): void {
        if ($expectedCycle === null && $expectedRequisitionId === null) return;
        if (!self::registroCoincideCas($actual, $expectedCycle, $expectedRequisitionId)) {
            throw new \RuntimeException(
                'La respuesta de sincronizacion pertenece a un ciclo FAD anterior y fue descartada.',
                40901
            );
        }
    }

    private static function registroCoincideCas(
        ?array $actual,
        ?int $expectedCycle,
        ?string $expectedRequisitionId
    ): bool {
        if (!$actual) return false;
        if ($expectedCycle === null && $expectedRequisitionId === null) return true;
        return (int) ($actual['ciclo'] ?? 0) === (int) $expectedCycle
            && hash_equals(
                trim((string) $expectedRequisitionId),
                trim((string) ($actual['requisition_id'] ?? ''))
            );
    }

    private static function nullable(?string $value, int $max): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : substr($value, 0, $max);
    }

    private static function validHash(?string $hash): ?string
    {
        $hash = strtolower(trim((string) $hash));
        return preg_match('/^[a-f0-9]{64}$/', $hash) ? $hash : null;
    }
}
