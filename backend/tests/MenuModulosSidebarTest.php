<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/config/menu_modulos_sidebar.php';

final class MenuModulosSidebarTest extends TestCase
{
    /** @dataProvider permisosLeonidasProvider */
    public function testPermisosEspecialesLeonidasSeAgrupanEnIa(string $nombre, int $orden): void
    {
        $meta = mapPermisoEspecialToMenuMeta(900, 'Permisos especiales', $nombre);

        self::assertNotNull($meta);
        self::assertSame('IA', $meta['menu_grupo']);
        self::assertSame('fa-solid fa-brain', $meta['menu_grupo_icono']);
        self::assertSame(15, $meta['menu_grupo_orden']);
        self::assertSame($nombre, $meta['menu_item_label']);
        self::assertSame($orden, $meta['menu_item_orden']);
    }

    public function permisosLeonidasProvider(): array
    {
        return [
            'autorizar viaticos' => ['Autorizar viáticos con Leonidas', 210],
            'registrar pagos' => ['Registrar pagos de viáticos con Leonidas', 220],
            'autorizar condonaciones' => ['Autorizar condonaciones con Leonidas', 230],
        ];
    }

    public function testModalDePermisosRespetaLaCategoriaIaDeLeonidas(): void
    {
        $controller = (string) file_get_contents(dirname(__DIR__) . '/controllers/CapHum.php');

        self::assertStringContainsString("nombreModulo.includes('leonidas')", $controller);
        self::assertStringContainsString("menu_grupo: 'IA'", $controller);
        self::assertStringContainsString("menu_grupo_icono: 'fa-solid fa-brain'", $controller);
    }

    public function testNombreLeonidasTienePrioridadSobreIdsHistoricos(): void
    {
        $resultado = enriquecerPerfilesModulosConMenuSidebar([[
            'modulo_id' => 196,
            'pestana' => 'Permisos especiales',
            'modulo_nombre' => 'Registrar pagos de viáticos con Leonidas',
        ]]);

        self::assertSame('IA', $resultado[0]['menu_grupo']);
        self::assertSame(220, $resultado[0]['menu_item_orden']);
    }

    public function testRenovacionContratoFadSeAgrupaEnCapitalHumano(): void
    {
        $meta = mapPermisoEspecialToMenuMeta(
            207,
            'Permisos especiales',
            'Renovación contrato FAD'
        );

        self::assertNotNull($meta);
        self::assertSame('Capital Humano', $meta['menu_grupo']);
        self::assertSame('fa-solid fa-users', $meta['menu_grupo_icono']);
        self::assertSame('Renovación contrato FAD', $meta['menu_item_label']);
        self::assertSame(160, $meta['menu_item_orden']);

        $controller = (string) file_get_contents(dirname(__DIR__) . '/controllers/CapHum.php');
        self::assertStringContainsString('196, 197, 207', $controller);
    }

    /** @dataProvider permisosDescargaDocumentacionProvider */
    public function testPermisosDescargaDocumentacionSeAgrupanEnCreditos(int $id, string $nombre, int $orden): void
    {
        $meta = mapPermisoEspecialToMenuMeta($id, 'Permisos especiales', $nombre);

        self::assertNotNull($meta);
        self::assertSame('Créditos', $meta['menu_grupo']);
        self::assertSame('fa-solid fa-sack-dollar', $meta['menu_grupo_icono']);
        self::assertSame($orden, $meta['menu_item_orden']);
    }

    public function permisosDescargaDocumentacionProvider(): array
    {
        return [
            'INE' => [210, 'Descargar INE', 240],
            'factura' => [211, 'Descargar Factura', 250],
            'validaciones' => [212, 'Descargar Validaciones', 260],
            'evidencia' => [213, 'Descargar Evidencia', 270],
        ];
    }
}
