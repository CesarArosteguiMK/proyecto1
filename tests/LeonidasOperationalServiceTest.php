<?php

require_once dirname(__DIR__) . '/backend/services/LeonidasAttachmentService.php';
require_once dirname(__DIR__) . '/backend/services/LeonidasOperationStore.php';
require_once dirname(__DIR__) . '/backend/services/LeonidasFinancialWorkflowService.php';
require_once dirname(__DIR__) . '/backend/services/LeonidasTrackingEvidenceService.php';
require_once dirname(__DIR__) . '/backend/services/LeonidasOperationalService.php';

use Services\LeonidasOperationalService;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function opAssert(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

final class LeonidasOperationStoreFake
{
    public array $ejecuciones = [];
    public array $autorizaciones = [];
    private int $secuencia = 1;

    public function buscarEjecucion(string $key): ?array
    {
        return $this->ejecuciones[$key] ?? null;
    }

    public function iniciar(string $key, string $accion, int $actor, string $hash): array
    {
        if (isset($this->ejecuciones[$key])) {
            return ['nueva' => false, 'ejecucion' => $this->ejecuciones[$key]];
        }
        $this->ejecuciones[$key] = ['accion' => $accion, 'actor_id' => $actor, 'estado' => 'ejecutando'];
        return ['nueva' => true, 'ejecucion' => $this->ejecuciones[$key]];
    }

    public function completar(string $key, array $comprobante): void
    {
        $this->ejecuciones[$key] = [
            'estado' => 'verificada',
            'comprobante' => $comprobante,
        ];
    }

    public function fallar(string $key, string $mensaje): void
    {
        $this->ejecuciones[$key] = ['estado' => 'fallida', 'error' => $mensaje];
    }

    public function crearAutorizacion(string $accion, array $payload, int $actor, string $resumen): array
    {
        $codigo = 'LEO-' . str_pad((string) $this->secuencia++, 10, 'A', STR_PAD_LEFT);
        $this->autorizaciones[$codigo] = [
            'codigo' => $codigo,
            'accion' => $accion,
            'payload' => $payload,
            'resumen' => $resumen,
            'primer_actor_id' => $actor,
            'estado' => 'pendiente',
            'expira_en' => date('Y-m-d H:i:s', time() + 3600),
        ];
        return $this->autorizaciones[$codigo];
    }

    public function obtenerAutorizacion(string $codigo): ?array
    {
        return $this->autorizaciones[$codigo] ?? null;
    }

    public function reclamarAutorizacion(string $codigo, int $actor): array
    {
        $row = $this->autorizaciones[$codigo] ?? null;
        if (!$row || $row['estado'] !== 'pendiente') throw new RuntimeException('No disponible');
        if ((int) $row['primer_actor_id'] === $actor) throw new DomainException('Actor repetido');
        $row['segundo_actor_id'] = $actor;
        $row['estado'] = 'ejecutando';
        $this->autorizaciones[$codigo] = $row;
        return $row;
    }

    public function marcarAutorizacion(string $codigo, string $estado, ?int $actor = null, array $comprobante = []): void
    {
        $this->autorizaciones[$codigo]['estado'] = $estado;
        $this->autorizaciones[$codigo]['segundo_actor_id'] = $actor;
        $this->autorizaciones[$codigo]['comprobante'] = $comprobante;
    }
}

$reflection = new ReflectionClass(LeonidasOperationalService::class);
$method = $reflection->getMethod('definiciones');
$method->setAccessible(true);
$definiciones = $method->invoke(null);

opAssert(count($definiciones) >= 40, 'Deben existir al menos 40 capacidades operativas/consultivas.');

$payloadPara = static function (array $def): array {
    $payload = (array) ($def['defaults'] ?? []);
    foreach ((array) ($def['campos'] ?? []) as $campo => $meta) {
        $tipo = (string) ($meta['tipo'] ?? 'text');
        $payload[$campo] = match ($tipo) {
            'int' => $campo === 'id_celula' ? 1 : 123,
            'decimal' => 1250.50,
            'bool' => true,
            'csv_int' => [11, 12],
            'json' => [['id_credito' => 123, 'estatus_confirmacion_gestor' => 'confirmado']],
            'code' => 'CON-ABC12345',
            'token' => str_repeat('a', 36),
            'moto_documento' => 'factura',
            default => $campo === 'estatus' ? '1' : 'Dato válido',
        };
    }
    return $payload;
};

$ejecutables = LeonidasOperationalService::accionesEjecutables();
opAssert(in_array('ticket_crear', $ejecutables, true), 'Crear ticket debe ser ejecutable.');
opAssert(in_array('condonacion_aprobar', $ejecutables, true), 'Aprobar condonación debe ser ejecutable.');
opAssert(in_array('cierre_enviar_cartera', $ejecutables, true), 'Enviar cierre a Cartera debe ser ejecutable.');
opAssert(in_array(LeonidasOperationalService::APPROVAL_ACTION, $ejecutables, true), 'Debe existir el ejecutor de segunda autorización.');

foreach ($definiciones as $accion => $def) {
    if (!empty($def['consulta'])) continue;
    $store = new LeonidasOperationStoreFake();
    $adapters = [
        'operation_store' => $store,
        'attachment_validate' => static function (): void {},
        $accion . '_inspect' => static fn(): array => ['success' => true, 'message' => 'Estado actual'],
        $accion . '_execute' => static fn(array $payload): array => [
            'success' => true,
            'message' => 'Ejecutado por adaptador oficial',
            'id' => $payload['id_ticket'] ?? $payload['id_credito'] ?? 1,
        ],
        $accion . '_verify' => static fn(): array => ['success' => true, 'message' => 'Verificado en fuente'],
    ];
    $service = new LeonidasOperationalService($adapters);
    $permisos = [(string) $def['permiso'] => true];
    if ($accion === 'moto_adjuntar_documento') {
        $permisos['motos_evidencias'] = true;
        $permisos['motos_recuperacion'] = true;
        $permisos['motos_cartera'] = true;
        $permisos['motos_recepcion'] = true;
        $permisos['motos_operaciones'] = true;
    }
    $contexto1 = ['actor_id' => 10, 'nombre' => 'Primera Persona', 'permisos_agente' => $permisos];
    $payload = $payloadPara($def);
    if ($accion === 'direccion_corregir') $payload['cambios'] = ['estado' => 'PUEBLA'];
    if ($accion === 'almacen_finalizar_revision') $payload['dictamen'] = 'reparada';
    if ($accion === 'tracking_crear_ruta') $payload['tipo_transportista'] = 'interno';
    $respuesta = $service->ejecutar($accion, $payload, $contexto1);

    if (!empty($def['sensible'])) {
        opAssert(($respuesta['tipo'] ?? '') === 'agente_autorizacion_pendiente', "{$accion} debe solicitar segunda autorización.");
        $codigo = (string) ($respuesta['autorizacion']['codigo'] ?? '');
        opAssert($codigo !== '', "{$accion} debe generar código de autorización.");
        $contexto2 = ['actor_id' => 20, 'nombre' => 'Segunda Persona', 'permisos_agente' => $permisos];
        $ejecutada = $service->ejecutar(LeonidasOperationalService::APPROVAL_ACTION, ['codigo' => $codigo], $contexto2);
        opAssert(($ejecutada['tipo'] ?? '') === 'agente_ejecutado', "{$accion} debe ejecutarse con el segundo actor.");
        opAssert((int) ($ejecutada['autorizacion']['primer_actor_id'] ?? 0) === 10, 'Debe conservar el primer actor.');
        opAssert((int) ($ejecutada['autorizacion']['segundo_actor_id'] ?? 0) === 20, 'Debe registrar el segundo actor.');
    } else {
        opAssert(($respuesta['tipo'] ?? '') === 'agente_ejecutado', "{$accion} debe ejecutar y verificar.");
        $duplicada = $service->ejecutar($accion, $payload, $contexto1);
        opAssert(($duplicada['tipo'] ?? '') === 'agente_idempotente', "{$accion} debe bloquear la ejecución duplicada.");
    }
}

unset($_SESSION['leonidas_operational_task']);
$ticketStore = new LeonidasOperationStoreFake();
$ticketService = new LeonidasOperationalService([
    'operation_store' => $ticketStore,
    'attachment_validate' => static function (): void {},
    'ticket_crear_inspect' => static fn(): array => ['success' => true, 'message' => 'Crédito localizado'],
    'ticket_crear_execute' => static fn(): array => ['success' => true, 'message' => 'Ticket creado', 'id_ticket' => 77],
    'ticket_crear_verify' => static fn(): array => ['success' => true, 'message' => 'Ticket localizado'],
]);
$ticketContext = ['actor_id' => 5, 'nombre' => 'Operador', 'permisos_agente' => ['tickets' => true]];
$inicio = $ticketService->resolver('crear ticket', 'crear ticket', $ticketContext);
opAssert(($inicio['campo_pendiente'] ?? '') === 'id_credito', 'Debe recopilar primero el crédito faltante.');
$siguiente = $ticketService->resolver('456', '456', $ticketContext);
opAssert(($siguiente['campo_pendiente'] ?? '') === 'id_tipo_ticket', 'Debe recopilar el tipo de ticket.');
$origen = $ticketService->resolver('2', '2', $ticketContext);
opAssert(($origen['campo_pendiente'] ?? '') === 'id_origen_ticket', 'Debe recopilar el origen del ticket.');
$descripcion = $ticketService->resolver('1', '1', $ticketContext);
opAssert(($descripcion['campo_pendiente'] ?? '') === 'descripcion', 'Debe recopilar la descripción faltante.');
$preview = $ticketService->resolver('Cliente solicita aclaración de saldo', '', $ticketContext);
opAssert(($preview['tipo'] ?? '') === 'agente_vista_previa', 'Debe mostrar vista previa antes de escribir.');
opAssert(($preview['propuesta_especificacion']['accion'] ?? '') === 'ticket_crear', 'La vista previa debe conservar la intención.');

unset($_SESSION['leonidas_operational_task']);
$denegado = $ticketService->resolver(
    'cerrar ticket 99',
    'cerrar ticket 99',
    ['actor_id' => 5, 'nombre' => 'Sin Permiso', 'permisos_agente' => ['tickets' => false]]
);
opAssert(($denegado['tipo'] ?? '') === 'agente_denegado', 'Debe validar permisos antes de preparar una escritura.');

$falloStore = new LeonidasOperationStoreFake();
$falloService = new LeonidasOperationalService([
    'operation_store' => $falloStore,
    'attachment_validate' => static function (): void {},
    'ticket_cerrar_inspect' => static fn(): array => ['success' => true, 'message' => 'Ticket abierto'],
    'ticket_cerrar_execute' => static fn(): array => ['success' => true, 'message' => 'Modelo respondió'],
    'ticket_cerrar_verify' => static fn(): array => ['success' => false, 'message' => 'No coincide'],
]);
$fallo = false;
try {
    $falloService->ejecutar('ticket_cerrar', ['id_ticket' => 99], [
        'actor_id' => 5,
        'nombre' => 'Operador',
        'permisos_agente' => ['tickets' => true],
    ]);
} catch (RuntimeException $e) {
    $fallo = str_contains($e->getMessage(), 'verificación posterior');
}
opAssert($fallo, 'Leonidas no debe afirmar que terminó si falla la verificación posterior.');

// Carga documental de Motos: lenguaje natural, recopilacion de faltantes,
// vista previa, permiso por etapa, confirmacion e idempotencia.
$motoAdapters = [
    'operation_store' => new LeonidasOperationStoreFake(),
    'attachment_validate' => static function (): void {},
    'moto_adjuntar_documento_inspect' => static fn(array $payload): array => [
        'success' => true,
        'message' => 'Operacion y slot localizados',
        'operacion' => [
            'id_operacion' => 901,
            'id_credito' => (int) ($payload['id_credito'] ?? 0),
            'nombre_cliente' => 'Cliente de prueba',
        ],
        'slot_url_actual' => '',
        'snapshot' => str_repeat('d', 64),
        'reemplaza' => false,
    ],
    'moto_adjuntar_documento_execute' => static fn(array $payload): array => [
        'success' => true,
        'message' => 'Documento adjuntado',
        'id_operacion' => (int) ($payload['_id_operacion_esperada'] ?? 0),
        'url' => '/uploads/operaciones/901/doc_factura_prueba.pdf',
        'hash' => str_repeat('b', 64),
    ],
    'moto_adjuntar_documento_verify' => static fn(): array => [
        'success' => true,
        'message' => 'Documento verificado en BD y disco',
    ],
];
$motoContextFactura = [
    'actor_id' => 44,
    'nombre' => 'Operador Recuperacion',
    'archivo_token' => str_repeat('c', 36),
    'permisos_agente' => [
        'motos_documentos' => true,
        'motos_recuperacion' => true,
        'motos_evidencias' => false,
        'motos_cartera' => true,
        'motos_recepcion' => true,
        'motos_operaciones' => false,
    ],
];
unset($_SESSION['leonidas_operational_task']);
$motoService = new LeonidasOperationalService($motoAdapters);
$motoPreview = $motoService->resolver(
    'Leonidas, cargue esta factura al crédito 2032447',
    '',
    $motoContextFactura
);
opAssert(($motoPreview['tipo'] ?? '') === 'agente_vista_previa', 'Factura por credito debe generar vista previa.');
opAssert(
    ($motoPreview['propuesta_especificacion']['accion'] ?? '') === 'moto_adjuntar_documento',
    'La factura debe usar el ejecutor documental de Motos.'
);
$motoPayload = (array) ($motoPreview['propuesta_especificacion']['payload'] ?? []);
opAssert((int) ($motoPayload['id_credito'] ?? 0) === 2032447, 'Debe extraer el ID de credito.');
opAssert(($motoPayload['tipo_documento'] ?? '') === 'factura', 'Debe reconocer factura.');
opAssert((int) ($motoPayload['_id_operacion_esperada'] ?? 0) === 901, 'Debe congelar la operacion de la vista previa.');
opAssert(($motoPayload['_documento_snapshot_esperado'] ?? '') === str_repeat('d', 64), 'Debe congelar el estado completo del documento.');
$motoEjecutado = $motoService->ejecutar('moto_adjuntar_documento', $motoPayload, $motoContextFactura);
opAssert(($motoEjecutado['tipo'] ?? '') === 'agente_ejecutado', 'La confirmacion debe ejecutar y verificar la carga.');
$motoDuplicado = $motoService->ejecutar('moto_adjuntar_documento', $motoPayload, $motoContextFactura);
opAssert(($motoDuplicado['tipo'] ?? '') === 'agente_idempotente', 'Una confirmacion repetida no debe duplicar la carga.');

unset($_SESSION['leonidas_operational_task']);
$sinArchivo = (new LeonidasOperationalService($motoAdapters))->resolver(
    'Carga esta factura al ID de crédito 2032447',
    '',
    array_replace($motoContextFactura, ['archivo_token' => ''])
);
opAssert(($sinArchivo['tipo'] ?? '') === 'agente_adjunto_requerido', 'Factura sin adjunto debe solicitar el archivo.');

unset($_SESSION['leonidas_operational_task']);
$genericoService = new LeonidasOperationalService($motoAdapters);
$tipoFaltante = $genericoService->resolver(
    'Carga este documento al ID 2032447',
    '',
    $motoContextFactura
);
opAssert(($tipoFaltante['campo_pendiente'] ?? '') === 'tipo_documento', 'Un documento generico debe preguntar el tipo.');
$tipoCompletado = $genericoService->resolver(
    'cierre S2',
    '',
    $motoContextFactura
);
opAssert(($tipoCompletado['tipo'] ?? '') === 'agente_vista_previa', 'La respuesta con el tipo debe completar la tarea.');
opAssert(
    ($tipoCompletado['propuesta_especificacion']['payload']['tipo_documento'] ?? '') === 'cierre_s2',
    'Debe normalizar cierre S2 al tipo canonico.'
);

unset($_SESSION['leonidas_operational_task']);
$repuveContext = $motoContextFactura;
$repuveContext['permisos_agente']['motos_recuperacion'] = false;
$repuveContext['permisos_agente']['motos_evidencias'] = true;
$repuvePreview = (new LeonidasOperationalService($motoAdapters))->resolver(
    'Subele este REPUVE al ID de credito 2032447',
    '',
    $repuveContext
);
opAssert(($repuvePreview['tipo'] ?? '') === 'agente_vista_previa', 'REPUVE debe aceptar la variante ID de credito.');
opAssert(
    ($repuvePreview['propuesta_especificacion']['payload']['tipo_documento'] ?? '') === 'repuve',
    'Debe reconocer REPUVE.'
);

unset($_SESSION['leonidas_operational_task']);
$repuveSinPermisoContext = $motoContextFactura;
$repuveSinPermisoContext['permisos_agente']['motos_recuperacion'] = false;
$repuveSinPermisoContext['permisos_agente']['motos_evidencias'] = false;
$repuveSinPermisoContext['permisos_agente']['motos_operaciones'] = false;
$repuveSinPermiso = (new LeonidasOperationalService($motoAdapters))->resolver(
    'Carga este REPUVE al credito 2032447',
    '',
    $repuveSinPermisoContext
);
opAssert(($repuveSinPermiso['tipo'] ?? '') === 'agente_error', 'REPUVE debe requerir acceso a Operaciones, Evidencias o Recuperacion.');

$extractor = (new ReflectionClass(LeonidasOperationalService::class))->getMethod('extraerValoresDirectos');
$direccionIds = $extractor->invoke(
    new LeonidasOperationalService(),
    'registrar direccion ID 55 para el credito 2032447',
    $definiciones['direccion_registrar']
);
opAssert(
    (int) ($direccionIds['id_credito'] ?? 0) === 2032447,
    'El fallback ID de Motos no debe convertir otro ID previo en el credito de acciones existentes.'
);

$sanitizer = (new ReflectionClass(LeonidasOperationalService::class))->getMethod('sanitizarComprobante');
$sanitizado = $sanitizer->invoke(new LeonidasOperationalService(), [
    'archivo_token_factura' => 'secreto',
    'ruta_temporal_archivo' => 'C:/temporal/archivo.pdf',
    'dato_seguro' => 'visible',
]);
opAssert(!isset($sanitizado['archivo_token_factura']), 'El comprobante no debe filtrar tokens con sufijo.');
opAssert(!isset($sanitizado['ruta_temporal_archivo']), 'El comprobante no debe filtrar rutas temporales.');
opAssert(($sanitizado['dato_seguro'] ?? '') === 'visible', 'El sanitizador debe conservar datos no sensibles.');

echo "LeonidasOperationalService: OK (" . count($definiciones) . " capacidades)\n";
