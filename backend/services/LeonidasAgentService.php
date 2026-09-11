<?php

namespace Services;

require_once __DIR__ . '/LeonidasCapitalHumanoService.php';
require_once __DIR__ . '/LeonidasSpreadsheetService.php';
require_once __DIR__ . '/LeonidasLocalAgentService.php';
require_once __DIR__ . '/LeonidasMotosAdjudicadasService.php';
require_once __DIR__ . '/LeonidasAttachmentService.php';
require_once __DIR__ . '/LeonidasConvenioDocumentService.php';
require_once __DIR__ . '/LeonidasOperationStore.php';
require_once __DIR__ . '/LeonidasFinancialWorkflowService.php';
require_once __DIR__ . '/LeonidasTrackingEvidenceService.php';
require_once __DIR__ . '/LeonidasOperationalService.php';
require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/DatabaseAWS.php';
require_once __DIR__ . '/../core/DatabaseSegundometro.php';
require_once __DIR__ . '/../core/UsuarioFantasmaReporteria.php';
require_once __DIR__ . '/../core/DatabaseLegacy.php';
require_once __DIR__ . '/../models/Convenios.php';
require_once __DIR__ . '/../models/Adjudicacion.php';
require_once __DIR__ . '/../models/Despachos.php';

/**
 * Stateful, deterministic workflows for actions Leonidas may execute.
 * The language model never supplies authoritative business values.
 */
class LeonidasAgentService
{
    private const TASK_KEY = 'leonidas_agent_task';
    private const CONVENIO_ASSIGNMENT_KEY = 'leonidas_convenio_assignment_task';
    private const TASK_TTL = 1200;

    /** @var array<string, callable> */
    private array $adapters;
    private LeonidasCapitalHumanoService $capitalHumano;
    private LeonidasLocalAgentService $agentesLocales;
    private LeonidasMotosAdjudicadasService $motosAdjudicadas;
    private LeonidasOperationalService $operaciones;

    public function __construct(array $adapters = [])
    {
        $capitalHumano = $adapters['capital_humano_service'] ?? null;
        $agentesLocales = $adapters['local_agent_service'] ?? null;
        $motosAdjudicadas = $adapters['motos_adjudicadas_service'] ?? null;
        $operaciones = $adapters['operational_service'] ?? null;
        unset(
            $adapters['capital_humano_service'],
            $adapters['local_agent_service'],
            $adapters['motos_adjudicadas_service'],
            $adapters['operational_service']
        );
        $this->capitalHumano = $capitalHumano instanceof LeonidasCapitalHumanoService
            ? $capitalHumano
            : new LeonidasCapitalHumanoService();
        $this->agentesLocales = $agentesLocales instanceof LeonidasLocalAgentService
            ? $agentesLocales
            : new LeonidasLocalAgentService();
        $this->motosAdjudicadas = $motosAdjudicadas instanceof LeonidasMotosAdjudicadasService
            ? $motosAdjudicadas
            : new LeonidasMotosAdjudicadasService();
        $this->operaciones = $operaciones instanceof LeonidasOperationalService
            ? $operaciones
            : new LeonidasOperationalService();
        $this->adapters = $adapters + [
            'convenio_ofertas' => static fn(int $idCredito): array => \Models\Convenios::getOfertasElegibles($idCredito),
            'convenio_guardar' => static fn(array $datos): array => \Models\Convenios::guardarConvenio($datos),
            'convenio_excepcion_preparar' => static fn(int $idCredito, string $fecha, float $monto): array =>
                \Models\Convenios::prepararConvenioExcepcion($idCredito, $fecha, $monto),
            'convenio_excepcion_guardar' => static fn(array $datos): array =>
                \Models\Convenios::guardarConvenioExcepcion($datos),
            'convenio_reactivacion_diagnosticar' => static fn(int $idCredito, int $idConvenio): array =>
                \Models\Convenios::diagnosticarReactivacionConvenioCancelado($idCredito, $idConvenio),
            'convenio_reactivar_cancelado' => static fn(int $idConvenio, string $usuario, string $motivo): array =>
                \Models\Convenios::reactivarConvenioCancelado($idConvenio, $usuario, $motivo),
            'convenio_asignacion_actual' => static fn(int $idCredito): ?array =>
                (new \Models\Despachos())->obtenerAsignacionActivaCredito($idCredito),
            'convenio_responsables_buscar' => static fn(int $idCelula, string $busqueda): array =>
                (new \Models\Despachos())->buscarResponsablesPorCelula($idCelula, $busqueda),
            'convenio_responsable_actual' => static fn(int $idPersona, int $idCelula): ?array =>
                (new \Models\Despachos())->obtenerResponsableActivoPorCelula($idPersona, $idCelula),
            'convenio_asignar_credito' => static function (int $idPersona, int $idCredito, int $idCelula, int $actorId): array {
                $despachos = new \Models\Despachos();
                $actual = $despachos->obtenerAsignacionActivaCredito($idCredito);
                if ($actual) {
                    $coincide = (int) ($actual['id_persona'] ?? 0) === $idPersona
                        && (int) ($actual['id_celula'] ?? 0) === $idCelula;
                    return [
                        'success' => $coincide,
                        'message' => $coincide
                            ? 'El credito ya estaba asignado al responsable seleccionado.'
                            : 'El credito fue asignado a otra persona mientras esperaba la confirmacion.',
                        'asignacion' => $actual,
                        'idempotente' => $coincide,
                    ];
                }

                $ok = $despachos->asignarCredito($idPersona, $idCredito, $idCelula, $actorId);
                $verificacion = $despachos->obtenerAsignacionActivaCredito($idCredito);
                $verificado = $ok
                    && is_array($verificacion)
                    && (int) ($verificacion['id_persona'] ?? 0) === $idPersona
                    && (int) ($verificacion['id_celula'] ?? 0) === $idCelula;

                return [
                    'success' => $verificado,
                    'message' => $verificado
                        ? 'Credito asignado y verificado antes de continuar con el convenio.'
                        : 'No se pudo verificar la asignacion del credito.',
                    'asignacion' => $verificacion,
                ];
            },
            'moto_buscar' => static function (int $idCredito): array {
                if (class_exists(\Models\EstadoCuenta::class)) {
                    \Models\EstadoCuenta::registrarEventoFactura('INTENTO_BUSQUEDA_CREDITO_LEONIDAS', $idCredito, [
                        'origen' => 'LEONIDAS_MOTO_BUSCAR',
                        'actor_tipo' => 'LEONIDAS',
                        'criterio_busqueda' => (string) $idCredito,
                    ]);
                }
                try {
                    $resultado = (new \Models\Adjudicacion())->buscarCreditoPorId($idCredito);
                    $factura = $resultado['credito']['moto_factura'] ?? null;
                    if (class_exists(\Models\EstadoCuenta::class)) {
                        \Models\EstadoCuenta::registrarEventoFactura('RESULTADO_BUSQUEDA_CREDITO_LEONIDAS', $idCredito, [
                        'origen' => 'LEONIDAS_MOTO_BUSCAR',
                        'actor_tipo' => 'LEONIDAS',
                        'exito' => !empty($resultado['success']),
                        'http_status' => !empty($resultado['success']) ? 200 : 404,
                        'mensaje_error' => empty($resultado['success']) ? (string) ($resultado['message'] ?? 'Crédito no localizado.') : null,
                        'response_payload' => $resultado,
                        'metadata' => [
                            'factura_localizada' => is_array($factura) && $factura !== [],
                            'campos_factura_expuestos' => is_array($factura) ? array_keys($factura) : [],
                        ],
                        ]);
                    }
                    return $resultado;
                } catch (\Throwable $e) {
                    if (class_exists(\Models\EstadoCuenta::class)) {
                        \Models\EstadoCuenta::registrarEventoFactura('BUSQUEDA_CREDITO_LEONIDAS_FALLIDA', $idCredito, [
                        'origen' => 'LEONIDAS_MOTO_BUSCAR',
                        'actor_tipo' => 'LEONIDAS',
                        'exito' => 0,
                        'http_status' => 500,
                        'mensaje_error' => $e->getMessage(),
                        ]);
                    }
                    throw $e;
                }
            },
            'moto_responsables' => static fn(): array => (new \Models\Adjudicacion())->obtenerResponsables(),
            'moto_asignar' => static function (int $idPersona, int $idCredito, int $actorId): array {
                $adjudicacion = new \Models\Adjudicacion();
                $local = $adjudicacion->reasignarCredito($idPersona, $idCredito, $actorId);
                if (empty($local['success'])) {
                    return $local;
                }

                $asignacionLocal = null;
                foreach ($adjudicacion->obtenerHistorialCredito($idCredito) as $fila) {
                    if ((string) ($fila['estatus'] ?? '') === '1' && (int) ($fila['id_persona'] ?? 0) === $idPersona) {
                        $asignacionLocal = $fila;
                        break;
                    }
                }
                if ($asignacionLocal === null) {
                    return [
                        'success' => false,
                        'partial' => true,
                        'message' => 'La asignacion se registro, pero no pudo verificarse en Sparta. No se intento crear la tarea Legacy.',
                        'local' => ['success' => false],
                    ];
                }

                $legacy = (new \Models\MotosAdjudicadas())->crearTaskLegacyMotoAutorizada(
                    $idCredito,
                    $idPersona,
                    ['nombre_cliente' => trim((string) ($asignacionLocal['nombre_cliente'] ?? ''))]
                );
                $completo = !empty($legacy['success']) && !empty($legacy['verificacion']['success']);

                return [
                    'success' => $completo,
                    'partial' => !$completo,
                    'message' => $completo
                        ? 'Asignacion verificada en Sparta y sincronizada con Legacy.'
                        : 'La asignacion quedo activa en Sparta, pero fallo la sincronizacion o verificacion en Legacy: '
                            . trim((string) ($legacy['message'] ?? 'motivo no informado')),
                    'local' => [
                        'success' => true,
                        'id_credito' => $idCredito,
                        'id_persona' => $idPersona,
                    ],
                    'legacy' => $legacy,
                ];
            },
            'moto_responsable_activo' => static fn(int $idPersona): bool => (new \Models\Adjudicacion())->idPersonaEsResponsableActivo($idPersona),
            'dictamen_diagnosticar' => static fn(int $idCredito): array => (new \Models\Adjudicacion())->diagnosticarDictamenWebMoto($idCredito),
            'dictamen_autorizacion' => static fn(int $idUsuario): array => (new \Models\Adjudicacion())->usuarioPuedeDesbloquearComponentes($idUsuario),
            'dictamen_desbloquear_s2' => static fn(int $idCredito, string $nip, int $idUsuario): array =>
                (new \Models\Adjudicacion())->desbloquearValidacionS2DictamenWebMoto($idCredito, $nip, $idUsuario),
            'dictamen_desbloquear_componentes' => static fn(int $idCredito, string $nip, int $idUsuario, string $ip): array =>
                (new \Models\Adjudicacion())->desbloquearComponentesDictamenWebMoto($idCredito, $nip, $idUsuario, $ip),
        ];
    }

    public static function accionesEjecutables(): array
    {
        return array_merge(
            [
                'convenio_crear',
                'convenio_crear_desde_documento',
                'convenio_crear_excepcion',
                'convenio_reactivar_cancelado',
                'convenio_asignar_credito',
                'moto_asignar',
                'excel_aplicar',
                'cartera_reactivar_tarea_movil',
            ],
            LeonidasCapitalHumanoService::accionesEjecutables(),
            LeonidasLocalAgentService::accionesEjecutables(),
            LeonidasMotosAdjudicadasService::accionesEjecutables(),
            LeonidasOperationalService::accionesEjecutables()
        );
    }

    public static function puedeEjecutar(string $accion): bool
    {
        return in_array($accion, self::accionesEjecutables(), true);
    }

    public function resolver(string $mensaje, string $normalizado, array $contexto): ?array
    {
        // Corrige capturas frecuentes antes de enrutar la solicitud al agente adecuado.
        $mensaje = preg_replace(
            '/(\d)(?=al\s+(?:gestor|usuario|responsable)\b)/iu',
            '$1 ',
            $mensaje
        ) ?? $mensaje;

        // Do not depend on the caller to normalize casing or accents before routing an action.
        $normalizado = $this->normalizar($mensaje);

        // La asignacion de un credito de Convenios es una operacion independiente:
        // puede realizarse aunque el convenio ya exista y nunca debe abrir otro.
        if ($this->solicitaAsignarCreditoConvenio($normalizado)) {
            return $this->iniciarAsignacionCreditoConvenio($mensaje, $contexto);
        }

        // Las acciones de Convenios deben resolverse antes de los enrutadores
        // genéricos; por ejemplo, "reactiva" también existe en Capital Humano.
        if ($this->solicitaReactivarConvenioCancelado($normalizado)) {
            return $this->resolverReactivacionConvenioCancelado($mensaje, $contexto);
        }

        if ($this->solicitaConvenioDesdeDocumento($normalizado, $contexto)) {
            return $this->iniciarConvenioDesdeDocumento($mensaje, $contexto);
        }

        if ($this->solicitaConvenioExcepcion($normalizado)) {
            $tareaPendiente = $this->tareaActual((int) ($contexto['actor_id'] ?? 0));
            if (($tareaPendiente['tipo'] ?? '') === 'convenio_excepcion'
                && ($tareaPendiente['paso'] ?? '') === 'datos'
            ) {
                return $this->continuarConvenioExcepcion($mensaje, $tareaPendiente, $contexto);
            }
            return $this->iniciarConvenioExcepcion($mensaje, $contexto);
        }

        // Las respuestas de asignacion del convenio pueden ser solo un area,
        // un apellido o un nombre. Deben conservar prioridad sobre los routers
        // generales para no perder el contexto del credito.
        $tareaConvenio = $this->tareaActual((int) ($contexto['actor_id'] ?? 0));
        if ($tareaConvenio !== null
            && in_array((string) ($tareaConvenio['tipo'] ?? ''), ['convenio', 'convenio_documento', 'convenio_excepcion', 'convenio_asignacion'], true)
            && str_starts_with((string) ($tareaConvenio['paso'] ?? ''), 'asignacion_')) {
            if (preg_match('/\b(cancelar|cancela|olvida|deten|detener)\b/u', $normalizado)) {
                $this->limpiarTarea();
                return $this->respuesta('Tarea cancelada. No se modifico ningun dato.', 'agente_cancelado');
            }
            return $this->continuarAsignacionConvenio($mensaje, $normalizado, $tareaConvenio, $contexto);
        }

        $capitalHumano = $this->capitalHumano->resolver($mensaje, $normalizado, $contexto);
        if ($capitalHumano !== null) {
            return $capitalHumano;
        }

        $agenteLocal = $this->agentesLocales->resolver($mensaje, $normalizado, $contexto);
        if ($agenteLocal !== null) {
            return $agenteLocal;
        }

        $motosAdjudicadas = $this->motosAdjudicadas->resolver($mensaje, $normalizado, $contexto);
        if ($motosAdjudicadas !== null) {
            return $motosAdjudicadas;
        }

        $operacion = $this->operaciones->resolver($mensaje, $normalizado, $contexto);
        if ($operacion !== null) {
            return $operacion;
        }

        if ($this->solicitaDiagnosticoTareaMovil($normalizado)) {
            return $this->resolverDiagnosticoTareaMovil($mensaje, $contexto);
        }

        $tarea = $this->tareaActual((int) ($contexto['actor_id'] ?? 0));
        if ($tarea !== null) {
            if (preg_match('/\b(cancelar|cancela|olvida|deten|detener)\b/u', $normalizado)) {
                $this->limpiarTarea();
                return $this->respuesta('Tarea cancelada. No se modificó ningún dato.', 'agente_cancelado');
            }

            return match ((string) ($tarea['tipo'] ?? '')) {
                'convenio' => $this->continuarConvenio($mensaje, $normalizado, $tarea, $contexto),
                'convenio_excepcion' => $this->continuarConvenioExcepcion($mensaje, $tarea, $contexto),
                'dictamen_moto' => $this->continuarDictamenMoto($mensaje, $normalizado, $tarea, $contexto),
                default => $this->continuarMoto($mensaje, $normalizado, $tarea, $contexto),
            };
        }

        if ($this->solicitaConvenio($normalizado)) {
            if (empty($contexto['permisos_agente']['convenio'])) {
                return $this->respuesta(
                    'No puedo iniciar el convenio porque tu perfil necesita acceso a Crear Convenio y el permiso especial Registrar convenio. Solicita ambos permisos a un administrador.',
                    'agente_denegado'
                );
            }
            $this->guardarTarea('convenio', 'credito', [], $contexto);
            return $this->respuesta('Vamos a preparar el convenio. ¿Cuál es el ID del crédito?', 'agente_pregunta');
        }

        if ($this->solicitaDictamenMoto($normalizado)) {
            return $this->resolverDictamenMoto($mensaje, $normalizado, $contexto);
        }

        if ($this->solicitaMoto($normalizado)) {
            if (empty($contexto['permisos_agente']['motos'])) {
                return $this->respuesta(
                    'No puedo iniciar la adjudicación porque tu perfil no tiene acceso administrativo a Motos Adjudicadas.',
                    'agente_denegado'
                );
            }
            $directa = $this->prepararMotoDesdeMensajeCompleto($mensaje, $contexto);
            if ($directa !== null) {
                return $directa;
            }
            $this->guardarTarea('moto', 'credito', [], $contexto);
            return $this->respuesta('Vamos a asignar el crédito para adjudicación de moto. ¿Cuál es el ID del crédito?', 'agente_pregunta');
        }

        return null;
    }

    private function resolverDictamenMoto(string $mensaje, string $normalizado, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['motos'])) {
            return $this->respuesta(
                'No puedo consultar ni cambiar el dictamen porque tu perfil no tiene acceso administrativo a Motos Adjudicadas.',
                'agente_denegado'
            );
        }

        $idCredito = $this->extraerCredito($mensaje);
        if ($idCredito <= 0) {
            return $this->respuesta('Indica el ID numerico del credito que debo diagnosticar.', 'agente_pregunta');
        }

        $diagnostico = (array) $this->llamar('dictamen_diagnosticar', $idCredito);
        if (empty($diagnostico['success'])) {
            return $this->respuesta(
                'No pude diagnosticar el credito ' . $idCredito . ': ' . $this->mensajeResultado($diagnostico),
                'agente_error'
            );
        }

        $accion = $this->accionDictamenMoto($normalizado);
        if ($accion === 'diagnosticar') {
            return $this->respuesta($this->resumenDiagnosticoDictamen($diagnostico), 'agente_diagnostico');
        }

        $autorizacion = (array) $this->llamar('dictamen_autorizacion', (int) ($contexto['actor_id'] ?? 0));
        if (empty($autorizacion['authorized'])) {
            return $this->respuesta($this->mensajeAutorizacionDictamen($autorizacion), 'agente_denegado');
        }

        if ($accion === 'desbloquear_s2') {
            if (empty($diagnostico['desbloqueo_s2_disponible'])) {
                return $this->respuesta(
                    $this->resumenDiagnosticoDictamen($diagnostico)
                    . "\n\nNo puedo usar el desbloqueo S2 porque el diagnostico presenta otros bloqueos o no cumple la regla de bloqueo exclusivo por S2.",
                    'agente_denegado'
                );
            }

            $this->guardarTarea('dictamen_moto', 'nip', [
                'id_credito' => $idCredito,
                'accion' => 'desbloquear_s2',
            ], $contexto);

            return $this->respuesta(
                $this->resumenDiagnosticoDictamen($diagnostico)
                . "\n\nEl credito esta bloqueado unicamente por validacion S2. Para autorizar este cambio necesito tu NIP de desbloqueo de 6 digitos.",
                'agente_nip_requerido'
            ) + ['entrada_segura' => 'nip'];
        }

        $this->guardarTarea('dictamen_moto', 'confirmar_destructivo', [
            'id_credito' => $idCredito,
            'accion' => 'desbloquear_componentes',
        ], $contexto);

        return $this->respuesta(
            $this->resumenDiagnosticoDictamen($diagnostico)
            . "\n\nEsta operacion es destructiva: puede eliminar tareas y asignaciones Legacy, dictamenes Legacy y la operacion local de Sparta del credito. La accion queda auditada. Escribe CONFIRMAR LIMPIEZA para continuar o CANCELAR para salir.",
            'agente_confirmacion_destructiva'
        );
    }

    private function continuarDictamenMoto(string $mensaje, string $normalizado, array $tarea, array $contexto): array
    {
        $datos = is_array($tarea['datos'] ?? null) ? $tarea['datos'] : [];
        $idCredito = (int) ($datos['id_credito'] ?? 0);
        $accion = (string) ($datos['accion'] ?? '');
        $paso = (string) ($tarea['paso'] ?? '');

        if ($idCredito <= 0 || !in_array($accion, ['desbloquear_s2', 'desbloquear_componentes'], true)) {
            $this->limpiarTarea();
            return $this->respuesta('La solicitud de dictamen perdio su contexto. Inicia nuevamente con el ID del credito.', 'agente_error');
        }

        $autorizacion = (array) $this->llamar('dictamen_autorizacion', (int) ($contexto['actor_id'] ?? 0));
        if (empty($autorizacion['authorized'])) {
            $this->limpiarTarea();
            return $this->respuesta($this->mensajeAutorizacionDictamen($autorizacion), 'agente_denegado');
        }

        if ($paso === 'confirmar_destructivo') {
            if ($normalizado !== 'confirmar limpieza') {
                return $this->respuesta(
                    'Aun no se ejecuto ningun cambio. Escribe CONFIRMAR LIMPIEZA si aceptas borrar los componentes existentes del credito '
                    . $idCredito . ', o CANCELAR para salir.',
                    'agente_confirmacion_destructiva'
                );
            }

            $this->guardarTarea('dictamen_moto', 'nip', $datos, $contexto);
            return $this->respuesta(
                'Confirmacion destructiva registrada para el credito ' . $idCredito
                . '. Ahora captura tu NIP de desbloqueo de 6 digitos. El NIP se validara de forma segura y no aparecera en el chat.',
                'agente_nip_requerido'
            ) + ['entrada_segura' => 'nip'];
        }

        if ($paso !== 'nip') {
            $this->limpiarTarea();
            return $this->respuesta('El flujo de dictamen no reconoce el paso actual. No se modifico ningun dato.', 'agente_error');
        }

        $nip = trim($mensaje);
        if (preg_match('/^\d{6}$/', $nip) !== 1) {
            return $this->respuesta(
                'El NIP debe contener exactamente 6 digitos. No se realizo ningun cambio; vuelve a capturarlo.',
                'agente_nip_invalido'
            ) + ['entrada_segura' => 'nip'];
        }

        if ($accion === 'desbloquear_s2') {
            $resultado = (array) $this->llamar(
                'dictamen_desbloquear_s2',
                $idCredito,
                $nip,
                (int) ($contexto['actor_id'] ?? 0)
            );
        } else {
            $resultado = (array) $this->llamar(
                'dictamen_desbloquear_componentes',
                $idCredito,
                $nip,
                (int) ($contexto['actor_id'] ?? 0),
                (string) ($_SERVER['REMOTE_ADDR'] ?? '')
            );
        }
        unset($nip);

        if (empty($resultado['success'])) {
            return $this->respuesta(
                'No se pudo autorizar el cambio: ' . $this->mensajeResultado($resultado)
                . ' No se realizo ningun desbloqueo.',
                'agente_nip_invalido'
            ) + ['entrada_segura' => 'nip'];
        }

        $this->limpiarTarea();
        if ($accion === 'desbloquear_s2') {
            return $this->respuesta(
                'Listo. La validacion S2 del credito ' . $idCredito
                . ' fue desbloqueada con autorizacion verificada. Ya puede continuar la simulacion o el envio de la tarea; no se eliminaron componentes.',
                'agente_ejecutado'
            ) + ['ejecucion' => ['accion' => $accion, 'id_credito' => $idCredito]];
        }

        $eliminados = is_array($resultado['deleted'] ?? null) ? $resultado['deleted'] : [];
        return $this->respuesta(
            'Listo. Se desbloquearon los componentes del credito ' . $idCredito . ' y la accion quedo auditada. '
            . 'Eliminados: ' . (int) ($eliminados['legacy_tasks'] ?? 0) . ' tarea(s) Legacy, '
            . (int) ($eliminados['legacy_task_user_assignments'] ?? 0) . ' asignacion(es), '
            . (int) ($eliminados['legacy_dictums'] ?? 0) . ' dictamen(es) y '
            . (int) ($eliminados['adj_operacion'] ?? 0) . ' operacion(es) local(es).',
            'agente_ejecutado'
        ) + ['ejecucion' => ['accion' => $accion, 'id_credito' => $idCredito, 'deleted' => $eliminados]];
    }

    private function resumenDiagnosticoDictamen(array $diagnostico): string
    {
        $idCredito = (int) ($diagnostico['id_credito'] ?? 0);
        $segundometro = !empty($diagnostico['segundometro']);
        $trackingLibre = empty($diagnostico['operacion']);
        $legacyError = trim((string) ($diagnostico['legacy']['error'] ?? ''));
        $legacyTask = !empty($diagnostico['legacy']['task']);
        $legacyDictamen = !empty($diagnostico['legacy']['dictamen']);
        $s2Valido = !empty($diagnostico['s2']['success']);
        $bloqueos = array_values(array_filter(array_map('strval', $diagnostico['bloqueos'] ?? [])));

        $lineas = [
            'Diagnostico del credito ' . $idCredito . ':',
            '- S2: ' . ($s2Valido ? 'validado' : 'sin validacion utilizable'),
            '- Segundometro: ' . ($segundometro ? 'credito localizado' : 'credito no localizado'),
            '- Tracking Sparta: ' . ($trackingLibre ? 'libre' : 'con operacion existente'),
            '- Legacy: ' . ($legacyError !== '' ? 'error de consulta: ' . $legacyError : ($legacyTask ? 'tarea localizada' : 'sin tarea activa')),
            '- Dictamen 13: ' . ($legacyDictamen ? 'ocupado' : 'libre'),
        ];
        if ($bloqueos === []) {
            $lineas[] = '- Bloqueos: ninguno; el credito puede continuar por el flujo normal.';
        } else {
            $lineas[] = '- Bloqueos detectados:';
            foreach ($bloqueos as $bloqueo) {
                $lineas[] = '  * ' . $bloqueo;
            }
        }
        return implode("\n", $lineas);
    }

    private function mensajeAutorizacionDictamen(array $autorizacion): string
    {
        if (empty($autorizacion['permiso_modulo'])) {
            return 'No puedo continuar: tu usuario no tiene el permiso especial para desbloquear componentes de dictamen.';
        }
        if (empty($autorizacion['nip_configurado'])) {
            return 'No puedo continuar: tu usuario tiene el permiso, pero no cuenta con un NIP activo de desbloqueo configurado.';
        }
        return 'No puedo continuar porque la autorizacion de desbloqueo de tu usuario no esta activa.';
    }

    public function ejecutar(string $accion, array $payload, array $contexto): array
    {
        if ($accion === 'excel_aplicar') {
            return (new LeonidasSpreadsheetService())->ejecutar($payload, $contexto);
        }
        if ($accion === 'convenio_crear') {
            return $this->ejecutarConvenio($payload, $contexto);
        }
        if ($accion === 'convenio_crear_desde_documento') {
            return $this->ejecutarConvenioDesdeDocumento($payload, $contexto);
        }
        if ($accion === 'convenio_crear_excepcion') {
            return $this->ejecutarConvenioExcepcion($payload, $contexto);
        }
        if ($accion === 'convenio_reactivar_cancelado') {
            return $this->ejecutarReactivacionConvenioCancelado($payload, $contexto);
        }
        if ($accion === 'convenio_asignar_credito') {
            return $this->ejecutarAsignacionConvenio($payload, $contexto);
        }
        if ($accion === 'moto_asignar') {
            return $this->ejecutarMoto($payload, $contexto);
        }
        if ($accion === 'cartera_reactivar_tarea_movil') {
            return $this->ejecutarReactivacionTareaMovil($payload, $contexto);
        }
        if ($accion === LeonidasLocalAgentService::ACTION) {
            return $this->agentesLocales->ejecutar($accion, $payload, $contexto);
        }
        if (LeonidasMotosAdjudicadasService::puedeEjecutar($accion)) {
            return $this->motosAdjudicadas->ejecutar($accion, $payload, $contexto);
        }
        if (LeonidasCapitalHumanoService::puedeEjecutar($accion)) {
            return $this->capitalHumano->ejecutar($accion, $payload, $contexto);
        }
        if (LeonidasOperationalService::puedeEjecutar($accion)) {
            return $this->operaciones->ejecutar($accion, $payload, $contexto);
        }

        throw new \RuntimeException('Leónidas no reconoce el ejecutor solicitado.');
    }

    public function limpiarTarea(): void
    {
        unset($_SESSION[self::TASK_KEY], $_SESSION[self::CONVENIO_ASSIGNMENT_KEY]);
        $this->capitalHumano->limpiarTarea();
        $this->motosAdjudicadas->limpiarTarea();
        $this->operaciones->limpiarTarea();
    }

    public function entradaSeguraPendiente(int $actorId): ?string
    {
        $tarea = $this->tareaActual($actorId);
        if ($tarea === null) {
            return null;
        }
        if (
            (string) ($tarea['tipo'] ?? '') === 'dictamen_moto'
            && (string) ($tarea['paso'] ?? '') === 'nip'
        ) {
            return 'nip';
        }

        return null;
    }

    private function iniciarConvenioExcepcion(string $mensaje, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio'])) {
            return $this->respuesta(
                'No puedo crear un convenio de excepción porque tu perfil necesita Crear Convenio y Registrar convenio existente.',
                'agente_denegado'
            );
        }

        $datos = $this->extraerDatosConvenioExcepcion($mensaje);
        $faltantes = $this->faltantesConvenioExcepcion($datos);
        if ($faltantes !== []) {
            $this->guardarTarea('convenio_excepcion', 'datos', $datos, $contexto);
        }
        if ((int) ($datos['id_credito'] ?? 0) <= 0) {
            $monto = (float) ($datos['monto'] ?? 0);
            $fecha = (string) ($datos['fecha_pago'] ?? '');
            return $this->respuesta(
                'Necesito el crédito objetivo para registrarlo: indícame el número de crédito.'
                . ($monto > 0 && $fecha !== ''
                    ? "\nCon eso prepararé el convenio de excepción de pago mixto, un solo pago por $"
                        . $this->dinero($monto) . ' con fecha ' . $this->fechaHumana($fecha)
                        . ', sin aplicar las validaciones normales.'
                    : ''),
                'agente_pregunta'
            );
        }
        if ($faltantes !== []) {
            return $this->respuesta(
                'Necesito ' . implode(' y ', $faltantes) . ' para preparar la excepción.',
                'agente_pregunta'
            );
        }

        return $this->prepararPropuestaConvenioExcepcion($datos, $contexto);
    }

    private function continuarConvenioExcepcion(string $mensaje, array $tarea, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio'])) {
            $this->limpiarTarea();
            return $this->respuesta('Tus permisos cambiaron y ya no permiten crear convenios.', 'agente_denegado');
        }

        if (str_starts_with((string) ($tarea['paso'] ?? ''), 'asignacion_')) {
            return $this->continuarAsignacionConvenio($mensaje, $this->normalizar($mensaje), $tarea, $contexto);
        }

        $datos = is_array($tarea['datos'] ?? null) ? $tarea['datos'] : [];
        $faltantesAnteriores = $this->faltantesConvenioExcepcion($datos);
        $nuevos = $this->extraerDatosConvenioExcepcion($mensaje);
        if (in_array('el número de crédito', $faltantesAnteriores, true) && !isset($nuevos['id_credito'])
            && preg_match('/^\s*#?\s*(\d{3,12})\s*$/u', $mensaje, $respuestaCredito) === 1
        ) {
            $nuevos['id_credito'] = (int) $respuestaCredito[1];
        }
        if (in_array('el monto del pago', $faltantesAnteriores, true)
            && !isset($nuevos['monto']) && !isset($nuevos['id_credito'])
            && preg_match('/^\s*\$?\s*([0-9][0-9.,]*)\s*(?:m\.?n\.?|pesos?)?\s*$/iu', $mensaje, $respuestaMonto) === 1
        ) {
            $montoEscalar = $this->normalizarMonto((string) $respuestaMonto[1]);
            if ($montoEscalar > 0) {
                $nuevos['monto'] = $montoEscalar;
            }
        }
        foreach ($nuevos as $clave => $valor) {
            if (($clave === 'id_credito' && (int) $valor > 0)
                || ($clave === 'monto' && (float) $valor > 0)
                || ($clave === 'fecha_pago' && (string) $valor !== '')
                || ($clave === 'detalle' && (string) $valor !== '')) {
                $datos[$clave] = $valor;
            }
        }
        // En una respuesta corta como "el credito es 172307" no se debe tomar
        // el año ni el monto previo como identificador.
        if ((int) ($datos['id_credito'] ?? 0) <= 0) {
            $datos['id_credito'] = $this->extraerCreditoExplicito($mensaje);
        }

        $faltantes = $this->faltantesConvenioExcepcion($datos);
        if ($faltantes !== []) {
            $this->guardarTarea('convenio_excepcion', 'datos', $datos, $contexto);
            return $this->respuesta('Aún necesito ' . implode(' y ', $faltantes) . ' para preparar la excepción.', 'agente_pregunta');
        }

        $this->limpiarTarea();
        return $this->prepararPropuestaConvenioExcepcion($datos, $contexto);
    }

    private function prepararPropuestaConvenioExcepcion(array $datos, array $contexto): array
    {
        $faltantes = $this->faltantesConvenioExcepcion($datos);
        if ($faltantes !== []) {
            return $this->respuesta('Necesito ' . implode(' y ', $faltantes) . ' para preparar la excepción.', 'agente_pregunta');
        }

        $preparado = (array) $this->llamar(
            'convenio_excepcion_preparar',
            (int) $datos['id_credito'],
            (string) $datos['fecha_pago'],
            (float) $datos['monto']
        );
        if (empty($preparado['success'])) {
            return $this->respuesta($this->mensajeResultado($preparado), 'agente_error');
        }
        $p = (array) ($preparado['datos'] ?? []);
        $datos['cliente'] = trim((string) ($p['cliente'] ?? ''));
        $asignacionPendiente = $this->solicitarAsignacionConvenioSiFalta(
            'convenio_excepcion',
            $datos,
            $contexto
        );
        if ($asignacionPendiente !== null) {
            return $asignacionPendiente;
        }

        $lineas = [
            'Vista previa del convenio de excepción:',
            'Crédito: ' . (int) $p['id_credito'],
            'Cliente: ' . (string) $p['cliente'],
            'Producto: ' . (string) $p['producto'],
            'Calendario: una sola cuota el ' . $this->fechaHumana((string) $p['fecha_pago']),
            'Monto: $' . $this->dinero((float) $p['monto']),
            'Base histórica S2: $' . $this->dinero((float) $p['adeudo_s2']),
        ];
        if (trim((string) ($p['status_credito_s2'] ?? '')) !== '') {
            $lineas[] = 'Estado del crédito en S2 al corte: ' . trim((string) $p['status_credito_s2']);
        }
        if ((float) ($p['descuento_monto'] ?? 0) > 0) {
            $lineas[] = 'Descuento de excepción: $' . $this->dinero((float) $p['descuento_monto'])
                . ' (' . $this->numero((float) $p['porcentaje_descuento']) . '%)';
        }
        if ((float) ($p['monto_adicional'] ?? 0) > 0) {
            $lineas[] = 'Monto adicional excepcional: $' . $this->dinero((float) $p['monto_adicional']);
        }
        if (trim((string) ($datos['detalle'] ?? '')) !== '') {
            $lineas[] = 'Detalle: ' . trim((string) $datos['detalle']);
        }
        $lineas[] = 'Esta operación omite las reglas normales de elegibilidad, pero volverá a consultar S2 y a verificar que no exista otro convenio activo al confirmar.';
        $lineas[] = 'El pago quedará como pendiente de conciliación hasta que Sparta lo identifique en S2; no se marcará como pagado solo por este mensaje.';
        $lineas[] = 'Confirma para registrarlo o cancela para no hacer cambios.';

        return [
            'mensaje' => implode("\n", $lineas),
            'tipo' => 'agente_propuesta',
            'propuesta_especificacion' => [
                'accion' => 'convenio_crear_excepcion',
                'resumen' => 'crear convenio de excepción del crédito ' . (int) $p['id_credito'],
                'payload' => [
                    'id_credito' => (int) $p['id_credito'],
                    'fecha_pago' => (string) $p['fecha_pago'],
                    'monto' => (float) $p['monto'],
                    'detalle' => trim((string) ($datos['detalle'] ?? '')),
                ],
            ],
        ];
    }

    private function iniciarAsignacionCreditoConvenio(string $mensaje, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio'])) {
            return $this->respuesta(
                'No puedo asignar el credito porque tu perfil no tiene acceso operativo al modulo de Convenios.',
                'agente_denegado'
            );
        }

        $idCredito = $this->extraerCreditoExplicito($mensaje);
        if ($idCredito <= 0) {
            $idCredito = $this->extraerCredito($mensaje);
        }
        if ($idCredito <= 0) {
            $this->guardarTarea('convenio_asignacion', 'asignacion_credito', [], $contexto);
            return $this->respuesta(
                'Entendido: solo asignare el credito en Convenios; no abrire otro convenio. ¿Cual es el ID del credito?',
                'agente_pregunta'
            );
        }

        return $this->solicitarAsignacionConvenioSiFalta(
            'convenio_asignacion',
            ['id_credito' => $idCredito],
            $contexto
        ) ?? $this->respuesta('No pude iniciar la asignacion del credito ' . $idCredito . '.', 'agente_error');
    }

    private function solicitarAsignacionConvenioSiFalta(
        string $tipoFlujo,
        array $datos,
        array $contexto
    ): ?array {
        $idCredito = (int) ($datos['id_credito'] ?? 0);
        if ($idCredito <= 0) {
            return null;
        }

        try {
            $asignacion = $this->llamar('convenio_asignacion_actual', $idCredito);
        } catch (\Throwable $e) {
            return $this->respuesta(
                'No pude verificar la asignacion actual del credito ' . $idCredito
                    . '. No preparare el convenio hasta comprobarla: ' . $e->getMessage(),
                'agente_error'
            );
        }
        if (is_array($asignacion) && (int) ($asignacion['id_persona'] ?? 0) > 0) {
            if ($tipoFlujo === 'convenio_asignacion') {
                return $this->respuesta(
                    'El credito ' . $idCredito . ' ya tiene una asignacion activa en '
                        . $this->etiquetaCelulaConvenio((int) ($asignacion['id_celula'] ?? 0))
                        . ' con ' . trim((string) ($asignacion['nombre_completo'] ?? 'el responsable registrado'))
                        . '. No realice cambios ni abri otro convenio.',
                    'agente_diagnostico'
                );
            }
            return null;
        }

        $this->guardarTarea($tipoFlujo, 'asignacion_celula', $datos, $contexto);
        $cliente = trim((string) ($datos['cliente'] ?? ''));
        return $this->respuesta(
            'El credito ' . $idCredito . ($cliente !== '' ? ' de ' . $cliente : '')
                . ' no tiene una asignacion activa. '
                . ($tipoFlujo === 'convenio_asignacion'
                    ? 'Para asignarlo en el modulo de Convenios necesito definir a donde va:'
                    : 'Antes de abrir el convenio necesito definir a donde va:')
                . "\n1. Despacho"
                . "\n2. Gestion Call Center"
                . "\n3. Campo"
                . "\nIndica el numero o el nombre del area.",
            'agente_opciones'
        ) + [
            'acciones_rapidas' => [
                ['etiqueta' => 'Despacho', 'mensaje' => 'Despacho', 'estilo' => 'primary'],
                ['etiqueta' => 'Gestion Call Center', 'mensaje' => 'Gestion Call Center', 'estilo' => 'primary'],
                ['etiqueta' => 'Campo', 'mensaje' => 'Campo', 'estilo' => 'primary'],
                ['etiqueta' => 'Cancelar', 'mensaje' => 'Cancelar', 'estilo' => 'cancel'],
            ],
        ];
    }

    private function continuarAsignacionConvenio(
        string $mensaje,
        string $normalizado,
        array $tarea,
        array $contexto
    ): array {
        if (empty($contexto['permisos_agente']['convenio'])) {
            $this->limpiarTarea();
            return $this->respuesta('Tus permisos ya no permiten preparar convenios.', 'agente_denegado');
        }

        $tipoFlujo = (string) ($tarea['tipo'] ?? '');
        $paso = (string) ($tarea['paso'] ?? '');
        $datos = is_array($tarea['datos'] ?? null) ? $tarea['datos'] : [];
        $idCredito = (int) ($datos['id_credito'] ?? 0);
        if ($paso === 'asignacion_credito' && $tipoFlujo === 'convenio_asignacion') {
            $idCredito = $this->extraerCreditoExplicito($mensaje);
            if ($idCredito <= 0) {
                $idCredito = $this->extraerCredito($mensaje);
            }
            if ($idCredito <= 0) {
                return $this->respuesta('Indica el ID numerico del credito que deseas asignar en Convenios.', 'agente_pregunta');
            }
            return $this->solicitarAsignacionConvenioSiFalta(
                'convenio_asignacion',
                ['id_credito' => $idCredito],
                $contexto
            ) ?? $this->respuesta('No pude iniciar la asignacion del credito.', 'agente_error');
        }

        if ($idCredito <= 0 || !in_array($tipoFlujo, ['convenio', 'convenio_documento', 'convenio_excepcion', 'convenio_asignacion'], true)) {
            $this->limpiarTarea();
            return $this->respuesta('La solicitud perdio el credito o el tipo de operacion de Convenios. Inicia nuevamente.', 'agente_error');
        }

        $actual = $this->llamar('convenio_asignacion_actual', $idCredito);
        if (is_array($actual) && (int) ($actual['id_persona'] ?? 0) > 0) {
            $this->limpiarTarea();
            if ($tipoFlujo === 'convenio_asignacion') {
                return $this->respuesta(
                    'El credito ' . $idCredito . ' ya fue asignado en '
                        . $this->etiquetaCelulaConvenio((int) ($actual['id_celula'] ?? 0))
                        . ' a ' . trim((string) ($actual['nombre_completo'] ?? 'el responsable registrado'))
                        . '. No realice cambios ni abri otro convenio.',
                    'agente_diagnostico'
                );
            }
            return $this->continuarConvenioDespuesDeAsignacion($tipoFlujo, $datos, $contexto);
        }

        if ($paso === 'asignacion_celula') {
            $idCelula = $this->resolverCelulaConvenio($normalizado);
            if ($idCelula <= 0) {
                return $this->respuesta(
                    'No identifique el area. Responde 1 para Despacho, 2 para Gestion Call Center o 3 para Campo.',
                    'agente_pregunta'
                );
            }
            $datos['id_celula_asignacion'] = $idCelula;
            unset($datos['opciones_responsable']);
            $this->guardarTarea($tipoFlujo, 'asignacion_responsable', $datos, $contexto);
            return $this->respuesta(
                'Destino seleccionado: ' . $this->etiquetaCelulaConvenio($idCelula) . '.'
                    . "\nEscribe el nombre, un apellido o el numero de empleado de la persona responsable. "
                    . 'No necesitas conocer el nombre completo; te mostrare las coincidencias.',
                'agente_pregunta'
            );
        }

        if ($paso !== 'asignacion_responsable') {
            $this->limpiarTarea();
            return $this->respuesta('El paso de asignacion no es valido. No se realizaron cambios.', 'agente_error');
        }

        $idCelula = (int) ($datos['id_celula_asignacion'] ?? 0);
        if (!in_array($idCelula, [1, 2, 3], true)) {
            $this->guardarTarea($tipoFlujo, 'asignacion_celula', $datos, $contexto);
            return $this->respuesta('Vuelve a indicar el area: Despacho, Gestion Call Center o Campo.', 'agente_pregunta');
        }

        $opcionesGuardadas = is_array($datos['opciones_responsable'] ?? null)
            ? $datos['opciones_responsable']
            : [];
        $seleccion = null;
        $confirmacionUnica = $opcionesGuardadas
            && count($opcionesGuardadas) === 1
            && preg_match('/^\s*(?:si|confirmar|confirmo|correcto|ese|esa)\s*$/u', $normalizado) === 1;
        if ($opcionesGuardadas && ($confirmacionUnica || preg_match('/^\s*(\d+)\s*$/', $mensaje, $m) === 1)) {
            $indice = $confirmacionUnica ? 1 : (int) $m[1];
            foreach ($opcionesGuardadas as $opcion) {
                if ((int) ($opcion['indice'] ?? 0) === $indice) {
                    $seleccion = $opcion;
                    break;
                }
            }
            if ($seleccion === null) {
                return $this->respuesta(
                    'Esa opcion no existe. Elige uno de los numeros mostrados o escribe mas datos del nombre.',
                    'agente_pregunta'
                );
            }
        } else {
            $busqueda = trim($mensaje);
            if (mb_strlen($busqueda, 'UTF-8') < 2) {
                return $this->respuesta('Escribe al menos dos caracteres del nombre, apellido o numero de empleado.', 'agente_pregunta');
            }
            $rows = (array) $this->llamar('convenio_responsables_buscar', $idCelula, $busqueda);
            $opciones = [];
            $vistos = [];
            foreach ($rows as $row) {
                $idPersona = (int) ($row['id_persona'] ?? 0);
                if ($idPersona <= 0 || isset($vistos[$idPersona])) {
                    continue;
                }
                $vistos[$idPersona] = true;
                $opciones[] = [
                    'indice' => count($opciones) + 1,
                    'id_persona' => $idPersona,
                    'id_celula' => $idCelula,
                    'nombre' => trim((string) ($row['nombre_completo'] ?? $row['nombre'] ?? '')),
                    'numero_empleado' => trim((string) ($row['numero_empleado'] ?? '')),
                    'puesto' => trim((string) ($row['puesto'] ?? $row['nombre_puesto'] ?? '')),
                ];
            }

            if ($opciones === []) {
                return $this->respuesta(
                    'No encontre responsables activos en ' . $this->etiquetaCelulaConvenio($idCelula)
                        . ' con "' . $busqueda . '". Prueba con otro nombre, apellido o numero de empleado.',
                    'agente_pregunta'
                );
            }
            $datos['opciones_responsable'] = $opciones;
            $this->guardarTarea($tipoFlujo, 'asignacion_responsable', $datos, $contexto);
            $lineas = ['Encontre ' . (count($opciones) === 1 ? 'esta coincidencia' : 'estas coincidencias')
                . ' en ' . $this->etiquetaCelulaConvenio($idCelula) . ':'];
            foreach ($opciones as $opcion) {
                $detalle = [];
                if ($opcion['numero_empleado'] !== '') $detalle[] = 'No. empleado ' . $opcion['numero_empleado'];
                if ($opcion['puesto'] !== '') $detalle[] = $opcion['puesto'];
                $lineas[] = $opcion['indice'] . '. ' . $opcion['nombre']
                    . ($detalle ? ' (' . implode(', ', $detalle) . ')' : '');
            }
            $lineas[] = count($opciones) === 1
                ? 'Haz clic en el nombre o responde SI para seleccionarlo. Tambien puedes cancelar la gestion.'
                : 'Haz clic en la persona correcta, indica su numero o escribe un nombre mas completo para refinar.';
            return $this->respuesta(implode("\n", $lineas), 'agente_opciones') + [
                'acciones_rapidas' => $this->accionesRapidasOpcionesConvenio($opciones),
            ];
        }

        return $this->propuestaAsignacionConvenio($tipoFlujo, $datos, (array) $seleccion);
    }

    private function propuestaAsignacionConvenio(string $tipoFlujo, array $datos, array $responsable): array
    {
        $idCredito = (int) ($datos['id_credito'] ?? 0);
        $idCelula = (int) ($responsable['id_celula'] ?? $datos['id_celula_asignacion'] ?? 0);
        unset($datos['opciones_responsable']);
        $this->limpiarTarea();

        $soloAsignacion = $tipoFlujo === 'convenio_asignacion';
        return [
            'mensaje' => ($soloAsignacion
                    ? 'Vista previa de asignacion del credito en Convenios:'
                    : 'Vista previa de asignacion previa al convenio:')
                . "\nCredito: " . $idCredito
                . "\nDestino: " . $this->etiquetaCelulaConvenio($idCelula)
                . "\nResponsable: " . (string) ($responsable['nombre'] ?? '')
                . ((string) ($responsable['numero_empleado'] ?? '') !== ''
                    ? "\nNo. empleado: " . (string) $responsable['numero_empleado']
                    : '')
                . ($soloAsignacion
                    ? "\nAl confirmar asignare y verificare el credito. No creare ni modificare ningun convenio."
                    : "\nAl confirmar asignare y verificare el credito. Despues continuare con la preparacion del convenio."),
            'tipo' => 'agente_propuesta',
            'propuesta_especificacion' => [
                'accion' => 'convenio_asignar_credito',
                'resumen' => $soloAsignacion
                    ? 'asignar el credito ' . $idCredito . ' en el modulo de Convenios'
                    : 'asignar el credito ' . $idCredito . ' antes de abrir su convenio',
                'payload' => [
                    'id_credito' => $idCredito,
                    'id_persona' => (int) ($responsable['id_persona'] ?? 0),
                    'id_celula' => $idCelula,
                    'responsable' => (string) ($responsable['nombre'] ?? ''),
                    'tipo_flujo' => $tipoFlujo,
                    'datos_convenio' => $datos,
                ],
            ],
        ];
    }

    private function ejecutarAsignacionConvenio(array $payload, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio'])) {
            throw new \RuntimeException('Tu perfil ya no permite asignar creditos en el modulo de Convenios.');
        }

        $idCredito = (int) ($payload['id_credito'] ?? 0);
        $idPersona = (int) ($payload['id_persona'] ?? 0);
        $idCelula = (int) ($payload['id_celula'] ?? 0);
        $tipoFlujo = (string) ($payload['tipo_flujo'] ?? '');
        $datos = is_array($payload['datos_convenio'] ?? null) ? $payload['datos_convenio'] : [];
        if ($idCredito <= 0 || $idPersona <= 0 || !in_array($idCelula, [1, 2, 3], true)
            || !in_array($tipoFlujo, ['convenio', 'convenio_documento', 'convenio_excepcion', 'convenio_asignacion'], true)) {
            throw new \RuntimeException('La confirmacion de asignacion esta incompleta. Vuelve a iniciar la operacion en Convenios.');
        }

        $responsable = $this->llamar('convenio_responsable_actual', $idPersona, $idCelula);
        if (!is_array($responsable) || (int) ($responsable['id_persona'] ?? 0) !== $idPersona) {
            throw new \RuntimeException(
                'La persona seleccionada ya no esta activa en ' . $this->etiquetaCelulaConvenio($idCelula)
                    . '. No se realizo la asignacion.'
            );
        }

        $resultado = (array) $this->llamar(
            'convenio_asignar_credito',
            $idPersona,
            $idCredito,
            $idCelula,
            (int) ($contexto['actor_id'] ?? 0)
        );
        if (empty($resultado['success'])) {
            throw new \RuntimeException($this->mensajeResultado($resultado));
        }
        $verificacion = $this->llamar('convenio_asignacion_actual', $idCredito);
        if (!is_array($verificacion)
            || (int) ($verificacion['id_persona'] ?? 0) !== $idPersona
            || (int) ($verificacion['id_celula'] ?? 0) !== $idCelula) {
            throw new \RuntimeException('La asignacion se intento, pero no pudo verificarse. No se realizaron mas cambios.');
        }

        $mensajeAsignacion = 'Asignacion verificada: credito ' . $idCredito . ' -> '
            . $this->etiquetaCelulaConvenio($idCelula) . ' / '
            . trim((string) ($verificacion['nombre_completo'] ?? $payload['responsable'] ?? 'responsable seleccionado')) . '.';
        if ($tipoFlujo === 'convenio_asignacion') {
            $continuacion = $this->respuesta(
                $mensajeAsignacion . "\nNo se creo ni se modifico ningun convenio.",
                'agente_ejecutado'
            );
        } else {
            $continuacion = $this->continuarConvenioDespuesDeAsignacion($tipoFlujo, $datos, $contexto);
            $continuacion['mensaje'] = $mensajeAsignacion . "\n\n" . (string) ($continuacion['mensaje'] ?? '');
        }
        $continuacion['ejecucion'] = [
            'accion' => 'convenio_asignar_credito',
            'id_credito' => $idCredito,
            'id_persona' => $idPersona,
            'id_celula' => $idCelula,
            'asignacion_verificada' => true,
        ];
        return $continuacion;
    }

    private function continuarConvenioDespuesDeAsignacion(
        string $tipoFlujo,
        array $datos,
        array $contexto
    ): array {
        if ($tipoFlujo === 'convenio_excepcion') {
            return $this->prepararPropuestaConvenioExcepcion($datos, $contexto);
        }
        if ($tipoFlujo === 'convenio_documento') {
            return $this->prepararPropuestaConvenioDocumento($datos, $contexto);
        }

        return $this->mostrarOpcionesConvenio($datos, $contexto);
    }

    private function mostrarOpcionesConvenio(array $datos, array $contexto): array
    {
        $opciones = is_array($datos['opciones'] ?? null) ? $datos['opciones'] : [];
        if ($opciones === []) {
            return $this->respuesta('La asignacion quedo lista, pero las ofertas expiraron. Vuelve a pedir el convenio.', 'agente_error');
        }

        $this->guardarTarea('convenio', 'oferta', $datos, $contexto);
        $lineas = ['Encontre estas ofertas para ' . (string) ($datos['cliente'] ?? 'el cliente')
            . ' (credito ' . (int) ($datos['id_credito'] ?? 0) . '):'];
        foreach ($opciones as $opcion) {
            $lineas[] = (int) ($opcion['indice'] ?? 0) . '. ' . (string) ($opcion['nombre'] ?? 'Oferta')
                . ' | descuento ' . $this->numero((float) ($opcion['descuento'] ?? 0)) . '%'
                . ' | total $' . $this->dinero((float) ($opcion['total'] ?? 0))
                . ' | plazo de ' . (int) ($opcion['minimo'] ?? 1) . ' a ' . (int) ($opcion['maximo'] ?? 1) . ' semanas';
        }
        $lineas[] = 'Haz clic en el convenio que deseas usar o indica el numero de la oferta.';
        return $this->respuesta(implode("\n", $lineas), 'agente_opciones') + [
            'acciones_rapidas' => $this->accionesRapidasOpcionesConvenio($opciones),
        ];
    }

    private function resolverCelulaConvenio(string $normalizado): int
    {
        $normalizado = $this->normalizar($normalizado);
        if (preg_match('/^\s*1\s*$/', $normalizado) === 1 || str_contains($normalizado, 'despacho')) return 1;
        if (preg_match('/^\s*2\s*$/', $normalizado) === 1
            || str_contains($normalizado, 'call center')
            || str_contains($normalizado, 'callcenter')) return 2;
        if (preg_match('/^\s*3\s*$/', $normalizado) === 1 || preg_match('/\bcampo\b/u', $normalizado) === 1) return 3;
        return 0;
    }

    private function etiquetaCelulaConvenio(int $idCelula): string
    {
        return match ($idCelula) {
            1 => 'Despacho',
            2 => 'Gestion Call Center',
            3 => 'Campo',
            default => 'Celula no identificada',
        };
    }

    private function accionesRapidasOpcionesConvenio(array $opciones): array
    {
        $acciones = [];
        foreach (array_slice($opciones, 0, 5) as $opcion) {
            $acciones[] = [
                'etiqueta' => (string) ($opcion['nombre'] ?? ('Opcion ' . (int) ($opcion['indice'] ?? 0))),
                'mensaje' => (string) (int) ($opcion['indice'] ?? 0),
                'estilo' => 'primary',
            ];
        }
        $acciones[] = ['etiqueta' => 'Cancelar', 'mensaje' => 'Cancelar', 'estilo' => 'cancel'];
        return $acciones;
    }

    private function exigirAsignacionConvenio(int $idCredito): array
    {
        $asignacion = $this->llamar('convenio_asignacion_actual', $idCredito);
        if (!is_array($asignacion) || (int) ($asignacion['id_persona'] ?? 0) <= 0) {
            throw new \RuntimeException(
                'El credito ' . $idCredito . ' no tiene una asignacion activa. '
                . 'Vuelve a pedir el convenio para seleccionar Despacho, Gestion Call Center o Campo y su responsable.'
            );
        }
        return $asignacion;
    }

    private function resolverReactivacionConvenioCancelado(string $mensaje, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio_reactivar_cancelado'])) {
            return $this->respuesta(
                'No puedo reactivar el convenio: además del acceso a Convenios, tu perfil necesita el permiso especial Reactivar oferta.',
                'agente_denegado'
            );
        }

        $idCredito = $this->extraerCreditoExplicito($mensaje);
        $idConvenio = 0;
        if (preg_match('/\bconvenio(?:\s+cancelado)?\s*(?:numero|no\.?|folio|#)?\s*#?\s*(\d+)\b/iu', $mensaje, $m)) {
            $idConvenio = (int) $m[1];
        }
        if ($idCredito > 0) {
            $idConvenio = 0;
        }
        if ($idCredito <= 0 && $idConvenio <= 0) {
            return $this->respuesta('Indica el número de crédito o escribe "convenio #FOLIO" para localizar el cancelado.', 'agente_pregunta');
        }

        $resultado = (array) $this->llamar('convenio_reactivacion_diagnosticar', $idCredito, $idConvenio);
        if (empty($resultado['success'])) {
            return $this->respuesta($this->mensajeResultado($resultado), 'agente_error');
        }
        $d = (array) ($resultado['datos'] ?? []);
        return [
            'mensaje' => 'Vista previa de reactivación:'
                . "\nConvenio: #" . (int) $d['id_convenio']
                . "\nCrédito: " . (int) $d['id_credito']
                . "\nCliente: " . (string) $d['cliente']
                . "\nProducto: " . (string) $d['producto']
                . "\nTotal: $" . $this->dinero((float) $d['total_a_pagar'])
                . "\nCuotas pagadas que se conservarán: " . (int) $d['cuotas_pagadas']
                . "\nCuotas canceladas que se reabrirán: " . (int) $d['cuotas_canceladas']
                . "\nSe actualizarán juntas convenio_cliente y convenio_cliente_amortizacion. Confirma para continuar.",
            'tipo' => 'agente_propuesta',
            'propuesta_especificacion' => [
                'accion' => 'convenio_reactivar_cancelado',
                'resumen' => 'reactivar el convenio cancelado #' . (int) $d['id_convenio'],
                'payload' => ['id_convenio' => (int) $d['id_convenio']],
            ],
        ];
    }

    /**
     * Prepara un convenio desde un PDF firmado. La lectura solo genera una
     * propuesta; el guardado se limita al ejecutor confirmado.
     */
    private function iniciarConvenioDesdeDocumento(string $mensaje, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio'])) {
            return $this->respuesta(
                'No puedo preparar el convenio porque tu perfil necesita acceso a Crear Convenio y el permiso especial Registrar convenio.',
                'agente_denegado'
            );
        }
        $idSolicitado = $this->extraerCreditoExplicito($mensaje);
        if ($idSolicitado <= 0) {
            $idSolicitado = $this->extraerCredito($mensaje);
        }
        if ($idSolicitado <= 0) {
            return $this->respuesta('Indica el ID numérico del crédito junto con el PDF del convenio.', 'agente_pregunta');
        }

        try {
            $lectura = (new LeonidasConvenioDocumentService())->analizarAdjunto(
                (string) ($contexto['archivo_token'] ?? ''),
                (int) ($contexto['actor_id'] ?? 0)
            );
        } catch (\Throwable $error) {
            return $this->respuesta($error->getMessage(), 'agente_error');
        }
        if (empty($lectura['valido'])) {
            return $this->respuesta(
                'No puedo preparar el convenio desde este PDF: ' . $this->erroresLecturaConvenio($lectura)
                    . ' No se creó ningún convenio.',
                'agente_error'
            );
        }

        $datosDocumento = is_array($lectura['datos'] ?? null) ? $lectura['datos'] : [];
        if ((int) ($datosDocumento['id_credito'] ?? 0) !== $idSolicitado) {
            return $this->respuesta(
                'El ID indicado (' . $idSolicitado . ') no coincide con el ID leído en el PDF ('
                    . (int) ($datosDocumento['id_credito'] ?? 0) . '). Revísalos y vuelve a adjuntar el documento correcto.',
                'agente_error'
            );
        }

        $datos = [
            'id_credito' => $idSolicitado,
            'archivo_token' => (string) ($contexto['archivo_token'] ?? ''),
            'archivo_hash' => (string) ($lectura['archivo_hash'] ?? ''),
            'archivo_nombre' => (string) ($lectura['archivo_nombre'] ?? 'convenio.pdf'),
            'documento' => $datosDocumento,
        ];
        $validacion = $this->validarDatosConvenioDocumento($datos);
        if (empty($validacion['success'])) {
            return $this->respuesta(
                'Leí el PDF adjunto y extraje el crédito, cliente, fechas y montos. '
                    . (string) ($validacion['mensaje'] ?? 'No se pudo validar el convenio.'),
                'agente_error'
            );
        }
        $datos = (array) $validacion['datos'];

        $asignacionPendiente = $this->solicitarAsignacionConvenioSiFalta('convenio_documento', $datos, $contexto);
        if ($asignacionPendiente !== null) {
            return $asignacionPendiente;
        }
        return $this->prepararPropuestaConvenioDocumento($datos, $contexto);
    }

    /** @return array{success:bool,mensaje?:string,datos?:array} */
    private function validarDatosConvenioDocumento(array $datos): array
    {
        $idCredito = (int) ($datos['id_credito'] ?? 0);
        $documento = is_array($datos['documento'] ?? null) ? $datos['documento'] : [];
        $clientePdf = trim((string) ($documento['cliente'] ?? ''));
        $totalPdf = round((float) ($documento['total_a_pagar'] ?? 0), 2);
        $pagos = is_array($documento['pagos'] ?? null) ? $documento['pagos'] : [];
        if ($idCredito <= 0 || $clientePdf === '' || $totalPdf <= 0 || $pagos === []) {
            return ['success' => false, 'mensaje' => 'La lectura del PDF está incompleta. No se creó ningún convenio.'];
        }

        $resultado = (array) $this->llamar('convenio_ofertas', $idCredito);
        if (empty($resultado['success'])) {
            return ['success' => false, 'mensaje' => 'No se pudo validar el crédito en Sparta: ' . $this->mensajeResultado($resultado)];
        }
        $contenedor = is_array($resultado['datos'] ?? null) ? $resultado['datos'] : [];
        $credito = is_array($contenedor['credito'] ?? null) ? $contenedor['credito'] : [];
        $clienteActual = trim((string) ($credito['Nombre_cliente'] ?? ''));
        if ($clienteActual === '' || $this->normalizar($clientePdf) !== $this->normalizar($clienteActual)) {
            return [
                'success' => false,
                'mensaje' => 'El cliente leído en el PDF no coincide con el cliente vigente del crédito. No se creó ningún convenio.',
            ];
        }

        $ofertasLibres = [];
        $coincidenciasExactas = [];
        foreach ((array) ($contenedor['ofertas'] ?? []) as $oferta) {
            if (($oferta['tipo_calendario'] ?? '') !== 'libre') {
                continue;
            }
            if ((int) ($oferta['id_producto'] ?? 0) <= 0 || (int) ($oferta['id_detalle'] ?? 0) <= 0) {
                continue;
            }
            $ofertasLibres[] = $oferta;
            if (abs(round((float) ($oferta['total_a_pagar'] ?? 0), 2) - $totalPdf) <= 0.01) {
                $coincidenciasExactas[] = $oferta;
            }
        }
        // El monto de una oferta se calcula con la fotografía vigente del
        // crédito y puede diferir de un convenio ya firmado. Para un PDF
        // firmado, el calendario y total del documento son la fuente del
        // registro; la oferta solo identifica el producto vigente autorizado.
        $ofertaSeleccionada = count($coincidenciasExactas) === 1
            ? $coincidenciasExactas[0]
            : (count($ofertasLibres) === 1 ? $ofertasLibres[0] : null);
        if ($ofertaSeleccionada === null) {
            return [
                'success' => false,
                'mensaje' => count($ofertasLibres) === 0
                    ? 'No hay un producto vigente de calendario libre autorizado para registrar este convenio. No se creó ningún convenio.'
                    : 'Hay más de un producto de calendario libre vigente y el PDF no permite identificar cuál corresponde. No seleccionaré uno por suposición. No se creó ningún convenio.',
            ];
        }

        $datos['cliente'] = $clienteActual;
        $datos['credito'] = $credito;
        $datos['oferta'] = $ofertaSeleccionada;
        $datos['oferta_coincide_total'] = count($coincidenciasExactas) === 1;
        return ['success' => true, 'datos' => $datos];
    }

    private function prepararPropuestaConvenioDocumento(array $datos, array $contexto): array
    {
        $validacion = $this->validarDatosConvenioDocumento($datos);
        if (empty($validacion['success'])) {
            return $this->respuesta((string) ($validacion['mensaje'] ?? 'No se pudo validar el convenio.'), 'agente_error');
        }
        $datos = (array) $validacion['datos'];
        $documento = (array) $datos['documento'];
        $oferta = (array) $datos['oferta'];
        $pagos = array_values((array) ($documento['pagos'] ?? []));
        $lineas = [
            'Vista previa del convenio leído desde el PDF:',
            'Crédito: ' . (int) $datos['id_credito'],
            'Cliente validado: ' . (string) $datos['cliente'],
            'Producto validado: ' . trim((string) ($oferta['nombre'] ?? 'Calendario libre')),
            !empty($datos['oferta_coincide_total'])
                ? 'El total del PDF coincide con la oferta vigente.'
                : 'El total y calendario que se registrarán son los del PDF firmado; la oferta vigente solo valida el producto autorizado.',
            'Fecha de firma leída: ' . (string) ($documento['fecha_acuerdo'] ?? ''),
            'Adeudo del documento: $' . $this->dinero((float) ($documento['adeudo_original'] ?? 0)),
            'Total a pagar: $' . $this->dinero((float) ($documento['total_a_pagar'] ?? 0)),
            'Pagos: ' . count($pagos) . ' (del ' . (string) ($pagos[0]['fecha'] ?? '')
                . ' al ' . (string) ($pagos[count($pagos) - 1]['fecha'] ?? '') . ').',
            'El PDF se conservará como adjunto del convenio. Al confirmar volveré a leerlo y validar el crédito, el cliente, la oferta y el calendario antes de guardarlo.',
        ];
        return [
            'mensaje' => implode("\n", $lineas),
            'tipo' => 'agente_propuesta',
            'propuesta_especificacion' => [
                'accion' => 'convenio_crear_desde_documento',
                'resumen' => 'crear el convenio del crédito ' . (int) $datos['id_credito'] . ' con el calendario leído del PDF adjunto',
                'payload' => [
                    'id_credito' => (int) $datos['id_credito'],
                    'archivo_token' => (string) ($datos['archivo_token'] ?? ''),
                    'archivo_hash' => (string) ($datos['archivo_hash'] ?? ''),
                    'documento' => $documento,
                ],
            ],
        ];
    }

    private function erroresLecturaConvenio(array $lectura): string
    {
        $errores = array_values(array_filter(array_map('strval', (array) ($lectura['errores'] ?? []))));
        return $errores ? implode(' ', array_slice($errores, 0, 3)) : 'El documento no contiene todos los datos requeridos.';
    }

    private function continuarConvenio(string $mensaje, string $normalizado, array $tarea, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio'])) {
            $this->limpiarTarea();
            return $this->respuesta('Tus permisos cambiaron y ya no permiten crear convenios. La tarea fue cancelada.', 'agente_denegado');
        }

        $paso = (string) ($tarea['paso'] ?? 'credito');
        $datos = is_array($tarea['datos'] ?? null) ? $tarea['datos'] : [];
        if (str_starts_with($paso, 'asignacion_')) {
            return $this->continuarAsignacionConvenio($mensaje, $normalizado, $tarea, $contexto);
        }
        if ($paso === 'credito') {
            $idCredito = $this->extraerEntero($mensaje);
            if ($idCredito <= 0) {
                return $this->respuesta('Necesito un ID de crédito numérico válido para consultar las ofertas.', 'agente_pregunta');
            }

            $resultado = $this->llamar('convenio_ofertas', $idCredito);
            if (empty($resultado['success'])) {
                return $this->respuesta('No pude preparar el convenio del crédito ' . $idCredito . ': ' . $this->mensajeResultado($resultado), 'agente_error');
            }
            $contenedor = is_array($resultado['datos'] ?? null) ? $resultado['datos'] : [];
            $ofertas = array_values(array_filter(
                is_array($contenedor['ofertas'] ?? null) ? $contenedor['ofertas'] : [],
                static fn(array $oferta): bool => ($oferta['tipo_calendario'] ?? 'semanal') === 'semanal'
            ));
            if (!$ofertas) {
                $razon = ($contenedor['razon'] ?? '') === 'convenio_completado'
                    ? 'el crédito ya tiene un convenio completado y no ofrece otro producto'
                    : 'no hay ofertas semanales elegibles vigentes';
                $this->limpiarTarea();
                return $this->respuesta('No se puede continuar: ' . $razon . '.', 'agente_error');
            }

            $opciones = [];
            foreach ($ofertas as $indice => $oferta) {
                $opciones[] = [
                    'indice' => $indice + 1,
                    'id_producto' => (int) ($oferta['id_producto'] ?? 0),
                    'id_detalle' => (int) ($oferta['id_detalle'] ?? 0),
                    'nombre' => trim((string) ($oferta['nombre'] ?? 'Oferta')),
                    'total' => (float) ($oferta['total_a_pagar'] ?? 0),
                    'descuento' => (float) ($oferta['porcentaje_descuento'] ?? 0),
                    'minimo' => max(1, (int) ($oferta['periodo_inicio'] ?? 1)),
                    'maximo' => max(1, (int) ($oferta['semanas_max'] ?? $oferta['periodo_fin_producto'] ?? 1)),
                ];
            }
            $credito = is_array($contenedor['credito'] ?? null) ? $contenedor['credito'] : [];
            $datos = [
                'id_credito' => $idCredito,
                'cliente' => trim((string) ($credito['Nombre_cliente'] ?? 'Sin nombre')),
                'opciones' => $opciones,
            ];
            $asignacionPendiente = $this->solicitarAsignacionConvenioSiFalta('convenio', $datos, $contexto);
            if ($asignacionPendiente !== null) {
                return $asignacionPendiente;
            }
            $this->guardarTarea('convenio', 'oferta', $datos, $contexto);

            $lineas = ['Encontré estas ofertas para ' . $datos['cliente'] . ' (crédito ' . $idCredito . '):'];
            foreach ($opciones as $opcion) {
                $lineas[] = $opcion['indice'] . '. ' . $opcion['nombre']
                    . ' | descuento ' . $this->numero($opcion['descuento']) . '%'
                    . ' | total $' . $this->dinero($opcion['total'])
                    . ' | plazo de ' . $opcion['minimo'] . ' a ' . $opcion['maximo'] . ' semanas';
            }
            $lineas[] = 'Haz clic en el convenio que deseas usar o indica el número de la oferta.';
            return $this->respuesta(implode("\n", $lineas), 'agente_opciones') + [
                'acciones_rapidas' => $this->accionesRapidasOpcionesConvenio($opciones),
            ];
        }

        if ($paso === 'oferta') {
            $seleccion = $this->extraerEntero($mensaje);
            $opciones = is_array($datos['opciones'] ?? null) ? $datos['opciones'] : [];
            $oferta = null;
            foreach ($opciones as $opcion) {
                if ((int) ($opcion['indice'] ?? 0) === $seleccion) {
                    $oferta = $opcion;
                    break;
                }
            }
            if (!$oferta) {
                return $this->respuesta('Esa opción no existe. Elige un número entre 1 y ' . count($opciones) . '.', 'agente_pregunta');
            }
            $datos['oferta'] = $oferta;
            $this->guardarTarea('convenio', 'semanas', $datos, $contexto);
            return $this->respuesta(
                'Elegiste ' . $oferta['nombre'] . '. ¿En cuántas semanas quieres pagarlo? El plazo permitido es de '
                . $oferta['minimo'] . ' a ' . $oferta['maximo'] . ' semanas.',
                'agente_pregunta'
            );
        }

        $semanas = $this->extraerEntero($mensaje);
        $oferta = is_array($datos['oferta'] ?? null) ? $datos['oferta'] : [];
        $minimo = (int) ($oferta['minimo'] ?? 1);
        $maximo = (int) ($oferta['maximo'] ?? 0);
        if ($semanas < $minimo || $semanas > $maximo) {
            return $this->respuesta('El plazo debe estar entre ' . $minimo . ' y ' . $maximo . ' semanas.', 'agente_pregunta');
        }

        $this->limpiarTarea();
        $pago = $semanas > 0 ? round(((float) ($oferta['total'] ?? 0)) / $semanas, 2) : 0;
        return [
            'mensaje' => 'Vista previa del convenio:'
                . "\nCrédito: " . (int) $datos['id_credito']
                . "\nCliente: " . (string) $datos['cliente']
                . "\nOferta: " . (string) $oferta['nombre']
                . "\nPlazo: " . $semanas . ' semanas'
                . "\nPago semanal aproximado: $" . $this->dinero($pago)
                . "\nTotal: $" . $this->dinero((float) ($oferta['total'] ?? 0))
                . "\nConfirmaré nuevamente la oferta y los importes justo antes de guardarlo.",
            'tipo' => 'agente_propuesta',
            'propuesta_especificacion' => [
                'accion' => 'convenio_crear',
                'resumen' => 'crear el convenio del crédito ' . (int) $datos['id_credito'],
                'payload' => [
                    'id_credito' => (int) $datos['id_credito'],
                    'id_producto' => (int) $oferta['id_producto'],
                    'id_detalle' => (int) $oferta['id_detalle'],
                    'semanas' => $semanas,
                ],
            ],
        ];
    }

    private function continuarMoto(string $mensaje, string $normalizado, array $tarea, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['motos'])) {
            $this->limpiarTarea();
            return $this->respuesta('Tus permisos cambiaron y ya no permiten administrar Motos Adjudicadas. La tarea fue cancelada.', 'agente_denegado');
        }

        $paso = (string) ($tarea['paso'] ?? 'credito');
        $datos = is_array($tarea['datos'] ?? null) ? $tarea['datos'] : [];
        if ($paso === 'credito') {
            $idCredito = $this->extraerEntero($mensaje);
            if ($idCredito <= 0) {
                return $this->respuesta('Necesito un ID de crédito numérico válido.', 'agente_pregunta');
            }
            $resultado = $this->llamar('moto_buscar', $idCredito);
            if (empty($resultado['success'])) {
                return $this->respuesta('No pude consultar el crédito ' . $idCredito . ': ' . $this->mensajeResultado($resultado), 'agente_error');
            }
            if (!$this->creditoPermiteAsignacionMoto($resultado)) {
                $estatus = $this->estatusCredito($resultado);
                $this->limpiarTarea();
                return $this->respuesta(
                    'El crédito ' . $idCredito . ' no puede asignarse en Motos Adjudicadas. '
                    . 'Su estatus actual es ' . ($estatus !== '' ? $estatus : 'no identificado')
                    . ' e indica que ya está pagado o cerrado. No hice cambios.',
                    'agente_error'
                );
            }
            $responsables = $this->responsablesNormalizados();
            if (!$responsables) {
                $this->limpiarTarea();
                return $this->respuesta('No hay responsables activos de adjudicación disponibles.', 'agente_error');
            }
            $credito = is_array($resultado['credito'] ?? null) ? $resultado['credito'] : [];
            $datos = [
                'id_credito' => $idCredito,
                'cliente' => trim((string) ($credito['nombre_cliente'] ?? 'Sin nombre')),
                'asignacion_actual' => is_array($resultado['asignacion'] ?? null) ? $resultado['asignacion'] : [],
                'responsables' => $responsables,
                'fuente_credito' => trim((string) ($resultado['fuente_credito'] ?? 'S2')),
            ];
            $this->guardarTarea('moto', 'responsable', $datos, $contexto);
            $lineas = ['Crédito ' . $idCredito . ' de ' . $datos['cliente'] . '. Elige al responsable:'];
            foreach ($responsables as $indice => $responsable) {
                $lineas[] = ($indice + 1) . '. ' . $responsable['nombre'] . ($responsable['puesto'] !== '' ? ' | ' . $responsable['puesto'] : '');
            }
            return $this->respuesta(implode("\n", $lineas), 'agente_opciones');
        }

        $responsables = is_array($datos['responsables'] ?? null) ? $datos['responsables'] : [];
        $coincidencias = $this->resolverResponsable($mensaje, $normalizado, $responsables);
        if (count($coincidencias) !== 1) {
            $texto = count($coincidencias) > 1
                ? 'Encontré más de un responsable con ese nombre. Escribe el número exacto de la lista.'
                : 'No identifiqué al responsable. Escribe el número de la lista o su nombre completo.';
            return $this->respuesta($texto, 'agente_pregunta');
        }
        $responsable = $coincidencias[0];
        $this->limpiarTarea();
        return $this->propuestaMoto(
            (int) $datos['id_credito'],
            (string) $datos['cliente'],
            $responsable,
            is_array($datos['asignacion_actual'] ?? null) ? $datos['asignacion_actual'] : [],
            (string) ($datos['fuente_credito'] ?? 'S2')
        );
    }

    /**
     * Interpreta una solicitud completa como:
     * credito + numero de empleado + nombre + external id.
     * Regresa null cuando faltan esos datos para conservar el flujo guiado.
     */
    private function prepararMotoDesdeMensajeCompleto(string $mensaje, array $contexto): ?array
    {
        $limpio = str_replace(['**', '__', '`'], '', $mensaje);
        // Tolera capturas comunes como "1809373al gestor" sin confundir el ID del credito.
        $limpio = preg_replace(
            '/(\d)(?=al\s+(?:gestor|usuario|responsable)\b)/iu',
            '$1 ',
            $limpio
        ) ?? $limpio;
        $mensajeNormalizado = $this->normalizar($limpio);
        if (!preg_match('/\b(?:credito(?:\s+(?:numero|no\.?|id))?|id)\s*[:#>\-]?\s*(\d+)\b/i', $mensajeNormalizado, $creditoMatch)) {
            return null;
        }
        $idCredito = (int) $creditoMatch[1];

        $numeroEmpleado = '';
        if (preg_match('/\b(?:no\.?|numero)\s*(?:de\s*)?empleado\s*:?\s*([A-Z0-9_-]+)/i', $mensajeNormalizado, $empleadoMatch)) {
            $numeroEmpleado = trim((string) $empleadoMatch[1]);
        }
        $externalId = '';
        if (preg_match('/\bexternal\s*id\s*:?\s*([A-Z0-9_-]+)/i', $mensajeNormalizado, $externalMatch)) {
            $externalId = trim((string) $externalMatch[1]);
        }
        if ($numeroEmpleado !== '' && $externalId !== '' && $numeroEmpleado !== $externalId) {
            return $this->respuesta(
                'Los identificadores no coinciden: el No. empleado es ' . $numeroEmpleado
                . ' y el External id es ' . $externalId . '. No preparé ninguna asignación.',
                'agente_error'
            );
        }

        $nombreIndicado = '';
        if (preg_match(
            '/\b(?:no\.?|n[uú]mero)\s*(?:de\s*)?empleado\s*:?\s*(?:\R+\s*)?[A-Z0-9_-]+\s*\R+\s*([^\r\n]+)/iu',
            $limpio,
            $nombreMatch
        )) {
            $candidatoNombre = trim((string) $nombreMatch[1]);
            if (!preg_match('/^external\s*id\b/iu', $candidatoNombre)) {
                $nombreIndicado = $candidatoNombre;
            }
        }

        if ($nombreIndicado === '' && preg_match(
            '/\s+al\s+(?:gestor|usuario|responsable)\s*[:>\-]*\s*([^\r\n]+?)\s*[.!?]*$/iu',
            trim($limpio),
            $nombreMatch
        )) {
            $nombreIndicado = trim((string) $nombreMatch[1], " \t\n\r\0\x0B.!?");
        }

        if ($nombreIndicado === '' && preg_match(
            '/\bcredito(?:\s+(?:numero|no\.?|id))?\s*[:#>\-]?\s*\d+\b.*?\s+a\s+([^\r\n]+?)\s*[.!?]*$/iu',
            trim($mensajeNormalizado),
            $nombreMatch
        )) {
            $nombreIndicado = trim((string) $nombreMatch[1], " \t\n\r\0\x0B.!?");
        }

        if ($numeroEmpleado === '' && $externalId === '' && $nombreIndicado === '') {
            return null;
        }

        $identificador = $numeroEmpleado !== '' ? $numeroEmpleado : $externalId;
        $responsablesDisponibles = $this->responsablesNormalizados();
        $responsables = $identificador !== ''
            ? array_values(array_filter(
                $responsablesDisponibles,
                static fn(array $responsable): bool =>
                    (string) ($responsable['numero_empleado'] ?? '') === $identificador
                    || (string) ($responsable['external_id'] ?? '') === $identificador
            ))
            : array_values(array_filter(
                $responsablesDisponibles,
                fn(array $responsable): bool =>
                    $this->normalizar((string) ($responsable['nombre'] ?? '')) === $this->normalizar($nombreIndicado)
            ));
        if (count($responsables) !== 1) {
            if ($identificador !== '') {
                $detalle = count($responsables) > 1
                    ? 'El identificador corresponde a más de un responsable activo.'
                    : 'No existe un responsable activo de Motos Adjudicadas con ese No. empleado / External id.';
            } else {
                $detalle = count($responsables) > 1
                    ? 'Encontré más de un responsable activo con el nombre ' . $nombreIndicado . '.'
                    : 'No encontré un responsable activo de Motos Adjudicadas con el nombre ' . $nombreIndicado . '.';
            }
            return $this->respuesta($detalle . ' No preparé ninguna asignación.', 'agente_error');
        }
        $responsable = $responsables[0];
        if ($nombreIndicado !== '' && $this->normalizar($nombreIndicado) !== $this->normalizar((string) $responsable['nombre'])) {
            return $this->respuesta(
                'Los identificadores ' . $identificador . ' pertenecen a ' . $responsable['nombre']
                . ', no a ' . $nombreIndicado . '. Revisa los datos; no preparé ninguna asignación.',
                'agente_error'
            );
        }

        $resultado = $this->llamar('moto_buscar', $idCredito);
        if (empty($resultado['success'])) {
            return $this->respuesta('No pude consultar el crédito ' . $idCredito . ': ' . $this->mensajeResultado($resultado), 'agente_error');
        }
        if (!$this->creditoPermiteAsignacionMoto($resultado)) {
            $estatus = $this->estatusCredito($resultado);
            return $this->respuesta(
                'El crédito ' . $idCredito . ' no puede asignarse: su estatus es '
                . ($estatus !== '' ? $estatus : 'no identificado')
                . ' e indica que ya está pagado o cerrado. No hice cambios.',
                'agente_error'
            );
        }

        $credito = is_array($resultado['credito'] ?? null) ? $resultado['credito'] : [];
        $cliente = trim((string) ($credito['nombre_cliente'] ?? 'Sin nombre'));
        return $this->propuestaMoto(
            $idCredito,
            $cliente,
            $responsable,
            is_array($resultado['asignacion'] ?? null) ? $resultado['asignacion'] : [],
            trim((string) ($resultado['fuente_credito'] ?? 'S2'))
        );
    }

    private function propuestaMoto(
        int $idCredito,
        string $cliente,
        array $responsable,
        array $asignacionActual = [],
        string $fuenteCredito = 'S2'
    ): array
    {
        $numeroEmpleado = trim((string) ($responsable['numero_empleado'] ?? ''));
        $externalId = trim((string) ($responsable['external_id'] ?? $numeroEmpleado));
        $idPersonaActual = (int) ($asignacionActual['id_persona'] ?? 0);
        $nombreActual = trim((string) ($asignacionActual['nombre_despacho'] ?? ''));
        $esMismoResponsable = $idPersonaActual > 0 && $idPersonaActual === (int) $responsable['id_persona'];
        $tipoCambio = !$asignacionActual
            ? 'nueva asignación'
            : ($esMismoResponsable ? 'verificación y sincronización' : 'reasignación');
        $detalleActual = !$asignacionActual
            ? "\nAsignación actual: ninguna."
            : "\nAsignación actual: " . ($nombreActual !== '' ? $nombreActual : 'responsable no identificado') . '.';
        $confirmacion = !$asignacionActual
            ? 'Al confirmar registraré la asignación y verificaré Sparta y Legacy.'
            : ($esMismoResponsable
                ? 'Al confirmar revalidaré y sincronizaré la asignación existente con Legacy.'
                : '¿Confirmas que deseas cambiar la asignación al nuevo responsable?');

        return [
            'mensaje' => 'Vista previa de ' . $tipoCambio . ':'
                . "\nCrédito: " . $idCredito
                . "\nCliente: " . $cliente
                . "\nFuente del crédito: " . ($fuenteCredito !== '' ? $fuenteCredito : 'no identificada')
                . $detalleActual
                . "\nNuevo responsable: " . (string) $responsable['nombre']
                . "\nNo. empleado: " . ($numeroEmpleado !== '' ? $numeroEmpleado : 'sin dato')
                . "\nExternal id esperado en Legacy: " . ($externalId !== '' ? $externalId : 'sin dato')
                . "\n" . $confirmacion,
            'tipo' => 'agente_propuesta',
            'propuesta_especificacion' => [
                'accion' => 'moto_asignar',
                'resumen' => 'asignar el crédito ' . $idCredito . ' a ' . (string) $responsable['nombre'],
                'payload' => [
                    'id_credito' => $idCredito,
                    'id_persona' => (int) $responsable['id_persona'],
                    'responsable' => (string) $responsable['nombre'],
                    'cliente' => $cliente,
                    'numero_empleado' => $numeroEmpleado,
                    'external_id' => $externalId,
                    'reasignar' => !empty($asignacionActual),
                    'asignacion_anterior_id' => (int) ($asignacionActual['id'] ?? 0),
                    'asignacion_anterior_persona' => $idPersonaActual,
                    'asignacion_anterior_nombre' => $nombreActual,
                ],
            ],
        ];
    }

    private function ejecutarConvenioExcepcion(array $payload, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio'])) {
            throw new \RuntimeException('Tu perfil ya no permite crear convenios de excepción.');
        }
        $idCredito = (int) ($payload['id_credito'] ?? 0);
        $fechaPago = trim((string) ($payload['fecha_pago'] ?? ''));
        $monto = round((float) ($payload['monto'] ?? 0), 2);
        $detalle = $this->limpiarDetalleConvenioExcepcion((string) ($payload['detalle'] ?? ''));
        if ($idCredito <= 0 || $fechaPago === '' || $monto <= 0) {
            throw new \RuntimeException('La propuesta de excepción está incompleta; vuelve a prepararla.');
        }

        $asignacionConvenio = $this->exigirAsignacionConvenio($idCredito);

        $resultado = (array) $this->llamar('convenio_excepcion_guardar', [
            'id_credito' => $idCredito,
            'fecha_pago' => $fechaPago,
            'monto' => $monto,
            'detalle' => $detalle,
            'usuario_alta' => (int) ($contexto['actor_id'] ?? 0),
            'id_celula' => (int) ($asignacionConvenio['id_celula'] ?? 0) ?: null,
        ]);
        if (empty($resultado['success'])) {
            throw new \RuntimeException($this->mensajeResultado($resultado));
        }
        $d = (array) ($resultado['datos'] ?? []);
        $lineas = [
            'Convenio de excepción creado: #' . (int) ($d['id_convenio'] ?? 0) . ' para el crédito ' . $idCredito . '.',
            'Producto: ' . (string) ($d['producto'] ?? 'Convenio Pago Mixto'),
            'Fecha única: ' . $this->fechaHumana($fechaPago),
            'Monto: $' . $this->dinero($monto),
            'Base S2 histórica: $' . $this->dinero((float) ($d['adeudo_s2'] ?? 0)),
        ];
        if (trim((string) ($d['status_credito_s2'] ?? '')) !== '') {
            $lineas[] = 'Estado S2 al corte: ' . trim((string) $d['status_credito_s2']);
        }
        if ((float) ($d['descuento_monto'] ?? 0) > 0) {
            $lineas[] = 'Descuento registrado: $' . $this->dinero((float) $d['descuento_monto'])
                . ' (' . $this->numero((float) ($d['porcentaje_descuento'] ?? 0)) . '%)';
        }
        if ((float) ($d['monto_adicional'] ?? 0) > 0) {
            $lineas[] = 'Monto adicional excepcional: $' . $this->dinero((float) $d['monto_adicional']);
        }
        if ($detalle !== '') {
            $lineas[] = 'Detalle: ' . $detalle;
        }
        $lineas[] = 'Estatus: ' . (string) ($d['estatus'] ?? 'activo')
            . ', cuota ' . (string) ($d['estatus_cuota'] ?? 'pendiente') . '.';
        $lineas[] = 'Quedó documentado como convenio de excepción autorizado y ya puede consultarse desde el crédito.';

        return $this->respuesta(implode("\n", $lineas), 'agente_ejecutado') + [
            'ejecucion' => [
                'accion' => 'convenio_crear_excepcion',
                'id_convenio' => (int) ($d['id_convenio'] ?? 0),
                'id_credito' => $idCredito,
            ],
        ];
    }

    private function ejecutarReactivacionConvenioCancelado(array $payload, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio_reactivar_cancelado'])) {
            throw new \RuntimeException('Tu perfil ya no permite reactivar convenios cancelados.');
        }
        $idConvenio = (int) ($payload['id_convenio'] ?? 0);
        if ($idConvenio <= 0) {
            throw new \RuntimeException('La propuesta de reactivación está incompleta.');
        }

        $diagnostico = (array) $this->llamar('convenio_reactivacion_diagnosticar', 0, $idConvenio);
        if (empty($diagnostico['success'])) {
            throw new \RuntimeException('La reactivación dejó de ser válida: ' . $this->mensajeResultado($diagnostico));
        }
        $resultado = (array) $this->llamar(
            'convenio_reactivar_cancelado',
            $idConvenio,
            (string) ($contexto['nombre'] ?? $contexto['nombre_corto'] ?? ('usuario ' . (int) ($contexto['actor_id'] ?? 0))),
            'Reactivación autorizada y confirmada mediante Leónidas.'
        );
        if (empty($resultado['success'])) {
            throw new \RuntimeException($this->mensajeResultado($resultado));
        }
        $d = (array) ($resultado['datos'] ?? []);
        return $this->respuesta(
            'Convenio #' . $idConvenio . ' reactivado correctamente para el crédito ' . (int) ($d['id_credito'] ?? 0) . '.'
            . "\nCabecera convenio_cliente: activo."
            . "\nCuotas reabiertas en convenio_cliente_amortizacion: " . (int) ($d['cuotas_reabiertas'] ?? 0) . '.'
            . "\nVencidas: " . (int) ($d['cuotas_vencidas'] ?? 0)
            . ' | Pendientes: ' . (int) ($d['cuotas_pendientes'] ?? 0)
            . ' | Pagadas conservadas: ' . (int) ($d['cuotas_pagadas'] ?? 0) . '.'
            . "\nLa operación fue transaccional, verificada y auditada.",
            'agente_ejecutado'
        ) + ['ejecucion' => [
            'accion' => 'convenio_reactivar_cancelado',
            'id_convenio' => $idConvenio,
            'id_credito' => (int) ($d['id_credito'] ?? 0),
        ]];
    }

    private function ejecutarConvenio(array $payload, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio'])) {
            throw new \RuntimeException('Tu perfil ya no tiene los permisos necesarios para crear convenios.');
        }
        $idCredito = (int) ($payload['id_credito'] ?? 0);
        $idProducto = (int) ($payload['id_producto'] ?? 0);
        $idDetalle = (int) ($payload['id_detalle'] ?? 0);
        $semanas = (int) ($payload['semanas'] ?? 0);
        if ($idCredito <= 0 || $idProducto <= 0 || $idDetalle <= 0 || $semanas <= 0) {
            throw new \RuntimeException('La propuesta del convenio está incompleta. Vuelve a prepararla antes de confirmar.');
        }
        $asignacionConvenio = $this->exigirAsignacionConvenio($idCredito);
        $resultado = $this->llamar('convenio_ofertas', $idCredito);
        if (empty($resultado['success'])) {
            throw new \RuntimeException('No se pudo volver a validar el crédito: ' . $this->mensajeResultado($resultado));
        }
        $contenedor = is_array($resultado['datos'] ?? null) ? $resultado['datos'] : [];
        $credito = is_array($contenedor['credito'] ?? null) ? $contenedor['credito'] : [];
        $oferta = null;
        foreach ((array) ($contenedor['ofertas'] ?? []) as $candidata) {
            if ((int) ($candidata['id_producto'] ?? 0) === $idProducto
                && (int) ($candidata['id_detalle'] ?? 0) === $idDetalle
                && ($candidata['tipo_calendario'] ?? 'semanal') === 'semanal') {
                $oferta = $candidata;
                break;
            }
        }
        if (!$oferta) {
            throw new \RuntimeException('La oferta elegida ya no está disponible. No se creó el convenio.');
        }
        $minimo = max(1, (int) ($oferta['periodo_inicio'] ?? 1));
        $maximo = max(1, (int) ($oferta['semanas_max'] ?? $oferta['periodo_fin_producto'] ?? 1));
        if ($semanas < $minimo || $semanas > $maximo) {
            throw new \RuntimeException('El plazo dejó de ser válido para la oferta actual. No se creó el convenio.');
        }
        $total = (float) ($oferta['total_a_pagar'] ?? 0);
        $datos = [
            'id_credito' => $idCredito,
            'id_producto_convenio' => $idProducto,
            'id_producto_convenio_detalle' => $idDetalle,
            'nombre_cliente' => (string) ($credito['Nombre_cliente'] ?? 'Sin nombre'),
            'bucket_morosidad_real' => (string) ($credito['Bucket_Morosidad_Real'] ?? ''),
            'dias_mora' => (int) ($credito['Dias_mora'] ?? 0),
            'avance_pago_plazo' => (string) ($credito['Avance_Pago_Plazo'] ?? ''),
            'adeudo_total_original' => (float) ($credito['Adeudo_total'] ?? 0),
            'porcentaje_descuento' => (float) ($oferta['porcentaje_descuento'] ?? 0),
            'descuento_monto' => (float) ($oferta['descuento_monto'] ?? 0),
            'total_a_pagar' => $total,
            'pago_inicial_monto' => $oferta['pago_inicial_monto'] ?? null,
            'numero_semanas' => $semanas,
            'pago_semanal' => round($total / $semanas, 2),
            'fecha_acuerdo' => date('Y-m-d'),
            'usuario_alta' => (int) $contexto['actor_id'],
            'tipo_calendario' => 'semanal',
            'base_calculo' => $oferta['base_calculo'] ?? null,
            'id_peticion_reactivacion' => $oferta['id_peticion_reactivacion'] ?? null,
            'id_convenio_origen' => $oferta['id_convenio_origen'] ?? null,
            'reactivacion_numero' => $oferta['reactivacion_numero'] ?? null,
            'id_celula' => (int) ($asignacionConvenio['id_celula'] ?? 0) ?: null,
        ];
        $guardado = $this->llamar('convenio_guardar', $datos);
        if (empty($guardado['success'])) {
            throw new \RuntimeException($this->mensajeResultado($guardado));
        }
        $idConvenio = (int) (($guardado['datos']['id_convenio'] ?? 0));
        return $this->respuesta(
            'Convenio creado correctamente para el crédito ' . $idCredito
            . ($idConvenio > 0 ? ' con folio interno ' . $idConvenio : '')
            . '. Total: $' . $this->dinero($total) . ' en ' . $semanas . ' semanas.',
            'agente_ejecutado'
        ) + ['ejecucion' => ['accion' => 'convenio_crear', 'id_convenio' => $idConvenio, 'id_credito' => $idCredito]];
    }

    private function ejecutarConvenioDesdeDocumento(array $payload, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['convenio'])) {
            throw new \RuntimeException('Tu perfil ya no tiene los permisos necesarios para crear convenios.');
        }
        $idCredito = (int) ($payload['id_credito'] ?? 0);
        $token = trim((string) ($payload['archivo_token'] ?? ''));
        $hashEsperado = trim((string) ($payload['archivo_hash'] ?? ''));
        if ($idCredito <= 0 || $token === '' || $hashEsperado === '') {
            throw new \RuntimeException('La propuesta del convenio con PDF está incompleta. Vuelve a prepararla antes de confirmar.');
        }

        $adjuntos = new LeonidasAttachmentService();
        $meta = $adjuntos->metadata($token, (int) ($contexto['actor_id'] ?? 0));
        if (!hash_equals($hashEsperado, (string) ($meta['hash'] ?? ''))
            || strtolower((string) ($meta['extension'] ?? '')) !== 'pdf') {
            throw new \RuntimeException('El PDF cambió o ya no es válido después de la vista previa. No se creó ningún convenio.');
        }

        $lectura = (new LeonidasConvenioDocumentService())->analizarAdjunto($token, (int) ($contexto['actor_id'] ?? 0));
        if (empty($lectura['valido'])) {
            throw new \RuntimeException('El PDF ya no pasa la lectura requerida: ' . $this->erroresLecturaConvenio($lectura));
        }
        $documento = is_array($lectura['datos'] ?? null) ? $lectura['datos'] : [];
        if ((int) ($documento['id_credito'] ?? 0) !== $idCredito) {
            throw new \RuntimeException('El ID leído del PDF ya no coincide con la propuesta. No se creó ningún convenio.');
        }

        $validacion = $this->validarDatosConvenioDocumento([
            'id_credito' => $idCredito,
            'archivo_token' => $token,
            'archivo_hash' => $hashEsperado,
            'documento' => $documento,
        ]);
        if (empty($validacion['success'])) {
            throw new \RuntimeException((string) ($validacion['mensaje'] ?? 'El convenio dejó de ser válido.'));
        }
        $datosValidados = (array) $validacion['datos'];
        $asignacion = $this->exigirAsignacionConvenio($idCredito);
        $oferta = (array) ($datosValidados['oferta'] ?? []);
        $credito = (array) ($datosValidados['credito'] ?? []);
        $pagos = array_values((array) ($documento['pagos'] ?? []));
        $fechaAcuerdo = trim((string) ($documento['fecha_acuerdo'] ?? ''));
        $fechaObj = \DateTime::createFromFormat('!Y-m-d', $fechaAcuerdo);
        if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fechaAcuerdo || $fechaAcuerdo > date('Y-m-d')) {
            throw new \RuntimeException('La fecha de firma extraída del PDF no es válida para registrar el convenio.');
        }

        $adjunto = $adjuntos->materializar($token, (int) ($contexto['actor_id'] ?? 0), 'convenios');
        $guardado = (array) $this->llamar('convenio_guardar', [
            'id_credito' => $idCredito,
            'id_producto_convenio' => (int) ($oferta['id_producto'] ?? 0),
            'id_producto_convenio_detalle' => (int) ($oferta['id_detalle'] ?? 0),
            'nombre_cliente' => (string) ($credito['Nombre_cliente'] ?? ''),
            'bucket_morosidad_real' => (string) ($credito['Bucket_Morosidad_Real'] ?? ''),
            'dias_mora' => (int) ($credito['Dias_mora'] ?? 0),
            'avance_pago_plazo' => (string) ($credito['Avance_Pago_Plazo'] ?? ''),
            'adeudo_total_original' => round((float) ($documento['adeudo_original'] ?? 0), 2),
            'total_a_pagar' => round((float) ($documento['total_a_pagar'] ?? 0), 2),
            'pago_inicial_monto' => null,
            'numero_semanas' => count($pagos),
            'pago_semanal' => count($pagos) > 0
                ? round((float) ($documento['total_a_pagar'] ?? 0) / count($pagos), 2)
                : 0,
            'fecha_acuerdo' => $fechaAcuerdo,
            'tipo_calendario' => 'libre',
            'fechas_pagos' => json_encode($pagos, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
            'usuario_alta' => (int) ($contexto['actor_id'] ?? 0),
            'pdf_adjunto' => (string) ($adjunto['ruta_publica'] ?? ''),
            'base_calculo' => $oferta['base_calculo'] ?? null,
            'id_celula' => (int) ($asignacion['id_celula'] ?? 0) ?: null,
            'comentario_gestor_inicial' => 'Convenio creado por Leónidas desde PDF adjunto y confirmado por el usuario.',
        ]);
        if (empty($guardado['success'])) {
            throw new \RuntimeException($this->mensajeResultado($guardado));
        }
        $idConvenio = (int) ($guardado['datos']['id_convenio'] ?? 0);
        return $this->respuesta(
            'Convenio creado correctamente para el crédito ' . $idCredito
                . ($idConvenio > 0 ? ' con folio interno ' . $idConvenio : '')
                . '. Se registraron ' . count($pagos) . ' pagos y se conservó el PDF validado como adjunto.',
            'agente_ejecutado'
        ) + ['ejecucion' => [
            'accion' => 'convenio_crear_desde_documento',
            'id_convenio' => $idConvenio,
            'id_credito' => $idCredito,
        ]];
    }

    private function ejecutarMoto(array $payload, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['motos'])) {
            throw new \RuntimeException('Tu perfil ya no tiene permiso para administrar Motos Adjudicadas.');
        }
        $idCredito = (int) ($payload['id_credito'] ?? 0);
        $idPersona = (int) ($payload['id_persona'] ?? 0);
        if ($idCredito <= 0 || $idPersona <= 0) {
            throw new \RuntimeException('La propuesta de asignación está incompleta. Vuelve a prepararla antes de confirmar.');
        }
        $credito = $this->llamar('moto_buscar', $idCredito);
        if (empty($credito['success'])) {
            throw new \RuntimeException($this->mensajeResultado($credito));
        }
        $asignacionActual = is_array($credito['asignacion'] ?? null) ? $credito['asignacion'] : [];
        $idPersonaActual = (int) ($asignacionActual['id_persona'] ?? 0);
        $idAsignacionActual = (int) ($asignacionActual['id'] ?? 0);
        $esperabaReasignacion = !empty($payload['reasignar']);
        $idPersonaAnterior = (int) ($payload['asignacion_anterior_persona'] ?? 0);
        $idAsignacionAnterior = (int) ($payload['asignacion_anterior_id'] ?? 0);
        if ($esperabaReasignacion) {
            $objetivoYaAplicado = $idPersonaActual === $idPersona && $idPersonaActual > 0;
            $coincideVistaPrevia = $idPersonaActual === $idPersonaAnterior
                && ($idAsignacionAnterior <= 0 || $idAsignacionActual === $idAsignacionAnterior);
            if (!$objetivoYaAplicado && !$coincideVistaPrevia) {
                $nombreActual = trim((string) ($asignacionActual['nombre_despacho'] ?? 'ningún responsable'));
                throw new \RuntimeException(
                    'La asignación cambió después de la vista previa. Ahora figura ' . $nombreActual
                    . '. Vuelve a solicitar la reasignación para confirmar con datos actuales.'
                );
            }
        } elseif ($idPersonaActual > 0 && $idPersonaActual !== $idPersona) {
            $nombreActual = trim((string) ($asignacionActual['nombre_despacho'] ?? 'otro responsable'));
            throw new \RuntimeException(
                'El crédito fue asignado a ' . $nombreActual
                . ' mientras esperábamos tu confirmación. Vuelve a solicitarlo para ver la reasignación antes de cambiarla.'
            );
        }
        if (!$this->creditoPermiteAsignacionMoto($credito)) {
            $estatus = $this->estatusCredito($credito);
            throw new \RuntimeException(
                'El crédito cambió de estatus mientras esperábamos tu confirmación. '
                . 'Ahora está como ' . ($estatus !== '' ? $estatus : 'no identificado')
                . ' y ya no permite una asignación; no se realizó el cambio.'
            );
        }
        if (!$this->llamar('moto_responsable_activo', $idPersona)) {
            throw new \RuntimeException('El responsable seleccionado ya no está activo para adjudicación.');
        }

        $responsables = array_values(array_filter(
            $this->responsablesNormalizados(),
            static fn(array $responsable): bool => (int) ($responsable['id_persona'] ?? 0) === $idPersona
        ));
        if (count($responsables) !== 1) {
            throw new \RuntimeException('No pude revalidar de forma única al responsable. No se realizó la asignación.');
        }
        $responsableActual = $responsables[0];
        $numeroEmpleadoActual = trim((string) ($responsableActual['numero_empleado'] ?? ''));
        $externalIdActual = trim((string) ($responsableActual['external_id'] ?? $numeroEmpleadoActual));
        $numeroEmpleadoPropuesto = trim((string) ($payload['numero_empleado'] ?? ''));
        $externalIdPropuesto = trim((string) ($payload['external_id'] ?? ''));
        if (($numeroEmpleadoPropuesto !== '' && $numeroEmpleadoPropuesto !== $numeroEmpleadoActual)
            || ($externalIdPropuesto !== '' && $externalIdPropuesto !== $externalIdActual)) {
            throw new \RuntimeException(
                'Los identificadores del responsable cambiaron desde la vista previa. '
                . 'Actualiza la solicitud antes de confirmar; no se realizó la asignación.'
            );
        }

        $resultado = $this->llamar('moto_asignar', $idPersona, $idCredito, (int) $contexto['actor_id']);
        if (empty($resultado['success']) && empty($resultado['partial'])) {
            throw new \RuntimeException($this->mensajeResultado($resultado));
        }

        $responsable = trim((string) ($responsableActual['nombre'] ?? $payload['responsable'] ?? 'el responsable seleccionado'));
        $cliente = trim((string) ($payload['cliente'] ?? ''));
        if ($cliente === '') {
            $datosCredito = is_array($credito['credito'] ?? null) ? $credito['credito'] : [];
            $cliente = trim((string) ($datosCredito['nombre_cliente'] ?? 'cliente no identificado'));
        }

        if (!empty($resultado['partial'])) {
            return $this->respuesta(
                'La asignación del crédito ' . $idCredito . ' a ' . $responsable
                . ' quedó activa en Sparta, pero no pude completar o verificar Motos Adjudicadas Legacy. '
                . 'Detalle: ' . $this->mensajeResultado($resultado),
                'agente_ejecucion_parcial'
            ) + ['ejecucion' => [
                'accion' => 'moto_asignar',
                'id_credito' => $idCredito,
                'id_persona' => $idPersona,
                'sparta_verificado' => true,
                'legacy_verificado' => false,
            ]];
        }

        $legacy = is_array($resultado['legacy'] ?? null) ? $resultado['legacy'] : [];
        $verificacion = is_array($legacy['verificacion'] ?? null) ? $legacy['verificacion'] : [];
        $taskId = (int) ($verificacion['task_id'] ?? $legacy['task_id'] ?? 0);
        $legacyVerificado = !empty($verificacion['success'])
            && !empty($verificacion['responsable_correcto'])
            && !empty($verificacion['asignacion_activa'])
            && !empty($verificacion['asignacion_exclusiva'])
            && !empty($verificacion['cliente_correcto'])
            && $taskId > 0;
        if (!$legacyVerificado) {
            return $this->respuesta(
                'La asignación del crédito ' . $idCredito . ' a ' . $responsable
                . ' quedó activa en Sparta, pero la verificación final de Legacy quedó incompleta. '
                . 'No afirmaré que la tarea o el responsable quedaron vinculados hasta poder comprobarlo.',
                'agente_ejecucion_parcial'
            ) + ['ejecucion' => [
                'accion' => 'moto_asignar',
                'id_credito' => $idCredito,
                'id_persona' => $idPersona,
                'sparta_verificado' => true,
                'legacy_verificado' => false,
            ]];
        }

        $clienteLegacy = trim((string) ($verificacion['client_name'] ?? ''));
        if ($clienteLegacy !== '') {
            $cliente = $clienteLegacy;
        }
        $responsableLegacy = trim((string) ($verificacion['responsable'] ?? ''));
        $externalId = trim((string) ($verificacion['external_id'] ?? $externalIdActual));
        $legacyUserId = (int) ($verificacion['legacy_user_id'] ?? 0);
        $campania = trim((string) ($verificacion['campaign_name'] ?? ''));
        return $this->respuesta(
            'Revisé el crédito ' . $idCredito . ': ya quedó asignado correctamente a **' . $responsable . '**.'
            . "\nCliente: " . $cliente
            . "\nEmpleado: " . ($numeroEmpleadoActual !== '' ? $numeroEmpleadoActual : ($externalId !== '' ? $externalId : 'sin dato'))
            . "\nUsuario Legacy: " . ($legacyUserId > 0 ? $legacyUserId : 'no identificado')
            . "\nCampaña vigente: " . ($campania !== '' ? $campania : 'no identificada')
            . "\nTarea vigente: " . $taskId
            . "\nLa asignación activa también existe en task_user_assignments."
            . ($responsableLegacy !== '' && $responsableLegacy !== $responsable
                ? "\nResponsable registrado en Legacy: " . $responsableLegacy . '.'
                : ''),
            'agente_ejecutado'
        ) + ['ejecucion' => [
            'accion' => 'moto_asignar',
            'id_credito' => $idCredito,
            'id_persona' => $idPersona,
            'task_id' => $taskId,
            'sparta_verificado' => true,
            'legacy_verificado' => true,
        ]];
    }

    private function resolverDiagnosticoTareaMovil(string $mensaje, array $contexto): array
    {
        $idCredito = $this->extraerEntero($mensaje);
        if ($idCredito <= 0) {
            return $this->respuesta(
                'Indica el ID del credito para revisar su tarea de dictaminacion en MaxikashApp.',
                'agente_pregunta'
            );
        }

        $tarea = $this->buscarTareaMovil($idCredito);
        if ($tarea === null) {
            return $this->respuesta(
                'No encontre una tarea Legacy para el credito ' . $idCredito
                . '. No puedo reactivarla ni afirmar que esta asignado sin una tarea existente.',
                'agente_diagnostico'
            );
        }

        $gestor = trim((string) ($tarea['gestor_nombre'] ?? ''));
        $gestor = $gestor !== '' ? $gestor : 'sin gestor vigente';
        $asignacionActiva = (int) ($tarea['asignacion_activa'] ?? 0) === 1;
        $usuarioActivo = empty($tarea['gestor_deleted_at']);

        if ((int) ($tarea['current_user_id'] ?? 0) <= 0 || !$asignacionActiva || !$usuarioActivo) {
            return $this->respuesta(
                'La tarea ' . (int) $tarea['task_id'] . ' del credito ' . $idCredito
                . ' no esta lista para mostrarse en MaxikashApp. '
                . 'Gestor: ' . $gestor . '. '
                . 'Asignacion activa: ' . ($asignacionActiva ? 'si' : 'no') . '. '
                . 'Usuario Legacy activo: ' . ($usuarioActivo ? 'si' : 'no') . '. '
                . 'No se realizo ningun cambio.',
                'agente_diagnostico'
            );
        }

        $tareaEliminada = !empty($tarea['task_deleted_at']);
        $campanaEliminada = !empty($tarea['campaign_deleted_at']);
        if (!$tareaEliminada && !$campanaEliminada) {
            return $this->respuesta(
                'La tarea ' . (int) $tarea['task_id'] . ' del credito ' . $idCredito
                . ' ya esta activa para ' . $gestor . ' en la campana '
                . (string) ($tarea['campaign_name'] ?? 'vigente') . '. '
                . 'Si aun no aparece en MaxikashApp, actualiza la lista o vuelve a iniciar sesion; '
                . 'el siguiente paso es validar la respuesta de la API movil.',
                'agente_diagnostico'
            );
        }

        $causas = [];
        if ($campanaEliminada) {
            $causas[] = 'la campana ' . (int) $tarea['campaign_id'] . ' fue eliminada logicamente el '
                . (string) $tarea['campaign_deleted_at'];
        }
        if ($tareaEliminada) {
            $causas[] = 'la tarea ' . (int) $tarea['task_id'] . ' fue eliminada logicamente el '
                . (string) $tarea['task_deleted_at'];
        }
        $detalleCausa = implode(' y ', $causas);

        if (empty($contexto['permisos_agente']['asignaciones_movil'])) {
            return $this->respuesta(
                'Encontre la causa: ' . $detalleCausa
                . ', por eso MaxikashApp no la muestra aunque siga asignada a ' . $gestor . '. '
                . 'Tu perfil no tiene el permiso Asignacion de Creditos para reactivarla.',
                'agente_diagnostico'
            );
        }

        return [
            'mensaje' => 'Encontre la causa: ' . $detalleCausa
                . '. Por eso no aparece para dictaminar en MaxikashApp, aunque conserva la asignacion a '
                . $gestor . '. Preparare la reactivacion; al confirmar volvere a validar tarea, gestor y asignacion activa.',
            'tipo' => 'agente_propuesta',
            'propuesta_especificacion' => [
                'accion' => 'cartera_reactivar_tarea_movil',
                'resumen' => 'reactivar la tarea ' . (int) $tarea['task_id'] . ' del credito ' . $idCredito
                    . ' para ' . $gestor . ' en MaxikashApp',
                'payload' => [
                    'task_id' => (int) $tarea['task_id'],
                    'id_credito' => $idCredito,
                    'legacy_user_id' => (int) $tarea['current_user_id'],
                    'gestor' => $gestor,
                    'deleted_at_esperado' => (string) $tarea['task_deleted_at'],
                    'campaign_id' => (int) $tarea['campaign_id'],
                    'campaign_deleted_at_esperado' => (string) $tarea['campaign_deleted_at'],
                ],
            ],
        ];
    }

    private function ejecutarReactivacionTareaMovil(array $payload, array $contexto): array
    {
        if (empty($contexto['permisos_agente']['asignaciones_movil'])) {
            throw new \RuntimeException('Tu perfil ya no tiene permiso de Asignacion de Creditos para reactivar tareas moviles.');
        }

        $idCredito = (int) ($payload['id_credito'] ?? 0);
        $taskId = (int) ($payload['task_id'] ?? 0);
        $legacyUserId = (int) ($payload['legacy_user_id'] ?? 0);
        $campaignId = (int) ($payload['campaign_id'] ?? 0);
        if ($idCredito <= 0 || $taskId <= 0 || $legacyUserId <= 0 || $campaignId <= 0) {
            throw new \RuntimeException('La propuesta de reactivacion esta incompleta. Vuelve a revisar el credito antes de confirmar.');
        }

        $tarea = $this->buscarTareaMovil($idCredito);
        if ($tarea === null || (int) $tarea['task_id'] !== $taskId || (int) $tarea['campaign_id'] !== $campaignId) {
            throw new \RuntimeException('La tarea del credito cambio desde la vista previa. No se realizo ningun cambio.');
        }
        if ((int) ($tarea['current_user_id'] ?? 0) !== $legacyUserId
            || (int) ($tarea['asignacion_activa'] ?? 0) !== 1
            || !empty($tarea['gestor_deleted_at'])) {
            throw new \RuntimeException('La asignacion o el gestor cambiaron desde la vista previa. No se realizo ningun cambio.');
        }

        $seReactivo = !empty($tarea['task_deleted_at']);
        $campanaReactivada = !empty($tarea['campaign_deleted_at']);
        $db = new \Core\DatabaseLegacy();
        if ($campanaReactivada) {
            $actualizadas = $db->CRUD(
                'UPDATE campaigns
                 SET deleted_at = NULL, updated_at = NOW()
                 WHERE id = :campaign_id
                   AND deleted_at IS NOT NULL',
                ['campaign_id' => $campaignId]
            );
            if ($actualizadas !== 1) {
                throw new \RuntimeException('La campana no pudo reactivarse porque cambio durante la confirmacion. No se realizo ningun cambio adicional.');
            }
        }
        if ($seReactivo) {
            $actualizadas = $db->CRUD(
                'UPDATE tasks
                 SET deleted_at = NULL, updated_at = NOW()
                 WHERE id = :task_id
                   AND credit_number = :credito
                   AND current_user_id = :usuario
                   AND deleted_at IS NOT NULL',
                ['task_id' => $taskId, 'credito' => (string) $idCredito, 'usuario' => $legacyUserId]
            );
            if ($actualizadas !== 1) {
                throw new \RuntimeException('La tarea no pudo reactivarse porque cambio durante la confirmacion. No se realizo ningun cambio adicional.');
            }
        }

        $verificada = $this->buscarTareaMovil($idCredito);
        if ($verificada === null
            || (int) $verificada['task_id'] !== $taskId
            || !empty($verificada['task_deleted_at'])
            || !empty($verificada['campaign_deleted_at'])
            || (int) ($verificada['asignacion_activa'] ?? 0) !== 1) {
            throw new \RuntimeException('La reactivacion no pudo verificarse completamente. Revisa la tarea Legacy antes de informar que esta disponible.');
        }

        $gestor = trim((string) ($verificada['gestor_nombre'] ?? $payload['gestor'] ?? 'el gestor'));
        return $this->respuesta(
            ($seReactivo || $campanaReactivada)
                ? 'Listo. Reactive ' . ($campanaReactivada ? 'la campana y ' : '') . ($seReactivo ? 'la tarea ' . $taskId : 'la campana')
                    . ' del credito ' . $idCredito . ' para ' . $gestor
                    . '. La tarea, el gestor y la asignacion activa fueron verificados. En MaxikashApp debe aparecer tras actualizar la lista o volver a iniciar sesion.'
                : 'La tarea ' . $taskId . ' del credito ' . $idCredito . ' ya estaba activa para ' . $gestor
                    . '. Verifique tarea, gestor y asignacion activa sin modificar datos. Si aun no aparece en MaxikashApp, hay que revisar la respuesta de la API movil.',
            'agente_ejecutado'
        ) + ['ejecucion' => [
            'accion' => 'cartera_reactivar_tarea_movil',
            'id_credito' => $idCredito,
            'task_id' => $taskId,
            'campaign_id' => $campaignId,
            'legacy_user_id' => $legacyUserId,
            'legacy_verificado' => true,
        ]];
    }

    private function buscarTareaMovil(int $idCredito): ?array
    {
        $db = new \Core\DatabaseLegacy();
        return $db->queryOne(
            'SELECT t.id AS task_id, t.credit_number, t.current_user_id, t.status,
                    t.deleted_at AS task_deleted_at, t.updated_at AS task_updated_at,
                    c.id AS campaign_id, c.name AS campaign_name, c.deleted_at AS campaign_deleted_at,
                    c.start_date, c.end_date,
                    u.name AS gestor_nombre, u.deleted_at AS gestor_deleted_at,
                    EXISTS(
                        SELECT 1 FROM task_user_assignments a
                        WHERE a.task_id = t.id
                          AND a.user_id = t.current_user_id
                          AND a.unassigned_at IS NULL
                    ) AS asignacion_activa
             FROM tasks t
             INNER JOIN campaigns c ON c.id = t.campaign_id
             LEFT JOIN users u ON u.id = t.current_user_id
             WHERE CAST(t.credit_number AS CHAR) = :credito
             ORDER BY
                CASE WHEN c.start_date <= CURDATE() AND c.end_date >= CURDATE() THEN 0 ELSE 1 END,
                c.end_date DESC, t.id DESC
             LIMIT 1',
            ['credito' => (string) $idCredito]
        );
    }

    private function responsablesNormalizados(): array
    {
        $salida = [];
        foreach ((array) $this->llamar('moto_responsables') as $responsable) {
            $id = (int) ($responsable['id_persona'] ?? 0);
            $nombre = trim((string) ($responsable['nombre_completo'] ?? ''));
            if ($id > 0 && $nombre !== '') {
                $numeroEmpleado = trim((string) ($responsable['numero_empleado'] ?? ''));
                $salida[] = [
                    'id_persona' => $id,
                    'nombre' => $nombre,
                    'puesto' => trim((string) ($responsable['puesto'] ?? '')),
                    'numero_empleado' => $numeroEmpleado,
                    'external_id' => $numeroEmpleado,
                    'codigo_contpac' => trim((string) ($responsable['codigo_contpac'] ?? '')),
                ];
            }
        }
        return $salida;
    }

    private function resolverResponsable(string $mensaje, string $normalizado, array $responsables): array
    {
        if (preg_match('/^\s*(\d+)\s*$/', $mensaje, $m)) {
            $indice = (int) $m[1] - 1;
            return isset($responsables[$indice]) ? [$responsables[$indice]] : [];
        }
        $busqueda = $this->normalizar($normalizado);
        return array_values(array_filter($responsables, function (array $responsable) use ($busqueda): bool {
            $nombre = $this->normalizar((string) $responsable['nombre']);
            return $busqueda === $nombre || str_contains($nombre, $busqueda) || str_contains($busqueda, $nombre);
        }));
    }

    private function creditoPermiteAsignacionMoto(array $resultado): bool
    {
        $estatus = $this->normalizar($this->estatusCredito($resultado));
        foreach (['liquidado', 'liquidada', 'saldado', 'saldada', 'cerrado', 'cerrada'] as $terminal) {
            if ($estatus !== '' && str_contains($estatus, $terminal)) {
                return false;
            }
        }
        return true;
    }

    private function estatusCredito(array $resultado): string
    {
        $credito = is_array($resultado['credito'] ?? null) ? $resultado['credito'] : [];
        return trim((string) ($resultado['status_credito'] ?? $credito['status_credito'] ?? ''));
    }

    private function tareaActual(int $actorId): ?array
    {
        $principal = is_array($_SESSION[self::TASK_KEY] ?? null) ? $_SESSION[self::TASK_KEY] : null;
        $respaldoConvenio = is_array($_SESSION[self::CONVENIO_ASSIGNMENT_KEY] ?? null)
            ? $_SESSION[self::CONVENIO_ASSIGNMENT_KEY]
            : null;

        foreach ([$principal, $respaldoConvenio] as $tarea) {
            if (!$tarea
                || (int) ($tarea['actor_id'] ?? 0) !== $actorId
                || (int) ($tarea['expira_en'] ?? 0) < time()) {
                continue;
            }
            if ($tarea === $respaldoConvenio && $principal !== $respaldoConvenio) {
                $_SESSION[self::TASK_KEY] = $tarea;
            }
            return $tarea;
        }

        $this->limpiarTarea();
        return null;
    }

    private function guardarTarea(string $tipo, string $paso, array $datos, array $contexto): void
    {
        $tarea = [
            'actor_id' => (int) ($contexto['actor_id'] ?? 0),
            'tipo' => $tipo,
            'paso' => $paso,
            'datos' => $datos,
            'expira_en' => time() + self::TASK_TTL,
        ];
        $_SESSION[self::TASK_KEY] = $tarea;

        if (in_array($tipo, ['convenio', 'convenio_excepcion', 'convenio_asignacion'], true)
            && str_starts_with($paso, 'asignacion_')) {
            $_SESSION[self::CONVENIO_ASSIGNMENT_KEY] = $tarea;
        } else {
            unset($_SESSION[self::CONVENIO_ASSIGNMENT_KEY]);
        }
    }

    private function solicitaConvenio(string $mensaje): bool
    {
        if ($this->solicitaAsignarCreditoConvenio($mensaje)
            || preg_match('/\bno\s+(?:quiero|necesito|deseo)?\s*(?:abrir|crear|hacer|levantar|registrar)\b.*\bconvenio\b/u', $mensaje) === 1) {
            return false;
        }

        return preg_match('/\b(convenio)\b/u', $mensaje) === 1
            && preg_match('/\b(crear|crea|hacer|haz|levantar|levanta|registrar|registra|abrir|abre|quiero|necesito)\b/u', $mensaje) === 1;
    }

    private function solicitaConvenioDesdeDocumento(string $mensaje, array $contexto): bool
    {
        return trim((string) ($contexto['archivo_token'] ?? '')) !== ''
            && $this->solicitaConvenio($mensaje);
    }

    private function solicitaAsignarCreditoConvenio(string $mensaje): bool
    {
        return preg_match('/\bconvenios?\b/u', $mensaje) === 1
            && preg_match(
                '/\b(?:(?:asign|asgin)(?:ar(?:lo|la)?|a(?:lo|la|me)?)|reasign(?:ar(?:lo|la)?|a(?:lo|la)?))\b/u',
                $mensaje
            ) === 1;
    }

    private function solicitaConvenioExcepcion(string $mensaje): bool
    {
        if (preg_match('/\bno\s+(?:quiero|necesito|deseo)?\s*(?:abrir|crear|hacer|registrar)\b.*\bconvenio\b/u', $mensaje) === 1) {
            return false;
        }

        $pagoRegistrado = preg_match('/\b(?:pago|abono)\b.{0,80}\b(?:realizado|aplicado|efectuado)\b/u', $mensaje) === 1;
        $pagoCapital = preg_match('/\b(?:pago|abono)\s+(?:a\s+)?capital\b/u', $mensaje) === 1;

        return preg_match('/\bconvenio\b/u', $mensaje) === 1
            && preg_match('/\b(crear|crea|hacer|haz|registrar|registra|abrir|abre|quiero|necesito)\b/u', $mensaje) === 1
            && (
                preg_match('/\bexcepcion(?:al)?\b/u', $mensaje) === 1
                || preg_match('/\bpago\s+mixto\b/u', $mensaje) === 1
                || preg_match('/\b(descartar|descarta|ignorar|ignora|omitir|omite|sin aplicar)\b.*\b(reglas?|validaciones?)\b/u', $mensaje) === 1
                || $pagoCapital
                || $pagoRegistrado
            );
    }

    private function solicitaReactivarConvenioCancelado(string $mensaje): bool
    {
        return preg_match('/\b(reactivar|reactiva|reabrir|reabre|activar|activa)\b/u', $mensaje) === 1
            && preg_match('/\bconvenio\b/u', $mensaje) === 1
            && preg_match('/\b(cancelado|cancelada|cancelamiento)\b/u', $mensaje) === 1;
    }

    /** @return array{id_credito?:int,fecha_pago?:string,monto?:float,detalle?:string} */
    private function extraerDatosConvenioExcepcion(string $mensaje): array
    {
        $datos = [];
        $credito = $this->extraerCreditoExplicito($mensaje);
        if ($credito > 0) {
            $datos['id_credito'] = $credito;
        }

        $meses = [
            'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4,
            'mayo' => 5, 'junio' => 6, 'julio' => 7, 'agosto' => 8,
            'septiembre' => 9, 'setiembre' => 9, 'octubre' => 10,
            'noviembre' => 11, 'diciembre' => 12,
        ];
        if (preg_match('/\b(\d{1,2})\s+(?:de\s+)?([a-záéíóú]+)\s+(?:de(?:l)?\s*)?(\d{4})\b/iu', $mensaje, $m)) {
            $mes = $meses[$this->normalizar((string) $m[2])] ?? 0;
            if ($mes > 0 && checkdate($mes, (int) $m[1], (int) $m[3])) {
                $datos['fecha_pago'] = sprintf('%04d-%02d-%02d', (int) $m[3], $mes, (int) $m[1]);
            }
        } elseif (preg_match('/\b(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})\b/', $mensaje, $m)) {
            if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                $datos['fecha_pago'] = sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            }
        } elseif (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $mensaje, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                $datos['fecha_pago'] = (string) $m[0];
            }
        }

        if (preg_match('/\b(?:el\s+)?(?:pago|monto|importe)\s*(?:unico|total)?\s*(?:es\s+de|fue\s+de|fue\s+por|de|por|:)?\s*\$?\s*([0-9][0-9.,]*)\b/iu', $mensaje, $m)) {
            $monto = $this->normalizarMonto((string) $m[1]);
            if ($monto > 0) {
                $datos['monto'] = $monto;
            }
        }

        if (preg_match('/\bpago\s+especial\b/iu', $mensaje) === 1) {
            $datos['detalle'] = 'Pago especial';
        } elseif (preg_match('/\b(?:pago|abono)\s+(?:a\s+)?capital\b/iu', $mensaje) === 1) {
            $datos['detalle'] = 'Pago a capital';
        } elseif (preg_match('/\b(?:detalle|concepto)\s*(?:es|:|-)?\s*([^\n.]{2,160})/iu', $mensaje, $m) === 1) {
            $detalle = $this->limpiarDetalleConvenioExcepcion((string) $m[1]);
            if ($detalle !== '') {
                $datos['detalle'] = $detalle;
            }
        }

        return $datos;
    }

    private function limpiarDetalleConvenioExcepcion(string $detalle): string
    {
        $detalle = preg_replace('/\s+/u', ' ', trim($detalle)) ?? '';
        return mb_substr($detalle, 0, 160);
    }

    private function normalizarMonto(string $valor): float
    {
        $valor = trim(str_replace(['$', ' '], '', $valor));
        if (str_contains($valor, ',') && str_contains($valor, '.')) {
            if (strrpos($valor, ',') > strrpos($valor, '.')) {
                $valor = str_replace('.', '', $valor);
                $valor = str_replace(',', '.', $valor);
            } else {
                $valor = str_replace(',', '', $valor);
            }
        } elseif (substr_count($valor, ',') === 1 && preg_match('/,\d{1,2}$/', $valor)) {
            $valor = str_replace(',', '.', $valor);
        } else {
            $valor = str_replace(',', '', $valor);
        }
        return is_numeric($valor) ? round((float) $valor, 2) : 0.0;
    }

    private function extraerCreditoExplicito(string $mensaje): int
    {
        return preg_match('/\bcredito(?:\s+(?:numero|no\.?|id))?\s*(?:es|:|#|-)?\s*(\d{3,})\b/iu', $this->normalizar($mensaje), $m)
            ? (int) $m[1]
            : 0;
    }

    /** @return string[] */
    private function faltantesConvenioExcepcion(array $datos): array
    {
        $faltantes = [];
        if ((int) ($datos['id_credito'] ?? 0) <= 0) $faltantes[] = 'el número de crédito';
        if (trim((string) ($datos['fecha_pago'] ?? '')) === '') $faltantes[] = 'la fecha del pago';
        if ((float) ($datos['monto'] ?? 0) <= 0) $faltantes[] = 'el monto del pago';
        return $faltantes;
    }

    private function fechaHumana(string $fecha): string
    {
        $objeto = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        return $objeto ? $objeto->format('d/m/Y') : $fecha;
    }

    private function solicitaMoto(string $mensaje): bool
    {
        $tieneAccion = preg_match('/\b(asignar|asigna|adjudicar|adjudica|quiero|necesito)\b/u', $mensaje) === 1;
        $tieneContexto = preg_match('/\b(moto|motos|adjudicacion|adjudicar)\b/u', $mensaje) === 1;
        $tieneCredito = preg_match('/\b(?:credito|id)\b\s*[:#>\-]?\s*\d{4,}\b/u', $mensaje) === 1;
        $tieneGestor = preg_match('/\b(gestor|responsable|usuario)\b/u', $mensaje) === 1;

        return $tieneAccion && ($tieneContexto || ($tieneCredito && $tieneGestor));
    }

    private function solicitaDictamenMoto(string $mensaje): bool
    {
        return preg_match('/\b\d{4,}\b/', $mensaje) === 1
            && preg_match('/\b(dictamen|dictaminar|desbloquear|desbloquea|desbloquee|desbloqueo|bloqueo|validacion s2|componentes)\b/u', $mensaje) === 1;
    }

    private function accionDictamenMoto(string $mensaje): string
    {
        $destructiva = preg_match('/\b(componente|componentes|limpiar|limpieza|borrar|eliminar)\b/u', $mensaje) === 1
            && preg_match('/\b(desbloquear|desbloquea|desbloquee|desbloqueo|limpiar|limpia|limpieza|borrar|borra|eliminar|elimina)\b/u', $mensaje) === 1;
        if ($destructiva) {
            return 'desbloquear_componentes';
        }

        if (preg_match('/\bs2\b/u', $mensaje) === 1
            && preg_match('/\b(desbloquear|desbloquea|desbloquee|desbloqueo|liberar|libera|autorizar|autoriza|continuar|continua)\b/u', $mensaje) === 1) {
            return 'desbloquear_s2';
        }

        return 'diagnosticar';
    }

    private function extraerCredito(string $mensaje): int
    {
        return preg_match('/\b(\d{4,})\b/', $mensaje, $m) ? (int) $m[1] : 0;
    }

    private function solicitaDiagnosticoTareaMovil(string $mensaje): bool
    {
        $incluyeCredito = preg_match('/\b\d{4,}\b/', $mensaje) === 1;
        $incluyeContextoMovil = preg_match(
            '/\b(maxikashapp|app movil|movil|dictaminar|no aparece|no aparec|no sale|no lo ven|no lo ve)\b/u',
            $mensaje
        ) === 1;
        $incluyeAccion = preg_match('/\b(revisar|revisa|validar|valida|verificar|verifica|reactivar|reactiva|asignad|tarea)\b/u', $mensaje) === 1;

        return $incluyeCredito && $incluyeContextoMovil && $incluyeAccion;
    }

    private function extraerEntero(string $mensaje): int
    {
        return preg_match('/\b(\d+)\b/', $mensaje, $m) ? (int) $m[1] : 0;
    }

    private function respuesta(string $mensaje, string $tipo): array
    {
        return ['mensaje' => $mensaje, 'tipo' => $tipo];
    }

    private function llamar(string $adaptador, ...$argumentos)
    {
        return ($this->adapters[$adaptador])(...$argumentos);
    }

    private function mensajeResultado(array $resultado): string
    {
        return trim((string) ($resultado['mensaje'] ?? $resultado['message'] ?? $resultado['error'] ?? 'La operación no pudo completarse.'));
    }

    private function dinero(float $valor): string
    {
        return number_format($valor, 2, '.', ',');
    }

    private function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 2, '.', ''), '0'), '.');
    }

    private function normalizar(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $texto = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n',
        ]);
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        return preg_replace('/\s+/', ' ', $ascii !== false ? $ascii : $texto) ?? $texto;
    }
}
