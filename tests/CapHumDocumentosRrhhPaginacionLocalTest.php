<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';
require_once __DIR__ . '/../backend/core/Model.php';
require_once __DIR__ . '/../backend/models/CapHum.php';

use Models\CapHum;

function asegurarPaginacion(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$completo = CapHum::getResumenDocumentosRrhhGlobal();
asegurarPaginacion(!empty($completo['success']), 'No se pudo obtener el resumen completo de referencia.');
$referencia = (array)($completo['datos']['colaboradores'] ?? []);
$metricasReferencia = (array)($completo['datos']['metricas'] ?? []);

$recibidos = [];
$pagina = 1;
do {
    $resultado = CapHum::getResumenDocumentosRrhhPaginado(['pagina' => $pagina, 'tamano_pagina' => 25]);
    asegurarPaginacion(!empty($resultado['success']), "No se pudo obtener la página {$pagina}.");
    $datos = (array)($resultado['datos'] ?? []);
    $paginacion = (array)($datos['paginacion'] ?? []);
    asegurarPaginacion((int)($paginacion['total'] ?? -1) === count($referencia), 'El total paginado debe coincidir con el resumen completo.');
    foreach ((array)($datos['colaboradores'] ?? []) as $colaborador) {
        $recibidos[] = $colaborador;
    }
    $pagina++;
} while ($pagina <= (int)($paginacion['total_paginas'] ?? 0));

asegurarPaginacion(count($recibidos) === count($referencia), 'La suma de páginas debe recuperar todos los colaboradores.');
foreach ($referencia as $indice => $esperado) {
    $actual = $recibidos[$indice] ?? [];
    foreach (['id_persona', 'codigo_contpac', 'nombre_completo', 'departamentos', 'puestos', 'total_requeridos', 'total_cargados', 'total_faltantes', 'porcentaje_local', 'faltantes_resumen'] as $campo) {
        asegurarPaginacion(($actual[$campo] ?? null) === ($esperado[$campo] ?? null), "Diferencia en {$campo} para el índice {$indice}.");
    }
}

$metricas = (array)($datos['metricas'] ?? []);
foreach (['total_colaboradores', 'total_documentos_catalogo', 'total_requeridos_global', 'total_cargados_global', 'total_faltantes_global', 'porcentaje_global', 'colaboradores_completos', 'colaboradores_con_faltantes', 'colaboradores_sin_documentos', 'colaboradores_parciales'] as $campo) {
    asegurarPaginacion(($metricas[$campo] ?? null) === ($metricasReferencia[$campo] ?? null), "Métrica global distinta: {$campo}.");
}

$sinDocumentos = CapHum::getResumenDocumentosRrhhPaginado(['pagina' => 1, 'tamano_pagina' => 25, 'filtro' => 'sin_documentos']);
asegurarPaginacion(!empty($sinDocumentos['success']), 'No se pudo aplicar el filtro sin documentos.');
foreach ((array)($sinDocumentos['datos']['colaboradores'] ?? []) as $colaborador) {
    asegurarPaginacion((int)($colaborador['total_cargados'] ?? -1) === 0, 'El filtro sin documentos devolvió una persona con cargas.');
}

$selector = CapHum::getPersonasSelectorMuestraExpedientesRrhh();
asegurarPaginacion(!empty($selector['success']), 'No se pudo obtener el selector de muestra.');
asegurarPaginacion(count((array)($selector['datos'] ?? [])) === count($referencia), 'El selector de muestra debe conservar toda la plantilla activa.');

echo "CapHumDocumentosRrhhPaginacionLocalTest: OK\n";
