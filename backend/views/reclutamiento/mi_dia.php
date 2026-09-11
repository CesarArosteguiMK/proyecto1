<!-- Resumen operativo: los valores son actualizados desde los datos persistidos del módulo. -->
<section data-recruitment-section="today" class="recruitment-today">
    <div id="todayDashboardLoading" class="recruitment-today-loading d-flex flex-column align-items-center justify-content-center gap-2 mb-4" aria-busy="true">
        <img class="spinner-escudo" style="--sparta-spinner-size: 20px" src="/assets/img/spinner-escudo-espartano.webp" alt="Cargando resumen de Reclutamiento" role="status">
        <span class="small text-muted">Preparando el resumen operativo…</span>
    </div>

    <div id="todayDashboardContent" class="d-none">
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3"><article class="card shadow-sm recruitment-today-kpi h-100"><div class="card-body py-3 d-flex flex-column"><span class="badge rounded-pill bg-label-primary text-primary fw-bold mb-2 py-2 px-2 w-100">Vacantes activas</span><strong id="activeVacancies" class="sparta-metric-counter recruitment-kpi-value">0</strong><span class="small text-muted mt-auto">En operación</span></div></article></div>
            <div class="col-6 col-lg-3"><article class="card shadow-sm recruitment-today-kpi h-100"><div class="card-body py-3 d-flex flex-column"><span class="badge rounded-pill bg-label-warning text-warning fw-bold mb-2 py-2 px-2 w-100">Perfiles por revisar</span><strong id="pendingProfiles" class="sparta-metric-counter recruitment-kpi-value">0</strong><span class="small text-muted mt-auto">Pendientes de atención</span></div></article></div>
            <div class="col-6 col-lg-3"><article class="card shadow-sm recruitment-today-kpi h-100"><div class="card-body py-3 d-flex flex-column"><span class="badge rounded-pill bg-label-success text-success fw-bold mb-2 py-2 px-2 w-100">Campañas activas</span><strong id="scheduledCampaigns" class="sparta-metric-counter recruitment-kpi-value">0</strong><span class="small text-muted mt-auto">Listas o programadas</span></div></article></div>
            <div class="col-6 col-lg-3"><article class="card shadow-sm recruitment-today-kpi h-100"><div class="card-body py-3 d-flex flex-column"><span class="badge rounded-pill bg-label-info text-info fw-bold mb-2 py-2 px-2 w-100">Tiempo de respuesta</span><strong class="recruitment-kpi-value">1.2 d</strong><span class="small text-muted mt-auto">Promedio operativo</span></div></article></div>
        </div>

        <section class="mb-4">
            <div class="row g-3">
                <div class="col-6 col-lg-3"><article class="card recruitment-metric-card h-100"><div class="card-body"><small class="text-muted d-block">CV analizados</small><strong id="recruitmentAnalyzedCount" class="sparta-metric-counter fs-3 d-block mt-2">0</strong><small class="text-muted">Con evaluación guardada</small></div></article></div>
                <div class="col-6 col-lg-3"><article class="card recruitment-metric-card h-100"><div class="card-body"><small class="text-muted d-block">Coincidencia promedio</small><strong id="recruitmentAverageScore" class="sparta-metric-counter fs-3 d-block mt-2">—</strong><small class="text-muted">Perfiles analizados</small></div></article></div>
                <div class="col-6 col-lg-3"><article class="card recruitment-metric-card h-100"><div class="card-body"><small class="text-muted d-block">En entrevista</small><strong id="recruitmentInterviewCount" class="sparta-metric-counter fs-3 d-block mt-2">0</strong><small class="text-muted">Decisiones registradas</small></div></article></div>
                <div class="col-6 col-lg-3"><article class="card recruitment-metric-card h-100"><div class="card-body"><small class="text-muted d-block">Vacantes urgentes</small><strong id="recruitmentUrgentVacancies" class="sparta-metric-counter fs-3 d-block mt-2">0</strong><small class="text-muted">Requieren seguimiento</small></div></article></div>
            </div>
        </section>

        <div class="row g-4 mb-4">
            <div class="col-lg-7"><div class="card h-100"><div class="card-header"><p class="recruitment-overline mb-1">SELECCIÓN</p><h5 class="mb-0">Avance del proceso de selección</h5></div><div class="card-body" id="recruitmentFunnel"></div></div></div>
            <div class="col-lg-5"><div class="card h-100"><div class="card-header"><p class="recruitment-overline mb-1">ATRIBUCIÓN</p><h5 class="mb-0">Canales de registro de prospectos</h5></div><div class="card-body" id="recruitmentChannels"></div></div></div>
        </div>

        <section class="card mb-4" aria-labelledby="metaRecruitmentTitle">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div><p class="recruitment-overline mb-1">META ADS</p><h5 class="mb-0" id="metaRecruitmentTitle"><i class="fa-brands fa-meta me-2" aria-hidden="true"></i>Campañas de Reclutamiento</h5></div>
                <button class="btn btn-sm btn-outline-primary" type="button" data-recruitment-tab="campaigns">Ver campañas</button>
            </div>
            <div class="card-body">
                <div class="row g-3 align-items-center">
                    <div class="col-sm-4"><small class="text-muted d-block">Campañas activas</small><strong class="fs-3" id="metaRecruitmentCampaignCount">0</strong></div>
                    <div class="col-sm-4"><small class="text-muted d-block">Anuncios activos</small><strong class="fs-3" id="metaRecruitmentAdCount">0</strong></div>
                    <div class="col-sm-4"><small class="text-muted d-block">Última actualización</small><strong class="d-block" id="metaRecruitmentUpdatedAt">Sin sincronizar</strong></div>
                    <div class="col-12"><div id="metaRecruitmentCampaignList" class="small text-muted">Aún no hay campañas de Reclutamiento sincronizadas.</div></div>
                </div>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-lg-8"><div class="card h-100"><div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div><p class="recruitment-overline mb-1">ATENCIÓN REQUERIDA</p><h5 class="mb-0">Prioridades de hoy</h5></div><button class="btn btn-sm btn-outline-primary" data-recruitment-tab="candidates">Ver prospectos</button></div><div class="card-body"><div class="list-group list-group-flush"><button class="list-group-item list-group-item-action d-flex align-items-center justify-content-between" data-action="candidate" data-id="1"><span><strong>Mariana López</strong><small class="d-block text-muted">Ejecutivo de cobranza · Análisis pendiente</small></span><i class="bx bx-chevron-right"></i></button><button class="list-group-item list-group-item-action d-flex align-items-center justify-content-between" data-action="campaign" data-id="1"><span><strong>Vacantes de cobranza</strong><small class="d-block text-muted">Facebook · Lista para publicar</small></span><i class="bx bx-chevron-right"></i></button><button class="list-group-item list-group-item-action d-flex align-items-center justify-content-between" data-action="vacancy" data-id="1"><span><strong>Ejecutivo de cobranza</strong><small class="d-block text-muted">Monterrey · Prioridad urgente</small></span><i class="bx bx-chevron-right"></i></button></div></div></div></div>
            <div class="col-lg-4"><div class="card h-100"><div class="card-header"><p class="recruitment-overline mb-1">TRAZABILIDAD</p><h5 class="mb-0">Actividad reciente</h5></div><div class="card-body"><div id="recruitmentActivity"><div class="d-flex justify-content-center py-3"><img class="spinner-escudo" style="--sparta-spinner-size: 20px" src="/assets/img/spinner-escudo-espartano.webp" alt="Cargando actividad" role="status"></div></div></div></div></div>
        </div>
    </div>
</section>
