<?php

require_once dirname(__DIR__) . '/core/EnvLoader.php';
require_once dirname(__DIR__) . '/core/DatabaseCliSupport.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Model.php';
require_once dirname(__DIR__) . '/models/MotosAdjudicadas.php';

use Models\MotosAdjudicadas;
use PHPUnit\Framework\TestCase;

final class LeonidasMotosDocumentoDbFake
{
    public array $operacion = [
        'id' => 987654321,
        'folio' => 'ADJ-TEST',
        'id_credito' => 2032447,
        'nombre_cliente' => 'CLIENTE PRUEBA',
        'estatus' => 'Recuperacion',
        'moto_marca' => 'TEST',
        'moto_modelo' => 'UNO',
    ];
    public ?array $evidencia = null;
    public bool $fallarEscrituraEvidencia = false;
    private bool $transaccion = false;
    private ?array $snapshot = null;

    public function beginTransaction(): void
    {
        $this->transaccion = true;
        $this->snapshot = $this->evidencia;
    }

    public function commit(): void
    {
        $this->transaccion = false;
        $this->snapshot = null;
    }

    public function rollback(): void
    {
        $this->evidencia = $this->snapshot;
        $this->transaccion = false;
        $this->snapshot = null;
    }

    public function inTransaction(): bool
    {
        return $this->transaccion;
    }

    public function queryOne(string $sql, ?array $params = null): ?array
    {
        if (str_contains($sql, 'FROM adj_operacion') && str_contains($sql, 'id_credito')) {
            return $this->operacion;
        }
        if (str_contains($sql, 'FROM adj_evidencia')) {
            return $this->evidencia;
        }
        return null;
    }

    public function queryAll(string $sql, ?array $params = null): array
    {
        return [];
    }

    public function CRUD(string $sql, ?array $params = null): int
    {
        $params ??= [];
        if (str_contains($sql, 'adj_evidencia')) {
            if ($this->fallarEscrituraEvidencia) {
                throw new RuntimeException('Fallo de BD simulado.');
            }
            $this->evidencia = [
                'id' => (int) ($this->evidencia['id'] ?? 1),
                'tipo' => (string) ($params['tipo'] ?? ''),
                'slot' => (string) ($params['slot'] ?? ''),
                'url' => (string) ($params['url'] ?? ''),
                'estatus' => (string) ($params['estatus'] ?? ''),
                'fecha_alta' => (string) ($params['fecha'] ?? ''),
            ];
        }
        return 1;
    }
}

final class LeonidasMotosDocumentoTest extends TestCase
{
    private string $tempDir;
    private string $operationDir;

    protected function setUp(): void
    {
        $this->tempDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'sparta_leonidas_adjuntos';
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0700, true);
        }
        $this->operationDir = dirname(__DIR__, 2)
            . '/public/uploads/operaciones/987654321';
        if (!is_dir($this->operationDir)) {
            mkdir($this->operationDir, 0755, true);
        }
        $this->limpiarArchivosPrueba();
        $this->reiniciarCacheModelo('adjEvidenciaAtnColumnas');
        $this->reiniciarCacheModelo('adjOperacionEnvioAtencionCol');
    }

    protected function tearDown(): void
    {
        $this->limpiarArchivosPrueba();
        @rmdir($this->operationDir);
    }

    public function testInsertaYVerificaFacturaConHashReal(): void
    {
        $db = new LeonidasMotosDocumentoDbFake();
        $modelo = $this->modeloConDb($db);
        $temporal = $this->crearPdfTemporal('factura_segura.pdf');
        $hash = hash_file('sha256', $temporal);
        $snapshot = (string) ($modelo->inspeccionarDocumentoLeonidas(2032447, 'doc_factura')['snapshot'] ?? '');

        $resultado = $modelo->subirDocumentoDesdeLeonidas(
            2032447,
            987654321,
            'doc_factura',
            $temporal,
            'factura_segura.pdf',
            $hash,
            '',
            $snapshot,
            878,
            'USUARIO PRUEBA'
        );

        self::assertTrue($resultado['success']);
        self::assertFalse($resultado['reemplazo']);
        self::assertSame($hash, $resultado['hash']);
        self::assertNotNull($db->evidencia);
        self::assertSame($resultado['url'], $db->evidencia['url']);

        $verificacion = $modelo->verificarDocumentoLeonidas(
            2032447,
            987654321,
            'doc_factura',
            (string) $resultado['url'],
            $hash
        );
        self::assertTrue($verificacion['success']);
    }

    public function testFalloDeBaseConservaDocumentoAnteriorYEliminaCopiaNueva(): void
    {
        $oldPath = $this->operationDir . '/doc_factura_anterior.pdf';
        file_put_contents($oldPath, "%PDF-1.4\nANTERIOR\n%%EOF\n");
        $oldUrl = '/uploads/operaciones/987654321/doc_factura_anterior.pdf';
        $db = new LeonidasMotosDocumentoDbFake();
        $db->evidencia = [
            'id' => 9,
            'tipo' => 'pdf',
            'slot' => 'doc_factura',
            'url' => $oldUrl,
            'estatus' => 'pendiente_envio',
            'fecha_alta' => '2026-08-07 10:00:00',
        ];
        $db->fallarEscrituraEvidencia = true;
        $modelo = $this->modeloConDb($db);
        $temporal = $this->crearPdfTemporal('factura_nueva.pdf');
        $snapshot = (string) ($modelo->inspeccionarDocumentoLeonidas(2032447, 'doc_factura')['snapshot'] ?? '');

        $resultado = $modelo->subirDocumentoDesdeLeonidas(
            2032447,
            987654321,
            'doc_factura',
            $temporal,
            'factura_nueva.pdf',
            hash_file('sha256', $temporal),
            $oldUrl,
            $snapshot,
            878,
            'USUARIO PRUEBA'
        );

        self::assertFalse($resultado['success']);
        self::assertStringContainsString('Referencia de soporte', (string) ($resultado['message'] ?? ''));
        self::assertStringNotContainsString('Fallo de BD simulado', (string) ($resultado['message'] ?? ''));
        self::assertFileExists($oldPath);
        self::assertSame($oldUrl, $db->evidencia['url']);
        $archivos = glob($this->operationDir . '/doc_factura_*.pdf') ?: [];
        self::assertSame([$oldPath], $archivos);
    }

    public function testRechazaRepuveQueNoSeaPdfReal(): void
    {
        $db = new LeonidasMotosDocumentoDbFake();
        $modelo = $this->modeloConDb($db);
        $temporal = $this->crearPdfTemporal('repuve_disfrazado.jpg');
        $snapshot = (string) ($modelo->inspeccionarDocumentoLeonidas(2032447, 'doc_repuve')['snapshot'] ?? '');

        $resultado = $modelo->subirDocumentoDesdeLeonidas(
            2032447,
            987654321,
            'doc_repuve',
            $temporal,
            'repuve_disfrazado.jpg',
            hash_file('sha256', $temporal),
            '',
            $snapshot,
            878,
            'USUARIO PRUEBA'
        );

        self::assertFalse($resultado['success']);
        self::assertStringContainsString('PDF real', $resultado['message']);
        self::assertNull($db->evidencia);
    }

    public function testReemplazoExitosoConservaArchivoAnteriorComoRespaldo(): void
    {
        $oldPath = $this->operationDir . '/doc_factura_respaldo.pdf';
        file_put_contents($oldPath, "%PDF-1.4\nRESPALDO\n%%EOF\n");
        $oldUrl = '/uploads/operaciones/987654321/doc_factura_respaldo.pdf';
        $db = new LeonidasMotosDocumentoDbFake();
        $db->evidencia = [
            'id' => 12,
            'tipo' => 'pdf',
            'slot' => 'doc_factura',
            'url' => $oldUrl,
            'estatus' => 'pendiente_envio',
            'fecha_alta' => '2026-08-07 10:02:00',
        ];
        $modelo = $this->modeloConDb($db);
        $snapshot = (string) ($modelo->inspeccionarDocumentoLeonidas(2032447, 'doc_factura')['snapshot'] ?? '');
        $temporal = $this->crearPdfTemporal('factura_reemplazo.pdf');

        $resultado = $modelo->subirDocumentoDesdeLeonidas(
            2032447,
            987654321,
            'doc_factura',
            $temporal,
            'factura_reemplazo.pdf',
            hash_file('sha256', $temporal),
            $oldUrl,
            $snapshot,
            878,
            'USUARIO PRUEBA'
        );

        self::assertTrue($resultado['success']);
        self::assertTrue($resultado['reemplazo']);
        self::assertSame($oldUrl, $resultado['url_anterior_respaldo']);
        self::assertFileExists($oldPath);
        self::assertNotSame($oldUrl, $db->evidencia['url']);
    }

    public function testCambioConcurrenteDelSlotNoSobrescribe(): void
    {
        $actualPath = $this->operationDir . '/doc_factura_otro_usuario.pdf';
        file_put_contents($actualPath, "%PDF-1.4\nOTRO USUARIO\n%%EOF\n");
        $actualUrl = '/uploads/operaciones/987654321/doc_factura_otro_usuario.pdf';
        $db = new LeonidasMotosDocumentoDbFake();
        $db->evidencia = [
            'id' => 10,
            'tipo' => 'pdf',
            'slot' => 'doc_factura',
            'url' => $actualUrl,
            'estatus' => 'pendiente_envio',
            'fecha_alta' => '2026-08-07 10:01:00',
        ];
        $modelo = $this->modeloConDb($db);
        $temporal = $this->crearPdfTemporal('factura_conflicto.pdf');

        $resultado = $modelo->subirDocumentoDesdeLeonidas(
            2032447,
            987654321,
            'doc_factura',
            $temporal,
            'factura_conflicto.pdf',
            hash_file('sha256', $temporal),
            '/uploads/operaciones/987654321/doc_factura_vista_previa.pdf',
            str_repeat('e', 64),
            878,
            'USUARIO PRUEBA'
        );

        self::assertFalse($resultado['success']);
        self::assertStringContainsString('cambio despues de la vista previa', $resultado['message']);
        self::assertSame($actualUrl, $db->evidencia['url']);
        self::assertFileExists($actualPath);
    }

    public function testCambioDeValidacionConMismaUrlInvalidaLaVistaPrevia(): void
    {
        $actualPath = $this->operationDir . '/doc_factura_validacion.pdf';
        file_put_contents($actualPath, "%PDF-1.4\nVALIDACION\n%%EOF\n");
        $actualUrl = '/uploads/operaciones/987654321/doc_factura_validacion.pdf';
        $db = new LeonidasMotosDocumentoDbFake();
        $db->evidencia = [
            'id' => 13,
            'tipo' => 'pdf',
            'slot' => 'doc_factura',
            'url' => $actualUrl,
            'estatus' => 'pendiente_envio',
            'fecha_alta' => '2026-08-07 10:03:00',
            'val_atn' => null,
            'comentario_atn' => '',
        ];
        $modelo = $this->modeloConDb($db);
        $snapshot = (string) ($modelo->inspeccionarDocumentoLeonidas(2032447, 'doc_factura')['snapshot'] ?? '');
        $db->evidencia['val_atn'] = 1;
        $db->evidencia['estatus'] = 'aceptado';
        $temporal = $this->crearPdfTemporal('factura_despues_validacion.pdf');

        $resultado = $modelo->subirDocumentoDesdeLeonidas(
            2032447,
            987654321,
            'doc_factura',
            $temporal,
            'factura_despues_validacion.pdf',
            hash_file('sha256', $temporal),
            $actualUrl,
            $snapshot,
            878,
            'USUARIO PRUEBA'
        );

        self::assertFalse($resultado['success']);
        self::assertStringContainsString('estado de la operacion o del documento cambio', $resultado['message']);
        self::assertSame('aceptado', $db->evidencia['estatus']);
        self::assertFileExists($actualPath);
    }

    private function modeloConDb(LeonidasMotosDocumentoDbFake $db): MotosAdjudicadas
    {
        $reflection = new ReflectionClass(MotosAdjudicadas::class);
        /** @var MotosAdjudicadas $modelo */
        $modelo = $reflection->newInstanceWithoutConstructor();
        $property = $reflection->getProperty('db');
        $property->setValue($modelo, $db);
        return $modelo;
    }

    private function crearPdfTemporal(string $nombre): string
    {
        $ruta = $this->tempDir . DIRECTORY_SEPARATOR . uniqid('leo_doc_', true) . '_' . $nombre;
        file_put_contents($ruta, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");
        return $ruta;
    }

    private function reiniciarCacheModelo(string $propiedad): void
    {
        $property = (new ReflectionClass(MotosAdjudicadas::class))->getProperty($propiedad);
        $property->setValue(null, null);
    }

    private function limpiarArchivosPrueba(): void
    {
        foreach (glob($this->operationDir . '/*') ?: [] as $archivo) {
            if (is_file($archivo)) {
                @unlink($archivo);
            }
        }
        foreach (glob($this->tempDir . '/leo_doc_*') ?: [] as $archivo) {
            if (is_file($archivo)) {
                @unlink($archivo);
            }
        }
    }
}
