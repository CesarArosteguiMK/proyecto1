<?php

function estadoCuentaDarknightAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$consulta = file_get_contents($root . '/backend/views/estado_cuenta_consulta.php');
$detalleMx = file_get_contents($root . '/backend/views/estado_cuenta_request.php');
$detalleGt = file_get_contents($root . '/backend/views/estado_cuenta_guatemala.php');
$themeCss = file_get_contents($root . '/public/assets/css/darknight.css');

estadoCuentaDarknightAssert(
    $consulta !== false && $detalleMx !== false && $detalleGt !== false && $themeCss !== false,
    'No se pudieron leer las vistas de Estado de cuenta o el tema Darknight.'
);

estadoCuentaDarknightAssert(
    str_contains($consulta, 'estado-cuenta-consulta-page'),
    'La consulta inicial debe tener una raiz aislada para Darknight.'
);

foreach ([$detalleMx, $detalleGt] as $detalle) {
    estadoCuentaDarknightAssert(
        str_contains($detalle, 'ec-estatus-credito-badge'),
        'El estatus principal del credito debe tener una clase estable.'
    );
    estadoCuentaDarknightAssert(
        substr_count($detalle, 'ec-saldo-gc-metrica') >= 2
            && substr_count($detalle, 'ec-saldo-gc-icon') >= 2,
        'Saldo GC debe estar identificado en escritorio y movil.'
    );
}

foreach ([
    '.estado-cuenta-consulta-page .estado-cuenta-card',
    '.estado-cuenta-consulta-page #listaResultados .list-group-item',
    '.estado-cuenta-page .sidebar-cliente > .card',
    '.estado-cuenta-page .ec-estatus-credito-badge',
    '.estado-cuenta-page .ec-saldo-gc-metrica .ec-saldo-gc-icon',
    '.estado-cuenta-page .ec-resumen-pagos-metricas-wrap',
    '.estado-cuenta-page .tabla-scrollable .cuotas-table thead th',
    '.estado-cuenta-page .cuotas-table tbody tr:nth-child(odd) td',
    '.estado-cuenta-page .cuotas-table .badge.bg-success',
    '.estado-cuenta-page .cuotas-table .badge.bg-danger',
    '.estado-cuenta-page .cuotas-table .badge.bg-warning',
    '.estado-cuenta-page .cuotas-table .badge.bg-secondary',
    '.estado-cuenta-page .cuotas-table .badge.bg-info',
    '.estado-cuenta-page .cuotas-table .badge-anticipo',
    '.estado-cuenta-page .btn-dictaminar',
    '.estado-cuenta-page .btn-condonar',
    '#modalNotas .nota-card',
] as $selector) {
    estadoCuentaDarknightAssert(
        str_contains($themeCss, $selector),
        'Darknight no cubre un componente de Estado de cuenta: ' . $selector
    );
}

estadoCuentaDarknightAssert(
    str_contains($themeCss, 'background: linear-gradient(135deg, #166534, #15803d) !important;')
        && str_contains($themeCss, 'color: #ffffff !important;'),
    'El estatus principal debe conservar verde profundo y texto visible.'
);

estadoCuentaDarknightAssert(
    str_contains($themeCss, 'background: #f1e7c8 !important;')
        && str_contains($themeCss, 'color: #3f3521 !important;')
        && str_contains($themeCss, 'filter: none !important;'),
    'El icono de Saldo GC debe tener contraste alto en Darknight.'
);

foreach (['#166534', '#991b1b', '#854d0e', '#3f3f46', '#155e75', '#115e59'] as $semanticColor) {
    estadoCuentaDarknightAssert(
        str_contains($themeCss, $semanticColor),
        'Falta un color semantico de estatus en Estado de cuenta: ' . $semanticColor
    );
}

foreach (['bg-success', 'bg-danger', 'bg-warning', 'bg-secondary', 'bg-info', 'badge-anticipo'] as $badgeClass) {
    estadoCuentaDarknightAssert(
        str_contains($detalleMx, $badgeClass),
        'La vista debe conservar el badge original: ' . $badgeClass
    );
}

estadoCuentaDarknightAssert(
    str_contains($detalleMx, 'class="anticipo-tipo-cell"')
        && str_contains($detalleMx, 'badge-anticipo-tipo')
        && str_contains($detalleMx, '.cuotas-table .anticipo-tipo-cell { overflow: hidden;')
        && str_contains($detalleMx, 'max-width: 100%;')
        && str_contains($detalleMx, 'background: transparent !important;')
        && !str_contains($detalleMx, 'class="badge badge-anticipo badge-anticipo-tipo"'),
    'La etiqueta Anticipo debe permanecer contenida y sin fondo de color.'
);

echo "EstadoCuentaDarknightUiTest OK\n";
