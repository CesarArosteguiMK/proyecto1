<?php
$atlasNow = new \DateTimeImmutable('now', new \DateTimeZone('America/Mexico_City'));
$atlasToday = $atlasNow->format('Y-m-d');
$atlasStart = $atlasNow->modify('first day of this month')->format('Y-m-d');
$atlasEnd = $atlasNow->modify('last day of this month')->format('Y-m-d');
$atlasDatasetEndDate = $atlasNow->modify('last day of this month');
$atlasDatasetStart = $atlasDatasetEndDate->modify('-365 days')->format('Y-m-d');
$atlasDatasetEnd = $atlasDatasetEndDate->format('Y-m-d');
$atlasApiReady = !empty($atlas_admin_configurada);
?>

<div class="container-fluid py-3 atlas-attendance-page">
    <style>
        .atlas-attendance-page { color: #22303e; }
        .atlas-attendance-head { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
        .atlas-attendance-title { display:flex; align-items:center; gap:.65rem; margin:0; color:#173756; font-size:1.35rem; font-weight:900; }
        .atlas-attendance-title i { color:#0f766e; }
        .atlas-attendance-subtitle { margin:.2rem 0 0; color:#64748b; font-size:.86rem; font-weight:700; }
        .atlas-attendance-actions { display:flex; align-items:center; gap:.55rem; flex-wrap:wrap; }
        .atlas-attendance-filter-panel { border:1px solid #dbe4ef; border-radius:.5rem; background:#f8fafc; padding:.9rem; margin-bottom:1rem; }
        .atlas-attendance-filters { display:flex; flex-direction:column; gap:.7rem; }
        .atlas-attendance-filter-primary { display:grid; grid-template-columns:minmax(18rem, .8fr) minmax(36rem, 1.4fr); gap:.7rem; align-items:end; }
        .atlas-attendance-filter-dates { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:.7rem; align-items:end; }
        .atlas-attendance-filter-main { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:.7rem; align-items:end; }
        .atlas-attendance-filter-secondary { display:grid; grid-template-columns:repeat(3, minmax(12rem, 1fr)) minmax(11rem, max-content); gap:.7rem; align-items:end; max-width:72rem; }
        .atlas-attendance-filter-actions { display:flex; align-items:center; }
        .atlas-attendance-filter-actions .btn { min-height:2.35rem; width:100%; }
        /* Mismo contenedor de tablas que Gestión de Capital Humano. */
        .atlas-attendance-table-panel { border:1px solid #dbe4ef; border-radius:.5rem; background:#fff; overflow:hidden; }
        .atlas-attendance-table-panel.card-datatable { box-shadow:0 .125rem .25rem rgba(161,172,184,.12); }
        .atlas-attendance-table-head { display:flex; align-items:center; justify-content:space-between; gap:.8rem; padding:.75rem .9rem; border-bottom:1px solid #e5e7eb; }
        .atlas-attendance-table-title { margin:0; color:#173756; font-size:.9rem; font-weight:900; }
        .atlas-attendance-table-meta { color:#64748b; font-size:.75rem; font-weight:800; }
        /* Gestión usa DataTables responsive: las columnas se adaptan, no se
           fuerza una barra horizontal que no aporta navegación. */
        .atlas-attendance-scroll.table-responsive { overflow-x:hidden; }
        .atlas-attendance-table { width:100% !important; min-width:0; margin:0; table-layout:fixed; }
        .atlas-attendance-table th { border:0; border-bottom:1px solid #eef2f7; background:#fff; color:#64748b; font-size:.7rem; font-weight:900; letter-spacing:0; padding:.9rem 1rem; text-transform:uppercase; white-space:nowrap; }
        .atlas-attendance-table td { border:0; border-bottom:1px solid #eef2f7; color:#566a7f; font-size:.78rem; font-weight:700; padding:1rem; vertical-align:middle; }
        .atlas-attendance-table tbody tr:hover { background:#f8fafc; }
        .atlas-attendance-table th:nth-child(1) { width:17%; }
        .atlas-attendance-table th:nth-child(2) { width:28%; }
        .atlas-attendance-table th:nth-child(3) { width:20%; }
        .atlas-attendance-table th:nth-child(4) { width:25%; }
        .atlas-attendance-table th:nth-child(5) { width:10%; }
        .atlas-attendance-main { color:#22303e; font-weight:900; line-height:1.18; }
        .atlas-attendance-sub { color:#94a3b8; font-size:.68rem; font-weight:800; line-height:1.18; margin-top:.12rem; }
        .atlas-attendance-cell { display:flex; align-items:flex-start; gap:.65rem; min-width:0; }
        .atlas-attendance-cell-content { min-width:0; }
        .atlas-attendance-cell-icon { flex:0 0 1.9rem; width:1.9rem; height:1.9rem; display:grid; place-items:center; border-radius:.4rem; font-size:.78rem; }
        .atlas-attendance-cell-icon.is-date { background:#eff6ff; color:#2563eb; }
        .atlas-attendance-cell-icon.is-collaborator { background:#ecfdf5; color:#0f766e; }
        .atlas-attendance-cell-icon.is-visits { background:#f0fdf4; color:#16a34a; }
        .atlas-agency-visits-cell { min-width:0; }
        .atlas-agency-visits-summary { color:#64748b; font-size:.68rem; font-weight:800; line-height:1.2; margin-top:.15rem; }
        .atlas-attendance-branch-summary { display:grid; gap:.22rem; min-width:0; }
        .atlas-attendance-branch-line { display:flex; align-items:baseline; justify-content:space-between; gap:.65rem; color:#64748b; font-size:.68rem; font-weight:800; line-height:1.2; }
        .atlas-attendance-branch-line strong { color:#22303e; font-size:.78rem; font-variant-numeric:tabular-nums; }
        .atlas-attendance-branch-line.is-missed strong { color:#b45309; }
        .atlas-attendance-badge { display:inline-flex; align-items:center; gap:.3rem; border-radius:999px; padding:.24rem .58rem; font-size:.68rem; font-weight:900; white-space:nowrap; }
        .atlas-attendance-status-cumplida { background:#dcfce7; color:#15803d; }
        .atlas-attendance-status-no-realizada { background:#fee2e2; color:#b91c1c; }
        .atlas-attendance-status-fuera { background:#ffedd5; color:#c2410c; }
        .atlas-attendance-status-mixta { border:1px solid #bae6fd; background:linear-gradient(90deg, #dbeafe 0%, #ccfbf1 100%); color:#0f5d78; }
        .atlas-attendance-status-en-visita { background:#dbeafe; color:#1d4ed8; }
        .atlas-attendance-status-gestion-sin-visita { background:#f1f5f9; color:#64748b; }
        .atlas-attendance-status-programada { background:#f1f5f9; color:#475569; }
        .atlas-attendance-empty { padding:2.5rem 1rem !important; text-align:center; color:#64748b !important; }
        .atlas-attendance-detail-button { display:inline-grid; place-items:center; width:2.2rem; height:2.2rem; padding:0; border:1px solid #bfdbfe; border-radius:.4rem; background:#eff6ff; color:#1d4ed8; }
        .atlas-attendance-detail-button:hover { background:#dbeafe; color:#1e40af; }
        .atlas-attendance-detail-button:focus-visible { outline:2px solid #2563eb; outline-offset:2px; }
        .atlas-evidence-modal-meta { color:#64748b; font-size:.78rem; font-weight:700; }
        .atlas-attendance-coverage { margin-bottom:1.1rem; padding:1rem; border:1px solid #cfe3f7; border-radius:.5rem; background:#fff; box-shadow:0 2px 8px rgba(15, 23, 42, .05); }
        .atlas-attendance-coverage-head { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:.85rem; }
        .atlas-attendance-coverage-heading { display:flex; align-items:center; gap:.7rem; min-width:0; }
        .atlas-attendance-coverage-icon { flex:0 0 2.25rem; width:2.25rem; height:2.25rem; display:grid; place-items:center; border-radius:.5rem; background:#e8f1ff; color:#2563eb; }
        .atlas-attendance-coverage-title { margin:0; color:#22303e; font-size:.9rem; font-weight:900; }
        .atlas-attendance-coverage-period { margin-top:.1rem; color:#64748b; font-size:.68rem; font-weight:750; }
        .atlas-attendance-coverage-month { width:min(13rem, 100%); }
        .atlas-attendance-coverage-main { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:.45rem; }
        .atlas-attendance-coverage-label { color:#64748b; font-size:.7rem; font-weight:850; }
        .atlas-attendance-coverage-value { color:#1d4ed8; font-size:1.55rem; font-weight:900; line-height:1; font-variant-numeric:tabular-nums; }
        .atlas-attendance-coverage-track { height:.55rem; overflow:hidden; border-radius:999px; background:#e2e8f0; }
        .atlas-attendance-coverage-fill { height:100%; border-radius:inherit; background:#2563eb; transition:width .2s ease; }
        .atlas-attendance-coverage-stats { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:.65rem; margin-top:.8rem; }
        .atlas-attendance-coverage-stat { min-height:4rem; padding:.65rem .75rem; border:1px solid #e2e8f0; border-radius:.45rem; background:#f8fafc; }
        .atlas-attendance-coverage-stat.is-overdue { border-color:#fecaca; background:#fff7f7; }
        .atlas-attendance-coverage-stat-value { color:#1d4ed8; font-size:1.05rem; font-weight:900; line-height:1.1; font-variant-numeric:tabular-nums; }
        .atlas-attendance-coverage-stat.is-overdue .atlas-attendance-coverage-stat-value { color:#dc2626; }
        .atlas-attendance-coverage-stat-label { margin-top:.28rem; color:#64748b; font-size:.7rem; font-weight:750; }
        .atlas-attendance-coverage-loading { min-height:8.1rem; display:grid; place-items:center; color:#64748b; font-size:.78rem; font-weight:750; }
        .atlas-attendance-detail-section { margin-top:1.1rem; padding-top:1rem; border-top:1px solid #e2e8f0; }
        .atlas-attendance-detail-section.is-first { margin-top:0; padding-top:0; border-top:0; }
        .atlas-attendance-detail-head { display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap; margin-bottom:.65rem; }
        .atlas-attendance-detail-title { margin:0; color:#22303e; font-size:.9rem; font-weight:900; }
        .atlas-attendance-detail-meta { color:#64748b; font-size:.72rem; font-weight:800; }
        .atlas-attendance-detail-tools { display:flex; align-items:flex-end; justify-content:flex-end; gap:.65rem; flex-wrap:wrap; }
        .atlas-attendance-detail-filter { min-width:12rem; }
        .atlas-attendance-detail-filter .form-label { color:#64748b; font-size:.65rem; font-weight:850; }
        .atlas-attendance-detail-table-wrap { border:1px solid #dbe4ef; border-radius:.45rem; overflow:auto; background:#fff; }
        .atlas-attendance-detail-table { min-width:1040px; margin:0; font-size:.75rem; }
        .atlas-attendance-detail-table thead th { border:0; border-bottom:1px solid #dbe4ef; background:#eef4fb; color:#566a7f; font-size:.65rem; font-weight:900; letter-spacing:0; padding:.65rem .75rem; text-transform:uppercase; white-space:nowrap; }
        .atlas-attendance-detail-table tbody td { border-color:#edf2f7; color:#566a7f; font-weight:750; padding:.65rem .75rem; vertical-align:middle; }
        .atlas-attendance-detail-table tbody tr:hover { background:#f8fafc; }
        .atlas-attendance-agency-row.is-expanded > td { background:#f8fbff; border-bottom-color:#dbeafe; }
        .atlas-attendance-agency-cell { display:flex; align-items:flex-start; gap:.65rem; min-width:14rem; }
        .atlas-attendance-agency-icon { flex:0 0 2rem; width:2rem; height:2rem; display:grid; place-items:center; border-radius:.45rem; background:#e8f1ff; color:#2563eb; }
        .atlas-attendance-visit-summary { display:grid; gap:.3rem; min-width:8.4rem; }
        .atlas-attendance-visit-line { display:flex; align-items:center; gap:.35rem; color:#64748b; font-size:.67rem; font-weight:850; white-space:nowrap; }
        .atlas-attendance-visit-line strong { min-width:1.25rem; color:#22303e; font-size:.78rem; font-variant-numeric:tabular-nums; }
        .atlas-attendance-visit-line.is-completed i { color:#0f9f83; }
        .atlas-attendance-visit-line.is-missed i { color:#dc2626; }
        .atlas-attendance-visit-line.is-scheduled i { color:#2563eb; }
        .atlas-attendance-visit-line.is-management { color:#64748b; }
        .atlas-attendance-evidence-summary { display:inline-flex; align-items:center; justify-content:center; gap:.35rem; min-width:3rem; color:#1d4ed8; font-size:.82rem; font-weight:900; }
        .atlas-attendance-history-button { min-width:7.2rem; white-space:nowrap; }
        .atlas-attendance-history-button i { transition:transform .15s ease; }
        .atlas-attendance-history-button[aria-expanded="true"] i { transform:rotate(180deg); }
        .atlas-attendance-history-row > td { padding:0 !important; background:#f8fafc; }
        .atlas-attendance-history-row:hover > td { background:#f8fafc !important; }
        .atlas-attendance-history-panel { padding:.8rem 1rem 1rem; border-left:3px solid #60a5fa; }
        .atlas-attendance-history-head { display:flex; align-items:center; justify-content:space-between; gap:.65rem; margin-bottom:.55rem; color:#566a7f; font-size:.7rem; font-weight:850; }
        .atlas-attendance-history-table-wrap { overflow:auto; border:1px solid #dbe4ef; border-radius:.4rem; background:#fff; }
        .atlas-attendance-history-table { min-width:1120px; margin:0; font-size:.7rem; }
        .atlas-attendance-history-table thead th { background:#f1f5f9; color:#64748b; font-size:.61rem; padding:.5rem .6rem; }
        .atlas-attendance-history-table tbody td { padding:.55rem .6rem; background:#fff; }
        .atlas-attendance-history-table tbody tr:hover td { background:#f8fafc; }
        .atlas-attendance-history-kind { display:inline-flex; align-items:center; gap:.25rem; color:#64748b; font-size:.62rem; font-weight:850; }
        .atlas-attendance-credit-metric { min-width:7.6rem; display:grid; justify-items:end; gap:.3rem; }
        .atlas-attendance-credit-value { color:#22303e; font-size:.92rem; font-weight:900; line-height:1; font-variant-numeric:tabular-nums; }
        .atlas-attendance-credit-tags { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:.2rem; }
        .atlas-attendance-credit-tag { display:inline-flex; align-items:center; gap:.2rem; padding:.18rem .38rem; border-radius:.35rem; background:#f1f5f9; color:#64748b; font-size:.61rem; font-weight:850; line-height:1.15; white-space:nowrap; }
        .atlas-attendance-credit-tag.is-managed { background:#eef2ff; color:#4f46e5; }
        .atlas-attendance-credit-tag.is-overdue { background:#edf2f7; color:#475569; }
        .atlas-attendance-credit-tag.is-sold { background:#ecfdf5; color:#047857; }
        .atlas-attendance-credit-tag.is-visit { background:#ecfeff; color:#0f766e; }
        .atlas-attendance-credit-loading { min-width:7.6rem; color:#64748b; font-size:.68rem; font-weight:800; white-space:nowrap; }
        .atlas-attendance-credit-unavailable { min-width:7.6rem; color:#94a3b8; font-size:.66rem; font-weight:800; white-space:nowrap; }
        .atlas-attendance-image-action { min-width:6.8rem; white-space:nowrap; }
        @media (min-width:1200px) {
            #atlasAttendanceEvidenceModal .modal-dialog { width:calc(100% - 2rem); max-width:1368px; }
        }
        #atlasAttendanceEvidenceModal .modal-content { position:relative; }
        .atlas-attendance-image-viewer { position:absolute; inset:0; z-index:10; display:flex; flex-direction:column; min-height:0; overflow:hidden; border-radius:inherit; background:#fff; }
        .atlas-attendance-image-viewer[hidden] { display:none !important; }
        .atlas-attendance-image-viewer-head { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:1rem 1.25rem; border-bottom:1px solid #e2e8f0; }
        .atlas-attendance-image-viewer-title { margin:0; color:#22303e; font-size:1rem; font-weight:900; }
        .atlas-attendance-image-viewer-subtitle { margin-top:.12rem; color:#64748b; font-size:.72rem; font-weight:750; }
        .atlas-attendance-image-viewer-back { flex:0 0 auto; white-space:nowrap; }
        .atlas-attendance-image-viewer-stage { position:relative; flex:1 1 auto; min-height:24rem; display:grid; place-items:center; overflow:hidden; padding:1rem 3.75rem; background:#f8fafc; }
        .atlas-attendance-image-viewer-state { width:100%; height:100%; min-height:22rem; display:grid; place-items:center; overflow:hidden; }
        .atlas-attendance-image-viewer-state img { display:block; width:100%; height:100%; max-height:calc(100vh - 14rem); object-fit:contain; }
        .atlas-attendance-image-viewer-loading { color:#64748b; font-size:.8rem; font-weight:800; }
        .atlas-attendance-image-viewer-nav { position:absolute; top:50%; z-index:1; width:2.5rem; height:2.5rem; display:grid; place-items:center; padding:0; transform:translateY(-50%); border:1px solid #bfdbfe; border-radius:50%; background:#fff; color:#1d4ed8; box-shadow:0 3px 10px rgba(15,23,42,.12); }
        .atlas-attendance-image-viewer-nav:hover { background:#eff6ff; color:#1e40af; }
        .atlas-attendance-image-viewer-nav:disabled { visibility:hidden; }
        .atlas-attendance-image-viewer-nav.is-previous { left:.75rem; }
        .atlas-attendance-image-viewer-nav.is-next { right:.75rem; }
        .atlas-attendance-image-viewer-footer { display:grid; gap:.55rem; min-height:2.8rem; padding:.65rem 1rem .8rem; border-top:1px solid #e2e8f0; color:#64748b; font-size:.75rem; font-weight:850; }
        .atlas-attendance-image-viewer-counter { text-align:center; }
        .atlas-attendance-image-filmstrip { display:flex; align-items:center; gap:.5rem; width:100%; min-height:4.65rem; overflow-x:auto; overscroll-behavior-x:contain; padding:.2rem .1rem .35rem; scroll-snap-type:x proximity; scrollbar-width:thin; }
        .atlas-attendance-image-thumb { position:relative; flex:0 0 5rem; width:5rem; height:4rem; display:grid; place-items:center; overflow:hidden; padding:.18rem; scroll-snap-align:center; border:2px solid transparent; border-radius:.4rem; background:#eef2f7; color:#64748b; transition:border-color .15s ease, box-shadow .15s ease, transform .15s ease; }
        .atlas-attendance-image-thumb:hover { border-color:#93c5fd; transform:translateY(-1px); }
        .atlas-attendance-image-thumb.is-active { border-color:#2563eb; box-shadow:0 0 0 2px rgba(37,99,235,.16); }
        .atlas-attendance-image-thumb canvas { display:block; width:100%; height:100%; border-radius:.22rem; background:#e2e8f0; }
        .atlas-attendance-image-thumb .spinner-border { width:1rem; height:1rem; }
        .atlas-evidence-empty { padding:3rem 1rem; color:#64748b; text-align:center; font-weight:800; }
        .atlas-evidence-routes { margin-top:1.1rem; padding-top:1rem; border-top:1px solid #e2e8f0; }
        .atlas-evidence-routes-head { display:flex; align-items:center; justify-content:space-between; gap:.75rem; margin-bottom:.75rem; flex-wrap:wrap; }
        .atlas-evidence-routes-title { margin:0; color:#22303e; font-size:.9rem; font-weight:900; }
        .atlas-evidence-routes-tools { display:flex; align-items:center; justify-content:flex-end; gap:.65rem; flex-wrap:wrap; }
        .atlas-evidence-routes-meta { color:#64748b; font-size:.72rem; font-weight:800; }
        .atlas-evidence-routes-search { position:relative; width:min(20rem, 100%); }
        .atlas-evidence-routes-search > i { position:absolute; top:50%; left:.72rem; z-index:1; transform:translateY(-50%); color:#94a3b8; pointer-events:none; }
        .atlas-evidence-routes-search .form-control { min-height:2.2rem; padding-left:2.1rem; font-size:.75rem; }
        .atlas-evidence-route-list { display:grid; gap:.75rem; }
        .atlas-evidence-route-item { overflow:hidden; border:1px solid #dbe4ef; border-radius:.45rem; background:#fff; }
        .atlas-evidence-route-item[hidden] { display:none !important; }
        .atlas-evidence-route-toggle { width:100%; display:grid; grid-template-columns:minmax(0, 1fr) auto auto; align-items:center; gap:.75rem; padding:.8rem .9rem; border:0; background:#fff; color:inherit; text-align:left; }
        .atlas-evidence-route-toggle:hover { background:#f8fafc; }
        .atlas-evidence-route-toggle:focus-visible { position:relative; z-index:2; outline:2px solid #2563eb; outline-offset:-2px; }
        .atlas-evidence-route-summary { min-width:0; }
        .atlas-evidence-route-name { overflow:hidden; color:#22303e; font-size:.82rem; font-weight:900; line-height:1.25; text-overflow:ellipsis; white-space:nowrap; }
        .atlas-evidence-route-period { display:flex; align-items:center; flex-wrap:wrap; gap:.35rem .8rem; margin-top:.3rem; color:#64748b; font-size:.68rem; font-weight:750; }
        .atlas-evidence-route-chips { display:flex; align-items:center; flex-wrap:wrap; gap:.35rem; margin-top:.45rem; }
        .atlas-evidence-route-chip { display:inline-flex; align-items:center; gap:.3rem; min-height:1.45rem; padding:.2rem .5rem; border:1px solid #bfdbfe; border-radius:999px; background:#eff6ff; color:#1d4ed8; font-size:.62rem; font-weight:900; }
        .atlas-evidence-route-badge { display:inline-flex; align-items:center; border-radius:999px; padding:.2rem .55rem; background:#e0f2fe; color:#0369a1; font-size:.65rem; font-weight:900; white-space:nowrap; }
        .atlas-evidence-route-badge.is-completed { background:#dcfce7; color:#15803d; }
        .atlas-evidence-route-badge.is-active { background:#dbeafe; color:#1d4ed8; }
        .atlas-evidence-route-badge.is-overdue { background:#fee2e2; color:#b91c1c; }
        .atlas-evidence-route-badge.is-incident { background:#fff7ed; color:#c2410c; }
        .atlas-evidence-route-chevron { width:2rem; height:2rem; display:grid; place-items:center; border:1px solid #dbe4ef; border-radius:50%; color:#2563eb; transition:transform .15s ease; }
        .atlas-evidence-route-toggle[aria-expanded="true"] .atlas-evidence-route-chevron { transform:rotate(180deg); }
        .atlas-route-monitor[hidden] { display:none !important; }
        .atlas-route-monitor { display:grid; grid-template-columns:minmax(18rem, 34%) minmax(0, 1fr); min-height:31rem; border-top:1px solid #dbe4ef; }
        .atlas-route-monitor-branches { min-width:0; border-right:1px solid #dbe4ef; background:#f8fafc; }
        .atlas-route-monitor-branches-head { display:flex; align-items:center; justify-content:space-between; gap:.5rem; min-height:3rem; padding:.65rem .8rem; border-bottom:1px solid #dbe4ef; }
        .atlas-route-monitor-branches-title { margin:0; color:#22303e; font-size:.72rem; font-weight:900; }
        .atlas-route-monitor-count { color:#64748b; font-size:.64rem; font-weight:850; white-space:nowrap; }
        .atlas-route-monitor-branch-list { max-height:28rem; overflow-y:auto; overscroll-behavior:contain; }
        .atlas-route-monitor-branch { width:100%; display:grid; grid-template-columns:2rem minmax(0, 1fr) auto; align-items:start; gap:.6rem; padding:.72rem .8rem; border:0; border-bottom:1px solid #e5eaf0; background:transparent; color:inherit; text-align:left; transition:background .15s ease, box-shadow .15s ease; }
        .atlas-route-monitor-branch:last-child { border-bottom:0; }
        .atlas-route-monitor-branch:hover { background:#eef5ff; }
        .atlas-route-monitor-branch:focus-visible { position:relative; z-index:1; outline:2px solid #2563eb; outline-offset:-2px; }
        .atlas-route-monitor-branch.is-active { background:#e8f1ff; box-shadow:inset 3px 0 #2563eb; }
        .atlas-route-monitor-order { width:1.8rem; height:1.8rem; display:grid; place-items:center; border-radius:50%; background:#dbeafe; color:#1d4ed8; font-size:.68rem; font-weight:900; }
        .atlas-route-monitor-branch-main { min-width:0; }
        .atlas-route-monitor-branch-name { display:block; overflow:hidden; color:#22303e; font-size:.72rem; font-weight:900; line-height:1.25; text-overflow:ellipsis; white-space:nowrap; }
        .atlas-route-monitor-branch-meta { display:flex; align-items:center; flex-wrap:wrap; gap:.22rem .55rem; margin-top:.28rem; color:#64748b; font-size:.62rem; font-weight:750; }
        .atlas-route-monitor-status { display:inline-flex; align-items:center; gap:.25rem; padding:.17rem .42rem; border-radius:999px; background:#eef2f7; color:#566a7f; font-size:.58rem; font-weight:900; white-space:nowrap; }
        .atlas-route-monitor-status.is-completed { background:#dcfce7; color:#15803d; }
        .atlas-route-monitor-status.is-active { background:#dbeafe; color:#1d4ed8; }
        .atlas-route-monitor-status.is-pending { background:#eff6ff; color:#2563eb; }
        .atlas-route-monitor-status.is-overdue { background:#fee2e2; color:#b91c1c; }
        .atlas-route-monitor-status.is-incident { background:#fff7ed; color:#c2410c; }
        .atlas-route-monitor-location { margin-top:.28rem; color:#94a3b8; font-size:.58rem; font-weight:800; }
        .atlas-route-monitor-map-pane { min-width:0; display:flex; flex-direction:column; padding:.75rem; background:#f8fafc; }
        .atlas-route-monitor-map-head { display:flex; align-items:center; justify-content:space-between; gap:.75rem; min-height:2.25rem; margin-bottom:.55rem; }
        .atlas-route-monitor-map-title { color:#22303e; font-size:.72rem; font-weight:900; }
        .atlas-evidence-route-map-state { min-height:0; }
        .atlas-evidence-route-map-media { width:100%; height:25.5rem; min-height:25.5rem; overflow:hidden; border:1px solid #dbe4ef; border-radius:.45rem; background:#e2e8f0; display:grid; place-items:center; }
        .atlas-evidence-route-map-media img { width:100%; height:100%; object-fit:contain; display:block; }
        .atlas-evidence-route-map-canvas { width:100%; height:100%; min-height:25.5rem; }
        .atlas-route-monitor-selection { min-height:3.6rem; display:flex; align-items:center; gap:.65rem; margin-top:.55rem; padding:.55rem .65rem; border:1px solid #dbe4ef; border-radius:.4rem; background:#fff; }
        .atlas-route-monitor-selection-icon { flex:0 0 2rem; width:2rem; height:2rem; display:grid; place-items:center; border-radius:.4rem; background:#e8f1ff; color:#2563eb; }
        .atlas-route-monitor-selection-copy { min-width:0; }
        .atlas-route-monitor-selection-name { overflow:hidden; color:#22303e; font-size:.7rem; font-weight:900; text-overflow:ellipsis; white-space:nowrap; }
        .atlas-route-monitor-selection-meta { display:flex; align-items:center; flex-wrap:wrap; gap:.25rem .7rem; margin-top:.2rem; color:#64748b; font-size:.62rem; font-weight:750; }
        .atlas-route-monitor-popup { min-width:12rem; }
        .atlas-route-monitor-popup strong { display:block; margin-bottom:.28rem; color:#22303e; font-size:.75rem; }
        .atlas-route-monitor-popup span { display:block; color:#64748b; font-size:.67rem; line-height:1.45; }
        .atlas-attendance-page .select2-container { width:100% !important; }
        .atlas-attendance-page .select2-container .select2-selection--single { min-height:2.35rem; display:flex; align-items:center; border-color:#d9dee3; }
        .atlas-attendance-page .select2-container--default .select2-selection--single .select2-selection__rendered { padding-left:.75rem; color:#566a7f; }
        .atlas-attendance-page .select2-container--default .select2-selection--single .select2-selection__arrow { height:2.25rem; }
        .atlas-attendance-page .dataTables_wrapper > .row:first-child,
        .atlas-attendance-page .dataTables_wrapper > .row:last-child,
        .atlas-attendance-page .dataTables_wrapper > .dt-layout-row { margin:0; padding:.85rem .9rem; align-items:center; }
        .atlas-attendance-page .dataTables_wrapper > .row:first-child,
        .atlas-attendance-page .dataTables_wrapper > .dt-layout-row:first-child { border-bottom:1px solid #e5e7eb; }
        .atlas-attendance-page .dataTables_wrapper > .row:last-child,
        .atlas-attendance-page .dataTables_wrapper > .dt-layout-row:last-child { border-top:1px solid #e5e7eb; }
        .atlas-attendance-page .dataTables_wrapper .dataTables_filter,
        .atlas-attendance-page .dataTables_wrapper .dataTables_length,
        .atlas-attendance-page .dataTables_wrapper .dt-search,
        .atlas-attendance-page .dataTables_wrapper .dt-length { color:#566a7f; font-size:.82rem; }
        .atlas-attendance-page .dataTables_wrapper .dataTables_filter input,
        .atlas-attendance-page .dataTables_wrapper .dt-search input { min-width:16rem; border-radius:.375rem; border-color:#d9dee3; }
        @media (max-width: 1399.98px) {
            .atlas-attendance-filter-primary { grid-template-columns:1fr; }
            .atlas-attendance-filter-secondary { max-width:none; }
        }
        @media (max-width: 991.98px) {
            .atlas-attendance-coverage-stats { grid-template-columns:repeat(2, minmax(0, 1fr)); }
            .atlas-route-monitor { grid-template-columns:1fr; }
            .atlas-route-monitor-branches { border-right:0; border-bottom:1px solid #dbe4ef; }
            .atlas-route-monitor-branch-list { max-height:17rem; }
            .atlas-evidence-route-map-media,
            .atlas-evidence-route-map-canvas { height:23rem; min-height:23rem; }
        }
        @media (max-width: 767.98px) {
            .atlas-attendance-filter-dates,
            .atlas-attendance-filter-main,
            .atlas-attendance-filter-secondary { grid-template-columns:1fr; }
            .atlas-attendance-actions,
            .atlas-attendance-actions .btn,
            .atlas-attendance-filter-actions,
            .atlas-attendance-filter-actions .btn { width:100%; }
            .atlas-attendance-filter-actions .btn { flex:1; }
            .atlas-attendance-coverage-month,
            .atlas-attendance-detail-tools,
            .atlas-attendance-detail-filter { width:100%; }
            .atlas-attendance-detail-tools { justify-content:stretch; }
            .atlas-evidence-routes-tools,
            .atlas-evidence-routes-search { width:100%; }
            .atlas-evidence-routes-tools { align-items:stretch; }
            .atlas-evidence-route-toggle { grid-template-columns:minmax(0, 1fr) auto; }
            .atlas-evidence-route-toggle > .atlas-evidence-route-badge { grid-column:1; justify-self:start; }
            .atlas-evidence-route-chevron { grid-column:2; grid-row:1 / span 2; }
        }
        @media (max-width: 575.98px) {
            .atlas-attendance-image-viewer-head { align-items:flex-start; flex-direction:column; }
            .atlas-attendance-image-viewer-back { width:100%; }
            .atlas-attendance-image-viewer-stage { min-height:18rem; padding:.75rem 3rem; }
            .atlas-attendance-image-viewer-state { min-height:16rem; }
            .atlas-attendance-image-thumb { flex-basis:4.5rem; width:4.5rem; height:3.6rem; }
            .atlas-route-monitor-map-pane { padding:.55rem; }
            .atlas-evidence-route-map-media,
            .atlas-evidence-route-map-canvas { height:19rem; min-height:19rem; }
        }
    </style>

    <div class="atlas-attendance-head">
        <div>
            <h1 class="atlas-attendance-title">
                <i class="fa-solid fa-clipboard-user"></i>
                <span>Asistencias Atlas</span>
            </h1>
            <p class="atlas-attendance-subtitle">Visitas, ubicación, permanencia y actividad registrada desde la app.</p>
        </div>
        <div class="atlas-attendance-actions">
            <button type="button" class="btn btn-label-secondary" id="atlasAttendanceRefresh" title="Actualizar reporte">
                <i class="fa-solid fa-rotate me-2"></i>Actualizar
            </button>
            <button type="button" class="btn btn-success" id="atlasAttendanceDownload" title="Descargar archivo Excel">
                <i class="fa-solid fa-file-excel me-2"></i>Descargar Excel
            </button>
        </div>
    </div>

    <?php if (!$atlasApiReady): ?>
        <div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>El servicio para reportes se encuentra en mantenimiento, en breves desplegamos y podras volver a utilizarlo con normalidad..</span>
        </div>
    <?php endif; ?>

    <section class="atlas-attendance-filter-panel" aria-label="Filtros de asistencias">
        <div class="atlas-attendance-filters">
            <div class="atlas-attendance-filter-primary">
                <div class="atlas-attendance-filter-dates">
                    <div>
                        <label class="form-label mb-1" for="atlasAttendanceStart">Fecha inicio</label>
                        <input class="form-control form-control-sm" type="date" id="atlasAttendanceStart"
                               min="<?= htmlspecialchars($atlasDatasetStart, ENT_QUOTES, 'UTF-8') ?>"
                               max="<?= htmlspecialchars($atlasDatasetEnd, ENT_QUOTES, 'UTF-8') ?>"
                               value="<?= htmlspecialchars($atlasStart, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div>
                        <label class="form-label mb-1" for="atlasAttendanceEnd">Fecha fin</label>
                        <input class="form-control form-control-sm" type="date" id="atlasAttendanceEnd"
                               min="<?= htmlspecialchars($atlasDatasetStart, ENT_QUOTES, 'UTF-8') ?>"
                               max="<?= htmlspecialchars($atlasDatasetEnd, ENT_QUOTES, 'UTF-8') ?>"
                               value="<?= htmlspecialchars($atlasEnd, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="atlas-attendance-filter-main">
                    <div>
                        <label class="form-label mb-1" for="atlasAttendanceCollaborator">Colaborador</label>
                        <select class="form-select form-select-sm atlas-attendance-select" id="atlasAttendanceCollaborator">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label mb-1" for="atlasAttendanceDistributor">Distribuidor</label>
                        <select class="form-select form-select-sm atlas-attendance-select" id="atlasAttendanceDistributor">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label mb-1" for="atlasAttendanceStatus">Estatus</label>
                        <select class="form-select form-select-sm atlas-attendance-select" id="atlasAttendanceStatus">
                            <option value="">Todos</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="atlas-attendance-filter-secondary">
                <div>
                    <label class="form-label mb-1" for="atlasAttendanceDivisional">Divisional</label>
                    <select class="form-select form-select-sm atlas-attendance-select" id="atlasAttendanceDivisional">
                        <option value="">Todas</option>
                    </select>
                </div>
                <div>
                    <label class="form-label mb-1" for="atlasAttendanceEvidence">Evidencias</label>
                    <select class="form-select form-select-sm atlas-attendance-select" id="atlasAttendanceEvidence">
                        <option value="">Todas</option>
                        <option value="con">Con evidencias</option>
                        <option value="incompletas">Incompletas</option>
                        <option value="sin">Sin evidencias</option>
                    </select>
                </div>
                <div>
                    <label class="form-label mb-1" for="atlasAttendanceRoutes">Rutas</label>
                    <select class="form-select form-select-sm atlas-attendance-select" id="atlasAttendanceRoutes">
                        <option value="">Todas</option>
                        <option value="con">Con rutas</option>
                        <option value="sin">Sin rutas</option>
                    </select>
                </div>
                <div class="atlas-attendance-filter-actions">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="atlasAttendanceClear" title="Eliminar filtros">
                        <i class="fa-solid fa-filter-circle-xmark me-2"></i>Eliminar filtros
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="atlas-attendance-table-panel card-datatable">
        <div class="atlas-attendance-table-head">
            <h2 class="atlas-attendance-table-title">Colaboradores</h2>
            <span class="atlas-attendance-table-meta" id="atlasAttendanceGenerated">Sin consultar</span>
        </div>
        <div class="atlas-attendance-scroll table-responsive">
            <table id="atlasAttendanceTable" class="dt-responsive table border-top table-hover atlas-attendance-table w-100">
                <thead>
                    <tr>
                        <th title="Fecha más reciente con actividad dentro del periodo filtrado">Fecha</th>
                        <th>Colaborador</th>
                        <th title="Resumen calculado con los estados de sus visitas dentro del periodo">Estatus del colaborador</th>
                        <th>Sucursales</th>
                        <th class="text-center">Detalles</th>
                    </tr>
                </thead>
                <tbody id="atlasAttendanceBody"></tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade" id="atlasAttendanceDownloadModal" tabindex="-1"
     aria-labelledby="atlasAttendanceDownloadTitle" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <form class="modal-content" id="atlasAttendanceDownloadForm">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="atlasAttendanceDownloadTitle">
                        <i class="fa-solid fa-file-excel me-2 text-success"></i>Descargar asistencias
                    </h2>
                    <div class="atlas-evidence-modal-meta">El archivo se agrupará por colaborador.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-bold" for="atlasAttendanceDownloadStart">Fecha inicial</label>
                        <input class="form-control" type="date" id="atlasAttendanceDownloadStart"
                               min="<?= htmlspecialchars($atlasDatasetStart, ENT_QUOTES, 'UTF-8') ?>"
                               max="<?= htmlspecialchars($atlasDatasetEnd, ENT_QUOTES, 'UTF-8') ?>"
                               required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-bold" for="atlasAttendanceDownloadEnd">Fecha final</label>
                        <input class="form-control" type="date" id="atlasAttendanceDownloadEnd"
                               min="<?= htmlspecialchars($atlasDatasetStart, ENT_QUOTES, 'UTF-8') ?>"
                               max="<?= htmlspecialchars($atlasDatasetEnd, ENT_QUOTES, 'UTF-8') ?>"
                               required>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info mb-0 py-2" role="status">
                            Un día cuenta como asistencia cuando se alcanza el mínimo configurado de agencias con check-in. El archivo también incluye al personal asignado en el presupuesto del periodo, aunque no tenga actividad registrada.
                        </div>
                        <div class="invalid-feedback d-block mt-2 d-none" id="atlasAttendanceDownloadError">
                            Selecciona un rango de fechas válido.
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-end">
                <button type="submit" class="btn btn-success" id="atlasAttendanceDownloadConfirm">
                    <i class="fa-solid fa-download me-2"></i>Descargar archivo
                </button>
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="atlasAttendanceEvidenceModal" tabindex="-1" aria-labelledby="atlasAttendanceEvidenceTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="atlasAttendanceEvidenceTitle">
                        <i class="fa-solid fa-clipboard-user me-2 text-primary"></i>Detalle de asistencias
                    </h2>
                    <div class="atlas-evidence-modal-meta" id="atlasAttendanceEvidenceMeta"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <section class="atlas-attendance-coverage" aria-label="Cobertura mensual de sucursales">
                    <div class="atlas-attendance-coverage-head">
                        <div class="atlas-attendance-coverage-heading">
                            <span class="atlas-attendance-coverage-icon"><i class="fa-solid fa-location-dot"></i></span>
                            <div>
                                <h3 class="atlas-attendance-coverage-title">Cobertura de sucursales</h3>
                                <div class="atlas-attendance-coverage-period" id="atlasAttendanceCoveragePeriod"></div>
                            </div>
                        </div>
                        <select class="form-select form-select-sm atlas-attendance-coverage-month"
                                id="atlasAttendanceCoverageMonth"
                                aria-label="Mes de cobertura"></select>
                    </div>
                    <div id="atlasAttendanceCoverageState"></div>
                </section>

                <section class="atlas-attendance-detail-section is-first" aria-label="Actividad registrada">
                    <div class="atlas-attendance-detail-head">
                        <h3 class="atlas-attendance-detail-title">
                            <i class="fa-solid fa-location-dot me-2 text-primary"></i>Actividad registrada
                        </h3>
                        <div class="atlas-attendance-detail-tools">
                            <div class="atlas-attendance-detail-filter">
                                <label class="form-label mb-1" for="atlasAttendanceDetailStatus">Estatus</label>
                                <select class="form-select form-select-sm" id="atlasAttendanceDetailStatus">
                                    <option value="">Todos los estatus</option>
                                </select>
                            </div>
                            <span class="atlas-attendance-detail-meta" id="atlasAttendanceDetailMeta"></span>
                        </div>
                    </div>
                    <div id="atlasAttendanceCreditMetricsNotice"></div>
                    <div id="atlasAttendanceDetailState"></div>
                </section>

                <section class="atlas-evidence-routes" aria-label="Rutas Spartan del usuario seleccionado">
                    <div class="atlas-evidence-routes-head">
                        <h3 class="atlas-evidence-routes-title">
                            <i class="fa-solid fa-route me-2 text-primary"></i>Rutas generadas por el usuario
                        </h3>
                        <div class="atlas-evidence-routes-tools">
                            <span class="atlas-evidence-routes-meta" id="atlasAttendanceRoutesMeta"></span>
                            <div class="atlas-evidence-routes-search">
                                <label class="visually-hidden" for="atlasAttendanceRoutesSearch">Buscar rutas</label>
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" class="form-control form-control-sm" id="atlasAttendanceRoutesSearch"
                                       placeholder="Buscar ruta, sucursal o FK" autocomplete="off" disabled>
                            </div>
                        </div>
                    </div>
                    <div id="atlasAttendanceRoutesState"></div>
                </section>
            </div>
            <div class="atlas-attendance-image-viewer" id="atlasAttendanceImageViewer"
                 role="dialog" aria-modal="true" aria-labelledby="atlasAttendanceImageViewerTitle"
                 aria-hidden="true" hidden>
                <div class="atlas-attendance-image-viewer-head">
                    <div>
                        <h3 class="atlas-attendance-image-viewer-title" id="atlasAttendanceImageViewerTitle">
                            <i class="fa-solid fa-images me-2 text-primary"></i>Imágenes de la visita
                        </h3>
                        <div class="atlas-attendance-image-viewer-subtitle">Evidencias fotográficas registradas</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-label-secondary atlas-attendance-image-viewer-back"
                            data-atlas-image-viewer-close aria-label="Regresar a las asistencias">
                        <i class="fa-solid fa-arrow-left me-1"></i>Regresar a las asistencias
                    </button>
                </div>
                <div class="atlas-attendance-image-viewer-stage">
                    <button type="button" class="atlas-attendance-image-viewer-nav is-previous"
                            data-atlas-image-viewer-previous title="Imagen anterior" aria-label="Imagen anterior">
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                    <div class="atlas-attendance-image-viewer-state" id="atlasAttendanceImageViewerState" aria-live="polite"></div>
                    <button type="button" class="atlas-attendance-image-viewer-nav is-next"
                            data-atlas-image-viewer-next title="Imagen siguiente" aria-label="Imagen siguiente">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
                <div class="atlas-attendance-image-viewer-footer">
                    <div class="atlas-attendance-image-viewer-counter" id="atlasAttendanceImageViewerCounter"></div>
                    <div class="atlas-attendance-image-filmstrip" id="atlasAttendanceImageViewerFilmstrip"
                         role="group" aria-label="Fotografías de la visita"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const apiReady = <?= $atlasApiReady ? 'true' : 'false' ?>;
    const initialStart = <?= json_encode($atlasStart, JSON_UNESCAPED_SLASHES) ?>;
    const initialEnd = <?= json_encode($atlasEnd, JSON_UNESCAPED_SLASHES) ?>;
    const datasetStart = <?= json_encode($atlasDatasetStart, JSON_UNESCAPED_SLASHES) ?>;
    const datasetEnd = <?= json_encode($atlasDatasetEnd, JSON_UNESCAPED_SLASHES) ?>;
    const today = <?= json_encode($atlasToday, JSON_UNESCAPED_SLASHES) ?>;
    const startInput = document.getElementById('atlasAttendanceStart');
    const endInput = document.getElementById('atlasAttendanceEnd');
    const collaboratorSelect = document.getElementById('atlasAttendanceCollaborator');
    const distributorSelect = document.getElementById('atlasAttendanceDistributor');
    const statusSelect = document.getElementById('atlasAttendanceStatus');
    const divisionalSelect = document.getElementById('atlasAttendanceDivisional');
    const evidenceSelect = document.getElementById('atlasAttendanceEvidence');
    const routeSelect = document.getElementById('atlasAttendanceRoutes');
    const body = document.getElementById('atlasAttendanceBody');
    const downloadButton = document.getElementById('atlasAttendanceDownload');
    const downloadModalElement = document.getElementById('atlasAttendanceDownloadModal');
    const downloadForm = document.getElementById('atlasAttendanceDownloadForm');
    const downloadStartInput = document.getElementById('atlasAttendanceDownloadStart');
    const downloadEndInput = document.getElementById('atlasAttendanceDownloadEnd');
    const downloadError = document.getElementById('atlasAttendanceDownloadError');
    const downloadConfirmButton = document.getElementById('atlasAttendanceDownloadConfirm');
    const evidenceModalElement = document.getElementById('atlasAttendanceEvidenceModal');
    const evidenceMeta = document.getElementById('atlasAttendanceEvidenceMeta');
    const detailMeta = document.getElementById('atlasAttendanceDetailMeta');
    const creditMetricsNotice = document.getElementById('atlasAttendanceCreditMetricsNotice');
    const detailState = document.getElementById('atlasAttendanceDetailState');
    const detailStatusSelect = document.getElementById('atlasAttendanceDetailStatus');
    const coverageMonthSelect = document.getElementById('atlasAttendanceCoverageMonth');
    const coveragePeriod = document.getElementById('atlasAttendanceCoveragePeriod');
    const coverageState = document.getElementById('atlasAttendanceCoverageState');
    const routesMeta = document.getElementById('atlasAttendanceRoutesMeta');
    const routesSearch = document.getElementById('atlasAttendanceRoutesSearch');
    const routesState = document.getElementById('atlasAttendanceRoutesState');
    const imageViewer = document.getElementById('atlasAttendanceImageViewer');
    const imageViewerState = document.getElementById('atlasAttendanceImageViewerState');
    const imageViewerCounter = document.getElementById('atlasAttendanceImageViewerCounter');
    const imageViewerFilmstrip = document.getElementById('atlasAttendanceImageViewerFilmstrip');
    const imageViewerPrevious = imageViewer.querySelector('[data-atlas-image-viewer-previous]');
    const imageViewerNext = imageViewer.querySelector('[data-atlas-image-viewer-next]');
    const imageViewerClose = imageViewer.querySelector('[data-atlas-image-viewer-close]');
    const evidenceModalHeader = evidenceModalElement.querySelector('.modal-header');
    const evidenceModalBody = evidenceModalElement.querySelector('.modal-body');
    let downloadModal = null;
    let evidenceModal = null;
    let visibleRows = [];
    let visibleGroups = [];
    let attendanceTable = null;
    let generatedAt = '';
    let perimeterMeters = null;
    let loading = false;
    let loadingAlertOpen = false;
    let attendanceExporting = false;
    let activeDetailGroup = null;
    let coverageAbortController = null;
    let creditMetricsAbortController = null;
    let activeCreditMetrics = new Map();
    let creditMetricsLoading = false;
    let creditMetricsLoaded = false;
    let creditMetricsError = '';
    let lastDetailTrigger = null;
    let imageViewerIds = [];
    let imageViewerIndex = 0;
    let imageViewerLoadSession = 0;
    let lastImageViewerTrigger = null;
    const imageViewerCache = new Map();
    const routeMapPointsById = new Map();
    const routeSearchIndexById = new Map();
    const routeMapInstances = new Map();
    const routeMapMarkersById = new Map();

    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const number = (value) => Number(value || 0).toLocaleString('es-MX');
    const showAttendanceLoading = () => {
        if (typeof Swal === 'undefined') return;
        loadingAlertOpen = true;
        Swal.fire({
            title: 'Cargando asistencias...',
            html: '<span style="font-size:.875rem;color:#64748b;">Consultando visitas y gestiones registradas</span>',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => Swal.showLoading(),
        });
    };
    const hideAttendanceLoading = () => {
        if (!loadingAlertOpen || typeof Swal === 'undefined') return;
        loadingAlertOpen = false;
        if (Swal.isVisible()) Swal.close();
    };
    const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
    const isTransientNetworkError = (error) => {
        const message = String(error?.message || error || '').toLowerCase();
        return error instanceof TypeError
            || message.includes('failed to fetch')
            || message.includes('network')
            || message.includes('load failed')
            || message.includes('err_network_changed');
    };
    const fetchJsonWithNetworkRetry = async (url, options = {}, retries = 2) => {
        let lastError = null;
        for (let attempt = 0; attempt <= retries; attempt++) {
            try {
                const response = await fetch(url, {
                    cache: 'no-store',
                    ...options,
                });
                const text = await response.text();
                let payload = null;
                if (text.trim() !== '') {
                    try {
                        payload = JSON.parse(text);
                    } catch (parseError) {
                        payload = null;
                    }
                }
                return { response, payload };
            } catch (error) {
                lastError = error;
                if (attempt >= retries || !isTransientNetworkError(error)) {
                    throw error;
                }
                await wait(600 * (attempt + 1));
            }
        }
        throw lastError;
    };
    const agencyVisitKey = (row, index = -1) => {
        const fk = String(row?.fk_sucursal ?? '').trim();
        if (fk) return `fk_sucursal:${fk}`;
        const routeBranch = String(row?.ruta_sucursal_id ?? '').trim();
        if (routeBranch) return `ruta_sucursal_id:${routeBranch}`;
        const agency = String(row?.agencia ?? '').trim().toLowerCase();
        const distributor = String(row?.distribuidor ?? '').trim().toLowerCase();
        const named = [agency, distributor].filter(Boolean).join('|');
        return named ? `agencia:${named}` : `fila:${index}`;
    };

    const collaboratorKey = (row) => {
        const personaId = String(row?.colaborador_persona_id ?? row?.gestor_persona_id ?? '').trim();
        if (personaId) return `persona:${personaId}`;
        const name = String(row?.colaborador || '').trim().toLocaleLowerCase('es-MX');
        return name ? `nombre:${name}` : 'sin-asignar';
    };

    const visitHourEntry = (row) => {
        const date = String(row?.fecha || '').trim();
        const start = String(row?.hora_llegada || row?.hora_confirmacion_llegada || row?.hora_gestion || '').trim();
        const end = String(row?.hora_salida || row?.hora_termino_visita || '').trim();
        const parts = [];
        if (date) parts.push(date);
        if (start && end) parts.push(`${start}-${end}`);
        else if (start) parts.push(start);
        else if (end) parts.push(`Salida ${end}`);
        else parts.push('Hora no disponible');
        return {
            date,
            start,
            end,
            label: parts.join(' '),
            hasTime: Boolean(start || end),
        };
    };

    const rowEvidenceCount = (row) => {
        const evidences = Array.isArray(row?.evidencias) ? row.evidencias : [];
        return Math.max(Math.max(0, Number(row?.total_evidencias) || 0), evidences.length);
    };

    const rowImageEvidences = (row) => {
        const availableValues = [true, 1, '1', 'true'];
        const seen = new Set();
        return (Array.isArray(row?.evidencias) ? row.evidencias : []).filter((evidence) => {
            if (!evidence || !evidence.id || !availableValues.includes(evidence.disponible)) return false;
            const id = Number(evidence.id);
            if (!Number.isInteger(id) || id <= 0 || seen.has(id)) return false;
            const mimeType = String(evidence.mime_type || '').trim().toLowerCase();
            const kind = String(evidence.tipo || '').trim().toLowerCase();
            const name = String(evidence.nombre || '').trim().toLowerCase();
            const isImage = mimeType.startsWith('image/')
                || ['imagen', 'foto', 'fotografia'].includes(kind)
                || /\.(jpe?g|png|webp|gif|heic|heif)$/.test(name);
            if (isImage) seen.add(id);
            return isImage;
        });
    };

    const rowImageActionHtml = (row) => {
        const imageIds = rowImageEvidences(row).map((evidence) => Number(evidence.id));
        if (!imageIds.length) {
            return `<button type="button" class="btn btn-sm btn-label-secondary atlas-attendance-image-action" disabled>
                <i class="fa-regular fa-image me-1"></i>Sin imagen
            </button>`;
        }
        const title = imageIds.length === 1
            ? 'Ver fotografía de la visita'
            : `Ver ${imageIds.length} fotografías de la visita`;
        return `<button type="button" class="btn btn-sm btn-label-primary atlas-attendance-image-action"
                        data-atlas-image-ids="${imageIds.join(',')}" title="${escapeHtml(title)}">
            <i class="fa-solid fa-image me-1"></i>Ver imagen
        </button>`;
    };

    const attendanceValueIsEmpty = (value) => (
        value === null
        || value === undefined
        || (typeof value === 'string' && value.trim() === '')
    );

    const attendanceStableId = (row, keys) => {
        for (const key of keys) {
            const value = String(row?.[key] ?? '').trim();
            if (value && value !== '0') return `${key}:${value}`;
        }
        return '';
    };

    const attendanceActivityIdentity = (row, index = -1) => {
        const isVisit = row?.es_visita !== false;
        const stableId = attendanceStableId(row, isVisit
            ? ['visita_id', 'checkin_id', 'asistencia_id', 'ruta_visita_id', 'ruta_sucursal_visita_id']
            : ['gestion_id', 'actividad_id', 'movimiento_id']);
        if (stableId) return `${isVisit ? 'visita' : 'gestion'}:${stableId}`;

        const date = String(row?.fecha || '').trim();
        const start = String(
            row?.checkin_at
            || row?.hora_llegada
            || row?.hora_confirmacion_llegada
            || row?.hora_gestion
            || ''
        ).trim();
        const end = String(row?.hora_salida || row?.hora_termino_visita || '').trim();
        const routeId = String(row?.ruta_id ?? row?.ruta_sucursal_id ?? '').trim();
        const status = String(row?.estatus_visita || '').trim().toLocaleLowerCase('es-MX');
        const observation = isVisit ? '' : String(row?.observaciones || '').trim().toLocaleLowerCase('es-MX');
        return [
            isVisit ? 'visita' : 'gestion',
            date,
            agencyVisitKey(row, index),
            routeId,
            start,
            end,
            status,
            observation,
        ].join('|');
    };

    const mergeAttendanceEvidenceLists = (left, right) => {
        const merged = [];
        const seen = new Set();
        [...(Array.isArray(left) ? left : []), ...(Array.isArray(right) ? right : [])].forEach((evidence, index) => {
            if (!evidence || typeof evidence !== 'object') return;
            const id = String(evidence.id ?? '').trim();
            const fallback = [evidence.nombre, evidence.mime_type, evidence.tipo, index].join('|');
            const key = id ? `id:${id}` : `archivo:${fallback}`;
            if (seen.has(key)) return;
            seen.add(key);
            merged.push(evidence);
        });
        return merged;
    };

    const mergeAttendanceActivityRows = (current, incoming) => {
        if (!current) return {
            ...incoming,
            evidencias: Array.isArray(incoming?.evidencias) ? [...incoming.evidencias] : [],
        };
        const merged = { ...current };
        Object.entries(incoming || {}).forEach(([key, value]) => {
            if (attendanceValueIsEmpty(merged[key]) && !attendanceValueIsEmpty(value)) merged[key] = value;
        });
        merged.evidencias = mergeAttendanceEvidenceLists(current.evidencias, incoming?.evidencias);
        merged.total_evidencias = Math.max(
            rowEvidenceCount(current),
            rowEvidenceCount(incoming),
            merged.evidencias.length
        );
        merged.gestiones_realizadas = Math.max(
            Math.max(0, Number(current?.gestiones_realizadas) || 0),
            Math.max(0, Number(incoming?.gestiones_realizadas) || 0)
        );
        return merged;
    };

    const uniqueAttendanceActivities = (rows) => {
        const activities = new Map();
        (rows || []).forEach((row, index) => {
            const key = attendanceActivityIdentity(row, index);
            activities.set(key, mergeAttendanceActivityRows(activities.get(key), row));
        });
        return [...activities.values()].sort((left, right) => {
            const leftKey = `${left?.fecha || ''} ${left?.hora_llegada || left?.hora_gestion || ''}`;
            const rightKey = `${right?.fecha || ''} ${right?.hora_llegada || right?.hora_gestion || ''}`;
            return rightKey.localeCompare(leftKey, 'es');
        });
    };

    const attendanceAgencyEvidenceCount = (rows) => {
        const evidenceIds = new Set();
        let unavailableDetails = 0;
        (rows || []).forEach((row) => {
            const evidences = Array.isArray(row?.evidencias) ? row.evidencias : [];
            const rowIds = new Set(evidences
                .map((evidence) => String(evidence?.id ?? '').trim())
                .filter(Boolean));
            rowIds.forEach((id) => evidenceIds.add(id));
            unavailableDetails += Math.max(0, rowEvidenceCount(row) - rowIds.size);
        });
        return evidenceIds.size + unavailableDetails;
    };

    const attendanceAgencyGroups = (rows) => {
        const agencies = new Map();
        (rows || []).forEach((row, index) => {
            const key = agencyVisitKey(row, index);
            const agency = agencies.get(key) || { key, sourceRows: [] };
            agency.sourceRows.push(row);
            agencies.set(key, agency);
        });

        return [...agencies.values()].map((agency) => {
            const activities = uniqueAttendanceActivities(agency.sourceRows);
            const visitRows = activities.filter((row) => row?.es_visita !== false);
            const managementRows = activities.filter((row) => row?.es_visita === false);
            const representative = activities[0] || agency.sourceRows[0] || {};
            return {
                ...agency,
                rows: activities,
                visitRows,
                managementRows,
                representative,
                completedVisits: visitRows.filter(rowHasCheckIn).length,
                missedVisits: visitRows.filter(rowIsMissedVisit).length,
                scheduledVisits: visitRows.filter((row) => !rowHasCheckIn(row) && !rowIsMissedVisit(row)).length,
                evidenceCount: attendanceAgencyEvidenceCount(activities),
                name: representative.agencia || 'Sin agencia',
                distributor: representative.distribuidor || 'Sin distribuidor',
            };
        }).sort((left, right) => left.name.localeCompare(right.name, 'es'));
    };

    const setImageViewerBackgroundInert = (value) => {
        [evidenceModalHeader, evidenceModalBody].forEach((element) => {
            if (element instanceof HTMLElement) element.inert = value;
        });
    };

    const renderImageViewerError = () => {
        imageViewerState.innerHTML = `<div class="alert alert-info mb-0" role="status">
            <i class="fa-solid fa-circle-info me-2"></i>No pudimos mostrar esta imagen en este momento.
        </div>`;
    };

    const imageViewerThumbnailButton = (evidenceId) => imageViewerFilmstrip.querySelector(
        `[data-atlas-image-id="${evidenceId}"]`
    );

    const paintImageViewerThumbnail = (evidenceId, img) => {
        const button = imageViewerThumbnailButton(evidenceId);
        if (!button || !img.naturalWidth || !img.naturalHeight) return;
        const canvas = document.createElement('canvas');
        const width = 160;
        const height = 120;
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d');
        if (!context) return;
        context.fillStyle = '#e2e8f0';
        context.fillRect(0, 0, width, height);
        const scale = Math.min(width / img.naturalWidth, height / img.naturalHeight);
        const drawWidth = img.naturalWidth * scale;
        const drawHeight = img.naturalHeight * scale;
        context.drawImage(img, (width - drawWidth) / 2, (height - drawHeight) / 2, drawWidth, drawHeight);
        button.replaceChildren(canvas);
    };

    const renderImageViewerThumbnailError = (evidenceId) => {
        const button = imageViewerThumbnailButton(evidenceId);
        if (!button) return;
        button.innerHTML = '<i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>';
    };

    const imageViewerEntry = (evidenceId) => {
        let entry = imageViewerCache.get(evidenceId);
        if (entry) return entry;

        const img = new Image();
        img.className = 'atlas-attendance-image-viewer-media';
        img.decoding = 'async';
        entry = { img, status: 'loading', settled: null };
        entry.settled = new Promise((resolve) => {
            img.addEventListener('load', () => {
                entry.status = 'loaded';
                paintImageViewerThumbnail(evidenceId, img);
                if (!imageViewer.hidden && imageViewerIds[imageViewerIndex] === evidenceId) {
                    img.alt = `Evidencia ${imageViewerIndex + 1} de ${imageViewerIds.length}`;
                    imageViewerState.replaceChildren(img);
                }
                resolve(entry);
            }, { once: true });
            img.addEventListener('error', () => {
                entry.status = 'error';
                renderImageViewerThumbnailError(evidenceId);
                if (!imageViewer.hidden && imageViewerIds[imageViewerIndex] === evidenceId) {
                    renderImageViewerError();
                }
                resolve(entry);
            }, { once: true });
        });
        imageViewerCache.set(evidenceId, entry);
        img.src = `/Atlas/verEvidenciaAsistencia?id=${encodeURIComponent(evidenceId)}`;
        return entry;
    };

    const updateImageViewerFilmstripSelection = () => {
        imageViewerFilmstrip.querySelectorAll('[data-atlas-image-index]').forEach((button) => {
            const isActive = Number(button.dataset.atlasImageIndex) === imageViewerIndex;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            if (isActive) button.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        });
    };

    const renderImageViewerFilmstrip = () => {
        const fragment = document.createDocumentFragment();
        imageViewerIds.forEach((evidenceId, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'atlas-attendance-image-thumb';
            button.dataset.atlasImageId = String(evidenceId);
            button.dataset.atlasImageIndex = String(index);
            button.setAttribute('aria-label', `Mostrar imagen ${index + 1} de ${imageViewerIds.length}`);
            const entry = imageViewerCache.get(evidenceId);
            if (entry?.status !== 'loaded') {
                button.innerHTML = entry?.status === 'error'
                    ? '<i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>'
                    : '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';
            }
            fragment.appendChild(button);
        });
        imageViewerFilmstrip.replaceChildren(fragment);
        imageViewerIds.forEach((evidenceId) => {
            const entry = imageViewerCache.get(evidenceId);
            if (entry?.status === 'loaded') paintImageViewerThumbnail(evidenceId, entry.img);
        });
        updateImageViewerFilmstripSelection();
    };

    const preloadImageViewerFilmstrip = (session) => {
        const pendingIds = imageViewerIds.filter((_, index) => index !== imageViewerIndex);
        const loadNext = async () => {
            while (!imageViewer.hidden && session === imageViewerLoadSession && pendingIds.length) {
                const evidenceId = pendingIds.shift();
                await imageViewerEntry(evidenceId).settled;
            }
        };
        void Promise.all([loadNext(), loadNext()]);
    };

    const renderImageViewerImage = () => {
        const evidenceId = imageViewerIds[imageViewerIndex];
        if (!evidenceId) return;

        imageViewerCounter.textContent = `Imagen ${imageViewerIndex + 1} de ${imageViewerIds.length}`;
        imageViewerPrevious.disabled = imageViewerIds.length <= 1;
        imageViewerNext.disabled = imageViewerIds.length <= 1;
        updateImageViewerFilmstripSelection();

        const entry = imageViewerEntry(evidenceId);

        if (entry.status === 'loaded') {
            entry.img.alt = `Evidencia ${imageViewerIndex + 1} de ${imageViewerIds.length}`;
            imageViewerState.replaceChildren(entry.img);
        } else if (entry.status === 'error') {
            renderImageViewerError();
        } else {
            imageViewerState.innerHTML = '<div class="atlas-attendance-image-viewer-loading"><span class="spinner-border spinner-border-sm me-2"></span>Cargando imagen...</div>';
        }
    };

    const openAttendanceImageViewer = (ids, trigger) => {
        imageViewerIds = [...new Set(ids
            .map((id) => Number(id))
            .filter((id) => Number.isInteger(id) && id > 0))];
        if (!imageViewerIds.length) return;
        imageViewerIndex = 0;
        imageViewerLoadSession += 1;
        lastImageViewerTrigger = trigger instanceof HTMLElement ? trigger : null;
        setImageViewerBackgroundInert(true);
        imageViewer.hidden = false;
        imageViewer.setAttribute('aria-hidden', 'false');
        renderImageViewerFilmstrip();
        renderImageViewerImage();
        preloadImageViewerFilmstrip(imageViewerLoadSession);
        imageViewerClose.focus({ preventScroll: true });
    };

    const closeAttendanceImageViewer = (restoreFocus = true) => {
        if (imageViewer.hidden) return;
        const focusTarget = restoreFocus
            && lastImageViewerTrigger instanceof HTMLElement
            && document.contains(lastImageViewerTrigger)
            ? lastImageViewerTrigger
            : null;
        setImageViewerBackgroundInert(false);
        if (focusTarget) {
            focusTarget.focus({ preventScroll: true });
        } else if (document.activeElement instanceof HTMLElement && imageViewer.contains(document.activeElement)) {
            document.activeElement.blur();
        }
        imageViewer.hidden = true;
        imageViewer.setAttribute('aria-hidden', 'true');
        imageViewerLoadSession += 1;
        imageViewerState.innerHTML = '';
        imageViewerCounter.textContent = '';
        imageViewerFilmstrip.innerHTML = '';
        imageViewerIds = [];
        imageViewerIndex = 0;
        lastImageViewerTrigger = null;
    };

    const moveAttendanceImageViewer = (step) => {
        if (imageViewerIds.length <= 1) return;
        imageViewerIndex = (imageViewerIndex + step + imageViewerIds.length) % imageViewerIds.length;
        renderImageViewerImage();
    };

    const collaboratorGroups = (rows) => {
        const groups = new Map();
        rows.forEach((row) => {
            const key = collaboratorKey(row);
            const group = groups.get(key) || { key, rows: [] };
            group.rows.push(row);
            groups.set(key, group);
        });

        return [...groups.values()].map((group) => {
            group.rows.sort((left, right) => {
                const leftKey = `${left?.fecha || ''} ${left?.hora_llegada || left?.hora_gestion || ''}`;
                const rightKey = `${right?.fecha || ''} ${right?.hora_llegada || right?.hora_gestion || ''}`;
                return rightKey.localeCompare(leftKey, 'es');
            });
            const representative = group.rows[0] || {};
            const dates = [...new Set(group.rows.map((row) => String(row?.fecha || '').trim()).filter(Boolean))]
                .sort((left, right) => right.localeCompare(left, 'es'));
            return {
                ...group,
                representative,
                personaId: representative.colaborador_persona_id ?? representative.gestor_persona_id ?? '',
                name: representative.colaborador || 'Sin asignar',
                position: representative.puesto || representative.rol || '',
                divisional: representative.divisional || '',
                dates,
                latestDate: dates[0] || '',
                earliestDate: dates[dates.length - 1] || '',
            };
        }).sort((left, right) => (
            right.latestDate.localeCompare(left.latestDate, 'es')
            || left.name.localeCompare(right.name, 'es')
        ));
    };

    const groupVisitStats = (group) => {
        const visitRows = (group?.rows || []).filter((row) => row?.es_visita !== false);
        const entries = visitRows.map(visitHourEntry);
        return {
            visitRows,
            total: visitRows.length,
            withTime: entries.filter((entry) => entry.hasTime).length,
            withoutTime: entries.filter((entry) => !entry.hasTime).length,
        };
    };

    const rowHasCheckIn = (row) => (
        row?.es_visita !== false
        && [row?.hora_llegada, row?.hora_confirmacion_llegada, row?.checkin_at]
            .some((value) => String(value ?? '').trim() !== '')
    );

    const rowIsMissedVisit = (row) => {
        if (row?.es_visita === false || rowHasCheckIn(row)) return false;
        const status = normalizedStatus(row?.estatus_visita);
        if (['no realizada', 'fuera de ubicacion', 'requiere revision', 'vencida'].includes(status)) return true;
        const visitDate = String(row?.fecha || '').trim();
        return Boolean(visitDate && visitDate < today);
    };

    const groupBranchStats = (group) => {
        const scheduled = new Set();
        const visited = new Set();
        const scheduledWithoutCheckIn = new Set();
        (group?.rows || []).forEach((row, index) => {
            if (row?.es_visita === false) return;
            const branchKey = agencyVisitKey(row, index);
            const visitDate = String(row?.fecha || '').trim();
            scheduled.add(branchKey);
            if (rowHasCheckIn(row)) {
                visited.add(branchKey);
                return;
            }
            if (visitDate && visitDate < today) {
                scheduledWithoutCheckIn.add(branchKey);
            }
        });

        return {
            visited: visited.size,
            missing: [...scheduled].filter((branchKey) => !visited.has(branchKey)).length,
            scheduledWithoutCheckIn: scheduledWithoutCheckIn.size,
        };
    };

    const normalizedStatus = (value) => String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();

    const statusIconClass = (value) => {
        const status = normalizedStatus(value);
        if (status === 'en visita') return 'fa-location-dot';
        if (status === 'cumplida' || status === 'con actividad') return 'fa-circle-check';
        if (status === 'actividad mixta') return 'fa-shuffle';
        if (status === 'no realizada' || status === 'fuera de ubicacion' || status === 'requiere revision') {
            return 'fa-triangle-exclamation';
        }
        if (status === 'gestion sin visita') return 'fa-clipboard-check';
        if (status === 'programada' || status === 'programado') return 'fa-clock';
        return 'fa-circle-minus';
    };

    const collaboratorActivityStatus = (group) => {
        const statuses = (group?.rows || []).map((row) => normalizedStatus(row?.estatus_visita)).filter(Boolean);
        const has = (...values) => statuses.some((status) => values.includes(status));
        const counts = new Map();
        (group?.rows || []).forEach((row) => {
            const label = String(row?.estatus_visita || 'Sin estatus').trim();
            counts.set(label, (counts.get(label) || 0) + 1);
        });
        const title = [...counts.entries()].map(([label, count]) => `${count} ${label}`).join(' | ');
        if (has('en visita')) return { label: 'En visita', className: 'atlas-attendance-status-en-visita', iconClass: 'fa-location-dot', title };
        if (has('cumplida') && has('no realizada', 'fuera de ubicacion')) {
            return { label: 'Actividad mixta', className: 'atlas-attendance-status-mixta', iconClass: 'fa-shuffle', title };
        }
        if (has('cumplida')) return { label: 'Con actividad', className: 'atlas-attendance-status-cumplida', iconClass: 'fa-circle-check', title };
        if (has('no realizada', 'fuera de ubicacion')) {
            return { label: 'Requiere revisión', className: 'atlas-attendance-status-fuera', iconClass: 'fa-triangle-exclamation', title };
        }
        if (has('gestion sin visita')) {
            return { label: 'Gestión sin visita', className: 'atlas-attendance-status-gestion-sin-visita', iconClass: 'fa-clipboard-check', title };
        }
        if (has('programada')) return { label: 'Programado', className: 'atlas-attendance-status-programada', iconClass: 'fa-clock', title };
        return { label: 'Sin visitas', className: 'atlas-attendance-status-programada', iconClass: 'fa-circle-minus', title };
    };

    const selectedDateRange = () => ({
        start: String(startInput.value || initialStart).trim(),
        end: String(endInput.value || initialEnd).trim(),
    });

    const selectedPeriodText = () => {
        const { start, end } = selectedDateRange();
        if (!start && !end) return 'Sin periodo seleccionado';
        if (!start || start === end) return start || end;
        return `${start} a ${end}`;
    };

    const coverageMonthLabel = (month) => {
        const match = String(month || '').match(/^(\d{4})-(\d{2})$/);
        if (!match) return String(month || 'Mes sin identificar');
        const date = new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, 1));
        const label = new Intl.DateTimeFormat('es-MX', {
            month: 'long',
            timeZone: 'UTC',
            year: 'numeric',
        }).format(date);
        return label.charAt(0).toUpperCase() + label.slice(1);
    };

    const setupDetailStatusFilter = (group) => {
        const statuses = [...new Set((group?.rows || [])
            .map((row) => String(row?.estatus_visita || '').trim())
            .filter(Boolean))]
            .sort((left, right) => left.localeCompare(right, 'es'));
        detailStatusSelect.innerHTML = '<option value="">Todos los estatus</option>' + statuses
            .map((status) => `<option value="${escapeHtml(status)}">${escapeHtml(status)}</option>`)
            .join('');
        detailStatusSelect.value = '';
    };

    const creditMetricKey = (branchId, month) => {
        const branch = String(branchId ?? '').trim();
        const period = String(month ?? '').trim();
        return branch && /^\d{4}-\d{2}$/.test(period) ? `${branch}|${period}` : '';
    };

    const renderCreditMetricsNotice = () => {
        if (creditMetricsError) {
            creditMetricsNotice.innerHTML = `<div class="alert alert-info py-2 mb-3">
                <i class="fa-solid fa-circle-info me-2"></i>${escapeHtml(creditMetricsError)}
            </div>`;
            return;
        }
        if (creditMetricsLoaded && activeCreditMetrics.size === 0) {
            creditMetricsNotice.innerHTML = `<div class="alert alert-info py-2 mb-3">
                <i class="fa-solid fa-circle-info me-2"></i>No hay un resumen de créditos disponible para las sucursales de este periodo.
            </div>`;
            return;
        }
        creditMetricsNotice.innerHTML = '';
    };

    const creditMetricsForRows = (rows) => {
        const metrics = new Map();
        (rows || []).forEach((row) => {
            const branchId = row?.fk_sucursal ?? row?.ruta_sucursal_id;
            const month = String(row?.fecha || '').slice(0, 7);
            const key = creditMetricKey(branchId, month);
            const metric = key ? activeCreditMetrics.get(key) || null : null;
            if (key && metric && !metrics.has(key)) metrics.set(key, metric);
        });
        if (metrics.size === 0) return null;

        return [...metrics.values()].reduce((summary, metric) => {
            summary.creditos_gestionados += Math.max(0, Number(metric.creditos_gestionados) || 0);
            summary.creditos_dictaminados += Math.max(0, Number(metric.creditos_dictaminados) || 0);
            summary.creditos_pendientes += Math.max(0, Number(metric.creditos_pendientes) || 0);
            summary.creditos_rezagados += Math.max(0, Number(metric.creditos_rezagados) || 0);
            summary.creditos_vendidos += Math.max(0, Number(metric.creditos_vendidos) || 0);
            summary.total_creditos += Math.max(0, Number(metric.total_creditos) || 0);
            return summary;
        }, {
            creditos_gestionados: 0,
            creditos_dictaminados: 0,
            creditos_pendientes: 0,
            creditos_rezagados: 0,
            creditos_vendidos: 0,
            total_creditos: 0,
        });
    };

    const creditMetricCellsHtml = (rows) => {
        if (creditMetricsLoading) {
            const loadingCell = `<td class="text-end"><span class="atlas-attendance-credit-loading">
                <span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Consultando
            </span></td>`;
            return loadingCell.repeat(3);
        }

        const metric = creditMetricsForRows(rows);
        if (!metric) {
            const unavailableCell = '<td class="text-end"><span class="atlas-attendance-credit-unavailable">No disponible</span></td>';
            return unavailableCell.repeat(3);
        }

        const managed = Math.max(0, Number(metric.creditos_gestionados) || 0);
        const dictated = Math.max(0, Number(metric.creditos_dictaminados) || 0);
        const pending = Math.max(0, Number(metric.creditos_pendientes) || 0);
        const overdue = Math.max(0, Number(metric.creditos_rezagados) || 0);
        const sold = Math.max(0, Number(metric.creditos_vendidos) || 0);
        const total = Math.max(0, Number(metric.total_creditos) || 0);
        const visitManagements = (rows || []).filter((row) => row?.es_visita !== false).reduce(
            (sum, row) => sum + Math.max(0, Number(row?.gestiones_realizadas) || 0),
            0
        );

        return `
            <td class="text-end">
                <div class="atlas-attendance-credit-metric" title="Créditos atendidos o dictaminados en el mes según las mismas reglas de la app móvil.">
                    <div class="atlas-attendance-credit-value">${number(managed)}</div>
                    <div class="atlas-attendance-credit-tags">
                        <span class="atlas-attendance-credit-tag is-managed"><i class="fa-solid fa-clipboard-check"></i>${number(dictated)} dictaminados</span>
                        ${visitManagements > 0 ? `<span class="atlas-attendance-credit-tag is-visit">${number(visitManagements)} en visitas</span>` : ''}
                    </div>
                </div>
            </td>
            <td class="text-end">
                <div class="atlas-attendance-credit-metric" title="Créditos pendientes del mes. Los créditos rezagados se muestran por separado.">
                    <div class="atlas-attendance-credit-value">${number(pending)}</div>
                    <div class="atlas-attendance-credit-tags">
                        <span class="atlas-attendance-credit-tag is-overdue"><i class="fa-solid fa-clock-rotate-left"></i>${number(overdue)} rezagados</span>
                    </div>
                </div>
            </td>
            <td class="text-end">
                <div class="atlas-attendance-credit-metric" title="Créditos únicos entre pendientes, rezagados, dictaminados y vendidos. Un mismo crédito no se cuenta dos veces.">
                    <div class="atlas-attendance-credit-value">${number(total)}</div>
                    <div class="atlas-attendance-credit-tags">
                        <span class="atlas-attendance-credit-tag is-sold"><i class="fa-solid fa-circle-check"></i>${number(sold)} vendidos</span>
                    </div>
                </div>
            </td>`;
    };

    const renderDetailActivity = () => {
        const rows = Array.isArray(activeDetailGroup?.rows) ? activeDetailGroup.rows : [];
        const status = detailStatusSelect.value;
        const filteredRows = status
            ? rows.filter((row) => String(row?.estatus_visita || '') === status)
            : rows;
        const agencies = attendanceAgencyGroups(filteredRows);
        detailMeta.textContent = [
            `${number(agencies.length)} agencia${agencies.length === 1 ? '' : 's'}`,
            status ? `${number(filteredRows.length)} de ${number(rows.length)} actividades` : `${number(rows.length)} actividades de origen`,
            perimeterMeters === null ? null : `Perímetro permitido: ${number(perimeterMeters)} m`,
        ].filter(Boolean).join(' · ');
        renderCreditMetricsNotice();
        detailState.innerHTML = attendanceDetailTableHtml(agencies);
    };

    const setupCoverageMonths = (group) => {
        const months = [...new Set(visibleRows
            .filter((row) => collaboratorKey(row) === group?.key)
            .map((row) => String(row?.fecha || '').slice(0, 7))
            .filter((month) => /^\d{4}-\d{2}$/.test(month)))]
            .sort((left, right) => right.localeCompare(left, 'es'));
        const preferredMonth = String(selectedDateRange().end || group?.latestDate || '').slice(0, 7);
        if (/^\d{4}-\d{2}$/.test(preferredMonth) && !months.includes(preferredMonth)) {
            months.unshift(preferredMonth);
        }
        coverageMonthSelect.innerHTML = months
            .map((month) => `<option value="${month}">${escapeHtml(coverageMonthLabel(month))}</option>`)
            .join('');
        coverageMonthSelect.value = months.includes(preferredMonth) ? preferredMonth : (months[0] || '');
        coverageMonthSelect.disabled = months.length <= 1;
    };

    const renderCoverageSummary = (data) => {
        coveragePeriod.textContent = coverageMonthLabel(data?.mes || coverageMonthSelect.value);
        const percentage = Math.max(0, Math.min(100, Number(data?.porcentaje_cobertura) || 0));
        coverageState.innerHTML = `
            <div class="atlas-attendance-coverage-main">
                <div class="atlas-attendance-coverage-label">Cobertura de agencias</div>
                <div class="atlas-attendance-coverage-value">${number(percentage)}%</div>
            </div>
            <div class="atlas-attendance-coverage-track" role="progressbar" aria-label="Cobertura de agencias" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${percentage}">
                <div class="atlas-attendance-coverage-fill" style="width:${percentage}%"></div>
            </div>
            <div class="atlas-attendance-coverage-stats">
                <div class="atlas-attendance-coverage-stat">
                    <div class="atlas-attendance-coverage-stat-value">${number(data?.agencias_asignadas)}</div>
                    <div class="atlas-attendance-coverage-stat-label">Asignadas</div>
                </div>
                <div class="atlas-attendance-coverage-stat">
                    <div class="atlas-attendance-coverage-stat-value">${number(data?.agencias_en_ruta)}</div>
                    <div class="atlas-attendance-coverage-stat-label">En ruta</div>
                </div>
                <div class="atlas-attendance-coverage-stat">
                    <div class="atlas-attendance-coverage-stat-value">${number(data?.agencias_visitadas)}</div>
                    <div class="atlas-attendance-coverage-stat-label">Visitadas</div>
                </div>
                <div class="atlas-attendance-coverage-stat is-overdue">
                    <div class="atlas-attendance-coverage-stat-value">${number(data?.visitas_vencidas)}</div>
                    <div class="atlas-attendance-coverage-stat-label">Vencidas</div>
                </div>
            </div>`;
    };

    const loadCoverageSummary = async () => {
        const group = activeDetailGroup;
        const month = coverageMonthSelect.value;
        if (!group || !month) {
            coveragePeriod.textContent = '';
            coverageState.innerHTML = '<div class="alert alert-info mb-0 py-2">No hay un mes disponible para calcular la cobertura.</div>';
            return;
        }

        const representative = group.representative || {};
        const personaId = String(group.personaId || '').trim();
        const externalId = String(representative.numero_empleado || '').trim();
        if (!personaId && !externalId) {
            coveragePeriod.textContent = coverageMonthLabel(month);
            coverageState.innerHTML = '<div class="alert alert-info mb-0 py-2">No pudimos identificar al colaborador para preparar su cobertura mensual.</div>';
            return;
        }

        coverageAbortController?.abort();
        coverageAbortController = new AbortController();
        const requestGroupKey = group.key;
        coveragePeriod.textContent = coverageMonthLabel(month);
        coverageState.innerHTML = '<div class="atlas-attendance-coverage-loading"><span><i class="fa-solid fa-spinner fa-spin me-2"></i>Consultando cobertura mensual...</span></div>';
        const params = new URLSearchParams({ mes: month });
        if (personaId) params.set('gestor_persona_id', personaId);
        if (externalId) params.set('external_id', externalId);

        try {
            const response = await fetch(`/Atlas/getResumenCoberturaAsistencia?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                signal: coverageAbortController.signal,
            });
            const payload = await response.json();
            if (!response.ok || !payload?.success) {
                throw new Error(payload?.mensaje || 'No se pudo consultar la cobertura mensual.');
            }
            if (activeDetailGroup?.key !== requestGroupKey || coverageMonthSelect.value !== month) return;
            renderCoverageSummary(payload.datos || {});
        } catch (error) {
            if (error?.name === 'AbortError') return;
            if (activeDetailGroup?.key !== requestGroupKey) return;
            coverageState.innerHTML = '<div class="alert alert-info mb-0 py-2">No pudimos preparar la cobertura mensual. El detalle de asistencias sigue disponible.</div>';
        }
    };

    const loadAttendanceCreditMetrics = async (group) => {
        const personaId = String(group?.personaId || '').trim();
        const { start: dateStart, end: dateEnd } = selectedDateRange();
        const requestGroupKey = group?.key;

        creditMetricsAbortController?.abort();
        creditMetricsAbortController = null;
        activeCreditMetrics = new Map();
        creditMetricsLoaded = false;
        creditMetricsError = '';

        if (!personaId || !dateStart || !dateEnd) {
            creditMetricsLoading = false;
            creditMetricsLoaded = true;
            creditMetricsError = 'No pudimos identificar al colaborador o el periodo para consultar los estados de sus créditos.';
            renderDetailActivity();
            return;
        }

        const controller = new AbortController();
        creditMetricsAbortController = controller;
        creditMetricsLoading = true;
        renderDetailActivity();

        const params = new URLSearchParams({
            fecha_inicio: dateStart,
            fecha_fin: dateEnd,
            gestor_persona_id: personaId,
        });
        [...new Set((group?.rows || [])
            .map((row) => Number(row?.fk_sucursal ?? row?.ruta_sucursal_id ?? 0))
            .filter((branchId) => Number.isInteger(branchId) && branchId > 0))]
            .forEach((branchId) => params.append('fk_sucursal[]', String(branchId)));

        try {
            const response = await fetch(`/Atlas/getCreditosSucursalesAsistencia?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            const payload = await response.json();
            if (!response.ok || !payload?.success) {
                throw new Error(payload?.mensaje || 'No se pudieron consultar los estados de créditos.');
            }
            if (activeDetailGroup?.key !== requestGroupKey) return;

            const records = Array.isArray(payload?.datos?.registros) ? payload.datos.registros : [];
            activeCreditMetrics = new Map(records
                .map((record) => [creditMetricKey(record?.fk_sucursal, record?.mes), record])
                .filter(([key]) => key));
            creditMetricsLoading = false;
            creditMetricsLoaded = true;
            creditMetricsError = '';
            renderDetailActivity();
        } catch (error) {
            if (error?.name === 'AbortError' || activeDetailGroup?.key !== requestGroupKey) return;
            activeCreditMetrics = new Map();
            creditMetricsLoading = false;
            creditMetricsLoaded = true;
            creditMetricsError = 'No pudimos consultar los estados de créditos de la app en este momento. El detalle de asistencias sigue disponible.';
            renderDetailActivity();
        } finally {
            if (creditMetricsAbortController === controller) {
                creditMetricsAbortController = null;
            }
        }
    };

    const attendanceAgencyHistoryHtml = (agency) => `
        <div class="atlas-attendance-history-panel">
            <div class="atlas-attendance-history-head">
                <span><i class="fa-solid fa-clock-rotate-left me-1"></i>Histórico diario</span>
                <span>${number(agency.rows.length)} actividad${agency.rows.length === 1 ? '' : 'es'}</span>
            </div>
            <div class="atlas-attendance-history-table-wrap">
                <table class="table atlas-attendance-history-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo / Estatus</th>
                            <th>Llegada</th>
                            <th>Salida</th>
                            <th>Permanencia</th>
                            <th>Perímetro</th>
                            <th class="text-end">Gestiones en visita</th>
                            <th class="text-center">Evidencias</th>
                            <th>Observaciones</th>
                            <th class="text-center">Imagen</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${agency.rows.map((row) => {
                            const isVisit = row?.es_visita !== false;
                            const distance = row?.distancia_metros === null || row?.distancia_metros === undefined
                                ? 'Sin distancia'
                                : `${number(row.distancia_metros)} m`;
                            const observations = row?.observaciones_incumplimiento || row?.observaciones || 'Sin observaciones';
                            const location = [row?.latitud, row?.longitud]
                                .filter((value) => value !== null && value !== undefined && String(value).trim() !== '')
                                .join(', ');
                            return `<tr>
                                <td>
                                    <div class="atlas-attendance-main">${escapeHtml(row?.fecha || 'Sin fecha')}</div>
                                    <div class="atlas-attendance-sub">${escapeHtml(row?.dia_visita || '')}</div>
                                </td>
                                <td>
                                    <div class="atlas-attendance-history-kind">
                                        <i class="fa-solid ${isVisit ? 'fa-location-dot' : 'fa-clipboard-check'}"></i>
                                        ${isVisit ? 'Visita' : 'Gestión sin visita'}
                                    </div>
                                    <div class="mt-1"><span class="atlas-attendance-badge ${statusClass(row?.estatus_visita)}"><i class="fa-solid ${statusIconClass(row?.estatus_visita)}"></i>${escapeHtml(row?.estatus_visita || 'Sin estatus')}</span></div>
                                </td>
                                <td>
                                    <div class="atlas-attendance-main">${escapeHtml(row?.hora_llegada || row?.hora_gestion || '--:--')}</div>
                                    <div class="atlas-attendance-sub">Conf. ${escapeHtml(row?.hora_confirmacion_llegada || '--:--')}</div>
                                </td>
                                <td>
                                    <div class="atlas-attendance-main">${escapeHtml(row?.hora_salida || '--:--')}</div>
                                    <div class="atlas-attendance-sub">Fin ${escapeHtml(row?.hora_termino_visita || '--:--')}</div>
                                </td>
                                <td>${escapeHtml(row?.tiempo_permanencia || 'Sin dato')}</td>
                                <td title="${escapeHtml(location ? `Coordenadas: ${location}` : 'Coordenadas no disponibles')}">
                                    <div class="atlas-attendance-main">${escapeHtml(row?.dentro_perimetro || 'Sin dato')}</div>
                                    <div class="atlas-attendance-sub">${escapeHtml(distance)}</div>
                                </td>
                                <td class="text-end"><strong>${number(row?.gestiones_realizadas)}</strong></td>
                                <td class="text-center"><strong>${number(rowEvidenceCount(row))}</strong></td>
                                <td style="max-width:16rem; white-space:normal;">${escapeHtml(observations)}</td>
                                <td class="text-center">${rowImageActionHtml(row)}</td>
                            </tr>`;
                        }).join('')}
                    </tbody>
                </table>
            </div>
        </div>`;

    const attendanceDetailTableHtml = (rows) => {
        const agencies = Array.isArray(rows) ? rows : [];
        if (!agencies.length) {
            return '<div class="atlas-evidence-empty py-3">Este colaborador no tiene asistencias para los filtros seleccionados.</div>';
        }
        return `<div class="atlas-attendance-detail-table-wrap">
            <table class="table table-hover atlas-attendance-detail-table">
                <thead>
                    <tr>
                        <th>Agencia / Distribuidor</th>
                        <th>Visitas</th>
                        <th class="text-end" title="Créditos gestionados o dictaminados según la app móvil">Gestiones realizadas <i class="fa-solid fa-circle-info ms-1"></i></th>
                        <th class="text-end" title="Pendientes del mes; los rezagados aparecen desglosados">Pendientes <i class="fa-solid fa-circle-info ms-1"></i></th>
                        <th class="text-end" title="Créditos únicos entre todos los estados de la app">Totales <i class="fa-solid fa-circle-info ms-1"></i></th>
                        <th class="text-center">Evidencias</th>
                        <th class="text-center">Detalles</th>
                    </tr>
                </thead>
                <tbody>
                    ${agencies.map((agency, agencyIndex) => {
                        const historyId = `atlasAttendanceAgencyHistory${agencyIndex}`;
                        return `<tr class="atlas-attendance-agency-row" data-atlas-agency-summary="${agencyIndex}">
                            <td>
                                <div class="atlas-attendance-agency-cell">
                                    <span class="atlas-attendance-agency-icon"><i class="fa-solid fa-building"></i></span>
                                    <div>
                                        <div class="atlas-attendance-main">${escapeHtml(agency.name)}</div>
                                        <div class="atlas-attendance-sub">${escapeHtml(agency.distributor)}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="atlas-attendance-visit-summary">
                                    <div class="atlas-attendance-visit-line is-completed"><i class="fa-solid fa-circle-check"></i><strong>${number(agency.completedVisits)}</strong> realizadas</div>
                                    <div class="atlas-attendance-visit-line is-missed"><i class="fa-solid fa-circle-xmark"></i><strong>${number(agency.missedVisits)}</strong> no realizadas</div>
                                    ${agency.scheduledVisits > 0 ? `<div class="atlas-attendance-visit-line is-scheduled"><i class="fa-solid fa-clock"></i><strong>${number(agency.scheduledVisits)}</strong> programadas</div>` : ''}
                                    ${agency.managementRows.length > 0 ? `<div class="atlas-attendance-visit-line is-management"><i class="fa-solid fa-clipboard-check"></i>${number(agency.managementRows.length)} gestión${agency.managementRows.length === 1 ? '' : 'es'} sin visita</div>` : ''}
                                </div>
                            </td>
                            ${creditMetricCellsHtml(agency.rows)}
                            <td class="text-center">
                                <span class="atlas-attendance-evidence-summary" title="Evidencias declaradas para esta agencia">
                                    <i class="fa-regular fa-images"></i>${number(agency.evidenceCount)}
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-label-primary atlas-attendance-history-button"
                                        data-atlas-agency-history="${agencyIndex}" aria-expanded="false" aria-controls="${historyId}"
                                        title="Ver histórico diario de ${escapeHtml(agency.name)}">
                                    <i class="fa-solid fa-chevron-down me-1"></i><span data-atlas-history-label>Historial</span>
                                </button>
                            </td>
                        </tr>
                        <tr class="atlas-attendance-history-row" id="${historyId}" data-atlas-agency-history-row="${agencyIndex}" hidden>
                            <td colspan="7">${attendanceAgencyHistoryHtml(agency)}</td>
                        </tr>`;
                    }).join('')}
                </tbody>
            </table>
        </div>`;
    };

    const routeField = (route, keys, fallback = '') => {
        for (const key of keys) {
            const value = route?.[key];
            if (value !== null && value !== undefined && String(value).trim() !== '') return value;
        }
        return fallback;
    };

    const routesMaintenanceMessage = 'El servicio de consulta de rutas de usuarios se encuentra en mantenimiento, en breves se desplegara y podras ver de nuevo las rutas';
    const routeMapUrl = (routeId) => `/Atlas/verMapaRutaAsistencia?ruta_id=${encodeURIComponent(routeId)}`;

    const routeBranches = (route) => {
        for (const key of ['sucursales', 'visitas', 'detalle_visitas']) {
            if (Array.isArray(route?.[key])) return route[key].filter((branch) => branch && typeof branch === 'object');
        }
        return [];
    };

    const routeDateText = (value) => {
        const raw = String(value || '').trim();
        if (!raw) return '';
        const iso = /^(\d{4})-(\d{2})-(\d{2})/.exec(raw);
        if (iso) return `${iso[3]}/${iso[2]}/${iso[1]}`;
        const latin = /^(\d{2})\/(\d{2})\/(\d{4})/.exec(raw);
        if (latin) return `${latin[1]}/${latin[2]}/${latin[3]}`;
        return raw;
    };

    const routeDateRangeText = (start, end = start) => {
        const startLabel = routeDateText(start);
        const endLabel = routeDateText(end);
        if (startLabel && endLabel && startLabel !== endLabel) return `${startLabel} a ${endLabel}`;
        return startLabel || endLabel || 'Sin fecha programada';
    };

    const routeStatusMeta = (value) => {
        const raw = String(value || 'Sin estatus').trim() || 'Sin estatus';
        const readable = raw.replaceAll('_', ' ');
        const label = readable.charAt(0).toLocaleUpperCase('es-MX') + readable.slice(1);
        const normalized = normalizedStatus(readable);
        if (['finalizada', 'finalizado', 'cumplida', 'completada', 'visitada'].includes(normalized)) {
            return { label, className: 'is-completed', color: '#16a34a', icon: 'fa-circle-check' };
        }
        if (['en visita', 'iniciada', 'en curso'].includes(normalized)) {
            return { label, className: 'is-active', color: '#2563eb', icon: 'fa-location-dot' };
        }
        if (['vencida', 'no realizada', 'cancelada'].includes(normalized)) {
            return { label, className: 'is-overdue', color: '#dc2626', icon: 'fa-triangle-exclamation' };
        }
        if (normalized.includes('incidencia')) {
            return { label, className: 'is-incident', color: '#ea580c', icon: 'fa-circle-exclamation' };
        }
        if (['pendiente', 'asignada', 'programada', 'programado'].includes(normalized)) {
            return { label, className: 'is-pending', color: '#2563eb', icon: 'fa-clock' };
        }
        return { label, className: '', color: '#64748b', icon: 'fa-circle-minus' };
    };

    const routeMapPoints = (route) => routeBranches(route)
        .map((branch, sourceIndex) => {
            const latitude = Number(routeField(branch, ['latitud', 'agencia_latitud', 'latitude', 'lat'], NaN));
            const longitude = Number(routeField(branch, ['longitud', 'agencia_longitud', 'longitude', 'lng', 'lon'], NaN));
            const validCoordinates = Number.isFinite(latitude)
                && Number.isFinite(longitude)
                && latitude !== 0
                && longitude !== 0;
            const orderValue = Number(routeField(branch, ['orden', 'orden_visita'], sourceIndex + 1));
            const status = String(routeField(branch, ['estatus_visita', 'estatus', 'estado'], 'Sin estatus'));
            return {
                sourceIndex,
                order: Number.isFinite(orderValue) && orderValue > 0 ? orderValue : sourceIndex + 1,
                id: String(routeField(branch, ['ruta_sucursal_id', 'id'], sourceIndex + 1)),
                branchId: String(routeField(branch, ['fk_sucursal', 'sucursal_id'], '')),
                label: String(routeField(branch, ['sucursal', 'agencia', 'nombre'], `Agencia ${sourceIndex + 1}`)),
                address: String(routeField(branch, ['direccion'], '')),
                scheduledStart: String(routeField(branch, ['fecha_inicio_visita', 'fecha_programada', 'fecha_visita'], '')),
                scheduledEnd: String(routeField(branch, ['fecha_fin_visita'], '')),
                status,
                statusMeta: routeStatusMeta(status),
                checkIn: String(routeField(branch, ['checkin_at'], '')),
                checkOut: String(routeField(branch, ['checkout_at'], '')),
                totalCredits: Number(routeField(branch, ['total_creditos', 'creditos_count'], 0)),
                latitude: validCoordinates ? latitude : null,
                longitude: validCoordinates ? longitude : null,
                hasCoordinates: validCoordinates,
            };
        })
        .sort((left, right) => left.order - right.order || left.sourceIndex - right.sourceIndex)
        .map((point, index) => ({ ...point, index }));

    const externalRouteMapUrl = (points) => {
        const locatedPoints = points.filter((point) => point.hasCoordinates);
        if (locatedPoints.length === 1) {
            return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${locatedPoints[0].latitude},${locatedPoints[0].longitude}`)}`;
        }
        if (!locatedPoints.length) return '';
        const params = new URLSearchParams({
            api: '1',
            origin: `${locatedPoints[0].latitude},${locatedPoints[0].longitude}`,
            destination: `${locatedPoints[locatedPoints.length - 1].latitude},${locatedPoints[locatedPoints.length - 1].longitude}`,
        });
        const waypoints = locatedPoints.slice(1, -1).slice(0, 9);
        if (waypoints.length) {
            params.set('waypoints', waypoints.map((point) => `${point.latitude},${point.longitude}`).join('|'));
        }
        return `https://www.google.com/maps/dir/?${params.toString()}`;
    };

    const routeCardById = (routeId) => [...routesState.querySelectorAll('[data-atlas-route-monitor-id]')]
        .find((card) => String(card.dataset.atlasRouteMonitorId || '') === String(routeId)) || null;

    const routeSelectionHtml = (point = null, points = []) => {
        if (!point) {
            const located = points.filter((candidate) => candidate.hasCoordinates).length;
            return `<span class="atlas-route-monitor-selection-icon"><i class="fa-solid fa-route"></i></span>
                <div class="atlas-route-monitor-selection-copy">
                    <div class="atlas-route-monitor-selection-name">Recorrido completo</div>
                    <div class="atlas-route-monitor-selection-meta">
                        <span>${number(points.length)} sucursal(es)</span>
                        <span>${number(located)} con ubicación</span>
                    </div>
                </div>`;
        }
        const schedule = routeDateRangeText(point.scheduledStart, point.scheduledEnd || point.scheduledStart);
        return `<span class="atlas-route-monitor-selection-icon"><i class="fa-solid fa-location-dot"></i></span>
            <div class="atlas-route-monitor-selection-copy">
                <div class="atlas-route-monitor-selection-name">${escapeHtml(point.label)}</div>
                <div class="atlas-route-monitor-selection-meta">
                    <span><i class="fa-regular fa-calendar me-1"></i>${escapeHtml(schedule)}</span>
                    <span class="atlas-route-monitor-status ${point.statusMeta.className}">
                        <i class="fa-solid ${point.statusMeta.icon}"></i>${escapeHtml(point.statusMeta.label)}
                    </span>
                    ${point.branchId ? `<span>FK ${escapeHtml(point.branchId)}</span>` : ''}
                </div>
            </div>`;
    };

    const routeBranchPopupHtml = (point) => `<div class="atlas-route-monitor-popup">
        <strong>${escapeHtml(`${point.order}. ${point.label}`)}</strong>
        <span><i class="fa-regular fa-calendar me-1"></i>Programada: ${escapeHtml(routeDateRangeText(point.scheduledStart, point.scheduledEnd || point.scheduledStart))}</span>
        <span><i class="fa-solid ${point.statusMeta.icon} me-1"></i>Estatus: ${escapeHtml(point.statusMeta.label)}</span>
    </div>`;

    const selectRouteBranch = (routeId, branchIndex, focusMap = true) => {
        const card = routeCardById(routeId);
        const points = routeMapPointsById.get(String(routeId)) || [];
        const point = points.find((candidate) => candidate.index === Number(branchIndex));
        if (!card || !point) return;

        card.querySelectorAll('[data-atlas-route-branch-index]').forEach((button) => {
            const selected = Number(button.dataset.atlasRouteBranchIndex) === point.index;
            button.classList.toggle('is-active', selected);
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
        const selection = card.querySelector('[data-atlas-route-selection]');
        if (selection) selection.innerHTML = routeSelectionHtml(point, points);

        if (!focusMap || !point.hasCoordinates) return;
        const map = routeMapInstances.get(String(routeId));
        const marker = routeMapMarkersById.get(String(routeId))?.get(point.index);
        if (!map || !marker) return;
        map.flyTo([point.latitude, point.longitude], Math.max(map.getZoom(), 16), { duration: .45 });
        marker.openPopup();
    };

    const resetRouteMapButton = (button, originalHtml) => {
        if (!(button instanceof HTMLElement)) return;
        button.disabled = false;
        button.innerHTML = originalHtml;
    };

    const renderInteractiveRouteMap = (routeId, points, state, button, originalHtml) => {
        const leaflet = window.L || window.leaFlet;
        const locatedPoints = points.filter((point) => point.hasCoordinates);
        if (!leaflet?.map || !locatedPoints.length) return false;

        const media = document.createElement('div');
        media.className = 'atlas-evidence-route-map-media';
        const canvas = document.createElement('div');
        canvas.className = 'atlas-evidence-route-map-canvas';
        canvas.setAttribute('aria-label', 'Mapa de la ruta');
        media.appendChild(canvas);
        state.replaceChildren(media);

        const map = leaflet.map(canvas, { scrollWheelZoom: false, attributionControl: true });
        leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);
        const coordinates = locatedPoints.map((point) => [point.latitude, point.longitude]);
        const markers = new Map();
        locatedPoints.forEach((point) => {
            const coordinate = [point.latitude, point.longitude];
            const marker = leaflet.circleMarker(coordinate, {
                radius: 7,
                color: '#ffffff',
                weight: 2,
                fillColor: point.statusMeta.color,
                fillOpacity: 1,
            })
                .bindTooltip(`${point.order}. ${point.label}`)
                .bindPopup(routeBranchPopupHtml(point), { maxWidth: 280 })
                .on('click', () => selectRouteBranch(routeId, point.index, false))
                .addTo(map);
            markers.set(point.index, marker);
        });
        if (coordinates.length > 1) {
            leaflet.polyline(coordinates, { color: '#0f8f83', weight: 4, opacity: .85 }).addTo(map);
            map.fitBounds(coordinates, { padding: [24, 24], maxZoom: 15 });
        } else {
            map.setView(coordinates[0], 15);
        }

        routeMapInstances.set(routeId, map);
        routeMapMarkersById.set(routeId, markers);
        state.dataset.loaded = '1';
        delete state.dataset.loading;
        resetRouteMapButton(button, originalHtml);
        window.setTimeout(() => map.invalidateSize(), 0);
        return true;
    };

    const loadStaticRouteMapPreview = (routeId, state, button, originalHtml) => {
        const url = routeMapUrl(routeId);
        const img = new Image();
        img.alt = 'Mapa de ruta';
        const timeout = window.setTimeout(() => {
            img.src = '';
            delete state.dataset.loading;
            resetRouteMapButton(button, originalHtml);
            state.innerHTML = '<div class="alert alert-info mb-0 py-2">El mapa está tardando más de lo esperado. Puedes intentar cargarlo nuevamente.</div>';
        }, 22000);
        img.addEventListener('load', () => {
            window.clearTimeout(timeout);
            state.dataset.loaded = '1';
            delete state.dataset.loading;
            resetRouteMapButton(button, originalHtml);

            const media = document.createElement('div');
            media.className = 'atlas-evidence-route-map-media';
            media.replaceChildren(img);
            state.replaceChildren(media);
        }, { once: true });
        img.addEventListener('error', () => {
            window.clearTimeout(timeout);
            delete state.dataset.loading;
            resetRouteMapButton(button, originalHtml);
            state.innerHTML = `<div class="alert alert-info mb-0 py-2">${routesMaintenanceMessage}</div>`;
        }, { once: true });
        img.src = url;
    };

    const loadRouteMapPreview = (source) => {
        const card = source?.matches?.('.atlas-evidence-route-item')
            ? source
            : source?.closest?.('.atlas-evidence-route-item');
        const routeId = String(card?.dataset?.atlasRouteMonitorId || source?.dataset?.atlasRouteMapId || '').trim();
        const state = card?.querySelector('[data-atlas-route-map-state]');
        if (!routeId || !state || state.dataset.loaded === '1' || state.dataset.loading === '1') return;

        const button = source?.matches?.('[data-atlas-route-map-id]') ? source : null;
        const originalHtml = button?.innerHTML || '';
        state.dataset.loading = '1';
        if (button) {
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mapa';
        }
        state.innerHTML = '<div class="atlas-evidence-route-map-media"><span class="spinner-border spinner-border-sm text-primary"></span></div>';
        const points = routeMapPointsById.get(routeId) || [];
        if (!renderInteractiveRouteMap(routeId, points, state, button, originalHtml)) {
            loadStaticRouteMapPreview(routeId, state, button, originalHtml);
        }
    };

    const destroyRouteMap = (routeId) => {
        const key = String(routeId || '');
        const map = routeMapInstances.get(key);
        if (map?.remove) map.remove();
        routeMapInstances.delete(key);
        routeMapMarkersById.delete(key);
        const state = routeCardById(key)?.querySelector('[data-atlas-route-map-state]');
        if (state) {
            state.replaceChildren();
            delete state.dataset.loaded;
            delete state.dataset.loading;
        }
    };

    const toggleRouteMonitor = (button) => {
        const card = button?.closest?.('.atlas-evidence-route-item');
        const body = card?.querySelector('[data-atlas-route-monitor-body]');
        const routeId = String(card?.dataset?.atlasRouteMonitorId || '');
        if (!card || !body || !routeId) return;
        const willOpen = body.hidden;

        routesState.querySelectorAll('.atlas-evidence-route-item').forEach((otherCard) => {
            if (otherCard === card) return;
            const otherBody = otherCard.querySelector('[data-atlas-route-monitor-body]');
            const otherToggle = otherCard.querySelector('[data-atlas-route-toggle]');
            const otherRouteId = String(otherCard.dataset.atlasRouteMonitorId || '');
            if (otherBody) otherBody.hidden = true;
            otherToggle?.setAttribute('aria-expanded', 'false');
            destroyRouteMap(otherRouteId);
        });

        body.hidden = !willOpen;
        button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        if (!willOpen) {
            destroyRouteMap(routeId);
            return;
        }
        window.setTimeout(() => loadRouteMapPreview(card), 0);
    };

    const routeBranchListHtml = (routeId, points) => points.map((point) => {
        const schedule = routeDateRangeText(point.scheduledStart, point.scheduledEnd || point.scheduledStart);
        return `<button type="button" class="atlas-route-monitor-branch"
                        data-atlas-route-branch-route="${escapeHtml(routeId)}"
                        data-atlas-route-branch-index="${point.index}" aria-pressed="false"
                        title="${escapeHtml(`${point.label} · ${schedule} · ${point.statusMeta.label}`)}">
            <span class="atlas-route-monitor-order">${number(point.order)}</span>
            <span class="atlas-route-monitor-branch-main">
                <span class="atlas-route-monitor-branch-name">${escapeHtml(point.label)}</span>
                <span class="atlas-route-monitor-branch-meta">
                    <span><i class="fa-regular fa-calendar me-1"></i>${escapeHtml(schedule)}</span>
                    ${point.branchId ? `<span>FK ${escapeHtml(point.branchId)}</span>` : ''}
                    ${point.totalCredits > 0 ? `<span>${number(point.totalCredits)} crédito(s)</span>` : ''}
                </span>
                ${point.hasCoordinates ? '' : '<span class="atlas-route-monitor-location"><i class="fa-solid fa-location-crosshairs me-1"></i>Ubicación no registrada</span>'}
            </span>
            <span class="atlas-route-monitor-status ${point.statusMeta.className}">
                <i class="fa-solid ${point.statusMeta.icon}"></i>${escapeHtml(point.statusMeta.label)}
            </span>
        </button>`;
    }).join('');

    const resetRouteSearch = (disabled = true) => {
        routeSearchIndexById.clear();
        routesSearch.value = '';
        routesSearch.disabled = disabled;
    };

    const filterSpartanRoutes = () => {
        const query = normalizedStatus(routesSearch.value);
        let visibleRoutes = 0;

        routesState.querySelectorAll('.atlas-evidence-route-item').forEach((card) => {
            const searchKey = String(card.dataset.atlasRouteSearchKey || '');
            const matches = !query || String(routeSearchIndexById.get(searchKey) || '').includes(query);
            card.hidden = !matches;
            if (matches) {
                visibleRoutes += 1;
                return;
            }

            const body = card.querySelector('[data-atlas-route-monitor-body]');
            const toggle = card.querySelector('[data-atlas-route-toggle]');
            const routeId = String(card.dataset.atlasRouteMonitorId || '');
            if (body) body.hidden = true;
            toggle?.setAttribute('aria-expanded', 'false');
            destroyRouteMap(routeId);
        });

        const emptyState = routesState.querySelector('[data-atlas-route-search-empty]');
        if (emptyState) emptyState.hidden = visibleRoutes > 0;
    };

    const renderSpartanRoutes = (routes) => {
        routeMapInstances.forEach((map) => map.remove());
        routeMapInstances.clear();
        routeMapMarkersById.clear();
        routeMapPointsById.clear();
        resetRouteSearch(true);
        if (!Array.isArray(routes) || !routes.length) {
            routesState.innerHTML = '<div class="atlas-evidence-empty py-3">Sin rutas generadas para este usuario en el periodo filtrado.</div>';
            return;
        }
        routesState.innerHTML = `<div class="atlas-evidence-route-list">${routes.map((route, routeIndex) => {
            const routeId = String(routeField(route, ['id', 'ruta_id'], '') || '').trim();
            const points = routeMapPoints(route);
            if (routeId) routeMapPointsById.set(routeId, points);
            const name = routeField(route, ['nombre_ruta', 'nombre'], routeId ? `Ruta #${routeId}` : 'Ruta sin nombre');
            const searchKey = `route-${routeIndex}`;
            routeSearchIndexById.set(searchKey, normalizedStatus([
                name,
                ...points.flatMap((point) => [point.label, point.branchId ? `FK ${point.branchId}` : '']),
            ].join(' ')));
            const status = routeField(route, ['estatus', 'estado'], 'Sin estatus');
            const statusMeta = routeStatusMeta(status);
            const start = routeField(route, ['fecha_inicio', 'fecha_ruta', 'fecha'], '');
            const end = routeField(route, ['fecha_fin'], start);
            const typeRaw = String(routeField(route, ['tipo_ruta'], 'Ruta')).trim() || 'Ruta';
            const type = typeRaw.charAt(0).toLocaleUpperCase('es-MX') + typeRaw.slice(1);
            const visits = Number(routeField(route, ['total_visitas', 'total_sucursales'], points.length)) || points.length;
            const monitorId = `atlasRouteMonitor${routeIndex}`;
            const externalMapUrl = externalRouteMapUrl(points);
            return `<article class="atlas-evidence-route-item" data-atlas-route-monitor-id="${escapeHtml(routeId)}"
                            data-atlas-route-search-key="${escapeHtml(searchKey)}">
                <button type="button" class="atlas-evidence-route-toggle" data-atlas-route-toggle
                        aria-expanded="false" aria-controls="${monitorId}">
                    <span class="atlas-evidence-route-summary">
                        <span class="atlas-evidence-route-name">${escapeHtml(name)}</span>
                        <span class="atlas-evidence-route-period">
                            <span><i class="fa-regular fa-calendar me-1"></i>Inicio ${escapeHtml(routeDateText(start) || 'sin fecha')}</span>
                            <span><i class="fa-regular fa-calendar-check me-1"></i>Fin ${escapeHtml(routeDateText(end) || 'sin fecha')}</span>
                        </span>
                        <span class="atlas-evidence-route-chips">
                            <span class="atlas-evidence-route-chip"><i class="fa-solid fa-location-dot"></i>${escapeHtml(type)}</span>
                            <span class="atlas-evidence-route-chip"><i class="fa-solid fa-store"></i>${number(visits)} agencia(s)</span>
                        </span>
                    </span>
                    <span class="atlas-evidence-route-badge ${statusMeta.className}">${escapeHtml(statusMeta.label)}</span>
                    <span class="atlas-evidence-route-chevron" aria-hidden="true"><i class="fa-solid fa-chevron-down"></i></span>
                </button>
                <div class="atlas-route-monitor" id="${monitorId}" data-atlas-route-monitor-body hidden>
                    <aside class="atlas-route-monitor-branches" aria-label="Sucursales de ${escapeHtml(name)}">
                        <div class="atlas-route-monitor-branches-head">
                            <h4 class="atlas-route-monitor-branches-title">Sucursales programadas</h4>
                            <span class="atlas-route-monitor-count">${number(points.length)} registro(s)</span>
                        </div>
                        <div class="atlas-route-monitor-branch-list">
                            ${points.length ? routeBranchListHtml(routeId, points) : '<div class="atlas-evidence-empty py-4">Sin sucursales registradas en esta ruta.</div>'}
                        </div>
                    </aside>
                    <div class="atlas-route-monitor-map-pane">
                        <div class="atlas-route-monitor-map-head">
                            <span class="atlas-route-monitor-map-title"><i class="fa-solid fa-map-location-dot me-2 text-primary"></i>Recorrido completo</span>
                            ${externalMapUrl ? `<a class="btn btn-sm btn-outline-primary" href="${escapeHtml(externalMapUrl)}" target="_blank" rel="noopener" title="Abrir recorrido en Google Maps">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Abrir mapa
                            </a>` : ''}
                        </div>
                        <div class="atlas-evidence-route-map-state" data-atlas-route-map-state></div>
                        <div class="atlas-route-monitor-selection" data-atlas-route-selection aria-live="polite">
                            ${routeSelectionHtml(null, points)}
                        </div>
                    </div>
                </div>
            </article>`;
        }).join('')}
            <div class="atlas-evidence-empty py-4" data-atlas-route-search-empty hidden>
                No se encontraron rutas con la búsqueda actual.
            </div>
        </div>`;
        routesSearch.disabled = false;
    };

    const loadSpartanRoutes = async (row) => {
        const personaId = collaboratorSelect.value || row?.colaborador_persona_id || row?.gestor_persona_id || '';
        const { start: dateStart, end: dateEnd } = selectedDateRange();
        const params = new URLSearchParams();
        if (personaId) params.set('gestor_persona_id', personaId);
        if (dateStart) params.set('fecha_inicio', dateStart);
        if (dateEnd) params.set('fecha_fin', dateEnd);
        params.set('limit', '100');
        routesMeta.textContent = [row?.colaborador || 'Usuario seleccionado', selectedPeriodText()].filter(Boolean).join(' · ');
        resetRouteSearch(true);
        routesState.innerHTML = '<div class="atlas-evidence-empty py-3"><span class="spinner-border spinner-border-sm me-2"></span>Consultando rutas en Spartan...</div>';
        try {
            const headers = { Accept: 'application/json' };
            const response = await fetch(`/Atlas/getRutasUsuarioSpartan?${params.toString()}`, { headers });
            const payload = await response.json();
            const data = payload?.datos || {};
            if (!response.ok || !payload?.success) {
                const status = Number(payload?.status || response.status || 0);
                if ([204, 404].includes(status) && Array.isArray(data.rutas) && Number(data.total || 0) === 0) {
                    renderSpartanRoutes([]);
                    return;
                }
                throw new Error(payload?.mensaje || 'No se pudieron consultar rutas Spartan.');
            }
            renderSpartanRoutes(data.rutas || []);
        } catch (error) {
            routesState.innerHTML = `<div class="alert alert-info mb-0 py-2">${routesMaintenanceMessage}</div>`;
        }
    };

    const showEvidenceModal = (group) => {
        const rows = Array.isArray(group?.rows) ? group.rows : [];
        const representative = group?.representative || rows[0] || {};
        activeDetailGroup = group;
        creditMetricsAbortController?.abort();
        creditMetricsAbortController = null;
        activeCreditMetrics = new Map();
        creditMetricsLoading = true;
        creditMetricsLoaded = false;
        creditMetricsError = '';
        evidenceMeta.textContent = [
            group?.name || 'Colaborador',
            [group?.position, group?.divisional].filter(Boolean).join(' · '),
            selectedPeriodText(),
        ].filter(Boolean).join(' · ');
        setupDetailStatusFilter(group);
        renderDetailActivity();
        void loadAttendanceCreditMetrics(group);
        setupCoverageMonths(group);
        void loadCoverageSummary();

        if (evidenceModal) {
            evidenceModal.show();
        } else if (window.jQuery && typeof window.jQuery.fn.modal === 'function') {
            window.jQuery(evidenceModalElement).modal('show');
        }
        loadSpartanRoutes({
            ...representative,
            colaborador: group?.name || representative.colaborador,
            colaborador_persona_id: group?.personaId || representative.colaborador_persona_id,
        });
    };

    // Consultar solo el periodo que el usuario ve. Antes se descargaba un año
    // completo y el filtrado era local, lo que hacía lenta la carga inicial.
    const datasetQuery = (forceRefresh = false) => {
        const params = new URLSearchParams();
        params.set('fecha_inicio', startInput.value || initialStart);
        params.set('fecha_fin', endInput.value || initialEnd);
        if (forceRefresh) params.set('actualizar', '1');
        return params;
    };

    const exportQuery = (rangeStart, rangeEnd) => {
        const params = new URLSearchParams();
        if (rangeStart) params.set('fecha_inicio', rangeStart);
        if (rangeEnd) params.set('fecha_fin', rangeEnd);
        if (collaboratorSelect.value) params.set('gestor_persona_id', collaboratorSelect.value);
        if (distributorSelect.value) params.set('distribuidor_id', distributorSelect.value);
        if (statusSelect.value) params.set('estatus', statusSelect.value);
        if (divisionalSelect.value) params.set('divisional', divisionalSelect.value);
        if (evidenceSelect.value) params.set('evidencias', evidenceSelect.value);
        if (routeSelect.value) params.set('rutas', routeSelect.value);
        return params;
    };

    const attendanceExportFilename = (disposition) => {
        const utf8 = /filename\*=UTF-8''([^;]+)/i.exec(disposition || '');
        if (utf8?.[1]) {
            try {
                return decodeURIComponent(utf8[1].replace(/^"|"$/g, ''));
            } catch (_error) {
                return utf8[1].replace(/^"|"$/g, '');
            }
        }
        const plain = /filename="?([^";]+)"?/i.exec(disposition || '');
        return plain?.[1] || 'asistencias_atlas.xlsx';
    };

    const downloadAttendanceReport = async () => {
        if (attendanceExporting || !validateDownloadRange()) return;
        attendanceExporting = true;
        downloadButton.disabled = true;
        downloadConfirmButton.disabled = true;
        const originalDownloadHtml = downloadButton.innerHTML;
        const originalConfirmHtml = downloadConfirmButton.innerHTML;
        downloadButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Preparando Excel';
        downloadConfirmButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Preparando';
        downloadModal?.hide();

        const progress = [
            { title: 'Preparando todo...', text: 'Validando el periodo y los filtros seleccionados.' },
            { title: 'Reuniendo asistencias...', text: 'Cruzando el personal del presupuesto con sus check-ins y gestiones.' },
            { title: 'Generando archivo Excel...', text: 'Aplicando el formato y preparando la descarga.' },
        ];
        let progressIndex = 0;
        let progressTimer = null;
        const hasSwal = typeof Swal !== 'undefined';
        if (hasSwal) {
            Swal.fire({
                title: progress[0].title,
                text: progress[0].text,
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading(),
            });
            progressTimer = window.setInterval(() => {
                if (progressIndex >= progress.length - 1 || !Swal.isVisible()) return;
                progressIndex += 1;
                Swal.update(progress[progressIndex]);
                Swal.showLoading();
            }, 1400);
        }

        try {
            const query = exportQuery(downloadStartInput.value, downloadEndInput.value);
            const response = await fetch(`/Atlas/descargarReporteAsistencias?${query.toString()}`, {
                headers: { Accept: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' },
                cache: 'no-store',
            });
            const contentType = (response.headers.get('Content-Type') || '').toLowerCase();
            const isExcel = contentType.includes('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                || contentType.includes('application/octet-stream');
            if (!response.ok || !isExcel) {
                let detail = '';
                if (contentType.includes('application/json')) {
                    const payload = await response.json().catch(() => null);
                    detail = String(payload?.mensaje || '').trim();
                } else if (contentType.includes('text/plain')) {
                    detail = (await response.text().catch(() => '')).trim().slice(0, 400);
                } else if (response.redirected || contentType.includes('text/html')) {
                    detail = 'Tu sesión terminó o ya no tienes permiso para descargar asistencias. Recarga la página.';
                }
                throw new Error(detail || 'No se pudo generar el reporte de asistencias.');
            }

            const blob = await response.blob();
            if (!blob.size) throw new Error('El reporte se generó vacío. Intenta nuevamente.');
            const objectUrl = URL.createObjectURL(blob);
            window.setTimeout(() => URL.revokeObjectURL(objectUrl), 60000);
            const link = document.createElement('a');
            link.href = objectUrl;
            link.download = attendanceExportFilename(response.headers.get('Content-Disposition'));
            link.hidden = true;
            document.body.appendChild(link);
            link.click();
            link.remove();

            if (progressTimer !== null) {
                window.clearInterval(progressTimer);
                progressTimer = null;
            }
            if (hasSwal) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Excel listo',
                    text: 'La descarga del reporte de asistencias comenzó correctamente.',
                    showConfirmButton: false,
                    timer: 1400,
                });
            }
        } catch (error) {
            if (progressTimer !== null) {
                window.clearInterval(progressTimer);
                progressTimer = null;
            }
            const message = error?.message || 'No se pudo generar el reporte de asistencias.';
            if (hasSwal) {
                await Swal.fire({
                    icon: 'error',
                    title: 'No se pudo generar el Excel',
                    text: message,
                    confirmButtonText: 'Cerrar',
                });
            } else {
                window.alert(message);
            }
        } finally {
            if (progressTimer !== null) window.clearInterval(progressTimer);
            attendanceExporting = false;
            downloadButton.disabled = !apiReady;
            downloadConfirmButton.disabled = !downloadDateRangeIsValid();
            downloadButton.innerHTML = originalDownloadHtml;
            downloadConfirmButton.innerHTML = originalConfirmHtml;
        }
    };

    const refreshSearchableSelect = (select) => {
        if (!window.jQuery || !window.jQuery.fn.select2) return;
        const $select = window.jQuery(select);
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.trigger('change.select2');
        }
    };

    const updateSelect = (select, items, valueKey, labelKey, emptyLabel = 'Todos') => {
        const selected = select.value;
        select.innerHTML = `<option value="">${escapeHtml(emptyLabel)}</option>` + items.map((item) => {
            const value = typeof item === 'object' ? item[valueKey] : item;
            const label = typeof item === 'object' ? item[labelKey] : item;
            return `<option value="${escapeHtml(value)}">${escapeHtml(label)}</option>`;
        }).join('');
        if ([...select.options].some((option) => option.value === selected)) {
            select.value = selected;
        }
        refreshSearchableSelect(select);
    };

    const initializeSearchableSelects = () => {
        if (!window.jQuery || !window.jQuery.fn.select2) return;
        const placeholders = new Map([
            [collaboratorSelect, 'Todos los colaboradores'],
            [distributorSelect, 'Todos los distribuidores'],
            [statusSelect, 'Todos los estatus'],
            [divisionalSelect, 'Todas las divisionales'],
            [evidenceSelect, 'Todas las evidencias'],
            [routeSelect, 'Todas las rutas'],
        ]);
        placeholders.forEach((placeholder, select) => {
            const $select = window.jQuery(select);
            if ($select.hasClass('select2-hidden-accessible')) return;
            $select.select2({
                width: '100%',
                allowClear: true,
                placeholder,
                minimumResultsForSearch: 0,
                language: {
                    noResults: () => 'Sin resultados',
                    searching: () => 'Buscando...',
                },
            });
        });
    };

    const statusClass = (status) => {
        const normalized = String(status || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        if (normalized === 'cumplida') return 'atlas-attendance-status-cumplida';
        if (normalized === 'no realizada') return 'atlas-attendance-status-no-realizada';
        if (normalized === 'fuera de ubicacion') return 'atlas-attendance-status-fuera';
        if (normalized === 'en visita') return 'atlas-attendance-status-en-visita';
        if (normalized === 'gestion sin visita') return 'atlas-attendance-status-gestion-sin-visita';
        return 'atlas-attendance-status-programada';
    };

    const dateRangeIsValid = () => (
        Boolean(startInput.value && endInput.value)
        && endInput.value >= startInput.value
        && startInput.value >= datasetStart
        && endInput.value <= datasetEnd
    );

    const downloadDateRangeIsValid = () => (
        Boolean(downloadStartInput.value && downloadEndInput.value)
        && downloadEndInput.value >= downloadStartInput.value
        && downloadStartInput.value >= datasetStart
        && downloadEndInput.value <= datasetEnd
    );

    const validateDownloadRange = () => {
        const valid = downloadDateRangeIsValid();
        downloadStartInput.classList.toggle('is-invalid', !valid);
        downloadEndInput.classList.toggle('is-invalid', !valid);
        downloadError.classList.toggle('d-none', valid);
        downloadConfirmButton.disabled = !valid;
        return valid;
    };

    const openDownloadModal = () => {
        downloadStartInput.value = dateRangeIsValid() ? startInput.value : initialStart;
        downloadEndInput.value = dateRangeIsValid() ? endInput.value : initialEnd;
        validateDownloadRange();
        downloadModal?.show();
    };

    const evidenceStatus = (row) => {
        const evidences = Array.isArray(row?.evidencias) ? row.evidencias : [];
        const declaredCount = row?.total_evidencias === null || row?.total_evidencias === undefined
            ? evidences.length
            : Math.max(0, Number(row.total_evidencias) || 0);
        if (declaredCount === 0 && evidences.length === 0) return 'sin';

        const hasMissingDetails = evidences.length === 0 || declaredCount > evidences.length;
        const hasUnavailableEvidence = evidences.some((evidence) => (
            !evidence
            || ![true, 1, '1', 'true'].includes(evidence.disponible)
            || !evidence.id
        ));
        return hasMissingDetails || hasUnavailableEvidence ? 'incompletas' : 'con';
    };

    const hasRouteValue = (value) => {
        const route = String(value ?? '').trim();
        return route !== '' && route !== '0';
    };

    const routeStatus = (row) => {
        if (Array.isArray(row?.rutas)) return row.rutas.length > 0 ? 'con' : 'sin';
        for (const field of ['total_rutas', 'rutas_total', 'rutas_generadas']) {
            if (row?.[field] !== null && row?.[field] !== undefined && String(row[field]).trim() !== '') {
                return Number(row[field]) > 0 ? 'con' : 'sin';
            }
        }
        return hasRouteValue(row?.ruta_sucursal_id) ? 'con' : 'sin';
    };

    const rowMatchesFilters = (row) => {
        if (!row || !dateRangeIsValid()) return false;
        const rowDate = String(row.fecha || '');
        if (startInput.value && rowDate < startInput.value) return false;
        if (endInput.value && rowDate > endInput.value) return false;
        if (
            collaboratorSelect.value
            && String(row.colaborador_persona_id ?? '') !== String(collaboratorSelect.value)
        ) return false;
        if (
            distributorSelect.value
            && String(row.distribuidor_id ?? '') !== String(distributorSelect.value)
        ) return false;
        if (statusSelect.value && String(row.estatus_visita || '') !== String(statusSelect.value)) return false;
        if (divisionalSelect.value && String(row.divisional || '') !== String(divisionalSelect.value)) return false;
        if (evidenceSelect.value && evidenceStatus(row) !== evidenceSelect.value) return false;
        if (routeSelect.value && routeStatus(row) !== routeSelect.value) return false;
        return true;
    };

    const renderRows = (groups) => {
        visibleGroups = groups;
        if (!groups.length) {
            body.innerHTML = '';
            return;
        }
        body.innerHTML = groups.map((group, groupIndex) => {
            const branches = groupBranchStats(group);
            const status = collaboratorActivityStatus(group);
            const dateDetail = group.latestDate && group.earliestDate !== group.latestDate
                ? `Desde ${group.earliestDate}`
                : (group.representative?.dia_visita || 'Actividad más reciente');
            const detailTitle = `Ver asistencias de ${group.name}`;
            return `<tr data-atlas-group="${groupIndex}">
                <td>
                    <div class="atlas-attendance-cell">
                        <span class="atlas-attendance-cell-icon is-date"><i class="fa-solid fa-calendar-day"></i></span>
                        <div class="atlas-attendance-cell-content">
                            <div class="atlas-attendance-main">${escapeHtml(group.latestDate || 'Sin fecha')}</div>
                            <div class="atlas-attendance-sub">${escapeHtml(dateDetail)}</div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="atlas-attendance-cell">
                        <span class="atlas-attendance-cell-icon is-collaborator"><i class="fa-solid fa-user-tie"></i></span>
                        <div class="atlas-attendance-cell-content">
                            <div class="atlas-attendance-main">${escapeHtml(group.name)}</div>
                            <div class="atlas-attendance-sub">${escapeHtml([group.position, group.divisional].filter(Boolean).join(' · '))}</div>
                        </div>
                    </div>
                </td>
                <td title="${escapeHtml(status.title || 'Sin estados registrados')}">
                    <span class="atlas-attendance-badge ${status.className}"><i class="fa-solid ${status.iconClass}"></i>${escapeHtml(status.label)}</span>
                </td>
                <td title="${escapeHtml(`${branches.visited} visitadas | ${branches.missing} faltantes | ${branches.scheduledWithoutCheckIn} agendadas sin check-in`)}">
                    <div class="atlas-attendance-cell">
                        <span class="atlas-attendance-cell-icon is-visits"><i class="fa-solid fa-route"></i></span>
                        <div class="atlas-attendance-cell-content atlas-attendance-branch-summary">
                            <div class="atlas-attendance-branch-line"><span>Visitadas</span><strong>${number(branches.visited)}</strong></div>
                            <div class="atlas-attendance-branch-line"><span>Faltantes</span><strong>${number(branches.missing)}</strong></div>
                            <div class="atlas-attendance-branch-line is-missed"><span>Agendadas sin check-in</span><strong>${number(branches.scheduledWithoutCheckIn)}</strong></div>
                        </div>
                    </div>
                </td>
                <td class="text-center">
                    <button type="button" class="atlas-attendance-detail-button" data-atlas-detail-group="${groupIndex}"
                            title="${escapeHtml(detailTitle)}" aria-label="${escapeHtml(detailTitle)}">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
    };

    const currentFilteredRows = () => visibleRows.filter(rowMatchesFilters);

    const updateTableMeta = () => {
        const shownGroups = attendanceTable
            ? attendanceTable.rows({ search: 'applied' }).count()
            : visibleGroups.length;
        const filteredRecords = currentFilteredRows().length;
        document.getElementById('atlasAttendanceGenerated').textContent =
            `${number(shownGroups)} colaborador${shownGroups === 1 ? '' : 'es'} · ${number(filteredRecords)} registro${filteredRecords === 1 ? '' : 's'}` +
            (generatedAt ? ` · Generado ${generatedAt}` : '');
    };

    const destroyAttendanceTable = () => {
        if (!attendanceTable) return;
        window.jQuery('#atlasAttendanceTable').off('.atlasAttendance');
        attendanceTable.destroy();
        attendanceTable = null;
    };

    const initializeAttendanceTable = (searchValue = '') => {
        if (!window.jQuery?.fn?.DataTable) {
            throw new Error('DataTables no está disponible en esta pantalla.');
        }
        destroyAttendanceTable();
        const $table = window.jQuery('#atlasAttendanceTable');
        attendanceTable = $table.DataTable({
            language: {
                emptyTable: 'No hay colaboradores para los filtros seleccionados',
                info: 'Mostrando de _START_ a _END_ de _TOTAL_ colaboradores',
                infoEmpty: 'Sin colaboradores para mostrar',
                infoFiltered: '(filtrado de _MAX_ colaboradores)',
                zeroRecords: 'No se encontraron colaboradores',
                lengthMenu: 'Mostrar _MENU_ colaboradores',
                search: 'Buscar:',
                searchPlaceholder: 'Buscar colaborador...',
                paginate: {
                    first: 'Primero',
                    last: 'Último',
                    next: 'Siguiente',
                    previous: 'Anterior',
                },
            },
            // Patrón de /caphum/gestion.
            pageLength: 10,
            lengthMenu: [[10, 40, -1], [10, 40, 'Todos']],
            deferRender: true,
            responsive: true,
            autoWidth: false,
            searchDelay: 100,
            order: [[0, 'desc']],
            columnDefs: [
                { targets: 4, orderable: false, searchable: false },
            ],
            initComplete() {
                const container = this.api().table().container();
                window.jQuery(container)
                    .find('input[type="search"]')
                    .attr('placeholder', 'Buscar colaborador...');
            },
        });
        $table
            .off('draw.dt.atlasAttendance')
            .on('draw.dt.atlasAttendance', updateTableMeta);
        if (searchValue) {
            attendanceTable.search(searchValue).draw();
        } else {
            updateTableMeta();
        }
    };

    const renderFilteredTable = () => {
        const searchValue = attendanceTable ? attendanceTable.search() : '';
        destroyAttendanceTable();
        const rows = currentFilteredRows();
        renderRows(collaboratorGroups(rows));
        initializeAttendanceTable(searchValue);
    };

    const applyLocalFilters = () => {
        const validRange = dateRangeIsValid();
        startInput.classList.toggle('is-invalid', !validRange);
        endInput.classList.toggle('is-invalid', !validRange);
        downloadButton.disabled = loading || !apiReady;
        if (validRange && !loading) renderFilteredTable();
    };

    const reportError = (message) => {
        destroyAttendanceTable();
        visibleRows = [];
        visibleGroups = [];
        body.innerHTML = `<tr><td class="atlas-attendance-empty text-danger" colspan="5">${escapeHtml(message)}</td></tr>`;
        document.getElementById('atlasAttendanceGenerated').textContent = 'No disponible';
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'No se pudo cargar el reporte', text: message });
        }
    };

    const loadReport = async ({ forceRefresh = false } = {}) => {
        if (loading || !apiReady) return;
        loading = true;
        showAttendanceLoading();
        downloadButton.disabled = true;
        document.getElementById('atlasAttendanceRefresh').disabled = true;
        destroyAttendanceTable();
        body.innerHTML = '<tr><td class="atlas-attendance-empty" colspan="5">Consultando asistencias...</td></tr>';
        try {
            const { response, payload } = await fetchJsonWithNetworkRetry(`/Atlas/getReporteAsistencias?${datasetQuery(forceRefresh).toString()}`, {
                headers: { Accept: 'application/json' }
            });
            if (!response.ok || !payload?.success) {
                throw new Error(payload?.mensaje || 'No pudimos cargar el reporte en este momento. Intenta de nuevo mas tarde o avisanos para revisarlo.');
            }
            const data = payload.datos || {};
            const rows = Array.isArray(data.filas) ? data.filas : [];
            const catalogs = data.catalogos || {};
            updateSelect(
                collaboratorSelect,
                catalogs.colaboradores || [],
                'persona_id',
                'nombre',
                'Todos los colaboradores'
            );
            updateSelect(
                distributorSelect,
                catalogs.distribuidores || [],
                'id',
                'nombre',
                'Todos los distribuidores'
            );
            const statusOptions = [...new Set([
                ...(catalogs.estatuses || []),
                'En visita',
            ].map((status) => String(status || '').trim()).filter(Boolean))]
                .sort((left, right) => left.localeCompare(right, 'es'));
            updateSelect(statusSelect, statusOptions, '', '', 'Todos los estatus');
            updateSelect(divisionalSelect, catalogs.divisionales || [], '', '', 'Todas las divisionales');
            generatedAt = String(data.generado_at || '').replace('T', ' ');
            perimeterMeters = data.perimetro_metros === null || data.perimetro_metros === undefined
                ? null
                : Number(data.perimetro_metros);
            visibleRows = rows;
            renderFilteredTable();
        } catch (error) {
            hideAttendanceLoading();
            const message = isTransientNetworkError(error)
                ? 'La conexion cambio mientras se consultaban las asistencias. Revisa la red y vuelve a intentar.'
                : (error.message || 'No se pudo consultar el reporte.');
            reportError(message);
        } finally {
            hideAttendanceLoading();
            loading = false;
            document.getElementById('atlasAttendanceRefresh').disabled = false;
            downloadButton.disabled = !apiReady;
        }
    };

    const initializeAttendanceModule = () => {
        if (!window.jQuery?.fn?.DataTable || !window.jQuery?.fn?.select2) {
            reportError('No se pudieron cargar los componentes de tabla y filtros.');
            downloadButton.disabled = true;
            return;
        }

        downloadModal = typeof bootstrap !== 'undefined'
            ? bootstrap.Modal.getOrCreateInstance(downloadModalElement)
            : null;
        evidenceModal = typeof bootstrap !== 'undefined'
            ? bootstrap.Modal.getOrCreateInstance(evidenceModalElement)
            : null;

        initializeSearchableSelects();

        document.getElementById('atlasAttendanceRefresh').addEventListener('click', () => {
            loadReport({ forceRefresh: true });
        });
        document.getElementById('atlasAttendanceDownload').addEventListener('click', openDownloadModal);
        downloadForm.addEventListener('submit', (event) => {
            event.preventDefault();
            void downloadAttendanceReport();
        });
        [downloadStartInput, downloadEndInput].forEach((input) => {
            input.addEventListener('change', validateDownloadRange);
        });
        document.getElementById('atlasAttendanceClear').addEventListener('click', () => {
            startInput.value = initialStart;
            endInput.value = initialEnd;
            [collaboratorSelect, distributorSelect, statusSelect, divisionalSelect, evidenceSelect, routeSelect].forEach((select) => {
                select.value = '';
                refreshSearchableSelect(select);
            });
            if (attendanceTable) attendanceTable.search('');
            loadReport();
        });
        [startInput, endInput].forEach((input) => {
            input.addEventListener('change', () => {
                if (dateRangeIsValid()) loadReport();
                else applyLocalFilters();
            });
        });
        [collaboratorSelect, distributorSelect, statusSelect, divisionalSelect, evidenceSelect, routeSelect].forEach((select) => {
            window.jQuery(select)
                .off('change.atlasAttendance')
                .on('change.atlasAttendance', applyLocalFilters);
        });
        detailStatusSelect.addEventListener('change', renderDetailActivity);
        coverageMonthSelect.addEventListener('change', loadCoverageSummary);
        body.addEventListener('click', (event) => {
            const button = event.target.closest('[data-atlas-detail-group]');
            if (!button) return;
            const group = visibleGroups[Number(button.dataset.atlasDetailGroup)];
            if (group) {
                lastDetailTrigger = button;
                showEvidenceModal(group);
            }
        });
        routesSearch.addEventListener('input', filterSpartanRoutes);
        routesState.addEventListener('click', (event) => {
            const toggle = event.target.closest('[data-atlas-route-toggle]');
            if (toggle) {
                toggleRouteMonitor(toggle);
                return;
            }
            const branch = event.target.closest('[data-atlas-route-branch-index]');
            if (!branch) return;
            selectRouteBranch(
                String(branch.dataset.atlasRouteBranchRoute || ''),
                Number(branch.dataset.atlasRouteBranchIndex),
                true
            );
        });
        detailState.addEventListener('click', (event) => {
            const historyButton = event.target.closest('[data-atlas-agency-history]');
            if (historyButton) {
                const agencyIndex = String(historyButton.dataset.atlasAgencyHistory || '');
                const historyRow = detailState.querySelector(`[data-atlas-agency-history-row="${agencyIndex}"]`);
                const summaryRow = detailState.querySelector(`[data-atlas-agency-summary="${agencyIndex}"]`);
                if (!historyRow) return;
                const willExpand = historyRow.hidden;
                historyRow.hidden = !willExpand;
                historyButton.setAttribute('aria-expanded', willExpand ? 'true' : 'false');
                summaryRow?.classList.toggle('is-expanded', willExpand);
                const historyLabel = historyButton.querySelector('[data-atlas-history-label]');
                if (historyLabel) historyLabel.textContent = willExpand ? 'Ocultar' : 'Historial';
                return;
            }
            const button = event.target.closest('[data-atlas-image-ids]');
            if (!button) return;
            openAttendanceImageViewer(
                String(button.dataset.atlasImageIds || '').split(','),
                button
            );
        });
        imageViewer.addEventListener('click', (event) => {
            if (event.target.closest('[data-atlas-image-viewer-close]')) {
                closeAttendanceImageViewer();
                return;
            }
            if (event.target.closest('[data-atlas-image-viewer-previous]')) {
                moveAttendanceImageViewer(-1);
                return;
            }
            if (event.target.closest('[data-atlas-image-viewer-next]')) {
                moveAttendanceImageViewer(1);
                return;
            }
            const thumbnail = event.target.closest('[data-atlas-image-index]');
            if (thumbnail) {
                const index = Number(thumbnail.dataset.atlasImageIndex);
                if (Number.isInteger(index) && index >= 0 && index < imageViewerIds.length) {
                    imageViewerIndex = index;
                    renderImageViewerImage();
                }
            }
        });
        evidenceModalElement.addEventListener('keydown', (event) => {
            if (imageViewer.hidden) return;
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                closeAttendanceImageViewer();
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                moveAttendanceImageViewer(-1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                moveAttendanceImageViewer(1);
            }
        });
        evidenceModalElement.addEventListener('hide.bs.modal', () => {
            closeAttendanceImageViewer(false);
            const focusedElement = document.activeElement;
            if (focusedElement instanceof HTMLElement && evidenceModalElement.contains(focusedElement)) {
                focusedElement.blur();
            }
        });
        evidenceModalElement.addEventListener('hidden.bs.modal', () => {
            coverageAbortController?.abort();
            coverageAbortController = null;
            creditMetricsAbortController?.abort();
            creditMetricsAbortController = null;
            activeDetailGroup = null;
            activeCreditMetrics = new Map();
            creditMetricsLoading = false;
            creditMetricsLoaded = false;
            creditMetricsError = '';
            detailMeta.textContent = '';
            creditMetricsNotice.innerHTML = '';
            detailState.innerHTML = '';
            detailStatusSelect.innerHTML = '<option value="">Todos los estatus</option>';
            coverageMonthSelect.innerHTML = '';
            coveragePeriod.textContent = '';
            coverageState.innerHTML = '';
            routesState.innerHTML = '';
            routesMeta.textContent = '';
            resetRouteSearch(true);
            routeMapInstances.forEach((map) => map.remove());
            routeMapInstances.clear();
            routeMapMarkersById.clear();
            routeMapPointsById.clear();
            imageViewerCache.clear();
            if (lastDetailTrigger instanceof HTMLElement && document.contains(lastDetailTrigger)) {
                lastDetailTrigger.focus({ preventScroll: true });
            }
            lastDetailTrigger = null;
        });

        if (apiReady) {
            loadReport();
        } else {
            body.innerHTML = '<tr><td class="atlas-attendance-empty" colspan="5">El reporte no está disponible por ahora. Si necesitas consultarlo, avísanos y lo revisamos.</td></tr>';
            downloadButton.disabled = true;
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeAttendanceModule, { once: true });
    } else {
        initializeAttendanceModule();
    }
})();
</script>
