<?php

function conveniosDarknightAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$view = file_get_contents($root . '/backend/views/convenios_consulta.php');
$themeCss = file_get_contents($root . '/public/assets/css/darknight.css');

conveniosDarknightAssert(
    $view !== false && $themeCss !== false,
    'No se pudieron leer Crear Convenio o el tema Darknight.'
);

conveniosDarknightAssert(
    str_contains($view, 'class="container-xxl py-4 convenios-crear-page"'),
    'Crear Convenio debe tener una raiz propia para aislar Darknight.'
);

foreach ([
    'convContenido',
    'creditoBanner',
    'ofertasContainer',
    'sliderSection',
    'amortSection',
    'amortResumenCards',
    'amortResumenAplicacion',
    'modalFaqConvenios',
    'modalConciliacion',
    'modalSubirComprobante',
    'modalHistorial',
    'modalVerComprobante',
    'modalMigracion',
    'preamortTablaWrap',
] as $componentId) {
    conveniosDarknightAssert(
        str_contains($view, 'id="' . $componentId . '"'),
        'Falta un componente esperado de Crear Convenio: ' . $componentId
    );
}

foreach ([
    '.convenios-crear-page .conv-header-gradient',
    '.convenios-crear-page .credito-banner',
    '.convenios-crear-page .oferta-card',
    '.convenios-crear-page .conv-slider-section',
    '.convenios-crear-page .conv-progress-wrap',
    ':is(.convenios-crear-page, #modalHistorial) .tabla-amort',
    '#modalMigracion #migResumenCards .border',
    '#modalMigracion :is(#preamortTablaWrap, #migLibreWrap) table',
    '#modalConciliacion',
    '#modalSubirComprobante',
    '#modalVerComprobante',
    '#modalFaqConvenios .manual-tabs .nav-link.active',
    '.swal2-popup .reactivar-ofertas-grid .oferta-card',
    '.flatpickr-calendar .flatpickr-day.today',
] as $selector) {
    conveniosDarknightAssert(
        str_contains($themeCss, $selector),
        'Darknight no cubre un componente de Crear Convenio: ' . $selector
    );
}

conveniosDarknightAssert(
    str_contains($themeCss, '#libreTotalIndicador[style*="#f0fdf4"]')
        && str_contains($themeCss, '#libreTotalIndicador[style*="#fff1f2"]')
        && str_contains($themeCss, '.form-control.is-invalid'),
    'Los estados dinamicos valido, invalido y de error deben conservar contraste en Darknight.'
);

conveniosDarknightAssert(
    str_contains($view, 'conv-saldado-banner')
        && str_contains($view, 'conv-status-badge--success')
        && str_contains($view, 'conv-status-badge--danger')
        && str_contains($view, 'conv-status-badge--pending')
        && str_contains($view, 'conv-preamort-type--cierre')
        && str_contains($themeCss, '.conv-saldado-banner')
        && str_contains($themeCss, '.conv-status-badge--success')
        && str_contains($themeCss, '.conv-status-badge--danger')
        && str_contains($themeCss, '.conv-preamort-type--cierre'),
    'Los badges, credito saldado y tipos de preamortizacion deben usar tonos Darknight semanticos.'
);

conveniosDarknightAssert(
    str_contains($themeCss, '#cc-cancelamiento-pendiente-info')
        && str_contains($themeCss, '#amortResumenAplicacion')
        && str_contains($themeCss, '#docAdjuntoConvenio')
        && str_contains($themeCss, '#rayoBtns')
        && str_contains($themeCss, '#migErrorSemanal')
        && str_contains($themeCss, '.swal2-confirm[style*="34, 197, 94"]'),
    'Darknight debe cubrir avisos, documentos, resumen de aplicacion y opciones Rayo.'
);

conveniosDarknightAssert(
    str_contains($themeCss, 'rgba(21, 128, 61, 0.20)')
        && str_contains($themeCss, 'rgba(180, 83, 9, 0.20)')
        && str_contains($themeCss, 'rgba(185, 28, 28, 0.20)'),
    'Los estados de exito, advertencia y peligro deben seguir siendo distinguibles.'
);

conveniosDarknightAssert(
    str_contains($view, 'class="conv-progress-bar-fill" style="width:')
        && !str_contains($view, 'class="conv-progress-bar-fill" style"width:'),
    'La barra de progreso debe conservar un atributo style valido.'
);

conveniosDarknightAssert(
    !str_contains($view, 'border-color:#c4b5fd !important'),
    'Los paneles de documentos no deben bloquear la paleta Darknight con violeta inline importante.'
);

echo "ConveniosDarknightUiTest OK\n";
