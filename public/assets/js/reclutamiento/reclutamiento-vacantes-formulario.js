window.ReclutamientoVacantesFormulario = (function () {
    'use strict';
    var api = {};
    var inicializado = false;
    function inicializar(contexto) {
        if (inicializado) return api;
        inicializado = true;
        var state = contexto.state;
        var escapeHtml = contexto.escapeHtml;
        var puedeEditarSueldoVacante = Boolean(contexto.puedeEditarSueldoVacante);
        var vacancyModal = contexto.vacancyModal;
        var detailModal = contexto.detailModal;
    function cargarUbicacionesVacante() {
        const select = document.getElementById('vacancyLocationId');
        if (!select) return;
        select.innerHTML = '<option value="">Selecciona una ubicación</option>' + state.locations.map(function (item) {
            const detalle = [item.colonia || item.zona_operativa, item.municipio_alcaldia, item.ciudad].filter(Boolean).join(' · ');
            return '<option value="' + item.id + '">' + escapeHtml(detalle) + '</option>';
        }).join('') + '<option value="__new__">＋ Agregar ubicación</option>';

        if (!document.getElementById('vacancyLocationChips')) {
            select.closest('.col-md-6').insertAdjacentHTML('afterend', '<div class="col-md-6"><label class="form-label fw-semibold">Cómo se mostrará</label><div id="vacancyLocationChips" class="d-flex flex-wrap gap-2 align-items-center"></div><div id="vacancyLocationPreview" class="small mt-2 text-body-secondary"></div><div class="form-text">La ciudad siempre se muestra; colonia y municipio son opcionales.</div></div>');
        }
        const fields = document.getElementById('vacancyLocationNewFields');
        if (fields && !document.getElementById('vacancyColony')) {
            const municipality = document.getElementById('vacancyMunicipality');
            if (municipality) municipality.closest('.col-md-6').insertAdjacentHTML('beforebegin', '<div class="col-md-6"><label for="vacancyColony" class="form-label">Colonia</label><input id="vacancyColony" class="form-control" maxlength="120" placeholder="Ej. Chapultepec"></div>');
        }
        if (!fields || fields.dataset.componentesInicializados === '1') return;
        fields.dataset.componentesInicializados = '1';
        const selectorColumn = select.closest('.col-md-6');
        const chipsColumn = document.getElementById('vacancyLocationChips').closest('.col-md-6');
        if (selectorColumn && fields.parentNode) {
            fields.classList.add('col-md-6');
            fields.querySelectorAll('hr').forEach(function (element) { element.remove(); });
            const heading = fields.querySelector('h6');
            if (heading) heading.textContent = 'Agregar ubicación';
            selectorColumn.insertAdjacentElement('afterend', fields);
        }
        ['vacancyZone', 'vacancyBranch', 'vacancySite', 'vacancyManager'].forEach(function (id) {
            const input = document.getElementById(id);
            if (input && input.closest('.col-md-6')) input.closest('.col-md-6').classList.add('d-none');
        });
        const direccion = document.getElementById('vacancyAddress');
        if (direccion && direccion.closest('.col-12')) direccion.closest('.col-12').remove();
        const fieldsRow = fields.querySelector('.row');
        if (fieldsRow && !document.getElementById('vacancyLocationAccept')) fieldsRow.insertAdjacentHTML('beforeend', '<div class="col-12 d-flex justify-content-end"><button id="vacancyLocationAccept" class="btn btn-success" type="button"><i class="fa-solid fa-check me-2"></i>Aceptar ubicación</button></div>');
        const chips = document.getElementById('vacancyLocationChips');
        const disponibles = function () {
            const seleccionada = state.locations.find(function (item) { return String(item.id) === String(select.value); });
            return seleccionada || {
                colonia: (document.getElementById('vacancyColony') || {}).value || '',
                municipio_alcaldia: (document.getElementById('vacancyMunicipality') || {}).value || '',
                ciudad: (document.getElementById('vacancyCity') || {}).value || ''
            };
        };
        const renderComponentes = function () {
            if (!chips) return;
            const datos = disponibles();
            let componentes = (state.vacancyDraft && state.vacancyDraft.locationComponents) || [];
            if (!componentes.length) componentes = ['ciudad'];
            if (!componentes.includes('ciudad')) componentes.push('ciudad');
            state.vacancyDraft = Object.assign({}, state.vacancyDraft || {}, { locationComponents: componentes });
            const etiquetas = { colonia: 'Colonia', municipio: 'Municipio', ciudad: 'Ciudad' };
            const valores = { colonia: datos.colonia, municipio: datos.municipio_alcaldia, ciudad: datos.ciudad };
            chips.innerHTML = ['colonia', 'municipio', 'ciudad'].filter(function (clave) { return clave === 'ciudad' || valores[clave]; }).map(function (clave) {
                const activo = componentes.includes(clave);
                const fijo = clave === 'ciudad';
                return '<button type="button" class="btn btn-sm ' + (activo ? 'btn-success' : 'btn-outline-secondary') + '" data-location-component="' + clave + '"' + (fijo ? ' disabled' : '') + '>' + escapeHtml(valores[clave] || etiquetas[clave]) + (fijo ? '' : ' <i class="fa-solid fa-xmark ms-1" aria-hidden="true"></i>') + '</button>';
            }).join('') || '<span class="text-muted small">Agrega una ciudad para definir cómo se mostrará.</span>';
            const vista = componentes.map(function (clave) { return valores[clave]; }).filter(Boolean).join(' - ');
            const preview = document.getElementById('vacancyLocationPreview');
            if (preview) preview.innerHTML = vista ? '<span class="fw-semibold">Se verá como:</span> ' + escapeHtml(vista) : '';
        };
        const sincronizarUbicacion = function () {
            const nueva = select.value === '__new__';
            fields.classList.toggle('d-none', !nueva);
            if (chipsColumn) chipsColumn.classList.toggle('d-none', nueva);
            const datos = disponibles();
            if (!nueva && select.value) {
                state.vacancyDraft = Object.assign({}, state.vacancyDraft || {}, { locationComponents: ['colonia', 'municipio', 'ciudad'].filter(function (clave) { return clave === 'ciudad' || (clave === 'colonia' ? datos.colonia : datos.municipio_alcaldia); }) });
            }
            renderComponentes();
        };
        select.addEventListener('change', sincronizarUbicacion);
        document.getElementById('vacancyLocationAccept').addEventListener('click', function () {
            const ciudad = document.getElementById('vacancyCity');
            if (!ciudad || !ciudad.value.trim()) { if (ciudad) { ciudad.classList.add('is-invalid'); ciudad.focus(); } return; }
            ciudad.classList.remove('is-invalid');
            const datos = disponibles();
            const componentes = ['colonia', 'municipio', 'ciudad'].filter(function (clave) { return clave === 'ciudad' || (clave === 'colonia' ? datos.colonia : datos.municipio_alcaldia); });
            state.vacancyDraft = Object.assign({}, state.vacancyDraft || {}, { locationComponents: componentes });
            const opcionNueva = select.querySelector('option[value="__new__"]');
            if (opcionNueva) opcionNueva.textContent = 'Ubicación nueva: ' + [datos.colonia, datos.municipio_alcaldia, datos.ciudad].filter(Boolean).join(' · ');
            select.value = '__new__';
            fields.classList.add('d-none');
            if (chipsColumn) chipsColumn.classList.remove('d-none');
            renderComponentes();
        });
        chips.addEventListener('click', function (event) {
            const button = event.target.closest('[data-location-component]');
            if (!button || button.disabled) return;
            const clave = button.dataset.locationComponent;
            const componentes = ((state.vacancyDraft && state.vacancyDraft.locationComponents) || ['ciudad']).filter(function (item) { return item !== clave; });
            state.vacancyDraft = Object.assign({}, state.vacancyDraft || {}, { locationComponents: componentes.includes('ciudad') ? componentes : componentes.concat(['ciudad']) });
            renderComponentes();
        });
        ['vacancyColony', 'vacancyMunicipality', 'vacancyCity'].forEach(function (id) {
            const input = document.getElementById(id);
            if (input) input.addEventListener('input', renderComponentes);
        });
        sincronizarUbicacion();
    }

    function cargarCatalogosCorporativosVacante() {
        let department = document.getElementById('vacancyDepartment');
        let position = document.getElementById('vacancyPosition');
        if (!department || !position) return;
        document.getElementById('vacancyArea').readOnly = true;
        document.getElementById('vacancyRole').readOnly = false;
        document.getElementById('vacancyRole').placeholder = 'Se completa al elegir el puesto; puedes ajustarlo.';
        document.getElementById('vacancyOpenings').readOnly = false;
        document.getElementById('vacancyReason').disabled = false;
        const salary = document.getElementById('vacancySalary');
        const salarySection = salary.closest('.col-md-6');
        const reasonSection = document.getElementById('vacancyReason').closest('.col-md-6');
        if (salarySection && reasonSection && salarySection.parentNode) salarySection.parentNode.insertBefore(reasonSection, salarySection);
        salary.readOnly = !puedeEditarSueldoVacante;
        if (salarySection) salarySection.classList.toggle('d-none', !puedeEditarSueldoVacante);
        function reforzarEtiqueta(id, icono, texto, requerido) {
            const campo = document.getElementById(id);
            const etiqueta = campo && document.querySelector('label[for="' + id + '"]');
            if (etiqueta) etiqueta.innerHTML = '<i class="fa-solid ' + icono + ' me-2 text-success-emphasis" aria-hidden="true"></i><span class="fw-semibold">' + texto + '</span>' + (requerido ? ' <span class="text-danger">*</span>' : '');
        }
        reforzarEtiqueta('vacancyRole', 'fa-briefcase', 'Título de la vacante', false);
        reforzarEtiqueta('vacancyDepartment', 'fa-building', 'Departamento', false);
        reforzarEtiqueta('vacancyArea', 'fa-sitemap', 'Área', false);
        reforzarEtiqueta('vacancyDescription', 'fa-align-left', 'Descripción', false);
        reforzarEtiqueta('vacancyRequirements', 'fa-list-check', 'Requisitos', false);
        reforzarEtiqueta('vacancyLocationId', 'fa-location-dot', 'Ciudad', true);
        reforzarEtiqueta('vacancyPriority', 'fa-flag', 'Prioridad', false);
        reforzarEtiqueta('vacancyOpenings', 'fa-users', 'Número de plazas', false);
        reforzarEtiqueta('vacancySalary', 'fa-money-bill-wave', 'Sueldo o rango salarial', false);
        reforzarEtiqueta('vacancyReason', 'fa-file-circle-question', 'Motivo de solicitud', false);
        department.disabled = true;
        department.innerHTML = '<option value="">Se completa al elegir el puesto</option>';
        const rolesActuales = (window.RECLUTAMIENTO_ACCESS && window.RECLUTAMIENTO_ACCESS.roles) || [];
        // En subsesión el perfil elegido prevalece sobre el nivel de la sesión original.
        const claveRolSimulado = String((window.RECLUTAMIENTO_SUBSESION || {}).rol_clave || '').toLowerCase();
        const rolesVisibles = claveRolSimulado ? [claveRolSimulado] : rolesActuales.map(function (rol) { return String(rol.clave || '').toLowerCase(); });
        const puedeConfigurarLiderResponsable = rolesVisibles.includes('coordinador') || rolesVisibles.includes('coordinador_cobranza');
        const esAdministrador = claveRolSimulado === 'administrador' || rolesActuales.some(function (rol) { return String(rol.clave || '').toLowerCase() === 'administrador'; });
        const soloCobranza = !esAdministrador && rolesActuales.some(function (rol) { return String(rol.clave || '').toLowerCase() === 'coordinador_cobranza'; });
        const esCoordinadorRh = rolesActuales.some(function (rol) { return String(rol.clave || '').toLowerCase() === 'coordinador'; });
        const esCobranza = function (item) { return String(item.direccion_organizacional_nombre || '').trim().toUpperCase() === 'COBRANZA'; };
        const direccionSimulada = String((window.RECLUTAMIENTO_SUBSESION || {}).direccion_organizacional_nombre || '').trim();
        const puestosDisponibles = direccionSimulada
            ? state.vacancyJobCatalog.filter(function (item) { return String(item.direccion_organizacional_nombre || '').trim().toUpperCase() === direccionSimulada.toUpperCase(); })
            : (soloCobranza
            ? state.vacancyJobCatalog.filter(esCobranza)
            : (esCoordinadorRh && !esAdministrador ? state.vacancyJobCatalog.filter(function (item) { return !esCobranza(item); }) : state.vacancyJobCatalog));
        let leaderGroup = document.getElementById('vacancyResponsibleLeaderGroup');
        if (puedeConfigurarLiderResponsable && !leaderGroup) {
            const priorityColumn = document.getElementById('vacancyPriority').closest('.col-md-3');
            priorityColumn.insertAdjacentHTML('afterend', '<div class="col-12" id="vacancyResponsibleLeaderGroup"><div class="border rounded-3 p-3 bg-body-tertiary"><div class="d-flex justify-content-between align-items-start gap-2 mb-2"><label for="vacancyResponsibleLeader" class="form-label fw-semibold mb-0"><i class="fa-solid fa-user-tie me-2 text-success-emphasis" aria-hidden="true"></i>Líder responsable de la vacante</label><span class="badge bg-label-secondary">Solo Coordinación</span></div><div class="row g-2"><div class="col-md-7"><select id="vacancyResponsibleLeader" class="form-select" disabled><option value="">Sin líder responsable</option></select></div><div class="col-md-5"><select id="vacancyLeaderAssignmentThreshold" class="form-select" disabled><option value="">No aplica asignación automática</option><option value="0">Sin límite</option><option value="50">50% mínimo</option><option value="60">60% mínimo</option><option value="70">70% mínimo</option><option value="80">80% mínimo</option><option value="90">90% mínimo</option><option value="100">100% mínimo</option></select></div></div><div id="vacancyResponsibleLeaderHelp" class="form-text">Selecciona primero un puesto para consultar líderes compatibles.</div></div></div>');
            leaderGroup = document.getElementById('vacancyResponsibleLeaderGroup');
        }
        function cargarLideresResponsables(catalogoPuestoId) {
            const leader = document.getElementById('vacancyResponsibleLeader');
            const threshold = document.getElementById('vacancyLeaderAssignmentThreshold');
            const help = document.getElementById('vacancyResponsibleLeaderHelp');
            if (!leader || !threshold) return;
            leader.disabled = true;
            threshold.disabled = true;
            leader.innerHTML = '<option value="">Sin líder responsable</option>';
            threshold.value = '';
            if (!catalogoPuestoId) { if (help) help.textContent = 'Selecciona primero un puesto para consultar líderes compatibles.'; return; }
            if (help) help.textContent = 'Consultando líderes compatibles…';
            fetch('/vacantes/lideresResponsables?catalogo_puesto_vacante_id=' + encodeURIComponent(catalogoPuestoId))
                .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudieron consultar líderes.'); return data; }); })
                .then(function (data) {
                    const draft = state.vacancyDraft || {};
                    leader.innerHTML = '<option value="">Sin líder responsable</option>' + (data.lideres || []).map(function (item) { return '<option value="' + Number(item.id) + '">' + escapeHtml(item.nombre + ' · ' + item.direccion_organizacional_nombre) + '</option>'; }).join('');
                    leader.value = Number(draft.responsibleLeaderId || 0) ? String(draft.responsibleLeaderId) : '';
                    threshold.disabled = !leader.value;
                    threshold.value = leader.value && draft.leaderAssignmentThreshold !== null && draft.leaderAssignmentThreshold !== undefined ? String(draft.leaderAssignmentThreshold) : '';
                    leader.disabled = false;
                    if (help) help.textContent = data.lideres && data.lideres.length ? 'El porcentaje se aplicará cuando el CV tenga evaluación completa.' : 'No hay líderes activos compatibles para este puesto.';
                })
                .catch(function (error) { if (help) help.textContent = error.message; });
        }
        if (leaderGroup && leaderGroup.dataset.inicializado !== '1') {
            leaderGroup.dataset.inicializado = '1';
            leaderGroup.addEventListener('change', function (event) {
                const leader = document.getElementById('vacancyResponsibleLeader');
                const threshold = document.getElementById('vacancyLeaderAssignmentThreshold');
                if (!leader || !threshold) return;
                if (event.target === leader) { threshold.disabled = !leader.value; if (!leader.value) threshold.value = ''; }
                state.vacancyDraft = Object.assign({}, state.vacancyDraft || {}, { responsibleLeaderId: Number(leader.value || 0), leaderAssignmentThreshold: threshold.value === '' ? null : Number(threshold.value) });
            });
        }
        position.innerHTML = '<option value="">Selecciona un puesto</option>' + puestosDisponibles.map(function (item) { return '<option value="' + item.id + '">' + escapeHtml(item.puesto_homologado + ' · ' + item.departamento_nombre) + '</option>'; }).join('');
        position.disabled = false;
        const departmentColumn = department.closest('.col-md-6');
        const positionColumn = position.closest('.col-md-6');
        const positionLabel = positionColumn ? positionColumn.querySelector('label') : null;
        if (departmentColumn && positionColumn && departmentColumn.parentNode) departmentColumn.parentNode.insertBefore(positionColumn, departmentColumn);
        if (positionColumn && !document.getElementById('vacancyPositionSearch')) {
            if (positionLabel) { positionLabel.htmlFor = 'vacancyPositionSearch'; positionLabel.innerHTML = '<i class="fa-solid fa-magnifying-glass me-2 text-success-emphasis" aria-hidden="true"></i><span class="fw-semibold">Puesto</span> <span class="text-danger">*</span>'; }
            position.classList.add('d-none');
            position.insertAdjacentHTML('afterend', '<div class="input-group vacancy-position-search-group"><input id="vacancyPositionSearch" class="form-control pe-5" list="vacancyPositionOptions" autocomplete="off" placeholder="Escribe para buscar un puesto" required><button id="vacancyPositionClear" class="vacancy-position-clear d-none" type="button" aria-label="Limpiar puesto" title="Limpiar puesto"><i class="fa-solid fa-xmark"></i></button></div><datalist id="vacancyPositionOptions"></datalist><div id="vacancyPositionFeedback" class="invalid-feedback">Selecciona un puesto de la lista para continuar.</div><div class="form-text">Selecciona el puesto; los demás datos se completan automáticamente.</div>');
        }
        const positionSearch = document.getElementById('vacancyPositionSearch');
        const positionOptions = document.getElementById('vacancyPositionOptions');
        const positionClear = document.getElementById('vacancyPositionClear');
        if (positionSearch && positionClear) {
            positionSearch.closest('.input-group').classList.add('vacancy-position-search-group');
            const actualizarBorradoPuesto = function () { positionClear.classList.toggle('d-none', !positionSearch.value.trim()); };
            positionSearch.addEventListener('input', actualizarBorradoPuesto);
            actualizarBorradoPuesto();
        }
        // La dirección sólo se muestra al buscar para distinguir puestos con el
        // mismo nombre y departamento en estructuras diferentes.
        const etiquetaPuestoCatalogo = function (item) {
            return [item.puesto_homologado, item.departamento_nombre, item.direccion_organizacional_nombre]
                .filter(function (valor, indice, valores) { return valor && valores.indexOf(valor) === indice; })
                .join(' · ');
        };
        const nombrePuestoCatalogo = function (item) { return item.puesto_homologado; };
        const tituloPublicoPuesto = function (item) { return String(item.puesto_homologado || '').replace(/\s*\([^)]*\)\s*/g, ' ').replace(/\s+/g, ' ').trim(); };
        function actualizarEdicionSegunPuesto(habilitado) {
            const formulario = document.getElementById('newVacancyForm');
            if (!formulario) return;
            formulario.querySelectorAll('input, select, textarea, button').forEach(function (control) {
                if (control.type === 'hidden' || control.id === 'vacancyPositionSearch' || control.id === 'vacancyPosition' || control.matches('[data-bs-dismiss], .btn-close')) return;
                if (control.id === 'vacancyDepartment') { control.disabled = true; return; }
                if (control.id === 'vacancySalary') { control.disabled = !habilitado || !puedeEditarSueldoVacante; return; }
                control.disabled = !habilitado;
            });
            document.getElementById('vacancySaveButton').disabled = !habilitado;
        }
        api.actualizarEdicionSegunPuesto = actualizarEdicionSegunPuesto;
        if (positionOptions) positionOptions.innerHTML = puestosDisponibles.map(function (item) { return '<option value="' + escapeHtml(etiquetaPuestoCatalogo(item)) + '"></option>'; }).join('');
        function limpiarDatosAutollenados() {
            department.innerHTML = '<option value="">Se completa al elegir el puesto</option>';
            document.getElementById('vacancyRole').value = '';
            document.getElementById('vacancyArea').value = '';
            document.getElementById('vacancyDescription').value = '';
            document.getElementById('vacancySalary').value = 'Sin datos';
            document.getElementById('vacancyRequirements').value = 'Sin datos';
            if (typeof renderRequisitos === 'function') renderRequisitos([]);
            if (typeof renderBeneficios === 'function') renderBeneficios([]);
            if (typeof renderCriteriosEvaluacion === 'function') renderCriteriosEvaluacion([], 'manual');
            const reemplazo = document.getElementById('vacancyReplacementSearch');
            const reemplazoId = document.getElementById('vacancyReplacementId');
            if (reemplazo) reemplazo.value = '';
            if (reemplazoId) reemplazoId.value = '';
        }
        function limpiarPuestoNoSeleccionado(mostrarError) {
            position.value = '';
            state.vacancyDraft = { catalogJobId: 0, corporateDepartmentId: 0, corporatePositionId: 0, customRequirements: [], customBenefits: [], locationComponents: ['ciudad'], responsibleLeaderId: 0, leaderAssignmentThreshold: null };
            limpiarDatosAutollenados();
            cargarLideresResponsables(0);
            if (positionSearch) positionSearch.classList.toggle('is-invalid', Boolean(mostrarError && positionSearch.value.trim()));
            actualizarEdicionSegunPuesto(false);
        }
        function seleccionarPuestoPorTexto(mostrarError) {
            const texto = (positionSearch && positionSearch.value || '').trim();
            const actual = puestosDisponibles.find(function (item) { return Number(item.id) === Number(position.value); });
            const coincidenciasPorNombre = puestosDisponibles.filter(function (item) { return normalizar(texto) === normalizar(nombrePuestoCatalogo(item)); });
            // La etiqueta completa permite elegir sin ambigüedad cuando un puesto existe en más de un departamento.
            // Tras elegirlo, el campo sólo muestra el nombre del puesto.
            const catalogo = (actual && normalizar(texto) === normalizar(nombrePuestoCatalogo(actual)))
                ? actual
                : (puestosDisponibles.find(function (item) { return normalizar(texto) === normalizar(etiquetaPuestoCatalogo(item)); }) || (coincidenciasPorNombre.length === 1 ? coincidenciasPorNombre[0] : null));
            if (!catalogo) {
                limpiarPuestoNoSeleccionado(mostrarError);
                return;
            }
            positionSearch.classList.remove('is-invalid');
            if (Number(position.value) === Number(catalogo.id)) return;
            position.value = String(catalogo.id);
            position.dispatchEvent(new Event('change'));
        }
        if (positionSearch) {
            // No se intenta seleccionar mientras se escribe: evita que una coincidencia
            // parcial borre o cambie el puesto antes de que se elija del listado.
            positionSearch.addEventListener('input', function () {
                if (Number(position.value || 0) && normalizar(positionSearch.value) !== normalizar(nombrePuestoCatalogo(puestosDisponibles.find(function (item) { return Number(item.id) === Number(position.value); }) || {}))) limpiarPuestoNoSeleccionado(false);
                // Al elegir una opción del datalist el navegador emite `input` antes
                // de que el control pierda foco. Confirmamos sólo la etiqueta exacta
                // para que el siguiente clic (por ejemplo, Agregar requisito) no sea
                // consumido por el `blur` que reconstruye esta sección.
                const textoActual = positionSearch.value.trim();
                const esEtiquetaExacta = puestosDisponibles.some(function (item) {
                    return normalizar(textoActual) === normalizar(etiquetaPuestoCatalogo(item));
                });
                if (esEtiquetaExacta) seleccionarPuestoPorTexto(false);
            });
            positionSearch.addEventListener('change', function () { seleccionarPuestoPorTexto(true); });
            positionSearch.addEventListener('blur', function () { seleccionarPuestoPorTexto(true); });
        }
        if (positionClear) positionClear.addEventListener('click', function () { if (positionSearch) positionSearch.value = ''; limpiarPuestoNoSeleccionado(false); positionClear.classList.add('d-none'); positionSearch.focus(); });
        state.vacancyDraft = { catalogJobId: 0, customRequirements: [], customBenefits: [], locationComponents: ['ciudad'] };
        let requirementsField = document.getElementById('vacancyRequirements');
        let requirementsPicker = document.getElementById('vacancyRequirementsPicker');
        const requirementsSection = requirementsField.closest('.col-12');
        if (requirementsField && requirementsField.tagName === 'TEXTAREA') {
            requirementsField.insertAdjacentHTML('afterend', '<input id="vacancyRequirements" type="hidden" value="Sin datos">');
            requirementsField.remove();
            requirementsField = document.getElementById('vacancyRequirements');
            const label = requirementsSection.querySelector('.form-label');
            if (label) label.innerHTML = '<i class="fa-solid fa-list-check me-2 text-success-emphasis" aria-hidden="true"></i><span class="fw-semibold">Requisitos</span> <span class="text-muted">(de 4 a 8)</span>';
        }
        const benefitsSection = document.getElementById('vacancyBenefits').closest('.col-12');
        let criteriaSection = document.getElementById('vacancyEvaluationCriteriaSection');
        if (!criteriaSection && benefitsSection) {
            benefitsSection.insertAdjacentHTML('afterend', '<div class="col-12" id="vacancyEvaluationCriteriaSection"><div class="border rounded-3 p-3 bg-body-tertiary"><label class="form-label fw-semibold"><i class="fa-solid fa-list-check me-2 text-success-emphasis"></i>Criterios internos para evaluación de CV</label><input id="vacancyEvaluationCriteriaOrigin" type="hidden" value="manual"><div id="vacancyEvaluationCriteriaList"></div><div id="vacancyEvaluationCriteriaNotice" class="small mt-2"></div></div></div>');
            criteriaSection = document.getElementById('vacancyEvaluationCriteriaSection');
        }
        function renderCriteriosEvaluacion(criterios, origen) {
            const list = document.getElementById('vacancyEvaluationCriteriaList'); if (!list) return;
            document.getElementById('vacancyEvaluationCriteriaOrigin').value = origen || 'manual';
            if (!position.value) {
                list.innerHTML = '<p class="text-muted small mb-0">Selecciona un puesto para cargar o generar sus criterios de evaluación.</p>';
                const avisoSinPuesto = document.getElementById('vacancyEvaluationCriteriaNotice');
                avisoSinPuesto.className = 'small mt-2 text-muted';
                avisoSinPuesto.textContent = '';
                return;
            }
            list.innerHTML = '<div class="vacancy-criteria-list">' + (criterios || []).map(function (criterio, indice) { return '<div class="vacancy-criterion-row"><span class="vacancy-criterion-index">' + (indice + 1) + '</span><label class="vacancy-criterion-text"><input data-vacancy-evaluation-criterion value="' + escapeHtml(criterio) + '" aria-label="Criterio ' + (indice + 1) + '"></label><button class="vacancy-criterion-remove" type="button" data-remove-evaluation-criterion aria-label="Quitar criterio"><i class="fa-solid fa-xmark"></i></button></div>'; }).join('') + '</div><button class="btn btn-sm btn-outline-success recruitment-add-criterion mt-2" type="button" data-add-evaluation-criterion><i class="fa-solid fa-plus me-1"></i>Agregar criterio</button>';
            const aviso = document.getElementById('vacancyEvaluationCriteriaNotice'); const total = (criterios || []).length;
            aviso.className = 'small mt-2 ' + (total < 10 ? 'text-warning-emphasis' : 'text-success-emphasis');
            aviso.textContent = total < 10 ? 'Esta vacante tiene menos de 10 criterios internos. La coincidencia automática del CV será orientativa y podría no identificar todas las brechas del perfil.' : 'Perfil de evaluación recomendado: 10 o más criterios internos.';
        }
        criteriaSection.addEventListener('click', function (event) {
            var actual = Array.from(document.querySelectorAll('[data-vacancy-evaluation-criterion]')).map(function (item) { return item.value.trim(); }).filter(Boolean);
            if (event.target.closest('[data-remove-evaluation-criterion]')) { event.target.closest('.vacancy-criterion-row').remove(); actual = Array.from(document.querySelectorAll('[data-vacancy-evaluation-criterion]')).map(function (item) { return item.value.trim(); }).filter(Boolean); renderCriteriosEvaluacion(actual, document.getElementById('vacancyEvaluationCriteriaOrigin').value); }
            if (event.target.closest('[data-add-evaluation-criterion]')) { actual.push(''); renderCriteriosEvaluacion(actual, 'manual'); var inputs = document.querySelectorAll('[data-vacancy-evaluation-criterion]'); inputs[inputs.length - 1].focus(); }
        });
        criteriaSection.addEventListener('input', function () { var total = document.querySelectorAll('[data-vacancy-evaluation-criterion]').length; var aviso = document.getElementById('vacancyEvaluationCriteriaNotice'); aviso.className = 'small mt-2 ' + (total < 10 ? 'text-warning-emphasis' : 'text-success-emphasis'); });
        if (requirementsSection) requirementsSection.classList.add('border', 'rounded-3', 'p-3', 'bg-body-tertiary');
        if (benefitsSection) {
            benefitsSection.classList.add('border', 'rounded-3', 'p-3', 'bg-body-tertiary');
            const label = benefitsSection.querySelector('.form-label');
            if (label) label.innerHTML = '<i class="fa-solid fa-gift me-2 text-success-emphasis" aria-hidden="true"></i><span class="fw-semibold">Beneficios</span> <span class="text-muted">(máximo 8)</span>';
        }
        if (!requirementsPicker) {
            requirementsField.insertAdjacentHTML('afterend', '<div id="vacancyRequirementsPicker" class="mt-2"></div>');
            requirementsPicker = document.getElementById('vacancyRequirementsPicker');
        }
        function normalizar(valor) { return String(valor || '').toLocaleLowerCase().normalize('NFD').replace(/[\\u0300-\\u036f]/g, '').trim(); }
        function puestoCatalogoActual() {
            const puesto = state.positions.find(function (item) { return Number(item.id) === Number(position.value); });
            const departamentoActual = state.departments.find(function (item) { return Number(item.id) === Number(department.value); });
            if (!puesto) return null;
            return state.vacancyJobCatalog.find(function (item) { const nombreCatalogo = normalizar(item.puesto_homologado); const nombrePuesto = normalizar(puesto.nombre); return (nombreCatalogo === nombrePuesto || nombreCatalogo.indexOf(nombrePuesto) === 0 || nombrePuesto.indexOf(nombreCatalogo) === 0) && (!departamentoActual || normalizar(item.departamento_nombre) === normalizar(departamentoActual.nombre)); }) || state.vacancyJobCatalog.find(function (item) { const nombreCatalogo = normalizar(item.puesto_homologado); const nombrePuesto = normalizar(puesto.nombre); return nombreCatalogo === nombrePuesto || nombreCatalogo.indexOf(nombrePuesto) === 0 || nombrePuesto.indexOf(nombreCatalogo) === 0; }) || null;
        }
        function renderRequisitos(seleccionados) {
            if (!position.value) {
                requirementsPicker.innerHTML = '<p class="text-muted small mb-0">Selecciona un puesto para cargar los requisitos asociados.</p>';
                requirementsField.value = 'Sin datos';
                return;
            }
            const seleccion = new Set((seleccionados || []).map(Number));
            const asociados = state.requirementCatalog.filter(function (item) {
                return state.catalogJobRequirements.some(function (asociacion) {
                    return Number(asociacion.catalogo_puesto_vacante_id) === Number(state.vacancyDraft.catalogJobId)
                        && Number(asociacion.requisito_id) === Number(item.id);
                });
            });
            const chips = state.vacancyDraft.customRequirements.map(function (nombre, indice) { return '<button type="button" class="btn btn-sm btn-success rounded-pill" data-remove-custom-requirement="' + indice + '">' + escapeHtml(nombre) + ' <i class="fa-solid fa-xmark ms-1"></i></button>'; }).join('');
            requirementsPicker.innerHTML = '<div class="small text-muted mb-2">Selecciona de 4 a 8 requisitos asociados al puesto.</div><div class="d-flex flex-wrap gap-2 mb-2">' + asociados.map(function (item) { const id = Number(item.id); return '<input class="btn-check" type="checkbox" id="vacancyRequirement' + id + '" value="' + id + '" data-vacancy-requirement' + (seleccion.has(id) ? ' checked' : '') + '><label class="btn btn-sm btn-outline-success rounded-pill" for="vacancyRequirement' + id + '"><i class="fa-solid fa-check me-1"></i>' + escapeHtml(item.nombre) + '</label>'; }).join('') + '</div>' + (chips ? '<div class="mb-2">' + chips + '</div>' : '') + '<div class="input-group input-group-sm"><input id="vacancyNewRequirement" class="form-control" maxlength="180" placeholder="Agregar requisito"><button class="btn btn-success" type="button" data-add-vacancy-requirement>Agregar</button></div>';
            const valores = Array.from(requirementsPicker.querySelectorAll('[data-vacancy-requirement]:checked')).map(function (item) { return state.requirementCatalog.find(function (registro) { return Number(registro.id) === Number(item.value); }); }).filter(Boolean).map(function (item) { return item.nombre; }).concat(state.vacancyDraft.customRequirements);
            const campoRequisitos = document.getElementById('vacancyRequirements');
            if (campoRequisitos) {
                campoRequisitos.value = valores.length ? valores.join('\n') : 'Sin datos';
                campoRequisitos.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        function renderBeneficios(seleccionados) {
            const benefits = document.getElementById('vacancyBenefits');
            if (!position.value) {
                benefits.innerHTML = '<p class="text-muted small mb-0">Selecciona un puesto para cargar los beneficios asociados.</p>';
                return;
            }
            const seleccion = new Set((seleccionados || []).map(Number));
            const asociados = state.benefits.filter(function (item) {
                return state.catalogJobBenefits.some(function (asociacion) {
                    return Number(asociacion.catalogo_puesto_vacante_id) === Number(state.vacancyDraft.catalogJobId)
                        && Number(asociacion.beneficio_id) === Number(item.id);
                });
            });
            const chips = state.vacancyDraft.customBenefits.map(function (nombre, indice) { return '<button type="button" class="btn btn-sm btn-success rounded-pill" data-remove-custom-benefit="' + indice + '">' + escapeHtml(nombre) + ' <i class="fa-solid fa-xmark ms-1"></i></button>'; }).join('');
            benefits.innerHTML = '<div class="small text-muted mb-2">Selecciona de 3 a 8 beneficios asociados al puesto.</div><div class="d-flex flex-wrap gap-2 mb-2">' + asociados.map(function (item) { const id = Number(item.id); return '<input class="btn-check" type="checkbox" id="vacancyBenefit' + id + '" value="' + id + '" data-vacancy-benefit' + (seleccion.has(id) ? ' checked' : '') + '><label class="btn btn-sm btn-outline-success" for="vacancyBenefit' + id + '">' + escapeHtml(item.nombre) + '</label>'; }).join('') + '</div>' + (chips ? '<div class="mb-2">' + chips + '</div>' : '') + '<div class="input-group input-group-sm"><input id="vacancyNewBenefit" class="form-control" maxlength="160" placeholder="Agregar beneficio"><button class="btn btn-success" type="button" data-add-vacancy-benefit>Agregar</button></div>';
        }
        function cargarPuestos(catalogoId) {
            position.value = catalogoId ? String(catalogoId) : '';
        }
        position.addEventListener('change', function () {
            const catalogo = state.vacancyJobCatalog.find(function (item) { return Number(item.id) === Number(position.value); }) || null;
            if (!catalogo) { limpiarPuestoNoSeleccionado(false); return; }
            const departamentoCorporativo = state.departments.find(function (item) { return normalizar(item.nombre) === normalizar((catalogo || {}).departamento_nombre); });
            const puestoCorporativo = state.positions.find(function (item) { const catalogoNombre = normalizar((catalogo || {}).puesto_homologado); const puestoNombre = normalizar(item.nombre); return Number(item.departamento_id) === Number((departamentoCorporativo || {}).id) && (catalogoNombre === puestoNombre || catalogoNombre.indexOf(puestoNombre) === 0 || puestoNombre.indexOf(catalogoNombre) === 0); });
            state.vacancyDraft = { catalogJobId: Number((catalogo || {}).id || 0), corporateDepartmentId: Number((departamentoCorporativo || {}).id || 0), corporatePositionId: Number((puestoCorporativo || {}).id || 0), customRequirements: [], customBenefits: [], locationComponents: (state.vacancyDraft || {}).locationComponents || ['ciudad'], responsibleLeaderId: (state.vacancyDraft || {}).responsibleLeaderId || 0, leaderAssignmentThreshold: (state.vacancyDraft || {}).leaderAssignmentThreshold ?? null };
            const requisitosSugeridos = catalogo ? state.catalogJobRequirements.filter(function (item) { return Number(item.catalogo_puesto_vacante_id) === Number(catalogo.id); }).map(function (item) { return Number(item.requisito_id); }) : [];
            const beneficiosSugeridos = catalogo ? state.catalogJobBenefits.filter(function (item) { return Number(item.catalogo_puesto_vacante_id) === Number(catalogo.id); }).map(function (item) { return Number(item.beneficio_id); }) : [];
            department.innerHTML = '<option value="' + Number((departamentoCorporativo || {}).id || 0) + '">' + escapeHtml((catalogo || {}).departamento_nombre || 'Sin datos') + '</option>';
            document.getElementById('vacancyRole').value = tituloPublicoPuesto(catalogo || {});
            if (positionSearch) positionSearch.value = nombrePuestoCatalogo(catalogo);
            document.getElementById('vacancyArea').value = (catalogo || {}).area_organizacional_nombre || '';
            document.getElementById('vacancyDescription').value = (catalogo || {}).funciones_especificas || '';
            document.getElementById('vacancySalary').value = 'Sin datos';
            renderRequisitos(requisitosSugeridos.length ? requisitosSugeridos : []);
            renderBeneficios(beneficiosSugeridos);
            cargarLideresResponsables(catalogo.id);
            fetch('/vacantes/criteriosEvaluacionPuesto?catalogo_puesto_vacante_id=' + encodeURIComponent(catalogo.id)).then(function (r) { return r.json(); }).then(function (data) { if (!data.success) throw new Error(data.mensaje); renderCriteriosEvaluacion(data.criterios || [], data.origen); }).catch(function (error) { renderCriteriosEvaluacion([], 'manual'); document.getElementById('vacancyEvaluationCriteriaNotice').textContent = error.message; });
            actualizarEdicionSegunPuesto(Boolean(catalogo));
        });
        const requisitosSeleccionados = function () { return Array.from(requirementsPicker.querySelectorAll('[data-vacancy-requirement]:checked')).map(function (item) { return Number(item.value); }); };
        const sincronizarRequisitos = function () {
            const valores = requisitosSeleccionados().map(function (id) { return state.requirementCatalog.find(function (item) { return Number(item.id) === id; }); }).filter(Boolean).map(function (item) { return item.nombre; }).concat(state.vacancyDraft.customRequirements);
            const campoRequisitos = document.getElementById('vacancyRequirements');
            if (campoRequisitos) {
                campoRequisitos.value = valores.length ? valores.join('\n') : 'Sin datos';
                campoRequisitos.dispatchEvent(new Event('input', { bubbles: true }));
            }
        };
        requirementsPicker.addEventListener('change', function () { const checked = requirementsPicker.querySelectorAll('[data-vacancy-requirement]:checked'); if (checked.length > 8) checked[checked.length - 1].checked = false; sincronizarRequisitos(); });
        requirementsPicker.addEventListener('click', function (event) { const remove = event.target.closest('[data-remove-custom-requirement]'); if (remove) { state.vacancyDraft.customRequirements.splice(Number(remove.dataset.removeCustomRequirement), 1); renderRequisitos(requisitosSeleccionados()); return; } if (!event.target.closest('[data-add-vacancy-requirement]')) return; const input = document.getElementById('vacancyNewRequirement'); const nombre = input.value.trim(); const seleccionados = requirementsPicker.querySelectorAll('[data-vacancy-requirement]:checked').length; if (!nombre || state.vacancyDraft.customRequirements.some(function (item) { return normalizar(item) === normalizar(nombre); }) || seleccionados + state.vacancyDraft.customRequirements.length >= 8) return; state.vacancyDraft.customRequirements.push(nombre); renderRequisitos(requisitosSeleccionados()); document.getElementById('vacancyNewRequirement').focus(); document.getElementById('newVacancyForm').dispatchEvent(new Event('input', { bubbles: true })); });
        const benefits = document.getElementById('vacancyBenefits');
        benefits.addEventListener('change', function () { const checked = benefits.querySelectorAll('[data-vacancy-benefit]:checked'); if (checked.length > 8) checked[checked.length - 1].checked = false; });
        benefits.addEventListener('click', function (event) { const remove = event.target.closest('[data-remove-custom-benefit]'); if (remove) { state.vacancyDraft.customBenefits.splice(Number(remove.dataset.removeCustomBenefit), 1); renderBeneficios(Array.from(benefits.querySelectorAll('[data-vacancy-benefit]:checked')).map(function (item) { return Number(item.value); })); return; } if (!event.target.closest('[data-add-vacancy-benefit]')) return; const input = document.getElementById('vacancyNewBenefit'); const nombre = input.value.trim(); const seleccionados = benefits.querySelectorAll('[data-vacancy-benefit]:checked').length; if (!nombre || state.vacancyDraft.customBenefits.some(function (item) { return normalizar(item) === normalizar(nombre); }) || seleccionados + state.vacancyDraft.customBenefits.length >= 8) return; state.vacancyDraft.customBenefits.push(nombre); renderBeneficios(Array.from(benefits.querySelectorAll('[data-vacancy-benefit]:checked')).map(function (item) { return Number(item.value); })); document.getElementById('vacancyNewBenefit').focus(); document.getElementById('newVacancyForm').dispatchEvent(new Event('input', { bubbles: true })); });
        renderRequisitos([]);
        renderBeneficios([]);
        actualizarEdicionSegunPuesto(false);
        const priority = document.getElementById('vacancyPriority');
        const reason = document.getElementById('vacancyReason');
        let replacementGroup = document.getElementById('vacancyReplacementGroup');
        if (!replacementGroup) {
            reason.closest('.col-md-6').insertAdjacentHTML('afterend', '<div class="col-12 d-none" id="vacancyReplacementGroup"><div class="border rounded-3 p-3 bg-body-tertiary"><label for="vacancyReplacementSearch" class="form-label"><i class="fa-solid fa-user-arrow-right me-2 text-success-emphasis" aria-hidden="true"></i><span class="fw-semibold">Persona a reemplazar</span> <span class="text-danger">*</span></label><input id="vacancyReplacementSearch" class="form-control" list="vacancyReplacementOptions" autocomplete="off" placeholder="Escribe o selecciona a la persona"><datalist id="vacancyReplacementOptions"></datalist><input id="vacancyReplacementId" type="hidden"><div id="vacancyReplacementHelp" class="form-text"></div></div></div>');
            replacementGroup = document.getElementById('vacancyReplacementGroup');
        }
        let personasReemplazo = [];
        function cargarPersonasReemplazo() {
            const draft = state.vacancyDraft || {};
            const search = document.getElementById('vacancyReplacementSearch');
            const options = document.getElementById('vacancyReplacementOptions');
            const help = document.getElementById('vacancyReplacementHelp');
            document.getElementById('vacancyReplacementId').value = '';
            search.value = '';
            if (!draft.corporateDepartmentId && !draft.corporatePositionId) { personasReemplazo = []; options.innerHTML = ''; help.textContent = 'El puesto no tiene coincidencia corporativa; no es posible limitar la persona a reemplazar.'; return; }
            help.textContent = 'Buscando personal activo aplicable…';
            fetch('/vacantes/personasReemplazo?puesto_id=' + encodeURIComponent(draft.corporatePositionId || 0) + '&departamento_id=' + encodeURIComponent(draft.corporateDepartmentId || 0))
                .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo consultar la plantilla activa.'); return data; }); })
                .then(function (data) {
                    personasReemplazo = data.personas || [];
                    options.innerHTML = personasReemplazo.map(function (persona) { return '<option value="' + escapeHtml(persona.nombre + ' · ' + persona.numero_empleado + ' · ' + persona.puesto_nombre) + '"></option>'; }).join('');
                    help.textContent = data.coincidencia === 'puesto_exacto' ? 'Se muestran personas activas con el mismo puesto.' : (data.coincidencia === 'departamento' ? 'No hubo coincidencia exacta; se muestran personas activas del departamento.' : 'No hay personal activo disponible para esta referencia.');
                })
                .catch(function (error) { personasReemplazo = []; options.innerHTML = ''; help.textContent = error.message; });
        }
        document.getElementById('vacancyReplacementSearch').addEventListener('input', function (event) {
            const persona = personasReemplazo.find(function (item) { return event.target.value === item.nombre + ' · ' + item.numero_empleado + ' · ' + item.puesto_nombre; });
            document.getElementById('vacancyReplacementId').value = persona ? persona.id : '';
        });
        reason.addEventListener('change', function () {
            const esReemplazo = reason.value === 'Reemplazo';
            replacementGroup.classList.toggle('d-none', !esReemplazo);
            if (esReemplazo) cargarPersonasReemplazo();
        });
        position.addEventListener('change', function () { if (reason.value === 'Reemplazo') cargarPersonasReemplazo(); });
        priority.addEventListener('change', function () { document.getElementById('vacancyPriorityCommentGroup').classList.toggle('d-none', priority.value !== 'Urgente'); });
        api.cargarPuestos = cargarPuestos;
    }


    function editarVacante(id) {
        const item = state.vacancies.find(function (vacancy) { return Number(vacancy.id) === Number(id); });
        if (!item || !['pendiente', ''].includes(String(item.authorization_status || '').toLowerCase())) return;
        document.getElementById('newVacancyForm').reset();
        document.getElementById('vacancyId').value = item.id;
        document.getElementById('vacancyFormTitle').textContent = 'Editar vacante';
        document.getElementById('vacancyFormSubtitle').textContent = 'Puedes ajustar la solicitud mientras permanezca pendiente de autorización.';
        document.getElementById('vacancySaveButton').textContent = 'Guardar cambios';
        state.vacancyDraft = Object.assign({}, state.vacancyDraft || {}, { responsibleLeaderId: Number(item.responsible_leader_person_id || 0), leaderAssignmentThreshold: item.leader_assignment_threshold === null || item.leader_assignment_threshold === undefined || item.leader_assignment_threshold === '' ? null : Number(item.leader_assignment_threshold) });
        api.cargarPuestos(item.catalogo_puesto_vacante_id || '');
        document.getElementById('vacancyPosition').dispatchEvent(new Event('change'));
        document.getElementById('vacancyRole').value = item.role || '';
        document.getElementById('vacancyArea').value = item.area || '';
        document.getElementById('vacancyDescription').value = item.description || '';
        document.getElementById('vacancyRequirements').value = item.requirements || '';
        document.getElementById('vacancyPriority').value = String(item.priority || 'normal').charAt(0).toUpperCase() + String(item.priority || 'normal').slice(1);
        document.getElementById('vacancyOpenings').value = item.openings || 1;
        document.getElementById('vacancySalary').value = item.salary_range || '';
        document.getElementById('vacancyReason').value = item.request_reason || '';
        document.getElementById('vacancyLocationId').value = item.ubicacion_id || '';
        document.getElementById('vacancyLocationId').dispatchEvent(new Event('change'));
        detailModal.hide();
        vacancyModal.show();
    }


    document.getElementById('openNewVacancy').addEventListener('click', function () {
        document.getElementById('newVacancyForm').reset();
        state.vacancyDraft = { catalogJobId: 0, corporateDepartmentId: 0, corporatePositionId: 0, customRequirements: [], customBenefits: [], locationComponents: ['ciudad'], responsibleLeaderId: 0, leaderAssignmentThreshold: null };
        document.getElementById('vacancyPosition').value = '';
        document.getElementById('vacancyDepartment').innerHTML = '<option value="">Se completa al elegir el puesto</option>';
        document.getElementById('vacancyRequirements').value = 'Sin datos';
        document.getElementById('vacancyRequirementsPicker').innerHTML = '<p class="text-muted small mb-0">Selecciona un puesto para cargar los requisitos asociados.</p>';
        document.getElementById('vacancyBenefits').innerHTML = '<p class="text-muted small mb-0">Selecciona un puesto para cargar los beneficios asociados.</p>';
        const criterios = document.getElementById('vacancyEvaluationCriteriaList');
        if (criterios) criterios.innerHTML = '<p class="text-muted small mb-0">Selecciona un puesto para cargar o generar sus criterios de evaluación.</p>';
        const positionSearch = document.getElementById('vacancyPositionSearch');
        if (positionSearch) positionSearch.value = '';
        document.getElementById('vacancyLocationId').dispatchEvent(new Event('change'));
        if (typeof api.actualizarEdicionSegunPuesto === 'function') api.actualizarEdicionSegunPuesto(false);
        document.getElementById('vacancyId').value = '';
        document.getElementById('vacancyFormTitle').textContent = 'Nueva vacante';
        document.getElementById('vacancyFormSubtitle').textContent = 'La solicitud queda pendiente de autorización al guardarse.';
        document.getElementById('vacancySaveButton').textContent = 'Enviar a autorización';
        document.getElementById('vacancySaveButton').disabled = true;
        vacancyModal.show();
    });

        cargarUbicacionesVacante();
        cargarCatalogosCorporativosVacante();
        api.editarVacante = editarVacante;
        return api;
    }
    return { inicializar: inicializar, editarVacante: function (id) { if (typeof api.editarVacante === 'function') api.editarVacante(id); } };
}());
