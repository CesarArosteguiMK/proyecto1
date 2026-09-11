<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CandidatoIdentidadFadHistoricaTest extends TestCase
{
    private string $model;
    private string $controller;

    protected function setUp(): void
    {
        $this->model = (string) file_get_contents(__DIR__ . '/../models/Candidatos.php');
        $this->controller = (string) file_get_contents(__DIR__ . '/../controllers/CapHum.php');
    }

    public function testHistorialDeIdentidadSobreviveAlBorradoDelCandidato(): void
    {
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS candidato_identidad_fad_historica', $this->model);
        self::assertStringNotContainsString('FOREIGN KEY', $this->section(
            $this->model,
            'private static function asegurarTablaIdentidadFad(',
            'private static function normalizarIdentificadoresFad('
        ));
        self::assertStringContainsString('INDEX idx_identidad_fad_curp (curp)', $this->model);
        self::assertStringContainsString('INDEX idx_identidad_fad_rfc (rfc)', $this->model);
        self::assertStringContainsString('INDEX idx_identidad_fad_nss (nss)', $this->model);
    }

    public function testEnvioConfirmadoRegistraCurpRfcYNssAntesDeEliminarBorrador(): void
    {
        $method = $this->section(
            $this->controller,
            'public function enviarContratoFadGenerado()',
            'public function datosActualizacionContratoFadPersona()'
        );
        $send = strpos($method, '$fadService->enviarContrato(');
        $save = strpos($method, 'CandidatosDAO::guardarIdentidadHistoricaFad(');
        $deleteDraft = strpos($method, 'FadRrhh::eliminarCapturaBorrador($idCandidato)');

        self::assertNotFalse($send);
        self::assertNotFalse($save);
        self::assertNotFalse($deleteDraft);
        self::assertLessThan($save, $send);
        self::assertLessThan($deleteDraft, $save);
        self::assertStringContainsString('$normalized[\'data\']', $method);
    }

    public function testFallaTemporalDelHistorialNoImpideCrearLaSolicitudFad(): void
    {
        $method = $this->section(
            $this->controller,
            'public function enviarContratoFadGenerado()',
            'public function datosActualizacionContratoFadPersona()'
        );
        $repositoryCheck = strpos($method, 'CandidatosDAO::asegurarRepositorioIdentidadFad()');
        $send = strpos($method, '$fadService->enviarContrato(');
        $save = strpos($method, 'CandidatosDAO::guardarIdentidadHistoricaFad(');

        self::assertNotFalse($repositoryCheck);
        self::assertNotFalse($send);
        self::assertNotFalse($save);
        self::assertLessThan($send, $repositoryCheck);
        self::assertLessThan($save, $send);
        self::assertStringNotContainsString(
            "throw new \\RuntimeException('No se pudo preparar el historial de identidad antes del envío.')",
            $method
        );
        self::assertStringContainsString("'fase_soporte'", $method);
        self::assertStringContainsString("'codigo_soporte'", $method);
    }

    public function testAltaYFormularioFadConsultanIdentificadoresExactos(): void
    {
        self::assertStringContainsString('buscarCoincidenciasIdentidadFad(', $this->model);
        self::assertStringContainsString('$identificadores[\'curp\']', $this->model);
        self::assertStringContainsString('$identificadores[\'rfc\']', $this->model);
        self::assertStringContainsString('$identificadores[\'nss\']', $this->model);
        self::assertStringContainsString('\'historial_identidad\' => $historialIdentidad[\'datos\'] ?? []', $this->controller);
        self::assertStringContainsString('Confirma que se trate de un reingreso antes de enviar el contrato.', $this->controller);
    }

    public function testConsultaExcluyeAlCandidatoActualParaNoAlertarSusCorrecciones(): void
    {
        self::assertStringContainsString('id_candidato_origen <> :excluir_id', $this->model);
        $dataMethod = $this->section(
            $this->controller,
            'public function datosContratoFad()',
            'public function previsualizarContratoFad()'
        );
        self::assertStringContainsString('CandidatosDAO::buscarCoincidenciasIdentidadFad(', $dataMethod);
        self::assertStringContainsString('$idCandidato', $dataMethod);
    }

    private function section(string $source, string $start, string $end): string
    {
        $startPosition = strpos($source, $start);
        self::assertNotFalse($startPosition, 'No se encontró el inicio: ' . $start);
        $endPosition = strpos($source, $end, $startPosition + strlen($start));
        self::assertNotFalse($endPosition, 'No se encontró el final: ' . $end);
        return substr($source, $startPosition, $endPosition - $startPosition);
    }
}
