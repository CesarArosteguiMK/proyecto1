<?php

namespace Services;

use Core\EnvLoader;
use Models\ConectWa;

require_once __DIR__ . '/ReclutamientoEntrevistaRespuesta.php';

final class ConectWaDocumentoRechazado extends \RuntimeException {}

/** Adaptador de Meta: valida webhooks y encapsula el envío oficial por Cloud API. */
final class ConectWaCloudApi
{
    /**
     * Devuelve las líneas configuradas sin exponer sus credenciales.
     * CONECT_WA_LINES_JSON permite crecer a varias líneas sin cambiar la
     * configuración existente: si no existe, se conserva la línea única.
     */
    public function lineas(): array
    {
        return array_map(static fn (array $linea): array => [
            'id' => $linea['id'],
            'nombre' => $linea['nombre'],
            'phone_number_id' => $linea['phone_number_id'],
            'activa' => $linea['activa'],
        ], $this->lineasConfiguradas());
    }

    public function linea(?string $lineaId = null): array
    {
        $lineas = $this->lineasConfiguradas();
        if ($lineas === []) throw new \RuntimeException('No hay líneas de WhatsApp configuradas.');
        $lineaId = trim((string) $lineaId);
        if ($lineaId === '') return $lineas[0];
        foreach ($lineas as $linea) {
            if (hash_equals($linea['id'], $lineaId)) return $linea;
        }
        throw new \RuntimeException('La línea de WhatsApp seleccionada no está configurada.');
    }

    public function lineaPorPhoneNumberId(string $phoneNumberId): ?array
    {
        $phoneNumberId = trim($phoneNumberId);
        foreach ($this->lineasConfiguradas() as $linea) {
            if ($phoneNumberId !== '' && hash_equals($linea['phone_number_id'], $phoneNumberId)) return $linea;
        }
        return null;
    }

    public function phoneNumberId(?string $lineaId = null): string
    {
        return $this->linea($lineaId)['phone_number_id'];
    }

    public function verificar(array $query): ?string
    {
        return (($query['hub_mode'] ?? '') === 'subscribe' && hash_equals($this->config('CONECT_WA_VERIFY_TOKEN'), (string) ($query['hub_verify_token'] ?? ''))) ? (string) ($query['hub_challenge'] ?? '') : null;
    }

    public function firmaValida(string $raw, string $signature): bool
    {
        $secret = $this->config('CONECT_WA_APP_SECRET');
        if ($secret === '' || $signature === '') {
            return false;
        }

        $computed = 'sha256=' . hash_hmac('sha256', $raw, $secret);
        return hash_equals($computed, $signature);
    }

    public function procesar(array $payload): void
    {
        $model = new ConectWa(); $procesado = false;
        foreach ((array) ($payload['entry'] ?? []) as $entry) foreach ((array) ($entry['changes'] ?? []) as $change) {
            $value = (array) ($change['value'] ?? []); $contacts = [];
            $origen = trim((string) ($value['metadata']['phone_number_id'] ?? ''));
            $linea = $this->lineaPorPhoneNumberId($origen);
            if ($linea === null) continue;
            $procesado = true;
            foreach ((array) ($value['contacts'] ?? []) as $contact) $contacts[(string) ($contact['wa_id'] ?? '')] = $contact;
            foreach ((array) ($value['messages'] ?? []) as $message) {
                $message['_contact'] = $contacts[(string) ($message['from'] ?? '')] ?? [];
                $message['_phone_number_id'] = $origen;
                $model->guardarMensaje($message, 'entrante');
                $textoEntrante = trim((string) ($message['text']['body'] ?? ''));
                try {
                    if ((new ReclutamientoEntrevistaRespuesta())->procesar($origen, (string) ($message['from'] ?? ''), $textoEntrante, (string) ($message['id'] ?? ''), $this, $linea)) {
                        continue;
                    }
                } catch (\Throwable $error) {
                    error_log('Conect WA: respuesta de entrevista omitida: ' . $error->getMessage());
                }
                $tipoEntrante = (string) ($message['type'] ?? '');
                if (($tipoEntrante === 'document' && strtolower(trim((string) ($message['document']['mime_type'] ?? ''))) !== 'application/pdf')
                    || in_array($tipoEntrante, ['image', 'video', 'audio', 'sticker'], true)) {
                    $this->responderDocumentoNoAceptado((string) ($message['from'] ?? ''), $linea, 'formato');
                    continue;
                }
                // La automatización nunca debe impedir que Meta reciba 200 por el webhook.
                try {
                    (new ConectWaReclutamientoAutomation())->procesar($message, $linea, $this);
                } catch (\Throwable $error) {
                    error_log('Conect WA: automatización de reclutamiento omitida: ' . $error->getMessage());
                }
            }
            foreach ((array) ($value['statuses'] ?? []) as $status) $model->guardarMensaje(['id' => $status['id'] ?? '', 'to' => $status['recipient_id'] ?? '', 'type' => 'status', '_phone_number_id' => $origen], 'saliente', (string) ($status['status'] ?? ''));
        }
        if ($procesado) {
            $model->guardarEvento($this->payloadParaBitacora($payload));
            foreach ((array) ($payload['entry'] ?? []) as $entry) foreach ((array) ($entry['changes'] ?? []) as $change) {
                $origen = trim((string) (($change['value']['metadata']['phone_number_id'] ?? '')));
                if ($this->lineaPorPhoneNumberId($origen) !== null) $this->descargarArchivosPendientes($origen);
            }
        }
    }

    public function enviarTexto(string $to, string $body, ?string $lineaId = null): array
    {
        $linea = $this->linea($lineaId);
        if (!$linea['activa']) throw new \RuntimeException('La línea de WhatsApp seleccionada aún no está habilitada para envíos.');
        $token = $this->config($linea['token_env']); $phoneId = $linea['phone_number_id'];
        if ($token === '' || $phoneId === '') throw new \RuntimeException('Falta la configuración de acceso para la línea de WhatsApp seleccionada.');
        $version = $this->config('CONECT_WA_GRAPH_VERSION', 'v25.0');
        $response = $this->request("https://graph.facebook.com/{$version}/{$phoneId}/messages", $token, ['messaging_product' => 'whatsapp', 'to' => preg_replace('/\D+/', '', $to), 'type' => 'text', 'text' => ['body' => $body]]);
        foreach ((array) ($response['messages'] ?? []) as $message) (new ConectWa())->guardarMensaje(['id' => $message['id'] ?? '', 'to' => $to, 'type' => 'text', 'text' => ['body' => $body], '_phone_number_id' => $phoneId], 'saliente', 'enviado');
        return $response;
    }

    /**
     * Envía una plantilla previamente aprobada en Meta. Se usa fuera de la
     * ventana de atención de 24 horas; el nombre se decide en el módulo que
     * solicita la comunicación, no se infiere desde el teléfono.
     */
    public function enviarPlantilla(string $to, string $plantilla, string $idioma = 'es_MX', array $componentes = [], ?string $lineaId = null): array
    {
        $linea = $this->linea($lineaId);
        if (!$linea['activa']) throw new \RuntimeException('La línea de WhatsApp seleccionada aún no está habilitada para envíos.');
        $plantilla = trim($plantilla);
        if ($plantilla === '') throw new \InvalidArgumentException('Indica la plantilla aprobada de Meta que debe utilizarse.');
        $token = $this->config($linea['token_env']); $phoneId = $linea['phone_number_id'];
        if ($token === '' || $phoneId === '') throw new \RuntimeException('Falta la configuración de acceso para la línea de WhatsApp seleccionada.');
        $version = $this->config('CONECT_WA_GRAPH_VERSION', 'v25.0');
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => preg_replace('/\D+/', '', $to),
            'type' => 'template',
            'template' => ['name' => $plantilla, 'language' => ['code' => trim($idioma) ?: 'es_MX']],
        ];
        if ($componentes !== []) $payload['template']['components'] = $componentes;
        $response = $this->request("https://graph.facebook.com/{$version}/{$phoneId}/messages", $token, $payload);
        foreach ((array) ($response['messages'] ?? []) as $message) {
            (new ConectWa())->guardarMensaje([
                'id' => $message['id'] ?? '', 'to' => $to, 'type' => 'template',
                'text' => ['body' => '[Plantilla: ' . $plantilla . ']'], '_phone_number_id' => $phoneId,
            ], 'saliente', 'enviado');
        }
        return $response;
    }

    /** Descarga solamente documentos PDF desde Meta a almacenamiento privado de Sparta. */
    public function descargarArchivosPendientes(?string $phoneNumberId = null): void
    {
        $linea = $phoneNumberId === null ? $this->linea() : $this->lineaPorPhoneNumberId($phoneNumberId);
        if ($linea === null) return;
        $token = $this->config($linea['token_env']);
        $phoneNumberId = $linea['phone_number_id'];
        if ($token === '' || $phoneNumberId === '') return;
        $version = $this->config('CONECT_WA_GRAPH_VERSION', 'v25.0');
        $store = new ConectWa();
        $dir = dirname(__DIR__) . '/storage/conect_wa_archivos';
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) return;
        foreach ($store->archivosPendientes($phoneNumberId) as $archivo) {
            $id = (int) ($archivo['id'] ?? 0); $mediaId = trim((string) ($archivo['media_id'] ?? ''));
            try {
                if ($id <= 0 || $mediaId === '') throw new \RuntimeException('ID de medio no disponible.');
                $meta = $this->get("https://graph.facebook.com/{$version}/" . rawurlencode($mediaId), $token);
                $mime = strtolower(trim((string) ($meta['mime_type'] ?? $archivo['mime_type'] ?? '')));
                $url = trim((string) ($meta['url'] ?? ''));
                if ($mime !== 'application/pdf') {
                    $this->rechazarArchivo($store, $id, (string) ($archivo['telefono'] ?? ''), $linea, 'formato');
                    continue;
                }
                $tamanoReportado = filter_var($meta['file_size'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                if ($tamanoReportado !== false && $tamanoReportado > 15 * 1024 * 1024) {
                    $this->rechazarArchivo($store, $id, (string) ($archivo['telefono'] ?? ''), $linea, 'tamano');
                    continue;
                }
                if ($url === '') throw new \RuntimeException('Meta no devolvió la URL del documento.');
                try {
                    $contenido = $this->descargar($url, $token, 15 * 1024 * 1024);
                } catch (ConectWaDocumentoRechazado) {
                    $this->rechazarArchivo($store, $id, (string) ($archivo['telefono'] ?? ''), $linea, 'tamano');
                    continue;
                }
                if (strlen($contenido) === 0 || substr($contenido, 0, 4) !== '%PDF') {
                    $this->rechazarArchivo($store, $id, (string) ($archivo['telefono'] ?? ''), $linea, 'formato');
                    continue;
                }
                $nombre = bin2hex(random_bytes(16)) . '.pdf';
                $ruta = $dir . DIRECTORY_SEPARATOR . $nombre;
                if (@file_put_contents($ruta, $contenido, LOCK_EX) === false) throw new \RuntimeException('No fue posible guardar el documento.');
                $store->marcarArchivo($id, 'descargado', $nombre, strlen($contenido));
                try {
                    require_once __DIR__ . '/ConectWaCvReclutamiento.php';
                    $resultadoCv = (new ConectWaCvReclutamiento())->procesarArchivoDescargado($id, $ruta);
                    $telefono = trim((string) ($archivo['telefono'] ?? ''));
                    if ($telefono !== '') {
                        $titulo = trim((string) ($resultadoCv['vacante'] ?? 'la vacante seleccionada'));
                        $respuesta = match ((string) ($resultadoCv['estado'] ?? '')) {
                            'completado' => "🎉 ¡Gracias! Recibimos tu CV para *{$titulo}*. ✅ Ya registramos tu postulación y nuestro equipo revisará la información para continuar con el proceso.",
                            'duplicado' => "✅ ¡Gracias! Ya contamos con una postulación registrada para *{$titulo}*. Conservamos tu información en el proceso correspondiente.",
                            'sin_seleccion' => '📄 ¡Gracias! Recibimos tu CV. Para relacionarlo correctamente, responde primero con el número de la vacante que te interesa y vuelve a enviarlo.',
                            'vacante_cerrada' => '⚠️ La vacante que seleccionaste ya no está disponible. Escribe *VACANTES* para consultar las opciones vigentes. 💼',
                            default => '',
                        };
                        if ($respuesta !== '') $this->enviarTexto($telefono, $respuesta, (string) $linea['id']);
                    }
                } catch (\Throwable $error) {
                    error_log('Conect WA: PDF recibido, pero no se pudo integrar a Reclutamiento: ' . $error->getMessage());
                    $this->responderCvRecibidoConRevision((string) ($archivo['telefono'] ?? ''), $linea);
                }
            } catch (\Throwable $e) {
                $store->marcarArchivo($id, 'error', null, null, substr($e->getMessage(), 0, 500));
                $this->responderDocumentoNoAceptado((string) ($archivo['telefono'] ?? ''), $linea, 'validacion');
                error_log('Conect WA: no fue posible validar un documento entrante.');
            }
        }
    }

    private function request(string $url, string $token, array $payload): array
    {
        $context = stream_context_create(['http' => ['method' => 'POST', 'header' => "Authorization: Bearer {$token}\r\nContent-Type: application/json\r\n", 'content' => json_encode($payload), 'ignore_errors' => true, 'timeout' => 20]]);
        $raw = file_get_contents($url, false, $context); $data = json_decode((string) $raw, true);
        if (!is_array($data) || isset($data['error'])) {
            $error = (array) ($data['error'] ?? []);
            $code = (string) ($error['code'] ?? 'sin-codigo');
            $detail = trim((string) ($error['error_user_msg'] ?? $error['message'] ?? 'Meta no devolvió el detalle del rechazo.'));
            $subcode = isset($error['error_subcode']) ? ' / subcódigo ' . $error['error_subcode'] : '';
            throw new \RuntimeException("Meta rechazó el envío (código #{$code}{$subcode}): {$detail}");
        }
        return $data;
    }

    private function get(string $url, string $token): array
    {
        $raw = $this->descargar($url, $token);
        $data = json_decode($raw, true);
        if (!is_array($data) || isset($data['error'])) throw new \RuntimeException((string) (($data['error']['message'] ?? 'Meta no devolvió información del archivo.')));
        return $data;
    }

    private function descargar(string $url, string $token, ?int $maxBytes = null): string
    {
        $context = stream_context_create(['http' => ['method' => 'GET', 'header' => "Authorization: Bearer {$token}\r\n", 'ignore_errors' => true, 'timeout' => 30]]);
        $stream = @fopen($url, 'rb', false, $context);
        if ($stream === false) throw new \RuntimeException('No fue posible descargar el archivo desde Meta.');
        $raw = '';
        try {
            while (!feof($stream)) {
                $chunk = fread($stream, 8192);
                if ($chunk === false) throw new \RuntimeException('No fue posible leer el archivo desde Meta.');
                if ($maxBytes !== null && strlen($raw) + strlen($chunk) > $maxBytes) {
                    throw new ConectWaDocumentoRechazado('El archivo supera el límite permitido.');
                }
                $raw .= $chunk;
            }
        } finally {
            fclose($stream);
        }
        return $raw;
    }

    private function rechazarArchivo(ConectWa $store, int $archivoId, string $telefono, array $linea, string $motivo): void
    {
        $store->eliminarArchivoPendiente($archivoId);
        $this->responderDocumentoNoAceptado($telefono, $linea, $motivo);
        error_log('Conect WA: documento rechazado antes de guardarse. Motivo=' . $motivo);
    }

    private function responderDocumentoNoAceptado(string $telefono, array $linea, string $motivo): void
    {
        $telefono = preg_replace('/\D+/', '', $telefono) ?? '';
        if ($telefono === '' || empty($linea['activa'])) return;
        $mensaje = match ($motivo) {
            'tamano' => '📄 Tu archivo supera el límite permitido de 15 MB. Por favor envía una versión de tu CV en formato PDF con un tamaño menor.',
            'validacion' => '⚠️ No pudimos validar tu archivo en este momento. Por favor intenta enviarlo nuevamente en formato PDF.',
            default => '📄 Por seguridad, sólo podemos recibir tu CV en formato PDF. Por favor envíalo nuevamente como archivo PDF.',
        };
        try {
            $this->enviarTexto($telefono, $mensaje, (string) $linea['id']);
        } catch (\Throwable $error) {
            error_log('Conect WA: no fue posible enviar la respuesta de validación de documento.');
        }
    }

    private function responderCvRecibidoConRevision(string $telefono, array $linea): void
    {
        $telefono = preg_replace('/\D+/', '', $telefono) ?? '';
        if ($telefono === '' || empty($linea['activa'])) return;
        try {
            $this->enviarTexto($telefono, '📄 ¡Gracias! Recibimos tu CV. Nuestro equipo revisará la información para continuar con el proceso. ✨', (string) $linea['id']);
        } catch (\Throwable $error) {
            error_log('Conect WA: no fue posible confirmar la recepción del CV.');
        }
    }

    private function payloadParaBitacora(array $payload): array
    {
        foreach ((array) ($payload['entry'] ?? []) as $entrada => $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $cambio => $change) {
                foreach ((array) ($change['value']['messages'] ?? []) as $mensaje => $message) {
                    if (isset($message['document'])) unset($payload['entry'][$entrada]['changes'][$cambio]['value']['messages'][$mensaje]['document']);
                }
            }
        }
        return $payload;
    }

    /**
     * Lee las credenciales del archivo seguro en cada solicitud. Esto permite
     * rotar un secreto del mÃ³dulo sin reiniciar Apache/PHP-FPM.
     */
    private function config(string $key, string $default = ''): string
    {
        EnvLoader::load();
        // Sparta usa un único archivo seguro compartido. Se consulta primero
        // para impedir que una variable heredada por Apache/PHP tome la
        // configuración de otro sitio o de una prueba anterior.
        $paths = array_values(array_unique(array_filter([
            'C:\\xampp\\secure\\sparta_ledger.env',
            (string) ($_SERVER['SPARTA_ENV_FILE'] ?? ''),
            (string) (getenv('SPARTA_ENV_FILE') ?: ''),
        ])));

        foreach ($paths as $path) {
            if (!is_readable($path)) continue;
            $lines = file($path, FILE_IGNORE_NEW_LINES);
            foreach ($lines ?: [] as $index => $line) {
                if ($index === 0) $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                [$candidate, $value] = explode('=', $line, 2);
                if (trim($candidate) !== $key) continue;
                $value = trim($value);
                if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) $value = substr($value, 1, -1);
                $resolved = str_replace(['\\"', '\\\\'], ['"', '\\'], $value);
                return $resolved;
            }
        }
        $value = getenv($key);
        return $value === false ? $default : (string) $value;
    }

    /** @return array<int, array{id:string,nombre:string,phone_number_id:string,token_env:string,activa:bool}> */
    private function lineasConfiguradas(): array
    {
        $raw = trim($this->config('CONECT_WA_LINES_JSON'));
        $decoded = $raw === '' ? [] : json_decode($raw, true);
        $lineas = [];
        if (is_array($decoded)) foreach ($decoded as $item) {
            if (!is_array($item)) continue;
            $id = preg_replace('/[^a-z0-9_-]/i', '', trim((string) ($item['id'] ?? ''))) ?: '';
            $phoneId = trim((string) ($item['phone_number_id'] ?? ''));
            if ($id === '' || $phoneId === '') continue;
            $lineas[] = [
                'id' => $id,
                'nombre' => trim((string) ($item['nombre'] ?? $id)) ?: $id,
                'phone_number_id' => $phoneId,
                'token_env' => preg_replace('/[^A-Z0-9_]/', '', strtoupper(trim((string) ($item['token_env'] ?? 'CONECT_WA_ACCESS_TOKEN')))) ?: 'CONECT_WA_ACCESS_TOKEN',
                'activa' => !array_key_exists('activa', $item) || filter_var($item['activa'], FILTER_VALIDATE_BOOLEAN),
            ];
        }
        if ($lineas !== []) return $lineas;
        $phoneId = trim($this->config('CONECT_WA_PHONE_NUMBER_ID'));
        return $phoneId === '' ? [] : [[
            'id' => 'principal',
            'nombre' => 'Línea principal',
            'phone_number_id' => $phoneId,
            'token_env' => 'CONECT_WA_ACCESS_TOKEN',
            'activa' => true,
        ]];
    }
}
