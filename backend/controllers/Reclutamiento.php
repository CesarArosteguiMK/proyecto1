<?php

namespace Controllers;

use Core\Controller;
use Models\Reclutamiento as ReclutamientoDAO;
use Models\ReclutamientoData\CatalogoCorporativoConsulta;
use Services\ReclutamientoArchivoService;
use Services\ReclutamientoCvAnalyzer;

require_once __DIR__ . '/../models/reclutamiento/CatalogoCorporativoConsulta.php';
require_once __DIR__ . '/../services/ReclutamientoCvAnalyzer.php';

/**
 * Módulo independiente de Reclutamiento y Atracción.
 * Presenta el flujo operativo mientras se define la persistencia de datos.
 */
class Reclutamiento extends Controller
{
    private const MODULO_ADMINISTRAR_ACCESOS_CAPITAL_HUMANO = 140;
    private const BASE_LOCAL_PRUEBA = 'sparta_ddl_prueba';

    /** Herramientas habilitadas sólo por configuración local no versionada. */
    private function herramientasLocales(): array
    {
        $ruta = dirname(__DIR__) . '/config/local_module_access.php';
        if (!is_file($ruta) || !is_readable($ruta)) return [];
        $configuracion = require $ruta;
        if (!is_array($configuracion)) return [];
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $host = preg_replace('/:\d+$/', '', $host) ?: '';
        if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)) return [];
        return (array) ($configuracion['reclutamiento'] ?? []);
    }

    private function vistaSimuladaLocal(): bool
    {
        return !empty($this->herramientasLocales()['simular_perfiles']);
    }

    private function diagnosticoEsquemaLocal(): bool
    {
        return !empty($this->herramientasLocales()['diagnosticar_esquema_produccion']);
    }
    /** Consulta los catálogos corporativos sin modificarlos. */
    private function catalogosCorporativos(): array
    {
        return (new CatalogoCorporativoConsulta())->obtener();
    }

    /** Enriquece el tablero con el nombre corporativo del responsable, sin escribir en Corporativo. */
    private function enriquecerResponsablesProspectos(array $tablero): array
    {
        $ids = array_column((array) ($tablero['candidates'] ?? []), 'leader_person_id');
        $nombres = (new CatalogoCorporativoConsulta())->nombresPersonasActivas($ids);
        foreach ((array) ($tablero['candidates'] ?? []) as $indice => $prospecto) {
            $id = (int) ($prospecto['leader_person_id'] ?? 0);
            $tablero['candidates'][$indice]['leader_name'] = $nombres[$id] ?? '';
        }
        return $tablero;
    }

    private function modoSimulacion(): bool
    {
        return getenv('RECLUTAMIENTO_MODO_SIMULACION') === '1';
    }

    private function responder(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    private function guardarArchivoSubido(array $archivo, string $subdirectorio, array $mimes): ?array
    {
        return (new ReclutamientoArchivoService())->guardarSubido($archivo, $subdirectorio, $mimes);
    }

    /**
     * El módulo 140 es el acceso inicial de confianza: permite preparar
     * Reclutamiento cuando aún no hay ningún rol local asignado.
     */
    private function puedeAdministrarRolesPorModulo(): bool
    {
        $modulos = array_map('intval', (array) ($_SESSION['modulos'] ?? []));
        return in_array(self::MODULO_ADMINISTRAR_ACCESOS_CAPITAL_HUMANO, $modulos, true);
    }

    private function puedeAdministrarRoles(array $acceso): bool
    {
        return $this->puedeAdministrarRolesPorModulo()
            || in_array('roles', (array) ($acceso['permisos'] ?? []), true);
    }

    private function esAdministradorReclutamiento(array $acceso): bool
    {
        return in_array('administrador', array_column((array) ($acceso['roles'] ?? []), 'clave'), true);
    }

    private function validarClaveAcceso($clave, string $campo): string
    {
        $clave = strtolower(trim((string) $clave));
        if (!preg_match('/^[a-z][a-z0-9_]{2,49}$/', $clave)) {
            throw new \InvalidArgumentException("La clave de {$campo} debe usar 3 a 50 letras minúsculas, números o guion bajo.");
        }
        return $clave;
    }

    /** Genera una clave interna; nunca se captura desde la pantalla. */
    private function generarClaveAcceso(string $nombre, string $prefijo): string
    {
        $base = strtolower(trim((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nombre)));
        $base = preg_replace('/[^a-z0-9]+/', '_', $base);
        $base = trim((string) $base, '_');
        $base = substr($base !== '' ? $base : 'registro', 0, 35);
        return $prefijo . '_' . $base . '_' . substr(bin2hex(random_bytes(4)), 0, 8);
    }

    /** Contexto temporal de prueba. No sustituye la sesión corporativa original. */
    private function subsesionLocal(ReclutamientoDAO $dao): ?array
    {
        $subsesion = $_SESSION['reclutamiento_subsesion'] ?? null;
        if (!is_array($subsesion)) return null;
        if (($subsesion['expira_en'] ?? 0) < time() || $dao->baseDatosLocal() !== self::BASE_LOCAL_PRUEBA) {
            unset($_SESSION['reclutamiento_subsesion']);
            return null;
        }
        return $subsesion;
    }

    private function filtrarTableroPorAlcance(array $tablero, ?array $subsesion): array
    {
        if ($subsesion && !empty($subsesion['direccion_organizacional_nombre'])) {
            $direccion = mb_strtoupper(trim((string) $subsesion['direccion_organizacional_nombre']), 'UTF-8');
            $aceptaDireccion = static fn (array $fila): bool => mb_strtoupper(trim((string) ($fila['direccion_organizacional_nombre'] ?? '')), 'UTF-8') === $direccion;
            foreach (['vacantes', 'candidatos', 'descartados'] as $clave) {
                if (isset($tablero[$clave])) $tablero[$clave] = array_values(array_filter((array) $tablero[$clave], $aceptaDireccion));
            }
        }
        if ($subsesion && ($subsesion['rol_clave'] ?? '') === 'lider') {
            $personaId = (int) ($subsesion['persona_id'] ?? 0);
            $tablero['candidatos'] = array_values(array_filter((array) ($tablero['candidatos'] ?? []), static fn (array $fila): bool => (int) ($fila['leader_person_id'] ?? 0) === $personaId));
        }
        return $tablero;
    }

    private function accesoActual(string $permiso = ''): array
    {
        $actorOriginalId = (int) ($_SESSION['usuario_id'] ?? 0);
        $dao = new ReclutamientoDAO();
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET' && $dao->baseDatosLocal() !== self::BASE_LOCAL_PRUEBA) {
            $this->responder(['success' => false, 'mensaje' => 'Acción anulada: Reclutamiento sólo puede guardar en la base local sparta_ddl_prueba.'], 403);
            exit;
        }
        // Una subsesión nunca puede degradarse silenciosamente a la identidad real
        // si la conexión deja de apuntar a la base local de pruebas.
        if (is_array($_SESSION['reclutamiento_subsesion'] ?? null) && $dao->baseDatosLocal() !== self::BASE_LOCAL_PRUEBA) {
            $this->responder(['success' => false, 'mensaje' => 'Acción anulada: la subsesión sólo puede operar en sparta_ddl_prueba.'], 403);
            exit;
        }
        $subsesion = $this->subsesionLocal($dao);
        $personaId = (int) ($subsesion['persona_id'] ?? $actorOriginalId);
        $acceso = $subsesion ? $dao->accesoPorRol((int) ($subsesion['rol_id'] ?? 0)) : $dao->acceso($personaId);
        $accesoActorOriginal = $actorOriginalId > 0 ? $dao->acceso($actorOriginalId) : ['roles' => [], 'permisos' => []];
        if (!$subsesion && !$acceso['roles'] && $actorOriginalId > 0 && ($this->modoSimulacion() || $this->puedeAdministrarRolesPorModulo())) {
            // El administrador corporativo conserva control total del módulo;
            // la falta de una asignación local sólo impide simular a ese usuario.
            $acceso = $dao->accesoSimulado();
        }
        // Una subsesión debe representar únicamente al rol elegido. La sesión
        // original sólo administra roles cuando no se está simulando un perfil.
        $administraRoles = $permiso === 'roles' && ($subsesion
            ? in_array('roles', (array) ($acceso['permisos'] ?? []), true)
            : ($this->puedeAdministrarRoles($acceso) || $this->puedeAdministrarRoles($accesoActorOriginal)));
        if ((!$acceso['roles'] && !$administraRoles) || ($permiso !== '' && !in_array($permiso, $acceso['permisos'], true) && !$administraRoles)) {
            $this->responder(['success' => false, 'mensaje' => 'No autorizado.'], 403);
            exit;
        }
        return [$personaId, $acceso, $actorOriginalId, $subsesion];
    }

    /** Administradores y coordinadores pueden supervisar cualquier postulación; líderes, sólo la propia. */
    private function requiereAsignacionPropia(array $acceso): bool
    {
        $claves = array_column((array) ($acceso['roles'] ?? []), 'clave');
        return !array_intersect($claves, ['administrador', 'coordinador']);
    }

    private function autorizarPostulacionLider(ReclutamientoDAO $dao, int $prospectoVacanteId, int $personaId, array $acceso): bool
    {
        if ($prospectoVacanteId <= 0) {
            $this->responder(['success' => false, 'mensaje' => 'Postulación inválida.'], 422);
            return false;
        }
        if ($this->requiereAsignacionPropia($acceso) && !$dao->prospectoAsignadoALider($prospectoVacanteId, $personaId)) {
            $this->responder(['success' => false, 'mensaje' => 'No tienes acceso a esta postulación.'], 403);
            return false;
        }
        return true;
    }

    /** Valida un líder de prueba contra la dirección local de la vacante. */
    private function liderElegibleParaVacante(ReclutamientoDAO $dao, string $vacanteUuid, int $personaId): bool
    {
        return $dao->liderPruebaElegibleParaVacante($vacanteUuid, $personaId);
    }

    private function puedeAsignarLiderParaVacante(ReclutamientoDAO $dao, array $acceso, string $vacanteUuid): bool
    {
        $vacante = $dao->vacantePorUuidParaAsignacion($vacanteUuid);
        if (!$vacante) return false;
        $roles = array_column((array) ($acceso['roles'] ?? []), 'clave');
        if (in_array('administrador', $roles, true)) return true;
        $esCobranza = $dao->catalogoPuestoEsCobranza((int) ($vacante['catalogo_puesto_vacante_id'] ?? 0));
        return $esCobranza
            ? in_array('coordinador_cobranza', $roles, true)
            : in_array('coordinador', $roles, true);
    }

    /** Muestra el tablero operativo del módulo. */
    public function index()
    {
        $actorOriginalId = (int) ($_SESSION['usuario_id'] ?? 0);
        $dao = new ReclutamientoDAO();
        $subsesion = $this->subsesionLocal($dao);
        $personaId = (int) ($subsesion['persona_id'] ?? $actorOriginalId);
        $acceso = $subsesion ? $dao->accesoPorRol((int) ($subsesion['rol_id'] ?? 0)) : $dao->acceso($personaId);
        $accesoActorOriginal = $actorOriginalId > 0 ? $dao->acceso($actorOriginalId) : ['roles' => [], 'permisos' => []];
        if (!$subsesion && !$acceso['roles'] && $actorOriginalId > 0 && ($this->modoSimulacion() || $this->puedeAdministrarRolesPorModulo())) {
            $acceso = $dao->accesoSimulado();
        }
        $puedeAdministrarRoles = $subsesion
            ? in_array('roles', (array) ($acceso['permisos'] ?? []), true)
            : ($this->puedeAdministrarRoles($acceso) || $this->puedeAdministrarRoles($accesoActorOriginal));
        $puedeEditarRolesBase = $subsesion
            ? $this->esAdministradorReclutamiento($acceso)
            : ($this->puedeAdministrarRolesPorModulo() || $this->esAdministradorReclutamiento($acceso) || $this->esAdministradorReclutamiento($accesoActorOriginal));
        $simulacionLocal = $this->vistaSimuladaLocal();
        $this->set('titulo', 'Reclutamiento y Atracción');
        $this->set('reclutamientoSinAcceso', empty($acceso['roles']) && !$puedeAdministrarRoles && !$simulacionLocal);
        $this->set('reclutamientoPuedeAdministrarRoles', $puedeAdministrarRoles);
        $this->set('reclutamientoPuedeEditarRolesBase', $puedeEditarRolesBase);
        $this->set('reclutamientoModoAccesosInicial', empty($acceso['roles']) && $puedeAdministrarRoles);
        $this->set('reclutamientoRolesActuales', array_column((array) ($acceso['roles'] ?? []), 'nombre'));
        $this->set('reclutamientoSimulacion', $simulacionLocal);
        $this->set('reclutamientoDiagnosticoLocal', $this->diagnosticoEsquemaLocal());
        $dao->sincronizarContratacionesPorCurp();
        $tablero = $this->filtrarTableroPorAlcance($dao->tablero(), $subsesion);
        $tablero = $this->enriquecerResponsablesProspectos(array_merge($tablero, $this->catalogosCorporativos()));
        $this->set('reclutamientoCatalogoRolesVacio', empty($tablero['roles']));
        $this->set('reclutamientoInicial', json_encode($tablero, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP));
        $this->set('reclutamientoAcceso', json_encode($acceso, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP));
        $this->set('reclutamientoPersonaId', $personaId);
        $this->set('reclutamientoSubsesion', json_encode($subsesion ?: null, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP));
        $this->set('css', '<link rel="stylesheet" href="/assets/css/reclutamiento/reclutamiento.css?v=37">');
        $this->set('script', <<<'HTML'
<script src="/assets/js/reclutamiento/reclutamiento-ui.js?v=5"></script>
<script src="/assets/js/style.js?v=1"></script>
<script src="/assets/js/reclutamiento/reclutamiento-responsive.js?v=1"></script>
<script src="/assets/js/reclutamiento/reclutamiento-insights.js?v=5"></script>
<script src="/assets/js/reclutamiento/reclutamiento-complementos.js?v=1"></script>
<script src="/assets/js/reclutamiento/reclutamiento-mi-dia.js?v=1"></script>
<script src="/assets/js/reclutamiento/reclutamiento-vacantes.js?v=9"></script>
<script src="/assets/js/reclutamiento/reclutamiento-vacantes-formulario.js?v=17"></script>
<script src="/assets/js/reclutamiento/reclutamiento-prospectos-cv.js?v=46"></script>
<script src="/assets/js/reclutamiento/reclutamiento-mensajes.js?v=1"></script>
<script src="/assets/js/reclutamiento/reclutamiento-campanias.js?v=5"></script>
<script src="/assets/js/reclutamiento/reclutamiento-campanias-flujo.js?v=10"></script>
<script src="/assets/js/reclutamiento/reclutamiento-campanias-flyers.js?v=2"></script>
<script src="/assets/js/reclutamiento/reclutamiento-meta-connection.js?v=2"></script>
<script src="/assets/js/reclutamiento/reclutamiento-flyers.js?v=1"></script>
<script src="/assets/js/reclutamiento/reclutamiento-flyer-zonas.js?v=1"></script>
        <script src="/assets/js/reclutamiento/reclutamiento-plantillas-oficiales.js?v=2"></script>
<script src="/assets/js/reclutamiento/reclutamiento-flyer-preview.js?v=5"></script>
<script src="/assets/js/reclutamiento/reclutamiento-flyer-render.js?v=4"></script>
<script src="/assets/js/reclutamiento/reclutamiento-flyer-guardar.js?v=2"></script>
<script src="/assets/js/reclutamiento/reclutamiento-roles.js?v=1"></script>
<script src="/assets/js/reclutamiento/reclutamiento-app.js?v=44"></script>
HTML);
        $this->render('reclutamiento');
    }


    /** Guarda una vacante propia del módulo. */
    /** Carga registros operativos para recorridos internos. */
    /** Devuelve el estado del tablero sin cambiar la pantalla actual. */
    public function datos(): void
    {
        [, , , $subsesion] = $this->accesoActual();
        $dao = new ReclutamientoDAO();
        $dao->sincronizarContratacionesPorCurp();
        $tablero = $dao->tablero();
        $this->responder([
            'success' => true,
            'datos' => $this->enriquecerResponsablesProspectos(array_merge($this->filtrarTableroPorAlcance($tablero, $subsesion), $this->catalogosCorporativos())),
        ]);
    }

    /** Perfiles generales disponibles para probar permisos locales de Reclutamiento. */
    public function opcionesSubsesion(): void
    {
        $dao = new ReclutamientoDAO();
        if ($dao->baseDatosLocal() !== self::BASE_LOCAL_PRUEBA) {
            $this->responder(['success' => false, 'mensaje' => 'La subsesión sólo está disponible en la base local sparta_ddl_prueba.'], 403); return;
        }
        $this->responder(['success' => true, 'roles' => $dao->rolesSimulables(), 'usuarios' => $dao->usuariosSimulables(), 'lideres' => $dao->lideresPrueba(), 'subsesion' => $this->subsesionLocal($dao)]);
    }

    /** Inicia una subsesión efectiva sólo contra sparta_ddl_prueba; la sesión corporativa se conserva intacta. */
    public function iniciarSubsesion(): void
    {
        $dao = new ReclutamientoDAO();
        $actor = (int) ($_SESSION['usuario_id'] ?? 0);
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        if ($dao->baseDatosLocal() !== self::BASE_LOCAL_PRUEBA) {
            $this->responder(['success' => false, 'mensaje' => 'Acción anulada: la subsesión sólo se permite en sparta_ddl_prueba.'], 403); return;
        }
        $persona = (int) ($body['persona_id'] ?? 0); $rol = (int) ($body['rol_id'] ?? 0);
        $rolElegido = null;
        foreach ($dao->rolesSimulables() as $perfil) if ((int) ($perfil['rol_id'] ?? 0) === $rol) { $rolElegido = $perfil; break; }
        if (!$rolElegido) { $this->responder(['success' => false, 'mensaje' => 'El rol elegido no existe en el catálogo local de Reclutamiento.'], 422); return; }
        $asignacion = $rolElegido + ['persona_id' => $actor, 'nombre' => 'Permisos generales', 'catalogo_puesto_vacante_id' => 0, 'direccion_organizacional_nombre' => ''];
        if (($rolElegido['rol_clave'] ?? '') === 'gestor') {
            $asignacion = null;
            foreach ($dao->usuariosSimulables() as $perfil) {
                if ((int) ($perfil['persona_id'] ?? 0) === $persona && (int) ($perfil['rol_id'] ?? 0) === $rol) { $asignacion = $perfil; break; }
            }
            if (!$asignacion) { $this->responder(['success' => false, 'mensaje' => 'Selecciona un Directivo de prueba con una asignación local activa.'], 422); return; }
        }
        if (($rolElegido['rol_clave'] ?? '') === 'lider') {
            $lider = $dao->liderPruebaPorPersona($persona);
            if (!$lider) { $this->responder(['success' => false, 'mensaje' => 'Selecciona un Líder de prueba local activo.'], 422); return; }
            $asignacion = $rolElegido + ['persona_id' => (int) $lider['persona_id'], 'nombre' => (string) $lider['nombre'], 'catalogo_puesto_vacante_id' => 0, 'direccion_organizacional_nombre' => (string) $lider['direccion_organizacional_nombre']];
        }
        $_SESSION['reclutamiento_subsesion'] = ['persona_id' => (int) $asignacion['persona_id'], 'nombre' => (string) $asignacion['nombre'], 'rol_id' => $rol, 'rol_clave' => (string) $asignacion['rol_clave'], 'rol_nombre' => (string) $asignacion['rol_nombre'], 'catalogo_puesto_vacante_id' => (int) $asignacion['catalogo_puesto_vacante_id'], 'direccion_organizacional_nombre' => (string) $asignacion['direccion_organizacional_nombre'], 'areas' => [], 'iniciada_por' => $actor, 'iniciada_en' => time(), 'expira_en' => time() + 1800];
        $this->responder(['success' => true, 'subsesion' => $_SESSION['reclutamiento_subsesion']]);
    }

    public function cerrarSubsesion(): void
    {
        unset($_SESSION['reclutamiento_subsesion']);
        $this->responder(['success' => true]);
    }

    /** Comprueba en modo lectura si el esquema corporativo contiene todo lo requerido por Reclutamiento. */
    public function diagnosticarEsquemaProduccion(): void
    {
        if (!$this->diagnosticoEsquemaLocal()) {
            http_response_code(404);
            $this->responder(['success' => false, 'mensaje' => 'Herramienta no disponible.'], 404);
            return;
        }
        [, $acceso, $actorOriginalId] = $this->accesoActual('roles');
        $esquemaEsperado = require dirname(__DIR__) . '/config/reclutamiento_schema_expected.php';
        $tablas = array_keys($esquemaEsperado);
        try {
            $referenciasEsperadas = (new \Core\DatabaseReclutamiento())->all(
                "SELECT kcu.table_name AS tabla, kcu.column_name AS columna, kcu.referenced_table_name AS tabla_referenciada, kcu.referenced_column_name AS columna_referenciada
                 FROM information_schema.referential_constraints rc
                 INNER JOIN information_schema.key_column_usage kcu ON kcu.constraint_schema = rc.constraint_schema AND kcu.constraint_name = rc.constraint_name AND kcu.table_name = rc.table_name
                 WHERE rc.constraint_schema = DATABASE()
                   AND kcu.table_name LIKE 'reclutamiento_%'
                   AND kcu.referenced_table_name LIKE 'reclutamiento_%'
                 ORDER BY kcu.table_name, kcu.constraint_name, kcu.ordinal_position"
            );
            $db = new \Core\Database();
            // La capa Database trabaja exclusivamente con parámetros nombrados.
            // Se generan a partir de esta lista fija para consultar sin interpolar valores.
            $parametros = [];
            $marcadores = [];
            foreach ($tablas as $indice => $tabla) {
                $nombreParametro = 'tabla_' . $indice;
                $marcadores[] = ':' . $nombreParametro;
                $parametros[$nombreParametro] = $tabla;
            }
            $existentes = $db->queryAll(
                'SELECT TABLE_NAME AS nombre FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (' . implode(',', $marcadores) . ')',
                $parametros
            );
            $mapa = array_fill_keys(array_column($existentes, 'nombre'), true);
            $columnas = $db->queryAll(
                'SELECT TABLE_NAME AS tabla, COLUMN_NAME AS columna FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (' . implode(',', $marcadores) . ') ORDER BY TABLE_NAME, ORDINAL_POSITION',
                $parametros
            );
            $columnasPorTabla = [];
            foreach ($columnas as $columna) {
                $columnasPorTabla[$columna['tabla']][] = $columna['columna'];
            }
            $referenciasProduccion = $db->queryAll(
                'SELECT kcu.table_name AS tabla, kcu.column_name AS columna, kcu.referenced_table_name AS tabla_referenciada, kcu.referenced_column_name AS columna_referenciada
                 FROM information_schema.referential_constraints rc
                 INNER JOIN information_schema.key_column_usage kcu ON kcu.constraint_schema = rc.constraint_schema AND kcu.constraint_name = rc.constraint_name AND kcu.table_name = rc.table_name
                 WHERE rc.constraint_schema = DATABASE() AND kcu.table_name IN (' . implode(',', $marcadores) . ') AND kcu.referenced_table_name LIKE \'reclutamiento\\_%\' ESCAPE \'\\\'\'
                 ORDER BY kcu.table_name, kcu.constraint_name, kcu.ordinal_position',
                $parametros
            );
            $firmaFk = static fn (array $fk): string => $fk['tabla'] . '.' . $fk['columna'] . ' → ' . $fk['tabla_referenciada'] . '.' . $fk['columna_referenciada'];
            $esperadasPorFirma = [];
            foreach ($referenciasEsperadas as $fk) $esperadasPorFirma[$firmaFk($fk)] = $fk;
            $produccionPorFirma = [];
            foreach ($referenciasProduccion as $fk) $produccionPorFirma[$firmaFk($fk)] = $fk;
            $fkFaltantes = array_values(array_diff_key($esperadasPorFirma, $produccionPorFirma));
            $fkAdicionales = array_values(array_diff_key($produccionPorFirma, $esperadasPorFirma));
            $resultado = [];
            foreach ($esquemaEsperado as $tabla => $columnasEsperadas) {
                $existeTabla = isset($mapa[$tabla]);
                $columnasActuales = $columnasPorTabla[$tabla] ?? [];
                $resultado[] = [
                    'tabla' => $tabla,
                    'existe' => $existeTabla,
                    'columnas_faltantes' => $existeTabla ? array_values(array_diff($columnasEsperadas, $columnasActuales)) : [],
                    'columnas_adicionales' => $existeTabla ? array_values(array_diff($columnasActuales, $columnasEsperadas)) : [],
                ];
            }
            $faltantes = array_values(array_filter($resultado, static fn (array $fila): bool => !$fila['existe']));
            $diferenciasColumnas = array_values(array_filter($resultado, static fn (array $fila): bool => !empty($fila['columnas_faltantes']) || !empty($fila['columnas_adicionales'])));
            $this->responder([
                'success' => true,
                'total' => count($tablas),
                'presentes' => count($tablas) - count($faltantes),
                'faltantes' => $faltantes,
                'diferencias_columnas' => $diferenciasColumnas,
                'total_fk' => count($referenciasEsperadas),
                'fk_faltantes' => array_map($firmaFk, $fkFaltantes),
                'fk_adicionales' => array_map($firmaFk, $fkAdicionales),
                'tablas' => $resultado,
            ]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => 'No fue posible consultar el esquema corporativo: ' . $error->getMessage()], 422);
        }
    }

    /** Registra un prospecto manual o desde una conversación; el segundo caso exige CV. */
    public function guardarProspecto(): void
    {
        [$personaId, $acceso] = $this->accesoActual('candidates');
        if ($this->requiereAsignacionPropia($acceso)) { $this->responder(['success' => false, 'mensaje' => 'Sólo Coordinación o Administración puede registrar y asignar prospectos.'], 403); return; }
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $paterno = trim((string) ($_POST['apellido_paterno'] ?? ''));
        $materno = trim((string) ($_POST['apellido_materno'] ?? ''));
        $vacanteUuid = strtolower(trim((string) ($_POST['vacante_uuid'] ?? '')));
        $responsableId = (int) ($_POST['responsable_persona_id'] ?? 0);
        $conversacionId = (int) ($_POST['conversacion_id'] ?? 0) ?: null;
        $curp = strtoupper(preg_replace('/[^A-Z0-9]/', '', trim((string) ($_POST['curp'] ?? ''))));
        if ($curp !== '' && !preg_match('/^[A-Z0-9]{18}$/', $curp)) { $this->responder(['success' => false, 'mensaje' => 'El CURP debe tener 18 caracteres alfanuméricos.'], 422); return; }
        if ($nombre === '' || $paterno === '' || !preg_match('/^[a-f0-9-]{36}$/', $vacanteUuid) || $responsableId <= 0) { $this->responder(['success' => false, 'mensaje' => 'Indica nombre, apellido paterno, vacante y responsable.'], 422); return; }
        if (!(new CatalogoCorporativoConsulta())->personaActiva($responsableId)) { $this->responder(['success' => false, 'mensaje' => 'El responsable seleccionado ya no está activo en Corporativo.'], 422); return; }
        $archivo = null;
        if (!empty($_FILES['cv'])) {
            $archivo = $this->guardarArchivoSubido($_FILES['cv'], 'cvs', ['application/pdf' => 'pdf']);
            if (!$archivo) { $this->responder(['success' => false, 'mensaje' => 'Adjunta un CV PDF de máximo 15 MB.'], 422); return; }
        }
        if ($conversacionId && !$archivo) { $this->responder(['success' => false, 'mensaje' => 'Desde un chat sólo se registra al prospecto cuando se adjunta su CV.'], 422); return; }
        try {
            $dao = new ReclutamientoDAO();
            $id = $dao->crearProspecto(['nombre' => $nombre, 'apellido_paterno' => $paterno, 'apellido_materno' => $materno, 'telefono' => trim((string) ($_POST['telefono'] ?? '')), 'email' => trim((string) ($_POST['email'] ?? '')), 'curp' => $curp, 'vacante_uuid' => $vacanteUuid, 'responsable_persona_id' => $responsableId, 'publicacion_id' => (int) ($_POST['publicacion_id'] ?? 0)], $archivo, $personaId, $conversacionId);
            $this->responder(['success' => true, 'id' => $id, 'coberturas_detectadas' => $dao->sincronizarContratacionesPorCurp()]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    /** Busca responsables corporativos activos para asignar un prospecto; sólo lectura. */
    public function buscarResponsablesProspectos(): void
    {
        $this->accesoActual('candidates');
        $texto = trim((string) ($_GET['q'] ?? ''));
        $vacanteUuid = strtolower(trim((string) ($_GET['vacante_uuid'] ?? '')));
        if (mb_strlen($texto) < 2 || !preg_match('/^[a-f0-9-]{36}$/', $vacanteUuid)) { $this->responder(['success' => true, 'personas' => []]); return; }
        $vacante = (new ReclutamientoDAO())->vacantePorUuidParaAsignacion($vacanteUuid);
        if (!$vacante || (int) ($vacante['departamento_id'] ?? 0) <= 0) { $this->responder(['success' => true, 'personas' => []]); return; }
        $this->responder(['success' => true, 'personas' => (new CatalogoCorporativoConsulta())->buscarLideresActivosDepartamento((int) $vacante['departamento_id'], $texto)]);
    }

    /** Opciones locales para la ficha: jefes del área y responsables jerárquicos alternos. */
    public function opcionesAsignacionProspecto(): void
    {
        [, $acceso] = $this->accesoActual('assignments');
        $vacanteUuid = strtolower(trim((string) ($_GET['vacante_uuid'] ?? '')));
        if (!preg_match('/^[a-f0-9-]{36}$/', $vacanteUuid)) {
            $this->responder(['success' => false, 'mensaje' => 'UUID de vacante inválida.'], 422);
            return;
        }
        $dao = new ReclutamientoDAO();
        if (!$this->puedeAsignarLiderParaVacante($dao, $acceso, $vacanteUuid)) {
            $this->responder(['success' => false, 'mensaje' => 'No puedes asignar líderes para esta Dirección organizacional.'], 403);
            return;
        }
        $this->responder([
            'success' => true,
            'lideres' => $dao->lideresPruebaParaVacante($vacanteUuid),
            'otros' => $dao->otrosResponsablesParaVacante($vacanteUuid),
        ]);
    }

    /** Registra un descarte con motivo y retira el chat del flujo activo. */
    public function descartarProspecto(): void
    {
        [$personaId, $acceso] = $this->accesoActual('leader_review');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int) ($body['prospecto_vacante_id'] ?? 0);
        $motivo = trim((string) ($body['motivo'] ?? ''));
        if ($id <= 0 || $motivo === '') { $this->responder(['success' => false, 'mensaje' => 'Indica el motivo del descarte.'], 422); return; }
        $dao = new ReclutamientoDAO();
        $contexto = $dao->contextoDescarteProspecto($id);
        if (!$contexto) { $this->responder(['success' => false, 'mensaje' => 'El prospecto ya no está disponible para descarte.'], 422); return; }
        $roles = array_column((array) ($acceso['roles'] ?? []), 'clave');
        $asignado = !empty($contexto['lider_persona_id']) && ($contexto['asignacion_estatus'] ?? '') !== 'cancelada';
        $esAdministrador = in_array('administrador', $roles, true);
        $esCoordinador = in_array('coordinador', $roles, true);
        $esCoordinadorCobranza = in_array('coordinador_cobranza', $roles, true);
        if (!$asignado && !($esAdministrador || $esCoordinador || $esCoordinadorCobranza)) {
            $this->responder(['success' => false, 'mensaje' => 'Sólo Coordinación o Administración puede descartar un prospecto sin asignar.'], 403); return;
        }
        if ($asignado && (int) $contexto['es_cobranza'] === 1 && !($esAdministrador || $esCoordinadorCobranza)) {
            $this->responder(['success' => false, 'mensaje' => 'Las postulaciones de Cobranza sólo pueden descartarse por Coordinación de Cobranza o Administración.'], 403); return;
        }
        if ($asignado && (int) $contexto['es_cobranza'] !== 1 && (int) $contexto['lider_persona_id'] !== $personaId) {
            $this->responder(['success' => false, 'mensaje' => 'Sólo el líder asignado puede descartar esta postulación.'], 403); return;
        }
        $origen = !$asignado ? 'gestor' : ((int) $contexto['es_cobranza'] === 1 ? 'coordinacion_cobranza' : 'lider');
        try {
            $dao->descartarProspecto($id, $motivo, $origen, $personaId);
            $comunicacion = $dao->notificarDescarteWhatsapp($id);
            $this->responder(['success' => true, 'comunicacion' => $comunicacion]);
        }
        catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    /** Asigna en bloque postulaciones locales a una persona líder corporativa. */
    public function asignarProspectosLider(): void
    {
        [$personaId, $acceso] = $this->accesoActual('assignments');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            $vacanteUuid = strtolower(trim((string) ($body['vacante_uuid'] ?? '')));
            $liderId = (int) ($body['lider_persona_id'] ?? 0);
            $dao = new ReclutamientoDAO();
            if (!preg_match('/^[a-f0-9-]{36}$/', $vacanteUuid) || !$this->puedeAsignarLiderParaVacante($dao, $acceso, $vacanteUuid)) {
                $this->responder(['success' => false, 'mensaje' => 'No puedes asignar líderes para esta Dirección organizacional.'], 403); return;
            }
            if (!$this->liderElegibleParaVacante($dao, $vacanteUuid, $liderId)) {
                $this->responder(['success' => false, 'mensaje' => 'El responsable no es elegible para la estructura y nivel de la vacante.'], 422); return;
            }
            $total = $dao->asignarProspectosALider((array) ($body['prospecto_vacante_ids'] ?? []), $liderId, $personaId, $vacanteUuid);
            $this->responder(['success' => true, 'asignados' => $total]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    /** Sólo Coordinación agenda entrevistas y dispara la comunicación vinculada por WhatsApp. */
    public function agendarEntrevista(): void
    {
        [$personaId, $acceso] = $this->accesoActual('candidates');
        $roles = array_column((array) ($acceso['roles'] ?? []), 'clave');
        if (!in_array('coordinador', $roles, true)) { $this->responder(['success'=>false,'mensaje'=>'Sólo el rol Coordinador puede agendar entrevistas.'], 403); return; }
        try {
            $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $resultado = (new ReclutamientoDAO())->agendarEntrevista($body, $personaId);
            $this->responder(['success'=>true] + $resultado);
        } catch (\Throwable $error) { $this->responder(['success'=>false,'mensaje'=>$error->getMessage()],422); }
    }

    /** Comprueba la ventana Meta antes de que Coordinación confirme el envío. */
    public function prepararInvitacionEntrevista(): void
    {
        [, $acceso] = $this->accesoActual('candidates');
        $roles = array_column((array) ($acceso['roles'] ?? []), 'clave');
        if (!in_array('coordinador', $roles, true)) { $this->responder(['success'=>false,'mensaje'=>'Sólo el rol Coordinador puede preparar invitaciones.'], 403); return; }
        try {
            $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $resultado = (new ReclutamientoDAO())->prepararInvitacionEntrevista((int) ($body['prospecto_vacante_id'] ?? 0));
            $this->responder(['success'=>true] + $resultado);
        } catch (\Throwable $error) { $this->responder(['success'=>false,'mensaje'=>$error->getMessage()],422); }
    }


    /** Actualiza el catálogo de permisos de un rol local. */
    public function guardarPermisosRol(): void
    {
        $this->accesoActual('roles');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $rolId = (int) ($body['rol_id'] ?? 0);
        $tipoAlcance = (string) ($body['tipo_alcance'] ?? 'total');
        $alcance = ['tipo' => $tipoAlcance, 'direccion_id' => (int) ($body['direccion_organizacional_id'] ?? 0), 'area_id' => (int) ($body['area_organizacional_id'] ?? 0), 'departamento_id' => (int) ($body['departamento_id'] ?? 0)];
        $permisos = array_values(array_filter((array) ($body['permisos'] ?? []), 'is_numeric'));
        if ($rolId <= 0) {
            $this->responder(['success' => false, 'mensaje' => 'Rol inválido.'], 422);
            return;
        }
        $accesoActorOriginal = $actorOriginalId > 0 ? (new ReclutamientoDAO())->acceso($actorOriginalId) : ['roles' => []];
        $puedeModificarBase = $this->puedeAdministrarRolesPorModulo()
            || $this->esAdministradorReclutamiento($acceso)
            || $this->esAdministradorReclutamiento($accesoActorOriginal);
        (new ReclutamientoDAO())->actualizarPermisosRol($rolId, $permisos, $puedeModificarBase);
        $this->responder(['success' => true]);
    }

    /** Crea los perfiles y permisos recomendados para el primer uso del módulo. */
    public function inicializarCatalogoRoles(): void
    {
        $this->accesoActual('roles');
        try {
            $resultado = (new ReclutamientoDAO())->inicializarCatalogoRoles();
            $this->responder(['success' => true, 'resultado' => $resultado]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }

    /** Agrega un rol de Reclutamiento sin tocar los perfiles existentes. */
    public function crearRol(): void
    {
        $this->accesoActual('roles');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            $nombre = trim((string) ($body['nombre'] ?? ''));
            $descripcion = trim((string) ($body['descripcion'] ?? ''));
            if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) throw new \InvalidArgumentException('Indica un nombre de rol de 3 a 100 caracteres.');
            $id = (new ReclutamientoDAO())->crearRol($this->generarClaveAcceso($nombre, 'rol'), $nombre, $descripcion);
            $this->responder(['success' => true, 'id' => $id]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }

    /** Agrega un permiso exclusivo del área de Reclutamiento. */
    public function crearPermiso(): void
    {
        $this->accesoActual('roles');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            $nombre = trim((string) ($body['nombre'] ?? ''));
            $seccion = trim((string) ($body['seccion'] ?? 'Administración'));
            $tipo = (string) ($body['tipo'] ?? 'accion');
            if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) throw new \InvalidArgumentException('Indica un nombre de permiso de 3 a 100 caracteres.');
            if (mb_strlen($seccion) < 3 || mb_strlen($seccion) > 60) throw new \InvalidArgumentException('Indica una sección válida para el permiso.');
            if (!in_array($tipo, ['seccion', 'accion'], true)) throw new \InvalidArgumentException('El tipo de permiso no es válido.');
            $id = (new ReclutamientoDAO())->crearPermiso($this->generarClaveAcceso($nombre, 'permiso'), $nombre, $seccion, $tipo);
            $this->responder(['success' => true, 'id' => $id]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }

    /** Busca personas corporativas activas para asignar un rol, sin exponer el catálogo completo. */
    public function buscarPersonasRoles(): void
    {
        $this->accesoActual('roles');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_GET;
        $texto = trim((string) ($body['q'] ?? ''));
        if (mb_strlen($texto) < 2) { $this->responder(['success' => true, 'personas' => []]); return; }
        $this->responder(['success' => true, 'personas' => (new CatalogoCorporativoConsulta())->buscarPersonasActivas($texto)]);
    }

    /** Asigna un rol local a una persona corporativa. */
    public function asignarRol(): void
    {
        [$personaId] = $this->accesoActual('roles');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $destino = (int) ($body['persona_id'] ?? 0);
        $rolId = (int) ($body['rol_id'] ?? 0);
        if ($destino <= 0 || $rolId <= 0) {
            $this->responder(['success' => false, 'mensaje' => 'Persona o rol inválido.'], 422);
            return;
        }
        if (!(new CatalogoCorporativoConsulta())->personaActiva($destino)) {
            $this->responder(['success' => false, 'mensaje' => 'La persona seleccionada no existe o no está activa.'], 422);
            return;
        }
        $idAlcance = $tipoAlcance === 'direccion' ? $alcance['direccion_id'] : ($tipoAlcance === 'area' ? $alcance['area_id'] : ($tipoAlcance === 'departamento' ? $alcance['departamento_id'] : 0));
        if (!(new CatalogoCorporativoConsulta())->alcanceOrganizacionalExiste($tipoAlcance, $idAlcance)) { $this->responder(['success' => false, 'mensaje' => 'El alcance organizacional seleccionado no es válido.'], 422); return; }
        $id = (new ReclutamientoDAO())->asignarRol($destino, $rolId, $personaId, $alcance);
        $this->responder(['success' => true, 'id' => $id]);
    }

    /** Registra una respuesta saliente de la bandeja omnicanal. */
    public function enviarMensaje(): void
    {
        [$personaId] = $this->accesoActual('messages');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $conversacionId = (int) ($body['conversacion_id'] ?? 0);
        $texto = trim((string) ($body['texto'] ?? ''));
        if ($conversacionId <= 0 || $texto === '') {
            $this->responder(['success' => false, 'mensaje' => 'Mensaje inválido.'], 422);
            return;
        }
        try {
            $id = (new ReclutamientoDAO())->enviarMensaje($conversacionId, $texto, $personaId);
            $this->responder(['success' => true, 'id' => $id]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }

    /** Bandeja real: sólo postulación + CV que llegaron por WhatsApp. */
    public function mensajesWhatsapp(): void
    {
        $this->accesoActual('messages');
        $this->responder(['success' => true, 'mensajes' => (new ReclutamientoDAO())->conversacionesWhatsappVinculadas()]);
    }

    /**
     * Vista local de validación para una respuesta exportada de Meta Ads.
     * No consulta ni modifica Meta; el archivo fuente permanece fuera del
     * proyecto, dentro de Pruebas de carga.
     */
    public function metaAdsPrueba(): void
    {
        $this->accesoActual('campaigns');
        $ruta = 'C:\\xampp\\htdocs\\temp_dev\\Reclutamiento\\Pruebas de carga\\json de meta.json';
        $json = is_readable($ruta) ? file_get_contents($ruta) : false;
        $payload = is_string($json) ? json_decode($json, true) : null;
        $filas = [];
        foreach ((array) ($payload['data'] ?? []) as $campania) {
            $insight = (array) (($campania['insights']['data'][0] ?? []));
            $resultado = (float) (($insight['results'][0]['values'][0]['value'] ?? 0));
            $costo = (float) (($insight['cost_per_result'][0]['values'][0]['value'] ?? 0));
            $filas[] = [
                'id' => (string) ($campania['id'] ?? ''),
                'nombre' => trim((string) ($campania['name'] ?? 'Campaña sin nombre')),
                'estado' => strtoupper(trim((string) ($campania['status'] ?? 'UNKNOWN'))),
                'resultados' => $resultado,
                'costo_resultado' => $costo,
                'inversion' => (float) ($insight['spend'] ?? 0),
                'inicio' => (string) ($insight['date_start'] ?? ''),
                'fin' => (string) ($insight['date_stop'] ?? ''),
            ];
        }
        $this->set('titulo', 'Resumen Meta Ads de prueba');
        $this->set('metaAdsFilas', $filas);
        $this->set('metaAdsError', !is_array($payload) ? 'No fue posible leer el JSON de pruebas.' : '');
        $this->set('metaAdsRutaFuente', $ruta);
        $this->render('reclutamiento_meta_ads_prueba');
    }

    public function conversacionWhatsapp(): void
    {
        $this->accesoActual('messages');
        try {
            $id = (int) ($_GET['postulacion_id'] ?? 0);
            if ($id <= 0) throw new \RuntimeException('Postulación inválida.');
            $this->responder(['success' => true, 'datos' => (new ReclutamientoDAO())->conversacionWhatsappVinculada($id)]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    /**
     * Consulta de sólo lectura desde la ficha del prospecto. Conserva la
     * autorización de revisión y no expone el teléfono completo en la respuesta.
     */
    public function conversacionWhatsappProspecto(): void
    {
        [$personaId, $acceso] = $this->accesoActual('leader_review');
        try {
            $id = (int) ($_GET['prospecto_vacante_id'] ?? 0);
            $dao = new ReclutamientoDAO();
            if (!$this->autorizarPostulacionLider($dao, $id, $personaId, $acceso)) return;
            $datos = $dao->conversacionWhatsappVinculada($id);
            $telefono = preg_replace('/\D+/', '', (string) ($datos['destino']['telefono'] ?? '')) ?: '';
            $datos['destino']['telefono_mascarado'] = $telefono !== '' ? '•••• ' . substr($telefono, -4) : '';
            unset($datos['destino']['telefono'], $datos['destino']['phone_number_id']);
            $this->responder(['success' => true, 'datos' => $datos]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }

    public function enviarMensajeWhatsapp(): void
    {
        $this->accesoActual('messages');
        try {
            $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id = (int) ($body['postulacion_id'] ?? 0);
            $texto = trim((string) ($body['texto'] ?? ''));
            if ($id <= 0 || $texto === '') throw new \RuntimeException('Mensaje inválido.');
            (new ReclutamientoDAO())->enviarMensajeWhatsappVinculado($id, $texto);
            $this->responder(['success' => true]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    /** Actualiza únicamente los mensajes de canales que ya pertenecen a Reclutamiento. */
    public function sincronizarMensajes(): void
    {
        [$personaId] = $this->accesoActual('messages');
        try {
            $dao = new ReclutamientoDAO();
            $registrados = $dao->sincronizarMensajesVinculados();
            $dao->procesarChatsVencidos($personaId);
            $tablero = $dao->tablero();
            $this->responder(['success' => true, 'registrados' => $registrados, 'mensajes' => $tablero['mensajes'] ?? []]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }

    /** Persiste la lectura de una conversación al abrirla desde Reclutamiento. */
    public function marcarMensajesLeidos(): void
    {
        $this->accesoActual('messages');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $conversacionId = (int) ($body['conversacion_id'] ?? 0);
        if ($conversacionId <= 0) { $this->responder(['success' => false, 'mensaje' => 'Conversación inválida.'], 422); return; }
        (new ReclutamientoDAO())->marcarMensajesLeidos($conversacionId);
        $this->responder(['success' => true]);
    }

    /** Consulta el resultado almacenado de un CV; no realiza consumo de IA. */
    public function detalleCv(): void
    {
        [$personaId, $acceso] = $this->accesoActual('leader_review');
        $id = (int) ($_GET['prospecto_vacante_id'] ?? 0);
        $dao = new ReclutamientoDAO();
        if (!$this->autorizarPostulacionLider($dao, $id, $personaId, $acceso)) return;
        $detalle = $dao->detalleCv($id);
        if (!$detalle) {
            $this->responder(['success' => false, 'mensaje' => 'No se encontró el candidato.'], 404);
            return;
        }
        $detalle['archivo_url'] = !empty($detalle['archivo_id'])
            ? '/reclutamiento/verCv?prospecto_vacante_id=' . $id
            : null;
        unset($detalle['ruta_storage']);
        $this->responder(['success' => true, 'detalle' => $detalle]);
    }

    /** Entrega el CV desde almacenamiento privado, sin exponer ruta_storage al navegador. */
    public function verCv(): void
    {
        [$personaId, $acceso] = $this->accesoActual('leader_review');
        $id = (int) ($_GET['prospecto_vacante_id'] ?? 0);
        $dao = new ReclutamientoDAO();
        if (!$this->autorizarPostulacionLider($dao, $id, $personaId, $acceso)) return;
        $detalle = $dao->detalleCv($id);
        $rutaAlmacenada = (string) ($detalle['ruta_storage'] ?? '');
        $raizAlmacenamiento = realpath(dirname(__DIR__) . '/storage');
        $ruta = $rutaAlmacenada !== '' ? realpath($rutaAlmacenada) : false;
        $normalizar = static fn (string $valor): string => rtrim(str_replace('\\', '/', strtolower($valor)), '/');
        $raizNormalizada = is_string($raizAlmacenamiento) ? $normalizar($raizAlmacenamiento) : '';
        $rutaNormalizada = is_string($ruta) ? $normalizar($ruta) : '';
        if (!$detalle || !$raizNormalizada || !$rutaNormalizada
            || !str_starts_with($rutaNormalizada . '/', $raizNormalizada . '/')
            || !is_file($ruta)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'CV no disponible.';
            return;
        }
        $nombre = preg_replace('/[\\\\\/\\r\\n]+/', '_', (string) ($detalle['nombre_original'] ?? 'cv.pdf')) ?: 'cv.pdf';
        header('Content-Type: application/pdf');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($ruta));
        header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($nombre));
        readfile($ruta);
    }

    /** Recibe un CV y lo encola; Gemini se ejecuta por separado del ciclo HTTP. */
    public function analizarCv(): void
    {
        [$personaId, $acceso] = $this->accesoActual('leader_review');
        $prospectoVacanteId = (int) ($_POST['prospecto_vacante_id'] ?? 0);
        $forzar = (string) ($_POST['reanalisar'] ?? '') === '1';
        $dao = new ReclutamientoDAO();
        if (!$this->autorizarPostulacionLider($dao, $prospectoVacanteId, $personaId, $acceso)) return;
        $detalle = $prospectoVacanteId > 0 ? $dao->detalleCv($prospectoVacanteId) : null;
        if (!$detalle) {
            $this->responder(['success' => false, 'mensaje' => 'No se encontró el candidato.'], 404);
            return;
        }
        if (!$forzar && empty($_FILES['cv']) && !empty($detalle['evaluacion_id'])) {
            unset($detalle['ruta_storage']);
            $this->responder(['success' => true, 'reutilizado' => true, 'detalle' => $detalle]);
            return;
        }
        if (!empty($_FILES['cv'])) {
            $archivo = $this->guardarArchivoSubido($_FILES['cv'], 'cvs', ['application/pdf' => 'pdf']);
            if (!$archivo) {
                $this->responder(['success' => false, 'mensaje' => 'Adjunta un PDF de máximo 15 MB.'], 422);
                return;
            }
            $archivoId = $dao->registrarCv((int) $detalle['prospecto_id'], $archivo, $personaId);
            $detalle = $dao->detalleCv($prospectoVacanteId);
            $detalle['archivo_id'] = $archivoId;
            $detalle['ruta_storage'] = $archivo['ruta'];
            $detalle['mime_type'] = $archivo['mime'];
        }
        if (empty($detalle['archivo_id']) || empty($detalle['ruta_storage'])) {
            $this->responder(['success' => false, 'mensaje' => 'Este candidato aún no tiene un CV. Adjunta el archivo para iniciar el análisis.'], 422);
            return;
        }
        $requisitos = $dao->requisitosVacante((int) $detalle['vacante_id']);
        if (!$requisitos) {
            $this->responder(['success' => false, 'mensaje' => 'La vacante no tiene criterios de evaluación configurados.'], 422);
            return;
        }
        $extraccionId = $dao->encolarAnalisisCv($prospectoVacanteId, (int) $detalle['archivo_id'], $personaId);
        $actualizado = $dao->detalleCv($prospectoVacanteId);
        unset($actualizado['ruta_storage']);
        $this->responder(['success' => true, 'encolado' => true, 'extraccion_cv_id' => $extraccionId, 'detalle' => $actualizado]);
    }

    /** Reevalúa el CV existente contra vacantes abiertas; no crea postulaciones. */
    public function compatibilidadProspecto(): void
    {
        [$personaId, $acceso] = $this->accesoActual('candidates');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int) ($body['prospecto_vacante_id'] ?? 0);
        $dao = new ReclutamientoDAO();
        $contexto = $dao->contextoCompatibilidad($id);
        if (!$contexto || empty($contexto['archivo_id']) || empty($contexto['ruta_storage'])) { $this->responder(['success' => false, 'mensaje' => 'El prospecto no tiene un CV disponible para comparar.'], 422); return; }
        $resultados = [];
        foreach ($dao->vacantesAbiertasParaCompatibilidad((int) $contexto['prospecto_id'], (int) $contexto['vacante_origen_id']) as $vacante) {
            $requisitos = $dao->requisitosVacante((int) $vacante['id']);
            if (!$requisitos) { $resultados[] = $vacante + ['disponible' => false, 'mensaje' => 'La vacante no tiene criterios configurados.']; continue; }
            $analisis = (new ReclutamientoCvAnalyzer())->analizar((string) $contexto['ruta_storage'], (string) $contexto['mime_type'], $requisitos);
            if (empty($analisis['success'])) { $resultados[] = $vacante + ['disponible' => false, 'mensaje' => (string) ($analisis['mensaje'] ?? 'No fue posible evaluar esta vacante.')]; continue; }
            $datos = (array) $analisis['analisis'];
            $resultados[] = $vacante + ['disponible' => !(bool) $vacante['ya_postulado'], 'porcentaje' => (int) ($datos['porcentaje_general'] ?? 0), 'fortalezas' => array_values((array) ($datos['fortalezas'] ?? [])), 'brechas' => array_values((array) ($datos['brechas'] ?? [])), 'recomendacion' => (string) ($datos['recomendacion'] ?? '')];
        }
        usort($resultados, static fn (array $a, array $b): int => (int) ($b['porcentaje'] ?? -1) <=> (int) ($a['porcentaje'] ?? -1));
        $this->responder(['success' => true, 'resultados' => $resultados]);
    }

    /** Crea una postulación local desde un resultado de compatibilidad; nunca duplica vacante/persona. */
    public function crearPostulacionCompatible(): void
    {
        [$personaId] = $this->accesoActual('candidates');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            $id = (new ReclutamientoDAO())->crearPostulacionCompatible((int) ($body['prospecto_vacante_id'] ?? 0), (string) ($body['vacante_uuid'] ?? ''), $personaId);
            $this->responder(['success' => true, 'prospecto_vacante_id' => $id]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    /** Bandeja interna del líder; se consulta sólo en la base local. */
    public function notificacionesLider(): void
    {
        [$personaId] = $this->accesoActual('leader_review');
        $this->responder(['success' => true, 'notificaciones' => (new ReclutamientoDAO())->notificacionesLider($personaId)]);
    }

    public function marcarNotificacionLeida(): void
    {
        [$personaId] = $this->accesoActual('leader_review');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        (new ReclutamientoDAO())->marcarNotificacionLeida((int) ($body['notificacion_id'] ?? 0), $personaId);
        $this->responder(['success' => true]);
    }

    /** Registra la decisión o la revisión del líder sobre un prospecto. */
    public function actualizarEtapaProspecto(): void
    {
        [$personaId, $acceso] = $this->accesoActual('leader_review');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int) ($body['prospecto_vacante_id'] ?? 0);
        $etapa = (string) ($body['etapa'] ?? '');
        $comentario = trim((string) ($body['comentario'] ?? ''));
        if ($id <= 0 || !in_array($etapa, ['en_revision', 'entrevista'], true)) {
            $this->responder(['success' => false, 'mensaje' => 'Acción no válida.'], 422);
            return;
        }
        $dao = new ReclutamientoDAO();
        if (!$this->autorizarPostulacionLider($dao, $id, $personaId, $acceso)) return;
        try {
            if ($etapa === 'en_revision') {
                $dao->registrarRevisionLider($id, $personaId);
            } else {
                $dao->registrarDecisionLider($id, $etapa, $comentario, $personaId);
            }
            $this->responder(['success' => true]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }

    /** Guarda la campaña y crea una publicación borrador para cada vacante elegida. */
    public function guardarCampania(): void
    {
        [$personaId] = $this->accesoActual('campaigns');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $nombre = trim((string) ($body['nombre'] ?? ''));
        $publicaciones = array_values((array) ($body['publicaciones'] ?? []));
        $vacantes = array_values(array_unique(array_filter(array_map('intval', (array) ($body['vacante_ids'] ?? array_column($publicaciones, 'vacante_id'))))));
        $canal = strtolower(trim((string) ($body['canal'] ?? 'facebook')));
        $formato = trim((string) ($body['formato'] ?? ''));
        $plantillaCanvaId = (int) ($body['plantilla_canva_id'] ?? 0);
        if ($nombre === '' || !$vacantes || !in_array($canal, ['facebook', 'instagram', 'whatsapp', 'x', 'tiktok', 'otro'], true) || !in_array($formato, ['1:1', '4:5', '9:16', '16:9'], true)) {
            $this->responder(['success' => false, 'mensaje' => 'Indica el nombre, al menos una vacante y un canal válido.'], 422);
            return;
        }
        $datos = [
            'nombre' => $nombre,
            'objetivo' => trim((string) ($body['objetivo'] ?? 'Atracción de talento')),
            'publico_principal' => trim((string) ($body['publico_principal'] ?? '')),
            'tono' => trim((string) ($body['tono'] ?? '')),
            'llamado_accion' => trim((string) ($body['llamado_accion'] ?? '')),
            'vacante_ids' => $vacantes,
            'plantilla_canva_id' => $plantillaCanvaId,
            'canal' => $canal,
            'formato' => $formato,
            'programada_para' => trim((string) ($body['programada_para'] ?? '')),
            'fecha_fin' => trim((string) ($body['fecha_fin'] ?? '')),
            'presupuesto' => (float) ($body['presupuesto'] ?? 0),
            'meta_configuracion' => [
                'modo' => (string) ($body['modo_meta'] ?? 'nueva'),
                'meta_campaign_id' => trim((string) ($body['meta_campaign_id'] ?? '')),
                'objetivo' => trim((string) ($body['objetivo_meta'] ?? 'OUTCOME_LEADS')),
                'tipo_presupuesto' => trim((string) ($body['tipo_presupuesto'] ?? 'diario')),
                'ciudad' => trim((string) ($body['ciudad'] ?? '')),
                'radio_km' => (int) ($body['radio_km'] ?? 25),
                'ubicaciones' => array_values((array) ($body['ubicaciones'] ?? [])),
                'formulario_meta' => trim((string) ($body['formulario_meta'] ?? '')),
                'enlace_postulacion' => trim((string) ($body['enlace_postulacion'] ?? '')),
            ],
        ];
        if ($datos['programada_para'] === '' || $datos['fecha_fin'] === '' || $datos['presupuesto'] < 100) {
            $this->responder(['success' => false, 'mensaje' => 'Indica inicio, fin y un presupuesto de al menos $100 MXN.'], 422);
            return;
        }
        if ($publicaciones) $datos['publicaciones'] = $publicaciones;
        $dao = new ReclutamientoDAO();
        $id = $publicaciones ? $dao->crearCampaniaConPublicaciones($datos, $personaId) : $dao->crearCampania($datos, $personaId);
        $this->responder(['success' => true, 'id' => $id]);
    }

    /** Registra una plantilla PNG maestra para Marketing; no acepta imágenes generadas ni formatos ambiguos. */
    public function guardarPlantillaFlyer(): void
    {
        [$personaId] = $this->accesoActual('campaigns');
        try {
            $archivo = $_FILES['archivo'] ?? null;
            if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($archivo['tmp_name'])) throw new \InvalidArgumentException('Selecciona una plantilla PNG.');
            if ((int) ($archivo['size'] ?? 0) <= 0 || (int) $archivo['size'] > 15 * 1024 * 1024) throw new \InvalidArgumentException('La plantilla debe pesar máximo 15 MB.');
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $archivo['tmp_name']);
            if ($mime !== 'image/png') throw new \InvalidArgumentException('La plantilla maestra debe ser PNG.');
            $medidas = getimagesize((string) $archivo['tmp_name']);
            if (!$medidas || empty($medidas[0]) || empty($medidas[1])) throw new \InvalidArgumentException('No se pudieron obtener las dimensiones del PNG.');
            $contenido = file_get_contents((string) $archivo['tmp_name']);
            if ($contenido === false) throw new \RuntimeException('No se pudo leer la plantilla PNG.');
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            if ($nombre === '') throw new \InvalidArgumentException('Indica el nombre de la plantilla.');
            $ruta = (new ReclutamientoArchivoService())->guardarPlantillaMaestra($contenido);
            $id = (new ReclutamientoDAO())->guardarPlantillaFlyer(['nombre'=>$nombre,'tipo'=>strtolower(trim((string)($_POST['tipo'] ?? 'general'))),'canal'=>strtolower(trim((string)($_POST['canal'] ?? 'facebook'))),'formato'=>trim((string)($_POST['formato'] ?? '1:1')),'ruta'=>$ruta,'original'=>(string)$archivo['name'],'mime'=>$mime,'hash'=>hash('sha256',$contenido),'ancho'=>(int)$medidas[0],'alto'=>(int)$medidas[1]], $personaId);
            $this->responder(['success'=>true,'id'=>$id,'ruta'=>$ruta,'ancho'=>(int)$medidas[0],'alto'=>(int)$medidas[1]]);
        } catch (\Throwable $error) { $this->responder(['success'=>false,'mensaje'=>$error->getMessage()],422); }
    }

    public function cambiarEstadoPlantillaFlyer(): void
    {
        $this->accesoActual('campaigns'); $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try { (new ReclutamientoDAO())->cambiarEstadoPlantillaFlyer((int)($body['id'] ?? 0),(string)($body['estado'] ?? '')); $this->responder(['success'=>true]); }
        catch (\Throwable $error) { $this->responder(['success'=>false,'mensaje'=>$error->getMessage()],422); }
    }

    /** Guarda únicamente zonas y estilos porcentuales de una plantilla PNG. */
    public function guardarZonasPlantillaFlyer(): void
    {
        $this->accesoActual('campaigns'); $body=json_decode(file_get_contents('php://input'),true) ?: [];
        try { (new ReclutamientoDAO())->guardarZonasPlantillaFlyer((int)($body['id']??0),(array)($body['zonas']??[])); $this->responder(['success'=>true]); }
        catch(\Throwable $error){$this->responder(['success'=>false,'mensaje'=>$error->getMessage()],422);}
    }

    /** Guarda un PNG de vista previa; no publica ni contacta servicios externos. */
    public function guardarVistaPreviaFlyer(): void
    {
        [$personaId] = $this->accesoActual('campaigns'); $body=json_decode(file_get_contents('php://input'),true) ?: [];
        try {
            $dataUrl=(string)($body['imagen_png']??'');
            if(!preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#',$dataUrl,$coincidencia)) throw new \InvalidArgumentException('La imagen generada debe ser PNG.');
            $contenido=base64_decode($coincidencia[1],true); if($contenido===false || strlen($contenido)>15*1024*1024 || !str_starts_with($contenido,"\x89PNG\r\n\x1a\n")) throw new \InvalidArgumentException('El PNG generado no es válido.');
            $ruta=(new ReclutamientoArchivoService())->guardarCreativoGenerado($contenido,'flyer','png');
            $id=(new ReclutamientoDAO())->guardarVistaPreviaFlyer(['vacante_id'=>(int)($body['vacante_id']??0),'plantilla_flyer_id'=>(int)($body['plantilla_flyer_id']??0),'requisitos'=>(array)($body['requisitos']??[]),'beneficios'=>(array)($body['beneficios']??[]),'contenido'=>(array)($body['contenido']??[]),'ruta'=>$ruta,'hash'=>hash('sha256',$contenido)],$personaId);
            $this->responder(['success'=>true,'id'=>$id,'ruta'=>$ruta]);
        } catch(\Throwable $error){$this->responder(['success'=>false,'mensaje'=>$error->getMessage()],422);}
    }

    /** Sincroniza anuncios activos de Meta; no modifica campañas ni anuncios externos. */
    public function sincronizarMetaAds(): void
    {
        [$personaId] = $this->accesoActual('campaigns');
        try { $this->responder(['success' => true, 'total' => (new ReclutamientoDAO())->sincronizarMetaAds($personaId)]); }
        catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    /** Mapeo interno anuncio Meta -> vacante. No realiza ninguna escritura hacia Meta. */
    public function asignarVacanteAAnuncioMeta(): void
    {
        [$personaId] = $this->accesoActual('campaigns'); $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            (new ReclutamientoDAO())->asignarVacanteAAnuncioMeta((int) ($body['meta_anuncio_id'] ?? 0), (int) ($body['vacante_id'] ?? 0), (int) ($body['plantilla_canva_id'] ?? 0), $personaId);
            $this->responder(['success' => true]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    /** Crea una campaña pausada en Meta; no crea ni publica anuncios. */
    public function crearCampaniaMeta(): void
    {
        [$personaId] = $this->accesoActual('campaigns'); $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            $nombre = trim((string) ($body['nombre'] ?? '')); if ($nombre === '') throw new \InvalidArgumentException('Indica el nombre de la campaña Meta.');
            $this->responder(['success' => true, 'campania' => (new ReclutamientoDAO())->crearCampaniaMeta($nombre, trim((string) ($body['objetivo'] ?? 'OUTCOME_LEADS')), $personaId)]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }


    /** Registra una plantilla corporativa de Canva; la URL sólo se abre de forma directa. */
    public function guardarPlantillaCanva(): void
    {
        [$personaId] = $this->accesoActual('campaigns');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $nombre = trim((string) ($body['nombre'] ?? ''));
        $canal = strtolower(trim((string) ($body['canal'] ?? '')));
        $url = trim((string) ($body['canva_url'] ?? ''));
        $formato = trim((string) ($body['formato'] ?? ''));
        $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));
        $campos = array_values(array_unique(array_filter((array) ($body['campos_permitidos'] ?? []), static fn ($campo): bool => in_array($campo, ['titulo', 'area', 'ubicacion', 'rango_salarial', 'numero_plazas', 'requisitos', 'llamado_accion'], true))));
        if ($nombre === '' || !in_array($canal, ['facebook', 'instagram', 'whatsapp', 'x', 'tiktok', 'otro'], true) || !in_array($formato, ['1:1', '4:5', '9:16', '16:9'], true) || !str_starts_with($url, 'https://') || !($host === 'canva.com' || str_ends_with($host, '.canva.com'))) {
            $this->responder(['success' => false, 'mensaje' => 'Indica nombre, canal, formato y una URL HTTPS válida de Canva.'], 422);
            return;
        }
        try {
            $id = (new ReclutamientoDAO())->guardarPlantillaCanva([
                'id' => (int) ($body['id'] ?? 0), 'nombre' => $nombre, 'canal' => $canal,
                'formato' => $formato, 'canva_url' => $url,
                'campos_permitidos_json' => json_encode($campos ?: ['titulo', 'ubicacion', 'requisitos', 'llamado_accion'], JSON_UNESCAPED_UNICODE),
            ], $personaId);
            $this->responder(['success' => true, 'id' => $id]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    public function cambiarEstadoPlantillaCanva(): void
    {
        $this->accesoActual('campaigns');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            (new ReclutamientoDAO())->cambiarEstadoPlantillaCanva((int) ($body['id'] ?? 0), (string) ($body['estado'] ?? ''));
            $this->responder(['success' => true]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    public function actualizarEstadoCampania(): void
    {
        [$personaId] = $this->accesoActual('campaigns');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            (new ReclutamientoDAO())->actualizarEstadoCampania((int) ($body['campania_id'] ?? 0), (string) ($body['estado'] ?? ''), $personaId);
            $this->responder(['success' => true]);
        } catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    /** Publica inmediatamente las piezas Facebook pendientes de una campaña. */
    public function publicarCampaniaFacebook(): void
    {
        [$personaId] = $this->accesoActual('campaigns');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $campaniaId = (int) ($body['campania_id'] ?? 0);
        if ($campaniaId <= 0 || empty($body['confirmar'])) {
            $this->responder(['success' => false, 'mensaje' => 'Confirma la publicación de la campaña en Facebook.'], 422);
            return;
        }
        try {
            $resultado = (new ReclutamientoDAO())->publicarCampaniaFacebook($campaniaId, $personaId);
            $this->responder(['success' => true, 'resultado' => $resultado]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }
}
