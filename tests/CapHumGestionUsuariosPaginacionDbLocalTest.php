<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';
require_once __DIR__ . '/../backend/core/Model.php';
require_once __DIR__ . '/../backend/core/UsuarioFantasmaReporteria.php';
require_once __DIR__ . '/../backend/models/CapHum.php';

use Models\CapHum;

function asegurarPaginacionDb(bool $condicion, string $mensaje): void
{
    if (!$condicion) throw new RuntimeException($mensaje);
}

$inicioLegacy = microtime(true);
$legacy = CapHum::getConsultaGestoresPaginadoLegacyEnMemoria(1, false, true, ['pagina' => 1, 'tamano_pagina' => 25]);
asegurarPaginacionDb(!empty($legacy['success']), 'No se obtuvo la referencia en memoria.');
$msLegacy = (microtime(true) - $inicioLegacy) * 1000;
$inicioDb = microtime(true);
$primera = CapHum::getConsultaGestoresPaginado(1, false, true, ['pagina' => 1, 'tamano_pagina' => 25]);
asegurarPaginacionDb(!empty($primera['success']), 'No se obtuvo la primera página desde MariaDB.');
$msPrimeraDb = (microtime(true) - $inicioDb) * 1000;

$meta = (array)($primera['datos']['paginacion'] ?? []);
asegurarPaginacionDb((int)($meta['total'] ?? 0) > 0, 'La paginación debe informar total.');
asegurarPaginacionDb(count((array)($primera['datos']['usuarios'] ?? [])) <= 25, 'La página excede el tamaño solicitado.');

$ids = [];
for ($pagina = 1; $pagina <= (int)$meta['total_paginas']; $pagina++) {
    $resultado = CapHum::getConsultaGestoresPaginado(1, false, true, ['pagina' => $pagina, 'tamano_pagina' => 25]);
    asegurarPaginacionDb(!empty($resultado['success']), 'Falló la página ' . $pagina . '.');
    foreach ((array)($resultado['datos']['usuarios'] ?? []) as $persona) {
        $ids[] = (int)($persona['id'] ?? 0);
        asegurarPaginacionDb(is_array($persona['puestos'] ?? null), 'La persona debe conservar el arreglo de puestos.');
    }
}
$esperados = [];
$referenciaCompleta = CapHum::getConsultaGestoresAll(1, false, true);
foreach ((array)($referenciaCompleta['datos'] ?? []) as $fila) $esperados[(int)($fila['id'] ?? 0)] = true;
$puestosPorPersona = [];
$externosPorPersona = [];
foreach ((array)($referenciaCompleta['datos'] ?? []) as $fila) {
    $idPersona = (int)($fila['id'] ?? 0);
    if ($idPersona <= 0) continue;
    $puestosPorPersona[$idPersona][(int)($fila['id_puesto'] ?? 0)] = true;
    if ((int)($fila['es_externo'] ?? 0) === 1) $externosPorPersona[$idPersona] = true;
}
$esperadosTipo = [
    'multiples' => count(array_filter($puestosPorPersona, static fn(array $puestos): bool => count(array_filter(array_keys($puestos))) > 1)),
    'unico' => count(array_filter($puestosPorPersona, static fn(array $puestos): bool => count(array_filter(array_keys($puestos))) <= 1)),
    'externos' => count($externosPorPersona),
];
foreach ($esperadosTipo as $tipo => $totalEsperado) {
    $resultadoTipo = CapHum::getConsultaGestoresPaginado(1, false, true, ['pagina' => 1, 'tamano_pagina' => 25, 'tipo_puesto' => $tipo]);
    asegurarPaginacionDb(!empty($resultadoTipo['success']), "Falló filtro de tipo {$tipo}.");
    asegurarPaginacionDb((int)($resultadoTipo['datos']['paginacion']['total'] ?? -1) === $totalEsperado, "El total de {$tipo} no coincide con la vista heredada.");
}
$recibidos = array_values(array_filter(array_unique($ids)));
$esperados = array_values(array_filter(array_keys($esperados)));
sort($recibidos, SORT_NUMERIC);
sort($esperados, SORT_NUMERIC);
asegurarPaginacionDb($recibidos === $esperados, 'La paginación DB debe conservar exactamente las personas visibles.');
asegurarPaginacionDb(count($ids) === count($recibidos), 'No debe repetirse una persona entre páginas.');

$usuarioBuscado = (string)($primera['datos']['usuarios'][0]['usuario'] ?? '');
asegurarPaginacionDb($usuarioBuscado !== '', 'La primera página debe incluir un usuario para probar búsqueda.');
$busqueda = CapHum::getConsultaGestoresPaginado(1, false, true, ['pagina' => 1, 'tamano_pagina' => 25, 'buscar' => $usuarioBuscado]);
asegurarPaginacionDb(!empty($busqueda['success']), 'La búsqueda de servidor falló.');
asegurarPaginacionDb((int)($busqueda['datos']['paginacion']['total'] ?? 0) >= 1, 'La búsqueda debe encontrar el usuario local esperado.');

$catalogo = CapHum::getTodosDepartamentosGestion();
$primerDepartamento = (array)(($catalogo['datos'] ?? [])[0] ?? []);
asegurarPaginacionDb(!empty($primerDepartamento['id']), 'Falta departamento local para probar filtros de servidor.');
$catalogoFiltros = CapHum::getCatalogoFiltrosGestion();
asegurarPaginacionDb(!empty($catalogoFiltros['success']), 'No se obtuvo el catálogo de filtros.');
asegurarPaginacionDb(!empty($catalogoFiltros['datos']['departamentos']), 'El catálogo debe incluir departamentos.');
asegurarPaginacionDb(!empty($catalogoFiltros['datos']['puestos']), 'El catálogo debe incluir puestos.');
$filtrosValidos = [
    'id_direccion' => (int)($primerDepartamento['id_direccion'] ?? 0),
    'id_area' => (int)($primerDepartamento['id_departamento_organizacional'] ?? 0),
    'id_departamento' => (int)($primerDepartamento['id'] ?? 0),
    'id_puesto' => (int)(($primera['datos']['usuarios'][0]['puestos'][0]['id_puesto'] ?? 0)),
];
foreach ($filtrosValidos as $campo => $valor) {
    asegurarPaginacionDb($valor > 0, "Falta valor local para {$campo}.");
    $resultadoFiltro = CapHum::getConsultaGestoresPaginado(1, false, true, ['pagina' => 1, 'tamano_pagina' => 25, $campo => $valor]);
    asegurarPaginacionDb(!empty($resultadoFiltro['success']), "Falló filtro {$campo}.");
    asegurarPaginacionDb((int)($resultadoFiltro['datos']['paginacion']['total'] ?? 0) >= 1, "El filtro válido {$campo} no devolvió personas.");
    $sinCoincidencias = CapHum::getConsultaGestoresPaginado(1, false, true, ['pagina' => 1, 'tamano_pagina' => 25, $campo => 999999]);
    asegurarPaginacionDb(!empty($sinCoincidencias['success']), "Falló filtro inexistente {$campo}.");
    asegurarPaginacionDb((int)($sinCoincidencias['datos']['paginacion']['total'] ?? -1) === 0, "El filtro inexistente {$campo} no debe devolver personas.");
}

printf("CapHumGestionUsuariosPaginacionDbLocalTest: OK legacy_ms=%.2f db_primera_ms=%.2f total=%d\n", $msLegacy, $msPrimeraDb, count($recibidos));
