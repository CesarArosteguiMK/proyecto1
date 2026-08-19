<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';
require_once __DIR__ . '/../backend/core/Model.php';
require_once __DIR__ . '/../backend/core/UsuarioFantasmaReporteria.php';
require_once __DIR__ . '/../backend/models/CapHum.php';

use Models\CapHum;

$repeticiones = max(1, min(20, (int)($argv[1] ?? 5)));
$tiemposUsuarios = [];
$tiemposCatalogo = [];
$usuarios = [];

for ($indice = 0; $indice < $repeticiones; $indice++) {
    $inicio = hrtime(true);
    $resultadoUsuarios = CapHum::getConsultaGestoresAll(1, false, true);
    $tiemposUsuarios[] = (hrtime(true) - $inicio) / 1000000;
    if (empty($resultadoUsuarios['success'])) {
        fwrite(STDERR, ($resultadoUsuarios['mensaje'] ?? 'No se pudo consultar Gestión de Personal.') . PHP_EOL);
        exit(1);
    }
    $usuarios = (array)($resultadoUsuarios['datos'] ?? []);

    $inicio = hrtime(true);
    $resultadoCatalogo = CapHum::getTodosDepartamentosGestion();
    $tiemposCatalogo[] = (hrtime(true) - $inicio) / 1000000;
    if (empty($resultadoCatalogo['success'])) {
        fwrite(STDERR, ($resultadoCatalogo['mensaje'] ?? 'No se pudo consultar el catálogo organizacional.') . PHP_EOL);
        exit(1);
    }
}

printf("repeticiones=%d\n", $repeticiones);
printf("usuarios=%d\n", count($usuarios));
printf("usuarios_promedio_ms=%.2f\n", array_sum($tiemposUsuarios) / count($tiemposUsuarios));
printf("catalogo_promedio_ms=%.2f\n", array_sum($tiemposCatalogo) / count($tiemposCatalogo));
printf("respuesta_usuarios_bytes=%d\n", strlen((string)json_encode($usuarios, JSON_UNESCAPED_UNICODE)));
printf("memoria_pico_mb=%.2f\n", memory_get_peak_usage(true) / 1048576);
