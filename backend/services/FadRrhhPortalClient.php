<?php

namespace Services;

interface FadRrhhHttpTransport
{
    /** @return array{status:int,headers:array<string,string>,body:string} */
    public function request(string $method, string $url, array $headers = [], $body = null): array;
}

final class FadRrhhCurlTransport implements FadRrhhHttpTransport
{
    public function request(string $method, string $url, array $headers = [], $body = null): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('La extensión cURL de PHP no está disponible.');
        }
        $responseHeaders = [];
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                $length = strlen($line);
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $length;
            },
        ]);
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }
        $responseBody = curl_exec($handle);
        if ($responseBody === false) {
            $error = curl_error($handle);
            curl_close($handle);
            throw new \RuntimeException('No fue posible comunicarse con FAD: ' . $error);
        }
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);
        return ['status' => $status, 'headers' => $responseHeaders, 'body' => (string) $responseBody];
    }
}

final class FadRrhhPortalClient
{
    private FadRrhhHttpTransport $http;
    private string $apiBase;
    private string $portalBase;
    private ?array $portalBootstrap = null;

    public function __construct(
        ?FadRrhhHttpTransport $http = null,
        string $apiBase = 'https://api.firmaautografa.com',
        string $portalBase = 'https://clientes.firmaautografa.com'
    ) {
        $this->http = $http ?? new FadRrhhCurlTransport();
        $this->apiBase = $this->validatedBase($apiBase, 'api.firmaautografa.com');
        $this->portalBase = $this->validatedBase($portalBase, 'clientes.firmaautografa.com');
    }

    /**
     * Replica el inicio de sesión del portal sin persistir sus constantes públicas.
     * Las constantes se leen en memoria desde el bundle vigente del propio portal.
     */
    public function authenticate(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            throw new \RuntimeException('Faltan las credenciales del portal FAD RRHH.');
        }
        $bootstrap = $this->loadPortalBootstrap();
        $payload = json_encode([
            'grant_type' => 'password',
            'username' => $username,
            'password' => $password,
        ], JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            throw new \RuntimeException('No se pudo preparar la autenticación FAD.');
        }
        $cipher = openssl_encrypt(
            $payload,
            'aes-128-cbc',
            $bootstrap['login_key'],
            OPENSSL_RAW_DATA,
            $bootstrap['login_iv']
        );
        if ($cipher === false) {
            throw new \RuntimeException('No se pudo cifrar la autenticación FAD.');
        }
        $response = $this->http->request(
            'POST',
            $this->api('/authorization-server/oauth/token'),
            ['Authorization: ' . $bootstrap['authorization'], 'Content-Type: text/plain'],
            base64_encode($cipher)
        );
        $json = $this->jsonResponse($response, 'autenticar con FAD');
        $token = trim((string) ($json['access_token'] ?? $json['data']['access_token'] ?? ''));
        if ($token === '') {
            throw new \RuntimeException('FAD no devolvió un token de acceso.');
        }
        return [
            'access_token' => $token,
            'expires_in' => (int) ($json['expires_in'] ?? 0),
            'token_type' => (string) ($json['token_type'] ?? 'bearer'),
        ];
    }

    public function getCurrentUser(string $token): array
    {
        $uuid = $this->uuidV4();
        $response = $this->http->request(
            'GET',
            $this->api('/clients/users/' . rawurlencode($uuid)),
            $this->bearerHeaders($token)
        );
        $json = $this->jsonResponse($response, 'consultar el usuario FAD');
        $data = is_array($json['data'] ?? null) ? $json['data'] : $json;
        $userId = trim((string) ($data['userId'] ?? $data['id'] ?? ''));
        if ($userId === '') {
            throw new \RuntimeException('FAD no devolvió el identificador del usuario.');
        }
        return ['userId' => $userId];
    }

    public function getRequisitionTypes(string $token): array
    {
        return $this->dataList($this->authorizedJson('GET', '/clients/requisitions/types', $token));
    }

    public function getLifeTimes(string $token): array
    {
        return $this->dataList($this->authorizedJson('GET', '/clients/requisitions/lifetimes', $token));
    }

    public function getSigners(string $token, string $userId): array
    {
        return $this->dataList($this->authorizedJson(
            'GET',
            '/clients/users/' . rawurlencode($userId) . '/signers',
            $token
        ));
    }

    /** Consulta documentos existentes sin crear ni modificar recursos en FAD. */
    public function getDocuments(string $token, string $userId): array
    {
        return $this->dataList($this->authorizedJson(
            'GET',
            '/clients/users/' . rawurlencode($userId) . '/documents',
            $token
        ));
    }

    /** Consulta solicitudes existentes sin crear ni modificar recursos en FAD. */
    public function getRequisitions(string $token, string $userId): array
    {
        return $this->dataList($this->authorizedJson(
            'GET',
            '/clients/users/' . rawurlencode($userId) . '/requisitions',
            $token
        ));
    }

    public function uploadDocument(string $token, string $userId, string $pdfPath, string $fileName): array
    {
        if (!is_file($pdfPath) || !is_readable($pdfPath)) {
            throw new \RuntimeException('El contrato PDF no está disponible para cargar.');
        }
        $response = $this->http->request(
            'POST',
            $this->api('/clients/users/' . rawurlencode($userId) . '/documents'),
            $this->bearerHeaders($token),
            ['files' => new \CURLFile($pdfPath, 'application/pdf', $fileName)]
        );
        return $this->jsonResponse($response, 'cargar el contrato en FAD');
    }

    public function createSigner(string $token, string $userId, array $signer): array
    {
        return $this->authorizedJson(
            'POST',
            '/clients/users/' . rawurlencode($userId) . '/signers',
            $token,
            $signer,
            'registrar al firmante en FAD'
        );
    }

    public function createRequisition(string $token, string $userId, array $requisition): array
    {
        return $this->authorizedJson(
            'POST',
            '/clients/users/' . rawurlencode($userId) . '/requisitions',
            $token,
            $requisition,
            'crear la solicitud de firmas en FAD'
        );
    }

    public function getRequisitionInfo(string $token, string $requisitionId): array
    {
        return $this->authorizedJson(
            'GET',
            '/clients/requisitions/' . rawurlencode($requisitionId) . '/info',
            $token
        );
    }

    public function downloadSignedPdf(string $token, string $requisitionId): string
    {
        $response = $this->http->request(
            'GET',
            $this->api('/cloud/getBackUp/' . rawurlencode($requisitionId) . '.pdf'),
            $this->bearerHeaders($token)
        );
        if ($response['status'] < 200 || $response['status'] >= 300) {
            throw new \RuntimeException('FAD no permitió descargar el PDF firmado.');
        }
        $body = (string) $response['body'];
        if (!str_starts_with($body, '%PDF-')) {
            throw new \RuntimeException('La respuesta de FAD no contiene un PDF válido.');
        }
        return $body;
    }

    /**
     * Obtiene el manifiesto de evidencias que usa el visor FAD del portal.
     * Es una consulta de solo lectura y no crea ni consume solicitudes.
     */
    public function getSignedFadManifest(string $token, string $requisitionId): array
    {
        $requisitionId = trim($requisitionId);
        if ($requisitionId === '') {
            throw new \InvalidArgumentException('Se requiere la solicitud FAD firmada.');
        }
        return $this->authorizedJson(
            'GET',
            '/views/viewFad/' . rawurlencode($requisitionId),
            $token,
            null,
            'consultar las evidencias finales de FAD'
        );
    }

    public function downloadSignedPdfFromManifest(string $token, string $requisitionId): string
    {
        $manifest = $this->getSignedFadManifest($token, $requisitionId);
        $url = trim((string) ($manifest['data']['pdf'] ?? ''));
        if ($url === '') {
            throw new \RuntimeException('FAD no publico el PDF final en su manifiesto de evidencias.');
        }
        $pdf = $this->downloadSignedFadArtifact($token, $url);
        if (!str_starts_with($pdf, '%PDF-')) {
            throw new \RuntimeException('El manifiesto FAD no contiene un PDF firmado valido.');
        }
        return $pdf;
    }

    /**
     * FAD publica por separado el PDF base, las firmas y las evidencias de
     * video, audio, trazo y conservacion. Este metodo genera el PDF completo
     * que Capital Humano conserva en el expediente.
     */
    public function downloadVisiblySignedPdfFromManifest(
        string $token,
        string $requisitionId,
        array $template,
        string $signingOrder = 'WORKER_FIRST'
    ): string {
        $manifest = $this->getSignedFadManifest($token, $requisitionId);
        $data = is_array($manifest['data'] ?? null) ? $manifest['data'] : [];
        $pdfUrl = trim((string) ($data['pdf'] ?? ''));
        if ($pdfUrl === '') {
            throw new \RuntimeException('FAD no publico el PDF final en su manifiesto de evidencias.');
        }
        $artifacts = [];
        foreach ((array) ($data['items'] ?? []) as $item) {
            if (!is_array($item)) continue;
            $name = strtoupper(trim((string) ($item['name'] ?? '')));
            $type = strtolower(trim((string) ($item['type'] ?? '')));
            $url = trim((string) ($item['url'] ?? ''));
            if ($name === '' || $type === '' || $url === '') continue;
            $artifacts[$name . ':' . $type] = $url;
        }
        if (empty($artifacts['1_SIGNIMAGE:png']) || empty($artifacts['2_SIGNIMAGE:png'])) {
            throw new \RuntimeException(
                'FAD marco la solicitud como firmada, pero aun no publico las dos imagenes de firma.'
            );
        }
        foreach (['1', '2'] as $signerNumber) {
            if (empty($artifacts[$signerNumber . '_VIDEO:mov'])
                || empty($artifacts[$signerNumber . '_AUDIO:mov'])
                || empty($artifacts[$signerNumber . '_SIGN:mov'])) {
                throw new \RuntimeException(
                    'FAD marco la solicitud como firmada, pero aun no publico el video, audio y trazo de cada firmante.'
                );
            }
        }
        if (empty($artifacts['HASH:txt']) || empty($artifacts['CONSTANCY:con'])
            || empty($artifacts['TAR:tar'])) {
            throw new \RuntimeException(
                'FAD marco la solicitud como firmada, pero aun no publico su paquete completo, codigo y constancia de conservacion.'
            );
        }

        $basePdf = $this->downloadSignedFadArtifact($token, $pdfUrl);
        $firstSignature = $this->downloadSignedFadArtifact($token, $artifacts['1_SIGNIMAGE:png']);
        $secondSignature = $this->downloadSignedFadArtifact($token, $artifacts['2_SIGNIMAGE:png']);
        $verificationCode = strtolower(trim($this->downloadSignedFadArtifact($token, $artifacts['HASH:txt'])));
        if (preg_match('/^[a-f0-9]{64}$/', $verificationCode) !== 1) {
            throw new \RuntimeException('FAD devolvio un codigo de verificacion final invalido.');
        }
        $constancy = $this->downloadSignedFadArtifact($token, $artifacts['CONSTANCY:con']);
        if (strlen($constancy) < 512) {
            throw new \RuntimeException('FAD devolvio una constancia de conservacion incompleta.');
        }
        $officialPackage = $this->downloadSignedFadArtifact($token, $artifacts['TAR:tar']);
        if (!hash_equals($verificationCode, hash('sha256', $officialPackage))) {
            throw new \RuntimeException('El paquete final FAD no coincide con su codigo de verificacion.');
        }
        $media = $this->extractTarFiles($officialPackage, [
            '1_VIDEO.mov', '2_VIDEO.mov',
            '1_AUDIO.mov', '2_AUDIO.mov',
            '1_SIGN.mov', '2_SIGN.mov',
        ]);
        $legalFirst = strtoupper(trim($signingOrder)) === 'LEGAL_FIRST';
        $workerSignature = $legalFirst ? $secondSignature : $firstSignature;
        $legalSignature = $legalFirst ? $firstSignature : $secondSignature;
        $workerVideo = $legalFirst ? $media['2_VIDEO.mov'] : $media['1_VIDEO.mov'];
        $legalVideo = $legalFirst ? $media['1_VIDEO.mov'] : $media['2_VIDEO.mov'];
        $workerAudio = $legalFirst ? $media['2_AUDIO.mov'] : $media['1_AUDIO.mov'];
        $legalAudio = $legalFirst ? $media['1_AUDIO.mov'] : $media['2_AUDIO.mov'];
        $workerSignatureTrace = $legalFirst ? $media['2_SIGN.mov'] : $media['1_SIGN.mov'];
        $legalSignatureTrace = $legalFirst ? $media['1_SIGN.mov'] : $media['2_SIGN.mov'];

        return (new FadRrhhSignedPdfComposer())->compose(
            $basePdf,
            $workerSignature,
            $legalSignature,
            $template,
            $workerVideo,
            $legalVideo,
            $workerAudio,
            $legalAudio,
            $workerSignatureTrace,
            $legalSignatureTrace,
            $constancy,
            $verificationCode
        );
    }

    /**
     * Descarga un archivo señalado por el manifiesto FAD. Solo admite rutas
     * de lectura del API oficial para evitar convertir este método en un
     * descargador arbitrario.
     */
    public function downloadSignedFadArtifact(string $token, string $url): string
    {
        $parts = parse_url(trim($url));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        if ($scheme !== 'https'
            || $host !== 'api.firmaautografa.com'
            || !str_starts_with($path, '/views/getFile/')) {
            throw new \InvalidArgumentException('La evidencia no pertenece al repositorio seguro de FAD.');
        }
        $response = $this->http->request('GET', trim($url), $this->bearerHeaders($token));
        if ($response['status'] < 200 || $response['status'] >= 300) {
            throw new \RuntimeException('FAD no permitio descargar una evidencia final.');
        }
        $body = (string) $response['body'];
        if ($body === '') {
            throw new \RuntimeException('FAD devolvio una evidencia final vacia.');
        }
        return $body;
    }

    /**
     * Extrae un conjunto cerrado de archivos del TAR oficial sin escribir el
     * contenido completo en el sistema de archivos ni aceptar rutas externas.
     */
    private function extractTarFiles(string $tar, array $expectedNames): array
    {
        $length = strlen($tar);
        if ($length < 1024 || $length > 134217728) {
            throw new \RuntimeException('El paquete final FAD tiene un tamano no permitido.');
        }
        $expected = [];
        foreach ($expectedNames as $name) {
            $clean = basename(str_replace('\\', '/', (string) $name));
            if ($clean === '') continue;
            $expected[strtoupper($clean)] = $clean;
        }
        $found = [];
        for ($offset = 0; $offset + 512 <= $length;) {
            $header = substr($tar, $offset, 512);
            if ($header === str_repeat("\0", 512)) break;
            $name = rtrim(substr($header, 0, 100), "\0 ");
            $prefix = rtrim(substr($header, 345, 155), "\0 ");
            if ($prefix !== '') $name = $prefix . '/' . $name;
            $sizeField = trim(substr($header, 124, 12), "\0 ");
            if ($sizeField === '' || preg_match('/^[0-7]+$/', $sizeField) !== 1) {
                throw new \RuntimeException('El paquete final FAD contiene una entrada TAR invalida.');
            }
            $size = octdec($sizeField);
            $dataOffset = $offset + 512;
            if ($size < 0 || $dataOffset + $size > $length) {
                throw new \RuntimeException('El paquete final FAD esta incompleto.');
            }
            $type = $header[156] ?? "\0";
            $baseName = basename(str_replace('\\', '/', $name));
            $key = strtoupper($baseName);
            if (($type === "\0" || $type === '0') && isset($expected[$key])) {
                if (isset($found[$expected[$key]])) {
                    throw new \RuntimeException('El paquete final FAD contiene evidencias duplicadas.');
                }
                $found[$expected[$key]] = substr($tar, $dataOffset, $size);
            }
            $offset = $dataOffset + ((int) ceil($size / 512) * 512);
        }
        $missing = array_values(array_diff(array_values($expected), array_keys($found)));
        if ($missing) {
            throw new \RuntimeException(
                'El paquete final FAD no contiene todas las evidencias originales de ambos firmantes.'
            );
        }
        return $found;
    }

    /**
     * Descarga el paquete oficial de una o varias solicitudes firmadas. El
     * portal usa este ZIP para entregar el PDF, el archivo .FAD y sus anexos
     * de validacion sin crear una solicitud nueva.
     */
    public function downloadSignedArtifactsZip(string $token, array $requisitionIds): string
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn($id): string => trim((string) $id),
            $requisitionIds
        ))));
        if (!$ids) {
            throw new \InvalidArgumentException('Se requiere al menos una solicitud FAD firmada.');
        }
        $payload = json_encode(['idRequisitions' => $ids], JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            throw new \RuntimeException('No se pudo preparar la descarga de evidencias FAD.');
        }
        $response = $this->http->request(
            'POST',
            $this->api('/cloud/getSignedRequisitionsZip'),
            array_merge($this->bearerHeaders($token), ['Content-Type: application/json']),
            $payload
        );
        if ((int) $response['status'] === 204) {
            throw new \RuntimeException('FAD todavia no tiene disponibles los archivos finales de la solicitud.');
        }
        if ($response['status'] < 200 || $response['status'] >= 300) {
            $json = json_decode((string) $response['body'], true);
            $reason = is_array($json) ? $this->fadErrorMessage($json) : '';
            throw new \RuntimeException(
                'FAD no permitio descargar el paquete de evidencias firmado'
                . ($reason !== '' ? ': ' . $reason : ' (HTTP ' . (int) $response['status'] . ')')
                . '.'
            );
        }
        $body = (string) $response['body'];
        if (!str_starts_with($body, "PK\x03\x04") && !str_starts_with($body, "PK\x05\x06")) {
            throw new \RuntimeException('La respuesta de FAD no contiene un ZIP valido.');
        }
        return $body;
    }

    private function authorizedJson(
        string $method,
        string $path,
        string $token,
        ?array $payload = null,
        string $operation = 'consultar la API FAD'
    ): array
    {
        $headers = $this->bearerHeaders($token);
        $body = null;
        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $response = $this->http->request($method, $this->api($path), $headers, $body);
        return $this->jsonResponse($response, $operation);
    }

    private function loadPortalBootstrap(): array
    {
        if ($this->portalBootstrap !== null) {
            return $this->portalBootstrap;
        }
        $index = $this->http->request('GET', $this->portalBase . '/');
        if ($index['status'] < 200 || $index['status'] >= 400) {
            throw new \RuntimeException('No se pudo leer la configuración pública del portal FAD.');
        }
        if (!preg_match('/<script[^>]+src=["\']([^"\']*main\.[^"\']+\.js)["\']/i', $index['body'], $scriptMatch)) {
            throw new \RuntimeException('No se localizó el bundle principal del portal FAD.');
        }
        $scriptUrl = $this->absolutePortalUrl($scriptMatch[1]);
        $bundle = $this->http->request('GET', $scriptUrl);
        if ($bundle['status'] < 200 || $bundle['status'] >= 400) {
            throw new \RuntimeException('No se pudo leer el bundle público del portal FAD.');
        }
        $authorization = $this->extractBundleValue($bundle['body'], '/\bcisab\s*:\s*["\']([^"\']+)["\']/');
        $loginKey = $this->extractBundleValue($bundle['body'], '/this\.LOGIN_KEY\s*=\s*["\']([^"\']+)["\']/');
        $loginIv = $this->extractBundleValue($bundle['body'], '/this\.LOGIN_IV\s*=\s*["\']([^"\']+)["\']/');
        if (strlen($loginKey) !== 16 || strlen($loginIv) !== 16 || !str_starts_with($authorization, 'Basic ')) {
            throw new \RuntimeException('La configuración pública de autenticación FAD cambió.');
        }
        $this->portalBootstrap = [
            'authorization' => $authorization,
            'login_key' => $loginKey,
            'login_iv' => $loginIv,
        ];
        return $this->portalBootstrap;
    }

    private function extractBundleValue(string $bundle, string $pattern): string
    {
        if (!preg_match($pattern, $bundle, $match)) {
            throw new \RuntimeException('No se encontró una constante requerida en el portal FAD.');
        }
        return (string) $match[1];
    }

    private function jsonResponse(array $response, string $operation): array
    {
        $json = json_decode((string) $response['body'], true);
        if ($response['status'] < 200 || $response['status'] >= 300 || !is_array($json)) {
            $reason = is_array($json) ? $this->fadErrorMessage($json) : '';
            throw new \RuntimeException('No fue posible ' . $operation . ($reason !== '' ? ': ' . $reason : '.'));
        }
        if (array_key_exists('success', $json) && !$json['success']) {
            $reason = $this->fadErrorMessage($json);
            throw new \RuntimeException('FAD rechazó ' . $operation . ($reason !== '' ? ': ' . $reason : '.'));
        }
        return $json;
    }

    /** Conserva el motivo funcional de FAD sin mostrar respuestas completas ni datos sensibles. */
    private function fadErrorMessage(array $json): string
    {
        $keys = ['message', 'mensaje', 'detail', 'description', 'error_description', 'title', 'error', 'errors'];
        foreach ($keys as $key) {
            if (!array_key_exists($key, $json)) continue;
            $value = $json[$key];
            if (is_scalar($value)) {
                $message = trim(strip_tags((string) $value));
                if ($message !== '' && !in_array(strtolower($message), ['false', 'error'], true)) {
                    return mb_substr(preg_replace('/\s+/', ' ', $message) ?? $message, 0, 500);
                }
            }
            if (is_array($value)) {
                $message = $this->fadErrorMessage($value);
                if ($message !== '') return $message;
                foreach ($value as $nested) {
                    if (!is_scalar($nested)) continue;
                    $message = trim(strip_tags((string) $nested));
                    if ($message !== '') return mb_substr($message, 0, 500);
                }
            }
        }
        foreach ($json as $value) {
            if (!is_array($value)) continue;
            $message = $this->fadErrorMessage($value);
            if ($message !== '') return $message;
        }
        return '';
    }

    private function dataList(array $json): array
    {
        $data = $json['data'] ?? $json;
        return is_array($data) ? array_values($data) : [];
    }

    private function bearerHeaders(string $token): array
    {
        $token = trim($token);
        if ($token === '') {
            throw new \RuntimeException('Token FAD vacío.');
        }
        return ['Authorization: Bearer ' . $token, 'Accept: application/json'];
    }

    private function api(string $path): string
    {
        return $this->apiBase . '/' . ltrim($path, '/');
    }

    private function absolutePortalUrl(string $path): string
    {
        if (preg_match('#^https://#i', $path)) {
            $host = strtolower((string) parse_url($path, PHP_URL_HOST));
            if ($host !== 'clientes.firmaautografa.com') {
                throw new \RuntimeException('El portal intentó cargar un bundle desde un dominio no autorizado.');
            }
            return $path;
        }
        return $this->portalBase . '/' . ltrim($path, '/');
    }

    private function validatedBase(string $url, string $expectedHost): string
    {
        $url = rtrim(trim($url), '/');
        if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https'
            || strtolower((string) parse_url($url, PHP_URL_HOST)) !== $expectedHost) {
            throw new \InvalidArgumentException('Dominio FAD no autorizado.');
        }
        return $url;
    }

    private function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4)
            . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
    }
}
