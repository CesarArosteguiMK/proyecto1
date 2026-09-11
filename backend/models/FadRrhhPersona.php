<?php

namespace Models;

use Core\Database;

/** Seguimiento FAD para contratos de colaboradores ya incorporados. */
final class FadRrhhPersona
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
        return (new \DateTimeImmutable('now', new \DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');
    }

    private static function ensureSchema(): void
    {
        static $ready = false;
        if ($ready) return;
        (new Database())->CRUD("CREATE TABLE IF NOT EXISTS persona_fad_rrhh_solicitud (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            id_persona INT NOT NULL,
            template_code VARCHAR(80) NOT NULL,
            ciclo INT UNSIGNED NOT NULL DEFAULT 1,
            company_code VARCHAR(40) NULL,
            referencia VARCHAR(120) NOT NULL,
            requisition_id VARCHAR(120) NULL,
            document_id VARCHAR(120) NULL,
            signer_id VARCHAR(120) NULL,
            worker_signer_id VARCHAR(120) NULL,
            legal_signer_id VARCHAR(120) NULL,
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
            ultimo_error VARCHAR(1000) NULL,
            intentos_sync INT UNSIGNED NOT NULL DEFAULT 0,
            creado_por INT NULL,
            actualizado_por INT NULL,
            creado_en DATETIME NOT NULL,
            actualizado_en DATETIME NOT NULL,
            enviado_en DATETIME NULL,
            firmado_en DATETIME NULL,
            ultima_sync_en DATETIME NULL,
            UNIQUE KEY uq_persona_fad_template (id_persona, template_code),
            UNIQUE KEY uq_persona_fad_requisition (requisition_id),
            KEY idx_persona_fad_estatus (estatus)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        self::ensureColumns();
        (new Database())->CRUD("CREATE TABLE IF NOT EXISTS persona_fad_rrhh_solicitud_historial (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            id_solicitud BIGINT UNSIGNED NOT NULL,
            id_persona INT NOT NULL,
            template_code VARCHAR(80) NOT NULL,
            ciclo INT UNSIGNED NOT NULL,
            referencia VARCHAR(120) NOT NULL,
            requisition_id VARCHAR(120) NULL,
            estatus VARCHAR(30) NOT NULL,
            tipo_nuevo_ciclo VARCHAR(20) NOT NULL DEFAULT 'CORRECTION',
            snapshot_json LONGTEXT NOT NULL,
            motivo VARCHAR(500) NOT NULL,
            archivado_por INT NULL,
            archivado_en DATETIME NOT NULL,
            UNIQUE KEY uq_persona_fad_historial_ciclo (id_solicitud, ciclo),
            INDEX idx_persona_fad_historial (id_persona, template_code, ciclo),
            INDEX idx_persona_fad_historial_requisition (requisition_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        self::ensureHistoryColumns();
        $ready = true;
    }

    public static function asegurarEsquema(): void
    {
        self::ensureSchema();
    }

    private static function ensureColumns(): void
    {
        $db = new Database();
        $columns = [
            'ciclo' => 'INT UNSIGNED NOT NULL DEFAULT 1 AFTER template_code',
            'pdf_firmado_ruta' => 'VARCHAR(700) NULL AFTER estatus',
            'pdf_firmado_sha256' => 'CHAR(64) NULL AFTER pdf_firmado_ruta',
            'fad_archivo_ruta' => 'VARCHAR(700) NULL AFTER pdf_firmado_sha256',
            'fad_archivo_sha256' => 'CHAR(64) NULL AFTER fad_archivo_ruta',
            'llave_vector_ruta' => 'VARCHAR(700) NULL AFTER fad_archivo_sha256',
            'llave_vector_sha256' => 'CHAR(64) NULL AFTER llave_vector_ruta',
            'evidencias_sync_en' => 'DATETIME NULL AFTER llave_vector_sha256',
            'evidencias_sync_error' => 'VARCHAR(1000) NULL AFTER evidencias_sync_en',
            'intentos_sync' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER ultimo_error',
            'firmado_en' => 'DATETIME NULL AFTER enviado_en',
            'ultima_sync_en' => 'DATETIME NULL AFTER firmado_en',
            'notificacion_rrhh_en' => 'DATETIME NULL AFTER ultima_sync_en',
            'notificacion_rrhh_error' => 'VARCHAR(1000) NULL AFTER notificacion_rrhh_en',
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
        ];
        foreach ($columns as $name => $definition) {
            $exists = $db->queryOne(
                "SELECT COUNT(*) AS total FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = 'persona_fad_rrhh_solicitud'
                   AND column_name = :column_name",
                ['column_name' => $name]
            );
            if ((int) ($exists['total'] ?? 0) === 0) {
                $db->CRUD("ALTER TABLE persona_fad_rrhh_solicitud ADD COLUMN {$name} {$definition}");
            }
        }
    }

    private static function ensureHistoryColumns(): void
    {
        $db = new Database();
        $exists = $db->queryOne(
            "SELECT COUNT(*) AS total FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'persona_fad_rrhh_solicitud_historial'
               AND column_name = 'tipo_nuevo_ciclo'"
        );
        if ((int) ($exists['total'] ?? 0) === 0) {
            $db->CRUD(
                "ALTER TABLE persona_fad_rrhh_solicitud_historial
                 ADD COLUMN tipo_nuevo_ciclo VARCHAR(20) NOT NULL DEFAULT 'CORRECTION' AFTER estatus"
            );
        }
    }

    public static function preparar(int $idPersona, string $templateCode, ?int $idUsuario = null): array
    {
        if ($idPersona <= 0) throw new \InvalidArgumentException('Colaborador invalido.');
        $templateCode = strtoupper(trim($templateCode));
        if ($templateCode === '') throw new \InvalidArgumentException('Plantilla contractual obligatoria.');
        self::ensureSchema();
        $now = self::now();
        $templateReference = trim(preg_replace('/[^A-Z0-9]+/', '-', $templateCode) ?? '', '-');
        (new Database())->CRUD("INSERT INTO persona_fad_rrhh_solicitud
            (id_persona, template_code, referencia, estatus, creado_por, actualizado_por, creado_en, actualizado_en)
            VALUES (:id_persona, :template_code, :referencia, :estatus, :usuario, :usuario, :ahora, :ahora)
            ON DUPLICATE KEY UPDATE id = id", [
            'id_persona' => $idPersona,
            'template_code' => $templateCode,
            'referencia' => sprintf('SPARTA-RRHH-PER-%d-%s', $idPersona, substr($templateReference, 0, 24)),
            'estatus' => self::STATUS_DRAFT,
            'usuario' => $idUsuario,
            'ahora' => $now,
        ]);
        return self::obtener($idPersona, $templateCode) ?? [];
    }

    public static function obtener(int $idPersona, string $templateCode): ?array
    {
        if ($idPersona <= 0 || trim($templateCode) === '') return null;
        self::ensureSchema();
        return (new Database())->queryOne(
            'SELECT * FROM persona_fad_rrhh_solicitud WHERE id_persona = :id AND template_code = :template LIMIT 1',
            ['id' => $idPersona, 'template' => strtoupper(trim($templateCode))]
        );
    }

    /**
     * Archiva el ciclo contractual terminal y prepara otro sobre la misma fila.
     * El bloqueo FOR UPDATE evita que dos reintentos creen ciclos duplicados.
     */
    public static function iniciarNuevoCiclo(
        int $idPersona,
        string $templateCode,
        ?int $idUsuario = null,
        ?string $motivo = null,
        string $tipoNuevoCiclo = self::CYCLE_TYPE_CORRECTION
    ): array {
        if ($idPersona <= 0) {
            throw new \InvalidArgumentException('Colaborador inválido.');
        }
        $templateCode = strtoupper(trim($templateCode));
        if ($templateCode === '') {
            throw new \InvalidArgumentException('Plantilla contractual obligatoria.');
        }

        self::ensureSchema();
        $db = new Database();
        $db->beginTransaction();

        try {
            $actual = $db->queryOne(
                "SELECT * FROM persona_fad_rrhh_solicitud
                 WHERE id_persona = :id AND template_code = :template LIMIT 1 FOR UPDATE",
                ['id' => $idPersona, 'template' => $templateCode]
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
                "INSERT INTO persona_fad_rrhh_solicitud_historial
                    (id_solicitud, id_persona, template_code, ciclo, referencia, requisition_id,
                     estatus, tipo_nuevo_ciclo, snapshot_json, motivo, archivado_por, archivado_en)
                 VALUES
                    (:id_solicitud, :id_persona, :template_code, :ciclo, :referencia, :requisition_id,
                     :estatus, :tipo_nuevo_ciclo, :snapshot_json, :motivo, :archivado_por, :archivado_en)",
                [
                    'id_solicitud' => (int) $actual['id'],
                    'id_persona' => $idPersona,
                    'template_code' => $templateCode,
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

            $templateReference = trim(preg_replace('/[^A-Z0-9]+/', '-', $templateCode) ?? '', '-');
            $referencia = sprintf(
                'SPARTA-RRHH-PER-%d-%s-%s-C%d',
                $idPersona,
                substr($templateReference, 0, 16),
                substr(hash('sha256', $templateCode), 0, 10),
                $nuevoCiclo
            );
            $actualizados = $db->CRUD(
                "UPDATE persona_fad_rrhh_solicitud SET
                    ciclo = :nuevo_ciclo,
                    referencia = :referencia,
                    requisition_id = NULL,
                    document_id = NULL,
                    signer_id = NULL,
                    worker_signer_id = NULL,
                    legal_signer_id = NULL,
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
                    fad_archivo_sha256 = NULL,
                    llave_vector_ruta = NULL,
                    llave_vector_sha256 = NULL,
                    evidencias_sync_en = NULL,
                    evidencias_sync_error = NULL,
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
                    'referencia' => substr($referencia, 0, 120),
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
                'SELECT * FROM persona_fad_rrhh_solicitud WHERE id = :id LIMIT 1',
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

    public static function historial(int $idPersona, string $templateCode): array
    {
        $templateCode = strtoupper(trim($templateCode));
        if ($idPersona <= 0 || $templateCode === '') {
            return [];
        }
        self::ensureSchema();
        return (new Database())->queryAll(
            "SELECT * FROM persona_fad_rrhh_solicitud_historial
             WHERE id_persona = :id AND template_code = :template
             ORDER BY ciclo DESC, id DESC",
            ['id' => $idPersona, 'template' => $templateCode]
        ) ?: [];
    }

    /** Reserva atomica del ciclo antes de cualquier escritura remota en FAD. */
    public static function reclamarCreacion(
        int $idPersona,
        string $templateCode,
        string $intentoId,
        ?int $idUsuario = null
    ): array {
        if ($idPersona <= 0) throw new \InvalidArgumentException('Colaborador invalido.');
        $templateCode = strtoupper(trim($templateCode));
        if ($templateCode === '') throw new \InvalidArgumentException('Plantilla contractual obligatoria.');
        $intentoId = self::validarIntentoCreacion($intentoId);
        self::ensureSchema();
        $db = new Database();
        $db->beginTransaction();
        try {
            $actual = $db->queryOne(
                'SELECT * FROM persona_fad_rrhh_solicitud
                 WHERE id_persona = :id AND template_code = :template LIMIT 1 FOR UPDATE',
                ['id' => $idPersona, 'template' => $templateCode]
            );
            if (!$actual) throw new \DomainException('No existe el borrador FAD que se intenta enviar.');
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
                "UPDATE persona_fad_rrhh_solicitud SET
                    estatus = :estatus,
                    intento_creacion_id = :intento,
                    creacion_iniciada_en = :iniciada_en,
                    creacion_por = :usuario,
                    creacion_ambigua = 0,
                    creacion_error = NULL,
                    ultimo_error = NULL,
                    actualizado_por = :usuario,
                    actualizado_en = :actualizado_en
                 WHERE id = :id_solicitud AND ciclo = :ciclo AND estatus = :borrador
                   AND (requisition_id IS NULL OR requisition_id = '')",
                [
                    'estatus' => self::STATUS_CREATING,
                    'intento' => $intentoId,
                    'iniciada_en' => $ahora,
                    'usuario' => $idUsuario,
                    'actualizado_en' => $ahora,
                    'id_solicitud' => (int) $actual['id'],
                    'ciclo' => max(1, (int) ($actual['ciclo'] ?? 1)),
                    'borrador' => self::STATUS_DRAFT,
                ]
            );
            if ($actualizados !== 1) throw new \RuntimeException('No fue posible reservar atomicamente el envio a FAD.');
            $reservado = $db->queryOne(
                'SELECT * FROM persona_fad_rrhh_solicitud WHERE id = :id LIMIT 1',
                ['id' => (int) $actual['id']]
            );
            $db->commit();
            return $reservado ?? [];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollback();
            throw $e;
        }
    }

    /** Libera la reserva unicamente si createRequisition todavia no fue intentado. */
    public static function liberarCreacion(
        int $idPersona,
        string $templateCode,
        string $intentoId,
        ?string $error = null,
        ?int $idUsuario = null
    ): array {
        $templateCode = strtoupper(trim($templateCode));
        $intentoId = self::validarIntentoCreacion($intentoId);
        self::ensureSchema();
        $actualizados = (new Database())->CRUD(
            "UPDATE persona_fad_rrhh_solicitud SET
                estatus = :borrador,
                intento_creacion_id = NULL,
                creacion_iniciada_en = NULL,
                creacion_por = NULL,
                creacion_ambigua = 0,
                creacion_error = :error,
                ultimo_error = :error,
                actualizado_por = :usuario,
                actualizado_en = :ahora
             WHERE id_persona = :id AND template_code = :template
               AND estatus = :creando AND intento_creacion_id = :intento
               AND creacion_ambigua = 0
               AND (requisition_id IS NULL OR requisition_id = '')",
            [
                'borrador' => self::STATUS_DRAFT,
                'error' => self::nullable($error, 1000),
                'usuario' => $idUsuario,
                'ahora' => self::now(),
                'id' => $idPersona,
                'template' => $templateCode,
                'creando' => self::STATUS_CREATING,
                'intento' => $intentoId,
            ]
        );
        if ($actualizados !== 1) {
            throw new \DomainException(
                'La reserva FAD ya no puede liberarse automaticamente; sincroniza el estado antes de reintentar.'
            );
        }
        return self::obtener($idPersona, $templateCode) ?? [];
    }

    /** Conserva bloqueado un intento cuya respuesta remota fue ambigua. */
    public static function marcarCreacionAmbigua(
        int $idPersona,
        string $templateCode,
        string $intentoId,
        string $error,
        ?int $idUsuario = null
    ): array {
        $templateCode = strtoupper(trim($templateCode));
        $intentoId = self::validarIntentoCreacion($intentoId);
        $error = self::nullable($error, 1000) ?? 'Respuesta ambigua de FAD al crear la solicitud.';
        self::ensureSchema();
        $actualizados = (new Database())->CRUD(
            "UPDATE persona_fad_rrhh_solicitud SET
                creacion_ambigua = 1,
                creacion_error = :error,
                ultimo_error = :error,
                actualizado_por = :usuario,
                actualizado_en = :ahora
             WHERE id_persona = :id AND template_code = :template
               AND estatus = :creando AND intento_creacion_id = :intento
               AND (requisition_id IS NULL OR requisition_id = '')",
            [
                'error' => $error,
                'usuario' => $idUsuario,
                'ahora' => self::now(),
                'id' => $idPersona,
                'template' => $templateCode,
                'creando' => self::STATUS_CREATING,
                'intento' => $intentoId,
            ]
        );
        if ($actualizados !== 1) throw new \DomainException('No fue posible inmovilizar el intento ambiguo de FAD.');
        return self::obtener($idPersona, $templateCode) ?? [];
    }

    /** Persiste el folio antes de resolver ligas para impedir un segundo create. */
    public static function confirmarCreacion(
        int $idPersona,
        string $templateCode,
        string $intentoId,
        string $requisitionId,
        ?string $documentId,
        ?string $signerId,
        ?int $idUsuario = null
    ): array {
        $templateCode = strtoupper(trim($templateCode));
        $intentoId = self::validarIntentoCreacion($intentoId);
        $requisitionId = trim($requisitionId);
        if ($idPersona <= 0 || $templateCode === '' || $requisitionId === '') {
            throw new \InvalidArgumentException('Colaborador, plantilla y requisition_id son obligatorios.');
        }
        self::ensureSchema();
        $db = new Database();
        $db->beginTransaction();
        try {
            $actual = $db->queryOne(
                'SELECT * FROM persona_fad_rrhh_solicitud
                 WHERE id_persona = :id AND template_code = :template LIMIT 1 FOR UPDATE',
                ['id' => $idPersona, 'template' => $templateCode]
            );
            if (!$actual) throw new \DomainException('No existe el intento FAD que se quiere confirmar.');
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
                "UPDATE persona_fad_rrhh_solicitud SET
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
                 WHERE id = :id_solicitud AND estatus = :creando AND intento_creacion_id = :intento",
                [
                    'requisition_id' => substr($requisitionId, 0, 120),
                    'document_id' => self::nullable($documentId, 120),
                    'signer_id' => self::nullable($signerId, 120),
                    'pendiente' => self::STATUS_PENDING,
                    'ahora' => $ahora,
                    'usuario' => $idUsuario,
                    'id_solicitud' => (int) $actual['id'],
                    'creando' => self::STATUS_CREATING,
                    'intento' => $intentoId,
                ]
            );
            if ($actualizados !== 1) throw new \RuntimeException('No se pudo resguardar el folio FAD de forma atomica.');
            $confirmado = $db->queryOne(
                'SELECT * FROM persona_fad_rrhh_solicitud WHERE id = :id LIMIT 1',
                ['id' => (int) $actual['id']]
            );
            $db->commit();
            return $confirmado ?? [];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollback();
            throw $e;
        }
    }

    public static function pendientesSincronizacion(int $limite = 100): array
    {
        self::ensureSchema();
        $limite = max(1, min(500, $limite));
        return (new Database())->queryAll(
            "SELECT * FROM persona_fad_rrhh_solicitud
             WHERE requisition_id IS NOT NULL AND requisition_id <> ''
               AND (estatus = 'PENDING' OR (estatus = 'SIGNED' AND (
                    pdf_firmado_sha256 IS NULL OR pdf_firmado_sha256 = ''
                    OR evidencias_sync_en IS NULL OR notificacion_rrhh_en IS NULL
               )))
             ORDER BY COALESCE(ultima_sync_en, enviado_en, creado_en) ASC
             LIMIT {$limite}"
        ) ?: [];
    }

    public static function guardarContextoFirma(int $idPersona, string $templateCode, string $companyCode,
        ?string $workerSignerId, ?string $legalSignerId, ?string $workerUrl = null,
        ?string $legalUrl = null, ?int $idUsuario = null,
        ?int $expectedCycle = null, ?string $expectedRequisitionId = null): array
    {
        if ($expectedCycle === null && $expectedRequisitionId === null) {
            self::preparar($idPersona, $templateCode, $idUsuario);
        } else {
            self::ensureSchema();
        }
        $cas = self::casSincronizacion($expectedCycle, $expectedRequisitionId);
        (new Database())->CRUD("UPDATE persona_fad_rrhh_solicitud SET
            company_code = :company_code,
            signer_id = COALESCE(:worker_id, signer_id),
            worker_signer_id = COALESCE(:worker_id, worker_signer_id),
            legal_signer_id = COALESCE(:legal_id, legal_signer_id),
            signing_url = COALESCE(:worker_url, signing_url),
            legal_signing_url = COALESCE(:legal_url, legal_signing_url),
            actualizado_por = :usuario, actualizado_en = :ahora, ultimo_error = NULL
            WHERE id_persona = :id AND template_code = :template{$cas['sql']}", array_merge([
            'company_code' => substr(strtoupper(trim($companyCode)), 0, 40),
            'worker_id' => self::nullable($workerSignerId, 120), 'legal_id' => self::nullable($legalSignerId, 120),
            'worker_url' => self::nullable($workerUrl, 700), 'legal_url' => self::nullable($legalUrl, 700),
            'usuario' => $idUsuario, 'ahora' => self::now(), 'id' => $idPersona,
            'template' => strtoupper(trim($templateCode)),
        ], $cas['params']));
        $actual = self::obtener($idPersona, $templateCode) ?? [];
        self::asegurarCasActual($actual, $expectedCycle, $expectedRequisitionId);
        return $actual;
    }

    public static function guardarProgreso(int $idPersona, string $templateCode, ?string $documentId,
        ?string $signerId, ?int $idUsuario = null): array
    {
        self::preparar($idPersona, $templateCode, $idUsuario);
        (new Database())->CRUD("UPDATE persona_fad_rrhh_solicitud SET
            document_id = COALESCE(:document_id, document_id), signer_id = COALESCE(:signer_id, signer_id),
            actualizado_por = :usuario, actualizado_en = :ahora, ultimo_error = NULL
            WHERE id_persona = :id AND template_code = :template", [
            'document_id' => self::nullable($documentId, 120), 'signer_id' => self::nullable($signerId, 120),
            'usuario' => $idUsuario, 'ahora' => self::now(), 'id' => $idPersona,
            'template' => strtoupper(trim($templateCode)),
        ]);
        return self::obtener($idPersona, $templateCode) ?? [];
    }

    public static function vincularSolicitud(int $idPersona, string $templateCode, string $requisitionId,
        ?string $documentId, ?string $signerId, ?string $signingUrl, ?int $idUsuario = null,
        ?int $expectedCycle = null): array
    {
        $templateCode = strtoupper(trim($templateCode));
        $requisitionId = trim($requisitionId);
        if ($idPersona <= 0 || $templateCode === '' || $requisitionId === '') {
            throw new \InvalidArgumentException('Colaborador, plantilla y requisition_id son obligatorios.');
        }
        self::ensureSchema();
        $db = new Database();
        $db->beginTransaction();
        try {
            $actual = $db->queryOne(
                'SELECT * FROM persona_fad_rrhh_solicitud
                 WHERE id_persona = :id AND template_code = :template LIMIT 1 FOR UPDATE',
                ['id' => $idPersona, 'template' => $templateCode]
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
                "UPDATE persona_fad_rrhh_solicitud SET
                    requisition_id = :requisition_id,
                    document_id = :document_id,
                    signer_id = :signer_id,
                    worker_signer_id = COALESCE(:signer_id, worker_signer_id),
                    signing_url = :signing_url,
                    estatus = :estatus,
                    enviado_en = COALESCE(enviado_en, :ahora),
                    actualizado_por = :usuario,
                    actualizado_en = :ahora,
                    ultimo_error = NULL
                 WHERE id = :id_solicitud AND ciclo = :ciclo AND estatus = :borrador
                   AND (requisition_id IS NULL OR requisition_id = '')",
                [
                    'requisition_id' => substr($requisitionId, 0, 120),
                    'document_id' => self::nullable($documentId, 120),
                    'signer_id' => self::nullable($signerId, 120),
                    'signing_url' => self::nullable($signingUrl, 700),
                    'estatus' => self::STATUS_PENDING,
                    'ahora' => $now,
                    'usuario' => $idUsuario,
                    'id_solicitud' => (int) $actual['id'],
                    'ciclo' => $cycle,
                    'borrador' => self::STATUS_DRAFT,
                ]
            );
            if ($updated !== 1) throw new \RuntimeException('La vinculacion manual perdio la reserva del ciclo.');
            $linked = $db->queryOne(
                'SELECT * FROM persona_fad_rrhh_solicitud WHERE id = :id LIMIT 1',
                ['id' => (int) $actual['id']]
            );
            $db->commit();
            return $linked ?? [];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollback();
            throw $e;
        }
    }

    public static function actualizarEstado(
        int $idPersona,
        string $templateCode,
        string $status,
        ?string $signedPdfPath = null,
        ?string $signedPdfSha256 = null,
        ?string $error = null,
        ?int $idUsuario = null,
        ?int $expectedCycle = null,
        ?string $expectedRequisitionId = null
    ): array {
        $allowed = [self::STATUS_DRAFT, self::STATUS_PENDING, self::STATUS_SIGNED,
            self::STATUS_CANCELLED, self::STATUS_EXPIRED, self::STATUS_REJECTED, self::STATUS_ERROR];
        $status = strtoupper(trim($status));
        if (!in_array($status, $allowed, true)) throw new \InvalidArgumentException('Estado FAD no reconocido.');
        if ($expectedCycle === null && $expectedRequisitionId === null) {
            self::preparar($idPersona, $templateCode, $idUsuario);
        } else {
            self::ensureSchema();
        }
        $now = self::now();
        $hash = strtolower(trim((string) $signedPdfSha256));
        $hash = preg_match('/^[a-f0-9]{64}$/', $hash) ? $hash : null;
        $cas = self::casSincronizacion($expectedCycle, $expectedRequisitionId);
        (new Database())->CRUD("UPDATE persona_fad_rrhh_solicitud SET
            estatus = :estatus,
            pdf_firmado_ruta = COALESCE(:pdf_ruta, pdf_firmado_ruta),
            pdf_firmado_sha256 = COALESCE(:pdf_hash, pdf_firmado_sha256),
            ultimo_error = :error,
            intentos_sync = intentos_sync + 1,
            ultima_sync_en = :ahora,
            firmado_en = CASE WHEN :estatus_firmado = 'SIGNED' THEN COALESCE(firmado_en, :ahora) ELSE firmado_en END,
            actualizado_por = :usuario, actualizado_en = :ahora
            WHERE id_persona = :id AND template_code = :template{$cas['sql']}", array_merge([
            'estatus' => $status,
            'pdf_ruta' => self::nullable($signedPdfPath, 700),
            'pdf_hash' => $hash,
            'error' => self::nullable($error, 1000),
            'ahora' => $now,
            'estatus_firmado' => $status,
            'usuario' => $idUsuario,
            'id' => $idPersona,
            'template' => strtoupper(trim($templateCode)),
        ], $cas['params']));
        $actual = self::obtener($idPersona, $templateCode) ?? [];
        self::asegurarCasActual($actual, $expectedCycle, $expectedRequisitionId);
        return $actual;
    }

    public static function registrarNotificacionRrhh(
        int $idPersona,
        string $templateCode,
        bool $enviada,
        ?string $error = null,
        ?int $expectedCycle = null,
        ?string $expectedRequisitionId = null
    ): bool {
        self::ensureSchema();
        $cas = self::casSincronizacion($expectedCycle, $expectedRequisitionId);
        (new Database())->CRUD("UPDATE persona_fad_rrhh_solicitud SET
            notificacion_rrhh_en = CASE WHEN :enviada = 1 THEN COALESCE(notificacion_rrhh_en, :ahora) ELSE notificacion_rrhh_en END,
            notificacion_rrhh_error = :error,
            actualizado_en = :ahora
            WHERE id_persona = :id AND template_code = :template{$cas['sql']}", array_merge([
            'enviada' => $enviada ? 1 : 0,
            'ahora' => self::now(),
            'error' => $enviada ? null : self::nullable($error, 1000),
            'id' => $idPersona,
            'template' => strtoupper(trim($templateCode)),
        ], $cas['params']));
        return self::coincideCicloActual(
            $idPersona,
            $templateCode,
            $expectedCycle,
            $expectedRequisitionId
        );
    }

    public static function coincideCicloActual(
        int $idPersona,
        string $templateCode,
        ?int $expectedCycle,
        ?string $expectedRequisitionId
    ): bool {
        if ($expectedCycle === null && $expectedRequisitionId === null) {
            return self::obtener($idPersona, $templateCode) !== null;
        }
        $actual = self::obtener($idPersona, $templateCode);
        return self::registroCoincideCas($actual, $expectedCycle, $expectedRequisitionId);
    }

    /**
     * Registra de forma idempotente el resultado del correo inicial de firma.
     * Un envío exitoso conserva para siempre su primera fecha y prevalece sobre
     * cualquier error reportado posteriormente por un reintento concurrente.
     */
    public static function registrarNotificacionFirmaInicial(
        int $idPersona,
        string $templateCode,
        string $rol,
        bool $enviada,
        ?string $error = null,
        ?int $expectedCycle = null,
        ?string $expectedRequisitionId = null
    ): bool {
        if ($idPersona <= 0) {
            throw new \InvalidArgumentException('Colaborador invalido.');
        }
        $templateCode = strtoupper(trim($templateCode));
        if ($templateCode === '') {
            throw new \InvalidArgumentException('Plantilla contractual obligatoria.');
        }

        [$campoFecha, $campoError] = self::camposNotificacionFirma($rol);
        self::ensureSchema();
        $ahora = self::now();
        $cas = self::casSincronizacion($expectedCycle, $expectedRequisitionId);
        (new Database())->CRUD("UPDATE persona_fad_rrhh_solicitud SET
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
            WHERE id_persona = :id AND template_code = :template{$cas['sql']}", array_merge([
            'enviada' => $enviada ? 1 : 0,
            'ahora' => $ahora,
            'error' => $enviada ? null : self::nullable($error, 1000),
            'id' => $idPersona,
            'template' => $templateCode,
        ], $cas['params']));
        return self::coincideCicloActual(
            $idPersona,
            $templateCode,
            $expectedCycle,
            $expectedRequisitionId
        );
    }

    /**
     * Conserva por separado el correo real (solo para Sparta) y el alias que se
     * entrega a FAD. Si cambia el alias de un borrador sin folio, invalida el
     * signer_id historico para impedir reutilizar un firmante con correo real.
     */
    public static function registrarContextoInvitacion(
        int $idPersona,
        string $templateCode,
        string $correoColaborador,
        string $ordenFirma,
        ?int $idUsuario = null,
        ?string $correoFadRelay = null
    ): array {
        if ($idPersona <= 0) {
            throw new \InvalidArgumentException('Colaborador invalido.');
        }
        $templateCode = strtoupper(trim($templateCode));
        if ($templateCode === '') {
            throw new \InvalidArgumentException('Plantilla contractual obligatoria.');
        }
        $correoColaborador = self::validarCorreoFirma($correoColaborador);
        $ordenFirma = self::validarOrdenFirma($ordenFirma);
        $correoFadRelay = $correoFadRelay === null
            ? null
            : self::validarCorreoFirma($correoFadRelay);

        self::preparar($idPersona, $templateCode, $idUsuario);
        $relaySql = $correoFadRelay === null
            ? ''
            : ",\n            signer_id = CASE\n                WHEN estatus = 'DRAFT' AND COALESCE(requisition_id, '') = ''\n                 AND LOWER(COALESCE(correo_fad_relay, '')) <> LOWER(:correo_fad_relay)\n                THEN NULL ELSE signer_id END,\n            worker_signer_id = CASE\n                WHEN estatus = 'DRAFT' AND COALESCE(requisition_id, '') = ''\n                 AND LOWER(COALESCE(correo_fad_relay, '')) <> LOWER(:correo_fad_relay)\n                THEN NULL ELSE worker_signer_id END,\n            correo_fad_relay = :correo_fad_relay";
        $params = [
            'correo' => $correoColaborador,
            'orden' => $ordenFirma,
            'usuario' => $idUsuario,
            'ahora' => self::now(),
            'id' => $idPersona,
            'template' => $templateCode,
        ];
        if ($correoFadRelay !== null) {
            $params['correo_fad_relay'] = $correoFadRelay;
        }
        (new Database())->CRUD("UPDATE persona_fad_rrhh_solicitud SET
            correo_firma_colaborador = :correo,
            orden_firma = :orden{$relaySql},
            actualizado_por = :usuario,
            actualizado_en = :ahora
            WHERE id_persona = :id AND template_code = :template", $params);

        return self::obtener($idPersona, $templateCode) ?? [];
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

    public static function registrarEvidencias(
        int $idPersona,
        string $templateCode,
        ?string $fadPath,
        ?string $fadSha256,
        ?string $vectorPath,
        ?string $vectorSha256,
        ?string $error = null,
        ?int $idUsuario = null,
        ?int $expectedCycle = null,
        ?string $expectedRequisitionId = null
    ): array {
        self::ensureSchema();
        $fadHash = strtolower(trim((string) $fadSha256));
        $vectorHash = strtolower(trim((string) $vectorSha256));
        $fadHash = preg_match('/^[a-f0-9]{64}$/', $fadHash) ? $fadHash : null;
        $vectorHash = preg_match('/^[a-f0-9]{64}$/', $vectorHash) ? $vectorHash : null;
        $cas = self::casSincronizacion($expectedCycle, $expectedRequisitionId);
        (new Database())->CRUD("UPDATE persona_fad_rrhh_solicitud SET
            fad_archivo_ruta = COALESCE(:fad_ruta, fad_archivo_ruta),
            fad_archivo_sha256 = COALESCE(:fad_hash, fad_archivo_sha256),
            llave_vector_ruta = COALESCE(:vector_ruta, llave_vector_ruta),
            llave_vector_sha256 = COALESCE(:vector_hash, llave_vector_sha256),
            evidencias_sync_en = :ahora,
            evidencias_sync_error = :error,
            actualizado_por = :usuario,
            actualizado_en = :ahora
            WHERE id_persona = :id AND template_code = :template{$cas['sql']}", array_merge([
            'fad_ruta' => self::nullable($fadPath, 700),
            'fad_hash' => $fadHash,
            'vector_ruta' => self::nullable($vectorPath, 700),
            'vector_hash' => $vectorHash,
            'ahora' => self::now(),
            'error' => self::nullable($error, 1000),
            'usuario' => $idUsuario,
            'id' => $idPersona,
            'template' => strtoupper(trim($templateCode)),
        ], $cas['params']));
        $actual = self::obtener($idPersona, $templateCode) ?? [];
        self::asegurarCasActual($actual, $expectedCycle, $expectedRequisitionId);
        return $actual;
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
}
