<?php

namespace Models;

use Core\DatabaseReclutamiento;
use Services\ConectFacebookCloudApi;
use Services\ConectMessengerCloudApi;
use Services\ConectWaCloudApi;
use Services\ReclutamientoWhatsappComunicacion;

require_once __DIR__ . '/reclutamiento/AccesoConsulta.php';
require_once __DIR__ . '/reclutamiento/TableroConsulta.php';
require_once __DIR__ . '/reclutamiento/PruebaMasiva.php';
require_once __DIR__ . '/reclutamiento/VacanteRepositorio.php';
require_once __DIR__ . '/reclutamiento/ProspectoRepositorio.php';
require_once __DIR__ . '/reclutamiento/ConversacionRepositorio.php';
require_once __DIR__ . '/reclutamiento/MensajeWhatsappRepositorio.php';
require_once __DIR__ . '/reclutamiento/CampaniaRepositorio.php';
require_once __DIR__ . '/reclutamiento/MetaAdsRepositorio.php';
require_once __DIR__ . '/reclutamiento/PlantillaFlyerRepositorio.php';
require_once __DIR__ . '/reclutamiento/RolRepositorio.php';
require_once __DIR__ . '/ConectWa.php';
require_once __DIR__ . '/ConectMessenger.php';
require_once __DIR__ . '/../services/ConectWaCloudApi.php';
require_once __DIR__ . '/../services/ReclutamientoWhatsappComunicacion.php';
require_once __DIR__ . '/../services/ConectMessengerCloudApi.php';
require_once __DIR__ . '/../services/ConectFacebookCloudApi.php';
require_once __DIR__ . '/../services/MetaMarketingApi.php';

/** Persistencia de las operaciones propias del módulo de Reclutamiento. */
class Reclutamiento
{
    private DatabaseReclutamiento $db;

    public function __construct()
    {
        $this->db = new DatabaseReclutamiento();
    }

    public function acceso(int $personaId): array
    {
        return (new \Models\ReclutamientoData\AccesoConsulta($this->db))->obtener($personaId);
    }

    public function accesoSimulado(): array
    {
        return (new \Models\ReclutamientoData\AccesoConsulta($this->db))->simulacion();
    }

    public function accesoPorRol(int $rolId): array
    {
        return (new \Models\ReclutamientoData\AccesoConsulta($this->db))->porRol($rolId);
    }

    public function baseDatosLocal(): string { return $this->db->nombreBaseDatos(); }

    public function usuariosSimulables(): array
    {
        return (new \Models\ReclutamientoData\AccesoConsulta($this->db))->usuariosSimulables();
    }

    public function rolesSimulables(): array
    {
        return (new \Models\ReclutamientoData\AccesoConsulta($this->db))->rolesSimulables();
    }

    public function tablero(): array
    {
        return (new \Models\ReclutamientoData\TableroConsulta($this->db))->obtener();
    }

    /** Obtiene o registra la ubicación independiente elegida para una vacante. */
    private function vacantes(): \Models\ReclutamientoData\VacanteRepositorio
    {
        return new \Models\ReclutamientoData\VacanteRepositorio($this->db);
    }

    public function crearVacante(array $data, int $personaId): int
    {
        return $this->vacantes()->crearVacante($data, $personaId);
    }

    public function catalogoPuestoEsCobranza(int $catalogoPuestoId): bool
    {
        return $this->vacantes()->catalogoPuestoEsCobranza($catalogoPuestoId);
    }

    public function vacanteEsCobranza(int $vacanteId): bool
    {
        return $this->vacantes()->vacanteEsCobranza($vacanteId);
    }

    public function catalogoPuestoPerteneceADireccion(int $catalogoPuestoId, string $direccion): bool
    {
        return $this->vacantes()->catalogoPuestoPerteneceADireccion($catalogoPuestoId, $direccion);
    }

    public function vacantePerteneceADireccion(int $vacanteId, string $direccion): bool
    {
        return $this->vacantes()->vacantePerteneceADireccion($vacanteId, $direccion);
    }

    public function criteriosEvaluacionPuesto(int $catalogoPuestoId): array
    {
        return $this->vacantes()->criteriosEvaluacionPuesto($catalogoPuestoId);
    }

    public function dictaminarVacante(int $vacanteId, string $dictamen, string $comentario, int $personaId): void
    {
        $this->vacantes()->dictaminarVacante($vacanteId, $dictamen, $comentario, $personaId);
    }

    public function cancelarVacante(int $vacanteId, string $motivo, int $personaId): void
    {
        $this->vacantes()->cancelarVacante($vacanteId, $motivo, $personaId);
    }

    public function cerrarVacante(int $vacanteId, string $motivo, int $personaId): void
    {
        $this->vacantes()->cerrarVacante($vacanteId, $motivo, $personaId);
    }

    public function sincronizarContratacionesPorCurp(): int
    {
        return $this->vacantes()->sincronizarContratacionesPorCurp();
    }

    public function actualizarVacantePendiente(int $vacanteId, array $data, int $personaId): void
    {
        $this->vacantes()->actualizarVacantePendiente($vacanteId, $data, $personaId);
    }
    private function prospectos(): \Models\ReclutamientoData\ProspectoRepositorio
    {
        return new \Models\ReclutamientoData\ProspectoRepositorio($this->db);
    }

    public function crearProspecto(array $data, ?array $archivo, int $personaId, ?int $conversacionId = null): int
    {
        return $this->prospectos()->crearProspecto($data, $archivo, $personaId, $conversacionId);
    }

    public function descartarProspecto(int $prospectoVacanteId, string $motivo, string $origen, int $personaId): void
    {
        $this->prospectos()->descartarProspecto($prospectoVacanteId, $motivo, $origen, $personaId);
    }

    /** El descarte es la única decisión que solicita este aviso automático. */
    public function notificarDescarteWhatsapp(int $prospectoVacanteId): array
    {
        return (new ReclutamientoWhatsappComunicacion($this->db))->notificarNoSeleccionado($prospectoVacanteId);
    }

    public function procesarChatsVencidos(int $personaId = 0): int
    {
        return $this->prospectos()->procesarChatsVencidos($personaId);
    }
    /** Devuelve el contexto mínimo de una vacante para generar su creativo. */
    public function vacanteParaCreativo(int $vacanteId): ?array
    {
        return $this->db->one(
            'SELECT id, titulo, COALESCE(ubicacion_texto, \'\') AS ubicacion, prioridad, estatus
             FROM reclutamiento_vacante WHERE id = :id LIMIT 1',
            ['id' => $vacanteId]
        );
    }

    /** Ficha pública-operativa utilizada por el compositor de campañas. */
    public function fichaDifusionVacante(int $vacanteId): array
    {
        return $this->vacantes()->fichaDifusion($vacanteId);
    }

    public function mensajeWhatsAppVacante(int $vacanteId, int $conversacionId = 0, string $telefono = '', string $nombreContacto = ''): string
    {
        if ($conversacionId > 0) {
            $destinatario = (new \Models\ReclutamientoData\ConversacionRepositorio($this->db))->destinatarioWhatsApp($conversacionId);
            return $this->vacantes()->mensajeWhatsApp($vacanteId, (string) ($destinatario['nombre'] ?? ''));
        }
        // La bandeja general ya conoce el contacto, pero no debe crear una
        // conversación ni un prospecto sólo para preparar el texto.
        return $this->vacantes()->mensajeWhatsApp($vacanteId, trim($nombreContacto));
    }

    /** Publica una vacante de inmediato, fuera del flujo de campañas. */
    public function publicarVacanteFacebook(int $vacanteId, string $contenido, ?array $imagen, int $personaId): array
    {
        $this->vacantes()->obtenerParaDifusion($vacanteId);

        try {
            $respuesta = (new ConectFacebookCloudApi())->publicar($contenido, $imagen);
            $postId = (string) ($respuesta['id'] ?? '');
            $id = $this->db->insert(
                "INSERT INTO reclutamiento_publicacion_directa (vacante_id, facebook_post_id, contenido, imagen_nombre, estado, respuesta_json, publicado_por_persona_id, publicado_en)
                 VALUES (:vacante, :post, :contenido, :imagen, 'publicada', :respuesta, :persona, NOW())",
                [
                    'vacante' => $vacanteId,
                    'post' => $postId ?: null,
                    'contenido' => $contenido,
                    'imagen' => $imagen === null ? null : basename((string) ($imagen['name'] ?? '')),
                    'respuesta' => json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'persona' => $personaId,
                ]
            );
            $this->db->execute(
                "UPDATE reclutamiento_vacante SET estatus = 'publicada', publicado_por_persona_id = :persona, publicado_en = NOW() WHERE id = :vacante",
                ['persona' => $personaId, 'vacante' => $vacanteId]
            );
            $this->bitacora($personaId, 'vacante_publicada', 'vacante', $vacanteId, ['canal' => 'facebook', 'publicacion_id' => $id]);
            return ['id' => $id, 'facebook_post_id' => $postId];
        } catch (\Throwable $error) {
            $this->db->insert(
                "INSERT INTO reclutamiento_publicacion_directa (vacante_id, contenido, imagen_nombre, estado, detalle_error, publicado_por_persona_id)
                 VALUES (:vacante, :contenido, :imagen, 'error', :error, :persona)",
                [
                    'vacante' => $vacanteId,
                    'contenido' => $contenido,
                    'imagen' => $imagen === null ? null : basename((string) ($imagen['name'] ?? '')),
                    'error' => $error->getMessage(),
                    'persona' => $personaId,
                ]
            );
            throw $error;
        }
    }

    public function actualizarPermisosRol(int $rolId, array $permisoIds, bool $puedeModificarBase = false): void
    {
        (new \Models\ReclutamientoData\RolRepositorio($this->db))->actualizarPermisosRol($rolId, $permisoIds, $puedeModificarBase);
        return;
        $this->db->execute('DELETE FROM reclutamiento_rol_permiso WHERE rol_id = :rol', ['rol' => $rolId]);
        foreach (array_unique(array_map('intval', $permisoIds)) as $permisoId) {
            $this->db->execute('INSERT INTO reclutamiento_rol_permiso (rol_id, permiso_id) VALUES (:rol, :permiso)', ['rol' => $rolId, 'permiso' => $permisoId]);
        }
    }

    public function inicializarCatalogoRoles(): array
    {
        return (new \Models\ReclutamientoData\RolRepositorio($this->db))->inicializarCatalogo();
    }

    public function crearRol(string $clave, string $nombre, string $descripcion): int
    {
        return (new \Models\ReclutamientoData\RolRepositorio($this->db))->crearRol($clave, $nombre, $descripcion);
    }

    public function crearPermiso(string $clave, string $nombre, string $seccion, string $tipo = 'accion'): int
    {
        return (new \Models\ReclutamientoData\RolRepositorio($this->db))->crearPermiso($clave, $nombre, $seccion, $tipo);
    }

    public function enviarMensaje(int $conversacionId, string $texto, int $personaId): int
    {
        return (new \Models\ReclutamientoData\ConversacionRepositorio($this->db))->enviarMensaje($conversacionId, $texto, $personaId);
        $conversacion = $this->db->one(
            "SELECT c.id, c.canal, c.externo_id, p.telefono
             FROM reclutamiento_conversacion c
             LEFT JOIN reclutamiento_prospecto p ON p.id = c.prospecto_id
             WHERE c.id = :id LIMIT 1",
            ['id' => $conversacionId]
        );
        if (!$conversacion) throw new \RuntimeException('La conversación ya no está disponible.');

        $externoIdMensaje = null;
        $canal = strtolower((string) $conversacion['canal']);
        if ($canal === 'whatsapp') {
            $telefono = $this->normalizarTelefonoWhatsApp((string) ($conversacion['telefono'] ?? ''));
            if ($telefono === '') throw new \RuntimeException('El prospecto no tiene un teléfono para responder por WhatsApp.');
            $respuesta = (new ConectWaCloudApi())->enviarTexto($telefono, $texto);
            $externoIdMensaje = (string) (($respuesta['messages'][0]['id'] ?? '') ?: '');
        } elseif ($canal === 'facebook') {
            $contacto = trim((string) ($conversacion['externo_id'] ?? ''));
            if ($contacto === '') throw new \RuntimeException('Falta el identificador de Messenger para esta conversación.');
            $respuesta = (new ConectMessengerCloudApi())->enviarTexto($contacto, $texto);
            $externoIdMensaje = (string) (($respuesta['message_id'] ?? '') ?: '');
        } else {
            throw new \RuntimeException('El envío desde Reclutamiento aún no está habilitado para este canal.');
        }

        $id = $this->db->insert(
            "INSERT INTO reclutamiento_mensaje (conversacion_id, direccion, texto, enviado_por_persona_id, enviado_en, estado_entrega, externo_id)
             VALUES (:conversacion, 'salida', :texto, :persona, NOW(), 'enviado', :externo)",
            ['conversacion' => $conversacionId, 'texto' => $texto, 'persona' => $personaId, 'externo' => $externoIdMensaje ?: null]
        );
        $this->db->execute('UPDATE reclutamiento_conversacion SET ultimo_mensaje_en = NOW() WHERE id = :id', ['id' => $conversacionId]);
        return $id;
    }

    public function conversacionesWhatsappVinculadas(): array
    {
        return (new \Models\ReclutamientoData\MensajeWhatsappRepositorio($this->db))->conversaciones();
    }

    public function conversacionWhatsappVinculada(int $postulacionId): array
    {
        return (new \Models\ReclutamientoData\MensajeWhatsappRepositorio($this->db))->mensajes($postulacionId);
    }

    public function enviarMensajeWhatsappVinculado(int $postulacionId, string $texto): void
    {
        $destino = (new \Models\ReclutamientoData\MensajeWhatsappRepositorio($this->db))->destino($postulacionId);
        if ($destino === null) throw new \RuntimeException('No hay una línea de WhatsApp disponible para esta postulación.');
        (new ConectWaCloudApi())->enviarTexto((string) $destino['telefono'], $texto, (string) $destino['linea']);
    }

    /** Agenda una entrevista local y pide al componente central el mensaje vinculado a la postulación. */
    public function agendarEntrevista(array $datos, int $coordinadorId): array
    {
        $postulacion = (int) ($datos['prospecto_vacante_id'] ?? 0);
        $fecha = trim((string) ($datos['fecha_programada'] ?? ''));
        $modalidad = trim((string) ($datos['modalidad'] ?? ''));
        $ubicacion = trim((string) ($datos['ubicacion_o_liga'] ?? ''));
        $direccionEntrevistaId = max(0, (int) ($datos['direccion_entrevista_id'] ?? 0));
        $enlaceMaps = trim((string) ($datos['enlace_maps'] ?? ''));
        $instrucciones = trim((string) ($datos['instrucciones_llegada'] ?? ''));
        if ($postulacion <= 0 || !$fecha || !in_array($modalidad, ['presencial','virtual','telefonica'], true) || !$ubicacion) throw new \InvalidArgumentException('Completa los datos obligatorios de la entrevista.');
        $existe = $this->db->one('SELECT id FROM reclutamiento_prospecto_vacante WHERE id = :id LIMIT 1', ['id' => $postulacion]);
        if (!$existe) throw new \RuntimeException('La postulación ya no existe.');
        if ($enlaceMaps !== '' && !filter_var($enlaceMaps, FILTER_VALIDATE_URL)) throw new \InvalidArgumentException('El enlace de ubicación no es válido.');
        if ($direccionEntrevistaId > 0 && !$this->db->one('SELECT id FROM reclutamiento_direccion_entrevista WHERE id = :id AND activo = 1 LIMIT 1', ['id' => $direccionEntrevistaId])) throw new \RuntimeException('La dirección de entrevista seleccionada no está disponible.');
        $entrevista = $this->db->insert("INSERT INTO reclutamiento_entrevista (prospecto_vacante_id,responsable_persona_id,fecha_programada,modalidad,ubicacion_o_liga,direccion_entrevista_id,enlace_maps,instrucciones_llegada,duracion_minutos,observaciones) VALUES (:p,:r,:f,:m,:u,:direccion,:maps,:indicaciones,:d,:o)", ['p'=>$postulacion,'r'=>$coordinadorId,'f'=>str_replace('T',' ',$fecha),'m'=>$modalidad,'u'=>$ubicacion,'direccion'=>$direccionEntrevistaId?:null,'maps'=>$enlaceMaps?:null,'indicaciones'=>$instrucciones?:null,'d'=>max(15,min(240,(int)($datos['duracion_minutos']??30))),'o'=>trim((string)($datos['observaciones']??''))?:null]);
        $this->db->execute("UPDATE reclutamiento_prospecto_vacante SET etapa='entrevista_programada' WHERE id=:id", ['id'=>$postulacion]);
        $envio = (new ReclutamientoWhatsappComunicacion($this->db))->notificarInvitacionEntrevista($postulacion, $entrevista, [
            'fecha' => str_replace('T', ' ', $fecha), 'modalidad' => $modalidad, 'ubicacion' => $ubicacion,
            'enlace_maps' => $enlaceMaps, 'instrucciones_llegada' => $instrucciones,
            'duracion_minutos' => max(15,min(240,(int)($datos['duracion_minutos']??30))),
            'mensaje_personalizado' => trim((string) ($datos['mensaje_personalizado'] ?? '')),
        ]);
        $estadoEnvio = (string) ($envio['estado'] ?? 'fallido');
        $mensaje = match ($estadoEnvio) {
            'enviado' => 'La invitación fue enviada por WhatsApp.',
            'pendiente_plantilla' => 'La entrevista quedó agendada; falta configurar la plantilla Meta para enviar la invitación.',
            'sin_destino' => 'La entrevista quedó agendada; el prospecto no tiene un CV vinculado a WhatsApp.',
            default => 'La entrevista quedó agendada; el envío de WhatsApp no se pudo completar.',
        };
        return ['id' => $entrevista, 'mensaje_enviado' => $estadoEnvio === 'enviado', 'estado_envio' => $estadoEnvio, 'mensaje' => $mensaje];
    }

    public function prepararInvitacionEntrevista(int $postulacionId): array
    {
        if (!$this->db->one('SELECT id FROM reclutamiento_prospecto_vacante WHERE id = :id LIMIT 1', ['id' => $postulacionId])) {
            throw new \RuntimeException('La postulación ya no existe.');
        }
        return (new ReclutamientoWhatsappComunicacion($this->db))->prepararInvitacionEntrevista($postulacionId);
    }

    /** Sincroniza sólo los hilos de canal que ya están vinculados a un prospecto. */
    public function sincronizarMensajesVinculados(): int
    {
        return (new \Models\ReclutamientoData\ConversacionRepositorio($this->db))->sincronizarMensajesVinculados();
        $conversaciones = $this->db->all(
            "SELECT c.id, c.canal, c.externo_id, p.telefono
             FROM reclutamiento_conversacion c
             INNER JOIN reclutamiento_prospecto p ON p.id = c.prospecto_id
             WHERE c.canal IN ('whatsapp', 'facebook')"
        );
        $registrados = 0;
        $wa = null;
        $messenger = null;
        foreach ($conversaciones as $conversacion) {
            $canal = (string) $conversacion['canal'];
            if ($canal === 'whatsapp') {
                $wa ??= new \Models\ConectWa();
                $telefono = $this->normalizarTelefonoWhatsApp((string) ($conversacion['telefono'] ?? ''));
                if ($telefono === '') continue;
                foreach ($wa->mensajesDeTelefono($telefono) as $mensaje) {
                    $registrados += $this->importarMensajeCanal((int) $conversacion['id'], 'whatsapp', $mensaje, (string) ($mensaje['wa_message_id'] ?? ''));
                }
            }
            if ($canal === 'facebook' && trim((string) $conversacion['externo_id']) !== '') {
                $messenger ??= new \Models\ConectMessenger();
                foreach ($messenger->mensajesDeContacto((string) $conversacion['externo_id']) as $mensaje) {
                    $registrados += $this->importarMensajeCanal((int) $conversacion['id'], 'facebook', $mensaje, (string) ($mensaje['messenger_message_id'] ?? ''));
                }
            }
        }
        return $registrados;
    }

    /** Marca como leídos los mensajes entrantes de una conversación abierta por el usuario. */
    public function marcarMensajesLeidos(int $conversacionId): void
    {
        (new \Models\ReclutamientoData\ConversacionRepositorio($this->db))->marcarMensajesLeidos($conversacionId);
        return;
        $this->db->execute(
            "UPDATE reclutamiento_mensaje SET estado_entrega = 'leido'
             WHERE conversacion_id = :conversacion AND direccion = 'entrada' AND COALESCE(estado_entrega, 'recibido') <> 'leido'",
            ['conversacion' => $conversacionId]
        );
    }

    /** Inserta un mensaje de un conector sin duplicar el identificador externo. */
    private function importarMensajeCanal(int $conversacionId, string $canal, array $mensaje, string $externoId): int
    {
        if ($externoId === '') return 0;
        if ($this->db->one('SELECT id FROM reclutamiento_mensaje WHERE conversacion_id = :conversacion AND externo_id = :externo LIMIT 1', ['conversacion' => $conversacionId, 'externo' => $externoId])) return 0;
        $salida = in_array((string) ($mensaje['direccion'] ?? ''), ['saliente', 'salida'], true);
        $texto = (string) ($mensaje['cuerpo'] ?? '');
        $fecha = (string) ($mensaje['recibido_en'] ?? $mensaje['creado_en'] ?? '');
        $this->db->insert(
            "INSERT INTO reclutamiento_mensaje (conversacion_id, direccion, texto, externo_id, recibido_en, enviado_en, estado_entrega, datos_originales_json)
             VALUES (:conversacion, :direccion, :texto, :externo, :recibido, :enviado, :estado, :datos)",
            [
                'conversacion' => $conversacionId,
                'direccion' => $salida ? 'salida' : 'entrada',
                'texto' => $texto,
                'externo' => $externoId,
                'recibido' => $salida ? null : ($fecha !== '' ? $fecha : null),
                'enviado' => $salida ? ($fecha !== '' ? $fecha : null) : null,
                'estado' => $salida ? ((string) ($mensaje['estado_entrega'] ?? '') ?: 'enviado') : 'recibido',
                'datos' => json_encode(['origen' => $canal, 'sincronizado' => true], JSON_UNESCAPED_UNICODE),
            ]
        );
        $this->db->execute('UPDATE reclutamiento_conversacion SET ultimo_mensaje_en = COALESCE(:fecha, NOW()) WHERE id = :id', ['fecha' => $fecha !== '' ? $fecha : null, 'id' => $conversacionId]);
        return 1;
    }

    /** Normaliza teléfonos mexicanos al formato internacional usado por ConectWa. */
    private function normalizarTelefonoWhatsApp(string $telefono): string
    {
        $telefono = preg_replace('/\D+/', '', $telefono) ?: '';
        if (preg_match('/^521\d{10}$/', $telefono) === 1) return '52' . substr($telefono, 3);
        if (preg_match('/^\d{10}$/', $telefono) === 1) return '52' . $telefono;
        return $telefono;
    }

    /** Consultas y persistencia de CV delegadas al repositorio de prospectos. */
    public function detalleCv(int $prospectoVacanteId): ?array
    {
        return $this->prospectos()->detalleCv($prospectoVacanteId);
    }

    /** @return array<int, array<string, mixed>> */
    public function requisitosVacante(int $vacanteId): array
    {
        return $this->prospectos()->requisitosVacante($vacanteId);
    }

    public function registrarCv(int $prospectoId, array $archivo, int $personaId): int
    {
        return $this->prospectos()->registrarCv($prospectoId, $archivo, $personaId);
    }

    public function guardarAnalisisCv(int $prospectoVacanteId, int $archivoId, array $analisis, string $modelo, int $personaId): int
    {
        return $this->prospectos()->guardarAnalisisCv($prospectoVacanteId, $archivoId, $analisis, $modelo, $personaId);
    }

    public function prospectoAsignadoALider(int $prospectoVacanteId, int $personaId): bool
    {
        return $this->prospectos()->estaAsignadoALider($prospectoVacanteId, $personaId);
    }

    public function contextoDescarteProspecto(int $prospectoVacanteId): ?array
    {
        return $this->prospectos()->contextoDescarte($prospectoVacanteId);
    }

    public function asignarProspectosALider(array $postulaciones, int $liderPersonaId, int $asignadoPorPersonaId, string $vacanteUuidEsperada = ''): int
    {
        return $this->prospectos()->asignarProspectosALider($postulaciones, $liderPersonaId, $asignadoPorPersonaId, $vacanteUuidEsperada);
    }

    public function vacantePorUuidParaAsignacion(string $vacanteUuid): ?array
    {
        return $this->prospectos()->vacantePorUuidParaAsignacion($vacanteUuid);
    }

    public function lideresPruebaParaVacante(string $vacanteUuid, string $texto = ''): array { return $this->prospectos()->lideresPruebaParaVacante($vacanteUuid, $texto); }
    public function lideresPruebaParaCatalogoPuesto(int $catalogoPuestoId): array { return $this->prospectos()->lideresPruebaParaCatalogoPuesto($catalogoPuestoId); }
    public function liderPruebaElegibleParaCatalogoPuesto(int $catalogoPuestoId, int $personaId): bool { return $this->prospectos()->liderPruebaElegibleParaCatalogoPuesto($catalogoPuestoId, $personaId); }
    public function otrosResponsablesParaVacante(string $vacanteUuid): array { return $this->prospectos()->otrosResponsablesParaVacante($vacanteUuid); }
    public function liderPruebaElegibleParaVacante(string $vacanteUuid, int $personaId): bool { return $this->prospectos()->liderPruebaElegibleParaVacante($vacanteUuid, $personaId); }
    public function lideresPrueba(): array { return $this->prospectos()->lideresPrueba(); }
    public function liderPruebaPorPersona(int $personaId): ?array { return $this->prospectos()->liderPruebaPorPersona($personaId); }

    public function contextoCompatibilidad(int $prospectoVacanteId): ?array { return $this->prospectos()->contextoCompatibilidad($prospectoVacanteId); }
    public function vacantesAbiertasParaCompatibilidad(int $prospectoId, int $vacanteOrigenId): array { return $this->prospectos()->vacantesAbiertasParaCompatibilidad($prospectoId, $vacanteOrigenId); }
    public function crearPostulacionCompatible(int $origenId, string $vacanteUuid, int $personaId): int { return $this->prospectos()->crearPostulacionCompatible($origenId, $vacanteUuid, $personaId); }
    public function notificacionesLider(int $personaId): array { return $this->prospectos()->notificacionesLider($personaId); }
    public function marcarNotificacionLeida(int $id, int $personaId): void { $this->prospectos()->marcarNotificacionLeida($id, $personaId); }

    public function encolarAnalisisCv(int $prospectoVacanteId, int $archivoId, int $personaId): int
    {
        return $this->prospectos()->encolarAnalisisCv($prospectoVacanteId, $archivoId, $personaId);
    }

    public function tomarAnalisisCvPendiente(): ?array
    {
        return $this->prospectos()->tomarAnalisisCvPendiente();
    }

    public function finalizarAnalisisCvPendiente(int $extraccionId, int $prospectoVacanteId, int $archivoId, array $analisis, string $modelo): int
    {
        return $this->prospectos()->finalizarAnalisisCvPendiente($extraccionId, $prospectoVacanteId, $archivoId, $analisis, $modelo);
    }

    public function fallarAnalisisCvPendiente(int $extraccionId, string $mensaje): void
    {
        $this->prospectos()->fallarAnalisisCvPendiente($extraccionId, $mensaje);
    }

    public function registrarRevisionLider(int $prospectoVacanteId, int $personaId): void
    {
        $this->prospectos()->registrarRevisionLider($prospectoVacanteId, $personaId);
    }

    public function registrarDecisionLider(int $prospectoVacanteId, string $decision, string $comentario, int $personaId): void
    {
        $this->prospectos()->registrarDecisionLider($prospectoVacanteId, $decision, $comentario, $personaId);
    }

    /** Crea una campaña agrupadora y una publicación individual por vacante seleccionada. */
    public function crearCampania(array $data, int $personaId): int
    {
        return (new \Models\ReclutamientoData\CampaniaRepositorio($this->db))->crearCampania($data, $personaId);
    }

    /** Crea una campaña con publicaciones independientes por vacante. */
    public function crearCampaniaConPublicaciones(array $data, int $personaId): int
    {
        return (new \Models\ReclutamientoData\CampaniaRepositorio($this->db))->crearCampaniaConPublicaciones($data, $personaId);
    }

    public function guardarPlantillaCanva(array $data, int $personaId): int { return (new \Models\ReclutamientoData\CampaniaRepositorio($this->db))->guardarPlantillaCanva($data, $personaId); }
    public function cambiarEstadoPlantillaCanva(int $id, string $estado): void { (new \Models\ReclutamientoData\CampaniaRepositorio($this->db))->cambiarEstadoPlantillaCanva($id, $estado); }
    public function actualizarEstadoCampania(int $id, string $estado, int $personaId): void { (new \Models\ReclutamientoData\CampaniaRepositorio($this->db))->actualizarEstadoCampania($id, $estado, $personaId); }
    public function publicarCampaniaFacebook(int $id, int $personaId): array { return (new \Models\ReclutamientoData\CampaniaRepositorio($this->db))->publicarFacebook($id, $personaId); }
    public function publicarCampaniasFacebookProgramadas(int $personaId = 0): array { return (new \Models\ReclutamientoData\CampaniaRepositorio($this->db))->publicarFacebookProgramadas($personaId); }
    public function pausarCampania(int $id,string $motivo,?string $fecha,int $personaId): void { (new \Models\ReclutamientoData\CampaniaRepositorio($this->db))->pausarCampania($id,$motivo,$fecha,$personaId); }
    public function reanudarCampania(int $id,string $motivo,int $personaId): void { (new \Models\ReclutamientoData\CampaniaRepositorio($this->db))->reanudarCampania($id,$motivo,$personaId); }
    public function sincronizarMetaAds(int $personaId): int { return (new \Models\ReclutamientoData\MetaAdsRepositorio($this->db))->sincronizar($personaId); }
    public function asignarVacanteAAnuncioMeta(int $anuncioId, int $vacanteId, int $plantillaId, int $personaId): void { (new \Models\ReclutamientoData\MetaAdsRepositorio($this->db))->asignarVacante($anuncioId, $vacanteId, $plantillaId, $personaId); }
    public function crearCampaniaMeta(string $nombre, string $objetivo, int $personaId): array { return (new \Models\ReclutamientoData\MetaAdsRepositorio($this->db))->crearCampania($nombre, $objetivo, $personaId); }
    public function guardarPlantillaFlyer(array $data, int $personaId): int { return (new \Models\ReclutamientoData\PlantillaFlyerRepositorio($this->db))->guardar($data, $personaId); }
    public function cambiarEstadoPlantillaFlyer(int $id, string $estado): void { (new \Models\ReclutamientoData\PlantillaFlyerRepositorio($this->db))->cambiarEstado($id, $estado); }
    public function guardarZonasPlantillaFlyer(int $id, array $zonas): void { (new \Models\ReclutamientoData\PlantillaFlyerRepositorio($this->db))->guardarZonas($id, $zonas); }
    public function guardarVistaPreviaFlyer(array $data, int $personaId): int { return (new \Models\ReclutamientoData\PlantillaFlyerRepositorio($this->db))->guardarVistaPrevia($data, $personaId); }

    /** @return array<int, mixed> */
    private function jsonArray($value): array
    {
        $data = is_string($value) ? json_decode($value, true) : $value;
        return is_array($data) ? array_values($data) : [];
    }

    public function asignarRol(int $personaId, int $rolId, int $asignador, array $alcance = []): int
    {
        return (new \Models\ReclutamientoData\RolRepositorio($this->db))->asignarRol($personaId, $rolId, $asignador, $alcance);
        $existente = $this->db->one(
            'SELECT id FROM reclutamiento_usuario_rol WHERE persona_id = :persona AND rol_id = :rol AND activo = 1 AND fecha_fin IS NULL LIMIT 1',
            ['persona' => $personaId, 'rol' => $rolId]
        );
        if ($existente) return (int) $existente['id'];
        return $this->db->insert(
            'INSERT INTO reclutamiento_usuario_rol (persona_id, rol_id, asignado_por_persona_id) VALUES (:persona, :rol, :asignador)',
            ['persona' => $personaId, 'rol' => $rolId, 'asignador' => $asignador]
        );
    }
}
