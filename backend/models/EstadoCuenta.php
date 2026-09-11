<?php

namespace Models;

use Core\DatabaseSegundometro;
use Core\Model;
use Core\Database;
use Core\UsuarioFantasmaReporteria;
use Core\DatabaseAWS;
use Core\DatabaseMaxiGuat;
use Models\Empresa as EmpresasDAO;
use Models\Gestiones;

class EstadoCuenta extends Model
{
    public static function asegurarNivelOrganizacionalPuesto(): array
    {
        try {
            $db = new Database();

            $db->CRUD(
                "CREATE TABLE IF NOT EXISTS `nivel_organizacional` (
                    `id` int NOT NULL AUTO_INCREMENT,
                    `clave` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Clave unica del nivel organizacional',
                    `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Nombre del nivel organizacional',
                    `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Descripcion funcional del nivel',
                    `orden` smallint NOT NULL COMMENT 'Orden jerarquico para visualizacion',
                    `activo` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = Activo, 0 = Inactivo',
                    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_nivel_organizacional_clave` (`clave`),
                    KEY `idx_nivel_organizacional_activo` (`activo`),
                    KEY `idx_nivel_organizacional_orden` (`orden`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                COMMENT='Catalogo de niveles organizacionales'"
            );

            $db->CRUD(
                "CREATE TABLE IF NOT EXISTS `asigna_nivel_organizacional_puesto` (
                    `id` int NOT NULL AUTO_INCREMENT,
                    `id_puesto` int NOT NULL COMMENT 'FK -> puesto.id',
                    `id_nivel_organizacional` int NOT NULL COMMENT 'FK -> nivel_organizacional.id',
                    `estatus` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = Activo, 0 = Inactivo',
                    `puesto_activo_key` int DEFAULT NULL COMMENT 'id_puesto cuando estatus = 1; NULL para historicos inactivos',
                    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_puesto_nivel_activo` (`puesto_activo_key`),
                    KEY `idx_asigna_nivel_puesto` (`id_puesto`),
                    KEY `idx_asigna_nivel_organizacional` (`id_nivel_organizacional`),
                    KEY `idx_asigna_nivel_estatus` (`estatus`),
                    CONSTRAINT `fk_asigna_nivel_puesto`
                        FOREIGN KEY (`id_puesto`)
                        REFERENCES `puesto` (`id`)
                        ON DELETE RESTRICT
                        ON UPDATE CASCADE,
                    CONSTRAINT `fk_asigna_nivel_organizacional`
                        FOREIGN KEY (`id_nivel_organizacional`)
                        REFERENCES `nivel_organizacional` (`id`)
                        ON DELETE RESTRICT
                        ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                COMMENT='Asignacion de nivel organizacional por puesto'"
            );

            $db->CRUD("DROP TRIGGER IF EXISTS `bi_asigna_nivel_org_puesto_activo_key`");
            $db->CRUD(
                "CREATE TRIGGER `bi_asigna_nivel_org_puesto_activo_key`
                 BEFORE INSERT ON `asigna_nivel_organizacional_puesto`
                 FOR EACH ROW
                 SET NEW.`puesto_activo_key` = CASE WHEN NEW.`estatus` = 1 THEN NEW.`id_puesto` ELSE NULL END"
            );

            $db->CRUD("DROP TRIGGER IF EXISTS `bu_asigna_nivel_org_puesto_activo_key`");
            $db->CRUD(
                "CREATE TRIGGER `bu_asigna_nivel_org_puesto_activo_key`
                 BEFORE UPDATE ON `asigna_nivel_organizacional_puesto`
                 FOR EACH ROW
                 SET NEW.`puesto_activo_key` = CASE WHEN NEW.`estatus` = 1 THEN NEW.`id_puesto` ELSE NULL END"
            );

            $db->CRUD(
                "INSERT INTO `nivel_organizacional`
                    (`clave`, `nombre`, `descripcion`, `orden`, `activo`)
                 VALUES
                    ('OPERATIVO', 'Operativo', 'Ejecuta actividades diarias y procesos definidos.', 1, 1),
                    ('TACTICO', 'Táctico', 'Coordina equipos, supervisa operación y convierte la estrategia en ejecución.', 2, 1),
                    ('ESTRATEGICO', 'Estratégico', 'Define planes, analiza indicadores y toma decisiones de impacto organizacional.', 3, 1),
                    ('DIRECTIVO', 'Directivo', 'Toma decisiones institucionales, define rumbo corporativo y aprueba lineamientos generales.', 4, 1)
                 ON DUPLICATE KEY UPDATE
                    `nombre` = VALUES(`nombre`),
                    `descripcion` = VALUES(`descripcion`),
                    `orden` = VALUES(`orden`),
                    `activo` = VALUES(`activo`)"
            );

            return self::resultado(true, 'Catalogo y asignacion de nivel organizacional listos.');
        } catch (\Throwable $e) {
            return self::resultado(false, 'No se pudo preparar nivel organizacional por puesto.', null, $e->getMessage());
        }
    }

    public static function buscarCreditoPorNombre($nombre)
    {
        $qry = "
            SELECT
                id,
                CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom) AS nombre_completo
            FROM persona
            WHERE CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom) LIKE :nombre
              AND estatus = 'Activo'
              AND (" . UsuarioFantasmaReporteria::sqlPredicadoExcluirUserNameSinAlias() . ")
            ORDER BY nombres, apellidop
            LIMIT 10
        ";
        $val = ['nombre' => '%' . $nombre . '%'];

        try {
            $db = new Database();
            $r = $db->queryAll($qry, $val);  // igual que fetchAll
            return self::resultado(true, 'Créditos encontrados.', $r);
        } catch (\Exception $e) {
            return self::resultado(false, 'Error buscando créditos.', null, $e->getMessage());
        }
    }
    public static function obtenerDocumentoOferta($id, $tipo)
    {
        if (!$id || !is_numeric($id)) {
            return self::resultado(false, 'ID inválido');
        }

        if (!in_array($tipo, ['FAD_DOC', 'EVIDENCIA'])) {
            return self::resultado(false, 'Tipo de documento inválido');
        }

        if ($tipo === 'FAD_DOC') {
            $qry = "
                SELECT nombre_archivo
                FROM oferta_documentos
                WHERE tipo_documento = 'FAD'
                  AND fk_oferta = :id
                  AND estatus = 1
                ORDER BY fecha_documento DESC, pk_oferta_documentos DESC
                LIMIT 1
            ";
        } else {
            $qry = "
                SELECT nombre_archivo
                FROM oferta_documentos
                WHERE tipo_documento = 'EVIDENCIA'
                  AND fk_oferta = :id
                  AND estatus = 1
                ORDER BY fecha_documento DESC, pk_oferta_documentos DESC
                LIMIT 1
            ";
        }

        $val = [
            'id' => $id
        ];

        try {
            // La documentación de oferta_documentos vive en maxi-prod.
            $db = new DatabaseAWS('maxi-prod');
            $r = $db->queryAll($qry, $val);

            if (!$r || count($r) === 0) {
                return self::resultado(false, 'Documento no encontrado');
            }

            return self::resultado(true, 'Documento encontrado', $r[0]);

        } catch (\Throwable $e) {
            return self::resultado(false, 'Documento no encontrado', null, $e->getMessage());
        }
    }

    /**
     * Obtener documento por tipo genérico (FACTURA, VALIDACIONES, etc.) desde oferta_documentos.
     */
    public static function obtenerDocumentoPorTipo($idOferta, $tipoBD)
    {
        if (!$idOferta || !is_numeric($idOferta) || !$tipoBD) {
            return self::resultado(false, 'Parámetros inválidos');
        }
        $tipoBD = preg_replace('/[^A-Za-z0-9_]/', '', $tipoBD);
        if ($tipoBD === '') {
            return self::resultado(false, 'Tipo inválido');
        }
        try {
            $db = new DatabaseAWS('maxi-prod');
            $qry = "
                SELECT nombre_archivo
                FROM oferta_documentos
                WHERE tipo_documento = :tipo
                  AND fk_oferta = :id
                  AND estatus = 1
                ORDER BY fecha_documento DESC, pk_oferta_documentos DESC
                LIMIT 1
            ";
            $r = $db->queryAll($qry, ['tipo' => $tipoBD, 'id' => $idOferta]);
            if (!$r || count($r) === 0) {
                return self::resultado(false, 'Documento no encontrado');
            }
            return self::resultado(true, 'Documento encontrado', $r[0]);
        } catch (\Throwable $e) {
            return self::resultado(false, 'Documento no encontrado', null, $e->getMessage());
        }
    }

    /**
     * Obtiene INE (frente y reverso) desde persona_documentos vía oferta (id crédito = id_oferta).
     * JOIN: oferta.id_oferta = id_credito → oferta.fk_persona → persona_documentos.fk_persona.
     *
     * @param int|string $idCredito ID de crédito (id_oferta)
     * @return array resultado(): success, data con archivo_ine_frente y archivo_ine_reverso, o error
     */
    public static function obtenerINEPersonaDocumentos($idCredito)
    {
        if (!$idCredito || !is_numeric($idCredito)) {
            return self::resultado(false, 'ID de crédito inválido', null);
        }

        $qry = "
            SELECT pd.archivo_ine_frente, pd.archivo_ine_reverso
            FROM persona_documentos pd
            INNER JOIN oferta o ON o.fk_persona = pd.fk_persona
            WHERE o.id_oferta = :id_credito
            LIMIT 1
        ";
        $val = ['id_credito' => (int) $idCredito];

        try {
            $db = new DatabaseAWS('maxi-prod');
            $r = $db->queryOne($qry, $val);
            if (!$r) {
                return self::resultado(false, 'INE no encontrado en persona_documentos', null);
            }
            return self::resultado(true, 'OK', $r);
        } catch (\Throwable $e) {
            return self::resultado(false, 'Error al consultar INE', null, $e->getMessage());
        }
    }

    /** INE cargado directamente en la oferta. Solo los consumidores que validan titularidad deben usarlo. */
    public static function obtenerINEOfertaDocumentos($idCredito)
    {
        if (!$idCredito || !is_numeric($idCredito)) {
            return self::resultado(false, 'ID de crédito inválido', null);
        }

        try {
            $db = new DatabaseAWS('maxi-prod');
            $row = $db->queryOne(
                'SELECT archivo_ine_frente, archivo_ine_reverso
                 FROM oferta
                 WHERE id_oferta = :id_credito
                 LIMIT 1',
                ['id_credito' => (int) $idCredito]
            );
            if (!$row) {
                return self::resultado(false, 'INE no encontrado en oferta', null);
            }
            return self::resultado(true, 'OK', $row);
        } catch (\Throwable $e) {
            return self::resultado(false, 'Error al consultar INE de oferta', null, $e->getMessage());
        }
    }

    public static function getClientesEstadoCuentaPorNombre($data)
    {
        if (!$data || !isset($data['nombre'])) {
            return self::resultado(false, 'Nombre no recibido.', []);
        }

        $nombre = trim($data['nombre']);
        $predUn = UsuarioFantasmaReporteria::sqlPredicadoExcluirUserNameSinAlias();

        $query = <<<SQL
            SELECT
                id,
                CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom) AS nombre_completo
            FROM persona
            WHERE CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom) LIKE :nombre
              AND estatus = 'Activo'
              AND ({$predUn})
            ORDER BY nombres, apellidop
            LIMIT 10
        SQL;

        try {
            $db = new Database();
            $params = [':nombre' => "%{$nombre}%"];
            $r = $db->queryAll($query, $params);

            return self::resultado(true, 'Personas encontradas.', $r);

        } catch (\Exception $e) {
            return self::resultado(false, 'Error al procesar la solicitud.', [], $e->getMessage());
        }
    }

    /**
     * Registra en auditoria___SPARTA_SECRET_REDACTED__ cada consulta de estado de cuenta.
     * Columnas: usuario (email/user_name), id_credito, fecha_corte, fecha_consulta, exito, mensaje_error.
     *
     * @param string     $usuario     Usuario que consulta, ej. email ($_SESSION['usuario'])
     * @param int|string $id_credito ID del crédito consultado
     * @param string     $fecha_corte Fecha de corte consultada (Y-m-d)
     * @param int        $exito       1 = éxito, 0 = error
     * @param string|null $mensaje_error Mensaje de error cuando exito = 0
     * @return bool true si se insertó, false si falló (no lanza excepción)
     */
    public static function registrarAuditoria($usuario, $id_credito, $fecha_corte, $exito, $mensaje_error = null)
    {
        $sql = "
            INSERT INTO auditoria___SPARTA_SECRET_REDACTED__
            (usuario, id_credito, fecha_corte, fecha_consulta, exito, mensaje_error)
            VALUES (:usuario, :id_credito, :fecha_corte, :fecha_consulta, :exito, :mensaje_error)
        ";
        $valores = [
            'usuario'        => $usuario !== null && $usuario !== '' ? (string) $usuario : null,
            'id_credito'     => $id_credito !== null && $id_credito !== '' ? (int) $id_credito : null,
            'fecha_corte'    => $fecha_corte,
            'fecha_consulta' => date('Y-m-d H:i:s'),
            'exito'          => (int) $exito,
            'mensaje_error'  => $mensaje_error !== null && $mensaje_error !== '' ? (string) $mensaje_error : null
        ];
        try {
            $db = new Database();
            $db->CRUD($sql, $valores);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Registra en auditoria_documentos cada consulta de documento.
     * Columnas: usuario, documento_clave, documento_nombre, id_referencia, fecha_consulta, exito, mensaje_error.
     *
     * @param string     $usuario         Usuario que consulta, ej. email ($_SESSION['usuario'])
     * @param string     $documento_clave Clave del documento (ej. INE, FAD_DOC)
     * @param string     $documento_nombre Nombre para mostrar (ej. INE, Factura)
     * @param int|string|null $id_referencia ID consultado (crédito, etc.)
     * @param int        $exito           1 = éxito, 0 = error
     * @param string|null $mensaje_error  Mensaje de error cuando exito = 0
     * @return bool true si se insertó, false si falló (no lanza excepción)
     */
    public static function registrarAuditoriaDocumentos($usuario, $documento_clave, $documento_nombre, $id_referencia, $exito, $mensaje_error = null, array $contexto = [])
    {
        $sql = "
            INSERT INTO auditoria_documentos
            (usuario, documento_clave, documento_nombre, id_referencia, fecha_consulta, exito, mensaje_error)
            VALUES (:usuario, :documento_clave, :documento_nombre, :id_referencia, :fecha_consulta, :exito, :mensaje_error)
        ";
        $valores = [
            'usuario'         => $usuario !== null && $usuario !== '' ? (string) $usuario : null,
            'documento_clave' => $documento_clave !== null && $documento_clave !== '' ? (string) $documento_clave : null,
            'documento_nombre' => $documento_nombre !== null && $documento_nombre !== '' ? (string) $documento_nombre : null,
            'id_referencia'   => $id_referencia !== null && $id_referencia !== '' ? (int) $id_referencia : null,
            'fecha_consulta'  => date('Y-m-d H:i:s'),
            'exito'           => (int) $exito,
            'mensaje_error'   => $mensaje_error !== null && $mensaje_error !== '' ? (string) $mensaje_error : null
        ];
        $legacyOk = false;
        try {
            $db = new Database();
            $db->CRUD($sql, $valores);
            $legacyOk = true;
        } catch (\Throwable $e) {
            error_log('EstadoCuenta::registrarAuditoriaDocumentos (legado) -> ' . $e->getMessage());
        }
        $detalleOk = self::registrarAuditoriaAccesoDocumento(array_merge([
            'usuario' => $usuario,
            'documento_clave' => $documento_clave,
            'documento_nombre' => $documento_nombre,
            'id_referencia' => $id_referencia,
            'accion' => 'SOLICITUD_CONSULTA',
            'origen' => 'DOCUMENTACION_CREDITOS',
            'exito' => $exito,
            'mensaje_error' => $mensaje_error,
        ], $contexto));
        return $legacyOk || $detalleOk;
    }

    /**
     * Auditoria detallada de cada solicitud, visualizacion, descarga o
     * inspeccion automatizada de documentos. Nunca guarda el contenido del
     * archivo ni identificadores de sesion en texto plano.
     */
    public static function registrarAuditoriaAccesoDocumento(array $data): bool
    {
        try {
            $db = new Database();
            self::asegurarAuditoriaAccesosDocumentos($db);
            $data = self::completarContextoForense($data);
            $metadata = self::jsonSeguroAuditoria($data['metadata'] ?? null, 16000);
            $payload = self::jsonSeguroAuditoria($data['request_payload'] ?? null, 16000);
            $auth = self::jsonSeguroAuditoria($data['auth_context'] ?? null, 12000);
            $network = self::jsonSeguroAuditoria($data['network_context'] ?? null, 12000);

            $prev = $db->queryOne(
                "SELECT event_hash FROM auditoria_accesos_documentos ORDER BY id DESC LIMIT 1"
            );
            $prevHash = preg_match('/^[a-f0-9]{64}$/', (string) ($prev['event_hash'] ?? ''))
                ? (string) $prev['event_hash']
                : str_repeat('0', 64);
            $eventUuid = (string) ($data['event_uuid'] ?? self::uuidV4Auditoria());
            $fechaCdmx = (string) ($data['fecha_consulta'] ?? self::fechaCdmxMicrosegundos());
            $fechaUtc = (string) ($data['fecha_consulta_utc'] ?? self::fechaUtcMicrosegundos());
            $integrityPayload = [
                'event_uuid' => $eventUuid,
                'request_id' => $data['request_id'] ?? null,
                'usuario_id' => $data['usuario_id'] ?? null,
                'usuario' => $data['usuario'] ?? null,
                'accion' => $data['accion'] ?? null,
                'origen' => $data['origen'] ?? null,
                'documento_clave' => $data['documento_clave'] ?? null,
                'id_referencia' => $data['id_referencia'] ?? null,
                'id_operacion' => $data['id_operacion'] ?? null,
                'id_evidencia' => $data['id_evidencia'] ?? null,
                'exito' => !empty($data['exito']) ? 1 : 0,
                'http_status' => $data['http_status'] ?? null,
                'ip' => $data['ip'] ?? null,
                'session_hash' => $data['session_hash'] ?? null,
                'archivo_hash' => $data['archivo_hash'] ?? null,
                'payload_hash' => $data['payload_hash'] ?? null,
                'response_hash' => $data['response_hash'] ?? null,
                'payload_json_hash' => hash('sha256', (string) $payload),
                'auth_context_hash' => hash('sha256', (string) $auth),
                'network_context_hash' => hash('sha256', (string) $network),
                'metadata_hash' => hash('sha256', (string) $metadata),
                'fecha_consulta_cdmx' => $fechaCdmx,
                'fecha_consulta_utc' => $fechaUtc,
                'prev_hash' => $prevHash,
            ];
            $canonical = json_encode($integrityPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $hmacKey = trim((string) getenv('SPARTA_AUDIT_HMAC_KEY'));
            $eventHash = $hmacKey !== ''
                ? hash_hmac('sha256', (string) $canonical, $hmacKey)
                : hash('sha256', (string) $canonical);
            $integrityScheme = $hmacKey !== '' ? 'HMAC-SHA256-V1' : 'SHA256-CHAIN-V1';
            $db->CRUD(
                "INSERT INTO auditoria_accesos_documentos
                    (event_uuid, request_id, correlation_id, usuario_id, usuario, nombre_completo,
                     puesto, departamento, actor_tipo, documento_clave, documento_nombre,
                     id_referencia, accion, origen, exito, mensaje_error, ip, user_agent,
                     session_hash, request_method, request_uri, referer, archivo_nombre,
                     archivo_hash, id_operacion, id_evidencia, criterio_busqueda, http_status,
                     response_bytes, dispositivo_tipo, navegador, sistema_operativo,
                     payload_hash, response_hash, payload_json, auth_context_json, network_context_json,
                     metadata_json, prev_hash, event_hash, integrity_scheme,
                     fecha_consulta, fecha_consulta_utc)
                 VALUES
                    (:event_uuid, :request_id, :correlation_id, :usuario_id, :usuario, :nombre_completo,
                     :puesto, :departamento, :actor_tipo, :documento_clave, :documento_nombre,
                     :id_referencia, :accion, :origen, :exito, :mensaje_error, :ip, :user_agent,
                     :session_hash, :request_method, :request_uri, :referer, :archivo_nombre,
                     :archivo_hash, :id_operacion, :id_evidencia, :criterio_busqueda, :http_status,
                     :response_bytes, :dispositivo_tipo, :navegador, :sistema_operativo,
                     :payload_hash, :response_hash, :payload_json, :auth_context_json, :network_context_json,
                     :metadata_json, :prev_hash, :event_hash, :integrity_scheme,
                     :fecha_consulta, :fecha_consulta_utc)",
                [
                    'event_uuid' => $eventUuid,
                    'request_id' => mb_substr((string) ($data['request_id'] ?? ''), 0, 64) ?: null,
                    'correlation_id' => mb_substr((string) ($data['correlation_id'] ?? ''), 0, 64) ?: null,
                    'usuario_id' => !empty($data['usuario_id']) ? (int) $data['usuario_id'] : null,
                    'usuario' => mb_substr(trim((string) ($data['usuario'] ?? '')), 0, 191) ?: null,
                    'nombre_completo' => mb_substr(trim((string) ($data['nombre_completo'] ?? '')), 0, 255) ?: null,
                    'puesto' => mb_substr(trim((string) ($data['puesto'] ?? '')), 0, 191) ?: null,
                    'departamento' => mb_substr(trim((string) ($data['departamento'] ?? '')), 0, 191) ?: null,
                    'actor_tipo' => mb_substr(trim((string) ($data['actor_tipo'] ?? 'USUARIO_WEB')), 0, 30),
                    'documento_clave' => mb_substr(trim((string) ($data['documento_clave'] ?? '')), 0, 50) ?: null,
                    'documento_nombre' => mb_substr(trim((string) ($data['documento_nombre'] ?? '')), 0, 191) ?: null,
                    'id_referencia' => isset($data['id_referencia']) && $data['id_referencia'] !== ''
                        ? (int) $data['id_referencia'] : null,
                    'accion' => mb_substr(trim((string) ($data['accion'] ?? 'CONSULTA')), 0, 50),
                    'origen' => mb_substr(trim((string) ($data['origen'] ?? 'DESCONOCIDO')), 0, 50),
                    'exito' => !empty($data['exito']) ? 1 : 0,
                    'mensaje_error' => mb_substr(self::sanitizarTextoLibreAuditoria((string) ($data['mensaje_error'] ?? '')), 0, 1000) ?: null,
                    'ip' => mb_substr(trim((string) ($data['ip'] ?? '')), 0, 64) ?: null,
                    'user_agent' => mb_substr(trim((string) ($data['user_agent'] ?? '')), 0, 500) ?: null,
                    'session_hash' => preg_match('/^[a-f0-9]{64}$/', (string) ($data['session_hash'] ?? ''))
                        ? (string) $data['session_hash'] : null,
                    'request_method' => mb_substr(trim((string) ($data['request_method'] ?? '')), 0, 10) ?: null,
                    'request_uri' => mb_substr(self::sanitizarUriAuditoria((string) ($data['request_uri'] ?? '')), 0, 500) ?: null,
                    'referer' => mb_substr(self::sanitizarUriAuditoria((string) ($data['referer'] ?? '')), 0, 500) ?: null,
                    'archivo_nombre' => mb_substr(trim((string) ($data['archivo_nombre'] ?? '')), 0, 255) ?: null,
                    'archivo_hash' => preg_match('/^[a-f0-9]{64}$/', (string) ($data['archivo_hash'] ?? ''))
                        ? (string) $data['archivo_hash'] : null,
                    'id_operacion' => !empty($data['id_operacion']) ? (int) $data['id_operacion'] : null,
                    'id_evidencia' => !empty($data['id_evidencia']) ? (int) $data['id_evidencia'] : null,
                    'criterio_busqueda' => mb_substr(self::sanitizarTextoLibreAuditoria((string) ($data['criterio_busqueda'] ?? '')), 0, 1000) ?: null,
                    'http_status' => isset($data['http_status']) ? (int) $data['http_status'] : null,
                    'response_bytes' => isset($data['response_bytes']) ? max(0, (int) $data['response_bytes']) : null,
                    'dispositivo_tipo' => mb_substr((string) ($data['dispositivo_tipo'] ?? ''), 0, 30) ?: null,
                    'navegador' => mb_substr((string) ($data['navegador'] ?? ''), 0, 100) ?: null,
                    'sistema_operativo' => mb_substr((string) ($data['sistema_operativo'] ?? ''), 0, 100) ?: null,
                    'payload_hash' => preg_match('/^[a-f0-9]{64}$/', (string) ($data['payload_hash'] ?? ''))
                        ? (string) $data['payload_hash'] : null,
                    'response_hash' => preg_match('/^[a-f0-9]{64}$/', (string) ($data['response_hash'] ?? ''))
                        ? (string) $data['response_hash'] : null,
                    'payload_json' => $payload,
                    'auth_context_json' => $auth,
                    'network_context_json' => $network,
                    'metadata_json' => $metadata,
                    'prev_hash' => $prevHash,
                    'event_hash' => $eventHash,
                    'integrity_scheme' => $integrityScheme,
                    'fecha_consulta' => $fechaCdmx,
                    'fecha_consulta_utc' => $fechaUtc,
                ]
            );
            return true;
        } catch (\Throwable $e) {
            error_log('EstadoCuenta::registrarAuditoriaAccesoDocumento -> ' . $e->getMessage());
            return false;
        }
    }

    private static function asegurarAuditoriaAccesosDocumentos(Database $db): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS auditoria_accesos_documentos (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                event_uuid CHAR(36) NULL,
                request_id VARCHAR(64) NULL,
                correlation_id VARCHAR(64) NULL,
                usuario_id INT NULL,
                usuario VARCHAR(191) NULL,
                nombre_completo VARCHAR(255) NULL,
                puesto VARCHAR(191) NULL,
                departamento VARCHAR(191) NULL,
                actor_tipo VARCHAR(30) NOT NULL,
                documento_clave VARCHAR(50) NULL,
                documento_nombre VARCHAR(191) NULL,
                id_referencia BIGINT NULL,
                accion VARCHAR(50) NOT NULL,
                origen VARCHAR(50) NOT NULL,
                exito TINYINT(1) NOT NULL DEFAULT 0,
                mensaje_error VARCHAR(1000) NULL,
                ip VARCHAR(64) NULL,
                user_agent VARCHAR(500) NULL,
                session_hash CHAR(64) NULL,
                request_method VARCHAR(10) NULL,
                request_uri VARCHAR(500) NULL,
                referer VARCHAR(500) NULL,
                archivo_nombre VARCHAR(255) NULL,
                archivo_hash CHAR(64) NULL,
                id_operacion BIGINT NULL,
                id_evidencia BIGINT NULL,
                criterio_busqueda VARCHAR(1000) NULL,
                http_status SMALLINT UNSIGNED NULL,
                response_bytes BIGINT UNSIGNED NULL,
                dispositivo_tipo VARCHAR(30) NULL,
                navegador VARCHAR(100) NULL,
                sistema_operativo VARCHAR(100) NULL,
                payload_hash CHAR(64) NULL,
                response_hash CHAR(64) NULL,
                payload_json MEDIUMTEXT NULL,
                auth_context_json MEDIUMTEXT NULL,
                network_context_json MEDIUMTEXT NULL,
                metadata_json MEDIUMTEXT NULL,
                prev_hash CHAR(64) NULL,
                event_hash CHAR(64) NULL,
                integrity_scheme VARCHAR(30) NULL,
                fecha_consulta DATETIME(6) NOT NULL,
                fecha_consulta_utc DATETIME(6) NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_aad_event_uuid (event_uuid),
                KEY idx_aad_fecha (fecha_consulta),
                KEY idx_aad_fecha_utc (fecha_consulta_utc),
                KEY idx_aad_usuario (usuario_id, fecha_consulta),
                KEY idx_aad_referencia (id_referencia, documento_clave, fecha_consulta),
                KEY idx_aad_accion (accion, origen, fecha_consulta),
                KEY idx_aad_request (request_id),
                KEY idx_aad_operacion (id_operacion, id_evidencia)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        self::asegurarColumnasForensesAuditoria($db);
        self::asegurarInmutabilidadAuditoria($db);
        $ready = true;
    }

    /**
     * Completa la evidencia técnica del request sin conservar secretos,
     * cookies, tokens, contraseñas ni contenido documental.
     */
    private static function completarContextoForense(array $data): array
    {
        $requestId = trim((string) ($_SERVER['SPARTA_REQUEST_ID'] ?? $_SERVER['HTTP_X_REQUEST_ID'] ?? ''));
        if ($requestId === '' || strlen($requestId) > 64) {
            $requestId = self::uuidV4Auditoria();
            $_SERVER['SPARTA_REQUEST_ID'] = $requestId;
        }
        $correlationId = trim((string) ($_SERVER['HTTP_X_CORRELATION_ID'] ?? $requestId));
        if ($correlationId === '' || strlen($correlationId) > 64) {
            $correlationId = $requestId;
        }

        $userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        [$dispositivo, $navegador, $sistema] = self::detectarClienteAuditoria($userAgent);
        $sessionId = session_id();
        $modulos = array_values(array_unique(array_map('intval', (array) ($_SESSION['modulos'] ?? []))));
        sort($modulos, SORT_NUMERIC);

        $payload = $data['request_payload'] ?? [
            'query' => $_GET ?? [],
            'form' => $_POST ?? [],
        ];
        $payloadSeguro = self::sanitizarDatoAuditoria($payload);
        $payloadJson = json_encode($payloadSeguro, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $responseHash = $data['response_hash'] ?? null;
        if ((!is_string($responseHash) || !preg_match('/^[a-f0-9]{64}$/', $responseHash))
            && array_key_exists('response_payload', $data)) {
            $responseCanonical = json_encode(
                $data['response_payload'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION
            );
            $responseHash = $responseCanonical === false ? null : hash('sha256', $responseCanonical);
        }
        $metadataBase = [
            'php_sapi' => PHP_SAPI,
            'proceso_id' => function_exists('getmypid') ? getmypid() : null,
            'memoria_bytes' => memory_get_usage(true),
            'fetch_dest' => (string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? ''),
            'fetch_mode' => (string) ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? ''),
            'fetch_site' => (string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''),
            'ajax' => strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest',
            'release_sha' => mb_substr(trim((string) (getenv('SPARTA_RELEASE_SHA') ?: getenv('GIT_COMMIT') ?: '')), 0, 64),
            'app_env' => mb_substr(trim((string) (getenv('APP_ENV') ?: getenv('SPARTA_ENV') ?: '')), 0, 30),
            'server_node_hash' => hash('sha256', (string) ($_SERVER['SERVER_NAME'] ?? php_uname('n'))),
            'zona_horaria_servidor' => date_default_timezone_get(),
            'zona_horaria_auditoria' => 'America/Mexico_City',
        ];
        $fechasAuditoria = self::fechasAuditoria();
        $ubicacionAuditoria = self::obtenerUbicacionAuditoria();

        $defaults = [
            'event_uuid' => self::uuidV4Auditoria(),
            'request_id' => $requestId,
            'correlation_id' => $correlationId,
            'usuario_id' => (int) ($_SESSION['usuario_id'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? 0),
            'usuario' => (string) ($_SESSION['usuario'] ?? $_SESSION['username'] ?? 'NO_AUTENTICADO'),
            'nombre_completo' => (string) ($_SESSION['usuario_nombre'] ?? $_SESSION['nombre_usuario'] ?? $_SESSION['nombre'] ?? ''),
            'puesto' => (string) ($_SESSION['nombre_puesto'] ?? ''),
            'departamento' => (string) ($_SESSION['departamento'] ?? ''),
            'actor_tipo' => !empty($_SESSION['login']) ? 'USUARIO_WEB' : 'NO_AUTENTICADO',
            'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent' => $userAgent,
            'session_hash' => $sessionId !== '' ? hash('sha256', $sessionId) : null,
            'request_method' => (string) ($_SERVER['REQUEST_METHOD'] ?? (PHP_SAPI === 'cli' ? 'CLI' : '')),
            'request_uri' => (string) ($_SERVER['REQUEST_URI'] ?? 'CLI'),
            'referer' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
            'http_status' => http_response_code() ?: 200,
            'dispositivo_tipo' => $dispositivo,
            'navegador' => $navegador,
            'sistema_operativo' => $sistema,
            'request_payload' => $payloadSeguro,
            'payload_hash' => hash('sha256', (string) $payloadJson),
            'response_hash' => $responseHash,
            'auth_context' => [
                'login_activo' => !empty($_SESSION['login']),
                'usuario_id' => (int) ($_SESSION['usuario_id'] ?? 0),
                'session_version' => (int) ($_SESSION['session_version'] ?? 0),
                'puesto_id' => (int) ($_SESSION['id_puesto'] ?? $_SESSION['nivel_puesto'] ?? 0),
                'puesto_nombre' => (string) ($_SESSION['nombre_puesto'] ?? ''),
                'departamento_id' => (int) ($_SESSION['departamento'] ?? 0),
                'modulos_permisos' => $modulos,
                'mfa_documentos_sensibles_vigente' => (int) ($_SESSION['rrhh_documentos_sensibles_totp_until'] ?? 0) >= time(),
                'mfa_salario_vigente' => (int) ($_SESSION['rrhh_salario_sensible_totp_until'] ?? 0) >= time(),
            ],
            'network_context' => [
                'remote_addr' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                'remote_port' => (string) ($_SERVER['REMOTE_PORT'] ?? ''),
                'x_forwarded_for' => (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''),
                'x_real_ip' => (string) ($_SERVER['HTTP_X_REAL_IP'] ?? ''),
                'cf_connecting_ip' => (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''),
                'forwarded_proto' => (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''),
                'https' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
                'host' => (string) ($_SERVER['HTTP_HOST'] ?? ''),
                'server_addr' => (string) ($_SERVER['SERVER_ADDR'] ?? ''),
                'server_name' => (string) ($_SERVER['SERVER_NAME'] ?? ''),
                'accept_language' => (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''),
                'sec_ch_ua' => (string) ($_SERVER['HTTP_SEC_CH_UA'] ?? ''),
                'sec_ch_ua_mobile' => (string) ($_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? ''),
                'sec_ch_ua_platform' => (string) ($_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? ''),
                'ubicacion_aproximada' => $ubicacionAuditoria,
            ],
            'metadata' => $metadataBase,
            'fecha_consulta' => $fechasAuditoria['cdmx'],
            'fecha_consulta_utc' => $fechasAuditoria['utc'],
        ];

        $metadataExtra = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
        $authExtra = is_array($data['auth_context'] ?? null) ? $data['auth_context'] : [];
        $networkExtra = is_array($data['network_context'] ?? null) ? $data['network_context'] : [];
        $salida = array_replace($defaults, $data);
        $salida['metadata'] = array_replace($metadataBase, $metadataExtra);
        $salida['auth_context'] = array_replace($defaults['auth_context'], $authExtra);
        $salida['network_context'] = array_replace($defaults['network_context'], $networkExtra);
        // Las horas forenses nunca pueden ser sustituidas por la zona horaria del
        // servidor ni por valores enviados por el cliente.
        $salida['fecha_consulta'] = $fechasAuditoria['cdmx'];
        $salida['fecha_consulta_utc'] = $fechasAuditoria['utc'];
        return $salida;
    }

    /** Punto único para auditar cualquier búsqueda, lectura o intento relacionado con factura. */
    public static function registrarEventoFactura(string $accion, ?int $idCredito = null, array $contexto = []): bool
    {
        return self::registrarAuditoriaAccesoDocumento(array_replace([
            'documento_clave' => 'FACTURA',
            'documento_nombre' => 'Factura de crédito / motocicleta',
            'id_referencia' => $idCredito,
            'accion' => $accion,
            'origen' => 'FACTURA',
            'exito' => 0,
        ], $contexto));
    }

    private static function sanitizarDatoAuditoria($valor, string $clave = '')
    {
        $claveNormalizada = strtolower($clave);
        if ($claveNormalizada !== '' && preg_match(
            '/(?:password|passwd|contrasena|contraseña|secret|token|authorization|cookie|session_id|api[_-]?key|private[_-]?key|contenido|base64|binary|blob|ruta|path|url|uri)/i',
            $claveNormalizada
        )) {
            return '[REDACTADO]';
        }
        if (is_array($valor)) {
            $out = [];
            $limite = 0;
            foreach ($valor as $k => $v) {
                if (++$limite > 200) {
                    $out['_truncado'] = true;
                    break;
                }
                $out[$k] = self::sanitizarDatoAuditoria($v, (string) $k);
            }
            return $out;
        }
        if (is_object($valor)) {
            return self::sanitizarDatoAuditoria((array) $valor, $clave);
        }
        if (is_string($valor)) {
            return mb_substr(self::sanitizarTextoLibreAuditoria($valor), 0, 2000);
        }
        return is_scalar($valor) || $valor === null ? $valor : gettype($valor);
    }

    private static function jsonSeguroAuditoria($valor, int $max): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        $json = json_encode(self::sanitizarDatoAuditoria($valor), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json === false ? null : mb_substr($json, 0, $max);
    }

    private static function sanitizarUriAuditoria(string $uri): string
    {
        $uri = trim($uri);
        if ($uri === '') {
            return '';
        }
        return preg_replace_callback(
            '/([?&](?:vt|token|access_token|authorization|key|secret|signature)=)[^&#]*/i',
            static fn(array $m): string => $m[1] . '[REDACTADO]',
            $uri
        ) ?? '';
    }

    /** En texto libre conserva la evidencia descriptiva, pero elimina secretos reutilizables. */
    private static function sanitizarTextoLibreAuditoria(string $texto): string
    {
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', trim($texto)) ?? '';
        $texto = preg_replace('/\bBearer\s+[A-Za-z0-9._~+\/-]+=*/i', 'Bearer [REDACTADO]', $texto) ?? $texto;
        $texto = preg_replace(
            '/\b(password|passwd|contrasena|contraseña|secret|token|authorization|cookie|session[_-]?id|api[_-]?key|private[_-]?key)\s*[:=]\s*[^\s,;&]+/iu',
            '$1=[REDACTADO]',
            $texto
        ) ?? $texto;
        $texto = preg_replace('/\beyJ[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}\b/', '[JWT_REDACTADO]', $texto) ?? $texto;
        return $texto;
    }

    /** @return array{0:string,1:string,2:string} */
    private static function detectarClienteAuditoria(string $ua): array
    {
        $dispositivo = preg_match('/mobile|android|iphone|ipad/i', $ua) ? 'MOVIL' : 'ESCRITORIO';
        if (preg_match('/bot|crawler|spider/i', $ua)) {
            $dispositivo = 'AUTOMATIZADO';
        }
        $navegador = 'DESCONOCIDO';
        foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Chrome' => 'Chrome', 'Firefox' => 'Firefox', 'Safari' => 'Safari'] as $needle => $label) {
            if (stripos($ua, $needle) !== false) {
                $navegador = $label;
                break;
            }
        }
        $sistema = 'DESCONOCIDO';
        foreach (['Windows NT' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iPadOS', 'Mac OS X' => 'macOS', 'Linux' => 'Linux'] as $needle => $label) {
            if (stripos($ua, $needle) !== false) {
                $sistema = $label;
                break;
            }
        }
        return [$dispositivo, $navegador, $sistema];
    }

    private static function uuidV4Auditoria(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private static function fechaUtcMicrosegundos(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');
    }

    private static function fechaCdmxMicrosegundos(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('America/Mexico_City')))
            ->format('Y-m-d H:i:s.u');
    }

    /**
     * Genera ambos sellos desde el mismo instante para que CDMX y UTC sean
     * matematicamente correlacionables aunque el servidor tenga otra zona.
     *
     * @return array{cdmx:string,utc:string}
     */
    private static function fechasAuditoria(): array
    {
        $utc = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        return [
            'cdmx' => $utc->setTimezone(new \DateTimeZone('America/Mexico_City'))->format('Y-m-d H:i:s.u'),
            'utc' => $utc->format('Y-m-d H:i:s.u'),
        ];
    }

    /**
     * Evidencia geografica disponible en la red o declarada por el dispositivo.
     * No se consulta un tercero y nunca se presenta como ubicacion fisica probada.
     */
    private static function obtenerUbicacionAuditoria(): array
    {
        $primero = static function (array $claves): string {
            foreach ($claves as $clave) {
                $valor = trim((string) ($_SERVER[$clave] ?? ''));
                if ($valor !== '') {
                    return mb_substr($valor, 0, 191);
                }
            }
            return '';
        };
        $numero = static function (array $claves, float $min, float $max) use ($primero): ?float {
            $valor = str_replace(',', '.', $primero($claves));
            if ($valor === '' || !is_numeric($valor)) {
                return null;
            }
            $n = (float) $valor;
            return $n >= $min && $n <= $max ? $n : null;
        };

        $latitud = $numero(['HTTP_X_SPARTA_GEO_LATITUDE', 'HTTP_X_GEO_LATITUDE'], -90.0, 90.0);
        $longitud = $numero(['HTTP_X_SPARTA_GEO_LONGITUDE', 'HTTP_X_GEO_LONGITUDE'], -180.0, 180.0);
        $precision = $numero(['HTTP_X_SPARTA_GEO_ACCURACY'], 0.0, 1000000.0);
        $coordenadas = $latitud !== null && $longitud !== null;
        $pais = $primero(['HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_VERCEL_IP_COUNTRY']);
        $region = $primero(['HTTP_X_REGION', 'HTTP_X_VERCEL_IP_COUNTRY_REGION']);
        $ciudad = $primero(['HTTP_X_CITY', 'HTTP_X_VERCEL_IP_CITY']);
        $codigoPostal = $primero(['HTTP_X_POSTAL_CODE', 'HTTP_X_VERCEL_IP_POSTAL_CODE']);

        return [
            'disponible' => $coordenadas || $pais !== '' || $region !== '' || $ciudad !== '',
            'fuente' => $coordenadas ? 'DISPOSITIVO_DECLARADO' : 'RED_PROXY_APROXIMADA',
            'nivel_confianza' => $coordenadas ? 'NO_VERIFICADA' : 'APROXIMADA',
            'latitud' => $coordenadas ? $latitud : null,
            'longitud' => $coordenadas ? $longitud : null,
            'precision_metros' => $coordenadas ? $precision : null,
            'capturada_en_dispositivo' => $coordenadas
                ? $primero(['HTTP_X_SPARTA_GEO_CAPTURED_AT']) : null,
            'pais_codigo' => $pais !== '' ? strtoupper($pais) : null,
            'region' => $region !== '' ? $region : null,
            'ciudad' => $ciudad !== '' ? $ciudad : null,
            'codigo_postal' => $codigoPostal !== '' ? $codigoPostal : null,
        ];
    }

    private static function asegurarColumnasForensesAuditoria(Database $db): void
    {
        $columnas = [
            'event_uuid' => 'CHAR(36) NULL', 'request_id' => 'VARCHAR(64) NULL',
            'correlation_id' => 'VARCHAR(64) NULL', 'nombre_completo' => 'VARCHAR(255) NULL',
            'puesto' => 'VARCHAR(191) NULL', 'departamento' => 'VARCHAR(191) NULL',
            'id_operacion' => 'BIGINT NULL', 'id_evidencia' => 'BIGINT NULL',
            'criterio_busqueda' => 'VARCHAR(1000) NULL', 'http_status' => 'SMALLINT UNSIGNED NULL',
            'response_bytes' => 'BIGINT UNSIGNED NULL', 'dispositivo_tipo' => 'VARCHAR(30) NULL',
            'navegador' => 'VARCHAR(100) NULL', 'sistema_operativo' => 'VARCHAR(100) NULL',
            'payload_hash' => 'CHAR(64) NULL', 'payload_json' => 'MEDIUMTEXT NULL',
            'response_hash' => 'CHAR(64) NULL',
            'auth_context_json' => 'MEDIUMTEXT NULL', 'network_context_json' => 'MEDIUMTEXT NULL',
            'prev_hash' => 'CHAR(64) NULL', 'event_hash' => 'CHAR(64) NULL',
            'integrity_scheme' => 'VARCHAR(30) NULL', 'fecha_consulta_utc' => 'DATETIME(6) NULL',
        ];
        foreach ($columnas as $nombre => $definicion) {
            $existe = $db->queryOne(
                'SELECT 1 AS existe FROM information_schema.COLUMNS '
                . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabla AND COLUMN_NAME = :columna LIMIT 1',
                ['tabla' => 'auditoria_accesos_documentos', 'columna' => $nombre]
            );
            if (!$existe) {
                $db->CRUD("ALTER TABLE auditoria_accesos_documentos ADD COLUMN `{$nombre}` {$definicion}");
            }
        }
        try {
            $precisionLocal = $db->queryOne(
                'SELECT DATETIME_PRECISION AS precision_fecha FROM information_schema.COLUMNS '
                . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabla '
                . 'AND COLUMN_NAME = :columna LIMIT 1',
                ['tabla' => 'auditoria_accesos_documentos', 'columna' => 'fecha_consulta']
            );
            if ((int) ($precisionLocal['precision_fecha'] ?? 0) !== 6) {
                $db->CRUD(
                    'ALTER TABLE auditoria_accesos_documentos '
                    . 'MODIFY COLUMN fecha_consulta DATETIME(6) NOT NULL'
                );
            }
        } catch (\Throwable $e) {
            error_log('No se pudo ampliar precision de fecha CDMX en auditoria: ' . $e->getMessage());
        }
    }

    /** Impide cambios accidentales o desde la aplicación; la administración DBA conserva control de contingencia. */
    private static function asegurarInmutabilidadAuditoria(Database $db): void
    {
        foreach (['UPDATE' => 'bu_aad_append_only', 'DELETE' => 'bd_aad_append_only'] as $evento => $trigger) {
            try {
                $existe = $db->queryOne(
                    'SELECT 1 AS existe FROM information_schema.TRIGGERS '
                    . 'WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = :nombre LIMIT 1',
                    ['nombre' => $trigger]
                );
                if (!$existe) {
                    $db->CRUD(
                        "CREATE TRIGGER `{$trigger}` BEFORE {$evento} ON auditoria_accesos_documentos "
                        . "FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bitacora forense append-only'"
                    );
                }
            } catch (\Throwable $e) {
                error_log('No se pudo activar trigger append-only ' . $trigger . ': ' . $e->getMessage());
            }
        }
    }

    public static function getPorNombreEstadoCuenta()
    {
        // Cabecera JSON
        header('Content-Type: application/json; charset=utf-8');

        try {
            $db = new Database();
            $predUn = UsuarioFantasmaReporteria::sqlPredicadoExcluirUserNameSinAlias();
            $r = $db->queryAll(
                "SELECT
                        id,
                        CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom) AS nombre_completo
                    FROM persona
                    WHERE CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom) LIKE '%jona%'
                      AND estatus = 'Activo'
                      AND ({$predUn})
                    ORDER BY nombres, apellidop
                    LIMIT 10
            ");
            $datos = is_array($r) ? $r : [];

            // echo JSON puro y nada más
            echo json_encode([
                "success" => true,
                "mensaje" => "Departamentos encontrados.",
                "datos" => $datos
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al procesar la solicitud.",
                "datos" => [],
                "error" => $e->getMessage()
            ]);
        }

        exit; // <- Muy importante: evita que se imprima algo extra
    }

    public static function insertNotas($data)
    {
        // 🔹 Escapamos valores
        $id_credito = addslashes($data['id_credito']);
        $nota = addslashes($data['nota']);
        $usuario = addslashes($data['usuario']);
        $usuario_id = addslashes($data['usuario_id']);


        try {
            $db = new Database();

            // 1️⃣ Ejecutamos INSERT con queryOne() aunque no devuelve filas
            $db->queryOne("
            INSERT INTO notas_credito
            (id_nota, id_credito, nota, id_usuario, usuario, created_at)
            VALUES(DEFAULT, $id_credito, '$nota', '$usuario_id','$usuario', DEFAULT)
            ");


            // 2️⃣ Obtenemos el ID insertado con queryOne()
            $result = $db->queryOne("SELECT LAST_INSERT_ID() AS id");


            return self::resultado(true, 'Nota agregada correctamente.', $result);

        } catch (\Exception $e) {
            return self::resultado(false, 'Error al agregar nota.', null, $e->getMessage());
        }
    }

    public static function getNotasCredito($idCredito)
    {

        $query = <<<SQL
        SELECT
            id_nota,
            id_credito,
            nota,
            usuario,
            created_at
        FROM notas_credito
        WHERE id_credito = :id_credito
        ORDER BY created_at DESC
    SQL;

        try {
            $db = new Database();
            $r = $db->queryAll($query, ['id_credito' => $idCredito]);

            return self::resultado(true, 'Notas encontradas.', $r);

        } catch (\Exception $e) {
            return self::resultado(
                false,
                'Error al obtener notas del crédito.',
                [],
                $e->getMessage()
            );
        }
    }

    public static function getTiposContacto()
    {
        $query = "SELECT id, nombre FROM cat_tipo_contacto ORDER BY nombre";

        try {
            $db = new Database();
            $r = $db->queryAll($query);
            return self::resultado(true, 'Tipos de contacto', $r);

        } catch (\Exception $e) {
            return self::resultado(false, 'Error al obtener tipos', [], $e->getMessage());
        }
    }

    public static function getResultadosContacto($tipoContactoId)
    {
        $query = "
        SELECT id, nombre
        FROM cat_resultado_contacto
        WHERE tipo_contacto_id = :tipo_contacto_id
        ORDER BY nombre
    ";

        try {
            $db = new Database();
            $r = $db->queryAll($query, ['tipo_contacto_id' => $tipoContactoId]);
            return self::resultado(true, 'Resultados de contacto', $r);

        } catch (\Exception $e) {
            return self::resultado(false, 'Error resultados contacto', [], $e->getMessage());
        }
    }

    public static function getDictamenes($resultadoContactoId)
    {
        $query = "
        SELECT id, nombre
        FROM cat_dictamen
        WHERE resultado_contacto_id = :resultado_contacto_id
        ORDER BY nombre
    ";

        try {
            $db = new Database();
            $r = $db->queryAll($query, ['resultado_contacto_id' => $resultadoContactoId]);
            return self::resultado(true, 'Dictámenes', $r);

        } catch (\Exception $e) {
            return self::resultado(false, 'Error dictámenes', [], $e->getMessage());
        }
    }

    public static function getMotivosNoPago()
    {
        $query = "
        SELECT
            m.id,
            CONCAT(t.nombre, ' - ', m.descripcion) AS descripcion
        FROM cat_motivo_no_pago m
        JOIN cat_motivo_no_pago_tipo t ON t.id = m.tipo_id
        ORDER BY t.nombre, m.descripcion
    ";

        try {
            $db = new Database();
            $r = $db->queryAll($query);
            return self::resultado(true, 'Motivos no pago', $r);

        } catch (\Exception $e) {
            return self::resultado(false, 'Error motivos no pago', [], $e->getMessage());
        }
    }

    public static function getPlataformas()
    {
        $query = "SELECT id, nombre FROM cat_plataforma ORDER BY nombre";

        try {
            $db = new Database();
            $r = $db->queryAll($query);
            return self::resultado(true, 'Plataformas', $r);

        } catch (\Exception $e) {
            return self::resultado(false, 'Error plataformas', [], $e->getMessage());
        }
    }

    public static function getTiposMotivoNoPago()
    {
        $query = "
        SELECT id, nombre
        FROM cat_motivo_no_pago_tipo
        ORDER BY nombre
    ";

        try {
            $db = new Database();
            $r = $db->queryAll($query);
            return self::resultado(true, 'Tipos motivo no pago', $r);

        } catch (\Exception $e) {
            return self::resultado(false, 'Error tipos motivo', [], $e->getMessage());
        }
    }

    public static function getMotivosNoPagoPorTipo($tipoId)
    {
        $query = "
        SELECT id, descripcion
        FROM cat_motivo_no_pago
        WHERE tipo_id = :tipo_id
        ORDER BY descripcion
    ";

        try {
            $db = new Database();
            $r = $db->queryAll($query, ['tipo_id' => $tipoId]);
            return self::resultado(true, 'Motivos no pago', $r);

        } catch (\Exception $e) {
            return self::resultado(false, 'Error motivos', [], $e->getMessage());
        }
    }

    /**
     * Opciones "Llamada a" sin consultar maxi: usa la fila de referencias ya cargada en la vista + celular del API + historial local.
     *
     * @param array<string, mixed> $row Fila de getConsultaReferenciasEstadoCuenta (datos[0]).
     * @return array<int, array{value:string, label:string, telefono:string, nombre:string, parentesco:string}>
     */
    public static function construirOpcionesContactoDictamenParaPreload($idCredito, array $row, $celularTitular)
    {
        $id = (int)$idCredito;
        if ($id <= 0) {
            return [];
        }
        $telTitular = trim((string)$celularTitular);
        $nombreCliente = trim((string)($row['nombre_completo'] ?? ''));

        $opciones = [];
        $opciones[] = [
            'value' => 'cliente',
            'label' => 'Cliente (titular)',
            'telefono' => $telTitular,
            'nombre' => $nombreCliente,
            'parentesco' => '',
        ];
        for ($i = 1; $i <= 3; $i++) {
            $nk = 'nombre_completo_referencia' . $i;
            $tk = 'telefono_referencia' . $i;
            $nom = trim((string)($row[$nk] ?? ''));
            if ($nom === '') {
                continue;
            }
            $opciones[] = [
                'value' => 'referencia_' . $i,
                'label' => 'Referencia ' . $i,
                'telefono' => trim((string)($row[$tk] ?? '')),
                'nombre' => $nom,
                'parentesco' => 'Referencia',
            ];
        }
        foreach (self::listarContactosOtrosHistorialDictamenLlamada($id) as $ex) {
            $eid = (int)($ex['id'] ?? 0);
            if ($eid <= 0) {
                continue;
            }
            $opciones[] = [
                'value' => 'prev:' . $eid,
                'label' => 'Otro guardado: ' . trim((string)($ex['nombre'] ?? '')),
                'telefono' => trim((string)($ex['telefono'] ?? '')),
                'nombre' => trim((string)($ex['nombre'] ?? '')),
                'parentesco' => trim((string)($ex['parentesco'] ?? '')),
            ];
        }
        $opciones[] = [
            'value' => 'otros',
            'label' => 'Otros (nuevo contacto)',
            'telefono' => '',
            'nombre' => '',
            'parentesco' => '',
        ];
        return $opciones;
    }

    /**
     * Contactos "Otros" ya usados en dictámenes previos del mismo crédito (una fila representativa por combinación).
     *
     * @return array<int, array{id:int, telefono:string, nombre:string, parentesco:string}>
     */
    public static function listarContactosOtrosHistorialDictamenLlamada($idCredito)
    {
        try {
            $db = new Database();
            $id = (int)$idCredito;
            $sql = "
                SELECT dl.id,
                       dl.llamada_telefono AS telefono,
                       dl.llamada_nombre_persona AS nombre,
                       dl.llamada_parentesco AS parentesco
                FROM __SPARTA_SECRET_REDACTED__.dictamen_llamada dl
                INNER JOIN (
                    SELECT MAX(id) AS max_id
                    FROM __SPARTA_SECRET_REDACTED__.dictamen_llamada
                    WHERE id_credito = :id_credito
                      AND llamada_origen IN ('otros', 'extra')
                      AND COALESCE(TRIM(llamada_telefono), '') <> ''
                      AND COALESCE(TRIM(llamada_nombre_persona), '') <> ''
                    GROUP BY
                        TRIM(llamada_telefono),
                        TRIM(llamada_nombre_persona),
                        COALESCE(TRIM(llamada_parentesco), '')
                ) t ON dl.id = t.max_id
                ORDER BY dl.id DESC
            ";
            $rows = $db->queryAll($sql, ['id_credito' => $id]);
            return is_array($rows) ? $rows : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Datos de contacto de una fila dictamen_llamada (mismo crédito).
     */
    public static function obtenerSnapshotContactoDictamenLlamada($idDictamen, $idCredito)
    {
        try {
            $db = new Database();
            return $db->queryOne(
                'SELECT id_credito, llamada_telefono, llamada_nombre_persona, llamada_parentesco
                 FROM __SPARTA_SECRET_REDACTED__.dictamen_llamada
                 WHERE id = :id AND id_credito = :idc
                 LIMIT 1',
                ['id' => (int)$idDictamen, 'idc' => (int)$idCredito]
            );
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Opciones para el modal Dictaminar llamada: titular, referencias (__SPARTA_SECRET_REDACTED__), historial otros y "Otros".
     */
    public static function getOpcionesContactoDictamenLlamada($idCredito)
    {
        try {
            $id = (int)$idCredito;
            if ($id <= 0) {
                return self::resultado(false, 'id_credito requerido', []);
            }
            $refRes = EmpresasDAO::getConsultaReferenciasEstadoCuenta($idCredito);
            $row = [];
            if (!empty($refRes['success']) && !empty($refRes['datos'][0]) && is_array($refRes['datos'][0])) {
                $row = $refRes['datos'][0];
            }
            $telTitular = '';
            $telRes = EmpresasDAO::getTelefonoTitularCredito($idCredito);
            if (!empty($telRes['success']) && array_key_exists('datos', $telRes)) {
                $telTitular = trim((string)$telRes['datos']);
            }
            if ($telTitular === '') {
                $telSm = EmpresasDAO::getCelularCreditoSegundometro($idCredito);
                if (!empty($telSm['success']) && array_key_exists('datos', $telSm)) {
                    $telTitular = trim((string)$telSm['datos']);
                }
            }
            $nombreCliente = trim((string)($row['nombre_completo'] ?? ''));

            $opciones = [];
            $opciones[] = [
                'value' => 'cliente',
                'label' => 'Cliente (titular)',
                'telefono' => $telTitular,
                'nombre' => $nombreCliente,
                'parentesco' => '',
            ];
            for ($i = 1; $i <= 3; $i++) {
                $nk = 'nombre_completo_referencia' . $i;
                $tk = 'telefono_referencia' . $i;
                $nom = trim((string)($row[$nk] ?? ''));
                if ($nom === '') {
                    continue;
                }
                $opciones[] = [
                    'value' => 'referencia_' . $i,
                    'label' => 'Referencia ' . $i,
                    'telefono' => trim((string)($row[$tk] ?? '')),
                    'nombre' => $nom,
                    'parentesco' => 'Referencia',
                ];
            }
            foreach (self::listarContactosOtrosHistorialDictamenLlamada($id) as $ex) {
                $eid = (int)($ex['id'] ?? 0);
                if ($eid <= 0) {
                    continue;
                }
                $opciones[] = [
                    'value' => 'prev:' . $eid,
                    'label' => 'Otro guardado: ' . trim((string)($ex['nombre'] ?? '')),
                    'telefono' => trim((string)($ex['telefono'] ?? '')),
                    'nombre' => trim((string)($ex['nombre'] ?? '')),
                    'parentesco' => trim((string)($ex['parentesco'] ?? '')),
                ];
            }
            $opciones[] = [
                'value' => 'otros',
                'label' => 'Otros (nuevo contacto)',
                'telefono' => '',
                'nombre' => '',
                'parentesco' => '',
            ];
            return self::resultado(true, 'Opciones de contacto', $opciones);
        } catch (\Exception $e) {
            return self::resultado(false, 'Error al armar contactos', [], $e->getMessage());
        }
    }

    public static function insertDictamenLlamada($data)
    {
        try {

            $db = new Database();

            $id_credito            = (int)$data['id_credito'];
            $tipo_contacto_id      = (int)$data['tipo_contacto_id'];
            $resultado_contacto_id = (int)$data['resultado_contacto_id'];
            $dictamen_id           = (int)$data['dictamen_id'];

            $motivo_no_pago_id = $data['motivo_no_pago_id']
                ? (int)$data['motivo_no_pago_id']
                : 'NULL';

            $plataforma_id = (int)$data['plataforma_id'];

            $fuente_ingresos = addslashes($data['fuente_ingresos']);
            $comentarios     = addslashes($data['comentarios']);

            $llamada_origen = addslashes(trim((string)($data['llamada_origen'] ?? '')));
            $llamada_telefono = addslashes(trim((string)($data['llamada_telefono'] ?? '')));
            $llamada_nombre = addslashes(trim((string)($data['llamada_nombre_persona'] ?? '')));
            $llamada_parentesco = trim((string)($data['llamada_parentesco'] ?? ''));
            $llamada_parentesco_sql = $llamada_parentesco !== ''
                ? ("'" . addslashes($llamada_parentesco) . "'")
                : 'NULL';

            // 👇 CAMPOS AUTOMÁTICOS
            $fecha_gestion = date('Y-m-d');
            $hora_gestion  = date('H:i:s');
            $agente        = addslashes($data['usuario_id']);

            $db->queryOne("
            INSERT INTO __SPARTA_SECRET_REDACTED__.dictamen_llamada (
                id_credito,
                tipo_contacto_id,
                resultado_contacto_id,
                dictamen_id,
                motivo_no_pago_id,
                plataforma_id,
                fuente_ingresos,
                fecha_gestion,
                hora_gestion,
                agente,
                comentarios,
                llamada_origen,
                llamada_telefono,
                llamada_nombre_persona,
                llamada_parentesco
            ) VALUES (
                $id_credito,
                $tipo_contacto_id,
                $resultado_contacto_id,
                $dictamen_id,
                $motivo_no_pago_id,
                $plataforma_id,
                '$fuente_ingresos',
                '$fecha_gestion',
                '$hora_gestion',
                '$agente',
                '$comentarios',
                '$llamada_origen',
                '$llamada_telefono',
                '$llamada_nombre',
                $llamada_parentesco_sql
            )
        ");

            $id = $db->queryOne("SELECT LAST_INSERT_ID() AS id");

            return self::resultado(true, 'Dictamen guardado correctamente', $id);

        } catch (\Exception $e) {

            return self::resultado(
                false,
                'Error al guardar el dictamen',
                null,
                $e->getMessage()
            );
        }
    }

    /**
     * Buscar reporte dictamen por rango de fechas y opcionalmente por usuario (agente).
     * Usado por el controlador EstadoCuenta::buscarReporteDictamen (POST desde dictamen_llamadas).
     */
    public static function buscarReporteDictamen($usuarioId, $fechaInicio, $fechaFin)
    {
        try {
            $db = new Database();
            $params = [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin
            ];
            $where = " WHERE DATE(dl.fecha_gestion) BETWEEN :fecha_inicio AND :fecha_fin";
            if (!empty($usuarioId)) {
                $where .= " AND dl.agente = :usuario_id";
                $params['usuario_id'] = $usuarioId;
            }
            $query = "
            SELECT
                dl.id AS id,
                DATE(dl.fecha_gestion) AS fecha_registro,
                TIME(dl.hora_gestion) AS hora_registro,
                dl.id_credito,
                CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom) AS nombre_cliente,
                tc.nombre AS tipo_contacto,
                rc.nombre AS resultado_contacto,
                cd.nombre AS dictamen,
                cmnp.descripcion AS motivo_no_pago,
                cmnpt.nombre AS tipo_motivo_no_pago,
                cp.nombre AS plataforma,
                dl.fuente_ingresos,
                dl.comentarios
            FROM __SPARTA_SECRET_REDACTED__.dictamen_llamada dl
            LEFT JOIN persona p ON dl.id_credito = p.id
            LEFT JOIN cat_tipo_contacto tc ON dl.tipo_contacto_id = tc.id
            LEFT JOIN cat_resultado_contacto rc ON dl.resultado_contacto_id = rc.id
            LEFT JOIN cat_dictamen cd ON dl.dictamen_id = cd.id
            LEFT JOIN cat_motivo_no_pago cmnp ON dl.motivo_no_pago_id = cmnp.id
            LEFT JOIN cat_motivo_no_pago_tipo cmnpt ON cmnp.tipo_id = cmnpt.id
            LEFT JOIN cat_plataforma cp ON dl.plataforma_id = cp.id
            " . $where . "
            ORDER BY dl.fecha_gestion DESC, dl.hora_gestion DESC
            ";
            $resultados = $db->queryAll($query, $params);
            return self::resultado(true, 'Reportes obtenidos', $resultados ?: []);
        } catch (\Exception $e) {
            error_log("Error en buscarReporteDictamen: " . $e->getMessage());
            return self::resultado(false, 'Error al obtener reportes', [], $e->getMessage());
        }
    }

    /**
     * Construye rango lunes–domingo (CDMX) para la semana calendario actual.
     *
     * @return array{inicio: string, fin: string, lunes: string, domingo: string}
     */
    public static function rangoSemanaCalendarioCDMX(?\DateTimeInterface $ref = null): array
    {
        $tz    = new \DateTimeZone('America/Mexico_City');
        $ahora = $ref
            ? \DateTimeImmutable::createFromInterface($ref)->setTimezone($tz)
            : new \DateTimeImmutable('now', $tz);
        $dow  = (int) $ahora->format('N');
        $lun  = $ahora->modify('-' . ($dow - 1) . ' days');
        $dom  = $lun->modify('+6 days');
        $ini  = $lun->format('Y-m-d');
        $fin  = $dom->format('Y-m-d');

        return ['inicio' => $ini, 'fin' => $fin, 'lunes' => $ini, 'domingo' => $fin];
    }

    /**
     * Cuenta dictámenes por `dictamen_llamada.id_credito` en rango (el valor guardado puede ser id de persona
     * o id de crédito/oferta según el flujo que insertó el registro).
     * «Campo» si tipo de contacto o plataforma contiene "campo"; el resto cuenta como telefónica.
     *
     * @param list<int> $idsPersona u otros ids tal cual aparecen en `dictamen_llamada.id_credito`
     * @return array<int, array{telefonicas: int, campo: int, total: int}>
     */
    public static function contarGestionesDictamenPorPersonaIdsSemana(array $idsPersona, string $fechaInicio, string $fechaFin): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $idsPersona), static fn (int $x) => $x > 0)));
        if ($ids === []) {
            return [];
        }
        $out = [];
        try {
            $db = new Database();
            foreach (array_chunk($ids, 450) as $chunk) {
                $in = implode(',', $chunk);
                $sql = "
                SELECT
                    dl.id_credito AS id_persona,
                    COUNT(*) AS total,
                    SUM(
                        CASE
                            WHEN LOWER(COALESCE(tc.nombre, '')) LIKE '%campo%'
                              OR LOWER(COALESCE(cp.nombre, '')) LIKE '%campo%'
                            THEN 1
                            ELSE 0
                        END
                    ) AS n_campo
                FROM __SPARTA_SECRET_REDACTED__.dictamen_llamada dl
                LEFT JOIN cat_tipo_contacto tc ON tc.id = dl.tipo_contacto_id
                LEFT JOIN cat_plataforma cp ON cp.id = dl.plataforma_id
                WHERE DATE(dl.fecha_gestion) BETWEEN :fecha_inicio AND :fecha_fin
                  AND dl.id_credito IN ({$in})
                GROUP BY dl.id_credito
                ";
                $rows = $db->queryAll($sql, [
                    'fecha_inicio' => $fechaInicio,
                    'fecha_fin'    => $fechaFin,
                ]);
                if (!is_array($rows)) {
                    continue;
                }
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $idp = (int) ($row['id_persona'] ?? 0);
                    if ($idp < 1) {
                        continue;
                    }
                    $t   = (int) ($row['total'] ?? 0);
                    $c   = (int) ($row['n_campo'] ?? 0);
                    $out[$idp] = [
                        'telefonicas' => max(0, $t - $c),
                        'campo'      => $c,
                        'total'      => $t,
                    ];
                }
            }

            return $out;
        } catch (\Throwable $e) {
            error_log('EstadoCuenta::contarGestionesDictamenPorPersonaIdsSemana: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * Resuelve titular (fk_persona) en __SPARTA_SECRET_REDACTED__ a partir del id de oferta / Id_credito del segundómetro.
     * El dictamen usa id de persona; Id_credito del segundómetro es id_oferta, no persona.
     *
     * @param list<int> $idsOferta
     * @return array<int, int> id_oferta => fk_persona
     */
    private static function mapaFkPersonaPorIdsOferta(array $idsOferta): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $idsOferta), static fn (int $x) => $x > 0)));
        if ($ids === []) {
            return [];
        }
        $out = [];
        try {
            $db = new \core\DatabaseMaxiProd();
            foreach (array_chunk($ids, 450) as $chunk) {
                $in  = implode(',', $chunk);
                $sql = "
                    SELECT id_oferta, fk_persona
                    FROM oferta
                    WHERE id_oferta IN ({$in})
                      AND fk_persona IS NOT NULL
                      AND CAST(fk_persona AS SIGNED) > 0
                ";
                $rows = $db->queryAll($sql, []);
                if (!is_array($rows)) {
                    continue;
                }
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $ido = (int) ($row['id_oferta'] ?? 0);
                    $fkp = (int) ($row['fk_persona'] ?? 0);
                    if ($ido > 0 && $fkp > 0) {
                        $out[$ido] = $fkp;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('EstadoCuenta::mapaFkPersonaPorIdsOferta: ' . $e->getMessage());
        }

        return $out;
    }

    /**
     * Mapa `Id_crédito` mostrado en el segundómetro → { telefonicas, campo }.
     * Fuentes: (1) `dictamen_llamada` (Call Center) por id persona/oferta; (2) Legacy Maxikash (dictums);
     * (3) Sky `base_clientes`. Misma semana calendario (fechas indicadas). Alineado con el listado «Detalle por cliente».
     *
     * @param list<array<string, mixed>> $rowsSegundometro
     * @return array<string, array{telefonicas: int, campo: int}>
     */
    public static function mapaGestionesDictamenPorIdCreditoSegundometro(
        array $rowsSegundometro,
        string $fechaInicio,
        string $fechaFin,
        bool $incluirHistorico = false
    ): array {
        $idsOfertaSinCliente = [];
        foreach ($rowsSegundometro as $row) {
            if (!is_array($row)) {
                continue;
            }
            $lc = array_change_key_case($row, CASE_LOWER);
            $ic = (int) ($lc['id_credito'] ?? 0);
            if ($ic < 1) {
                continue;
            }
            if ((int) ($lc['id_cliente'] ?? 0) < 1) {
                $idsOfertaSinCliente[] = $ic;
            }
        }
        $mapOfertaPersona = self::mapaFkPersonaPorIdsOferta($idsOfertaSinCliente);

        $idsParaDictamen = [];
        foreach ($rowsSegundometro as $row) {
            if (!is_array($row)) {
                continue;
            }
            $lc    = array_change_key_case($row, CASE_LOWER);
            $icNum = (int) ($lc['id_credito'] ?? 0);
            if ($icNum > 0) {
                $idsParaDictamen[] = $icNum;
            }
            $idc = (int) ($lc['id_cliente'] ?? 0);
            if ($idc > 0) {
                $idsParaDictamen[] = $idc;
            } elseif ($icNum > 0) {
                $fp = (int) ($mapOfertaPersona[$icNum] ?? 0);
                if ($fp > 0) {
                    $idsParaDictamen[] = $fp;
                }
            }
        }
        $conteo = $idsParaDictamen !== []
            ? self::contarGestionesDictamenPorPersonaIdsSemana($idsParaDictamen, $fechaInicio, $fechaFin)
            : [];
        if (!is_array($conteo)) {
            $conteo = [];
        }
        $out = [];
        foreach ($rowsSegundometro as $row) {
            if (!is_array($row)) {
                continue;
            }
            $lc  = array_change_key_case($row, CASE_LOWER);
            $icS = trim((string) ($lc['id_credito'] ?? ''));
            if ($icS === '') {
                continue;
            }
            $icNum = (int) $lc['id_credito'];
            $idc   = (int) ($lc['id_cliente'] ?? 0);
            if ($idc < 1) {
                $idc = $icNum > 0 ? (int) ($mapOfertaPersona[$icNum] ?? 0) : 0;
            }
            $tel = 0;
            $cam = 0;
            if ($idc > 0 && isset($conteo[$idc])) {
                $tel += (int) $conteo[$idc]['telefonicas'];
                $cam += (int) $conteo[$idc]['campo'];
            }
            if ($icNum > 0 && $icNum !== $idc && isset($conteo[$icNum])) {
                $tel += (int) $conteo[$icNum]['telefonicas'];
                $cam += (int) $conteo[$icNum]['campo'];
            }
            $out[$icS] = ['telefonicas' => $tel, 'campo' => $cam];
        }

        $idsLoan = [];
        foreach (array_keys($out) as $k) {
            $ks = trim((string) $k);
            if ($ks !== '' && ctype_digit($ks)) {
                $idsLoan[] = (int) $ks;
            }
        }
        if ($incluirHistorico && $idsLoan !== []) {
            $mapLeg = Gestiones::contarGestionesLegacyCampoTelPorCreditoRango($idsLoan, $fechaInicio, $fechaFin);
            $mapSky = Gestiones::contarGestionesSkyCampoTelPorCreditoRango($idsLoan, $fechaInicio, $fechaFin);
            foreach ($out as $icS => &$fila) {
                $loan = (int) trim((string) $icS);
                if ($loan < 1) {
                    continue;
                }
                $fila['telefonicas'] += (int) ($mapLeg[$loan]['telefonicas'] ?? 0)
                    + (int) ($mapSky[$loan]['telefonicas'] ?? 0);
                $fila['campo'] += (int) ($mapLeg[$loan]['campo'] ?? 0)
                    + (int) ($mapSky[$loan]['campo'] ?? 0);
            }
            unset($fila);
        }

        return $out;
    }

    public static function obtenerReportesDictamenPorFecha($fechaInicio, $fechaFin)
{
    try {
        $query = "
            SELECT
                dl.id AS id_dictamen,
                DATE(dl.fecha_gestion) AS fecha_registro,
                TIME(dl.hora_gestion) AS hora_registro,
                dl.id_credito,
                p.nombres,
                p.segundo_nombre,
                p.apellidop,
                p.apellidom,
                CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom) AS nombre_cliente,
                tc.nombre AS tipo_contacto,
                rc.nombre AS resultado_contacto,
                cd.nombre AS dictamen,
                cmnp.descripcion AS motivo_no_pago,
                cmnpt.nombre AS tipo_motivo_no_pago,
                cp.nombre AS plataforma,
                dl.fuente_ingresos,
                dl.comentarios,
                dl.agente AS usuario_id,
                CONCAT_WS(' ', u.nombres, u.segundo_nombre, u.apellidop, u.apellidom) AS agente
            FROM __SPARTA_SECRET_REDACTED__.dictamen_llamada dl
            LEFT JOIN persona p ON dl.id_credito = p.id
            LEFT JOIN persona u ON dl.agente = u.id
            LEFT JOIN cat_tipo_contacto tc ON dl.tipo_contacto_id = tc.id
            LEFT JOIN cat_resultado_contacto rc ON dl.resultado_contacto_id = rc.id
            LEFT JOIN cat_dictamen cd ON dl.dictamen_id = cd.id
            LEFT JOIN cat_motivo_no_pago cmnp ON dl.motivo_no_pago_id = cmnp.id
            LEFT JOIN cat_motivo_no_pago_tipo cmnpt ON cmnp.tipo_id = cmnpt.id
            LEFT JOIN cat_plataforma cp ON dl.plataforma_id = cp.id

            WHERE DATE(dl.fecha_gestion) BETWEEN :fecha_inicio AND :fecha_fin
            ORDER BY dl.fecha_gestion DESC, dl.hora_gestion DESC
        ";

        $db = new Database();
        $params = [
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin
        ];

        $resultados = $db->queryAll($query, $params);

        return self::resultado(true, 'Reportes obtenidos', $resultados);

    } catch (\Exception $e) {
        error_log("Error al obtener reportes de dictamen: " . $e->getMessage());
        return self::resultado(false, 'Error al obtener reportes', [], $e->getMessage());
    }
}

// Método adicional para descarga (sin formato JSON)
public static function obtenerReportesDictamenParaDescarga($fechaInicio, $fechaFin)
{
    try {
        $query = "
            SELECT
                dl.id AS id_dictamen,
                DATE(dl.fecha_gestion) AS fecha_registro,
                TIME(dl.hora_gestion) AS hora_registro,
                dl.id_credito,
                p.nombres,
                p.segundo_nombre,
                p.apellidop,
                p.apellidom,
                CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom) AS nombre_cliente,
                tc.nombre AS tipo_contacto,
                rc.nombre AS resultado_contacto,
                cd.nombre AS dictamen,
                cmnp.descripcion AS motivo_no_pago,
                cmnpt.nombre AS tipo_motivo_no_pago,
                cp.nombre AS plataforma,
                dl.fuente_ingresos,
                dl.comentarios,
                dl.agente AS usuario_id,
                CONCAT_WS(' ', u.nombres, u.segundo_nombre, u.apellidop, u.apellidom) AS agente
            FROM __SPARTA_SECRET_REDACTED__.dictamen_llamada dl
            LEFT JOIN persona p ON dl.id_credito = p.id
            LEFT JOIN persona u ON dl.agente = u.id
            LEFT JOIN cat_tipo_contacto tc ON dl.tipo_contacto_id = tc.id
            LEFT JOIN cat_resultado_contacto rc ON dl.resultado_contacto_id = rc.id
            LEFT JOIN cat_dictamen cd ON dl.dictamen_id = cd.id
            LEFT JOIN cat_motivo_no_pago cmnp ON dl.motivo_no_pago_id = cmnp.id
            LEFT JOIN cat_motivo_no_pago_tipo cmnpt ON cmnp.tipo_id = cmnpt.id
            LEFT JOIN cat_plataforma cp ON dl.plataforma_id = cp.id

            WHERE DATE(dl.fecha_gestion) BETWEEN :fecha_inicio AND :fecha_fin
            ORDER BY dl.fecha_gestion DESC, dl.hora_gestion DESC
        ";

        $db = new Database();
        $params = [
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin
        ];

        return $db->queryAll($query, $params);

    } catch (\Exception $e) {
        error_log("Error al obtener reportes para descarga: " . $e->getMessage());
        return [];
    }
}

public static function getGastosCobranza($idCredito)
{
    $query = "
    SELECT
        id_gastos_cobranza,
        SEMANA,
        periodo_inicio,
        periodo_fin,
        monto_valor,
        COALESCE(condonacion_parcial_monto, 0) AS condonacion_parcial_monto,
        condonacion_parcial_motivo,
        cuota,
        parcialidad,
        Fecha_primer_vencimiento,
        COALESCE(estatus_pago, 0)          AS estatus_pago,
        COALESCE(monto_parcial_pagado, 0)  AS monto_parcial_pagado
    FROM `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
    WHERE Id_credito = :id_credito
      AND (condonado IS NULL OR condonado = 0)
      AND (estatus_pago IS NULL OR estatus_pago != 2)
    ORDER BY periodo_inicio ASC
    ";

    try {
        $db = new DatabaseSegundometro();
        $r = $db->queryAll($query, ['id_credito' => $idCredito]);
    } catch (\Exception $e) {
        $queryFallback = "
        SELECT
            id_gastos_cobranza,
            SEMANA,
            periodo_inicio,
            periodo_fin,
            monto_valor,
            cuota,
            parcialidad,
            Fecha_primer_vencimiento
        FROM `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
        WHERE Id_credito = :id_credito
          AND (condonado IS NULL OR condonado = 0)
        ORDER BY periodo_inicio ASC
        ";
        try {
            $db = new DatabaseSegundometro();
            $r = $db->queryAll($queryFallback, ['id_credito' => $idCredito]);
            foreach ($r as $i => $row) {
                $r[$i]['condonacion_parcial_monto']  = 0;
                $r[$i]['condonacion_parcial_motivo'] = '';
                $r[$i]['estatus_pago']               = 0;
                $r[$i]['monto_parcial_pagado']        = 0;
            }
        } catch (\Exception $e2) {
            return self::resultado(
                false,
                'Error al consultar Gastos Cobranza',
                [],
                $e2->getMessage()
            );
        }
    }

    try {
        $datos = array_map(function ($row) {

            $montoValor         = (float)$row['monto_valor'];
            $parcialMonto       = (float)($row['condonacion_parcial_monto'] ?? 0);
            $montoParcialPagado = (float)($row['monto_parcial_pagado'] ?? 0);
            $estatusPago        = (int)($row['estatus_pago'] ?? 0);

            // Pendiente real = original - condonado - pagado
            $montoEfectivo = round(max(0, $montoValor - $parcialMonto - $montoParcialPagado), 2);

            return [
                'id_gasto'                   => (int)$row['id_gastos_cobranza'],
                'semana'                     => $row['SEMANA'],
                'periodo'                    => date('d/m/Y', strtotime($row['periodo_inicio'])) .
                                               ' - ' .
                                               date('d/m/Y', strtotime($row['periodo_fin'])),
                'monto'                      => $montoEfectivo,
                'monto_original'             => $montoValor,
                'monto_parcial_pagado'       => $montoParcialPagado,
                'condonacion_parcial_monto'  => $parcialMonto,
                'condonacion_parcial_motivo' => $row['condonacion_parcial_motivo'] ?? '',
                'cuota'                      => (float)$row['cuota'],
                'parcialidad'                => (int)$row['parcialidad'],
                'estatus_pago'               => $estatusPago,
                'tiene_pago_parcial'         => ($estatusPago === 1 && $montoParcialPagado > 0),
            ];
        }, $r);

        return self::resultado(true, 'Gastos Cobranza', $datos);

    } catch (\Exception $e) {
        return self::resultado(
            false,
            'Error al consultar Gastos Cobranza',
            [],
            $e->getMessage()
        );
    }
}

/**
 * Suma del pendiente de gastos de cobranza por crédito (mismo criterio que {@see getGastosCobranza}: condonado, estatus, parciales).
 */
public static function getTotalGastosCobranzaPendiente(int $idCredito): float
{
    if ($idCredito <= 0) {
        return 0.0;
    }
    $res = self::getGastosCobranza($idCredito);
    if (empty($res['success']) || !is_array($res['datos'] ?? null)) {
        return 0.0;
    }
    $total = 0.0;
    foreach ($res['datos'] as $row) {
        $total += (float) ($row['monto'] ?? 0);
    }
    return round($total, 2);
}

/**
 * Lee la fecha de último pago efectivo en tbl_segundometro_semana (misma fuente que insertAclaracionGcVerificacionSemana).
 *
 * Puede haber **varias filas** por Id_credito (p. ej. histórico por semana). Antes se usaba LIMIT 1 sin ORDER BY,
 * lo que devolvía una fila arbitraria (a veces una fecha vieja). Se usa MAX para alinear con el último pago real.
 *
 * @return array{ymd: string, datetime_sql: string}|null ymd = Y-m-d (calendario); datetime_sql para columna ultimo_pago_efectivo.
 */
public static function obtenerUltimoPagoEfectivoSegundometroParaCredito(int $idCredito): ?array
{
    if ($idCredito <= 0) {
        return null;
    }
    try {
        $dbSm = new DatabaseSegundometro();
        $filaSm = $dbSm->queryOne(
            'SELECT MAX(s.`Fecha_ultimo_pago_efectivo`) AS f FROM `tbl_segundometro_semana` AS s '
            . 'WHERE s.`Id_credito` = :id_credito',
            ['id_credito' => $idCredito]
        );
        if (empty($filaSm) || !array_key_exists('f', $filaSm) || $filaSm['f'] === null || $filaSm['f'] === '') {
            return null;
        }
        $rawF = $filaSm['f'];
        $datetimeSql = null;
        $ymd = null;
        if ($rawF instanceof \DateTimeInterface) {
            $datetimeSql = $rawF->format('Y-m-d H:i:s');
            $ymd = $rawF->format('Y-m-d');
        } else {
            $s = trim((string) $rawF);
            if (strlen($s) >= 10) {
                $ymd = substr($s, 0, 10);
                $datetimeSql = strlen($s) > 10
                    ? substr(str_replace('T', ' ', $s), 0, 19)
                    : ($ymd . ' 00:00:00');
            }
        }
        if ($ymd === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
            return null;
        }
        if ($datetimeSql === null) {
            $datetimeSql = $ymd . ' 00:00:00';
        }

        return ['ymd' => $ymd, 'datetime_sql' => $datetimeSql];
    } catch (\Throwable $e) {
        error_log('obtenerUltimoPagoEfectivoSegundometroParaCredito: ' . $e->getMessage());

        return null;
    }
}

/**
 * Ventana «falta aplicar» (calendario Ciudad de México).
 * Martes a domingo: último pago debe ser ayer u hoy.
 * Lunes: se acepta el mismo lunes y, como excepción para el siguiente descargo,
 * el último pago efectivo del sábado o domingo inmediato anterior.
 *
 * @return array{ok: bool, mensaje: string, lunes_fin_semana?: bool}
 */
public static function validarUltimoPagoEfectivoVentanaAclaracionGc(?string $fechaYmd): array
{
    if ($fechaYmd === null || $fechaYmd === '') {
        return [
            'ok' => false,
            'mensaje' => 'No se encontró fecha de último pago efectivo en Segundómetro para este crédito. No es posible registrar la aclaración.',
        ];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaYmd)) {
        return [
            'ok' => false,
            'mensaje' => 'La fecha de último pago efectivo no es válida. No es posible registrar la aclaración.',
        ];
    }
    try {
        $tz = new \DateTimeZone('America/Mexico_City');
        $hoy = new \DateTimeImmutable('today', $tz);
        $dowHoy = (int) $hoy->format('N');
        $fp = \DateTimeImmutable::createFromFormat('!Y-m-d', $fechaYmd, $tz);
        if ($fp === false) {
            return ['ok' => false, 'mensaje' => 'No se pudo interpretar la fecha del último pago efectivo.'];
        }
        if ($fp > $hoy) {
            return [
                'ok' => false,
                'mensaje' => 'La fecha del último pago efectivo es posterior a hoy; no es posible registrar la aclaración.',
            ];
        }

        if ($dowHoy === 1) {
            $dowFp = (int) $fp->format('N');
            $sabadoInmediato = $hoy->modify('-2 days');
            $esFinSemanaInmediato = (
                ($dowFp === 6 || $dowFp === 7)
                && $fp >= $sabadoInmediato
                && $fp < $hoy
            );
            if ($esFinSemanaInmediato) {
                return [
                    'ok' => true,
                    'mensaje' => 'El último pago efectivo corresponde al fin de semana. Puede registrar «falta aplicar» para incluirlo como excepción en el descargo del próximo reporte.',
                    'lunes_fin_semana' => true,
                ];
            }
            if ($fp->format('Y-m-d') !== $hoy->format('Y-m-d')) {
                return [
                    'ok' => false,
                    'mensaje' => 'Los lunes solo puede registrarse «falta aplicar» si el último pago efectivo es del mismo día (Ciudad de México). El último pago registrado es del '
                        . $fp->format('d/m/Y') . '.',
                ];
            }

            return ['ok' => true, 'mensaje' => ''];
        }

        $ayer = $hoy->modify('-1 day');
        if ($fp < $ayer) {
            return [
                'ok' => false,
                'mensaje' => 'El último pago efectivo queda fuera de la ventana permitida para «falta aplicar» (calendario Ciudad de México). El último pago registrado es del '
                    . $fp->format('d/m/Y') . '.',
            ];
        }

        return ['ok' => true, 'mensaje' => ''];
    } catch (\Throwable $e) {
        return ['ok' => false, 'mensaje' => 'Error al validar la fecha del último pago.'];
    }
}

/**
 * Inserta registro de aclaración GC en cobranza_gc_verificacion_semana (__SPARTA_SECRET_REDACTED__).
 * Requiere columnas: nombre, tipo_reporte, monto_aplicar, estatus (TINYINT), celula (además de las base).
 * tipo_reporte: error | falta_aplicar.
 * estatus: códigos numéricos; 3 = reportado por call center (estado de cuenta).
 * s2_exitoso / incluido_reporte: siempre 1 en flujo Aclaraciones (modal estado de cuenta).
 * id_usuario_reporte: usuario Ledger en sesión que envía la aclaración (columna en BD).
 * monto_aplicar: positivo si falta_aplicar; negativo si error (monto a corregir).
 * inicio_semana: martes que inicia la semana operativa (mar–lun). Para la excepción
 * registrada el lunes por un pago del fin de semana inmediato, se usa el martes
 * siguiente para que el descargo del día siguiente pueda consumirla.
 * anio_iso / semana_iso: semana ISO del calendario asociada a ese martes.
 * ultimo_pago_efectivo: se obtiene en servidor desde tbl_segundometro_semana (usuario no interviene).
 * Ventana CDMX para falta_aplicar (lunes distinto a mar–dom): solo aplica a tipo_reporte falta_aplicar. Con tipo error puede guardarse aunque la fecha sea anterior.
 */
public static function insertAclaracionGcVerificacionSemana(array $p): array
{
    $idCredito = (int) ($p['id_credito'] ?? 0);
    if ($idCredito <= 0) {
        return self::resultado(false, 'ID de crédito inválido', [], 'id_credito');
    }
    $tipo = (string) ($p['tipo_reporte'] ?? '');
    if ($tipo !== 'error' && $tipo !== 'falta_aplicar') {
        return self::resultado(false, 'Tipo de reporte inválido', [], 'tipo_reporte');
    }
    $montoAbs = isset($p['monto']) ? round(abs((float) $p['monto']), 2) : 0.0;
    if ($montoAbs <= 0) {
        return self::resultado(false, 'El monto debe ser mayor a cero', [], 'monto');
    }
    $montoAplicar = ($tipo === 'error') ? -$montoAbs : $montoAbs;
    $nombre = trim((string) ($p['nombre'] ?? ''));
    if ($nombre === '') {
        $nombre = '—';
    }
    if (mb_strlen($nombre) > 255) {
        $nombre = mb_substr($nombre, 0, 255);
    }
    $mensaje = trim((string) ($p['mensaje'] ?? ''));
    $estatus = (int) ($p['estatus'] ?? 3);
    if ($estatus < 0 || $estatus > 255) {
        return self::resultado(false, 'Estatus inválido', [], 'estatus');
    }
    $celula = $p['celula'];
    if ($celula !== null && $celula !== '') {
        $celula = (int) $celula;
    } else {
        $celula = null;
    }
    $idUsuarioReporte = $p['id_usuario_reporte'] ?? null;
    if ($idUsuarioReporte !== null && $idUsuarioReporte !== '') {
        $idUsuarioReporte = (int) $idUsuarioReporte;
        if ($idUsuarioReporte <= 0) {
            $idUsuarioReporte = null;
        }
    } else {
        $idUsuarioReporte = null;
    }

    try {
        $tz = new \DateTimeZone('America/Mexico_City');
        $now = new \DateTimeImmutable('now', $tz);
        $registradoEnCdmx = $now->format('Y-m-d H:i:s');
        // Semana operativa mar–lun: inicio_semana = martes de esa semana (lunes → martes anterior).
        $n = (int) $now->format('N');
        $diasAlMartesInicio = ($n === 1) ? -6 : (2 - $n);
        $martesInicio = $now->modify((string) $diasAlMartesInicio . ' days');
        $inicioSemana = $martesInicio->format('Y-m-d');
        $anioIso = (int) $martesInicio->format('o');
        $semanaIso = (int) $martesInicio->format('W');
    } catch (\Throwable $e) {
        return self::resultado(false, 'Error al calcular fecha', [], $e->getMessage());
    }

    $ultimoInfo = self::obtenerUltimoPagoEfectivoSegundometroParaCredito($idCredito);
    $ymdUltimo = $ultimoInfo['ymd'] ?? null;
    if ($ymdUltimo === null || $ymdUltimo === '') {
        return self::resultado(
            false,
            'No se encontró fecha de último pago efectivo en Segundómetro para este crédito. No es posible registrar la aclaración.',
            [],
            'ultimo_pago_efectivo'
        );
    }
    if ($tipo === 'falta_aplicar') {
        $valUp = self::validarUltimoPagoEfectivoVentanaAclaracionGc($ymdUltimo);
        if (!$valUp['ok']) {
            return self::resultado(false, $valUp['mensaje'], [], 'ultimo_pago_efectivo');
        }
        if (!empty($valUp['lunes_fin_semana'])) {
            // Hoy es lunes y el pago es del sábado/domingo inmediato. La excepción
            // pertenece al ciclo que abre mañana, de modo que el descargo del
            // reporte del martes la encuentre por el mismo inicio_semana.
            $martesInicio = $now->modify('+1 day');
            $inicioSemana = $martesInicio->format('Y-m-d');
            $anioIso = (int) $martesInicio->format('o');
            $semanaIso = (int) $martesInicio->format('W');
        }
    }
    $ultimoPagoEfectivo = $ultimoInfo['datetime_sql'] ?? null;

    $sqlDup = "
        SELECT `estatus`
        FROM `cobranza_gc_verificacion_semana`
        WHERE `id_credito` = :id_credito AND `inicio_semana` = :inicio_semana
    ";

    $sql = "
    INSERT INTO `cobranza_gc_verificacion_semana` (
        `id_credito`,
        `inicio_semana`,
        `anio_iso`,
        `semana_iso`,
        `registrado_en_cdmx`,
        `ultimo_pago_efectivo`,
        `s2_exitoso`,
        `incluido_reporte`,
        `mensaje`,
        `nombre`,
        `tipo_reporte`,
        `monto_aplicar`,
        `estatus`,
        `celula`,
        `id_usuario_reporte`
    ) VALUES (
        :id_credito,
        :inicio_semana,
        :anio_iso,
        :semana_iso,
        :registrado_en_cdmx,
        :ultimo_pago_efectivo,
        :s2_exitoso,
        :incluido_reporte,
        :mensaje,
        :nombre,
        :tipo_reporte,
        :monto_aplicar,
        :estatus,
        :celula,
        :id_usuario_reporte
    )
    ";

    $params = [
        'id_credito'             => $idCredito,
        'inicio_semana'          => $inicioSemana,
        'anio_iso'               => $anioIso,
        'semana_iso'             => $semanaIso,
        'registrado_en_cdmx'     => $registradoEnCdmx,
        'ultimo_pago_efectivo'   => $ultimoPagoEfectivo,
        's2_exitoso'             => 1,
        'incluido_reporte'       => 1,
        'mensaje'                => $mensaje,
        'nombre'                 => $nombre,
        'tipo_reporte'           => $tipo,
        'monto_aplicar'          => $montoAplicar,
        'estatus'                => $estatus,
        'celula'                 => $celula,
        'id_usuario_reporte'     => $idUsuarioReporte,
    ];

    try {
        $db = new DatabaseSegundometro();
        $dup = $db->queryAll($sqlDup, [
            'id_credito'    => $idCredito,
            'inicio_semana' => $inicioSemana,
        ]);
        if (!empty($dup)) {
            $hayEstatus3 = false;
            foreach ($dup as $fila) {
                if ((int) ($fila['estatus'] ?? 0) === 3) {
                    $hayEstatus3 = true;
                    break;
                }
            }
            if ($hayEstatus3) {
                return self::resultado(
                    false,
                    'Este crédito ya está en proceso ante cartera. '
                    . 'La confirmación puede demorar hasta 24 horas hábiles; le pedimos un poco de paciencia. '
                    . 'Muchas gracias por su atención.',
                    ['alerta' => 'info']
                );
            }
            return self::resultado(
                false,
                'Este crédito ya fue incorporado al reporte de esta semana y está confirmado por cartera. '
                . 'No es necesario volver a enviarlo. Gracias por su tiempo y apoyo.',
                ['alerta' => 'info']
            );
        }
        $db->CRUD($sql, $params);
        return self::resultado(true, 'Aclaración registrada', ['id_credito' => $idCredito]);
    } catch (\Throwable $e) {
        error_log('insertAclaracionGcVerificacionSemana: ' . $e->getMessage());
        return self::resultado(false, 'No se pudo guardar la aclaración', [], $e->getMessage());
    }
}

public static function getGastosTodosConEstatus($idCredito)
{
    $query = "
    SELECT id_gastos_cobranza,
           monto_valor,
           estatus_pago,
           COALESCE(monto_parcial_pagado, 0) AS monto_parcial_pagado,
           COALESCE(condonacion_parcial_monto, 0) AS condonacion_parcial_monto,
           periodo_inicio,
           fecha_pago
    FROM `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
    WHERE Id_credito = :id_credito
      AND (condonado IS NULL OR condonado = 0)
    ORDER BY periodo_inicio ASC
    ";

    try {
        $db = new DatabaseSegundometro();
        $r = $db->queryAll($query, ['id_credito' => $idCredito]);
        return self::resultado(true, 'OK', $r ?: []);
    } catch (\Exception $e) {
        return self::resultado(false, 'Error', [], $e->getMessage());
    }
}

    /**
     * Cruce automático de gastos de cobranza a partir de datosNotasCargos (API S2).
     *
     * Única vía aplicada al abrir el menú Estado de cuenta y al cron masivo: aquí (y en
     * actualizarEstatusPagoGastoConMonto) es donde puede cambiarse estatus_pago por el cruce automático.
     * Si $persistirEnBd es false, solo se calcula (misma lógica, sin UPDATE).
     *
     * @param array  $notasCargos listaNotasCargos de estadoCuenta
     * @param mixed  $idCredito   Id_credito
     * @param bool   $persistirEnBd true = escribir en BD como la pantalla; false = simular
     * @return array{gastos_procesados: list<array>, saldo_favor: float, _sin_actualizacion?: bool, _causa?: string}
     */
    public static function procesarGastosCobranzaDesdeNotas(array $notasCargos, $idCredito, bool $persistirEnBd = true): array
    {
        $fechaInicio = '2026-01-28';

        $notasFiltradas = array_filter($notasCargos, function ($nota) use ($fechaInicio) {
            return
                ($nota['concepto'] ?? '') === 'NOTA DE DE CARGO GASTOS DE COBRANZA' &&
                ($nota['fechaMovimiento'] ?? '') >= $fechaInicio;
        });

        if (empty($notasFiltradas)) {
            return [
                'gastos_procesados' => [],
                'saldo_favor'       => 0.0,
                '_sin_actualizacion' => true,
                '_causa'             => 'sin_notas_validas',
            ];
        }

        $resultadoTodos = self::getGastosTodosConEstatus($idCredito);
        if (!$resultadoTodos['success'] || empty($resultadoTodos['datos'])) {
            return [
                'gastos_procesados' => [],
                'saldo_favor'       => 0.0,
                '_sin_actualizacion' => true,
                '_causa'             => 'sin_filas_gastos',
            ];
        }

        // Cada pago mantiene su propia fecha y solo puede cubrir gastos cuyo periodo
        // ya había comenzado. Así se evita aplicar pagos históricos a cargos futuros.
        $notasDisponibles = [];
        foreach ($notasFiltradas as $nota) {
            $fecha = substr((string) ($nota['fechaMovimiento'] ?? ''), 0, 10);
            $monto = round((float) ($nota['monto'] ?? 0), 2);
            if ($fecha !== '' && $monto > 0) {
                $notasDisponibles[] = [
                    'fecha'      => $fecha,
                    'disponible' => $monto,
                ];
            }
        }

        usort($notasDisponibles, static function (array $a, array $b): int {
            return strcmp($a['fecha'], $b['fecha']);
        });

        if (empty($notasDisponibles)) {
            return [
                'gastos_procesados' => [],
                'saldo_favor'       => 0.0,
                '_sin_actualizacion' => true,
                '_causa'             => 'sin_notas_validas',
            ];
        }

        $reservarNotas = static function (array &$notas, string $periodoInicio, ?string $fechaLimite, float $monto): array {
            $restante   = round(max(0, $monto), 2);
            $aplicado   = 0.0;
            $fechaFinal = null;

            foreach ($notas as &$nota) {
                if ($restante <= 0) {
                    break;
                }

                $fechaNota = (string) ($nota['fecha'] ?? '');
                if ($fechaNota < $periodoInicio || ($fechaLimite !== null && $fechaNota > $fechaLimite)) {
                    continue;
                }

                $disponible = round((float) ($nota['disponible'] ?? 0), 2);
                if ($disponible <= 0) {
                    continue;
                }

                $tomado = min($disponible, $restante);
                $nota['disponible'] = round($disponible - $tomado, 2);
                $restante = round($restante - $tomado, 2);
                $aplicado = round($aplicado + $tomado, 2);
                $fechaFinal = $fechaNota;
            }
            unset($nota);

            return ['aplicado' => $aplicado, 'fecha_pago' => $fechaFinal];
        };

        $gastosPendientes = [];
        foreach ($resultadoTodos['datos'] as $gasto) {
            $estatus        = (int) ($gasto['estatus_pago'] ?? 0);
            $periodoInicio  = substr((string) ($gasto['periodo_inicio'] ?? ''), 0, 10);
            $montoOriginal  = round(max(0, (float) ($gasto['monto_valor'] ?? 0) - (float) ($gasto['condonacion_parcial_monto'] ?? 0)), 2);
            $montoRegistrado = $estatus === 2
                ? round((float) ($gasto['monto_parcial_pagado'] ?? 0), 2)
                : ($estatus === 1 ? round((float) ($gasto['monto_parcial_pagado'] ?? 0), 2) : 0.0);

            if ($estatus === 2 && $montoRegistrado <= 0) {
                $montoRegistrado = $montoOriginal;
            }

            $fechaPagoRegistrada = substr((string) ($gasto['fecha_pago'] ?? ''), 0, 10);
            if ($montoRegistrado > 0 && $periodoInicio !== '' && $fechaPagoRegistrada >= $periodoInicio) {
                $reservarNotas($notasDisponibles, $periodoInicio, $fechaPagoRegistrada, $montoRegistrado);
            } elseif ($montoRegistrado > 0 && $fechaPagoRegistrada !== '' && $periodoInicio !== '') {
                error_log(sprintf(
                    'Gasto cobranza %d conserva pago con fecha previa a su periodo (%s < %s); no se reutiliza en conciliacion automatica.',
                    (int) ($gasto['id_gastos_cobranza'] ?? 0),
                    $fechaPagoRegistrada,
                    $periodoInicio
                ));
            }

            if ($estatus === 0 || $estatus === 1) {
                $gastosPendientes[] = [
                    'id_gasto'       => (int) ($gasto['id_gastos_cobranza'] ?? 0),
                    'periodo_inicio' => $periodoInicio,
                    'monto'          => $montoOriginal,
                    'ya_pagado'      => min($montoOriginal, $montoRegistrado),
                ];
            }
        }

        if (empty($gastosPendientes)) {
            $saldoFavor = round(array_sum(array_column($notasDisponibles, 'disponible')), 2);
            return [
                'gastos_procesados' => [],
                'saldo_favor'       => $saldoFavor,
                '_sin_actualizacion' => true,
                '_causa'             => 'sin_pendientes',
            ];
        }

        $gastosProcesados = [];
        foreach ($gastosPendientes as $gasto) {
            if ($gasto['periodo_inicio'] === '') {
                continue;
            }

            $porCubrir = round($gasto['monto'] - $gasto['ya_pagado'], 2);
            if ($porCubrir <= 0) {
                continue;
            }

            $aplicacion = $reservarNotas($notasDisponibles, $gasto['periodo_inicio'], null, $porCubrir);
            if ($aplicacion['aplicado'] <= 0) {
                continue;
            }

            $totalPagado = round($gasto['ya_pagado'] + $aplicacion['aplicado'], 2);
            $estatusNuevo = $totalPagado >= $gasto['monto'] ? 2 : 1;
            $registro = [
                'id_gasto'    => $gasto['id_gasto'],
                'monto'       => $gasto['monto'],
                'aplicado'    => $totalPagado,
                'estatus'     => $estatusNuevo,
                'estatus_txt' => $estatusNuevo === 2 ? 'PAGADO' : 'PAGO PARCIAL',
                'fecha_pago'  => $aplicacion['fecha_pago'],
            ];
            if ($estatusNuevo === 1) {
                $registro['pendiente'] = round($gasto['monto'] - $totalPagado, 2);
            }
            $gastosProcesados[] = $registro;

            if ($persistirEnBd) {
                self::actualizarEstatusPagoGastoConMonto(
                    $gasto['id_gasto'],
                    $estatusNuevo,
                    $totalPagado,
                    0,
                    $aplicacion['fecha_pago']
                );
            }
        }

        $saldoFavor = round(array_sum(array_column($notasDisponibles, 'disponible')), 2);
        if (empty($gastosProcesados)) {
            return [
                'gastos_procesados' => [],
                'saldo_favor'       => $saldoFavor,
                '_sin_actualizacion' => true,
                '_causa'             => 'sin_notas_elegibles_para_pendientes',
            ];
        }

        return [
            'gastos_procesados' => $gastosProcesados,
            'saldo_favor'       => $saldoFavor,
        ];
    }

    /**
     * Valor de columna en fila PDO (FETCH_ASSOC) ignorando mayúsculas en el nombre de la clave.
     */
    private static function valorColumnaFila(array $row, string $nombreColumna)
    {
        if (array_key_exists($nombreColumna, $row)) {
            return $row[$nombreColumna];
        }
        foreach ($row as $clave => $valor) {
            if (strcasecmp((string) $clave, $nombreColumna) === 0) {
                return $valor;
            }
        }

        return null;
    }

    /**
     * Crédito asignado a despacho externo (tabla __SPARTA_SECRET_REDACTED__.asigna_creditos_despacho, estatus activo).
     */
    public static function creditoTieneAsignacionDespachoActiva($idCredito): bool
    {
        $id = (int) $idCredito;
        if ($id <= 0) {
            return false;
        }
        try {
            $db = new Database();
            // Activo: no explícitamente dado de baja (0). Incluye '1', 1, NULL u otros valores operativos.
            $sql = "SELECT 1 AS ok FROM asigna_creditos_despacho
                 WHERE id_credito = :id
                   AND (estatus IS NULL OR estatus NOT IN ('0', 0))
                 LIMIT 1";
            try {
                $row = $db->queryOne($sql, ['id' => $id]);
            } catch (\Exception $e1) {
                $row = $db->queryOne(
                    str_replace(
                        'FROM asigna_creditos_despacho',
                        'FROM __SPARTA_SECRET_REDACTED__.asigna_creditos_despacho',
                        $sql
                    ),
                    ['id' => $id]
                );
            }

            return $row !== null && $row !== false;
        } catch (\Exception $e) {
            error_log('creditoTieneAsignacionDespachoActiva: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Último valor de celula en gastos_cobranza (__SPARTA_SECRET_REDACTED__) para el crédito.
     */
    public static function obtenerCelulaUltimaGastoCobranza($idCredito): ?int
    {
        $id = (int) $idCredito;
        if ($id <= 0) {
            return null;
        }
        try {
            $db = new DatabaseSegundometro();
            $sqlCelula = "SELECT `celula` AS celula FROM `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
                 WHERE `Id_credito` = :id
                 ORDER BY id_gastos_cobranza DESC
                 LIMIT 1";
            try {
                $row = $db->queryOne($sqlCelula, ['id' => $id]);
            } catch (\Exception $eCol) {
                $row = $db->queryOne(
                    str_replace('WHERE `Id_credito` = :id', 'WHERE id_credito = :id', $sqlCelula),
                    ['id' => $id]
                );
            }
            if ($row === null) {
                return null;
            }
            $raw = self::valorColumnaFila($row, 'celula');
            if ($raw === null || $raw === '') {
                return null;
            }

            return (int) $raw;
        } catch (\Exception $e) {
            error_log('obtenerCelulaUltimaGastoCobranza: ' . $e->getMessage());

            return null;
        }
    }

    public static function etiquetaCelulaGestionExterna(?int $celula): string
    {
        switch ($celula) {
            case 1:
                return 'Despachos de cobranza';
            case 2:
                return 'Gestión Call Center';
            case 3:
                return 'Cobranza Campo';
            case 4:
                return 'Gestión Call Center Sin Convenio';
            default:
                return $celula !== null ? ('Célula ' . $celula) : '';
        }
    }

    /**
     * Gestión externa para UI y bloqueo: asignación en despacho O célula indicada en gastos_cobranza.
     */
    public static function creditoEnGestionExternaRestringida($idCredito): bool
    {
        if (self::creditoTieneAsignacionDespachoActiva($idCredito)) {
            return true;
        }
        $c = self::obtenerCelulaUltimaGastoCobranza($idCredito);

        return $c !== null && (int) $c > 0;
    }

    /**
     * @return array{activa: bool, celula: ?int, etiqueta_celula: string}
     */
    public static function getDatosGestionExternaCredito($idCredito): array
    {
        $celula = self::obtenerCelulaUltimaGastoCobranza($idCredito);
        $enDespacho = self::creditoTieneAsignacionDespachoActiva($idCredito);
        $activa = $enDespacho || ($celula !== null && (int) $celula > 0);
        $etiqueta = '';
        if ($activa) {
            $etiqueta = self::etiquetaCelulaGestionExterna($celula);
        }

        return [
            'activa' => $activa,
            'celula' => $celula,
            'etiqueta_celula' => $etiqueta,
        ];
    }

    public static function mensajeBloqueoGestionExternaGastos(): string
    {
        return 'Esta opción no está disponible. El crédito está siendo gestionado de forma externa.';
    }

    public static function gastosCobranzaBloqueadosPorGestionExterna($idCredito): bool
    {
        return self::creditoEnGestionExternaRestringida($idCredito);
    }

    /**
     * Motivos de condonación (tabla catalogo_motivos_condonacion) para UI y validación.
     * Si el catálogo aún no existe, devuelve el listado por defecto (ids 1–5).
     *
     * @return list<array{id:int,motivo:string}>
     */
    public static function getCatalogoMotivosCondonacion(): array
    {
        $defecto = [
            ['id' => 1, 'motivo' => 'Campaña Call Center'],
            ['id' => 2, 'motivo' => 'Crédito liquidado'],
            ['id' => 3, 'motivo' => 'Convenios'],
            ['id' => 4, 'motivo' => 'Siniestros'],
            ['id' => 5, 'motivo' => 'Error de sistema'],
        ];
        try {
            $db = new DatabaseSegundometro();
            $r = $db->queryAll('SELECT id, motivo FROM catalogo_motivos_condonacion ORDER BY id ASC');
            if (is_array($r) && count($r) > 0) {
                return $r;
            }
        } catch (\Throwable $e) {
        }

        return $defecto;
    }

    /**
     * Asegura que id_motivo_condonacion esté en el catálogo; si no, 1 (Campaña Call Center).
     */
    public static function normalizarIdMotivoCondonacionCobranza($id): int
    {
        $id = (int) $id;
        if ($id < 1) {
            return 1;
        }
        $permitidos = array_map('intval', array_column(self::getCatalogoMotivosCondonacion(), 'id'));
        if (!in_array($id, $permitidos, true)) {
            return 1;
        }

        return $id;
    }

    public static function insertCondonacionCobranza($data)
    {
        // 🔹 Escapamos valores
        $id_credito = addslashes($data['id_credito']);
        $comentario = addslashes($data['comentario']);
        $total      = addslashes($data['total']);
        $id_usuario = addslashes($data['usuario_id'] ?? 0);
        $usuario    = addslashes($data['usuario'] ?? 'Sistema');
        $id_motivo  = (int) self::normalizarIdMotivoCondonacionCobranza($data['id_motivo_condonacion'] ?? 1);

        // Fecha y hora de CDMX para created_at
        $tz = new \DateTimeZone('America/Mexico_City');
        $fechaRegistro = (new \DateTime('now', $tz))->format('Y-m-d H:i:s');
        $fechaRegistro = addslashes($fechaRegistro);

        try {
            $db = new DatabaseSegundometro();

            // 1️⃣ Insertar ticket (con id_usuario, usuario y created_at en hora CDMX)
            $db->queryOne("
            INSERT INTO condonaciones_cobranza
            (id_condonacion, id_credito, id_motivo_condonacion, comentario, id_usuario, usuario, total_condonado, created_at)
            VALUES (
                DEFAULT,
                $id_credito,
                $id_motivo,
                '$comentario',
                $id_usuario,
                '$usuario',
                $total,
                '$fechaRegistro'
            )
        ");

            // 2️⃣ Obtener ID insertado
            $result = $db->queryOne("
            SELECT LAST_INSERT_ID() AS id_condonacion
        ");


            return self::resultado(true, 'Ticket creado', $result);

        } catch (\Exception $e) {
            $det = $e->getMessage();
            return self::resultado(
                false,
                'Error al crear ticket. Si falta la columna id_motivo_condonacion en condonaciones_cobranza (__SPARTA_SECRET_REDACTED__), solicite a DBA agregarla (INT NULL o NOT NULL según esquema).',
                null,
                $det
            );
        }
    }
    public static function insertCondonacionCobranzaDetalle($data)
    {
        $id_condonacion       = addslashes($data['id_condonacion']);
        $id_gastos_cobranza   = addslashes($data['id_gastos_cobranza']);
        $monto                = addslashes($data['monto']);

        try {
            $db = new DatabaseSegundometro();

            $db->queryOne("
            INSERT INTO condonaciones_cobranza_detalle
            (id, id_condonacion, id_gastos_cobranza, monto)
            VALUES (
                DEFAULT,
                $id_condonacion,
                $id_gastos_cobranza,
                $monto
            )
        ");

            return self::resultado(true, 'Detalle agregado', null);

        } catch (\Exception $e) {

            return self::resultado(
                false,
                'Error al registrar detalle',
                null,
                $e->getMessage()
            );
        }
    }

    public static function marcarGastoCondonado($idGasto)
{
    try {
        $db = new DatabaseSegundometro();
        $db->CRUD(
            "UPDATE `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
             SET condonado = 1,
                 estatus_pago = 0, -- ✅ Cambiado de 2 a 0 (Condonar no es pagar)
                 fecha_condonacion = NOW()
             WHERE id_gastos_cobranza = :id",
            ['id' => $idGasto]
        );
        return self::resultado(true, 'Gasto marcado como condonado correctamente');
    } catch (\Exception $e) {
        return self::resultado(false, 'Error al condonar', null, $e->getMessage());
    }
}


    /**
     * Valida que el motivo de condonación parcial tenga al menos 25 caracteres (tras trim).
     *
     * @param string $motivo
     * @return array [ true ] o [ false, 'mensaje_error' ]
     */
    public static function validarMotivoCondonacionParcial($motivo)
    {
        $motivo = trim((string) $motivo);
        if (mb_strlen($motivo, 'UTF-8') < 25) {
            return [false, 'El motivo debe tener al menos 25 caracteres.'];
        }
        return [true];
    }

    /**
     * Guarda la condonación parcial de un gasto de cobranza (monto condonado parcialmente + motivo).
     *
     * @param int    $id_gastos_cobranza
     * @param float  $monto_parcial
     * @param string $motivo
     * @return array resultado()
     */
    public static function updateCondonacionParcialGasto($id_gastos_cobranza, $monto_parcial, $motivo)
{
    $validacion = self::validarMotivoCondonacionParcial($motivo);
    if (!$validacion[0]) {
        return self::resultado(false, $validacion[1]);
    }

    $monto_parcial = round((float) $monto_parcial, 2);
    if ($monto_parcial <= 0) {
        return self::resultado(false, 'El monto a condonar parcialmente debe ser mayor a cero.');
    }

    $id_gastos_cobranza = (int) $id_gastos_cobranza;
    if ($id_gastos_cobranza <= 0) {
        return self::resultado(false, 'ID de gasto inválido.');
    }

    try {
        $db = new DatabaseSegundometro();

        $row = $db->queryOne(
            "SELECT monto_valor, Id_credito FROM `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
             WHERE id_gastos_cobranza = :id",
            ['id' => $id_gastos_cobranza]
        );

        if (!$row) {
            return self::resultado(false, 'No se encontró el gasto de cobranza.');
        }

        $idCreditoGasto = (int) (self::valorColumnaFila($row, 'Id_credito') ?? self::valorColumnaFila($row, 'id_credito') ?? 0);
        if (self::creditoEnGestionExternaRestringida($idCreditoGasto)) {
            return self::resultado(false, self::mensajeBloqueoGestionExternaGastos());
        }

        $montoMax = (float) (self::valorColumnaFila($row, 'monto_valor') ?? 0);
        if ($monto_parcial >= $montoMax) {
            return self::resultado(false, 'El monto parcial no puede ser mayor o igual al monto total del gasto. Para condonación total usa el botón Condonar.');
        }

        $db->CRUD(
            "UPDATE `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
             SET
                condonacion_parcial_monto  = :monto,
                condonacion_parcial_motivo = :motivo,
                estatus_pago               = 1
             WHERE id_gastos_cobranza = :id",
            [
                'monto'  => $monto_parcial,
                'motivo' => $motivo,
                'id'     => $id_gastos_cobranza
            ]
        );

        return self::resultado(true, 'Condonación parcial guardada correctamente.');

    } catch (\Exception $e) {
        return self::resultado(
            false,
            'Error al guardar la condonación parcial',
            null,
            $e->getMessage()
        );
    }
}

    /**
     * Obtiene el país asociado a un crédito mediante id_persona.
     * Importante: el id_credito corresponde al id de persona en la tabla persona.
     *
     * @param int $idCreditoID del crédito (id de persona)
     * @return array Datos del país: id_pais, nombre_pais, codigo_iso, pais_activo
     */
    public static function getPaisCredito($idCredito)
    {
        error_log("[getPaisCredito] Buscando país para crédito ID: " . $idCredito);
        $qry = "
            SELECT
                p.id_pais,
                COALESCE(pais.nombre, 'México') AS nombre_pais,
                COALESCE(pais.codigo_iso, 'mx') AS codigo_iso,
                COALESCE(pais.activo, 1) AS pais_activo
            FROM persona p
            LEFT JOIN paises pais ON pais.id = p.id_pais
            WHERE p.id = :id_credito
            LIMIT 1
        ";
        $val = ['id_credito' => (int) $idCredito];

        try {
            $db = new Database();
            $r = $db->queryOne($qry, $val);
            error_log("[getPaisCredito] Resultado query: " . ($r ? json_encode($r) : 'NULL'));

            // Si no se encuentra el crédito o no tiene país asignado, default a México
            if (!$r || empty($r['nombre_pais'])) {
                error_log("[getPaisCredito] No encontrado o NULL, retornando México por defecto");
                return [
                    'id_pais' => null,
                    'nombre_pais' => 'México',
                    'codigo_iso' => 'mx',
                    'pais_activo' => 1
                ];
            }

            error_log("[getPaisCredito] País encontrado: " . $r['nombre_pais'] . " (" . $r['codigo_iso'] . ")");
            return $r;
        } catch (\Exception $e) {
            // En caso de error, retornar México por defecto
            error_log("[EstadoCuenta::getPaisCredito] Error: " . $e->getMessage());
            return [
                'id_pais' => null,
                'nombre_pais' => 'México',
                'codigo_iso' => 'mx',
                'pais_activo' => 1
            ];
        }
    }

    /**
     * Consultar datos de crédito/cliente desde Guatemala (registro_croop)
     * Busca por pkey_credito o pkey_cliente
     *
     * @param int $idCredito ID del crédito (pkey_credito)
     * @param int|null $idCliente ID del cliente (pkey_cliente) - opcional
     * @return array Resultado con datos parseados
     */
    public static function getDatosGuatemala($idCredito = null, $idCliente = null)
    {
        error_log("[getDatosGuatemala] INICIO - idCredito=$idCredito, idCliente=$idCliente");
        try {
            error_log("[getDatosGuatemala] Intentando crear conexión DatabaseMaxiGuat...");
            $db = new DatabaseMaxiGuat();
            error_log("[getDatosGuatemala] Conexión creada exitosamente");

            // Construir query dinámicamente según parámetros
            if ($idCredito) {
                $qry = "
                    SELECT
                        id_croop,
                        fk_oferta,
                        fk_persona,
                        pkey_cliente,
                        pkey_credito,
                        request_cliente,
                        response_cliente,
                        request_credito,
                        response_credito,
                        request_adicional,
                        response_adicional,
                        fecha_registro_cliente,
                        fecha_registro_credito,
                        fecha_registro_adicional,
                        estatus
                    FROM registro_croop
                    WHERE pkey_credito = :id
                    LIMIT 1
                ";
                $val = ['id' => $idCredito];
                error_log("[getDatosGuatemala] Query por CREDITO: " . json_encode($val));
            } elseif ($idCliente) {
                $qry = "
                    SELECT
                        id_croop,
                        fk_oferta,
                        fk_persona,
                        pkey_cliente,
                        pkey_credito,
                        request_cliente,
                        response_cliente,
                        request_credito,
                        response_credito,
                        request_adicional,
                        response_adicional,
                        fecha_registro_cliente,
                        fecha_registro_credito,
                        fecha_registro_adicional,
                        estatus
                    FROM registro_croop
                    WHERE pkey_cliente = :id
                    LIMIT 1
                ";
                $val = ['id' => $idCliente];
                error_log("[getDatosGuatemala] Query por CLIENTE: " . json_encode($val));
            } else {
                error_log("[getDatosGuatemala] ERROR: No se proporcionó ID");
                return self::resultado(false, 'Se requiere ID de crédito o cliente');
            }

            error_log("[getDatosGuatemala] Ejecutando queryOne...");
            $registro = $db->queryOne($qry, $val);
            error_log("[getDatosGuatemala] Resultado query: " . ($registro ? 'ENCONTRADO' : 'NULL'));

            if (!$registro) {
                error_log("[getDatosGuatemala] No se encontró registro para ID: " . json_encode($val));
                return self::resultado(false, 'No se encontró registro en Guatemala');
            }

            error_log("[getDatosGuatemala] Registro encontrado, pkey_credito=" . ($registro['pkey_credito'] ?? 'null'));

            // Parsear JSONs
            $requestCliente = json_decode($registro['request_cliente'] ?? '{}', true);
            $requestAdicional = json_decode($registro['request_adicional'] ?? '[]', true);
            $responseCliente = json_decode($registro['response_cliente'] ?? '{}', true);

            // Construir estructura de datos
            $datosCliente = [
                'idCredito' => $registro['pkey_credito'],
                'idCliente' => $registro['pkey_cliente'],
                'nombres' => $requestCliente['Nombre'] ?? '',
                'apellidoPaterno' => $requestCliente['APP'] ?? '',
                'apellidoMaterno' => $requestCliente['APM'] ?? '',
                'nombreCliente' => trim(
                    ($requestCliente['Nombre'] ?? '') . ' ' .
                    ($requestCliente['APP'] ?? '') . ' ' .
                    ($requestCliente['APM'] ?? '')
                ),
                'email' => $requestCliente['Email'] ?? '',
                'celular' => $requestCliente['Celular'] ?? '',
                'fechaNacimiento' => $requestCliente['Fecha_Nac'] ?? '',
                'ciudad' => $requestCliente['Ciudad'] ?? '',
                'calleNumero' => $requestCliente['Calle_Numero'] ?? '',
                'codigoPostal' => $requestCliente['Codigo_Postal'] ?? '',
                'nacionalidad' => $requestCliente['FK_Nacionalidad'] ?? '',
                'paisResidencia' => $requestCliente['FK_PaisResidencia'] ?? '',
                'genero' => $requestCliente['FK_Genero'] ?? '',
                'rfc' => $requestCliente['RFC'] ?? '',
                'curp' => $requestCliente['CURP'] ?? '',
            ];

            // Parsear datos adicionales (array de objetos)
            $datosAdicionales = [];
            if (is_array($requestAdicional)) {
                foreach ($requestAdicional as $item) {
                    if (isset($item['nombre']) && isset($item['valor'])) {
                        $datosAdicionales[$item['nombre']] = $item['valor'];
                    }
                }
            }

            error_log("[getDatosGuatemala] Datos parseados exitosamente, nombreCliente=" . $datosCliente['nombreCliente']);
            return self::resultado(true, 'Datos encontrados', [
                'registro' => $registro,
                'datosCliente' => $datosCliente,
                'datosAdicionales' => $datosAdicionales,
                'requestCliente' => $requestCliente,
                'requestAdicional' => $requestAdicional,
                'responseCliente' => $responseCliente
            ]);

        } catch (\Exception $e) {
            error_log("[getDatosGuatemala] EXCEPTION: " . $e->getMessage());
            error_log("[getDatosGuatemala] Stack trace: " . $e->getTraceAsString());
            return self::resultado(false, 'Error al consultar datos de Guatemala', null, $e->getMessage());
        }
    }


/**
 * @deprecated Método huérfano — no se llama en producción.
 *             Contiene bug de scope ($row no existe en este contexto).
 *             Pendiente eliminar en la próxima refactorización.
 *             Usar actualizarEstatusPagoGastoConMonto() en su lugar.
 */
public static function actualizarEstatusPagoGasto($idGasto, $estatusPago)
{
    // ⚠️ BUG CONOCIDO: $row no existe en este scope — método sin uso activo.
    // No se corrige aquí para no alterar comportamiento; se elimina en refactorización.
    return self::resultado(false, 'Método deprecado — usar actualizarEstatusPagoGastoConMonto()');
}

public static function getHistorialGastosCobranza($idCredito)
{
    $idCredito = (int) $idCredito;
    if ($idCredito <= 0) {
        return self::resultado(false, 'Id de crédito inválido', []);
    }

    $mapFila = static function (array $row): array {
        $montoOriginal = (float) ($row['monto_valor'] ?? 0);
        $condParcial = (float) ($row['condonacion_parcial_monto'] ?? 0);
        $esCondonadoT = (int) ($row['condonado'] ?? 0) === 1;
        $motivoParcial = trim((string) ($row['condonacion_parcial_motivo'] ?? ''));
        $motivoCat = trim((string) ($row['motivo_condonacion_catalogo'] ?? ''));
        $motivoResumen = '—';
        if ($esCondonadoT) {
            // Una regularización automática puede no pertenecer a una campaña. En ese
            // caso conservamos el motivo guardado en el gasto para que el historial
            // explique la causa real y no muestre un motivo genérico engañoso.
            $motivoResumen = $motivoParcial !== ''
                ? (mb_strlen($motivoParcial) > 80 ? mb_substr($motivoParcial, 0, 77) . '...' : $motivoParcial)
                : ($motivoCat !== '' ? $motivoCat : 'Campaña Call Center');
        } elseif ($condParcial > 0) {
            $motivoResumen = $motivoParcial !== ''
                ? (mb_strlen($motivoParcial) > 80 ? mb_substr($motivoParcial, 0, 77) . '...' : $motivoParcial)
                : '—';
        }
        $ini = $row['periodo_inicio'] ?? '';
        $fin = $row['periodo_fin'] ?? '';
        $periodo = '—';
        if ($ini !== '' && $fin !== '') {
            $tsIni = strtotime((string) $ini);
            $tsFin = strtotime((string) $fin);
            if ($tsIni !== false && $tsFin !== false) {
                $periodo = date('d/m/Y', $tsIni) . ' - ' . date('d/m/Y', $tsFin);
            }
        }

        return [
            'id_gasto' => (int) ($row['id_gastos_cobranza'] ?? 0),
            'semana' => $row['SEMANA'] ?? '',
            'periodo' => $periodo,
            'monto_original' => $montoOriginal,
            'condonacion_parcial_monto' => $condParcial,
            'monto_condonado' => (int) ($row['condonado'] ?? 0) === 1 ? $montoOriginal : $condParcial,
            'monto_parcial_pagado' => (float) ($row['monto_parcial_pagado'] ?? 0),
            'parcialidad' => (int) ($row['parcialidad'] ?? 0),
            'motivo_resumen' => $motivoResumen,
            'fecha_condonacion' => !empty($row['fecha_condonacion'])
                ? date('d/m/Y', strtotime((string) $row['fecha_condonacion']))
                : (!empty($row['created_at']) ? date('d/m/Y', strtotime((string) $row['created_at'])) : '—'),
            'fecha_pago' => !empty($row['fecha_pago'])
                ? date('d/m/Y', strtotime((string) $row['fecha_pago']))
                : '—',
            'estatus' => (int) ($row['estatus_pago'] ?? 0),
            'condonado' => (int) ($row['condonado'] ?? 0),
        ];
    };

    try {
        $db = new DatabaseSegundometro();
        $params = ['id_credito' => $idCredito];

        $sqlMotivo = "
            SELECT
                gc.id_gastos_cobranza,
                gc.SEMANA,
                gc.periodo_inicio,
                gc.periodo_fin,
                gc.monto_valor,
                gc.condonacion_parcial_monto,
                gc.condonado,
                gc.estatus_pago,
                gc.fecha_condonacion,
                gc.fecha_pago,
                gc.created_at,
                gc.parcialidad,
                COALESCE(gc.monto_parcial_pagado, 0) AS monto_parcial_pagado,
                gc.condonacion_parcial_motivo,
                (
                    SELECT m.motivo
                    FROM `__SPARTA_SECRET_REDACTED__`.condonaciones_cobranza_detalle ccd2
                    INNER JOIN `__SPARTA_SECRET_REDACTED__`.condonaciones_cobranza cc2
                        ON cc2.id_condonacion = ccd2.id_condonacion
                    LEFT JOIN `__SPARTA_SECRET_REDACTED__`.catalogo_motivos_condonacion m
                        ON m.id = cc2.id_motivo_condonacion
                    WHERE ccd2.id_gastos_cobranza = gc.id_gastos_cobranza
                    ORDER BY cc2.id_condonacion DESC
                    LIMIT 1
                ) AS motivo_condonacion_catalogo
            FROM `__SPARTA_SECRET_REDACTED__`.gastos_cobranza gc
            WHERE gc.Id_credito = :id_credito
              AND (COALESCE(gc.estatus_pago, 0) = 2 OR COALESCE(gc.condonado, 0) = 1)
            ORDER BY gc.periodo_inicio DESC
        ";

        $sqlSinSubquery = "
            SELECT
                gc.id_gastos_cobranza,
                gc.SEMANA,
                gc.periodo_inicio,
                gc.periodo_fin,
                gc.monto_valor,
                gc.condonacion_parcial_monto,
                gc.condonado,
                gc.estatus_pago,
                gc.fecha_condonacion,
                gc.fecha_pago,
                gc.created_at,
                gc.parcialidad,
                COALESCE(gc.monto_parcial_pagado, 0) AS monto_parcial_pagado,
                gc.condonacion_parcial_motivo,
                CAST(NULL AS CHAR(255) CHARACTER SET utf8mb4) AS motivo_condonacion_catalogo
            FROM `__SPARTA_SECRET_REDACTED__`.gastos_cobranza gc
            WHERE gc.Id_credito = :id_credito
              AND (COALESCE(gc.estatus_pago, 0) = 2 OR COALESCE(gc.condonado, 0) = 1)
            ORDER BY gc.periodo_inicio DESC
        ";

        $sqlMinimo = "
            SELECT
                id_gastos_cobranza,
                SEMANA,
                periodo_inicio,
                periodo_fin,
                monto_valor,
                COALESCE(condonacion_parcial_monto, 0) AS condonacion_parcial_monto,
                COALESCE(condonado, 0) AS condonado,
                COALESCE(estatus_pago, 0) AS estatus_pago,
                NULL AS fecha_condonacion,
                NULL AS fecha_pago,
                NULL AS created_at,
                COALESCE(parcialidad, 0) AS parcialidad,
                0 AS monto_parcial_pagado,
                '' AS condonacion_parcial_motivo,
                CAST(NULL AS CHAR(1)) AS motivo_condonacion_catalogo
            FROM `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
            WHERE Id_credito = :id_credito
              AND (COALESCE(estatus_pago, 0) = 2 OR COALESCE(condonado, 0) = 1)
            ORDER BY periodo_inicio DESC
        ";

        $r = null;
        try {
            $r = $db->queryAll($sqlMotivo, $params);
        } catch (\Throwable) {
            try {
                $r = $db->queryAll($sqlSinSubquery, $params);
            } catch (\Throwable) {
                $r = $db->queryAll($sqlMinimo, $params);
            }
        }

        $datos = array_map(static function (array $row) use ($mapFila) {
            return $mapFila($row);
        }, is_array($r) ? $r : []);

        return self::resultado(true, 'Historial recuperado', $datos);
    } catch (\Throwable $e) {
        return self::resultado(false, 'Error al obtener historial', null, $e->getMessage());
    }
}

/**
 * Actualiza estatus_pago y monto_parcial_pagado de un gasto de cobranza.
 *
 * REGLAS DE NEGOCIO:
 *   - estatus_pago = 1 → pago parcial, cliente sigue debiendo
 *   - estatus_pago = 2 → pagado total
 *   - condonacion_parcial_monto NO se toca aquí — es territorio exclusivo del gestor
 *   - $condonacionParcial se acepta por firma pero SOLO lo usa el gestor desde el front
 *
 * @param int   $idGasto
 * @param int   $estatusPago       1 = parcial, 2 = total
 * @param float $montoPagado       Monto que el cliente pagó
 * @param float $condonacionParcial Reservado para gestor — el cron siempre pasa 0
 */
public static function actualizarEstatusPagoGastoConMonto($idGasto, $estatusPago, $montoPagado, $condonacionParcial = 0, $fechaPago = null)
{
    try {
        $db = new DatabaseSegundometro();

        // $fechaPago: fecha real del pago (fechaMovimiento de la API S2).
        // Si no se recibe, se usa la fecha actual como fallback.
        $fechaPago = $fechaPago ?? date('Y-m-d');

        // Si el gestor envía una condonación (desde el front), se registra junto con fecha_condonacion.
        // El cron y el controller de cruce automático siempre pasan condonacionParcial = 0.
        if ((float) $condonacionParcial > 0) {
            // Gestor desde el front — registra condonación, fecha_condonacion y fecha_pago
            $db->CRUD(
                "UPDATE `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
                 SET estatus_pago             = :estatus_pago,
                     monto_parcial_pagado      = :monto_pagado,
                     condonacion_parcial_monto = :condonacion_parcial,
                     fecha_condonacion         = NOW(),
                     fecha_pago               = :fecha_pago
                 WHERE id_gastos_cobranza      = :id_gasto",
                [
                    'estatus_pago'        => (int) $estatusPago,
                    'monto_pagado'        => round((float) $montoPagado, 2),
                    'condonacion_parcial' => round((float) $condonacionParcial, 2),
                    'fecha_pago'          => $fechaPago ?? date('Y-m-d'),
                    'id_gasto'            => (int) $idGasto
                ]
            );
        } else {
            // Cruce automático (cron / controller) — toca estatus, monto y fecha_pago
            // condonacion_parcial_monto NO se toca
            $db->CRUD(
                "UPDATE `__SPARTA_SECRET_REDACTED__`.gastos_cobranza
                 SET estatus_pago         = :estatus_pago,
                     monto_parcial_pagado  = :monto_pagado,
                     fecha_pago           = :fecha_pago
                 WHERE id_gastos_cobranza  = :id_gasto",
                [
                    'estatus_pago' => (int) $estatusPago,
                    'monto_pagado' => round((float) $montoPagado, 2),
                    'fecha_pago'   => $fechaPago ?? date('Y-m-d'),
                    'id_gasto'     => (int) $idGasto
                ]
            );
        }

        return self::resultado(true, 'Estatus y montos actualizados');
    } catch (\Exception $e) {
        return self::resultado(false, 'Error al actualizar gasto', null, $e->getMessage());
    }
}



}
