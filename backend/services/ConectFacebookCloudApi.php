<?php

namespace Services;

use Core\EnvLoader;
use Models\ConectFacebook;

final class ConectFacebookCloudApi
{
    public function publicar(string $contenido, ?array $imagen = null): array
    {
        $contenido = trim($contenido);
        if ($contenido === '' && $imagen === null) throw new \RuntimeException('Escribe contenido o selecciona una imagen.');
        $pageId = $this->config('CONECT_FACEBOOK_PAGE_ID', $this->config('CONECT_MESSENGER_PAGE_ID'));
        $token = $this->config('CONECT_FACEBOOK_PAGE_ACCESS_TOKEN', $this->config('CONECT_MESSENGER_PAGE_ACCESS_TOKEN'));
        if ($pageId === '' || $token === '') throw new \RuntimeException('Faltan las credenciales de la Página de Facebook.');
        $version = $this->config('CONECT_FACEBOOK_GRAPH_VERSION', 'v26.0');
        if ($imagen !== null) {
            $response = $this->publicarImagen($version, $pageId, $token, $contenido, $imagen);
        } else {
            $context = stream_context_create(['http' => ['method' => 'POST', 'header' => "Authorization: Bearer {$token}\r\nContent-Type: application/json\r\n", 'content' => json_encode(['message' => $contenido], JSON_UNESCAPED_UNICODE), 'ignore_errors' => true, 'timeout' => 20]]);
            $response = json_decode((string) file_get_contents("https://graph.facebook.com/{$version}/{$pageId}/feed", false, $context), true);
        }
        if (!is_array($response) || isset($response['error']) || empty($response['id'])) {
            $error = (array) ($response['error'] ?? []);
            $detail = 'Facebook rechazó la publicación (' . ($error['code'] ?? 'sin-código') . '): ' . ($error['error_user_msg'] ?? $error['message'] ?? 'sin detalle');
            (new ConectFacebook())->registrarError($contenido, $detail);
            throw new \RuntimeException($detail);
        }
        (new ConectFacebook())->registrarPublicada((string) $response['id'], $contenido, $response, $imagen === null ? null : basename((string) $imagen['name']));
        return $response;
    }

    private function publicarImagen(string $version, string $pageId, string $token, string $contenido, array $imagen): array
    {
        if (($imagen['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($imagen['tmp_name'])) throw new \RuntimeException('No se pudo cargar la imagen seleccionada.');
        if ((int) ($imagen['size'] ?? 0) > 10 * 1024 * 1024) throw new \RuntimeException('La imagen no puede superar 10 MB.');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $imagen['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) throw new \RuntimeException('Usa una imagen JPG, PNG o GIF.');
        if (!function_exists('curl_init')) throw new \RuntimeException('PHP no tiene habilitado cURL para enviar imágenes.');
        $curl = curl_init("https://graph.facebook.com/{$version}/{$pageId}/photos");
        curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => ["Authorization: Bearer {$token}"], CURLOPT_POSTFIELDS => ['caption' => $contenido, 'published' => 'true', 'source' => new \CURLFile((string) $imagen['tmp_name'], $mime, basename((string) $imagen['name']))]]);
        $raw = curl_exec($curl); $error = curl_error($curl); curl_close($curl);
        if ($raw === false) throw new \RuntimeException('No fue posible cargar la imagen: ' . $error);
        return json_decode($raw, true);
    }
    private function config(string $key, string $default = ''): string
    {
        EnvLoader::load();
        $path = (string) (getenv('SPARTA_ENV_FILE') ?: ($_SERVER['SPARTA_ENV_FILE'] ?? ''));
        if ($path !== '' && is_readable($path)) foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line); if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$candidate, $value] = explode('=', $line, 2); if (trim($candidate) === $key) return trim($value);
        }
        $value = getenv($key); return $value === false || $value === '' ? $default : (string) $value;
    }
}
