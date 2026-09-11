<?php

namespace Controllers;

use Core\Controller;
use Models\ConectMessenger as Store;
use Services\ConectMessengerCloudApi;

final class ConectMessenger extends Controller
{
    public function index(): void
    {
        $this->set('titulo', 'Conect Messenger');
        $this->set('css', '<link rel="stylesheet" href="/assets/css/conect_messenger/conect_messenger.css?v=1">');
        $this->render('conect_messenger');
    }

    public function estado(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'datos' => (new ConectMessengerCloudApi())->estado()], JSON_UNESCAPED_UNICODE);
    }

    public function webhook(): void
    {
        $api = new ConectMessengerCloudApi();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $challenge = $api->verificar($_GET);
            if ($challenge === null) { http_response_code(403); echo 'Verification failed'; } else echo $challenge;
            return;
        }
        $raw = (string) file_get_contents('php://input');
        if (!$api->firmaValida($raw, (string) ($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? ''))) { http_response_code(401); echo 'Invalid signature'; return; }
        try { $api->procesar(json_decode($raw, true) ?: []); echo 'EVENT_RECEIVED'; }
        catch (\Throwable $e) { http_response_code(500); echo 'PROCESSING_ERROR'; }
    }

    public function conversaciones(): void
    {
        (new ConectMessengerCloudApi())->enriquecerContactosPendientes();
        $this->json(['success' => true, 'datos' => (new Store())->conversaciones()]);
    }
    public function conversacion(): void
    {
        $contacto = trim((string) ($_GET['contacto'] ?? ''));
        $this->json(['success' => true, 'datos' => $contacto === '' ? [] : (new Store())->mensajesDeContacto($contacto)]);
    }
    public function enviar(): void
    {
        try {
            $payload = json_decode((string) file_get_contents('php://input'), true) ?: [];
            $contacto = trim((string) ($payload['contacto'] ?? ''));
            $mensaje = trim((string) ($payload['mensaje'] ?? ''));
            if ($contacto === '' || $mensaje === '') throw new \RuntimeException('Selecciona una conversación y escribe el mensaje.');
            $this->json(['success' => true, 'datos' => (new ConectMessengerCloudApi())->enviarTexto($contacto, $mensaje)]);
        } catch (\Throwable $e) { http_response_code(422); $this->json(['success' => false, 'mensaje' => $e->getMessage()]); }
    }

    private function json(array $data): void { header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); }
}
