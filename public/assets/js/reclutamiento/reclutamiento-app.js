document.addEventListener('DOMContentLoaded', function () {
    const ui = window.ReclutamientoUI;

    function prepararModalesReclutamiento() {
        [
            'newVacancyModal',
            'campaignComposerModal',
            'recruitmentDetailModal',
            'candidateCvModal',
            'canvaTemplateModal',
            'facebookDirectModal',
            'vacancyAuthorizationModal',
            'vacancyCancellationModal',
            'flyerTemplateModal',
            'flyerZoneModal',
            'flyerPreviewModal'
        ].forEach(function (id) {
            const modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.add('recruitment-modal');
            const dialog = modal.querySelector('.modal-dialog');
            if (dialog) dialog.classList.add('my-3', 'modal-fullscreen-sm-down');
            modal.querySelectorAll('.modal-content').forEach(function (element) { element.classList.add('border-0', 'rounded-4', 'shadow-lg'); });
            modal.querySelectorAll('.modal-header').forEach(function (element) { element.classList.add('bg-body-tertiary', 'border-bottom', 'px-4', 'py-3'); });
            modal.querySelectorAll('.modal-title').forEach(function (element) { element.classList.add('fw-semibold', 'text-dark'); });
            modal.querySelectorAll('.modal-footer').forEach(function (element) { element.classList.add('border-top', 'gap-2', 'px-4', 'py-3'); });
            modal.querySelectorAll('.modal-footer .btn').forEach(function (element) { element.classList.add('px-4'); });
        });
    }

    prepararModalesReclutamiento();

    const state = {
        vacancies: [
            { id: 1, role: 'Ejecutivo de cobranza', location: 'Monterrey', priority: 'Urgente', status: 'Publicada', candidates: 18 },
            { id: 2, role: 'Analista de soporte', location: 'Guadalajara', priority: 'Normal', status: 'En revisión', candidates: 9 },
            { id: 3, role: 'Coordinador de operaciones', location: 'Ciudad de México', priority: 'Alta', status: 'Activa', candidates: 12 }
        ],
        candidates: [
            { id: 1, name: 'Mariana López', role: 'Ejecutivo de cobranza', score: 92, stage: 'Por revisar', source: 'Facebook' },
            { id: 2, name: 'Diego Hernández', role: 'Analista de soporte', score: 86, stage: 'Entrevista', source: 'WhatsApp' },
            { id: 3, name: 'Karla Méndez', role: 'Ejecutivo de cobranza', score: 79, stage: 'Por revisar', source: 'Instagram' }
        ],
        campaigns: [
            { id: 1, name: 'Vacantes de cobranza', channel: 'Facebook', date: 'Hoy, 16:00', status: 'Lista para publicar' },
            { id: 2, name: 'Analista de soporte', channel: 'Instagram', date: 'En 2 días', status: 'Programada' },
            { id: 3, name: 'Coordinación operativa', channel: 'Facebook', date: 'Pendiente', status: 'En preparación' }
        ],
        messages: [],
        roles: [
            { id: 'administrator', name: 'Administrador', description: 'Configuración integral y control del módulo.', permissions: ['dashboard', 'vacancies', 'candidates', 'campaigns', 'messages', 'leader_review', 'assignments', 'metrics', 'roles'] },
            { id: 'manager', name: 'Directivo', description: 'Opera vacantes, prospectos y seguimiento; no administra campañas, mensajes ni roles.', permissions: ['dashboard', 'vacancies', 'candidates', 'assignments', 'metrics'] },
            { id: 'leader', name: 'Líder', description: 'Revisa exclusivamente los perfiles que le fueron asignados.', permissions: ['dashboard', 'leader_review'] },
            { id: 'coordinator', name: 'Coordinador', description: 'Da seguimiento, asigna líderes y supervisa la operación.', permissions: ['dashboard', 'vacancies', 'candidates', 'campaigns', 'messages', 'leader_review', 'assignments', 'metrics'] },
            { id: 'analyst', name: 'Analista', description: 'Consulta, registra prospectos y gestiona conversaciones.', permissions: ['dashboard', 'candidates', 'messages'] }
        ]
    };

    function aplicarDatosServidor(data) {
        const permisosPorRol = (data.rolPermisos || []).reduce(function (map, item) {
            (map[item.rol_id] = map[item.rol_id] || []).push(item.permiso_id);
            return map;
        }, {});
        state.vacancies = data.vacantes || [];
        state.locations = data.ubicaciones || [];
        state.departments = data.departamentos || [];
        state.organizationalAreas = data.areas_organizacionales || [];
        state.organizationalDirections = data.direcciones_organizacionales || [];
        state.positions = data.puestos || [];
        state.benefits = data.beneficiosVacante || [];
        state.requirementCatalog = data.requisitosCatalogo || [];
        state.catalogJobRequirements = data.requisitosCatalogoPuesto || [];
        state.catalogJobBenefits = data.beneficiosCatalogoPuesto || [];
        state.vacancyJobCatalog = data.catalogoPuestosVacante || [];
        state.jobProfiles = data.perfilesPuesto || [];
        state.jobRequirements = data.requisitosPuesto || [];
        state.candidates = data.candidatos || [];
        state.discarded = data.descartados || [];
        state.campaigns = data.campanias || [];
        state.canvaTemplates = data.plantillasCanva || [];
        state.plantillasFlyer = data.plantillasFlyer || [];
        state.messages = data.mensajes || [];
        state.directPublications = data.publicacionesDirectas || [];
        state.activity = data.actividad || [];
        state.parameters = data.parametros || [];
        state.roles = (data.roles || []).map(function (role) {
            return {
                id: Number(role.id),
                key: role.clave || role.key || '',
                name: role.nombre || role.name || '',
                description: role.descripcion || role.description || '',
                isBase: Number(role.es_base || 0) === 1,
                permissions: permisosPorRol[role.id] || []
            };
        });
        state.permissionCatalog = data.permisos || [];
    }
    aplicarDatosServidor(window.RECLUTAMIENTO_INITIAL || {});
    const clavesRolVacantes = (window.RECLUTAMIENTO_ACCESS && window.RECLUTAMIENTO_ACCESS.roles || []).map(function (rol) { return String(rol.clave || '').toLowerCase(); });
    const claveRolActivoVacantes = String((window.RECLUTAMIENTO_SUBSESION || {}).rol_clave || '').toLowerCase();
    const clavesRolActivasVacantes = claveRolActivoVacantes ? [claveRolActivoVacantes] : clavesRolVacantes;
    const direccionActivaVacantes = String((window.RECLUTAMIENTO_SUBSESION || {}).direccion_organizacional_nombre || '').trim().toLowerCase();
    const puedeAutorizarVacante = claveRolActivoVacantes === 'gestor' || (!claveRolActivoVacantes && clavesRolVacantes.length === 1 && clavesRolVacantes[0] === 'gestor');
    function puedeCancelarVacante(item) {
        if (clavesRolActivasVacantes.includes('administrador')) return true;
        if (clavesRolActivasVacantes.includes('gestor')) return direccionActivaVacantes !== '' && String(item.direccion_organizacional_nombre || '').trim().toLowerCase() === direccionActivaVacantes;
        return Number(item.is_cobranza || 0) === 1
            ? clavesRolActivasVacantes.includes('coordinador_cobranza')
            : clavesRolActivasVacantes.includes('coordinador');
    }
    const puedeEditarSueldoVacante = (window.RECLUTAMIENTO_ACCESS && window.RECLUTAMIENTO_ACCESS.roles || []).some(function (rol) { return ['administrador', 'coordinador', 'coordinador_cobranza'].includes(String(rol.clave || '').toLowerCase()); });

    // Los diálogos del flujo de Vacantes requieren una decisión explícita.
    // No se cierran al pulsar el fondo ni mediante Escape.
    const modalVacanteOptions = { backdrop: 'static', keyboard: false };
    const detailModal = new bootstrap.Modal(document.getElementById('recruitmentDetailModal'), modalVacanteOptions);
    const vacancyModal = new bootstrap.Modal(document.getElementById('newVacancyModal'), modalVacanteOptions);
    const campaignModal = new bootstrap.Modal(document.getElementById('campaignComposerModal'));
    const cvModal = new bootstrap.Modal(document.getElementById('candidateCvModal'));
    const cvUploadOriginalMarkup = document.getElementById('cvUploadPanel').innerHTML;
    const content = document.getElementById('recruitmentDetailContent');
    let selectedThreadId = null;
    let cvRead = false;
    let currentCvCandidateId = null;
    let currentCvFile = null;
    let currentCvAlreadyReviewed = false;
    let selectedRoleId = state.roles.length ? state.roles[0].id : null;
    let assignmentFilter = 'all';
    let assignmentSearch = '';
    const recruitmentViewStateKey = 'sparta.reclutamiento.vista';

    /* Conserva el contexto visual cuando una operación necesita actualizar datos desde el servidor. */
    function guardarVistaActual() {
        const activeTab = document.querySelector('[data-recruitment-tab].active');
        sessionStorage.setItem(recruitmentViewStateKey, JSON.stringify({
            tab: activeTab ? activeTab.dataset.recruitmentTab : 'today',
            messageFilter: (document.querySelector('[data-message-filter].active') || {}).dataset?.messageFilter || 'all',
            threadId: selectedThreadId || null
        }));
    }

    function recargarConVistaActual() {
        guardarVistaActual();
        return fetch('/reclutamiento/datos')
            .then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo actualizar Reclutamiento.');
                    return data.datos || {};
                });
            })
            .then(function (data) {
                aplicarDatosServidor(data);
                renderAll();
                restaurarVistaActual();
            });
    }

    function restaurarVistaActual() {
        try {
            const saved = JSON.parse(sessionStorage.getItem(recruitmentViewStateKey) || 'null');
            if (!saved) return;
            const tab = document.querySelector('[data-recruitment-tab="' + saved.tab + '"]:not(.d-none)');
            if (tab) tab.click();
            if (saved.tab === 'messages') {
                const filter = document.querySelector('[data-message-filter="' + (saved.messageFilter || 'all') + '"]');
                if (filter) filter.click();
                if (saved.threadId) {
                    const thread = document.querySelector('[data-thread="' + saved.threadId + '"]');
                    if (thread) thread.click();
                }
            }
            sessionStorage.removeItem(recruitmentViewStateKey);
        } catch (error) {
            sessionStorage.removeItem(recruitmentViewStateKey);
        }
    }

    function badgeClass(value) {
        if (ui) {
            const container = document.createElement('div');
            container.innerHTML = ui.badge(value);
            return container.firstChild.className.replace('badge ', '');
        }
        if (['Urgente', 'Lista para publicar'].includes(value)) return 'bg-label-danger';
        if (['Alta', 'En revisión', 'Por revisar', 'En preparación'].includes(value)) return 'bg-label-warning';
        if (['Publicada', 'Activa', 'Programada', 'Entrevista'].includes(value)) return 'bg-label-success';
        return 'bg-label-secondary';
    }

    function renderTable(target, rows) {
        if (ui) {
            const columns = { vacancies: 6, candidates: 5, campaigns: 5 };
            ui.renderRows('[data-table="' + target + '"]', rows, { colspan: columns[target] || 1 });
            return;
        }
        document.querySelectorAll('[data-table="' + target + '"]').forEach(function (table) { table.innerHTML = rows; });
    }

    let firstTodayMetricsRender = true;

    function setTodayMetric(id, value, suffix) {
        const element = document.getElementById(id);
        if (!element) return;
        if (window.SpartaMetricCounter && typeof window.SpartaMetricCounter.animate === 'function') {
            if (firstTodayMetricsRender) {
                element.dataset.spartaMetricValue = '0';
                element.textContent = '0';
            }
            window.requestAnimationFrame(function () {
                window.SpartaMetricCounter.animate(element, Number(value) || 0, { suffix: suffix || '', duration: 850 });
            });
            return;
        }
        element.textContent = String(value) + (suffix || '');
    }

    function renderAll() {
        const todayLoading = document.getElementById('todayDashboardLoading');
        const todayContent = document.getElementById('todayDashboardContent');
        if (todayLoading) { todayLoading.classList.add('d-none'); todayLoading.removeAttribute('aria-busy'); }
        if (todayContent) todayContent.classList.remove('d-none');
        const priorityRank = { urgente: 0, alta: 1, normal: 2 };
        const requestedAtValue = function (vacancy) {
            const value = String((vacancy || {}).requested_at || '').trim();
            const timestamp = Date.parse(value.replace(' ', 'T'));
            return Number.isNaN(timestamp) ? 0 : timestamp;
        };
        const visibleVacancies = state.vacancies.slice().sort(function (left, right) {
            const byPriority = (priorityRank[String(left.priority).toLowerCase()] ?? 9) - (priorityRank[String(right.priority).toLowerCase()] ?? 9);
            // A igual prioridad se atiende primero la solicitud más reciente.
            return byPriority || (requestedAtValue(right) - requestedAtValue(left));
        });
        renderTable('vacancies', visibleVacancies.map(function (item) {
            return '<tr><td><strong>' + item.role + '</strong><br><small class="text-muted">' + item.location + ' · Solicitada: ' + item.requested_at + ' · ' + item.days_open + ' días</small></td>' +
                '<td><span class="badge ' + badgeClass(item.priority) + '">' + item.priority + '</span></td>' +
                '<td><span class="badge ' + badgeClass(item.status) + '">' + item.status + '</span></td>' +
                '<td>' + item.candidates + '<small class="d-block text-muted">Cubiertas: ' + Number(item.covered_openings || 0) + '/' + Number(item.openings || 1) + ' · Rechazados: ' + Number(item.rejected || 0) + '</small></td>' +
                '<td><span class="badge ' + (Number(item.publications) > 0 ? 'bg-label-success' : 'bg-label-secondary') + '">' + Number(item.publications || 0) + '</span></td>' +
                '<td class="text-end"><button class="btn btn-sm gestion-personal-action gestion-action-view recruitment-table-view" data-action="vacancy" data-id="' + item.id + '"><i class="fa-solid fa-eye" aria-hidden="true"></i> Ver</button></td></tr>';
        }).join(''));

        const prospectosCv = (window.ReclutamientoModulos || {}).prospectosCv;
        if (prospectosCv && typeof prospectosCv.renderizar === 'function') prospectosCv.renderizar();

        renderTable('campaigns', state.campaigns.map(function (item) {
            return '<tr><td><strong>' + item.name + '</strong></td><td>' + item.channel + '</td><td>' + item.date + '</td>' +
                '<td><span class="badge ' + badgeClass(item.status) + '">' + item.status + '</span></td>' +
                '<td class="text-end"><div class="btn-group btn-group-sm"><button class="btn btn-outline-primary" data-action="campaign" data-id="' + item.id + '">Ver</button><button class="btn btn-outline-warning" data-campaign-pause-preview="' + item.id + '"><i class="fa-solid fa-pause"></i><span class="visually-hidden">Pausar</span></button></div></td></tr>';
        }).join(''));

        setTodayMetric('pendingProfiles', state.candidates.filter(function (item) { return item.stage === 'Por revisar'; }).length);
        setTodayMetric('activeVacancies', state.vacancies.filter(function (item) { return item.status !== 'Cerrada'; }).length);
        const porPublicar = state.campaigns.filter(function (item) { return ['borrador', 'en_preparacion', 'programada'].includes(String(item.status || '').toLowerCase()); });
        setTodayMetric('scheduledCampaigns', porPublicar.length);
        setTodayMetric('campaignTotalCount', state.campaigns.length);
        setTodayMetric('campaignScheduledCount', porPublicar.length);
        setTodayMetric('campaignInteractionsCount', state.campaigns.reduce(function (total, item) { return total + Number(item.interactions || 0); }, 0));
        setTodayMetric('campaignConversationsCount', state.campaigns.reduce(function (total, item) { return total + Number(item.conversations || 0); }, 0));
        renderTodayData();
        renderThreads();
        renderRoles();
        renderLeaderReview();
        renderAssignments();
        if (window.ReclutamientoInsights) window.ReclutamientoInsights.refresh(state);
        firstTodayMetricsRender = false;
    }

    /* La bandeja del líder se deriva del estado persistido de cada postulación. */
    function renderTodayData() {
        const funnel = document.getElementById('recruitmentFunnel');
        const channels = document.getElementById('recruitmentChannels');
        if (funnel) funnel.closest('.card').querySelector('.card-header h5').textContent = 'Avance del proceso de selección';
        if (channels) channels.closest('.card').querySelector('.card-header h5').textContent = 'Canales de registro de prospectos';
        const activityTarget = document.getElementById('recruitmentActivity');
        if (!activityTarget) return;
        const colors = { prospecto: 'primary', mensaje: 'info', publicacion: 'success', decision: 'warning' };
        const activity = state.activity || [];
        activityTarget.innerHTML = activity.length ? '<ul class="timeline mb-0">' + activity.map(function (item, index) { return '<li class="timeline-item ' + (index === activity.length - 1 ? '' : 'timeline-item-transparent') + '"><span class="timeline-point timeline-point-' + (colors[item.tipo] || 'secondary') + '"></span><div class="timeline-event"><div class="timeline-header mb-1"><h6 class="mb-0">' + escapeHtml(item.titulo) + '</h6></div><p class="mb-0">' + escapeHtml(item.detalle) + '</p><small class="text-muted">' + escapeHtml(item.fecha) + '</small></div></li>'; }).join('') + '</ul>' : '<p class="text-muted mb-0">Aún no hay actividad registrada.</p>';
    }

    function renderLeaderReview() {
        const body = document.getElementById('leaderReviewRows');
        if (!body) return;
        cargarNotificacionesLider();
        const leaderId = Number(window.RECLUTAMIENTO_PERSONA_ID || 0);
        const assigned = state.candidates.filter(function (item) { return leaderId > 0 && Number(item.leader_person_id || 0) === leaderId; });
        const items = assigned.filter(function (item) { return !['descartado', 'Descartado', 'entrevista', 'Entrevista'].includes(item.stage); });
        const overdue = items.filter(function (item) { return item.assignment_due_at && new Date(String(item.assignment_due_at).replace(' ', 'T')) < new Date(); });
        const vacancyIds = Array.from(new Set(assigned.map(function (item) { return item.role; })));
        const publications = state.vacancies.filter(function (item) { return vacancyIds.includes(item.role); }).reduce(function (sum, item) { return sum + Number(item.publications || 0); }, 0);
        const metric = function (label, value, caption, color) { return '<div class="col-6 col-lg-2"><div class="card recruitment-metric-card h-100"><div class="card-body p-3"><small class="text-muted d-block">' + label + '</small><h4 class="mb-1 mt-2 text-' + color + '">' + value + '</h4><small class="text-muted">' + caption + '</small></div></div></div>'; };
        document.getElementById('leaderMetrics').innerHTML = metric('Solicitudes', vacancyIds.length, 'Vacantes asignadas', 'primary') + metric('Publicaciones', publications, 'De sus vacantes', 'info') + metric('Prospectos', assigned.length, 'A su cargo', 'primary') + metric('Por revisar', items.length, 'Decisión pendiente', 'warning') + metric('Vencidos', overdue.length, 'Requieren atención', overdue.length ? 'danger' : 'success');
        document.getElementById('leaderOverdue').innerHTML = overdue.length ? '<div class="card border-danger"><div class="card-header text-danger"><i class="bx bx-error-circle me-1"></i>Urgencias de revisión</div><div class="list-group list-group-flush">' + overdue.map(function (item) { return '<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" data-open-cv="' + item.id + '"><span><strong>' + escapeHtml(item.name) + '</strong><small class="d-block text-muted">' + escapeHtml(item.role) + ' · venció ' + escapeHtml(item.assignment_due_at) + '</small></span><span class="badge bg-label-danger">Revisar ahora</span></button>'; }).join('') + '</div></div>' : '';
        document.getElementById('leaderPendingCount').textContent = items.length + ' pendientes';
        body.innerHTML = items.map(function (item) {
            const reviewed = ['en_revision', 'Revisado'].includes(item.stage);
            const action = reviewed
                ? '<button class="btn btn-sm btn-info" data-open-cv="' + item.id + '"><i class="bx bx-show me-1"></i>Ver</button>'
                : '<button class="btn btn-sm btn-primary" data-open-cv="' + item.id + '"><i class="bx bx-file me-1"></i>Revisar CV</button>';
            const score = Number(item.score) > 0 ? '<span class="badge bg-label-success">' + item.score + '%</span>' : '<span class="badge bg-label-secondary">Pendiente</span>';
            return '<tr><td><strong>' + escapeHtml(item.name) + '</strong><br><small class="text-muted">CV cargado</small></td><td>' + escapeHtml(item.role) + '</td><td>' + score + '</td><td><span class="badge ' + (reviewed ? 'bg-label-info' : 'bg-label-warning') + '">' + (reviewed ? 'Revisado' : 'Pendiente') + '</span></td><td class="text-end">' + action + '</td></tr>';
        }).join('') || '<tr><td colspan="5" class="text-center text-muted py-4">No hay candidatos pendientes de decisión.</td></tr>';
    }

    function cargarNotificacionesLider() {
        const target = document.getElementById('leaderNotifications');
        if (!target) return;
        fetch('/reclutamiento/notificacionesLider').then(function (response) { return response.json(); }).then(function (data) {
            const items = data.success ? (data.notificaciones || []) : [];
            target.innerHTML = items.length ? '<div class="card border-primary"><div class="card-header text-primary"><i class="bx bx-bell me-1"></i>Nuevas asignaciones</div><div class="list-group list-group-flush">' + items.map(function (item) { return '<button type="button" class="list-group-item list-group-item-action" data-open-cv="' + Number(item.prospecto_vacante_id) + '" data-reclutamiento-notification="' + Number(item.id) + '"><strong>' + escapeHtml(item.titulo) + '</strong><small class="d-block">' + escapeHtml(item.mensaje) + '</small><small class="text-muted">' + escapeHtml(item.enviada_en || '') + '</small></button>'; }).join('') + '</div></div>' : '';
        }).catch(function () { target.innerHTML = ''; });
    }

    /* Asignaciones es la bandeja de trabajo: sólo conserva prospectos con líder vigente. */
    function renderAssignments() {
        const body = document.getElementById('assignmentRows');
        if (!body) return;
        const items = (state.candidates || []).filter(function (item) {
            return Number(item.leader_person_id || 0) > 0 && String(item.assignment_status || '').toLowerCase() !== 'cancelada';
        });
        const stage = function (item) { return String(item.stage || '').toLowerCase(); };
        const pending = items.filter(function (item) { return stage(item) === 'asignado_lider'; });
        const reviewing = items.filter(function (item) { return ['en_revision', 'revisado'].includes(stage(item)); });
        const interview = items.filter(function (item) { return stage(item) === 'entrevista'; });
        const closed = items.filter(function (item) { return stage(item) === 'descartado'; });
        document.getElementById('assignmentTotalCount').textContent = items.length;
        document.getElementById('assignmentPendingCount').textContent = pending.length;
        document.getElementById('assignmentReviewCount').textContent = reviewing.length;
        document.getElementById('assignmentInterviewCount').textContent = interview.length;
        document.getElementById('assignmentClosedCount').textContent = closed.length;
        document.getElementById('assignmentVisibleCount').textContent = items.length + (items.length === 1 ? ' registro' : ' registros');
        const rows = items.map(function (item) {
            const score = Number(item.score) > 0 ? '<span class="badge bg-label-success">' + Number(item.score) + '%</span>' : '<span class="badge bg-label-secondary">Pendiente</span>';
            const responsible = item.leader_name || ('Líder asignado · usuario ' + item.leader_person_id);
            return '<tr><td><strong>' + escapeHtml(item.name) + '</strong><br><small class="text-muted">' + escapeHtml(item.source || 'Sin origen') + '</small></td>' +
                '<td>' + escapeHtml(item.role) + '</td><td>' + score + '</td><td>' + responsible + '</td>' +
                '<td><span class="badge ' + badgeClass(item.stage) + '">' + escapeHtml(item.stage) + '</span></td>' +
                '<td class="text-end"><button class="btn btn-sm btn-outline-primary" data-action="candidate" data-id="' + item.id + '"><i class="bx bx-show me-1"></i>Ver</button></td></tr>';
        }).join('');
        if (ui) {
            ui.renderRows(body, rows, { colspan: 6, empty: 'No hay candidatos para seguimiento.' });
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable && window.jQuery.fn.DataTable.isDataTable('#recruitmentAssignmentsTable')) {
                const table = window.jQuery('#recruitmentAssignmentsTable').DataTable();
                const updateVisible = function () { const info = table.page.info(); document.getElementById('assignmentVisibleCount').textContent = info.recordsDisplay + (info.recordsDisplay === 1 ? ' registro' : ' registros'); };
                table.on('draw.assignmentCount', updateVisible);
                updateVisible();
            }
        } else body.innerHTML = rows || '<tr><td colspan="6" class="text-center text-muted py-4">No hay candidatos para seguimiento.</td></tr>';
    }

    /* Resume únicamente conversaciones vinculadas al flujo de Reclutamiento. */
    function updateChannelSummary() {
        ['whatsapp'].forEach(function (channel) {
            const count = state.messages.filter(function (item) { return String(item.channel || '').toLowerCase() === channel; }).length;
            document.querySelectorAll('[data-channel-count="' + channel + '"]').forEach(function (element) { element.textContent = count; });
            document.querySelectorAll('[data-channel-card="' + channel + '"]').forEach(function (element) { element.classList.toggle('opacity-75', count === 0); });
        });
    }

    let messageSearch = '';
    function normalizarBusqueda(value) {
        return String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    }
    function renderThreads(filter, cargarConversacionSeleccionada) {
        filter = filter || ((document.querySelector('[data-message-filter].active') || {}).dataset || {}).messageFilter || 'all';
        updateChannelSummary();
        const query = normalizarBusqueda(messageSearch);
        const visible = state.messages.filter(function (item) {
            const coincideCanal = !filter || filter === 'all' || item.channel.toLowerCase() === filter;
            const coincideTexto = query === '' || normalizarBusqueda(item.name).includes(query) || normalizarBusqueda(item.vacancy).includes(query);
            return coincideCanal && coincideTexto;
        });
        const container = document.getElementById('messageThreads');
        container.innerHTML = visible.map(function (item) {
            const active = item.id === selectedThreadId ? 'active' : '';
            return '<button type="button" class="list-group-item list-group-item-action ' + active + '" data-thread="' + item.id + '"><div class="d-flex justify-content-between gap-2"><strong class="text-truncate">' + escapeHtml(item.name) + '</strong><small>' + escapeHtml(item.time) + '</small></div><div class="mt-1"><small class="text-muted d-block text-truncate">WhatsApp · ' + escapeHtml(item.vacancy) + '</small><small class="text-muted text-truncate d-block">' + escapeHtml(item.preview) + '</small></div></button>';
        }).join('') || '<div class="p-4 text-muted">Sin conversaciones en este canal.</div>';
        if (selectedThreadId && cargarConversacionSeleccionada) renderConversation(selectedThreadId);
    }

    const messageThreadSearch = document.getElementById('messageThreadSearch');
    if (messageThreadSearch) messageThreadSearch.addEventListener('input', function () {
        messageSearch = this.value;
        renderThreads();
    });

    /* Mantiene actualizados los hilos ya asociados con un prospecto. */
    let sincronizandoMensajes = false;
    let firmaConversacionAbierta = '';
    function firmaConversacion(thread) {
        return thread ? [thread.id, thread.time || '', thread.preview || ''].join('|') : '';
    }
    function sincronizarMensajesVinculados() {
        const section = document.querySelector('[data-recruitment-section="messages"]');
        if (sincronizandoMensajes || document.hidden || !section || section.classList.contains('d-none')) return;
        sincronizandoMensajes = true;
        fetch('/reclutamiento/mensajesWhatsapp')
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (!data.success) return;
                const firmaAnterior = firmaConversacionAbierta;
                state.messages = data.mensajes || [];
                const activeFilter = document.querySelector('[data-message-filter].active');
                renderThreads(activeFilter ? activeFilter.dataset.messageFilter : 'all', false);
                const seleccionada = state.messages.find(function (item) { return item.id === selectedThreadId; });
                if (seleccionada && firmaAnterior !== '' && firmaConversacion(seleccionada) !== firmaAnterior) renderConversation(selectedThreadId);
            })
            .catch(function () {})
            .finally(function () { sincronizandoMensajes = false; });
    }

    function renderConversation(id) {
        const thread = state.messages.find(function (item) { return item.id === id; });
        if (!thread) return;
        selectedThreadId = id;
        firmaConversacionAbierta = firmaConversacion(thread);
        const sendButton = document.getElementById('messageSendButton');
        document.getElementById('conversationName').textContent = thread.name;
        document.getElementById('conversationChannel').textContent = 'WhatsApp · ' + (thread.vacancy || 'Postulación');
        const messagesBox = document.getElementById('conversationMessages');
        messagesBox.innerHTML = '<div class="text-muted py-3">Cargando conversación…</div>';
        document.getElementById('messageInput').disabled = true;
        sendButton.disabled = true;
        fetch('/reclutamiento/conversacionWhatsapp?postulacion_id=' + encodeURIComponent(thread.id))
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo cargar la conversación.'); return data.datos; }); })
            .then(function (data) {
                if (selectedThreadId !== id) return;
                const mensajes = data.mensajes || [];
                messagesBox.innerHTML = mensajes.length ? mensajes.map(function (message) {
                    const salida = String(message.direccion || '').toLowerCase() === 'saliente';
                    const align = salida ? 'align-self-end text-end' : 'align-self-start';
                    const color = salida ? 'message-bubble message-bubble-out' : 'message-bubble message-bubble-in';
                    const archivo = message.archivo_id ? '<small class="d-block mt-1"><i class="bx bx-file me-1"></i>' + escapeHtml(message.archivo_nombre || 'Documento PDF') + '</small>' : '';
                    return '<div class="' + align + ' w-75"><div class="rounded p-3 ' + color + '">' + escapeHtml(message.cuerpo).replace(/\\n/g, '<br>') + archivo + '</div><small class="text-muted">' + escapeHtml(message.fecha) + '</small></div>';
                }).join('') : '<div class="text-muted py-3">Aún no hay mensajes registrados.</div>';
                window.requestAnimationFrame(function () { messagesBox.scrollTop = messagesBox.scrollHeight; });
                document.getElementById('messageInput').disabled = false;
                sendButton.disabled = false;
            })
            .catch(function (error) { messagesBox.innerHTML = '<div class="text-danger py-3">' + escapeHtml(error.message) + '</div>'; });
        document.getElementById('conversationCandidate').classList.remove('d-none');
    }

    /* Administra el catálogo temporal de roles exclusivos de Reclutamiento. */
    function renderRoles() {
        const rolesContainer = document.getElementById('recruitmentRoles');
        const selectRol = document.getElementById('assignRoleId');
        const title = document.getElementById('rolePermissionsTitle');
        const permissionsContainer = document.getElementById('rolePermissions');
        if (!rolesContainer || !selectRol || !title || !permissionsContainer) return;
        const role = state.roles.find(function (item) { return item.id === selectedRoleId; }) || state.roles[0];
        if (!role) {
            rolesContainer.innerHTML = '<div class="p-3 text-muted">Aún no hay roles registrados.</div>';
            selectRol.innerHTML = '<option value="">Primero inicializa o agrega un rol</option>';
            title.textContent = 'Permisos';
            permissionsContainer.innerHTML = '<div class="col-12 text-muted">Los permisos se asignarán cuando exista un rol.</div>';
            return;
        }
        selectedRoleId = role.id;
        const options = state.permissionCatalog || [];
        rolesContainer.innerHTML = state.roles.map(function (item) {
            const active = item.id === role.id ? 'active' : '';
            return '<button type="button" class="list-group-item list-group-item-action ' + active + '" data-role="' + item.id + '"><strong>' + item.name + '</strong>' + (item.isBase ? '<span class="badge bg-label-secondary ms-2">Base</span>' : '<span class="badge bg-label-info ms-2">Personalizado</span>') + '<small class="d-block text-muted mt-1">' + item.description + '</small></button>';
        }).join('');
        selectRol.innerHTML = state.roles.map(function (item) { return '<option value="' + item.id + '">' + item.name + '</option>'; }).join('');
        const puedeEditarBase = Boolean(window.RECLUTAMIENTO_PUEDE_EDITAR_ROLES_BASE);
        title.textContent = 'Permisos de ' + role.name + (role.isBase ? ' · Base' : '');
        const saveButton = document.getElementById('saveRolePermissions');
        if (saveButton) { saveButton.disabled = role.isBase && !puedeEditarBase; saveButton.title = role.isBase && !puedeEditarBase ? 'Sólo Administrador puede modificar roles base.' : ''; }
        permissionsContainer.innerHTML = options.length ? options.map(function (option) {
            const checked = role.permissions.includes(Number(option.id)) ? ' checked' : '';
            return '<div class="col-md-6"><div class="form-check form-switch border rounded p-3 m-0"><input class="form-check-input ms-0 me-3" type="checkbox" id="permission_' + option.id + '" data-role-permission="' + option.id + '"' + checked + (role.isBase && !puedeEditarBase ? ' disabled' : '') + '><label class="form-check-label" for="permission_' + option.id + '"><span class="badge bg-label-secondary me-1">' + escapeHtml(option.tipo === 'seccion' ? 'Sección' : 'Acción') + '</span>' + escapeHtml(option.nombre) + '<small class="d-block text-muted">' + escapeHtml(option.seccion) + '</small></label></div></div>';
        }).join('') : '<div class="col-12 text-muted">Aún no hay permisos registrados.</div>';
    }

    function cargarAlcancesAsignacion() {
        const tipo = document.getElementById('assignScopeType');
        if (!tipo) return;
        const opciones = function (items, texto) { return '<option value="">Selecciona ' + texto + '</option>' + items.map(function (item) { return '<option value="' + Number(item.id) + '">' + escapeHtml(item.nombre) + '</option>'; }).join(''); };
        document.getElementById('assignScopeDirection').innerHTML = opciones(state.organizationalDirections || [], 'una dirección');
        document.getElementById('assignScopeArea').innerHTML = opciones(state.organizationalAreas || [], 'un área');
        document.getElementById('assignScopeDepartment').innerHTML = opciones(state.departments || [], 'un departamento');
        const actualizar = function () {
            const valor = tipo.value;
            document.getElementById('assignScopeDirectionGroup').classList.toggle('d-none', valor !== 'direccion');
            document.getElementById('assignScopeAreaGroup').classList.toggle('d-none', valor !== 'area');
            document.getElementById('assignScopeDepartmentGroup').classList.toggle('d-none', valor !== 'departamento');
        };
        tipo.onchange = actualizar; actualizar();
    }

    function openCandidate(id) {
        const item = state.candidates.find(function (candidate) { return candidate.id === id; });
        content.innerHTML = '<div class="d-flex align-items-center gap-3 mb-4"><div class="avatar avatar-lg"><span class="avatar-initial rounded-circle bg-label-primary">' + item.name.charAt(0) + '</span></div><div><h5 class="mb-0">' + item.name + '</h5><span class="text-muted">' + item.role + '</span></div><span class="badge bg-label-success ms-auto">' + item.score + '% coincidencia</span></div>' +
            '<div class="row g-3"><div class="col-sm-6"><div class="border rounded p-3"><small class="text-muted d-block">Etapa actual</small><strong>' + item.stage + '</strong></div></div><div class="col-sm-6"><div class="border rounded p-3"><small class="text-muted d-block">Origen</small><strong>' + item.source + '</strong></div></div></div>' +
            '<div class="mt-4 d-flex flex-wrap gap-2"><button class="btn btn-outline-primary" data-open-cv="' + item.id + '">Ver CV y análisis IA</button><button class="btn btn-primary" data-analyze-cv="' + item.id + '"><i class="bx bx-brain me-1"></i>Analizar CV</button><button class="btn btn-outline-danger" data-update-candidate="Descartado" data-id="' + item.id + '">Descartar</button><button class="btn btn-outline-primary" data-update-candidate="Entrevista" data-id="' + item.id + '">Entrevista</button><button class="btn btn-primary" data-update-candidate="Enviado a contratación" data-id="' + item.id + '">Avanzar</button></div>';
        detailModal.show();
    }

    function esVacanteOperable(vacante) {
        return ['publicada', 'activa'].includes(String((vacante || {}).status || '').toLowerCase());
    }

    function openVacancy(id) {
        const item = state.vacancies.find(function (vacancy) { return vacancy.id === id; });
        const estadoVacante = String(item.status || '').toLowerCase();
        const cancelable = puedeCancelarVacante(item) && ['pendiente_autorizacion', 'en_revision', 'publicada', 'activa', 'pausada'].includes(estadoVacante);
        const cerrable = puedeCancelarVacante(item) && ['publicada', 'activa', 'pausada'].includes(estadoVacante);
        content.innerHTML = '<div class="d-flex align-items-start justify-content-between gap-3 mb-4"><div><h5 class="mb-1">' + item.role + '</h5><span class="text-muted">' + item.location + '</span>' + (item.vacante_uuid ? '<small class="d-block text-muted mt-1"><i class="fa-solid fa-fingerprint me-1" aria-hidden="true"></i>ID: ' + escapeHtml(item.vacante_uuid) + '</small>' : '') + '</div><span class="badge ' + badgeClass(item.priority) + '">' + item.priority + '</span></div>' +
            '<div class="row g-3"><div class="col-sm-6"><div class="recruitment-vacancy-summary border rounded p-3 h-100"><small class="text-muted d-block">Estado</small><strong>' + escapeHtml(item.status || '') + '</strong><small class="d-block mt-2 text-muted">Autorización: ' + escapeHtml(item.authorization_status || 'pendiente') + (item.authorized_at ? ' · ' + escapeHtml(item.authorized_at) : '') + '</small></div></div><div class="col-sm-6"><div class="recruitment-vacancy-summary border rounded p-3 h-100"><small class="text-muted d-block">Avance de cobertura</small><strong>' + Number(item.covered_openings || 0) + ' de ' + Number(item.openings || 1) + ' plazas cubiertas</strong><small class="d-block mt-2 text-muted">Postulaciones: ' + item.candidates + ' · Rechazados: ' + item.rejected + ' · Publicaciones: ' + item.publications + '</small></div></div></div>' +
            '<div class="row g-3 mt-1"><div class="col-md-6"><small class="text-muted d-block">Área</small><strong>' + escapeHtml(item.area || 'Sin especificar') + '</strong></div><div class="col-md-6"><small class="text-muted d-block">Oferta y plazas</small><strong>' + escapeHtml(item.salary_range || 'Por definir') + ' · ' + item.openings + ' plaza(s)</strong></div><div class="col-md-6"><small class="text-muted d-block">Motivo de solicitud</small><strong>' + escapeHtml(item.request_reason || 'Sin especificar') + '</strong></div><div class="col-md-6"><small class="text-muted d-block">Solicitante</small><strong>' + (item.requester_person_id || 'Usuario actual') + '</strong></div><div class="col-12"><small class="text-muted d-block">Descripción</small><p class="mb-0">' + escapeHtml(item.description || 'Sin descripción registrada.') + '</p></div><div class="col-12"><small class="text-muted d-block">Requisitos</small><p class="mb-0">' + escapeHtml(item.requirements || 'Sin requisitos registrados.') + '</p></div></div>' +
            '<div class="mt-4 d-flex flex-wrap gap-2">' + (String(item.authorization_status || '').toLowerCase() === 'pendiente' && puedeAutorizarVacante ? '<button class="btn btn-success" data-vacancy-authorization="autorizada" data-vacancy-id="' + item.id + '">Aprobar vacante</button><button class="btn btn-outline-danger" data-vacancy-authorization="rechazada" data-vacancy-id="' + item.id + '">Rechazar vacante</button>' : '') + (cerrable ? '<button class="btn btn-outline-primary" data-vacancy-close="' + item.id + '">Cerrar vacante</button>' : '') + (cancelable ? '<button class="btn btn-outline-danger" data-vacancy-cancel="' + item.id + '">Cancelar vacante</button>' : '') + (item.closing_reason ? '<small class="w-100 text-muted">Cierre: ' + escapeHtml(item.closing_reason) + '</small>' : '') + '</div>';
        detailModal.show();
    }

    function openCampaignComposer(vacancy) {
        if (vacancy && !esVacanteOperable(vacancy)) { window.alert('La vacante no está disponible para crear una campaña.'); return; }
        document.getElementById('campaignComposerForm').reset();
        const campaignDialog = document.querySelector('#campaignComposerModal .modal-dialog');
        campaignDialog.classList.add('modal-xl', 'modal-fullscreen-sm-down');
        ensureCampaignContextForm();
        cargarPlantillasCanva();
        document.getElementById('campaignName').value = vacancy ? vacancy.role : '';
        if (vacancy) { const selected = document.querySelector('[data-campaign-vacancy="' + vacancy.id + '"]'); if (selected) selected.checked = true; }
        updateCampaignPrompt();
        campaignModal.show();
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>'"]/g, function (character) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' })[character]; });
    }

    function ensureCampaignContextForm() {
        const panel = document.getElementById('campaignContextPanel');
        panel.innerHTML = '<h6 class="mb-1">Vacantes de la campaña</h6><small class="text-muted d-block mb-3">Cada vacante tendrá su propia publicación y usará la plantilla Canva seleccionada.</small><div class="row g-2 mb-4">' + state.vacancies.map(function (item) { return '<div class="col-md-6"><label class="form-check border rounded p-3 h-100"><input class="form-check-input me-2" type="checkbox" data-campaign-vacancy="' + item.id + '"><span class="form-check-label"><strong>' + escapeHtml(item.role) + '</strong><small class="d-block text-muted">' + escapeHtml(item.location) + '</small></span></label></div>'; }).join('') + '</div><div class="row g-3"><div class="col-md-6"><label class="form-label">Objetivo</label><input id="campaignObjective" class="form-control" value="Atracción de talento"></div><div class="col-md-6"><label class="form-label">Público principal</label><input id="campaignAudience" class="form-control" placeholder="Candidatos afines al puesto"></div><div class="col-md-6"><label class="form-label">Tono</label><select id="campaignTone" class="form-select"><option value="profesional cercano">Profesional cercano</option><option value="urgente y directo">Urgente y directo</option><option value="institucional">Institucional</option></select></div><div class="col-md-6"><label class="form-label">Llamado a la acción</label><input id="campaignCta" class="form-control" value="Postúlate y comparte tu CV"></div><div class="col-12"><label class="form-label">Resumen para Canva</label><textarea id="campaignPromptPreview" class="form-control" rows="4" readonly></textarea></div></div>';
        panel.querySelectorAll('input, select, textarea').forEach(function (input) { input.addEventListener('input', updateCampaignPrompt); input.addEventListener('change', updateCampaignPrompt); });
    }

    function cargarPlantillasCanva() {
        const canal = document.getElementById('campaignChannel').value.toLowerCase();
        const select = document.getElementById('campaignCanvaTemplate');
        const templates = state.canvaTemplates.filter(function (item) { return item.canal === canal; });
        select.innerHTML = '<option value="">Selecciona una plantilla</option>' + templates.map(function (item) { return '<option value="' + item.id + '" data-url="' + escapeHtml(item.canva_url) + '">' + escapeHtml(item.nombre) + (item.formato ? ' · ' + escapeHtml(item.formato) : '') + '</option>'; }).join('');
        actualizarEnlaceCanva();
    }

    function actualizarEnlaceCanva() {
        const selected = document.querySelector('#campaignCanvaTemplate option:checked');
        const url = selected ? selected.dataset.url : '';
        const link = document.getElementById('campaignOpenCanva');
        link.href = url || '#';
        link.classList.toggle('disabled', !url);
    }

    function updateCampaignPrompt() {
        const selected = Array.from(document.querySelectorAll('[data-campaign-vacancy]:checked')).map(function (input) { return state.vacancies.find(function (item) { return item.id === Number(input.dataset.campaignVacancy); }); }).filter(Boolean);
        const roles = selected.map(function (item) { return item.role + ' en ' + item.location; }).join('; ');
        document.getElementById('campaignPromptPreview').value = 'Objetivo: ' + (document.getElementById('campaignObjective').value || 'Atracción de talento') + '. Vacantes: ' + (roles || 'sin seleccionar') + '. Público: ' + (document.getElementById('campaignAudience').value || 'personas candidatas afines') + '. Tono: ' + document.getElementById('campaignTone').value + '. Llamado a la acción: ' + (document.getElementById('campaignCta').value || 'Postúlate') + '.';
    }

    function renderCvDetail(detail) {
        const hasAnalysis = Number(detail.porcentaje_general) > 0;
        currentCvAlreadyReviewed = detail.etapa === 'en_revision';
        const reviewedButton = document.getElementById('cvReviewedButton');
        if (reviewedButton) reviewedButton.remove();
        document.getElementById('cvCandidateName').textContent = 'CV de ' + detail.candidato;
        const uploadPanel = document.getElementById('cvUploadPanel');
        if (detail.archivo_id) {
            uploadPanel.className = 'border rounded p-3 mb-4 bg-label-success';
            uploadPanel.innerHTML = '<div class="d-flex align-items-center gap-2"><i class="bx bx-file bx-sm"></i><div><strong>CV cargado</strong><small class="d-block">' + escapeHtml(detail.nombre_original) + '</small></div></div>';
        } else {
            uploadPanel.className = 'border rounded p-4 mb-4';
            uploadPanel.innerHTML = cvUploadOriginalMarkup;
        }
        document.getElementById('cvAnalyzeButton').textContent = hasAnalysis ? 'Reanalizar CV' : (detail.archivo_id ? 'Analizar CV' : 'Analizar CV adjunto');
        document.getElementById('cvMatchSummary').innerHTML = '<div class="col-md-4"><div class="border rounded p-3 h-100"><small class="text-muted d-block">Coincidencia general</small><h3 class="' + (hasAnalysis ? 'text-success' : 'text-muted') + ' mb-0 mt-2">' + (hasAnalysis ? detail.porcentaje_general + '%' : 'Pendiente') + '</h3></div></div><div class="col-md-4"><div class="border rounded p-3 h-100"><small class="text-muted d-block">Fortalezas identificadas</small><strong class="d-block mt-2">' + (hasAnalysis ? escapeHtml((detail.fortalezas || []).join(', ')) : 'Se mostrará después del análisis') + '</strong></div></div><div class="col-md-4"><div class="border rounded p-3 h-100"><small class="text-muted d-block">Vacante</small><strong class="d-block mt-2">' + escapeHtml(detail.vacante) + '</strong></div></div>';
        document.getElementById('cvAiSummary').textContent = hasAnalysis ? (detail.resumen || 'Análisis completado.') : (detail.archivo_id ? 'El CV está listo para analizarse contra los requisitos de la vacante.' : 'Adjunta el CV para calcular la coincidencia con la vacante.');
        document.getElementById('cvAnalysisStatus').textContent = hasAnalysis ? 'Análisis guardado · ' + (detail.evaluado_en || '') : 'Sin análisis';
        const criteria = detail.criterios || [];
        document.getElementById('cvCriteria').innerHTML = hasAnalysis ? '<h6 class="mb-3">Coincidencia por requisito</h6><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Criterio</th><th>Resultado</th><th>Coincidencia</th><th>Evidencia</th></tr></thead><tbody>' + criteria.map(function (item) { return '<tr><td>' + escapeHtml(item.criterio) + '</td><td><span class="badge bg-label-' + (item.resultado === 'cumple' ? 'success' : item.resultado === 'parcial' ? 'warning' : 'secondary') + '">' + escapeHtml(item.resultado) + '</span></td><td>' + escapeHtml(item.porcentaje) + '%</td><td class="text-wrap">' + escapeHtml(item.evidencia_texto) + '</td></tr>'; }).join('') + '</tbody></table></div>' : '';
        document.getElementById('cvLongText').innerHTML = hasAnalysis && detail.texto_filtrado ? '<h6>Perfil filtrado por IA</h6><div class="text-wrap">' + escapeHtml(detail.texto_filtrado).replace(/\n/g, '<br>') + '</div>' : '';
        if (!detail.archivo_id) document.getElementById('cvClose').classList.remove('d-none');
    }

    function openCampaign(id) {
        const item = state.campaigns.find(function (campaign) { return campaign.id === id; });
        const status = String(item.status || '').toLowerCase();
        const actions = status === 'borrador' ? '<button class="btn btn-primary" data-campaign-status="pendiente_aprobacion" data-campaign-id="' + item.id + '">Solicitar aprobación</button>' : status === 'en_preparacion' ? '<button class="btn btn-primary" data-campaign-status="programada" data-campaign-id="' + item.id + '">Aprobar y programar</button>' : status === 'programada' ? '<button class="btn btn-outline-warning" data-campaign-status="pausada" data-campaign-id="' + item.id + '">Pausar</button>' : status === 'pausada' ? '<button class="btn btn-primary" data-campaign-status="programada" data-campaign-id="' + item.id + '">Reanudar programación</button>' : '';
        const esFacebook = String(item.channel || '').toLowerCase().split(',').map(function (canal) { return canal.trim(); }).includes('facebook');
        const publicarAhora = esFacebook && !['cancelada', 'finalizada'].includes(status)
            ? '<button class="btn btn-primary" data-campaign-publish-facebook="' + item.id + '"><i class="fa-brands fa-facebook-f me-1"></i>Publicar en Facebook</button>'
            : '';
        content.innerHTML = '<h5 class="mb-1">' + item.name + '</h5><p class="text-muted mb-4">' + item.channel + ' · ' + item.date + '</p>' +
            '<div class="row g-3"><div class="col-6"><div class="border rounded p-3"><small class="text-muted d-block">Alcance</small><strong>' + Number(item.reach || 0).toLocaleString() + '</strong></div></div><div class="col-6"><div class="border rounded p-3"><small class="text-muted d-block">Impresiones</small><strong>' + Number(item.impressions || 0).toLocaleString() + '</strong></div></div><div class="col-6"><div class="border rounded p-3"><small class="text-muted d-block">Interacciones</small><strong>' + Number(item.interactions || 0).toLocaleString() + '</strong></div></div><div class="col-6"><div class="border rounded p-3"><small class="text-muted d-block">Conversaciones</small><strong>' + Number(item.conversations || 0).toLocaleString() + '</strong></div></div></div><div class="border rounded p-3 mt-3"><small class="text-muted d-block">Estado</small><span class="badge ' + badgeClass(item.status) + '">' + item.status + '</span><small class="d-block text-muted mt-2">Publicaciones asociadas: ' + Number(item.publication_count || 0) + '.</small></div>' +
            '<div class="mt-4 d-flex flex-wrap gap-2">' + actions + publicarAhora + (status !== 'cancelada' && status !== 'activa' ? '<button class="btn btn-outline-danger" data-campaign-status="cancelada" data-campaign-id="' + item.id + '">Cancelar</button>' : '') + '</div><p class="text-muted mt-3 mb-0">La publicación externa requiere confirmación explícita y usa la configuración segura de la Página de Facebook.</p>';
        detailModal.show();
    }

    /* Presenta el CV extenso y desbloquea la decisión al terminar su lectura. */
    function openCv(id) {
        cvRead = false;
        currentCvCandidateId = Number(id);
        currentCvFile = null;
        const uploadName = document.getElementById('cvUploadName');
        if (uploadName) uploadName.textContent = '';
        document.getElementById('cvCandidateName').textContent = 'CV del candidato';
        document.getElementById('cvMatchSummary').innerHTML = '';
        document.getElementById('cvAiSummary').textContent = 'Se mostrará el análisis guardado o la opción de adjuntar el CV.';
        document.getElementById('cvCriteria').innerHTML = '';
        document.getElementById('cvLongText').innerHTML = '';
        document.getElementById('cvActions').classList.add('d-none');
        document.getElementById('cvClose').classList.add('d-none');
        document.getElementById('cvModalBody').scrollTop = 0;
        cvModal.show();
        fetch('/reclutamiento/detalleCv?prospecto_vacante_id=' + currentCvCandidateId).then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudo consultar el CV.'); return data; }); }).then(function (data) { renderCvDetail(data.detalle); }).catch(function (error) { document.getElementById('cvAiSummary').textContent = error.message; });
    }

    document.getElementById('cvModalBody').addEventListener('scroll', function (event) {
        const body = event.currentTarget;
        if (!cvRead && body.scrollTop + body.clientHeight >= body.scrollHeight - 8) {
            cvRead = true;
            document.getElementById('cvActions').classList.remove('d-none');
            document.getElementById('cvClose').classList.remove('d-none');
            if (!currentCvAlreadyReviewed && !document.getElementById('cvReviewedButton')) {
                const reviewed = document.createElement('button');
                reviewed.type = 'button'; reviewed.id = 'cvReviewedButton'; reviewed.className = 'btn btn-info';
                reviewed.dataset.cvReviewed = '1'; reviewed.textContent = 'Marcar revisado';
                document.getElementById('cvActions').prepend(reviewed);
            }
        }
    });

    function enviarDescarte(id, onSuccess) {
        const motivo = window.prompt('Indica el motivo del descarte:');
        if (!motivo || !motivo.trim()) return;
        fetch('/reclutamiento/descartarProspecto', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ prospecto_vacante_id: Number(id), motivo: motivo.trim() }) })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo registrar el descarte.'); return data; }); })
            .then(onSuccess).catch(function (error) { window.alert(error.message); });
    }

    document.addEventListener('click', function (event) {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.dataset.assignmentDtFilter) {
            const filter = button.dataset.assignmentDtFilter;
            document.querySelectorAll('[data-assignment-dt-filter]').forEach(function (card) { card.classList.toggle('active', card === button); });
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable && window.jQuery.fn.DataTable.isDataTable('#recruitmentAssignmentsTable')) {
                const patterns = { all: '', pending: '^(Por revisar|asignado_lider)$', review: '^(en_revision|Revisado)$', interview: '^Entrevista$', closed: '^descartado$' };
                window.jQuery('#recruitmentAssignmentsTable').DataTable().column(4).search(patterns[filter] || '', true, false).draw();
            }
            return;
        }
        const action = button.dataset.action;
        const id = Number(button.dataset.id);
        if (action === 'candidate') openCandidate(id);
        if (action === 'vacancy') { openVacancy(id); }
        if (button.dataset.editVacancy) window.ReclutamientoVacantesFormulario.editarVacante(button.dataset.editVacancy);
        if (action === 'campaign') openCampaign(id);
        if (button.dataset.campaignPublishFacebook) {
            const campaignId = Number(button.dataset.campaignPublishFacebook);
            if (!window.confirm('Se enviarán a Facebook las publicaciones pendientes de esta campaña. ¿Deseas continuar?')) return;
            button.disabled = true;
            fetch('/reclutamiento/publicarCampaniaFacebook', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ campania_id: campaignId, confirmar: true }) })
                .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo publicar la campaña.'); return data.resultado; }); })
                .then(function (resultado) { window.alert('Facebook recibió ' + Number(resultado.publicadas || 0) + ' publicación(es). Errores: ' + Number(resultado.errores || 0) + '.'); detailModal.hide(); return recargarConVistaActual(); })
                .catch(function (error) { window.alert(error.message); })
                .finally(function () { button.disabled = false; });
        }
        if (button.dataset.campaignStatus) {
            if (!window.confirm('¿Confirmas cambiar el estado interno de esta campaña?')) return;
            fetch('/reclutamiento/actualizarEstadoCampania', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ campania_id: Number(button.dataset.campaignId), estado: button.dataset.campaignStatus }) })
                .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo actualizar la campaña.'); return data; }); })
                .then(function () { detailModal.hide(); return recargarConVistaActual(); })
                .catch(function (error) { window.alert(error.message); });
        }
        if (button.dataset.openCv) {
            openCv(button.dataset.openCv);
            if (button.dataset.reclutamientoNotification) fetch('/reclutamiento/marcarNotificacionLeida', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ notificacion_id: Number(button.dataset.reclutamientoNotification) }) }).then(cargarNotificacionesLider).catch(function () {});
        }
        if (button.dataset.analyzeCv) openCv(button.dataset.analyzeCv);
        if (button.dataset.thread) {
            selectedThreadId = Number(button.dataset.thread);
            const thread = state.messages.find(function (item) { return item.id === selectedThreadId; });
            renderThreads();
            renderConversation(selectedThreadId);
        }
        if (button.dataset.messageFilter) {
            document.querySelectorAll('[data-message-filter]').forEach(function (item) { item.classList.remove('active'); });
            button.classList.add('active');
            renderThreads(button.dataset.messageFilter);
        }
        if (button.dataset.role) {
            selectedRoleId = Number(button.dataset.role);
            renderRoles();
        }
        if (button.dataset.cvVerdict && cvRead) {
            const decision = button.dataset.cvVerdict === 'Descartado' ? 'descartado' : 'entrevista';
            const label = decision === 'descartado' ? 'descartar este candidato' : 'solicitar una entrevista';
            if (!window.confirm('¿Confirmas que deseas ' + label + '?')) return;
            if (decision === 'descartado') { enviarDescarte(currentCvCandidateId, function () { state.candidates = state.candidates.filter(function (item) { return item.id !== currentCvCandidateId; }); renderAll(); cvModal.hide(); }); return; }
            fetch('/reclutamiento/actualizarEtapaProspecto', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ prospecto_vacante_id: currentCvCandidateId, etapa: decision }) })
                .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudo registrar la decisión.'); return data; }); })
                .then(function () { const candidate = state.candidates.find(function (item) { return item.id === currentCvCandidateId; }); if (candidate) candidate.stage = decision; renderAll(); cvModal.hide(); })
                .catch(function (error) { window.alert(error.message); });
        }
        if (button.dataset.cvReviewed && cvRead) {
            fetch('/reclutamiento/actualizarEtapaProspecto', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ prospecto_vacante_id: currentCvCandidateId, etapa: 'en_revision' }) })
                .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudo marcar como revisado.'); return data; }); })
                .then(function () { const candidate = state.candidates.find(function (item) { return item.id === currentCvCandidateId; }); if (candidate) candidate.stage = 'Revisado'; renderAll(); cvModal.hide(); })
                .catch(function (error) { window.alert(error.message); });
        }
        if (button.dataset.updateCandidate) {
            const candidate = state.candidates.find(function (item) { return item.id === id; });
            candidate.stage = button.dataset.updateCandidate;
            renderAll(); detailModal.hide();
        }
        if (button.dataset.publishCampaign) {
            const campaign = state.campaigns.find(function (item) { return item.id === Number(button.dataset.publishCampaign); });
            campaign.status = 'Programada'; campaign.date = 'Mañana, 09:00';
            renderAll(); detailModal.hide();
        }
        if (button.dataset.createCampaign) {
            const vacancy = state.vacancies.find(function (item) { return item.id === Number(button.dataset.createCampaign); });
            detailModal.hide();
            const campanias = (window.ReclutamientoModulos || {}).campanias;
            if (campanias && typeof campanias.abrirCompositor === 'function') campanias.abrirCompositor(vacancy);
        }
        if (button.dataset.editCampaign) {
            const campaign = state.campaigns.find(function (item) { return item.id === Number(button.dataset.editCampaign); });
            detailModal.hide();
            openCampaignComposer(campaign ? { role: campaign.name, location: campaign.channel } : null);
        }
        if (button.dataset.leaderAction) {
            const action = button.dataset.leaderAction;
            const label = action === 'descartado' ? 'descartar este candidato' : 'solicitar una entrevista';
            if (!window.confirm('¿Confirmas que deseas ' + label + '?')) return;
            if (action === 'descartado') { enviarDescarte(button.dataset.id, function () { state.candidates = state.candidates.filter(function (item) { return item.id !== Number(button.dataset.id); }); renderAll(); }); return; }
            fetch('/reclutamiento/actualizarEtapaProspecto', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ prospecto_vacante_id: Number(button.dataset.id), etapa: action }) })
                .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudo registrar la acción.'); return data; }); })
                .then(function () { const candidate = state.candidates.find(function (item) { return item.id === Number(button.dataset.id); }); if (candidate) candidate.stage = action === 'descartado' ? 'Descartado' : 'Entrevista'; renderAll(); })
                .catch(function (error) { window.alert(error.message); });
        }
    });

    document.querySelectorAll('[data-recruitment-tab]').forEach(function (tab) {
        tab.addEventListener('click', function () {
            const section = tab.dataset.recruitmentTab;
            document.querySelectorAll('[data-recruitment-section]').forEach(function (panel) { panel.classList.add('d-none'); });
            document.querySelector('[data-recruitment-section="' + section + '"]').classList.remove('d-none');
            document.querySelectorAll('[data-recruitment-tab]').forEach(function (item) { item.classList.remove('active'); });
            tab.classList.add('active');
            if (section === 'candidates') {
                const prospectosCv = (window.ReclutamientoModulos || {}).prospectosCv;
                if (prospectosCv && typeof prospectosCv.activarResumen === 'function') prospectosCv.activarResumen();
            }
            if (section === 'messages') sincronizarMensajesVinculados();
            guardarVistaActual();
        });
    });

    /* Las secciones visibles responden a los permisos efectivos del servidor. */
    window.setInterval(sincronizarMensajesVinculados, 5000);
    function aplicarPestanasSegunAcceso() {
        const permisos = (window.RECLUTAMIENTO_ACCESS && window.RECLUTAMIENTO_ACCESS.permisos) || [];
        const permisoPorSeccion = { vacancies: 'vacancies', candidates: 'candidates', campaigns: 'campaigns', messages: 'messages', assignments: 'assignments', 'leader-review': 'leader_review' };
        document.querySelectorAll('[data-recruitment-tab]').forEach(function (tab) {
            const seccion = tab.dataset.recruitmentTab;
            if (seccion === 'today' || seccion === 'access') return;
            tab.classList.toggle('d-none', !permisos.includes(permisoPorSeccion[seccion]));
        });
        const nuevaVacante = document.getElementById('openNewVacancy');
        if (nuevaVacante) nuevaVacante.classList.toggle('d-none', !permisos.includes('vacancies'));
    }
    aplicarPestanasSegunAcceso();

    (function configurarSubsesionLocal() {
        const panelEtiqueta = document.getElementById('recruitmentSubsessionLabel');
        const panelDetalle = document.getElementById('recruitmentSubsessionDetail');
        const usuario = document.getElementById('recruitmentSubsessionUser');
        const grupoDirectivo = document.getElementById('recruitmentSubsessionDirectivoGroup');
        const etiquetaPerfil = document.getElementById('recruitmentSubsessionProfileLabel');
        const directivo = document.getElementById('recruitmentSubsessionDirectivo');
        const error = document.getElementById('recruitmentSubsessionError');
        if (!usuario || !directivo || !grupoDirectivo || !error) return;
        let roles = [];
        let directivos = [];
        let lideres = [];

        function cargarPerfiles(perfiles, etiqueta) {
            etiquetaPerfil.textContent = etiqueta;
            directivo.innerHTML = '<option value="">Selecciona un perfil</option>' + perfiles.map(function (item, indice) {
                return '<option value="' + indice + '">' + escapeHtml(item.nombre) + ' · ' + escapeHtml(item.direccion_organizacional_nombre) + '</option>';
            }).join('');
        }

        function textoRol(valor) { return String(valor || '').toLowerCase() === 'gestor' ? 'Directivo' : valor; }
        function pintarActiva(subsesion) {
            if (!subsesion) return;
            panelEtiqueta.textContent = textoRol(subsesion.rol_nombre) + ' · ' + (subsesion.nombre || ('usuario #' + subsesion.persona_id));
            panelDetalle.textContent = subsesion.direccion_organizacional_nombre ? 'Alcance automático: ' + subsesion.direccion_organizacional_nombre + '.' : 'Permisos aplicados a tablas locales de Reclutamiento.';
        }
        pintarActiva(window.RECLUTAMIENTO_SUBSESION);

        function cargarOpciones() {
            error.classList.add('d-none');
            usuario.innerHTML = '<option value="">Cargando roles locales…</option>';
            return fetch('/reclutamiento/opcionesSubsesion')
                .then(function (respuesta) { return respuesta.json().then(function (data) { if (!respuesta.ok || !data.success) throw new Error(data.mensaje || 'No se pudieron cargar los usuarios locales.'); return data; }); })
                .then(function (data) {
                    roles = data.roles || [];
                    directivos = (data.usuarios || []).filter(function (item) { return String(item.rol_clave || '').toLowerCase() === 'gestor'; });
                    lideres = data.lideres || [];
                    usuario.innerHTML = '<option value="">Sesión administrativa</option>' + roles.map(function (item, indice) {
                        return '<option value="' + indice + '">' + escapeHtml(textoRol(item.rol_nombre)) + '</option>';
                    }).join('');
                    if (!roles.length) throw new Error('No hay perfiles de Reclutamiento configurados todavía. Inicializa el catálogo desde Roles y permisos.');
                    const activa = data.subsesion || window.RECLUTAMIENTO_SUBSESION;
                    if (activa) {
                        const indiceRol = roles.findIndex(function (item) { return Number(item.rol_id) === Number(activa.rol_id); });
                        if (indiceRol >= 0) usuario.value = String(indiceRol);
                        if (String(activa.rol_clave || '').toLowerCase() === 'gestor') {
                            grupoDirectivo.classList.remove('d-none');
                            cargarPerfiles(directivos, 'Usuario Directivo de prueba');
                            const indiceDirectivo = directivos.findIndex(function (item) { return Number(item.persona_id) === Number(activa.persona_id); });
                            if (indiceDirectivo >= 0) directivo.value = String(indiceDirectivo);
                        }
                        if (String(activa.rol_clave || '').toLowerCase() === 'lider') {
                            grupoDirectivo.classList.remove('d-none');
                            cargarPerfiles(lideres, 'Usuario Líder de prueba');
                            const indiceLider = lideres.findIndex(function (item) { return Number(item.persona_id) === Number(activa.persona_id); });
                            if (indiceLider >= 0) directivo.value = String(indiceLider);
                        }
                    }
                });
        }

        function iniciar(seleccion) {
            usuario.disabled = true;
            fetch('/reclutamiento/iniciarSubsesion', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ persona_id: Number(seleccion.persona_id), rol_id: Number(seleccion.rol_id) }) })
                .then(function (respuesta) { return respuesta.json().then(function (data) { if (!respuesta.ok || !data.success) throw new Error(data.mensaje || 'No se pudo iniciar la subsesión.'); return data; }); })
                .then(function () { window.location.reload(); })
                .catch(function (causa) { error.textContent = causa.message; error.classList.remove('d-none'); usuario.disabled = false; });
        }

        usuario.addEventListener('change', function () {
            error.classList.add('d-none');
            const rol = usuario.value === '' ? null : roles[Number(usuario.value)];
            if (!rol) {
                fetch('/reclutamiento/cerrarSubsesion', { method: 'POST', headers: { 'Content-Type': 'application/json' } }).then(function () { window.location.reload(); });
                return;
            }
            if (String(rol.rol_clave || '').toLowerCase() === 'gestor') {
                grupoDirectivo.classList.remove('d-none');
                cargarPerfiles(directivos, 'Usuario Directivo de prueba');
                directivo.value = '';
                return;
            }
            if (String(rol.rol_clave || '').toLowerCase() === 'lider') {
                grupoDirectivo.classList.remove('d-none');
                cargarPerfiles(lideres, 'Usuario Líder de prueba');
                directivo.value = '';
                return;
            }
            grupoDirectivo.classList.add('d-none');
            iniciar({ persona_id: Number(window.RECLUTAMIENTO_PERSONA_ID || 0), rol_id: Number(rol.rol_id) });
        });

        directivo.addEventListener('change', function () {
            error.classList.add('d-none');
            const rol = usuario.value === '' ? null : roles[Number(usuario.value)];
            const perfiles = rol && String(rol.rol_clave || '').toLowerCase() === 'lider' ? lideres : directivos;
            const seleccion = directivo.value === '' ? null : perfiles[Number(directivo.value)];
            if (rol && seleccion) iniciar({ persona_id: Number(seleccion.persona_id), rol_id: Number(rol.rol_id) });
        });

        cargarOpciones().catch(function (causa) { error.textContent = causa.message; error.classList.remove('d-none'); });
    }());

    const legacyNewCampaign = document.getElementById('newCampaign'); if (legacyNewCampaign) legacyNewCampaign.addEventListener('click', function () { if (!((window.ReclutamientoModulos || {}).campanias)) openCampaignComposer(null); });
    const legacyCampaignChannel = document.getElementById('campaignChannel'); if (legacyCampaignChannel) legacyCampaignChannel.addEventListener('change', function () { if (!((window.ReclutamientoModulos || {}).campanias)) cargarPlantillasCanva(); });
    const legacyCanvaTemplate = document.getElementById('campaignCanvaTemplate'); if (legacyCanvaTemplate) legacyCanvaTemplate.addEventListener('change', function () { if (!((window.ReclutamientoModulos || {}).campanias)) actualizarEnlaceCanva(); });
    const legacyCampaignForm = document.getElementById('campaignComposerForm'); if (legacyCampaignForm) legacyCampaignForm.addEventListener('submit', function (event) {
        if ((window.ReclutamientoModulos || {}).campanias) return;
        event.preventDefault();
        const name = document.getElementById('campaignName').value.trim();
        const vacancyIds = Array.from(document.querySelectorAll('[data-campaign-vacancy]:checked')).map(function (input) { return Number(input.dataset.campaignVacancy); });
        const plantillaCanvaId = Number(document.getElementById('campaignCanvaTemplate').value || 0);
        if (!name || !vacancyIds.length || !plantillaCanvaId) { window.alert('Indica el nombre, una plantilla Canva y al menos una vacante.'); return; }
        updateCampaignPrompt();
        fetch('/reclutamiento/guardarCampania', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ nombre: name, objetivo: document.getElementById('campaignObjective').value, vacante_ids: vacancyIds, plantilla_canva_id: plantillaCanvaId, canal: document.getElementById('campaignChannel').value.toLowerCase(), prompt: document.getElementById('campaignPromptPreview').value, programada_para: document.getElementById('campaignSchedule').value }) })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudo guardar la campaña.'); return data; }); })
            .then(function () { recargarConVistaActual(); })
            .catch(function (error) { window.alert(error.message); });
    });
    document.getElementById('cvUploadInput').addEventListener('change', function (event) {
        currentCvFile = event.target.files && event.target.files[0] ? event.target.files[0] : null;
        document.getElementById('cvUploadName').textContent = currentCvFile ? currentCvFile.name : '';
    });
    document.addEventListener('change', function (event) {
        if (event.target && event.target.id === 'cvUploadInput') {
            currentCvFile = event.target.files && event.target.files[0] ? event.target.files[0] : null;
            const name = document.getElementById('cvUploadName');
            if (name) name.textContent = currentCvFile ? currentCvFile.name : '';
        }
    });
    ['dragenter', 'dragover'].forEach(function (name) { document.getElementById('cvDropZone').addEventListener(name, function (event) { event.preventDefault(); event.currentTarget.classList.add('border-primary'); }); });
    ['dragleave', 'drop'].forEach(function (name) { document.getElementById('cvDropZone').addEventListener(name, function (event) { event.preventDefault(); event.currentTarget.classList.remove('border-primary'); }); });
    document.getElementById('cvDropZone').addEventListener('drop', function (event) {
        currentCvFile = event.dataTransfer.files && event.dataTransfer.files[0] ? event.dataTransfer.files[0] : null;
        document.getElementById('cvUploadName').textContent = currentCvFile ? currentCvFile.name : '';
    });
    document.getElementById('cvAnalyzeButton').addEventListener('click', function (event) {
        if (!currentCvCandidateId) return;
        const button = event.currentTarget;
        const payload = new FormData();
        payload.append('prospecto_vacante_id', String(currentCvCandidateId));
        if (currentCvFile) payload.append('cv', currentCvFile);
        if (button.textContent.indexOf('Reanalizar') !== -1) payload.append('reanalizar', '1');
        button.disabled = true;
        document.getElementById('cvAnalysisStatus').textContent = 'Analizando CV con IA…';
        fetch('/reclutamiento/analizarCv', { method: 'POST', body: payload })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudo analizar el CV.'); return data; }); })
            .then(function (data) { currentCvFile = null; const candidate = state.candidates.find(function (item) { return item.id === currentCvCandidateId; }); if (candidate) candidate.score = data.detalle.porcentaje_general; const scoreBadge = document.querySelector('[data-leader-score="' + currentCvCandidateId + '"]'); if (scoreBadge) { scoreBadge.className = 'badge bg-label-success'; scoreBadge.textContent = data.detalle.porcentaje_general + '%'; } const input = document.getElementById('cvUploadInput'); if (input) input.value = ''; const name = document.getElementById('cvUploadName'); if (name) name.textContent = ''; renderCvDetail(data.detalle); renderAll(); })
            .catch(function (error) { document.getElementById('cvAnalysisStatus').textContent = error.message; })
            .finally(function () { button.disabled = false; });
    });
    document.getElementById('facebookDirectText').addEventListener('input', function (event) {
        document.getElementById('facebookDirectPreview').textContent = event.target.value;
    });

    document.getElementById('facebookDirectForm').addEventListener('submit', function (event) {
        event.preventDefault();
        const form = event.currentTarget;
        const content = document.getElementById('facebookDirectText').value.trim();
        const vacancy = document.getElementById('facebookDirectVacancy').textContent;
        const alertBox = document.getElementById('facebookDirectAlert');
        const submit = document.getElementById('facebookDirectSubmit');
        if (!content) return;
        if (!window.confirm('¿Publicar ahora esta vacante en la Página de Facebook configurada? Esta acción es real y no creará una campaña.')) return;
        submit.disabled = true;
        alertBox.className = 'alert d-none';
        fetch('/vacantes/publicarFacebook', { method: 'POST', body: new FormData(form) })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudo publicar en Facebook.'); return data; }); })
            .then(function (data) {
                const vacancyId = Number(document.getElementById('facebookDirectVacancyId').value);
                state.directPublications.unshift({ id: data.resultado.id, vacante_id: vacancyId, facebook_post_id: data.resultado.facebook_post_id || '', contenido: content, imagen_nombre: '', estado: 'publicada', fecha: new Date().toLocaleString() });
                alertBox.textContent = 'Publicación enviada a Facebook' + (data.resultado.facebook_post_id ? ' · ' + data.resultado.facebook_post_id : '') + '.';
                alertBox.className = 'alert alert-success';
                form.reset();
                document.getElementById('facebookDirectPreview').textContent = '';
                window.setTimeout(function () { bootstrap.Modal.getInstance(document.getElementById('facebookDirectModal')).hide(); }, 1200);
            })
            .catch(function (error) { alertBox.textContent = error.message; alertBox.className = 'alert alert-danger'; })
            .finally(function () { submit.disabled = false; });
    });

    document.getElementById('messageForm').addEventListener('submit', function (event) {
        event.preventDefault();
        const input = document.getElementById('messageInput');
        const thread = state.messages.find(function (item) { return item.id === selectedThreadId; });
        if (!thread || !input.value.trim()) return;
        const texto = input.value.trim();
        if (!window.confirm('Enviar este mensaje por WhatsApp a ' + thread.name + '? Se realizará un envío real por la línea vinculada a esta postulación.')) return;
        fetch('/reclutamiento/enviarMensajeWhatsapp', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ postulacion_id: thread.id, texto: texto }) })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudo enviar el mensaje.'); return data; }); })
            .then(function () {
                input.value = '';
                sincronizarMensajesVinculados();
                window.setTimeout(function () { renderConversation(thread.id); }, 500);
            })
            .catch(function (error) { window.alert(error.message); });
    });

    const whatsappVacancyPrepare = document.getElementById('whatsappVacancyPrepare');
    if (whatsappVacancyPrepare) whatsappVacancyPrepare.addEventListener('click', function () {
        const vacanteId = Number(document.getElementById('whatsappVacancySelect').value || 0);
        const thread = state.messages.find(function (item) { return item.id === selectedThreadId; });
        if (!vacanteId || !thread || String(thread.channel || '').toLowerCase() !== 'whatsapp') return;
        const boton = this; boton.disabled = true;
        fetch('/vacantes/prepararMensajeWhatsApp', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ vacante_id: vacanteId, conversacion_id: thread.id }) })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo preparar el mensaje.'); return data; }); })
            .then(function (data) { const input = document.getElementById('messageInput'); input.value = data.texto; input.focus(); })
            .catch(function (error) { window.alert(error.message); })
            .finally(function () { boton.disabled = false; });
    });

    document.getElementById('conversationCandidate').addEventListener('click', function () {
        const thread = state.messages.find(function (item) { return item.id === selectedThreadId; });
        if (thread) openCandidate(thread.candidateId);
    });

    /* Al consultar la bandeja general, deja preparado el regreso a la misma conversación. */
    document.addEventListener('click', function (event) {
        const channelLink = event.target.closest('#conversationChannelLink, #recruitmentChannelSummary a');
        if (channelLink) guardarVistaActual();
    });

    const saveRolePermissionsButton = document.getElementById('saveRolePermissions');
    if (saveRolePermissionsButton) saveRolePermissionsButton.addEventListener('click', function () {
        const role = state.roles.find(function (item) { return item.id === selectedRoleId; });
        if (!role) { window.alert('Primero crea o inicializa un rol.'); return; }
        if (role.isBase && !window.RECLUTAMIENTO_PUEDE_EDITAR_ROLES_BASE) { window.alert('Sólo Administrador puede modificar permisos de roles base.'); return; }
        const permisos = Array.from(document.querySelectorAll('[data-role-permission]:checked')).map(function (item) { return Number(item.dataset.rolePermission); });
        fetch('/reclutamiento/guardarPermisosRol', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ rol_id: role.id, permisos: permisos }) })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudieron guardar los permisos.'); return data; }); })
            .then(function () { role.permissions = permisos; renderRoles(); })
            .catch(function (error) { window.alert(error.message); });
    });

    const assignRoleForm = document.getElementById('assignRoleForm');
    if (assignRoleForm) assignRoleForm.addEventListener('submit', function (event) {
        event.preventDefault();
        const personaId = Number(document.getElementById('rolePersonId').value);
        const roleId = Number(document.getElementById('assignRoleId').value);
        const tipoAlcance = document.getElementById('assignScopeType').value;
        const direccionId = Number(document.getElementById('assignScopeDirection').value || 0);
        const areaId = Number(document.getElementById('assignScopeArea').value || 0);
        const departamentoId = Number(document.getElementById('assignScopeDepartment').value || 0);
        if (!personaId) { window.alert('Busca y selecciona una persona activa.'); return; }
        if ((tipoAlcance === 'direccion' && !direccionId) || (tipoAlcance === 'area' && !areaId) || (tipoAlcance === 'departamento' && !departamentoId)) { window.alert('Selecciona el nivel organizacional del alcance.'); return; }
        fetch('/reclutamiento/asignarRol', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ persona_id: personaId, rol_id: roleId, tipo_alcance: tipoAlcance, direccion_organizacional_id: direccionId, area_organizacional_id: areaId, departamento_id: departamentoId }) })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.mensaje || 'No se pudo asignar el rol.'); return data; }); })
            .then(function () { event.target.reset(); document.getElementById('rolePersonSelected').classList.add('d-none'); bootstrap.Modal.getInstance(document.getElementById('assignRoleModal')).hide(); window.alert('Rol asignado correctamente.'); })
            .catch(function (error) { window.alert(error.message); });
    });
    cargarAlcancesAsignacion();

    const rolePersonSearch = document.getElementById('rolePersonSearch');
    let rolePersonSearchTimer;
    if (rolePersonSearch) rolePersonSearch.addEventListener('input', function () {
        const texto = rolePersonSearch.value.trim();
        const results = document.getElementById('rolePersonSearchResults');
        document.getElementById('rolePersonId').value = '';
        document.getElementById('rolePersonSelected').classList.add('d-none');
        window.clearTimeout(rolePersonSearchTimer);
        if (texto.length < 2) { results.innerHTML = ''; return; }
        rolePersonSearchTimer = window.setTimeout(function () {
            fetch('/reclutamiento/buscarPersonasRoles?q=' + encodeURIComponent(texto))
                .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo buscar a la persona.'); return data; }); })
                .then(function (data) {
                    results.innerHTML = (data.personas || []).map(function (persona) {
                        const empleado = persona.numero_empleado ? ' · ' + persona.numero_empleado : '';
                        const puesto = persona.puesto_nombre || 'Sin puesto asignado';
                        const departamento = persona.departamento_nombre || 'Sin departamento asignado';
                        return '<button class="list-group-item list-group-item-action" type="button" data-role-person="' + Number(persona.id) + '" data-role-person-name="' + escapeHtml(persona.nombre) + escapeHtml(empleado) + '">' + escapeHtml(persona.nombre) + '<small class="d-block text-muted">' + (persona.numero_empleado ? 'No. empleado: ' + escapeHtml(persona.numero_empleado) : 'ID ' + Number(persona.id)) + '</small><small class="d-block text-secondary mt-1">' + escapeHtml(puesto) + ' · ' + escapeHtml(departamento) + '</small></button>';
                    }).join('') || '<div class="small text-muted p-2">No se encontraron personas activas.</div>';
                }).catch(function (error) { results.innerHTML = '<div class="small text-danger p-2">' + escapeHtml(error.message) + '</div>'; });
        }, 250);
    });
    document.addEventListener('click', function (event) {
        const option = event.target.closest('[data-role-person]');
        if (!option) return;
        document.getElementById('rolePersonId').value = option.dataset.rolePerson;
        rolePersonSearch.value = option.dataset.rolePersonName;
        const selected = document.getElementById('rolePersonSelected');
        selected.textContent = 'Persona seleccionada'; selected.classList.remove('d-none');
        document.getElementById('rolePersonSearchResults').innerHTML = '';
    });

    function enviarAltaAcceso(url, body, form) {
        return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo guardar la configuración.'); return data; }); })
            .then(function () { if (form) form.reset(); window.location.reload(); })
            .catch(function (error) { window.alert(error.message); });
    }

    const initializeRecruitmentAccess = document.getElementById('initializeRecruitmentAccess');
    if (initializeRecruitmentAccess) initializeRecruitmentAccess.addEventListener('click', function () {
        if (!window.confirm('Se crearán los roles y permisos recomendados para Reclutamiento. ¿Deseas continuar?')) return;
        initializeRecruitmentAccess.disabled = true;
        enviarAltaAcceso('/reclutamiento/inicializarCatalogoRoles', {}, null).finally(function () { initializeRecruitmentAccess.disabled = false; });
    });

    const createRoleForm = document.getElementById('createRoleForm');
    if (createRoleForm) createRoleForm.addEventListener('submit', function (event) {
        event.preventDefault();
        enviarAltaAcceso('/reclutamiento/crearRol', {
            nombre: document.getElementById('newRoleName').value.trim(),
            descripcion: document.getElementById('newRoleDescription').value.trim()
        }, createRoleForm);
    });

    const createPermissionForm = document.getElementById('createPermissionForm');
    if (createPermissionForm) createPermissionForm.addEventListener('submit', function (event) {
        event.preventDefault();
        enviarAltaAcceso('/reclutamiento/crearPermiso', {
            nombre: document.getElementById('newPermissionName').value.trim(),
            seccion: document.getElementById('newPermissionSection').value.trim(),
            tipo: document.getElementById('newPermissionType').value
        }, createPermissionForm);
    });

    window.ReclutamientoVacantesFormulario.inicializar({ state: state, escapeHtml: escapeHtml, puedeEditarSueldoVacante: puedeEditarSueldoVacante, vacancyModal: vacancyModal, detailModal: detailModal });
    renderAll();
    if (window.RECLUTAMIENTO_MODO_ACCESOS_INICIAL) {
        document.querySelectorAll('[data-recruitment-tab]').forEach(function (tab) {
            const isAccess = tab.dataset.recruitmentTab === 'access';
            tab.closest('.nav-item').classList.toggle('d-none', !isAccess);
            tab.classList.toggle('active', isAccess);
        });
        document.querySelectorAll('[data-recruitment-section]').forEach(function (section) {
            section.classList.toggle('d-none', section.dataset.recruitmentSection !== 'access');
        });
        document.getElementById('openNewVacancy').classList.add('d-none');
    }
    restaurarVistaActual();

    const schemaDiagnosticButton = document.getElementById('recruitmentSchemaDiagnostic');
    if (schemaDiagnosticButton) schemaDiagnosticButton.addEventListener('click', function () {
        const result = document.getElementById('recruitmentSchemaDiagnosticResult');
        const modal = new bootstrap.Modal(document.getElementById('recruitmentSchemaDiagnosticModal'));
        result.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="text-muted mb-0 mt-3">Consultando únicamente la estructura de tablas…</p></div>';
        modal.show();
        fetch('/reclutamiento/diagnosticarEsquemaProduccion')
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo validar el esquema.'); return data; }); })
              .then(function (data) {
                  const faltantes = data.faltantes || [];
                  const diferencias = data.diferencias_columnas || [];
                  const fkFaltantes = data.fk_faltantes || [];
                  const fkAdicionales = data.fk_adicionales || [];
                  const conDiferencias = faltantes.length || diferencias.length || fkFaltantes.length || fkAdicionales.length;
                  const estado = conDiferencias ? 'alert-warning' : 'alert-success';
                  const titulo = conDiferencias ? 'El entorno corporativo requiere ajustes.' : 'La estructura corporativa coincide con la referencia local.';
                  const filas = (data.tablas || []).map(function (item) {
                      const faltanColumnas = item.columnas_faltantes || [];
                      const adicionales = item.columnas_adicionales || [];
                      let detalle = '';
                      if (faltanColumnas.length) detalle += '<div class="small text-danger mt-1"><strong>Faltan:</strong> ' + escapeHtml(faltanColumnas.join(', ')) + '</div>';
                      if (adicionales.length) detalle += '<div class="small text-muted mt-1"><strong>Adicionales:</strong> ' + escapeHtml(adicionales.join(', ')) + '</div>';
                      return '<tr><td><strong>' + escapeHtml(item.tabla) + '</strong>' + detalle + '</td><td><span class="badge ' + (item.existe ? (detalle ? 'bg-label-warning' : 'bg-label-success') : 'bg-label-danger') + '">' + (item.existe ? (detalle ? 'Revisar' : 'Coincide') : 'Faltante') + '</span></td></tr>';
                  }).join('');
                  const detalleFk = '<div class="mt-3"><strong>Llaves foráneas internas</strong><div class="small text-muted">' + Number(data.total_fk || 0) + ' esperadas desde la estructura local.</div>' +
                      (fkFaltantes.length ? '<div class="small text-danger mt-1"><strong>Faltan:</strong> ' + escapeHtml(fkFaltantes.join(', ')) + '</div>' : '') +
                      (fkAdicionales.length ? '<div class="small text-muted mt-1"><strong>Adicionales:</strong> ' + escapeHtml(fkAdicionales.join(', ')) + '</div>' : '') +
                      (!fkFaltantes.length && !fkAdicionales.length ? '<div class="small text-success mt-1">Las FK internas coinciden.</div>' : '') + '</div>';
                  result.innerHTML = '<div class="alert ' + estado + '"><strong>' + titulo + '</strong><div class="small mt-1">' + data.presentes + ' de ' + data.total + ' tablas disponibles. ' + diferencias.length + ' con diferencias de campos.</div>' + detalleFk + '</div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Tabla y diferencias frente a local</th><th>Resultado</th></tr></thead><tbody>' + filas + '</tbody></table></div>';
            })
            .catch(function (error) { result.innerHTML = '<div class="alert alert-danger mb-0">' + escapeHtml(error.message) + '</div>'; });
    });

    const contextoModulos = {
        obtenerEstado: function () { return state; },
        recargar: recargarConVistaActual,
        renderizar: renderAll,
        escaparHtml: escapeHtml
    };
    Object.keys(window.ReclutamientoModulos || {}).forEach(function (nombre) {
        const modulo = window.ReclutamientoModulos[nombre];
        if (modulo && typeof modulo.inicializar === 'function') modulo.inicializar(contextoModulos);
    });
    const modulosEsperados = ['complementos', 'miDia', 'vacantes', 'prospectosCv', 'mensajes', 'campanias', 'roles'];
    const modulosInicializados = (window.ReclutamientoModulosEstado || {}).inicializados || [];
    const faltantes = modulosEsperados.filter(function (nombre) { return !modulosInicializados.includes(nombre); });
    const raiz = document.querySelector('[data-recruitment-root]');
    if (raiz) raiz.dataset.reclutamientoModulos = faltantes.length ? 'error:' + faltantes.join(',') : 'ok:' + modulosInicializados.join(',');
    if (faltantes.length) console.error('Reclutamiento: módulos sin inicializar:', faltantes);
    else console.info('Reclutamiento: módulos inicializados correctamente.', modulosInicializados);
});
