<?php

namespace Services;

use Core\Database;
use Core\SecureUpload;
use Models\CapHum;

/**
 * Resguarda el PDF final de FAD dentro del expediente del colaborador.
 *
 * El archivo se cifra con el mismo formato que usa Gestion de Personal para
 * documentos sensibles, de modo que solo pueda abrirse mediante el flujo TOTP.
 */
final class RrhhSignedContractStorage
{
    public const DOCUMENT_TYPE_ID = 28;
    public const DOCUMENT_TYPE_NAME = 'Contrato firmado';
    public const FAD_DOCUMENT_TYPE_ID = 29;
    public const FAD_DOCUMENT_TYPE_NAME = 'Archivo .FAD';
    public const VECTOR_DOCUMENT_TYPE_ID = 31;
    public const VECTOR_DOCUMENT_TYPE_NAME = 'Llave vector';
    private const MAGIC = "SPARTA_RRHH_DOC_V1\n";

    public function store(int $idPersona, string $pdf, string $sha256, ?int $idUsuario = null, array $context = []): array
    {
        if (!function_exists('sparta_uploads_join')) {
            require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'UploadsPaths.php';
        }
        if ($idPersona <= 0) {
            throw new \InvalidArgumentException('Colaborador invalido para resguardar el contrato firmado.');
        }
        if (strncmp($pdf, '%PDF-', 5) !== 0) {
            throw new \RuntimeException('FAD no devolvio un PDF firmado valido.');
        }
        $sha256 = strtolower(trim($sha256));
        if (!preg_match('/^[a-f0-9]{64}$/', $sha256) || !hash_equals($sha256, hash('sha256', $pdf))) {
            throw new \RuntimeException('La huella del contrato firmado no coincide con el PDF recibido.');
        }

        return $this->storeArtifact(
            $idPersona,
            $pdf,
            $sha256,
            self::DOCUMENT_TYPE_ID,
            self::DOCUMENT_TYPE_NAME,
            'pdf',
            'fad_contrato_firmado',
            'fad_resguardar_contrato_firmado',
            'PDF final recibido de FAD, validado por SHA-256 y cifrado como documento sensible.',
            $idUsuario,
            $context
        );
    }

    public function storeFad(int $idPersona, string $fad, string $sha256, ?int $idUsuario = null, array $context = []): array
    {
        if ($fad === '' || strlen($fad) < 512) {
            throw new \RuntimeException('FAD no devolvio un paquete de evidencias valido.');
        }
        return $this->storeArtifact(
            $idPersona,
            $fad,
            $sha256,
            self::FAD_DOCUMENT_TYPE_ID,
            self::FAD_DOCUMENT_TYPE_NAME,
            'fad',
            'fad_evidencias',
            'fad_resguardar_archivo_evidencias',
            'Paquete monolitico de evidencias recibido de FAD, validado por SHA-256 y cifrado como documento sensible.',
            $idUsuario,
            $context
        );
    }

    public function storeVectorKey(
        int $idPersona,
        string $key,
        string $vector,
        string $requisitionId,
        ?int $idUsuario = null,
        array $context = []
    ): array {
        $key = trim($key);
        $vector = trim($vector);
        if ($key === '' || $vector === '') {
            throw new \RuntimeException('FAD no devolvio la llave y el vector de la evidencia.');
        }
        $payload = "Solicitud FAD: " . trim($requisitionId) . "\r\n"
            . "Llave: " . $key . "\r\n"
            . "Vector: " . $vector . "\r\n";
        $sha256 = hash('sha256', $payload);
        return $this->storeArtifact(
            $idPersona,
            $payload,
            $sha256,
            self::VECTOR_DOCUMENT_TYPE_ID,
            self::VECTOR_DOCUMENT_TYPE_NAME,
            'fad',
            'fad_llave_vector',
            'fad_resguardar_llave_vector',
            'Llave y vector de apertura recibidos de FAD y cifrados como documento sensible.',
            $idUsuario,
            $context
        );
    }

    private function storeArtifact(
        int $idPersona,
        string $bytes,
        string $sha256,
        int $documentTypeId,
        string $documentTypeName,
        string $extension,
        string $prefix,
        string $auditAction,
        string $auditDetail,
        ?int $idUsuario,
        array $context
    ): array {
        if (!function_exists('sparta_uploads_join')) {
            require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'UploadsPaths.php';
        }
        if ($idPersona <= 0) {
            throw new \InvalidArgumentException('Colaborador invalido para resguardar la evidencia FAD.');
        }
        $sha256 = strtolower(trim($sha256));
        if (!preg_match('/^[a-f0-9]{64}$/', $sha256) || !hash_equals($sha256, hash('sha256', $bytes))) {
            throw new \RuntimeException('La huella de la evidencia FAD no coincide con el archivo recibido.');
        }

        $directory = sparta_uploads_join('documentos') . DIRECTORY_SEPARATOR;
        SecureUpload::ensureDir($directory);
        $filename = sprintf('%s_p%d_%s.%s', $prefix, $idPersona, substr($sha256, 0, 20), $extension);
        $path = $directory . $filename;
        $db = new Database();
        $existing = $db->queryOne(
            'SELECT id, archivo FROM estado_cuenta.carga_documento_persona
             WHERE id_persona = :id_persona AND id_documento = :id_documento AND archivo = :archivo
             ORDER BY id DESC LIMIT 1',
            ['id_persona' => $idPersona, 'id_documento' => $documentTypeId, 'archivo' => $filename]
        );
        if ($existing && is_file($path)) {
            return [
                'stored' => false,
                'duplicate' => true,
                'id_documento_carga' => (int) ($existing['id'] ?? 0),
                'archivo' => $filename,
                'sha256' => $sha256,
            ];
        }

        if (!is_file($path)) {
            $this->writeEncrypted($path, $bytes);
        }
        $saved = CapHum::guardarDocumentosPersona(
            $idPersona,
            $documentTypeId,
            [$filename],
            (int) ($idUsuario ?? 0)
        );
        if (empty($saved['success'])) {
            @unlink($path);
            throw new \RuntimeException('No se pudo registrar el contrato firmado en el expediente del colaborador.');
        }
        $row = $db->queryOne(
            'SELECT id FROM estado_cuenta.carga_documento_persona
             WHERE id_persona = :id_persona AND id_documento = :id_documento AND archivo = :archivo
             ORDER BY id DESC LIMIT 1',
            ['id_persona' => $idPersona, 'id_documento' => $documentTypeId, 'archivo' => $filename]
        );
        $person = $db->queryOne(
            "SELECT TRIM(CONCAT_WS(' ', nombres, segundo_nombre, apellidop, apellidom)) AS nombre
             FROM estado_cuenta.persona WHERE id = :id LIMIT 1",
            ['id' => $idPersona]
        );
        CapHum::registrarAuditoriaDocumentoSensible([
            'id_usuario' => (int) ($idUsuario ?? 0),
            'usuario_nombre' => (string) ($context['usuario_nombre'] ?? 'Sincronizacion FAD RRHH'),
            'id_persona' => $idPersona,
            'persona_nombre' => (string) ($person['nombre'] ?? ''),
            'id_documento_carga' => (int) ($row['id'] ?? 0),
            'id_documento' => $documentTypeId,
            'documento_nombre' => $documentTypeName,
            'archivo' => $filename,
            'accion' => $auditAction,
            'resultado' => 'autorizado',
            'ip' => (string) ($context['ip'] ?? ''),
            'user_agent' => (string) ($context['user_agent'] ?? ''),
            'fecha_hora' => (new \DateTimeImmutable('now', new \DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s'),
            'detalle' => $auditDetail,
        ]);

        return [
            'stored' => true,
            'duplicate' => false,
            'id_documento_carga' => (int) ($row['id'] ?? 0),
            'archivo' => $filename,
            'sha256' => $sha256,
        ];
    }

    private function writeEncrypted(string $path, string $plain): void
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('No se pudo cifrar el contrato firmado.');
        }
        $tmp = $path . '.tmp_' . bin2hex(random_bytes(5));
        $payload = self::MAGIC . base64_encode($iv . $tag . $cipher);
        if (@file_put_contents($tmp, $payload, LOCK_EX) === false) {
            throw new \RuntimeException('No se pudo escribir el contrato firmado cifrado.');
        }
        @chmod($tmp, 0600);
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException('No se pudo incorporar el contrato firmado al expediente.');
        }
    }

    private function key(): string
    {
        $env = trim((string) (getenv('RRHH_DOCUMENT_ENCRYPTION_KEY') ?: ''));
        if ($env !== '') {
            $decoded = base64_decode($env, true);
            if (is_string($decoded) && strlen($decoded) >= 32) return substr($decoded, 0, 32);
            if (ctype_xdigit($env) && strlen($env) >= 64) return substr((string) hex2bin(substr($env, 0, 64)), 0, 32);
            return substr(hash('sha256', $env, true), 0, 32);
        }
        $configDir = defined('RAIZ') ? RAIZ . DIRECTORY_SEPARATOR . 'config' : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config';
        $keyFile = $configDir . DIRECTORY_SEPARATOR . 'rrhh_documents.key';
        if (!is_dir($configDir)) @mkdir($configDir, 0770, true);
        if (!is_file($keyFile)) {
            @file_put_contents($keyFile, base64_encode(random_bytes(32)), LOCK_EX);
            @chmod($keyFile, 0600);
        }
        $decoded = base64_decode(trim((string) @file_get_contents($keyFile)), true);
        if (!is_string($decoded) || strlen($decoded) < 32) {
            throw new \RuntimeException('La llave de documentos sensibles no es valida.');
        }
        return substr($decoded, 0, 32);
    }
}
