<?php

namespace Services;

use Core\EnvLoader;
use Models\ConectMessenger;

/** Punto único para la futura comunicación con Messenger Platform. */
final class ConectMessengerCloudApi
{
    public function estado(): array { return (new ConectMessenger())->estado(); }

    public function verificar(array $query): ?string
    {
        $token = $this->config('CONECT_MESSENGER_VERIFY_TOKEN', $this->config('CONECT_WA_VERIFY_TOKEN'));
        return (($query['hub_mode'] ?? '') === 'subscribe' && $token !== '' && hash_equals($token, (string) ($query['hub_verify_token'] ?? '')))
            ? (string) ($query['hub_challenge'] ?? '') : null;
    }

    public function firmaValida(string $raw, string $signature): bool
    {
        $secret = $this->config('CONECT_MESSENGER_APP_SECRET', $this->config('CONECT_WA_APP_SECRET'));
        return $secret !== '' && hash_equals('sha256=' . hash_hmac('sha256', $raw, $secret), $signature);
    }

    public function procesar(array $payload): void
    {
        (new ConectMessenger())->guardarWebhook($payload);
        $this->enriquecerContactosPendientes();
    }

    /** Recupera el nombre público permitido por Messenger para cada PSID. */
    public function enriquecerContactosPendientes(): void
    {
        $token = $this->config('CONECT_MESSENGER_PAGE_ACCESS_TOKEN');
        if ($token === '') return;
        $store = new ConectMessenger();
        foreach ($store->contactosSinNombre() as $contacto) {
            $psid = trim((string) ($contacto['contacto_id'] ?? ''));
            if ($psid === '') continue;
            $url = 'https://graph.facebook.com/' . rawurlencode($this->config('CONECT_MESSENGER_GRAPH_VERSION', 'v26.0')) . '/' . rawurlencode($psid) . '?fields=first_name,last_name,name&access_token=' . rawurlencode($token);
            $raw = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]));
            $perfil = json_decode((string) $raw, true);
            if (!is_array($perfil) || isset($perfil['error'])) continue;
            $nombre = trim((string) ($perfil['name'] ?? trim((string) ($perfil['first_name'] ?? '') . ' ' . (string) ($perfil['last_name'] ?? ''))));
            $store->guardarPerfil($psid, $nombre);
        }
    }

    public function enviarTexto(string $contactoId, string $texto): array
    {
        $token = $this->config('CONECT_MESSENGER_PAGE_ACCESS_TOKEN');
        $pageId = $this->config('CONECT_MESSENGER_PAGE_ID');
        if ($token === '' || $pageId === '') throw new \RuntimeException('Faltan CONECT_MESSENGER_PAGE_ID o CONECT_MESSENGER_PAGE_ACCESS_TOKEN.');
        $version = $this->config('CONECT_MESSENGER_GRAPH_VERSION', 'v26.0');
        $context = stream_context_create(['http' => ['method' => 'POST', 'header' => "Authorization: Bearer {$token}\r\nContent-Type: application/json\r\n", 'content' => json_encode(['recipient' => ['id' => $contactoId], 'messaging_type' => 'RESPONSE', 'message' => ['text' => $texto]]), 'ignore_errors' => true, 'timeout' => 20]]);
        $raw = file_get_contents("https://graph.facebook.com/{$version}/{$pageId}/messages", false, $context);
        $data = json_decode((string) $raw, true);
        if (!is_array($data) || isset($data['error'])) {
            $error = (array) ($data['error'] ?? []);
            throw new \RuntimeException('Meta rechazó el envío (' . ($error['code'] ?? 'sin-código') . '): ' . ($error['error_user_msg'] ?? $error['message'] ?? 'sin detalle'));
        }
        (new ConectMessenger())->guardarSaliente((string) ($data['message_id'] ?? ''), $contactoId, $texto);
        return $data;
    }

    private function config(string $key, string $default = ''): string
    {
        EnvLoader::load();
        $path = (string) (getenv('SPARTA_ENV_FILE') ?: ($_SERVER['SPARTA_ENV_FILE'] ?? ''));
        if ($path !== '' && is_readable($path)) foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$candidate, $value] = explode('=', $line, 2);
            if (trim($candidate) === $key) return trim($value);
        }
        $value = getenv($key);
        return $value === false || $value === '' ? $default : (string) $value;
    }
}
