<?php

namespace Services;

/**
 * Puente controlado entre un adjunto temporal de Leónidas y el lector de PDFs.
 * No consulta ni modifica la base de datos de Convenios.
 */
final class LeonidasConvenioDocumentService
{
    public function analizarAdjunto(string $token, int $actorId): array
    {
        if ($token === '' || $actorId <= 0) {
            throw new \RuntimeException('Falta el adjunto o el usuario que solicitó el convenio.');
        }

        $adjuntos = new LeonidasAttachmentService();
        $meta = $adjuntos->metadata($token, $actorId);
        if (strtolower((string) ($meta['extension'] ?? '')) !== 'pdf'
            || strtolower((string) ($meta['mime'] ?? '')) !== 'application/pdf') {
            throw new \RuntimeException('Adjunta un PDF de convenio de liquidación para continuar.');
        }

        $config = $this->configuracionApi();
        if ($config === null) {
            throw new \RuntimeException('El lector documental no está configurado. No se creó ningún convenio.');
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('El servidor no tiene disponible la conexión necesaria para leer el PDF.');
        }

        $ruta = (string) ($meta['ruta'] ?? '');
        $curl = curl_init(rtrim($config['base_url'], '/') . '/convenios/leer-pdf-liquidacion');
        if ($curl === false) {
            throw new \RuntimeException('No se pudo preparar la lectura del PDF.');
        }
        $archivo = new \CURLFile($ruta, 'application/pdf', (string) ($meta['nombre'] ?? 'convenio.pdf'));
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => ['documento' => $archivo],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'X-API-Key: ' . $config['api_key'],
            ],
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = trim((string) curl_error($curl));
        curl_close($curl);

        if ($body === false || $status !== 200) {
            error_log('[Leonidas convenio PDF] lector no disponible: HTTP ' . $status . ' ' . $error);
            throw new \RuntimeException('No se pudo leer el PDF del convenio. No se creó ningún convenio.');
        }
        $resultado = json_decode((string) $body, true);
        if (!is_array($resultado)) {
            throw new \RuntimeException('El lector documental devolvió una respuesta inválida. No se creó ningún convenio.');
        }
        return $resultado + [
            'archivo_hash' => (string) ($meta['hash'] ?? ''),
            'archivo_nombre' => (string) ($meta['nombre'] ?? ''),
        ];
    }

    private function configuracionApi(): ?array
    {
        $archivo = defined('RAIZ') ? RAIZ . '/config/config.ini' : dirname(__DIR__) . '/config/config.ini';
        if (!is_file($archivo)) {
            return null;
        }
        $config = @parse_ini_file($archivo, true);
        $url = trim((string) ($config['doc_verificacion']['api_url'] ?? ''));
        $apiKey = trim((string) ($config['doc_verificacion']['api_key'] ?? ''));
        if ($url === '' || $apiKey === '') {
            return null;
        }
        $url = trim($url, " \t\n\r\0\x0B\"'");
        $base = rtrim((string) preg_replace('#/verificar\s*$#i', '', $url), '/');
        if ($base === '') {
            return null;
        }
        if (!preg_match('#/api/v1$#i', $base)) {
            $base .= '/api/v1';
        }
        return ['base_url' => $base, 'api_key' => $apiKey];
    }
}
