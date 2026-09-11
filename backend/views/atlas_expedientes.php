<?php
$atlasNow = new \DateTimeImmutable('now', new \DateTimeZone('America/Mexico_City'));
$atlasStart = '';
$atlasEnd = $atlasNow->format('Y-m-d');
$atlasApiReady = !empty($atlas_admin_configurada);
?>

<div class="container-fluid py-3 atlas-expedientes-page">
    <style>
        .atlas-expedientes-page { color:#22303e; }
        .atlas-expedientes-head { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
        .atlas-expedientes-head-tools { display:grid; justify-items:end; gap:.55rem; width:min(100%, 32rem); }
        .atlas-expedientes-head-actions { display:flex; align-items:center; justify-content:flex-end; gap:.5rem; flex-wrap:wrap; }
        .atlas-expedientes-download-progress { width:100%; border:1px solid #dbe4ef; border-radius:.45rem; background:#f8fafc; padding:.65rem .75rem; }
        .atlas-expedientes-download-progress[hidden] { display:none !important; }
        .atlas-expedientes-download-head { display:flex; align-items:center; justify-content:space-between; gap:.75rem; color:#334155; font-size:.76rem; font-weight:900; }
        .atlas-expedientes-download-status { display:flex; align-items:center; gap:.4rem; min-width:0; }
        .atlas-expedientes-download-status span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .atlas-expedientes-download-percent { flex:0 0 auto; color:#2563eb; }
        .atlas-expedientes-download-bar { height:.48rem; margin:.55rem 0 .45rem; background:#e2e8f0; }
        .atlas-expedientes-download-bar .progress-bar { background:#2563eb; transition:width .45s ease; }
        .atlas-expedientes-download-meta { display:flex; align-items:center; justify-content:space-between; gap:.25rem .75rem; flex-wrap:wrap; color:#64748b; font-size:.68rem; font-weight:800; }
        .atlas-expedientes-download-progress.is-complete .atlas-expedientes-download-status i,
        .atlas-expedientes-download-progress.is-complete .atlas-expedientes-download-percent { color:#15803d; }
        .atlas-expedientes-download-progress.is-complete .progress-bar { background:#16a34a; }
        .atlas-expedientes-download-progress.is-error .atlas-expedientes-download-status i,
        .atlas-expedientes-download-progress.is-error .atlas-expedientes-download-percent { color:#b91c1c; }
        .atlas-expedientes-download-progress.is-error .progress-bar { background:#dc2626; }
        .atlas-expedientes-title { display:flex; align-items:center; gap:.65rem; margin:0; color:#173756; font-size:1.35rem; font-weight:900; }
        .atlas-expedientes-title i { color:#2563eb; }
        .atlas-expedientes-subtitle { margin:.2rem 0 0; color:#64748b; font-size:.86rem; font-weight:700; }
        .atlas-expedientes-filter-panel { border:1px solid #dbe4ef; border-radius:.5rem; background:#f8fafc; padding:.9rem; margin-bottom:1rem; }
        .atlas-expedientes-filters { display:grid; grid-template-columns:repeat(6, minmax(9rem, 1fr)) auto; gap:.7rem; align-items:end; }
        .atlas-expedientes-filter-actions { display:flex; align-items:center; gap:.45rem; }
        .atlas-expedientes-filter-actions .btn { min-height:2.35rem; white-space:nowrap; }
        .atlas-expedientes-metrics { display:grid; grid-template-columns:repeat(6, minmax(8rem, 1fr)); gap:.7rem; margin-bottom:1rem; }
        .atlas-expedientes-metric { border:1px solid #dbe4ef; border-left:4px solid #64748b; border-radius:.45rem; background:#fff; padding:.72rem .8rem; min-width:0; }
        .atlas-expedientes-metric.is-blue { border-left-color:#2563eb; }
        .atlas-expedientes-metric.is-green { border-left-color:#16a34a; }
        .atlas-expedientes-metric.is-red { border-left-color:#dc2626; }
        .atlas-expedientes-metric.is-amber { border-left-color:#d97706; }
        .atlas-expedientes-metric.is-violet { border-left-color:#7c3aed; }
        .atlas-expedientes-metric-label { color:#64748b; font-size:.68rem; font-weight:900; text-transform:uppercase; }
        .atlas-expedientes-metric-value { color:#172033; font-size:1.25rem; font-weight:900; line-height:1.1; margin-top:.2rem; }
        .atlas-expedientes-table-panel { border:1px solid #dbe4ef; border-radius:.5rem; background:#fff; overflow:hidden; }
        .atlas-expedientes-table-head { display:flex; align-items:center; justify-content:space-between; gap:.8rem; padding:.75rem .9rem; border-bottom:1px solid #e5e7eb; }
        .atlas-expedientes-table-title { margin:0; color:#173756; font-size:.9rem; font-weight:900; }
        .atlas-expedientes-table-meta { color:#64748b; font-size:.75rem; font-weight:800; }
        .atlas-expedientes-scroll { overflow-x:auto; }
        .atlas-expedientes-table { min-width:1450px; margin:0; }
        .atlas-expedientes-table th { background:#f8fafc; color:#566a7f; font-size:.68rem; font-weight:900; text-transform:uppercase; white-space:nowrap; }
        .atlas-expedientes-table td { color:#566a7f; font-size:.76rem; font-weight:700; vertical-align:middle; }
        .atlas-expedientes-main { color:#22303e; font-weight:900; line-height:1.2; }
        .atlas-expedientes-sub { color:#94a3b8; font-size:.68rem; font-weight:800; line-height:1.2; margin-top:.12rem; }
        .atlas-expedientes-status { display:inline-flex; align-items:center; gap:.35rem; border-radius:999px; padding:.25rem .6rem; font-size:.68rem; font-weight:900; white-space:nowrap; }
        .atlas-expedientes-status.is-pending { background:#eef2f7; color:#475569; }
        .atlas-expedientes-status.is-delivered { background:#dcfce7; color:#15803d; }
        .atlas-expedientes-status.is-not-delivered { background:#fee2e2; color:#b91c1c; }
        .atlas-expedientes-status.is-incident { background:#fef3c7; color:#92400e; }
        .atlas-expedientes-status.is-corporate { background:#e0e7ff; color:#3730a3; }
        .atlas-expedientes-source { display:inline-flex; align-items:center; gap:.35rem; border-radius:999px; padding:.25rem .6rem; font-size:.68rem; font-weight:900; white-space:nowrap; }
        .atlas-expedientes-source.is-layout { background:#ede9fe; color:#6d28d9; }
        .atlas-expedientes-source.is-mobile { background:#dbeafe; color:#1d4ed8; }
        .atlas-expedientes-source.is-manual { background:#e0f2fe; color:#0369a1; }
        .atlas-expedientes-source.is-legacy { background:#eef2f7; color:#64748b; }
        .atlas-expedientes-actions { display:flex; align-items:center; justify-content:flex-end; gap:.35rem; min-width:10.5rem; }
        .atlas-expedientes-icon-btn { display:inline-grid; place-items:center; width:2.1rem; height:2.1rem; padding:0; border-radius:.4rem; }
        .atlas-expedientes-icon-btn:disabled { opacity:.42; }
        .atlas-expedientes-page .select2-container { width:100% !important; }
        .atlas-expedientes-page .select2-container .select2-selection--single { min-height:2.35rem; display:flex; align-items:center; border-color:#d9dee3; }
        .atlas-expedientes-page .select2-container--default .select2-selection--single .select2-selection__rendered { padding-left:.75rem; color:#566a7f; }
        .atlas-expedientes-page .select2-container--default .select2-selection--single .select2-selection__arrow { height:2.25rem; }
        .atlas-expedientes-page .dataTables_wrapper > .row:first-child,
        .atlas-expedientes-page .dataTables_wrapper > .row:last-child,
        .atlas-expedientes-page .dataTables_wrapper > .dt-layout-row { margin:0; padding:.85rem .9rem; align-items:center; }
        .atlas-expedientes-page .dataTables_wrapper > .row:first-child,
        .atlas-expedientes-page .dataTables_wrapper > .dt-layout-row:first-child { border-bottom:1px solid #e5e7eb; }
        .atlas-expedientes-page .dataTables_wrapper > .row:last-child,
        .atlas-expedientes-page .dataTables_wrapper > .dt-layout-row:last-child { border-top:1px solid #e5e7eb; }
        .atlas-expedientes-page .dataTables_wrapper .dataTables_filter,
        .atlas-expedientes-page .dataTables_wrapper .dataTables_length,
        .atlas-expedientes-page .dataTables_wrapper .dt-search,
        .atlas-expedientes-page .dataTables_wrapper .dt-length { color:#566a7f; font-size:.82rem; }
        .atlas-expedientes-page .dataTables_wrapper .dataTables_filter input,
        .atlas-expedientes-page .dataTables_wrapper .dt-search input { min-width:16rem; border-radius:.375rem; border-color:#d9dee3; }
        .atlas-expedientes-timeline { position:relative; display:grid; gap:.75rem; }
        .atlas-expedientes-event { border:1px solid #e2e8f0; border-left:4px solid #2563eb; border-radius:.45rem; padding:.8rem .9rem; background:#fff; }
        .atlas-expedientes-event-head { display:flex; align-items:flex-start; justify-content:space-between; gap:.75rem; flex-wrap:wrap; }
        .atlas-expedientes-event-title { color:#22303e; font-size:.84rem; font-weight:900; }
        .atlas-expedientes-event-meta { color:#64748b; font-size:.7rem; font-weight:700; }
        .atlas-expedientes-event-text { margin-top:.45rem; color:#566a7f; font-size:.77rem; overflow-wrap:anywhere; }
        .atlas-expedientes-detail-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:.7rem; margin-bottom:1rem; }
        .atlas-expedientes-detail-item { border-bottom:1px solid #e2e8f0; padding:.4rem 0 .65rem; min-width:0; }
        .atlas-expedientes-detail-label { color:#94a3b8; font-size:.65rem; font-weight:900; text-transform:uppercase; }
        .atlas-expedientes-detail-value { color:#22303e; font-size:.8rem; font-weight:900; margin-top:.15rem; overflow-wrap:anywhere; }
        .atlas-expedientes-detail-header { align-items:flex-start; gap:1rem; flex-wrap:wrap; }
        .atlas-expedientes-detail-owner { display:flex; align-items:center; justify-content:flex-end; gap:.55rem; min-width:15rem; max-width:23rem; margin-left:auto; text-align:right; }
        .atlas-expedientes-detail-owner-icon { display:grid; place-items:center; flex:0 0 2rem; width:2rem; height:2rem; border-radius:.375rem; background:#dbeafe; color:#1d4ed8; }
        .atlas-expedientes-detail-owner-label { color:#94a3b8; font-size:.62rem; font-weight:900; text-transform:uppercase; }
        .atlas-expedientes-detail-owner-name { color:#22303e; font-size:.78rem; font-weight:900; line-height:1.2; overflow-wrap:anywhere; }
        .atlas-expedientes-detail-owner-meta { color:#64748b; font-size:.65rem; font-weight:700; }
        .atlas-expedientes-scope { display:flex; align-items:center; gap:.45rem; flex-wrap:wrap; margin-top:.45rem; }
        .atlas-expedientes-scope-badge { display:inline-flex; align-items:center; gap:.35rem; border-radius:999px; padding:.25rem .6rem; background:#dbeafe; color:#1d4ed8; font-size:.7rem; font-weight:900; }
        .atlas-expedientes-scope-copy { color:#64748b; font-size:.75rem; font-weight:800; }
        .atlas-expedientes-import-help { display:grid; gap:.55rem; padding:.75rem .85rem; border:1px solid #bfdbfe; border-radius:.45rem; background:#eff6ff; color:#1e3a5f; font-size:.78rem; font-weight:700; }
        .atlas-expedientes-import-help strong { color:#1d4ed8; }
        @media (max-width: 1399.98px) {
            .atlas-expedientes-filters { grid-template-columns:repeat(3, minmax(10rem, 1fr)); }
            .atlas-expedientes-metrics { grid-template-columns:repeat(3, minmax(9rem, 1fr)); }
        }
        @media (max-width: 767.98px) {
            .atlas-expedientes-head-tools,
            .atlas-expedientes-head-actions { width:100%; justify-items:stretch; justify-content:stretch; }
            .atlas-expedientes-head-actions .btn { flex:1; }
            .atlas-expedientes-filters,
            .atlas-expedientes-metrics,
            .atlas-expedientes-detail-grid { grid-template-columns:1fr; }
            .atlas-expedientes-filter-actions,
            .atlas-expedientes-filter-actions .btn { width:100%; }
            .atlas-expedientes-filter-actions .btn { flex:1; }
            .atlas-expedientes-detail-owner { order:3; justify-content:flex-start; width:100%; max-width:none; margin-left:0; text-align:left; }
        }
    </style>

    <div class="atlas-expedientes-head">
        <div>
            <h1 class="atlas-expedientes-title">
                <i class="fa-solid fa-folder-open"></i>
                <span>Expedientes</span>
            </h1>
            <p class="atlas-expedientes-subtitle">Control de entrega e incidencias por cr&eacute;dito, cliente y sucursal.</p>
            <div class="atlas-expedientes-scope">
                <span class="atlas-expedientes-scope-badge"><i class="fa-solid fa-bolt"></i>S2Credit</span>
                <span class="atlas-expedientes-scope-copy">Hist&oacute;rico de activaciones desde el inicio de Maxikash.</span>
            </div>
        </div>
        <div class="atlas-expedientes-head-tools">
            <div class="atlas-expedientes-head-actions">
                <button type="button" class="btn btn-label-success btn-sm" id="atlasExpedientesDownload"
                        <?= $atlasApiReady ? '' : 'disabled' ?>>
                    <i class="fa-solid fa-file-excel me-2"></i>Descargar reporte hist&oacute;rico
                </button>
                <button type="button" class="btn btn-primary btn-sm" id="atlasExpedientesImportOpen"
                        <?= $atlasApiReady ? '' : 'disabled' ?>>
                    <i class="fa-solid fa-file-arrow-up me-2"></i>Cargar layout
                </button>
            </div>
            <div class="atlas-expedientes-download-progress" id="atlasExpedientesDownloadProgress"
                 role="status" aria-live="polite" hidden>
                <div class="atlas-expedientes-download-head">
                    <div class="atlas-expedientes-download-status">
                        <i class="fa-solid fa-file-arrow-down"></i>
                        <span id="atlasExpedientesDownloadStatus">Preparando el reporte hist&oacute;rico...</span>
                    </div>
                    <span class="atlas-expedientes-download-percent" id="atlasExpedientesDownloadPercent">5%</span>
                </div>
                <div class="progress atlas-expedientes-download-bar" id="atlasExpedientesDownloadBar"
                     role="progressbar" aria-label="Avance de la descarga" aria-valuemin="0"
                     aria-valuemax="100" aria-valuenow="5">
                    <div class="progress-bar" id="atlasExpedientesDownloadBarFill" style="width:5%"></div>
                </div>
                <div class="atlas-expedientes-download-meta">
                    <span id="atlasExpedientesDownloadEstimate">Calculando tiempo estimado...</span>
                    <span id="atlasExpedientesDownloadElapsed">Transcurrido: 0 s</span>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$atlasApiReady): ?>
        <div class="alert alert-info d-flex align-items-center gap-2" role="alert">
            <i class="fa-solid fa-circle-info"></i>
            <span>El servicio de Expedientes no est&aacute; disponible por el momento. Contacta a soporte para revisarlo.</span>
        </div>
    <?php endif; ?>

    <section class="atlas-expedientes-filter-panel" aria-label="Filtros de expedientes">
        <div class="atlas-expedientes-filters">
            <div>
                <label class="form-label mb-1" for="atlasExpedientesStart">Activaci&oacute;n desde (opcional)</label>
                <input class="form-control form-control-sm" type="date" id="atlasExpedientesStart"
                       value="<?= htmlspecialchars($atlasStart, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label class="form-label mb-1" for="atlasExpedientesEnd">Activaci&oacute;n hasta</label>
                <input class="form-control form-control-sm" type="date" id="atlasExpedientesEnd"
                       value="<?= htmlspecialchars($atlasEnd, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label class="form-label mb-1" for="atlasExpedientesStatus">Estatus</label>
                <select class="form-select form-select-sm atlas-expedientes-select" id="atlasExpedientesStatus">
                    <option value="">Todos</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="entregado">Recolectado</option>
                    <option value="no_entregado">No recolectado</option>
                    <option value="incidencia">Incidencia</option>
                    <option value="en_corporativo">Expediente en corporativo</option>
                </select>
            </div>
            <div>
                <label class="form-label mb-1" for="atlasExpedientesBranch">Sucursal</label>
                <select class="form-select form-select-sm atlas-expedientes-select" id="atlasExpedientesBranch">
                    <option value="">Todas</option>
                </select>
            </div>
            <div>
                <label class="form-label mb-1" for="atlasExpedientesManager">Gestor a cargo</label>
                <select class="form-select form-select-sm atlas-expedientes-select" id="atlasExpedientesManager">
                    <option value="">Todos</option>
                </select>
            </div>
            <div>
                <label class="form-label mb-1" for="atlasExpedientesOrigin">Origen de cambio</label>
                <select class="form-select form-select-sm atlas-expedientes-select" id="atlasExpedientesOrigin">
                    <option value="">Todos</option>
                </select>
            </div>
            <div class="atlas-expedientes-filter-actions">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="atlasExpedientesClear" title="Eliminar filtros">
                    <i class="fa-solid fa-filter-circle-xmark me-2"></i>Eliminar filtros
                </button>
                <button type="button" class="btn btn-label-secondary btn-sm atlas-expedientes-icon-btn" id="atlasExpedientesRefresh" title="Actualizar" aria-label="Actualizar">
                    <i class="fa-solid fa-rotate"></i>
                </button>
            </div>
        </div>
    </section>

    <section class="atlas-expedientes-metrics" aria-label="Resumen de expedientes">
        <article class="atlas-expedientes-metric is-blue">
            <div class="atlas-expedientes-metric-label">Expedientes</div>
            <div class="atlas-expedientes-metric-value" id="atlasExpedientesTotal">0</div>
        </article>
        <article class="atlas-expedientes-metric">
            <div class="atlas-expedientes-metric-label">Pendientes</div>
            <div class="atlas-expedientes-metric-value" id="atlasExpedientesPending">0</div>
        </article>
        <article class="atlas-expedientes-metric is-green">
            <div class="atlas-expedientes-metric-label">Recolectados</div>
            <div class="atlas-expedientes-metric-value" id="atlasExpedientesDelivered">0</div>
        </article>
        <article class="atlas-expedientes-metric is-red">
            <div class="atlas-expedientes-metric-label">No recolectados</div>
            <div class="atlas-expedientes-metric-value" id="atlasExpedientesNotDelivered">0</div>
        </article>
        <article class="atlas-expedientes-metric is-amber">
            <div class="atlas-expedientes-metric-label">Incidencias</div>
            <div class="atlas-expedientes-metric-value" id="atlasExpedientesIncidents">0</div>
        </article>
        <article class="atlas-expedientes-metric is-violet">
            <div class="atlas-expedientes-metric-label">En corporativo</div>
            <div class="atlas-expedientes-metric-value" id="atlasExpedientesCorporate">0</div>
        </article>
    </section>

    <section class="atlas-expedientes-table-panel">
        <div class="atlas-expedientes-table-head">
            <h2 class="atlas-expedientes-table-title">Cr&eacute;ditos activos en S2Credit</h2>
            <span class="atlas-expedientes-table-meta" id="atlasExpedientesMeta">Sin consultar</span>
        </div>
        <div class="atlas-expedientes-scroll">
            <table id="atlasExpedientesTable" class="table table-hover atlas-expedientes-table w-100">
                <thead>
                    <tr>
                        <th>Cr&eacute;dito</th>
                        <th>Gestor a cargo</th>
                        <th>Sucursal</th>
                        <th>Etapa</th>
                        <th>Monto</th>
                        <th>Estatus expediente</th>
                        <th>Origen del cambio</th>
                        <th>Activaci&oacute;n S2</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
            </table>
        </div>
    </section>
</div>

<div class="modal fade" id="atlasExpedientesMovementModal" tabindex="-1" aria-labelledby="atlasExpedientesMovementTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="atlasExpedientesMovementForm">
            <div class="modal-header atlas-expedientes-detail-header">
                <div>
                    <h2 class="modal-title fs-5" id="atlasExpedientesMovementTitle">Registrar movimiento</h2>
                    <div class="text-muted small fw-semibold" id="atlasExpedientesMovementMeta"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="atlasExpedientesMovementCredit">
                <input type="hidden" id="atlasExpedientesMovementAction">
                <div class="mb-3">
                    <label class="form-label" for="atlasExpedientesMovementReason">Motivo *</label>
                    <input type="text" class="form-control" id="atlasExpedientesMovementReason" maxlength="500" minlength="5" required>
                    <div class="invalid-feedback">Captura un motivo de al menos 5 caracteres.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="atlasExpedientesMovementComment">Comentario</label>
                    <textarea class="form-control" id="atlasExpedientesMovementComment" rows="3" maxlength="5000"></textarea>
                </div>
                <div>
                    <label class="form-label" for="atlasExpedientesMovementEvidence">URL de evidencia</label>
                    <input type="url" class="form-control" id="atlasExpedientesMovementEvidence" maxlength="2048" placeholder="https://">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="atlasExpedientesMovementSubmit">
                    <i class="fa-solid fa-floppy-disk me-2"></i>Guardar movimiento
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="atlasExpedientesDetailModal" tabindex="-1" aria-labelledby="atlasExpedientesDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="atlasExpedientesDetailTitle">
                        <i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Detalle del expediente
                    </h2>
                    <div class="text-muted small fw-semibold" id="atlasExpedientesDetailMeta"></div>
                </div>
                <div class="atlas-expedientes-detail-owner" aria-label="Gestor a cargo">
                    <span class="atlas-expedientes-detail-owner-icon"><i class="fa-solid fa-user-tie"></i></span>
                    <div>
                        <div class="atlas-expedientes-detail-owner-label">Gestor a cargo</div>
                        <div class="atlas-expedientes-detail-owner-name" id="atlasExpedientesDetailGestor">Por consultar</div>
                        <div class="atlas-expedientes-detail-owner-meta" id="atlasExpedientesDetailGestorMeta"></div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="atlasExpedientesDetailContent"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="atlasExpedientesImportModal" tabindex="-1" aria-labelledby="atlasExpedientesImportTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" id="atlasExpedientesImportForm">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="atlasExpedientesImportTitle">
                        <i class="fa-solid fa-file-excel me-2 text-primary"></i>Cargar layout de expedientes
                    </h2>
                    <div class="text-muted small fw-semibold">Se validar&aacute;n todos los registros antes de aplicar cambios.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="atlas-expedientes-import-help mb-3">
                    <div><strong>Columnas requeridas:</strong> ID cr&eacute;dito y Estatus expediente.</div>
                    <div><strong>Estados permitidos:</strong> Expediente recolectado, Expediente no recolectado, Incidencia y Expediente en corporativo.</div>
                    <div>Para No recolectado e Incidencia, agrega una columna Motivo, Incidencia u Observaciones.</div>
                </div>
                <label class="form-label fw-bold" for="atlasExpedientesImportFile">Archivo Excel</label>
                <input class="form-control" type="file" id="atlasExpedientesImportFile" name="archivo"
                       accept=".xlsx,.xls" required>
            </div>
            <div class="modal-footer">
                <a class="btn btn-label-primary" href="/Atlas/descargarTemplateExpedientes">
                    <i class="fa-solid fa-file-arrow-down me-2"></i>Descargar plantilla
                </a>
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="atlasExpedientesImportSubmit">
                    <i class="fa-solid fa-cloud-arrow-up me-2"></i>Procesar layout
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const apiReady = <?= $atlasApiReady ? 'true' : 'false' ?>;
    const initialStart = <?= json_encode($atlasStart, JSON_UNESCAPED_SLASHES) ?>;
    const initialEnd = <?= json_encode($atlasEnd, JSON_UNESCAPED_SLASHES) ?>;
    const startInput = document.getElementById('atlasExpedientesStart');
    const endInput = document.getElementById('atlasExpedientesEnd');
    const statusSelect = document.getElementById('atlasExpedientesStatus');
    const branchSelect = document.getElementById('atlasExpedientesBranch');
    const managerSelect = document.getElementById('atlasExpedientesManager');
    const originSelect = document.getElementById('atlasExpedientesOrigin');
    const refreshButton = document.getElementById('atlasExpedientesRefresh');
    const downloadButton = document.getElementById('atlasExpedientesDownload');
    const downloadProgress = document.getElementById('atlasExpedientesDownloadProgress');
    const downloadStatus = document.getElementById('atlasExpedientesDownloadStatus');
    const downloadPercent = document.getElementById('atlasExpedientesDownloadPercent');
    const downloadBar = document.getElementById('atlasExpedientesDownloadBar');
    const downloadBarFill = document.getElementById('atlasExpedientesDownloadBarFill');
    const downloadEstimate = document.getElementById('atlasExpedientesDownloadEstimate');
    const downloadElapsed = document.getElementById('atlasExpedientesDownloadElapsed');
    const downloadStatusIcon = downloadProgress.querySelector('.atlas-expedientes-download-status i');
    const importOpenButton = document.getElementById('atlasExpedientesImportOpen');
    const importForm = document.getElementById('atlasExpedientesImportForm');
    const importSubmitButton = document.getElementById('atlasExpedientesImportSubmit');
    const movementForm = document.getElementById('atlasExpedientesMovementForm');
    const movementModalElement = document.getElementById('atlasExpedientesMovementModal');
    const detailModalElement = document.getElementById('atlasExpedientesDetailModal');
    const importModalElement = document.getElementById('atlasExpedientesImportModal');
    let table = null;
    let movementModal = null;
    let detailModal = null;
    let importModal = null;
    let saving = false;
    let listRequest = null;
    let forceRefresh = false;
    let catalogSignature = '';
    let visibleStatusSyncRequest = null;
    let visibleStatusSyncTimer = null;
    let visibleStatusSyncDelay = null;
    let visibleStatusSyncSignature = '';
    let visibleStatusSyncedAt = 0;
    let reportDownloadRequest = null;
    let reportDownloadTimer = null;
    let reportDownloadHideTimer = null;
    let reportDownloadStartedAt = 0;
    let reportDownloadEstimatedMs = 0;
    let reportDownloadTransferring = false;
    let lastFilteredTotal = 0;
    const visibleStatusSyncInterval = 5000;

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const number = (value) => new Intl.NumberFormat('es-MX').format(Number(value || 0));
    const money = (value) => new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

    const dateTime = (value) => {
        if (!value) return 'Sin movimientos';
        const parsed = new Date(value);
        if (Number.isNaN(parsed.getTime())) return String(value).replace('T', ' ');
        return new Intl.DateTimeFormat('es-MX', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
        }).format(parsed);
    };

    const statusDefinition = (status) => {
        const definitions = {
            pendiente: { label: 'Pendiente', css: 'is-pending', icon: 'fa-clock' },
            entregado: { label: 'Recolectado', css: 'is-delivered', icon: 'fa-check' },
            no_entregado: { label: 'No recolectado', css: 'is-not-delivered', icon: 'fa-xmark' },
            incidencia: { label: 'Incidencia', css: 'is-incident', icon: 'fa-triangle-exclamation' },
            en_corporativo: { label: 'Expediente en corporativo', css: 'is-corporate', icon: 'fa-building' },
        };
        return definitions[String(status || '')] || definitions.pendiente;
    };

    const statusBadge = (status) => {
        const item = statusDefinition(status);
        return `<span class="atlas-expedientes-status ${item.css}"><i class="fa-solid ${item.icon}"></i>${item.label}</span>`;
    };

    const changeOriginDefinition = (value) => {
        const definitions = {
            sparta_layout: { label: 'Cambio realizado mediante carga de layout', css: 'is-layout', icon: 'fa-file-excel' },
            app_movil: { label: 'Actualizado desde la app móvil', css: 'is-mobile', icon: 'fa-mobile-screen-button' },
            sparta_manual: { label: 'Actualizado desde Sparta', css: 'is-manual', icon: 'fa-desktop' },
            legacy: { label: 'Registro histórico', css: 'is-legacy', icon: 'fa-clock-rotate-left' },
        };
        const key = String(value || 'legacy').trim().toLowerCase();
        return definitions[key] || definitions.legacy;
    };

    const changeOriginBadge = (value) => {
        const item = changeOriginDefinition(value);
        return `<span class="atlas-expedientes-source ${item.css}"><i class="fa-solid ${item.icon}"></i>${item.label}</span>`;
    };

    const safeEvidenceLink = (value) => {
        const url = String(value || '').trim();
        if (!/^https?:\/\//i.test(url)) return '';
        return `<a class="btn btn-sm btn-label-primary mt-2" href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-paperclip me-2"></i>Ver evidencia</a>`;
    };

    const requestId = () => {
        if (window.crypto?.randomUUID) return window.crypto.randomUUID();
        return `exp-${Date.now()}-${Math.random().toString(16).slice(2)}`;
    };

    const showError = (message) => {
        const text = String(message || 'No se pudo completar la operacion.');
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Operacion no disponible', text });
        }
    };

    const showSuccess = (message) => {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'Expediente actualizado',
                text: String(message || 'El movimiento se guardo correctamente.'),
                timer: 1800,
                showConfirmButton: false,
            });
        }
    };

    const dateRangeIsValid = () => {
        if (!startInput.value || !endInput.value) return true;
        return endInput.value >= startInput.value;
    };

    const validateDateRange = (showMessage = false) => {
        const valid = dateRangeIsValid();
        startInput.classList.toggle('is-invalid', !valid);
        endInput.classList.toggle('is-invalid', !valid);
        if (!valid && showMessage) showError('La fecha final no puede ser anterior a la fecha inicial.');
        return valid;
    };

    const formatDuration = (milliseconds) => {
        const seconds = Math.max(0, Math.floor(Number(milliseconds || 0) / 1000));
        if (seconds < 60) return `${seconds} s`;
        const minutes = Math.floor(seconds / 60);
        const remaining = seconds % 60;
        return remaining > 0 ? `${minutes} min ${remaining} s` : `${minutes} min`;
    };

    const formatFileSize = (bytes) => {
        const size = Math.max(0, Number(bytes || 0));
        if (size < 1024) return `${number(size)} B`;
        if (size < 1048576) return `${(size / 1024).toFixed(1)} KB`;
        return `${(size / 1048576).toFixed(size >= 10485760 ? 1 : 2)} MB`;
    };

    const estimateReportDuration = (rows) => {
        const rowCount = Math.max(0, Number(rows || 0));
        let estimate = 12000 + (rowCount * .42);
        try {
            const previous = JSON.parse(localStorage.getItem('atlasExpedientesReportDuration') || 'null');
            const previousRows = Number(previous?.rows || 0);
            const previousDuration = Number(previous?.duration || 0);
            if (previousRows > 0 && previousDuration > 0 && rowCount > 0) {
                const scale = Math.max(.5, Math.min(2, rowCount / previousRows));
                estimate = previousDuration * scale;
            }
        } catch (_error) {
            // El estimado base sigue disponible cuando el navegador restringe storage.
        }
        return Math.max(10000, Math.min(180000, estimate));
    };

    const setDownloadProgress = (percentage, message, estimateText = null) => {
        const safePercentage = Math.max(0, Math.min(100, Number(percentage || 0)));
        downloadBarFill.style.width = `${safePercentage.toFixed(1)}%`;
        downloadBar.setAttribute('aria-valuenow', String(Math.round(safePercentage)));
        downloadPercent.textContent = `${Math.round(safePercentage)}%`;
        if (message) downloadStatus.textContent = message;
        if (estimateText !== null) downloadEstimate.textContent = estimateText;
    };

    const updateEstimatedDownloadProgress = () => {
        if (!reportDownloadRequest) return;
        const elapsed = Math.max(0, performance.now() - reportDownloadStartedAt);
        downloadElapsed.textContent = `Transcurrido: ${formatDuration(elapsed)}`;
        if (reportDownloadTransferring) return;

        const proportion = elapsed / reportDownloadEstimatedMs;
        const percentage = proportion <= 1
            ? Math.min(88, 5 + (83 * proportion))
            : Math.min(94, 88 + ((proportion - 1) * 6));
        let message = 'Preparando el histórico con los filtros seleccionados...';
        if (proportion >= .12) message = 'Estamos consultando los expedientes solicitados...';
        if (proportion >= .35) message = 'Estamos organizando los registros del histórico...';
        if (proportion >= .62) message = 'Estamos generando el archivo Excel...';
        if (proportion >= .88) message = 'Ya falta poco, estamos terminando el reporte...';
        if (proportion >= 1.2) message = 'El histórico es amplio; la descarga continúa en curso...';

        setDownloadProgress(
            percentage,
            message,
            proportion > 1
                ? 'La operación continúa en curso'
                : `Tiempo estimado: cerca de ${formatDuration(reportDownloadEstimatedMs)}`
        );
    };

    const reportFilename = (response) => {
        const disposition = String(response.headers.get('Content-Disposition') || '');
        const encoded = disposition.match(/filename\*=UTF-8''([^;]+)/i)?.[1];
        const plain = disposition.match(/filename="?([^";]+)"?/i)?.[1];
        let filename = encoded || plain || 'reporte_historico_expedientes.xlsx';
        try {
            filename = decodeURIComponent(filename);
        } catch (_error) {
            // El nombre simple enviado por el servidor sigue siendo valido.
        }
        return filename.split(/[\\/]/).pop() || 'reporte_historico_expedientes.xlsx';
    };

    const saveReportBlob = (blob, filename) => {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1500);
    };

    const downloadHistoricalReport = async () => {
        if (!apiReady || reportDownloadRequest || !validateDateRange(true)) return;

        const params = new URLSearchParams();
        if (startInput.value) params.set('fecha_inicio', startInput.value);
        if (endInput.value) params.set('fecha_fin', endInput.value);
        if (statusSelect.value) params.set('estatus', statusSelect.value);
        if (branchSelect.value) params.set('fk_sucursal', branchSelect.value);
        if (managerSelect.value) params.set('gestor_persona_id', managerSelect.value);
        if (originSelect.value) params.set('origen_cambio', originSelect.value);

        const wrapper = document.getElementById('atlasExpedientesTable_wrapper');
        const searchInput = wrapper?.querySelector('.dataTables_filter input, .dt-search input');
        const search = String(searchInput?.value ?? table?.search() ?? '').trim();
        if (search) params.set('search', search);

        if (reportDownloadHideTimer !== null) window.clearTimeout(reportDownloadHideTimer);
        const requestController = new AbortController();
        reportDownloadRequest = requestController;
        reportDownloadStartedAt = performance.now();
        reportDownloadEstimatedMs = estimateReportDuration(lastFilteredTotal);
        reportDownloadTransferring = false;
        downloadProgress.hidden = false;
        downloadProgress.classList.remove('is-complete', 'is-error');
        downloadStatusIcon.className = 'fa-solid fa-file-arrow-down';
        downloadButton.disabled = true;
        downloadButton.querySelector('i').className = 'fa-solid fa-spinner fa-spin me-2';
        setDownloadProgress(5, 'Preparando el histórico con los filtros seleccionados...',
            `Tiempo estimado: cerca de ${formatDuration(reportDownloadEstimatedMs)}`);
        downloadElapsed.textContent = 'Transcurrido: 0 s';
        reportDownloadTimer = window.setInterval(updateEstimatedDownloadProgress, 500);

        try {
            const response = await fetch(`/Atlas/descargarReporteHistoricoExpedientes?${params.toString()}`, {
                headers: { Accept: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' },
                cache: 'no-store',
                signal: requestController.signal,
            });
            if (!response.ok) {
                const detail = (await response.text()).trim();
                throw new Error(detail || 'No se pudo generar el reporte histórico.');
            }

            reportDownloadTransferring = true;
            setDownloadProgress(95, 'El reporte está listo; estamos transfiriendo el archivo...', 'Descargando archivo Excel');
            const contentLength = Math.max(0, Number(response.headers.get('Content-Length') || 0));
            const chunks = [];
            let received = 0;
            let blob;
            if (response.body?.getReader) {
                const reader = response.body.getReader();
                while (true) {
                    const { done, value } = await reader.read();
                    if (done) break;
                    chunks.push(value);
                    received += value.byteLength;
                    if (contentLength > 0) {
                        const transferProgress = received / contentLength;
                        setDownloadProgress(
                            95 + (Math.min(1, transferProgress) * 4),
                            'Descargando el archivo Excel...',
                            `${formatFileSize(received)} de ${formatFileSize(contentLength)}`
                        );
                    }
                }
                blob = new Blob(chunks, {
                    type: response.headers.get('Content-Type')
                        || 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                });
            } else {
                blob = await response.blob();
                setDownloadProgress(99, 'Descargando el archivo Excel...', 'Transferencia completada');
            }

            saveReportBlob(blob, reportFilename(response));
            const elapsed = Math.max(0, performance.now() - reportDownloadStartedAt);
            const exportedRows = Math.max(0, Number(response.headers.get('X-Sparta-Report-Rows') || lastFilteredTotal));
            try {
                localStorage.setItem('atlasExpedientesReportDuration', JSON.stringify({
                    rows: exportedRows,
                    duration: elapsed,
                }));
            } catch (_error) {
                // La descarga ya termino aunque el navegador no permita guardar el estimado.
            }
            downloadProgress.classList.add('is-complete');
            downloadStatusIcon.className = 'fa-solid fa-circle-check';
            setDownloadProgress(
                100,
                'Reporte descargado correctamente.',
                `${number(exportedRows)} registro${exportedRows === 1 ? '' : 's'} incluido${exportedRows === 1 ? '' : 's'}`
            );
            downloadElapsed.textContent = `Completado en ${formatDuration(elapsed)}`;
            reportDownloadHideTimer = window.setTimeout(() => {
                if (!reportDownloadRequest) downloadProgress.hidden = true;
            }, 7000);
        } catch (error) {
            if (error.name !== 'AbortError') {
                downloadProgress.classList.add('is-error');
                downloadStatusIcon.className = 'fa-solid fa-circle-exclamation';
                setDownloadProgress(
                    Number(downloadBar.getAttribute('aria-valuenow') || 5),
                    'No se pudo completar la descarga.',
                    'Puedes intentarlo nuevamente; los filtros se conservaron.'
                );
                downloadElapsed.textContent = `Finalizado tras ${formatDuration(performance.now() - reportDownloadStartedAt)}`;
            }
        } finally {
            if (reportDownloadTimer !== null) window.clearInterval(reportDownloadTimer);
            reportDownloadTimer = null;
            if (reportDownloadRequest === requestController) reportDownloadRequest = null;
            downloadButton.disabled = !apiReady;
            downloadButton.querySelector('i').className = 'fa-solid fa-file-excel me-2';
        }
    };

    const setSummary = (summary = {}) => {
        document.getElementById('atlasExpedientesTotal').textContent = number(summary.total);
        document.getElementById('atlasExpedientesPending').textContent = number(summary.pendientes);
        document.getElementById('atlasExpedientesDelivered').textContent = number(summary.entregados);
        document.getElementById('atlasExpedientesNotDelivered').textContent = number(summary.no_entregados);
        document.getElementById('atlasExpedientesIncidents').textContent = number(summary.incidencias);
        document.getElementById('atlasExpedientesCorporate').textContent = number(summary.en_corporativo);
    };

    const initializeSelects = () => {
        const placeholders = new Map([
            [statusSelect, 'Todos los estatus'],
            [branchSelect, 'Todas las sucursales'],
            [managerSelect, 'Todos los gestores'],
            [originSelect, 'Todos los orígenes'],
        ]);
        placeholders.forEach((placeholder, select) => {
            window.jQuery(select).select2({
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

    const updateSelect = (select, items, valueKey, labelKey, emptyLabel) => {
        const selected = String(select.value || '');
        const options = [`<option value="">${escapeHtml(emptyLabel)}</option>`];
        (items || []).forEach((item) => {
            const value = valueKey ? item?.[valueKey] : item;
            const label = labelKey ? item?.[labelKey] : item;
            if (value === null || value === undefined || String(value) === '') return;
            options.push(`<option value="${escapeHtml(value)}">${escapeHtml(label)}</option>`);
        });
        select.innerHTML = options.join('');
        if ([...select.options].some((option) => option.value === selected)) select.value = selected;
        window.jQuery(select).trigger('change.select2');
    };

    const updateCatalogs = (catalogs = {}) => {
        const branches = Array.isArray(catalogs.sucursales) ? catalogs.sucursales : [];
        const managers = Array.isArray(catalogs.gestores) ? catalogs.gestores : [];
        const origins = (Array.isArray(catalogs.origenes_cambio) ? catalogs.origenes_cambio : [])
            .map((item) => typeof item === 'object' && item !== null
                ? String(item.valor || item.origen_cambio || '')
                : String(item || ''))
            .filter(Boolean)
            .map((value) => ({ value, label: changeOriginDefinition(value).label }));
        const signature = JSON.stringify({
            branches: branches.map((item) => [item?.fk_sucursal || '', item?.nombre || '']),
            managers: managers.map((item) => [item?.gestor_persona_id || '', item?.nombre || '']),
            origins: origins.map((item) => [item.value, item.label]),
        });
        if (signature === catalogSignature) return;
        catalogSignature = signature;
        updateSelect(branchSelect, branches, 'fk_sucursal', 'nombre', 'Todas las sucursales');
        updateSelect(managerSelect, managers, 'gestor_persona_id', 'nombre', 'Todos los gestores');
        updateSelect(originSelect, origins, 'value', 'label', 'Todos los orígenes');
    };

    const normalizeListingRows = (data = {}) => {
        const sourceRows = Array.isArray(data.filas) ? data.filas : [];
        const columns = Array.isArray(data.columnas) ? data.columnas : [];
        const isColumnar = data.formato === 'columnar' && columns.length > 0;
        const rows = new Array(sourceRows.length);
        for (let rowIndex = 0; rowIndex < sourceRows.length; rowIndex++) {
            const sourceRow = sourceRows[rowIndex];
            let row = sourceRow;
            if (isColumnar) {
                row = {};
                for (let columnIndex = 0; columnIndex < columns.length; columnIndex++) {
                    row[columns[columnIndex]] = sourceRow[columnIndex];
                }
            }
            rows[rowIndex] = row;
        }
        return rows;
    };

    const updateListingState = (data = {}) => {
        const pagination = data.paginacion || {};
        const filteredTotal = Number(pagination.total_filtrados ?? data.resumen?.total ?? 0);
        const total = Number(pagination.total_registros ?? filteredTotal);
        lastFilteredTotal = filteredTotal;
        const period = data.periodo || {};
        const scope = period.fecha_inicio
            ? `${period.fecha_inicio} a ${period.fecha_fin || 'hoy'}`
            : `Hist\u00f3rico hasta ${period.fecha_fin || 'hoy'}`;
        const sourceUpdatedAt = data.cache?.fuente_actualizada_en || data.cache?.actualizada_en;
        const updatedLabel = sourceUpdatedAt ? ` \u00b7 Actualizado ${dateTime(sourceUpdatedAt)}` : '';

        setSummary(data.resumen || {});
        updateCatalogs(data.catalogos || {});
        document.getElementById('atlasExpedientesMeta').textContent =
            `${number(filteredTotal)} de ${number(total)} expediente(s) \u00b7 ${scope}${updatedLabel}`;
    };

    const fetchListing = async (request, callback) => {
        if (!apiReady) {
            callback({ draw: request.draw, data: [], recordsTotal: 0, recordsFiltered: 0 });
            document.getElementById('atlasExpedientesMeta').textContent = 'Servicio no disponible';
            return;
        }

        listRequest?.abort();
        const requestController = new AbortController();
        const refreshRequested = forceRefresh;
        forceRefresh = false;
        listRequest = requestController;
        refreshButton.disabled = true;

        const pageSize = Math.max(10, Math.min(100, Number(request.length || 25)));
        const params = new URLSearchParams({
            page: String(Math.floor(Number(request.start || 0) / pageSize) + 1),
            page_size: String(pageSize),
        });
        if (startInput.value) params.set('fecha_inicio', startInput.value);
        if (endInput.value) params.set('fecha_fin', endInput.value);
        if (statusSelect.value) params.set('estatus', statusSelect.value);
        if (branchSelect.value) params.set('fk_sucursal', branchSelect.value);
        if (managerSelect.value) params.set('gestor_persona_id', managerSelect.value);
        if (originSelect.value) params.set('origen_cambio', originSelect.value);
        const search = String(request.search?.value || '').trim();
        if (search) params.set('search', search);
        if (refreshRequested) params.set('actualizar', '1');

        try {
            const response = await fetch(`/Atlas/getExpedientes?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: requestController.signal,
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                const detail = Array.isArray(payload.detail)
                    ? payload.detail.map((item) => item?.msg || String(item)).join(' | ')
                    : payload.detail;
                throw new Error(
                    payload.mensaje
                    || payload.message
                    || detail
                    || 'API-COMERCIAL devolvio un error.'
                );
            }
            if (listRequest !== requestController) return;

            const data = payload.datos || payload.data || {};
            const pagination = data.paginacion || {};
            const rows = normalizeListingRows(data);
            const total = Number(pagination.total_registros ?? rows.length);
            const filtered = Number(pagination.total_filtrados ?? total);
            updateListingState(data);
            callback({
                draw: request.draw,
                data: rows,
                recordsTotal: total,
                recordsFiltered: filtered,
            });
            if (refreshRequested && data.cache?.advertencia) {
                showError(data.cache.advertencia);
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            callback({ draw: request.draw, data: [], recordsTotal: 0, recordsFiltered: 0 });
            document.getElementById('atlasExpedientesMeta').textContent = 'No disponible';
            showError(error.message || 'No se pudieron consultar los expedientes.');
        } finally {
            if (listRequest === requestController) {
                listRequest = null;
                refreshButton.disabled = false;
            }
        }
    };

    const rowActions = (row) => {
        const creditId = Number(row.credito_id || 0);
        const current = String(row.estatus || 'pendiente');
        const action = (name, title, icon, css) => `
            <button type="button" class="btn btn-sm ${css} atlas-expedientes-icon-btn"
                    data-exp-action="${name}" data-exp-credit="${creditId}" title="${title}" aria-label="${title}"
                    ${current === name ? 'disabled' : ''}>
                <i class="fa-solid ${icon}"></i>
            </button>`;
        return `<div class="atlas-expedientes-actions">
            ${action('entregado', 'Marcar recolectado', 'fa-check', 'btn-label-success')}
            ${action('no_entregado', 'Marcar no recolectado', 'fa-xmark', 'btn-label-danger')}
            ${action('incidencia', 'Registrar incidencia', 'fa-triangle-exclamation', 'btn-label-warning')}
            ${action('en_corporativo', 'Marcar expediente en corporativo', 'fa-building', 'btn-label-primary')}
            <button type="button" class="btn btn-sm btn-label-primary atlas-expedientes-icon-btn"
                    data-exp-action="detalle" data-exp-credit="${creditId}" title="Ver expediente" aria-label="Ver expediente">
                <i class="fa-solid fa-eye"></i>
            </button>
        </div>`;
    };

    const loadDataTable = () => {
        table = window.jQuery('#atlasExpedientesTable').DataTable({
            processing: false,
            serverSide: true,
            deferRender: true,
            ajax: fetchListing,
            responsive: false,
            autoWidth: false,
            ordering: false,
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            searchDelay: 300,
            columns: [
                {
                    data: null,
                    render: (_data, type, row) => {
                        if (type !== 'display') return row.numero_credito || row.credito_id;
                        return `<div class="atlas-expedientes-main">#${escapeHtml(row.numero_credito || row.credito_id)}</div>
                            <div class="atlas-expedientes-sub">ID oferta ${escapeHtml(row.credito_id)}</div>`;
                    },
                },
                {
                    data: null,
                    searchable: false,
                    render: (_data, type, row) => {
                        if (type !== 'display') return row.gestor_nombre || '';
                        return `<div class="atlas-expedientes-main"><i class="fa-solid fa-user-tie text-primary me-1"></i>${escapeHtml(row.gestor_nombre || 'Sin gestor asignado')}</div>
                            <div class="atlas-expedientes-sub">${row.gestor_persona_id ? `ID persona ${escapeHtml(row.gestor_persona_id)}` : 'Sin asignaci&oacute;n activa'}</div>`;
                    },
                },
                {
                    data: null,
                    searchable: false,
                    render: (_data, type, row) => {
                        if (type !== 'display') return row.sucursal;
                        return `<div class="atlas-expedientes-main">${escapeHtml(row.sucursal || 'Sin sucursal')}</div>
                            <div class="atlas-expedientes-sub">Sucursal ${escapeHtml(row.fk_sucursal || 'Sin dato')}</div>`;
                    },
                },
                {
                    data: null,
                    searchable: false,
                    render: (_data, type, row) => {
                        if (type !== 'display') return row.etapa_credito;
                        return `<div class="atlas-expedientes-main">${escapeHtml(row.etapa_credito || 'Sin etapa')}</div>
                            <div class="atlas-expedientes-sub">${escapeHtml(row.oferta_estatus || '')}</div>`;
                    },
                },
                {
                    data: 'monto_financiar',
                    className: 'text-end',
                    searchable: false,
                    render: (value, type) => type === 'display' ? `<strong>${money(value)}</strong>` : Number(value || 0),
                },
                {
                    data: 'estatus',
                    searchable: false,
                    render: (value, type) => type === 'display' ? statusBadge(value) : value,
                },
                {
                    data: 'origen_cambio',
                    defaultContent: 'legacy',
                    searchable: false,
                    render: (value, type) => type === 'display' ? changeOriginBadge(value) : value,
                },
                {
                    data: 'fecha_activacion_s2',
                    searchable: false,
                    render: (value, type, row) => {
                        if (type !== 'display') return value || '';
                        return `<div class="atlas-expedientes-main">${escapeHtml(dateTime(value))}</div>
                            <div class="atlas-expedientes-sub">Actualizaci&oacute;n ${escapeHtml(dateTime(row.fecha_estado))}</div>`;
                    },
                },
                {
                    data: null,
                    className: 'text-end',
                    searchable: false,
                    render: (_data, type, row) => type === 'display' ? rowActions(row) : '',
                },
            ],
            language: {
                emptyTable: 'No hay expedientes para los filtros seleccionados',
                info: 'Mostrando de _START_ a _END_ de _TOTAL_ expedientes',
                infoEmpty: 'Sin expedientes para mostrar',
                infoFiltered: '',
                zeroRecords: 'No se encontraron expedientes',
                lengthMenu: 'Mostrar _MENU_ expedientes',
                search: 'Buscar:',
                searchPlaceholder: 'Credito, gestor o sucursal...',
                paginate: {
                    first: 'Primero',
                    last: 'Ultimo',
                    next: 'Siguiente',
                    previous: 'Anterior',
                },
            },
        });
    };

    const currentRow = (creditId) => {
        if (!table) return null;
        return table.row((_index, row) => Number(row.credito_id) === Number(creditId)).data() || null;
    };

    const visibleCreditIds = () => {
        if (!table) return [];
        return table.rows({ page: 'current' }).data().toArray()
            .map((row) => Number(row?.credito_id || 0))
            .filter((creditId, index, values) => creditId > 0 && values.indexOf(creditId) === index)
            .slice(0, 100);
    };

    const syncVisibleStatuses = async ({ force = false } = {}) => {
        if (!apiReady || !table || document.hidden || visibleStatusSyncRequest) return;
        const creditIds = visibleCreditIds();
        if (!creditIds.length) return;
        const signature = creditIds.join(',');
        const now = Date.now();
        if (
            !force
            && signature === visibleStatusSyncSignature
            && now - visibleStatusSyncedAt < visibleStatusSyncInterval
        ) {
            return;
        }

        const controller = new AbortController();
        visibleStatusSyncRequest = controller;
        visibleStatusSyncSignature = signature;
        visibleStatusSyncedAt = now;
        try {
            const response = await fetch('/Atlas/sincronizarExpedientesVisibles', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ credito_ids: creditIds }),
                cache: 'no-store',
                signal: controller.signal,
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) return;
            if (Number(payload?.datos?.cambios || 0) > 0 && table) {
                table.ajax.reload(null, false);
            }
        } catch (error) {
            if (error?.name !== 'AbortError') {
                console.warn('No se pudieron sincronizar los estatus visibles de Expedientes.');
            }
        } finally {
            if (visibleStatusSyncRequest === controller) {
                visibleStatusSyncRequest = null;
            }
        }
    };

    const scheduleVisibleStatusSync = (delay = 400) => {
        if (visibleStatusSyncDelay !== null) window.clearTimeout(visibleStatusSyncDelay);
        visibleStatusSyncDelay = window.setTimeout(() => {
            visibleStatusSyncDelay = null;
            void syncVisibleStatuses();
        }, delay);
    };

    const updateLocalStatus = (creditId, status) => {
        const changedAt = new Date().toISOString();
        const update = {
            estatus: status,
            estatus_label: statusDefinition(status).label,
            origen_cambio: 'sparta_manual',
            fecha_estado: changedAt,
        };
        table?.rows((_index, row) => Number(row.credito_id) === Number(creditId)).every(function () {
            const row = this.data();
            Object.assign(row, update);
            this.data(row).invalidate();
        });
        table?.draw(false);
    };

    const postMovement = async (creditId, action, values = {}) => {
        if (saving) return;
        saving = true;
        const submitButton = document.getElementById('atlasExpedientesMovementSubmit');
        submitButton.disabled = true;
        try {
            const response = await fetch('/Atlas/registrarMovimientoExpediente', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    credito_id: Number(creditId),
                    accion: action,
                    motivo: values.motivo || null,
                    comentario: values.comentario || null,
                    evidencia_url: values.evidencia_url || null,
                    request_id: requestId(),
                }),
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.mensaje || 'No se pudo guardar el movimiento.');
            }
            if (document.activeElement instanceof HTMLElement) document.activeElement.blur();
            movementModal?.hide();
            showSuccess(payload.mensaje);
            updateLocalStatus(creditId, action);
        } catch (error) {
            showError(error.message || 'No se pudo guardar el movimiento.');
        } finally {
            saving = false;
            submitButton.disabled = false;
        }
    };

    const markDelivered = async (row) => {
        const label = `#${row.numero_credito || row.credito_id}`;
        const confirmed = typeof Swal === 'undefined'
            ? window.confirm(`Marcar el credito ${label} como recolectado?`)
            : await Swal.fire({
                icon: 'question',
                title: 'Confirmar recolecci\u00f3n',
                html: `El expediente del cr&eacute;dito <strong>${escapeHtml(label)}</strong> quedar&aacute; registrado como recolectado.`,
                showCancelButton: true,
                confirmButtonText: 'Confirmar recolecci\u00f3n',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#16a34a',
            }).then((result) => Boolean(result.isConfirmed));
        if (confirmed) await postMovement(row.credito_id, 'entregado');
    };

    const markCorporate = async (row) => {
        const label = `#${row.numero_credito || row.credito_id}`;
        const confirmed = typeof Swal === 'undefined'
            ? window.confirm(`Marcar el credito ${label} como expediente en corporativo?`)
            : await Swal.fire({
                icon: 'question',
                title: 'Confirmar expediente en corporativo',
                html: `El expediente del cr&eacute;dito <strong>${escapeHtml(label)}</strong> dejar&aacute; de mostrarse en Atlas m&oacute;vil.`,
                showCancelButton: true,
                confirmButtonText: 'Confirmar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#7c3aed',
            }).then((result) => Boolean(result.isConfirmed));
        if (confirmed) await postMovement(row.credito_id, 'en_corporativo');
    };

    const openMovement = (row, action) => {
        const definitions = {
            no_entregado: {
                title: 'Registrar no recolectado',
                placeholder: 'Ej. El expediente no estaba disponible',
            },
            incidencia: {
                title: 'Registrar incidencia',
                placeholder: 'Ej. Factura con motocicleta diferente o nombre incorrecto',
            },
        };
        const definition = definitions[action];
        if (!definition) return;
        movementForm.reset();
        movementForm.classList.remove('was-validated');
        document.getElementById('atlasExpedientesMovementCredit').value = row.credito_id;
        document.getElementById('atlasExpedientesMovementAction').value = action;
        document.getElementById('atlasExpedientesMovementTitle').textContent = definition.title;
        document.getElementById('atlasExpedientesMovementMeta').textContent =
            `Credito #${row.numero_credito || row.credito_id} - ${row.gestor_nombre || 'Sin gestor asignado'}`;
        document.getElementById('atlasExpedientesMovementReason').placeholder = definition.placeholder;
        movementModal?.show();
    };

    const detailItem = (label, value) => `
        <div class="atlas-expedientes-detail-item">
            <div class="atlas-expedientes-detail-label">${escapeHtml(label)}</div>
            <div class="atlas-expedientes-detail-value">${escapeHtml(value ?? 'Sin dato')}</div>
        </div>`;

    const renderDetail = (data) => {
        const expediente = data.expediente || {};
        const history = Array.isArray(data.bitacora) ? data.bitacora : [];
        const events = history.length
            ? history.map((event) => `
                <article class="atlas-expedientes-event">
                    <div class="atlas-expedientes-event-head">
                        <div>
                            <div class="atlas-expedientes-event-title">
                                ${statusBadge(event.estatus_anterior)}
                                <i class="fa-solid fa-arrow-right mx-2 text-muted"></i>
                                ${statusBadge(event.estatus_nuevo)}
                                ${changeOriginBadge(event.origen_cambio)}
                            </div>
                            <div class="atlas-expedientes-event-meta mt-2">
                                ${escapeHtml(event.usuario_nombre || 'Usuario Sparta')} - ${escapeHtml(dateTime(event.fecha_evento))}
                            </div>
                            <div class="atlas-expedientes-event-meta mt-1">
                                ${escapeHtml(event.cliente_nombre || 'Cliente sin nombre')} - ${escapeHtml(event.sucursal || 'Sin sucursal')}
                                ${event.etapa_credito ? ` - ${escapeHtml(event.etapa_credito)}` : ''}
                            </div>
                        </div>
                        <span class="badge bg-label-secondary">Movimiento #${escapeHtml(event.id)}</span>
                    </div>
                    ${event.motivo ? `<div class="atlas-expedientes-event-text"><strong>Motivo:</strong> ${escapeHtml(event.motivo)}</div>` : ''}
                    ${event.comentario ? `<div class="atlas-expedientes-event-text"><strong>Comentario:</strong> ${escapeHtml(event.comentario)}</div>` : ''}
                    ${safeEvidenceLink(event.evidencia_url)}
                </article>`).join('')
            : '<div class="alert alert-secondary mb-0">El expediente aun no tiene movimientos registrados.</div>';

        const detailContent = document.getElementById('atlasExpedientesDetailContent');
        document.getElementById('atlasExpedientesDetailMeta').textContent =
            `Credito #${expediente.numero_credito || expediente.credito_id || ''}`;
        document.getElementById('atlasExpedientesDetailGestor').textContent =
            expediente.gestor_nombre || 'Sin gestor asignado';
        document.getElementById('atlasExpedientesDetailGestorMeta').textContent = expediente.gestor_persona_id
            ? `ID persona ${expediente.gestor_persona_id}`
            : 'Sin asignacion operativa';
        detailContent.innerHTML = `
            <div class="atlas-expedientes-detail-grid">
                ${detailItem('ID credito', expediente.credito_id)}
                ${detailItem('ID cliente', expediente.cliente_id)}
                ${detailItem('Cliente', expediente.cliente_nombre)}
                ${detailItem('Sucursal', expediente.sucursal)}
                ${detailItem('ID sucursal', expediente.fk_sucursal)}
                ${detailItem('Etapa del credito', expediente.etapa_credito)}
                ${detailItem('Monto a financiar', money(expediente.monto_financiar))}
                ${detailItem('Alta del credito', dateTime(expediente.fecha_credito))}
                ${detailItem('Activacion S2Credit', dateTime(expediente.fecha_activacion_s2))}
                <div class="atlas-expedientes-detail-item">
                    <div class="atlas-expedientes-detail-label">Estatus actual</div>
                    <div class="atlas-expedientes-detail-value">${statusBadge(expediente.estatus)} ${changeOriginBadge(expediente.origen_cambio)}</div>
                </div>
            </div>
            <h3 class="h6 fw-bold mb-3">Bitacora de movimientos</h3>
            <div class="atlas-expedientes-timeline">${events}</div>`;
    };

    const openDetail = async (creditId) => {
        document.getElementById('atlasExpedientesDetailMeta').textContent = `Credito #${creditId}`;
        document.getElementById('atlasExpedientesDetailGestor').textContent = 'Consultando gestor...';
        document.getElementById('atlasExpedientesDetailGestorMeta').textContent = '';
        document.getElementById('atlasExpedientesDetailContent').innerHTML =
            '<div class="py-5 text-center text-muted fw-semibold"><span class="spinner-border spinner-border-sm me-2"></span>Consultando expediente...</div>';
        detailModal?.show();
        try {
            const response = await fetch(`/Atlas/getExpedienteDetalle?credito_id=${encodeURIComponent(creditId)}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.mensaje || 'No se pudo consultar el expediente.');
            }
            const detail = payload.datos || {};
            const freshExpediente = detail.expediente || {};
            const listedExpediente = currentRow(creditId);
            const statusChanged = listedExpediente
                && (
                    String(listedExpediente.estatus || '') !== String(freshExpediente.estatus || '')
                    || String(listedExpediente.origen_cambio || '') !== String(freshExpediente.origen_cambio || '')
                    || String(listedExpediente.fecha_estado || '') !== String(freshExpediente.fecha_estado || '')
                );
            renderDetail(detail);
            if (statusChanged) table?.ajax.reload(null, false);
        } catch (error) {
            document.getElementById('atlasExpedientesDetailGestor').textContent = 'No disponible';
            document.getElementById('atlasExpedientesDetailGestorMeta').textContent = '';
            document.getElementById('atlasExpedientesDetailContent').innerHTML =
                `<div class="alert alert-danger mb-0">${escapeHtml(error.message || 'No se pudo consultar el expediente.')}</div>`;
        }
    };

    const uploadLayout = async (event) => {
        event.preventDefault();
        const fileInput = document.getElementById('atlasExpedientesImportFile');
        if (!fileInput.files?.length) {
            fileInput.classList.add('is-invalid');
            return;
        }

        fileInput.classList.remove('is-invalid');
        importSubmitButton.disabled = true;
        const originalContent = importSubmitButton.innerHTML;
        importSubmitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando';
        try {
            const response = await fetch('/Atlas/importarExpedientes', {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(importForm),
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.mensaje || 'No se pudo procesar el layout.');
            }

            const summary = payload.datos || {};
            const updatedCount = Number(summary.actualizados || 0);
            const unchangedCount = Number(summary.sin_cambios || 0);
            const processedCount = Number(summary.ya_procesados || 0);
            if (document.activeElement instanceof HTMLElement) document.activeElement.blur();
            importModal?.hide();
            importForm.reset();
            table?.ajax.reload(null, false);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: updatedCount > 0 ? 'Layout aplicado' : 'Estatus sincronizado',
                    html: `<strong>${number(updatedCount)}</strong> actualizado(s) &middot; `
                        + `<strong>${number(unchangedCount)}</strong> ya ten&iacute;a(n) ese estatus &middot; `
                        + `<strong>${number(processedCount)}</strong> ya procesado(s)`
                        + '<div class="small text-muted mt-2">La tabla ya muestra el resultado del layout.</div>',
                });
            }
        } catch (error) {
            showError(error.message || 'No se pudo procesar el layout.');
        } finally {
            importSubmitButton.disabled = false;
            importSubmitButton.innerHTML = originalContent;
        }
    };

    const applyServerFilters = () => {
        if (!validateDateRange(false) || !table) return;
        table.ajax.reload(null, true);
    };

    const initialize = () => {
        if (!window.jQuery?.fn?.DataTable || !window.jQuery?.fn?.select2) {
            showError('No se pudieron cargar los componentes de tabla y filtros.');
            return;
        }
        [movementModalElement, detailModalElement, importModalElement].forEach((modalElement) => {
            if (modalElement && modalElement.parentElement !== document.body) {
                document.body.appendChild(modalElement);
            }
        });
        movementModal = typeof bootstrap !== 'undefined'
            ? bootstrap.Modal.getOrCreateInstance(movementModalElement)
            : null;
        detailModal = typeof bootstrap !== 'undefined'
            ? bootstrap.Modal.getOrCreateInstance(detailModalElement)
            : null;
        importModal = typeof bootstrap !== 'undefined'
            ? bootstrap.Modal.getOrCreateInstance(importModalElement)
            : null;
        initializeSelects();
        loadDataTable();
        window.jQuery('#atlasExpedientesTable')
            .off('draw.dt.atlasExpedientesStatusSync')
            .on('draw.dt.atlasExpedientesStatusSync', () => scheduleVisibleStatusSync());
        visibleStatusSyncTimer = window.setInterval(() => {
            void syncVisibleStatuses();
        }, visibleStatusSyncInterval);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) scheduleVisibleStatusSync(0);
        });
        window.addEventListener('focus', () => scheduleVisibleStatusSync(0));
        window.addEventListener('beforeunload', () => {
            if (visibleStatusSyncTimer !== null) window.clearInterval(visibleStatusSyncTimer);
            if (visibleStatusSyncDelay !== null) window.clearTimeout(visibleStatusSyncDelay);
            visibleStatusSyncRequest?.abort();
            reportDownloadRequest?.abort();
        }, { once: true });

        window.jQuery([statusSelect, branchSelect, managerSelect, originSelect])
            .off('change.atlasExpedientes')
            .on('change.atlasExpedientes', applyServerFilters);
        [startInput, endInput].forEach((input) => input.addEventListener('change', applyServerFilters));
        refreshButton.addEventListener('click', () => {
            if (!validateDateRange(true) || !table) return;
            forceRefresh = true;
            table.ajax.reload(null, false);
        });
        downloadButton.disabled = !apiReady;
        downloadButton.addEventListener('click', downloadHistoricalReport);
        document.getElementById('atlasExpedientesClear').addEventListener('click', () => {
            startInput.value = initialStart;
            endInput.value = initialEnd;
            [statusSelect, branchSelect, managerSelect, originSelect].forEach((select) => {
                window.jQuery(select).val('').trigger('change.select2');
            });
            table.search('').draw();
        });
        importOpenButton.disabled = !apiReady;
        importOpenButton.addEventListener('click', () => {
            importForm.reset();
            document.getElementById('atlasExpedientesImportFile').classList.remove('is-invalid');
            importModal?.show();
        });
        importForm.addEventListener('submit', uploadLayout);

        window.jQuery('#atlasExpedientesTable').on('click', '[data-exp-action]', async function () {
            const action = String(this.dataset.expAction || '');
            const creditId = Number(this.dataset.expCredit || 0);
            if (!creditId) return;
            if (action === 'detalle') {
                await openDetail(creditId);
                return;
            }
            const row = currentRow(creditId);
            if (!row) return;
            if (action === 'entregado') {
                await markDelivered(row);
                return;
            }
            if (action === 'en_corporativo') {
                await markCorporate(row);
                return;
            }
            openMovement(row, action);
        });

        movementForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const reason = document.getElementById('atlasExpedientesMovementReason').value.trim();
            if (reason.length < 5) {
                movementForm.classList.add('was-validated');
                document.getElementById('atlasExpedientesMovementReason').focus();
                return;
            }
            await postMovement(
                document.getElementById('atlasExpedientesMovementCredit').value,
                document.getElementById('atlasExpedientesMovementAction').value,
                {
                    motivo: reason,
                    comentario: document.getElementById('atlasExpedientesMovementComment').value.trim(),
                    evidencia_url: document.getElementById('atlasExpedientesMovementEvidence').value.trim(),
                }
            );
        });

    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
})();
</script>
