<?php

use PHPUnit\Framework\TestCase;
use Services\FadRrhhHttpTransport;
use Services\FadRrhhPortalClient;

require_once __DIR__ . '/../services/FadRrhhPortalClient.php';

final class FadRrhhFakeTransport implements FadRrhhHttpTransport
{
    public array $requests = [];
    private array $responses;

    public function __construct(array $responses)
    {
        $this->responses = $responses;
    }

    public function request(string $method, string $url, array $headers = [], $body = null): array
    {
        $this->requests[] = compact('method', 'url', 'headers', 'body');
        if (!$this->responses) {
            throw new RuntimeException('No hay respuesta simulada.');
        }
        return array_shift($this->responses);
    }
}

final class FadRrhhPortalClientTest extends TestCase
{
    public function testAutenticaConBootstrapPublicoSinEnviarPasswordEnClaro(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response('<html><script src="main.test.js"></script></html>'),
            $this->response("cisab: 'Basic public-client'; this.LOGIN_KEY = '1234567890abcdef'; this.LOGIN_IV = 'abcdef1234567890';"),
            $this->response('{"access_token":"token-prueba","expires_in":3600}'),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $token = $client->authenticate('usuario-prueba', 'password-muy-secreto');

        self::assertSame('token-prueba', $token['access_token']);
        self::assertCount(3, $transport->requests);
        self::assertContains('Authorization: Basic public-client', $transport->requests[2]['headers']);
        self::assertStringNotContainsString('password-muy-secreto', (string) $transport->requests[2]['body']);
        self::assertStringNotContainsString('usuario-prueba', (string) $transport->requests[2]['body']);
    }

    public function testConsultaUsuarioConBearerYNoExponeDatosAdicionales(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response('{"success":true,"data":{"userId":"user-123","name":"Dato privado"}}'),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $user = $client->getCurrentUser('token-prueba');

        self::assertSame(['userId' => 'user-123'], $user);
        self::assertContains('Authorization: Bearer token-prueba', $transport->requests[0]['headers']);
        self::assertStringStartsWith('https://api.firmaautografa.com/clients/users/', $transport->requests[0]['url']);
    }

    public function testRechazaDescargaQueNoSeaPdf(): void
    {
        $transport = new FadRrhhFakeTransport([$this->response('{"error":"not found"}')]);
        $client = new FadRrhhPortalClient($transport);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PDF válido');
        $client->downloadSignedPdf('token-prueba', 'req-123');
    }

    public function testSimulaCargaFirmanteYSolicitudSinConexionReal(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response('{"success":true,"documentId":"doc-simulado"}'),
            $this->response('{"success":true,"signerId":"firmante-simulado"}'),
            $this->response('{"success":true,"requisitionId":"solicitud-simulada","firstTicket":"https://clientes.firmaautografa.com/firma/simulada"}'),
        ]);
        $client = new FadRrhhPortalClient($transport);
        $pdf = tempnam(sys_get_temp_dir(), 'fad_sim_');
        file_put_contents($pdf, "%PDF-1.4\n% simulacion sin envio real\n");
        try {
            $document = $client->uploadDocument('token-simulado', 'usuario-simulado', $pdf, 'contrato_simulado.pdf');
            $signer = $client->createSigner('token-simulado', 'usuario-simulado', [
                'name' => 'PERSONA', 'email' => 'persona@example.com', 'phone' => '5512345678',
            ]);
            $requisition = $client->createRequisition('token-simulado', 'usuario-simulado', [
                'documentId' => 'doc-simulado',
                'reference' => 'SPARTA-SIMULACION',
                'signers' => [['signerId' => 'firmante-simulado', 'order' => 1]],
            ]);
        } finally {
            @unlink($pdf);
        }

        self::assertSame('doc-simulado', $document['documentId']);
        self::assertSame('firmante-simulado', $signer['signerId']);
        self::assertSame('solicitud-simulada', $requisition['requisitionId']);
        self::assertCount(3, $transport->requests);
        self::assertStringEndsWith('/clients/users/usuario-simulado/documents', $transport->requests[0]['url']);
        self::assertInstanceOf(CURLFile::class, $transport->requests[0]['body']['files']);
        self::assertStringEndsWith('/clients/users/usuario-simulado/signers', $transport->requests[1]['url']);
        self::assertStringEndsWith('/clients/users/usuario-simulado/requisitions', $transport->requests[2]['url']);
        self::assertStringContainsString('SPARTA-SIMULACION', (string) $transport->requests[2]['body']);
        self::assertSame('token-simulado', substr($transport->requests[2]['headers'][0], strlen('Authorization: Bearer ')));
    }

    public function testErrorAlCrearFirmanteDescribeLaOperacionCorrecta(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response('{"success":false,"message":"El número de teléfono ya existe"}'),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('registrar al firmante en FAD');
        $client->createSigner('token', 'usuario', [
            'name' => 'PERSONA', 'phone' => '5512345678',
        ]);
    }

    public function testListaDocumentosSinRealizarEscrituras(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response('{"success":true,"data":[{"document_id":"doc-1","file_name":"Contrato.pdf"}]}'),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $documents = $client->getDocuments('token-prueba', 'usuario-prueba');

        self::assertSame('doc-1', $documents[0]['document_id']);
        self::assertCount(1, $transport->requests);
        self::assertSame('GET', $transport->requests[0]['method']);
        self::assertStringEndsWith('/clients/users/usuario-prueba/documents', $transport->requests[0]['url']);
    }

    public function testConservaElMotivoCuandoFadRechazaLaSolicitud(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response('{"success":false,"message":"El documento ya está asociado a otra solicitud."}'),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('El documento ya está asociado a otra solicitud.');
        $client->createRequisition('token-prueba', 'usuario-prueba', ['documentId' => 'doc-1']);
    }

    public function testListaSolicitudesSinRealizarEscrituras(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response('{"success":true,"data":[{"requisitionId":"req-1","reference":"SPARTA-1"}]}'),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $requests = $client->getRequisitions('token-prueba', 'usuario-prueba');

        self::assertSame('req-1', $requests[0]['requisitionId']);
        self::assertSame('GET', $transport->requests[0]['method']);
        self::assertStringEndsWith('/clients/users/usuario-prueba/requisitions', $transport->requests[0]['url']);
    }

    public function testDescargaPaqueteFinalConLosIdsSolicitados(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response("PK\x03\x04contenido-zip"),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $zip = $client->downloadSignedArtifactsZip('token-prueba', ['req-1', 'req-1']);

        self::assertStringStartsWith("PK\x03\x04", $zip);
        self::assertSame('POST', $transport->requests[0]['method']);
        self::assertStringEndsWith('/cloud/getSignedRequisitionsZip', $transport->requests[0]['url']);
        self::assertSame(['idRequisitions' => ['req-1']], json_decode((string) $transport->requests[0]['body'], true));
        self::assertContains('Content-Type: application/json', $transport->requests[0]['headers']);
    }

    public function testConsultaManifiestoFadSinCrearOtraSolicitud(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response('{"success":true,"data":[{"type":"tar","url":"https://evidencias.example/final.tar"}]}'),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $manifest = $client->getSignedFadManifest('token-prueba', 'req-1');

        self::assertTrue($manifest['success']);
        self::assertSame('GET', $transport->requests[0]['method']);
        self::assertStringEndsWith('/views/viewFad/req-1', $transport->requests[0]['url']);
        self::assertContains('Authorization: Bearer token-prueba', $transport->requests[0]['headers']);
    }

    public function testDescargaSoloEvidenciasDesdeLaRutaOficial(): void
    {
        $transport = new FadRrhhFakeTransport([$this->response('evidencia-binaria')]);
        $client = new FadRrhhPortalClient($transport);

        $bytes = $client->downloadSignedFadArtifact(
            'token-prueba',
            'https://api.firmaautografa.com/views/getFile/req-1-views/tar/tar.tar'
        );

        self::assertSame('evidencia-binaria', $bytes);
        self::assertSame('GET', $transport->requests[0]['method']);
        self::assertContains('Authorization: Bearer token-prueba', $transport->requests[0]['headers']);
    }

    public function testRechazaEvidenciaFueraDelApiOficial(): void
    {
        $client = new FadRrhhPortalClient(new FadRrhhFakeTransport([]));
        $this->expectException(InvalidArgumentException::class);
        $client->downloadSignedFadArtifact('token-prueba', 'https://example.com/archivo');
    }

    public function testDescargaPdfDesdeElManifiestoCuandoLaRutaHistoricaNoAplica(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response('{"success":true,"data":{"pdf":"https://api.firmaautografa.com/views/getFile/req-1-views/fad/final.pdf"}}'),
            $this->response("%PDF-1.7\nfirmado"),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $pdf = $client->downloadSignedPdfFromManifest('token-prueba', 'req-1');

        self::assertStringStartsWith('%PDF-', $pdf);
        self::assertCount(2, $transport->requests);
    }

    public function testNoGuardaComoCompletoUnContratoSinVideosOConstancia(): void
    {
        $transport = new FadRrhhFakeTransport([
            $this->response(json_encode([
                'success' => true,
                'data' => [
                    'pdf' => 'https://api.firmaautografa.com/views/getFile/req-1/base.pdf',
                    'items' => [
                        ['name' => '1_SIGNIMAGE', 'type' => 'png', 'url' => 'https://api.firmaautografa.com/views/getFile/req-1/1.png'],
                        ['name' => '2_SIGNIMAGE', 'type' => 'png', 'url' => 'https://api.firmaautografa.com/views/getFile/req-1/2.png'],
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES)),
        ]);
        $client = new FadRrhhPortalClient($transport);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('video, audio y trazo');
        $client->downloadVisiblySignedPdfFromManifest('token-prueba', 'req-1', []);
    }

    public function testExtraeLosSeisMediosOriginalesDelPaqueteOficial(): void
    {
        $entries = [
            '1_VIDEO.mov' => pack('N', 24) . 'ftypqt  ' . str_repeat('video-1', 80),
            '2_VIDEO.mov' => pack('N', 24) . 'ftypqt  ' . str_repeat('video-2', 80),
            '1_AUDIO.mov' => pack('N', 24) . 'ftypqt  ' . str_repeat('audio-1', 80),
            '2_AUDIO.mov' => pack('N', 24) . 'ftypqt  ' . str_repeat('audio-2', 80),
            '1_SIGN.mov' => pack('N', 24) . 'ftypqt  ' . str_repeat('trazo-1', 80),
            '2_SIGN.mov' => pack('N', 24) . 'ftypqt  ' . str_repeat('trazo-2', 80),
        ];
        $method = new ReflectionMethod(FadRrhhPortalClient::class, 'extractTarFiles');
        $method->setAccessible(true);

        $result = $method->invoke(
            new FadRrhhPortalClient(new FadRrhhFakeTransport([])),
            $this->tar($entries),
            array_keys($entries)
        );

        self::assertSame($entries, $result);
    }

    private function response(string $body, int $status = 200): array
    {
        return ['status' => $status, 'headers' => [], 'body' => $body];
    }

    private function tar(array $entries): string
    {
        $tar = '';
        foreach ($entries as $name => $content) {
            $header = str_pad((string) $name, 100, "\0")
                . "0000644\0" . "0000000\0" . "0000000\0"
                . sprintf('%011o', strlen((string) $content)) . "\0"
                . sprintf('%011o', time()) . "\0"
                . str_repeat(' ', 8) . '0' . str_repeat("\0", 100)
                . "ustar\0" . '00' . str_pad('sparta', 32, "\0")
                . str_pad('sparta', 32, "\0") . str_repeat("\0", 8)
                . str_repeat("\0", 8) . str_repeat("\0", 155)
                . str_repeat("\0", 12);
            $checksum = 0;
            for ($i = 0; $i < 512; $i++) $checksum += ord($header[$i]);
            $header = substr_replace($header, sprintf('%06o', $checksum) . "\0 ", 148, 8);
            $tar .= $header . $content;
            $tar .= str_repeat("\0", (512 - (strlen((string) $content) % 512)) % 512);
        }
        return $tar . str_repeat("\0", 1024);
    }
}
