<?php

namespace Models;

use Core\Database;
use Core\Model;

class Atlas extends Model
{
    public const MODULO_ATLAS_SUCURSAL_PASO1 = 129;
    public const MODULO_ATLAS_SUCURSAL_PASO2 = 130;
    public const MODULO_ATLAS_RUTAS_COMBO_GESTOR_NIVELES = 138;
    public const MODULO_ATLAS_CREDITOS_OPERACION = 139;
    public const MODULO_ATLAS_RIESGOS_OPERATIVOS = 148;
    private const MODULOS_ATLAS_IDS = [129, 130, 132, 133, 134, 135, 136, 137, 138, 139, 148];

    private static function asegurarPermisosSucursalesAtlas(Database $db): void
    {
        $permisos = [
            self::MODULO_ATLAS_SUCURSAL_PASO1 => [
                'nombre' => 'Atlas Sucursales Paso 1',
                'descripcion' => 'Permite capturar datos base, fiscales, bancarios y ubicacion de sucursales.',
            ],
            self::MODULO_ATLAS_SUCURSAL_PASO2 => [
                'nombre' => 'Atlas Sucursales Paso 2',
                'descripcion' => 'Permite capturar la asignacion operativa de gestores para sucursales.',
            ],
            132 => [
                'pestana' => 'Atlas',
                'nombre' => 'Atlas Rutas de gestores',
                'descripcion' => 'Acceso al modulo operativo de rutas de gestores.',
            ],
            133 => [
                'pestana' => 'Atlas',
                'nombre' => 'Atlas Sucursales',
                'descripcion' => 'Acceso al modulo de sucursales Atlas.',
            ],
            134 => [
                'pestana' => 'Atlas',
                'nombre' => 'Atlas Catalogos Comerciales',
                'descripcion' => 'Acceso a catalogos comerciales de Atlas.',
            ],
            135 => [
                'pestana' => 'Atlas',
                'nombre' => 'Atlas Presupuestos',
                'descripcion' => 'Acceso al modulo de presupuestos Atlas.',
            ],
            136 => [
                'pestana' => 'Atlas',
                'nombre' => 'Atlas Notificaciones App',
                'descripcion' => 'Acceso al modulo de notificaciones Atlas App.',
            ],
            137 => [
                'pestana' => 'Atlas',
                'nombre' => 'Atlas Accesos Atlas',
                'descripcion' => 'Acceso al modulo de accesos Atlas.',
            ],
            self::MODULO_ATLAS_CREDITOS_OPERACION => [
                'pestana' => 'Atlas',
                'nombre' => 'Atlas Creditos en Operacion',
                'descripcion' => 'Acceso al modulo de creditos de Maxi sincronizados para operacion Atlas.',
            ],
            self::MODULO_ATLAS_RIESGOS_OPERATIVOS => [
                'pestana' => 'Atlas',
                'nombre' => 'Atlas Riesgos Operativos',
                'descripcion' => 'Detecta agencias o distribuidores detenidos en Sparta que aun registran venta en Maxi.',
            ],
            self::MODULO_ATLAS_RUTAS_COMBO_GESTOR_NIVELES => [
                'pestana' => 'Permisos especiales',
                'nombre' => 'Combo gestor niveles de puesto',
                'descripcion' => 'Permite ver todos los niveles disponibles en el combo de gestor para crear rutas Atlas. No debe asignarse a gestores.',
            ],
        ];

        foreach ($permisos as $id => $permiso) {
            $datos = [
                'id' => (int)$id,
                'pestana' => $permiso['pestana'] ?? 'Permisos especiales',
                'nombre' => $permiso['nombre'],
                'descripcion' => $permiso['descripcion'],
            ];
            $existe = $db->queryOne("SELECT id FROM modulos_web WHERE id = :id LIMIT 1", ['id' => (int)$id]);
            if ($existe) {
                $db->CRUD("
                    UPDATE modulos_web
                    SET pestana = :pestana,
                        nombre = :nombre,
                        descripcion = :descripcion,
                        activo = 1
                    WHERE id = :id
                ", $datos);
                continue;
            }
            $db->CRUD("
                INSERT INTO modulos_web (id, pestana, nombre, descripcion, activo)
                VALUES (:id, :pestana, :nombre, :descripcion, 1)
            ", $datos);
        }
    }

    public static function permisosSucursalAtlas(int $usuarioId): array
    {
        try {
            $db = new Database();
            self::asegurarPermisosSucursalesAtlas($db);
        } catch (\Throwable $e) {
            // La pantalla puede seguir cargando; el guardado backend vuelve a validar permisos.
        }

        $mods = array_map('intval', (array)($_SESSION['modulos'] ?? []));
        $admin = in_array(1, $mods, true) || in_array(4, $mods, true);

        return [
            'paso1' => $admin || in_array(self::MODULO_ATLAS_SUCURSAL_PASO1, $mods, true),
            'paso2' => $admin || in_array(self::MODULO_ATLAS_SUCURSAL_PASO2, $mods, true),
            'modulo_paso1' => self::MODULO_ATLAS_SUCURSAL_PASO1,
            'modulo_paso2' => self::MODULO_ATLAS_SUCURSAL_PASO2,
            'usuario_id' => $usuarioId,
        ];
    }

    private static function asegurarColumnasPasoSucursal(Database $db): void
    {
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'paso_datos_completos', "TINYINT(1) NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'paso_datos_completos_at', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'paso_asignacion_completa', "TINYINT(1) NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'paso_asignacion_completa_at', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'calle', "VARCHAR(180) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'numero_exterior', "VARCHAR(40) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'numero_interior', "VARCHAR(80) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'colonia', "VARCHAR(120) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'origen_alta', "VARCHAR(40) NOT NULL DEFAULT 'manual'");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'fecha_carga_excel', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'divisional_persona_id', "INT NULL AFTER divisional_id");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'regional_persona_id', "INT NULL AFTER regional_id");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'supervisor_persona_id', "INT NULL AFTER supervisor_id");
        self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'asesor_persona_id', "INT NULL AFTER asesor_id");
    }

    private static function asegurarConfiguracionAtlas(Database $db): void
    {
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_configuracion (
                clave VARCHAR(120) NOT NULL,
                valor TEXT NULL,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (clave)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private static function getConfiguracionCalidadSucursales(Database $db): array
    {
        self::asegurarConfiguracionAtlas($db);
        $row = $db->queryOne(
            "SELECT valor FROM atlas_configuracion WHERE clave = 'atlas_sucursales_sin_telefono_es_error' LIMIT 1"
        );
        return [
            'sin_telefono_es_error' => (int)($row['valor'] ?? 0) === 1 ? 1 : 0,
        ];
    }

    private static function minutosDesdeHoraConfig(?string $hora, int $fallback): int
    {
        $raw = trim((string)$hora);
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $raw, $m)) {
            return $fallback;
        }
        return ((int)$m[1] * 60) + (int)$m[2];
    }

    private static function horaConfigDesdeMinutos(int $minutos): string
    {
        $minutos = max(0, min(23 * 60 + 59, $minutos));
        return str_pad((string)intdiv($minutos, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string)($minutos % 60), 2, '0', STR_PAD_LEFT);
    }

    private static function getConfiguracionHorarioOperativoRutas(Database $db): array
    {
        self::asegurarConfiguracionAtlas($db);
        $default = ['inicio' => '08:00', 'fin' => '20:00'];
        $row = $db->queryOne("SELECT valor FROM atlas_configuracion WHERE clave = 'atlas_rutas_horario_operativo' LIMIT 1");
        if (!$row) {
            $db->CRUD(
                "INSERT INTO atlas_configuracion (clave, valor)
                 VALUES ('atlas_rutas_horario_operativo', :valor)",
                ['valor' => json_encode($default, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
            );
        }
        $valor = json_decode((string)($row['valor'] ?? ''), true);
        if (!is_array($valor)) $valor = [];
        $inicioMin = self::minutosDesdeHoraConfig($valor['inicio'] ?? null, 8 * 60);
        $finMin = self::minutosDesdeHoraConfig($valor['fin'] ?? null, 20 * 60);
        if ($finMin <= $inicioMin) {
            $inicioMin = 8 * 60;
            $finMin = 20 * 60;
        }
        return [
            'inicio' => self::horaConfigDesdeMinutos($inicioMin),
            'fin' => self::horaConfigDesdeMinutos($finMin),
            'inicio_minutos' => $inicioMin,
            'fin_minutos' => $finMin,
            'duracion_minutos' => $finMin - $inicioMin,
        ];
    }

    public static function guardarConfiguracionCalidadSucursales(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarConfiguracionAtlas($db);
            $sinTelefonoEsError = self::activoVal($input['sin_telefono_es_error'] ?? 0);
            $db->CRUD(
                "INSERT INTO atlas_configuracion (clave, valor)
                 VALUES ('atlas_sucursales_sin_telefono_es_error', :valor)
                 ON DUPLICATE KEY UPDATE valor = VALUES(valor)",
                ['valor' => (string)$sinTelefonoEsError]
            );
            return [
                'success' => true,
                'mensaje' => 'Configuracion guardada.',
                'datos' => ['sin_telefono_es_error' => $sinTelefonoEsError],
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudo guardar la configuracion.',
                'error' => $e->getMessage(),
            ];
        }
    }

    public static function guardarConfiguracionHorarioOperativoRutas(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarConfiguracionAtlas($db);
            $inicioMin = self::minutosDesdeHoraConfig(self::nullableStr($input['inicio'] ?? null), -1);
            $finMin = self::minutosDesdeHoraConfig(self::nullableStr($input['fin'] ?? null), -1);
            if ($inicioMin < 0 || $finMin < 0 || $finMin <= $inicioMin) {
                return ['success' => false, 'mensaje' => 'Captura un horario operativo valido. La hora fin debe ser mayor a la hora inicio.'];
            }
            $valor = [
                'inicio' => self::horaConfigDesdeMinutos($inicioMin),
                'fin' => self::horaConfigDesdeMinutos($finMin),
            ];
            $db->CRUD(
                "INSERT INTO atlas_configuracion (clave, valor)
                 VALUES ('atlas_rutas_horario_operativo', :valor)
                 ON DUPLICATE KEY UPDATE valor = VALUES(valor)",
                ['valor' => json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
            );
            return [
                'success' => true,
                'mensaje' => 'Horario operativo guardado.',
                'datos' => self::getConfiguracionHorarioOperativoRutas($db),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudo guardar el horario operativo.',
                'error' => $e->getMessage(),
            ];
        }
    }

    private static function asegurarDistribuidoresAtlas(Database $db): void
    {
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'nombre_comercial', "VARCHAR(180) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'razon_social', "VARCHAR(220) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'rfc', "VARCHAR(20) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'tipo_distribuidor', "VARCHAR(60) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'estatus', "VARCHAR(40) NOT NULL DEFAULT 'activo'");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'fecha_baja', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'nombre_contacto', "VARCHAR(180) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'telefono_contacto', "VARCHAR(40) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'telefono_secundario', "VARCHAR(40) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'email_contacto', "VARCHAR(180) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'regimen_fiscal', "VARCHAR(180) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'constancia_fiscal_url', "TEXT NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'constancia_fiscal_nombre', "VARCHAR(220) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'constancia_fiscal_at', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'banco_deposito', "VARCHAR(120) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'titular_deposito', "VARCHAR(180) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'cuenta_deposito', "VARCHAR(40) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'clabe_deposito', "VARCHAR(18) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'estado_cuenta_url', "TEXT NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'estado_cuenta_nombre', "VARCHAR(220) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'estado_cuenta_at', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'tipo_motos', "VARCHAR(120) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'canal_venta', "VARCHAR(120) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'horario_atencion', "VARCHAR(180) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'dias_operacion', "VARCHAR(120) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'requiere_cita', "TINYINT(1) NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'tiempo_promedio_entrega', "VARCHAR(120) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'bloqueo_vigencia', "VARCHAR(20) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'bloqueo_fin_at', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'created_by', "INT NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'updated_by', "INT NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'deleted_at', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'observaciones', "TEXT NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'motivo_bloqueo', "VARCHAR(250) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'fecha_validacion', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_catalogo_distribuidores', 'validado_por', "INT NULL");

        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_catalogo_distribuidor_tipo_moto (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(120) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_atlas_dist_tipo_moto_nombre (nombre)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_catalogo_distribuidor_canal_venta (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(120) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_atlas_dist_canal_venta_nombre (nombre)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        self::sembrarCatalogoDistribuidor($db, 'atlas_catalogo_distribuidor_tipo_moto', ['Nuevas', 'Usadas', 'Adjudicadas', 'Seminuevas']);
        self::sembrarCatalogoDistribuidor($db, 'atlas_catalogo_distribuidor_canal_venta', ['Piso', 'Digital', 'Financiamiento', 'Marketplace', 'Convenio', 'Referido']);

        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_asigna_presencia_distribuidor (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                distribuidor_id BIGINT NOT NULL,
                estado_id INT UNSIGNED NOT NULL,
                municipio_id INT UNSIGNED NOT NULL,
                estado VARCHAR(150) NOT NULL,
                municipio VARCHAR(180) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_atlas_pres_dist_mun (distribuidor_id, municipio_id),
                KEY idx_atlas_pres_dist_activo (distribuidor_id, activo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_distribuidor_bitacora (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                distribuidor_id BIGINT NOT NULL,
                evento VARCHAR(80) NOT NULL,
                estatus_anterior VARCHAR(40) NULL,
                estatus_nuevo VARCHAR(40) NULL,
                motivo VARCHAR(250) NULL,
                bloqueo_vigencia VARCHAR(20) NULL,
                bloqueo_fin_at DATETIME NULL,
                usuario_id INT NULL,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_dist_bitacora_dist (distribuidor_id, fecha_alta)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        self::reactivarDistribuidoresVencidos($db);

        $db->CRUD("
            UPDATE atlas_catalogo_distribuidores
            SET nombre_comercial = COALESCE(NULLIF(nombre_comercial, ''), nombre),
                razon_social = COALESCE(NULLIF(razon_social, ''), nombre),
                estatus = CASE WHEN COALESCE(activo, 1) = 1 THEN COALESCE(NULLIF(estatus, ''), 'activo') ELSE 'inactivo' END
            WHERE nombre_comercial IS NULL
               OR nombre_comercial = ''
               OR razon_social IS NULL
               OR razon_social = ''
               OR estatus IS NULL
               OR estatus = ''
        ");
    }

    private static function asegurarTablaPlantillasNotificaciones(Database $db): void
    {
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_notificaciones_plantillas (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(150) NOT NULL,
                categoria VARCHAR(80) NOT NULL,
                asunto VARCHAR(180) NULL,
                mensaje_texto TEXT NULL,
                imagen_url TEXT NULL,
                html LONGTEXT NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_notif_plantillas_categoria (categoria),
                KEY idx_atlas_notif_plantillas_activo (activo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $semillas = [
            [
                'nombre' => 'Feliz cumpleaÃƒÂ±os',
                'categoria' => 'cumpleanos',
                'asunto' => 'Feliz cumpleaÃƒÂ±os',
                'mensaje_texto' => 'Hoy celebramos contigo. Que este nuevo aÃƒÂ±o venga lleno de salud, alegrÃƒÂ­a y grandes momentos.',
                'html' => '<h2>Ã‚Â¡Feliz cumpleaÃƒÂ±os!</h2><p>Hoy celebramos contigo. Que este nuevo aÃƒÂ±o venga lleno de salud, alegrÃƒÂ­a y grandes momentos.</p><p><strong>Gracias por ser parte de Atlas.</strong></p>',
            ],
            [
                'nombre' => 'Avance de venta',
                'categoria' => 'avance_venta',
                'asunto' => 'Avance de venta',
                'mensaje_texto' => 'Tenemos una actualizaciÃƒÂ³n importante sobre tu avance de venta. Revisa el detalle y continÃƒÂºa con el seguimiento.',
                'html' => '<h2>Avance de venta</h2><p>Tenemos una actualizaciÃƒÂ³n importante sobre tu avance de venta.</p><ul><li>Revisa el detalle.</li><li>Da seguimiento oportuno.</li><li>ContinÃƒÂºa con el proceso indicado.</li></ul>',
            ],
            [
                'nombre' => 'NotificaciÃƒÂ³n especial',
                'categoria' => 'notificacion_especial',
                'asunto' => 'NotificaciÃƒÂ³n especial',
                'mensaje_texto' => 'Tenemos informaciÃƒÂ³n importante para ti. Revisa esta notificaciÃƒÂ³n y atiende las indicaciones correspondientes.',
                'html' => '<h2>NotificaciÃƒÂ³n especial</h2><p>Tenemos informaciÃƒÂ³n importante para ti. Revisa esta notificaciÃƒÂ³n y atiende las indicaciones correspondientes.</p>',
            ],
            [
                'nombre' => 'AtenciÃƒÂ³n al colaborador',
                'categoria' => 'atencion_colaborador',
                'asunto' => 'AtenciÃƒÂ³n al colaborador',
                'mensaje_texto' => 'Queremos acompaÃƒÂ±arte y darte seguimiento. Por favor revisa la informaciÃƒÂ³n y comunÃƒÂ­cate si necesitas apoyo.',
                'html' => '<h2>AtenciÃƒÂ³n al colaborador</h2><p>Queremos acompaÃƒÂ±arte y darte seguimiento.</p><p>Por favor revisa la informaciÃƒÂ³n y comunÃƒÂ­cate si necesitas apoyo.</p>',
            ],
        ];

        foreach ($semillas as $semilla) {
            $db->CRUD("
                INSERT INTO atlas_notificaciones_plantillas
                    (nombre, categoria, asunto, mensaje_texto, html, activo)
                SELECT :nombre, :categoria, :asunto, :mensaje_texto, :html, 1
                WHERE NOT EXISTS (
                    SELECT 1
                    FROM atlas_notificaciones_plantillas
                    WHERE categoria = :categoria2
                      AND nombre = :nombre2
                    LIMIT 1
                )
            ", [
                'nombre' => $semilla['nombre'],
                'categoria' => $semilla['categoria'],
                'asunto' => $semilla['asunto'],
                'mensaje_texto' => $semilla['mensaje_texto'],
                'html' => $semilla['html'],
                'categoria2' => $semilla['categoria'],
                'nombre2' => $semilla['nombre'],
            ]);
        }
    }

    public static function getPlantillasNotificaciones(): array
    {
        try {
            $db = new Database();
            self::asegurarTablaPlantillasNotificaciones($db);
            $datos = $db->queryAll("
                SELECT
                    id,
                    nombre,
                    categoria,
                    asunto,
                    mensaje_texto,
                    imagen_url,
                    html,
                    activo,
                    DATE_FORMAT(fecha_alta, '%d/%m/%Y %H:%i') AS fecha_alta_fmt,
                    DATE_FORMAT(fecha_actualizacion, '%d/%m/%Y %H:%i') AS fecha_actualizacion_fmt
                FROM atlas_notificaciones_plantillas
                ORDER BY activo DESC, categoria ASC, nombre ASC, id ASC
            ");

            return [
                'success' => true,
                'mensaje' => 'Plantillas obtenidas.',
                'datos' => $datos,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudieron obtener las plantillas.',
                'error' => $e->getMessage(),
                'datos' => [],
            ];
        }
    }

    public static function guardarPlantillaNotificacion(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarTablaPlantillasNotificaciones($db);

            $id = self::intVal($input['id'] ?? 0);
            $datos = [
                'nombre' => self::strVal($input['nombre'] ?? ''),
                'categoria' => self::strVal($input['categoria'] ?? ''),
                'asunto' => self::nullableStr($input['asunto'] ?? null),
                'mensaje_texto' => self::nullableStr($input['mensaje_texto'] ?? null),
                'imagen_url' => self::nullableStr($input['imagen_url'] ?? null),
                'html' => self::strVal($input['html'] ?? ''),
                'activo' => self::activoVal($input['activo'] ?? 1),
            ];

            if ($datos['nombre'] === '' || $datos['categoria'] === '' || $datos['html'] === '') {
                return ['success' => false, 'mensaje' => 'Captura nombre, categorÃƒÂ­a y contenido HTML.'];
            }

            if ($id > 0) {
                $datos['id'] = $id;
                $db->CRUD("
                    UPDATE atlas_notificaciones_plantillas
                    SET nombre = :nombre,
                        categoria = :categoria,
                        asunto = :asunto,
                        mensaje_texto = :mensaje_texto,
                        imagen_url = :imagen_url,
                        html = :html,
                        activo = :activo
                    WHERE id = :id
                ", $datos);
                return ['success' => true, 'mensaje' => 'Plantilla actualizada.', 'id' => $id];
            }

            $db->CRUD("
                INSERT INTO atlas_notificaciones_plantillas
                    (nombre, categoria, asunto, mensaje_texto, imagen_url, html, activo)
                VALUES
                    (:nombre, :categoria, :asunto, :mensaje_texto, :imagen_url, :html, :activo)
            ", $datos);

            return ['success' => true, 'mensaje' => 'Plantilla agregada.', 'id' => $db->lastInsertId()];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo guardar la plantilla.', 'error' => $e->getMessage()];
        }
    }

    public static function getUsuariosNotificacionesDisponibles(): array
    {
        try {
            $db = new Database();
            $datos = $db->queryAll("
                SELECT
                    t.id,
                    t.app,
                    t.user_id,
                    t.external_id,
                    CONCAT(LEFT(t.expo_push_token, 18), '...') AS token_corto,
                    t.platform,
                    t.device_name,
                    t.app_version,
                    t.is_active,
                    DATE_FORMAT(t.last_seen_at, '%d/%m/%Y %H:%i') AS last_seen_at_fmt,
                    DATE_FORMAT(t.created_at, '%d/%m/%Y %H:%i') AS created_at_fmt,
                    DATE_FORMAT(t.updated_at, '%d/%m/%Y %H:%i') AS updated_at_fmt,
                    p.id AS persona_match_id,
                    p.numero_empleado,
                    p.correo,
                    TRIM(CONCAT_WS(' ',
                        NULLIF(TRIM(p.nombres), ''),
                        NULLIF(TRIM(p.segundo_nombre), ''),
                        NULLIF(TRIM(p.apellidop), ''),
                        NULLIF(TRIM(p.apellidom), '')
                    )) AS nombre
                FROM atlas_push_tokens t
                LEFT JOIN persona p
                    ON (t.user_id REGEXP '^[0-9]+$' AND p.id = CAST(t.user_id AS UNSIGNED))
                    OR (TRIM(COALESCE(t.external_id, '')) <> '' AND p.numero_empleado = t.external_id)
                WHERE t.app = 'atlas'
                  AND TRIM(COALESCE(t.expo_push_token, '')) <> ''
                ORDER BY t.last_seen_at DESC, t.updated_at DESC, t.id DESC
            ");

            $totales = [
                'total' => count($datos),
                'android' => 0,
                'ios' => 0,
                'sin_plataforma' => 0,
            ];
            foreach ($datos as $row) {
                $platform = strtolower(trim((string)($row['platform'] ?? '')));
                if ($platform === 'android') {
                    $totales['android']++;
                } elseif ($platform === 'ios') {
                    $totales['ios']++;
                } else {
                    $totales['sin_plataforma']++;
                }
            }

            return [
                'success' => true,
                'mensaje' => 'Usuarios disponibles obtenidos desde la base local.',
                'datos' => $datos,
                'totales' => $totales,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudieron obtener los usuarios disponibles.',
                'error' => $e->getMessage(),
                'datos' => [],
            ];
        }
    }

    public static function getHistorialNotificacionesApp(): array
    {
        try {
            $db = new Database();
            $datos = $db->queryAll("
                SELECT
                    n.id,
                    n.type,
                    n.notification_type,
                    n.titulo,
                    n.mensaje,
                    DATE_FORMAT(n.created_at, '%d/%m/%Y %H:%i') AS created_at_fmt,
                    COUNT(DISTINCT un.id) AS total_destinatarios,
                    SUM(CASE WHEN un.is_read = 1 THEN 1 ELSE 0 END) AS total_leidas,
                    SUM(CASE WHEN un.is_active = 1 THEN 1 ELSE 0 END) AS total_activas,
                    DATE_FORMAT(MAX(COALESCE(un.sent_at, un.created_at, n.created_at)), '%d/%m/%Y %H:%i') AS ultima_actividad_fmt,
                    MAX(un.user_id) AS user_id_ref,
                    MAX(un.external_id) AS external_id_ref,
                    MAX(p.correo) AS correo_ref,
                    MAX(TRIM(CONCAT_WS(' ',
                        NULLIF(TRIM(p.nombres), ''),
                        NULLIF(TRIM(p.segundo_nombre), ''),
                        NULLIF(TRIM(p.apellidop), ''),
                        NULLIF(TRIM(p.apellidom), '')
                    ))) AS nombre_ref
                FROM atlas_notifications n
                LEFT JOIN atlas_user_notifications un ON un.notification_id = n.id
                LEFT JOIN persona p
                    ON (un.user_id REGEXP '^[0-9]+$' AND p.id = CAST(un.user_id AS UNSIGNED))
                    OR (TRIM(COALESCE(un.external_id, '')) <> '' AND p.numero_empleado = un.external_id)
                GROUP BY n.id, n.type, n.notification_type, n.titulo, n.mensaje, n.created_at
                ORDER BY n.created_at DESC, n.id DESC
                LIMIT 250
            ");

            foreach ($datos as &$row) {
                $total = (int)($row['total_destinatarios'] ?? 0);
                $nombre = trim((string)($row['nombre_ref'] ?? ''));
                $externalId = trim((string)($row['external_id_ref'] ?? ''));
                $userId = trim((string)($row['user_id_ref'] ?? ''));
                if ($total <= 1) {
                    $row['alcance'] = 'usuario';
                    $row['alcance_nombre'] = $nombre !== ''
                        ? $nombre
                        : 'Usuario ' . ($externalId !== '' ? $externalId : ($userId !== '' ? $userId : 'sin identificar'));
                } else {
                    $row['alcance'] = 'campania';
                    $row['alcance_nombre'] = 'CampaÃƒÂ±a a ' . $total . ' usuarios';
                }
            }
            unset($row);

            return [
                'success' => true,
                'mensaje' => 'Historial de notificaciones obtenido.',
                'datos' => $datos,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudo obtener el historial de notificaciones.',
                'error' => $e->getMessage(),
                'datos' => [],
            ];
        }
    }

    public static function getSucursales(): array
    {
        try {
            $db = new Database();
            self::asegurarColumnasPasoSucursal($db);
            self::asegurarDistribuidoresAtlas($db);
            self::asegurarResponsablesPersonaAtlas($db);
            self::asegurarPresupuestosAtlas($db);
            self::sincronizarCatalogosDesdePresupuestos($db);
            $configuracionCalidad = self::getConfiguracionCalidadSucursales($db);
            $datos = $db->queryAll(
                "
                SELECT
                    s.id,
                    s.fk_sucursal,
                    s.distribuidor_id,
                    d.nombre AS distribuidor_nombre,
                    s.sucursal,
                    COALESCE(NULLIF(TRIM(s.direccion_sucursal), ''), '') AS direccion,
                    s.coordenadas,
                    s.latitud,
                    s.longitud,
                    s.estado,
                    s.municipio,
                    s.localidad,
                    s.colonia,
                    s.codigo_postal,
                    s.asesor_id,
                    s.asesor_persona_id,
                    COALESCE(NULLIF(TRIM(CONCAT_WS(' ', pase.nombres, pase.segundo_nombre, pase.apellidop, pase.apellidom)), ''), ase.nombre) AS asesor_nombre,
                    s.clasificacion_id,
                    c.nombre AS clasificacion_nombre,
                    c.icon_font AS clasificacion_icon_font,
                    c.color_hex AS clasificacion_color_hex,
                    s.paso_datos_completos,
                    s.paso_datos_completos_at,
                    DATE_FORMAT(s.paso_datos_completos_at, '%d/%m/%Y %H:%i') AS paso_datos_completos_at_fmt,
                    s.paso_asignacion_completa,
                    s.paso_asignacion_completa_at,
                    DATE_FORMAT(s.paso_asignacion_completa_at, '%d/%m/%Y %H:%i') AS paso_asignacion_completa_at_fmt,
                    s.calle,
                    s.numero_exterior,
                    s.numero_interior,
                    s.activo,
                    s.fecha_alta,
                    DATE_FORMAT(s.fecha_alta, '%d/%m/%Y %H:%i') AS fecha_alta_fmt,
                    CASE
                        WHEN s.fecha_alta IS NOT NULL
                         AND YEAR(s.fecha_alta) = YEAR(CURDATE())
                         AND MONTH(s.fecha_alta) = MONTH(CURDATE())
                        THEN 1 ELSE 0
                    END AS es_nuevo_ingreso,
                    s.fecha_actualizacion,
                    0 AS pendiente_catalogo,
                    CASE WHEN s.origen_alta = 'presupuesto_excel' THEN 1 ELSE 0 END AS origen_excel,
                    CASE WHEN s.origen_alta = 'presupuesto_excel' THEN s.fecha_carga_excel ELSE NULL END AS fecha_carga_excel,
                    CASE WHEN s.origen_alta = 'presupuesto_excel' THEN DATE_FORMAT(s.fecha_carga_excel, '%d/%m/%Y %H:%i') ELSE NULL END AS fecha_carga_excel_fmt,
                    CASE WHEN s.origen_alta = 'presupuesto_excel' THEN DATEDIFF(CURDATE(), DATE(s.fecha_carga_excel)) ELSE NULL END AS dias_antiguedad,
                    CASE
                        WHEN s.origen_alta <> 'presupuesto_excel' OR s.fecha_carga_excel IS NULL THEN 'catalogo'
                        WHEN DATEDIFF(CURDATE(), DATE(s.fecha_carga_excel)) < 7 THEN 'nuevas'
                        WHEN DATEDIFF(CURDATE(), DATE(s.fecha_carga_excel)) < 30 THEN 'semana'
                        ELSE 'mes'
                    END AS antiguedad_grupo,
                    CASE
                        WHEN s.origen_alta <> 'presupuesto_excel' OR s.fecha_carga_excel IS NULL THEN 99
                        WHEN DATEDIFF(CURDATE(), DATE(s.fecha_carga_excel)) < 7 THEN 0
                        WHEN DATEDIFF(CURDATE(), DATE(s.fecha_carga_excel)) < 30 THEN 1
                        ELSE 2
                    END AS prioridad_antiguedad,
                    tel.numero_telefono,
                    tel.nombre_contacto
                FROM atlas_catalogo_sucursales s
                LEFT JOIN atlas_catalogo_clasificaciones c
                        ON c.id = s.clasificacion_id
                       AND c.activo = 1
                INNER JOIN atlas_catalogo_distribuidores d
                        ON d.id = s.distribuidor_id
                       AND d.activo = 1
                LEFT JOIN atlas_catalogo_asesores ase
                       ON ase.id = s.asesor_id
                      AND ase.activo = 1
                LEFT JOIN persona pase
                       ON pase.id = s.asesor_persona_id
                LEFT JOIN atlas_asigna_telefono_sucursal tel
                       ON tel.fk_sucursal = s.fk_sucursal
                      AND tel.activo = 1
                      AND tel.es_principal = 1
                ORDER BY s.activo DESC, s.sucursal ASC, s.id ASC
                "
            );

            $pendientesCatalogo = $db->queryAll(
                "
                SELECT
                    NULL AS id,
                    pd.fk_sucursal,
                    (
                        SELECT MIN(d2.id)
                        FROM atlas_catalogo_distribuidores d2
                        WHERE d2.activo = 1
                          AND UPPER(TRIM(d2.nombre)) COLLATE utf8mb4_unicode_ci
                              = UPPER(TRIM(pd.distribuidor)) COLLATE utf8mb4_unicode_ci
                    ) AS distribuidor_id,
                    COALESCE(NULLIF(TRIM(pd.distribuidor), ''), 'Sin distribuidor') AS distribuidor_nombre,
                    COALESCE(NULLIF(TRIM(pd.sucursal), ''), CONCAT('Sucursal ', pd.fk_sucursal)) AS sucursal,
                    '' AS direccion,
                    NULL AS coordenadas,
                    NULL AS latitud,
                    NULL AS longitud,
                    NULL AS estado,
                    NULL AS municipio,
                    NULL AS localidad,
                    NULL AS colonia,
                    NULL AS codigo_postal,
                    NULL AS asesor_id,
                    pd.asesor_persona_id,
                    COALESCE(NULLIF(TRIM(pd.asesor), ''), 'Sin asignar') AS asesor_nombre,
                    pd.clasificacion_id,
                    c.nombre AS clasificacion_nombre,
                    c.icon_font AS clasificacion_icon_font,
                    c.color_hex AS clasificacion_color_hex,
                    0 AS paso_datos_completos,
                    NULL AS paso_datos_completos_at,
                    NULL AS paso_datos_completos_at_fmt,
                    0 AS paso_asignacion_completa,
                    NULL AS paso_asignacion_completa_at,
                    NULL AS paso_asignacion_completa_at_fmt,
                    NULL AS calle,
                    NULL AS numero_exterior,
                    NULL AS numero_interior,
                    1 AS activo,
                    nuevas.fecha_carga_excel AS fecha_alta,
                    DATE_FORMAT(nuevas.fecha_carga_excel, '%d/%m/%Y %H:%i') AS fecha_alta_fmt,
                    1 AS es_nuevo_ingreso,
                    pd.fecha_actualizacion,
                    1 AS pendiente_catalogo,
                    1 AS origen_excel,
                    nuevas.fecha_carga_excel,
                    DATE_FORMAT(nuevas.fecha_carga_excel, '%d/%m/%Y %H:%i') AS fecha_carga_excel_fmt,
                    DATEDIFF(CURDATE(), DATE(nuevas.fecha_carga_excel)) AS dias_antiguedad,
                    CASE
                        WHEN DATEDIFF(CURDATE(), DATE(nuevas.fecha_carga_excel)) < 7 THEN 'nuevas'
                        WHEN DATEDIFF(CURDATE(), DATE(nuevas.fecha_carga_excel)) < 30 THEN 'semana'
                        ELSE 'mes'
                    END AS antiguedad_grupo,
                    CASE
                        WHEN DATEDIFF(CURDATE(), DATE(nuevas.fecha_carga_excel)) < 7 THEN 0
                        WHEN DATEDIFF(CURDATE(), DATE(nuevas.fecha_carga_excel)) < 30 THEN 1
                        ELSE 2
                    END AS prioridad_antiguedad,
                    NULL AS numero_telefono,
                    NULL AS nombre_contacto
                FROM atlas_presupuesto_sucursal_detalle pd
                INNER JOIN (
                    SELECT
                        pdh.fk_sucursal,
                        MAX(pdh.id) AS detalle_id,
                        MIN(pdh.fecha_alta) AS fecha_carga_excel
                    FROM atlas_presupuesto_sucursal_detalle pdh
                    INNER JOIN atlas_presupuestos_mensuales ph
                            ON ph.id = pdh.presupuesto_id
                           AND ph.activo = 1
                    LEFT JOIN atlas_catalogo_sucursales sch
                           ON sch.fk_sucursal = pdh.fk_sucursal
                    WHERE pdh.activo = 1
                      AND sch.id IS NULL
                    GROUP BY pdh.fk_sucursal
                ) nuevas
                        ON nuevas.detalle_id = pd.id
                LEFT JOIN atlas_catalogo_clasificaciones c
                       ON c.id = pd.clasificacion_id
                      AND c.activo = 1
                WHERE NOT EXISTS (
                    SELECT 1
                    FROM atlas_catalogo_sucursales sc
                    WHERE sc.fk_sucursal = pd.fk_sucursal
                )
                ORDER BY nuevas.fecha_carga_excel DESC, pd.sucursal ASC, pd.fk_sucursal ASC
                "
            );

            $datos = array_merge($pendientesCatalogo, $datos);

            $totales = [
                'total' => count($datos),
                'pendientes_catalogo' => count($pendientesCatalogo),
                'activas' => 0,
                'inactivas' => 0,
                'con_coordenadas' => 0,
                'pendientes_paso2' => 0,
            ];

            foreach ($datos as &$row) {
                $row['activo'] = (int)($row['activo'] ?? 0);
                $row['paso_datos_completos'] = (int)($row['paso_datos_completos'] ?? 0);
                $row['paso_asignacion_completa'] = (int)($row['paso_asignacion_completa'] ?? 0);
                $row['pendiente_catalogo'] = (int)($row['pendiente_catalogo'] ?? 0);
                $row['origen_excel'] = (int)($row['origen_excel'] ?? 0);
                $row['dias_antiguedad'] = isset($row['dias_antiguedad']) ? (int)$row['dias_antiguedad'] : null;
                if ($row['pendiente_catalogo'] === 1) {
                    $row['estatus_sucursal'] = 'Por completar';
                } else {
                    $row['estatus_sucursal'] = $row['activo'] === 1 ? 'Activa' : 'Inactiva';
                    if ($row['activo'] === 1) {
                        $totales['activas']++;
                    } else {
                        $totales['inactivas']++;
                    }
                }
                if (trim((string)($row['latitud'] ?? '')) !== '' && trim((string)($row['longitud'] ?? '')) !== '') {
                    $totales['con_coordenadas']++;
                }
                if ($row['activo'] === 1 && $row['paso_datos_completos'] === 1 && $row['paso_asignacion_completa'] !== 1) {
                    $totales['pendientes_paso2']++;
                }
            }
            unset($row);

            return [
                'success' => true,
                'mensaje' => 'Sucursales obtenidas.',
                'datos' => $datos,
                'totales' => $totales,
                'configuracion_calidad' => $configuracionCalidad,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudieron obtener las sucursales.',
                'error' => $e->getMessage(),
                'datos' => [],
                'totales' => [
                    'total' => 0,
                    'pendientes_catalogo' => 0,
                    'activas' => 0,
                    'inactivas' => 0,
                    'con_coordenadas' => 0,
                    'pendientes_paso2' => 0,
                ],
                'configuracion_calidad' => ['sin_telefono_es_error' => 0],
            ];
        }
    }

    public static function getCatalogos(): array
    {
        try {
            $db = new Database();
            self::asegurarDistribuidoresAtlas($db);
            self::asegurarColumnasPasoSucursal($db);
            self::asegurarPresupuestosAtlas($db);
            self::sincronizarCatalogosDesdePresupuestos($db);
            self::asegurarResponsablesPersonaAtlas($db);
            return [
                'success' => true,
                'mensaje' => 'CatÃƒÂ¡logos obtenidos.',
                'datos' => [
                    'divisiones' => [],
                    'divisionales' => [],
                    'regionales' => [],
                    'supervisores' => $db->queryAll("
                        SELECT
                            sup.id,
                            sup.regional_id,
                            sup.persona_id,
                            COALESCE(sup.tipo_asignacion, 'persona') AS tipo_asignacion,
                            sup.nombre_vacante,
                            sup.vacante_personal_id,
                            sup.nombre,
                            p.estatus AS persona_estatus,
                            aj.id_jefe AS jefe_persona_id,
                            aj.id_vacante_jefe AS jefe_vacante_id,
                            sup.activo,
                            sup.fecha_alta,
                            sup.fecha_actualizacion
                        FROM atlas_catalogo_supervisores sup
                        LEFT JOIN persona p
                               ON p.id = sup.persona_id
                        LEFT JOIN (
                            SELECT a.id_persona, a.id_jefe, a.id_vacante_jefe
                            FROM asigna_jefe a
                            INNER JOIN (
                                SELECT id_persona, MAX(id) AS id_ultimo
                                FROM asigna_jefe
                                GROUP BY id_persona
                            ) ult ON ult.id_persona = a.id_persona AND ult.id_ultimo = a.id
                        ) aj ON aj.id_persona = sup.persona_id
                        WHERE sup.activo = 1
                        ORDER BY sup.nombre ASC, sup.id ASC
                    "),
                    'asesores' => $db->queryAll("
                        SELECT
                            ase.id,
                            ase.supervisor_id,
                            ase.persona_id,
                            COALESCE(ase.tipo_asignacion, 'persona') AS tipo_asignacion,
                            ase.nombre_vacante,
                            ase.vacante_personal_id,
                            ase.nombre,
                            p.estatus AS persona_estatus,
                            aj.id_jefe AS jefe_persona_id,
                            aj.id_vacante_jefe AS jefe_vacante_id,
                            ase.activo,
                            ase.fecha_alta,
                            ase.fecha_actualizacion
                        FROM atlas_catalogo_asesores ase
                        INNER JOIN atlas_catalogo_supervisores sup
                                ON sup.id = ase.supervisor_id
                               AND sup.activo = 1
                        LEFT JOIN persona p
                               ON p.id = ase.persona_id
                        LEFT JOIN (
                            SELECT a.id_persona, a.id_jefe, a.id_vacante_jefe
                            FROM asigna_jefe a
                            INNER JOIN (
                                SELECT id_persona, MAX(id) AS id_ultimo
                                FROM asigna_jefe
                                GROUP BY id_persona
                            ) ult ON ult.id_persona = a.id_persona AND ult.id_ultimo = a.id
                        ) aj ON aj.id_persona = ase.persona_id
                        WHERE ase.activo = 1
                        ORDER BY ase.nombre ASC, ase.id ASC
                    "),
                    'personas_comercial' => self::getPersonasComercialAtlas($db),
                    'distribuidores' => $db->queryAll("
                        SELECT
                            id,
                            nombre,
                            nombre_comercial,
                            razon_social,
                            rfc,
                            tipo_persona,
                            tipo_distribuidor,
                            estatus,
                            fecha_baja,
                            nombre_contacto,
                            telefono_contacto,
                            telefono_secundario,
                            email_contacto,
                            regimen_fiscal,
                            tipo_motos,
                            canal_venta,
                            horario_atencion,
                            dias_operacion,
                            requiere_cita,
                            tiempo_promedio_entrega,
                            bloqueo_vigencia,
                            DATE_FORMAT(bloqueo_fin_at, '%Y-%m-%dT%H:%i') AS bloqueo_fin_at,
                            estado,
                            municipio,
                            presencia_fisica,
                            constancia_fiscal_url,
                            constancia_fiscal_nombre,
                            DATE_FORMAT(constancia_fiscal_at, '%d/%m/%Y %H:%i') AS constancia_fiscal_at_fmt,
                            banco_deposito,
                            titular_deposito,
                            cuenta_deposito,
                            clabe_deposito,
                            estado_cuenta_url,
                            estado_cuenta_nombre,
                            DATE_FORMAT(estado_cuenta_at, '%d/%m/%Y %H:%i') AS estado_cuenta_at_fmt,
                            icon_font,
                            activo,
                            fecha_alta,
                            fecha_actualizacion,
                            observaciones,
                            motivo_bloqueo,
                            DATE_FORMAT(fecha_validacion, '%d/%m/%Y %H:%i') AS fecha_validacion_fmt,
                            validado_por
                        FROM atlas_catalogo_distribuidores
                        ORDER BY activo DESC, nombre ASC, id ASC
                    "),
                    'estados_presencia' => $db->queryAll("
                        SELECT id, nombre
                        FROM divisiones_administrativas
                        WHERE nivel = 1
                          AND COALESCE(activo, 1) = 1
                        ORDER BY nombre ASC, id ASC
                    "),
                    'presencias_distribuidores' => $db->queryAll("
                        SELECT
                            id,
                            distribuidor_id,
                            estado_id,
                            municipio_id,
                            estado,
                            municipio,
                            activo
                        FROM atlas_asigna_presencia_distribuidor
                        WHERE activo = 1
                        ORDER BY estado ASC, municipio ASC, id ASC
                    "),
                    'distribuidor_tipo_motos' => $db->queryAll("
                        SELECT id, nombre, activo
                        FROM atlas_catalogo_distribuidor_tipo_moto
                        WHERE activo = 1
                        ORDER BY nombre ASC, id ASC
                    "),
                    'distribuidor_canales_venta' => $db->queryAll("
                        SELECT id, nombre, activo
                        FROM atlas_catalogo_distribuidor_canal_venta
                        WHERE activo = 1
                        ORDER BY nombre ASC, id ASC
                    "),
                    'clasificaciones' => $db->queryAll("
                        SELECT id, nombre, descripcion, icon_font, color_hex, orden, activo, fecha_alta, fecha_actualizacion
                        FROM atlas_catalogo_clasificaciones
                        ORDER BY COALESCE(orden, 999999), nombre ASC, id ASC
                    "),
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudieron obtener los catÃƒÂ¡logos.',
                'error' => $e->getMessage(),
                'datos' => [
                    'divisiones' => [],
                    'divisionales' => [],
                    'regionales' => [],
                    'supervisores' => [],
                    'asesores' => [],
                    'personas_comercial' => [],
                    'distribuidores' => [],
                    'estados_presencia' => [],
                    'presencias_distribuidores' => [],
                    'clasificaciones' => [],
                ],
            ];
        }
    }

    public static function getMunicipiosPresencia(int $estadoId): array
    {
        try {
            if ($estadoId <= 0) {
                return ['success' => false, 'mensaje' => 'Selecciona un estado.', 'datos' => []];
            }

            $db = new Database();
            $estado = $db->queryOne("
                SELECT id
                FROM divisiones_administrativas
                WHERE id = :id
                  AND nivel = 1
                  AND COALESCE(activo, 1) = 1
                LIMIT 1
            ", ['id' => $estadoId]);
            if (!$estado) {
                return ['success' => false, 'mensaje' => 'El estado seleccionado no esta activo.', 'datos' => []];
            }

            $datos = $db->queryAll("
                SELECT id, nombre
                FROM divisiones_administrativas
                WHERE id_padre = :estado_id
                  AND nivel = 2
                  AND COALESCE(activo, 1) = 1
                ORDER BY nombre ASC, id ASC
            ", ['estado_id' => $estadoId]);

            return ['success' => true, 'mensaje' => 'Municipios obtenidos.', 'datos' => $datos];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudieron cargar los municipios.',
                'error' => $e->getMessage(),
                'datos' => [],
            ];
        }
    }

    public static function guardarSucursal(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarColumnasPasoSucursal($db);
            self::asegurarPresupuestosAtlas($db);

            $usuarioId = self::intVal($input['_usuario_id'] ?? $_SESSION['usuario_id'] ?? $_SESSION['persona_id'] ?? $_SESSION['id'] ?? 0);
            $permisos = self::permisosSucursalAtlas($usuarioId);
            $id = self::intVal($input['id'] ?? 0);
            $pasoAlta = self::strVal($input['paso_alta'] ?? 'paso1');
            $esPaso2 = $pasoAlta === 'paso2';

            if ($id <= 0 && empty($permisos['paso1'])) {
                return ['success' => false, 'mensaje' => 'No tienes permiso para agregar sucursales.'];
            }
            if ($id > 0 && empty($permisos['paso1']) && empty($permisos['paso2'])) {
                return ['success' => false, 'mensaje' => 'No tienes permiso para modificar sucursales.'];
            }
            if ($esPaso2 && empty($permisos['paso2'])) {
                return ['success' => false, 'mensaje' => 'No tienes permiso para completar el Paso 2 de asignacion.'];
            }
            if (!$esPaso2 && empty($permisos['paso1'])) {
                return ['success' => false, 'mensaje' => 'No tienes permiso para modificar los datos base de la sucursal.'];
            }

            $sucursal = self::strVal($input['sucursal'] ?? '');
            $distribuidorId = self::intVal($input['distribuidor_id'] ?? 0);
            $fkSucursalSolicitada = self::intVal($input['fk_sucursal'] ?? 0);
            $fkSucursal = 0;

            if ($id > 0) {
                $actual = $db->queryOne(
                    "SELECT * FROM atlas_catalogo_sucursales WHERE id = :id LIMIT 1",
                    ['id' => $id]
                );
                if (!$actual) {
                    return ['success' => false, 'mensaje' => 'No se encontro la sucursal a actualizar.'];
                }
                $fkSucursal = self::intVal($actual['fk_sucursal'] ?? 0);
                if (empty($permisos['paso1']) && !empty($permisos['paso2'])) {
                    foreach ([
                        'sucursal', 'distribuidor_id', 'clasificacion_id', 'activo',
                        'direccion_sucursal', 'calle', 'numero_exterior', 'numero_interior',
                        'estado', 'municipio', 'localidad', 'colonia', 'codigo_postal',
                        'latitud', 'longitud', 'coordenadas'
                    ] as $campoBase) {
                        $input[$campoBase] = $actual[$campoBase] ?? ($input[$campoBase] ?? null);
                    }
                    $sucursal = self::strVal($input['sucursal'] ?? '');
                    $distribuidorId = self::intVal($input['distribuidor_id'] ?? 0);
                }
            } elseif ($fkSucursalSolicitada > 0) {
                $yaCatalogada = $db->queryOne(
                    "SELECT id FROM atlas_catalogo_sucursales WHERE fk_sucursal = :fk_sucursal LIMIT 1",
                    ['fk_sucursal' => $fkSucursalSolicitada]
                );
                if ($yaCatalogada) {
                    return ['success' => false, 'mensaje' => 'La sucursal ya fue incorporada al catalogo. Recarga el listado para continuar.'];
                }
                $pendientePresupuesto = $db->queryOne(
                    "
                    SELECT pd.fk_sucursal
                    FROM atlas_presupuesto_sucursal_detalle pd
                    INNER JOIN atlas_presupuestos_mensuales p
                            ON p.id = pd.presupuesto_id
                           AND p.activo = 1
                    WHERE pd.fk_sucursal = :fk_sucursal
                      AND pd.activo = 1
                    ORDER BY pd.id DESC
                    LIMIT 1
                    ",
                    ['fk_sucursal' => $fkSucursalSolicitada]
                );
                if (!$pendientePresupuesto) {
                    return ['success' => false, 'mensaje' => 'La PK indicada no corresponde a una sucursal pendiente cargada desde Presupuestos.'];
                }
                $fkSucursal = $fkSucursalSolicitada;
            } else {
                $siguiente = $db->queryOne(
                    "
                    SELECT GREATEST(
                        (SELECT COALESCE(MAX(fk_sucursal), 0) FROM atlas_catalogo_sucursales),
                        (SELECT COALESCE(MAX(fk_sucursal), 0) FROM atlas_presupuesto_sucursal_detalle)
                    ) + 1 AS fk_sucursal
                    "
                );
                $fkSucursal = self::intVal($siguiente['fk_sucursal'] ?? 0);
            }

            if ($fkSucursal <= 0 || $sucursal === '' || $distribuidorId <= 0) {
                return ['success' => false, 'mensaje' => 'Captura sucursal y distribuidor.'];
            }

            $obligatorios = [
                'clasificacion_id' => 'clasificacion',
                'direccion_sucursal' => 'direccion',
                'estado' => 'estado',
                'municipio' => 'municipio',
                'localidad' => 'localidad',
                'colonia' => 'colonia',
                'codigo_postal' => 'codigo postal',
                'latitud' => 'latitud',
                'longitud' => 'longitud',
            ];
            $camposAsignacion = [
                'supervisor_id' => 'supervisor',
                'asesor_id' => 'asesor',
            ];
            $asignacionIniciada = false;
            foreach (array_keys($camposAsignacion) as $campoAsignacion) {
                if (self::strVal($input[$campoAsignacion] ?? '') !== '') {
                    $asignacionIniciada = true;
                    break;
                }
            }
            if ($esPaso2 || $asignacionIniciada) {
                $obligatorios = array_merge($obligatorios, $camposAsignacion);
            }

            $faltantes = [];
            foreach ($obligatorios as $campo => $label) {
                $valor = $input[$campo] ?? null;
                if (is_numeric($valor)) {
                    if ((float)$valor == 0.0 && !in_array($campo, ['latitud', 'longitud'], true)) {
                        $faltantes[] = $label;
                    }
                    continue;
                }
                if (self::strVal($valor) === '') {
                    $faltantes[] = $label;
                }
            }
            if ($faltantes) {
                return ['success' => false, 'mensaje' => 'Completa todos los campos obligatorios: ' . implode(', ', $faltantes) . '.'];
            }

            $datos = [
                'fk_sucursal' => $fkSucursal,
                'distribuidor_id' => $distribuidorId,
                'sucursal' => $sucursal,
                'direccion_sucursal' => self::nullableStr($input['direccion_sucursal'] ?? null),
                'coordenadas' => self::nullableStr($input['coordenadas'] ?? null),
                'latitud' => self::nullableDecimal($input['latitud'] ?? null),
                'longitud' => self::nullableDecimal($input['longitud'] ?? null),
                'estado' => self::nullableStr($input['estado'] ?? null),
                'municipio' => self::nullableStr($input['municipio'] ?? null),
                'localidad' => self::nullableStr($input['localidad'] ?? null),
                'colonia' => self::nullableStr($input['colonia'] ?? null),
                'codigo_postal' => self::nullableStr($input['codigo_postal'] ?? null),
                'calle' => self::nullableStr($input['calle'] ?? null),
                'numero_exterior' => self::nullableStr($input['numero_exterior'] ?? null),
                'numero_interior' => self::nullableStr($input['numero_interior'] ?? null),
                'divisional_id' => null,
                'division_id' => null,
                'regional_id' => null,
                'supervisor_id' => self::nullableInt($input['supervisor_id'] ?? null),
                'asesor_id' => self::nullableInt($input['asesor_id'] ?? null),
                'clasificacion_id' => self::nullableInt($input['clasificacion_id'] ?? null),
                'activo' => self::activoVal($input['activo'] ?? 1),
            ];
            if ($datos['coordenadas'] === null && $datos['latitud'] !== null && $datos['longitud'] !== null) {
                $datos['coordenadas'] = $datos['latitud'] . ',' . $datos['longitud'];
            }
            $personasAsignacion = self::resolverPersonasAsignacionSucursal($db, $datos, $input);
            $datos = array_merge($datos, $personasAsignacion);

            if ($id > 0) {
                $datos['id'] = $id;
                $db->CRUD("
                    UPDATE atlas_catalogo_sucursales
                    SET fk_sucursal = :fk_sucursal,
                        distribuidor_id = :distribuidor_id,
                        sucursal = :sucursal,
                        direccion_sucursal = :direccion_sucursal,
                        coordenadas = :coordenadas,
                        latitud = :latitud,
                        longitud = :longitud,
                        estado = :estado,
                        municipio = :municipio,
                        localidad = :localidad,
                        colonia = :colonia,
                        codigo_postal = :codigo_postal,
                        calle = :calle,
                        numero_exterior = :numero_exterior,
                        numero_interior = :numero_interior,
                        divisional_id = :divisional_id,
                        divisional_persona_id = :divisional_persona_id,
                        division_id = :division_id,
                        regional_id = :regional_id,
                        regional_persona_id = :regional_persona_id,
                        supervisor_id = :supervisor_id,
                        supervisor_persona_id = :supervisor_persona_id,
                        asesor_id = :asesor_id,
                        asesor_persona_id = :asesor_persona_id,
                        clasificacion_id = :clasificacion_id,
                        activo = :activo
                    WHERE id = :id
                ", $datos);
                return ['success' => true, 'mensaje' => 'Sucursal actualizada.'];
            }

            $db->CRUD("
                INSERT INTO atlas_catalogo_sucursales
                    (fk_sucursal, distribuidor_id, sucursal, direccion_sucursal, coordenadas,
                     latitud, longitud, estado, municipio, localidad, colonia, codigo_postal, calle, numero_exterior, numero_interior,
                     divisional_id, divisional_persona_id, division_id, regional_id, regional_persona_id,
                     supervisor_id, supervisor_persona_id, asesor_id, asesor_persona_id, clasificacion_id, activo)
                VALUES
                    (:fk_sucursal, :distribuidor_id, :sucursal, :direccion_sucursal, :coordenadas,
                     :latitud, :longitud, :estado, :municipio, :localidad, :colonia, :codigo_postal, :calle, :numero_exterior, :numero_interior,
                     :divisional_id, :divisional_persona_id, :division_id, :regional_id, :regional_persona_id,
                     :supervisor_id, :supervisor_persona_id, :asesor_id, :asesor_persona_id, :clasificacion_id, :activo)
            ", $datos);
            return ['success' => true, 'mensaje' => 'Sucursal agregada.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo guardar la sucursal.', 'error' => $e->getMessage()];
        }
    }
    public static function guardarDivision(array $input): array
    {
        return ['success' => false, 'mensaje' => 'El catalogo de divisiones ya no esta vigente. Asigna responsables directamente en sucursales.'];

        try {
            $db = new Database();
            self::asegurarDivisionalesPersonaAtlas($db);
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo preparar el catalogo de divisiones.', 'error' => $e->getMessage()];
        }

        $nombre = self::normalizarNombreCatalogo($input['nombre'] ?? '');
        $id = self::intVal($input['id'] ?? 0);
        $activo = self::activoVal($input['activo'] ?? 1);
        if ($nombre === '') {
            return ['success' => false, 'mensaje' => 'Captura el nombre.'];
        }
        if ($activo === 1) {
            $duplicada = self::divisionActivaDuplicada($db, $nombre, $id);
            if ($duplicada) {
                return [
                    'success' => false,
                    'mensaje' => 'No puedes guardar otra division activa con el nombre "' . $nombre . '". Ya existe como ' . ($duplicada['nombre'] ?? 'division activa') . '.',
                ];
            }
        }

        return self::guardarSimple('atlas_catalogo_divisiones', [
            'nombre' => $nombre,
            'icon_font' => self::strVal($input['icon_font'] ?? 'fa-solid fa-diagram-project'),
            'color_hex' => self::strVal($input['color_hex'] ?? '#2563EB'),
            'activo' => $activo,
        ], $id, ['nombre'], 'division');
    }

    private static function divisionActivaDuplicada(Database $db, string $nombre, int $idActual = 0): ?array
    {
        return self::divisionActivaDuplicadaExcluyendo($db, $nombre, $idActual > 0 ? [$idActual] : []);
    }

    private static function divisionActivaDuplicadaExcluyendo(Database $db, string $nombre, array $idsExcluidos = []): ?array
    {
        $target = self::normalizarNombreCatalogoParaComparar($nombre);
        $rows = $db->queryAll("
            SELECT id, nombre
            FROM atlas_catalogo_divisiones
            WHERE activo = 1
        ");
        $idsExcluidos = array_values(array_unique(array_map('intval', $idsExcluidos)));
        foreach ($rows as $row) {
            if (in_array((int)($row['id'] ?? 0), $idsExcluidos, true)) {
                continue;
            }
            if (self::normalizarNombreCatalogoParaComparar($row['nombre'] ?? '') === $target) {
                return $row;
            }
        }
        return null;
    }

    public static function fusionarDivisiones(array $input): array
    {
        return ['success' => false, 'mensaje' => 'El catalogo de divisiones ya no esta vigente.'];

        $destinoId = self::intVal($input['division_destino_id'] ?? 0);
        $origenesRaw = $input['division_origen_ids'] ?? [];
        if (is_string($origenesRaw)) {
            $origenesRaw = preg_split('/[\s,]+/', $origenesRaw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        if (!is_array($origenesRaw)) {
            $origenesRaw = [];
        }
        $origenIds = array_values(array_unique(array_filter(array_map('intval', $origenesRaw), static fn($id) => $id > 0 && $id !== $destinoId)));
        $nuevoNombre = self::normalizarNombreCatalogo($input['nuevo_nombre'] ?? '');
        $divisionalId = self::nullableInt($input['divisional_id'] ?? null);
        $motivo = self::normalizarNombreCatalogo($input['motivo'] ?? '');

        if ($destinoId <= 0) {
            return ['success' => false, 'mensaje' => 'Selecciona la division que permanecera.'];
        }
        if (empty($origenIds)) {
            return ['success' => false, 'mensaje' => 'Selecciona al menos una division para fusionar.'];
        }
        if ($motivo === '') {
            return ['success' => false, 'mensaje' => 'Captura el motivo de la fusion.'];
        }

        $db = null;
        try {
            $db = new Database();
            self::asegurarDivisionalesPersonaAtlas($db);

            $destino = $db->queryOne("
                SELECT id, nombre, icon_font, color_hex, divisional_id, activo
                FROM atlas_catalogo_divisiones
                WHERE id = :id
                  AND activo = 1
                LIMIT 1
            ", ['id' => $destinoId]);
            if (!$destino) {
                return ['success' => false, 'mensaje' => 'La division que permanece no existe o esta inactiva.'];
            }
            if ($nuevoNombre === '') {
                $nuevoNombre = self::normalizarNombreCatalogo($destino['nombre'] ?? '');
            }

            $origenes = self::obtenerDivisionesPorIds($db, $origenIds);
            if (count($origenes) !== count($origenIds)) {
                return ['success' => false, 'mensaje' => 'Una de las divisiones a fusionar ya no existe o esta inactiva.'];
            }

            $idsExcluidos = array_merge([$destinoId], $origenIds);
            $duplicada = self::divisionActivaDuplicadaExcluyendo($db, $nuevoNombre, $idsExcluidos);
            if ($duplicada) {
                return [
                    'success' => false,
                    'mensaje' => 'No puedes fusionar con el nombre "' . $nuevoNombre . '". Ya existe como ' . ($duplicada['nombre'] ?? 'division activa') . '.',
                ];
            }

            if ($divisionalId !== null) {
                $divisional = $db->queryOne("
                    SELECT id, nombre
                    FROM atlas_catalogo_divisionales
                    WHERE id = :id
                      AND activo = 1
                    LIMIT 1
                ", ['id' => $divisionalId]);
                if (!$divisional) {
                    return ['success' => false, 'mensaje' => 'El divisional seleccionado no esta activo.'];
                }
                $ocupado = $db->queryAll("
                    SELECT id, nombre
                    FROM atlas_catalogo_divisiones
                    WHERE activo = 1
                      AND divisional_id = :divisional_id
                ", ['divisional_id' => $divisionalId]);
                foreach ($ocupado as $row) {
                    if (!in_array((int)($row['id'] ?? 0), $idsExcluidos, true)) {
                        return [
                            'success' => false,
                            'mensaje' => 'El divisional seleccionado ya esta asignado a ' . ($row['nombre'] ?? 'otra division') . '.',
                        ];
                    }
                }
            } else {
                $divisionalId = self::nullableInt($destino['divisional_id'] ?? null);
            }

            $paramsIn = self::paramsIn('origen', $origenIds);
            $sucursalesAfectadas = (int)($db->queryOne("
                SELECT COUNT(*) AS total
                FROM atlas_catalogo_sucursales
                WHERE division_id IN ({$paramsIn['sql']})
            ", $paramsIn['params'])['total'] ?? 0);
            $regionalesAfectadas = (int)($db->queryOne("
                SELECT COUNT(*) AS total
                FROM atlas_catalogo_regionales
                WHERE division_id IN ({$paramsIn['sql']})
            ", $paramsIn['params'])['total'] ?? 0);

            $payload = [
                'destino_antes' => $destino,
                'origenes' => array_values($origenes),
                'nuevo_nombre' => $nuevoNombre,
                'nuevo_divisional_id' => $divisionalId,
                'sucursales_reasignadas' => $sucursalesAfectadas,
                'regionales_reasignadas' => $regionalesAfectadas,
            ];
            $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

            $db->beginTransaction();
            $db->CRUD("
                UPDATE atlas_catalogo_sucursales
                SET division_id = :destino_id
                WHERE division_id IN ({$paramsIn['sql']})
            ", array_merge(['destino_id' => $destinoId], $paramsIn['params']));
            $db->CRUD("
                UPDATE atlas_catalogo_regionales
                SET division_id = :destino_id
                WHERE division_id IN ({$paramsIn['sql']})
            ", array_merge(['destino_id' => $destinoId], $paramsIn['params']));
            $db->CRUD("
                UPDATE atlas_catalogo_divisiones
                SET nombre = :nombre,
                    divisional_id = :divisional_id,
                    fecha_actualizacion = NOW()
                WHERE id = :id
            ", [
                'nombre' => $nuevoNombre,
                'divisional_id' => $divisionalId,
                'id' => $destinoId,
            ]);
            $db->CRUD("
                INSERT INTO atlas_bitacora_catalogo_divisiones (
                    division_id, nombre, icon_font, color_hex, divisional_id, activo,
                    accion, motivo, payload_json, usuario_id
                ) VALUES (
                    :division_id, :nombre, :icon_font, :color_hex, :divisional_id, :activo,
                    'merge_destino', :motivo, :payload_json, :usuario_id
                )
            ", [
                'division_id' => (int)$destino['id'],
                'nombre' => $nuevoNombre,
                'icon_font' => self::nullableStr($destino['icon_font'] ?? null),
                'color_hex' => self::nullableStr($destino['color_hex'] ?? null),
                'divisional_id' => $divisionalId,
                'activo' => self::activoVal($destino['activo'] ?? 1),
                'motivo' => $motivo,
                'payload_json' => $payloadJson,
                'usuario_id' => self::nullableInt($input['_usuario_id'] ?? null),
            ]);
            foreach ($origenes as $origen) {
                $db->CRUD("
                    INSERT INTO atlas_bitacora_catalogo_divisiones (
                        division_id, nombre, icon_font, color_hex, divisional_id, activo,
                        accion, motivo, payload_json, usuario_id
                    ) VALUES (
                        :division_id, :nombre, :icon_font, :color_hex, :divisional_id, :activo,
                        'merge_origen', :motivo, :payload_json, :usuario_id
                    )
                ", [
                    'division_id' => (int)$origen['id'],
                    'nombre' => (string)($origen['nombre'] ?? ''),
                    'icon_font' => self::nullableStr($origen['icon_font'] ?? null),
                    'color_hex' => self::nullableStr($origen['color_hex'] ?? null),
                    'divisional_id' => self::nullableInt($origen['divisional_id'] ?? null),
                    'activo' => self::activoVal($origen['activo'] ?? 1),
                    'motivo' => $motivo,
                    'payload_json' => $payloadJson,
                    'usuario_id' => self::nullableInt($input['_usuario_id'] ?? null),
                ]);
            }
            $db->CRUD("
                DELETE FROM atlas_catalogo_divisiones
                WHERE id IN ({$paramsIn['sql']})
            ", $paramsIn['params']);
            $db->commit();

            return [
                'success' => true,
                'mensaje' => 'Divisiones fusionadas correctamente.',
                'datos' => [
                    'division_destino_id' => $destinoId,
                    'division_destino' => $nuevoNombre,
                    'divisiones_fusionadas' => count($origenIds),
                    'sucursales_reasignadas' => $sucursalesAfectadas,
                    'regionales_reasignadas' => $regionalesAfectadas,
                ],
            ];
        } catch (\Throwable $e) {
            if ($db && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo fusionar divisiones.', 'error' => $e->getMessage()];
        }
    }

    private static function obtenerDivisionesPorIds(Database $db, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $paramsIn = self::paramsIn('id', $ids);
        $rows = $db->queryAll("
            SELECT id, nombre, icon_font, color_hex, divisional_id, activo
            FROM atlas_catalogo_divisiones
            WHERE activo = 1
              AND id IN ({$paramsIn['sql']})
        ", $paramsIn['params']);
        $map = [];
        foreach ($rows as $row) {
            $map[(int)($row['id'] ?? 0)] = $row;
        }
        $ordenadas = [];
        foreach ($ids as $id) {
            if (isset($map[$id])) {
                $ordenadas[] = $map[$id];
            }
        }
        return $ordenadas;
    }

    private static function paramsIn(string $prefijo, array $ids): array
    {
        $params = [];
        $placeholders = [];
        foreach (array_values(array_unique(array_map('intval', $ids))) as $idx => $id) {
            $key = $prefijo . $idx;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }
        return ['sql' => implode(',', $placeholders), 'params' => $params];
    }

    public static function eliminarDivision(array $input): array
    {
        return ['success' => false, 'mensaje' => 'El catalogo de divisiones ya no esta vigente.'];

        $id = self::intVal($input['id'] ?? 0);
        if ($id <= 0) {
            return ['success' => false, 'mensaje' => 'Selecciona una division.'];
        }

        $db = null;
        try {
            $db = new Database();
            self::asegurarDivisionalesPersonaAtlas($db);

            $division = $db->queryOne("
                SELECT id, nombre, icon_font, color_hex, divisional_id, activo
                FROM atlas_catalogo_divisiones
                WHERE id = :id
                LIMIT 1
            ", ['id' => $id]);
            if (!$division) {
                return ['success' => false, 'mensaje' => 'La division ya no existe.'];
            }

            $bloqueos = self::bloqueosEliminarDivision($db, $id);
            if (!empty($bloqueos)) {
                return [
                    'success' => false,
                    'mensaje' => 'No puedes quitar ' . ($division['nombre'] ?? 'esta division') . ' porque aun esta asignada a ' . implode('; ', $bloqueos) . '.',
                    'bloqueos' => $bloqueos,
                ];
            }

            $payload = json_encode($division, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $db->beginTransaction();
            $db->CRUD("
                INSERT INTO atlas_bitacora_catalogo_divisiones (
                    division_id, nombre, icon_font, color_hex, divisional_id, activo,
                    accion, motivo, payload_json, usuario_id
                ) VALUES (
                    :division_id, :nombre, :icon_font, :color_hex, :divisional_id, :activo,
                    'delete', :motivo, :payload_json, :usuario_id
                )
            ", [
                'division_id' => (int)$division['id'],
                'nombre' => (string)($division['nombre'] ?? ''),
                'icon_font' => self::nullableStr($division['icon_font'] ?? null),
                'color_hex' => self::nullableStr($division['color_hex'] ?? null),
                'divisional_id' => self::nullableInt($division['divisional_id'] ?? null),
                'activo' => self::activoVal($division['activo'] ?? 0),
                'motivo' => self::nullableStr($input['motivo'] ?? 'Eliminacion desde catalogo operativo'),
                'payload_json' => $payload ?: '{}',
                'usuario_id' => self::nullableInt($input['_usuario_id'] ?? null),
            ]);
            $db->CRUD("DELETE FROM atlas_catalogo_divisiones WHERE id = :id", ['id' => $id]);
            $db->commit();

            return ['success' => true, 'mensaje' => 'Division eliminada y registrada en bitacora.'];
        } catch (\Throwable $e) {
            if ($db && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo eliminar la division.', 'error' => $e->getMessage()];
        }
    }

    private static function bloqueosEliminarDivision(Database $db, int $divisionId): array
    {
        $bloqueos = [];
        $sucursales = $db->queryAll("
            SELECT fk_sucursal, sucursal
            FROM atlas_catalogo_sucursales
            WHERE division_id = :id
              AND activo = 1
            ORDER BY sucursal ASC
            LIMIT 6
        ", ['id' => $divisionId]);
        if ($sucursales) {
            $total = $db->queryOne("
                SELECT COUNT(*) AS total
                FROM atlas_catalogo_sucursales
                WHERE division_id = :id
                  AND activo = 1
            ", ['id' => $divisionId]);
            $lista = array_map(static fn($row) => 'FK ' . ($row['fk_sucursal'] ?? '-') . ' ' . ($row['sucursal'] ?? 'Sucursal'), $sucursales);
            $extra = max(0, (int)($total['total'] ?? 0) - count($lista));
            $bloqueos[] = (int)($total['total'] ?? 0) . ' sucursal(es): ' . implode(', ', $lista) . ($extra > 0 ? ' y ' . $extra . ' mas' : '');
        }

        $regionales = $db->queryAll("
            SELECT nombre
            FROM atlas_catalogo_regionales
            WHERE division_id = :id
              AND activo = 1
            ORDER BY nombre ASC
            LIMIT 6
        ", ['id' => $divisionId]);
        if ($regionales) {
            $total = $db->queryOne("
                SELECT COUNT(*) AS total
                FROM atlas_catalogo_regionales
                WHERE division_id = :id
                  AND activo = 1
            ", ['id' => $divisionId]);
            $lista = array_map(static fn($row) => (string)($row['nombre'] ?? 'Regional'), $regionales);
            $extra = max(0, (int)($total['total'] ?? 0) - count($lista));
            $bloqueos[] = (int)($total['total'] ?? 0) . ' regional(es): ' . implode(', ', $lista) . ($extra > 0 ? ' y ' . $extra . ' mas' : '');
        }

        return $bloqueos;
    }

    private static function resolverPersonasAsignacionSucursal(Database $db, array &$datos, array $input = []): array
    {
        $tokens = [
            'supervisor' => self::parseTokenPersonaAsignacion($input['supervisor_id'] ?? null),
            'asesor' => self::parseTokenPersonaAsignacion($input['asesor_id'] ?? null),
        ];
        foreach ($tokens as $campo => $personaId) {
            if ($personaId !== null) {
                $datos[$campo . '_id'] = null;
            }
        }
        return [
            'divisional_persona_id' => null,
            'regional_persona_id' => null,
            'supervisor_persona_id' => $tokens['supervisor'] ?? self::personaIdDesdeCatalogoAsignacion($db, 'atlas_catalogo_supervisores', self::nullableInt($datos['supervisor_id'] ?? null)),
            'asesor_persona_id' => $tokens['asesor'] ?? self::personaIdDesdeCatalogoAsignacion($db, 'atlas_catalogo_asesores', self::nullableInt($datos['asesor_id'] ?? null)),
        ];
    }

    private static function parseTokenPersonaAsignacion($valor): ?int
    {
        $valor = self::strVal($valor);
        if (!preg_match('/^persona:(\d+)$/', $valor, $m)) {
            return null;
        }
        return self::nullableInt($m[1] ?? null);
    }

    private static function personaIdDesdeCatalogoAsignacion(Database $db, string $tabla, ?int $id): ?int
    {
        if ($id === null) {
            return null;
        }
        $row = $db->queryOne(
            "SELECT persona_id, tipo_asignacion FROM `$tabla` WHERE id = :id LIMIT 1",
            ['id' => $id]
        );
        if (!$row || ($row['tipo_asignacion'] ?? 'persona') !== 'persona') {
            return null;
        }
        return self::nullableInt($row['persona_id'] ?? null);
    }

    private static function getPersonasComercialAtlas(Database $db): array
    {
        return $db->queryAll("
            SELECT
                persona_id,
                numero_empleado,
                nombre,
                departamento,
                puesto,
                rol_atlas,
                jefe_persona_id,
                jefe_vacante_id
            FROM (
                SELECT
                    p.id AS persona_id,
                    p.numero_empleado,
                    TRIM(CONCAT_WS(' ', NULLIF(p.nombres, ''), NULLIF(p.segundo_nombre, ''), NULLIF(p.apellidop, ''), NULLIF(p.apellidom, ''))) AS nombre,
                    dep.nombre AS departamento,
                    pu.nombre AS puesto,
                    aj.id_jefe AS jefe_persona_id,
                    aj.id_vacante_jefe AS jefe_vacante_id,
                    CASE
                        WHEN UPPER(COALESCE(dep.nombre, '')) = 'DIVISIONAL' AND UPPER(COALESCE(pu.nombre, '')) = 'GERENTE' THEN 'divisional'
                        WHEN UPPER(COALESCE(dep.nombre, '')) = 'REGIONAL' AND UPPER(COALESCE(pu.nombre, '')) = 'GERENTE' THEN 'regional'
                        WHEN UPPER(COALESCE(dep.nombre, '')) = 'VENTAS' AND UPPER(COALESCE(pu.nombre, '')) = 'SUPERVISOR' THEN 'supervisor'
                        WHEN UPPER(COALESCE(dep.nombre, '')) = 'VENTAS' AND UPPER(COALESCE(pu.nombre, '')) = 'ASESOR' THEN 'asesor'
                        ELSE NULL
                    END AS rol_atlas
                FROM persona p
                LEFT JOIN persona_datos_rrhh pdr ON pdr.id_persona = p.id
                LEFT JOIN asigna_puesto ap ON ap.id_persona = p.id AND ap.activo = 1
                LEFT JOIN puesto pu ON pu.id = COALESCE(pdr.id_puesto, ap.id_puesto)
                LEFT JOIN departamento dep ON dep.id = COALESCE(pdr.id_departamento, pu.departamento_id)
                LEFT JOIN (
                    SELECT a.id_persona, a.id_jefe, a.id_vacante_jefe
                    FROM asigna_jefe a
                    INNER JOIN (
                        SELECT id_persona, MAX(id) AS id_ultimo
                        FROM asigna_jefe
                        GROUP BY id_persona
                    ) ult ON ult.id_persona = a.id_persona AND ult.id_ultimo = a.id
                ) aj ON aj.id_persona = p.id
                WHERE p.estatus = 'Activo'
            ) base
            WHERE rol_atlas IS NOT NULL
            ORDER BY rol_atlas ASC, nombre ASC, persona_id ASC
        ");
    }

    public static function guardarAsignacionDivision(array $input): array
    {
        return ['success' => false, 'mensaje' => 'La asignacion por division ya no esta vigente. Asigna responsables directamente en sucursales.'];

        $divisionId = self::nullableInt($input['division_id'] ?? null);
        if ($divisionId === null) {
            return ['success' => false, 'mensaje' => 'Selecciona una divisiÃƒÂ³n.'];
        }

        $tipo = strtolower(self::strVal($input['tipo_asignacion'] ?? 'persona'));
        if (!in_array($tipo, ['persona', 'vacante'], true)) {
            $tipo = 'persona';
        }

        try {
            $db = new Database();
            self::asegurarDivisionalesPersonaAtlas($db);

            $division = $db->queryOne("
                SELECT divs.id, divs.nombre, divs.divisional_id,
                       dvl.tipo_asignacion AS tipo_anterior,
                       dvl.persona_id AS persona_anterior_id,
                       dvl.nombre AS nombre_anterior,
                       dvl.nombre_vacante AS nombre_vacante_anterior
                FROM atlas_catalogo_divisiones divs
                LEFT JOIN atlas_catalogo_divisionales dvl ON dvl.id = divs.divisional_id
                WHERE divs.id = :id
                  AND divs.activo = 1
                LIMIT 1
            ", ['id' => $divisionId]);
            if (!$division) {
                return ['success' => false, 'mensaje' => 'La divisiÃƒÂ³n seleccionada no existe o estÃƒÂ¡ inactiva.'];
            }

            if ($tipo === 'persona') {
                $divisionalId = self::nullableInt($input['divisional_id'] ?? null);
                if ($divisionalId === null) {
                    return ['success' => false, 'mensaje' => 'Selecciona un colaborador para la divisiÃƒÂ³n.'];
                }
                $nuevo = $db->queryOne("
                    SELECT dvl.id, dvl.tipo_asignacion, dvl.persona_id, dvl.nombre
                    FROM atlas_catalogo_divisionales dvl
                    INNER JOIN atlas_acceso_usuarios au
                            ON au.persona_id = dvl.persona_id
                           AND au.activo = 1
                           AND au.excluido_operativo = 0
                    INNER JOIN persona p
                            ON p.id = dvl.persona_id
                           AND LOWER(TRIM(COALESCE(p.estatus, ''))) NOT IN ('baja', 'transito de baja')
                    WHERE dvl.id = :id
                      AND dvl.activo = 1
                      AND dvl.tipo_asignacion = 'persona'
                    LIMIT 1
                ", ['id' => $divisionalId]);
                if (!$nuevo) {
                    return ['success' => false, 'mensaje' => 'El colaborador seleccionado no estÃƒÂ¡ disponible en Accesos Atlas o Capital Humano ya lo dio de baja.'];
                }
            } else {
                $nombreVacante = self::strVal($input['nombre_vacante'] ?? '');
                if ($nombreVacante === '') {
                    return ['success' => false, 'mensaje' => 'Captura el nombre de la vacante.'];
                }
                $nuevo = self::obtenerOCrearDivisionalVacante($db, $nombreVacante);
                $divisionalId = (int)$nuevo['id'];
            }

            $ocupada = $db->queryOne("
                SELECT id, nombre
                FROM atlas_catalogo_divisiones
                WHERE divisional_id = :divisional_id
                  AND activo = 1
                  AND id <> :division_id
                LIMIT 1
            ", ['divisional_id' => $divisionalId, 'division_id' => $divisionId]);
            if ($ocupada) {
                return ['success' => false, 'mensaje' => 'Ese responsable ya estÃƒÂ¡ asignado a la divisiÃƒÂ³n ' . ($ocupada['nombre'] ?? '') . '.'];
            }

            $anteriorId = self::nullableInt($division['divisional_id'] ?? null);
            $cambio = $anteriorId !== $divisionalId;

            $db->beginTransaction();
            $db->CRUD(
                "UPDATE atlas_catalogo_divisiones SET divisional_id = :divisional_id WHERE id = :id",
                ['divisional_id' => $divisionalId, 'id' => $divisionId]
            );

            if ($cambio) {
                self::registrarBitacoraAsignacionDivision($db, $division, $nuevo, $divisionId, self::nullableInt($input['_usuario_id'] ?? null));
                if ($anteriorId !== null && $anteriorId !== $divisionalId && ($division['tipo_anterior'] ?? '') === 'vacante') {
                    $usoVacante = $db->queryOne(
                        "SELECT COUNT(*) AS total FROM atlas_catalogo_divisiones WHERE divisional_id = :id AND activo = 1",
                        ['id' => $anteriorId]
                    );
                    if ((int)($usoVacante['total'] ?? 0) === 0) {
                        $db->CRUD("UPDATE atlas_catalogo_divisionales SET activo = 0 WHERE id = :id AND tipo_asignacion = 'vacante'", ['id' => $anteriorId]);
                    }
                }
            }
            $db->commit();

            return ['success' => true, 'mensaje' => $cambio ? 'AsignaciÃƒÂ³n actualizada.' : 'AsignaciÃƒÂ³n sin cambios.', 'id' => $divisionId];
        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo guardar la asignaciÃƒÂ³n de divisiÃƒÂ³n.', 'error' => $e->getMessage()];
        }
    }

    public static function getActualizacionesDivisionales(): array
    {
        return ['success' => true, 'mensaje' => 'Sin actualizaciones pendientes.', 'datos' => ['disponibles' => [], 'sin_uso' => []]];

        try {
            $db = new Database();
            self::asegurarDivisionalesPersonaAtlas($db);
            self::asegurarAccesosAtlas($db);

            $disponibles = $db->queryAll("
                SELECT
                    au.persona_id,
                    au.numero_empleado,
                    au.nombre,
                    au.puesto,
                    au.area,
                    au.direccion
                FROM atlas_acceso_usuarios au
                INNER JOIN persona p
                        ON p.id = au.persona_id
                       AND LOWER(TRIM(COALESCE(p.estatus, ''))) NOT IN ('baja', 'transito de baja')
                LEFT JOIN atlas_catalogo_divisionales dvl
                       ON dvl.persona_id = au.persona_id
                      AND dvl.activo = 1
                      AND dvl.tipo_asignacion = 'persona'
                WHERE au.activo = 1
                  AND au.excluido_operativo = 0
                  AND dvl.id IS NULL
                ORDER BY au.nombre ASC
            ");

            $sinUso = $db->queryAll("
                SELECT
                    dvl.id,
                    dvl.nombre,
                    dvl.tipo_asignacion,
                    dvl.nombre_vacante,
                    dvl.persona_id,
                    DATE_FORMAT(dvl.fecha_alta, '%d/%m/%Y %H:%i') AS fecha_alta_fmt,
                    DATE_FORMAT(dvl.fecha_baja, '%d/%m/%Y %H:%i') AS fecha_baja_fmt,
                    dvl.motivo_baja,
                    au.numero_empleado,
                    au.puesto,
                    au.area,
                    au.direccion,
                    COUNT(divs.id) AS total_divisiones
                FROM atlas_catalogo_divisionales dvl
                LEFT JOIN atlas_acceso_usuarios au
                       ON au.persona_id = dvl.persona_id
                LEFT JOIN atlas_catalogo_divisiones divs
                       ON divs.divisional_id = dvl.id
                      AND divs.activo = 1
                WHERE dvl.activo = 1
                GROUP BY dvl.id, dvl.nombre, dvl.tipo_asignacion, dvl.nombre_vacante, dvl.persona_id, dvl.fecha_alta, dvl.fecha_baja, dvl.motivo_baja, au.numero_empleado, au.puesto, au.area, au.direccion
                HAVING total_divisiones = 0
                ORDER BY dvl.tipo_asignacion ASC, dvl.nombre ASC
            ");

            return [
                'success' => true,
                'mensaje' => 'Actualizaciones obtenidas.',
                'datos' => [
                    'disponibles' => $disponibles,
                    'sin_uso' => $sinUso,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudieron obtener las actualizaciones de divisionales.', 'error' => $e->getMessage()];
        }
    }

    public static function crearDivisionalDesdePersona(array $input): array
    {
        return ['success' => false, 'mensaje' => 'El catalogo de divisionales ya no esta vigente.'];

        $personaId = self::nullableInt($input['persona_id'] ?? null);
        if ($personaId === null) {
            return ['success' => false, 'mensaje' => 'Selecciona un colaborador.'];
        }

        try {
            $db = new Database();
            self::asegurarDivisionalesPersonaAtlas($db);
            self::asegurarAccesosAtlas($db);

            $usuario = $db->queryOne("
                SELECT au.persona_id, au.nombre, au.numero_empleado, au.puesto
                FROM atlas_acceso_usuarios au
                INNER JOIN persona p
                        ON p.id = au.persona_id
                       AND LOWER(TRIM(COALESCE(p.estatus, ''))) NOT IN ('baja', 'transito de baja')
                WHERE au.persona_id = :persona_id
                  AND au.activo = 1
                  AND au.excluido_operativo = 0
                LIMIT 1
            ", ['persona_id' => $personaId]);
            if (!$usuario) {
                return ['success' => false, 'mensaje' => 'El colaborador no estÃƒÂ¡ disponible en Accesos Atlas o Capital Humano ya lo dio de baja.'];
            }

            $activo = $db->queryOne("
                SELECT id
                FROM atlas_catalogo_divisionales
                WHERE persona_id = :persona_id
                  AND activo = 1
                  AND tipo_asignacion = 'persona'
                LIMIT 1
            ", ['persona_id' => $personaId]);
            if ($activo) {
                return ['success' => true, 'mensaje' => 'El colaborador ya estaba como divisional activo.', 'id' => (int)$activo['id']];
            }

            $nombre = self::strVal($usuario['nombre'] ?? '');
            if ($nombre === '') {
                return ['success' => false, 'mensaje' => 'El colaborador no tiene nombre vÃƒÂ¡lido.'];
            }

            $conflicto = $db->queryOne("
                SELECT id, persona_id, activo
                FROM atlas_catalogo_divisionales
                WHERE LOWER(nombre) = LOWER(:nombre)
                  AND (persona_id IS NULL OR persona_id <> :persona_id)
                LIMIT 1
            ", ['nombre' => $nombre, 'persona_id' => $personaId]);
            if ($conflicto) {
                return ['success' => false, 'mensaje' => 'Ya existe otro divisional con ese nombre. Revisa el catÃƒÂ¡logo antes de agregarlo.'];
            }

            $inactivo = $db->queryOne("
                SELECT id
                FROM atlas_catalogo_divisionales
                WHERE persona_id = :persona_id
                  AND tipo_asignacion = 'persona'
                ORDER BY id DESC
                LIMIT 1
            ", ['persona_id' => $personaId]);
            if ($inactivo) {
                $db->CRUD("
                    UPDATE atlas_catalogo_divisionales
                    SET nombre = :nombre,
                        nombre_vacante = NULL,
                        activo = 1,
                        fecha_alta = NOW(),
                        fecha_baja = NULL,
                        motivo_baja = NULL,
                        fecha_actualizacion = NOW()
                    WHERE id = :id
                ", ['nombre' => $nombre, 'id' => (int)$inactivo['id']]);
                return ['success' => true, 'mensaje' => 'Divisional reactivado.', 'id' => (int)$inactivo['id']];
            }

            $db->CRUD("
                INSERT INTO atlas_catalogo_divisionales (nombre, persona_id, tipo_asignacion, nombre_vacante, activo, fecha_alta, fecha_actualizacion)
                VALUES (:nombre, :persona_id, 'persona', NULL, 1, NOW(), NOW())
            ", ['nombre' => $nombre, 'persona_id' => $personaId]);

            return ['success' => true, 'mensaje' => 'Divisional agregado.', 'id' => $db->lastInsertId()];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo agregar el divisional.', 'error' => $e->getMessage()];
        }
    }

    public static function desactivarDivisional(array $input): array
    {
        return ['success' => false, 'mensaje' => 'El catalogo de divisionales ya no esta vigente.'];

        $id = self::nullableInt($input['id'] ?? null);
        if ($id === null) {
            return ['success' => false, 'mensaje' => 'Selecciona un divisional.'];
        }
        $motivo = self::strVal($input['motivo_baja'] ?? $input['motivo'] ?? '');
        if ($motivo === '') {
            return ['success' => false, 'mensaje' => 'Captura el motivo de baja.'];
        }

        try {
            $db = new Database();
            self::asegurarDivisionalesPersonaAtlas($db);

            $divisional = $db->queryOne("
                SELECT id, nombre, activo
                FROM atlas_catalogo_divisionales
                WHERE id = :id
                LIMIT 1
            ", ['id' => $id]);
            if (!$divisional || (int)($divisional['activo'] ?? 0) !== 1) {
                return ['success' => false, 'mensaje' => 'El divisional no existe o ya estÃƒÂ¡ inactivo.'];
            }

            $uso = $db->queryOne("
                SELECT COUNT(*) AS total
                FROM atlas_catalogo_divisiones
                WHERE divisional_id = :id
                  AND activo = 1
            ", ['id' => $id]);
            if ((int)($uso['total'] ?? 0) > 0) {
                return ['success' => false, 'mensaje' => 'No se puede sacar: todavÃƒÂ­a estÃƒÂ¡ asignado a una divisiÃƒÂ³n activa.'];
            }

            $db->CRUD("
                UPDATE atlas_catalogo_divisionales
                SET activo = 0,
                    fecha_baja = NOW(),
                    motivo_baja = :motivo_baja,
                    fecha_actualizacion = NOW()
                WHERE id = :id
            ", ['id' => $id, 'motivo_baja' => $motivo]);

            return ['success' => true, 'mensaje' => 'Divisional sacado del catÃƒÂ¡logo.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo sacar el divisional.', 'error' => $e->getMessage()];
        }
    }

    private static function obtenerOCrearDivisionalVacante(Database $db, string $nombreVacante): array
    {
        $nombreVacante = self::strVal($nombreVacante);
        $existente = $db->queryOne("
            SELECT id, tipo_asignacion, persona_id, nombre, nombre_vacante
            FROM atlas_catalogo_divisionales
            WHERE LOWER(nombre) = LOWER(:nombre)
            LIMIT 1
        ", ['nombre' => $nombreVacante]);

        if ($existente) {
            if ((int)($existente['persona_id'] ?? 0) > 0 || ($existente['tipo_asignacion'] ?? '') === 'persona') {
                throw new \RuntimeException('Ya existe un colaborador con ese nombre; usa otro nombre para la vacante.');
            }
            $db->CRUD("
                UPDATE atlas_catalogo_divisionales
                SET tipo_asignacion = 'vacante',
                    persona_id = NULL,
                    nombre_vacante = :nombre,
                    activo = 1
                WHERE id = :id
            ", ['nombre' => $nombreVacante, 'id' => (int)$existente['id']]);
            $existente['tipo_asignacion'] = 'vacante';
            $existente['persona_id'] = null;
            $existente['nombre'] = $nombreVacante;
            $existente['nombre_vacante'] = $nombreVacante;
            return $existente;
        }

        $db->CRUD("
            INSERT INTO atlas_catalogo_divisionales (nombre, persona_id, tipo_asignacion, nombre_vacante, activo, fecha_alta, fecha_actualizacion)
            VALUES (:nombre, NULL, 'vacante', :nombre_vacante, 1, NOW(), NOW())
        ", ['nombre' => $nombreVacante, 'nombre_vacante' => $nombreVacante]);

        return [
            'id' => $db->lastInsertId(),
            'tipo_asignacion' => 'vacante',
            'persona_id' => null,
            'nombre' => $nombreVacante,
            'nombre_vacante' => $nombreVacante,
        ];
    }

    private static function registrarBitacoraAsignacionDivision(Database $db, array $divisionAnterior, array $nuevo, int $divisionId, ?int $usuarioId): void
    {
        $tipoAnterior = (string)($divisionAnterior['tipo_anterior'] ?? '');
        if ($tipoAnterior === '') {
            $tipoAnterior = !empty($divisionAnterior['persona_anterior_id']) ? 'persona' : (!empty($divisionAnterior['nombre_anterior']) ? 'vacante' : null);
        }
        $nombreAnterior = $tipoAnterior === 'vacante'
            ? (string)($divisionAnterior['nombre_vacante_anterior'] ?: $divisionAnterior['nombre_anterior'] ?? '')
            : (string)($divisionAnterior['nombre_anterior'] ?? '');
        $tipoNuevo = (string)($nuevo['tipo_asignacion'] ?? '');
        $nombreNuevo = $tipoNuevo === 'vacante'
            ? (string)($nuevo['nombre_vacante'] ?: $nuevo['nombre'] ?? '')
            : (string)($nuevo['nombre'] ?? '');

        $db->CRUD("
            INSERT INTO atlas_bitacora_asignacion_divisiones (
                division_id,
                divisional_anterior_id,
                tipo_anterior,
                persona_anterior_id,
                nombre_anterior,
                divisional_nuevo_id,
                tipo_nuevo,
                persona_nuevo_id,
                nombre_nuevo,
                accion,
                usuario_id
            ) VALUES (
                :division_id,
                :divisional_anterior_id,
                :tipo_anterior,
                :persona_anterior_id,
                :nombre_anterior,
                :divisional_nuevo_id,
                :tipo_nuevo,
                :persona_nuevo_id,
                :nombre_nuevo,
                'cambio_asignacion',
                :usuario_id
            )
        ", [
            'division_id' => $divisionId,
            'divisional_anterior_id' => self::nullableInt($divisionAnterior['divisional_id'] ?? null),
            'tipo_anterior' => $tipoAnterior,
            'persona_anterior_id' => self::nullableInt($divisionAnterior['persona_anterior_id'] ?? null),
            'nombre_anterior' => $nombreAnterior,
            'divisional_nuevo_id' => (int)($nuevo['id'] ?? 0),
            'tipo_nuevo' => $tipoNuevo,
            'persona_nuevo_id' => self::nullableInt($nuevo['persona_id'] ?? null),
            'nombre_nuevo' => $nombreNuevo,
            'usuario_id' => $usuarioId,
        ]);
    }

    public static function guardarDistribuidor(array $input): array
    {
        $db = null;
        try {
            $db = new Database();
            self::asegurarDistribuidoresAtlas($db);

            $id = self::intVal($input['id'] ?? 0);
            $nombreComercial = self::strVal($input['nombre_comercial'] ?? $input['nombre'] ?? '');
            $razonSocial = self::strVal($input['razon_social'] ?? '');
            $rfc = strtoupper(preg_replace('/[^A-Z0-9Ãƒâ€˜&]/u', '', self::strVal($input['rfc'] ?? '')));
            $tipoDistribuidor = self::strVal($input['tipo_distribuidor'] ?? '');
            $estatus = strtolower(self::strVal($input['estatus'] ?? 'activo'));
            $nombreContacto = self::strVal($input['nombre_contacto'] ?? '');
            $telefonoContacto = preg_replace('/\D+/', '', self::strVal($input['telefono_contacto'] ?? ''));
            $telefonoSecundario = preg_replace('/\D+/', '', self::strVal($input['telefono_secundario'] ?? ''));
            $emailContacto = strtolower(self::strVal($input['email_contacto'] ?? ''));
            $regimenFiscal = self::strVal($input['regimen_fiscal'] ?? '');
            $bancoDeposito = self::nullableStr($input['banco_deposito'] ?? null);
            $titularDeposito = self::nullableStr($input['titular_deposito'] ?? null);
            $cuentaDeposito = preg_replace('/\D+/', '', self::strVal($input['cuenta_deposito'] ?? ''));
            $clabeDeposito = preg_replace('/\D+/', '', self::strVal($input['clabe_deposito'] ?? ''));
            $tipoMotos = self::strVal($input['tipo_motos'] ?? '');
            $canalVenta = self::strVal($input['canal_venta'] ?? '');
            $tipoPersona = strtolower(self::strVal($input['tipo_persona'] ?? 'moral'));
            $presenciaFisica = self::activoVal($input['presencia_fisica'] ?? 1);

            $faltantes = [];
            foreach ([
                'nombre comercial' => $nombreComercial,
                'razon social' => $razonSocial,
                'RFC' => $rfc,
                'tipo de distribuidor' => $tipoDistribuidor,
                'nombre contacto' => $nombreContacto,
                'telefono contacto' => $telefonoContacto,
                'email contacto' => $emailContacto,
                'regimen fiscal' => $regimenFiscal,
                'tipo de motos' => $tipoMotos,
                'canal venta' => $canalVenta,
            ] as $label => $valor) {
                if ($valor === '') {
                    $faltantes[] = $label;
                }
            }
            if ($faltantes) {
                return ['success' => false, 'mensaje' => 'Completa: ' . implode(', ', $faltantes) . '.'];
            }
            if (!filter_var($emailContacto, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'mensaje' => 'Captura un correo de contacto valido.'];
            }
            if (!preg_match('/^[A-ZÃƒâ€˜&]{3,4}[0-9]{6}[A-Z0-9]{3}$/u', $rfc)) {
                return ['success' => false, 'mensaje' => 'Captura un RFC valido.'];
            }
            if (!preg_match('/^[0-9]{10}$/', $telefonoContacto)) {
                return ['success' => false, 'mensaje' => 'El telefono principal debe tener 10 digitos.'];
            }
            if ($telefonoSecundario !== '' && !preg_match('/^[0-9]{10}$/', $telefonoSecundario)) {
                return ['success' => false, 'mensaje' => 'El telefono alterno debe tener 10 digitos.'];
            }
            if ($cuentaDeposito !== '' && !preg_match('/^[0-9]{6,20}$/', $cuentaDeposito)) {
                return ['success' => false, 'mensaje' => 'La cuenta de deposito debe tener entre 6 y 20 digitos.'];
            }
            if ($clabeDeposito !== '' && !preg_match('/^[0-9]{18}$/', $clabeDeposito)) {
                return ['success' => false, 'mensaje' => 'La CLABE de deposito debe tener 18 digitos.'];
            }
            $errorTipoMotos = self::validarValoresCatalogoDistribuidor($db, 'atlas_catalogo_distribuidor_tipo_moto', $tipoMotos, 'tipo de motos');
            if ($errorTipoMotos !== null) {
                return ['success' => false, 'mensaje' => $errorTipoMotos];
            }
            $errorCanalVenta = self::validarValoresCatalogoDistribuidor($db, 'atlas_catalogo_distribuidor_canal_venta', $canalVenta, 'canal de venta');
            if ($errorCanalVenta !== null) {
                return ['success' => false, 'mensaje' => $errorCanalVenta];
            }
            if (!in_array($estatus, ['activo', 'inactivo', 'suspendido', 'bloqueado', 'pausado', 'inhabilitado'], true)) {
                $estatus = 'activo';
            }
            if (!in_array($tipoPersona, ['fisica', 'moral'], true)) {
                $tipoPersona = 'moral';
            }
            $bloqueoVigencia = strtolower(self::strVal($input['bloqueo_vigencia'] ?? 'indefinida'));
            if (!in_array($bloqueoVigencia, ['indefinida', 'definida'], true)) {
                $bloqueoVigencia = 'indefinida';
            }
            $bloqueoFinAt = self::nullableStr($input['bloqueo_fin_at'] ?? null);
            $tiempoEstadia = self::nullableStr($input['tiempo_promedio_entrega'] ?? null);
            if ($tiempoEstadia !== null && !preg_match('/^[0-9]{1,4}\s+(minutos|horas|dias)$/i', $tiempoEstadia)) {
                return ['success' => false, 'mensaje' => 'El tiempo de permiso debe indicar cantidad y unidad: minutos, horas o dias.'];
            }
            if ($estatus === 'activo') {
                $bloqueoVigencia = null;
                $bloqueoFinAt = null;
            } elseif ($bloqueoVigencia === 'definida' && !$bloqueoFinAt) {
                return ['success' => false, 'mensaje' => 'Captura fecha y hora de fin para la inhabilitacion temporal definida.'];
            }

            $presencias = [];
            $rawPresencias = $input['presencias_json'] ?? '[]';
            if (is_string($rawPresencias)) {
                $decoded = json_decode($rawPresencias, true);
                $presencias = is_array($decoded) ? $decoded : [];
            } elseif (is_array($rawPresencias)) {
                $presencias = $rawPresencias;
            }
            if ($presenciaFisica === 1 && empty($presencias)) {
                return ['success' => false, 'mensaje' => 'Agrega al menos un estado y municipio para la presencia fisica.'];
            }

            $datos = [
                'nombre' => $nombreComercial,
                'nombre_comercial' => $nombreComercial,
                'razon_social' => $razonSocial,
                'rfc' => $rfc,
                'tipo_persona' => $tipoPersona,
                'tipo_distribuidor' => $tipoDistribuidor,
                'estatus' => $estatus,
                'fecha_baja' => $estatus === 'inactivo' ? self::nullableStr($input['fecha_baja'] ?? null) : null,
                'nombre_contacto' => $nombreContacto,
                'telefono_contacto' => $telefonoContacto,
                'telefono_secundario' => $telefonoSecundario !== '' ? $telefonoSecundario : null,
                'email_contacto' => $emailContacto,
                'regimen_fiscal' => $regimenFiscal,
                'banco_deposito' => $bancoDeposito,
                'titular_deposito' => $titularDeposito,
                'cuenta_deposito' => $cuentaDeposito !== '' ? $cuentaDeposito : null,
                'clabe_deposito' => $clabeDeposito !== '' ? $clabeDeposito : null,
                'tipo_motos' => $tipoMotos,
                'canal_venta' => $canalVenta,
                'horario_atencion' => self::nullableStr($input['horario_atencion'] ?? null),
                'dias_operacion' => self::nullableStr($input['dias_operacion'] ?? null),
                'requiere_cita' => self::activoVal($input['requiere_cita'] ?? 0),
                'tiempo_promedio_entrega' => $tiempoEstadia,
                'bloqueo_vigencia' => $bloqueoVigencia,
                'bloqueo_fin_at' => $bloqueoFinAt,
                'presencia_fisica' => $presenciaFisica,
                'icon_font' => self::nullableStr($input['icon_font'] ?? null),
                'activo' => $estatus === 'activo' ? 1 : 0,
                'observaciones' => self::nullableStr($input['observaciones'] ?? null),
                'motivo_bloqueo' => self::nullableStr($input['motivo_bloqueo'] ?? null),
                'updated_by' => self::nullableInt($input['_usuario_id'] ?? $_SESSION['usuario_id'] ?? null),
            ];

            $db->beginTransaction();
            $previo = $id > 0 ? $db->queryOne("
                SELECT estatus, motivo_bloqueo, bloqueo_vigencia, bloqueo_fin_at
                FROM atlas_catalogo_distribuidores
                WHERE id = :id
                LIMIT 1
            ", ['id' => $id]) : null;
            if ($id > 0) {
                $datos['id'] = $id;
                $db->CRUD("
                    UPDATE atlas_catalogo_distribuidores
                    SET nombre = :nombre,
                        nombre_comercial = :nombre_comercial,
                        razon_social = :razon_social,
                        rfc = :rfc,
                        tipo_persona = :tipo_persona,
                        tipo_distribuidor = :tipo_distribuidor,
                        estatus = :estatus,
                        fecha_baja = :fecha_baja,
                        nombre_contacto = :nombre_contacto,
                        telefono_contacto = :telefono_contacto,
                        telefono_secundario = :telefono_secundario,
                        email_contacto = :email_contacto,
                        regimen_fiscal = :regimen_fiscal,
                        banco_deposito = :banco_deposito,
                        titular_deposito = :titular_deposito,
                        cuenta_deposito = :cuenta_deposito,
                        clabe_deposito = :clabe_deposito,
                        tipo_motos = :tipo_motos,
                        canal_venta = :canal_venta,
                        horario_atencion = :horario_atencion,
                        dias_operacion = :dias_operacion,
                        requiere_cita = :requiere_cita,
                        tiempo_promedio_entrega = :tiempo_promedio_entrega,
                        bloqueo_vigencia = :bloqueo_vigencia,
                        bloqueo_fin_at = :bloqueo_fin_at,
                        presencia_fisica = :presencia_fisica,
                        icon_font = :icon_font,
                        activo = :activo,
                        observaciones = :observaciones,
                        motivo_bloqueo = :motivo_bloqueo,
                        updated_by = :updated_by
                    WHERE id = :id
                ", $datos);
            } else {
                $datos['created_by'] = $datos['updated_by'];
                $campos = array_keys($datos);
                $db->CRUD(
                    "INSERT INTO atlas_catalogo_distribuidores (" . implode(', ', $campos) . ") VALUES (:" . implode(', :', $campos) . ")",
                    $datos
                );
                $id = $db->lastInsertId();
            }

            self::guardarPresenciasDistribuidor($db, $id, $presencias, $presenciaFisica);
            self::registrarBitacoraDistribuidor($db, $id, $previo, $datos);
            $db->commit();

            return ['success' => true, 'mensaje' => 'Distribuidor guardado.', 'id' => $id];
        } catch (\Throwable $e) {
            if ($db && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo guardar el distribuidor.', 'error' => $e->getMessage()];
        }
    }

    public static function getDistribuidoresTemplate(): array
    {
        try {
            $db = new Database();
            self::asegurarDistribuidoresAtlas($db);
            return $db->queryAll("
                SELECT
                    id,
                    nombre,
                    nombre_comercial,
                    razon_social,
                    rfc,
                    tipo_persona,
                    tipo_distribuidor,
                    estatus,
                    nombre_contacto,
                    telefono_contacto,
                    telefono_secundario,
                    email_contacto,
                    regimen_fiscal,
                    banco_deposito,
                    titular_deposito,
                    cuenta_deposito,
                    clabe_deposito,
                    tipo_motos,
                    canal_venta,
                    presencia_fisica,
                    horario_atencion,
                    dias_operacion,
                    requiere_cita,
                    tiempo_promedio_entrega,
                    observaciones
                FROM atlas_catalogo_distribuidores
                WHERE activo = 1
                ORDER BY nombre ASC, id ASC
            ");
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function importarDistribuidoresLayout(array $filas, int $usuarioId = 0, bool $desbloquearExistentes = false): array
    {
        if (!$filas) {
            return ['success' => false, 'mensaje' => 'El Excel no contiene distribuidores.'];
        }

        $db = null;
        try {
            $db = new Database();
            self::asegurarDistribuidoresAtlas($db);

            $bloqueados = [];
            foreach ($filas as $fila) {
                $existente = self::buscarDistribuidorLayout($db, $fila);
                if ($existente && self::distribuidorDetieneOperacion($existente['estatus'] ?? null)) {
                    $bloqueados[] = [
                        'fila' => (int)($fila['_excel_row'] ?? 0),
                        'id' => (int)$existente['id'],
                        'distribuidor' => $existente['nombre'] ?? $existente['nombre_comercial'] ?? '',
                        'estatus' => $existente['estatus'] ?? '',
                    ];
                }
            }

            if ($bloqueados && !$desbloquearExistentes) {
                return [
                    'success' => false,
                    'requiere_confirmacion_desbloqueo' => true,
                    'mensaje' => 'El layout trae distribuidores que ya existen y estan bloqueados, pausados o inhabilitados. Confirma si deseas desbloquearlos para actualizar la informacion.',
                    'datos' => ['bloqueados' => $bloqueados],
                ];
            }

            $db->beginTransaction();
            $creados = 0;
            $actualizados = 0;
            $desbloqueados = 0;
            $errores = [];

            foreach ($filas as $fila) {
                $existente = self::buscarDistribuidorLayout($db, $fila);
                $datos = self::normalizarFilaDistribuidorLayout($fila, $existente, $usuarioId, $desbloquearExistentes);
                $validacion = self::validarDatosDistribuidorLayout($datos);
                if ($validacion !== null) {
                    $errores[] = [
                        'fila' => (int)($fila['_excel_row'] ?? 0),
                        'distribuidor' => $datos['nombre_comercial'] ?? '',
                        'mensaje' => $validacion,
                    ];
                    continue;
                }

                if ($existente) {
                    $datos['id'] = (int)$existente['id'];
                    $previo = [
                        'estatus' => $existente['estatus'] ?? 'activo',
                        'motivo_bloqueo' => $existente['motivo_bloqueo'] ?? null,
                        'bloqueo_vigencia' => $existente['bloqueo_vigencia'] ?? null,
                        'bloqueo_fin_at' => $existente['bloqueo_fin_at'] ?? null,
                    ];
                    if ($desbloquearExistentes && self::distribuidorDetieneOperacion($existente['estatus'] ?? null)) {
                        $datos['estatus'] = 'activo';
                        $datos['activo'] = 1;
                        $datos['motivo_bloqueo'] = null;
                        $datos['bloqueo_vigencia'] = null;
                        $datos['bloqueo_fin_at'] = null;
                        $desbloqueados++;
                    }
                    $db->CRUD("
                        UPDATE atlas_catalogo_distribuidores
                        SET nombre = :nombre,
                            nombre_comercial = :nombre_comercial,
                            razon_social = :razon_social,
                            rfc = :rfc,
                            tipo_persona = :tipo_persona,
                            tipo_distribuidor = :tipo_distribuidor,
                            estatus = :estatus,
                            nombre_contacto = :nombre_contacto,
                            telefono_contacto = :telefono_contacto,
                            telefono_secundario = :telefono_secundario,
                            email_contacto = :email_contacto,
                            regimen_fiscal = :regimen_fiscal,
                            banco_deposito = :banco_deposito,
                            titular_deposito = :titular_deposito,
                            cuenta_deposito = :cuenta_deposito,
                            clabe_deposito = :clabe_deposito,
                            tipo_motos = :tipo_motos,
                            canal_venta = :canal_venta,
                            presencia_fisica = :presencia_fisica,
                            horario_atencion = :horario_atencion,
                            dias_operacion = :dias_operacion,
                            requiere_cita = :requiere_cita,
                            tiempo_promedio_entrega = :tiempo_promedio_entrega,
                            activo = :activo,
                            observaciones = :observaciones,
                            motivo_bloqueo = :motivo_bloqueo,
                            bloqueo_vigencia = :bloqueo_vigencia,
                            bloqueo_fin_at = :bloqueo_fin_at,
                            updated_by = :updated_by
                        WHERE id = :id
                    ", $datos);
                    self::registrarBitacoraDistribuidor($db, (int)$existente['id'], $previo, $datos);
                    $actualizados++;
                } else {
                    $datos['created_by'] = $datos['updated_by'];
                    $campos = array_keys($datos);
                    $db->CRUD(
                        "INSERT INTO atlas_catalogo_distribuidores (" . implode(', ', $campos) . ") VALUES (:" . implode(', :', $campos) . ")",
                        $datos
                    );
                    $creados++;
                }
            }

            $db->commit();
            return [
                'success' => true,
                'mensaje' => 'Layout de distribuidores procesado.',
                'datos' => [
                    'filas_leidas' => count($filas),
                    'creados' => $creados,
                    'actualizados' => $actualizados,
                    'desbloqueados' => $desbloqueados,
                    'errores' => $errores,
                ],
            ];
        } catch (\Throwable $e) {
            if ($db && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo importar el layout de distribuidores.', 'error' => $e->getMessage()];
        }
    }

    private static function buscarDistribuidorLayout(Database $db, array $fila): ?array
    {
        $id = self::intVal($fila['id'] ?? 0);
        if ($id > 0) {
            $row = $db->queryOne("SELECT * FROM atlas_catalogo_distribuidores WHERE id = :id LIMIT 1", ['id' => $id]);
            if ($row) {
                return $row;
            }
        }
        $rfc = strtoupper(preg_replace('/[^A-Z0-9Ã‘&]/u', '', self::strVal($fila['rfc'] ?? '')));
        if ($rfc !== '') {
            $row = $db->queryOne("SELECT * FROM atlas_catalogo_distribuidores WHERE rfc = :rfc LIMIT 1", ['rfc' => $rfc]);
            if ($row) {
                return $row;
            }
        }
        $nombre = self::strVal($fila['nombre_comercial'] ?? '');
        if ($nombre !== '') {
            $row = $db->queryOne("SELECT * FROM atlas_catalogo_distribuidores WHERE LOWER(nombre_comercial) = LOWER(:nombre) OR LOWER(nombre) = LOWER(:nombre) LIMIT 1", ['nombre' => $nombre]);
            if ($row) {
                return $row;
            }
        }
        return null;
    }

    private static function normalizarFilaDistribuidorLayout(array $fila, ?array $existente, int $usuarioId, bool $desbloquear): array
    {
        $pick = static function (string $key, $default = null) use ($fila, $existente) {
            $value = $fila[$key] ?? null;
            if ($value === null || trim((string)$value) === '') {
                return $existente[$key] ?? $default;
            }
            return $value;
        };
        $estatus = strtolower(self::strVal($pick('estatus', 'activo')));
        if (!in_array($estatus, ['activo', 'inactivo', 'suspendido', 'bloqueado', 'pausado', 'inhabilitado'], true)) {
            $estatus = 'activo';
        }
        if ($desbloquear && self::distribuidorDetieneOperacion($estatus)) {
            $estatus = 'activo';
        }
        $tipoPersona = strtolower(self::strVal($pick('tipo_persona', 'moral')));
        if (!in_array($tipoPersona, ['fisica', 'moral'], true)) {
            $tipoPersona = str_contains($tipoPersona, 'fis') ? 'fisica' : 'moral';
        }
        $presencia = self::boolLayout($pick('presencia_fisica', $existente ? ($existente['presencia_fisica'] ?? 1) : 0));
        $requiereCita = self::boolLayout($pick('requiere_cita', 0));
        $nombre = self::strVal($pick('nombre_comercial', $pick('nombre', '')));
        return [
            'nombre' => $nombre,
            'nombre_comercial' => $nombre,
            'razon_social' => self::strVal($pick('razon_social', $nombre)),
            'rfc' => strtoupper(preg_replace('/[^A-Z0-9Ã‘&]/u', '', self::strVal($pick('rfc', '')))),
            'tipo_persona' => $tipoPersona,
            'tipo_distribuidor' => self::strVal($pick('tipo_distribuidor', '')),
            'estatus' => $estatus,
            'nombre_contacto' => self::strVal($pick('nombre_contacto', '')),
            'telefono_contacto' => preg_replace('/\D+/', '', self::strVal($pick('telefono_contacto', ''))),
            'telefono_secundario' => self::nullableStr(preg_replace('/\D+/', '', self::strVal($pick('telefono_secundario', '')))),
            'email_contacto' => strtolower(self::strVal($pick('email_contacto', ''))),
            'regimen_fiscal' => self::strVal($pick('regimen_fiscal', '')),
            'banco_deposito' => self::nullableStr($pick('banco_deposito', null)),
            'titular_deposito' => self::nullableStr($pick('titular_deposito', null)),
            'cuenta_deposito' => self::nullableStr(preg_replace('/\D+/', '', self::strVal($pick('cuenta_deposito', '')))),
            'clabe_deposito' => self::nullableStr(preg_replace('/\D+/', '', self::strVal($pick('clabe_deposito', '')))),
            'tipo_motos' => self::strVal($pick('tipo_motos', '')),
            'canal_venta' => self::strVal($pick('canal_venta', '')),
            'presencia_fisica' => $presencia,
            'horario_atencion' => self::nullableStr($pick('horario_atencion', null)),
            'dias_operacion' => self::nullableStr($pick('dias_operacion', null)),
            'requiere_cita' => $requiereCita,
            'tiempo_promedio_entrega' => self::nullableStr($pick('tiempo_promedio_entrega', null)),
            'activo' => $estatus === 'activo' ? 1 : 0,
            'observaciones' => self::nullableStr($pick('observaciones', null)),
            'motivo_bloqueo' => $estatus === 'activo' ? null : ($existente['motivo_bloqueo'] ?? null),
            'bloqueo_vigencia' => $estatus === 'activo' ? null : ($existente['bloqueo_vigencia'] ?? 'indefinida'),
            'bloqueo_fin_at' => $estatus === 'activo' ? null : ($existente['bloqueo_fin_at'] ?? null),
            'updated_by' => $usuarioId ?: null,
        ];
    }

    private static function boolLayout($value): int
    {
        $v = strtolower(trim((string)$value));
        return in_array($v, ['1', 'si', 'sÃ­', 's', 'yes', 'activo', 'true'], true) ? 1 : 0;
    }

    private static function validarDatosDistribuidorLayout(array $datos): ?string
    {
        foreach ([
            'nombre_comercial' => 'nombre comercial',
            'razon_social' => 'razon social',
            'rfc' => 'RFC',
            'tipo_distribuidor' => 'tipo distribuidor',
            'nombre_contacto' => 'contacto principal',
            'telefono_contacto' => 'telefono principal',
            'email_contacto' => 'correo principal',
            'regimen_fiscal' => 'regimen fiscal',
            'tipo_motos' => 'tipo motos',
            'canal_venta' => 'canal venta',
        ] as $key => $label) {
            if (trim((string)($datos[$key] ?? '')) === '') {
                return 'Falta ' . $label . '.';
            }
        }
        if (!filter_var($datos['email_contacto'], FILTER_VALIDATE_EMAIL)) {
            return 'Correo principal invalido.';
        }
        if (!preg_match('/^[A-ZÃ‘&]{3,4}[0-9]{6}[A-Z0-9]{3}$/u', $datos['rfc'])) {
            return 'RFC invalido.';
        }
        if (!preg_match('/^[0-9]{10}$/', $datos['telefono_contacto'])) {
            return 'Telefono principal invalido.';
        }
        if (($datos['telefono_secundario'] ?? '') && !preg_match('/^[0-9]{10}$/', (string)$datos['telefono_secundario'])) {
            return 'Telefono alterno invalido.';
        }
        if (($datos['cuenta_deposito'] ?? '') && !preg_match('/^[0-9]{6,20}$/', (string)$datos['cuenta_deposito'])) {
            return 'Cuenta deposito invalida.';
        }
        if (($datos['clabe_deposito'] ?? '') && !preg_match('/^[0-9]{18}$/', (string)$datos['clabe_deposito'])) {
            return 'CLABE deposito invalida.';
        }
        return null;
    }

    private static function guardarPresenciasDistribuidor(Database $db, int $distribuidorId, array $presencias, int $presenciaFisica): void
    {
        $db->CRUD("UPDATE atlas_asigna_presencia_distribuidor SET activo = 0 WHERE distribuidor_id = :id", ['id' => $distribuidorId]);
        if ($presenciaFisica !== 1) {
            return;
        }

        $vistos = [];
        foreach ($presencias as $item) {
            $estadoId = self::intVal($item['estado_id'] ?? 0);
            $municipioId = self::intVal($item['municipio_id'] ?? 0);
            if ($estadoId <= 0 || $municipioId <= 0 || isset($vistos[$municipioId])) {
                continue;
            }
            $mun = $db->queryOne("
                SELECT mun.id, mun.nombre AS municipio, est.id AS estado_id, est.nombre AS estado
                FROM divisiones_administrativas mun
                INNER JOIN divisiones_administrativas est
                        ON est.id = mun.id_padre
                       AND est.nivel = 1
                       AND COALESCE(est.activo, 1) = 1
                WHERE mun.id = :municipio_id
                  AND mun.id_padre = :estado_id
                  AND mun.nivel = 2
                  AND COALESCE(mun.activo, 1) = 1
                LIMIT 1
            ", ['municipio_id' => $municipioId, 'estado_id' => $estadoId]);
            if (!$mun) {
                continue;
            }
            $vistos[$municipioId] = true;
            $db->CRUD("
                INSERT INTO atlas_asigna_presencia_distribuidor
                    (distribuidor_id, estado_id, municipio_id, estado, municipio, activo)
                VALUES
                    (:distribuidor_id, :estado_id, :municipio_id, :estado, :municipio, 1)
                ON DUPLICATE KEY UPDATE
                    estado = VALUES(estado),
                    municipio = VALUES(municipio),
                    activo = 1
            ", [
                'distribuidor_id' => $distribuidorId,
                'estado_id' => (int)$mun['estado_id'],
                'municipio_id' => (int)$mun['id'],
                'estado' => (string)$mun['estado'],
                'municipio' => (string)$mun['municipio'],
            ]);
        }
    }

    private static function registrarBitacoraDistribuidor(Database $db, int $distribuidorId, ?array $previo, array $nuevo): void
    {
        $estatusAnterior = strtolower((string)($previo['estatus'] ?? ''));
        $estatusNuevo = strtolower((string)($nuevo['estatus'] ?? ''));
        $motivoAnterior = (string)($previo['motivo_bloqueo'] ?? '');
        $motivoNuevo = (string)($nuevo['motivo_bloqueo'] ?? '');
        $vigenciaAnterior = (string)($previo['bloqueo_vigencia'] ?? '');
        $vigenciaNueva = (string)($nuevo['bloqueo_vigencia'] ?? '');
        $finAnterior = (string)($previo['bloqueo_fin_at'] ?? '');
        $finNuevo = (string)($nuevo['bloqueo_fin_at'] ?? '');

        $esNuevo = $previo === null;
        $cambioOperativo = $esNuevo || $estatusAnterior !== $estatusNuevo || $motivoAnterior !== $motivoNuevo || $vigenciaAnterior !== $vigenciaNueva || $finAnterior !== $finNuevo;
        if (!$cambioOperativo) {
            return;
        }

        $evento = $esNuevo ? 'alta_distribuidor' : 'cambio_estatus_distribuidor';
        if (in_array($estatusNuevo, ['bloqueado', 'pausado', 'inhabilitado'], true)) {
            $evento = $estatusNuevo . '_distribuidor';
        } elseif ($estatusNuevo === 'activo' && in_array($estatusAnterior, ['bloqueado', 'pausado', 'inhabilitado'], true)) {
            $evento = 'reactivacion_distribuidor';
        }

        $db->CRUD("
            INSERT INTO atlas_distribuidor_bitacora
                (distribuidor_id, evento, estatus_anterior, estatus_nuevo, motivo, bloqueo_vigencia, bloqueo_fin_at, usuario_id)
            VALUES
                (:distribuidor_id, :evento, :estatus_anterior, :estatus_nuevo, :motivo, :bloqueo_vigencia, :bloqueo_fin_at, :usuario_id)
        ", [
            'distribuidor_id' => $distribuidorId,
            'evento' => $evento,
            'estatus_anterior' => $estatusAnterior ?: null,
            'estatus_nuevo' => $estatusNuevo ?: null,
            'motivo' => $nuevo['motivo_bloqueo'] ?? null,
            'bloqueo_vigencia' => $nuevo['bloqueo_vigencia'] ?? null,
            'bloqueo_fin_at' => $nuevo['bloqueo_fin_at'] ?? null,
            'usuario_id' => $nuevo['updated_by'] ?? null,
        ]);
    }

    private static function reactivarDistribuidoresVencidos(Database $db): void
    {
        $rows = $db->queryAll("
            SELECT id, estatus, motivo_bloqueo, bloqueo_vigencia, bloqueo_fin_at
            FROM atlas_catalogo_distribuidores
            WHERE estatus IN ('bloqueado', 'pausado', 'inhabilitado')
              AND bloqueo_vigencia = 'definida'
              AND bloqueo_fin_at IS NOT NULL
              AND bloqueo_fin_at <= NOW()
        ");
        foreach ($rows as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $db->CRUD("
                UPDATE atlas_catalogo_distribuidores
                SET estatus = 'activo',
                    activo = 1,
                    bloqueo_vigencia = NULL,
                    bloqueo_fin_at = NULL,
                    motivo_bloqueo = NULL
                WHERE id = :id
            ", ['id' => $id]);
            self::registrarBitacoraDistribuidor($db, $id, $row, [
                'estatus' => 'activo',
                'motivo_bloqueo' => 'Reactivacion automatica por fin de vigencia.',
                'bloqueo_vigencia' => null,
                'bloqueo_fin_at' => null,
                'updated_by' => null,
            ]);
        }
    }

    private static function sembrarCatalogoDistribuidor(Database $db, string $tabla, array $opciones): void
    {
        foreach ($opciones as $nombre) {
            $db->CRUD("
                INSERT INTO `$tabla` (nombre, activo)
                VALUES (:nombre, 1)
                ON DUPLICATE KEY UPDATE activo = 1
            ", ['nombre' => $nombre]);
        }
    }

    private static function validarValoresCatalogoDistribuidor(Database $db, string $tabla, string $valores, string $label): ?string
    {
        $seleccionados = array_values(array_unique(array_filter(array_map(
            static fn($v) => trim((string)$v),
            explode('|', $valores)
        ))));
        if (empty($seleccionados)) {
            return 'Selecciona al menos una opcion de ' . $label . '.';
        }

        $rows = $db->queryAll("SELECT nombre FROM `$tabla` WHERE activo = 1");
        $permitidos = [];
        foreach ($rows as $row) {
            $permitidos[mb_strtolower(trim((string)($row['nombre'] ?? '')), 'UTF-8')] = true;
        }

        foreach ($seleccionados as $valor) {
            if (!isset($permitidos[mb_strtolower($valor, 'UTF-8')])) {
                return 'La opcion "' . $valor . '" no existe en el catalogo de ' . $label . '.';
            }
        }

        return null;
    }

    public static function guardarCatalogoDistribuidorOpcion(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarDistribuidoresAtlas($db);
            $tipo = self::strVal($input['tipo'] ?? '');
            $nombre = self::strVal($input['nombre'] ?? '');
            $tablas = [
                'tipo_motos' => 'atlas_catalogo_distribuidor_tipo_moto',
                'canal_venta' => 'atlas_catalogo_distribuidor_canal_venta',
            ];
            if (!isset($tablas[$tipo])) {
                return ['success' => false, 'mensaje' => 'Catalogo no valido.'];
            }
            if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 120) {
                return ['success' => false, 'mensaje' => 'Captura un nombre valido.'];
            }
            $tabla = $tablas[$tipo];
            $db->CRUD("
                INSERT INTO `$tabla` (nombre, activo)
                VALUES (:nombre, 1)
                ON DUPLICATE KEY UPDATE activo = 1
            ", ['nombre' => $nombre]);
            $row = $db->queryOne("SELECT id, nombre, activo FROM `$tabla` WHERE nombre = :nombre LIMIT 1", ['nombre' => $nombre]);
            return ['success' => true, 'mensaje' => 'Opcion agregada.', 'dato' => $row];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo guardar la opcion.', 'error' => $e->getMessage()];
        }
    }

    public static function subirConstanciaFiscalDistribuidor(array $post, array $archivo): array
    {
        try {
            $db = new Database();
            self::asegurarDistribuidoresAtlas($db);

            $id = self::intVal($post['id'] ?? 0);
            if ($id <= 0) {
                return ['success' => false, 'mensaje' => 'Guarda primero el distribuidor para cargar la constancia.'];
            }

            $dist = $db->queryOne("SELECT id FROM atlas_catalogo_distribuidores WHERE id = :id LIMIT 1", ['id' => $id]);
            if (!$dist) {
                return ['success' => false, 'mensaje' => 'No se encontro el distribuidor.'];
            }

            if (empty($archivo) || (int)($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                return ['success' => true, 'mensaje' => 'Distribuidor guardado sin constancia nueva.'];
            }

            $error = (int)($archivo['error'] ?? UPLOAD_ERR_OK);
            if ($error !== UPLOAD_ERR_OK) {
                return ['success' => false, 'mensaje' => 'No se pudo recibir la constancia fiscal.'];
            }

            $size = (int)($archivo['size'] ?? 0);
            if ($size <= 0 || $size > 10 * 1024 * 1024) {
                return ['success' => false, 'mensaje' => 'La constancia fiscal debe pesar maximo 10 MB.'];
            }

            $original = basename((string)($archivo['name'] ?? 'constancia'));
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            $permitidos = ['pdf', 'jpg', 'jpeg', 'png'];
            if (!in_array($ext, $permitidos, true)) {
                return ['success' => false, 'mensaje' => 'La constancia fiscal debe ser PDF, JPG o PNG.'];
            }

            $uploadsPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'UploadsPaths.php';
            if (!function_exists('sparta_uploads_join') && is_file($uploadsPath)) {
                require_once $uploadsPath;
            }

            $dir = function_exists('sparta_uploads_join')
                ? \sparta_uploads_join('atlas', 'distribuidores')
                : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'atlas' . DIRECTORY_SEPARATOR . 'distribuidores';

            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                return ['success' => false, 'mensaje' => 'No se pudo crear la carpeta para constancias fiscales.'];
            }

            $nombreLimpio = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($original, PATHINFO_FILENAME));
            $nombreArchivo = 'dist_' . $id . '_' . date('Ymd_His') . '_' . substr(sha1($original . microtime(true)), 0, 8) . '.' . $ext;
            if ($nombreLimpio !== '') {
                $nombreArchivo = 'dist_' . $id . '_' . date('Ymd_His') . '_' . substr($nombreLimpio, 0, 40) . '.' . $ext;
            }

            $destino = rtrim($dir, DIRECTORY_SEPARATOR . '/\\') . DIRECTORY_SEPARATOR . $nombreArchivo;
            if (!@move_uploaded_file((string)$archivo['tmp_name'], $destino)) {
                return ['success' => false, 'mensaje' => 'No se pudo guardar la constancia fiscal.'];
            }

            $urlRelativa = '/uploads/atlas/distribuidores/' . $nombreArchivo;
            $urlPublica = function_exists('sparta_url_publica_desde_repositorio')
                ? \sparta_url_publica_desde_repositorio($urlRelativa)
                : $urlRelativa;

            $db->CRUD("
                UPDATE atlas_catalogo_distribuidores
                SET constancia_fiscal_url = :url,
                    constancia_fiscal_nombre = :nombre,
                    constancia_fiscal_at = NOW()
                WHERE id = :id
            ", [
                'url' => $urlPublica,
                'nombre' => $original,
                'id' => $id,
            ]);

            return ['success' => true, 'mensaje' => 'Constancia fiscal cargada.', 'url' => $urlPublica];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar la constancia fiscal.', 'error' => $e->getMessage()];
        }
    }

    public static function subirEstadoCuentaDistribuidor(array $post, array $archivo): array
    {
        try {
            $db = new Database();
            self::asegurarDistribuidoresAtlas($db);

            $id = self::intVal($post['id'] ?? 0);
            if ($id <= 0) {
                return ['success' => false, 'mensaje' => 'Guarda primero el distribuidor para cargar el estado de cuenta.'];
            }

            $dist = $db->queryOne("SELECT id FROM atlas_catalogo_distribuidores WHERE id = :id LIMIT 1", ['id' => $id]);
            if (!$dist) {
                return ['success' => false, 'mensaje' => 'No se encontro el distribuidor.'];
            }

            if (empty($archivo) || (int)($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                return ['success' => true, 'mensaje' => 'Distribuidor guardado sin estado de cuenta nuevo.'];
            }

            $error = (int)($archivo['error'] ?? UPLOAD_ERR_OK);
            if ($error !== UPLOAD_ERR_OK) {
                return ['success' => false, 'mensaje' => 'No se pudo recibir el estado de cuenta.'];
            }

            $size = (int)($archivo['size'] ?? 0);
            if ($size <= 0 || $size > 10 * 1024 * 1024) {
                return ['success' => false, 'mensaje' => 'El estado de cuenta debe pesar maximo 10 MB.'];
            }

            $original = basename((string)($archivo['name'] ?? 'estado_cuenta'));
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            $permitidos = ['pdf', 'jpg', 'jpeg', 'png'];
            if (!in_array($ext, $permitidos, true)) {
                return ['success' => false, 'mensaje' => 'El estado de cuenta debe ser PDF, JPG o PNG.'];
            }

            $uploadsPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'UploadsPaths.php';
            if (!function_exists('sparta_uploads_join') && is_file($uploadsPath)) {
                require_once $uploadsPath;
            }

            $dir = function_exists('sparta_uploads_join')
                ? \sparta_uploads_join('atlas', 'distribuidores')
                : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'atlas' . DIRECTORY_SEPARATOR . 'distribuidores';

            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                return ['success' => false, 'mensaje' => 'No se pudo crear la carpeta para estados de cuenta.'];
            }

            $nombreLimpio = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($original, PATHINFO_FILENAME));
            $nombreArchivo = 'estado_cuenta_dist_' . $id . '_' . date('Ymd_His') . '_' . substr(sha1($original . microtime(true)), 0, 8) . '.' . $ext;
            if ($nombreLimpio !== '') {
                $nombreArchivo = 'estado_cuenta_dist_' . $id . '_' . date('Ymd_His') . '_' . substr($nombreLimpio, 0, 40) . '.' . $ext;
            }

            $destino = rtrim($dir, DIRECTORY_SEPARATOR . '/\\') . DIRECTORY_SEPARATOR . $nombreArchivo;
            if (!@move_uploaded_file((string)$archivo['tmp_name'], $destino)) {
                return ['success' => false, 'mensaje' => 'No se pudo guardar el estado de cuenta.'];
            }

            $urlRelativa = '/uploads/atlas/distribuidores/' . $nombreArchivo;
            $urlPublica = function_exists('sparta_url_publica_desde_repositorio')
                ? \sparta_url_publica_desde_repositorio($urlRelativa)
                : $urlRelativa;

            $db->CRUD("
                UPDATE atlas_catalogo_distribuidores
                SET estado_cuenta_url = :url,
                    estado_cuenta_nombre = :nombre,
                    estado_cuenta_at = NOW()
                WHERE id = :id
            ", [
                'url' => $urlPublica,
                'nombre' => $original,
                'id' => $id,
            ]);

            return ['success' => true, 'mensaje' => 'Estado de cuenta cargado.', 'url' => $urlPublica];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar el estado de cuenta.', 'error' => $e->getMessage()];
        }
    }

    public static function guardarClasificacion(array $input): array
    {
        $id = self::intVal($input['id'] ?? 0);
        $datos = [
            'nombre' => self::strVal($input['nombre'] ?? ''),
            'descripcion' => self::nullableStr($input['descripcion'] ?? null),
            'icon_font' => self::nullableStr($input['icon_font'] ?? null),
            'color_hex' => self::normalizarColor($input['color_hex'] ?? null),
            'activo' => self::activoVal($input['activo'] ?? 1),
        ];
        if ($id <= 0) {
            try {
                $db = new Database();
                $row = $db->queryOne("SELECT COALESCE(MAX(orden), 0) + 1 AS siguiente FROM atlas_catalogo_clasificaciones");
                $datos['orden'] = (int)($row['siguiente'] ?? 1);
            } catch (\Throwable $e) {
                $datos['orden'] = null;
            }
        }

        return self::guardarSimple('atlas_catalogo_clasificaciones', $datos, $id, ['nombre'], 'clasificaciÃƒÂ³n');
    }

    public static function guardarOrdenClasificaciones(array $input): array
    {
        $ids = $input['ids'] ?? [];
        if (!is_array($ids) || count($ids) < 1) {
            return ['success' => false, 'mensaje' => 'No hay clasificaciones para ordenar.'];
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static function ($id) {
            return $id > 0;
        })));
        if (!$ids) {
            return ['success' => false, 'mensaje' => 'Orden invÃƒÂ¡lido.'];
        }

        try {
            $db = new Database();
            $db->beginTransaction();
            foreach ($ids as $idx => $id) {
                $db->CRUD(
                    "UPDATE atlas_catalogo_clasificaciones SET orden = :orden WHERE id = :id",
                    ['orden' => $idx + 1, 'id' => $id]
                );
            }
            $db->commit();
            return ['success' => true, 'mensaje' => 'Orden actualizado.'];
        } catch (\Throwable $e) {
            if (isset($db)) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo guardar el orden.', 'error' => $e->getMessage()];
        }
    }

    private static function asegurarTablasCatalogosComerciales(Database $db): void
    {
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_catalogo_dictamen (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                codigo_estatus VARCHAR(60) NULL,
                clave VARCHAR(80) NOT NULL,
                nombre VARCHAR(180) NOT NULL,
                objetivo TEXT NULL,
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                estado_registro VARCHAR(30) NOT NULL DEFAULT 'publicado',
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_dictamen_activo_orden (activo, orden),
                KEY idx_atlas_dictamen_clave (clave)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_dictamen_sub_estatus (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                dictamen_id INT UNSIGNED NOT NULL,
                clave VARCHAR(80) NOT NULL,
                nombre VARCHAR(180) NOT NULL,
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                estado_registro VARCHAR(30) NOT NULL DEFAULT 'publicado',
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_sub_dictamen_orden (dictamen_id, orden),
                KEY idx_atlas_sub_clave (clave)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_catalogo_tipos_gestion (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                clave VARCHAR(80) NOT NULL,
                nombre VARCHAR(180) NOT NULL,
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                estado_registro VARCHAR(30) NOT NULL DEFAULT 'publicado',
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_tipo_gestion_orden (activo, orden),
                KEY idx_atlas_tipo_gestion_clave (clave)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_catalogo_gestion (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                dictamen_id INT UNSIGNED NOT NULL,
                subestatus_id INT UNSIGNED NOT NULL,
                tipo_gestion_id INT UNSIGNED NULL,
                tipo_gestion VARCHAR(150) NULL,
                clave VARCHAR(80) NOT NULL,
                nombre VARCHAR(220) NOT NULL,
                ventana_complementaria VARCHAR(180) NULL,
                campos_adicionales TEXT NULL,
                requiere_fecha TINYINT(1) NOT NULL DEFAULT 0,
                permite_comentario TINYINT(1) NOT NULL DEFAULT 1,
                orden INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                estado_registro VARCHAR(30) NOT NULL DEFAULT 'publicado',
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_gestion_sub_orden (subestatus_id, orden),
                KEY idx_atlas_gestion_dictamen (dictamen_id),
                KEY idx_atlas_gestion_clave (clave)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        self::asegurarColumna($db, 'atlas_catalogo_dictamen', 'codigo_estatus', "VARCHAR(60) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_dictamen', 'clave', "VARCHAR(80) NOT NULL DEFAULT ''");
        self::asegurarColumna($db, 'atlas_catalogo_dictamen', 'nombre', "VARCHAR(180) NOT NULL DEFAULT ''");
        self::asegurarColumna($db, 'atlas_catalogo_dictamen', 'objetivo', "TEXT NULL");
        self::asegurarColumna($db, 'atlas_catalogo_dictamen', 'orden', "INT NOT NULL DEFAULT 1");
        self::asegurarColumna($db, 'atlas_catalogo_dictamen', 'activo', "TINYINT(1) NOT NULL DEFAULT 1");
        self::asegurarColumna($db, 'atlas_catalogo_dictamen', 'estado_registro', "VARCHAR(30) NOT NULL DEFAULT 'publicado'");
        self::asegurarColumna($db, 'atlas_catalogo_dictamen', 'fecha_alta', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
        self::asegurarColumna($db, 'atlas_catalogo_dictamen', 'fecha_actualizacion', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

        self::asegurarColumna($db, 'atlas_dictamen_sub_estatus', 'dictamen_id', "INT UNSIGNED NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_dictamen_sub_estatus', 'clave', "VARCHAR(80) NOT NULL DEFAULT ''");
        self::asegurarColumna($db, 'atlas_dictamen_sub_estatus', 'nombre', "VARCHAR(180) NOT NULL DEFAULT ''");
        self::asegurarColumna($db, 'atlas_dictamen_sub_estatus', 'orden', "INT NOT NULL DEFAULT 1");
        self::asegurarColumna($db, 'atlas_dictamen_sub_estatus', 'activo', "TINYINT(1) NOT NULL DEFAULT 1");
        self::asegurarColumna($db, 'atlas_dictamen_sub_estatus', 'estado_registro', "VARCHAR(30) NOT NULL DEFAULT 'publicado'");
        self::asegurarColumna($db, 'atlas_dictamen_sub_estatus', 'fecha_alta', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
        self::asegurarColumna($db, 'atlas_dictamen_sub_estatus', 'fecha_actualizacion', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

        self::asegurarColumna($db, 'atlas_catalogo_tipos_gestion', 'clave', "VARCHAR(80) NOT NULL DEFAULT ''");
        self::asegurarColumna($db, 'atlas_catalogo_tipos_gestion', 'nombre', "VARCHAR(180) NOT NULL DEFAULT ''");
        self::asegurarColumna($db, 'atlas_catalogo_tipos_gestion', 'orden', "INT NOT NULL DEFAULT 1");
        self::asegurarColumna($db, 'atlas_catalogo_tipos_gestion', 'activo', "TINYINT(1) NOT NULL DEFAULT 1");
        self::asegurarColumna($db, 'atlas_catalogo_tipos_gestion', 'estado_registro', "VARCHAR(30) NOT NULL DEFAULT 'publicado'");
        self::asegurarColumna($db, 'atlas_catalogo_tipos_gestion', 'fecha_alta', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
        self::asegurarColumna($db, 'atlas_catalogo_tipos_gestion', 'fecha_actualizacion', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'dictamen_id', "INT UNSIGNED NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'sub_estatus_id', "INT UNSIGNED NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'subestatus_id', "INT UNSIGNED NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'tipo_gestion_id', "INT UNSIGNED NULL");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'tipo_gestion', "VARCHAR(150) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'clave', "VARCHAR(80) NOT NULL DEFAULT ''");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'nombre', "VARCHAR(220) NOT NULL DEFAULT ''");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'ventana_complementaria', "VARCHAR(180) NULL");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'campos_adicionales', "TEXT NULL");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'requiere_fecha', "TINYINT(1) NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'permite_comentario', "TINYINT(1) NOT NULL DEFAULT 1");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'orden', "INT NOT NULL DEFAULT 1");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'activo', "TINYINT(1) NOT NULL DEFAULT 1");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'estado_registro', "VARCHAR(30) NOT NULL DEFAULT 'publicado'");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'fecha_alta', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
        self::asegurarColumna($db, 'atlas_catalogo_gestion', 'fecha_actualizacion', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

        self::sincronizarTiposGestionDesdeGestiones($db);
        $db->CRUD("
            UPDATE atlas_catalogo_gestion
            SET subestatus_id = sub_estatus_id
            WHERE (subestatus_id IS NULL OR subestatus_id = 0)
              AND COALESCE(sub_estatus_id, 0) > 0
        ");
    }

    private static function asegurarColumna(Database $db, string $tabla, string $columna, string $definicion): void
    {
        $existe = $db->queryOne("SHOW COLUMNS FROM `$tabla` LIKE :columna", ['columna' => $columna]);
        if (!$existe) {
            $db->CRUD("ALTER TABLE `$tabla` ADD COLUMN `$columna` $definicion");
        }
    }

    private static function asegurarDivisionalesPersonaAtlas(Database $db): void
    {
        self::asegurarColumna($db, 'atlas_catalogo_divisionales', 'persona_id', "INT NULL AFTER nombre");
        self::asegurarColumna($db, 'atlas_catalogo_divisionales', 'tipo_asignacion', "VARCHAR(30) NOT NULL DEFAULT 'persona' AFTER persona_id");
        self::asegurarColumna($db, 'atlas_catalogo_divisionales', 'nombre_vacante', "VARCHAR(160) NULL AFTER tipo_asignacion");
        self::asegurarColumna($db, 'atlas_catalogo_divisionales', 'vacante_personal_id', "INT NULL AFTER nombre_vacante");
        self::asegurarColumna($db, 'atlas_catalogo_divisionales', 'fecha_baja', "DATETIME NULL AFTER fecha_actualizacion");
        self::asegurarColumna($db, 'atlas_catalogo_divisionales', 'motivo_baja', "VARCHAR(250) NULL AFTER fecha_baja");

        $db->CRUD("
            UPDATE atlas_catalogo_divisionales
            SET tipo_asignacion = CASE WHEN persona_id IS NULL THEN 'vacante' ELSE 'persona' END,
                nombre_vacante = CASE WHEN persona_id IS NULL THEN COALESCE(NULLIF(nombre_vacante, ''), nombre) ELSE NULL END
            WHERE tipo_asignacion IS NULL
               OR tipo_asignacion = ''
               OR (persona_id IS NULL AND (nombre_vacante IS NULL OR nombre_vacante = ''))
        ");

        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_bitacora_asignacion_divisiones (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                division_id BIGINT NOT NULL,
                divisional_anterior_id BIGINT NULL,
                tipo_anterior VARCHAR(30) NULL,
                persona_anterior_id INT NULL,
                nombre_anterior VARCHAR(180) NULL,
                divisional_nuevo_id BIGINT NULL,
                tipo_nuevo VARCHAR(30) NULL,
                persona_nuevo_id INT NULL,
                nombre_nuevo VARCHAR(180) NULL,
                accion VARCHAR(80) NOT NULL DEFAULT 'cambio_asignacion',
                usuario_id INT NULL,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_bit_division (division_id),
                KEY idx_atlas_bit_fecha (fecha_alta)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_bitacora_catalogo_divisiones (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                division_id BIGINT NOT NULL,
                nombre VARCHAR(180) NOT NULL,
                icon_font VARCHAR(120) NULL,
                color_hex VARCHAR(20) NULL,
                divisional_id BIGINT NULL,
                activo TINYINT(1) NULL,
                accion VARCHAR(80) NOT NULL DEFAULT 'delete',
                motivo VARCHAR(220) NULL,
                payload_json JSON NULL,
                usuario_id INT NULL,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_bit_cat_division (division_id),
                KEY idx_atlas_bit_cat_fecha (fecha_alta)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $indice = $db->queryOne("
            SELECT 1
            FROM information_schema.statistics
            WHERE table_schema = DATABASE()
              AND table_name = 'atlas_catalogo_divisionales'
              AND index_name = 'idx_atlas_divisionales_persona'
            LIMIT 1
        ");
        if (!$indice) {
            $db->CRUD("ALTER TABLE atlas_catalogo_divisionales ADD INDEX idx_atlas_divisionales_persona (persona_id)");
        }

        $indiceVacante = $db->queryOne("
            SELECT 1
            FROM information_schema.statistics
            WHERE table_schema = DATABASE()
              AND table_name = 'atlas_catalogo_divisionales'
              AND index_name = 'idx_atlas_divisionales_vacante_personal'
            LIMIT 1
        ");
        if (!$indiceVacante) {
            $db->CRUD("ALTER TABLE atlas_catalogo_divisionales ADD INDEX idx_atlas_divisionales_vacante_personal (vacante_personal_id)");
        }

        $fk = $db->queryOne("
            SELECT 1
            FROM information_schema.table_constraints
            WHERE constraint_schema = DATABASE()
              AND table_name = 'atlas_catalogo_divisionales'
              AND constraint_name = 'fk_atlas_divisionales_persona'
            LIMIT 1
        ");
        if (!$fk) {
            try {
                $db->CRUD("
                    ALTER TABLE atlas_catalogo_divisionales
                    ADD CONSTRAINT fk_atlas_divisionales_persona
                    FOREIGN KEY (persona_id) REFERENCES persona(id)
                    ON UPDATE CASCADE
                    ON DELETE SET NULL
                ");
            } catch (\Throwable $e) {
                // Si una instancia no permite agregar la FK, la columna e indice quedan disponibles.
            }
        }

        $fkVacante = $db->queryOne("
            SELECT 1
            FROM information_schema.table_constraints
            WHERE constraint_schema = DATABASE()
              AND table_name = 'atlas_catalogo_divisionales'
              AND constraint_name = 'fk_atlas_divisionales_vacante_personal'
            LIMIT 1
        ");
        if (!$fkVacante) {
            try {
                $db->CRUD("
                    ALTER TABLE atlas_catalogo_divisionales
                    ADD CONSTRAINT fk_atlas_divisionales_vacante_personal
                    FOREIGN KEY (vacante_personal_id) REFERENCES vacantes_personal(id)
                    ON UPDATE CASCADE
                    ON DELETE SET NULL
                ");
            } catch (\Throwable $e) {
                // La columna e indice quedan disponibles aunque alguna instancia no permita crear la FK.
            }
        }

        self::sincronizarDivisionalesPersonaAtlas($db);
    }

    private static function asegurarResponsablesPersonaAtlas(Database $db): void
    {
        $tablas = [
            'atlas_catalogo_supervisores' => 'supervisores',
            'atlas_catalogo_asesores' => 'asesores',
        ];

        foreach ($tablas as $tabla => $alias) {
            self::asegurarColumna($db, $tabla, 'persona_id', "INT NULL AFTER nombre");
            self::asegurarColumna($db, $tabla, 'tipo_asignacion', "VARCHAR(30) NOT NULL DEFAULT 'persona' AFTER persona_id");
            self::asegurarColumna($db, $tabla, 'nombre_vacante', "VARCHAR(160) NULL AFTER tipo_asignacion");
            self::asegurarColumna($db, $tabla, 'vacante_personal_id', "INT NULL AFTER nombre_vacante");

            $db->CRUD("
                UPDATE `$tabla`
                SET tipo_asignacion = CASE
                        WHEN UPPER(nombre) LIKE '%VACANTE%' OR UPPER(nombre) LIKE '%NO SE ASIGNA%' THEN 'vacante'
                        ELSE COALESCE(NULLIF(tipo_asignacion, ''), 'persona')
                    END,
                    persona_id = CASE
                        WHEN UPPER(nombre) LIKE '%VACANTE%' OR UPPER(nombre) LIKE '%NO SE ASIGNA%' THEN NULL
                        ELSE persona_id
                    END,
                    nombre_vacante = CASE
                        WHEN UPPER(nombre) LIKE '%VACANTE%' OR UPPER(nombre) LIKE '%NO SE ASIGNA%' THEN COALESCE(NULLIF(nombre_vacante, ''), nombre)
                        ELSE NULL
                    END
                WHERE tipo_asignacion IS NULL
                   OR tipo_asignacion = ''
                   OR UPPER(nombre) LIKE '%VACANTE%'
                   OR UPPER(nombre) LIKE '%NO SE ASIGNA%'
                   OR (tipo_asignacion = 'persona' AND nombre_vacante IS NOT NULL)
            ");

            $indice = $db->queryOne("
                SELECT 1
                FROM information_schema.statistics
                WHERE table_schema = DATABASE()
                  AND table_name = :tabla
                  AND index_name = :indice
                LIMIT 1
            ", ['tabla' => $tabla, 'indice' => 'idx_atlas_' . $alias . '_persona']);
            if (!$indice) {
                $db->CRUD("ALTER TABLE `$tabla` ADD INDEX `idx_atlas_" . $alias . "_persona` (`persona_id`)");
            }

            $indiceVacante = $db->queryOne("
                SELECT 1
                FROM information_schema.statistics
                WHERE table_schema = DATABASE()
                  AND table_name = :tabla
                  AND index_name = :indice
                LIMIT 1
            ", ['tabla' => $tabla, 'indice' => 'idx_atlas_' . $alias . '_vacante_personal']);
            if (!$indiceVacante) {
                $db->CRUD("ALTER TABLE `$tabla` ADD INDEX `idx_atlas_" . $alias . "_vacante_personal` (`vacante_personal_id`)");
            }

            $fk = $db->queryOne("
                SELECT 1
                FROM information_schema.table_constraints
                WHERE constraint_schema = DATABASE()
                  AND table_name = :tabla
                  AND constraint_name = :fk
                LIMIT 1
            ", ['tabla' => $tabla, 'fk' => 'fk_atlas_' . $alias . '_persona']);
            if (!$fk) {
                try {
                    $db->CRUD("
                        ALTER TABLE `$tabla`
                        ADD CONSTRAINT `fk_atlas_" . $alias . "_persona`
                        FOREIGN KEY (`persona_id`) REFERENCES `persona` (`id`)
                        ON UPDATE CASCADE
                        ON DELETE SET NULL
                    ");
                } catch (\Throwable $e) {
                    // La columna e indice quedan disponibles aunque alguna instancia no permita crear la FK.
                }
            }

            $fkVacante = $db->queryOne("
                SELECT 1
                FROM information_schema.table_constraints
                WHERE constraint_schema = DATABASE()
                  AND table_name = :tabla
                  AND constraint_name = :fk
                LIMIT 1
            ", ['tabla' => $tabla, 'fk' => 'fk_atlas_' . $alias . '_vacante_personal']);
            if (!$fkVacante) {
                try {
                    $db->CRUD("
                        ALTER TABLE `$tabla`
                        ADD CONSTRAINT `fk_atlas_" . $alias . "_vacante_personal`
                        FOREIGN KEY (`vacante_personal_id`) REFERENCES `vacantes_personal` (`id`)
                        ON UPDATE CASCADE
                        ON DELETE SET NULL
                    ");
                } catch (\Throwable $e) {
                    // La columna e indice quedan disponibles aunque alguna instancia no permita crear la FK.
                }
            }
        }

        self::sincronizarResponsablesPersonaAtlas($db);
    }

    private static function esAsignacionVacanteAtlas(string $nombre): bool
    {
        $normalizado = self::normalizarNombreAtlas($nombre);
        return str_contains($normalizado, 'VACANTE') || str_contains($normalizado, 'NO SE ASIGNA');
    }

    private static function normalizarNombreAtlas(string $texto): string
    {
        $texto = trim($texto);
        if ($texto === '') {
            return '';
        }
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $texto = strtoupper((string)($ascii !== false ? $ascii : $texto));
        $texto = preg_replace('/[^A-Z0-9 ]+/', ' ', $texto);
        $texto = preg_replace('/\s+/', ' ', (string)$texto);
        return trim((string)$texto);
    }

    private static function scoreNombreAtlas(string $a, string $b): float
    {
        $ta = array_values(array_unique(array_filter(explode(' ', self::normalizarNombreAtlas($a)), static fn($v) => strlen($v) > 1)));
        $tb = array_values(array_unique(array_filter(explode(' ', self::normalizarNombreAtlas($b)), static fn($v) => strlen($v) > 1)));
        if (!$ta || !$tb) {
            return 0.0;
        }
        return count(array_intersect($ta, $tb)) / max(count($ta), count($tb));
    }

    private static function sincronizarDivisionalesPersonaAtlas(Database $db): void
    {
        self::asegurarAccesosAtlas($db);
        $divisionales = $db->queryAll("
            SELECT id, nombre, persona_id
            FROM atlas_catalogo_divisionales
            WHERE activo = 1
        ");
        $usuarios = $db->queryAll("
            SELECT persona_id, nombre
            FROM atlas_acceso_usuarios
            WHERE activo = 1
              AND excluido_operativo = 0
        ");

        foreach ($divisionales as $divisional) {
            if ((int)($divisional['persona_id'] ?? 0) > 0) {
                continue;
            }
            $matches = [];
            foreach ($usuarios as $usuario) {
                if (self::scoreNombreAtlas((string)$divisional['nombre'], (string)$usuario['nombre']) >= 1.0) {
                    $matches[] = $usuario;
                }
            }
            if (count($matches) !== 1) {
                continue;
            }
            $db->CRUD(
                "UPDATE atlas_catalogo_divisionales
                 SET persona_id = :persona_id,
                     tipo_asignacion = 'persona',
                     nombre_vacante = NULL
                 WHERE id = :id",
                ['persona_id' => (int)$matches[0]['persona_id'], 'id' => (int)$divisional['id']]
            );
        }
    }

    private static function sincronizarResponsablesPersonaAtlas(Database $db): void
    {
        $personas = $db->queryAll("
            SELECT id, estatus,
                   TRIM(CONCAT_WS(' ', NULLIF(nombres, ''), NULLIF(segundo_nombre, ''), NULLIF(apellidop, ''), NULLIF(apellidom, ''))) AS nombre
            FROM persona
            WHERE LOWER(TRIM(COALESCE(estatus, ''))) NOT IN ('baja', 'transito de baja')
        ");
        $catalogos = [
            'atlas_catalogo_supervisores',
            'atlas_catalogo_asesores',
        ];

        foreach ($catalogos as $tabla) {
            $rows = $db->queryAll("
                SELECT id, nombre, persona_id, tipo_asignacion
                FROM `$tabla`
                WHERE activo = 1
            ");

            foreach ($rows as $row) {
                $nombre = (string)($row['nombre'] ?? '');
                if ((int)($row['persona_id'] ?? 0) > 0 || self::esAsignacionVacanteAtlas($nombre)) {
                    continue;
                }

                $matches = [];
                foreach ($personas as $persona) {
                    if (self::scoreNombreAtlas($nombre, (string)($persona['nombre'] ?? '')) >= 1.0) {
                        $matches[] = $persona;
                    }
                }
                if (count($matches) !== 1) {
                    continue;
                }

                $db->CRUD("
                    UPDATE `$tabla`
                    SET persona_id = :persona_id,
                        tipo_asignacion = 'persona',
                        nombre_vacante = NULL
                    WHERE id = :id
                ", [
                    'persona_id' => (int)$matches[0]['id'],
                    'id' => (int)$row['id'],
                ]);
            }
        }
    }

    private static function fechaServidorACdmx(?string $fecha): string
    {
        $fecha = trim((string)$fecha);
        if ($fecha === '') {
            return '';
        }
        try {
            return (new \DateTimeImmutable($fecha, new \DateTimeZone('UTC')))
                ->setTimezone(new \DateTimeZone('America/Mexico_City'))
                ->format('d/m/Y H:i');
        } catch (\Throwable $e) {
            return $fecha;
        }
    }

    private static function aplicarFechaActualizacionCdmx(array &$rows): void
    {
        foreach ($rows as &$row) {
            $row['fecha_actualizacion_fmt'] = self::fechaServidorACdmx($row['fecha_actualizacion_raw'] ?? $row['fecha_actualizacion'] ?? null);
        }
        unset($row);
    }

    private static function atlasBucketSql(string $etapaExpr = 'o.etapa'): string
    {
        return "
            CASE
                WHEN {$etapaExpr} IS NULL OR TRIM({$etapaExpr}) = '' THEN 'DATOS SIN ETAPA / DEPURAR'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('SOLICITUD','SOLCITUD','ENGANCHE DIFERIDO') THEN 'DETENIDO: ENGANCHE / PRIMER PAGO'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('POR FIRMAR','FIRMADO') THEN 'DETENIDO: FIRMA / REVISION FIRMA'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('FACTURA','PENDIENTE DE FACTURA') THEN 'DETENIDO: FACTURA'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('POR ENTREGAR') THEN 'DETENIDO: ENTREGA'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('ANALISIS','REVISION','VTT','PREVENCION DE FRAUDE') THEN 'DETENIDO: VALIDACION / RIESGO'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('POR DISPERSAR','DISPERSADO') THEN 'DETENIDO: DISPERSION'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('PENDIENTE DE REEMBOLSO','DEVOLUCION') THEN 'DETENIDO: REEMBOLSO / DEVOLUCION'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('CANCELADO','CANCELADA','ELIMINADO','ELIMINADA','ENTREGADA','ENTREGADO','S2CREDIT') THEN 'NO DETENIDO / TERMINAL O POST-OPERATIVO'
                ELSE CONCAT('REVISAR ETAPA: ', UPPER(TRIM({$etapaExpr})))
            END
        ";
    }

    private static function atlasTipoBucketSql(string $etapaExpr = 'o.etapa'): string
    {
        return "
            CASE
                WHEN {$etapaExpr} IS NULL OR TRIM({$etapaExpr}) = '' THEN 'sin_etapa'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('SOLICITUD','SOLCITUD','ENGANCHE DIFERIDO','POR FIRMAR','FIRMADO','FACTURA','PENDIENTE DE FACTURA','POR ENTREGAR','ANALISIS','REVISION','VTT','PREVENCION DE FRAUDE','POR DISPERSAR','DISPERSADO','PENDIENTE DE REEMBOLSO','DEVOLUCION') THEN 'detenido'
                WHEN UPPER(TRIM({$etapaExpr})) IN ('CANCELADO','CANCELADA','ELIMINADO','ELIMINADA','ENTREGADA','ENTREGADO','S2CREDIT') THEN 'terminal'
                ELSE 'revisar_etapa'
            END
        ";
    }

    private static function metricasMaxiPorSucursales(array $fkSucursales, ?string $inicio = null, ?string $fin = null): array
    {
        $fkSucursales = array_values(array_unique(array_filter(array_map('intval', $fkSucursales), static fn($fk) => $fk > 0)));
        if (!$fkSucursales) {
            return [];
        }

        $metricas = [];
        foreach ($fkSucursales as $fk) {
            $metricas[$fk] = [
                'total_pendientes' => 0,
                'total_revisar_etapa' => 0,
                'cash_detenido_total' => 0.0,
                'cash_terminal_total' => 0.0,
                'cash_avanzado_total' => 0.0,
                'creditos_sin_etapa' => 0,
                'cash_sin_etapa' => 0.0,
                'bucket_resumen' => '',
                'bucket_principal' => 'Sin pipeline operativo',
                'creditos_vendidos' => 0,
                'cash_vendido' => 0.0,
            ];
        }

        try {
            $maxi = new \core\DatabaseMaxiProd();
            $bucketSql = self::atlasBucketSql('etapa');
            $tipoSql = self::atlasTipoBucketSql('etapa');
            foreach (array_chunk($fkSucursales, 800) as $chunkIndex => $chunk) {
                $params = [];
                $placeholders = [];
                foreach ($chunk as $i => $fk) {
                    $key = 'fk' . $chunkIndex . '_' . $i;
                    $placeholders[] = ':' . $key;
                    $params[$key] = $fk;
                }
                $fechaFiltro = '';
                if ($inicio !== null && $fin !== null) {
                    $fechaFiltro = ' AND o.fecha_hora >= :inicio AND o.fecha_hora < :fin';
                    $params['inicio'] = $inicio;
                    $params['fin'] = $fin;
                }

                $rows = $maxi->queryAll("
                    SELECT
                        q.fk_sucursal,
                        q.bucket_actual,
                        q.tipo_bucket_actual,
                        COUNT(*) AS total,
                        COALESCE(SUM(q.monto_financiar), 0) AS cash
                    FROM (
                        SELECT
                            u.fk_sucursal,
                            COALESCE(o.monto_financiar, 0) AS monto_financiar,
                            {$bucketSql} AS bucket_actual,
                            {$tipoSql} AS tipo_bucket_actual
                        FROM oferta o
                        INNER JOIN usuario u
                                ON u.pk_usuario = o.fk_usuario_creacion
                        WHERE o.estatus = 1
                          AND u.fk_sucursal IN (" . implode(',', $placeholders) . ")
                          {$fechaFiltro}
                    ) q
                    GROUP BY q.fk_sucursal, q.bucket_actual, q.tipo_bucket_actual
                ", $params);

                foreach ($rows as $row) {
                    $fk = (int)($row['fk_sucursal'] ?? 0);
                    if (!isset($metricas[$fk])) {
                        continue;
                    }
                    $tipo = (string)($row['tipo_bucket_actual'] ?? '');
                    $bucket = (string)($row['bucket_actual'] ?? 'Sin pipeline operativo');
                    $total = (int)($row['total'] ?? 0);
                    $cash = (float)($row['cash'] ?? 0);
                    $metricas[$fk]['_buckets'][$bucket] = ($metricas[$fk]['_buckets'][$bucket] ?? 0) + $total;
                    if ($tipo === 'detenido') {
                        $metricas[$fk]['total_pendientes'] += $total;
                        $metricas[$fk]['cash_detenido_total'] += $cash;
                    } elseif ($tipo === 'terminal') {
                        $metricas[$fk]['cash_terminal_total'] += $cash;
                        $metricas[$fk]['cash_avanzado_total'] += $cash;
                        $metricas[$fk]['creditos_vendidos'] += $total;
                        $metricas[$fk]['cash_vendido'] += $cash;
                    } elseif ($tipo === 'sin_etapa') {
                        $metricas[$fk]['creditos_sin_etapa'] += $total;
                        $metricas[$fk]['cash_sin_etapa'] += $cash;
                    } elseif ($tipo === 'revisar_etapa') {
                        $metricas[$fk]['total_revisar_etapa'] += $total;
                    }
                }
            }

            foreach ($metricas as &$metrica) {
                $buckets = $metrica['_buckets'] ?? [];
                if ($buckets) {
                    arsort($buckets);
                    $resumen = [];
                    foreach ($buckets as $bucket => $total) {
                        $resumen[] = $bucket . ': ' . $total;
                    }
                    $metrica['bucket_principal'] = (string)array_key_first($buckets);
                    $metrica['bucket_resumen'] = implode(' | ', $resumen);
                }
                unset($metrica['_buckets']);
            }
            unset($metrica);
        } catch (\Throwable $e) {
            error_log('[Atlas][MaxiMetricas] ' . $e->getMessage());
        }

        return $metricas;
    }

    private static function creditosMaxiPorSucursal(int $fkSucursal, int $limit = 500): array
    {
        if ($fkSucursal <= 0) {
            return [];
        }

        try {
            $maxi = new \core\DatabaseMaxiProd();
            $bucketSql = self::atlasBucketSql('o.etapa');
            $tipoSql = self::atlasTipoBucketSql('o.etapa');
            return $maxi->queryAll("
                SELECT
                    o.id_oferta AS credito_id,
                    o.id_oferta AS id_solicitud,
                    o.numero_credito,
                    CONCAT_WS(' ', p.primer_nombre, p.segundo_nombre, p.apellido_paterno, p.apellido_materno) AS usuario,
                    o.modelo_moto,
                    o.marca_moto,
                    o.precio_moto,
                    o.enganche,
                    o.fecha_primer_pago AS fecha_siguiente_seguimiento,
                    DATE_FORMAT(o.fecha_primer_pago, '%d/%m/%Y') AS fecha_siguiente_seguimiento_fmt,
                    o.id_oferta AS oferta_id,
                    {$bucketSql} AS bucket_operativo,
                    {$tipoSql} AS tipo_bucket,
                    COALESCE(o.monto_financiar, 0) AS monto_financiar,
                    'maxi.oferta.monto_financiar' AS fuente_monto
                FROM oferta o
                INNER JOIN usuario u
                        ON u.pk_usuario = o.fk_usuario_creacion
                LEFT JOIN persona p
                       ON p.id_persona = o.fk_persona
                WHERE o.estatus = 1
                  AND u.fk_sucursal = :fk_sucursal
                ORDER BY
                    CASE
                        WHEN {$tipoSql} = 'detenido' THEN 0
                        WHEN {$tipoSql} = 'revisar_etapa' THEN 1
                        ELSE 2
                    END,
                    COALESCE(o.monto_financiar, 0) DESC,
                    o.id_oferta ASC
                LIMIT " . max(1, min(1000, $limit)) . "
            ", ['fk_sucursal' => $fkSucursal]);
        } catch (\Throwable $e) {
            error_log('[Atlas][MaxiCreditosSucursal] ' . $e->getMessage());
            return [];
        }
    }

    public static function getSucursalesAsignadas(): array
    {
        try {
            $db = new Database();
            self::asegurarPresupuestosAtlas($db);
            $presupuestoBase = $db->queryOne("
                SELECT id, anio, mes, nombre_mes,
                       DATE_FORMAT(fecha_alta, '%d/%m/%Y %H:%i') AS fecha_alta_fmt
                FROM atlas_presupuestos_mensuales
                WHERE activo = 1
                ORDER BY anio DESC, mes DESC, id DESC
                LIMIT 1
            ") ?: null;
            $presupuestoBaseId = (int)($presupuestoBase['id'] ?? 0);
            $rows = $db->queryAll("
                SELECT
                    s.fk_sucursal,
                    s.sucursal,
                    s.fecha_alta,
                    DATE_FORMAT(s.fecha_alta, '%d/%m/%Y %H:%i') AS fecha_alta_fmt,
                    CASE
                        WHEN s.fecha_alta IS NOT NULL
                         AND YEAR(s.fecha_alta) = YEAR(CURDATE())
                         AND MONTH(s.fecha_alta) = MONTH(CURDATE())
                        THEN 1 ELSE 0
                    END AS es_nuevo_ingreso,
                    COALESCE(NULLIF(s.direccion_sucursal, ''), 'Sin direccion') AS direccion,
                    s.latitud,
                    s.longitud,
                    COALESCE(tel.numero_telefono, '') AS numero_telefono,
                    '' AS division_nombre,
                    '' AS regional_nombre,
                    COALESCE(cls.nombre, 'Sin clasificacion') AS clasificacion_nombre,
                    COALESCE(gest.gestores_asignados, 'Sin gestor') AS gestores_asignados,
                    COALESCE(gest.total_gestores, 0) AS total_gestores,
                    0 AS total_pendientes,
                    0 AS total_revisar_etapa,
                    0 AS cash_detenido_total,
                    0 AS cash_terminal_total,
                    0 AS cash_avanzado_total,
                    0 AS creditos_sin_etapa,
                    0 AS cash_sin_etapa,
                    'Sin pipeline operativo' AS bucket_principal,
                    '' AS bucket_resumen,
                    CASE WHEN pdet.id IS NULL THEN 0 ELSE 1 END AS tiene_presupuesto,
                    pdet.id AS presupuesto_detalle_id,
                    COALESCE(pdet.meta_creditos, 0) AS presupuesto_meta_creditos,
                    COALESCE(pdet.meta_cash, 0) AS presupuesto_meta_cash
                FROM atlas_catalogo_sucursales s
                LEFT JOIN atlas_asigna_telefono_sucursal tel
                       ON tel.fk_sucursal = s.fk_sucursal
                      AND tel.activo = 1
                      AND tel.es_principal = 1
                LEFT JOIN atlas_catalogo_clasificaciones cls ON cls.id = s.clasificacion_id
                LEFT JOIN atlas_presupuesto_sucursal_detalle pdet
                       ON pdet.fk_sucursal = s.fk_sucursal
                      AND pdet.presupuesto_id = :presupuesto_id
                      AND pdet.activo = 1
                LEFT JOIN (
                    SELECT
                        gs.fk_sucursal,
                        COUNT(*) AS total_gestores,
                        GROUP_CONCAT(
                            TRIM(CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom))
                            ORDER BY gs.es_principal DESC, p.nombres ASC
                            SEPARATOR ', '
                        ) AS gestores_asignados
                    FROM atlas_gestor_sucursales gs
                    INNER JOIN atlas_gestores_operativos go
                            ON go.id = gs.gestor_id
                           AND go.activo = 1
                    INNER JOIN persona p ON p.id = gs.persona_id
                    WHERE gs.activo = 1
                    GROUP BY gs.fk_sucursal
                ) gest ON gest.fk_sucursal = s.fk_sucursal
                WHERE s.activo = 1
                ORDER BY s.sucursal ASC
            ", ['presupuesto_id' => $presupuestoBaseId]);

            $metricasMaxi = self::metricasMaxiPorSucursales(array_column($rows, 'fk_sucursal'));
            foreach ($rows as &$row) {
                $fk = (int)($row['fk_sucursal'] ?? 0);
                if (isset($metricasMaxi[$fk])) {
                    foreach ($metricasMaxi[$fk] as $key => $value) {
                        $row[$key] = $value;
                    }
                }
            }
            unset($row);
            usort($rows, static function ($a, $b) {
                $cashCmp = (float)($b['cash_detenido_total'] ?? 0) <=> (float)($a['cash_detenido_total'] ?? 0);
                if ($cashCmp !== 0) return $cashCmp;
                $pendCmp = (int)($b['total_pendientes'] ?? 0) <=> (int)($a['total_pendientes'] ?? 0);
                if ($pendCmp !== 0) return $pendCmp;
                return strcmp((string)($a['sucursal'] ?? ''), (string)($b['sucursal'] ?? ''));
            });

            return [
                'success' => true,
                'mensaje' => 'Seguimiento obtenido.',
                'datos' => $rows,
                'meta' => [
                    'fuente' => 'sparta',
                    'total_sucursales' => count($rows),
                    'presupuesto_base' => $presupuestoBase,
                    'sucursales_sin_presupuesto' => count(array_filter($rows, static fn($row) => (int)($row['tiene_presupuesto'] ?? 0) === 0)),
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar seguimiento.', 'error' => $e->getMessage(), 'datos' => []];
        }
    }

    public static function getSucursalAsignadaDetalle(int $fkSucursal): array
    {
        if ($fkSucursal <= 0) {
            return ['success' => false, 'mensaje' => 'Sucursal invalida.'];
        }

        try {
            $db = new Database();
            $sucursal = $db->queryOne("
                SELECT
                    s.fk_sucursal,
                    s.sucursal,
                    COALESCE(NULLIF(s.direccion_sucursal, ''), 'Sin direccion') AS direccion,
                    s.latitud,
                    s.longitud,
                    COALESCE(tel.numero_telefono, '') AS numero_telefono,
                    '' AS division_nombre,
                    '' AS regional_nombre
                FROM atlas_catalogo_sucursales s
                LEFT JOIN atlas_asigna_telefono_sucursal tel
                       ON tel.fk_sucursal = s.fk_sucursal
                      AND tel.activo = 1
                      AND tel.es_principal = 1
                WHERE s.fk_sucursal = :fk
                LIMIT 1
            ", ['fk' => $fkSucursal]);

            if (!$sucursal) {
                return ['success' => false, 'mensaje' => 'No se encontro la sucursal.'];
            }

            $gestores = $db->queryAll("
                SELECT
                    gs.id,
                    gs.gestor_id,
                    gs.persona_id,
                    gs.tipo_cobertura,
                    gs.es_principal,
                    p.numero_empleado,
                    p.user_name,
                    TRIM(CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom)) AS gestor_nombre
                FROM atlas_gestor_sucursales gs
                INNER JOIN atlas_gestores_operativos go
                        ON go.id = gs.gestor_id
                       AND go.activo = 1
                INNER JOIN persona p ON p.id = gs.persona_id
                WHERE gs.fk_sucursal = :fk
                  AND gs.activo = 1
                ORDER BY gs.es_principal DESC, gestor_nombre ASC
            ", ['fk' => $fkSucursal]);

            $creditos = self::creditosMaxiPorSucursal($fkSucursal);

            return [
                'success' => true,
                'mensaje' => 'Detalle obtenido.',
                'datos' => [
                    'sucursal' => $sucursal,
                    'gestores' => $gestores,
                    'creditos' => $creditos,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar detalle de sucursal.', 'error' => $e->getMessage()];
        }
    }

    private static function asegurarPresupuestosAtlas(Database $db): void
    {
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_presupuestos_mensuales (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                anio SMALLINT UNSIGNED NOT NULL,
                mes TINYINT UNSIGNED NOT NULL,
                nombre_mes VARCHAR(20) NOT NULL,
                archivo_original VARCHAR(220) NULL,
                total_sucursales INT UNSIGNED NOT NULL DEFAULT 0,
                total_creditos DECIMAL(14,2) NOT NULL DEFAULT 0,
                total_cash DECIMAL(16,2) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_by INT NULL,
                updated_by INT NULL,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_atlas_presupuesto_anio_mes (anio, mes),
                KEY idx_atlas_presupuesto_activo (activo, anio, mes)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_presupuesto_sucursal_detalle (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                presupuesto_id BIGINT UNSIGNED NOT NULL,
                fk_sucursal INT NOT NULL,
                sucursal VARCHAR(180) NULL,
                distribuidor VARCHAR(180) NULL,
                asesor VARCHAR(180) NULL,
                asesor_persona_id INT NULL,
                clasificacion_id BIGINT NULL,
                meta_creditos DECIMAL(14,2) NOT NULL DEFAULT 0,
                meta_cash DECIMAL(16,2) NOT NULL DEFAULT 0,
                comisiona_a_partir_de DECIMAL(14,2) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                updated_by INT NULL,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_atlas_pres_det_mes_sucursal (presupuesto_id, fk_sucursal),
                KEY idx_atlas_pres_det_sucursal (fk_sucursal),
                KEY idx_atlas_pres_det_activo (presupuesto_id, activo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_presupuesto_bitacora (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                presupuesto_id BIGINT UNSIGNED NULL,
                anio SMALLINT UNSIGNED NOT NULL,
                mes TINYINT UNSIGNED NOT NULL,
                evento VARCHAR(60) NOT NULL,
                descripcion VARCHAR(250) NOT NULL,
                sucursal_detalle_id BIGINT UNSIGNED NULL,
                fk_sucursal INT NULL,
                meta_creditos_anterior DECIMAL(14,2) NULL,
                meta_creditos_nueva DECIMAL(14,2) NULL,
                meta_cash_anterior DECIMAL(16,2) NULL,
                meta_cash_nueva DECIMAL(16,2) NULL,
                archivo_original VARCHAR(220) NULL,
                total_sucursales INT UNSIGNED NULL,
                payload_json JSON NULL,
                usuario_id INT NULL,
                fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_pres_bit_presupuesto (presupuesto_id, fecha_evento),
                KEY idx_atlas_pres_bit_anio_mes (anio, mes, fecha_evento),
                KEY idx_atlas_pres_bit_evento (evento)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_presupuesto_sucursal_gestores (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                presupuesto_id BIGINT UNSIGNED NOT NULL,
                sucursal_detalle_id BIGINT UNSIGNED NOT NULL,
                fk_sucursal INT NOT NULL,
                persona_id INT NOT NULL,
                gestor_nombre VARCHAR(260) NOT NULL,
                meta_creditos DECIMAL(14,2) NOT NULL DEFAULT 0,
                meta_cash DECIMAL(16,2) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_by INT NULL,
                updated_by INT NULL,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_atlas_pres_suc_gestor (presupuesto_id, sucursal_detalle_id, persona_id),
                KEY idx_atlas_pres_suc_gestor_persona (presupuesto_id, persona_id, activo),
                KEY idx_atlas_pres_suc_gestor_sucursal (fk_sucursal, activo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        self::asegurarColumna($db, 'atlas_presupuesto_bitacora', 'payload_json', 'JSON NULL');
        self::asegurarColumna($db, 'atlas_presupuesto_bitacora', 'meta_creditos_anterior', 'DECIMAL(14,2) NULL');
        self::asegurarColumna($db, 'atlas_presupuesto_bitacora', 'meta_creditos_nueva', 'DECIMAL(14,2) NULL');
        self::asegurarColumna($db, 'atlas_presupuesto_bitacora', 'meta_cash_anterior', 'DECIMAL(16,2) NULL');
        self::asegurarColumna($db, 'atlas_presupuesto_bitacora', 'meta_cash_nueva', 'DECIMAL(16,2) NULL');
        self::asegurarColumna($db, 'atlas_presupuesto_sucursal_detalle', 'clasificacion_id', 'BIGINT NULL AFTER asesor');
        self::asegurarColumna($db, 'atlas_presupuesto_sucursal_detalle', 'asesor_persona_id', 'INT NULL AFTER asesor');
        self::asegurarColumna($db, 'atlas_presupuesto_sucursal_detalle', 'comisiona_a_partir_de', 'DECIMAL(14,2) NULL AFTER meta_cash');
    }

    private static function registrarBitacoraPresupuesto(Database $db, array $datos): void
    {
        $payload = $datos['payload_json'] ?? null;
        if (is_array($payload)) {
            $payload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $db->CRUD("
            INSERT INTO atlas_presupuesto_bitacora (
                presupuesto_id, anio, mes, evento, descripcion, sucursal_detalle_id, fk_sucursal,
                meta_creditos_anterior, meta_creditos_nueva, meta_cash_anterior, meta_cash_nueva,
                archivo_original, total_sucursales, payload_json, usuario_id, fecha_evento
            ) VALUES (
                :presupuesto_id, :anio, :mes, :evento, :descripcion, :sucursal_detalle_id, :fk_sucursal,
                :meta_creditos_anterior, :meta_creditos_nueva, :meta_cash_anterior, :meta_cash_nueva,
                :archivo_original, :total_sucursales, :payload_json, :usuario_id, NOW()
            )
        ", [
            'presupuesto_id' => $datos['presupuesto_id'] ?? null,
            'anio' => (int)($datos['anio'] ?? date('Y')),
            'mes' => (int)($datos['mes'] ?? date('n')),
            'evento' => (string)($datos['evento'] ?? 'evento'),
            'descripcion' => (string)($datos['descripcion'] ?? 'Movimiento de presupuesto.'),
            'sucursal_detalle_id' => $datos['sucursal_detalle_id'] ?? null,
            'fk_sucursal' => $datos['fk_sucursal'] ?? null,
            'meta_creditos_anterior' => $datos['meta_creditos_anterior'] ?? null,
            'meta_creditos_nueva' => $datos['meta_creditos_nueva'] ?? null,
            'meta_cash_anterior' => $datos['meta_cash_anterior'] ?? null,
            'meta_cash_nueva' => $datos['meta_cash_nueva'] ?? null,
            'archivo_original' => $datos['archivo_original'] ?? null,
            'total_sucursales' => $datos['total_sucursales'] ?? null,
            'payload_json' => $payload,
            'usuario_id' => $datos['usuario_id'] ?? null,
        ]);
    }

    public static function getPresupuestos(int $anio): array
    {
        try {
            $anio = $anio > 2000 ? $anio : (int)date('Y');
            $db = new Database();

            $rows = $db->queryAll("
                SELECT
                    p.*,
                    COALESCE(bit.total_eventos, 0) AS total_eventos_bitacora,
                    COALESCE(bit.total_modificaciones, 0) AS total_modificaciones,
                    DATE_FORMAT(p.fecha_alta, '%d/%m/%Y %H:%i') AS fecha_alta_fmt,
                    DATE_FORMAT(p.fecha_actualizacion, '%d/%m/%Y %H:%i') AS fecha_actualizacion_fmt,
                    DATE_FORMAT(STR_TO_DATE(CONCAT(p.anio, '-', LPAD(p.mes, 2, '0'), '-01'), '%Y-%m-%d'), '%d/%m/%Y') AS fecha_inicio_operacion_fmt
                FROM atlas_presupuestos_mensuales p
                LEFT JOIN (
                    SELECT
                        presupuesto_id,
                        COUNT(*) AS total_eventos,
                        SUM(CASE WHEN evento IN ('modificacion_sucursal', 'alta_sucursal', 'desactivacion_sucursal') THEN 1 ELSE 0 END) AS total_modificaciones
                    FROM atlas_presupuesto_bitacora
                    WHERE anio = :anio_bitacora
                    GROUP BY presupuesto_id
                ) bit ON bit.presupuesto_id = p.id
                WHERE p.anio = :anio
                  AND p.activo = 1
                ORDER BY p.mes ASC
            ", [
                'anio' => $anio,
                'anio_bitacora' => $anio,
            ]);

            $porMes = [];
            foreach ($rows as $row) {
                $row['puede_eliminar'] = self::presupuestoMesEsFuturo((int)$row['anio'], (int)$row['mes']) ? 1 : 0;
                $row['total_sucursales'] = (int)($row['total_sucursales'] ?? 0);
                $row['total_creditos'] = (float)($row['total_creditos'] ?? 0);
                $row['total_cash'] = (float)($row['total_cash'] ?? 0);
                $porMes[(int)$row['mes']] = $row;
            }

            $calendario = [];
            for ($mes = 1; $mes <= 12; $mes++) {
                $calendario[] = [
                    'anio' => $anio,
                    'mes' => $mes,
                    'nombre_mes' => self::nombreMes($mes),
                    'presupuesto' => $porMes[$mes] ?? null,
                    'estado_mes' => self::presupuestoMesEsFuturo($anio, $mes) ? 'futuro' : 'vigente_o_historico',
                ];
            }

            return [
                'success' => true,
                'mensaje' => 'Presupuestos obtenidos.',
                'datos' => [
                    'anio' => $anio,
                    'historial' => array_values($porMes),
                    'calendario' => $calendario,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudieron cargar presupuestos.', 'error' => $e->getMessage(), 'datos' => ['historial' => [], 'calendario' => []]];
        }
    }

    public static function getMinimoAgenciasAsistenciaDia(): int
    {
        try {
            $db = new Database();
            self::asegurarConfiguracionAtlas($db);
            $row = $db->queryOne(
                "SELECT valor FROM atlas_configuracion WHERE clave = 'atlas_asistencias_minimo_agencias_dia' LIMIT 1"
            );
            if (!$row) {
                $db->CRUD(
                    "INSERT INTO atlas_configuracion (clave, valor)
                     VALUES ('atlas_asistencias_minimo_agencias_dia', '1')"
                );
                return 1;
            }

            return max(1, min(50, (int)($row['valor'] ?? 1)));
        } catch (\Throwable $e) {
            error_log('[Atlas asistencias configuracion] ' . $e->getMessage());
            return 1;
        }
    }

    public static function getColaboradoresPresupuestoPeriodo(
        string $fechaInicio,
        string $fechaFin,
        array $filtros = []
    ): array {
        if (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)
            || $fechaFin < $fechaInicio
        ) {
            return [];
        }

        try {
            $db = new Database();
            self::asegurarPresupuestosAtlas($db);
            $periodoInicio = (int)str_replace('-', '', substr($fechaInicio, 0, 7));
            $periodoFin = (int)str_replace('-', '', substr($fechaFin, 0, 7));
            $rows = $db->queryAll("
                SELECT
                    COALESCE(g.persona_id, d.asesor_persona_id) AS persona_id,
                    COALESCE(
                        NULLIF(TRIM(CONCAT_WS(' ', per.nombres, per.segundo_nombre, per.apellidop, per.apellidom)), ''),
                        NULLIF(TRIM(g.gestor_nombre), ''),
                        NULLIF(TRIM(d.asesor), ''),
                        'Sin asignar'
                    ) AS colaborador,
                    COALESCE(per.numero_empleado, '') AS numero_empleado,
                    COALESCE(per.puesto, '') AS puesto,
                    COALESCE(per.area, '') AS area,
                    COALESCE(suc.distribuidor_id, 0) AS distribuidor_id
                FROM atlas_presupuestos_mensuales pm
                INNER JOIN atlas_presupuesto_sucursal_detalle d
                        ON d.presupuesto_id = pm.id
                       AND d.activo = 1
                LEFT JOIN atlas_presupuesto_sucursal_gestores g
                       ON g.presupuesto_id = pm.id
                      AND g.sucursal_detalle_id = d.id
                      AND g.activo = 1
                LEFT JOIN persona per
                       ON per.id = COALESCE(g.persona_id, d.asesor_persona_id)
                LEFT JOIN atlas_catalogo_sucursales suc
                       ON suc.fk_sucursal = d.fk_sucursal
                      AND suc.activo = 1
                WHERE pm.activo = 1
                  AND ((pm.anio * 100) + pm.mes) BETWEEN :periodo_inicio AND :periodo_fin
                  AND (
                      COALESCE(g.persona_id, d.asesor_persona_id, 0) > 0
                      OR COALESCE(NULLIF(TRIM(g.gestor_nombre), ''), NULLIF(TRIM(d.asesor), '')) IS NOT NULL
                  )
                ORDER BY colaborador ASC, persona_id ASC
            ", [
                'periodo_inicio' => $periodoInicio,
                'periodo_fin' => $periodoFin,
            ]) ?: [];

            $gestorId = (int)($filtros['gestor_persona_id'] ?? 0);
            $distribuidorId = (int)($filtros['distribuidor_id'] ?? 0);
            $colaboradores = [];
            foreach ($rows as $index => $row) {
                $personaId = (int)($row['persona_id'] ?? 0);
                if ($gestorId > 0 && $personaId !== $gestorId) {
                    continue;
                }
                if ($distribuidorId > 0 && (int)($row['distribuidor_id'] ?? 0) !== $distribuidorId) {
                    continue;
                }
                $numeroEmpleado = trim((string)($row['numero_empleado'] ?? ''));
                $nombre = trim((string)($row['colaborador'] ?? ''));
                $clave = $personaId > 0
                    ? 'persona:' . $personaId
                    : ($numeroEmpleado !== ''
                        ? 'empleado:' . mb_strtolower($numeroEmpleado, 'UTF-8')
                        : 'nombre:' . mb_strtolower($nombre !== '' ? $nombre : 'sin-asignar-' . $index, 'UTF-8'));
                if (isset($colaboradores[$clave])) {
                    continue;
                }
                $colaboradores[$clave] = [
                    'colaborador_persona_id' => $personaId > 0 ? $personaId : null,
                    'colaborador' => $nombre !== '' ? $nombre : 'Sin asignar',
                    'numero_empleado' => $numeroEmpleado,
                    'puesto' => trim((string)($row['puesto'] ?? '')),
                    'rol' => '',
                    'divisional' => trim((string)($row['area'] ?? '')),
                ];
            }

            return array_values($colaboradores);
        } catch (\Throwable $e) {
            error_log('[Atlas asistencias padron presupuesto] ' . $e->getMessage());
            return [];
        }
    }

    public static function getPresupuestoDetalle(int $id): array
    {
        try {
            $db = new Database();
            self::asegurarPresupuestosAtlas($db);
            $presupuesto = $db->queryOne("
                SELECT
                    p.*,
                    DATE_FORMAT(p.fecha_alta, '%d/%m/%Y %H:%i') AS fecha_alta_fmt,
                    DATE_FORMAT(p.fecha_actualizacion, '%d/%m/%Y %H:%i') AS fecha_actualizacion_fmt
                FROM atlas_presupuestos_mensuales p
                WHERE p.id = :id
                  AND p.activo = 1
                LIMIT 1
            ", ['id' => $id]);
            if (!$presupuesto) {
                return ['success' => false, 'mensaje' => 'No se encontro el presupuesto mensual.'];
            }

            $detalles = $db->queryAll("
                SELECT
                    d.*,
                    d.clasificacion_id AS clasificacion_catalogo_id,
                    COALESCE(cls.nombre, '') AS clasificacion_catalogo,
                    COALESCE(cls.icon_font, '') AS clasificacion_icon_font,
                    COALESCE(cls.color_hex, '') AS clasificacion_color_hex,
                    DATE_FORMAT(d.fecha_actualizacion, '%d/%m/%Y %H:%i') AS fecha_actualizacion_fmt
                FROM atlas_presupuesto_sucursal_detalle d
                LEFT JOIN atlas_catalogo_clasificaciones cls
                       ON cls.id = d.clasificacion_id
                WHERE d.presupuesto_id = :id
                  AND d.activo = 1
                ORDER BY d.sucursal ASC, d.fk_sucursal ASC
            ", ['id' => $id]);

            $asignaciones = $db->queryAll("
                SELECT
                    id,
                    sucursal_detalle_id,
                    persona_id,
                    gestor_nombre,
                    meta_creditos,
                    meta_cash
                FROM atlas_presupuesto_sucursal_gestores
                WHERE presupuesto_id = :id
                  AND activo = 1
                ORDER BY gestor_nombre ASC, persona_id ASC
            ", ['id' => $id]);
            $asignacionesPorDetalle = [];
            foreach ($asignaciones as $asignacion) {
                $detalleId = (int)($asignacion['sucursal_detalle_id'] ?? 0);
                if ($detalleId <= 0) continue;
                $asignacionesPorDetalle[$detalleId][] = $asignacion;
            }

            foreach ($detalles as &$detalle) {
                $detalle['clasificacion_presupuesto'] = '';
                $detalle['clasificacion_id'] = (int)($detalle['clasificacion_catalogo_id'] ?? 0);
                $detalle['clasificacion'] = trim((string)($detalle['clasificacion_catalogo'] ?? '')) !== ''
                    ? $detalle['clasificacion_catalogo']
                    : 'Sin clasificacion';
                $detalleId = (int)($detalle['id'] ?? 0);
                $detalle['asignaciones'] = $asignacionesPorDetalle[$detalleId] ?? [];
                if (!$detalle['asignaciones'] && (int)($detalle['asesor_persona_id'] ?? 0) > 0) {
                    $detalle['asignaciones'] = [[
                        'persona_id' => (int)$detalle['asesor_persona_id'],
                        'gestor_nombre' => $detalle['asesor'] ?? 'Sin responsable',
                        'meta_creditos' => (float)($detalle['meta_creditos'] ?? 0),
                        'meta_cash' => (float)($detalle['meta_cash'] ?? 0),
                        'origen' => 'legado',
                    ]];
                }
                $detalle['total_gestores'] = count($detalle['asignaciones']);
            }
            unset($detalle);

            $sucursalesDisponibles = self::getSucursalesDisponiblesPresupuesto($db, $id);
            $presupuesto['puede_eliminar'] = self::presupuestoMesEsFuturo((int)$presupuesto['anio'], (int)$presupuesto['mes']) ? 1 : 0;

            return [
                'success' => true,
                'mensaje' => 'Detalle obtenido.',
                'datos' => [
                    'presupuesto' => $presupuesto,
                    'detalles' => $detalles,
                    'sucursales_disponibles' => $sucursalesDisponibles,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar el detalle.', 'error' => $e->getMessage()];
        }
    }

    private static function getSucursalesDisponiblesPresupuesto(Database $db, int $presupuestoId): array
    {
        if ($presupuestoId <= 0) {
            return [];
        }

        self::asegurarColumnasPasoSucursal($db);
        self::asegurarResponsablesPersonaAtlas($db);

        return $db->queryAll("
            SELECT
                s.fk_sucursal,
                COALESCE(s.sucursal, '') AS sucursal,
                COALESCE(d.nombre, '') AS distribuidor,
                s.asesor_persona_id,
                COALESCE(NULLIF(TRIM(CONCAT_WS(' ', pase.nombres, pase.segundo_nombre, pase.apellidop, pase.apellidom)), ''), ase.nombre, '') AS asesor,
                s.clasificacion_id,
                COALESCE(cls.nombre, '') AS clasificacion
            FROM atlas_catalogo_sucursales s
            LEFT JOIN atlas_catalogo_distribuidores d ON d.id = s.distribuidor_id
            LEFT JOIN atlas_catalogo_asesores ase ON ase.id = s.asesor_id
            LEFT JOIN persona pase ON pase.id = s.asesor_persona_id
            LEFT JOIN atlas_catalogo_clasificaciones cls ON cls.id = s.clasificacion_id
            LEFT JOIN atlas_presupuesto_sucursal_detalle det
                   ON det.presupuesto_id = :presupuesto_id
                  AND det.fk_sucursal = s.fk_sucursal
                  AND det.activo = 1
            WHERE s.activo = 1
              AND det.id IS NULL
            ORDER BY s.sucursal ASC, s.fk_sucursal ASC
        ", ['presupuesto_id' => $presupuestoId]) ?: [];
    }

    public static function getPresupuestoRanking(int $id, string $periodo = 'mes', int $semana = 1, string $orden = 'cash'): array
    {
        try {
            $db = new Database();
            self::asegurarPresupuestosAtlas($db);

            $presupuesto = $db->queryOne("
                SELECT id, anio, mes, nombre_mes
                FROM atlas_presupuestos_mensuales
                WHERE id = :id
                  AND activo = 1
                LIMIT 1
            ", ['id' => $id]);
            if (!$presupuesto) {
                return ['success' => false, 'mensaje' => 'No se encontro el presupuesto mensual.'];
            }

            $anio = (int)$presupuesto['anio'];
            $mes = (int)$presupuesto['mes'];
            $periodo = $periodo === 'semana' ? 'semana' : 'mes';
            $semana = max(1, min(5, $semana));
            $orden = in_array($orden, ['cash', 'avanzado', 'creditos'], true) ? $orden : 'cash';

            $inicioMes = new \DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $anio, $mes));
            $finMes = $inicioMes->modify('first day of next month');
            $inicio = $inicioMes;
            $fin = $finMes;
            if ($periodo === 'semana') {
                $inicio = $inicioMes->modify('+' . (($semana - 1) * 7) . ' days');
                $fin = $inicio->modify('+7 days');
                if ($fin > $finMes) {
                    $fin = $finMes;
                }
            }

            $params = ['id' => $id];

            if ($orden === 'creditos') {
                $orderSql = "creditos_vendidos DESC, d.meta_creditos DESC, cash_vendido DESC";
            } elseif ($orden === 'avanzado') {
                $orderSql = "cash_vendido DESC, creditos_vendidos DESC, d.meta_cash DESC";
            } else {
                $orderSql = "d.meta_cash DESC, cash_vendido DESC, creditos_vendidos DESC";
            }

            $rows = $db->queryAll("
                SELECT
                    d.fk_sucursal,
                    d.sucursal,
                    d.distribuidor,
                    d.clasificacion_id AS clasificacion_id,
                    COALESCE(cls.nombre, 'Sin clasificacion') AS clasificacion,
                    COALESCE(cls.icon_font, '') AS clasificacion_icon_font,
                    COALESCE(cls.color_hex, '') AS clasificacion_color_hex,
                    d.meta_creditos,
                    d.meta_cash,
                    0 AS creditos_vendidos,
                    0 AS cash_vendido
                FROM atlas_presupuesto_sucursal_detalle d
                LEFT JOIN atlas_catalogo_clasificaciones cls
                       ON cls.id = d.clasificacion_id
                WHERE d.presupuesto_id = :id
                  AND d.activo = 1
                ORDER BY d.meta_cash DESC, d.sucursal ASC
            ", $params);

            $metricasMaxi = self::metricasMaxiPorSucursales(
                array_column($rows, 'fk_sucursal'),
                $inicio->format('Y-m-d H:i:s'),
                $fin->format('Y-m-d H:i:s')
            );

            $totalVendido = 0.0;
            $totalCreditos = 0;
            foreach ($rows as &$row) {
                $fk = (int)($row['fk_sucursal'] ?? 0);
                if (isset($metricasMaxi[$fk])) {
                    $row['creditos_vendidos'] = (int)($metricasMaxi[$fk]['creditos_vendidos'] ?? 0);
                    $row['cash_vendido'] = (float)($metricasMaxi[$fk]['cash_vendido'] ?? 0);
                }
                $metaCash = (float)($row['meta_cash'] ?? 0);
                $cashAvanzado = (float)($row['cash_vendido'] ?? 0);
                $cashDetenido = max($metaCash - $cashAvanzado, 0);
                $row['cash_avanzado'] = $cashAvanzado;
                $row['cash_detenido'] = $cashDetenido;
                $row['porcentaje_avance'] = $metaCash > 0 ? round(($cashAvanzado / $metaCash) * 100, 2) : 0;
                $totalVendido += (float)($row['cash_vendido'] ?? 0);
                $totalCreditos += (int)($row['creditos_vendidos'] ?? 0);
            }
            unset($row);
            usort($rows, static function ($a, $b) use ($orden) {
                if ($orden === 'creditos') {
                    $cmp = (int)($b['creditos_vendidos'] ?? 0) <=> (int)($a['creditos_vendidos'] ?? 0);
                    if ($cmp !== 0) return $cmp;
                } elseif ($orden === 'avanzado') {
                    $cmp = (float)($b['cash_avanzado'] ?? 0) <=> (float)($a['cash_avanzado'] ?? 0);
                    if ($cmp !== 0) return $cmp;
                }
                $cmp = (float)($b['meta_cash'] ?? 0) <=> (float)($a['meta_cash'] ?? 0);
                if ($cmp !== 0) return $cmp;
                return strcmp((string)($a['sucursal'] ?? ''), (string)($b['sucursal'] ?? ''));
            });

            return [
                'success' => true,
                'mensaje' => 'Ranking obtenido.',
                'datos' => [
                    'presupuesto' => $presupuesto,
                    'periodo' => $periodo,
                    'semana' => $periodo === 'semana' ? $semana : null,
                    'inicio' => $inicio->format('Y-m-d H:i:s'),
                    'fin' => $fin->format('Y-m-d H:i:s'),
                    'orden' => $orden,
                    'fuente' => 'Maxi en tiempo real',
                    'vendido_real_disponible' => $totalVendido > 0 || $totalCreditos > 0,
                    'ranking' => $rows,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar el ranking.', 'error' => $e->getMessage()];
        }
    }

    public static function getPresupuestoBitacora(int $id = 0, int $anio = 0): array
    {
        try {
            $db = new Database();
            self::asegurarPresupuestosAtlas($db);
            $anio = $anio > 2000 ? $anio : (int)date('Y');
            $params = [];
            $where = "b.anio = :anio";
            $params['anio'] = $anio;
            $presupuesto = null;

            if ($id > 0) {
                $presupuesto = $db->queryOne("
                    SELECT
                        p.*,
                        DATE_FORMAT(p.fecha_alta, '%d/%m/%Y %H:%i') AS fecha_alta_fmt,
                        DATE_FORMAT(p.fecha_actualizacion, '%d/%m/%Y %H:%i') AS fecha_actualizacion_fmt,
                        DATE_FORMAT(STR_TO_DATE(CONCAT(p.anio, '-', LPAD(p.mes, 2, '0'), '-01'), '%Y-%m-%d'), '%d/%m/%Y') AS fecha_inicio_operacion_fmt
                    FROM atlas_presupuestos_mensuales p
                    WHERE p.id = :id
                    LIMIT 1
                ", ['id' => $id]);
                if (!$presupuesto) {
                    return ['success' => false, 'mensaje' => 'No se encontro el presupuesto.'];
                }
                $where = "b.presupuesto_id = :id";
                $params = ['id' => $id];
                $anio = (int)$presupuesto['anio'];
            }

            $eventos = $db->queryAll("
                SELECT
                    b.*,
                    DATE_FORMAT(b.fecha_evento, '%d/%m/%Y %H:%i') AS fecha_evento_fmt,
                    COALESCE(NULLIF(TRIM(CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom)), ''), CONCAT('Usuario ', b.usuario_id), 'Sistema') AS usuario_nombre
                FROM atlas_presupuesto_bitacora b
                LEFT JOIN persona p ON p.id = b.usuario_id
                WHERE $where
                ORDER BY b.fecha_evento DESC, b.id DESC
                LIMIT 2500
            ", $params) ?: [];

            if ($presupuesto && !$eventos) {
                $eventos[] = [
                    'id' => 0,
                    'presupuesto_id' => $id,
                    'anio' => (int)$presupuesto['anio'],
                    'mes' => (int)$presupuesto['mes'],
                    'evento' => 'carga_inicial',
                    'descripcion' => 'Presupuesto cargado antes de activar la bitacora operativa.',
                    'archivo_original' => $presupuesto['archivo_original'] ?? '',
                    'total_sucursales' => (int)($presupuesto['total_sucursales'] ?? 0),
                    'fecha_evento_fmt' => $presupuesto['fecha_alta_fmt'] ?? '',
                    'usuario_nombre' => 'Sistema',
                ];
            }

            $totalModificaciones = 0;
            $totalEliminaciones = 0;
            $ultimaCarga = null;
            $ultimaEliminacion = null;
            foreach ($eventos as $evento) {
                if (in_array(($evento['evento'] ?? ''), ['modificacion_sucursal', 'alta_sucursal', 'desactivacion_sucursal'], true)) {
                    $totalModificaciones++;
                }
                if (($evento['evento'] ?? '') === 'eliminacion') {
                    $totalEliminaciones++;
                    $ultimaEliminacion = $ultimaEliminacion ?: ($evento['fecha_evento_fmt'] ?? null);
                }
                if (in_array(($evento['evento'] ?? ''), ['carga', 'recarga', 'reajuste_masivo', 'carga_inicial'], true)) {
                    $ultimaCarga = $ultimaCarga ?: ($evento['fecha_evento_fmt'] ?? null);
                }
            }

            return [
                'success' => true,
                'mensaje' => 'Bitacora obtenida.',
                'datos' => [
                    'anio' => $anio,
                    'presupuesto' => $presupuesto,
                    'resumen' => [
                        'total_eventos' => count($eventos),
                        'total_modificaciones' => $totalModificaciones,
                        'total_eliminaciones' => $totalEliminaciones,
                        'ultima_carga' => $ultimaCarga,
                        'ultima_eliminacion' => $ultimaEliminacion,
                        'inicio_operacion' => $presupuesto['fecha_inicio_operacion_fmt'] ?? null,
                    ],
                    'eventos' => $eventos,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar la bitacora de presupuesto.', 'error' => $e->getMessage()];
        }
    }

    private static function asegurarRutasGestoresAtlas(Database $db): void
    {
        self::asegurarColumna($db, 'atlas_rutas_gestores', 'presupuesto_id', "BIGINT UNSIGNED NULL");
        self::asegurarColumna($db, 'atlas_rutas_gestores', 'criterio_prioridad', "VARCHAR(40) NULL");
        self::asegurarColumna($db, 'atlas_ruta_sucursales', 'prioridad_visita', "VARCHAR(20) NULL");
        self::asegurarColumna($db, 'atlas_ruta_sucursales', 'criterio_prioridad_visita', "VARCHAR(40) NULL");
        self::asegurarColumna($db, 'atlas_ruta_sucursales', 'fecha_inicio_visita', "DATE NULL");
        self::asegurarColumna($db, 'atlas_ruta_sucursales', 'fecha_fin_visita', "DATE NULL");
        self::asegurarColumna($db, 'atlas_ruta_sucursales', 'estancia_valor', "INT NULL");
        self::asegurarColumna($db, 'atlas_ruta_sucursales', 'estancia_unidad', "VARCHAR(20) NULL");
    }

    private static function rutaSucursalTieneGestion(Database $db, int $rutaSucursalId): bool
    {
        if ($rutaSucursalId <= 0) {
            return false;
        }
        $row = $db->queryOne("
            SELECT COUNT(g.id) AS total
            FROM atlas_ruta_sucursales rs
            INNER JOIN atlas_rutas_gestores r ON r.id = rs.ruta_id AND r.activo = 1
            INNER JOIN atlas_gestiones_credito g
                    ON g.fk_sucursal = rs.fk_sucursal
                   AND DATE(g.fecha_gestion) BETWEEN COALESCE(r.fecha_inicio, r.fecha_ruta) AND COALESCE(r.fecha_fin, r.fecha_ruta, r.fecha_inicio)
            WHERE rs.id = :id
              AND rs.activo = 1
        ", ['id' => $rutaSucursalId]);

        return (int)($row['total'] ?? 0) > 0;
    }

    private static function rutaGestorTieneGestiones(Database $db, int $rutaId): bool
    {
        if ($rutaId <= 0) {
            return false;
        }
        $row = $db->queryOne("
            SELECT COUNT(g.id) AS total
            FROM atlas_ruta_sucursales rs
            INNER JOIN atlas_rutas_gestores r ON r.id = rs.ruta_id AND r.activo = 1
            INNER JOIN atlas_gestiones_credito g
                    ON g.fk_sucursal = rs.fk_sucursal
                   AND DATE(g.fecha_gestion) BETWEEN COALESCE(r.fecha_inicio, r.fecha_ruta) AND COALESCE(r.fecha_fin, r.fecha_ruta, r.fecha_inicio)
            WHERE rs.ruta_id = :ruta
              AND rs.activo = 1
        ", ['ruta' => $rutaId]);

        return (int)($row['total'] ?? 0) > 0;
    }

    public static function getRutasGestores(): array
    {
        try {
            $db = new Database();
            self::asegurarRutasGestoresAtlas($db);
            $rows = $db->queryAll("
                SELECT
                    r.*,
                    DATE_FORMAT(COALESCE(r.fecha_inicio, r.fecha_ruta), '%d/%m/%Y') AS fecha_inicio_fmt,
                    DATE_FORMAT(COALESCE(r.fecha_fin, r.fecha_ruta), '%d/%m/%Y') AS fecha_fin_fmt,
                    p.nombre_mes AS presupuesto_mes,
                    p.mes AS presupuesto_mes_num,
                    p.anio AS presupuesto_anio,
                    COALESCE(suc.total_sucursales, 0) AS total_sucursales,
                    COALESCE(suc.sucursales_ruta, '') AS sucursales_ruta,
                    0 AS total_creditos,
                    0 AS cash_detenido_operativo,
                    COALESCE(meta.meta_creditos, 0) AS meta_creditos,
                    COALESCE(meta.meta_cash, 0) AS meta_cash
                FROM atlas_rutas_gestores r
                LEFT JOIN atlas_presupuestos_mensuales p ON p.id = r.presupuesto_id
                LEFT JOIN (
                    SELECT rs.ruta_id, COUNT(*) AS total_sucursales, GROUP_CONCAT(cs.sucursal ORDER BY rs.orden_visita ASC SEPARATOR ', ') AS sucursales_ruta
                    FROM atlas_ruta_sucursales rs
                    LEFT JOIN atlas_catalogo_sucursales cs ON cs.fk_sucursal = rs.fk_sucursal
                    WHERE rs.activo = 1
                    GROUP BY rs.ruta_id
                ) suc ON suc.ruta_id = r.id
                LEFT JOIN (
                    SELECT rs.ruta_id,
                           SUM(COALESCE(pdet.meta_creditos, 0)) AS meta_creditos,
                           SUM(COALESCE(pdet.meta_cash, 0)) AS meta_cash
                    FROM atlas_ruta_sucursales rs
                    INNER JOIN atlas_rutas_gestores rg ON rg.id = rs.ruta_id AND rg.activo = 1
                    LEFT JOIN atlas_presupuesto_sucursal_detalle pdet
                           ON pdet.presupuesto_id = rg.presupuesto_id
                          AND pdet.fk_sucursal = rs.fk_sucursal
                          AND pdet.activo = 1
                    WHERE rs.activo = 1
                    GROUP BY rs.ruta_id
                ) meta ON meta.ruta_id = r.id
                WHERE r.activo = 1
                ORDER BY COALESCE(r.fecha_inicio, r.fecha_ruta) DESC, r.id DESC
            ");
            $rutaSucursales = $db->queryAll("SELECT ruta_id, fk_sucursal FROM atlas_ruta_sucursales WHERE activo = 1");
            $sucursalesPorRuta = [];
            $fkMetricas = [];
            foreach ($rutaSucursales as $rs) {
                $rutaId = (int)($rs['ruta_id'] ?? 0);
                $fk = (int)($rs['fk_sucursal'] ?? 0);
                if ($rutaId > 0 && $fk > 0) {
                    $sucursalesPorRuta[$rutaId][] = $fk;
                    $fkMetricas[] = $fk;
                }
            }
            $metricasMaxi = self::metricasMaxiPorSucursales($fkMetricas);
            foreach ($rows as &$row) {
                $rutaId = (int)($row['id'] ?? 0);
                $totalCreditos = 0;
                $cashDetenido = 0.0;
                foreach (($sucursalesPorRuta[$rutaId] ?? []) as $fk) {
                    $metrica = $metricasMaxi[$fk] ?? [];
                    $totalCreditos += (int)($metrica['total_pendientes'] ?? 0);
                    $cashDetenido += (float)($metrica['cash_detenido_total'] ?? 0);
                }
                $row['total_creditos'] = $totalCreditos;
                $row['cash_detenido_operativo'] = $cashDetenido;
            }
            unset($row);

            return ['success' => true, 'datos' => $rows];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudieron obtener rutas.', 'error' => $e->getMessage(), 'datos' => []];
        }
    }

    private static function contextoRutasAtlas(Database $db, int $usuarioId): array
    {
        self::asegurarPermisosSucursalesAtlas($db);
        self::asegurarAccesosAtlas($db);

        $modulos = array_map('intval', (array)($_SESSION['modulos'] ?? []));
        $usuario = null;
        if ($usuarioId > 0) {
            $usuario = $db->queryOne("
                SELECT persona_id, numero_empleado, nombre, puesto, departamento, area, direccion, rol_atlas
                FROM atlas_acceso_usuarios
                WHERE persona_id = :id OR id = :id
                ORDER BY CASE WHEN persona_id = :id THEN 0 WHEN id = :id THEN 1 ELSE 2 END
                LIMIT 1
            ", ['id' => $usuarioId]);
            if (!$usuario) {
                $usuario = $db->queryOne("
                    SELECT
                        id AS persona_id,
                        numero_empleado,
                        TRIM(CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom)) AS nombre,
                        puesto,
                        departamento,
                        area,
                        direccion,
                        NULL AS rol_atlas
                    FROM persona
                    WHERE id = :id
                    LIMIT 1
                ", ['id' => $usuarioId]);
            }
        }

        $puesto = strtoupper(trim((string)($usuario['puesto'] ?? '')));
        $departamento = strtoupper(trim((string)($usuario['departamento'] ?? '')));
        $personaSesionId = self::nullableInt($usuario['persona_id'] ?? null) ?? $usuarioId;
        $rolRutas = self::rolComercialAtlas($departamento, $puesto);
        $esGestor = (bool)preg_match('/\b(GESTOR|ASESOR|EJECUTIVO)\b/u', $puesto);
        $esAdmin = in_array(1, $modulos, true) || in_array(4, $modulos, true) || in_array(137, $modulos, true);
        $tienePermisoNiveles = in_array(self::MODULO_ATLAS_RUTAS_COMBO_GESTOR_NIVELES, $modulos, true);

        return [
            'usuario_id' => $personaSesionId,
            'nombre' => trim((string)($usuario['nombre'] ?? '')),
            'puesto' => (string)($usuario['puesto'] ?? ''),
            'departamento' => (string)($usuario['departamento'] ?? ''),
            'area' => (string)($usuario['area'] ?? ''),
            'direccion' => (string)($usuario['direccion'] ?? ''),
            'rol_atlas' => (string)($usuario['rol_atlas'] ?? ''),
            'rol_rutas' => $rolRutas,
            'es_gestor' => $esGestor,
            'combo_gestor_completo' => ($esAdmin || $tienePermisoNiveles) && !$esGestor,
            'modulo_combo_gestor_niveles' => self::MODULO_ATLAS_RUTAS_COMBO_GESTOR_NIVELES,
        ];
    }

    private static function rolComercialAtlas(string $departamento, string $puesto): string
    {
        if ($departamento === 'DIVISIONAL' && $puesto === 'GERENTE') {
            return 'divisional';
        }
        if ($departamento === 'REGIONAL' && $puesto === 'GERENTE') {
            return 'regional';
        }
        if ($departamento === 'VENTAS' && $puesto === 'SUPERVISOR') {
            return 'supervisor';
        }
        if ($departamento === 'VENTAS' && $puesto === 'ASESOR') {
            return 'asesor';
        }
        if (str_contains($puesto, 'DIVISIONAL') || str_contains($puesto, 'SUBDIRECTOR') || str_contains($puesto, 'DIRECTOR')) {
            return 'divisional';
        }
        if (str_contains($puesto, 'REGIONAL')) {
            return 'regional';
        }
        if (str_contains($puesto, 'SUPERVISOR') || str_contains($puesto, 'COORDINADOR')) {
            return 'supervisor';
        }
        return 'asesor';
    }

    private static function filtrarSucursalesPorContextoRutas(array $sucursales, array $contexto): array
    {
        if (!empty($contexto['combo_gestor_completo'])) {
            return $sucursales;
        }

        $usuarioId = self::nullableInt($contexto['usuario_id'] ?? null);
        if ($usuarioId === null) {
            return [];
        }

        return array_values(array_filter($sucursales, static function ($sucursal) use ($usuarioId) {
            if ((int)($sucursal['asesor_id'] ?? 0) === $usuarioId) {
                return true;
            }
            return (int)($sucursal['supervisor_id'] ?? 0) === $usuarioId;
        }));
    }

    public static function getRutasGestoresCatalogos(int $usuarioId = 0): array
    {
        try {
            $db = new Database();
            self::asegurarColumna($db, 'atlas_catalogo_sucursales', 'estadia_sugerida', "VARCHAR(60) NULL");
            $gestores = $db->queryAll("
                SELECT id, numero_empleado, TRIM(CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom)) AS nombre, correo
                FROM persona
                WHERE estatus = 'Activo'
                ORDER BY nombre
                LIMIT 800
            ");
            $sucursales = $db->queryAll("
                SELECT
                    s.fk_sucursal,
                    s.sucursal,
                    COALESCE(NULLIF(s.direccion_sucursal, ''), TRIM(CONCAT_WS(', ', NULLIF(s.calle, ''), NULLIF(s.numero_exterior, ''), NULLIF(s.colonia, ''), NULLIF(s.municipio, ''), NULLIF(s.estado, '')))) AS direccion,
                    s.latitud,
                    s.longitud,
                    s.estadia_sugerida,
                    s.clasificacion_id,
                    NULL AS divisional_id,
                    NULL AS division_id,
                    NULL AS regional_id,
                    COALESCE(s.supervisor_persona_id, s.supervisor_id) AS supervisor_id,
                    COALESCE(s.asesor_persona_id, s.asesor_id) AS asesor_id,
                    '' AS divisional_nombre,
                    '' AS division_nombre,
                    '' AS regional_nombre,
                    COALESCE(NULLIF(TRIM(CONCAT_WS(' ', psup.nombres, psup.segundo_nombre, psup.apellidop, psup.apellidom)), ''), sup.nombre) AS supervisor_nombre,
                    COALESCE(NULLIF(TRIM(CONCAT_WS(' ', pase.nombres, pase.segundo_nombre, pase.apellidop, pase.apellidom)), ''), ase.nombre) AS asesor_nombre,
                    COALESCE(cls.nombre, '') AS clasificacion_nombre,
                    COALESCE(NULLIF(cls.icon_font, ''), 'fa-solid fa-location-dot') AS clasificacion_icon_font,
                    COALESCE(NULLIF(cls.color_hex, ''), '#2563EB') AS clasificacion_color_hex
                FROM atlas_catalogo_sucursales s
                LEFT JOIN atlas_catalogo_supervisores sup ON sup.id = s.supervisor_id
                LEFT JOIN persona psup ON psup.id = s.supervisor_persona_id
                LEFT JOIN atlas_catalogo_asesores ase ON ase.id = s.asesor_id
                LEFT JOIN persona pase ON pase.id = s.asesor_persona_id
                LEFT JOIN atlas_catalogo_clasificaciones cls ON cls.id = s.clasificacion_id
                WHERE s.activo = 1
                ORDER BY s.sucursal
            ");
            $contexto = self::contextoRutasAtlas($db, $usuarioId);
            $sucursales = self::filtrarSucursalesPorContextoRutas($sucursales, $contexto);
            $horarioOperativo = self::getConfiguracionHorarioOperativoRutas($db);

            return ['success' => true, 'datos' => ['gestores' => $gestores, 'sucursales' => $sucursales, 'creditos' => [], 'contexto' => $contexto, 'horario_operativo' => $horarioOperativo]];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudieron obtener catalogos de rutas.', 'error' => $e->getMessage(), 'datos' => ['gestores' => [], 'sucursales' => [], 'creditos' => [], 'horario_operativo' => ['inicio' => '08:00', 'fin' => '20:00', 'inicio_minutos' => 480, 'fin_minutos' => 1200, 'duracion_minutos' => 720]]];
        }
    }

    public static function getGestoresOperativos(): array
    {
        try {
            $db = new Database();
            $nombrePersonaSql = "TRIM(CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom))";
            $gestores = $db->queryAll("
                SELECT go.*, {$nombrePersonaSql} AS persona_nombre, p.numero_empleado,
                       COUNT(gs.id) AS total_sucursales
                FROM atlas_gestores_operativos go
                LEFT JOIN persona p ON p.id = go.persona_id
                LEFT JOIN atlas_gestor_sucursales gs ON gs.gestor_id = go.id AND gs.activo = 1
                WHERE go.activo = 1
                GROUP BY go.id
                ORDER BY persona_nombre
            ");
            $sucursales = $db->queryAll("
                SELECT gs.*, {$nombrePersonaSql} AS persona_nombre, s.sucursal,
                       COALESCE(NULLIF(s.direccion_sucursal, ''), TRIM(CONCAT_WS(', ', NULLIF(s.calle, ''), NULLIF(s.numero_exterior, ''), NULLIF(s.colonia, ''), NULLIF(s.municipio, ''), NULLIF(s.estado, '')))) AS direccion,
                       0 AS total_creditos_pendientes,
                       0 AS cash_detenido_operativo
                FROM atlas_gestor_sucursales gs
                LEFT JOIN atlas_gestores_operativos go ON go.id = gs.gestor_id
                LEFT JOIN persona p ON p.id = go.persona_id
                LEFT JOIN atlas_catalogo_sucursales s ON s.fk_sucursal = gs.fk_sucursal
                WHERE gs.activo = 1
                ORDER BY persona_nombre, s.sucursal
            ");
            $metricasMaxi = self::metricasMaxiPorSucursales(array_column($sucursales, 'fk_sucursal'));
            foreach ($sucursales as &$sucursal) {
                $fk = (int)($sucursal['fk_sucursal'] ?? 0);
                if (isset($metricasMaxi[$fk])) {
                    $sucursal['total_creditos_pendientes'] = (int)($metricasMaxi[$fk]['total_pendientes'] ?? 0);
                    $sucursal['cash_detenido_operativo'] = (float)($metricasMaxi[$fk]['cash_detenido_total'] ?? 0);
                }
            }
            unset($sucursal);
            return ['success' => true, 'datos' => ['gestores' => $gestores, 'sucursales' => $sucursales]];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudieron obtener los gestores operativos.', 'error' => $e->getMessage(), 'datos' => ['gestores' => [], 'sucursales' => []]];
        }
    }

    private static function validarPublicacionRutaGestor(Database $db, ?string $estatus, ?string $fechaInicio, ?string $fechaFin): array
    {
        $estatusNormalizado = strtolower(trim((string)$estatus));
        if (in_array($estatusNormalizado, ['', 'borrador', 'cancelada'], true)) {
            return ['success' => true];
        }

        $inicio = self::nullableStr($fechaInicio);
        $fin = self::nullableStr($fechaFin) ?: $inicio;
        if (!$inicio || !$fin) {
            return ['success' => false, 'mensaje' => 'Actualiza las fechas de la ruta antes de publicarla.'];
        }
        if ($inicio > $fin) {
            return ['success' => false, 'mensaje' => 'La fecha fin global no puede ser menor a la fecha inicio global.'];
        }

        $tz = new \DateTimeZone('America/Mexico_City');
        $ahora = new \DateTimeImmutable('now', $tz);
        $hoy = $ahora->format('Y-m-d');
        $minutosActuales = ((int)$ahora->format('H') * 60) + (int)$ahora->format('i');
        $horario = self::getConfiguracionHorarioOperativoRutas($db);

        if ($fin < $hoy) {
            return ['success' => false, 'mensaje' => 'No se puede publicar una ruta vencida. Actualiza el rango de fechas.'];
        }
        if ($fin === $hoy && $minutosActuales >= (int)$horario['fin_minutos']) {
            return ['success' => false, 'mensaje' => "Ya paso la ventana operativa de visitas de hoy ({$horario['inicio']} a {$horario['fin']}). Actualiza las fechas antes de publicar."];
        }

        return ['success' => true];
    }

    private static function fechaMinimaOperativaRutaGestor(Database $db): string
    {
        $tz = new \DateTimeZone('America/Mexico_City');
        $ahora = new \DateTimeImmutable('now', $tz);
        $minutosActuales = ((int)$ahora->format('H') * 60) + (int)$ahora->format('i');
        $horario = self::getConfiguracionHorarioOperativoRutas($db);
        if ($minutosActuales >= (int)$horario['fin_minutos']) {
            $ahora = $ahora->modify('+1 day');
        }
        return $ahora->format('Y-m-d');
    }

    private static function validarPresupuestoRutaGestor(Database $db, ?int $presupuestoId, ?string $fechaInicio, ?string $fechaFin): array
    {
        if (!$presupuestoId) {
            return ['success' => false, 'mensaje' => 'Selecciona un presupuesto valido para la ruta.'];
        }
        $inicio = self::nullableStr($fechaInicio);
        $fin = self::nullableStr($fechaFin) ?: $inicio;
        if (!$inicio || !$fin) {
            return ['success' => false, 'mensaje' => 'Captura la fecha inicio y fecha fin de la ruta.'];
        }
        $tz = new \DateTimeZone('America/Mexico_City');
        $fechaInicioObj = \DateTimeImmutable::createFromFormat('!Y-m-d', $inicio, $tz);
        $fechaFinObj = \DateTimeImmutable::createFromFormat('!Y-m-d', $fin, $tz);
        if (!$fechaInicioObj || !$fechaFinObj) {
            return ['success' => false, 'mensaje' => 'Las fechas de la ruta no son validas.'];
        }
        if ($fechaInicioObj->format('Y-m') !== $fechaFinObj->format('Y-m')) {
            return ['success' => false, 'mensaje' => 'La ruta debe pertenecer a un solo mes de presupuesto.'];
        }

        $ahora = new \DateTimeImmutable('now', $tz);
        $actualAnio = (int)$ahora->format('Y');
        $actualMes = (int)$ahora->format('n');
        $siguienteInicio = (new \DateTimeImmutable('first day of next month', $tz))->setTime(0, 0, 0);
        $habilitaSiguiente = $siguienteInicio->modify('-5 days');
        $rutaAnio = (int)$fechaInicioObj->format('Y');
        $rutaMes = (int)$fechaInicioObj->format('n');
        $esActual = $rutaAnio === $actualAnio && $rutaMes === $actualMes;
        $esSiguiente = $rutaAnio === (int)$siguienteInicio->format('Y') && $rutaMes === (int)$siguienteInicio->format('n');
        if (!$esActual && !($esSiguiente && $ahora >= $habilitaSiguiente)) {
            return ['success' => false, 'mensaje' => 'Solo puedes crear rutas sobre el mes actual. El mes siguiente se habilita 5 dias antes si su presupuesto ya esta cargado.'];
        }

        $presupuesto = $db->queryOne("
            SELECT id, anio, mes, nombre_mes
            FROM atlas_presupuestos_mensuales
            WHERE id = :id
              AND activo = 1
            LIMIT 1
        ", ['id' => $presupuestoId]);
        if (!$presupuesto) {
            return ['success' => false, 'mensaje' => 'El presupuesto seleccionado no existe o no esta activo.'];
        }
        if ((int)$presupuesto['anio'] !== $rutaAnio || (int)$presupuesto['mes'] !== $rutaMes) {
            return ['success' => false, 'mensaje' => 'El presupuesto seleccionado no corresponde al mes de la ruta.'];
        }
        return ['success' => true, 'presupuesto' => $presupuesto];
    }

    private static function minutosHoraRuta(?string $hora): int
    {
        $parts = explode(':', (string)($hora ?: '00:00'));
        $h = isset($parts[0]) ? (int)$parts[0] : 0;
        $m = isset($parts[1]) ? (int)$parts[1] : 0;
        return ($h * 60) + $m;
    }

    private static function nullableHoraRuta($hora): ?string
    {
        $raw = trim((string)($hora ?? ''));
        if ($raw === '') return null;
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $raw, $m)) {
            return null;
        }
        return str_pad((string)(int)$m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2] . ':00';
    }

    private static function horaRutaDesdeMinutos(int $minutos): string
    {
        $minutos = max(0, $minutos);
        return str_pad((string)intdiv($minutos, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string)($minutos % 60), 2, '0', STR_PAD_LEFT);
    }

    private static function duracionRutaTexto(int $minutos): string
    {
        $minutos = max(0, $minutos);
        $horas = intdiv($minutos, 60);
        $mins = $minutos % 60;
        if ($horas > 0 && $mins > 0) return "{$horas} h {$mins} min";
        if ($horas > 0) return "{$horas} h";
        return "{$mins} min";
    }

    private static function fechaRutaMensajeTexto(?string $fecha): string
    {
        $raw = trim((string)$fecha);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        return $raw;
    }

    private static function estanciaRutaMinutos(array $visita): int
    {
        $valor = max(1, (int)($visita['estancia_valor'] ?? 45));
        return ($visita['estancia_unidad'] ?? 'minutos') === 'horas' ? $valor * 60 : $valor;
    }

    private static function distanciaRutaKm(?array $a, ?array $b): ?float
    {
        if (!$a || !$b || !isset($a['latitud'], $a['longitud'], $b['latitud'], $b['longitud'])) {
            return null;
        }
        $lat1 = (float)$a['latitud']; $lng1 = (float)$a['longitud'];
        $lat2 = (float)$b['latitud']; $lng2 = (float)$b['longitud'];
        if ($lat1 == 0.0 || $lng1 == 0.0 || $lat2 == 0.0 || $lng2 == 0.0) {
            return null;
        }
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($h)));
    }

    private static function trasladoRutaMinutos(?array $a, ?array $b): int
    {
        $km = self::distanciaRutaKm($a, $b);
        if ($km === null) {
            return 25;
        }
        return max(15, (int)ceil(($km / 28) * 60) + 5);
    }

    private static function validarFactibilidadOperativaRutaGestor(Database $db, array $visitas): array
    {
        if (!$visitas) {
            return ['success' => true];
        }
        $fks = array_values(array_unique(array_filter(array_map(static fn($v) => (int)($v['fk_sucursal'] ?? 0), $visitas))));
        $coords = [];
        if ($fks) {
            $params = [];
            $ph = [];
            foreach ($fks as $i => $fk) {
                $key = 'fk' . $i;
                $ph[] = ':' . $key;
                $params[$key] = $fk;
            }
            $rows = $db->queryAll("
                SELECT fk_sucursal, latitud, longitud
                FROM atlas_catalogo_sucursales
                WHERE fk_sucursal IN (" . implode(',', $ph) . ")
            ", $params);
            foreach ($rows as $row) {
                $coords[(int)$row['fk_sucursal']] = $row;
            }
        }

        $porDia = [];
        foreach ($visitas as $idx => $visita) {
            $dia = (string)($visita['fecha_inicio_visita'] ?? '');
            $visita['_orden'] = $idx + 1;
            $fk = (int)($visita['fk_sucursal'] ?? 0);
            if (isset($coords[$fk])) {
                $visita['latitud'] = $coords[$fk]['latitud'];
                $visita['longitud'] = $coords[$fk]['longitud'];
            }
            $porDia[$dia][] = $visita;
        }

        $horario = self::getConfiguracionHorarioOperativoRutas($db);
        $inicioDia = (int)$horario['inicio_minutos'];
        $finDia = (int)$horario['fin_minutos'];
        $separacion = 10;
        $comida = 60;
        foreach ($porDia as $dia => $lista) {
            usort($lista, static fn($a, $b) => (int)($a['orden_visita'] ?? $a['_orden']) <=> (int)($b['orden_visita'] ?? $b['_orden']));
            $servicio = 0; $traslados = 0; $anterior = null;
            foreach ($lista as $visita) {
                $estancia = self::estanciaRutaMinutos($visita);
                $servicio += $estancia;
                if ($estancia > ($finDia - $inicioDia)) {
                    return ['success' => false, 'mensaje' => "La visita {$visita['_orden']} requiere " . self::duracionRutaTexto($estancia) . " y no cabe en un dia operativo de " . self::duracionRutaTexto($finDia - $inicioDia) . "."];
                }
                if ($anterior !== null) {
                    $traslado = self::trasladoRutaMinutos($anterior, $visita);
                    $traslados += $traslado;
                }
                $anterior = $visita;
            }
            $separaciones = max(0, count($lista) - 1) * $separacion;
            $totalBase = $servicio + $traslados + $separaciones;
            $requiereComida = $totalBase >= (5 * 60);
            $totalRequerido = $totalBase + ($requiereComida ? $comida : 0);
            if ($totalRequerido > ($finDia - $inicioDia)) {
                $diasNecesarios = max(2, (int)ceil($totalRequerido / ($finDia - $inicioDia)));
                $extra = $requiereComida ? ' y comida' : '';
                $diaTexto = self::fechaRutaMensajeTexto((string)$dia);
                return ['success' => false, 'mensaje' => "La ruta del {$diaTexto} requiere aprox. " . self::duracionRutaTexto($totalRequerido) . " (" . count($lista) . " sucursal(es), estadia, traslados, separaciones{$extra}) y el dia operativo solo tiene " . self::duracionRutaTexto($finDia - $inicioDia) . ". Necesitas cambiar forzosamente la Fecha inicio y la Fecha fin para cubrir al menos {$diasNecesarios} dias y repartir las sucursales, o reducir sucursales/estadia."];
            }
        }
        return ['success' => true];
    }

    public static function guardarRutaGestor(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarRutasGestoresAtlas($db);
            $id = self::intVal($input['id'] ?? 0);
            $nombreRuta = self::nullableStr($input['nombre_ruta'] ?? null);
            if ($nombreRuta === null || $nombreRuta === '') {
                return ['success' => false, 'mensaje' => 'Captura el nombre de la ruta.'];
            }
            $gestorId = self::nullableInt($input['gestor_persona_id'] ?? null);
            $gestorNombre = self::nullableStr($input['gestor_nombre'] ?? null);
            if ($gestorId) {
                $p = $db->queryOne("SELECT TRIM(CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom)) AS nombre, numero_empleado FROM persona WHERE id = :id LIMIT 1", ['id' => $gestorId]);
                $gestorNombre = $p['nombre'] ?? $gestorNombre;
            }
            $payload = [
                'gestor_persona_id' => $gestorId,
                'gestor_nombre' => $gestorNombre,
                'fecha_ruta' => self::nullableStr($input['fecha_inicio'] ?? null) ?: date('Y-m-d'),
                'fecha_inicio' => self::nullableStr($input['fecha_inicio'] ?? null),
                'fecha_fin' => self::nullableStr($input['fecha_fin'] ?? null),
                'estatus' => self::nullableStr($input['estatus'] ?? 'borrador') ?: 'borrador',
                'observaciones' => self::nullableStr($input['observaciones'] ?? null),
                'nombre_ruta' => $nombreRuta,
                'tipo_ruta' => self::nullableStr($input['tipo_ruta'] ?? 'campo') ?: 'campo',
                'prioridad' => self::nullableStr($input['prioridad'] ?? 'media') ?: 'media',
                'presupuesto_id' => self::nullableInt($input['presupuesto_id'] ?? null),
                'criterio_prioridad' => self::nullableStr($input['criterio_prioridad'] ?? 'enganches') ?: 'enganches',
            ];
            if (!empty($payload['fecha_inicio']) && !empty($payload['fecha_fin']) && $payload['fecha_inicio'] > $payload['fecha_fin']) {
                return ['success' => false, 'mensaje' => 'La fecha fin global no puede ser menor a la fecha inicio global.'];
            }
            $fechaMinima = self::fechaMinimaOperativaRutaGestor($db);
            if (!empty($payload['fecha_inicio']) && $payload['fecha_inicio'] < $fechaMinima) {
                $horario = self::getConfiguracionHorarioOperativoRutas($db);
                return ['success' => false, 'mensaje' => "La fecha inicio debe respetar la ventana operativa CDMX. Despues de las {$horario['fin']}, la fecha minima es el dia siguiente."];
            }
            $validacionPresupuesto = self::validarPresupuestoRutaGestor($db, $payload['presupuesto_id'], $payload['fecha_inicio'], $payload['fecha_fin'] ?: $payload['fecha_ruta']);
            if (!$validacionPresupuesto['success']) {
                return $validacionPresupuesto;
            }
            $validacionPublicacion = self::validarPublicacionRutaGestor($db, $payload['estatus'], $payload['fecha_inicio'], $payload['fecha_fin'] ?: $payload['fecha_ruta']);
            if (!$validacionPublicacion['success']) {
                return $validacionPublicacion;
            }
            $sucursalesInput = $input['sucursales'] ?? [];
            if (is_string($sucursalesInput)) {
                $decoded = json_decode($sucursalesInput, true);
                $sucursalesInput = is_array($decoded) ? $decoded : [];
            }
            $fkInputRuta = self::nullableInt($input['fk_sucursal'] ?? null);
            if ($id > 0 && (!empty($sucursalesInput) || $fkInputRuta) && self::rutaGestorTieneGestiones($db, $id)) {
                return [
                    'success' => false,
                    'mensaje' => 'No se puede reconstruir esta ruta porque una o mas sucursales ya tienen gestion registrada. Conserva la ruta actual o crea una nueva.',
                ];
            }
            $sucursalesRuta = [];
            $rutaInicio = self::nullableStr($payload['fecha_inicio'] ?? null) ?: self::nullableStr($payload['fecha_ruta'] ?? null);
            $rutaFin = self::nullableStr($payload['fecha_fin'] ?? null) ?: $rutaInicio;
            foreach ((array)$sucursalesInput as $idx => $item) {
                $fkItem = is_array($item) ? self::nullableInt($item['fk_sucursal'] ?? null) : self::nullableInt($item);
                if (!$fkItem || isset($sucursalesRuta[$fkItem])) continue;
                $fechaInicioVisita = is_array($item) ? (self::nullableStr($item['fecha_inicio_visita'] ?? null) ?: $rutaInicio) : $rutaInicio;
                $fechaFinVisita = is_array($item) ? (self::nullableStr($item['fecha_fin_visita'] ?? null) ?: $fechaInicioVisita) : $fechaInicioVisita;
                if ($rutaInicio && $fechaInicioVisita && $fechaInicioVisita < $rutaInicio) {
                    return ['success' => false, 'mensaje' => 'Una visita inicia antes de la fecha global de la ruta.'];
                }
                if ($rutaFin && $fechaFinVisita && $fechaFinVisita > $rutaFin) {
                    return ['success' => false, 'mensaje' => 'Una visita termina despues de la fecha global de la ruta.'];
                }
                if ($fechaInicioVisita && $fechaFinVisita && $fechaInicioVisita > $fechaFinVisita) {
                    return ['success' => false, 'mensaje' => 'Una visita tiene fecha fin menor a su fecha inicio.'];
                }
                if ($fechaInicioVisita && $fechaFinVisita && $fechaInicioVisita !== $fechaFinVisita) {
                    return ['success' => false, 'mensaje' => 'Cada sucursal solo puede programarse por un dia dentro de la ruta. Crea otra ruta si necesita asistir otro dia.'];
                }
                $estanciaValor = is_array($item) ? (self::nullableInt($item['estancia_valor'] ?? null) ?: 45) : 45;
                $estanciaUnidad = is_array($item) ? (self::nullableStr($item['estancia_unidad'] ?? null) ?: 'minutos') : 'minutos';
                if ($estanciaUnidad === 'horas' && $estanciaValor > 5) {
                    return ['success' => false, 'mensaje' => 'Si la estancia es mayor a 5, la unidad debe ser minutos.'];
                }
                $sucursalesRuta[$fkItem] = [
                    'fk_sucursal' => $fkItem,
                    'orden_visita' => is_array($item) ? (self::nullableInt($item['orden_visita'] ?? null) ?: ($idx + 1)) : ($idx + 1),
                    'hora_programada' => is_array($item) ? self::nullableHoraRuta($item['hora_programada'] ?? null) : null,
                    'prioridad_visita' => is_array($item) ? (self::nullableStr($item['prioridad'] ?? null) ?: 'media') : 'media',
                    'criterio_prioridad_visita' => is_array($item) ? (self::nullableStr($item['criterio_prioridad'] ?? null) ?: 'enganches') : 'enganches',
                    'fecha_inicio_visita' => $fechaInicioVisita,
                    'fecha_fin_visita' => $fechaFinVisita,
                    'estancia_valor' => max(1, $estanciaValor),
                    'estancia_unidad' => in_array($estanciaUnidad, ['minutos', 'horas'], true) ? $estanciaUnidad : 'minutos',
                ];
            }
            $fk = self::nullableInt($input['fk_sucursal'] ?? null);
            if (!$sucursalesRuta && $fk) {
                $sucursalesRuta[$fk] = [
                    'fk_sucursal' => $fk,
                    'orden_visita' => 1,
                    'hora_programada' => null,
                    'prioridad_visita' => self::nullableStr($input['prioridad'] ?? null) ?: 'media',
                    'criterio_prioridad_visita' => self::nullableStr($input['criterio_prioridad'] ?? null) ?: 'enganches',
                    'fecha_inicio_visita' => $rutaInicio,
                    'fecha_fin_visita' => $rutaInicio,
                    'estancia_valor' => 45,
                    'estancia_unidad' => 'minutos',
                ];
            }
            if ($sucursalesRuta) {
                $factibilidad = self::validarFactibilidadOperativaRutaGestor($db, array_values($sucursalesRuta));
                if (!$factibilidad['success']) {
                    return $factibilidad;
                }
                if ($id > 0 && self::rutaGestorTieneGestiones($db, $id)) {
                    return [
                        'success' => false,
                        'mensaje' => 'No se puede reconstruir esta ruta porque una o mas sucursales ya tienen gestion registrada. Conserva la ruta actual o crea una nueva.',
                    ];
                }
            }
            if ($id > 0) {
                $payload['id'] = $id;
                $db->CRUD("
                    UPDATE atlas_rutas_gestores
                    SET gestor_persona_id=:gestor_persona_id, gestor_nombre=:gestor_nombre, fecha_ruta=:fecha_ruta,
                        fecha_inicio=:fecha_inicio, fecha_fin=:fecha_fin, estatus=:estatus, observaciones=:observaciones,
                        nombre_ruta=:nombre_ruta, tipo_ruta=:tipo_ruta, prioridad=:prioridad,
                        presupuesto_id=:presupuesto_id, criterio_prioridad=:criterio_prioridad
                    WHERE id=:id
                ", $payload);
            } else {
                $db->CRUD("
                    INSERT INTO atlas_rutas_gestores
                    (gestor_persona_id, gestor_nombre, fecha_ruta, fecha_inicio, fecha_fin, estatus, observaciones, nombre_ruta, tipo_ruta, prioridad, presupuesto_id, criterio_prioridad, activo)
                    VALUES
                    (:gestor_persona_id, :gestor_nombre, :fecha_ruta, :fecha_inicio, :fecha_fin, :estatus, :observaciones, :nombre_ruta, :tipo_ruta, :prioridad, :presupuesto_id, :criterio_prioridad, 1)
                ", $payload);
                $id = $db->lastInsertId();
            }
            if ($sucursalesRuta) {
                $db->CRUD("UPDATE atlas_ruta_sucursales SET activo = 0 WHERE ruta_id = :ruta", ['ruta' => $id]);
                $orden = 1;
                foreach ($sucursalesRuta as $visita) {
                    $db->CRUD("
                        INSERT INTO atlas_ruta_sucursales (
                            ruta_id, fk_sucursal, orden_visita, hora_programada, prioridad_visita,
                            criterio_prioridad_visita, fecha_inicio_visita, fecha_fin_visita,
                            estancia_valor, estancia_unidad, activo
                        )
                        VALUES (
                            :ruta, :fk, :orden, :hora, :prioridad,
                            :criterio, :fecha_inicio, :fecha_fin,
                            :estancia_valor, :estancia_unidad, 1
                        )
                    ", [
                        'ruta' => $id,
                        'fk' => $visita['fk_sucursal'],
                        'orden' => $orden++,
                        'hora' => $visita['hora_programada'],
                        'prioridad' => $visita['prioridad_visita'] ?: 'media',
                        'criterio' => $visita['criterio_prioridad_visita'] ?: 'enganches',
                        'fecha_inicio' => $visita['fecha_inicio_visita'],
                        'fecha_fin' => $visita['fecha_fin_visita'],
                        'estancia_valor' => $visita['estancia_valor'],
                        'estancia_unidad' => $visita['estancia_unidad'],
                    ]);
                }
            }
            return ['success' => true, 'mensaje' => 'Ruta guardada.', 'id' => $id];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo guardar la ruta.', 'error' => $e->getMessage()];
        }
    }

    public static function getRutaGestorDetalle(int $id): array
    {
        try {
            $db = new Database();
            self::asegurarRutasGestoresAtlas($db);
            $ruta = $db->queryOne("
                SELECT r.*,
                       p.anio AS presupuesto_anio,
                       p.mes AS presupuesto_mes_num,
                       p.nombre_mes AS presupuesto_mes
                FROM atlas_rutas_gestores r
                LEFT JOIN atlas_presupuestos_mensuales p ON p.id = r.presupuesto_id
                WHERE r.id = :id
                  AND r.activo = 1
                LIMIT 1
            ", ['id' => $id]);
            if (!$ruta) return ['success' => false, 'mensaje' => 'Ruta no encontrada.'];
            $rutaInicio = self::nullableStr($ruta['fecha_inicio'] ?? null) ?: self::nullableStr($ruta['fecha_ruta'] ?? null);
            $rutaFin = self::nullableStr($ruta['fecha_fin'] ?? null) ?: $rutaInicio;
            $sucursales = $db->queryAll("
                SELECT rs.*, s.sucursal,
                       COALESCE(NULLIF(s.direccion_sucursal, ''), TRIM(CONCAT_WS(', ', NULLIF(s.calle, ''), NULLIF(s.numero_exterior, ''), NULLIF(s.colonia, ''), NULLIF(s.municipio, ''), NULLIF(s.estado, '')))) AS direccion,
                       s.latitud, s.longitud, '' AS division_nombre,
                       COALESCE(tel.numero_telefono, '') AS numero_telefono,
                       COALESCE(pdet.meta_creditos, 0) AS meta_creditos,
                       COALESCE(pdet.meta_cash, 0) AS meta_cash,
                       0 AS total_creditos,
                       COALESCE(gest.total_gestiones, 0) AS total_gestiones,
                       CASE WHEN COALESCE(gest.total_gestiones, 0) > 0 THEN 1 ELSE 0 END AS tiene_gestion
                FROM atlas_ruta_sucursales rs
                LEFT JOIN atlas_catalogo_sucursales s ON s.fk_sucursal = rs.fk_sucursal
                LEFT JOIN atlas_asigna_telefono_sucursal tel
                       ON tel.fk_sucursal = s.fk_sucursal
                      AND tel.activo = 1
                      AND tel.es_principal = 1
                LEFT JOIN atlas_presupuesto_sucursal_detalle pdet
                       ON pdet.presupuesto_id = :presupuesto_id
                      AND pdet.fk_sucursal = rs.fk_sucursal
                      AND pdet.activo = 1
                LEFT JOIN (
                    SELECT fk_sucursal, COUNT(*) AS total_gestiones
                    FROM atlas_gestiones_credito
                    WHERE DATE(fecha_gestion) BETWEEN :inicio AND :fin
                    GROUP BY fk_sucursal
                ) gest ON gest.fk_sucursal = rs.fk_sucursal
                WHERE rs.ruta_id = :id AND rs.activo = 1
                ORDER BY rs.orden_visita ASC, rs.id ASC
            ", ['id' => $id, 'inicio' => $rutaInicio, 'fin' => $rutaFin, 'presupuesto_id' => (int)($ruta['presupuesto_id'] ?? 0)]);            $metricasMaxi = self::metricasMaxiPorSucursales(array_column($sucursales, 'fk_sucursal'));
            $creditos = [];
            foreach ($sucursales as &$sucursalRuta) {
                $fk = (int)($sucursalRuta['fk_sucursal'] ?? 0);
                if (isset($metricasMaxi[$fk])) {
                    $sucursalRuta['total_creditos'] = (int)($metricasMaxi[$fk]['total_pendientes'] ?? 0);
                }
                foreach (self::creditosMaxiPorSucursal($fk, 300) as $creditoMaxi) {
                    if (($creditoMaxi['tipo_bucket'] ?? '') === 'detenido') {
                        $creditoMaxi['fk_sucursal'] = $fk;
                        $creditoMaxi['sucursal'] = $sucursalRuta['sucursal'] ?? '';
                        $creditos[] = $creditoMaxi;
                    }
                }
            }
            unset($sucursalRuta);
            return ['success' => true, 'datos' => ['ruta' => $ruta, 'sucursales' => $sucursales, 'creditos' => $creditos]];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar la ruta.', 'error' => $e->getMessage()];
        }
    }

    public static function getRutaGestorResumenTecnico(int $id): array
    {
        try {
            $db = new Database();
            self::asegurarRutasGestoresAtlas($db);
            $ruta = $db->queryOne("
                SELECT
                    r.*,
                    DATE_FORMAT(COALESCE(r.fecha_inicio, r.fecha_ruta), '%d/%m/%Y') AS fecha_inicio_fmt,
                    DATE_FORMAT(COALESCE(r.fecha_fin, r.fecha_ruta), '%d/%m/%Y') AS fecha_fin_fmt,
                    p.anio AS presupuesto_anio,
                    p.mes AS presupuesto_mes_num,
                    p.nombre_mes AS presupuesto_mes,
                    p.archivo_original AS presupuesto_archivo,
                    p.total_sucursales AS presupuesto_total_sucursales,
                    TRIM(CONCAT_WS(' ', pg.nombres, pg.segundo_nombre, pg.apellidop, pg.apellidom)) AS gestor_persona_nombre,
                    pg.numero_empleado AS gestor_numero_empleado_actual,
                    au.departamento AS gestor_departamento,
                    au.puesto AS gestor_puesto,
                    au.correo AS gestor_correo,
                    au.telefono AS gestor_telefono
                FROM atlas_rutas_gestores r
                LEFT JOIN atlas_presupuestos_mensuales p ON p.id = r.presupuesto_id
                LEFT JOIN persona pg ON pg.id = r.gestor_persona_id
                LEFT JOIN atlas_acceso_usuarios au ON au.persona_id = r.gestor_persona_id AND au.origen = 'comercial_mexico'
                WHERE r.id = :id
                  AND r.activo = 1
                LIMIT 1
            ", ['id' => $id]);
            if (!$ruta) {
                return ['success' => false, 'mensaje' => 'Ruta no encontrada.'];
            }

            $sucursales = $db->queryAll("
                SELECT
                    rs.*,
                    s.id AS sucursal_id,
                    s.sucursal,
                    s.distribuidor_id,
                    d.nombre AS distribuidor,
                    COALESCE(NULLIF(s.direccion_sucursal, ''), TRIM(CONCAT_WS(', ', NULLIF(s.calle, ''), NULLIF(s.numero_exterior, ''), NULLIF(s.colonia, ''), NULLIF(s.municipio, ''), NULLIF(s.estado, '')))) AS direccion,
                    s.estado,
                    s.municipio,
                    s.localidad,
                    s.colonia,
                    s.codigo_postal,
                    s.latitud,
                    s.longitud,
                    '' AS division_nombre,
                    COALESCE(cls.nombre, '') AS clasificacion_nombre,
                    COALESCE(NULLIF(cls.icon_font, ''), 'fa-solid fa-location-dot') AS clasificacion_icon_font,
                    COALESCE(NULLIF(cls.color_hex, ''), '#2563EB') AS clasificacion_color_hex,
                    COALESCE(tel.numero_telefono, '') AS numero_telefono,
                    COALESCE(tel.nombre_contacto, '') AS contacto_telefono,
                    COALESCE(pdet.meta_creditos, 0) AS meta_creditos,
                    COALESCE(pdet.meta_cash, 0) AS meta_cash,
                    0 AS promedio_creditos,
                    '' AS presupuesto_observaciones,
                    0 AS total_creditos,
                    0 AS cash_detenido_operativo
                FROM atlas_ruta_sucursales rs
                LEFT JOIN atlas_catalogo_sucursales s ON s.fk_sucursal = rs.fk_sucursal
                LEFT JOIN atlas_catalogo_distribuidores d ON d.id = s.distribuidor_id
                LEFT JOIN atlas_catalogo_clasificaciones cls ON cls.id = s.clasificacion_id
                LEFT JOIN atlas_asigna_telefono_sucursal tel
                       ON tel.fk_sucursal = s.fk_sucursal
                      AND tel.activo = 1
                      AND tel.es_principal = 1
                LEFT JOIN atlas_presupuesto_sucursal_detalle pdet
                       ON pdet.presupuesto_id = :presupuesto_id
                      AND pdet.fk_sucursal = rs.fk_sucursal
                      AND pdet.activo = 1
                WHERE rs.ruta_id = :id
                  AND rs.activo = 1
                ORDER BY rs.orden_visita ASC, rs.id ASC
            ", ['id' => $id, 'presupuesto_id' => (int)($ruta['presupuesto_id'] ?? 0)]);
            $metricasMaxi = self::metricasMaxiPorSucursales(array_column($sucursales, 'fk_sucursal'));
            $creditos = [];
            foreach ($sucursales as &$sucursalResumen) {
                $fk = (int)($sucursalResumen['fk_sucursal'] ?? 0);
                if (isset($metricasMaxi[$fk])) {
                    $sucursalResumen['total_creditos'] = (int)($metricasMaxi[$fk]['total_pendientes'] ?? 0);
                    $sucursalResumen['cash_detenido_operativo'] = (float)($metricasMaxi[$fk]['cash_detenido_total'] ?? 0);
                }
                foreach (self::creditosMaxiPorSucursal($fk, 300) as $creditoMaxi) {
                    if (($creditoMaxi['tipo_bucket'] ?? '') === 'detenido') {
                        $creditoMaxi['fk_sucursal'] = $fk;
                        $creditoMaxi['sucursal'] = $sucursalResumen['sucursal'] ?? '';
                        $creditoMaxi['bucket_actual'] = $creditoMaxi['bucket_operativo'] ?? '';
                        $creditoMaxi['tipo_bucket_actual'] = $creditoMaxi['tipo_bucket'] ?? '';
                        $creditos[] = $creditoMaxi;
                    }
                }
            }
            unset($sucursalResumen);

            $resumen = [
                'total_sucursales' => count($sucursales),
                'sucursales_con_coordenadas' => 0,
                'sucursales_sin_coordenadas' => 0,
                'sucursales_sin_telefono' => 0,
                'meta_creditos' => 0,
                'meta_cash' => 0.0,
                'creditos_operativos' => count($creditos),
                'cash_operativo' => 0.0,
                'clasificaciones' => [],
                'estados' => [],
            ];
            foreach ($sucursales as $s) {
                $tieneCoords = trim((string)($s['latitud'] ?? '')) !== '' && trim((string)($s['longitud'] ?? '')) !== '';
                $resumen[$tieneCoords ? 'sucursales_con_coordenadas' : 'sucursales_sin_coordenadas']++;
                if (trim((string)($s['numero_telefono'] ?? '')) === '') {
                    $resumen['sucursales_sin_telefono']++;
                }
                $resumen['meta_creditos'] += (int)($s['meta_creditos'] ?? 0);
                $resumen['meta_cash'] += (float)($s['meta_cash'] ?? 0);
                $clas = trim((string)($s['clasificacion_nombre'] ?? 'Sin clasificacion')) ?: 'Sin clasificacion';
                $edo = trim((string)($s['estado'] ?? 'Sin estado')) ?: 'Sin estado';
                $resumen['clasificaciones'][$clas] = ($resumen['clasificaciones'][$clas] ?? 0) + 1;
                $resumen['estados'][$edo] = ($resumen['estados'][$edo] ?? 0) + 1;
            }
            foreach ($creditos as $c) {
                $resumen['cash_operativo'] += (float)($c['monto_financiar'] ?? 0);
            }
            ksort($resumen['clasificaciones']);
            ksort($resumen['estados']);

            return [
                'success' => true,
                'datos' => [
                    'ruta' => $ruta,
                    'sucursales' => $sucursales,
                    'creditos' => $creditos,
                    'resumen' => $resumen,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo generar el resumen tecnico de la ruta.', 'error' => $e->getMessage()];
        }
    }

    public static function guardarGestorOperativo(array $input): array
    {
        try {
            $db = new Database();
            $id = self::intVal($input['id'] ?? 0);
            $personaId = self::intVal($input['persona_id'] ?? 0);
            if ($personaId <= 0) return ['success' => false, 'mensaje' => 'Selecciona una persona.'];
            $existe = $db->queryOne("SELECT id FROM atlas_gestores_operativos WHERE persona_id = :persona_id AND activo = 1 AND id <> :id LIMIT 1", ['persona_id' => $personaId, 'id' => $id]);
            if ($existe) return ['success' => true, 'mensaje' => 'El gestor ya estÃƒÂ¡ activo.', 'id' => (int)$existe['id']];
            if ($id > 0) {
                $db->CRUD("
                    UPDATE atlas_gestores_operativos
                    SET persona_id = :persona_id,
                        tipo_gestor = :tipo_gestor,
                        puede_gestionar_campo = :campo,
                        puede_gestionar_telefonica = :telefonica,
                        capacidad_visitas_dia = :capacidad,
                        activo = 1
                    WHERE id = :id
                ", [
                    'persona_id' => $personaId,
                    'tipo_gestor' => self::nullableStr($input['tipo_gestor'] ?? 'campo') ?: 'campo',
                    'campo' => self::activoVal($input['puede_gestionar_campo'] ?? 1),
                    'telefonica' => self::activoVal($input['puede_gestionar_telefonica'] ?? 1),
                    'capacidad' => max(1, self::intVal($input['capacidad_visitas_dia'] ?? 4)),
                    'id' => $id,
                ]);
                return ['success' => true, 'mensaje' => 'Gestor actualizado.', 'id' => $id];
            }
            $db->CRUD("
                INSERT INTO atlas_gestores_operativos (persona_id, tipo_gestor, puede_gestionar_campo, puede_gestionar_telefonica, capacidad_visitas_dia, activo)
                VALUES (:persona_id, :tipo_gestor, :campo, :telefonica, :capacidad, 1)
            ", [
                'persona_id' => $personaId,
                'tipo_gestor' => self::nullableStr($input['tipo_gestor'] ?? 'campo') ?: 'campo',
                'campo' => self::activoVal($input['puede_gestionar_campo'] ?? 1),
                'telefonica' => self::activoVal($input['puede_gestionar_telefonica'] ?? 1),
                'capacidad' => max(1, self::intVal($input['capacidad_visitas_dia'] ?? 4)),
            ]);
            return ['success' => true, 'mensaje' => 'Gestor habilitado.', 'id' => $db->lastInsertId()];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo habilitar gestor.', 'error' => $e->getMessage()];
        }
    }

    public static function eliminarGestorOperativo(array $input): array
    {
        $id = self::intVal($input['id'] ?? 0);
        if ($id <= 0) {
            return ['success' => false, 'mensaje' => 'Gestor invalido.'];
        }
        try {
            $db = new Database();
            $db->beginTransaction();
            $db->CRUD("UPDATE atlas_gestores_operativos SET activo = 0 WHERE id = :id", ['id' => $id]);
            $db->CRUD("UPDATE atlas_gestor_sucursales SET activo = 0 WHERE gestor_id = :id", ['id' => $id]);
            $db->commit();
            return ['success' => true, 'mensaje' => 'Gestor desactivado. Las rutas historicas se conservan.'];
        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo desactivar gestor.', 'error' => $e->getMessage()];
        }
    }

    public static function guardarGestorSucursal(array $input): array
    {
        try {
            $db = new Database();
            $gestorId = self::intVal($input['gestor_id'] ?? 0);
            $fk = self::intVal($input['fk_sucursal'] ?? 0);
            if ($gestorId <= 0 || $fk <= 0) return ['success' => false, 'mensaje' => 'Selecciona gestor y sucursal.'];
            $gestor = $db->queryOne("SELECT persona_id FROM atlas_gestores_operativos WHERE id = :id AND activo = 1 LIMIT 1", ['id' => $gestorId]);
            if (!$gestor) return ['success' => false, 'mensaje' => 'Gestor no encontrado.'];
            $db->CRUD("
                INSERT INTO atlas_gestor_sucursales (gestor_id, persona_id, fk_sucursal, tipo_cobertura, es_principal, activo)
                VALUES (:gestor_id, :persona_id, :fk_sucursal, :tipo, :principal, 1)
                ON DUPLICATE KEY UPDATE activo = 1, tipo_cobertura = VALUES(tipo_cobertura), es_principal = VALUES(es_principal)
            ", [
                'gestor_id' => $gestorId,
                'persona_id' => (int)$gestor['persona_id'],
                'fk_sucursal' => $fk,
                'tipo' => self::nullableStr($input['tipo_cobertura'] ?? 'principal') ?: 'principal',
                'principal' => self::activoVal($input['es_principal'] ?? 0),
            ]);
            return ['success' => true, 'mensaje' => 'Sucursal asignada al gestor.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo asignar sucursal.', 'error' => $e->getMessage()];
        }
    }

    public static function eliminarGestorSucursal(array $input): array
    {
        try {
            $db = new Database();
            $db->CRUD("UPDATE atlas_gestor_sucursales SET activo = 0 WHERE id = :id", ['id' => self::intVal($input['id'] ?? 0)]);
            return ['success' => true, 'mensaje' => 'Sucursal desvinculada.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo desvincular.', 'error' => $e->getMessage()];
        }
    }

    public static function guardarRutaSucursal(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarRutasGestoresAtlas($db);
            $rutaId = self::intVal($input['ruta_id'] ?? 0);
            $fk = self::intVal($input['fk_sucursal'] ?? 0);
            if ($rutaId <= 0 || $fk <= 0) return ['success' => false, 'mensaje' => 'Selecciona ruta y sucursal.'];
            $ruta = $db->queryOne("SELECT fecha_ruta, fecha_inicio, fecha_fin FROM atlas_rutas_gestores WHERE id = :id AND activo = 1 LIMIT 1", ['id' => $rutaId]) ?: [];
            $rutaInicio = self::nullableStr($ruta['fecha_inicio'] ?? null) ?: self::nullableStr($ruta['fecha_ruta'] ?? null);
            $rutaFin = self::nullableStr($ruta['fecha_fin'] ?? null) ?: $rutaInicio;
            $fechaInicioVisita = self::nullableStr($input['fecha_inicio_visita'] ?? null) ?: $rutaInicio;
            $fechaFinVisita = self::nullableStr($input['fecha_fin_visita'] ?? null) ?: $fechaInicioVisita;
            if ($rutaInicio && $fechaInicioVisita && $fechaInicioVisita < $rutaInicio) {
                return ['success' => false, 'mensaje' => 'La visita inicia antes de la fecha global de la ruta.'];
            }
            if ($rutaFin && $fechaFinVisita && $fechaFinVisita > $rutaFin) {
                return ['success' => false, 'mensaje' => 'La visita termina despues de la fecha global de la ruta.'];
            }
            if ($fechaInicioVisita && $fechaFinVisita && $fechaInicioVisita > $fechaFinVisita) {
                return ['success' => false, 'mensaje' => 'La fecha fin de la visita no puede ser menor a su inicio.'];
            }
            if ($fechaInicioVisita && $fechaFinVisita && $fechaInicioVisita !== $fechaFinVisita) {
                return ['success' => false, 'mensaje' => 'Cada sucursal solo puede programarse por un dia dentro de la ruta. Crea otra ruta si necesita asistir otro dia.'];
            }
            $estanciaValor = max(1, self::intVal($input['estancia_valor'] ?? 45));
            $estanciaUnidad = self::nullableStr($input['estancia_unidad'] ?? null) ?: 'minutos';
            $estanciaUnidad = in_array($estanciaUnidad, ['minutos', 'horas'], true) ? $estanciaUnidad : 'minutos';
            if ($estanciaUnidad === 'horas' && $estanciaValor > 5) {
                return ['success' => false, 'mensaje' => 'Si la estancia es mayor a 5, la unidad debe ser minutos.'];
            }
            $db->CRUD("
                INSERT INTO atlas_ruta_sucursales (
                    ruta_id, fk_sucursal, orden_visita, hora_programada, prioridad_visita,
                    criterio_prioridad_visita, fecha_inicio_visita, fecha_fin_visita,
                    estancia_valor, estancia_unidad, activo
                )
                VALUES (
                    :ruta, :fk, :orden, :hora, :prioridad,
                    :criterio, :fecha_inicio, :fecha_fin,
                    :estancia_valor, :estancia_unidad, 1
                )
            ", [
                'ruta' => $rutaId,
                'fk' => $fk,
                'orden' => max(1, self::intVal($input['orden_visita'] ?? 1)),
                'hora' => self::nullableHoraRuta($input['hora_programada'] ?? null),
                'prioridad' => self::nullableStr($input['prioridad'] ?? null) ?: 'media',
                'criterio' => self::nullableStr($input['criterio_prioridad'] ?? null) ?: 'enganches',
                'fecha_inicio' => $fechaInicioVisita,
                'fecha_fin' => $fechaFinVisita,
                'estancia_valor' => $estanciaValor,
                'estancia_unidad' => $estanciaUnidad,
            ]);
            return ['success' => true, 'mensaje' => 'Sucursal agregada a la ruta.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo agregar sucursal.', 'error' => $e->getMessage()];
        }
    }

    public static function actualizarEstatusRutaGestor(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarRutasGestoresAtlas($db);
            $id = self::intVal($input['id'] ?? 0);
            $estatus = self::nullableStr($input['estatus'] ?? 'borrador') ?: 'borrador';
            $ruta = $db->queryOne("
                SELECT fecha_ruta, fecha_inicio, fecha_fin, estatus
                FROM atlas_rutas_gestores
                WHERE id = :id AND activo = 1
                LIMIT 1
            ", ['id' => $id]);
            if (!$ruta) {
                return ['success' => false, 'mensaje' => 'Ruta no encontrada.'];
            }
            $fechaInicio = self::nullableStr($ruta['fecha_inicio'] ?? null) ?: self::nullableStr($ruta['fecha_ruta'] ?? null);
            $fechaFin = self::nullableStr($ruta['fecha_fin'] ?? null) ?: self::nullableStr($ruta['fecha_ruta'] ?? null) ?: $fechaInicio;
            $validacionPublicacion = self::validarPublicacionRutaGestor($db, $estatus, $fechaInicio, $fechaFin);
            if (!$validacionPublicacion['success']) {
                return $validacionPublicacion;
            }
            $db->CRUD("UPDATE atlas_rutas_gestores SET estatus = :estatus WHERE id = :id", [
                'estatus' => $estatus,
                'id' => $id,
            ]);
            return ['success' => true, 'mensaje' => 'Estatus actualizado.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo actualizar estatus.', 'error' => $e->getMessage()];
        }
    }

    public static function eliminarRutaSucursal(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarRutasGestoresAtlas($db);
            $id = self::intVal($input['id'] ?? 0);
            if (self::rutaSucursalTieneGestion($db, $id)) {
                return [
                    'success' => false,
                    'mensaje' => 'No se puede remover esta sucursal porque ya tiene gestion registrada en la ruta.',
                ];
            }
            $db->CRUD("UPDATE atlas_ruta_sucursales SET activo = 0 WHERE id = :id", ['id' => $id]);
            return ['success' => true, 'mensaje' => 'Sucursal removida de la ruta.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo remover sucursal.', 'error' => $e->getMessage()];
        }
    }

    public static function guardarRutaCredito(array $input): array
    {
        return ['success' => true, 'mensaje' => 'Los crÃƒÂ©ditos se calculan automÃƒÂ¡ticamente por sucursal pendiente operativa.'];
    }

    public static function guardarOrdenRutaSucursales(array $input): array
    {
        $rutaId = self::intVal($input['ruta_id'] ?? 0);
        $idsRaw = is_array($input['ids'] ?? null) ? $input['ids'] : [];
        $ids = array_values(array_filter(array_map('intval', $idsRaw), static fn($id) => $id > 0));
        if ($rutaId <= 0 || !$ids) {
            return ['success' => false, 'mensaje' => 'Orden de ruta invalido.'];
        }

        $db = new Database();
        try {
            $db->beginTransaction();
            foreach ($ids as $idx => $id) {
                $db->CRUD("
                    UPDATE atlas_ruta_sucursales
                    SET orden_visita = :orden
                    WHERE id = :id
                      AND ruta_id = :ruta_id
                      AND activo = 1
                ", [
                    'orden' => $idx + 1,
                    'id' => $id,
                    'ruta_id' => $rutaId,
                ]);
            }
            $db->commit();
            return ['success' => true, 'mensaje' => 'Orden de visita actualizado.'];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo guardar el orden de visita.', 'error' => $e->getMessage()];
        }
    }

    public static function eliminarRutaCredito(array $input): array
    {
        return ['success' => true, 'mensaje' => 'Los creditos de la ruta se calculan automaticamente por sucursal.'];
    }

    public static function analizarReajustePresupuestoMensual(
        int $anio,
        int $mes,
        array $filas,
        int $usuarioId = 0
    ): array
    {
        if ($anio < 2000 || $mes < 1 || $mes > 12) {
            return ['success' => false, 'mensaje' => 'Selecciona un ano y mes validos.'];
        }
        if (!$filas) {
            return ['success' => false, 'mensaje' => 'El Excel no contiene registros.'];
        }

        try {
            $db = new Database();
            self::asegurarPresupuestosAtlas($db);
            self::asegurarColumnasPasoSucursal($db);
            self::asegurarDistribuidoresAtlas($db);
            $fksAnalizados = array_values(array_unique(array_filter(
                array_map(static fn(array $fila): int => (int)($fila['fk_sucursal'] ?? 0), $filas),
                static fn(int $fkSucursal): bool => $fkSucursal > 0
            )));
            $sincronizacionCatalogos = self::sincronizarCatalogosDesdePresupuestos(
                $db,
                $usuarioId,
                $fksAnalizados
            );
            self::asegurarResponsablesPersonaAtlas($db);
            $presupuesto = $db->queryOne("
                SELECT *
                FROM atlas_presupuestos_mensuales
                WHERE anio = :anio
                  AND mes = :mes
                  AND activo = 1
                LIMIT 1
            ", ['anio' => $anio, 'mes' => $mes]);
            $presupuestoId = (int)($presupuesto['id'] ?? 0);

            $detallesActuales = $presupuestoId > 0
                ? ($db->queryAll("
                    SELECT
                        d.*,
                        COALESCE(cls.nombre, '') AS clasificacion
                    FROM atlas_presupuesto_sucursal_detalle d
                    LEFT JOIN atlas_catalogo_clasificaciones cls ON cls.id = d.clasificacion_id
                    WHERE d.presupuesto_id = :presupuesto_id
                      AND d.activo = 1
                    ORDER BY d.fk_sucursal ASC
                ", ['presupuesto_id' => $presupuestoId]) ?: [])
                : [];
            $actualesPorFk = [];
            foreach ($detallesActuales as $detalleActual) {
                $fkActual = (int)($detalleActual['fk_sucursal'] ?? 0);
                if ($fkActual > 0) {
                    $actualesPorFk[$fkActual] = $detalleActual;
                }
            }

            $sucursalesEsperadas = self::getSucursalesTemplatePresupuestoDesdeDb($db);
            if (!$sucursalesEsperadas) {
                return [
                    'success' => false,
                    'mensaje' => 'No se pudo consultar el catalogo de sucursales para preparar el comparativo.',
                ];
            }
            $esperadasPorFk = [];
            foreach ($sucursalesEsperadas as $sucursalEsperada) {
                $fkEsperada = (int)($sucursalEsperada['fk_sucursal'] ?? 0);
                if ($fkEsperada > 0) {
                    $esperadasPorFk[$fkEsperada] = $sucursalEsperada;
                }
            }
            $catalogoPorFk = self::getSucursalesCatalogoPresupuestoPorFk($db);
            $catalogosExcel = self::getRegistrosCatalogoExcelPorFks(
                $db,
                $fksAnalizados,
                $sincronizacionCatalogos
            );
            $sucursalesObligatorias = $presupuestoId > 0
                ? $actualesPorFk
                : $esperadasPorFk;

            $filasUnicas = [];
            $duplicadas = [];
            $extras = [];
            $omitidasInvalidas = 0;
            $filasInvalidas = [];
            foreach ($filas as $indice => $fila) {
                $excelRow = (int)($fila['_excel_row'] ?? ($indice + 2));
                $fkSucursal = (int)($fila['fk_sucursal'] ?? 0);
                if ($fkSucursal <= 0) {
                    $omitidasInvalidas++;
                    $filasInvalidas[] = [
                        'fila' => $excelRow,
                        'pk_sucursal' => self::strVal($fila['fk_sucursal'] ?? ''),
                    ];
                    continue;
                }
                if (isset($filasUnicas[$fkSucursal])) {
                    $duplicadas[] = [
                        'fila' => $excelRow,
                        'fk_sucursal' => $fkSucursal,
                        'sucursal' => self::strVal($fila['sucursal'] ?? ''),
                    ];
                }
                if (!isset($esperadasPorFk[$fkSucursal])) {
                    $catalogoSucursal = $catalogoPorFk[$fkSucursal] ?? null;
                    $extras[] = [
                        'fila' => $excelRow,
                        'fk_sucursal' => $fkSucursal,
                        'sucursal' => self::strVal($fila['sucursal'] ?? ''),
                        'distribuidor' => self::strVal($fila['distribuidor'] ?? ''),
                        'motivo' => $catalogoSucursal
                            ? 'sucursal_inactiva'
                            : 'alta_presupuesto',
                    ];
                }
                $filasUnicas[$fkSucursal] = $fila;
            }
            ksort($filasUnicas, SORT_NUMERIC);

            $faltantesPorFk = [];
            foreach ($sucursalesObligatorias as $fkEsperada => $sucursalEsperada) {
                if (!isset($filasUnicas[$fkEsperada])) {
                    $faltantesPorFk[$fkEsperada] = [
                        'fk_sucursal' => $fkEsperada,
                        'sucursal' => self::strVal($sucursalEsperada['sucursal'] ?? ''),
                        'distribuidor' => self::strVal($sucursalEsperada['distribuidor'] ?? ''),
                        'meta_creditos' => self::decimalPresupuesto($sucursalEsperada['meta_creditos'] ?? 0),
                        'meta_cash' => self::decimalPresupuesto($sucursalEsperada['meta_cash'] ?? 0),
                        'presupuesto_base' => self::nullableDecimalPresupuesto($sucursalEsperada['comisiona_a_partir_de'] ?? null),
                    ];
                }
            }
            $faltantes = array_values($faltantesPorFk);
            $distribuidoresCatalogoPendientes = [];
            foreach ($extras as $extra) {
                if (($extra['motivo'] ?? '') !== 'alta_presupuesto') {
                    continue;
                }
                $catalogosExcel['sucursales'][] = [
                    'id' => null,
                    'fk_sucursal' => (int)($extra['fk_sucursal'] ?? 0),
                    'sucursal' => self::strVal($extra['sucursal'] ?? ''),
                    'distribuidor_id' => null,
                    'distribuidor' => self::strVal($extra['distribuidor'] ?? ''),
                    'estado' => 'pendiente_confirmacion',
                    'fecha_registro' => null,
                ];

                $nombreDistribuidor = self::strVal($extra['distribuidor'] ?? '');
                if ($nombreDistribuidor === '') {
                    continue;
                }
                $distribuidorExistente = self::getDistribuidorPresupuestoPorNombre($db, $nombreDistribuidor);
                if ($distribuidorExistente) {
                    continue;
                }
                $claveDistribuidor = self::normalizarNombreCatalogoParaComparar($nombreDistribuidor);
                $distribuidoresCatalogoPendientes[$claveDistribuidor] = [
                    'id' => null,
                    'distribuidor' => $nombreDistribuidor,
                    'estado' => 'pendiente_confirmacion',
                    'fecha_registro' => null,
                ];
            }
            if ($distribuidoresCatalogoPendientes) {
                $catalogosExcel['distribuidores'] = array_merge(
                    $catalogosExcel['distribuidores'],
                    array_values($distribuidoresCatalogoPendientes)
                );
            }
            $clasificacionesPorNombre = self::getClasificacionesAtlasPorNombre($db);
            $personasPorNombre = self::getPersonasPresupuestoPorNombre($db);
            $erroresAsignacion = [];
            $erroresClasificacion = [];
            $erroresPresupuesto = [];
            $erroresOperacion = [];
            $erroresCatalogoNuevas = [];
            $comparativo = [];
            $objetivoHuella = [];
            $sinCambios = 0;
            $reasignaciones = 0;
            $ajustesPresupuesto = 0;
            $ajustesClasificacion = 0;
            $ajustesDatosSucursal = 0;
            $altas = 0;
            $bajas = 0;
            $creditosRetirados = 0.0;
            $cashRetirado = 0.0;
            $totalesAntes = [
                'sucursales' => count($actualesPorFk),
                'creditos' => 0.0,
                'cash' => 0.0,
            ];
            foreach ($actualesPorFk as $detalleActual) {
                $totalesAntes['creditos'] += self::decimalPresupuesto($detalleActual['meta_creditos'] ?? 0);
                $totalesAntes['cash'] += self::decimalPresupuesto($detalleActual['meta_cash'] ?? 0);
            }
            $totalesDespues = [
                'sucursales' => count($filasUnicas),
                'creditos' => 0.0,
                'cash' => 0.0,
            ];

            foreach ($filasUnicas as $fkSucursal => $fila) {
                $excelRow = (int)($fila['_excel_row'] ?? 0);
                $sucursalEsperada = $esperadasPorFk[$fkSucursal] ?? [];
                $sucursalCatalogo = $catalogoPorFk[$fkSucursal] ?? [];
                $sucursalReferencia = $sucursalEsperada ?: $sucursalCatalogo;
                if (!$sucursalCatalogo) {
                    $faltantesCatalogo = [];
                    if (self::strVal($fila['sucursal'] ?? '') === '') {
                        $faltantesCatalogo[] = 'sucursal';
                    }
                    if (self::strVal($fila['distribuidor'] ?? '') === '') {
                        $faltantesCatalogo[] = 'distribuidor';
                    }
                    if ($faltantesCatalogo) {
                        $erroresCatalogoNuevas[] = [
                            'fila' => $excelRow,
                            'fk_sucursal' => $fkSucursal,
                            'sucursal' => self::strVal($fila['sucursal'] ?? ''),
                            'distribuidor' => self::strVal($fila['distribuidor'] ?? ''),
                            'falla' => 'La sucursal nueva requiere ' . implode(' y ', $faltantesCatalogo) . ' para registrarse permanentemente en los catalogos.',
                        ];
                    }
                }
                $asesorExcel = self::strVal($fila['asesor'] ?? '');
                $asesorNumeroEmpleadoExcel = self::strVal($fila['asesor_numero_empleado'] ?? '');
                $asesorPersonaId = null;
                $asesorNombre = $asesorExcel;
                $resolucionAsesor = self::resolverPersonaPresupuesto(
                    $asesorExcel,
                    $asesorNumeroEmpleadoExcel,
                    $personasPorNombre
                );
                $personaAsesor = $resolucionAsesor['persona'] ?? null;
                if (!$personaAsesor) {
                    $erroresAsignacion[] = [
                        'fila' => $excelRow,
                        'fk_sucursal' => $fkSucursal,
                        'sucursal' => self::strVal($sucursalReferencia['sucursal'] ?? $fila['sucursal'] ?? ''),
                        'asesor_excel' => $asesorExcel,
                        'asesor_numero_empleado_excel' => $asesorNumeroEmpleadoExcel,
                        'falla' => self::strVal($resolucionAsesor['falla'] ?? 'No se pudo identificar al responsable.'),
                    ];
                } else {
                    $asesorPersonaId = (int)$personaAsesor['id'];
                    $asesorNombre = self::strVal($personaAsesor['nombre'] ?? $asesorExcel);
                }

                $clasificacionExcel = self::strVal($fila['clasificacion'] ?? '');
                $clasificacionId = null;
                $clasificacionNombre = '';
                if ($clasificacionExcel !== '') {
                    $clasificacionKey = self::normalizarNombreCatalogoParaComparar($clasificacionExcel);
                    $clasificacion = $clasificacionesPorNombre[$clasificacionKey] ?? null;
                    if (!$clasificacion) {
                        $erroresClasificacion[] = [
                            'fila' => $excelRow,
                            'fk_sucursal' => $fkSucursal,
                            'sucursal' => self::strVal($sucursalReferencia['sucursal'] ?? $fila['sucursal'] ?? ''),
                            'clasificacion_excel' => $clasificacionExcel,
                            'falla' => 'La clasificacion no existe en el catalogo principal.',
                        ];
                        $clasificacionNombre = $clasificacionExcel;
                    } else {
                        $clasificacionId = (int)$clasificacion['id'];
                        $clasificacionNombre = self::strVal($clasificacion['nombre'] ?? $clasificacionExcel);
                    }
                }

                $metaCreditos = self::decimalPresupuestoPersistible($fila['meta_creditos'] ?? 0);
                $metaCash = self::decimalPresupuestoPersistible($fila['meta_cash'] ?? 0);
                $presupuestoBase = self::nullableDecimalPresupuestoPersistible($fila['comisiona_a_partir_de'] ?? null);
                $valoresPresupuestoValidos = self::valorPresupuestoEsNumerico($fila['meta_creditos'] ?? null)
                    && self::valorPresupuestoEsNumerico($fila['meta_cash'] ?? null)
                    && self::valorPresupuestoEsNumerico($fila['comisiona_a_partir_de'] ?? null);
                if (
                    !$valoresPresupuestoValidos
                    || $metaCreditos < 0
                    || $metaCash < 0
                    || ($presupuestoBase !== null && $presupuestoBase < 0)
                ) {
                    $erroresPresupuesto[] = [
                        'fila' => $excelRow,
                        'fk_sucursal' => $fkSucursal,
                        'sucursal' => self::strVal($sucursalReferencia['sucursal'] ?? $fila['sucursal'] ?? ''),
                        'falla' => 'Creditos, cash y presupuesto base deben ser valores mayores o iguales a cero.',
                    ];
                }

                $validacionDistribuidor = !$sucursalCatalogo
                    ? ['success' => true]
                    : ((int)($sucursalCatalogo['activo'] ?? 0) !== 1
                        && (abs($metaCreditos) >= 0.0001 || abs($metaCash) >= 0.0001)
                        ? [
                        'success' => false,
                        'mensaje' => 'La sucursal existe en el catalogo, pero esta inactiva. Reactivala antes de asignarle presupuesto.',
                        ]
                        : self::validarPresupuestoSucursalDistribuidorOperativo(
                            $db,
                            $fkSucursal,
                            $metaCreditos,
                            $metaCash,
                            $sucursalReferencia
                        ));
                if (empty($validacionDistribuidor['success'])) {
                    $erroresOperacion[] = [
                        'fila' => $excelRow,
                        'fk_sucursal' => $fkSucursal,
                        'sucursal' => self::strVal($sucursalReferencia['sucursal'] ?? $fila['sucursal'] ?? ''),
                        'falla' => self::strVal($validacionDistribuidor['mensaje'] ?? 'La sucursal no admite presupuesto en este momento.'),
                    ];
                }

                $anteriorRaw = $actualesPorFk[$fkSucursal] ?? null;
                $anterior = $anteriorRaw ? [
                    'sucursal' => self::strVal($anteriorRaw['sucursal'] ?? ''),
                    'distribuidor' => self::strVal($anteriorRaw['distribuidor'] ?? ''),
                    'responsable' => self::strVal($anteriorRaw['asesor'] ?? ''),
                    'responsable_persona_id' => self::nullableInt($anteriorRaw['asesor_persona_id'] ?? null),
                    'creditos' => self::decimalPresupuesto($anteriorRaw['meta_creditos'] ?? 0),
                    'cash' => self::decimalPresupuesto($anteriorRaw['meta_cash'] ?? 0),
                    'presupuesto_base' => self::nullableDecimalPresupuesto($anteriorRaw['comisiona_a_partir_de'] ?? null),
                    'clasificacion' => self::strVal($anteriorRaw['clasificacion'] ?? ''),
                    'clasificacion_id' => self::nullableInt($anteriorRaw['clasificacion_id'] ?? null),
                ] : null;
                $despues = [
                    'sucursal' => self::strVal($sucursalReferencia['sucursal'] ?? $fila['sucursal'] ?? ''),
                    'distribuidor' => self::strVal($sucursalReferencia['distribuidor'] ?? $fila['distribuidor'] ?? ''),
                    'responsable' => $asesorNombre,
                    'responsable_persona_id' => $asesorPersonaId,
                    'creditos' => $metaCreditos,
                    'cash' => $metaCash,
                    'presupuesto_base' => $presupuestoBase,
                    'clasificacion' => $clasificacionNombre,
                    'clasificacion_id' => $clasificacionId,
                ];
                $campos = [];
                if (!$anterior) {
                    $campos[] = 'alta';
                    $altas++;
                } else {
                    if (
                        $anterior['sucursal'] !== $despues['sucursal']
                        || $anterior['distribuidor'] !== $despues['distribuidor']
                    ) {
                        $campos[] = 'datos_sucursal';
                        $ajustesDatosSucursal++;
                    }
                    if (
                        self::nullableInt($anterior['responsable_persona_id'] ?? null) !== self::nullableInt($asesorPersonaId)
                        || self::firmaNombrePersonaPresupuesto($anterior['responsable'] ?? '') !== self::firmaNombrePersonaPresupuesto($asesorNombre)
                    ) {
                        $campos[] = 'responsable';
                        $reasignaciones++;
                    }
                    $cambioCreditos = abs((float)$anterior['creditos'] - $metaCreditos) > 0.0001;
                    $cambioCash = abs((float)$anterior['cash'] - $metaCash) > 0.0001;
                    $baseAnterior = $anterior['presupuesto_base'];
                    $cambioBase = ($baseAnterior === null) !== ($presupuestoBase === null)
                        || ($baseAnterior !== null && $presupuestoBase !== null && abs((float)$baseAnterior - $presupuestoBase) > 0.0001);
                    if ($cambioCreditos) {
                        $campos[] = 'creditos';
                    }
                    if ($cambioCash) {
                        $campos[] = 'cash';
                    }
                    if ($cambioBase) {
                        $campos[] = 'presupuesto_base';
                    }
                    if ($cambioCreditos || $cambioCash || $cambioBase) {
                        $ajustesPresupuesto++;
                    }
                    if (self::nullableInt($anterior['clasificacion_id'] ?? null) !== self::nullableInt($clasificacionId)) {
                        $campos[] = 'clasificacion';
                        $ajustesClasificacion++;
                    }
                }

                if ($campos) {
                    $comparativo[] = [
                        'fila' => $excelRow,
                        'tipo' => $anterior ? 'modificacion' : 'alta',
                        'fk_sucursal' => $fkSucursal,
                        'sucursal' => self::strVal($sucursalReferencia['sucursal'] ?? $fila['sucursal'] ?? ''),
                        'distribuidor' => self::strVal($sucursalReferencia['distribuidor'] ?? $fila['distribuidor'] ?? ''),
                        'fuera_catalogo' => $sucursalCatalogo ? 0 : 1,
                        'campos' => $campos,
                        'antes' => $anterior,
                        'despues' => $despues,
                    ];
                } else {
                    $sinCambios++;
                }

                $totalesDespues['creditos'] += $metaCreditos;
                $totalesDespues['cash'] += $metaCash;
                $objetivoHuella[$fkSucursal] = [
                    'responsable_persona_id' => $asesorPersonaId,
                    'responsable' => $asesorNombre,
                    'clasificacion_id' => $clasificacionId,
                    'creditos' => number_format($metaCreditos, 4, '.', ''),
                    'cash' => number_format($metaCash, 4, '.', ''),
                    'presupuesto_base' => $presupuestoBase === null
                        ? null
                        : number_format($presupuestoBase, 4, '.', ''),
                ];
            }

            if ($presupuestoId > 0) {
                foreach ($faltantesPorFk as $fkSucursal => $faltante) {
                    $anteriorRaw = $actualesPorFk[$fkSucursal] ?? null;
                    if (!$anteriorRaw) {
                        continue;
                    }
                    $creditosAnteriores = self::decimalPresupuesto($anteriorRaw['meta_creditos'] ?? 0);
                    $cashAnterior = self::decimalPresupuesto($anteriorRaw['meta_cash'] ?? 0);
                    $baseAnterior = self::nullableDecimalPresupuesto($anteriorRaw['comisiona_a_partir_de'] ?? null);
                    $anterior = [
                        'sucursal' => self::strVal($anteriorRaw['sucursal'] ?? $faltante['sucursal'] ?? ''),
                        'distribuidor' => self::strVal($anteriorRaw['distribuidor'] ?? $faltante['distribuidor'] ?? ''),
                        'responsable' => self::strVal($anteriorRaw['asesor'] ?? ''),
                        'responsable_persona_id' => self::nullableInt($anteriorRaw['asesor_persona_id'] ?? null),
                        'creditos' => $creditosAnteriores,
                        'cash' => $cashAnterior,
                        'presupuesto_base' => $baseAnterior,
                        'clasificacion' => self::strVal($anteriorRaw['clasificacion'] ?? ''),
                        'clasificacion_id' => self::nullableInt($anteriorRaw['clasificacion_id'] ?? null),
                    ];
                    $despues = [
                        'sucursal' => $anterior['sucursal'],
                        'distribuidor' => $anterior['distribuidor'],
                        'responsable' => $anterior['responsable'],
                        'responsable_persona_id' => $anterior['responsable_persona_id'],
                        'creditos' => 0.0,
                        'cash' => 0.0,
                        'presupuesto_base' => null,
                        'clasificacion' => $anterior['clasificacion'],
                        'clasificacion_id' => $anterior['clasificacion_id'],
                    ];
                    $camposBaja = ['baja'];
                    if (abs($creditosAnteriores) > 0.0001) {
                        $camposBaja[] = 'creditos';
                    }
                    if (abs($cashAnterior) > 0.0001) {
                        $camposBaja[] = 'cash';
                    }
                    if ($baseAnterior !== null) {
                        $camposBaja[] = 'presupuesto_base';
                    }
                    $comparativo[] = [
                        'fila' => null,
                        'tipo' => 'baja',
                        'fk_sucursal' => (int)$fkSucursal,
                        'sucursal' => $anterior['sucursal'],
                        'distribuidor' => $anterior['distribuidor'],
                        'fuera_catalogo' => 0,
                        'campos' => $camposBaja,
                        'antes' => $anterior,
                        'despues' => $despues,
                    ];
                    $objetivoHuella[$fkSucursal] = ['eliminada_del_presupuesto' => 1];
                    $bajas++;
                    $creditosRetirados += $creditosAnteriores;
                    $cashRetirado += $cashAnterior;
                }
            }

            $advertencias = [];
            $mensajeFaltantes = $presupuestoId > 0
                ? 'sucursales ya no vienen en el Excel. Al confirmar el reajuste se retiraran de este presupuesto mensual y se descontaran sus creditos y cash.'
                : 'sucursales esperadas no vienen en el Excel. Si confirmas, simplemente no se crearan en este presupuesto; no se borran del catalogo.';
            foreach ([
                'extras' => [count(array_filter($extras, static fn($item) => ($item['motivo'] ?? '') === 'alta_presupuesto')), 'PK nuevas se agregaran al presupuesto mensual y se registraran permanentemente en los catalogos de distribuidores y sucursales al confirmar.'],
                ($presupuestoId > 0 ? 'bajas' : 'faltantes') => [count($faltantes), $mensajeFaltantes],
                'asignaciones' => [count($erroresAsignacion), 'filas tienen asesor pendiente de identificar. El presupuesto se puede confirmar, pero esas filas conservaran la asignacion operativa actual cuando exista.'],
            ] as $tipo => [$cantidad, $mensaje]) {
                if ($cantidad > 0) {
                    $advertencias[] = [
                        'tipo' => $tipo,
                        'cantidad' => $cantidad,
                        'mensaje' => $mensaje,
                    ];
                }
            }

            $bloqueos = [];
            foreach ([
                'duplicadas' => [count($duplicadas), 'El archivo contiene sucursales duplicadas. Deja una sola fila por PK.'],
                'clasificaciones' => [count($erroresClasificacion), 'Hay clasificaciones que no existen en el catalogo principal.'],
                'presupuestos' => [count($erroresPresupuesto), 'Hay importes negativos o invalidos en el archivo.'],
                'operacion' => [count($erroresOperacion), 'Hay sucursales cuyo estado operativo impide aplicar el presupuesto indicado.'],
                'catalogo_nuevas' => [count($erroresCatalogoNuevas), 'Hay sucursales nuevas sin nombre o distribuidor; esos datos son indispensables para registrarlas permanentemente.'],
                'filas_invalidas' => [$omitidasInvalidas, 'Hay filas sin una PK de sucursal valida.'],
            ] as $tipo => [$cantidad, $mensaje]) {
                if ($cantidad > 0) {
                    $bloqueos[] = [
                        'tipo' => $tipo,
                        'cantidad' => $cantidad,
                        'mensaje' => $mensaje,
                    ];
                }
            }

            $huellaPresupuesto = self::huellaPresupuestoMensual($db, $anio, $mes);
            $huellaAnalisis = hash('sha256', (string)json_encode([
                'presupuesto' => $huellaPresupuesto,
                'objetivo' => $objetivoHuella,
                'advertencias' => $advertencias,
                'bloqueos' => $bloqueos,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $totalCambios = count($comparativo);
            $puedeConfirmar = !$bloqueos && $totalCambios > 0;
            $totalCatalogosExcel = count($catalogosExcel['sucursales'])
                + count($catalogosExcel['distribuidores']);
            $totalCatalogosIncorporados = (int)($sincronizacionCatalogos['sucursales_creadas'] ?? 0)
                + (int)($sincronizacionCatalogos['distribuidores_creados'] ?? 0);

            return [
                'success' => true,
                'mensaje' => $puedeConfirmar
                    ? ($advertencias
                        ? 'Analisis listo con observaciones informativas. Revisa el comparativo antes de confirmar el reajuste.'
                        : 'Analisis listo. Revisa el comparativo antes de confirmar el reajuste.')
                    : ($totalCambios > 0
                        ? 'El archivo tiene cambios, pero requiere correcciones antes de poder aplicarlos.'
                        : ($totalCatalogosIncorporados > 0
                            ? 'El presupuesto ya coincide. Los registros faltantes del catalogo se incorporaron permanentemente y se detallan abajo.'
                            : ($totalCatalogosExcel > 0
                                ? 'El presupuesto ya coincide. Los registros permanentes vinculados a este Excel se detallan abajo.'
                                : 'El archivo coincide con el presupuesto actual y no contiene cambios por aplicar.'))),
                'datos' => [
                    'anio' => $anio,
                    'mes' => $mes,
                    'nombre_mes' => self::nombreMes($mes),
                    'presupuesto_id' => $presupuestoId,
                    'es_carga_inicial' => $presupuestoId > 0 ? 0 : 1,
                    'puede_confirmar' => $puedeConfirmar ? 1 : 0,
                    'huella_presupuesto' => $huellaPresupuesto,
                    'huella_analisis' => $huellaAnalisis,
                    'resumen' => [
                        'filas_leidas' => count($filas),
                        'sucursales_archivo' => count($filasUnicas),
                        'sucursales_obligatorias' => count($sucursalesObligatorias),
                        'cambios' => $totalCambios,
                        'sin_cambios' => $sinCambios,
                        'reasignaciones' => $reasignaciones,
                        'ajustes_presupuesto' => $ajustesPresupuesto,
                        'ajustes_clasificacion' => $ajustesClasificacion,
                        'ajustes_datos_sucursal' => $ajustesDatosSucursal,
                        'altas' => $altas,
                        'bajas' => $bajas,
                        'creditos_retirados' => $creditosRetirados,
                        'cash_retirado' => $cashRetirado,
                        'duplicadas' => count($duplicadas),
                        'extras' => count($extras),
                        'altas_fuera_catalogo' => count(array_filter($extras, static fn($item) => ($item['motivo'] ?? '') === 'alta_presupuesto')),
                        'faltantes' => count($faltantes),
                        'errores_asignacion' => count($erroresAsignacion),
                        'errores_clasificacion' => count($erroresClasificacion),
                        'errores_presupuesto' => count($erroresPresupuesto),
                        'errores_operacion' => count($erroresOperacion),
                        'errores_catalogo_nuevas' => count($erroresCatalogoNuevas),
                        'omitidas_invalidas' => $omitidasInvalidas,
                        'catalogo_sucursales_excel' => count($catalogosExcel['sucursales']),
                        'catalogo_distribuidores_excel' => count($catalogosExcel['distribuidores']),
                        'catalogo_sucursales_incorporadas' => (int)($sincronizacionCatalogos['sucursales_creadas'] ?? 0),
                        'catalogo_distribuidores_incorporados' => (int)($sincronizacionCatalogos['distribuidores_creados'] ?? 0),
                    ],
                    'totales_antes' => $totalesAntes,
                    'totales_despues' => $totalesDespues,
                    'totales_delta' => [
                        'sucursales' => $totalesDespues['sucursales'] - $totalesAntes['sucursales'],
                        'creditos' => $totalesDespues['creditos'] - $totalesAntes['creditos'],
                        'cash' => $totalesDespues['cash'] - $totalesAntes['cash'],
                    ],
                    'comparativo' => $comparativo,
                    'advertencias' => $advertencias,
                    'bloqueos' => $bloqueos,
                    'detalle_duplicadas' => $duplicadas,
                    'detalle_extras' => $extras,
                    'detalle_faltantes' => $faltantes,
                    'detalle_errores_asignacion' => $erroresAsignacion,
                    'detalle_errores_clasificacion' => $erroresClasificacion,
                    'detalle_errores_presupuesto' => $erroresPresupuesto,
                    'detalle_errores_operacion' => $erroresOperacion,
                    'detalle_errores_catalogo_nuevas' => $erroresCatalogoNuevas,
                    'detalle_filas_invalidas' => $filasInvalidas,
                    'catalogos_excel' => $catalogosExcel,
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudo preparar el comparativo del presupuesto.',
                'error' => $e->getMessage(),
            ];
        }
    }

    public static function confirmarReajustePresupuestoMensual(
        int $anio,
        int $mes,
        string $archivoOriginal,
        array $filas,
        string $huellaAnalisisEsperada,
        string $huellaPresupuestoEsperada,
        string $motivo,
        int $usuarioId = 0
    ): array {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            return ['success' => false, 'mensaje' => 'Captura el motivo del reajuste.'];
        }

        $analisis = self::analizarReajustePresupuestoMensual($anio, $mes, $filas, $usuarioId);
        if (empty($analisis['success'])) {
            return $analisis;
        }
        $datosAnalisis = is_array($analisis['datos'] ?? null) ? $analisis['datos'] : [];
        $huellaAnalisisActual = (string)($datosAnalisis['huella_analisis'] ?? '');
        $huellaPresupuestoActual = (string)($datosAnalisis['huella_presupuesto'] ?? '');
        if (
            $huellaAnalisisEsperada === ''
            || $huellaPresupuestoEsperada === ''
            || !hash_equals($huellaAnalisisEsperada, $huellaAnalisisActual)
            || !hash_equals($huellaPresupuestoEsperada, $huellaPresupuestoActual)
        ) {
            return [
                'success' => false,
                'status' => 409,
                'mensaje' => 'El presupuesto cambio mientras revisabas el comparativo. Vuelve a cargar el Excel para analizar la version actual.',
            ];
        }
        if (empty($datosAnalisis['puede_confirmar'])) {
            return [
                'success' => false,
                'mensaje' => 'El reajuste no se puede confirmar hasta corregir las observaciones del analisis.',
                'datos' => $datosAnalisis,
            ];
        }

        return self::importarPresupuestoMensual(
            $anio,
            $mes,
            $archivoOriginal,
            $filas,
            $usuarioId,
            [
                'huella_presupuesto_esperada' => $huellaPresupuestoEsperada,
                'motivo' => $motivo,
                'evento' => 'reajuste_masivo',
            ]
        );
    }

    private static function huellaPresupuestoMensual(Database $db, int $anio, int $mes): string
    {
        $presupuesto = $db->queryOne("
            SELECT
                id,
                anio,
                mes,
                activo,
                total_sucursales,
                total_creditos,
                total_cash,
                fecha_actualizacion
            FROM atlas_presupuestos_mensuales
            WHERE anio = :anio
              AND mes = :mes
              AND activo = 1
            LIMIT 1
        ", ['anio' => $anio, 'mes' => $mes]);
        $detalles = [];
        if ($presupuesto) {
            $rows = $db->queryAll("
                SELECT
                    id,
                    fk_sucursal,
                    sucursal,
                    distribuidor,
                    asesor,
                    asesor_persona_id,
                    clasificacion_id,
                    meta_creditos,
                    meta_cash,
                    comisiona_a_partir_de,
                    activo,
                    fecha_actualizacion
                FROM atlas_presupuesto_sucursal_detalle
                WHERE presupuesto_id = :presupuesto_id
                  AND activo = 1
                ORDER BY fk_sucursal ASC
            ", ['presupuesto_id' => (int)$presupuesto['id']]) ?: [];
            foreach ($rows as $row) {
                $detalles[] = [
                    'id' => (int)($row['id'] ?? 0),
                    'fk_sucursal' => (int)($row['fk_sucursal'] ?? 0),
                    'sucursal' => self::strVal($row['sucursal'] ?? ''),
                    'distribuidor' => self::strVal($row['distribuidor'] ?? ''),
                    'asesor' => self::strVal($row['asesor'] ?? ''),
                    'asesor_persona_id' => self::nullableInt($row['asesor_persona_id'] ?? null),
                    'clasificacion_id' => self::nullableInt($row['clasificacion_id'] ?? null),
                    'meta_creditos' => number_format(self::decimalPresupuesto($row['meta_creditos'] ?? 0), 4, '.', ''),
                    'meta_cash' => number_format(self::decimalPresupuesto($row['meta_cash'] ?? 0), 4, '.', ''),
                    'comisiona_a_partir_de' => self::nullableDecimalPresupuesto($row['comisiona_a_partir_de'] ?? null),
                    'fecha_actualizacion' => self::strVal($row['fecha_actualizacion'] ?? ''),
                ];
            }
        }

        return hash('sha256', (string)json_encode([
            'anio' => $anio,
            'mes' => $mes,
            'presupuesto' => $presupuesto ?: null,
            'detalles' => $detalles,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public static function importarPresupuestoMensual(
        int $anio,
        int $mes,
        string $archivoOriginal,
        array $filas,
        int $usuarioId = 0,
        array $opciones = []
    ): array
    {
        if ($anio < 2000 || $mes < 1 || $mes > 12) {
            return ['success' => false, 'mensaje' => 'Selecciona un aÃƒÂ±o y mes validos.'];
        }
        if (!$filas) {
            return ['success' => false, 'mensaje' => 'El Excel no contiene registros.'];
        }

        $huellaPresupuestoEsperada = trim((string)($opciones['huella_presupuesto_esperada'] ?? ''));
        $motivoReajuste = trim((string)($opciones['motivo'] ?? ''));
        $eventoLote = trim((string)($opciones['evento'] ?? ''));
        $esReajusteMasivo = $eventoLote === 'reajuste_masivo';
        $db = new Database();
        self::asegurarPresupuestosAtlas($db);
        self::asegurarColumnasPasoSucursal($db);
        self::asegurarDistribuidoresAtlas($db);
        self::asegurarResponsablesPersonaAtlas($db);

        try {
            $db->beginTransaction();

            $actual = $db->queryOne("
                SELECT *
                FROM atlas_presupuestos_mensuales
                WHERE anio = :anio
                  AND mes = :mes
                  AND activo = 1
                LIMIT 1
            ", ['anio' => $anio, 'mes' => $mes]);

            if ($huellaPresupuestoEsperada !== '') {
                $huellaPresupuestoActual = self::huellaPresupuestoMensual($db, $anio, $mes);
                if (!hash_equals($huellaPresupuestoEsperada, $huellaPresupuestoActual)) {
                    $db->rollback();
                    return [
                        'success' => false,
                        'status' => 409,
                        'mensaje' => 'El presupuesto cambio antes de aplicar el reajuste. Vuelve a cargar el Excel y revisa el comparativo actualizado.',
                    ];
                }
            }

            $esRecarga = (bool)$actual;
            if ($actual) {
                $presupuestoId = (int)$actual['id'];
                $db->CRUD("
                    UPDATE atlas_presupuestos_mensuales
                    SET nombre_mes = :nombre_mes,
                        archivo_original = :archivo_original,
                        activo = 1,
                        updated_by = :usuario
                    WHERE id = :id
                ", [
                    'nombre_mes' => self::nombreMes($mes),
                    'archivo_original' => mb_substr($archivoOriginal, 0, 220),
                    'usuario' => $usuarioId ?: null,
                    'id' => $presupuestoId,
                ]);
            } else {
                $db->CRUD("
                    INSERT INTO atlas_presupuestos_mensuales
                        (anio, mes, nombre_mes, archivo_original, created_by, updated_by)
                    VALUES
                        (:anio, :mes, :nombre_mes, :archivo_original, :usuario, :usuario)
                ", [
                    'anio' => $anio,
                    'mes' => $mes,
                    'nombre_mes' => self::nombreMes($mes),
                    'archivo_original' => mb_substr($archivoOriginal, 0, 220),
                    'usuario' => $usuarioId ?: null,
                ]);
                $presupuestoId = $db->lastInsertId();
            }

            $detallesAnteriores = [];
            if ($esRecarga) {
                $rowsAnteriores = $db->queryAll("
                    SELECT *
                    FROM atlas_presupuesto_sucursal_detalle
                    WHERE presupuesto_id = :id
                      AND activo = 1
                ", ['id' => $presupuestoId]) ?: [];
                foreach ($rowsAnteriores as $rowAnterior) {
                    $detallesAnteriores[(int)($rowAnterior['fk_sucursal'] ?? 0)] = $rowAnterior;
                }
            }

            if (!$esReajusteMasivo) {
                $db->CRUD("UPDATE atlas_presupuesto_sucursal_detalle SET activo = 0 WHERE presupuesto_id = :id", ['id' => $presupuestoId]);
            }

            $sucursalesEsperadas = self::getSucursalesTemplatePresupuestoDesdeDb($db);
            $clasificacionesPorNombre = self::getClasificacionesAtlasPorNombre($db);
            $personasPorNombre = self::getPersonasPresupuestoPorNombre($db);
            $esperadasPorFk = [];
            foreach ($sucursalesEsperadas as $sucursalEsperada) {
                $fkEsperada = (int)($sucursalEsperada['fk_sucursal'] ?? 0);
                if ($fkEsperada > 0) {
                    $esperadasPorFk[$fkEsperada] = $sucursalEsperada;
                }
            }
            $catalogoPorFk = self::getSucursalesCatalogoPresupuestoPorFk($db);
            $sucursalesObligatorias = $esRecarga
                ? $detallesAnteriores
                : $esperadasPorFk;

            $filasRecibidas = count($filas);
            $filasUnicas = [];
            $duplicadas = [];
            $extras = [];
            $omitidasInvalidas = 0;
            foreach ($filas as $idx => $fila) {
                $excelRow = (int)($fila['_excel_row'] ?? ($idx + 2));
                $fkSucursal = (int)($fila['fk_sucursal'] ?? 0);
                if ($fkSucursal <= 0) {
                    $omitidasInvalidas++;
                    continue;
                }
                if (isset($filasUnicas[$fkSucursal])) {
                    $duplicadas[] = [
                        'fila' => $excelRow,
                        'fk_sucursal' => $fkSucursal,
                        'sucursal' => self::strVal($fila['sucursal'] ?? ''),
                        'distribuidor' => self::strVal($fila['distribuidor'] ?? ''),
                    ];
                }
                if ($esperadasPorFk && !isset($esperadasPorFk[$fkSucursal])) {
                    $catalogoSucursal = $catalogoPorFk[$fkSucursal] ?? null;
                    $extras[] = [
                        'fila' => $excelRow,
                        'fk_sucursal' => $fkSucursal,
                        'sucursal' => self::strVal($fila['sucursal'] ?? ''),
                        'distribuidor' => self::strVal($fila['distribuidor'] ?? ''),
                        'motivo' => $catalogoSucursal
                            ? 'sucursal_inactiva'
                            : 'alta_presupuesto',
                    ];
                }
                $filasUnicas[$fkSucursal] = $fila;
            }

            $faltantes = [];
            foreach ($sucursalesObligatorias as $fkEsperada => $sucursalEsperada) {
                if (!isset($filasUnicas[$fkEsperada])) {
                    $faltantes[] = [
                        'fk_sucursal' => (int)$fkEsperada,
                        'sucursal' => self::strVal($sucursalEsperada['sucursal'] ?? ''),
                        'distribuidor' => self::strVal($sucursalEsperada['distribuidor'] ?? ''),
                        'meta_creditos' => self::decimalPresupuesto($sucursalEsperada['meta_creditos'] ?? 0),
                        'meta_cash' => self::decimalPresupuesto($sucursalEsperada['meta_cash'] ?? 0),
                        'presupuesto_base' => self::nullableDecimalPresupuesto($sucursalEsperada['comisiona_a_partir_de'] ?? null),
                    ];
                }
            }

            $erroresAsignacion = [];
            foreach ($filasUnicas as $fkSucursal => $fila) {
                $asesorExcel = self::strVal($fila['asesor'] ?? '');
                $asesorNumeroEmpleadoExcel = self::strVal($fila['asesor_numero_empleado'] ?? '');
                $excelRow = (int)($fila['_excel_row'] ?? 0);
                $resolucionAsesor = self::resolverPersonaPresupuesto(
                    $asesorExcel,
                    $asesorNumeroEmpleadoExcel,
                    $personasPorNombre
                );
                $persona = $resolucionAsesor['persona'] ?? null;
                if (!$persona) {
                    $erroresAsignacion[] = [
                        'fila' => $excelRow,
                        'fk_sucursal' => (int)$fkSucursal,
                        'sucursal' => self::strVal($fila['sucursal'] ?? ''),
                        'asesor_excel' => $asesorExcel,
                        'asesor_numero_empleado_excel' => $asesorNumeroEmpleadoExcel,
                        'falla' => self::strVal($resolucionAsesor['falla'] ?? 'No se pudo identificar al asesor.'),
                        'coincidencias' => array_slice($resolucionAsesor['coincidencias'] ?? [], 0, 5),
                    ];
                    continue;
                }
                $filasUnicas[$fkSucursal]['_asesor_persona_id'] = (int)$persona['id'];
                $filasUnicas[$fkSucursal]['_asesor_persona_nombre'] = $persona['nombre'];
                $filasUnicas[$fkSucursal]['_asesor_numero_empleado'] = $persona['numero_empleado'];
                $filasUnicas[$fkSucursal]['_asesor_user_name'] = $persona['user_name'];
            }

            if (
                $esReajusteMasivo
                && ($duplicadas || $omitidasInvalidas > 0)
            ) {
                $db->rollback();
                return [
                    'success' => false,
                    'status' => 409,
                    'mensaje' => 'El catalogo o las asignaciones cambiaron antes de aplicar el reajuste. Vuelve a analizar el Excel.',
                ];
            }

            $importadas = 0;
            $catalogoClasificacionActualizado = 0;
            $catalogoAsesorActualizado = 0;
            $cambiosRegistrados = 0;
            $altasRegistradas = 0;
            $registrosPersistidos = 0;
            $catalogoSucursalesCreadas = 0;
            $catalogoDistribuidoresCreados = 0;
            $detalleCatalogoSucursalesCreadas = [];
            $detalleCatalogoDistribuidoresCreados = [];
            foreach ($filasUnicas as $fkSucursal => $fila) {
                $sucursalEsperada = $esperadasPorFk[$fkSucursal] ?? [];
                $sucursalCatalogo = $catalogoPorFk[$fkSucursal] ?? [];
                $sucursalReferencia = $sucursalEsperada ?: $sucursalCatalogo;
                $clasificacionExcel = self::strVal($fila['clasificacion'] ?? '');
                $clasificacionOficial = self::strVal($sucursalReferencia['clasificacion'] ?? '');
                $clasificacionId = null;

                if ($clasificacionExcel !== '') {
                    $clasificacionKey = self::normalizarNombreCatalogoParaComparar($clasificacionExcel);
                    if (!isset($clasificacionesPorNombre[$clasificacionKey])) {
                        $db->rollback();
                        return [
                            'success' => false,
                            'mensaje' => "La clasificacion '{$clasificacionExcel}' no existe en el catalogo principal. Corrige el catalogo antes de importar.",
                            'datos' => [
                                'fk_sucursal' => (int)$fkSucursal,
                                'sucursal' => self::strVal($fila['sucursal'] ?? ''),
                                'clasificacion' => $clasificacionExcel,
                            ],
                        ];
                    }

                    $clasificacionId = (int)$clasificacionesPorNombre[$clasificacionKey]['id'];
                    $clasificacionOficial = self::strVal($clasificacionesPorNombre[$clasificacionKey]['nombre'] ?? $clasificacionExcel);
                }

                $datos = [
                    'presupuesto_id' => $presupuestoId,
                    'fk_sucursal' => (int)$fkSucursal,
                    'sucursal' => self::strVal($sucursalReferencia['sucursal'] ?? $fila['sucursal'] ?? ''),
                    'distribuidor' => self::strVal($sucursalReferencia['distribuidor'] ?? $fila['distribuidor'] ?? ''),
                    'asesor' => self::strVal($fila['_asesor_persona_nombre'] ?? $fila['asesor'] ?? ''),
                    'asesor_persona_id' => self::nullableInt($fila['_asesor_persona_id'] ?? null),
                    'clasificacion_id' => $clasificacionId,
                    'meta_creditos' => self::decimalPresupuestoPersistible($fila['meta_creditos'] ?? 0),
                    'meta_cash' => self::decimalPresupuestoPersistible($fila['meta_cash'] ?? 0),
                    'comisiona_a_partir_de' => self::nullableDecimalPresupuestoPersistible($fila['comisiona_a_partir_de'] ?? null),
                    'usuario' => $usuarioId ?: null,
                ];

                $distribuidorCatalogoNuevo = null;
                if (!$sucursalCatalogo) {
                    $altaCatalogo = self::asegurarSucursalDesdePresupuesto($db, [
                        'fk_sucursal' => (int)$fkSucursal,
                        'sucursal' => $datos['sucursal'],
                        'distribuidor' => $datos['distribuidor'],
                        'estado' => self::nullableStr($fila['estado'] ?? null),
                        'asesor_persona_id' => $datos['asesor_persona_id'],
                        'clasificacion_id' => $datos['clasificacion_id'],
                    ], $usuarioId);
                    if (!empty($altaCatalogo['creada'])) {
                        $catalogoSucursalesCreadas++;
                        $detalleCatalogoSucursalesCreadas[] = [
                            'id' => (int)($altaCatalogo['id'] ?? 0),
                            'fk_sucursal' => (int)($altaCatalogo['fk_sucursal'] ?? $fkSucursal),
                            'sucursal' => self::strVal($altaCatalogo['sucursal'] ?? $datos['sucursal']),
                            'distribuidor_id' => (int)($altaCatalogo['distribuidor_id'] ?? 0),
                            'distribuidor' => self::strVal($altaCatalogo['distribuidor'] ?? $datos['distribuidor']),
                        ];
                    }
                    if (!empty($altaCatalogo['distribuidor_creado'])) {
                        $catalogoDistribuidoresCreados++;
                        $distribuidorIdCreado = (int)($altaCatalogo['distribuidor_id'] ?? 0);
                        $detalleCatalogoDistribuidoresCreados[$distribuidorIdCreado] = [
                            'id' => $distribuidorIdCreado,
                            'distribuidor' => self::strVal($altaCatalogo['distribuidor'] ?? $datos['distribuidor']),
                        ];
                    }
                    $distribuidorCatalogoNuevo = self::getDistribuidorSucursalPresupuesto($db, (int)$fkSucursal);
                }

                $validacionDistribuidor = !$sucursalCatalogo && !$distribuidorCatalogoNuevo
                    ? ['success' => true]
                    : ($sucursalCatalogo
                        && (int)($sucursalCatalogo['activo'] ?? 0) !== 1
                        && (abs((float)$datos['meta_creditos']) >= 0.0001 || abs((float)$datos['meta_cash']) >= 0.0001)
                        ? [
                        'success' => false,
                        'mensaje' => 'La sucursal existe en el catalogo, pero esta inactiva. Reactivala antes de asignarle presupuesto.',
                        ]
                        : self::validarPresupuestoSucursalDistribuidorOperativo(
                            $db,
                            (int)$fkSucursal,
                            (float)$datos['meta_creditos'],
                            (float)$datos['meta_cash'],
                            $distribuidorCatalogoNuevo ?: $sucursalReferencia
                        ));
                if (!($validacionDistribuidor['success'] ?? false)) {
                    $db->rollback();
                    return [
                        'success' => false,
                        'mensaje' => $validacionDistribuidor['mensaje'] ?? 'No se puede cargar presupuesto para sucursales con distribuidor detenido.',
                        'datos' => [
                            'fk_sucursal' => (int)$fkSucursal,
                            'sucursal' => $datos['sucursal'],
                            'distribuidor' => $validacionDistribuidor['distribuidor'] ?? null,
                            'estatus_distribuidor' => $validacionDistribuidor['estatus'] ?? null,
                        ],
                    ];
                }

                $anterior = $detallesAnteriores[(int)$fkSucursal] ?? null;
                $metaCreditosAnterior = $anterior ? self::decimalPresupuesto($anterior['meta_creditos'] ?? 0) : null;
                $metaCashAnterior = $anterior ? self::decimalPresupuesto($anterior['meta_cash'] ?? 0) : null;
                $metaCreditosNueva = self::decimalPresupuesto($datos['meta_creditos'] ?? 0);
                $metaCashNueva = self::decimalPresupuesto($datos['meta_cash'] ?? 0);
                $clasificacionAnteriorId = $anterior ? self::nullableInt($anterior['clasificacion_id'] ?? null) : null;
                $clasificacionNuevaId = self::nullableInt($datos['clasificacion_id'] ?? null);
                $comisionAnterior = $anterior ? self::nullableDecimalPresupuesto($anterior['comisiona_a_partir_de'] ?? null) : null;
                $comisionNueva = self::nullableDecimalPresupuesto($datos['comisiona_a_partir_de'] ?? null);
                $cambioMeta = !$anterior
                    || abs(($metaCreditosAnterior ?? 0) - $metaCreditosNueva) > 0.0001
                    || abs(($metaCashAnterior ?? 0) - $metaCashNueva) > 0.0001;
                $cambioComision = ($comisionAnterior === null) !== ($comisionNueva === null)
                    || ($comisionAnterior !== null && $comisionNueva !== null && abs($comisionAnterior - $comisionNueva) > 0.0001);
                $cambioDatos = $anterior && (
                    self::strVal($anterior['sucursal'] ?? '') !== self::strVal($datos['sucursal'] ?? '')
                    || self::strVal($anterior['distribuidor'] ?? '') !== self::strVal($datos['distribuidor'] ?? '')
                    || self::nullableInt($anterior['asesor_persona_id'] ?? null) !== self::nullableInt($datos['asesor_persona_id'] ?? null)
                    || self::firmaNombrePersonaPresupuesto($anterior['asesor'] ?? '') !== self::firmaNombrePersonaPresupuesto($datos['asesor'] ?? '')
                    || $clasificacionAnteriorId !== $clasificacionNuevaId
                    || $cambioComision
                );

                if ($esReajusteMasivo && !$cambioMeta && !$cambioDatos) {
                    $importadas++;
                    continue;
                }

                if ($clasificacionExcel !== '' && $sucursalCatalogo && (int)($sucursalCatalogo['activo'] ?? 0) === 1) {
                    $actualizados = $db->CRUD("
                        UPDATE atlas_catalogo_sucursales
                        SET clasificacion_id = :clasificacion_id
                        WHERE fk_sucursal = :fk_sucursal
                          AND (clasificacion_id IS NULL OR clasificacion_id <> :clasificacion_id_actual)
                    ", [
                        'clasificacion_id' => $clasificacionId,
                        'fk_sucursal' => (int)$fkSucursal,
                        'clasificacion_id_actual' => $clasificacionId,
                    ]);
                    if ($actualizados) {
                        $catalogoClasificacionActualizado++;
                    }
                }

                if (!empty($datos['asesor_persona_id']) && $sucursalCatalogo && (int)($sucursalCatalogo['activo'] ?? 0) === 1) {
                    $actualizados = $db->CRUD("
                        UPDATE atlas_catalogo_sucursales
                        SET asesor_persona_id = :asesor_persona_id
                        WHERE fk_sucursal = :fk_sucursal
                          AND (asesor_persona_id IS NULL OR asesor_persona_id <> :asesor_persona_id_actual)
                    ", [
                        'asesor_persona_id' => (int)$datos['asesor_persona_id'],
                        'asesor_persona_id_actual' => (int)$datos['asesor_persona_id'],
                        'fk_sucursal' => (int)$fkSucursal,
                    ]);
                    if ($actualizados) {
                        $catalogoAsesorActualizado++;
                    }
                }

                $db->CRUD("
                    INSERT INTO atlas_presupuesto_sucursal_detalle (
                        presupuesto_id, fk_sucursal, sucursal, distribuidor, asesor, asesor_persona_id, clasificacion_id,
                        meta_creditos, meta_cash, comisiona_a_partir_de, activo, updated_by
                    ) VALUES (
                        :presupuesto_id, :fk_sucursal, :sucursal, :distribuidor, :asesor, :asesor_persona_id, :clasificacion_id,
                        :meta_creditos, :meta_cash, :comisiona_a_partir_de, 1, :usuario
                    )
                    ON DUPLICATE KEY UPDATE
                        sucursal = VALUES(sucursal),
                        distribuidor = VALUES(distribuidor),
                        asesor = VALUES(asesor),
                        asesor_persona_id = VALUES(asesor_persona_id),
                        clasificacion_id = VALUES(clasificacion_id),
                        meta_creditos = VALUES(meta_creditos),
                        meta_cash = VALUES(meta_cash),
                        comisiona_a_partir_de = VALUES(comisiona_a_partir_de),
                        activo = 1,
                        updated_by = VALUES(updated_by)
                ", $datos);
                $registrosPersistidos++;

                if ($esRecarga) {
                    $detalleActual = $db->queryOne("
                        SELECT *
                        FROM atlas_presupuesto_sucursal_detalle
                        WHERE presupuesto_id = :presupuesto_id
                          AND fk_sucursal = :fk_sucursal
                        LIMIT 1
                    ", [
                        'presupuesto_id' => $presupuestoId,
                        'fk_sucursal' => (int)$fkSucursal,
                    ]) ?: [];
                    if ($cambioMeta || $cambioDatos) {
                        if ($esReajusteMasivo && $anterior && !empty($detalleActual['id'])) {
                            $db->CRUD("
                                UPDATE atlas_presupuesto_sucursal_gestores
                                SET activo = 0,
                                    updated_by = :usuario_id
                                WHERE presupuesto_id = :presupuesto_id
                                  AND sucursal_detalle_id = :sucursal_detalle_id
                                  AND activo = 1
                            ", [
                                'usuario_id' => $usuarioId ?: null,
                                'presupuesto_id' => $presupuestoId,
                                'sucursal_detalle_id' => (int)$detalleActual['id'],
                            ]);
                        }
                        self::registrarBitacoraPresupuesto($db, [
                            'presupuesto_id' => $presupuestoId,
                            'anio' => $anio,
                            'mes' => $mes,
                            'evento' => $anterior ? 'modificacion_sucursal' : 'alta_sucursal',
                            'descripcion' => mb_substr(
                                ($anterior
                                    ? ($esReajusteMasivo
                                        ? 'Sucursal actualizada por reajuste masivo desde Excel.'
                                        : 'Sucursal actualizada por recarga de presupuesto desde Excel.')
                                    : ($esReajusteMasivo
                                        ? 'Sucursal agregada por reajuste masivo desde Excel.'
                                        : 'Sucursal agregada por recarga de presupuesto desde Excel.'))
                                . ($motivoReajuste !== '' ? ' Motivo: ' . $motivoReajuste : ''),
                                0,
                                250
                            ),
                            'sucursal_detalle_id' => (int)($detalleActual['id'] ?? 0) ?: null,
                            'fk_sucursal' => (int)$fkSucursal,
                            'meta_creditos_anterior' => $metaCreditosAnterior,
                            'meta_creditos_nueva' => $metaCreditosNueva,
                            'meta_cash_anterior' => $metaCashAnterior,
                            'meta_cash_nueva' => $metaCashNueva,
                            'archivo_original' => mb_substr($archivoOriginal, 0, 220),
                            'usuario_id' => $usuarioId ?: null,
                            'payload_json' => [
                                'tipo' => $anterior ? 'recarga_cambio_sucursal' : 'recarga_alta_sucursal',
                                'excel_row' => (int)($fila['_excel_row'] ?? 0),
                                'motivo' => $motivoReajuste,
                                'antes' => $anterior,
                                'despues' => $detalleActual ?: $datos,
                            ],
                        ]);
                        if ($anterior) {
                            $cambiosRegistrados++;
                        } else {
                            $altasRegistradas++;
                        }
                    }
                }
                $importadas++;
            }

            $desactivadasRegistradas = 0;
            if ($esRecarga && $detallesAnteriores) {
                foreach ($detallesAnteriores as $fkAnterior => $anterior) {
                    if (isset($filasUnicas[$fkAnterior])) {
                        continue;
                    }
                    if ($esReajusteMasivo) {
                        $desactivados = $db->CRUD("
                            UPDATE atlas_presupuesto_sucursal_detalle
                            SET activo = 0,
                                updated_by = :usuario_id
                            WHERE id = :id
                              AND presupuesto_id = :presupuesto_id
                              AND activo = 1
                        ", [
                            'usuario_id' => $usuarioId ?: null,
                            'id' => (int)($anterior['id'] ?? 0),
                            'presupuesto_id' => $presupuestoId,
                        ]);
                        if ($desactivados !== 1) {
                            $db->rollback();
                            return [
                                'success' => false,
                                'status' => 409,
                                'mensaje' => 'Una sucursal cambio antes de aplicar su baja. Vuelve a analizar el Excel.',
                            ];
                        }
                        $db->CRUD("
                            UPDATE atlas_presupuesto_sucursal_gestores
                            SET activo = 0,
                                updated_by = :usuario_id
                            WHERE presupuesto_id = :presupuesto_id
                              AND sucursal_detalle_id = :sucursal_detalle_id
                              AND activo = 1
                        ", [
                            'usuario_id' => $usuarioId ?: null,
                            'presupuesto_id' => $presupuestoId,
                            'sucursal_detalle_id' => (int)($anterior['id'] ?? 0),
                        ]);
                        $registrosPersistidos++;
                    }
                    self::registrarBitacoraPresupuesto($db, [
                        'presupuesto_id' => $presupuestoId,
                        'anio' => $anio,
                        'mes' => $mes,
                        'evento' => 'desactivacion_sucursal',
                        'descripcion' => mb_substr(
                            ($esReajusteMasivo
                                ? 'Sucursal retirada del presupuesto mensual por no venir en el reajuste de Excel.'
                                : 'Sucursal desactivada del presupuesto por no venir en la recarga de Excel.')
                            . ($motivoReajuste !== '' ? ' Motivo: ' . $motivoReajuste : ''),
                            0,
                            250
                        ),
                        'sucursal_detalle_id' => (int)($anterior['id'] ?? 0) ?: null,
                        'fk_sucursal' => (int)$fkAnterior,
                        'meta_creditos_anterior' => self::decimalPresupuesto($anterior['meta_creditos'] ?? 0),
                        'meta_creditos_nueva' => 0,
                        'meta_cash_anterior' => self::decimalPresupuesto($anterior['meta_cash'] ?? 0),
                        'meta_cash_nueva' => 0,
                        'archivo_original' => mb_substr($archivoOriginal, 0, 220),
                        'usuario_id' => $usuarioId ?: null,
                        'payload_json' => [
                            'tipo' => $esReajusteMasivo
                                ? 'reajuste_baja_sucursal'
                                : 'recarga_desactivacion_sucursal',
                            'motivo' => $motivoReajuste,
                            'antes' => $anterior,
                            'despues' => ['activo' => 0],
                        ],
                    ]);
                    $cambiosRegistrados++;
                    $desactivadasRegistradas++;
                }
            }

            self::recalcularTotalesPresupuesto($db, $presupuestoId);
            $resumenImportacion = [
                'filas_leidas' => $filasRecibidas,
                'sucursales_esperadas' => count($sucursalesObligatorias),
                'registros_importados' => $importadas,
                'registros_persistidos' => $registrosPersistidos,
                'registros_sin_cambios' => max(0, $importadas - max(0, $registrosPersistidos - $desactivadasRegistradas)),
                'duplicados' => count($duplicadas),
                'extras' => count($extras),
                'altas_fuera_catalogo' => count(array_filter($extras, static fn($item) => ($item['motivo'] ?? '') === 'alta_presupuesto')),
                'faltantes' => count($faltantes),
                'omitidos_invalidos' => $omitidasInvalidas,
                'total_omitidos' => count($duplicadas) + $omitidasInvalidas,
                'catalogo_clasificacion_actualizado' => $catalogoClasificacionActualizado,
                'catalogo_asesor_actualizado' => $catalogoAsesorActualizado,
                'catalogo_sucursales_creadas' => $catalogoSucursalesCreadas,
                'catalogo_distribuidores_creados' => $catalogoDistribuidoresCreados,
                'detalle_catalogo_sucursales_creadas' => $detalleCatalogoSucursalesCreadas,
                'detalle_catalogo_distribuidores_creados' => array_values($detalleCatalogoDistribuidoresCreados),
                'errores_asignacion' => count($erroresAsignacion),
                'es_recarga' => $esRecarga ? 1 : 0,
                'cambios_registrados' => $cambiosRegistrados,
                'altas_registradas' => $altasRegistradas,
                'desactivadas_registradas' => $desactivadasRegistradas,
                'creditos_retirados' => array_sum(array_map(
                    static fn(array $item): float => self::decimalPresupuesto($item['meta_creditos'] ?? 0),
                    $faltantes
                )),
                'cash_retirado' => array_sum(array_map(
                    static fn(array $item): float => self::decimalPresupuesto($item['meta_cash'] ?? 0),
                    $faltantes
                )),
                'detalle_duplicados' => $duplicadas,
                'detalle_extras' => $extras,
                'detalle_faltantes' => $faltantes,
                'detalle_errores_asignacion' => $erroresAsignacion,
                'motivo' => $motivoReajuste,
            ];
            self::registrarBitacoraPresupuesto($db, [
                'presupuesto_id' => $presupuestoId,
                'anio' => $anio,
                'mes' => $mes,
                'evento' => $esReajusteMasivo ? 'reajuste_masivo' : ($esRecarga ? 'recarga' : 'carga'),
                'descripcion' => mb_substr(
                    ($esReajusteMasivo
                        ? 'Reajuste masivo de presupuesto confirmado desde Excel.'
                        : ($esRecarga ? 'Presupuesto mensual recargado desde Excel.' : 'Presupuesto mensual cargado desde Excel.'))
                    . ($motivoReajuste !== '' ? ' Motivo: ' . $motivoReajuste : ''),
                    0,
                    250
                ),
                'archivo_original' => mb_substr($archivoOriginal, 0, 220),
                'total_sucursales' => $importadas,
                'usuario_id' => $usuarioId ?: null,
                'payload_json' => $resumenImportacion,
            ]);
            $db->commit();

            return [
                'success' => true,
                'mensaje' => $esReajusteMasivo
                    ? 'Reajuste masivo aplicado correctamente.'
                    : ($erroresAsignacion
                        ? 'Presupuesto mensual importado con asignaciones pendientes. Revisa los asesores que no se identificaron en el catalogo de colaboradores.'
                        : 'Presupuesto mensual importado correctamente.'),
                'datos' => [
                    'presupuesto_id' => $presupuestoId,
                    'registros_importados' => $importadas,
                    'resumen_importacion' => $resumenImportacion,
                    'anio' => $anio,
                    'mes' => $mes,
                ],
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            error_log(sprintf(
                '[Atlas Presupuestos] Fallo al guardar %04d-%02d evento=%s filas=%d: %s',
                $anio,
                $mes,
                $eventoLote !== '' ? $eventoLote : 'carga',
                count($filas),
                $e->getMessage()
            ));
            return ['success' => false, 'mensaje' => 'No se pudo guardar el presupuesto mensual.', 'error' => $e->getMessage()];
        }
    }

    public static function consolidarAsignacionUnicaPresupuesto(
        int $presupuestoId,
        array $detalleIds,
        int $usuarioId = 0
    ): array {
        $detalleIds = array_values(array_unique(array_filter(
            array_map('intval', $detalleIds),
            static fn($detalleId) => $detalleId > 0
        )));
        if ($presupuestoId <= 0 || !$detalleIds) {
            return ['success' => false, 'mensaje' => 'Presupuesto o sucursales invalidas.'];
        }

        try {
            $db = new Database();
            self::asegurarPresupuestosAtlas($db);
            $params = [
                'presupuesto_id' => $presupuestoId,
                'usuario_id' => $usuarioId > 0 ? $usuarioId : null,
            ];
            $placeholders = [];
            foreach ($detalleIds as $index => $detalleId) {
                $key = 'detalle_' . $index;
                $placeholders[] = ':' . $key;
                $params[$key] = $detalleId;
            }

            $db->CRUD("
                UPDATE atlas_presupuesto_sucursal_gestores
                SET activo = 0,
                    updated_by = :usuario_id
                WHERE presupuesto_id = :presupuesto_id
                  AND sucursal_detalle_id IN (" . implode(',', $placeholders) . ")
                  AND activo = 1
            ", $params);

            return [
                'success' => true,
                'mensaje' => 'Asignaciones anteriores consolidadas.',
                'datos' => ['detalle_ids' => $detalleIds],
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudieron consolidar las asignaciones anteriores.',
                'error' => $e->getMessage(),
            ];
        }
    }

    public static function guardarPresupuestoSucursal(array $payload): array
    {
        $id = (int)($payload['id'] ?? 0);
        if ($id <= 0) {
            return self::agregarPresupuestoSucursalManual($payload);
        }

        try {
            $db = new Database();
            self::asegurarPresupuestosAtlas($db);
            $row = $db->queryOne("
                SELECT d.id, d.presupuesto_id, d.fk_sucursal, d.sucursal, d.meta_creditos, d.meta_cash,
                       d.comisiona_a_partir_de,
                       p.anio, p.mes
                FROM atlas_presupuesto_sucursal_detalle d
                INNER JOIN atlas_presupuestos_mensuales p ON p.id = d.presupuesto_id AND p.activo = 1
                WHERE d.id = :id
                  AND d.activo = 1
                LIMIT 1
            ", ['id' => $id]);
            if (!$row) {
                return ['success' => false, 'mensaje' => 'No se encontro el registro.'];
            }

            $metaCreditosNueva = self::decimalPresupuesto($payload['meta_creditos'] ?? 0);
            $metaCashNueva = self::decimalPresupuesto($payload['meta_cash'] ?? 0);
            $presupuestoBaseNuevo = self::nullableDecimalPresupuesto($payload['comisiona_a_partir_de'] ?? null);
            $tieneReparto = $db->queryOne("
                SELECT COUNT(*) AS total
                FROM atlas_presupuesto_sucursal_gestores
                WHERE presupuesto_id = :presupuesto_id
                  AND sucursal_detalle_id = :detalle_id
                  AND activo = 1
            ", [
                'presupuesto_id' => (int)$row['presupuesto_id'],
                'detalle_id' => $id,
            ]);
            if (
                (int)($tieneReparto['total'] ?? 0) > 0
                && (
                    abs($metaCreditosNueva - self::decimalPresupuesto($row['meta_creditos'] ?? 0)) > 0.009
                    || abs($metaCashNueva - self::decimalPresupuesto($row['meta_cash'] ?? 0)) > 0.009
                )
            ) {
                return [
                    'success' => false,
                    'mensaje' => 'Esta sucursal conserva una asignacion anterior por consolidar. Reasignala a un solo responsable antes de modificar sus presupuestos.',
                ];
            }
            $validacionDistribuidor = self::validarPresupuestoSucursalDistribuidorOperativo(
                $db,
                (int)$row['fk_sucursal'],
                $metaCreditosNueva,
                $metaCashNueva
            );
            if (!($validacionDistribuidor['success'] ?? false)) {
                return $validacionDistribuidor;
            }

            $db->CRUD("
                UPDATE atlas_presupuesto_sucursal_detalle
                SET meta_creditos = :meta_creditos,
                    meta_cash = :meta_cash,
                    comisiona_a_partir_de = :comisiona_a_partir_de,
                    updated_by = :usuario
                WHERE id = :id
            ", [
                'meta_creditos' => $metaCreditosNueva,
                'meta_cash' => $metaCashNueva,
                'comisiona_a_partir_de' => $presupuestoBaseNuevo,
                'usuario' => (int)($payload['usuario_id'] ?? 0) ?: null,
                'id' => $id,
            ]);

            self::recalcularTotalesPresupuesto($db, (int)$row['presupuesto_id']);
            self::registrarBitacoraPresupuesto($db, [
                'presupuesto_id' => (int)$row['presupuesto_id'],
                'anio' => (int)$row['anio'],
                'mes' => (int)$row['mes'],
                'evento' => 'modificacion_sucursal',
                'descripcion' => 'Meta mensual de sucursal modificada.',
                'sucursal_detalle_id' => $id,
                'fk_sucursal' => (int)$row['fk_sucursal'],
                'meta_creditos_anterior' => (float)$row['meta_creditos'],
                'meta_creditos_nueva' => $metaCreditosNueva,
                'meta_cash_anterior' => (float)$row['meta_cash'],
                'meta_cash_nueva' => $metaCashNueva,
                'usuario_id' => (int)($payload['usuario_id'] ?? 0) ?: null,
                'payload_json' => [
                    'sucursal' => $row['sucursal'] ?? '',
                    'presupuesto_base_anterior' => self::nullableDecimalPresupuesto($row['comisiona_a_partir_de'] ?? null),
                    'presupuesto_base_nuevo' => $presupuestoBaseNuevo,
                ],
            ]);

            return ['success' => true, 'mensaje' => 'Meta actualizada.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo actualizar la meta.', 'error' => $e->getMessage()];
        }
    }

    private static function agregarPresupuestoSucursalManual(array $payload): array
    {
        $presupuestoId = (int)($payload['presupuesto_id'] ?? 0);
        $fkSucursal = (int)($payload['fk_sucursal'] ?? 0);
        if ($presupuestoId <= 0 || $fkSucursal <= 0) {
            return ['success' => false, 'mensaje' => 'Selecciona presupuesto y sucursal.'];
        }

        $db = new Database();
        self::asegurarPresupuestosAtlas($db);
        self::asegurarColumnasPasoSucursal($db);
        self::asegurarResponsablesPersonaAtlas($db);

        try {
            $presupuesto = $db->queryOne("
                SELECT id, anio, mes, nombre_mes
                FROM atlas_presupuestos_mensuales
                WHERE id = :id
                  AND activo = 1
                LIMIT 1
            ", ['id' => $presupuestoId]);
            if (!$presupuesto) {
                return ['success' => false, 'mensaje' => 'No se encontro el presupuesto mensual.'];
            }

            $sucursal = $db->queryOne("
                SELECT
                    s.fk_sucursal,
                    COALESCE(s.sucursal, '') AS sucursal,
                    COALESCE(d.nombre, '') AS distribuidor,
                    COALESCE(NULLIF(TRIM(CONCAT_WS(' ', pase.nombres, pase.segundo_nombre, pase.apellidop, pase.apellidom)), ''), ase.nombre, '') AS asesor,
                    s.asesor_persona_id,
                    s.clasificacion_id
                FROM atlas_catalogo_sucursales s
                LEFT JOIN atlas_catalogo_distribuidores d ON d.id = s.distribuidor_id
                LEFT JOIN atlas_catalogo_asesores ase ON ase.id = s.asesor_id
                LEFT JOIN persona pase ON pase.id = s.asesor_persona_id
                WHERE s.fk_sucursal = :fk_sucursal
                  AND s.activo = 1
                LIMIT 1
            ", ['fk_sucursal' => $fkSucursal]);
            if (!$sucursal) {
                return ['success' => false, 'mensaje' => 'La sucursal seleccionada no esta activa en el catalogo.'];
            }

            $existente = $db->queryOne("
                SELECT id, activo
                FROM atlas_presupuesto_sucursal_detalle
                WHERE presupuesto_id = :presupuesto_id
                  AND fk_sucursal = :fk_sucursal
                LIMIT 1
            ", ['presupuesto_id' => $presupuestoId, 'fk_sucursal' => $fkSucursal]);
            if ($existente && (int)($existente['activo'] ?? 0) === 1) {
                return ['success' => false, 'mensaje' => 'Esta sucursal ya esta asignada al presupuesto.'];
            }

            $metaCreditosNueva = self::decimalPresupuesto($payload['meta_creditos'] ?? 0);
            $metaCashNueva = self::decimalPresupuesto($payload['meta_cash'] ?? 0);
            $validacionDistribuidor = self::validarPresupuestoSucursalDistribuidorOperativo(
                $db,
                $fkSucursal,
                $metaCreditosNueva,
                $metaCashNueva
            );
            if (!($validacionDistribuidor['success'] ?? false)) {
                return $validacionDistribuidor;
            }

            $usuarioId = (int)($payload['usuario_id'] ?? 0);
            $datos = [
                'presupuesto_id' => $presupuestoId,
                'fk_sucursal' => $fkSucursal,
                'sucursal' => self::strVal($sucursal['sucursal'] ?? ''),
                'distribuidor' => self::strVal($sucursal['distribuidor'] ?? ''),
                'asesor' => self::strVal($sucursal['asesor'] ?? ''),
                'asesor_persona_id' => self::nullableInt($sucursal['asesor_persona_id'] ?? null),
                'clasificacion_id' => self::nullableInt($sucursal['clasificacion_id'] ?? null),
                'meta_creditos' => $metaCreditosNueva,
                'meta_cash' => $metaCashNueva,
                'comisiona_a_partir_de' => self::nullableDecimalPresupuesto($payload['comisiona_a_partir_de'] ?? null),
                'usuario' => $usuarioId > 0 ? $usuarioId : null,
            ];

            $db->beginTransaction();
            $db->CRUD("
                INSERT INTO atlas_presupuesto_sucursal_detalle (
                    presupuesto_id, fk_sucursal, sucursal, distribuidor, asesor, asesor_persona_id, clasificacion_id,
                    meta_creditos, meta_cash, comisiona_a_partir_de, activo, updated_by
                ) VALUES (
                    :presupuesto_id, :fk_sucursal, :sucursal, :distribuidor, :asesor, :asesor_persona_id, :clasificacion_id,
                    :meta_creditos, :meta_cash, :comisiona_a_partir_de, 1, :usuario
                )
                ON DUPLICATE KEY UPDATE
                    sucursal = VALUES(sucursal),
                    distribuidor = VALUES(distribuidor),
                    asesor = VALUES(asesor),
                    asesor_persona_id = VALUES(asesor_persona_id),
                    clasificacion_id = VALUES(clasificacion_id),
                    meta_creditos = VALUES(meta_creditos),
                    meta_cash = VALUES(meta_cash),
                    comisiona_a_partir_de = VALUES(comisiona_a_partir_de),
                    activo = 1,
                    updated_by = VALUES(updated_by)
            ", $datos);

            $detalle = $db->queryOne("
                SELECT id
                FROM atlas_presupuesto_sucursal_detalle
                WHERE presupuesto_id = :presupuesto_id
                  AND fk_sucursal = :fk_sucursal
                LIMIT 1
            ", ['presupuesto_id' => $presupuestoId, 'fk_sucursal' => $fkSucursal]) ?: [];

            self::recalcularTotalesPresupuesto($db, $presupuestoId);
            self::registrarBitacoraPresupuesto($db, [
                'presupuesto_id' => $presupuestoId,
                'anio' => (int)$presupuesto['anio'],
                'mes' => (int)$presupuesto['mes'],
                'evento' => 'alta_sucursal',
                'descripcion' => 'Sucursal agregada manualmente al presupuesto.',
                'sucursal_detalle_id' => (int)($detalle['id'] ?? 0) ?: null,
                'fk_sucursal' => $fkSucursal,
                'meta_creditos_anterior' => 0,
                'meta_creditos_nueva' => $metaCreditosNueva,
                'meta_cash_anterior' => 0,
                'meta_cash_nueva' => $metaCashNueva,
                'usuario_id' => $usuarioId > 0 ? $usuarioId : null,
                'payload_json' => [
                    'tipo' => $existente ? 'alta_manual_reactivada' : 'alta_manual',
                    'sucursal' => $datos['sucursal'],
                    'distribuidor' => $datos['distribuidor'],
                    'asesor' => $datos['asesor'],
                ],
            ]);
            $db->commit();

            return [
                'success' => true,
                'mensaje' => 'Sucursal asignada al presupuesto.',
                'datos' => [
                    'detalle_id' => (int)($detalle['id'] ?? 0),
                    'fk_sucursal' => $fkSucursal,
                ],
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo asignar la sucursal.', 'error' => $e->getMessage()];
        }
    }

    public static function eliminarPresupuestoMes(array $payload): array
    {
        $id = (int)($payload['id'] ?? 0);
        if ($id <= 0) {
            return ['success' => false, 'mensaje' => 'Presupuesto invalido.'];
        }

        $db = new Database();
        self::asegurarPresupuestosAtlas($db);

        try {
            $presupuesto = $db->queryOne("SELECT id, anio, mes, nombre_mes, archivo_original, total_sucursales FROM atlas_presupuestos_mensuales WHERE id = :id AND activo = 1 LIMIT 1", ['id' => $id]);
            if (!$presupuesto) {
                return ['success' => false, 'mensaje' => 'No se encontro el presupuesto.'];
            }
            if (!self::presupuestoMesEsFuturo((int)$presupuesto['anio'], (int)$presupuesto['mes'])) {
                return ['success' => false, 'mensaje' => 'Solo se pueden borrar meses que aun no llegan.'];
            }

            $db->beginTransaction();
            self::registrarBitacoraPresupuesto($db, [
                'presupuesto_id' => $id,
                'anio' => (int)$presupuesto['anio'],
                'mes' => (int)$presupuesto['mes'],
                'evento' => 'eliminacion',
                'descripcion' => 'Presupuesto futuro eliminado.',
                'archivo_original' => $presupuesto['archivo_original'] ?? null,
                'total_sucursales' => (int)($presupuesto['total_sucursales'] ?? 0),
                'usuario_id' => (int)($payload['usuario_id'] ?? 0) ?: null,
            ]);
            $db->CRUD("DELETE FROM atlas_presupuesto_sucursal_detalle WHERE presupuesto_id = :id", ['id' => $id]);
            $db->CRUD("DELETE FROM atlas_presupuestos_mensuales WHERE id = :id", ['id' => $id]);
            $db->commit();

            return ['success' => true, 'mensaje' => 'Presupuesto futuro borrado.'];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo borrar el presupuesto.', 'error' => $e->getMessage()];
        }
    }

    private static function distribuidorDetieneOperacion(?string $estatus): bool
    {
        return in_array(strtolower(trim((string)$estatus)), ['bloqueado', 'pausado', 'inhabilitado'], true);
    }

    private static function getClasificacionesAtlasPorNombre(Database $db): array
    {
        $rows = $db->queryAll("
            SELECT id, nombre
            FROM atlas_catalogo_clasificaciones
            WHERE activo = 1
        ");

        $map = [];
        foreach ($rows as $row) {
            $nombre = self::strVal($row['nombre'] ?? '');
            if ($nombre === '') {
                continue;
            }
            $map[self::normalizarNombreCatalogoParaComparar($nombre)] = [
                'id' => (int)($row['id'] ?? 0),
                'nombre' => $nombre,
            ];
        }
        return $map;
    }

    private static function firmaNombrePersonaPresupuesto($nombre): string
    {
        $texto = self::normalizarNombreCatalogo($nombre);
        if ($texto === '') {
            return '';
        }
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        if ($ascii !== false) {
            $texto = $ascii;
        }
        $texto = mb_strtolower($texto, 'UTF-8');
        $texto = preg_replace('/[^a-z0-9\s]+/u', ' ', $texto) ?? '';
        $tokens = array_values(array_filter(preg_split('/\s+/', trim($texto)) ?: [], static fn($token) => $token !== ''));
        sort($tokens, SORT_STRING);
        return implode('|', $tokens);
    }

    private static function getPersonasPresupuestoPorNombre(Database $db): array
    {
        $rows = $db->queryAll("
            SELECT
                id,
                numero_empleado,
                user_name,
                TRIM(CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom)) AS nombre
            FROM persona
            WHERE TRIM(CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom)) <> ''
              AND (estatus IS NULL OR estatus = '' OR LOWER(TRIM(estatus)) NOT IN ('baja', 'transito de baja', 'inactivo'))
        ") ?: [];

        $map = [];
        $mapNumeroEmpleado = [];
        $personas = [];
        foreach ($rows as $row) {
            $firma = self::firmaNombrePersonaPresupuesto($row['nombre'] ?? '');
            if ($firma === '') {
                continue;
            }
            $persona = [
                'id' => (int)($row['id'] ?? 0),
                'nombre' => self::strVal($row['nombre'] ?? ''),
                'numero_empleado' => self::strVal($row['numero_empleado'] ?? ''),
                'user_name' => self::strVal($row['user_name'] ?? ''),
                '_firma_presupuesto' => $firma,
            ];
            $map[$firma][] = $persona;
            $numeroEmpleado = self::normalizarNumeroEmpleadoPresupuesto($persona['numero_empleado']);
            if ($numeroEmpleado !== '') {
                $mapNumeroEmpleado[$numeroEmpleado][] = $persona;
            }
            $personas[] = $persona;
        }

        return [
            'por_firma' => $map,
            'por_numero_empleado' => $mapNumeroEmpleado,
            'personas' => $personas,
        ];
    }

    private static function normalizarNumeroEmpleadoPresupuesto($numeroEmpleado): string
    {
        $numero = mb_strtolower(self::strVal($numeroEmpleado), 'UTF-8');
        return preg_replace('/[^a-z0-9]+/u', '', $numero) ?? '';
    }

    private static function resolverPersonaPresupuesto($nombre, $numeroEmpleado, array $catalogo): array
    {
        $nombre = self::strVal($nombre);
        $numeroOriginal = self::strVal($numeroEmpleado);
        $numero = self::normalizarNumeroEmpleadoPresupuesto($numeroOriginal);

        if ($numero !== '') {
            $porNumero = $catalogo['por_numero_empleado'][$numero] ?? [];
            if (count($porNumero) !== 1) {
                return [
                    'persona' => null,
                    'coincidencias' => $porNumero,
                    'falla' => count($porNumero) > 1
                        ? 'El numero de empleado coincide con mas de un colaborador. Revisa el numero en el Excel.'
                        : 'No encontramos este numero de empleado en el catalogo de colaboradores activos.',
                ];
            }

            $persona = $porNumero[0];
            if ($nombre !== '') {
                $porNombre = self::resolverPersonasPresupuestoPorNombre($nombre, $catalogo);
                $idsPorNombre = array_map(static fn(array $item): int => (int)($item['id'] ?? 0), $porNombre);
                if ($porNombre && !in_array((int)($persona['id'] ?? 0), $idsPorNombre, true)) {
                    return [
                        'persona' => null,
                        'coincidencias' => array_merge([$persona], $porNombre),
                        'falla' => 'El numero de empleado y el nombre del asesor apuntan a colaboradores distintos. Revisa ambos datos en el Excel.',
                    ];
                }
            }

            return ['persona' => $persona, 'coincidencias' => [$persona], 'falla' => ''];
        }

        if ($nombre === '') {
            return [
                'persona' => null,
                'coincidencias' => [],
                'falla' => 'El Excel no trae numero de empleado ni nombre de asesor para esta sucursal.',
            ];
        }

        $porNombre = self::resolverPersonasPresupuestoPorNombre($nombre, $catalogo);
        if (count($porNombre) !== 1) {
            return [
                'persona' => null,
                'coincidencias' => $porNombre,
                'falla' => count($porNombre) > 1
                    ? 'El nombre del asesor coincide con mas de un colaborador. Agrega el numero de empleado para identificarlo.'
                    : 'No encontramos este asesor en el catalogo de colaboradores activos. Agrega su numero de empleado o revisa que este registrado.',
            ];
        }

        return ['persona' => $porNombre[0], 'coincidencias' => $porNombre, 'falla' => ''];
    }

    private static function resolverPersonasPresupuestoPorNombre($nombre, array $catalogo): array
    {
        $firma = self::firmaNombrePersonaPresupuesto($nombre);
        if ($firma === '') {
            return [];
        }

        $exactas = $catalogo['por_firma'][$firma] ?? [];
        if ($exactas) {
            return $exactas;
        }

        $tokensExcel = explode('|', $firma);
        $candidatas = [];
        foreach ($catalogo['personas'] ?? [] as $persona) {
            $firmaPersona = self::strVal($persona['_firma_presupuesto'] ?? '');
            if ($firmaPersona === '') {
                $firmaPersona = self::firmaNombrePersonaPresupuesto($persona['nombre'] ?? '');
            }
            $tokensPersona = $firmaPersona !== '' ? explode('|', $firmaPersona) : [];
            if (count($tokensExcel) !== count($tokensPersona)) {
                continue;
            }

            $diferencias = 0;
            $coincidenciaSegura = true;
            foreach ($tokensExcel as $idx => $tokenExcel) {
                $tokenPersona = $tokensPersona[$idx] ?? '';
                if ($tokenExcel === $tokenPersona) {
                    continue;
                }

                $diferencias++;
                if (
                    $diferencias > 1
                    || min(strlen($tokenExcel), strlen($tokenPersona)) < 4
                    || levenshtein($tokenExcel, $tokenPersona) > 1
                ) {
                    $coincidenciaSegura = false;
                    break;
                }
            }

            if ($coincidenciaSegura && $diferencias === 1) {
                $candidatas[] = $persona;
            }
        }

        if ($candidatas) {
            return $candidatas;
        }

        if (count($tokensExcel) < 3) {
            return [];
        }

        foreach ($catalogo['personas'] ?? [] as $persona) {
            $firmaPersona = self::strVal($persona['_firma_presupuesto'] ?? '');
            if ($firmaPersona === '') {
                $firmaPersona = self::firmaNombrePersonaPresupuesto($persona['nombre'] ?? '');
            }
            $tokensPersona = $firmaPersona !== '' ? explode('|', $firmaPersona) : [];
            if (count($tokensPersona) !== count($tokensExcel) + 1) {
                continue;
            }
            if (!array_diff($tokensExcel, $tokensPersona)) {
                $candidatas[] = $persona;
            }
        }

        return $candidatas;
    }

    private static function getDistribuidorSucursalPresupuesto(Database $db, int $fkSucursal): ?array
    {
        if ($fkSucursal <= 0) {
            return null;
        }

        $row = $db->queryOne("
            SELECT
                d.id,
                COALESCE(d.nombre, '') AS nombre,
                COALESCE(d.estatus, 'activo') AS estatus,
                d.bloqueo_vigencia,
                DATE_FORMAT(d.bloqueo_fin_at, '%d/%m/%Y %H:%i') AS bloqueo_fin_at_fmt,
                COALESCE(d.motivo_bloqueo, '') AS motivo_bloqueo
            FROM atlas_catalogo_sucursales s
            INNER JOIN atlas_catalogo_distribuidores d ON d.id = s.distribuidor_id
            WHERE s.fk_sucursal = :fk_sucursal
            LIMIT 1
        ", ['fk_sucursal' => $fkSucursal]);

        return $row ?: null;
    }

    private static function validarPresupuestoSucursalDistribuidorOperativo(
        Database $db,
        int $fkSucursal,
        float $metaCreditos,
        float $metaCash,
        ?array $distribuidor = null
    ): array
    {
        $distribuidor = $distribuidor ?: self::getDistribuidorSucursalPresupuesto($db, $fkSucursal);
        $estatusDistribuidor = $distribuidor['estatus'] ?? $distribuidor['distribuidor_estatus'] ?? null;
        if (!$distribuidor || !self::distribuidorDetieneOperacion($estatusDistribuidor)) {
            return ['success' => true];
        }

        if (abs($metaCreditos) < 0.0001 && abs($metaCash) < 0.0001) {
            return ['success' => true, 'distribuidor' => $distribuidor];
        }

        $nombre = self::strVal($distribuidor['nombre'] ?? $distribuidor['distribuidor'] ?? 'El distribuidor');
        $estatus = self::strVal($estatusDistribuidor ?? 'detenido');
        return [
            'success' => false,
            'mensaje' => "$nombre esta $estatus. Mientras el distribuidor este pausado, bloqueado o inhabilitado, sus sucursales solo pueden quedar con presupuesto 0.",
            'distribuidor' => $nombre,
            'estatus' => $estatus,
        ];
    }

    public static function getSucursalesTemplatePresupuesto(): array
    {
        try {
            $db = new Database();
            self::asegurarColumnasPasoSucursal($db);
            self::asegurarResponsablesPersonaAtlas($db);
            return self::getSucursalesTemplatePresupuestoDesdeDb($db);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function getSucursalesTemplatePresupuestoMensual(int $anio, int $mes): array
    {
        try {
            $db = new Database();
            self::asegurarPresupuestosAtlas($db);
            self::asegurarColumnasPasoSucursal($db);
            self::asegurarResponsablesPersonaAtlas($db);
            $rows = self::getSucursalesTemplatePresupuestoDesdeDb($db);
            $presupuesto = $db->queryOne("
                SELECT id
                FROM atlas_presupuestos_mensuales
                WHERE anio = :anio
                  AND mes = :mes
                  AND activo = 1
                LIMIT 1
            ", ['anio' => $anio, 'mes' => $mes]);
            if (!$presupuesto) {
                return $rows;
            }

            $detalles = $db->queryAll("
                SELECT
                    d.fk_sucursal,
                    d.sucursal,
                    d.distribuidor,
                    d.asesor,
                    d.asesor_persona_id,
                    COALESCE(pase.numero_empleado, '') AS asesor_numero_empleado,
                    d.meta_creditos,
                    d.meta_cash,
                    d.comisiona_a_partir_de,
                    COALESCE(cls.nombre, '') AS clasificacion
                FROM atlas_presupuesto_sucursal_detalle d
                LEFT JOIN atlas_catalogo_clasificaciones cls ON cls.id = d.clasificacion_id
                LEFT JOIN persona pase ON pase.id = d.asesor_persona_id
                WHERE d.presupuesto_id = :presupuesto_id
                  AND d.activo = 1
            ", ['presupuesto_id' => (int)$presupuesto['id']]) ?: [];
            if (!$detalles) {
                return $rows;
            }

            $catalogoPorFk = [];
            foreach ($rows as $row) {
                $fkSucursal = (int)($row['fk_sucursal'] ?? 0);
                if ($fkSucursal > 0) {
                    $catalogoPorFk[$fkSucursal] = $row;
                }
            }

            $templateRows = [];
            foreach ($detalles as $detalle) {
                $fkSucursal = (int)($detalle['fk_sucursal'] ?? 0);
                if ($fkSucursal <= 0) {
                    continue;
                }
                $row = $catalogoPorFk[$fkSucursal] ?? [
                    'fk_sucursal' => $fkSucursal,
                    'distribuidor' => self::strVal($detalle['distribuidor'] ?? ''),
                    'sucursal' => self::strVal($detalle['sucursal'] ?? ''),
                    'divisional' => '',
                    'regional' => '',
                    'supervisor' => '',
                    'asesor' => '',
                    'estado' => '',
                    'clasificacion' => '',
                ];
                $row['asesor'] = self::strVal($detalle['asesor'] ?? $row['asesor'] ?? '');
                $row['asesor_numero_empleado'] = self::strVal($detalle['asesor_numero_empleado'] ?? $row['asesor_numero_empleado'] ?? '');
                $row['clasificacion'] = self::strVal($detalle['clasificacion'] ?? '');
                $row['meta_creditos'] = self::decimalPresupuesto($detalle['meta_creditos'] ?? 0);
                $row['meta_cash'] = self::decimalPresupuesto($detalle['meta_cash'] ?? 0);
                $row['comisiona_a_partir_de'] = self::nullableDecimalPresupuesto($detalle['comisiona_a_partir_de'] ?? null);
                $templateRows[] = $row;
            }
            usort($templateRows, static function (array $left, array $right): int {
                return strcasecmp(
                    self::strVal($left['sucursal'] ?? ''),
                    self::strVal($right['sucursal'] ?? '')
                ) ?: ((int)($left['fk_sucursal'] ?? 0) <=> (int)($right['fk_sucursal'] ?? 0));
            });

            return $templateRows;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private static function getSucursalesTemplatePresupuestoDesdeDb(Database $db): array
    {
        return $db->queryAll("
            SELECT
                s.fk_sucursal,
                COALESCE(d.nombre, '') AS distribuidor,
                COALESCE(d.estatus, 'activo') AS distribuidor_estatus,
                COALESCE(s.sucursal, '') AS sucursal,
                '' AS divisional,
                '' AS regional,
                COALESCE(NULLIF(TRIM(CONCAT_WS(' ', psup.nombres, psup.segundo_nombre, psup.apellidop, psup.apellidom)), ''), sup.nombre, '') AS supervisor,
                s.asesor_persona_id,
                COALESCE(NULLIF(TRIM(CONCAT_WS(' ', pase.nombres, pase.segundo_nombre, pase.apellidop, pase.apellidom)), ''), ase.nombre, '') AS asesor,
                COALESCE(pase.numero_empleado, '') AS asesor_numero_empleado,
                COALESCE(s.estado, '') AS estado,
                COALESCE(cls.nombre, '') AS clasificacion
            FROM atlas_catalogo_sucursales s
            LEFT JOIN atlas_catalogo_distribuidores d ON d.id = s.distribuidor_id
            LEFT JOIN atlas_catalogo_supervisores sup ON sup.id = s.supervisor_id
            LEFT JOIN persona psup ON psup.id = s.supervisor_persona_id
            LEFT JOIN atlas_catalogo_asesores ase ON ase.id = s.asesor_id
            LEFT JOIN persona pase ON pase.id = s.asesor_persona_id
            LEFT JOIN atlas_catalogo_clasificaciones cls ON cls.id = s.clasificacion_id
            WHERE s.activo = 1
            ORDER BY s.sucursal ASC, s.fk_sucursal ASC
        ") ?: [];
    }

    private static function getDistribuidorPresupuestoPorNombre(Database $db, string $nombre): ?array
    {
        $nombre = self::strVal($nombre);
        if ($nombre === '') {
            return null;
        }

        $row = $db->queryOne("
            SELECT id, nombre, nombre_comercial, estatus, activo
            FROM atlas_catalogo_distribuidores
            WHERE UPPER(TRIM(COALESCE(nombre, ''))) COLLATE utf8mb4_unicode_ci
                      = UPPER(TRIM(:nombre)) COLLATE utf8mb4_unicode_ci
               OR UPPER(TRIM(COALESCE(nombre_comercial, ''))) COLLATE utf8mb4_unicode_ci
                      = UPPER(TRIM(:nombre)) COLLATE utf8mb4_unicode_ci
            ORDER BY activo DESC, id ASC
            LIMIT 1
        ", ['nombre' => $nombre]);

        return $row ?: null;
    }

    private static function asegurarDistribuidorDesdePresupuesto(
        Database $db,
        string $nombre,
        int $usuarioId = 0
    ): array {
        $nombre = mb_substr(self::strVal($nombre), 0, 180);
        if ($nombre === '') {
            throw new \RuntimeException('Cada sucursal nueva del presupuesto debe indicar su distribuidor.');
        }

        $existente = self::getDistribuidorPresupuestoPorNombre($db, $nombre);
        if ($existente) {
            return [
                'id' => (int)$existente['id'],
                'creado' => false,
                'nombre' => self::strVal($existente['nombre'] ?? $existente['nombre_comercial'] ?? $nombre),
                'registro' => $existente,
            ];
        }

        $usuario = $usuarioId > 0 ? $usuarioId : null;
        $insertados = $db->CRUD("
            INSERT INTO atlas_catalogo_distribuidores
                (nombre, nombre_comercial, estatus, presencia_fisica, activo, observaciones, created_by, updated_by)
            VALUES
                (:nombre, :nombre_comercial, 'activo', 0, 1, :observaciones, :usuario, :usuario)
            ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)
        ", [
            'nombre' => $nombre,
            'nombre_comercial' => $nombre,
            'observaciones' => 'Alta permanente desde presupuesto Excel. Datos comerciales por completar.',
            'usuario' => $usuario,
        ]);
        $id = $db->lastInsertId();
        if ($id <= 0) {
            $existente = self::getDistribuidorPresupuestoPorNombre($db, $nombre);
            $id = (int)($existente['id'] ?? 0);
        }
        if ($id <= 0) {
            throw new \RuntimeException("No se pudo registrar el distribuidor '{$nombre}' en el catalogo.");
        }

        $creado = $insertados > 0;
        if ($creado) {
            self::registrarBitacoraDistribuidor($db, $id, null, [
                'estatus' => 'activo',
                'motivo_bloqueo' => null,
                'bloqueo_vigencia' => null,
                'bloqueo_fin_at' => null,
                'updated_by' => $usuario,
            ]);
        }

        return ['id' => $id, 'creado' => $creado, 'nombre' => $nombre];
    }

    private static function asegurarSucursalDesdePresupuesto(
        Database $db,
        array $fila,
        int $usuarioId = 0
    ): array {
        $fkSucursal = (int)($fila['fk_sucursal'] ?? 0);
        $sucursal = mb_substr(self::strVal($fila['sucursal'] ?? ''), 0, 180);
        if ($fkSucursal <= 0 || $sucursal === '') {
            throw new \RuntimeException('Cada sucursal nueva del presupuesto debe indicar una PK y un nombre validos.');
        }

        $existente = $db->queryOne(
            "SELECT
                s.id,
                s.distribuidor_id,
                s.sucursal,
                COALESCE(d.nombre, d.nombre_comercial, '') AS distribuidor
             FROM atlas_catalogo_sucursales s
             LEFT JOIN atlas_catalogo_distribuidores d ON d.id = s.distribuidor_id
             WHERE s.fk_sucursal = :fk_sucursal
             LIMIT 1",
            ['fk_sucursal' => $fkSucursal]
        );
        if ($existente) {
            return [
                'id' => (int)$existente['id'],
                'creada' => false,
                'distribuidor_creado' => false,
                'distribuidor_id' => (int)$existente['distribuidor_id'],
                'fk_sucursal' => $fkSucursal,
                'sucursal' => self::strVal($existente['sucursal'] ?? $sucursal),
                'distribuidor' => self::strVal($existente['distribuidor'] ?? $fila['distribuidor'] ?? ''),
            ];
        }

        $distribuidor = self::asegurarDistribuidorDesdePresupuesto(
            $db,
            self::strVal($fila['distribuidor'] ?? ''),
            $usuarioId
        );
        $fechaCargaExcel = self::nullableStr($fila['fecha_carga_excel'] ?? null);
        $insertadas = $db->CRUD("
            INSERT INTO atlas_catalogo_sucursales
                (fk_sucursal, distribuidor_id, sucursal, estado, asesor_persona_id, clasificacion_id,
                 activo, paso_datos_completos, paso_asignacion_completa, origen_alta, fecha_carga_excel)
            VALUES
                (:fk_sucursal, :distribuidor_id, :sucursal, :estado, :asesor_persona_id, :clasificacion_id,
                 1, 0, 0, 'presupuesto_excel', COALESCE(:fecha_carga_excel, CURRENT_TIMESTAMP))
            ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)
        ", [
            'fk_sucursal' => $fkSucursal,
            'distribuidor_id' => (int)$distribuidor['id'],
            'sucursal' => $sucursal,
            'estado' => self::nullableStr($fila['estado'] ?? null),
            'asesor_persona_id' => self::nullableInt($fila['asesor_persona_id'] ?? null),
            'clasificacion_id' => self::nullableInt($fila['clasificacion_id'] ?? null),
            'fecha_carga_excel' => $fechaCargaExcel,
        ]);
        $id = $db->lastInsertId();
        if ($id <= 0) {
            $existente = $db->queryOne(
                'SELECT id FROM atlas_catalogo_sucursales WHERE fk_sucursal = :fk_sucursal LIMIT 1',
                ['fk_sucursal' => $fkSucursal]
            );
            $id = (int)($existente['id'] ?? 0);
        }
        if ($id <= 0) {
            throw new \RuntimeException("No se pudo registrar permanentemente la sucursal FK {$fkSucursal}.");
        }

        return [
            'id' => $id,
            'creada' => $insertadas > 0,
            'distribuidor_creado' => !empty($distribuidor['creado']),
            'distribuidor_id' => (int)$distribuidor['id'],
            'fk_sucursal' => $fkSucursal,
            'sucursal' => $sucursal,
            'distribuidor' => self::strVal($distribuidor['nombre'] ?? $fila['distribuidor'] ?? ''),
        ];
    }

    private static function sincronizarCatalogosDesdePresupuestos(
        Database $db,
        int $usuarioId = 0,
        array $fksSucursal = []
    ): array {
        $fksSucursal = array_values(array_unique(array_filter(
            array_map('intval', $fksSucursal),
            static fn(int $fk): bool => $fk > 0
        )));
        $params = [];
        $filtroFks = '';
        if ($fksSucursal) {
            $placeholders = [];
            foreach ($fksSucursal as $index => $fkSucursal) {
                $key = 'fk_' . $index;
                $placeholders[] = ':' . $key;
                $params[$key] = $fkSucursal;
            }
            $filtroFks = ' AND pd.fk_sucursal IN (' . implode(', ', $placeholders) . ')';
        }

        $transaccionPropia = !$db->inTransaction();
        if ($transaccionPropia) {
            $db->beginTransaction();
        }

        try {
            $filas = $db->queryAll("
                SELECT
                    pd.fk_sucursal,
                    pd.sucursal,
                    pd.distribuidor,
                    pd.asesor_persona_id,
                    pd.clasificacion_id,
                    nuevas.fecha_carga_excel
                FROM atlas_presupuesto_sucursal_detalle pd
                INNER JOIN (
                    SELECT
                        pdh.fk_sucursal,
                        MAX(pdh.id) AS detalle_id,
                        MIN(pdh.fecha_alta) AS fecha_carga_excel
                    FROM atlas_presupuesto_sucursal_detalle pdh
                    INNER JOIN atlas_presupuestos_mensuales ph
                            ON ph.id = pdh.presupuesto_id
                           AND ph.activo = 1
                    WHERE pdh.activo = 1
                    GROUP BY pdh.fk_sucursal
                ) nuevas ON nuevas.detalle_id = pd.id
                LEFT JOIN atlas_catalogo_sucursales s ON s.fk_sucursal = pd.fk_sucursal
                WHERE s.id IS NULL
                {$filtroFks}
                ORDER BY pd.id ASC
            ", $params) ?: [];

            $resultado = [
                'sucursales_creadas' => 0,
                'distribuidores_creados' => 0,
                'omitidas' => 0,
                'detalle_sucursales_creadas' => [],
                'detalle_distribuidores_creados' => [],
                'detalle_omitidas' => [],
            ];
            foreach ($filas as $fila) {
                if (self::strVal($fila['sucursal'] ?? '') === '' || self::strVal($fila['distribuidor'] ?? '') === '') {
                    $resultado['omitidas']++;
                    $resultado['detalle_omitidas'][] = [
                        'fk_sucursal' => (int)($fila['fk_sucursal'] ?? 0),
                        'sucursal' => self::strVal($fila['sucursal'] ?? ''),
                        'distribuidor' => self::strVal($fila['distribuidor'] ?? ''),
                    ];
                    continue;
                }
                $alta = self::asegurarSucursalDesdePresupuesto($db, $fila, $usuarioId);
                if (!empty($alta['creada'])) {
                    $resultado['sucursales_creadas']++;
                    $resultado['detalle_sucursales_creadas'][] = [
                        'id' => (int)($alta['id'] ?? 0),
                        'fk_sucursal' => (int)($alta['fk_sucursal'] ?? $fila['fk_sucursal'] ?? 0),
                        'sucursal' => self::strVal($alta['sucursal'] ?? $fila['sucursal'] ?? ''),
                        'distribuidor_id' => (int)($alta['distribuidor_id'] ?? 0),
                        'distribuidor' => self::strVal($alta['distribuidor'] ?? $fila['distribuidor'] ?? ''),
                    ];
                }
                if (!empty($alta['distribuidor_creado'])) {
                    $resultado['distribuidores_creados']++;
                    $resultado['detalle_distribuidores_creados'][] = [
                        'id' => (int)($alta['distribuidor_id'] ?? 0),
                        'distribuidor' => self::strVal($alta['distribuidor'] ?? $fila['distribuidor'] ?? ''),
                    ];
                }
            }

            if ($transaccionPropia) {
                $db->commit();
            }
            return $resultado;
        } catch (\Throwable $e) {
            if ($transaccionPropia && $db->inTransaction()) {
                $db->rollback();
            }
            throw $e;
        }
    }

    private static function getRegistrosCatalogoExcelPorFks(
        Database $db,
        array $fksSucursal,
        array $sincronizacion = []
    ): array {
        $fksSucursal = array_values(array_unique(array_filter(
            array_map('intval', $fksSucursal),
            static fn(int $fkSucursal): bool => $fkSucursal > 0
        )));
        $resultado = ['sucursales' => [], 'distribuidores' => []];
        if (!$fksSucursal) {
            return $resultado;
        }

        $params = [];
        $placeholders = [];
        foreach ($fksSucursal as $index => $fkSucursal) {
            $key = 'catalogo_fk_' . $index;
            $params[$key] = $fkSucursal;
            $placeholders[] = ':' . $key;
        }
        $sucursalesCreadasAhora = array_fill_keys(array_map(
            static fn(array $item): int => (int)($item['id'] ?? 0),
            (array)($sincronizacion['detalle_sucursales_creadas'] ?? [])
        ), true);
        $distribuidoresCreadosAhora = array_fill_keys(array_map(
            static fn(array $item): int => (int)($item['id'] ?? 0),
            (array)($sincronizacion['detalle_distribuidores_creados'] ?? [])
        ), true);

        $rows = $db->queryAll("
            SELECT
                s.id,
                s.fk_sucursal,
                s.sucursal,
                s.distribuidor_id,
                COALESCE(d.nombre, d.nombre_comercial, '') AS distribuidor,
                s.fecha_carga_excel,
                d.observaciones AS distribuidor_observaciones,
                d.fecha_alta AS distribuidor_fecha_alta
            FROM atlas_catalogo_sucursales s
            LEFT JOIN atlas_catalogo_distribuidores d ON d.id = s.distribuidor_id
            WHERE s.origen_alta = 'presupuesto_excel'
              AND s.fk_sucursal IN (" . implode(', ', $placeholders) . ")
            ORDER BY s.fecha_carga_excel DESC, s.fk_sucursal ASC
        ", $params) ?: [];

        $distribuidores = [];
        foreach ($rows as $row) {
            $sucursalId = (int)($row['id'] ?? 0);
            $distribuidorId = (int)($row['distribuidor_id'] ?? 0);
            $resultado['sucursales'][] = [
                'id' => $sucursalId,
                'fk_sucursal' => (int)($row['fk_sucursal'] ?? 0),
                'sucursal' => self::strVal($row['sucursal'] ?? ''),
                'distribuidor_id' => $distribuidorId ?: null,
                'distribuidor' => self::strVal($row['distribuidor'] ?? ''),
                'estado' => isset($sucursalesCreadasAhora[$sucursalId])
                    ? 'incorporado_ahora'
                    : 'registrado',
                'fecha_registro' => self::nullableStr($row['fecha_carga_excel'] ?? null),
            ];

            $esDistribuidorExcel = str_starts_with(
                self::strVal($row['distribuidor_observaciones'] ?? ''),
                'Alta permanente desde presupuesto Excel.'
            );
            if ($distribuidorId <= 0 || !$esDistribuidorExcel || isset($distribuidores[$distribuidorId])) {
                continue;
            }
            $distribuidores[$distribuidorId] = [
                'id' => $distribuidorId,
                'distribuidor' => self::strVal($row['distribuidor'] ?? ''),
                'estado' => isset($distribuidoresCreadosAhora[$distribuidorId])
                    ? 'incorporado_ahora'
                    : 'registrado',
                'fecha_registro' => self::nullableStr($row['distribuidor_fecha_alta'] ?? null),
            ];
        }
        $resultado['distribuidores'] = array_values($distribuidores);
        return $resultado;
    }

    private static function getSucursalesCatalogoPresupuestoPorFk(Database $db): array
    {
        $rows = $db->queryAll("
            SELECT
                s.fk_sucursal,
                s.activo,
                COALESCE(s.sucursal, '') AS sucursal,
                COALESCE(d.nombre, '') AS distribuidor,
                COALESCE(d.estatus, 'activo') AS distribuidor_estatus,
                COALESCE(cls.nombre, '') AS clasificacion
            FROM atlas_catalogo_sucursales s
            LEFT JOIN atlas_catalogo_distribuidores d ON d.id = s.distribuidor_id
            LEFT JOIN atlas_catalogo_clasificaciones cls ON cls.id = s.clasificacion_id
        ") ?: [];

        $porFk = [];
        foreach ($rows as $row) {
            $fkSucursal = (int)($row['fk_sucursal'] ?? 0);
            if ($fkSucursal > 0) {
                $porFk[$fkSucursal] = $row;
            }
        }
        return $porFk;
    }

    private static function recalcularTotalesPresupuesto(Database $db, int $presupuestoId): void
    {
        $tot = $db->queryOne("
            SELECT
                COUNT(*) AS total_sucursales,
                COALESCE(SUM(meta_creditos), 0) AS total_creditos,
                COALESCE(SUM(meta_cash), 0) AS total_cash
            FROM atlas_presupuesto_sucursal_detalle
            WHERE presupuesto_id = :id
              AND activo = 1
        ", ['id' => $presupuestoId]) ?: [];

        $db->CRUD("
            UPDATE atlas_presupuestos_mensuales
            SET total_sucursales = :total_sucursales,
                total_creditos = :total_creditos,
                total_cash = :total_cash
            WHERE id = :id
        ", [
            'total_sucursales' => (int)($tot['total_sucursales'] ?? 0),
            'total_creditos' => (float)($tot['total_creditos'] ?? 0),
            'total_cash' => (float)($tot['total_cash'] ?? 0),
            'id' => $presupuestoId,
        ]);
    }

    private static function presupuestoMesEsFuturo(int $anio, int $mes): bool
    {
        try {
            $tz = new \DateTimeZone('America/Mexico_City');
            $objetivo = new \DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $anio, $mes), $tz);
            $actual = new \DateTimeImmutable('first day of this month 00:00:00', $tz);
            return $objetivo > $actual;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function nombreMes(int $mes): string
    {
        $nombres = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
        ];
        return $nombres[$mes] ?? 'Mes';
    }

    private static function decimalPresupuesto($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_numeric($value)) {
            return (float)$value;
        }
        $text = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', (string)$value));
        return is_numeric($text) ? (float)$text : 0.0;
    }

    private static function decimalPresupuestoPersistible($value): float
    {
        return round(self::decimalPresupuesto($value), 2, PHP_ROUND_HALF_UP);
    }

    private static function valorPresupuestoEsNumerico($value): bool
    {
        if ($value === null || trim((string)$value) === '') {
            return true;
        }
        if (is_numeric($value)) {
            return true;
        }
        $text = preg_replace('/[\s,$]/u', '', trim((string)$value));
        return $text !== '' && is_numeric($text);
    }

    private static function nullableDecimalPresupuesto($value): ?float
    {
        if ($value === null || trim((string)$value) === '') {
            return null;
        }
        return self::decimalPresupuesto($value);
    }

    private static function nullableDecimalPresupuestoPersistible($value): ?float
    {
        if ($value === null || trim((string)$value) === '') {
            return null;
        }
        return self::decimalPresupuestoPersistible($value);
    }

    public static function getRiesgosOperativos(): array
    {
        try {
            $db = new Database();
            self::asegurarPermisosSucursalesAtlas($db);
            self::asegurarDistribuidoresAtlas($db);
            self::asegurarColumnasPasoSucursal($db);

            $riesgosLocales = $db->queryAll("
                SELECT
                    d.id AS distribuidor_id,
                    d.nombre AS distribuidor,
                    COALESCE(d.estatus, CASE WHEN COALESCE(d.activo, 1) = 1 THEN 'activo' ELSE 'inactivo' END) AS estatus_distribuidor,
                    d.activo AS distribuidor_activo,
                    d.motivo_bloqueo,
                    d.bloqueo_vigencia,
                    DATE_FORMAT(d.bloqueo_fin_at, '%d/%m/%Y %H:%i') AS bloqueo_fin_at_fmt,
                    DATE_FORMAT(d.fecha_baja, '%d/%m/%Y %H:%i') AS fecha_baja_fmt,
                    s.id AS sucursal_id,
                    s.fk_sucursal,
                    s.sucursal,
                    s.activo AS sucursal_activa,
                    COALESCE(NULLIF(TRIM(s.direccion_sucursal), ''), TRIM(CONCAT_WS(', ', NULLIF(s.calle, ''), NULLIF(s.numero_exterior, ''), NULLIF(s.colonia, ''), NULLIF(s.municipio, ''), NULLIF(s.estado, '')))) AS direccion
                FROM atlas_catalogo_distribuidores d
                LEFT JOIN atlas_catalogo_sucursales s ON s.distribuidor_id = d.id
                WHERE COALESCE(d.activo, 1) = 0
                   OR LOWER(TRIM(COALESCE(d.estatus, ''))) IN ('inactivo', 'suspendido', 'bloqueado', 'pausado', 'inhabilitado')
                   OR d.fecha_baja IS NOT NULL
                ORDER BY d.nombre ASC, s.sucursal ASC
            ");

            $fks = [];
            foreach ($riesgosLocales as $row) {
                $fk = (int)($row['fk_sucursal'] ?? 0);
                if ($fk > 0) {
                    $fks[$fk] = $fk;
                }
            }

            $maxi = [
                'disponible' => true,
                'mensaje' => 'Venta Maxi consultada correctamente.',
                'por_sucursal' => [],
            ];
            if ($fks) {
                try {
                    $maxi['por_sucursal'] = self::getVentasMaxiPorSucursales(array_values($fks));
                } catch (\Throwable $e) {
                    $maxi['disponible'] = false;
                    $maxi['mensaje'] = 'No se pudo consultar Maxi en este momento. Se muestra solo el riesgo local.';
                }
            }

            $registros = [];
            $distribuidores = [];
            $sucursales = [];
            $conVentaMaxi = 0;
            $monto90 = 0.0;
            foreach ($riesgosLocales as $row) {
                $fk = (int)($row['fk_sucursal'] ?? 0);
                $venta = $fk > 0 ? ($maxi['por_sucursal'][$fk] ?? []) : [];
                $ventas30 = (int)($venta['ventas_30d'] ?? 0);
                $ventas90 = (int)($venta['ventas_90d'] ?? 0);
                $monto30 = (float)($venta['monto_30d'] ?? 0);
                $montoSucursal90 = (float)($venta['monto_90d'] ?? 0);
                $tieneVenta = $ventas90 > 0;
                if ($tieneVenta) {
                    $conVentaMaxi++;
                    $monto90 += $montoSucursal90;
                }
                if (!empty($row['distribuidor_id'])) {
                    $distribuidores[(int)$row['distribuidor_id']] = true;
                }
                if ($fk > 0) {
                    $sucursales[$fk] = true;
                }
                $estatus = trim((string)($row['estatus_distribuidor'] ?? ''));
                $motivo = trim((string)($row['motivo_bloqueo'] ?? ''));
                $registros[] = [
                    'distribuidor_id' => (int)($row['distribuidor_id'] ?? 0),
                    'distribuidor' => $row['distribuidor'] ?? 'Sin distribuidor',
                    'estatus_distribuidor' => $estatus !== '' ? $estatus : 'inactivo',
                    'motivo_bloqueo' => $motivo !== '' ? $motivo : 'Sin motivo capturado',
                    'bloqueo_vigencia' => $row['bloqueo_vigencia'] ?? '',
                    'bloqueo_fin_at_fmt' => $row['bloqueo_fin_at_fmt'] ?? '',
                    'fecha_baja_fmt' => $row['fecha_baja_fmt'] ?? '',
                    'sucursal_id' => (int)($row['sucursal_id'] ?? 0),
                    'fk_sucursal' => $fk,
                    'sucursal' => $row['sucursal'] ?: 'Sin sucursal vinculada',
                    'direccion' => $row['direccion'] ?: 'Sin direccion',
                    'ventas_30d' => $ventas30,
                    'ventas_90d' => $ventas90,
                    'monto_30d' => $monto30,
                    'monto_90d' => $montoSucursal90,
                    'monto_30d_fmt' => '$' . number_format($monto30, 2),
                    'monto_90d_fmt' => '$' . number_format($montoSucursal90, 2),
                    'ultima_venta' => $venta['ultima_venta'] ?? '',
                    'ultima_venta_fmt' => self::formatearFechaCorta($venta['ultima_venta'] ?? null),
                    'nivel_riesgo' => $tieneVenta ? 'alto' : 'controlado',
                    'tiene_venta_maxi' => $tieneVenta ? 1 : 0,
                ];
            }

            return [
                'success' => true,
                'mensaje' => 'Riesgos operativos obtenidos.',
                'datos' => $registros,
                'totales' => [
                    'distribuidores_detenidos' => count($distribuidores),
                    'sucursales_detenidas' => count($sucursales),
                    'sucursales_con_venta_maxi' => $conVentaMaxi,
                    'monto_90d' => $monto90,
                    'monto_90d_fmt' => '$' . number_format($monto90, 2),
                    'maxi_disponible' => $maxi['disponible'] ? 1 : 0,
                    'maxi_mensaje' => $maxi['mensaje'],
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudieron obtener los riesgos operativos.',
                'error' => $e->getMessage(),
            ];
        }
    }

    private static function getVentasMaxiPorSucursales(array $fks): array
    {
        $fks = array_values(array_unique(array_filter(array_map('intval', $fks), static fn($fk) => $fk > 0)));
        if (!$fks) {
            return [];
        }
        $pdo = self::maxiPdoSeguro();
        $resultado = [];
        foreach (array_chunk($fks, 120) as $chunk) {
            $placeholders = [];
            $params = [];
            foreach ($chunk as $idx => $fk) {
                $key = ':fk' . $idx;
                $placeholders[] = $key;
                $params[$key] = $fk;
            }
            $sql = "
                SELECT
                    u.fk_sucursal,
                    COUNT(*) AS ventas_90d,
                    COALESCE(SUM(o.monto_financiar), 0) AS monto_90d,
                    SUM(CASE WHEN o.fecha_hora >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS ventas_30d,
                    COALESCE(SUM(CASE WHEN o.fecha_hora >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN o.monto_financiar ELSE 0 END), 0) AS monto_30d,
                    MAX(o.fecha_hora) AS ultima_venta
                FROM oferta o
                INNER JOIN usuario u ON u.pk_usuario = o.fk_usuario_creacion
                WHERE o.estatus = 1
                  AND u.fk_sucursal IN (" . implode(',', $placeholders) . ")
                  AND o.fecha_hora >= DATE_SUB(NOW(), INTERVAL 90 DAY)
                GROUP BY u.fk_sucursal
            ";
            $stmt = $pdo->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, \PDO::PARAM_INT);
            }
            $stmt->execute();
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $fk = (int)($row['fk_sucursal'] ?? 0);
                if ($fk <= 0) {
                    continue;
                }
                $resultado[$fk] = [
                    'ventas_90d' => (int)($row['ventas_90d'] ?? 0),
                    'monto_90d' => (float)($row['monto_90d'] ?? 0),
                    'ventas_30d' => (int)($row['ventas_30d'] ?? 0),
                    'monto_30d' => (float)($row['monto_30d'] ?? 0),
                    'ultima_venta' => $row['ultima_venta'] ?? null,
                ];
            }
        }
        return $resultado;
    }

    private static function maxiPdoSeguro(): \PDO
    {
        $cfg = self::maxiConfigSeguro();
        foreach (['host', 'database', 'user', 'password'] as $key) {
            if (trim((string)($cfg[$key] ?? '')) === '') {
                throw new \RuntimeException('Configuracion Maxi incompleta para lectura.');
            }
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $cfg['host'],
            $cfg['port'] ?: '3306',
            $cfg['database']
        );
        return new \PDO($dsn, $cfg['user'], $cfg['password'], [
            \PDO::ATTR_PERSISTENT => false,
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_TIMEOUT => 5,
            \PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    private static function maxiConfigSeguro(): array
    {
        $values = [];
        $configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'ConfigApi.php';
        if (!function_exists('config_api_load_from_db') && is_file($configPath)) {
            require_once $configPath;
        }
        if (function_exists('config_api_load_from_db')) {
            $loaded = config_api_load_from_db();
            if (is_array($loaded)) {
                $values = $loaded;
            }
        }
        $pick = static function (array $keys, ?string $default = null) use ($values): ?string {
            foreach ($keys as $key) {
                $value = getenv($key);
                if ($value !== false && trim((string)$value) !== '') {
                    return (string)$value;
                }
                if (isset($_ENV[$key]) && trim((string)$_ENV[$key]) !== '') {
                    return (string)$_ENV[$key];
                }
                if (isset($_SERVER[$key]) && trim((string)$_SERVER[$key]) !== '') {
                    return (string)$_SERVER[$key];
                }
                if (isset($values[$key]) && trim((string)$values[$key]) !== '') {
                    return (string)$values[$key];
                }
            }
            return $default;
        };
        return [
            'host' => $pick(['DB_MAXI_HOST', 'MAXI_PROD_DB_HOST']),
            'port' => $pick(['DB_MAXI_PORT', 'MAXI_PROD_DB_PORT'], '3306'),
            'database' => $pick(['DB_MAXI_DATABASE', 'DB_MAXI_NAME', 'MAXI_PROD_DB_NAME']),
            'user' => $pick(['DB_MAXI_USER', 'MAXI_PROD_DB_USER']),
            'password' => $pick(['DB_MAXI_PASSWORD', 'DB_MAXI_PASS', 'MAXI_PROD_DB_PASSWORD']),
        ];
    }

    private static function formatearFechaCorta($fecha): string
    {
        if (!$fecha) {
            return '';
        }
        try {
            $dt = new \DateTimeImmutable((string)$fecha);
            return $dt->format('d/m/Y H:i');
        } catch (\Throwable $e) {
            return (string)$fecha;
        }
    }

    private static function sincronizarTiposGestionDesdeGestiones(Database $db): void
    {
        $rows = $db->queryAll("
            SELECT DISTINCT TRIM(tipo_gestion) AS nombre
            FROM atlas_catalogo_gestion
            WHERE TRIM(COALESCE(tipo_gestion, '')) <> ''
            ORDER BY nombre ASC
        ");
        foreach ($rows as $idx => $row) {
            $nombre = self::strVal($row['nombre'] ?? '');
            if ($nombre === '') {
                continue;
            }
            $tipo = self::obtenerOCrearTipoGestionComercial($db, $nombre);
            if (!empty($tipo['id'])) {
                $db->CRUD(
                    "UPDATE atlas_catalogo_gestion
                     SET tipo_gestion_id = :tipo_id
                     WHERE TRIM(COALESCE(tipo_gestion, '')) = :nombre
                       AND (tipo_gestion_id IS NULL OR tipo_gestion_id = 0)",
                    ['tipo_id' => (int)$tipo['id'], 'nombre' => $nombre]
                );
            }
        }
    }

    public static function getCatalogosComerciales(): array
    {
        try {
            $db = new Database();
            self::asegurarTablasCatalogosComerciales($db);
            $dictamenes = $db->queryAll("
                SELECT id, codigo_estatus, clave, nombre, objetivo, orden, activo, estado_registro,
                       fecha_actualizacion AS fecha_actualizacion_raw,
                       DATE_FORMAT(fecha_actualizacion, '%d/%m/%Y %H:%i') AS fecha_actualizacion_fmt
                FROM atlas_catalogo_dictamen
                ORDER BY orden ASC, nombre ASC, id ASC
            ");
            $subestatus = $db->queryAll("
                SELECT s.id, s.dictamen_id, d.nombre AS dictamen_nombre, d.codigo_estatus, s.clave, s.nombre,
                       s.orden, s.activo, s.estado_registro,
                       s.fecha_actualizacion AS fecha_actualizacion_raw,
                       DATE_FORMAT(s.fecha_actualizacion, '%d/%m/%Y %H:%i') AS fecha_actualizacion_fmt
                FROM atlas_dictamen_sub_estatus s
                INNER JOIN atlas_catalogo_dictamen d ON d.id = s.dictamen_id
                ORDER BY s.orden ASC, d.orden ASC, s.nombre ASC, s.id ASC
            ");
            $tiposGestion = $db->queryAll("
                SELECT id, clave, nombre, orden, activo, estado_registro,
                       fecha_actualizacion AS fecha_actualizacion_raw,
                       DATE_FORMAT(fecha_actualizacion, '%d/%m/%Y %H:%i') AS fecha_actualizacion_fmt
                FROM atlas_catalogo_tipos_gestion
                ORDER BY orden ASC, nombre ASC, id ASC
            ");
            $gestiones = $db->queryAll("
                SELECT g.id, g.dictamen_id, d.nombre AS dictamen_nombre,
                       COALESCE(NULLIF(g.subestatus_id, 0), g.sub_estatus_id) AS subestatus_id,
                       s.nombre AS subestatus_nombre,
                       g.tipo_gestion_id, COALESCE(tg.nombre, g.tipo_gestion) AS tipo_gestion, g.clave, g.nombre, g.ventana_complementaria, g.campos_adicionales,
                       g.requiere_fecha, g.permite_comentario, g.orden, g.activo, g.estado_registro,
                       g.fecha_actualizacion AS fecha_actualizacion_raw,
                       DATE_FORMAT(g.fecha_actualizacion, '%d/%m/%Y %H:%i') AS fecha_actualizacion_fmt
                FROM atlas_catalogo_gestion g
                INNER JOIN atlas_catalogo_dictamen d ON d.id = g.dictamen_id
                INNER JOIN atlas_dictamen_sub_estatus s ON s.id = COALESCE(NULLIF(g.subestatus_id, 0), g.sub_estatus_id)
                LEFT JOIN atlas_catalogo_tipos_gestion tg ON tg.id = g.tipo_gestion_id
                ORDER BY d.orden ASC, s.orden ASC, g.orden ASC, g.nombre ASC, g.id ASC
            ");
            self::aplicarFechaActualizacionCdmx($dictamenes);
            self::aplicarFechaActualizacionCdmx($subestatus);
            self::aplicarFechaActualizacionCdmx($tiposGestion);
            self::aplicarFechaActualizacionCdmx($gestiones);

            return [
                'success' => true,
                'mensaje' => 'CatÃƒÂ¡logos comerciales obtenidos.',
                'datos' => [
                    'dictamenes' => $dictamenes,
                    'subestatus' => $subestatus,
                    'tipos_gestion' => $tiposGestion,
                    'gestiones' => $gestiones,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudieron obtener los catÃƒÂ¡logos comerciales.', 'error' => $e->getMessage(), 'datos' => ['dictamenes' => [], 'subestatus' => [], 'tipos_gestion' => [], 'gestiones' => []]];
        }
    }

    public static function guardarCatalogoComercial(array $input): array
    {
        try {
            $db = new Database();
            self::asegurarTablasCatalogosComerciales($db);
            $tipo = strtolower(self::strVal($input['tipo'] ?? ''));
            if ($tipo === 'dictamen') {
                return self::guardarDictamenComercial($db, $input);
            }
            if ($tipo === 'subestatus') {
                return self::guardarSubestatusComercial($db, $input);
            }
            if ($tipo === 'tipo_gestion') {
                return self::guardarTipoGestionComercial($db, $input);
            }
            if ($tipo === 'gestion') {
                return self::guardarGestionComercial($db, $input);
            }
            return ['success' => false, 'mensaje' => 'Tipo de catÃƒÂ¡logo no vÃƒÂ¡lido.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo guardar el catÃƒÂ¡logo comercial.', 'error' => $e->getMessage()];
        }
    }

    private static function guardarDictamenComercial(Database $db, array $input): array
    {
        $id = self::intVal($input['id'] ?? 0);
        $nombre = self::strVal($input['nombre'] ?? '');
        if ($nombre === '') {
            return ['success' => false, 'mensaje' => 'Captura el nombre del estatus.'];
        }
        $codigo = self::nullableStr($input['codigo_estatus'] ?? null);
        $clave = self::nullableStr($input['clave'] ?? null) ?: self::claveDesdeTexto($nombre);
        $dup = $db->queryOne("SELECT id FROM atlas_catalogo_dictamen WHERE (LOWER(nombre)=LOWER(:nombre) OR LOWER(clave)=LOWER(:clave)) AND id <> :id LIMIT 1", ['nombre' => $nombre, 'clave' => $clave, 'id' => $id]);
        if ($dup) {
            return ['success' => false, 'mensaje' => 'Ya existe un estatus con el mismo nombre o clave.'];
        }
        $datos = [
            'codigo_estatus' => $codigo,
            'clave' => $clave,
            'nombre' => $nombre,
            'objetivo' => self::nullableStr($input['objetivo'] ?? null),
            'orden' => self::intVal($input['orden'] ?? 0),
            'activo' => self::activoVal($input['activo'] ?? 1),
            'estado_registro' => self::estadoCatalogoVal($input['estado_registro'] ?? 'publicado'),
        ];
        if ($datos['orden'] <= 0) {
            $row = $db->queryOne("SELECT COALESCE(MAX(orden), 0) + 1 AS siguiente FROM atlas_catalogo_dictamen");
            $datos['orden'] = (int)($row['siguiente'] ?? 1);
        }
        return self::guardarFilaCatalogo($db, 'atlas_catalogo_dictamen', $datos, $id, 'Estatus');
    }

    private static function guardarSubestatusComercial(Database $db, array $input): array
    {
        $id = self::intVal($input['id'] ?? 0);
        $dictamenId = self::intVal($input['dictamen_id'] ?? 0);
        $nombre = self::strVal($input['nombre'] ?? '');
        if ($dictamenId <= 0 || $nombre === '') {
            return ['success' => false, 'mensaje' => 'Selecciona estatus y captura subestatus.'];
        }
        $clave = self::nullableStr($input['clave'] ?? null) ?: self::claveDesdeTexto($nombre);
        $dup = $db->queryOne("SELECT id FROM atlas_dictamen_sub_estatus WHERE dictamen_id = :dictamen_id AND LOWER(nombre)=LOWER(:nombre) AND id <> :id LIMIT 1", ['dictamen_id' => $dictamenId, 'nombre' => $nombre, 'id' => $id]);
        if ($dup) {
            return ['success' => false, 'mensaje' => 'Ya existe ese subestatus dentro del estatus.'];
        }
        $datos = [
            'dictamen_id' => $dictamenId,
            'clave' => $clave,
            'nombre' => $nombre,
            'orden' => self::intVal($input['orden'] ?? 0),
            'activo' => self::activoVal($input['activo'] ?? 1),
            'estado_registro' => self::estadoCatalogoVal($input['estado_registro'] ?? 'publicado'),
        ];
        if ($datos['orden'] <= 0) {
            $row = $db->queryOne("SELECT COALESCE(MAX(orden), 0) + 1 AS siguiente FROM atlas_dictamen_sub_estatus WHERE dictamen_id = :id", ['id' => $dictamenId]);
            $datos['orden'] = (int)($row['siguiente'] ?? 1);
        }
        return self::guardarFilaCatalogo($db, 'atlas_dictamen_sub_estatus', $datos, $id, 'Subestatus');
    }

    private static function guardarTipoGestionComercial(Database $db, array $input): array
    {
        $id = self::intVal($input['id'] ?? 0);
        $nombre = self::strVal($input['nombre'] ?? '');
        if ($nombre === '') {
            return ['success' => false, 'mensaje' => 'Captura el tipo de gestiÃƒÂ³n.'];
        }
        $clave = self::nullableStr($input['clave'] ?? null) ?: self::claveDesdeTexto($nombre);
        $dup = $db->queryOne("SELECT id FROM atlas_catalogo_tipos_gestion WHERE (LOWER(nombre)=LOWER(:nombre) OR LOWER(clave)=LOWER(:clave)) AND id <> :id LIMIT 1", ['nombre' => $nombre, 'clave' => $clave, 'id' => $id]);
        if ($dup) {
            return ['success' => false, 'mensaje' => 'Ya existe ese tipo de gestiÃƒÂ³n.'];
        }
        $datos = [
            'clave' => $clave,
            'nombre' => $nombre,
            'orden' => self::intVal($input['orden'] ?? 0),
            'activo' => self::activoVal($input['activo'] ?? 1),
            'estado_registro' => self::estadoCatalogoVal($input['estado_registro'] ?? 'publicado'),
        ];
        if ($datos['orden'] <= 0) {
            $row = $db->queryOne("SELECT COALESCE(MAX(orden), 0) + 1 AS siguiente FROM atlas_catalogo_tipos_gestion");
            $datos['orden'] = (int)($row['siguiente'] ?? 1);
        }
        return self::guardarFilaCatalogo($db, 'atlas_catalogo_tipos_gestion', $datos, $id, 'Tipo de gestiÃƒÂ³n');
    }

    private static function guardarGestionComercial(Database $db, array $input): array
    {
        $id = self::intVal($input['id'] ?? 0);
        $subestatusId = self::intVal($input['subestatus_id'] ?? 0);
        $sub = $subestatusId > 0 ? $db->queryOne("SELECT id, dictamen_id FROM atlas_dictamen_sub_estatus WHERE id = :id LIMIT 1", ['id' => $subestatusId]) : null;
        $nombre = self::strVal($input['nombre'] ?? '');
        if (!$sub || $nombre === '') {
            return ['success' => false, 'mensaje' => 'Selecciona subestatus y captura gestiÃƒÂ³n.'];
        }
        $tipoGestionId = self::intVal($input['tipo_gestion_id'] ?? 0);
        $tipoGestionNombre = self::nullableStr($input['tipo_gestion'] ?? null);
        if ($tipoGestionId > 0) {
            $tipo = $db->queryOne("SELECT id, nombre FROM atlas_catalogo_tipos_gestion WHERE id = :id LIMIT 1", ['id' => $tipoGestionId]);
            if (!$tipo) {
                return ['success' => false, 'mensaje' => 'Selecciona un tipo de gestiÃƒÂ³n vÃƒÂ¡lido.'];
            }
            $tipoGestionNombre = (string)$tipo['nombre'];
        } elseif ($tipoGestionNombre !== null) {
            $tipo = self::obtenerOCrearTipoGestionComercial($db, $tipoGestionNombre);
            $tipoGestionId = (int)$tipo['id'];
            $tipoGestionNombre = (string)$tipo['nombre'];
        }
        $clave = self::nullableStr($input['clave'] ?? null) ?: self::claveDesdeTexto($nombre);
        $dup = $db->queryOne("SELECT id FROM atlas_catalogo_gestion WHERE COALESCE(NULLIF(subestatus_id, 0), sub_estatus_id) = :subestatus_id AND LOWER(nombre)=LOWER(:nombre) AND id <> :id LIMIT 1", ['subestatus_id' => $subestatusId, 'nombre' => $nombre, 'id' => $id]);
        if ($dup) {
            return ['success' => false, 'mensaje' => 'Ya existe esa gestiÃƒÂ³n dentro del subestatus.'];
        }
        $datos = [
            'dictamen_id' => (int)$sub['dictamen_id'],
            'sub_estatus_id' => $subestatusId,
            'subestatus_id' => $subestatusId,
            'tipo_gestion_id' => $tipoGestionId > 0 ? $tipoGestionId : null,
            'tipo_gestion' => $tipoGestionNombre,
            'clave' => $clave,
            'nombre' => $nombre,
            'ventana_complementaria' => self::nullableStr($input['ventana_complementaria'] ?? null),
            'campos_adicionales' => self::nullableStr($input['campos_adicionales'] ?? null),
            'requiere_fecha' => self::activoVal($input['requiere_fecha'] ?? 0),
            'permite_comentario' => self::activoVal($input['permite_comentario'] ?? 1),
            'orden' => self::intVal($input['orden'] ?? 0),
            'activo' => self::activoVal($input['activo'] ?? 1),
            'estado_registro' => self::estadoCatalogoVal($input['estado_registro'] ?? 'publicado'),
        ];
        if ($datos['orden'] <= 0) {
            $row = $db->queryOne("SELECT COALESCE(MAX(orden), 0) + 1 AS siguiente FROM atlas_catalogo_gestion WHERE COALESCE(NULLIF(subestatus_id, 0), sub_estatus_id) = :id", ['id' => $subestatusId]);
            $datos['orden'] = (int)($row['siguiente'] ?? 1);
        }
        return self::guardarFilaCatalogo($db, 'atlas_catalogo_gestion', $datos, $id, 'GestiÃƒÂ³n');
    }

    public static function guardarCatalogosComercialesBloque(array $input): array
    {
        $filas = $input['filas'] ?? [];
        if (!is_array($filas) || !$filas) {
            return ['success' => false, 'mensaje' => 'No hay filas para guardar.'];
        }
        try {
            $db = new Database();
            self::asegurarTablasCatalogosComerciales($db);
            $errores = self::validarFilasComerciales($filas);
            if ($errores) {
                return ['success' => false, 'mensaje' => 'Corrige los errores antes de publicar.', 'errores' => $errores];
            }
            $resumen = ['dictamenes' => 0, 'subestatus' => 0, 'tipos_gestion' => 0, 'gestiones' => 0];
            $db->beginTransaction();
            foreach (array_values($filas) as $idx => $fila) {
                $orden = $idx + 1;
                $dictamenNombre = self::strVal($fila['estatus'] ?? $fila['dictamen'] ?? '');
                $dictamen = self::obtenerOCrearDictamenComercial($db, $dictamenNombre, self::nullableStr($fila['objetivo'] ?? null), $orden);
                if ($dictamen['creado']) $resumen['dictamenes']++;
                $sub = self::obtenerOCrearSubestatusComercial($db, (int)$dictamen['id'], self::strVal($fila['subestatus'] ?? $fila['sub_estatus'] ?? ''), $orden);
                if ($sub['creado']) $resumen['subestatus']++;
                $tipoGestion = null;
                $tipoGestionTxt = self::nullableStr($fila['tipo_gestion'] ?? null);
                if ($tipoGestionTxt !== null) {
                    $tipoGestion = self::obtenerOCrearTipoGestionComercial($db, $tipoGestionTxt);
                    if ($tipoGestion['creado']) $resumen['tipos_gestion']++;
                }
                $gestion = self::obtenerOCrearGestionComercial($db, (int)$dictamen['id'], (int)$sub['id'], [
                    'tipo_gestion_id' => $tipoGestion ? (int)$tipoGestion['id'] : null,
                    'tipo_gestion' => $tipoGestion ? (string)$tipoGestion['nombre'] : null,
                    'nombre' => self::strVal($fila['gestion'] ?? $fila['lista_desplegable_gestion'] ?? ''),
                    'ventana_complementaria' => self::nullableStr($fila['ventana_complementaria'] ?? null),
                    'campos_adicionales' => self::nullableStr($fila['campos_adicionales'] ?? null),
                    'requiere_fecha' => self::activoVal($fila['requiere_fecha'] ?? 0),
                    'permite_comentario' => self::activoVal($fila['permite_comentario'] ?? 1),
                    'orden' => $orden,
                ]);
                if ($gestion['creado']) $resumen['gestiones']++;
            }
            $db->commit();
            return ['success' => true, 'mensaje' => 'CatÃƒÂ¡logos comerciales publicados.', 'resumen' => $resumen];
        } catch (\Throwable $e) {
            if (isset($db)) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo publicar el bloque.', 'error' => $e->getMessage()];
        }
    }

    public static function guardarOrdenCatalogosComerciales(array $input): array
    {
        $tipo = strtolower(self::strVal($input['tipo'] ?? ''));
        $ids = array_values(array_filter(array_map('intval', is_array($input['ids'] ?? null) ? $input['ids'] : []), static function ($id) { return $id > 0; }));
        if (!$ids || !in_array($tipo, ['dictamen', 'subestatus', 'tipo_gestion', 'gestion'], true)) {
            return ['success' => false, 'mensaje' => 'Orden invÃƒÂ¡lido.'];
        }
        $tabla = $tipo === 'dictamen' ? 'atlas_catalogo_dictamen' : ($tipo === 'subestatus' ? 'atlas_dictamen_sub_estatus' : ($tipo === 'tipo_gestion' ? 'atlas_catalogo_tipos_gestion' : 'atlas_catalogo_gestion'));
        try {
            $db = new Database();
            self::asegurarTablasCatalogosComerciales($db);
            $db->beginTransaction();
            if ($tipo === 'subestatus') {
                $padres = [];
                foreach ($ids as $id) {
                    $row = $db->queryOne("SELECT dictamen_id FROM atlas_dictamen_sub_estatus WHERE id = :id LIMIT 1", ['id' => $id]);
                    $dictamenId = (int)($row['dictamen_id'] ?? 0);
                    if ($dictamenId <= 0) {
                        continue;
                    }
                    $padres[$dictamenId] = ($padres[$dictamenId] ?? 0) + 1;
                    $db->CRUD(
                        "UPDATE atlas_dictamen_sub_estatus SET orden = :orden WHERE id = :id",
                        ['orden' => $padres[$dictamenId], 'id' => $id]
                    );
                }
            } else {
                foreach ($ids as $idx => $id) {
                    $db->CRUD("UPDATE $tabla SET orden = :orden WHERE id = :id", ['orden' => $idx + 1, 'id' => $id]);
                }
            }
            $db->commit();
            return ['success' => true, 'mensaje' => 'Orden actualizado.'];
        } catch (\Throwable $e) {
            if (isset($db)) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo guardar el orden.', 'error' => $e->getMessage()];
        }
    }

    private static function validarFilasComerciales(array $filas): array
    {
        $errores = [];
        $subKeys = [];
        $gestionKeys = [];
        foreach (array_values($filas) as $idx => $fila) {
            $n = $idx + 1;
            $estatus = self::strVal($fila['estatus'] ?? $fila['dictamen'] ?? '');
            $sub = self::strVal($fila['subestatus'] ?? $fila['sub_estatus'] ?? '');
            $gestion = self::strVal($fila['gestion'] ?? $fila['lista_desplegable_gestion'] ?? '');
            if ($estatus === '') $errores[] = "Fila $n: estatus obligatorio.";
            if ($sub === '') $errores[] = "Fila $n: subestatus obligatorio.";
            if ($gestion === '') $errores[] = "Fila $n: gestiÃƒÂ³n obligatoria.";
            $subKey = mb_strtolower($estatus . '|' . $sub, 'UTF-8');
            $gestionKey = mb_strtolower($estatus . '|' . $sub . '|' . $gestion, 'UTF-8');
            if ($sub !== '' && isset($subKeys[$subKey]) && $subKeys[$subKey] !== $n) {
                // Permitimos repetir el subestatus si trae gestiones distintas.
            } else {
                $subKeys[$subKey] = $n;
            }
            if ($gestion !== '' && isset($gestionKeys[$gestionKey])) {
                $errores[] = "Fila $n: gestiÃƒÂ³n duplicada dentro del mismo subestatus.";
            }
            $gestionKeys[$gestionKey] = true;
        }
        return $errores;
    }

    private static function obtenerOCrearDictamenComercial(Database $db, string $nombre, ?string $objetivo, int $orden): array
    {
        $row = $db->queryOne("SELECT id FROM atlas_catalogo_dictamen WHERE LOWER(nombre)=LOWER(:nombre) LIMIT 1", ['nombre' => $nombre]);
        if ($row) {
            $db->CRUD("UPDATE atlas_catalogo_dictamen SET objetivo = COALESCE(:objetivo, objetivo), activo = 1, estado_registro = 'publicado' WHERE id = :id", ['objetivo' => $objetivo, 'id' => (int)$row['id']]);
            return ['id' => (int)$row['id'], 'creado' => false];
        }
        $clave = self::claveDesdeTexto($nombre);
        $db->CRUD("INSERT INTO atlas_catalogo_dictamen (codigo_estatus, clave, nombre, objetivo, orden, activo, estado_registro) VALUES (:codigo, :clave, :nombre, :objetivo, :orden, 1, 'publicado')", ['codigo' => null, 'clave' => $clave, 'nombre' => $nombre, 'objetivo' => $objetivo, 'orden' => $orden]);
        return ['id' => $db->lastInsertId(), 'creado' => true];
    }

    private static function obtenerOCrearSubestatusComercial(Database $db, int $dictamenId, string $nombre, int $orden): array
    {
        $row = $db->queryOne("SELECT id FROM atlas_dictamen_sub_estatus WHERE dictamen_id = :dictamen_id AND LOWER(nombre)=LOWER(:nombre) LIMIT 1", ['dictamen_id' => $dictamenId, 'nombre' => $nombre]);
        if ($row) {
            return ['id' => (int)$row['id'], 'creado' => false];
        }
        $db->CRUD("INSERT INTO atlas_dictamen_sub_estatus (dictamen_id, clave, nombre, orden, activo, estado_registro) VALUES (:dictamen_id, :clave, :nombre, :orden, 1, 'publicado')", ['dictamen_id' => $dictamenId, 'clave' => self::claveDesdeTexto($nombre), 'nombre' => $nombre, 'orden' => $orden]);
        return ['id' => $db->lastInsertId(), 'creado' => true];
    }

    private static function obtenerOCrearTipoGestionComercial(Database $db, string $nombre): array
    {
        $nombre = self::strVal($nombre);
        if ($nombre === '') {
            return ['id' => null, 'nombre' => null, 'creado' => false];
        }
        $row = $db->queryOne("SELECT id, nombre FROM atlas_catalogo_tipos_gestion WHERE LOWER(nombre)=LOWER(:nombre) LIMIT 1", ['nombre' => $nombre]);
        if ($row) {
            $db->CRUD("UPDATE atlas_catalogo_tipos_gestion SET activo = 1, estado_registro = 'publicado' WHERE id = :id", ['id' => (int)$row['id']]);
            return ['id' => (int)$row['id'], 'nombre' => (string)$row['nombre'], 'creado' => false];
        }
        $orden = $db->queryOne("SELECT COALESCE(MAX(orden), 0) + 1 AS siguiente FROM atlas_catalogo_tipos_gestion");
        $db->CRUD(
            "INSERT INTO atlas_catalogo_tipos_gestion (clave, nombre, orden, activo, estado_registro) VALUES (:clave, :nombre, :orden, 1, 'publicado')",
            ['clave' => self::claveDesdeTexto($nombre), 'nombre' => $nombre, 'orden' => (int)($orden['siguiente'] ?? 1)]
        );
        return ['id' => $db->lastInsertId(), 'nombre' => $nombre, 'creado' => true];
    }

    private static function obtenerOCrearGestionComercial(Database $db, int $dictamenId, int $subestatusId, array $datos): array
    {
        $nombre = self::strVal($datos['nombre'] ?? '');
        $row = $db->queryOne("SELECT id FROM atlas_catalogo_gestion WHERE COALESCE(NULLIF(subestatus_id, 0), sub_estatus_id) = :subestatus_id AND LOWER(nombre)=LOWER(:nombre) LIMIT 1", ['subestatus_id' => $subestatusId, 'nombre' => $nombre]);
        $payload = [
            'dictamen_id' => $dictamenId,
            'sub_estatus_id' => $subestatusId,
            'subestatus_id' => $subestatusId,
            'tipo_gestion_id' => self::nullableInt($datos['tipo_gestion_id'] ?? null),
            'tipo_gestion' => $datos['tipo_gestion'] ?? null,
            'clave' => self::claveDesdeTexto($nombre),
            'nombre' => $nombre,
            'ventana_complementaria' => $datos['ventana_complementaria'] ?? null,
            'campos_adicionales' => $datos['campos_adicionales'] ?? null,
            'requiere_fecha' => self::activoVal($datos['requiere_fecha'] ?? 0),
            'permite_comentario' => self::activoVal($datos['permite_comentario'] ?? 1),
            'orden' => self::intVal($datos['orden'] ?? 1),
        ];
        if ($row) {
            $payload['id'] = (int)$row['id'];
            $db->CRUD("UPDATE atlas_catalogo_gestion SET sub_estatus_id = :sub_estatus_id, subestatus_id = :subestatus_id, tipo_gestion_id = :tipo_gestion_id, tipo_gestion = :tipo_gestion, ventana_complementaria = :ventana_complementaria, campos_adicionales = :campos_adicionales, requiere_fecha = :requiere_fecha, permite_comentario = :permite_comentario, activo = 1, estado_registro = 'publicado' WHERE id = :id", $payload);
            return ['id' => (int)$row['id'], 'creado' => false];
        }
        $db->CRUD("INSERT INTO atlas_catalogo_gestion (dictamen_id, sub_estatus_id, subestatus_id, tipo_gestion_id, tipo_gestion, clave, nombre, ventana_complementaria, campos_adicionales, requiere_fecha, permite_comentario, orden, activo, estado_registro) VALUES (:dictamen_id, :sub_estatus_id, :subestatus_id, :tipo_gestion_id, :tipo_gestion, :clave, :nombre, :ventana_complementaria, :campos_adicionales, :requiere_fecha, :permite_comentario, :orden, 1, 'publicado')", $payload);
        return ['id' => $db->lastInsertId(), 'creado' => true];
    }

    private static function guardarFilaCatalogo(Database $db, string $tabla, array $datos, int $id, string $entidad): array
    {
        if ($id > 0) {
            $datos['id'] = $id;
            $sets = [];
            foreach (array_keys($datos) as $campo) {
                if ($campo !== 'id') $sets[] = "$campo = :$campo";
            }
            $db->CRUD("UPDATE $tabla SET " . implode(', ', $sets) . " WHERE id = :id", $datos);
            return ['success' => true, 'mensaje' => "$entidad actualizado.", 'id' => $id];
        }
        $campos = array_keys($datos);
        $db->CRUD("INSERT INTO $tabla (" . implode(', ', $campos) . ") VALUES (:" . implode(', :', $campos) . ")", $datos);
        return ['success' => true, 'mensaje' => "$entidad agregado.", 'id' => $db->lastInsertId()];
    }

    private static function asegurarAccesosAtlas(Database $db): void
    {
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_acceso_usuarios (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                persona_id INT NOT NULL,
                numero_empleado VARCHAR(50) NULL,
                nombre VARCHAR(260) NOT NULL,
                correo VARCHAR(120) NULL,
                telefono VARCHAR(40) NULL,
                foto_perfil TEXT NULL,
                puesto VARCHAR(180) NULL,
                departamento VARCHAR(180) NULL,
                area VARCHAR(180) NULL,
                direccion VARCHAR(180) NULL,
                pais VARCHAR(100) NULL,
                jefe_nombre VARCHAR(260) NULL,
                origen VARCHAR(80) NOT NULL DEFAULT 'comercial_mexico',
                rol_atlas VARCHAR(80) NOT NULL DEFAULT 'usuario',
                acceso_movil TINYINT(1) NOT NULL DEFAULT 0,
                acceso_asistencias_movil TINYINT(1) NOT NULL DEFAULT 0,
                puede_ver TINYINT(1) NOT NULL DEFAULT 1,
                puede_editar TINYINT(1) NOT NULL DEFAULT 0,
                puede_administrar TINYINT(1) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                ultima_sincronizacion DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uk_atlas_acceso_persona (persona_id),
                KEY idx_atlas_acceso_activo (activo),
                KEY idx_atlas_acceso_origen (origen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        self::asegurarColumna($db, 'atlas_acceso_usuarios', 'excluido_operativo', "TINYINT(1) NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_acceso_usuarios', 'acceso_movil', "TINYINT(1) NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_acceso_usuarios', 'acceso_asistencias_movil', "TINYINT(1) NOT NULL DEFAULT 0");
        self::asegurarColumna($db, 'atlas_acceso_usuarios', 'telefono', "VARCHAR(40) NULL");
        self::asegurarColumna($db, 'atlas_acceso_usuarios', 'foto_perfil', "TEXT NULL");
        self::asegurarColumna($db, 'atlas_acceso_usuarios', 'jefe_nombre', "VARCHAR(260) NULL");
        self::asegurarColumna($db, 'atlas_acceso_usuarios', 'excluido_motivo', "VARCHAR(250) NULL");
        self::asegurarColumna($db, 'atlas_acceso_usuarios', 'excluido_at', "DATETIME NULL");
        self::asegurarColumna($db, 'atlas_acceso_usuarios', 'excluido_by', "INT NULL");
    }

    private static function asegurarRestablecimientoPasswordAtlas(Database $db): void
    {
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_catalogo_motivos_reset_password (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(160) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_atlas_motivo_reset_nombre (nombre)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $db->CRUD("
            CREATE TABLE IF NOT EXISTS atlas_bitacora_reset_password (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                acceso_usuario_id BIGINT UNSIGNED NOT NULL,
                persona_id INT NOT NULL,
                motivo_id BIGINT UNSIGNED NOT NULL,
                motivo VARCHAR(160) NOT NULL,
                password_anterior VARCHAR(180) NULL,
                password_nueva VARCHAR(180) NOT NULL,
                restablecido_por INT NULL,
                fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_atlas_reset_acceso (acceso_usuario_id),
                KEY idx_atlas_reset_persona (persona_id),
                KEY idx_atlas_reset_motivo (motivo_id),
                KEY idx_atlas_reset_fecha (fecha_alta)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $total = $db->queryOne("SELECT COUNT(*) AS total FROM atlas_catalogo_motivos_reset_password");
        if ((int)($total['total'] ?? 0) === 0) {
            foreach ([
                'Olvido de contrasena',
                'Cambio por seguridad',
                'Solicitud del responsable',
                'Alta o reactivacion de acceso movil',
                'Soporte operativo',
            ] as $motivo) {
                $db->CRUD(
                    "INSERT INTO atlas_catalogo_motivos_reset_password (nombre, activo) VALUES (:nombre, 1)",
                    ['nombre' => $motivo]
                );
            }
        }
    }

    private static function sqlUsuariosComercialMexico(): string
    {
        return "
            SELECT
                persona_id,
                MAX(numero_empleado) AS numero_empleado,
                MAX(nombre) AS nombre,
                MAX(correo) AS correo,
                MAX(telefono) AS telefono,
                MAX(foto_perfil) AS foto_perfil,
                MAX(puesto) AS puesto,
                MAX(departamento) AS departamento,
                MAX(area) AS area,
                MAX(direccion) AS direccion,
                MAX(pais) AS pais,
                MAX(jefe_nombre) AS jefe_nombre
            FROM (
                SELECT
                    p.id AS persona_id,
                    p.numero_empleado,
                    TRIM(CONCAT_WS(' ',
                        NULLIF(TRIM(p.nombres), ''),
                        NULLIF(TRIM(p.segundo_nombre), ''),
                        NULLIF(TRIM(p.apellidop), ''),
                        NULLIF(TRIM(p.apellidom), '')
                    )) AS nombre,
                    p.correo,
                    CONVERT(COALESCE(NULLIF(TRIM(p.telefono_uno), ''), NULLIF(TRIM(p.telefono_dos), ''), '') USING utf8mb4) COLLATE utf8mb4_general_ci AS telefono,
                    pf.foto AS foto_perfil,
                    CONVERT(COALESCE(NULLIF(TRIM(pdr.puesto_texto), ''), pu.nombre, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS puesto,
                    CONVERT(COALESCE(NULLIF(TRIM(pdr.departamento_texto), ''), dep.nombre, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS departamento,
                    CONVERT(COALESCE(NULLIF(TRIM(pdr.area_texto), ''), dorg.nombre, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS area,
                    CONVERT(COALESCE(NULLIF(TRIM(pdr.direccion_organizacional), ''), dir.nombre, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS direccion,
                    CONVERT(COALESCE(pa.nombre, '') USING utf8mb4) COLLATE utf8mb4_general_ci AS pais,
                    CONVERT(COALESCE(TRIM(CONCAT_WS(' ', pj.nombres, pj.segundo_nombre, pj.apellidop, pj.apellidom)), '') USING utf8mb4) COLLATE utf8mb4_general_ci AS jefe_nombre
                FROM persona p
                LEFT JOIN perfil pf ON pf.id_persona = p.id
                LEFT JOIN persona_datos_rrhh pdr ON pdr.id_persona = p.id
                LEFT JOIN asigna_puesto ap ON ap.id_persona = p.id AND ap.activo = 1
                LEFT JOIN puesto pu ON pu.id = COALESCE(pdr.id_puesto, ap.id_puesto)
                LEFT JOIN departamento dep ON dep.id = COALESCE(pdr.id_departamento, pu.departamento_id)
                LEFT JOIN departamento_organizacional dorg ON dorg.id = COALESCE(pdr.id_area, dep.id_departamento_organizacional)
                LEFT JOIN asigna_direcciones ad ON ad.id_departamento_organizacional = COALESCE(pdr.id_area, dep.id_departamento_organizacional)
                LEFT JOIN direcciones_organizacion dir ON dir.id = ad.id_direccion
                LEFT JOIN paises pa ON pa.id = p.id_pais
                LEFT JOIN (
                    SELECT id_persona, MAX(id) AS max_id
                    FROM asigna_jefe
                    GROUP BY id_persona
                ) aj_ult ON aj_ult.id_persona = p.id
                LEFT JOIN asigna_jefe aj ON aj.id = aj_ult.max_id
                LEFT JOIN vacantes_personal vp ON vp.id = aj.id_vacante_jefe
                LEFT JOIN persona pj ON pj.id = COALESCE(aj.id_jefe, vp.id_jefe)
                WHERE p.estatus = 'Activo'
                  AND (
                      CONVERT(COALESCE(pa.nombre, '') USING utf8mb4) COLLATE utf8mb4_general_ci IN ('Mexico', 'MÃƒÂ©xico')
                      OR p.id_pais = 1
                  )
            ) base
            WHERE LOWER(direccion) LIKE '%comercial%'
               OR LOWER(area) LIKE '%comercial%'
            GROUP BY persona_id
        ";
    }

    public static function sincronizarAccesosAtlasComercialMexico(): array
    {
        try {
            $db = new Database();
            self::asegurarAccesosAtlas($db);
            $sqlUsuarios = self::sqlUsuariosComercialMexico();

            $totalFuente = $db->queryOne("SELECT COUNT(*) AS total FROM ($sqlUsuarios) src");
            $totalAntes = $db->queryOne("SELECT COUNT(*) AS total FROM atlas_acceso_usuarios WHERE origen = 'comercial_mexico' AND activo = 1");

            $db->beginTransaction();
            $db->CRUD("
                INSERT INTO atlas_acceso_usuarios
                    (persona_id, numero_empleado, nombre, correo, telefono, foto_perfil, puesto, departamento, area, direccion, pais, jefe_nombre, origen, rol_atlas, activo, ultima_sincronizacion)
                SELECT
                    persona_id, numero_empleado, nombre, correo, telefono, foto_perfil, puesto, departamento, area, direccion, pais, jefe_nombre,
                    'comercial_mexico', 'usuario', 1, NOW()
                FROM ($sqlUsuarios) src
                ON DUPLICATE KEY UPDATE
                    numero_empleado = VALUES(numero_empleado),
                    nombre = VALUES(nombre),
                    correo = VALUES(correo),
                    telefono = VALUES(telefono),
                    foto_perfil = VALUES(foto_perfil),
                    puesto = VALUES(puesto),
                    departamento = VALUES(departamento),
                    area = VALUES(area),
                    direccion = VALUES(direccion),
                    pais = VALUES(pais),
                    jefe_nombre = VALUES(jefe_nombre),
                    origen = 'comercial_mexico',
                    activo = 1,
                    ultima_sincronizacion = NOW()
            ");
            $db->CRUD("
                UPDATE atlas_acceso_usuarios au
                LEFT JOIN ($sqlUsuarios) src ON src.persona_id = au.persona_id
                SET au.activo = 0,
                    au.ultima_sincronizacion = NOW()
                WHERE au.origen = 'comercial_mexico'
                  AND src.persona_id IS NULL
            ");
            $db->commit();

            $totalDespues = $db->queryOne("SELECT COUNT(*) AS total FROM atlas_acceso_usuarios WHERE origen = 'comercial_mexico' AND activo = 1");

            return [
                'success' => true,
                'mensaje' => 'Usuarios de Comercial Mexico sincronizados para Accesos Atlas.',
                'datos' => [
                    'fuente_comercial_mexico' => (int)($totalFuente['total'] ?? 0),
                    'activos_antes' => (int)($totalAntes['total'] ?? 0),
                    'activos_despues' => (int)($totalDespues['total'] ?? 0),
                ],
            ];
        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudieron sincronizar los usuarios de Accesos Atlas.', 'error' => $e->getMessage()];
        }
    }

    public static function getAccesosAtlas(): array
    {
        try {
            $db = new Database();
            self::asegurarAccesosAtlas($db);
            $usuarios = $db->queryAll("
                SELECT
                    au.id,
                    au.persona_id,
                    au.numero_empleado,
                    au.nombre,
                    au.correo,
                    au.telefono,
                    au.foto_perfil,
                    au.puesto,
                    au.departamento,
                    au.area,
                    au.direccion,
                    au.pais,
                    COALESCE(
                        NULLIF(CAST(TRIM(CONCAT_WS(' ', pj.nombres, pj.segundo_nombre, pj.apellidop, pj.apellidom)) AS CHAR), ''),
                        NULLIF(CAST(au.jefe_nombre AS CHAR), ''),
                        ''
                    ) AS jefe_nombre,
                    au.rol_atlas,
                    au.puede_ver,
                    au.puede_editar,
                    au.puede_administrar,
                    au.acceso_movil,
                    au.excluido_operativo,
                    au.excluido_motivo,
                    DATE_FORMAT(au.excluido_at, '%d/%m/%Y %H:%i') AS excluido_at_fmt,
                    au.activo,
                    DATE_FORMAT(au.ultima_sincronizacion, '%d/%m/%Y %H:%i') AS ultima_sincronizacion_fmt
                FROM atlas_acceso_usuarios au
                LEFT JOIN (
                    SELECT a.id_persona, a.id_jefe, a.id_vacante_jefe
                    FROM asigna_jefe a
                    INNER JOIN (
                        SELECT id_persona, MAX(id) AS id_ultimo
                        FROM asigna_jefe
                        GROUP BY id_persona
                    ) ult ON ult.id_persona = a.id_persona AND ult.id_ultimo = a.id
                ) aj ON aj.id_persona = au.persona_id
                LEFT JOIN vacantes_personal vj
                       ON vj.id = aj.id_vacante_jefe
                LEFT JOIN persona pj
                       ON pj.id = COALESCE(aj.id_jefe, vj.id_jefe)
                WHERE au.origen = 'comercial_mexico'
                ORDER BY au.activo DESC, au.nombre ASC
            ");
            $totales = $db->queryOne("
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) AS activos,
                    SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) AS inactivos,
                    SUM(CASE WHEN excluido_operativo = 1 THEN 1 ELSE 0 END) AS excluidos,
                    SUM(CASE WHEN activo = 1 AND excluido_operativo = 0 THEN 1 ELSE 0 END) AS operativos
                FROM atlas_acceso_usuarios
                WHERE origen = 'comercial_mexico'
            ") ?: [];
            return ['success' => true, 'datos' => ['usuarios' => $usuarios, 'totales' => $totales]];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar el catalogo de accesos Atlas.', 'error' => $e->getMessage(), 'datos' => ['usuarios' => [], 'totales' => []]];
        }
    }

    public static function getAccesosAtlasTemplate(): array
    {
        $res = self::getAccesosAtlas();
        if (!($res['success'] ?? false)) {
            throw new \RuntimeException($res['mensaje'] ?? 'No se pudo cargar el catalogo de accesos Atlas.');
        }
        $usuarios = $res['datos']['usuarios'] ?? [];
        if (!$usuarios) {
            return [];
        }

        $db = new Database();
        $ids = array_values(array_unique(array_filter(array_map(static function ($usuario) {
            return (int)($usuario['persona_id'] ?? 0);
        }, $usuarios))));
        if (!$ids) {
            return $usuarios;
        }

        $placeholders = [];
        $params = [];
        foreach ($ids as $idx => $id) {
            $key = 'id' . $idx;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }
        $credenciales = $db->queryAll("
            SELECT id, user_name, password
            FROM persona
            WHERE id IN (" . implode(',', $placeholders) . ")
        ", $params);
        $porPersona = [];
        foreach ($credenciales as $credencial) {
            $porPersona[(int)$credencial['id']] = $credencial;
        }
        foreach ($usuarios as &$usuario) {
            $personaId = (int)($usuario['persona_id'] ?? 0);
            $usuario['user_name'] = $porPersona[$personaId]['user_name'] ?? '';
            $usuario['password'] = $porPersona[$personaId]['password'] ?? '';
        }
        unset($usuario);

        return $usuarios;
    }

    public static function importarAccesosAtlasLayout(array $filas, int $usuarioId = 0): array
    {
        try {
            if (!$filas) {
                return ['success' => false, 'mensaje' => 'La plantilla no contiene usuarios para actualizar.'];
            }

            $db = new Database();
            self::asegurarAccesosAtlas($db);
            $resumen = [
                'leidos' => count($filas),
                'actualizados' => 0,
                'sin_cambios' => 0,
                'no_encontrados' => 0,
                'errores' => [],
            ];

            $editables = [
                'correo',
                'telefono',
                'puesto',
                'departamento',
                'area',
                'direccion',
                'pais',
                'jefe_nombre',
                'puede_ver',
                'puede_editar',
                'puede_administrar',
                'acceso_movil',
                'excluido_operativo',
                'excluido_motivo',
                'activo',
            ];

            foreach ($filas as $fila) {
                $rowNum = (int)($fila['_excel_row'] ?? 0);
                $actual = self::buscarAccesoAtlasLayout($db, $fila);
                if (!$actual) {
                    $resumen['no_encontrados']++;
                    $resumen['errores'][] = 'Fila ' . $rowNum . ': usuario no encontrado.';
                    continue;
                }

                $set = [];
                $params = ['id' => (int)$actual['id']];
                foreach ($editables as $campo) {
                    if (!array_key_exists($campo, $fila)) {
                        continue;
                    }
                    $valor = self::normalizarValorAccesoLayout($campo, $fila[$campo]);
                    if ($valor === '__SKIP__') {
                        continue;
                    }
                    $actualValor = $actual[$campo] ?? null;
                    if (in_array($campo, ['puede_ver', 'puede_editar', 'puede_administrar', 'acceso_movil', 'excluido_operativo', 'activo'], true)) {
                        $actualValor = (int)$actualValor;
                        $valor = (int)$valor;
                    } else {
                        $actualValor = trim((string)($actualValor ?? ''));
                        $valor = trim((string)($valor ?? ''));
                    }
                    if ($actualValor === $valor) {
                        continue;
                    }
                    $set[] = "$campo = :$campo";
                    $params[$campo] = $valor;
                }

                if (!$set) {
                    $resumen['sin_cambios']++;
                    continue;
                }

                if (array_key_exists('excluido_operativo', $params)) {
                    $set[] = 'excluido_at = CASE WHEN :excluido_operativo = 1 THEN COALESCE(excluido_at, NOW()) ELSE NULL END';
                    $set[] = 'excluido_by = :excluido_by';
                    $params['excluido_by'] = $usuarioId ?: null;
                }
                $set[] = 'ultima_sincronizacion = NOW()';

                $db->CRUD("
                    UPDATE atlas_acceso_usuarios
                    SET " . implode(', ', $set) . "
                    WHERE id = :id
                      AND origen = 'comercial_mexico'
                ", $params);
                $resumen['actualizados']++;
            }

            return [
                'success' => true,
                'mensaje' => 'Plantilla de personal procesada.',
                'datos' => $resumen,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo actualizar el catalogo de Accesos Atlas.', 'error' => $e->getMessage()];
        }
    }

    private static function buscarAccesoAtlasLayout(Database $db, array $fila): ?array
    {
        $id = self::intVal($fila['id'] ?? 0);
        if ($id > 0) {
            $row = $db->queryOne("SELECT * FROM atlas_acceso_usuarios WHERE id = :id AND origen = 'comercial_mexico' LIMIT 1", ['id' => $id]);
            if ($row) {
                return $row;
            }
        }

        $personaId = self::intVal($fila['persona_id'] ?? 0);
        if ($personaId > 0) {
            $row = $db->queryOne("SELECT * FROM atlas_acceso_usuarios WHERE persona_id = :persona_id AND origen = 'comercial_mexico' LIMIT 1", ['persona_id' => $personaId]);
            if ($row) {
                return $row;
            }
        }

        $numero = trim((string)($fila['numero_empleado'] ?? ''));
        if ($numero !== '') {
            return $db->queryOne("SELECT * FROM atlas_acceso_usuarios WHERE numero_empleado = :numero AND origen = 'comercial_mexico' LIMIT 1", ['numero' => $numero]) ?: null;
        }

        return null;
    }

    private static function normalizarValorAccesoLayout(string $campo, $valor)
    {
        if ($valor === null) {
            return null;
        }
        $texto = trim((string)$valor);
        if (in_array($campo, ['puede_ver', 'puede_editar', 'puede_administrar', 'acceso_movil', 'excluido_operativo'], true)) {
            return self::boolLayout($texto);
        }
        if ($campo === 'activo') {
            if ($texto === '') {
                return '__SKIP__';
            }
            $norm = mb_strtolower($texto, 'UTF-8');
            return in_array($norm, ['1', 'si', 'sÃ­', 'activo', 'activa', 'true'], true) ? 1 : 0;
        }
        if ($campo === 'telefono') {
            return preg_replace('/\D+/', '', $texto);
        }
        if ($campo === 'correo') {
            return strtolower($texto);
        }
        return $texto === '' ? null : $texto;
    }

    public static function actualizarExclusionAccesosAtlas(array $input): array
    {
        try {
            $ids = $input['ids'] ?? [];
            if (!is_array($ids)) {
                $ids = [$ids];
            }
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));
            if (!$ids) {
                return ['success' => false, 'mensaje' => 'Selecciona al menos un usuario.'];
            }
            $excluir = (int)($input['excluir'] ?? 1) === 1 ? 1 : 0;
            $motivo = self::nullableStr($input['motivo'] ?? null);
            $usuarioId = self::nullableInt($input['_usuario_id'] ?? null);

            $db = new Database();
            self::asegurarAccesosAtlas($db);
            $params = [
                'excluido' => $excluir,
                'motivo' => $excluir ? ($motivo ?: 'Exclusion operativa manual') : null,
                'usuario' => $usuarioId,
            ];
            $ph = [];
            foreach ($ids as $i => $id) {
                $key = 'id' . $i;
                $ph[] = ':' . $key;
                $params[$key] = $id;
            }
            $db->CRUD("
                UPDATE atlas_acceso_usuarios
                SET excluido_operativo = :excluido,
                    excluido_motivo = :motivo,
                    excluido_at = " . ($excluir ? "NOW()" : "NULL") . ",
                    excluido_by = :usuario
                WHERE id IN (" . implode(',', $ph) . ")
                  AND origen = 'comercial_mexico'
            ", $params);

            return [
                'success' => true,
                'mensaje' => $excluir ? 'Usuarios enviados a excluidos.' : 'Usuarios reincorporados a operaciÃƒÂ³n.',
                'datos' => ['afectados' => count($ids), 'excluido' => $excluir],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo actualizar la exclusion operativa.', 'error' => $e->getMessage()];
        }
    }

    public static function getAccesoAtlasDetalle(int $id): array
    {
        try {
            if ($id <= 0) {
                return ['success' => false, 'mensaje' => 'Usuario invalido.'];
            }
            $db = new Database();
            self::asegurarAccesosAtlas($db);
            self::asegurarPermisosSucursalesAtlas($db);
            self::asegurarRestablecimientoPasswordAtlas($db);

            $usuario = $db->queryOne("
                SELECT
                    au.id,
                    au.persona_id,
                    au.numero_empleado,
                    au.nombre,
                    au.correo,
                    au.puesto,
                    au.departamento,
                    au.area,
                    au.direccion,
                    au.excluido_operativo,
                    au.acceso_movil,
                    au.acceso_asistencias_movil,
                    p.user_name,
                    p.password
                FROM atlas_acceso_usuarios au
                INNER JOIN persona p ON p.id = au.persona_id
                WHERE au.id = :id
                  AND au.origen = 'comercial_mexico'
                LIMIT 1
            ", ['id' => $id]);
            if (!$usuario) {
                return ['success' => false, 'mensaje' => 'No se encontro el usuario en Accesos Atlas.'];
            }

            $modulos = $db->queryAll("
                SELECT
                    m.id,
                    m.nombre,
                    m.pestana,
                    m.descripcion,
                    CASE WHEN am.usuario_id IS NULL THEN 0 ELSE 1 END AS asignado
                FROM modulos_web m
                LEFT JOIN asigna_modulo_web am
                       ON am.modulo_web_id = m.id
                      AND am.usuario_id = :persona_id
                WHERE m.activo = 1
                  AND m.id IN (" . implode(',', array_map('intval', self::MODULOS_ATLAS_IDS)) . ")
                ORDER BY FIELD(m.id, " . implode(',', array_map('intval', self::MODULOS_ATLAS_IDS)) . ")
            ", ['persona_id' => (int)$usuario['persona_id']]);
            $motivosReset = $db->queryAll("
                SELECT id, nombre
                FROM atlas_catalogo_motivos_reset_password
                WHERE activo = 1
                ORDER BY nombre ASC
            ");

            return [
                'success' => true,
                'datos' => [
                    'usuario' => $usuario,
                    'modulos' => $modulos,
                    'motivos_reset_password' => $motivosReset,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'mensaje' => 'No se pudo cargar el detalle del acceso Atlas.', 'error' => $e->getMessage()];
        }
    }

    public static function guardarPermisosAccesoAtlas(array $input): array
    {
        $db = null;
        try {
            $id = (int)($input['id'] ?? 0);
            if ($id <= 0) {
                return ['success' => false, 'mensaje' => 'Usuario invalido.'];
            }
            $modulos = $input['modulos'] ?? [];
            if (!is_array($modulos)) {
                $modulos = [];
            }
            $permitidos = array_fill_keys(self::MODULOS_ATLAS_IDS, true);
            $modulos = array_values(array_unique(array_filter(array_map('intval', $modulos), static function ($mid) use ($permitidos) {
                return isset($permitidos[$mid]);
            })));

            $db = new Database();
            self::asegurarAccesosAtlas($db);
            self::asegurarPermisosSucursalesAtlas($db);

            $usuario = $db->queryOne("
                SELECT au.id, au.persona_id, au.nombre, au.puesto
                FROM atlas_acceso_usuarios au
                WHERE au.id = :id
                  AND au.origen = 'comercial_mexico'
                LIMIT 1
            ", ['id' => $id]);
            if (!$usuario) {
                return ['success' => false, 'mensaje' => 'No se encontro el usuario en Accesos Atlas.'];
            }
            $puestoUsuario = strtoupper(trim((string)($usuario['puesto'] ?? '')));
            if (in_array(self::MODULO_ATLAS_RUTAS_COMBO_GESTOR_NIVELES, $modulos, true)
                && preg_match('/\b(GESTOR|ASESOR|EJECUTIVO)\b/u', $puestoUsuario)) {
                return ['success' => false, 'mensaje' => 'Este permiso especial no puede asignarse a gestores o asesores.'];
            }
            $personaId = (int)$usuario['persona_id'];
            $accesoMovil = (int)($input['acceso_movil'] ?? 0) === 1 ? 1 : 0;
            $accesoAsistenciasMovil = $accesoMovil === 1
                && (int)($input['acceso_asistencias_movil'] ?? 0) === 1
                ? 1
                : 0;

            $db->beginTransaction();
            $db->CRUD(
                "UPDATE atlas_acceso_usuarios
                 SET acceso_movil = :acceso_movil,
                     acceso_asistencias_movil = :acceso_asistencias_movil
                 WHERE id = :id
                   AND origen = 'comercial_mexico'",
                [
                    'acceso_movil' => $accesoMovil,
                    'acceso_asistencias_movil' => $accesoAsistenciasMovil,
                    'id' => $id,
                ]
            );
            $db->CRUD(
                "DELETE FROM asigna_modulo_web
                 WHERE usuario_id = :uid
                   AND modulo_web_id IN (" . implode(',', array_map('intval', self::MODULOS_ATLAS_IDS)) . ")",
                ['uid' => $personaId]
            );
            foreach ($modulos as $moduloId) {
                $db->CRUD(
                    "INSERT INTO asigna_modulo_web (usuario_id, modulo_web_id)
                     VALUES (:uid, :mid)",
                    ['uid' => $personaId, 'mid' => $moduloId]
                );
            }
            $db->CRUD(
                "UPDATE persona SET session_version = COALESCE(session_version, 1) + 1 WHERE id = :id",
                ['id' => $personaId]
            );
            $db->commit();

            return [
                'success' => true,
                'mensaje' => 'Permisos Atlas guardados.',
                'datos' => [
                    'persona_id' => $personaId,
                    'modulos' => $modulos,
                    'acceso_movil' => $accesoMovil,
                    'acceso_asistencias_movil' => $accesoAsistenciasMovil,
                ],
            ];
        } catch (\Throwable $e) {
            if ($db && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudieron guardar los permisos Atlas.', 'error' => $e->getMessage()];
        }
    }

    public static function restablecerPasswordAccesoAtlas(array $input): array
    {
        $db = null;
        try {
            $id = (int)($input['id'] ?? 0);
            $motivoId = (int)($input['motivo_id'] ?? 0);
            $password = trim((string)($input['password'] ?? ''));
            $restablecidoPor = self::nullableInt($input['_usuario_id'] ?? null);

            if ($id <= 0) {
                return ['success' => false, 'mensaje' => 'Usuario invalido.'];
            }
            if ($motivoId <= 0) {
                return ['success' => false, 'mensaje' => 'Selecciona el motivo del restablecimiento.'];
            }
            if (strlen($password) < 6 || strlen($password) > 30) {
                return ['success' => false, 'mensaje' => 'La contrasena debe tener entre 6 y 30 caracteres.'];
            }

            $db = new Database();
            self::asegurarAccesosAtlas($db);
            self::asegurarRestablecimientoPasswordAtlas($db);

            $usuario = $db->queryOne("
                SELECT au.id, au.persona_id, au.nombre, p.password AS password_actual
                FROM atlas_acceso_usuarios au
                INNER JOIN persona p ON p.id = au.persona_id
                WHERE au.id = :id
                  AND au.origen = 'comercial_mexico'
                LIMIT 1
            ", ['id' => $id]);
            if (!$usuario) {
                return ['success' => false, 'mensaje' => 'No se encontro el usuario en Accesos Atlas.'];
            }

            $motivo = $db->queryOne("
                SELECT id, nombre
                FROM atlas_catalogo_motivos_reset_password
                WHERE id = :id
                  AND activo = 1
                LIMIT 1
            ", ['id' => $motivoId]);
            if (!$motivo) {
                return ['success' => false, 'mensaje' => 'El motivo seleccionado no esta activo.'];
            }

            $personaId = (int)$usuario['persona_id'];
            $db->beginTransaction();
            $db->CRUD(
                "UPDATE persona
                 SET password = :password,
                     session_version = COALESCE(session_version, 1) + 1
                 WHERE id = :id",
                ['password' => $password, 'id' => $personaId]
            );
            $db->CRUD(
                "INSERT INTO atlas_bitacora_reset_password
                    (acceso_usuario_id, persona_id, motivo_id, motivo, password_anterior, password_nueva, restablecido_por)
                 VALUES
                    (:acceso_id, :persona_id, :motivo_id, :motivo, :password_anterior, :password_nueva, :restablecido_por)",
                [
                    'acceso_id' => $id,
                    'persona_id' => $personaId,
                    'motivo_id' => (int)$motivo['id'],
                    'motivo' => (string)$motivo['nombre'],
                    'password_anterior' => $usuario['password_actual'] ?? null,
                    'password_nueva' => $password,
                    'restablecido_por' => $restablecidoPor,
                ]
            );
            $db->commit();

            return [
                'success' => true,
                'mensaje' => 'Contrasena restablecida.',
                'datos' => [
                    'persona_id' => $personaId,
                    'password' => $password,
                    'motivo' => (string)$motivo['nombre'],
                ],
            ];
        } catch (\Throwable $e) {
            if ($db && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'No se pudo restablecer la contrasena.', 'error' => $e->getMessage()];
        }
    }

    private static function estadoCatalogoVal($v): string
    {
        $s = strtolower(self::strVal($v));
        return in_array($s, ['borrador', 'pendiente', 'publicado'], true) ? $s : 'publicado';
    }

    private static function claveDesdeTexto(string $texto): string
    {
        $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $s = strtoupper(preg_replace('/[^A-Z0-9]+/', '_', (string)$s));
        $s = trim($s, '_');
        return $s !== '' ? substr($s, 0, 80) : 'SIN_CLAVE';
    }

    private static function guardarSimple(string $tabla, array $datos, int $id, array $requeridos, string $nombreEntidad): array
    {
        try {
            foreach ($requeridos as $campo) {
                if (trim((string)($datos[$campo] ?? '')) === '') {
                    return ['success' => false, 'mensaje' => 'Captura el nombre.'];
                }
            }

            $db = new Database();
            if ($id > 0) {
                $datos['id'] = $id;
                $sets = [];
                foreach (array_keys($datos) as $campo) {
                    if ($campo === 'id') {
                        continue;
                    }
                    $sets[] = "$campo = :$campo";
                }
                $db->CRUD("UPDATE $tabla SET " . implode(', ', $sets) . " WHERE id = :id", $datos);
                return ['success' => true, 'mensaje' => ucfirst($nombreEntidad) . ' actualizado.', 'id' => $id];
            }

            $campos = array_keys($datos);
            $db->CRUD(
                "INSERT INTO $tabla (" . implode(', ', $campos) . ") VALUES (:" . implode(', :', $campos) . ")",
                $datos
            );
            return ['success' => true, 'mensaje' => ucfirst($nombreEntidad) . ' agregado.', 'id' => $db->lastInsertId()];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mensaje' => 'No se pudo guardar el catÃƒÂ¡logo.',
                'error' => $e->getMessage(),
            ];
        }
    }

    private static function strVal($v): string
    {
        return trim((string)($v ?? ''));
    }

    private static function normalizarNombreCatalogo($v): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string)($v ?? '')));
    }

    private static function normalizarNombreCatalogoParaComparar($v): string
    {
        return mb_strtolower(self::normalizarNombreCatalogo($v), 'UTF-8');
    }

    private static function nullableStr($v): ?string
    {
        $s = self::strVal($v);
        return $s === '' ? null : $s;
    }

    private static function intVal($v): int
    {
        return (int)($v ?? 0);
    }

    private static function nullableInt($v): ?int
    {
        $n = (int)($v ?? 0);
        return $n > 0 ? $n : null;
    }

    private static function nullableDecimal($v): ?string
    {
        $s = self::strVal($v);
        if ($s === '' || !is_numeric($s)) {
            return null;
        }
        return $s;
    }

    private static function activoVal($v): int
    {
        return (int)$v === 1 ? 1 : 0;
    }

    private static function normalizarColor($v): ?string
    {
        $s = self::nullableStr($v);
        if ($s === null) {
            return null;
        }
        if ($s[0] !== '#') {
            $s = '#' . $s;
        }
        return preg_match('/^#[0-9a-f]{6}$/i', $s) ? strtoupper($s) : null;
    }
}
