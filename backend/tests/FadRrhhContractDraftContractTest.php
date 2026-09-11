<?php

use PHPUnit\Framework\TestCase;

final class FadRrhhContractDraftContractTest extends TestCase
{
    private string $controller;
    private string $model;
    private string $view;

    protected function setUp(): void
    {
        $this->controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
        $this->model = (string) file_get_contents(__DIR__ . '/../models/FadRrhh.php');
        $this->view = (string) file_get_contents(__DIR__ . '/../views/candidatos.php');
    }

    public function testModalNoSeCierraAlPulsarFueraNiConEscape(): void
    {
        self::assertStringContainsString('data-bs-backdrop="static"', $this->view);
        self::assertStringContainsString('data-bs-keyboard="false"', $this->view);
        self::assertStringContainsString('{ backdrop: "static", keyboard: false }', $this->controller);
    }

    public function testInterfazPermiteGuardarYReportaCambiosPendientes(): void
    {
        self::assertStringContainsString('id="btnGuardarBorradorContratoFad"', $this->view);
        self::assertStringContainsString('Guardar avance', $this->view);
        self::assertStringContainsString('id="fadContratoBorradorEstado"', $this->view);
        self::assertStringContainsString('addEventListener("click", fadGuardarBorradorContrato)', $this->controller);
        self::assertStringContainsString('Cambios sin guardar', $this->controller);
    }

    public function testBackendPersisteBorradorLigadoAlCicloContractual(): void
    {
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS candidato_fad_rrhh_captura_borrador', $this->model);
        self::assertStringContainsString('public static function guardarCapturaBorrador(', $this->model);
        self::assertStringContainsString('public static function obtenerCapturaBorrador(', $this->model);
        self::assertStringContainsString('public static function eliminarCapturaBorrador(', $this->model);
        self::assertStringContainsString("(int) (\$row['ciclo_base'] ?? -1) !== \$contexto['ciclo']", $this->model);
        self::assertStringContainsString("strtoupper(trim((string) (\$row['estatus_base'] ?? ''))) !== \$contexto['estatus']", $this->model);
    }

    public function testReaperturaUsaBorradorAntesDeProcesarDocumentos(): void
    {
        $method = $this->section(
            $this->controller,
            'public function datosContratoFad()',
            'public function previsualizarContratoFad()'
        );
        $loadDraft = strpos($method, 'FadRrhh::obtenerCapturaBorrador($idCandidato)');
        $processDocuments = strpos($method, '->forCandidate($idCandidato)');

        self::assertNotFalse($loadDraft);
        self::assertNotFalse($processDocuments);
        self::assertLessThan($processDocuments, $loadDraft);
        self::assertStringContainsString("'origen' => \$borrador ? 'borrador_guardado' : 'seleccion_personal'", $method);
        self::assertStringContainsString("'borrador' => \$borrador", $method);
        self::assertStringContainsString('Avance contractual restaurado.', $method);
    }

    public function testExtraccionOcultaDocumentacionYMuestraEsperaHastaAbrirContrato(): void
    {
        $method = $this->section(
            $this->controller,
            'async function seleccionarYEnviarContratoFadRevisado(',
            'function fadLimpiarVistaPrevia()'
        );
        $hide = strpos($method, 'await fadOcultarModalParaExtraccion(modalOrigen)');
        $fetch = strpos($method, 'fetch("/caphum/datosContratoFad');
        $open = strpos($method, 'fadMostrarModalSinSuperposicion(modalOrigen ? [modalOrigen] : [])');

        self::assertNotFalse($hide);
        self::assertNotFalse($fetch);
        self::assertNotFalse($open);
        self::assertLessThan($fetch, $hide);
        self::assertLessThan($open, $fetch);
        self::assertStringContainsString('title: "Extrayendo datos"', $method);
        self::assertStringContainsString('Se están extrayendo los datos. Por favor, espere.', $method);
        self::assertStringContainsString('didOpen: function() { Swal.showLoading(); }', $method);
        self::assertStringContainsString('if (!modalContratoAbierto) fadRestaurarModalTrasExtraccion(modalOrigen)', $method);
    }

    public function testEnvioExitosoEliminaElAvanceGuardado(): void
    {
        $method = $this->section(
            $this->controller,
            'public function enviarContratoFadGenerado()',
            'public function datosActualizacionContratoFadPersona()'
        );
        $send = strpos($method, '$this->procesarEntregaAutomaticaLigaFad($data)');
        $deleteDraft = strpos($method, 'FadRrhh::eliminarCapturaBorrador($idCandidato)');

        self::assertNotFalse($send);
        self::assertNotFalse($deleteDraft);
        self::assertLessThan($deleteDraft, $send);
    }

    private function section(string $source, string $start, string $end): string
    {
        $startPosition = strpos($source, $start);
        self::assertNotFalse($startPosition, 'No se encontró el inicio de la sección: ' . $start);
        $endPosition = strpos($source, $end, $startPosition + strlen($start));
        self::assertNotFalse($endPosition, 'No se encontró el final de la sección: ' . $end);
        return substr($source, $startPosition, $endPosition - $startPosition);
    }
}
