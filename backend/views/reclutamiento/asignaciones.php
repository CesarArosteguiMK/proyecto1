<section class="d-none" data-recruitment-section="assignments" data-asignaciones-root>
    <div class="prospect-kpi-grid" aria-label="Resumen de asignaciones">
        <div class="prospect-kpi sparta-metric-card sparta-metric-card--primary active" role="button" tabindex="0" data-assignment-dt-filter="all"><span class="prospect-kpi-label">Total asignados</span><strong id="assignmentTotalCount" class="sparta-metric-counter" aria-live="polite">0</strong></div>
        <div class="prospect-kpi sparta-metric-card sparta-metric-card--warning" role="button" tabindex="0" data-assignment-dt-filter="pending"><span class="prospect-kpi-label">Pendientes de revisión</span><strong id="assignmentPendingCount" class="sparta-metric-counter" aria-live="polite">0</strong></div>
        <div class="prospect-kpi sparta-metric-card sparta-metric-card--info" role="button" tabindex="0" data-assignment-dt-filter="review"><span class="prospect-kpi-label">En revisión</span><strong id="assignmentReviewCount" class="sparta-metric-counter" aria-live="polite">0</strong></div>
        <div class="prospect-kpi sparta-metric-card sparta-metric-card--primary" role="button" tabindex="0" data-assignment-dt-filter="interview"><span class="prospect-kpi-label">Entrevistas</span><strong id="assignmentInterviewCount" class="sparta-metric-counter" aria-live="polite">0</strong></div>
        <div class="prospect-kpi sparta-metric-card sparta-metric-card--danger" role="button" tabindex="0" data-assignment-dt-filter="closed"><span class="prospect-kpi-label">Cerrados</span><strong id="assignmentClosedCount" class="sparta-metric-counter" aria-live="polite">0</strong></div>
    </div>
    <div class="card recruitment-table-card">
        <div class="card-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 prospect-table-header">
            <div><h5 class="mb-1 d-flex align-items-center"><i class="fa-solid fa-clipboard-check me-2" aria-hidden="true"></i>Seguimiento de asignaciones</h5><small class="text-muted">Control de candidatos por etapa y responsable.</small></div>
            <span id="assignmentVisibleCount" class="badge bg-label-primary">0 registros</span>
        </div>
        <div class="table-responsive recruitment-table-responsive"><table id="recruitmentAssignmentsTable" class="dt-responsive table table-hover recruitment-table mb-0" data-recruitment-datatable data-recruitment-non-orderable="-1"><thead><tr><th>Candidato</th><th>Vacante</th><th>Coincidencia</th><th>Responsable</th><th>Etapa</th><th>Acciones</th></tr></thead><tbody id="assignmentRows"></tbody></table></div>
    </div>
</section>
