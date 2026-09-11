<?php

function atlasAsistenciasDarknightAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$view = file_get_contents($root . '/backend/views/atlas_asistencias.php');
$themeCss = file_get_contents($root . '/public/assets/css/darknight.css');

atlasAsistenciasDarknightAssert(
    $view !== false && $themeCss !== false,
    'No se pudieron leer Asistencias Atlas o el tema Darknight.'
);

atlasAsistenciasDarknightAssert(
    str_contains($view, 'atlas-attendance-page'),
    'Asistencias Atlas debe conservar una raiz aislada para Darknight.'
);

foreach ([
    'atlasAttendanceStart',
    'atlasAttendanceEnd',
    'atlasAttendanceCollaborator',
    'atlasAttendanceDistributor',
    'atlasAttendanceStatus',
    'atlasAttendanceDivisional',
    'atlasAttendanceEvidence',
    'atlasAttendanceRoutes',
    'atlasAttendanceTable',
    'atlasAttendanceDownloadModal',
    'atlasAttendanceEvidenceModal',
    'atlasAttendanceCoverageState',
    'atlasAttendanceDetailState',
    'atlasAttendanceRoutesSearch',
    'atlasAttendanceRoutesState',
    'atlasAttendanceImageViewer',
    'atlasAttendanceImageViewerFilmstrip',
] as $componentId) {
    atlasAsistenciasDarknightAssert(
        str_contains($view, 'id="' . $componentId . '"'),
        'Falta un componente esperado de Asistencias Atlas: ' . $componentId
    );
}

foreach ([
    '.atlas-attendance-page :is(.atlas-attendance-filter-panel, .atlas-attendance-table-panel)',
    '.atlas-attendance-page .atlas-attendance-table > thead > tr > th',
    '.atlas-attendance-page .atlas-attendance-table > tbody > tr:hover > td',
    '.atlas-attendance-page .select2-container--default .select2-selection--single',
    '.atlas-attendance-page .dataTables_wrapper',
    '.atlas-attendance-status-cumplida',
    '.atlas-attendance-status-no-realizada',
    '.atlas-attendance-status-fuera',
    '.atlas-attendance-status-mixta',
    '.atlas-attendance-status-en-visita',
    '#atlasAttendanceEvidenceModal .atlas-attendance-detail-stat',
    '#atlasAttendanceEvidenceModal .atlas-attendance-coverage-track',
    '#atlasAttendanceEvidenceModal .atlas-attendance-detail-table',
    '#atlasAttendanceEvidenceModal .atlas-attendance-credit-tag',
    '#atlasAttendanceEvidenceModal .atlas-evidence-routes-search .form-control',
    '#atlasAttendanceEvidenceModal .atlas-evidence-route-badge',
    '#atlasAttendanceEvidenceModal .atlas-evidence-route-item',
    '#atlasAttendanceEvidenceModal .atlas-route-monitor-branch.is-active',
    '#atlasAttendanceEvidenceModal .atlas-route-monitor-selection',
    '#atlasAttendanceEvidenceModal .leaflet-popup-content-wrapper',
    '#atlasAttendanceEvidenceModal .atlas-attendance-image-viewer',
    '#atlasAttendanceEvidenceModal .atlas-attendance-image-thumb.is-active',
    ':is(#atlasAttendanceEvidenceModal, #atlasAttendanceDownloadModal) .modal-content',
    ':is(#atlasAttendanceEvidenceModal, #atlasAttendanceDownloadModal) .alert-info',
] as $selector) {
    atlasAsistenciasDarknightAssert(
        str_contains($themeCss, $selector),
        'Darknight no cubre un componente de Asistencias Atlas: ' . $selector
    );
}

foreach (['#86efac', '#fecdd3', '#fde68a', '#a5f3fc', '#f1e7c8'] as $semanticColor) {
    atlasAsistenciasDarknightAssert(
        str_contains($themeCss, $semanticColor),
        'Falta un color semantico o editorial de Asistencias Atlas: ' . $semanticColor
    );
}

atlasAsistenciasDarknightAssert(
    substr_count($themeCss, '{') === substr_count($themeCss, '}'),
    'La hoja Darknight tiene llaves desbalanceadas.'
);

echo "AtlasAsistenciasDarknightUiTest OK\n";
