<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CandidatosValidacionFinalDocumentosTest extends TestCase
{
    private static function controlador(): string
    {
        return (string) file_get_contents(dirname(__DIR__) . '/controllers/CapHum.php');
    }

    private static function metodo(string $nombre, string $siguiente): string
    {
        $codigo = self::controlador();
        $inicio = strpos($codigo, 'public function ' . $nombre . '(');
        $fin = strpos($codigo, 'public function ' . $siguiente . '(', (int) $inicio + 1);

        self::assertNotFalse($inicio, 'No se encontró el método ' . $nombre);
        self::assertNotFalse($fin, 'No se encontró el límite del método ' . $nombre);

        return substr($codigo, (int) $inicio, (int) $fin - (int) $inicio);
    }

    public function testEliminarDocumentoConservaElFlujoFinalSinDependerDelRolDelUsuario(): void
    {
        $metodo = self::metodo('eliminarDocumentoCandidato', 'validarDocumentoCandidato');

        self::assertStringContainsString(
            'self::estatusCandidatoEsValidacionFinal($estatusAntesRechazo)',
            $metodo
        );
        self::assertStringNotContainsString(
            '$puedeFinalEliminar &&',
            $metodo
        );
        self::assertStringContainsString(
            'strcasecmp($estatusAntesRechazo, \'Ingreso programado\') === 0',
            $metodo
        );
        self::assertStringContainsString(
            'CandidatosDAO::updateEstatus($idCand, $estatusDespuesRechazo);',
            $metodo
        );
    }

    public function testValidarDocumentoUsaLaMismaReglaDeFlujoFinal(): void
    {
        $metodo = self::metodo('validarDocumentoCandidato', 'guardarSueldoCandidatoDocumentacion');

        self::assertStringContainsString(
            '$enFlujoFinal = self::estatusCandidatoEsValidacionFinal($estatusActual);',
            $metodo
        );
        self::assertStringContainsString(
            '$enFlujoFinal ? \'Pendiente de validacion final\' : \'Por evaluar\'',
            $metodo
        );
    }
}
