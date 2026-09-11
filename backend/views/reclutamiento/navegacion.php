<div class="recruitment-page-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Atracción de talento</h4>
            <p class="text-muted mb-0">Vacantes, prospectos y campañas en un mismo flujo.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="/caphum/seleccionPersonal" class="btn btn-outline-secondary"><i class="bx bx-arrow-back me-1"></i>Volver</a>
        </div>
    </div>

    <?php if (!empty($reclutamientoSimulacion)): ?>
    <div class="card recruitment-card mb-4" id="recruitmentSubsessionPanel">
        <div class="card-body d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 py-3">
            <div>
                <small class="text-muted d-block">Permisos de Reclutamiento (base local)</small>
                <strong id="recruitmentSubsessionLabel">Sesión administrativa</strong>
                <div class="small text-muted" id="recruitmentSubsessionDetail">La subsesión sólo afecta tablas locales de Reclutamiento.</div>
            </div>
            <div class="d-flex flex-column flex-md-row gap-2">
                <div><label class="form-label small mb-1" for="recruitmentSubsessionUser">Perfil de permisos</label><select class="form-select" id="recruitmentSubsessionUser"><option value="">Sesión administrativa</option></select></div>
                <div class="d-none" id="recruitmentSubsessionDirectivoGroup"><label class="form-label small mb-1" id="recruitmentSubsessionProfileLabel" for="recruitmentSubsessionDirectivo">Usuario de prueba</label><select class="form-select" id="recruitmentSubsessionDirectivo"><option value="">Selecciona un perfil</option></select></div>
            </div>
        </div>
        <div class="card-footer bg-transparent border-top-0 pt-0"><div class="small text-danger d-none" id="recruitmentSubsessionError"></div></div>
    </div>
    <?php endif; ?>

    <div class="nav-align-top mb-4">
        <ul class="nav nav-pills flex-column flex-sm-row flex-wrap gap-2 recruitment-tabs" role="tablist">
            <li class="nav-item"><button type="button" class="nav-link active" data-recruitment-tab="today">Mi día</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-recruitment-tab="vacancies">Vacantes</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-recruitment-tab="candidates">Prospectos</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-recruitment-tab="campaigns">Campañas</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-recruitment-tab="messages">Mensajes</button></li>
            <?php if (!empty($reclutamientoPuedeAdministrarRoles)): ?><li class="nav-item"><button type="button" class="nav-link" data-recruitment-tab="access">Roles y permisos</button></li><?php endif; ?>
        </ul>
    </div>

    <?php if (!empty($reclutamientoDiagnosticoLocal)): ?>
    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn btn-sm btn-outline-secondary" id="recruitmentSchemaDiagnostic"><i class="bx bx-data me-1"></i>Validar tablas del entorno corporativo</button>
    </div>
    <div class="modal fade" id="recruitmentSchemaDiagnosticModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Validación de tablas</h5><small class="text-muted">Consulta de estructura sin modificar datos.</small></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body" id="recruitmentSchemaDiagnosticResult"><div class="text-center py-4 text-muted">Listo para validar.</div></div>
            <div class="modal-footer"><button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cerrar</button></div>
        </div></div>
    </div>
    <?php endif; ?>
