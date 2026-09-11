<?php

function historicoDarknightAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$view = file_get_contents($root . '/backend/views/convenios_reporte_historico.php');
$themeCss = file_get_contents($root . '/public/assets/css/darknight.css');

historicoDarknightAssert(
    $view !== false && $themeCss !== false,
    'No se pudieron leer Historico de convenios o el tema Darknight.'
);

historicoDarknightAssert(
    str_contains($view, 'cvh-shell convenios-historico-page'),
    'Historico de convenios debe tener una raiz aislada para Darknight.'
);

foreach ([
    'cvhFilters',
    'cvhCelulaDropdown',
    'cvhProductoDropdown',
    'cvhGestorDropdown',
    'cvhKpis',
    'cvhMiniCharts',
    'cvhRows',
    'cvhEmpty',
    'cvhDetalleModal',
    'cviModalLoading',
    'cviModalMessage',
    'cviModalContent',
    'cviModalInfoGrid',
    'cviModalAmortizacion',
    'cviModalBitacora',
] as $componentId) {
    historicoDarknightAssert(
        str_contains($view, 'id="' . $componentId . '"'),
        'Falta un componente esperado de Historico de convenios: ' . $componentId
    );
}

foreach ([
    '.convenios-historico-page :is(.cvh-toolbar, .cvh-panel, .cvh-kpi, .cvh-combo-chart)',
    '.convenios-historico-page .cvh-toolbar :is(.form-control, .form-select)',
    '.convenios-historico-page .cvh-search-panel',
    '.convenios-historico-page .cvh-search-option.active',
    '.convenios-historico-page .cvh-combo-bar',
    '.convenios-historico-page :is(.cvh-combo-segment.original, .cvh-dot.original)',
    '.convenios-historico-page .cvh-table',
    '.convenios-historico-page .cvh-table tbody tr:hover',
    '.convenios-historico-page .cvh-badge.completado',
    '.convenios-historico-page .cvh-progress > span',
    '#cvhDetalleModal .modal-content',
    '#cvhDetalleModal :is(.cvi-panel, .cvi-kpi)',
    '#cvhDetalleModal .cvi-table',
    '#cvhDetalleModal .cvi-pill:is(.parcial, .pendiente, .pendiente_conciliar, .reactivado)',
    '#cvhDetalleModal .cvi-info',
    '#cvhDetalleModal .cvi-timeline::before',
    '#cvhDetalleModal .cvi-empty.is-error',
] as $selector) {
    historicoDarknightAssert(
        str_contains($themeCss, $selector),
        'Darknight no cubre un componente de Historico de convenios: ' . $selector
    );
}

historicoDarknightAssert(
    str_contains($themeCss, 'background: #d4d4d8 !important;')
        && str_contains($themeCss, 'background: #b6a071 !important;')
        && str_contains($themeCss, 'background: #f1e7c8 !important;'),
    'El comparativo debe distinguir original, descuento y pagado sin depender de azules estructurales.'
);

historicoDarknightAssert(
    str_contains($themeCss, 'rgba(21, 128, 61, 0.24)')
        && str_contains($themeCss, 'rgba(185, 28, 28, 0.24)')
        && str_contains($themeCss, 'rgba(180, 83, 9, 0.21)'),
    'Los estados de exito, peligro y advertencia deben conservar semantica visible.'
);

historicoDarknightAssert(
    str_contains($themeCss, '@media (max-width: 767.98px)')
        && str_contains($themeCss, '@media (prefers-reduced-transparency: reduce)'),
    'Historico de convenios debe mantener cobertura responsive y de transparencia reducida.'
);

historicoDarknightAssert(
    str_contains($view, 'id="cvhRows" aria-live="polite"')
        && str_contains($view, 'id="cvhEmpty" class="cvh-empty p-4 text-center mt-3 d-none" role="status"')
        && str_contains($view, "empty.classList.add('d-none');")
        && str_contains($view, "tbody.setAttribute('aria-busy', 'true');")
        && str_contains($view, "tbody.setAttribute('aria-busy', 'false');")
        && str_contains($view, "tbody.innerHTML = '';")
        && str_contains($view, "detalleMessage.classList.add('is-error');"),
    'Carga, vacio y error deben ser mutuamente consistentes y accesibles.'
);

echo "ConveniosHistoricoDarknightUiTest OK\n";
