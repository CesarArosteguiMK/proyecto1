<?php

namespace Services;

use Core\DatabaseReclutamiento;
use Models\ReclutamientoData\VacanteRepositorio;

// El autoload histórico del sitio no resuelve de forma consistente las
// subcarpetas de modelos cuando la entrada es un webhook público.
require_once dirname(__DIR__) . '/models/reclutamiento/VacanteRepositorio.php';
require_once __DIR__ . '/ConectWaVacanteResolver.php';

/**
 * Flujo inicial de WhatsApp para reclutamiento.
 *
 * La interacción se vincula por línea y teléfono, nunca por una sola línea
 * configurada. Cada menú queda congelado en la base de datos para preservar
 * el significado de la opción elegida aunque cambie el catálogo de vacantes.
 */
final class ConectWaReclutamientoAutomation
{
    public function __construct(private ?DatabaseReclutamiento $db = null)
    {
        $this->db ??= new DatabaseReclutamiento();
    }

    public function procesar(array $message, array $linea, ConectWaCloudApi $api): void
    {
        $messageId = trim((string) ($message['id'] ?? ''));
        $phoneNumberId = trim((string) ($message['_phone_number_id'] ?? ''));
        $telefono = $this->normalizarTelefono((string) ($message['from'] ?? ''));
        $nombreContacto = trim((string) ($message['_contact']['profile']['name'] ?? ''));
        $texto = $this->texto($message);
        if ($messageId === '' || $phoneNumberId === '' || $telefono === '' || $texto === '') return;

        // Meta puede reintentar el mismo webhook; la respuesta se genera una sola vez.
        if ($this->db->one('SELECT id FROM conect_wa_automatizacion_interaccion WHERE wa_message_id = :mensaje LIMIT 1', ['mensaje' => $messageId])) return;

        $referencia = $this->referencia($message);
        $resolucion = (new ConectWaVacanteResolver($this->db))->resolver($message);
        // Una referencia de Meta expresa una intención nueva (por ejemplo, un clic
        // desde un anuncio). Debe conservar prioridad aun si el contacto ya tenía
        // otra vacante pendiente en la conversación.
        if (count($resolucion['vacantes']) === 1) {
            $this->registrarVacanteDetectada($messageId, $phoneNumberId, $telefono, $nombreContacto, $texto, $referencia, $resolucion, $linea, $api);
            return;
        }
        if (count($resolucion['vacantes']) > 1) {
            $this->enviarMenu($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api, $resolucion['vacantes'], $resolucion['origen']);
            return;
        }
        if ($this->esCancelacion($texto)) {
            $this->cancelarSeleccion($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api);
            return;
        }
        if ($this->esConsultaSeguimiento($texto)) {
            $this->responderConsultaSeguimiento($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api);
            return;
        }
        // Después de elegir una vacante, 1/2/3 son acciones de continuidad
        // y no opciones del último listado de vacantes.
        if ($this->procesarOpcionSeleccionActiva($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api)) return;
        if (preg_match('/^\s*(\d{1,2})\s*[\.)]?\s*$/u', $texto, $coincidencia) === 1) {
            if (!$this->registrarSeleccion($messageId, $phoneNumberId, $telefono, $nombreContacto, $texto, (int) $coincidencia[1], $referencia, $linea, $api)) {
                $this->responderEntradaNoReconocida($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api);
            }
            return;
        }
        if ($this->esConsultaVacantes($texto)) {
            $this->enviarMenu($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api);
            return;
        }
        if ($this->esSaludo($texto)) {
            // Un saludo no borra ni sustituye la vacante que el candidato ya eligió.
            // Para cambiar o sumar una postulación debe pedir explícitamente el menú.
            if ($this->contextoSeleccionado($phoneNumberId, $telefono)) {
                $this->responderContextoMantenido($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api);
                return;
            }
            $this->enviarMenu($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api);
            return;
        }
        $this->responderEntradaNoReconocida($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api);
    }

    private function enviarMenu(string $messageId, string $phoneNumberId, string $telefono, string $texto, ?array $referencia, array $linea, ConectWaCloudApi $api, ?array $vacantesFiltradas = null, string $origen = 'catalogo'): void
    {
        $vacantes = $vacantesFiltradas ?? $this->vacantesDisponibles();
        $this->db->insert(
            'INSERT INTO conect_wa_automatizacion_interaccion (wa_message_id, phone_number_id, telefono, tipo, texto_entrada, detalle_json) VALUES (:mensaje, :linea, :telefono, \'saludo\', :texto, :detalle)',
            ['mensaje' => $messageId, 'linea' => $phoneNumberId, 'telefono' => $telefono, 'texto' => $texto, 'detalle' => $this->json(['referencia_meta' => $referencia, 'origen_resolucion' => $origen])]
        );

        $saludo = "¡Hola! 👋 Gracias por escribir a *Maxikash*.\n\n💼 Te damos la bienvenida a nuestro canal de Reclutamiento y Selección.";
        if ($vacantes === []) {
            $api->enviarTexto($telefono, $saludo . "\n\nPor el momento no tenemos vacantes disponibles. 🌱 Puedes escribirnos más adelante para consultar nuevas oportunidades.", (string) $linea['id']);
            return;
        }

        $menuId = $this->db->insert(
            'INSERT INTO conect_wa_automatizacion_menu (phone_number_id, telefono, mensaje_origen_id) VALUES (:linea, :telefono, :mensaje)',
            ['linea' => $phoneNumberId, 'telefono' => $telefono, 'mensaje' => $messageId]
        );
        foreach ($vacantes as $indice => $vacante) {
            $this->db->insert(
                'INSERT INTO conect_wa_automatizacion_menu_opcion (menu_id, opcion, vacante_id, titulo_vacante, estatus_vacante_al_enviar) VALUES (:menu, :opcion, :vacante, :titulo, :estatus)',
                ['menu' => $menuId, 'opcion' => $indice + 1, 'vacante' => $vacante['id'], 'titulo' => $vacante['titulo'], 'estatus' => $vacante['estatus']]
            );
        }
        $this->db->insert(
            'INSERT INTO conect_wa_automatizacion_interaccion (wa_message_id, phone_number_id, telefono, tipo, texto_entrada, menu_id, detalle_json) VALUES (:mensaje, :linea, :telefono, \'menu_enviado\', :texto, :menu, :detalle)',
            ['mensaje' => 'menu:' . $messageId, 'linea' => $phoneNumberId, 'telefono' => $telefono, 'texto' => $texto, 'menu' => $menuId, 'detalle' => $this->json(['referencia_meta' => $referencia, 'origen_resolucion' => $origen])]
        );

        $opciones = array_map(static function (array $vacante, int $indice): string {
            $ubicacion = trim((string) ($vacante['ubicacion'] ?? ''));
            return ($indice + 1) . '. *' . $vacante['titulo'] . "*\n   📍 " . ($ubicacion !== '' ? $ubicacion : 'Ubicación por confirmar');
        }, $vacantes, array_keys($vacantes));
        $respuesta = $saludo . "\n\n✨ Estas son las vacantes disponibles:\n\n" . implode("\n", $opciones) . "\n\n🔢 Responde sólo con el número de la vacante que te interesa.";
        $api->enviarTexto($telefono, $respuesta, (string) $linea['id']);
    }

    private function registrarVacanteDetectada(string $messageId, string $phoneNumberId, string $telefono, string $nombreContacto, string $texto, ?array $referencia, array $resolucion, array $linea, ConectWaCloudApi $api): void
    {
        $vacante = (array) $resolucion['vacantes'][0];
        $vacanteId = (int) ($vacante['id'] ?? 0);
        if ($vacanteId <= 0) return;
        $vacanteActual = $this->db->one('SELECT vacante_uuid FROM reclutamiento_vacante WHERE id = :vacante LIMIT 1', ['vacante' => $vacanteId]);
        $vacanteUuid = trim((string) ($vacanteActual['vacante_uuid'] ?? '')) ?: null;
        $this->db->insert(
            'INSERT INTO conect_wa_automatizacion_interaccion (wa_message_id, phone_number_id, telefono, tipo, texto_entrada, vacante_id, vacante_uuid, detalle_json) VALUES (:mensaje, :linea, :telefono, \'seleccion_vacante\', :texto, :vacante, :uuid, :detalle)',
            ['mensaje' => $messageId, 'linea' => $phoneNumberId, 'telefono' => $telefono, 'texto' => $texto, 'vacante' => $vacanteId, 'uuid' => $vacanteUuid, 'detalle' => $this->json(['referencia_meta' => $referencia, 'origen_resolucion' => $resolucion['origen'] ?? 'referencia_meta', 'seleccion_automatica' => true])]
        );
        $mensaje = (new VacanteRepositorio($this->db))->mensajeWhatsApp($vacanteId, $nombreContacto);
        $api->enviarTexto($telefono, $this->mensajeVacanteSeleccionada((string) $vacante['titulo'], $mensaje), (string) $linea['id']);
    }

    private function registrarSeleccion(string $messageId, string $phoneNumberId, string $telefono, string $nombreContacto, string $texto, int $opcion, ?array $referencia, array $linea, ConectWaCloudApi $api): bool
    {
        $menu = $this->db->one(
            'SELECT id, creado_en FROM conect_wa_automatizacion_menu WHERE phone_number_id = :linea AND telefono = :telefono ORDER BY creado_en DESC, id DESC LIMIT 1',
            ['linea' => $phoneNumberId, 'telefono' => $telefono]
        );
        $registro = $menu ? $this->db->one(
            'SELECT o.vacante_id, o.titulo_vacante, o.estatus_vacante_al_enviar, v.estatus AS estatus_actual, v.vacante_uuid FROM conect_wa_automatizacion_menu_opcion o LEFT JOIN reclutamiento_vacante v ON v.id = o.vacante_id WHERE o.menu_id = :menu AND o.opcion = :opcion LIMIT 1',
            ['menu' => $menu['id'], 'opcion' => $opcion]
        ) : null;
        if (!$registro) return false;

        $this->db->insert(
            'INSERT INTO conect_wa_automatizacion_interaccion (wa_message_id, phone_number_id, telefono, tipo, texto_entrada, menu_id, vacante_id, vacante_uuid, detalle_json) VALUES (:mensaje, :linea, :telefono, \'seleccion_vacante\', :texto, :menu, :vacante, :uuid, :detalle)',
            ['mensaje' => $messageId, 'linea' => $phoneNumberId, 'telefono' => $telefono, 'texto' => $texto, 'menu' => $menu['id'], 'vacante' => $registro['vacante_id'], 'uuid' => $registro['vacante_uuid'], 'detalle' => $this->json(['opcion' => $opcion, 'referencia_meta' => $referencia, 'estatus_al_enviar' => $registro['estatus_vacante_al_enviar'], 'estatus_actual' => $registro['estatus_actual']])]
        );

        $vigente = in_array((string) ($registro['estatus_actual'] ?? ''), ['publicada', 'activa'], true);
        $fechaMenu = date('d/m/Y H:i', strtotime((string) $menu['creado_en']));
        if (!$vigente) {
            $api->enviarTexto($telefono, "✅ Registramos tu interés por *{$registro['titulo_vacante']}*, del listado que recibiste el {$fechaMenu}.\n\n⚠️ La vacante puede haber cambiado de estatus; aun así, conservamos tu registro de interés. 📄 Comparte tu CV en formato PDF para continuar.", (string) $linea['id']);
            return true;
        }

        $mensajeVacante = (new VacanteRepositorio($this->db))->mensajeWhatsApp((int) $registro['vacante_id'], $nombreContacto);
        $api->enviarTexto($telefono, $this->mensajeVacanteSeleccionada((string) $registro['titulo_vacante'], $mensajeVacante), (string) $linea['id']);
        return true;
    }

    private function vacantesDisponibles(): array
    {
        return $this->db->all("SELECT id, titulo, estatus, COALESCE(ubicacion_texto, '') AS ubicacion FROM reclutamiento_vacante WHERE estatus IN ('publicada', 'activa') ORDER BY FIELD(estatus, 'activa', 'publicada'), fecha_apertura DESC, id DESC LIMIT 9");
    }

    private function esSaludo(string $texto): bool
    {
        $normalizado = $this->normalizarTexto($texto);
        return preg_match('/^(hola|holi|buen(os)? dias?|buenas? tardes|buenas? noches|que tal|informacion|vacantes?|empleo|trabajo)([!,. ]|$)/u', $normalizado) === 1;
    }

    private function esConsultaVacantes(string $texto): bool
    {
        return preg_match('/^(vacantes?|ver vacantes|opciones|empleos?|trabajos?)\b/u', $this->normalizarTexto($texto)) === 1;
    }

    /** No expone etapas internas ni nombres cuando un teléfono es compartido. */
    private function esConsultaSeguimiento(string $texto): bool
    {
        $texto = $this->normalizarTexto($texto);
        return preg_match('/\b(aun no|todavia no|seguimiento|estado|que paso|cuando|revisan|revisado|respuesta|mi cv|mi postulacion|mi solicitud)\b/u', $texto) === 1;
    }

    private function responderConsultaSeguimiento(string $messageId, string $phoneNumberId, string $telefono, string $texto, ?array $referencia, array $linea, ConectWaCloudApi $api): void
    {
        $reciente = $this->db->one(
            "SELECT id FROM conect_wa_automatizacion_interaccion
             WHERE phone_number_id = :linea AND telefono = :telefono
               AND JSON_UNQUOTE(JSON_EXTRACT(detalle_json, '$.accion')) = 'consulta_seguimiento'
               AND creado_en >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
             ORDER BY id DESC LIMIT 1",
            ['linea' => $phoneNumberId, 'telefono' => $telefono]
        );
        $this->db->insert(
            'INSERT INTO conect_wa_automatizacion_interaccion (wa_message_id, phone_number_id, telefono, tipo, texto_entrada, detalle_json) VALUES (:mensaje, :linea, :telefono, \'saludo\', :texto, :detalle)',
            ['mensaje' => $messageId, 'linea' => $phoneNumberId, 'telefono' => $telefono, 'texto' => $texto, 'detalle' => $this->json(['accion' => 'consulta_seguimiento', 'referencia_meta' => $referencia, 'respuesta_omitida_por_frecuencia' => $reciente !== null])]
        );
        if ($reciente) return;
        $api->enviarTexto($telefono, '👋 Gracias por escribirnos. Tu información continúa en nuestro proceso de Reclutamiento y Selección. 📌 El equipo se comunicará contigo por este medio si requiere información adicional o existe una actualización. ¡Gracias por tu paciencia! ✨', (string) $linea['id']);
    }

    private function esCancelacion(string $texto): bool
    {
        return in_array($this->normalizarTexto($texto), ['cancelar', 'cancelar seleccion'], true);
    }

    private function contextoSeleccionado(string $phoneNumberId, string $telefono): ?array
    {
        $decision = $this->db->one(
            "SELECT i.id AS interaccion_id, i.menu_id, i.creado_en AS seleccionado_en,
                    i.tipo, i.vacante_id, i.vacante_uuid,
                    JSON_UNQUOTE(JSON_EXTRACT(i.detalle_json, '$.accion')) AS accion,
                    COALESCE(v.titulo, JSON_UNQUOTE(JSON_EXTRACT(i.detalle_json, '$.titulo_vacante'))) AS titulo
             FROM conect_wa_automatizacion_interaccion i
             LEFT JOIN reclutamiento_vacante v ON v.id = i.vacante_id
             WHERE i.phone_number_id = :linea AND i.telefono = :telefono
               AND (i.tipo = 'seleccion_vacante'
                    OR JSON_UNQUOTE(JSON_EXTRACT(i.detalle_json, '$.accion')) = 'cancelar_seleccion')
             ORDER BY i.creado_en DESC, i.id DESC LIMIT 1",
            ['linea' => $phoneNumberId, 'telefono' => $telefono]
        );
        return $decision && $decision['tipo'] === 'seleccion_vacante' ? $decision : null;
    }

    /** Determina si el último menú se envió después de la selección vigente. */
    private function hayMenuPosteriorASeleccion(string $phoneNumberId, string $telefono, array $contexto): bool
    {
        $menu = $this->db->one(
            'SELECT id, creado_en FROM conect_wa_automatizacion_menu WHERE phone_number_id = :linea AND telefono = :telefono ORDER BY id DESC LIMIT 1',
            ['linea' => $phoneNumberId, 'telefono' => $telefono]
        );
        if (!$menu) return false;

        $menuDeSeleccion = (int) ($contexto['menu_id'] ?? 0);
        // El ID de menú es creciente y evita ambigüedad cuando ambos registros
        // fueron creados en el mismo segundo.
        if ($menuDeSeleccion > 0) return (int) $menu['id'] > $menuDeSeleccion;

        $seleccionadoEn = strtotime((string) ($contexto['seleccionado_en'] ?? ''));
        $menuEn = strtotime((string) ($menu['creado_en'] ?? ''));
        return $seleccionadoEn !== false && $menuEn !== false && $menuEn > $seleccionadoEn;
    }

    private function cancelarSeleccion(string $messageId, string $phoneNumberId, string $telefono, string $texto, ?array $referencia, array $linea, ConectWaCloudApi $api): void
    {
        $contexto = $this->contextoSeleccionado($phoneNumberId, $telefono);
        $this->db->insert(
            'INSERT INTO conect_wa_automatizacion_interaccion (wa_message_id, phone_number_id, telefono, tipo, texto_entrada, vacante_id, vacante_uuid, detalle_json) VALUES (:mensaje, :linea, :telefono, \'saludo\', :texto, :vacante, :uuid, :detalle)',
            ['mensaje' => $messageId, 'linea' => $phoneNumberId, 'telefono' => $telefono, 'texto' => $texto, 'vacante' => $contexto['vacante_id'] ?? null, 'uuid' => $contexto['vacante_uuid'] ?? null, 'detalle' => $this->json(['accion' => 'cancelar_seleccion', 'referencia_meta' => $referencia])]
        );
        $respuesta = $contexto
            ? '✅ Cancelamos la selección actual. Esto no afecta CVs o postulaciones ya registrados. Cuando quieras ver nuevas opciones, escribe *VACANTES*. 💼'
            : 'ℹ️ No tienes una selección activa. Para consultar vacantes disponibles, escribe *VACANTES*. 💼';
        $api->enviarTexto($telefono, $respuesta, (string) $linea['id']);
    }

    /** Atiende las tres opciones posteriores a una selección de vacante. */
    private function procesarOpcionSeleccionActiva(string $messageId, string $phoneNumberId, string $telefono, string $texto, ?array $referencia, array $linea, ConectWaCloudApi $api): bool
    {
        if (preg_match('/^\s*([1-3])\s*[\.)]?\s*$/u', $texto, $coincidencia) !== 1) return false;
        $contexto = $this->contextoSeleccionado($phoneNumberId, $telefono);
        if (!$contexto) return false;

        // Un menú solicitado después de una selección tiene prioridad. Así,
        // "1. ASESOR" se resuelve contra el nuevo menú y no como el comando
        // "1. Enviar CV" de una vacante anterior.
        if ($this->hayMenuPosteriorASeleccion($phoneNumberId, $telefono, $contexto)) return false;

        $opcion = (int) $coincidencia[1];
        if ($opcion === 3) {
            $this->cancelarSeleccion($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api);
            return true;
        }
        if ($opcion === 2) {
            $this->enviarMenu($messageId, $phoneNumberId, $telefono, $texto, $referencia, $linea, $api);
            return true;
        }
        $titulo = trim((string) ($contexto['titulo'] ?? 'la vacante seleccionada'));
        $this->registrarOrientacion($messageId, $phoneNumberId, $telefono, $texto, $referencia, $contexto);
        $api->enviarTexto($telefono, "¡Excelente! 😊 Será un gusto continuar contigo para *{$titulo}*.\n\n📄 Envía tu CV en formato PDF por este medio cuando esté listo.\n\n2. Ver otras vacantes\n3. Cancelar", (string) $linea['id']);
        return true;
    }

    private function responderContextoMantenido(string $messageId, string $phoneNumberId, string $telefono, string $texto, ?array $referencia, array $linea, ConectWaCloudApi $api): void
    {
        $contexto = $this->contextoSeleccionado($phoneNumberId, $telefono);
        $titulo = trim((string) ($contexto['titulo'] ?? 'la vacante seleccionada'));
        $this->registrarOrientacion($messageId, $phoneNumberId, $telefono, $texto, $referencia, $contexto);
        $api->enviarTexto($telefono, "😊 Seguimos con tu postulación a *{$titulo}*.\n\n1. Enviar CV 📄\n2. Ver otras vacantes 💼\n3. Cancelar", (string) $linea['id']);
    }

    private function responderEntradaNoReconocida(string $messageId, string $phoneNumberId, string $telefono, string $texto, ?array $referencia, array $linea, ConectWaCloudApi $api): void
    {
        $contexto = $this->contextoSeleccionado($phoneNumberId, $telefono);
        $this->registrarOrientacion($messageId, $phoneNumberId, $telefono, $texto, $referencia, $contexto);
        if ($contexto) {
            $titulo = trim((string) ($contexto['titulo'] ?? 'la vacante seleccionada'));
            $respuesta = "🤔 No identifiqué esa opción. Seguimos con *{$titulo}*.\n\n1. Enviar CV 📄\n2. Ver otras vacantes 💼\n3. Cancelar.";
        } else {
            $respuesta = '🤔 No identifiqué tu mensaje. Escribe *VACANTES* para ver las opciones disponibles 💼 o responde con el número de una opción del último listado.';
        }
        $api->enviarTexto($telefono, $respuesta, (string) $linea['id']);
    }

    private function registrarOrientacion(string $messageId, string $phoneNumberId, string $telefono, string $texto, ?array $referencia, ?array $contexto): void
    {
        // Se usa un tipo ya compatible con el esquema actual; el detalle permite
        // auditar la orientación sin requerir una migración ni limitar postulaciones.
        $this->db->insert(
            'INSERT INTO conect_wa_automatizacion_interaccion (wa_message_id, phone_number_id, telefono, tipo, texto_entrada, vacante_id, vacante_uuid, detalle_json) VALUES (:mensaje, :linea, :telefono, \'saludo\', :texto, :vacante, :uuid, :detalle)',
            ['mensaje' => $messageId, 'linea' => $phoneNumberId, 'telefono' => $telefono, 'texto' => $texto, 'vacante' => $contexto['vacante_id'] ?? null, 'uuid' => $contexto['vacante_uuid'] ?? null, 'detalle' => $this->json(['accion' => 'orientacion_sin_reiniciar_contexto', 'referencia_meta' => $referencia])]
        );
    }

    private function mensajeVacanteSeleccionada(string $tituloVacante, string $mensajeVacante): string
    {
        return "🎉 ¡Gracias por postularte a *{$tituloVacante}*!\n\n" . $mensajeVacante . "\n\n1. Enviar CV 📄\n2. Ver otras vacantes 💼\n3. Cancelar";
    }

    private function texto(array $message): string
    {
        $texto = (string) ($message['text']['body'] ?? $message['button']['text'] ?? $message['interactive']['button_reply']['title'] ?? $message['interactive']['list_reply']['title'] ?? '');
        return trim(preg_replace('/\s+/u', ' ', $texto) ?? '');
    }

    private function referencia(array $message): ?array
    {
        foreach (['referral', 'context'] as $campo) if (!empty($message[$campo]) && is_array($message[$campo])) return $message[$campo];
        return null;
    }

    private function normalizarTelefono(string $telefono): string
    {
        $telefono = preg_replace('/\D+/', '', $telefono) ?: '';
        return preg_match('/^521\d{10}$/', $telefono) === 1 ? '52' . substr($telefono, 3) : $telefono;
    }

    private function normalizarTexto(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    }

    private function json(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
