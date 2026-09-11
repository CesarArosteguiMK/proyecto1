<?php

namespace Models;

use Core\Model;
use Core\Database;
use Core\UsuarioFantasmaReporteria;

class Login extends Model
{
    private const RECUPERACION_ACCESO_TABLA = 'estado_cuenta.login_recuperacion_acceso';
    private const RECUPERACION_ACCESO_MINUTOS = 20;

    private const MODULOS_PERSONALES_PLANTILLA = [
        141 => [
            'nombre' => 'Mis documentos',
            'pestana' => 'Capital Humano',
            'descripcion' => 'Capital Humano > Mis documentos',
        ],
        147 => [
            'nombre' => 'Vacaciones',
            'pestana' => 'Capital Humano',
            'descripcion' => 'Capital Humano > Vacaciones',
        ],
    ];

    private static function asegurarModulosPersonalesPlantilla(Database $db): void
    {
        foreach (self::MODULOS_PERSONALES_PLANTILLA as $moduloId => $datos) {
            $existeModulo = $db->queryOne(
                'SELECT id FROM modulos_web WHERE id = :id LIMIT 1',
                ['id' => $moduloId]
            );
            if (!$existeModulo) {
                $db->CRUD(
                    'INSERT INTO modulos_web (id, nombre, pestana, descripcion, activo)
                     VALUES (:id, :nombre, :pestana, :descripcion, 1)',
                    ['id' => $moduloId] + $datos
                );
            }

            $db->CRUD(
                "INSERT INTO asigna_modulo_web (usuario_id, modulo_web_id)
                 SELECT p.id, :modulo_web_id
                   FROM persona p
                  WHERE LOWER(TRIM(COALESCE(p.estatus, ''))) NOT IN ('baja', 'transito de baja')
                    AND NOT EXISTS (
                        SELECT 1
                          FROM asigna_modulo_web am
                         WHERE am.usuario_id = p.id
                           AND am.modulo_web_id = :modulo_web_id_check
                    )",
                ['modulo_web_id' => $moduloId, 'modulo_web_id_check' => $moduloId]
            );
        }
    }

    public static function validaUsuario($datos)
    {
        $usuario  = trim((string) ($datos['usuario'] ?? ''));
        $password = trim((string) ($datos['password'] ?? ''));

        $queryConPassword = <<<SQL
        SELECT p.id, p.nombres, p.segundo_nombre, p.apellidop, p.apellidom,
            p.numero_empleado, p.user_name, p.password,
            pp.id AS id_puesto, pp.nombre AS nombre_puesto, pp.departamento_id,
            p.session_version, p.force_logout
        FROM persona p
        LEFT JOIN asigna_puesto a ON a.id = (
            SELECT ap.id
            FROM asigna_puesto ap
            WHERE ap.id_persona = p.id
              AND COALESCE(ap.activo, 0) = 1
            ORDER BY ap.id DESC
            LIMIT 1
        )
        LEFT JOIN puesto pp ON pp.id = a.id_puesto
        WHERE p.estatus = 'Activo' AND p.user_name = :usuario AND p.password = :password
        LIMIT 1
        SQL;

        try {
            $db = new Database();

            // Comparación directa, igual que el flujo histórico de Esparta.
            $r = $db->queryOne($queryConPassword, [
                'usuario' => $usuario,
                'password' => $password,
            ]);

            if (!$r) {
                return self::resultado(false, 'Credenciales incorrectas.');
            }

            unset($r['password']);

            if ((int)($r['force_logout'] ?? 0) === 1) {
                $db->CRUD("UPDATE persona SET force_logout = 0 WHERE id = :id", ['id' => $r['id']]);
            }

            return self::resultado(true, 'Credenciales correctas.', $r);

        } catch (\Exception $e) {
            return self::resultado(
                false,
                'Error al procesar la solicitud.',
                null,
                $e->getMessage()
            );
        }
    }

    /**
     * Genera un enlace de un solo uso para recuperar usuario y contraseña.
     * El token real solo existe durante el envío; en la base se conserva su hash.
     */
    public static function solicitarRecuperacionAcceso(string $correo, string $ip = ''): array
    {
        $correo = strtolower(trim($correo));
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return self::resultado(true, 'Solicitud procesada.', ['enviar' => false]);
        }

        try {
            $db = new Database();
            self::asegurarTablaRecuperacionAcceso($db);

            $personas = $db->queryAll(
                "SELECT DISTINCT p.id,
                        p.user_name,
                        TRIM(CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom)) AS nombre,
                        CASE
                            WHEN LOWER(TRIM(COALESCE(p.correo, ''))) = :correo_persona THEN TRIM(p.correo)
                            ELSE TRIM(COALESCE(perf.correo, ''))
                        END AS correo_destino
                   FROM persona p
                   LEFT JOIN perfil perf ON perf.id_persona = p.id
                  WHERE LOWER(TRIM(COALESCE(p.estatus, ''))) = 'activo'
                    AND (
                        LOWER(TRIM(COALESCE(p.correo, ''))) = :correo_busqueda_persona
                        OR LOWER(TRIM(COALESCE(perf.correo, ''))) = :correo_busqueda_perfil
                    )
                  ORDER BY p.id ASC
                  LIMIT 2",
                [
                    'correo_persona' => $correo,
                    'correo_busqueda_persona' => $correo,
                    'correo_busqueda_perfil' => $correo,
                ]
            );

            if (count($personas) !== 1) {
                if (count($personas) > 1) {
                    error_log('Login::solicitarRecuperacionAcceso -> Correo asociado a mas de una cuenta activa. correo_ref=' . substr(hash('sha256', $correo), 0, 12));
                }
                return self::resultado(true, 'Solicitud procesada.', ['enviar' => false]);
            }
            $persona = $personas[0];

            if (empty($persona['correo_destino']) || empty($persona['user_name'])) {
                return self::resultado(true, 'Solicitud procesada.', ['enviar' => false]);
            }

            // Evita que un botón repetido llene la bandeja de entrada. El enlace
            // vigente anterior sigue disponible y nunca se revela al navegador.
            $solicitudReciente = $db->queryOne(
                'SELECT id
                   FROM ' . self::RECUPERACION_ACCESO_TABLA . '
                  WHERE id_persona = :id_persona
                    AND usado_en IS NULL
                    AND solicitado_en >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)
                  ORDER BY id DESC
                  LIMIT 1',
                ['id_persona' => (int) $persona['id']]
            );
            if ($solicitudReciente) {
                return self::resultado(true, 'Solicitud procesada.', ['enviar' => false]);
            }

            $token = bin2hex(random_bytes(32));
            $db->beginTransaction();
            $db->CRUD(
                'UPDATE ' . self::RECUPERACION_ACCESO_TABLA . '
                    SET usado_en = NOW()
                  WHERE id_persona = :id_persona AND usado_en IS NULL',
                ['id_persona' => (int) $persona['id']]
            );
            $db->CRUD(
                'INSERT INTO ' . self::RECUPERACION_ACCESO_TABLA . '
                    (id_persona, correo, token_hash, solicitado_en, expira_en, ip_hash)
                 VALUES
                    (:id_persona, :correo, :token_hash, NOW(), DATE_ADD(NOW(), INTERVAL ' . self::RECUPERACION_ACCESO_MINUTOS . ' MINUTE), :ip_hash)',
                [
                    'id_persona' => (int) $persona['id'],
                    'correo' => strtolower(trim((string) $persona['correo_destino'])),
                    'token_hash' => hash('sha256', $token),
                    'ip_hash' => $ip !== '' ? hash('sha256', $ip) : null,
                ]
            );
            $db->commit();

            return self::resultado(true, 'Solicitud procesada.', [
                'enviar' => true,
                'token' => $token,
                'correo' => trim((string) $persona['correo_destino']),
                'usuario' => trim((string) $persona['user_name']),
                'nombre' => trim((string) $persona['nombre']),
            ]);
        } catch (\Throwable $e) {
            if (isset($db) && $db instanceof Database && $db->inTransaction()) {
                $db->rollback();
            }
            error_log('Login::solicitarRecuperacionAcceso -> ' . $e->getMessage());
            return self::resultado(false, 'No se pudo procesar la solicitud.', null, $e->getMessage());
        }
    }

    public static function obtenerRecuperacionAccesoVigente(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return null;
        }

        try {
            $db = new Database();
            self::asegurarTablaRecuperacionAcceso($db);
            return $db->queryOne(
                'SELECT r.id, r.id_persona, p.user_name,
                        TRIM(CONCAT_WS(\' \', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom)) AS nombre
                   FROM ' . self::RECUPERACION_ACCESO_TABLA . ' r
                   INNER JOIN persona p ON p.id = r.id_persona
                  WHERE r.token_hash = :token_hash
                    AND r.usado_en IS NULL
                    AND r.expira_en >= NOW()
                    AND LOWER(TRIM(COALESCE(p.estatus, \'\'))) = \'activo\'
                  LIMIT 1',
                ['token_hash' => hash('sha256', $token)]
            );
        } catch (\Throwable $e) {
            error_log('Login::obtenerRecuperacionAccesoVigente -> ' . $e->getMessage());
            return null;
        }
    }

    public static function restablecerAcceso(string $token, string $nuevaContrasena): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return self::resultado(false, 'El enlace ya no es válido. Solicita uno nuevo.');
        }

        if ($nuevaContrasena === '') {
            return self::resultado(false, 'Escribe una contraseña nueva.');
        }

        try {
            $db = new Database();
            self::asegurarTablaRecuperacionAcceso($db);
            $db->beginTransaction();

            $recuperacion = $db->queryOne(
                'SELECT r.id, r.id_persona, p.user_name
                   FROM ' . self::RECUPERACION_ACCESO_TABLA . ' r
                   INNER JOIN persona p ON p.id = r.id_persona
                  WHERE r.token_hash = :token_hash
                    AND r.usado_en IS NULL
                    AND r.expira_en >= NOW()
                    AND LOWER(TRIM(COALESCE(p.estatus, \'\'))) = \'activo\'
                  LIMIT 1 FOR UPDATE',
                ['token_hash' => hash('sha256', $token)]
            );

            if (!$recuperacion) {
                $db->rollback();
                return self::resultado(false, 'El enlace ya no es válido o expiró. Solicita uno nuevo.');
            }

            $db->CRUD(
                'UPDATE persona
                    SET password = :password,
                        session_version = COALESCE(session_version, 0) + 1,
                        force_logout = 1
                  WHERE id = :id_persona',
                [
                    // Esparta valida actualmente la contraseña mediante comparación
                    // directa; la recuperación debe conservar el mismo formato.
                    'password' => $nuevaContrasena,
                    'id_persona' => (int) $recuperacion['id_persona'],
                ]
            );
            $db->CRUD(
                'UPDATE ' . self::RECUPERACION_ACCESO_TABLA . '
                    SET usado_en = NOW()
                  WHERE id = :id',
                ['id' => (int) $recuperacion['id']]
            );
            $db->commit();

            return self::resultado(true, 'Tu acceso fue actualizado correctamente.', [
                'usuario' => (string) $recuperacion['user_name'],
            ]);
        } catch (\Throwable $e) {
            if (isset($db) && $db instanceof Database && $db->inTransaction()) {
                $db->rollback();
            }
            error_log('Login::restablecerAcceso -> ' . $e->getMessage());
            return self::resultado(false, 'No se pudo actualizar la contraseña. Intenta nuevamente.', null, $e->getMessage());
        }
    }

    private static function asegurarTablaRecuperacionAcceso(Database $db): void
    {
        $db->CRUD(
            'CREATE TABLE IF NOT EXISTS ' . self::RECUPERACION_ACCESO_TABLA . ' (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                id_persona INT NOT NULL,
                correo VARCHAR(190) NOT NULL,
                token_hash CHAR(64) NOT NULL,
                solicitado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                expira_en DATETIME NOT NULL,
                usado_en DATETIME NULL DEFAULT NULL,
                ip_hash CHAR(64) NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_login_recuperacion_token (token_hash),
                KEY idx_login_recuperacion_persona (id_persona, usado_en, expira_en),
                KEY idx_login_recuperacion_solicitud (solicitado_en)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public static function getModulosUsuario($idPersona)
    {
        $idPersona = (int) $idPersona;
        if ($idPersona <= 0) {
            return [];
        }

        $query = <<<SQL
        SELECT p.user_name AS user_name, am.modulo_web_id AS modulo_web_id
        FROM persona p
        LEFT JOIN asigna_modulo_web am ON am.usuario_id = p.id
        WHERE p.id = :idPersona
        SQL;

        try {
            $db = new Database();
            $rows = $db->queryAll($query, ['idPersona' => $idPersona]);
        } catch (\Throwable $e) {
            return [];
        }

        $first = $rows[0] ?? null;
        if ($first && UsuarioFantasmaReporteria::matchUsername($first['user_name'] ?? $first['USER_NAME'] ?? null)) {
            return [UsuarioFantasmaReporteria::MODULO_COMPARATIVAS];
        }

        // Esta ruta se ejecuta al construir cada menú. No debe sembrar permisos
        // ni recorrer a toda la plantilla: en producción eso provocaba esperas,
        // bloqueos o una lista vacía si el usuario de BD era solo de lectura.
        // Los módulos personales universales se incorporan abajo en memoria.

        $ids = [];
        foreach ($rows as $row) {
            $id = $row['modulo_web_id'] ?? $row['MODULO_WEB_ID'] ?? null;
            if ($id !== null && $id !== '') {
                $ids[] = (int) $id;
            }
        }
        $ids = array_values(array_unique($ids));
        /* Módulo 19 = «Cartera actual» (Analítica); no inyectar Panel Admin (27). Solo 25 puede unificarse con 27. */
        if (in_array(25, $ids, true) && !in_array(27, $ids, true)) {
            $ids[] = 27;
            $ids = array_values(array_unique($ids));
        }
        foreach ([141, 147] as $moduloPersonal) {
            if (!in_array($moduloPersonal, $ids, true)) {
                $ids[] = $moduloPersonal;
            }
        }
        return $ids;
    }
}
