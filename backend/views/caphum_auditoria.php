<?php
$puedeResetearTotpDocumentosSensiblesRrhh = in_array(152, array_map('intval', (array) ($_SESSION['modulos'] ?? [])), true);
?>
<div class="container-fluid py-4 ch-audit-page">
    <style>
        /* Paleta tipográfica homologada con Gestión de personal. */
        .ch-audit-page { color:#344054; }
        .ch-audit-head { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
        .ch-audit-title { display:flex; align-items:center; gap:.65rem; color:#344054; font-size:1.35rem; font-weight:800; margin:0; }
        .ch-audit-title i { color:#26344e; }
        .ch-audit-subtitle { color:#64748b; font-size:.88rem; font-weight:700; margin:.2rem 0 0; }
        .ch-audit-actions { display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
        .ch-audit-actions .btn { min-height:2.25rem; display:inline-flex; align-items:center; justify-content:center; gap:.45rem; font-weight:800; }
        .ch-audit-mode-tabs { display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; margin:0 0 1rem; }
        .ch-audit-mode-tab { border:1px solid #cbd5e1; background:#fff; color:#26344e; border-radius:.55rem; min-height:2.45rem; padding:.45rem .9rem; font-weight:900; display:inline-flex; align-items:center; gap:.45rem; }
        .ch-audit-mode-tab.active { background:#26344e; color:#fff; border-color:#26344e; box-shadow:0 6px 14px rgba(38,52,78,.18); }
        .ch-audit-section { display:none; }
        .ch-audit-section.active { display:block; }
        .ch-audit-kpis { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:.75rem; margin-bottom:1rem; }
        .ch-audit-kpi, .ch-ia-kpi { border:1px solid var(--bs-border-color); border-left:3px solid var(--bs-border-color); border-radius:.55rem; background:var(--bs-body-bg); padding:.85rem .95rem; min-height:5.2rem; box-shadow:0 4px 14px rgba(30,41,59,.04); transition:transform .18s ease, box-shadow .18s ease; }
        .ch-audit-kpi:hover, .ch-ia-kpi:hover { transform:translateY(-2px); box-shadow:0 8px 18px rgba(30,41,59,.09); }
        .ch-audit-kpi span, .ch-ia-kpi span { color:var(--bs-secondary-color); display:block; font-size:.7rem; font-weight:900; letter-spacing:.025em; text-transform:uppercase; }
        .ch-audit-kpi strong, .ch-ia-kpi strong { color:var(--bs-emphasis-color); display:block; font-size:1.55rem; font-weight:900; line-height:1.1; margin-top:.25rem; font-variant-numeric:tabular-nums; }
        .ch-kpi-primary { background:#fff; border-color:var(--bs-primary-border-subtle); border-left-color:var(--bs-primary); }
        .ch-kpi-primary strong { color:var(--bs-primary-text-emphasis); }
        .ch-kpi-success { background:#fff; border-color:var(--bs-success-border-subtle); border-left-color:var(--bs-success); }
        .ch-kpi-success strong { color:var(--bs-success-text-emphasis); }
        .ch-kpi-info { background:#fff; border-color:var(--bs-info-border-subtle); border-left-color:var(--bs-info); }
        .ch-kpi-info strong { color:var(--bs-info-text-emphasis); }
        .ch-kpi-warning { background:#fff; border-color:var(--bs-warning-border-subtle); border-left-color:var(--bs-warning); }
        .ch-kpi-warning strong { color:var(--bs-warning-text-emphasis); }
        .ch-kpi-danger { background:#fff; border-color:var(--bs-danger-border-subtle); border-left-color:var(--bs-danger); }
        .ch-kpi-danger strong { color:var(--bs-danger-text-emphasis); }
        .ch-kpi-secondary { background:#fff; border-color:var(--bs-border-color); border-left-color:var(--bs-secondary); }
        .ch-kpi-secondary strong { color:var(--bs-secondary-color); }
        .ch-audit-layout { display:grid; grid-template-columns:minmax(0, 1.1fr) minmax(320px, .9fr); gap:1rem; margin-bottom:1rem; }
        .ch-audit-panel { background:#fff; border:1px solid #e2e8f0; border-radius:.65rem; box-shadow:0 5px 18px rgba(30,41,59,.06); overflow:hidden; }
        .ch-audit-panel-head { display:flex; flex-direction:column; align-items:stretch; gap:.7rem; padding:.95rem 1rem; border-bottom:1px solid #e2e8f0; background:#f8fafc; container-type:inline-size; }
        .ch-audit-panel-title { display:flex; align-items:center; gap:.45rem; font-size:.98rem; font-weight:800; margin:0; color:#344054; }
        .ch-audit-panel-title-image { width:1.2em; height:1.2em; object-fit:contain; flex:0 0 auto; }
        .ch-audit-panel-body { padding:1rem; }
        .ch-audit-tabs { display:flex; align-items:center; gap:.35rem; flex-wrap:wrap; }
        .ch-audit-tab { border:1px solid #cbd5e1; background:#fff; color:#26344e; border-radius:999px; padding:.35rem .7rem; font-size:.78rem; font-weight:900; cursor:pointer; }
        .ch-audit-tab.active { background:#26344e; color:#fff; border-color:#26344e; }
        .ch-audit-table { width:100%; border-collapse:separate; border-spacing:0; }
        .ch-audit-table th { color:#64748b; font-size:.72rem; font-weight:900; text-transform:uppercase; border-bottom:1px solid #e2e8f0; padding:.65rem .7rem; white-space:nowrap; }
        .ch-audit-table td { border-bottom:1px solid #eef2f7; padding:.7rem; vertical-align:top; font-size:.86rem; }
        .ch-audit-table tr:last-child td { border-bottom:0; }
        .ch-audit-user { min-width:210px; }
        .ch-audit-user strong { display:block; color:#344054; font-size:.88rem; font-weight:800; }
        .ch-audit-user small { color:#64748b; display:block; font-weight:700; margin-top:.15rem; }
        .ch-audit-document { min-width:220px; }
        .ch-audit-document strong { display:block; color:#344054; font-size:.86rem; font-weight:800; }
        .ch-audit-document small { color:#64748b; display:block; font-weight:700; margin-top:.16rem; word-break:break-word; }
        .ch-audit-doc-note { border-radius:999px; display:inline-flex; align-items:center; gap:.3rem; font-size:.68rem; font-weight:900; padding:.18rem .5rem; margin-top:.3rem; }
        .ch-audit-doc-note.protected { background:#eef2ff; color:#3730a3; }
        .ch-audit-doc-note.regular { background:#ecfeff; color:#155e75; }
        .ch-audit-doc-note.salary { background:#fff7ed; color:#9a3412; }
        .ch-audit-badge { border-radius:999px; display:inline-flex; align-items:center; justify-content:center; font-size:.72rem; font-weight:900; padding:.22rem .55rem; white-space:nowrap; }
        .ch-audit-badge.ok { background:#dcfce7; color:#166534; }
        .ch-audit-badge.warn { background:#fff7ed; color:#9a3412; }
        .ch-audit-badge.danger { background:#fee2e2; color:#991b1b; }
        .ch-audit-badge.neutral { background:#e2e8f0; color:#475569; }
        .ch-audit-action { border-radius:999px; display:inline-flex; align-items:center; gap:.35rem; font-size:.72rem; font-weight:900; padding:.28rem .58rem; white-space:nowrap; }
        .ch-audit-action.view { background:#e0f2fe; color:#075985; }
        .ch-audit-action.download { background:#dcfce7; color:#166534; }
        .ch-audit-action.delete { background:#fee2e2; color:#991b1b; }
        .ch-audit-action.upload { background:#ede9fe; color:#5b21b6; }
        .ch-audit-action.auth { background:#fef3c7; color:#92400e; }
        .ch-audit-action.neutral { background:#e2e8f0; color:#475569; }
        /* Cuatro bloques equivalentes: cada filtro, incluida la búsqueda, ocupa 3 de 12 columnas. */
        .ch-audit-filters { display:grid; grid-template-columns:145px repeat(4, minmax(0, 1fr)); gap:.65rem; align-items:center; }
        .ch-audit-empty { color:#64748b; font-weight:700; padding:1.2rem; text-align:center; }
        .ch-audit-scroll { max-height:420px; overflow:auto; }
        .ch-audit-activity-scroll { position:relative; max-height:560px; overflow:auto; }
        .ch-audit-loading-overlay { position:absolute; inset:0; display:none; align-items:center; justify-content:center; padding:1rem; background:rgba(248,250,252,.28); pointer-events:none; z-index:2; }
        .ch-audit-loading-overlay.visible { display:flex; }
        .ch-audit-detail-btn { color:#146c43; border-color:#146c43; }
        .ch-audit-detail-btn:hover, .ch-audit-detail-btn:focus { color:#fff; background:#146c43; border-color:#146c43; }
        .ch-audit-events-meta { color:#64748b; font-size:.78rem; font-weight:700; padding:.6rem 1rem; border-top:1px solid #eef2f7; }
        .ch-audit-pagination { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; padding:.75rem 1rem; border-top:1px solid #eef2f7; background:#fff; }
        .ch-audit-page-size { display:flex; align-items:center; gap:.55rem; color:#475569; font-size:.86rem; white-space:nowrap; }
        .ch-audit-page-size select { width:5.75rem; }
        .ch-audit-pages { justify-content:flex-end; margin:0; gap:.25rem; }
        .ch-audit-pages .page-link { min-width:2rem; text-align:center; border-radius:.375rem; }
        .ch-audit-highlight { background:#fef08a; color:#713f12; border-radius:.18rem; padding:0 .08rem; }
        .ch-ia-kpis { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:.75rem; margin-bottom:1rem; }
        .ch-ia-filters { display:grid; grid-template-columns:145px repeat(4, minmax(0, 1fr)); gap:.55rem; align-items:center; }
        .ch-ia-date-range { display:grid; grid-template-columns:1fr 1fr; gap:.55rem; }
        .ch-ia-date-picker { position:relative; min-width:0; }
        .ch-ia-date-picker input { position:absolute; width:1px; height:1px; opacity:0; pointer-events:none; }
        .ch-ia-date-trigger { width:100%; min-height:calc(1.5em + .5rem + 2px); display:flex; align-items:center; justify-content:space-between; gap:.45rem; padding:.25rem .5rem; border:1px solid var(--bs-border-color); border-radius:.375rem; background:#fff; color:#64748b; font-size:.875rem; line-height:1.5; text-align:left; }
        .ch-ia-date-trigger:hover, .ch-ia-date-trigger:focus-visible { border-color:#86b7fe; outline:0; box-shadow:0 0 0 .2rem rgba(13,110,253,.12); }
        .ch-ia-date-trigger.is-selected { color:#475569; }
        .ch-ia-date-trigger i { color:#64748b; font-size:.78rem; }
        .ch-ia-results { color:#64748b; font-size:.78rem; font-weight:700; padding:.6rem 1rem; border-top:1px solid #eef2f7; }
        .ch-ia-activity-scroll { position:relative; }
        .ch-ia-loading-overlay { position:absolute; inset:0; display:none; align-items:center; justify-content:center; padding:1rem; background:rgba(248,250,252,.58); backdrop-filter:blur(1px); z-index:2; }
        .ch-ia-loading-overlay.visible { display:flex; }
        .ch-ia-loading-card { display:inline-flex; align-items:center; gap:.6rem; border:1px solid #dbe4ef; border-radius:999px; background:#fff; color:#475569; box-shadow:0 8px 22px rgba(30,41,59,.16); padding:.62rem .95rem; font-size:.82rem; font-weight:800; }
        .ch-ia-loading-card i { color:#26344e; }
        .ch-ia-table th { font-size:.68rem; font-weight:700; }
        .ch-ia-table td { font-size:.8rem; line-height:1.32; padding:.62rem .7rem; }
        .ch-ia-table .ch-audit-user { min-width:180px; }
        .ch-ia-table .ch-audit-user strong { font-size:.78rem; font-weight:600; line-height:1.24; color:#475569; }
        .ch-ia-table .ch-audit-user small { font-size:.72rem; font-weight:500; color:#718096; }
        .ch-ia-table .ch-audit-action { font-size:.67rem; font-weight:600; padding:.18rem .48rem; }
        .ch-ia-date { color:#475569; font-weight:500; white-space:nowrap; }
        .ch-ia-module, .ch-ia-summary { color:#475569; font-weight:500; min-width:150px; }
        .ch-ia-changes { min-width:280px; max-width:440px; }
        .ch-ia-change-list { display:flex; flex-direction:column; gap:.22rem; }
        .ch-ia-change { border:0; border-left:2px solid #dbe4ef; border-radius:0; background:transparent; padding:.16rem 0 .18rem .5rem; }
        .ch-ia-change strong { color:#475569; display:inline; font-size:.76rem; font-weight:700; margin:0 .25rem 0 0; }
        .ch-ia-change span { color:#64748b; display:inline; font-size:.74rem; font-weight:500; word-break:break-word; }
        .ch-ia-change span + span::before { content:" | "; color:#cbd5e1; margin:0 .2rem; }
        .ch-ia-more { color:#718096; font-size:.74rem; font-weight:600; display:block; padding-left:.5rem; }
        .ch-ia-highlight { background:#fef08a; color:#713f12; border-radius:.18rem; padding:0 .08rem; }
        @media (max-width: 1199.98px) {
            .ch-audit-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); }
            .ch-ia-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); }
            .ch-audit-layout { grid-template-columns:1fr; }
            .ch-audit-filters { grid-template-columns:repeat(2, minmax(0, 1fr)); }
            .ch-audit-search-group { grid-column:1 / -1; }
            .ch-ia-filters { grid-template-columns:repeat(2, minmax(0, 1fr)); }
            .ch-ia-date-range, .ch-ia-filters .ch-audit-search-group { grid-column:1 / -1; }
            .ch-audit-pagination { align-items:flex-start; flex-direction:column; }
        }
        @media (max-width: 767.98px) {
            .ch-audit-head, .ch-audit-actions { flex-direction:column; align-items:stretch; }
            .ch-audit-kpis, .ch-audit-filters, .ch-ia-kpis, .ch-ia-filters, .ch-ia-date-range { grid-template-columns:1fr; }
            .ch-audit-actions .btn { width:100%; }
        }
        /* El panel puede ser estrecho aunque la ventana sea amplia (por ejemplo, con inspección abierta). */
        @container (max-width: 1050px) {
            .ch-ia-filters { grid-template-columns:repeat(2, minmax(0, 1fr)); }
            .ch-ia-date-range, .ch-ia-filters .ch-audit-search-group { grid-column:1 / -1; }
        }
    </style>

    <div class="ch-audit-head">
        <div>
            <h1 class="ch-audit-title"><i class="fa-solid fa-shield-halved"></i><span>Auditoria RR.HH.</span></h1>
            <p class="ch-audit-subtitle">Control de accesos sensibles, Google Authenticator y descargas de reportes de personal.</p>
        </div>
        <div class="ch-audit-actions">
            <button class="btn btn-label-secondary" type="button" id="chAuditRefresh">
                <i class="fa-solid fa-rotate"></i><span>Actualizar</span>
            </button>
        </div>
    </div>

    <div class="ch-audit-mode-tabs" role="tablist" aria-label="Tipo de auditoria">
        <button type="button" class="ch-audit-mode-tab active" data-audit-mode="sensible">
            <i class="fa-solid fa-shield-halved"></i><span>Datos sensibles</span>
        </button>
        <button type="button" class="ch-audit-mode-tab" data-audit-mode="interna">
            <i class="fa-solid fa-clipboard-list"></i><span>Auditoria interna</span>
        </button>
    </div>

    <div class="ch-audit-section active" id="chAuditSectionSensible">
    <div class="ch-audit-kpis">
        <div class="ch-audit-kpi ch-kpi-primary sparta-metric-card sparta-metric-card--primary"><span>Authenticator confirmados</span><strong class="sparta-metric-counter" id="chAuditKpiTotp" aria-live="polite">0</strong></div>
        <div class="ch-audit-kpi ch-kpi-info sparta-metric-card sparta-metric-card--info"><span>Permiso documentos</span><strong class="sparta-metric-counter" id="chAuditKpiDocs" aria-live="polite">0</strong></div>
        <div class="ch-audit-kpi ch-kpi-warning sparta-metric-card sparta-metric-card--warning"><span>Permiso salarios</span><strong class="sparta-metric-counter" id="chAuditKpiSalary" aria-live="polite">0</strong></div>
        <div class="ch-audit-kpi ch-kpi-danger sparta-metric-card sparta-metric-card--danger"><span>Intentos denegados</span><strong class="sparta-metric-counter" id="chAuditKpiDenied" aria-live="polite">0</strong></div>
        <div class="ch-audit-kpi ch-kpi-success sparta-metric-card sparta-metric-card--success"><span>Eventos auditados</span><strong class="sparta-metric-counter" id="chAuditKpiEvents" aria-live="polite">0</strong></div>
    </div>

    <div class="ch-audit-layout">
        <section class="ch-audit-panel">
            <div class="ch-audit-panel-head">
                <h2 class="ch-audit-panel-title"><i class="fa-solid fa-users-gear"></i><span>Permisos criticos</span></h2>
                <div class="ch-audit-tabs" id="chAuditPermissionTabs">
                    <button class="ch-audit-tab active" type="button" data-perm="documentos_sensibles">Documentos</button>
                    <button class="ch-audit-tab" type="button" data-perm="salarios">Salarios</button>
                    <button class="ch-audit-tab" type="button" data-perm="reset_totp">Reset TOTP</button>
                    <button class="ch-audit-tab" type="button" data-perm="auditoria">Auditoria</button>
                </div>
            </div>
            <div class="ch-audit-scroll">
                <table class="ch-audit-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Puesto</th>
                            <th>Departamento</th>
                            <th>Estatus</th>
                        </tr>
                    </thead>
                    <tbody id="chAuditPermissionsBody">
                        <tr><td colspan="4" class="ch-audit-empty">Cargando permisos...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ch-audit-panel">
            <div class="ch-audit-panel-head">
                <h2 class="ch-audit-panel-title"><i class="fa-solid fa-mobile-screen-button"></i><span>Google Authenticator</span></h2>
            </div>
            <div class="ch-audit-scroll">
                <table class="ch-audit-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Estado</th>
                            <th>Ultimo uso</th>
                            <?php if ($puedeResetearTotpDocumentosSensiblesRrhh): ?>
                            <th>Acciones</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="chAuditTotpBody">
                        <tr><td colspan="<?php echo $puedeResetearTotpDocumentosSensiblesRrhh ? 4 : 3; ?>" class="ch-audit-empty">Cargando autenticadores...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="ch-audit-panel">
        <div class="ch-audit-panel-head">
            <h2 class="ch-audit-panel-title"><img class="ch-audit-panel-title-image" src="/assets/img/caphum/bitacora_sensible_alerta_64.webp" alt="" aria-hidden="true"><span>Bitacora sensible</span></h2>
            <div class="ch-audit-filters">
                <label class="ch-audit-page-size">Mostrar <select class="form-select form-select-sm" id="chAuditPageSize" aria-label="Registros por página"><option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option></select></label>
                <select class="form-select form-select-sm" id="chAuditFilterTipo">
                    <option value="todos">Todos los tipos</option>
                    <option value="documentos">Documentos</option>
                    <option value="salarios">Salarios</option>
                </select>
                <select class="form-select form-select-sm" id="chAuditFilterResultado">
                    <option value="todos">Todos los resultados</option>
                    <option value="autorizado">Autorizado</option>
                    <option value="denegado">Denegado</option>
                </select>
                <select class="form-select form-select-sm" id="chAuditFilterDocumento">
                    <option value="todos">Todos los documentos y recursos</option>
                </select>
                <div class="input-group input-group-sm ch-audit-search-group">
                    <input class="form-control" id="chAuditSearch" type="search" placeholder="Buscar usuario, persona, acción o detalle">
                </div>
            </div>
        </div>
        <div class="ch-audit-activity-scroll">
            <table class="ch-audit-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Usuario</th>
                        <th>Persona</th>
                        <th>Documento</th>
                        <th>Accion</th>
                        <th>Resultado</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody id="chAuditEventsBody">
                    <tr><td colspan="8" class="ch-audit-empty"><img class="spinner-escudo" src="/assets/img/spinner-escudo-espartano.webp" alt="Cargando" role="status"></td></tr>
                </tbody>
            </table>
            <div class="ch-audit-loading-overlay" id="chAuditEventsLoading" role="status" aria-live="polite" aria-label="Cargando eventos sensibles">
                <img class="spinner-escudo" src="/assets/img/spinner-escudo-espartano.webp" alt="Cargando" role="status">
            </div>
        </div>
        <div class="ch-audit-pagination" id="chAuditPagination">
            <div class="ch-audit-events-meta dataTables_info border-0 p-0" id="chAuditEventsMeta"></div>
            <nav class="dataTables_paginate paging_simple_numbers" aria-label="Paginación de bitácora sensible"><ul class="pagination ch-audit-pages" id="chAuditPages"></ul></nav>
        </div>
    </section>
    </div>

    <div class="ch-audit-section" id="chAuditSectionInterna">
        <div class="ch-ia-kpis">
            <div class="ch-ia-kpi ch-kpi-primary sparta-metric-card sparta-metric-card--primary"><span>Eventos auditados</span><strong class="sparta-metric-counter" id="chIaTotal" aria-live="polite">0</strong></div>
            <div class="ch-ia-kpi ch-kpi-info sparta-metric-card sparta-metric-card--info"><span>Personas</span><strong class="sparta-metric-counter" id="chIaPersonas" aria-live="polite">0</strong></div>
            <div class="ch-ia-kpi ch-kpi-success sparta-metric-card sparta-metric-card--success"><span>Candidatos</span><strong class="sparta-metric-counter" id="chIaCandidatos" aria-live="polite">0</strong></div>
            <div class="ch-ia-kpi ch-kpi-warning sparta-metric-card sparta-metric-card--warning"><span>Permisos</span><strong class="sparta-metric-counter" id="chIaPermisos" aria-live="polite">0</strong></div>
            <div class="ch-ia-kpi ch-kpi-secondary sparta-metric-card"><span>Ultimas 24h</span><strong class="sparta-metric-counter" id="chIa24h" aria-live="polite">0</strong></div>
        </div>

        <section class="ch-audit-panel">
            <div class="ch-audit-panel-head">
                <h2 class="ch-audit-panel-title"><img class="ch-audit-panel-title-image" src="/assets/img/caphum/bitacora_interna_candado_64.webp" alt="" aria-hidden="true"><span>Bitacora interna</span></h2>
                <div class="ch-ia-filters">
                    <label class="ch-audit-page-size">Mostrar <select class="form-select form-select-sm" id="chIaPageSize" aria-label="Registros por página"><option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option></select></label>
                    <select class="form-select form-select-sm" id="chIaTipo">
                        <option value="todos">Todas las entidades</option>
                        <option value="persona">Personas / usuarios</option>
                        <option value="candidato">Candidatos</option>
                        <option value="permisos">Permisos</option>
                        <option value="general">General</option>
                    </select>
                    <select class="form-select form-select-sm" id="chIaAccion">
                        <option value="todos">Todas las acciones</option>
                    </select>
                    <div class="ch-ia-date-range">
                        <div class="ch-ia-date-picker"><input id="chIaFechaDesde" type="date" aria-label="Fecha inicial" tabindex="-1"><button class="ch-ia-date-trigger" type="button" id="chIaFechaDesdeTrigger" aria-label="Seleccionar fecha inicial"><span>Fecha desde</span><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></button></div>
                        <div class="ch-ia-date-picker"><input id="chIaFechaHasta" type="date" aria-label="Fecha final" tabindex="-1"><button class="ch-ia-date-trigger" type="button" id="chIaFechaHastaTrigger" aria-label="Seleccionar fecha final"><span>Fecha hasta</span><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></button></div>
                    </div>
                    <div class="input-group input-group-sm ch-audit-search-group">
                        <input class="form-control" id="chIaBuscar" type="search" placeholder="Buscar usuario, persona, candidato o acción">
                    </div>
                </div>
            </div>
            <div class="ch-audit-activity-scroll ch-ia-activity-scroll">
                <table class="ch-audit-table ch-ia-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Usuario</th>
                            <th>Modulo</th>
                            <th>Entidad</th>
                            <th>Accion</th>
                            <th>Resumen</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody id="chIaBody">
                        <tr><td colspan="7" class="ch-audit-empty"><img class="spinner-escudo" src="/assets/img/spinner-escudo-espartano.webp" alt="Cargando" role="status"></td></tr>
                    </tbody>
                </table>
                <div class="ch-ia-loading-overlay" id="chIaLoading" role="status" aria-live="polite" aria-label="Buscando movimientos internos">
                    <img class="spinner-escudo" src="/assets/img/spinner-escudo-espartano.webp" alt="Cargando" role="status">
                </div>
            </div>
            <div class="ch-audit-pagination" id="chIaPagination">
                <div class="ch-ia-results dataTables_info p-0 border-0" id="chIaResults">Mostrando 0 a 0 de 0 registros.</div>
                <nav class="dataTables_paginate paging_simple_numbers" aria-label="Paginación de bitácora interna"><ul class="pagination ch-audit-pages" id="chIaPages"></ul></nav>
            </div>
        </section>
    </div>
</div>

<div class="modal fade" id="chSensitiveDetailModal" tabindex="-1" aria-labelledby="chSensitiveDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title fw-bold" id="chSensitiveDetailTitle">Detalle de bitácora sensible</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body" id="chSensitiveDetailBody"></div>
    </div></div>
</div>

<div class="modal fade" id="chIaDetailModal" tabindex="-1" aria-labelledby="chIaDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title fw-bold" id="chIaDetailTitle">Detalle de auditoría interna</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body" id="chIaDetailBody"><div class="text-center text-muted py-4"><i class="fa-solid fa-spinner fa-spin me-2"></i>Cargando detalle...</div></div>
    </div></div>
</div>

<script>
(() => {
    const state = {
        data: null,
        permisoActivo: 'documentos_sensibles',
        filtros: { tipo: 'todos', resultado: 'todos', documento: 'todos', q: '' },
        eventos: [],
        paginacionEventos: {},
        consultaHistorialSensible: false,
    };
    let sensitiveAuditRequestId = 0;
    let sensitiveSearchDebounce = null;
    const puedeResetearTotp = <?php echo $puedeResetearTotpDocumentosSensiblesRrhh ? 'true' : 'false'; ?>;

    const $ = (selector) => document.querySelector(selector);
    const paginationButtons = (paginaActual, totalPaginas) => {
        const actual = Math.max(1, Number(paginaActual) || 1);
        const total = Math.max(1, Number(totalPaginas) || 1);
        const item = (pagina, label, disabled = false, active = false, extra = '') => {
            const classes = ['paginate_button', 'page-item'];
            if (extra) classes.push(extra);
            if (disabled) classes.push('disabled');
            if (active) classes.push('active');
            const attrs = disabled ? 'tabindex="-1" aria-disabled="true"' : `href="#" data-ch-page="${pagina}"`;
            return `<li class="${classes.join(' ')}"><a class="page-link" ${attrs}>${label}</a></li>`;
        };
        const pages = new Set([1, total, actual - 2, actual - 1, actual, actual + 1, actual + 2]);
        const ordered = [...pages].filter((page) => page >= 1 && page <= total).sort((a, b) => a - b);
        let html = item(1, '&laquo;', actual === 1, false, 'first') + item(actual - 1, '&lsaquo;', actual === 1, false, 'previous');
        let previous = 0;
        ordered.forEach((page) => {
            if (previous && page - previous > 1) html += '<li class="paginate_button page-item disabled"><span class="page-link">&hellip;</span></li>';
            html += item(page, String(page), false, page === actual);
            previous = page;
        });
        return html + item(actual + 1, '&rsaquo;', actual === total, false, 'next') + item(total, '&raquo;', actual === total, false, 'last');
    };
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    }[char]));
    const textOrDash = (value) => {
        const text = String(value ?? '').trim();
        return text === '' ? '-' : escapeHtml(text);
    };
    // Nunca exponer avisos HTML/PHP ni errores de parseo al usuario dentro de la tabla.
    const readJsonResponse = async (response, fallbackMessage) => {
        const raw = await response.text();
        try {
            return JSON.parse(raw);
        } catch (_) {
            throw new Error(fallbackMessage);
        }
    };
    const normalizeAuditText = (value) => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es-MX');
    const sensitiveSearchTerms = () => normalizeAuditText(state.filtros.q).trim().split(/\s+/).filter(Boolean);
    const highlightSensitive = (value) => {
        const raw = String(value ?? '').trim();
        const terms = sensitiveSearchTerms();
        if (!raw) return '-';
        if (!terms.length) return escapeHtml(raw);
        const tokens = raw.split(/(\s+)/);
        return tokens.map((token) => terms.includes(normalizeAuditText(token)) ? `<mark class="ch-audit-highlight">${escapeHtml(token)}</mark>` : escapeHtml(token)).join('');
    };
    const badge = (label, type) => `<span class="ch-audit-badge ${type}">${escapeHtml(label)}</span>`;
    const resultBadge = (resultado) => {
        const value = String(resultado ?? '').toLowerCase();
        if (value === 'autorizado' || value === 'ok') return badge(resultado || 'autorizado', 'ok');
        if (value === 'denegado') return badge(resultado, 'danger');
        return badge(resultado || 'desconocido', 'neutral');
    };
    const actionMeta = (accion, tipo) => {
        const value = String(accion || '').toLowerCase();
        const map = {
            ver: ['Visualizo', 'view', 'fa-eye'],
            descargar: ['Descargo', 'download', 'fa-download'],
            eliminar: ['Elimino', 'delete', 'fa-trash'],
            subir: ['Subio', 'upload', 'fa-upload'],
            importar: ['Importo', 'upload', 'fa-file-import'],
            guardar: ['Guardo', 'upload', 'fa-floppy-disk'],
            leer: ['Consulto', 'view', 'fa-eye'],
            totp: ['Valido TOTP', 'auth', 'fa-key'],
            totp_setup: ['Configuro TOTP', 'auth', 'fa-qrcode'],
            totp_confirmar: ['Confirmo TOTP', 'auth', 'fa-check-double'],
            totp_estado: ['Reviso TOTP', 'auth', 'fa-mobile-screen-button'],
            totp_setup_muestra_expedientes: ['Configuro TOTP ZIP', 'auth', 'fa-qrcode'],
            totp_confirmar_muestra_expedientes: ['Confirmo TOTP ZIP', 'auth', 'fa-check-double'],
            autorizacion_muestra_expedientes: ['Autorizo ZIP', 'auth', 'fa-shield-halved'],
            descarga_muestra_expedientes_zip: ['Descargo ZIP', 'download', 'fa-file-zipper'],
            reset_totp: ['Reinicio TOTP', 'auth', 'fa-rotate-left'],
            fad_solicitar_datos: ['Solicito FAD', 'view', 'fa-file-signature'],
            fad_previsualizar: ['Previsualizo FAD', 'view', 'fa-file-pdf'],
            fad_totp_solicitado: ['Solicito autorizacion FAD', 'auth', 'fa-key'],
            fad_totp: ['Valido FAD con TOTP', 'auth', 'fa-shield-halved'],
            fad_enviar: ['Envio a FAD', 'upload', 'fa-paper-plane'],
            fad_enviar_manual: ['Envio PDF a FAD', 'upload', 'fa-paper-plane'],
            fad_vincular: ['Vinculo solicitud FAD', 'upload', 'fa-link'],
            generar_token: [tipo === 'documentos' ? 'Autorizo acceso' : 'Autorizo', 'auth', 'fa-shield-halved'],
        };
        return map[value] || [accion || 'Evento', 'neutral', 'fa-circle-info'];
    };
    const actionBadge = (accion, tipo) => {
        const [label, css, icon] = actionMeta(accion, tipo);
        return `<span class="ch-audit-action ${css}"><i class="fa-solid ${icon}"></i>${escapeHtml(label)}</span>`;
    };
    const documentCell = (row) => {
        const accion = String(row.accion || '').toLowerCase();
        if (accion.startsWith('fad_totp') || [
            'reset_totp',
            'totp',
            'totp_setup',
            'totp_confirmar',
            'totp_estado',
            'totp_setup_muestra_expedientes',
            'totp_confirmar_muestra_expedientes'
        ].includes(accion)) {
            return `
                <td class="ch-audit-document">
                    <strong>Google Authenticator</strong>
                    <small><span class="ch-audit-doc-note protected"><i class="fa-solid fa-mobile-screen-button"></i>Segundo paso</span></small>
                </td>
            `;
        }
        if (row.tipo === 'salarios') {
            return `
                <td class="ch-audit-document">
                    <strong>Salario protegido</strong>
                    <small><span class="ch-audit-doc-note salary"><i class="fa-solid fa-lock"></i>Campo cifrado</span></small>
                </td>
            `;
        }
        const documento = String(row.documento_nombre || row.recurso || '').trim();
        const idDocumento = String(row.id_documento || '').trim();
        const archivo = String(row.archivo || '').trim();
        const esFad = accion.startsWith('fad_');
        const protegido = ['28', '29', '31', '37', '38'].includes(idDocumento)
            || archivo.toLowerCase().endsWith('.fad')
            || accion.includes('muestra_expedientes');
        const nota = esFad
            ? '<span class="ch-audit-doc-note protected"><i class="fa-solid fa-file-signature"></i>Operacion FAD controlada</span>'
            : protegido
            ? '<span class="ch-audit-doc-note protected"><i class="fa-solid fa-lock"></i>Documento protegido</span>'
            : '<span class="ch-audit-doc-note regular"><i class="fa-solid fa-file-lines"></i>Registro documental</span>';
        return `
            <td class="ch-audit-document">
                <strong>${textOrDash(documento)}</strong>
                <small>${nota}</small>
            </td>
        `;
    };
    const sensitiveDetailContent = (row) => {
        const rawDetail = String(row.detalle ?? '').trim();
        let detailHtml = textOrDash(rawDetail);
        if (rawDetail && (rawDetail.startsWith('{') || rawDetail.startsWith('['))) {
            try {
                const data = JSON.parse(rawDetail);
                const entries = Array.isArray(data) ? data.map((value, index) => [index + 1, value]) : Object.entries(data || {});
                detailHtml = entries.length ? `<div class="list-group list-group-flush">${entries.map(([key, value]) => `<div class="list-group-item px-0"><strong>${escapeHtml(String(key).replaceAll('_', ' '))}</strong><div>${textOrDash(typeof value === 'object' ? JSON.stringify(value) : value)}</div></div>`).join('')}</div>` : '-';
            } catch (_) { /* Se muestra el texto original si no es JSON válido. */ }
        }
        return `<div class="row g-3 small">
            <div class="col-md-6"><strong>Fecha</strong><div>${textOrDash(row.fecha_hora)}</div></div>
            <div class="col-md-6"><strong>Tipo</strong><div>${textOrDash(row.tipo === 'salarios' ? 'Salarios' : 'Documentos')}</div></div>
            <div class="col-md-6"><strong>Usuario</strong><div>${textOrDash(row.usuario_nombre)}</div><div class="text-muted">ID ${textOrDash(row.id_usuario)}</div></div>
            <div class="col-md-6"><strong>Persona</strong><div>${textOrDash(row.persona_nombre)}</div><div class="text-muted">ID ${textOrDash(row.id_persona)}</div></div>
            <div class="col-md-6"><strong>Documento / recurso</strong><div>${textOrDash(row.documento_nombre || row.recurso)}</div></div>
            <div class="col-md-6"><strong>Acción y resultado</strong><div>${textOrDash(row.accion)} · ${textOrDash(row.resultado)}</div></div>
            <div class="col-md-6"><strong>Archivo</strong><div>${textOrDash(row.archivo)}</div></div>
            <div class="col-md-6"><strong>Dirección IP</strong><div>${textOrDash(row.ip)}</div></div>
        </div><hr><h6 class="fw-bold">Detalle registrado</h6><div class="small">${detailHtml}</div>`;
    };

    function setLoading(isLoading) {
        const btn = $('#chAuditRefresh');
        if (!btn) return;
        btn.disabled = isLoading;
        btn.innerHTML = isLoading
            ? '<i class="fa-solid fa-spinner fa-spin"></i><span>Cargando</span>'
            : '<i class="fa-solid fa-rotate"></i><span>Actualizar</span>';
    }

    const setSensitiveEventsLoading = (isLoading) => {
        $('#chAuditEventsLoading')?.classList.toggle('visible', isLoading);
    };

    // Misma sensación de conteo progresivo usada en los indicadores de Bajas.
    const animateAuditCounter = (selector, target, suffix = '') => {
        const el = $(selector);
        if (!el) return;
        if (window.SpartaMetricCounter?.animate) {
            window.SpartaMetricCounter.animate(el, target, { suffix });
            return;
        }
        const value = Math.max(0, Number(target) || 0);
        const previous = Number(el.dataset.counterValue || 0);
        const version = String((Number(el.dataset.counterVersion || 0) + 1));
        el.dataset.counterValue = String(value);
        el.dataset.counterVersion = version;
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            el.textContent = `${value}${suffix}`;
            return;
        }
        const startedAt = performance.now();
        const duration = 600;
        const ease = (progress) => progress < .5 ? 2 * progress * progress : -1 + (4 - 2 * progress) * progress;
        const tick = (now) => {
            if (el.dataset.counterVersion !== version) return;
            const progress = Math.min((now - startedAt) / duration, 1);
            el.textContent = `${Math.round(previous + (value - previous) * ease(progress))}${suffix}`;
            if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };

    function renderKpis() {
        const totales = state.data?.totales || {};
        const denegados = Number(totales.denegados_documentos || 0) + Number(totales.denegados_salarios || 0);
        const eventos = Number(totales.eventos_documentos || 0) + Number(totales.eventos_salarios || 0);
        animateAuditCounter('#chAuditKpiTotp', totales.totp_confirmados, `/${Number(totales.totp_configurados || 0)}`);
        animateAuditCounter('#chAuditKpiDocs', totales.usuarios_documentos);
        animateAuditCounter('#chAuditKpiSalary', totales.usuarios_salarios);
        animateAuditCounter('#chAuditKpiDenied', denegados);
        animateAuditCounter('#chAuditKpiEvents', eventos);
    }

    function renderPermissions() {
        const tbody = $('#chAuditPermissionsBody');
        const rows = state.data?.usuarios_con_permiso?.[state.permisoActivo] || [];
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="ch-audit-empty">Sin usuarios con este permiso.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map((row) => `
            <tr>
                <td class="ch-audit-user">
                    <strong>${textOrDash(row.nombre)}</strong>
                    <small>#${textOrDash(row.numero_empleado)} &middot; ${textOrDash(row.user_name || row.correo)}</small>
                </td>
                <td>${textOrDash(row.puesto)}</td>
                <td>${textOrDash(row.departamento)}</td>
                <td>${badge(row.estatus || 'Activo', String(row.estatus || '').toLowerCase() === 'baja' ? 'danger' : 'ok')}</td>
            </tr>
        `).join('');
    }

    function renderTotp() {
        const tbody = $('#chAuditTotpBody');
        const rows = state.data?.autenticadores || [];
        const colspan = puedeResetearTotp ? 4 : 3;
        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="${colspan}" class="ch-audit-empty">Nadie ha configurado Google Authenticator.</td></tr>`;
            return;
        }
        tbody.innerHTML = rows.map((row) => {
            const confirmado = Number(row.confirmado || 0) === 1;
            const idPersona = Number(row.persona_id || row.id_persona || 0);
            const acciones = puedeResetearTotp
                ? `<td>
                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold" data-ch-audit-reset-totp="${idPersona}" data-ch-audit-reset-name="${escapeHtml(row.nombre || '')}" title="Reiniciar Google Authenticator">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reiniciar
                    </button>
                </td>`
                : '';
            return `
                <tr>
                    <td class="ch-audit-user">
                        <strong>${textOrDash(row.nombre)}</strong>
                        <small>#${textOrDash(row.numero_empleado)} &middot; ${textOrDash(row.user_name || row.correo)}</small>
                    </td>
                    <td>${badge(confirmado ? 'Confirmado' : 'Pendiente', confirmado ? 'ok' : 'warn')}</td>
                    <td>${textOrDash(row.ultimo_uso_en || row.actualizado_en)}</td>
                    ${acciones}
                </tr>
            `;
        }).join('');
    }

    function renderEvents() {
        const tbody = $('#chAuditEventsBody');
        const terms = sensitiveSearchTerms();
        let rows = state.eventos || [];
        rows = rows.filter((row) => {
            const tipoOk = state.filtros.tipo === 'todos' || row.tipo === state.filtros.tipo;
            const resultado = String(row.resultado || '').toLowerCase();
            const resultadoOk = state.filtros.resultado === 'todos' || resultado === state.filtros.resultado;
            const textoBusqueda = [
                row.usuario_nombre,
                row.persona_nombre,
                row.documento_nombre,
                row.id_documento,
                row.id_documento_carga,
                row.recurso,
                row.archivo,
                row.accion,
                row.resultado,
                row.detalle,
                row.ip,
            ].map(normalizeAuditText).join(' ');
            const hayBusqueda = !terms.length || terms.every((term) => textoBusqueda.includes(term));
            return tipoOk && resultadoOk && hayBusqueda;
        });
        // Dentro de la página cargada, primero se muestran las coincidencias directas de usuario.
        if (terms.length) {
            rows = rows.map((row, index) => {
                const coincide = (values) => terms.every((term) => values.map(normalizeAuditText).join(' ').includes(term));
                const prioridad = coincide([row.usuario_nombre]) ? 0
                    : coincide([row.persona_nombre]) ? 1
                    : coincide([row.documento_nombre, row.recurso]) ? 2
                    : coincide([row.accion, row.resultado]) ? 3 : 4;
                return { row, index, prioridad };
            }).sort((a, b) => a.prioridad - b.prioridad || a.index - b.index).map(({ row }) => row);
        }
        const totalCoincidencias = rows.length;
        const visibles = rows;
        const busquedaHistoricaPendiente = terms.length > 0 && state.paginacionEventos?.firma !== sensitiveFilterSignature();
        if (!visibles.length && busquedaHistoricaPendiente) {
            // Conserva las filas actuales mientras se localiza el usuario fuera de esta página.
            $('#chAuditEventsMeta').textContent = 'Buscando coincidencias en todo el historial...';
            return;
        }
        $('#chAuditEventsMeta').textContent = totalCoincidencias
            ? `${state.consultaHistorialSensible ? 'Resultados en todo el historial. ' : ''}Mostrando ${visibles.length} eventos cargados.`
            : 'Sin eventos con los filtros actuales.';
        renderSensitivePagination();
        if (!visibles.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="ch-audit-empty">No hay eventos con esos filtros.</td></tr>';
            return;
        }
        tbody.innerHTML = visibles.map((row) => `
            <tr>
                <td>${highlightSensitive(row.fecha_hora)}</td>
                <td>${badge(row.tipo === 'salarios' ? 'Salarios' : 'Documentos', row.tipo === 'salarios' ? 'warn' : 'neutral')}</td>
                <td class="ch-audit-user">
                    <strong>${highlightSensitive(row.usuario_nombre)}</strong>
                    <small>ID ${textOrDash(row.id_usuario)}${row.ip ? ` &middot; ${textOrDash(row.ip)}` : ''}</small>
                </td>
                <td class="ch-audit-user">
                    <strong>${highlightSensitive(row.persona_nombre)}</strong>
                    <small>ID ${textOrDash(row.id_persona)}</small>
                </td>
                ${documentCell(row)}
                <td>${actionBadge(row.accion, row.tipo)}</td>
                <td>${resultBadge(row.resultado)}</td>
                <td><button type="button" class="btn btn-sm ch-audit-detail-btn fw-bold" data-ch-sensitive-detail="${Number(row.id || 0)}" data-ch-sensitive-type="${escapeHtml(row.tipo)}"><i class="fa-solid fa-eye me-1"></i>Ver detalle</button></td>
            </tr>
        `).join('');
    }

    function renderAll() {
        renderKpis();
        renderPermissions();
        renderTotp();
        renderEvents();
    }

    const internalState = { eventos: [], acciones: [], cargado: false, paginacion: {}, consultaHistorial: false, detalles: new Map(), detallesPendientes: new Map() };
    let internalAuditRequestId = 0;
    let internalSearchDebounce = null;
    const shortValue = (value) => {
        if (value === null || typeof value === 'undefined') return '-';
        if (Array.isArray(value)) return value.join(', ');
        if (typeof value === 'object') return JSON.stringify(value);
        const text = String(value);
        return text.length > 120 ? text.slice(0, 117) + '...' : text;
    };
    const internalTerms = () => String($('#chIaBuscar')?.value || '').trim().toLocaleLowerCase('es-MX').split(/\s+/).filter(Boolean);
    const highlightInternal = (value) => {
        const raw = String(value ?? '').trim();
        const terms = internalTerms();
        if (!raw) return '-';
        if (!terms.length) return escapeHtml(raw);
        const expression = new RegExp(`(${terms.map((term) => term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|')})`, 'giu');
        return raw.split(expression).map((part) => terms.includes(part.toLocaleLowerCase('es-MX')) ? `<mark class="ch-ia-highlight">${escapeHtml(part)}</mark>` : escapeHtml(part)).join('');
    };
    const prettyName = (value) => {
        const text = String(value ?? '').trim();
        if (!text) return '-';
        if (/[a-záéíóúñü]/.test(text)) return text;
        return text.toLocaleLowerCase('es-MX').replace(/(^|[\s.'-])([a-záéíóúñü])/g, (match, sep, char) => (
            sep + char.toLocaleUpperCase('es-MX')
        ));
    };
    const internalTipoBadge = (tipo) => {
        const value = String(tipo || 'general').toLowerCase();
        const labels = { persona: 'Persona', candidato: 'Candidato', permisos: 'Permisos', general: 'General' };
        const icons = { persona: 'fa-user', candidato: 'fa-user-plus', permisos: 'fa-key', general: 'fa-circle-info' };
        const cssMap = { persona: 'view', candidato: 'upload', permisos: 'auth', general: 'neutral' };
        return `<span class="ch-audit-action ${cssMap[value] || 'neutral'}"><i class="fa-solid ${icons[value] || icons.general}"></i>${escapeHtml(labels[value] || value)}</span>`;
    };
    const internalAccionLabel = (accion) => String(accion || 'evento').replaceAll('_', ' ');
    const renderInternalCambios = (row) => {
        const cambios = row.cambios && typeof row.cambios === 'object' ? row.cambios : {};
        const detalle = row.detalle && typeof row.detalle === 'object' ? row.detalle : {};
        const keysCambios = Object.keys(cambios);
        const keysDetalle = Object.keys(detalle);
        if (!keysCambios.length && !keysDetalle.length) {
            return '<span class="ch-audit-empty d-block p-0 text-start">Sin detalle registrado.</span>';
        }
        const cambiosHtml = keysCambios.slice(0, 4).map((key) => {
            const c = cambios[key] || {};
            return `<div class="ch-ia-change">
                <strong>${escapeHtml(key)}</strong>
                <span>Antes: ${textOrDash(shortValue(c.antes))}</span>
                <span>Despues: ${textOrDash(shortValue(c.despues))}</span>
            </div>`;
        }).join('');
        const detalleHtml = keysDetalle.slice(0, 4).map((key) => `
            <div class="ch-ia-change">
                <strong>${escapeHtml(key.replaceAll('_', ' '))}</strong>
                <span>${textOrDash(shortValue(detalle[key]))}</span>
            </div>
        `).join('');
        const restantes = Math.max(0, keysCambios.length - 4) + Math.max(0, keysDetalle.length - 4);
        const more = restantes > 0 ? `<span class="ch-ia-more">+${restantes} detalle(s) mas.</span>` : '';
        return `<div class="ch-ia-change-list">${cambiosHtml}${detalleHtml}${more}</div>`;
    };
    const renderInternalRows = () => {
        const tbody = $('#chIaBody');
        const tipo = $('#chIaTipo')?.value || 'todos';
        const accion = $('#chIaAccion')?.value || 'todos';
        const fechaDesde = $('#chIaFechaDesde')?.value || '';
        const fechaHasta = $('#chIaFechaHasta')?.value || '';
        const textoBusqueda = String($('#chIaBuscar')?.value || '').trim();
        const terminos = textoBusqueda
            .toLocaleLowerCase('es-MX').split(/\s+/).filter(Boolean);
        const rows = (internalState.eventos || []).filter((row) => {
            if (tipo !== 'todos' && row.entidad_tipo !== tipo) return false;
            if (accion !== 'todos' && row.accion !== accion) return false;
            const fecha = String(row.fecha_hora || '').slice(0, 10);
            if (fechaDesde && fecha < fechaDesde) return false;
            if (fechaHasta && fecha > fechaHasta) return false;
            if (!terminos.length) return true;
            const texto = [
                row.usuario_nombre,
                row.entidad_nombre,
                row.resumen,
                row.accion,
                row.modulo,
                row.id_usuario,
                row.entidad_id,
            ].join(' ').toLocaleLowerCase('es-MX');
            return terminos.every((termino) => texto.includes(termino));
        }).map((row, index) => {
            const coincideEn = (values) => terminos.every((termino) => values.join(' ').toLocaleLowerCase('es-MX').includes(termino));
            const prioridad = !terminos.length ? 0
                : coincideEn([row.usuario_nombre]) ? 0
                : coincideEn([row.entidad_nombre]) ? 1
                : coincideEn([row.resumen]) ? 2
                : coincideEn([row.accion]) ? 3
                : coincideEn([row.modulo]) ? 4 : 5;
            return { row, index, prioridad };
        }).sort((a, b) => a.prioridad - b.prioridad || a.index - b.index).map(({ row }) => row);
        if (!tbody) return;
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="ch-audit-empty">Sin movimientos internos con esos filtros.</td></tr>';
            renderInternalResults(0);
            return;
        }
        renderInternalResults(rows.length);
        tbody.innerHTML = rows.map((row) => `
            <tr>
                <td class="ch-ia-date">${textOrDash(row.fecha_hora)}</td>
                <td class="ch-audit-user">
                    <strong>${highlightInternal(prettyName(row.usuario_nombre || ('Usuario #' + (row.id_usuario || ''))))}</strong>
                    <small>ID ${textOrDash(row.id_usuario)}${row.ip ? ` &middot; ${textOrDash(row.ip)}` : ''}</small>
                </td>
                <td class="ch-ia-module">${highlightInternal(row.modulo)}</td>
                <td class="ch-audit-user">
                    ${internalTipoBadge(row.entidad_tipo)}
                    <strong>${highlightInternal(prettyName(row.entidad_nombre || ('#' + (row.entidad_id || ''))))}</strong>
                    <small>ID ${textOrDash(row.entidad_id)}</small>
                </td>
                <td>${actionBadge(row.accion || 'evento', 'documentos')}</td>
                <td class="ch-ia-summary">${highlightInternal(row.resumen)}</td>
                <td class="ch-ia-changes"><button type="button" class="btn btn-sm ch-audit-detail-btn fw-bold" data-ch-ia-detail="${Number(row.id || 0)}"><i class="fa-solid fa-eye me-1"></i>Ver detalle</button></td>
            </tr>
        `).join('');
    };
    const setInternalLoading = (isLoading) => {
        $('#chIaLoading')?.classList.toggle('visible', isLoading);
    };
    const renderInternalResults = (visibles) => {
        const total = Number(internalState.paginacion?.total_resultados || internalState.eventos.length || 0);
        const pagina = Number(internalState.paginacion?.pagina || 1);
        const limite = Number(internalState.paginacion?.limite || visibles || 10);
        const inicio = total ? ((pagina - 1) * limite) + 1 : 0;
        const fin = total ? Math.min(pagina * limite, total) : 0;
        const texto = total ? `Mostrando ${inicio} a ${fin} de ${total} registros.` : 'Sin registros con los filtros actuales.';
        $('#chIaResults').textContent = texto;
        renderInternalPagination();
    };
    function renderSensitivePagination() {
        const paginacion = state.paginacionEventos || {};
        const limite = Number(paginacion.limite || $('#chAuditPageSize')?.value || 10);
        const pagina = Number(paginacion.pagina || 1);
        const total = Number(paginacion.total_resultados || 0);
        const totalPaginas = Number(paginacion.total_paginas || 1);
        const select = $('#chAuditPageSize');
        if (select) select.value = String(limite);
        $('#chAuditPages').innerHTML = paginationButtons(pagina, totalPaginas);
        $('#chAuditPagination').hidden = false;
        if (total || !state.eventos.length) {
            const inicio = total ? ((pagina - 1) * limite) + 1 : 0;
            const fin = total ? Math.min(pagina * limite, total) : 0;
            $('#chAuditEventsMeta').textContent = total ? `Mostrando ${inicio} a ${fin} de ${total} registros.` : 'Sin eventos con los filtros actuales.';
        }
    }
    function renderInternalPagination() {
        const paginacion = internalState.paginacion || {};
        const limite = Number(paginacion.limite || $('#chIaPageSize')?.value || 10);
        const pagina = Number(paginacion.pagina || 1);
        const totalPaginas = Number(paginacion.total_paginas || 1);
        const select = $('#chIaPageSize');
        if (select) select.value = String(limite);
        $('#chIaPages').innerHTML = paginationButtons(pagina, totalPaginas);
        $('#chIaPagination').hidden = false;
    }
    const renderInternalActions = () => {
        const select = $('#chIaAccion');
        if (!select) return;
        const current = select.value || 'todos';
        const options = ['<option value="todos">Todas las acciones</option>'];
        (internalState.acciones || []).forEach((row) => {
            const accion = String(row.accion || '').trim();
            if (!accion) return;
            options.push(`<option value="${escapeHtml(accion)}">${escapeHtml(internalAccionLabel(accion))} (${Number(row.total || 0)})</option>`);
        });
        select.innerHTML = options.join('');
        select.value = Array.from(select.options).some((o) => o.value === current) ? current : 'todos';
    };
    const renderInternalKpis = (totales) => {
        animateAuditCounter('#chIaTotal', totales?.total);
        animateAuditCounter('#chIaPersonas', totales?.personas);
        animateAuditCounter('#chIaCandidatos', totales?.candidatos);
        animateAuditCounter('#chIaPermisos', totales?.permisos);
        animateAuditCounter('#chIa24h', totales?.ultimas_24h);
    };

    async function loadInternalAudit({ pagina = 1, historial = false } = {}) {
        const requestId = ++internalAuditRequestId;
        setLoading(true);
        setInternalLoading(true);
        const qs = new URLSearchParams({ limite: $('#chIaPageSize')?.value || '10', pagina: String(Math.max(1, Number(pagina) || 1)) });
        qs.set('incluir_totales', '0');
        if (historial) {
            qs.set('q', $('#chIaBuscar')?.value || '');
            qs.set('tipo', $('#chIaTipo')?.value || 'todos');
            qs.set('accion', $('#chIaAccion')?.value || 'todos');
            qs.set('fecha_desde', $('#chIaFechaDesde')?.value || '');
            qs.set('fecha_hasta', $('#chIaFechaHasta')?.value || '');
        }
        try {
            const response = await fetch('/caphum/getAuditoriaInternaRrhh?' + qs.toString(), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
            });
            const payload = await readJsonResponse(response, 'No se pudo cargar la auditoría interna. Intenta actualizar.');
            if (requestId !== internalAuditRequestId) return;
            if (!payload.success) {
                throw new Error(payload.mensaje || 'No se pudo cargar la auditoria interna.');
            }
            internalState.eventos = payload.datos?.eventos || [];
            internalState.acciones = payload.datos?.acciones || internalState.acciones || [];
            internalState.paginacion = payload.datos?.paginacion || {};
            internalState.consultaHistorial = historial;
            internalState.cargado = true;
            renderInternalKpis(payload.datos?.totales || {});
            renderInternalActions();
            renderInternalRows();
            if (!historial) loadInternalTotals();
        } catch (error) {
            if (requestId !== internalAuditRequestId) return;
            $('#chIaBody').innerHTML = `<tr><td colspan="7" class="ch-audit-empty">${escapeHtml(error.message || 'Error al cargar auditoria interna.')}</td></tr>`;
        } finally {
            if (requestId === internalAuditRequestId) {
                setLoading(false);
                setInternalLoading(false);
            }
        }
    }

    async function loadInternalTotals() {
        try {
            const response = await fetch('/caphum/getAuditoriaInternaRrhh?solo_totales=1', {
                credentials: 'same-origin', headers: { 'Accept': 'application/json' },
            });
            const payload = await readJsonResponse(response, 'No se pudieron actualizar los indicadores.');
            if (!payload.success) return;
            renderInternalKpis(payload.datos?.totales || {});
        } catch (_) {
            // La tabla ya está disponible; los indicadores pueden reintentarse al actualizar.
        }
    }

    async function loadAudit() {
        setLoading(true);
        try {
            const response = await fetch('/caphum/getAuditoriaRrhh', {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
            });
            const payload = await readJsonResponse(response, 'No se pudo cargar la auditoría. Intenta actualizar.');
            if (!payload.success) {
                throw new Error(payload.mensaje || 'No se pudo cargar la auditoria.');
            }
            state.data = payload.datos || {};
            renderAll();
            await loadSensitiveEvents();
        } catch (error) {
            $('#chAuditEventsBody').innerHTML = `<tr><td colspan="8" class="ch-audit-empty">${escapeHtml(error.message || 'Error al cargar auditoria.')}</td></tr>`;
            $('#chAuditPermissionsBody').innerHTML = '<tr><td colspan="4" class="ch-audit-empty">No se pudo cargar permisos.</td></tr>';
            $('#chAuditTotpBody').innerHTML = '<tr><td colspan="3" class="ch-audit-empty">No se pudo cargar autenticadores.</td></tr>';
        } finally {
            setLoading(false);
        }
    }

    const sensitiveFilterSignature = () => JSON.stringify({
        tipo: $('#chAuditFilterTipo')?.value || 'todos',
        resultado: $('#chAuditFilterResultado')?.value || 'todos',
        documento: $('#chAuditFilterDocumento')?.value || 'todos',
        q: String($('#chAuditSearch')?.value || '').trim(),
    });
    const renderSensitiveDocumentFilter = (documentos) => {
        if (!Array.isArray(documentos)) return;
        const select = $('#chAuditFilterDocumento');
        if (!select) return;
        const actual = select.value || 'todos';
        const valores = [...new Set(documentos.map((value) => String(value || '').trim()).filter(Boolean))];
        select.innerHTML = ['<option value="todos">Todos los documentos y recursos</option>', ...valores.map((value) => `<option value="${escapeHtml(value)}">${escapeHtml(value)}</option>`)].join('');
        select.value = valores.includes(actual) ? actual : 'todos';
        state.filtros.documento = select.value;
    };

    async function loadSensitiveEvents({ pagina = 1 } = {}) {
        const requestId = ++sensitiveAuditRequestId;
        const firma = sensitiveFilterSignature();
        const qs = new URLSearchParams({ limite: $('#chAuditPageSize')?.value || '10', pagina: String(Math.max(1, Number(pagina) || 1)) });
        const filtro = JSON.parse(firma);
        qs.set('tipo', filtro.tipo);
        qs.set('resultado', filtro.resultado);
        qs.set('documento', filtro.documento);
        qs.set('q', filtro.q);
        if (Number(pagina) === 1) qs.set('incluir_documentos', '1');
        // Durante una nueva consulta se conserva la tabla ya pintada. Evita un
        // repintado completo y evita que la pantalla "salte" mientras llega la
        // respuesta del historial.
        const conservarFilasVisibles = Boolean((state.eventos || []).length);
        if (conservarFilasVisibles) {
            $('#chAuditEventsMeta').textContent = 'Cargando página...';
            setSensitiveEventsLoading(true);
        } else {
            $('#chAuditEventsBody').innerHTML = '<tr><td colspan="8" class="ch-audit-empty"><img class="spinner-escudo" src="/assets/img/spinner-escudo-espartano.webp" alt="Cargando" role="status"></td></tr>';
        }
        try {
            const response = await fetch('/caphum/getEventosAuditoriaRrhhSensible?' + qs.toString(), {
                credentials: 'same-origin', headers: { Accept: 'application/json' },
            });
            const payload = await readJsonResponse(response, 'No se pudo cargar la bitácora sensible. Intenta actualizar.');
            if (requestId !== sensitiveAuditRequestId) return;
            if (!payload.success) throw new Error(payload.mensaje || 'No se pudo cargar la bitácora sensible.');
            state.eventos = payload.datos?.eventos || [];
            if (Array.isArray(payload.datos?.documentos)) renderSensitiveDocumentFilter(payload.datos.documentos);
            state.paginacionEventos = { ...(payload.datos?.paginacion || {}), firma };
            state.consultaHistorialSensible = Boolean(filtro.q || filtro.tipo !== 'todos' || filtro.resultado !== 'todos');
            renderEvents();
        } catch (error) {
            if (requestId !== sensitiveAuditRequestId) return;
            if (conservarFilasVisibles) {
                $('#chAuditEventsMeta').textContent = 'No se pudo cargar la página solicitada. Intenta nuevamente.';
            } else {
                $('#chAuditEventsBody').innerHTML = `<tr><td colspan="8" class="ch-audit-empty">${escapeHtml(error.message || 'Error al cargar la bitácora sensible.')}</td></tr>`;
                $('#chAuditEventsMeta').textContent = '';
            }
        } finally {
            if (requestId === sensitiveAuditRequestId) setSensitiveEventsLoading(false);
        }
    }

    const internalHasCriteria = () => Boolean(
        String($('#chIaBuscar')?.value || '').trim()
        || $('#chIaFechaDesde')?.value
        || $('#chIaFechaHasta')?.value
        || ($('#chIaTipo')?.value || 'todos') !== 'todos'
        || ($('#chIaAccion')?.value || 'todos') !== 'todos'
    );

    async function resetTotpDesdeAuditoria(idPersona, nombre) {
        idPersona = Number(idPersona || 0);
        if (!idPersona || !puedeResetearTotp) return;
        const label = String(nombre || '').trim() || `usuario #${idPersona}`;
        if (typeof Swal !== 'undefined') {
            const ok = await Swal.fire({
                icon: 'warning',
                title: 'Reiniciar Google Authenticator',
                text: `Se reiniciara el segundo paso de ${label}. El usuario tendra que escanear un nuevo QR en su proximo acceso.`,
                showCancelButton: true,
                confirmButtonText: 'Reiniciar',
                cancelButtonText: 'Cancelar'
            });
            if (!ok.isConfirmed) return;
        } else if (!confirm(`Reiniciar Google Authenticator de ${label}?`)) {
            return;
        }

        const body = new URLSearchParams();
        body.append('id_persona', String(idPersona));
        try {
            const response = await fetch('/caphum/resetTotpDocumentoSensiblePersona', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body
            });
            const payload = await readJsonResponse(response, 'No se pudo reiniciar Google Authenticator. Intenta nuevamente.');
            if (!payload.success) {
                throw new Error(payload.mensaje || 'No se pudo reiniciar Google Authenticator.');
            }
            if (typeof Swal !== 'undefined') {
                await Swal.fire('Autenticador reiniciado', payload.mensaje || 'El segundo paso fue reiniciado correctamente.', 'success');
            }
            await loadAudit();
        } catch (error) {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Google Authenticator', error.message || 'No se pudo reiniciar Google Authenticator.', 'error');
            } else {
                alert(error.message || 'No se pudo reiniciar Google Authenticator.');
            }
        }
    }

    $('#chAuditRefresh')?.addEventListener('click', () => {
        if (document.body.dataset.chAuditMode === 'interna') {
            loadInternalAudit();
        } else {
            loadAudit();
        }
    });
    $('#chAuditTotpBody')?.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-ch-audit-reset-totp]');
        if (!btn) return;
        resetTotpDesdeAuditoria(btn.getAttribute('data-ch-audit-reset-totp'), btn.getAttribute('data-ch-audit-reset-name'));
    });
    document.querySelectorAll('[data-audit-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.auditMode || 'sensible';
            document.body.dataset.chAuditMode = mode;
            document.querySelectorAll('[data-audit-mode]').forEach((el) => el.classList.toggle('active', el === btn));
            $('#chAuditSectionSensible')?.classList.toggle('active', mode === 'sensible');
            $('#chAuditSectionInterna')?.classList.toggle('active', mode === 'interna');
            if (mode === 'interna' && !internalState.cargado) {
                loadInternalAudit();
            }
        });
    });
    $('#chAuditPermissionTabs')?.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-perm]');
        if (!btn) return;
        state.permisoActivo = btn.dataset.perm;
        document.querySelectorAll('#chAuditPermissionTabs .ch-audit-tab').forEach((el) => el.classList.toggle('active', el === btn));
        renderPermissions();
    });
    $('#chAuditFilterTipo')?.addEventListener('change', (event) => {
        state.filtros.tipo = event.target.value;
        loadSensitiveEvents();
    });
    $('#chAuditFilterResultado')?.addEventListener('change', (event) => {
        state.filtros.resultado = event.target.value;
        loadSensitiveEvents();
    });
    $('#chAuditFilterDocumento')?.addEventListener('change', (event) => {
        state.filtros.documento = event.target.value;
        loadSensitiveEvents();
    });
    $('#chAuditSearch')?.addEventListener('input', (event) => {
        state.filtros.q = event.target.value;
        // Cancela una respuesta anterior, pero no vuelve a construir la tabla
        // por cada letra. La búsqueda completa puede abarcar todo el historial
        // y el renderizado repetido llegaba a bloquear el pintado del navegador.
        sensitiveAuditRequestId++;
        const texto = String(event.target.value || '').trim();
        clearTimeout(sensitiveSearchDebounce);
        if (texto) {
            $('#chAuditEventsMeta').textContent = 'Preparando búsqueda en todo el historial...';
            // No consulta por cada tecla: espera a que el usuario termine de escribir.
            sensitiveSearchDebounce = setTimeout(() => loadSensitiveEvents(), 650);
        } else {
            $('#chAuditEventsMeta').textContent = 'Restableciendo eventos recientes...';
            loadSensitiveEvents();
        }
    });
    $('#chAuditSearch')?.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        clearTimeout(sensitiveSearchDebounce);
        if (String(event.target.value || '').trim().length >= 3) loadSensitiveEvents();
    });
    $('#chAuditPageSize')?.addEventListener('change', () => {
        loadSensitiveEvents({ pagina: 1 });
    });
    $('#chAuditPages')?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-ch-page]');
        if (!button) return;
        event.preventDefault();
        loadSensitiveEvents({ pagina: Number(button.dataset.chPage || 1) });
    });
    $('#chAuditEventsBody')?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-ch-sensitive-detail]');
        if (!button) return;
        const id = Number(button.getAttribute('data-ch-sensitive-detail') || 0);
        const tipo = button.getAttribute('data-ch-sensitive-type') || '';
        const row = (state.eventos || []).find((item) => Number(item.id || 0) === id && String(item.tipo || '') === tipo);
        if (!row) return;
        $('#chSensitiveDetailBody').innerHTML = sensitiveDetailContent(row);
        const modalElement = $('#chSensitiveDetailModal');
        window.bootstrap?.Modal?.getOrCreateInstance(modalElement)?.show();
    });
    const configurarFechaAuditoria = (inputSelector, triggerSelector, etiqueta) => {
        const input = $(inputSelector);
        const trigger = $(triggerSelector);
        if (!input || !trigger) return;
        const texto = trigger.querySelector('span');
        const actualizar = () => {
            const partes = String(input.value || '').split('-');
            const tieneFecha = partes.length === 3 && partes.every(Boolean);
            if (texto) texto.textContent = tieneFecha ? `${partes[2]}/${partes[1]}/${partes[0]}` : etiqueta;
            trigger.classList.toggle('is-selected', tieneFecha);
        };
            trigger.addEventListener('click', () => {
                try {
                    if (typeof input.showPicker === 'function') {
                        input.showPicker();
                        return;
                    }
                } catch (_) {
                }
                input.focus({ preventScroll: true });
                input.click();
            });
        input.addEventListener('change', actualizar);
        actualizar();
    };
    configurarFechaAuditoria('#chIaFechaDesde', '#chIaFechaDesdeTrigger', 'Fecha desde');
    configurarFechaAuditoria('#chIaFechaHasta', '#chIaFechaHastaTrigger', 'Fecha hasta');
    $('#chIaTipo')?.addEventListener('change', () => loadInternalAudit({ historial: true }));
    $('#chIaAccion')?.addEventListener('change', () => loadInternalAudit({ historial: true }));
    $('#chIaFechaDesde')?.addEventListener('change', () => loadInternalAudit({ historial: true }));
    $('#chIaFechaHasta')?.addEventListener('change', () => loadInternalAudit({ historial: true }));
    $('#chIaBuscar')?.addEventListener('input', () => {
        clearTimeout(internalSearchDebounce);
        internalSearchDebounce = setTimeout(() => loadInternalAudit({ historial: true }), 650);
    });
    $('#chIaBuscar')?.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (String(event.target.value || '').trim().length >= 3) loadInternalAudit({ historial: true });
    });
    $('#chIaPageSize')?.addEventListener('change', () => {
        loadInternalAudit({ historial: internalHasCriteria() });
    });
    $('#chIaPages')?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-ch-page]');
        if (!button) return;
        event.preventDefault();
        loadInternalAudit({ pagina: Number(button.dataset.chPage || 1), historial: internalHasCriteria() });
    });
    const cargarDetalleInterno = async (id) => {
        if (internalState.detalles.has(id)) return internalState.detalles.get(id);
        if (internalState.detallesPendientes.has(id)) return internalState.detallesPendientes.get(id);
        const solicitud = fetch('/caphum/getAuditoriaInternaRrhhDetalle?id=' + encodeURIComponent(id), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then((response) => readJsonResponse(response, 'No se pudo cargar el detalle. Intenta nuevamente.'))
            .then((payload) => {
                if (!payload.success) throw new Error(payload.mensaje || 'No se pudo cargar el detalle.');
                const row = payload.datos?.evento || {};
                internalState.detalles.set(id, row);
                return row;
            })
            .finally(() => internalState.detallesPendientes.delete(id));
        internalState.detallesPendientes.set(id, solicitud);
        return solicitud;
    };
    $('#chIaBody')?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-ch-ia-detail]');
        if (!button) return;
        const id = Number(button.getAttribute('data-ch-ia-detail') || 0);
        if (!id) return;
        const body = $('#chIaDetailBody');
        body.innerHTML = '<div class="text-center text-muted py-4"><i class="fa-solid fa-spinner fa-spin me-2"></i>Cargando detalle...</div>';
        const modalElement = $('#chIaDetailModal');
        const modal = window.bootstrap?.Modal ? window.bootstrap.Modal.getOrCreateInstance(modalElement) : null;
        modal?.show();
        try {
            const row = await cargarDetalleInterno(id);
            const bloques = (titulo, datos, cambios = false) => {
                const entries = Object.entries(datos || {});
                if (!entries.length) return `<p class="text-muted mb-3">Sin ${titulo.toLowerCase()} registrado.</p>`;
                return `<h6 class="fw-bold mt-3">${titulo}</h6><div class="list-group list-group-flush">${entries.map(([key, value]) => cambios ? `<div class="list-group-item px-0"><strong>${escapeHtml(key)}</strong><div class="small text-muted">Antes: ${textOrDash(shortValue(value?.antes))}</div><div class="small">Después: ${textOrDash(shortValue(value?.despues))}</div></div>` : `<div class="list-group-item px-0"><strong>${escapeHtml(key.replaceAll('_', ' '))}</strong><div>${textOrDash(shortValue(value))}</div></div>`).join('')}</div>`;
            };
            body.innerHTML = `<div class="row g-2 small"><div class="col-md-6"><strong>Fecha:</strong> ${textOrDash(row.fecha_hora)}</div><div class="col-md-6"><strong>Acción:</strong> ${textOrDash(row.accion)}</div><div class="col-md-6"><strong>Usuario:</strong> ${textOrDash(row.usuario_nombre)}</div><div class="col-md-6"><strong>Entidad:</strong> ${textOrDash(row.entidad_nombre)}</div></div><hr><p><strong>Resumen:</strong> ${textOrDash(row.resumen)}</p>${bloques('Cambios', row.cambios, true)}${bloques('Datos complementarios', row.detalle)}`;
        } catch (error) {
            body.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(error.message || 'No se pudo cargar el detalle.')}</div>`;
        }
    });

    document.body.dataset.chAuditMode = 'sensible';
    loadAudit();
})();
</script>
