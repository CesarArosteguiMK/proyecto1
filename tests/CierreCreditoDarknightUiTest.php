<?php

function cierreDarknightAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$view = file_get_contents($root . '/backend/views/cierre_credito_consulta.php');
$themeCss = file_get_contents($root . '/public/assets/css/darknight.css');

cierreDarknightAssert(
    $view !== false && $themeCss !== false,
    'No se pudieron leer la vista de Cierre de Credito o el tema Darknight.'
);

foreach ([
    'tab-convenios',
    'tab-env-finalizado',
    'tab-en-proceso',
    'tab-vobo',
    'tab-historial',
    'tab-cartera',
    'tab-peticiones',
] as $tabId) {
    cierreDarknightAssert(
        str_contains($view, 'id="' . $tabId . '"'),
        'Falta la pestana esperada de Cierre de Credito: ' . $tabId
    );
}

foreach ([
    'tablaConveniosTodos',
    'tablaVoBo',
    'tablaHistorialMovs',
    'tablaCartRecibidos',
    'tablaCartNotificados',
    'tablaPeticiones',
] as $tableId) {
    cierreDarknightAssert(
        str_contains($view, 'id="' . $tableId . '"'),
        'Falta la tabla esperada de Cierre de Credito: ' . $tableId
    );
}

foreach ([
    'body.dark-mode.darknight-mode .cc-header-gradient',
    'body.dark-mode.darknight-mode .cc-nav-tabs .nav-link.active',
    'body.dark-mode.darknight-mode #barraGeneral-wrap',
    'body.dark-mode.darknight-mode #ccTabContent .table',
    'body.dark-mode.darknight-mode #tab-peticiones > .cc-subtab-desc',
    'body.dark-mode.darknight-mode .cc-pet-row',
    'body.dark-mode.darknight-mode :is(.cc-amort-table, .cc-pet-amort-table)',
    'body.dark-mode.darknight-mode .manual-faq-modal .modal-content',
    'body.dark-mode.darknight-mode #ccModalVoBo .modal-content',
] as $selector) {
    cierreDarknightAssert(
        str_contains($themeCss, $selector),
        'Darknight no cubre un componente de Cierre de Credito: ' . $selector
    );
}

cierreDarknightAssert(
    str_contains($themeCss, '#ccTabContent [style*="color:#0003d1"]')
        && str_contains($themeCss, '#ccTabContent [style*="background:#fefce8"]')
        && str_contains($themeCss, '#ccTabContent [style*="background:#fef2f2"]'),
    'Darknight debe corregir los colores inline de alto riesgo generados por JavaScript.'
);

cierreDarknightAssert(
    str_contains($themeCss, 'tr.pagada td')
        && str_contains($themeCss, 'tr.pendiente td'),
    'Las tablas de amortizacion deben conservar estados visuales pagado y pendiente.'
);

echo "CierreCreditoDarknightUiTest OK\n";
