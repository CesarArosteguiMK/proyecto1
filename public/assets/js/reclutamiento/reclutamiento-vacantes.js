window.ReclutamientoModulos = window.ReclutamientoModulos || {};

window.ReclutamientoModulos.vacantes = (function () {
    'use strict';

    function cerrarModal(id) {
        var elemento = document.getElementById(id);
        var modal = elemento && window.bootstrap ? window.bootstrap.Modal.getInstance(elemento) : null;
        if (modal) modal.hide();
    }
    function aviso(icono, titulo, texto) {
        if (window.Swal) return window.Swal.fire({ icon: icono, title: titulo, text: texto, confirmButtonText: 'Aceptar' });
        window.alert(texto || titulo);
        return Promise.resolve();
    }

    function abrirAutorizacion(boton) {
        var elemento = document.getElementById('vacancyAuthorizationModal');
        if (!elemento || !window.bootstrap) return;
        var rechazo = boton.dataset.vacancyAuthorization === 'rechazada';
        document.getElementById('vacancyAuthorizationId').value = boton.dataset.vacancyId || '';
        document.getElementById('vacancyAuthorizationDecision').value = rechazo ? 'rechazada' : 'autorizada';
        document.getElementById('vacancyAuthorizationTitle').textContent = rechazo ? 'Rechazar vacante' : 'Aprobar vacante';
        document.getElementById('vacancyAuthorizationSubtitle').textContent = rechazo ? 'Indica el motivo para dejar trazabilidad.' : 'Registra el dictamen de autorización.';
        document.getElementById('vacancyAuthorizationCommentLabel').textContent = rechazo ? 'Motivo del rechazo *' : 'Comentario de autorización';
        var comentario = document.getElementById('vacancyAuthorizationComment');
        comentario.placeholder = rechazo ? 'Indica el motivo del rechazo' : 'Comentario opcional';
        comentario.value = '';
        comentario.required = rechazo;
        var submit = document.getElementById('vacancyAuthorizationSubmit');
        submit.className = rechazo ? 'btn btn-danger' : 'btn btn-success';
        submit.textContent = rechazo ? 'Confirmar rechazo' : 'Confirmar aprobación';
        new window.bootstrap.Modal(elemento, { backdrop: 'static', keyboard: false }).show();
    }

    function registrarAutorizacion(contexto) {
        document.addEventListener('click', function (event) {
            var boton = event.target.closest('[data-vacancy-authorization]');
            if (boton) abrirAutorizacion(boton);
        });

        var formulario = document.getElementById('vacancyAuthorizationForm');
        if (!formulario) return;
        formulario.addEventListener('submit', function (event) {
            event.preventDefault();
            var estado = typeof contexto.obtenerEstado === 'function' ? contexto.obtenerEstado() : {};
            var vacanteId = Number(document.getElementById('vacancyAuthorizationId').value || 0);
            var dictamen = document.getElementById('vacancyAuthorizationDecision').value;
            var comentario = document.getElementById('vacancyAuthorizationComment').value.trim();
            if (!vacanteId || !['autorizada', 'rechazada'].includes(dictamen)) return;
            if (dictamen === 'rechazada' && comentario === '') {
                document.getElementById('vacancyAuthorizationComment').focus();
                return;
            }
            var submit = document.getElementById('vacancyAuthorizationSubmit');
            submit.disabled = true;
            fetch('/vacantes/dictaminar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ vacante_id: vacanteId, dictamen: dictamen, comentario: comentario })
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo registrar el dictamen.');
                        return data;
                    });
                })
                .then(function () {
                    var titulo = dictamen === 'autorizada' ? 'Vacante autorizada' : 'Vacante rechazada';
                    var mensaje = dictamen === 'autorizada'
                        ? 'La vacante quedó autorizada y lista para continuar con el proceso de reclutamiento.'
                        : 'El rechazo quedó registrado en la bitácora de la vacante.';
                    return aviso('success', titulo, mensaje);
                })
                .then(function () {
                    cerrarModal('vacancyAuthorizationModal');
                    cerrarModal('recruitmentDetailModal');
                    return contexto.recargar();
                })
                .catch(function (error) { aviso('error', 'No se pudo completar la acción', error.message); })
                .finally(function () { submit.disabled = false; });
        });
    }

    function registrarCancelacion(contexto) {
        document.addEventListener('click', function (event) {
            var boton = event.target.closest('[data-vacancy-cancel], [data-vacancy-close]');
            if (!boton || !window.bootstrap) return;
            var esCierre = Boolean(boton.dataset.vacancyClose);
            document.getElementById('vacancyCancellationId').value = esCierre ? boton.dataset.vacancyClose : (boton.dataset.vacancyCancel || '');
            document.getElementById('vacancyCancellationAction').value = esCierre ? 'cerrar' : 'cancelar';
            document.getElementById('vacancyCancellationTitle').textContent = esCierre ? 'Cerrar vacante' : 'Cancelar vacante';
            document.getElementById('vacancyCancellationSubtitle').textContent = esCierre
                ? 'Finaliza la vacante actual y conserva el motivo en su historial.'
                : 'Esta acción detiene la vacante; no existe cierre parcial.';
            document.getElementById('vacancyCancellationReasonLabel').innerHTML = (esCierre ? 'Motivo de cierre' : 'Motivo de cancelación') + ' <span class="text-danger">*</span>';
            document.getElementById('vacancyCancellationReason').placeholder = esCierre ? 'Explica por qué se cierra la vacante' : 'Explica por qué se cancela la vacante';
            var submit = document.getElementById('vacancyCancellationSubmit');
            submit.textContent = esCierre ? 'Confirmar cierre' : 'Confirmar cancelación';
            submit.className = esCierre ? 'btn btn-primary' : 'btn btn-danger';
            document.getElementById('vacancyCancellationReason').value = '';
            new window.bootstrap.Modal(document.getElementById('vacancyCancellationModal'), { backdrop: 'static', keyboard: false }).show();
        });
        var formulario = document.getElementById('vacancyCancellationForm');
        if (!formulario) return;
        formulario.addEventListener('submit', function (event) {
            event.preventDefault();
            var vacanteId = Number(document.getElementById('vacancyCancellationId').value || 0);
            var motivo = document.getElementById('vacancyCancellationReason').value.trim();
            if (!vacanteId || !motivo) return;
            var accion = document.getElementById('vacancyCancellationAction').value === 'cerrar' ? 'cerrar' : 'cancelar';
            var submit = document.getElementById('vacancyCancellationSubmit'); submit.disabled = true;
            fetch('/vacantes/' + accion, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ vacante_id: vacanteId, motivo: motivo }) })
                .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || ('No se pudo ' + accion + ' la vacante.')); return data; }); })
                .then(function () { cerrarModal('vacancyCancellationModal'); cerrarModal('recruitmentDetailModal'); return contexto.recargar(); })
                .catch(function (error) { aviso('error', accion === 'cerrar' ? 'No se pudo cerrar la vacante' : 'No se pudo cancelar la vacante', error.message); })
                .finally(function () { submit.disabled = false; });
        });
    }

    function registrarFormulario(contexto) {
        var formulario = document.getElementById('newVacancyForm');
        if (!formulario) return;

        function seleccionados(selector, adicionales) {
            return formulario.querySelectorAll(selector + ':checked').length + Number(adicionales || 0);
        }

        function validarFormulario(mostrarErrorPuesto) {
            var estado = typeof contexto.obtenerEstado === 'function' ? contexto.obtenerEstado() : {};
            var draft = estado.vacancyDraft || {};
            var puesto = document.getElementById('vacancyPositionSearch');
            var retroalimentacion = document.getElementById('vacancyPositionFeedback');
            var titulo = document.getElementById('vacancyRole');
            var descripcion = document.getElementById('vacancyDescription');
            var ubicacion = document.getElementById('vacancyLocationId');
            var plazas = document.getElementById('vacancyOpenings');
            var motivo = document.getElementById('vacancyReason');
            var prioridad = document.getElementById('vacancyPriority');
            var comentarioUrgencia = document.getElementById('vacancyPriorityComment');
            var reemplazo = document.getElementById('vacancyReplacementId');
            var requisitos = seleccionados('[data-vacancy-requirement]', (draft.customRequirements || []).length);
            var beneficios = seleccionados('[data-vacancy-benefit]', (draft.customBenefits || []).length);
            var puestoValido = Number(draft.catalogJobId || 0) > 0;
            var esReemplazo = String(motivo.value || '').toLowerCase() === 'reemplazo';
            var esUrgente = String(prioridad.value || '').toLowerCase() === 'urgente';
            var ciudadNueva = document.getElementById('vacancyCity');
            var ubicacionValida = Number(ubicacion.value || 0) > 0 || (ubicacion.value === '__new__' && ciudadNueva && ciudadNueva.value.trim() !== '');
            var valido = puestoValido && titulo.value.trim() !== '' && descripcion.value.trim() !== '' &&
                ubicacionValida && Number(plazas.value || 0) >= 1 && motivo.value !== '' &&
                requisitos >= 4 && requisitos <= 8 && beneficios >= 3 && beneficios <= 8 &&
                (!esUrgente || comentarioUrgencia.value.trim() !== '') && (!esReemplazo || Number((reemplazo || {}).value || 0) > 0);

            if (puesto) puesto.classList.toggle('is-invalid', Boolean(mostrarErrorPuesto && !puestoValido));
            if (retroalimentacion) retroalimentacion.classList.toggle('d-block', Boolean(mostrarErrorPuesto && !puestoValido));
            document.getElementById('vacancySaveButton').disabled = !valido;
            return valido;
        }

        formulario.addEventListener('input', function () { validarFormulario(false); });
        formulario.addEventListener('change', function () { validarFormulario(false); });
        formulario.addEventListener('focusout', function (event) {
            if (event.target && event.target.id === 'vacancyPositionSearch') validarFormulario(true);
        });
        var modal = document.getElementById('newVacancyModal');
        if (modal) modal.addEventListener('shown.bs.modal', function () { validarFormulario(false); });

        formulario.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!validarFormulario(true)) return;
            var vacancyId = Number(document.getElementById('vacancyId').value || 0);
            var locationId = document.getElementById('vacancyLocationId').value;
            var estado = typeof contexto.obtenerEstado === 'function' ? contexto.obtenerEstado() : {};
            var draft = estado.vacancyDraft || {};
            var titulo = document.getElementById('vacancyRole').value.trim();
            if (!titulo || !locationId) return;
            var prioridad = document.getElementById('vacancyPriority').value.toLowerCase();
            var comentarioPrioridad = document.getElementById('vacancyPriorityComment').value.trim();
            if (prioridad === 'urgente' && comentarioPrioridad === '') { document.getElementById('vacancyPriorityComment').focus(); return; }
            var esUbicacionNueva = locationId === '__new__';
            var payload = {
                vacante_id: vacancyId,
                titulo: titulo,
                departamento_id: Number(draft.corporateDepartmentId || 0),
                puesto_id: Number(draft.corporatePositionId || 0),
                ubicacion_id: esUbicacionNueva ? 0 : Number(locationId),
                ciudad: esUbicacionNueva ? (document.getElementById('vacancyCity').value || '').trim() : '',
                estado: esUbicacionNueva ? (document.getElementById('vacancyState').value || '').trim() : '',
                municipio_alcaldia: esUbicacionNueva ? (document.getElementById('vacancyMunicipality').value || '').trim() : '',
                colonia: esUbicacionNueva ? (document.getElementById('vacancyColony').value || '').trim() : '',
                componentes_ubicacion: draft.locationComponents || ['ciudad'],
                area_nombre: document.getElementById('vacancyArea').value.trim(),
                descripcion: document.getElementById('vacancyDescription').value.trim(),
                requisitos_texto: document.getElementById('vacancyRequirements').value.trim(),
                rango_salarial_texto: document.getElementById('vacancySalary').value.trim(),
                beneficio_ids: Array.from(document.querySelectorAll('[data-vacancy-benefit]:checked')).map(function (item) { return Number(item.value); }),
                requisito_ids: Array.from(document.querySelectorAll('[data-vacancy-requirement]:checked')).map(function (item) { return Number(item.value); }),
                catalogo_puesto_vacante_id: Number(draft.catalogJobId || 0),
                nuevos_requisitos: draft.customRequirements || [],
                criterios_evaluacion: Array.from(document.querySelectorAll('[data-vacancy-evaluation-criterion]')).map(function (item) { return item.value.trim(); }).filter(Boolean),
                origen_criterios_evaluacion: document.getElementById('vacancyEvaluationCriteriaOrigin') ? document.getElementById('vacancyEvaluationCriteriaOrigin').value : 'manual',
                nuevos_beneficios: draft.customBenefits || [],
                comentario_prioridad: comentarioPrioridad,
                numero_plazas: Number(document.getElementById('vacancyOpenings').value || 1),
                motivo_solicitud: document.getElementById('vacancyReason').value,
                persona_reemplazada_id: Number(document.getElementById('vacancyReplacementId') ? document.getElementById('vacancyReplacementId').value : 0),
                prioridad: prioridad
            };
            var leader = document.getElementById('vacancyResponsibleLeader');
            var threshold = document.getElementById('vacancyLeaderAssignmentThreshold');
            if (leader && threshold) {
                payload.jefe_responsable_persona_id = Number(leader.value || 0);
                payload.porcentaje_minimo_asignacion_lider = threshold.value === '' ? null : Number(threshold.value);
            }
            fetch(vacancyId ? '/vacantes/actualizar' : '/vacantes/guardar', {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo guardar la vacante.');
                        return data;
                    });
                })
                .then(function () {
                    return aviso('success', vacancyId ? 'Vacante actualizada' : 'Vacante enviada a autorización', 'La información y los criterios internos quedaron guardados.')
                        .then(function () { cerrarModal('newVacancyModal'); return contexto.recargar(); });
                })
                .catch(function (error) { aviso('error', 'No se pudo guardar la vacante', error.message); });
        });
        validarFormulario(false);
    }

    function inicializar(contexto) {
        window.ReclutamientoModulosEstado.registrar('vacantes');
        registrarAutorizacion(contexto);
        registrarCancelacion(contexto);
        registrarFormulario(contexto);
        return contexto;
    }

    return { inicializar: inicializar };
}());
