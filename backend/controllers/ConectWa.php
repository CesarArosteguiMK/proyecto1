<?php
namespace Controllers;

use Core\Controller;
use Models\ConectWa as Store;
use Services\ConectWaCloudApi;

final class ConectWa extends Controller
{
    public function index(): void
    {
        $this->set('titulo', 'Conect WA');
        $this->set('css', '<link rel="stylesheet" href="/assets/css/conect_wa/conect_wa.css?v=5">');
        $this->render('conect_wa');
    }

    public function lineas(): void { $this->json(['success' => true, 'datos' => (new ConectWaCloudApi())->lineas()]); }
    public function mensajes(): void { $this->json(['success' => true, 'datos' => (new Store())->mensajes($this->phoneNumberId($this->lineaSolicitada()), (int) ($_GET['limit'] ?? 100))]); }
    public function conversaciones(): void { $this->json(['success' => true, 'datos' => (new Store())->conversaciones($this->phoneNumberId($this->lineaSolicitada()), (int) ($_GET['limit'] ?? 100))]); }
    public function conversacion(): void
    {
        $telefono = preg_replace('/\D+/', '', (string) ($_GET['telefono'] ?? ''));
        $this->json(['success' => true, 'datos' => $telefono === '' ? [] : (new Store())->mensajesDeTelefono($this->phoneNumberId($this->lineaSolicitada()), $telefono, (int) ($_GET['limit'] ?? 250))]);
    }

    public function contacto(): void
    {
        try {
            $payload = json_decode((string) file_get_contents('php://input'), true) ?: [];
            $telefono = preg_replace('/\D+/', '', (string) ($payload['telefono'] ?? ''));
            if ($telefono === '') throw new \RuntimeException('Captura un teléfono válido.');
            (new Store())->guardarContacto($telefono, trim((string) ($payload['nombre'] ?? '')));
            $this->json(['success' => true]);
        } catch (\Throwable $e) {
            http_response_code(422); $this->json(['success' => false, 'mensaje' => $e->getMessage()]);
        }
    }

    public function enviar(): void
    {
        try {
            $payload = json_decode((string) file_get_contents('php://input'), true) ?: [];
            $telefono = preg_replace('/\D+/', '', (string) ($payload['telefono'] ?? ''));
            $mensaje = trim((string) ($payload['mensaje'] ?? ''));
            if ($telefono === '' || $mensaje === '') throw new \RuntimeException('Captura teléfono y mensaje.');
            (new Store())->guardarContacto($telefono);
            $this->json(['success' => true, 'datos' => (new ConectWaCloudApi())->enviarTexto($telefono, $mensaje, trim((string) ($payload['linea'] ?? '')))]);
        } catch (\Throwable $e) {
            http_response_code(422); $this->json(['success' => false, 'mensaje' => $e->getMessage()]);
        }
    }

    public function archivo(): void
    {
        $archivo = (new Store())->archivo($this->phoneNumberId($this->lineaSolicitada()), (int) ($_GET['id'] ?? 0));
        if (!$archivo || $archivo['estado'] !== 'descargado') { http_response_code(404); echo 'Archivo no disponible.'; return; }
        $nombreSeguro = basename((string) ($archivo['ruta_privada'] ?? ''));
        $ruta = dirname(__DIR__) . '/storage/conect_wa_archivos/' . $nombreSeguro;
        if ($nombreSeguro === '' || !is_file($ruta)) { http_response_code(404); echo 'Archivo no disponible.'; return; }
        $nombre = preg_replace('/[\\\\\/\r\n]+/', '_', (string) ($archivo['nombre_original'] ?? 'documento.pdf')) ?: 'documento.pdf';
        header('Content-Type: application/pdf');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($ruta));
        header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($nombre));
        readfile($ruta);
    }

    public function webhook(): void
    {
        $api = new ConectWaCloudApi();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $challenge = $api->verificar($_GET);
            if ($challenge === null) { http_response_code(403); echo 'Verification failed'; } else echo $challenge;
            return;
        }
        $raw = (string) file_get_contents('php://input');
        // Algunos proxys exponen el encabezado de firma bajo REDIRECT_HTTP_*.
        // Aceptamos ambas variantes sin relajar la validación HMAC de Meta.
        $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders(), CASE_LOWER) : [];
        $signature = (string) (
            $_SERVER['HTTP_X_HUB_SIGNATURE_256']
            ?? $_SERVER['REDIRECT_HTTP_X_HUB_SIGNATURE_256']
            ?? $headers['x-hub-signature-256']
            ?? ''
        );
        if (!$api->firmaValida($raw, $signature)) {
            // Diagnóstico temporal: no registra contenido, teléfonos, tokens ni firmas.
            // Permite saber si el rechazo proviene de WhatsApp y si apunta al número configurado.
            $evento = json_decode($raw, true) ?: [];
            $cambio = $evento['entry'][0]['changes'][0] ?? [];
            $metadata = $cambio['value']['metadata'] ?? [];
            $objeto = preg_replace('/[^a-z_]/i', '', (string) ($evento['object'] ?? 'desconocido')) ?: 'desconocido';
            $campo = preg_replace('/[^a-z_]/i', '', (string) ($cambio['field'] ?? 'sin_campo')) ?: 'sin_campo';
            $coincideNumero = $api->lineaPorPhoneNumberId((string) ($metadata['phone_number_id'] ?? '')) !== null ? 'si' : 'no';
            error_log(sprintf(
                '[ConectWa webhook rechazado] objeto=%s campo=%s numero_configurado=%s firma_presente=%s bytes=%d firma_fp=%s',
                $objeto,
                $campo,
                $coincideNumero,
                $signature === '' ? 'no' : 'si',
                strlen($raw),
                $signature === '' ? 'sin_firma' : substr(hash('sha256', $signature), 0, 12)
            ));
            http_response_code(401); echo 'Invalid signature'; return;
        }
        try { $api->procesar(json_decode($raw, true) ?: []); echo 'EVENT_RECEIVED'; }
        catch (\Throwable $e) { http_response_code(500); echo 'PROCESSING_ERROR'; }
    }

    private function lineaSolicitada(): string
    {
        return trim((string) ($_GET['linea'] ?? ''));
    }

    private function phoneNumberId(?string $lineaId = null): string
    {
        return (new ConectWaCloudApi())->phoneNumberId($lineaId);
    }

    private function json(array $data): void { header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); }
}
