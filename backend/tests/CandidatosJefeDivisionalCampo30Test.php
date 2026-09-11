<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CandidatosJefeDivisionalCampo30Test extends TestCase
{
    public function testCampo30ProponeAEderSinModificarOtrosCandidatos(): void
    {
        $codigo = (string) file_get_contents(dirname(__DIR__) . '/controllers/CapHum.php');

        self::assertStringContainsString('private const JEFE_DIVISIONAL_CAMPO_30_ID = 2332;', $codigo);
        self::assertStringContainsString('window.candidatoModalModo === "create" && esDepartamentoCampo30Candidato()', $codigo);
        self::assertStringContainsString('CANDIDATO_JEFE_DIVISIONAL_CAMPO_30_ID', $codigo);
        self::assertStringContainsString('strpos($departamentoNormalizado, \'CAMPO 30\') !== false', $codigo);
        self::assertStringContainsString('$idJefeDivisional = self::JEFE_DIVISIONAL_CAMPO_30_ID;', $codigo);
        self::assertStringContainsString('function esSeleccionConJefeEderCandidato()', $codigo);
        self::assertStringContainsString('return esSeleccionGestorCobranzaCandidato() || esDepartamentoCampo30Candidato();', $codigo);
        self::assertStringContainsString('function seleccionarEderComoJefeCandidato(select, textoSeleccionado)', $codigo);
        self::assertStringContainsString('window.candidatoModalModo !== "create" || select.value', $codigo);
        self::assertStringContainsString('seleccionarEderComoJefeCandidato(selJefe);', $codigo);
        self::assertStringContainsString('if (!esSeleccionConJefeEderCandidato()) {', $codigo);
    }
}
