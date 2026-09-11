<?php

namespace Controllers;

use Core\Controller;
use Models\Reclutamiento as ReclutamientoDAO;
use Models\ReclutamientoData\CatalogoCorporativoConsulta;

require_once __DIR__ . '/../models/reclutamiento/CatalogoCorporativoConsulta.php';

/**
 * Operación exclusiva del ciclo de vida de Vacantes.
 * No delega acciones al controlador general de Reclutamiento.
 */
class Vacantes extends Controller
{
    private const MODULO_ADMINISTRAR_ACCESOS_CAPITAL_HUMANO = 140;
    private const BASE_LOCAL_PRUEBA = 'sparta_ddl_prueba';

    private function responder(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    private function modoSimulacion(): bool
    {
        return getenv('RECLUTAMIENTO_MODO_SIMULACION') === '1';
    }

    private function limpiarTexto($valor, int $maximo = 2000): string
    {
        $texto = trim(strip_tags((string) $valor));
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $texto) ?? '';
        return mb_substr($texto, 0, $maximo, 'UTF-8');
    }

    private function limpiarLista($valores, int $maximo = 30): array
    {
        return array_slice(array_values(array_filter(array_map(fn ($v) => $this->limpiarTexto($v, 180), (array) $valores), fn ($v) => $v !== '')), 0, $maximo);
    }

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

    /** Valida permiso y garantiza que toda escritura permanezca en la base local. */
    private function accesoActual(string $permiso = ''): array
    {
        $actorOriginalId = (int) ($_SESSION['usuario_id'] ?? 0);
        $dao = new ReclutamientoDAO();
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET' && $dao->baseDatosLocal() !== self::BASE_LOCAL_PRUEBA) {
            $this->responder(['success' => false, 'mensaje' => 'Acción anulada: Reclutamiento sólo puede guardar en la base local sparta_ddl_prueba.'], 403);
            exit;
        }
        if (is_array($_SESSION['reclutamiento_subsesion'] ?? null) && $dao->baseDatosLocal() !== self::BASE_LOCAL_PRUEBA) {
            $this->responder(['success' => false, 'mensaje' => 'Acción anulada: la subsesión sólo puede operar en sparta_ddl_prueba.'], 403);
            exit;
        }
        $subsesion = $this->subsesionLocal($dao);
        $personaId = (int) ($subsesion['persona_id'] ?? $actorOriginalId);
        $acceso = $subsesion ? $dao->accesoPorRol((int) ($subsesion['rol_id'] ?? 0)) : $dao->acceso($personaId);
        $accesoActorOriginal = $actorOriginalId > 0 ? $dao->acceso($actorOriginalId) : ['roles' => [], 'permisos' => []];
        if (!$subsesion && !$acceso['roles'] && $actorOriginalId > 0 && ($this->modoSimulacion() || $this->puedeAdministrarRolesPorModulo())) {
            $acceso = $dao->accesoSimulado();
        }
        $administraRoles = $permiso === 'roles' && ($this->puedeAdministrarRoles($acceso) || $this->puedeAdministrarRoles($accesoActorOriginal));
        if ((!$acceso['roles'] && !$administraRoles) || ($permiso !== '' && !in_array($permiso, $acceso['permisos'], true) && !$administraRoles)) {
            $this->responder(['success' => false, 'mensaje' => 'No autorizado.'], 403);
            exit;
        }
        return [$personaId, $acceso, $actorOriginalId, $subsesion];
    }

    private function puestoPerteneceADepartamento(int $puestoId, int $departamentoId): bool
    {
        return (new CatalogoCorporativoConsulta())->puestoPerteneceADepartamento($puestoId, $departamentoId);
    }

    private function puedeEditarSueldo(array $acceso): bool
    {
        return (bool) array_intersect(array_column((array) ($acceso['roles'] ?? []), 'clave'), ['administrador', 'coordinador', 'coordinador_cobranza']);
    }

    /** La configuración de asignación automática es exclusiva de Coordinación. */
    private function puedeConfigurarAsignacionLider(array $acceso, ?array $subsesion): bool
    {
        $roles = $subsesion
            ? [strtolower((string) ($subsesion['rol_clave'] ?? ''))]
            : array_map('strtolower', array_column((array) ($acceso['roles'] ?? []), 'clave'));
        return (bool) array_intersect($roles, ['coordinador', 'coordinador_cobranza']);
    }

    /** NULL desactiva la regla; 0 significa que el líder recibe todos los CV evaluados. */
    private function normalizarPorcentajeMinimoAsignacionLider($valor): ?int
    {
        if ($valor === null || $valor === '') return null;
        if (!is_int($valor) && !(is_string($valor) && preg_match('/^\d+$/', $valor))) {
            throw new \InvalidArgumentException('El porcentaje mínimo debe ser un múltiplo de 10 o 0 para no establecer límite.');
        }
        $porcentaje = (int) $valor;
        if ($porcentaje === 0 || ($porcentaje >= 50 && $porcentaje <= 100 && $porcentaje % 10 === 0)) return $porcentaje;
        throw new \InvalidArgumentException('El porcentaje mínimo debe ser 0 o un valor entre 50 y 100 en múltiplos de 10.');
    }

    private function prepararReglaAsignacionLider(array &$body, array $acceso, ?array $subsesion, int $catalogoPuestoId): void
    {
        $incluyeRegla = array_key_exists('jefe_responsable_persona_id', $body)
            || array_key_exists('porcentaje_minimo_asignacion_lider', $body);
        $body['actualizar_asignacion_lider'] = $incluyeRegla;
        if (!$incluyeRegla) return;
        if (!$this->puedeConfigurarAsignacionLider($acceso, $subsesion)) {
            throw new \InvalidArgumentException('Sólo Coordinación puede configurar el líder responsable y su regla de asignación.');
        }
        $liderId = (int) ($body['jefe_responsable_persona_id'] ?? 0);
        $porcentaje = $this->normalizarPorcentajeMinimoAsignacionLider($body['porcentaje_minimo_asignacion_lider'] ?? null);
        if ($liderId <= 0 && $porcentaje !== null) {
            throw new \InvalidArgumentException('Selecciona un líder responsable antes de definir la asignación automática.');
        }
        if ($liderId > 0 && !(new ReclutamientoDAO())->liderPruebaElegibleParaCatalogoPuesto($catalogoPuestoId, $liderId)) {
            throw new \InvalidArgumentException('El líder seleccionado no está activo o no pertenece a la estructura del puesto.');
        }
        $body['jefe_responsable_persona_id'] = $liderId > 0 ? $liderId : null;
        $body['porcentaje_minimo_asignacion_lider'] = $porcentaje;
    }

    private function puedeOperarPuestoCatalogo(array $acceso, int $catalogoPuestoId, ?array $subsesion = null): bool
    {
        $direccionSimulada = trim((string) ($subsesion['direccion_organizacional_nombre'] ?? ''));
        $dao = new ReclutamientoDAO();
        // La subsesión sólo restringe más: la autorización de la acción ya fue
        // comprobada en accesoActual('vacancies') contra los permisos del rol.
        if ($direccionSimulada !== '' && !$dao->catalogoPuestoPerteneceADireccion($catalogoPuestoId, $direccionSimulada)) {
            return false;
        }
        $roles = array_column((array) ($acceso['roles'] ?? []), 'clave');
        $esAdministrador = in_array('administrador', $roles, true);
        $esCoordinadorCobranza = in_array('coordinador_cobranza', $roles, true);
        $esDirectivo = in_array('gestor', $roles, true);
        $esCobranza = $dao->catalogoPuestoEsCobranza($catalogoPuestoId);
        if ($esCobranza) return $esAdministrador || $esCoordinadorCobranza || $esDirectivo;
        return !$esCoordinadorCobranza || $esAdministrador;
    }

    private function puedeAutorizarVacante(array $acceso, ?array $subsesion): bool
    {
        if ($subsesion) return strtolower((string) ($subsesion['rol_clave'] ?? '')) === 'gestor';
        $roles = array_values(array_filter(array_map('strtolower', array_column((array) ($acceso['roles'] ?? []), 'clave'))));
        return count($roles) === 1 && $roles[0] === 'gestor';
    }

    private function subsesionPuedeOperarVacante(ReclutamientoDAO $dao, ?array $subsesion, int $vacanteId): bool
    {
        $direccion = trim((string) ($subsesion['direccion_organizacional_nombre'] ?? ''));
        return $direccion === '' || $dao->vacantePerteneceADireccion($vacanteId, $direccion);
    }

    private function puedeCancelarVacante(array $acceso, ?array $subsesion, bool $esCobranza): bool
    {
        $roles = $subsesion
            ? [strtolower((string) ($subsesion['rol_clave'] ?? ''))]
            : array_map('strtolower', array_column((array) ($acceso['roles'] ?? []), 'clave'));
        if (in_array('administrador', $roles, true)) return true;
        if (in_array('gestor', $roles, true)) return trim((string) ($subsesion['direccion_organizacional_nombre'] ?? '')) !== '';
        return $esCobranza
            ? in_array('coordinador_cobranza', $roles, true)
            : in_array('coordinador', $roles, true);
    }

    public function generarPruebaMasiva(): void
    {
        if (!$this->modoSimulacion()) {
            $this->responder(['success' => false, 'mensaje' => 'Esta operación no está habilitada en el entorno actual.'], 403);
            return;
        }
        [$personaId] = $this->accesoActual('dashboard');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        foreach (['titulo', 'descripcion', 'requisitos_texto', 'rango_salarial_texto', 'comentario_prioridad'] as $campo) $body[$campo] = $this->limpiarTexto($body[$campo] ?? '', $campo === 'descripcion' ? 5000 : 500);
        $body['nuevos_requisitos'] = $this->limpiarLista($body['nuevos_requisitos'] ?? [], 8);
        $body['nuevos_beneficios'] = $this->limpiarLista($body['nuevos_beneficios'] ?? [], 8);
        $body['criterios_evaluacion'] = $this->limpiarLista($body['criterios_evaluacion'] ?? [], 30);
        try {
            $resultado = (new ReclutamientoDAO())->generarPruebaMasiva((int) ($body['cantidad'] ?? 12), $personaId);
            $this->responder(['success' => true, 'resultado' => $resultado]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }

    public function guardar(): void
    {
        [$personaId, $acceso, , $subsesion] = $this->accesoActual('vacancies');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $titulo = trim((string) ($body['titulo'] ?? ''));
        $departamentoId = (int) ($body['departamento_id'] ?? 0);
        $puestoId = (int) ($body['puesto_id'] ?? 0);
        $catalogoPuestoId = (int) ($body['catalogo_puesto_vacante_id'] ?? 0);
        $ubicacionId = (int) ($body['ubicacion_id'] ?? 0);
        $ciudad = trim((string) ($body['ciudad'] ?? ''));
        $prioridad = (string) ($body['prioridad'] ?? 'normal');
        if ($titulo === '' || $catalogoPuestoId <= 0 || trim((string) ($body['descripcion'] ?? '')) === '' || trim((string) ($body['motivo_solicitud'] ?? '')) === '' || (int) ($body['numero_plazas'] ?? 0) < 1 || ($ubicacionId <= 0 && $ciudad === '') || !in_array($prioridad, ['normal', 'alta', 'urgente'], true)) {
            $this->responder(['success' => false, 'mensaje' => 'Datos de vacante inválidos.'], 422); return;
        }
        if (!$this->puedeOperarPuestoCatalogo($acceso, $catalogoPuestoId, $subsesion)) { $this->responder(['success' => false, 'mensaje' => 'El perfil simulado sólo puede operar puestos de su Dirección.'], 403); return; }
        if (($puestoId > 0 || $departamentoId > 0) && ($puestoId <= 0 || $departamentoId <= 0 || !$this->puestoPerteneceADepartamento($puestoId, $departamentoId))) { $this->responder(['success' => false, 'mensaje' => 'El puesto no pertenece al departamento seleccionado.'], 422); return; }
        if ($prioridad === 'urgente' && trim((string) ($body['comentario_prioridad'] ?? '')) === '') { $this->responder(['success' => false, 'mensaje' => 'Indica por qué la vacante es urgente.'], 422); return; }
        try { $this->prepararReglaAsignacionLider($body, $acceso, $subsesion, $catalogoPuestoId); }
        catch (\InvalidArgumentException $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); return; }
        $reemplazo = null;
        if (strcasecmp(trim((string) ($body['motivo_solicitud'] ?? '')), 'Reemplazo') === 0) {
            $reemplazo = (new CatalogoCorporativoConsulta())->personaActivaParaReemplazo((int) ($body['persona_reemplazada_id'] ?? 0), $puestoId, $departamentoId);
            if (!$reemplazo) { $this->responder(['success' => false, 'mensaje' => 'Selecciona a la persona activa que será reemplazada.'], 422); return; }
        }
        try {
            $id = (new ReclutamientoDAO())->crearVacante([
                'titulo' => $titulo, 'departamento_id' => $departamentoId, 'puesto_id' => $puestoId, 'ubicacion_id' => $ubicacionId, 'ciudad' => $ciudad,
                'estado' => $body['estado'] ?? '', 'municipio_alcaldia' => $body['municipio_alcaldia'] ?? '', 'colonia' => $body['colonia'] ?? '', 'componentes_ubicacion' => $body['componentes_ubicacion'] ?? [], 'zona_operativa' => $body['zona_operativa'] ?? '', 'sucursal' => $body['sucursal'] ?? '', 'sede' => $body['sede'] ?? '', 'direccion' => $body['direccion'] ?? '', 'responsable_sede' => $body['responsable_sede'] ?? '', 'area_nombre' => $body['area_nombre'] ?? '',
                'descripcion' => $body['descripcion'] ?? '', 'requisitos_texto' => $body['requisitos_texto'] ?? '', 'rango_salarial_texto' => $body['rango_salarial_texto'] ?? '', 'puede_editar_sueldo' => $this->puedeEditarSueldo($acceso), 'numero_plazas' => $body['numero_plazas'] ?? 1,
                'motivo_solicitud' => $body['motivo_solicitud'] ?? '', 'prioridad' => $prioridad, 'comentario_prioridad' => $body['comentario_prioridad'] ?? '', 'beneficio_ids' => $body['beneficio_ids'] ?? [], 'catalogo_puesto_vacante_id' => $body['catalogo_puesto_vacante_id'] ?? 0, 'requisito_ids' => $body['requisito_ids'] ?? [], 'reemplazo' => $reemplazo,
                'nuevos_requisitos' => $body['nuevos_requisitos'] ?? [], 'nuevos_beneficios' => $body['nuevos_beneficios'] ?? [], 'criterios_evaluacion' => $body['criterios_evaluacion'] ?? [], 'origen_criterios_evaluacion' => $body['origen_criterios_evaluacion'] ?? 'manual', 'jefe_responsable_persona_id' => $body['jefe_responsable_persona_id'] ?? null, 'porcentaje_minimo_asignacion_lider' => $body['porcentaje_minimo_asignacion_lider'] ?? null
            ], $personaId);
            $this->responder(['success' => true, 'id' => $id]);
        } catch (\InvalidArgumentException $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }

    public function dictaminar(): void
    {
        [$personaId, $acceso, , $subsesion] = $this->accesoActual('vacancies');
        if (!$this->puedeAutorizarVacante($acceso, $subsesion)) { $this->responder(['success' => false, 'mensaje' => 'Sólo el perfil Directivo puede aprobar o rechazar vacantes.'], 403); return; }
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $vacanteId = (int) ($body['vacante_id'] ?? 0); $dao = new ReclutamientoDAO();
        if (!$this->subsesionPuedeOperarVacante($dao, $subsesion, $vacanteId)) { $this->responder(['success' => false, 'mensaje' => 'El perfil simulado sólo puede operar vacantes de su Dirección.'], 403); return; }
        try { $dao->dictaminarVacante($vacanteId, (string) ($body['dictamen'] ?? ''), (string) ($body['comentario'] ?? ''), $personaId); $this->responder(['success' => true]); }
        catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    public function cancelar(): void
    {
        [$personaId, $acceso, , $subsesion] = $this->accesoActual('vacancies');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $vacanteId = (int) ($body['vacante_id'] ?? 0); $motivo = trim((string) ($body['motivo'] ?? ''));
        if ($vacanteId <= 0 || $motivo === '') { $this->responder(['success' => false, 'mensaje' => 'Indica la vacante y el motivo de cancelación.'], 422); return; }
        $dao = new ReclutamientoDAO();
        if (!$this->subsesionPuedeOperarVacante($dao, $subsesion, $vacanteId) || !$this->puedeCancelarVacante($acceso, $subsesion, $dao->vacanteEsCobranza($vacanteId))) { $this->responder(['success' => false, 'mensaje' => 'No tienes permiso para cancelar esta vacante.'], 403); return; }
        try { $dao->cancelarVacante($vacanteId, $motivo, $personaId); $this->responder(['success' => true]); }
        catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    public function cerrar(): void
    {
        [$personaId, $acceso, , $subsesion] = $this->accesoActual('vacancies');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $vacanteId = (int) ($body['vacante_id'] ?? 0); $motivo = trim((string) ($body['motivo'] ?? ''));
        if ($vacanteId <= 0 || $motivo === '') { $this->responder(['success' => false, 'mensaje' => 'Indica la vacante y el motivo de cierre.'], 422); return; }
        $dao = new ReclutamientoDAO();
        if (!$this->subsesionPuedeOperarVacante($dao, $subsesion, $vacanteId) || !$this->puedeCancelarVacante($acceso, $subsesion, $dao->vacanteEsCobranza($vacanteId))) { $this->responder(['success' => false, 'mensaje' => 'No tienes permiso para cerrar esta vacante.'], 403); return; }
        try { $dao->cerrarVacante($vacanteId, $motivo, $personaId); $this->responder(['success' => true]); }
        catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    public function actualizar(): void
    {
        [$personaId, $acceso, , $subsesion] = $this->accesoActual('vacancies');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $titulo = trim((string) ($body['titulo'] ?? '')); $departamentoId = (int) ($body['departamento_id'] ?? 0); $puestoId = (int) ($body['puesto_id'] ?? 0); $catalogoPuestoId = (int) ($body['catalogo_puesto_vacante_id'] ?? 0); $prioridad = (string) ($body['prioridad'] ?? 'normal'); $ubicacionId = (int) ($body['ubicacion_id'] ?? 0); $ciudad = trim((string) ($body['ciudad'] ?? ''));
        if ((int) ($body['vacante_id'] ?? 0) <= 0 || $titulo === '' || $catalogoPuestoId <= 0 || trim((string) ($body['descripcion'] ?? '')) === '' || trim((string) ($body['motivo_solicitud'] ?? '')) === '' || (int) ($body['numero_plazas'] ?? 0) < 1 || ($ubicacionId <= 0 && $ciudad === '') || !in_array($prioridad, ['normal', 'alta', 'urgente'], true)) { $this->responder(['success' => false, 'mensaje' => 'Datos de vacante inválidos.'], 422); return; }
        if (!$this->puedeOperarPuestoCatalogo($acceso, $catalogoPuestoId, $subsesion)) { $this->responder(['success' => false, 'mensaje' => 'El perfil simulado sólo puede operar puestos de su Dirección.'], 403); return; }
        if (($puestoId > 0 || $departamentoId > 0) && ($puestoId <= 0 || $departamentoId <= 0 || !$this->puestoPerteneceADepartamento($puestoId, $departamentoId))) { $this->responder(['success' => false, 'mensaje' => 'El puesto no pertenece al departamento seleccionado.'], 422); return; }
        if ($prioridad === 'urgente' && trim((string) ($body['comentario_prioridad'] ?? '')) === '') { $this->responder(['success' => false, 'mensaje' => 'Indica por qué la vacante es urgente.'], 422); return; }
        try { $this->prepararReglaAsignacionLider($body, $acceso, $subsesion, $catalogoPuestoId); }
        catch (\InvalidArgumentException $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); return; }
        if (strcasecmp(trim((string) ($body['motivo_solicitud'] ?? '')), 'Reemplazo') === 0) {
            $reemplazo = (new CatalogoCorporativoConsulta())->personaActivaParaReemplazo((int) ($body['persona_reemplazada_id'] ?? 0), $puestoId, $departamentoId);
            if (!$reemplazo) { $this->responder(['success' => false, 'mensaje' => 'Selecciona a la persona activa que será reemplazada.'], 422); return; }
            $body['reemplazo'] = $reemplazo;
        }
        try { $body['puede_editar_sueldo'] = $this->puedeEditarSueldo($acceso); (new ReclutamientoDAO())->actualizarVacantePendiente((int) $body['vacante_id'], $body, $personaId); $this->responder(['success' => true]); }
        catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    public function personasReemplazo(): void
    {
        $this->accesoActual('vacancies');
        $resultado = (new CatalogoCorporativoConsulta())->personasActivasParaReemplazo((int) ($_GET['puesto_id'] ?? 0), (int) ($_GET['departamento_id'] ?? 0));
        $this->responder(['success' => true, 'coincidencia' => $resultado['coincidencia'], 'personas' => $resultado['personas']]);
    }

    /** Lista únicamente líderes locales activos de la misma dirección del puesto. */
    public function lideresResponsables(): void
    {
        [, $acceso, , $subsesion] = $this->accesoActual('vacancies');
        if (!$this->puedeConfigurarAsignacionLider($acceso, $subsesion)) {
            $this->responder(['success' => false, 'mensaje' => 'Sólo Coordinación puede consultar líderes responsables.'], 403);
            return;
        }
        $catalogoPuestoId = (int) ($_GET['catalogo_puesto_vacante_id'] ?? 0);
        if ($catalogoPuestoId <= 0 || !$this->puedeOperarPuestoCatalogo($acceso, $catalogoPuestoId, $subsesion)) {
            $this->responder(['success' => false, 'mensaje' => 'Puesto no válido para tu alcance.'], 422);
            return;
        }
        $this->responder(['success' => true, 'lideres' => (new ReclutamientoDAO())->lideresPruebaParaCatalogoPuesto($catalogoPuestoId)]);
    }

    public function criteriosEvaluacionPuesto(): void
    {
        [, $acceso, , $subsesion] = $this->accesoActual('vacancies');
        $id = (int) ($_GET['catalogo_puesto_vacante_id'] ?? 0);
        if ($id <= 0 || !$this->puedeOperarPuestoCatalogo($acceso, $id, $subsesion)) { $this->responder(['success' => false, 'mensaje' => 'Puesto no válido.'], 422); return; }
        $dao = new ReclutamientoDAO(); $existentes = $dao->criteriosEvaluacionPuesto($id);
        if ($existentes) { $this->responder(['success' => true, 'origen' => 'guardado', 'criterios' => array_column($existentes, 'nombre')]); return; }
        $puestos = $dao->tablero()['catalogoPuestosVacante'] ?? [];
        $puesto = array_values(array_filter($puestos, static fn (array $p): bool => (int) ($p['id'] ?? 0) === $id))[0] ?? null;
        if (!$puesto) { $this->responder(['success' => false, 'mensaje' => 'No se encontró el puesto.'], 404); return; }
        try { $this->responder(['success' => true, 'origen' => 'gemini', 'criterios' => (new \Services\ReclutamientoCriteriosGenerator())->generar($puesto)]); }
        catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    public function publicarFacebook(): void
    {
        [$personaId] = $this->accesoActual('vacancies');
        $vacanteId = (int) ($_POST['vacante_id'] ?? 0); $contenido = trim((string) ($_POST['contenido'] ?? ''));
        $imagen = isset($_FILES['imagen']) && ($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $_FILES['imagen'] : null;
        if ($vacanteId <= 0 || ($contenido === '' && $imagen === null)) { $this->responder(['success' => false, 'mensaje' => 'Selecciona una vacante e indica el contenido a publicar.'], 422); return; }
        try { $this->responder(['success' => true, 'resultado' => (new ReclutamientoDAO())->publicarVacanteFacebook($vacanteId, $contenido, $imagen, $personaId)]); }
        catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    public function fichaDifusion(): void
    {
        $this->accesoActual('campaigns');
        try { $this->responder(['success' => true, 'ficha' => (new ReclutamientoDAO())->fichaDifusionVacante((int) ($_GET['vacante_id'] ?? 0))]); }
        catch (\Throwable $error) { $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422); }
    }

    public function prepararMensajeWhatsApp(): void
    {
        $this->accesoActual('messages');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            $texto = (new ReclutamientoDAO())->mensajeWhatsAppVacante((int) ($body['vacante_id'] ?? 0), (int) ($body['conversacion_id'] ?? 0), (string) ($body['telefono'] ?? ''), (string) ($body['nombre_contacto'] ?? ''));
            $this->responder(['success' => true, 'texto' => $texto]);
        } catch (\Throwable $error) {
            $this->responder(['success' => false, 'mensaje' => $error->getMessage()], 422);
        }
    }
}
