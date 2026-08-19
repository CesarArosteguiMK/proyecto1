<?php

declare(strict_types=1);

function asegurarContratoFiltros(bool $condicion, string $mensaje): void
{
    if (!$condicion) throw new RuntimeException($mensaje);
}

$fuente = (string)file_get_contents(__DIR__ . '/../backend/controllers/CapHum.php');
asegurarContratoFiltros(strpos($fuente, 'getCatalogoFiltrosGestion') !== false, 'Falta endpoint de catálogo de filtros.');
asegurarContratoFiltros(strpos($fuente, 'construirParametrosPaginadosGestion') !== false, 'Falta traductor de filtros visibles a IDs.');
asegurarContratoFiltros(strpos($fuente, 'ids.length === 1 ? ids[0] : 0') !== false, 'Los filtros ambiguos deben quedar sin enviar.');
asegurarContratoFiltros(strpos($fuente, 'SPARTA_GESTION_USAR_PAGINACION === true') !== false, 'El modo paginado debe conservar bandera explícita.');

$vista = (string)file_get_contents(__DIR__ . '/../backend/views/all_gestores.php');
asegurarContratoFiltros(strpos($vista, "const filtrosServidor = ['gestionEmpresaSelect', 'UserDireccion', 'UserArea', 'UserRole', 'UserPlan', 'FilterMultiplePuestos']") !== false, 'Faltan filtros de servidor en la vista paginada.');
asegurarContratoFiltros(strpos($vista, 'window.SPARTA_GESTION_PAGINA = 1;') !== false, 'Un cambio de filtro debe regresar a la primera página.');
asegurarContratoFiltros(strpos($vista, 'getUsuarios({ showLoader: false });') !== false, 'Un cambio de filtro debe consultar el listado paginado.');
asegurarContratoFiltros(strpos($vista, 'id="gestionPaginacionServidor"') !== false, 'Falta el contenedor de paginación del servidor.');
asegurarContratoFiltros(strpos($fuente, 'function cambiarPaginaGestion(delta)') !== false, 'Falta la navegación de páginas del servidor.');
asegurarContratoFiltros(strpos($fuente, 'actualizarControlesPaginacionGestion(resp.paginacion || {}, tamanoPaginaGestion)') !== false, 'Los controles deben usar metadatos reales del endpoint.');

echo "CapHumGestionFiltrosPaginadosContratoTest: OK\n";
