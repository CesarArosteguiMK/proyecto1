<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';
require_once __DIR__ . '/../backend/core/Model.php';
require_once __DIR__ . '/../backend/models/CapHum.php';

use Models\CapHum;

$repeticiones = max(1, min(20, (int)($argv[1] ?? 5)));
$modo = (string)($argv[2] ?? 'completo');
$tiempos = [];
$resultado = [];

for ($indice = 0; $indice < $repeticiones; $indice++) {
    $inicio = hrtime(true);
    $resultado = $modo === 'paginado'
        ? CapHum::getResumenDocumentosRrhhPaginado(['pagina' => 1, 'tamano_pagina' => 25])
        : CapHum::getResumenDocumentosRrhhGlobal();
    $tiempos[] = (hrtime(true) - $inicio) / 1000000;

    if (empty($resultado['success'])) {
        fwrite(STDERR, ($resultado['mensaje'] ?? 'No se pudo medir el resumen documental.') . PHP_EOL);
        if (!empty($resultado['error'])) {
            fwrite(STDERR, 'Diagnóstico local: ' . (string)$resultado['error'] . PHP_EOL);
        }
        exit(1);
    }
}

$datos = (array)($resultado['datos'] ?? []);
$metricas = (array)($datos['metricas'] ?? []);
$respuestaJson = json_encode($datos, JSON_UNESCAPED_UNICODE);

printf("repeticiones=%d\n", $repeticiones);
printf("modo=%s\n", $modo);
printf("tiempo_min_ms=%.2f\n", min($tiempos));
printf("tiempo_max_ms=%.2f\n", max($tiempos));
printf("tiempo_promedio_ms=%.2f\n", array_sum($tiempos) / count($tiempos));
printf("colaboradores=%d\n", count((array)($datos['colaboradores'] ?? [])));
if (isset($datos['paginacion'])) {
    printf("total_filtrado=%d\n", (int)($datos['paginacion']['total'] ?? 0));
}
printf("documentos_catalogo=%d\n", (int)($metricas['total_documentos_catalogo'] ?? 0));
printf("respuesta_bytes=%d\n", strlen((string)$respuestaJson));
printf("memoria_pico_mb=%.2f\n", memory_get_peak_usage(true) / 1048576);
