<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';
require_once __DIR__ . '/../backend/core/Model.php';
require_once __DIR__ . '/../backend/core/UsuarioFantasmaReporteria.php';
require_once __DIR__ . '/../backend/models/CapHum.php';

use Models\CapHum;

function asegurarPaginacionGestion(bool $condicion, string $mensaje): void
{
    if (!$condicion) throw new RuntimeException($mensaje);
}

$completo = CapHum::getConsultaGestoresAll(1, false, true);
asegurarPaginacionGestion(!empty($completo['success']), 'No se obtuvo el listado completo.');
$idsEsperados = array_values(array_unique(array_filter(array_map(static fn($fila) => (int)($fila['id'] ?? 0), (array)$completo['datos']))));

$recibidos = [];
for ($pagina = 1; ; $pagina++) {
    $resultado = CapHum::getConsultaGestoresPaginado(1, false, true, ['pagina' => $pagina, 'tamano_pagina' => 25]);
    asegurarPaginacionGestion(!empty($resultado['success']), 'No se obtuvo página de Gestión.');
    $datos = (array)$resultado['datos'];
    foreach ((array)($datos['usuarios'] ?? []) as $persona) {
        $recibidos[] = (int)($persona['id'] ?? 0);
    }
    if ($pagina >= (int)($datos['paginacion']['total_paginas'] ?? 0)) break;
}

asegurarPaginacionGestion(count($recibidos) === count($idsEsperados), 'Las páginas deben conservar el total de personas del listado completo.');
$idsRecibidosUnicos = array_values(array_unique($recibidos));
$idsEsperadosUnicos = array_values(array_unique($idsEsperados));
$comparacionRecibidos = $idsRecibidosUnicos;
$comparacionEsperados = $idsEsperadosUnicos;
sort($comparacionRecibidos, SORT_NUMERIC);
sort($comparacionEsperados, SORT_NUMERIC);
if ($comparacionRecibidos !== $comparacionEsperados) {
    $esperados = array_values(array_diff($idsEsperados, $recibidos));
    $extras = array_values(array_diff($recibidos, $idsEsperados));
    throw new RuntimeException('Diferencia de personas. Faltan=' . implode(',', array_slice($esperados, 0, 10)) . ' Extras=' . implode(',', array_slice($extras, 0, 10)));
}
echo "CapHumGestionUsuariosPaginacionLocalTest: OK\n";
