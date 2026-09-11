<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class SecurityDataExportRemovalTest extends TestCase
{
    public function testInterfazYaNoMuestraExportacionDeDatosDeSeguridad(): void
    {
        $view = (string) file_get_contents(dirname(__DIR__) . '/views/all_gestores.php');

        self::assertStringNotContainsString('btnVerDatosSeguridadGestion', $view);
        self::assertStringNotContainsString('mostrarDatosSeguridadGestion', $view);
        self::assertStringNotContainsString('puedeExportarDatosSeguridadGestion', $view);
        self::assertStringNotContainsString('/CapHum/obtenerDatosSeguridadGestores', $view);
    }

    public function testEndpointsNoPuedenEntregarContrasenas(): void
    {
        $controller = (string) file_get_contents(dirname(__DIR__) . '/controllers/CapHum.php');
        $reporteria = (string) file_get_contents(dirname(__DIR__) . '/controllers/Reporteria.php');

        self::assertStringContainsString('La función Exportar datos de seguridad fue eliminada.', $controller);
        self::assertStringContainsString("'Funcion eliminada'", $controller);
        self::assertStringNotContainsString("SELECT id, COALESCE(password", $controller);
        self::assertStringNotContainsString('MODULO_EXPORTAR_DATOS_SEGURIDAD_GESTION', $controller);
        self::assertStringContainsString("'contrasena', \$columnasSolicitadas, true", $reporteria);
        self::assertStringContainsString("fue eliminada.', 410", $reporteria);
        self::assertStringNotContainsString("'contrasena' => 'CONTRASENA'", $reporteria);
        self::assertStringNotContainsString('AS contrasena', $reporteria);
        self::assertStringNotContainsString('Datos_Seguridad', $reporteria);
    }

    public function testPermisoRetiradoQuedaInactivoSinBorrarHistorial(): void
    {
        $model = (string) file_get_contents(dirname(__DIR__) . '/models/CapHum.php');

        self::assertStringNotContainsString('MODULO_EXPORTAR_DATOS_SEGURIDAD_GESTION', $model);
        self::assertStringNotContainsString("'nombre' => 'Exportar datos de seguridad'", $model);
        self::assertStringContainsString('SET activo = 0', $model);
        self::assertStringContainsString('WHERE id = 199', $model);
    }
}
