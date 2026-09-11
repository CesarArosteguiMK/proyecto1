<?php

use PHPUnit\Framework\TestCase;
use Services\RrhhSignedContractStorage;

require_once __DIR__ . '/../services/RrhhSignedContractStorage.php';

final class RrhhSignedContractStorageTest extends TestCase
{
    public function testCifraElPdfConElFormatoCompatibleDeDocumentosSensibles(): void
    {
        $plain = "%PDF-1.4\ncontrato firmado de prueba\n%%EOF";
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rrhh_signed_' . bin2hex(random_bytes(5)) . '.pdf';
        $service = new RrhhSignedContractStorage();
        $write = new ReflectionMethod($service, 'writeEncrypted');
        $write->setAccessible(true);
        $keyMethod = new ReflectionMethod($service, 'key');
        $keyMethod->setAccessible(true);

        try {
            $write->invoke($service, $path, $plain);
            $payload = (string) file_get_contents($path);
            $magic = "SPARTA_RRHH_DOC_V1\n";
            self::assertStringStartsWith($magic, $payload);
            self::assertStringNotContainsString('%PDF-', $payload);

            $raw = base64_decode(substr($payload, strlen($magic)), true);
            self::assertIsString($raw);
            $decrypted = openssl_decrypt(
                substr($raw, 28),
                'aes-256-gcm',
                $keyMethod->invoke($service),
                OPENSSL_RAW_DATA,
                substr($raw, 0, 12),
                substr($raw, 12, 16)
            );
            self::assertSame($plain, $decrypted);
        } finally {
            @unlink($path);
        }
    }
}
