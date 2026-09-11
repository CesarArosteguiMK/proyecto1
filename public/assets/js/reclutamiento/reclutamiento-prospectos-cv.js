window.ReclutamientoModulos = window.ReclutamientoModulos || {};

window.ReclutamientoModulos.prospectosCv = (function () {
    'use strict';

    var contexto = null;
    var filtroActual = 'all';
    var busqueda = '';
    var prospectoActualId = null;
    var drawer = null;
    var seleccionados = {};
    var renderizadoPdfId = 0;

    function escapar(value) {
        return contexto ? contexto.escaparHtml(value == null ? '' : value) : String(value == null ? '' : value);
    }

    function candidatos() {
        return (contexto && contexto.obtenerEstado().candidates) || [];
    }

    function rolesActuales() {
        return (window.RECLUTAMIENTO_ACCESS && window.RECLUTAMIENTO_ACCESS.roles) || [];
    }

    function esLider() {
        return rolesActuales().some(function (rol) { return normalizar(rol.clave) === 'lider'; });
    }

    function puedeAsignarProspectos() {
        return rolesActuales().some(function (rol) {
            return ['administrador', 'coordinador'].indexOf(normalizar(rol.clave)) !== -1;
        });
    }

    function puedeAgendarEntrevistas() {
        return rolesActuales().some(function (rol) { return normalizar(rol.clave) === 'coordinador'; });
    }

    function personaActual() {
        return Number(window.RECLUTAMIENTO_PERSONA_ID || 0);
    }

    /* Un líder sólo ve sus casos; los demás ven también los asignados como consulta. */
    function prospectosVisiblesPorRol() {
        return candidatos().filter(function (item) {
            if (normalizar(item.stage) === 'descartado') return false;
            return !esLider() || Number(item.leader_person_id || 0) === personaActual();
        });
    }

    function prospectosPendientes() {
        return prospectosVisiblesPorRol().filter(function (item) {
            return !Number(item.leader_person_id || 0) && normalizar(item.stage) !== 'descartado';
        });
    }

    function seleccionUuid() {
        var ids = Object.keys(seleccionados);
        if (!ids.length) return '';
        var item = prospectosPendientes().filter(function (candidato) { return Number(candidato.id) === Number(ids[0]); })[0];
        return item ? String(item.vacante_uuid || '').toLowerCase() : '';
    }

    function prospectosDeVacante(uuid) {
        return prospectosPendientes().filter(function (item) { return String(item.vacante_uuid || '').toLowerCase() === uuid; });
    }

    function normalizar(value) {
        return String(value || '').toLowerCase().trim();
    }

    function coincideFiltro(item, filtro) {
        var etapa = normalizar(item.stage);
        if (filtro === 'received') return etapa === 'recibido';
        if (filtro === 'review') return ['asignado_lider', 'en_revision'].indexOf(etapa) !== -1;
        if (filtro === 'pending-score') return Number(item.score || 0) <= 0;
        if (filtro === 'no-cv') return !Number(item.has_cv || 0);
        if (filtro === 'overdue') return Boolean(Number(item.is_overdue || 0));
        return true;
    }

    function etiquetaEtapa(etapa) {
        var texto = String(etapa || 'recibido').replace(/_/g, ' ');
        return texto.charAt(0).toUpperCase() + texto.slice(1);
    }

    function etiquetaEtapaEnTabla(etapa, vistaLider) {
        return vistaLider && normalizar(etapa) === 'asignado_lider'
            ? 'Por revisar'
            : etiquetaEtapa(etapa);
    }

    function claseEtapa(etapa) {
        etapa = normalizar(etapa);
        if (etapa === 'entrevista') return 'bg-label-success';
        if (etapa === 'descartado') return 'bg-label-danger';
        if (['asignado_lider', 'en_revision'].indexOf(etapa) !== -1) return 'bg-label-warning';
        return 'bg-label-secondary';
    }

    function actualizarContadores(items, animar) {
        var conteos = {
            all: items.length,
            received: items.filter(function (item) { return coincideFiltro(item, 'received'); }).length,
            review: items.filter(function (item) { return coincideFiltro(item, 'review'); }).length,
            'pending-score': items.filter(function (item) { return coincideFiltro(item, 'pending-score'); }).length,
            'no-cv': items.filter(function (item) { return coincideFiltro(item, 'no-cv'); }).length,
            overdue: items.filter(function (item) { return coincideFiltro(item, 'overdue'); }).length
        };
        Object.keys(conteos).forEach(function (clave) {
            var elemento = document.querySelector('[data-prospecto-kpi="' + clave + '"]');
            if (!elemento) return;
            if (!animar || !window.SpartaMetricCounter || typeof window.SpartaMetricCounter.animate !== 'function') {
                elemento.dataset.spartaMetricValue = String(conteos[clave]);
                elemento.textContent = conteos[clave];
                return;
            }
            /* La vista se ocultaba al cargar; se reinicia sólo al mostrar Prospectos. */
            elemento.dataset.spartaMetricValue = '0';
            elemento.textContent = '0';
            window.requestAnimationFrame(function () {
                window.SpartaMetricCounter.animate(elemento, conteos[clave], { duration: 650 });
            });
        });
    }

    function renderizar(animarResumen) {
        if (!contexto) return;
        var root = document.querySelector('[data-prospectos-root]');
        if (!root) return;
        var estado = contexto.obtenerEstado();
        // El modal se monta bajo body para que ningún contenedor del módulo
        // altere el cálculo de posición de Bootstrap.
        var select = document.querySelector('#prospectCreateModal [data-prospecto-vacante]');
        if (select) {
            var actual = select.value;
            var vacantesElegibles = (estado.vacancies || []).filter(function (vacante) {
                return ['publicada', 'activa'].indexOf(normalizar(vacante.status)) !== -1;
            });
            select.innerHTML = '<option value="">Selecciona una vacante</option>' + vacantesElegibles.map(function (vacante) {
                return '<option value="' + escapar(vacante.vacante_uuid) + '">' + escapar(vacante.role) + (vacante.location ? ' · ' + escapar(vacante.location) : '') + '</option>';
            }).join('');
            if (actual) select.value = actual;
        }
        var items = prospectosVisiblesPorRol();
        var esVistaLider = esLider();
        root.querySelectorAll('[data-prospecto-bulk], [data-bs-target="#prospectCreateModal"]').forEach(function (elemento) {
            if (esVistaLider) elemento.classList.add('d-none');
            else if (elemento.hasAttribute('data-bs-target')) elemento.classList.remove('d-none');
        });
        actualizarContadores(items, Boolean(animarResumen));
        var termino = normalizar(busqueda);
        var visibles = items.filter(function (item) {
            var texto = normalizar([item.name, item.role, item.source, item.stage].join(' '));
            return coincideFiltro(item, filtroActual) && (!termino || texto.indexOf(termino) !== -1);
        });
        var filas = root.querySelector('[data-prospecto-rows]');
        if (!filas) return;
        var uuidBloqueado = seleccionUuid();
        var html = visibles.map(function (item) {
            var score = Number(item.score || 0);
            var responsable = item.leader_person_id ? escapar(item.leader_name || 'Responsable asignado') : 'Sin asignar';
            var asignado = Boolean(Number(item.leader_person_id || 0));
            var seleccionable = !esVistaLider && !asignado;
            var duplicado = Number(item.possible_duplicate || 0) ? '<span class="badge bg-label-warning ms-1">Posible duplicado</span>' : '';
            var uuidItem = String(item.vacante_uuid || '').toLowerCase();
            var bloqueado = Boolean(uuidBloqueado && uuidItem !== uuidBloqueado);
            return '<tr' + (bloqueado ? ' class="table-light"' : '') + '><td data-label="Seleccionar">' + (seleccionable ? '<input type="checkbox" data-prospecto-select="' + Number(item.id) + '" data-prospecto-vacante-uuid="' + escapar(uuidItem) + '"' + (seleccionados[item.id] ? ' checked' : '') + (bloqueado ? ' disabled aria-disabled="true" title="La asignación múltiple sólo admite la misma vacante."' : '') + '>' : '') + '</td><td data-label="Prospecto"><strong>' + escapar(item.name) + '</strong>' + duplicado + '<small class="d-block text-muted">' + escapar(item.source || 'Sin origen') + '</small></td>' +
                '<td data-label="Vacante">' + escapar(item.role) + '</td>' +
                '<td data-label="Coincidencia"><span class="badge ' + (score > 0 ? 'bg-label-success' : 'bg-label-secondary') + '">' + (score > 0 ? score + '%' : 'Pendiente') + '</span></td>' +
                '<td data-label="Etapa"><span class="badge ' + claseEtapa(item.stage) + '">' + escapar(etiquetaEtapaEnTabla(item.stage, esVistaLider)) + '</span></td>' +
                '<td data-label="Responsable"><small>' + responsable + '</small></td>' +
                '<td data-label="Acciones" class="text-end recruitment-prospect-action-cell">' + ((!asignado || esVistaLider || puedeAgendarEntrevistas()) ? '<button class="btn btn-sm btn-outline-primary recruitment-prospect-open-btn" type="button" data-prospecto-open="' + Number(item.id) + '"><i class="bx bx-show me-1"></i>Abrir</button>' : '<small class="text-muted">Sólo consulta</small>') + '</td></tr>';
        }).join('');
        if (window.ReclutamientoUI && typeof window.ReclutamientoUI.renderRows === 'function') {
            window.ReclutamientoUI.renderRows(filas, html, { colspan: 7, empty: 'No hay prospectos que coincidan con la vista actual.' });
        } else {
            filas.innerHTML = html || '<tr><td colspan="7" class="text-center text-muted py-4">No hay prospectos que coincidan con la vista actual.</td></tr>';
        }
        actualizarSeleccion();
    }

    function actualizarSeleccion() {
        var root = document.querySelector('[data-prospectos-root]');
        if (!root) return;
        var cantidad = Object.keys(seleccionados).length;
        root.querySelector('[data-prospecto-bulk]').classList.toggle('d-none', cantidad === 0);
        root.querySelector('[data-prospecto-selected-count]').textContent = cantidad;
        var todos = root.querySelector('[data-prospecto-select-all]');
        var visibles = root.querySelectorAll('[data-prospecto-select]');
        var uuid = seleccionUuid();
        var compatibles = prospectosDeVacante(uuid);
        var seleccionadosCompatibles = compatibles.filter(function (item) { return seleccionados[item.id]; });
        var estado = root.querySelector('[data-prospecto-selection-status]');
        if (estado) {
            var etiqueta = compatibles.length ? escapar(compatibles[0].role || 'vacante') : 'vacante';
            estado.textContent = uuid ? etiqueta + ' · ' + seleccionadosCompatibles.length + ' de ' + compatibles.length + ' pendientes de esta vacante.' : '';
            if (uuid && compatibles.length && seleccionadosCompatibles.length === compatibles.length) {
                estado.textContent += ' Todos los prospectos pendientes de esta vacante fueron seleccionados.';
            }
        }
        if (todos) {
            todos.disabled = !uuid;
            todos.title = uuid ? 'Seleccionar todos los prospectos pendientes de esta vacante.' : 'Selecciona primero un prospecto para fijar la vacante.';
            todos.checked = Boolean(uuid && compatibles.length && seleccionadosCompatibles.length === compatibles.length);
        }
    }

    function abrirDrawer() {
        var elemento = document.getElementById('prospectDetailDrawer');
        if (!elemento || !window.bootstrap) return null;
        drawer = bootstrap.Modal.getOrCreateInstance(elemento);
        drawer.show();
        return elemento;
    }

    function detalleHtml(detalle) {
        var score = Number(detalle.porcentaje_general || 0);
        var analizado = Boolean(detalle.evaluacion_id);
        var archivo = Boolean(detalle.archivo_id);
        var estadoAnalisis = normalizar(detalle.analisis_estado);
        var avisoCola = ['pendiente', 'procesando'].indexOf(estadoAnalisis) !== -1
            ? '<div class="alert alert-info py-2 mb-3"><span class="spinner-border spinner-border-sm me-2"></span>' + (estadoAnalisis === 'procesando' ? 'Gemini está analizando el CV en segundo plano.' : 'El análisis quedó en cola y se procesará en segundo plano.') + '</div>'
            : (estadoAnalisis === 'error' ? '<div class="alert alert-danger py-2 mb-3">El último análisis no se completó: ' + escapar(detalle.analisis_error || 'reintenta más tarde.') + '</div>' : '');
        var fortalezas = (detalle.fortalezas || []).map(escapar).join(', ') || 'Pendiente de análisis';
        var brechas = (detalle.brechas || []).map(escapar).join(', ') || 'Sin brechas registradas';
        var criterios = (detalle.criterios || []).map(function (criterio) {
            return '<tr><td>' + escapar(criterio.criterio) + '</td><td><span class="badge ' + (criterio.resultado === 'cumple' ? 'bg-label-success' : criterio.resultado === 'parcial' ? 'bg-label-warning' : 'bg-label-secondary') + '">' + escapar(criterio.resultado) + '</span></td><td>' + escapar(criterio.porcentaje) + '%</td></tr>';
        }).join('');
        var perfil = detalle.texto_filtrado
            ? escapar(detalle.texto_filtrado).replace(/\n/g, '<br>')
            : 'Aún no hay un perfil resumido extraído del CV.';
        var personales = detalle.datos_personales || {};
        var datoPersonal = function (etiqueta, valor, icono) {
            return valor ? '<div class="prospect-personal-data"><i class="bx ' + icono + '" aria-hidden="true"></i><div><small>' + etiqueta + '</small><strong>' + escapar(valor) + '</strong></div></div>' : '';
        };
        var residencia = personales.residencia_encontrada && personales.residencia
            ? personales.residencia + (personales.residencia_precision ? ' · ' + personales.residencia_precision.replace(/_/g, ' ') : '')
            : 'No indicada en el CV';
        var fichaPersonal = datoPersonal('Nombre completo', personales.nombre || detalle.candidato, 'bx-user') +
            datoPersonal('Residencia', residencia, 'bx-map') +
            datoPersonal('Vacante evaluada', detalle.vacante, 'bx-briefcase') +
            datoPersonal('Ubicación de la vacante', detalle.vacante_ubicacion || 'No especificada', 'bx-building-house') +
            datoPersonal('Teléfono', personales.telefono, 'bx-phone') +
            datoPersonal('Correo electrónico', personales.email, 'bx-envelope') +
            datoPersonal('Edad', personales.edad, 'bx-calendar');
        var tablaCriterios = criterios
            ? '<div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Criterio</th><th>Resultado</th><th class="text-end">%</th></tr></thead><tbody>' + criterios + '</tbody></table></div>'
            : '<p class="text-muted mb-0">El análisis aún no ha generado criterios de evaluación.</p>';
        var yaAsignado = Number(detalle.asignacion_lider_id || 0) > 0;
        var asignacion = puedeAsignarProspectos() && !yaAsignado
            ? '<section class="prospect-detail-card" data-prospecto-assignment><div class="d-flex justify-content-between align-items-center gap-2 mb-1"><h6 class="mb-0">Asignar</h6><small class="text-muted">Responsable de la vacante</small></div><p class="text-muted small mb-3">Primero se muestran los líderes configurados en Reclutamiento para esta vacante. “Otro” permite buscar un responsable de nivel superior.</p><div class="text-center text-muted py-2"><span class="spinner-border spinner-border-sm me-2"></span>Cargando responsables…</div></section>'
            : (puedeAsignarProspectos() && yaAsignado ? '<section class="prospect-detail-card"><h6 class="mb-1">Asignar</h6><p class="text-muted mb-0">Este prospecto ya está asignado y no puede volver a asignarse desde esta ficha.</p></section>' : '');
        var whatsapp = detalle.whatsapp_vinculado || {};
        var whatsappCard = '';
        if (whatsapp.activo) {
            var ventanaAbierta = Boolean(whatsapp.ventana_24h_abierta);
            var estadoVentana = ventanaAbierta
                ? '<div class="alert alert-success py-2 mb-3"><i class="bx bx-check-circle me-1"></i><strong>Ventana de WhatsApp activa.</strong> ' + escapar(whatsapp.comentario_ventana || '') + '</div>'
                : '<div class="alert alert-warning py-2 mb-3"><i class="bx bx-time-five me-1"></i><strong>Sin ventana activa de WhatsApp.</strong> ' + escapar(whatsapp.comentario_ventana || 'Para enviar un nuevo mensaje debe usarse una plantilla aprobada por Meta.') + '</div>';
            whatsappCard = '<section class="prospect-detail-card mb-3"><div class="d-flex justify-content-between align-items-start gap-2 mb-2"><div><h6 class="mb-1"><i class="bx bxl-whatsapp text-success me-1"></i>WhatsApp vinculado</h6><small class="text-muted">Origen del CV; es una referencia de la postulación, no el teléfono personal definitivo del candidato.</small></div><button class="btn btn-sm btn-outline-success" type="button" data-prospecto-open-whatsapp><i class="bx bx-message-rounded-dots me-1"></i>Ver conversación</button></div>' +
                '<div class="row g-2 small mb-3"><div class="col-md-4"><span class="text-muted d-block">Línea</span><strong>' + escapar(whatsapp.linea || 'Configurada') + '</strong></div><div class="col-md-4"><span class="text-muted d-block">Contacto</span><strong>' + escapar(whatsapp.telefono_mascarado || 'No disponible') + '</strong></div><div class="col-md-4"><span class="text-muted d-block">Última interacción</span><strong>' + escapar(whatsapp.ultima_interaccion_en || 'Sin datos') + '</strong></div></div>' + estadoVentana +
                '<p class="small text-muted mb-0"><i class="bx bx-info-circle me-1"></i>Antes de comunicarse, valida que la persona y la vacante correspondan a esta postulación.</p></section>';
        }
        return '<section class="prospect-personal-card mb-3"><div class="d-flex align-items-start justify-content-between gap-3 mb-3"><div><span class="prospect-section-eyebrow">Datos del candidato</span><h5 class="mb-1">' + escapar(detalle.candidato) + '</h5><p class="text-muted mb-0">' + escapar(detalle.vacante) + '</p></div><span class="badge ' + (score > 0 ? 'bg-label-success' : 'bg-label-secondary') + '">' + (score > 0 ? score + '% coincidencia' : 'Sin análisis') + '</span></div><div class="prospect-personal-grid">' + fichaPersonal + '</div></section>' +
            '<div class="prospect-detail-card mb-3"><div class="row g-3"><div class="col-6"><small class="text-muted d-block">Etapa</small><strong>' + escapar(etiquetaEtapa(detalle.etapa)) + '</strong></div><div class="col-6"><small class="text-muted d-block">CV</small><strong class="d-block">' + (archivo ? escapar(detalle.nombre_original || 'Cargado') : 'Pendiente') + '</strong>' + (archivo && detalle.archivo_url ? '<button class="btn btn-sm btn-outline-primary mt-2" type="button" data-prospecto-view-pdf="' + escapar(detalle.archivo_url) + '" data-prospecto-pdf-name="' + escapar(detalle.nombre_original || 'CV') + '"><i class="bx bx-file me-1"></i>Ver PDF</button>' : '') + '</div></div></div>' +
            whatsappCard + avisoCola + '<div class="row g-3 mb-3"><div class="col-lg-6"><section class="prospect-detail-card prospect-evaluation-panel h-100"><h6>Perfil resumido</h6><div class="prospect-body-copy">' + perfil + '</div></section></div><div class="col-lg-6"><section class="prospect-detail-card prospect-evaluation-panel h-100"><div class="d-flex justify-content-between align-items-center gap-2 mb-3"><h6 class="mb-0">Análisis de CV</h6><small class="text-muted">' + (analizado ? 'Guardado ' + escapar(detalle.evaluado_en || '') : 'Pendiente') + '</small></div><div class="prospect-body-copy"><p>' + escapar(detalle.resumen || (archivo ? 'El CV está listo para analizarse contra los requisitos de la vacante.' : 'Adjunta un CV para iniciar el análisis.')) + '</p><p><strong>Fortalezas:</strong> ' + fortalezas + '</p><p class="mb-0"><strong>Brechas:</strong> ' + brechas + '</p></div></section></div></div>' +
            '<section class="prospect-detail-card mb-3"><h6 class="mb-3">Compatibilidad en criterios de evaluación</h6>' + tablaCriterios + '</section>' +
            '<div data-prospecto-compatibility-results></div>' +
            asignacion;
    }

    function accionesFooterHtml(detalle) {
        if (esLider()) {
            if (normalizar(detalle && detalle.etapa) === 'entrevista') {
                return '<small class="text-muted">El prospecto ya fue enviado a entrevista.</small>';
            }
            return '<button class="btn btn-outline-primary" type="button" data-prospecto-review><i class="bx bx-check-circle me-1"></i>En revisión</button><button class="btn btn-primary" type="button" data-prospecto-request-interview><i class="bx bx-calendar-event me-1"></i>Solicitar entrevista</button><button class="btn btn-outline-danger" type="button" data-prospecto-discard>Descartar</button>';
        }
        return '<small class="text-muted me-auto d-none d-md-inline">Acciones del prospecto</small>' + (puedeAgendarEntrevistas() && normalizar(detalle && detalle.etapa) === 'entrevista' ? '<button class="btn btn-primary" type="button" data-prospecto-interview><i class="bx bx-calendar-event me-1"></i>Agendar entrevista</button>' : '') + '<button class="btn btn-outline-primary" type="button" data-prospecto-compatibility><i class="bx bx-git-compare me-1"></i>Compatibilidad</button><button class="btn btn-outline-danger" type="button" data-prospecto-discard>Descartar</button>';
    }

    function opcionesResponsables(opciones) {
        return (opciones || []).map(function (persona) {
            return '<option value="' + Number(persona.id) + '" data-responsable-nombre="' + escapar(persona.nombre) + '">' + escapar(persona.nombre) + ' · ' + escapar(persona.puesto_nombre || persona.nivel_posicion || 'Responsable') + '</option>';
        }).join('');
    }

    function abrirAsignacionMasiva(ids, uuid) {
        var modal = document.getElementById('prospectBulkAssignModal');
        if (!modal || !window.bootstrap) return;
        var cuerpo = modal.querySelector('[data-prospecto-bulk-assignment-body]');
        var subtitulo = modal.querySelector('[data-prospecto-bulk-assignment-subtitle]');
        var confirmar = modal.querySelector('[data-prospecto-bulk-assignment-confirm]');
        var instancia = bootstrap.Modal.getOrCreateInstance(modal);
        var responsables = { lideres: [], otros: [] };
        var responsableId = 0;

        subtitulo.textContent = ids.length + (ids.length === 1 ? ' prospecto seleccionado' : ' prospectos seleccionados');
        cuerpo.innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Cargando líderes…</div>';
        confirmar.disabled = true;
        instancia.show();

        function renderizarSelector(mostrarOtros) {
            var opciones = '<option value="">Selecciona un jefe responsable</option>';
            if (mostrarOtros) {
                opciones += responsables.otros.length ? '<optgroup label="Nivel superior a la vacante">' + opcionesResponsables(responsables.otros) + '</optgroup>' : '';
                opciones += '<option value="__volver">Volver a jefes del área</option>';
            } else {
                opciones += responsables.lideres.length ? '<optgroup label="Líderes configurados en Reclutamiento">' + opcionesResponsables(responsables.lideres) + '</optgroup>' : '';
                opciones += '<option value="__otro">Otro responsable de la estructura…</option>';
            }
            cuerpo.innerHTML = '<p class="text-muted small mb-3">La asignación se aplicará a todos los prospectos seleccionados de esta misma vacante.</p><select class="form-select" data-prospecto-bulk-assignment-select>' + opciones + '</select>';
            var select = cuerpo.querySelector('[data-prospecto-bulk-assignment-select]');
            select.addEventListener('change', function () {
                if (select.value === '__otro') { renderizarSelector(true); return; }
                if (select.value === '__volver') { renderizarSelector(false); return; }
                responsableId = Number(select.value || 0);
                confirmar.disabled = !responsableId;
            });
        }

        confirmar.onclick = function () {
            if (!responsableId) return;
            var nombre = cuerpo.querySelector('[data-prospecto-bulk-assignment-select] option:checked');
            window.Swal.fire({
                icon: 'question', title: 'Confirmar asignación', text: '¿Asignar los prospectos seleccionados a ' + (nombre ? (nombre.dataset.responsableNombre || nombre.text) : 'este responsable') + '?',
                showCancelButton: true, confirmButtonText: 'Sí, asignar', cancelButtonText: 'Cancelar', buttonsStyling: false,
                customClass: { container: 'recruitment-swal-over-modal', confirmButton: 'btn btn-primary ms-2', cancelButton: 'btn btn-outline-secondary' }
            }).then(function (resultado) {
                if (!resultado.isConfirmed) return;
                confirmar.disabled = true;
                enviarAccion('/reclutamiento/asignarProspectosLider', { prospecto_vacante_ids: ids, lider_persona_id: responsableId, vacante_uuid: uuid })
                    .then(function () { seleccionados = {}; instancia.hide(); return contexto.recargar(); })
                    .then(function () { return window.Swal.fire({ icon: 'success', title: 'Prospectos asignados', timer: 1500, showConfirmButton: false }); })
                    .catch(function (error) { confirmar.disabled = false; window.Swal.fire({ icon: 'error', title: 'No se pudieron asignar', text: error.message }); });
            });
        };

        fetch('/reclutamiento/opcionesAsignacionProspecto?vacante_uuid=' + encodeURIComponent(uuid))
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudieron consultar responsables.'); return data; }); })
            .then(function (data) { responsables.lideres = data.lideres || []; responsables.otros = data.otros || []; renderizarSelector(false); })
            .catch(function (error) { cuerpo.innerHTML = '<div class="alert alert-danger mb-0">' + escapar(error.message) + '</div>'; });
    }

    function cargarAsignacionFicha(panel, detalle) {
        var contenedor = panel.querySelector('[data-prospecto-assignment]');
        var uuid = String(detalle.vacante_uuid || '').toLowerCase();
        if (!contenedor || !uuid) return;
        fetch('/reclutamiento/opcionesAsignacionProspecto?vacante_uuid=' + encodeURIComponent(uuid))
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudieron consultar responsables.'); return data; }); })
            .then(function (data) {
                var lideres = data.lideres || [];
                var otros = data.otros || [];
                var renderizarSelector = function (mostrarOtros) {
                    var opciones = '<option value="">Selecciona un jefe responsable</option>';
                    if (!mostrarOtros) {
                        opciones += lideres.length ? '<optgroup label="Líderes configurados en Reclutamiento">' + opcionesResponsables(lideres) + '</optgroup>' : '';
                        opciones += '<option value="__otro">Otro responsable de la estructura…</option>';
                    } else {
                        opciones += otros.length ? '<optgroup label="Nivel superior a la vacante">' + opcionesResponsables(otros) + '</optgroup>' : '';
                        opciones += '<option value="__volver">Volver a jefes del área</option>';
                    }
                    contenedor.innerHTML = '<div class="d-flex justify-content-between align-items-center gap-2 mb-1"><h6 class="mb-0">Asignar</h6><small class="text-muted">Responsable de la vacante</small></div><p class="text-muted small mb-3">' + (mostrarOtros ? 'Sólo se muestran responsables del departamento, área o dirección con nivel superior al puesto de la vacante.' : 'Selecciona primero un líder configurado en Reclutamiento. La última opción, “Otro”, limita la búsqueda a niveles superiores.') + '</p><select class="form-select" data-prospecto-assignment-select>' + opciones + '</select>' + (mostrarOtros && !otros.length ? '<small class="text-muted d-block mt-2">No hay otro responsable local que cumpla la jerarquía de esta vacante.</small>' : '');
                    var select = contenedor.querySelector('[data-prospecto-assignment-select]');
                    select.addEventListener('change', function () {
                        var elegido = select.value;
                        if (elegido === '__otro') { renderizarSelector(true); return; }
                        if (elegido === '__volver') { renderizarSelector(false); return; }
                        var responsableId = Number(elegido || 0);
                        if (!responsableId) return;
                        var opcionSeleccionada = select.options[select.selectedIndex];
                        var nombreResponsable = opcionSeleccionada.dataset.responsableNombre || opcionSeleccionada.text;
                        window.Swal.fire({
                            icon: 'question',
                            title: 'Confirmar asignación',
                            text: '¿Asignar a ' + nombreResponsable + '?',
                            showCancelButton: true,
                            confirmButtonText: 'Sí, asignar',
                            cancelButtonText: 'Cancelar',
                            buttonsStyling: false,
                            customClass: { container: 'recruitment-swal-over-modal', confirmButton: 'btn btn-primary ms-2', cancelButton: 'btn btn-outline-secondary' }
                        }).then(function (resultado) {
                            if (!resultado.isConfirmed) { select.value = ''; return; }
                            select.disabled = true;
                            if (drawer) drawer.hide();
                            enviarAccion('/reclutamiento/asignarProspectosLider', { prospecto_vacante_ids: [prospectoActualId], lider_persona_id: responsableId, vacante_uuid: uuid })
                                .then(function () { return contexto.recargar(); })
                                .then(function () {
                                    return window.Swal.fire({ icon: 'success', title: 'Prospecto asignado', text: 'La tabla ya refleja la asignación.', timer: 1800, showConfirmButton: false });
                                })
                                .catch(function (error) {
                                    select.disabled = false;
                                    select.value = '';
                                    window.Swal.fire({ icon: 'error', title: 'No se pudo asignar', text: error.message });
                                });
                        });
                    });
                };
                renderizarSelector(false);
            })
            .catch(function (error) {
                contenedor.innerHTML = '<div class="alert alert-danger mb-0">' + escapar(error.message) + '</div>';
            });
    }

    function abrirProspecto(id) {
        prospectoActualId = Number(id);
        var panel = abrirDrawer();
        if (!panel) return;
        var footer = panel.querySelector('[data-prospecto-detail-actions]');
        if (footer) { footer.classList.add('d-none'); footer.innerHTML = ''; }
        panel.querySelector('[data-prospecto-detail-subtitle]').textContent = 'Cargando ficha y análisis…';
        panel.querySelector('[data-prospecto-detail-body]').innerHTML = '<div class="text-center text-muted py-5"><div class="spinner-border spinner-border-sm me-2"></div>Cargando prospecto…</div>';
        fetch('/reclutamiento/detalleCv?prospecto_vacante_id=' + prospectoActualId)
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo consultar el prospecto.'); return data.detalle; }); })
            .then(function (detalle) {
                panel.querySelector('[data-prospecto-detail-subtitle]').textContent = detalle.archivo_id ? 'CV y evaluación disponibles desde esta ficha.' : 'Este prospecto aún no tiene CV.';
                panel.querySelector('[data-prospecto-detail-body]').innerHTML = detalleHtml(detalle);
                if (footer) { footer.innerHTML = accionesFooterHtml(detalle); footer.classList.remove('d-none'); }
                cargarAsignacionFicha(panel, detalle);
            })
            .catch(function (error) {
                panel.querySelector('[data-prospecto-detail-subtitle]').textContent = 'No fue posible abrir la ficha.';
                panel.querySelector('[data-prospecto-detail-body]').innerHTML = '<div class="alert alert-danger mb-0">' + escapar(error.message) + '</div>';
                if (footer) { footer.classList.add('d-none'); footer.innerHTML = ''; }
            });
    }

    function recargarYReabrir() {
        return contexto.recargar().then(function () { if (prospectoActualId) abrirProspecto(prospectoActualId); });
    }

    function activarResumen() {
        actualizarContadores(prospectosVisiblesPorRol(), true);
    }

    function esperarAnalisis(intentos) {
        intentos = intentos || 0;
        if (!prospectoActualId || intentos >= 30) return;
        window.setTimeout(function () {
            fetch('/reclutamiento/detalleCv?prospecto_vacante_id=' + prospectoActualId)
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    var estado = normalizar((data.detalle || {}).analisis_estado);
                    if (['pendiente', 'procesando'].indexOf(estado) !== -1) return esperarAnalisis(intentos + 1);
                    return recargarYReabrir();
                }).catch(function () {});
        }, 2000);
    }

    function enviarAccion(url, payload) {
        return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo guardar la acción.'); return data; }); });
    }

    function actualizarVistaPreviaEntrevista(formulario, candidato, vacante) {
        var mensaje = formulario.querySelector('[data-prospecto-interview-message]');
        if (!mensaje) return;
        var fecha = formulario.elements.fecha_programada.value;
        var modalidad = formulario.elements.modalidad.value || 'presencial';
        var ubicacion = formulario.elements.ubicacion_o_liga.value.trim() || '[pendiente de definir]';
        var instrucciones = formulario.elements.instrucciones_llegada.value.trim();
        var enlaceMaps = formulario.elements.enlace_maps.value.trim();
        var duracion = Number(formulario.elements.duracion_minutos.value || 30);
        var fechaVisible = fecha ? fecha.replace('T', ' ') : '[fecha y hora por confirmar]';
        mensaje.value = '¡Hola ' + (candidato || '') + '! 👋';
        mensaje.value += '\n\n✨ Queremos invitarte a una entrevista para la vacante de *' + (vacante || 'seleccionada') + '*.';
        mensaje.value += '\n\n📅 *Fecha y hora:* ' + fechaVisible + '\n💼 *Modalidad:* ' + modalidad + '\n⏱️ *Duración estimada:* ' + duracion + ' minutos';
        mensaje.value += '\n📍 *Ubicación:* ' + ubicacion;
        if (enlaceMaps) mensaje.value += '\n🗺️ *Cómo llegar:* ' + enlaceMaps;
        if (instrucciones) mensaje.value += '\n\n📝 *Indicaciones:* ' + instrucciones;
        mensaje.value += '\n\n📩 Por favor confirma tu asistencia:\n1️⃣ Aceptar\n2️⃣ Rechazar\n3️⃣ Reagendar';
    }

    function enlaceGoogleMaps(direccion) {
        direccion = String(direccion || '').trim();
        return direccion ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(direccion) : '';
    }

    function actualizarEnlaceMapa(formulario) {
        var direccion = formulario.elements.ubicacion_o_liga.value.trim();
        var enlace = formulario.elements.enlace_maps.value.trim();
        if (!enlace && direccion) {
            enlace = enlaceGoogleMaps(direccion);
            formulario.elements.enlace_maps.value = enlace;
        }
        var contenedor = formulario.querySelector('[data-prospecto-map-link-wrap]');
        var ancla = formulario.querySelector('[data-prospecto-map-link]');
        if (contenedor && ancla) {
            contenedor.classList.toggle('d-none', !enlace);
            ancla.href = enlace || '#';
        }
    }

    function abrirConversacionWhatsapp() {
        var modal = document.getElementById('prospectWhatsappModal');
        if (!modal || !window.bootstrap || !prospectoActualId) return;
        var subtitulo = modal.querySelector('[data-prospecto-whatsapp-subtitle]');
        var ventana = modal.querySelector('[data-prospecto-whatsapp-window]');
        var mensajes = modal.querySelector('[data-prospecto-whatsapp-messages]');
        var instancia = bootstrap.Modal.getOrCreateInstance(modal);
        subtitulo.textContent = 'Cargando conversación vinculada…';
        ventana.className = 'alert alert-light py-2 mb-3';
        ventana.textContent = 'Consultando disponibilidad de la conversación.';
        mensajes.innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Cargando mensajes…</div>';
        instancia.show();
        fetch('/reclutamiento/conversacionWhatsappProspecto?prospecto_vacante_id=' + encodeURIComponent(prospectoActualId))
            .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo consultar la conversación.'); return data.datos; }); })
            .then(function (datos) {
                var destino = datos.destino || {};
                var hilos = datos.mensajes || [];
                subtitulo.textContent = (destino.nombre || 'Prospecto') + ' · ' + (destino.vacante || '') + (destino.telefono_mascarado ? ' · ' + destino.telefono_mascarado : '');
                ventana.className = 'alert alert-warning py-2 mb-3';
                ventana.innerHTML = '<i class="bx bx-time-five me-1"></i><strong>Consulta de solo lectura.</strong> Si la conversación no tiene actividad entrante en las últimas 24 horas, un envío nuevo requiere una plantilla aprobada por Meta.';
                if (!hilos.length) {
                    mensajes.innerHTML = '<p class="text-muted text-center py-4 mb-0">No hay mensajes para mostrar.</p>';
                    return;
                }
                mensajes.innerHTML = hilos.map(function (mensaje) {
                    var esSalida = String(mensaje.direccion || '').toLowerCase() === 'saliente';
                    var contenido = escapar(mensaje.cuerpo || (mensaje.tipo === 'document' ? '[Documento recibido]' : '[Mensaje sin texto]')).replace(/\n/g, '<br>');
                    var archivo = mensaje.archivo_nombre ? '<div class="small mt-1"><i class="bx bx-paperclip"></i> ' + escapar(mensaje.archivo_nombre) + '</div>' : '';
                    return '<div class="d-flex ' + (esSalida ? 'justify-content-end' : 'justify-content-start') + '"><div class="border rounded p-2 ' + (esSalida ? 'bg-primary text-white' : 'bg-light') + '" style="max-width:85%"><div>' + contenido + '</div>' + archivo + '<small class="d-block mt-1 ' + (esSalida ? 'text-white-50' : 'text-muted') + '">' + escapar(mensaje.fecha || '') + '</small></div></div>';
                }).join('');
            })
            .catch(function (error) {
                subtitulo.textContent = 'No fue posible cargar la conversación.';
                ventana.className = 'alert alert-danger py-2 mb-3';
                ventana.textContent = error.message;
                mensajes.innerHTML = '';
            });
    }

    function manejarClick(evento) {
        var boton = evento.target.closest('button, [data-prospecto-toggle-form], [data-prospecto-filter]');
        if (!boton) return;
        if (boton.dataset.prospectoOpen) abrirProspecto(boton.dataset.prospectoOpen);
        if (boton.dataset.prospectoViewPdf) {
            abrirVisorPdf(boton.dataset.prospectoViewPdf, boton.dataset.prospectoPdfName || 'CV del prospecto');
            return;
        }
        if (boton.hasAttribute('data-prospecto-open-whatsapp')) {
            abrirConversacionWhatsapp();
            return;
        }
        if (boton.dataset.prospectoFilter) {
            filtroActual = boton.dataset.prospectoFilter;
            document.querySelectorAll('[data-prospecto-filter]').forEach(function (item) { item.classList.toggle('active', item.dataset.prospectoFilter === filtroActual); });
            renderizar();
        }
        if (boton.hasAttribute('data-prospecto-assign')) {
            var ids = Object.keys(seleccionados).map(Number);
            var uuid = seleccionUuid();
            if (!ids.length || !uuid) return;
            abrirAsignacionMasiva(ids, uuid);
            return;
        }
        if (!prospectoActualId) return;
        if (boton.hasAttribute('data-prospecto-request-interview')) {
            boton.disabled = true;
            enviarAccion('/reclutamiento/actualizarEtapaProspecto', { prospecto_vacante_id: prospectoActualId, etapa: 'entrevista' })
                .then(function () { if (drawer) drawer.hide(); return contexto.recargar(); })
                .catch(function (error) { window.Swal.fire({ icon: 'error', title: 'No se pudo solicitar la entrevista', text: error.message }); })
                .finally(function () { boton.disabled = false; });
            return;
        }
        if (boton.hasAttribute('data-prospecto-interview')) {
            var modalEntrevista = document.getElementById('prospectInterviewModal');
            var formulario = modalEntrevista && modalEntrevista.querySelector('[data-prospecto-interview-form]');
            if (!modalEntrevista || !formulario || !window.bootstrap) return;
            formulario.reset();
            formulario.elements.prospecto_vacante_id.value = prospectoActualId;
            var candidato = (document.querySelector('[data-prospecto-detail-body] h5') || {}).textContent || '';
            var registro = candidatos().filter(function (item) { return Number(item.id) === Number(prospectoActualId); })[0] || {};
            modalEntrevista.querySelector('[data-prospecto-interview-candidate]').textContent = candidato;
            modalEntrevista.dataset.prospectoCandidate = candidato;
            modalEntrevista.dataset.prospectoVacancy = registro.vacancy || registro.role || '';
            actualizarVistaPreviaEntrevista(formulario, candidato, registro.vacancy || registro.role || '');
            bootstrap.Modal.getOrCreateInstance(modalEntrevista).show();
            return;
        }
        if (boton.hasAttribute('data-prospecto-review')) {
            var etapa = 'en_revision';
            boton.disabled = true;
            enviarAccion('/reclutamiento/actualizarEtapaProspecto', { prospecto_vacante_id: prospectoActualId, etapa: etapa })
                .then(function () { return contexto.recargar(); })
                .then(function () {
                    if (etapa === 'en_revision' && drawer) drawer.hide();
                    else return abrirProspecto(prospectoActualId);
                })
                .catch(function (error) { window.alert(error.message); })
                .finally(function () { boton.disabled = false; });
            return;
        }
        if (boton.hasAttribute('data-prospecto-assign-current')) {
            seleccionados[prospectoActualId] = true;
            if (drawer) drawer.hide();
            renderizar();
            var asignacion = document.querySelector('[data-prospecto-bulk]');
            if (asignacion) asignacion.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            return;
        }
        if (boton.hasAttribute('data-prospecto-compatibility')) {
            boton.disabled = true;
            boton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Evaluando compatibilidad…';
            enviarAccion('/reclutamiento/compatibilidadProspecto', { prospecto_vacante_id: prospectoActualId })
                .then(function (data) {
                    var destino = document.querySelector('[data-prospecto-compatibility-results]');
                    if (!destino) return;
                    var filas = (data.resultados || []).map(function (item) {
                        var porcentaje = Number(item.porcentaje || 0);
                        var estado = item.ya_postulado ? '<span class="badge bg-label-secondary">Ya postulado</span>' : (!item.disponible ? '<span class="badge bg-label-warning">No disponible</span>' : '<button class="btn btn-sm btn-outline-primary" type="button" data-prospecto-apply-compatible="' + escapar(item.vacante_uuid) + '">Agregar a Prospectos</button>');
                        return '<tr><td><strong>' + escapar(item.titulo) + '</strong><small class="d-block text-muted">' + escapar(item.area || 'Sin área') + '</small></td><td><span class="badge ' + (porcentaje >= 70 ? 'bg-label-success' : porcentaje >= 45 ? 'bg-label-warning' : 'bg-label-secondary') + '">' + (item.disponible ? porcentaje + '%' : '—') + '</span></td><td><small>' + escapar((item.brechas || []).slice(0, 2).join(', ') || item.mensaje || item.recomendacion || 'Sin observaciones') + '</small></td><td class="text-end">' + estado + '</td></tr>';
                    }).join('');
                    destino.innerHTML = '<div class="prospect-detail-card mb-3"><h6 class="mb-3">Compatibilidad con vacantes abiertas</h6><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Vacante</th><th>Coincidencia</th><th>Observaciones</th><th></th></tr></thead><tbody>' + (filas || '<tr><td colspan="4" class="text-center text-muted py-3">No hay otras vacantes abiertas para comparar.</td></tr>') + '</tbody></table></div></div>';
                }).catch(function (error) { window.alert(error.message); }).finally(function () { boton.disabled = false; boton.innerHTML = '<i class="bx bx-git-compare me-1"></i>Compatibilidad'; });
            return;
        }
        if (boton.dataset.prospectoApplyCompatible) {
            boton.disabled = true;
            enviarAccion('/reclutamiento/crearPostulacionCompatible', { prospecto_vacante_id: prospectoActualId, vacante_uuid: boton.dataset.prospectoApplyCompatible })
                .then(function () { if (drawer) drawer.hide(); return contexto.recargar(); })
                .then(function () { window.alert('La postulación compatible se agregó a Prospectos. Selecciónala para asignarla a un líder de su área.'); })
                .catch(function (error) { window.alert(error.message); }).finally(function () { boton.disabled = false; });
            return;
        }
        if (boton.hasAttribute('data-prospecto-discard')) {
            var motivo = window.prompt('Indica el motivo del descarte:');
            if (!motivo || !motivo.trim()) return;
            enviarAccion('/reclutamiento/descartarProspecto', { prospecto_vacante_id: prospectoActualId, motivo: motivo.trim() }).then(function () { prospectoActualId = null; if (drawer) drawer.hide(); return contexto.recargar(); }).catch(function (error) { window.alert(error.message); });
        }
    }

    function esperarPdfJs() {
        if (window.pdfjsLib && typeof window.pdfjsLib.getDocument === 'function') return Promise.resolve(window.pdfjsLib);
        return new Promise(function (resolve, reject) {
            var intentos = 0;
            var espera = window.setInterval(function () {
                if (window.pdfjsLib && typeof window.pdfjsLib.getDocument === 'function') {
                    window.clearInterval(espera);
                    resolve(window.pdfjsLib);
                } else if (++intentos >= 30) {
                    window.clearInterval(espera);
                    reject(new Error('El visor de PDF no está disponible.'));
                }
            }, 100);
        });
    }

    function abrirVisorPdf(url, nombre) {
        var visor = document.getElementById('prospectPdfModal');
        if (!visor || !window.bootstrap) return;
        var contenedor = visor.querySelector('[data-prospecto-pdf-canvas]');
        var renderId = ++renderizadoPdfId;
        visor.querySelector('#prospectPdfModalTitle').textContent = nombre;
        contenedor.innerHTML = '<div class="recruitment-pdf-state"><span class="spinner-border spinner-border-sm me-2"></span>Cargando CV…</div>';
        bootstrap.Modal.getOrCreateInstance(visor, { backdrop: false }).show();
        Promise.all([esperarPdfJs(), fetch(url, { credentials: 'same-origin' }).then(function (respuesta) {
            if (!respuesta.ok) throw new Error('No fue posible obtener el CV.');
            return respuesta.arrayBuffer();
        })]).then(function (resultado) {
            if (renderId !== renderizadoPdfId) return;
            var pdfjs = resultado[0];
            if (pdfjs.GlobalWorkerOptions) pdfjs.GlobalWorkerOptions.workerSrc = '/assets/vendor/libs/pdf-viewer/pdf.worker.mjs';
            return pdfjs.getDocument({ data: new Uint8Array(resultado[1]) }).promise;
        }).then(function (pdf) {
            if (!pdf || renderId !== renderizadoPdfId) return;
            contenedor.innerHTML = '';
            var ancho = Math.max(360, contenedor.clientWidth - 64);
            var tareas = [];
            for (var numero = 1; numero <= pdf.numPages; numero++) {
                (function (paginaNumero) {
                    tareas.push(pdf.getPage(paginaNumero).then(function (pagina) {
                        if (renderId !== renderizadoPdfId) return;
                        var base = pagina.getViewport({ scale: 1 });
                        var viewport = pagina.getViewport({ scale: Math.max(.7, Math.min(2, ancho / base.width)) });
                        var canvas = document.createElement('canvas');
                        var escala = window.devicePixelRatio || 1;
                        canvas.width = Math.ceil(viewport.width * escala);
                        canvas.height = Math.ceil(viewport.height * escala);
                        canvas.style.width = Math.ceil(viewport.width) + 'px';
                        canvas.style.height = Math.ceil(viewport.height) + 'px';
                        contenedor.appendChild(canvas);
                        return pagina.render({ canvasContext: canvas.getContext('2d', { alpha: false }), viewport: viewport, transform: escala === 1 ? null : [escala, 0, 0, escala, 0, 0] }).promise;
                    }));
                })(numero);
            }
            return Promise.all(tareas);
        }).catch(function () {
            if (renderId === renderizadoPdfId) contenedor.innerHTML = '<div class="recruitment-pdf-state">No se pudo mostrar el CV.</div>';
        });
    }

    function enlazarEventos() {
        var root = document.querySelector('[data-prospectos-root]');
        if (!root || root.dataset.prospectosEnlazados === '1') return;
        root.dataset.prospectosEnlazados = '1';
        var modalAlta = document.getElementById('prospectCreateModal');
        if (modalAlta && modalAlta.parentElement !== document.body) {
            document.body.appendChild(modalAlta);
        }
        var fichaProspecto = document.getElementById('prospectDetailDrawer');
        if (fichaProspecto && fichaProspecto.parentElement !== document.body) {
            document.body.appendChild(fichaProspecto);
        }
        var modalAsignacionMasiva = document.getElementById('prospectBulkAssignModal');
        if (modalAsignacionMasiva && modalAsignacionMasiva.parentElement !== document.body) {
            document.body.appendChild(modalAsignacionMasiva);
        }
        if (fichaProspecto) fichaProspecto.addEventListener('click', manejarClick);
        var visorPdf = document.getElementById('prospectPdfModal');
        if (visorPdf && visorPdf.parentElement !== document.body) document.body.appendChild(visorPdf);
        if (visorPdf) visorPdf.addEventListener('hidden.bs.modal', function () { renderizadoPdfId++; visorPdf.querySelector('[data-prospecto-pdf-canvas]').innerHTML = ''; });
        var modalEntrevista = document.getElementById('prospectInterviewModal');
        if (modalEntrevista && modalEntrevista.parentElement !== document.body) document.body.appendChild(modalEntrevista);
        var modalMapa = document.getElementById('prospectMapModal');
        if (modalMapa && modalMapa.parentElement !== document.body) document.body.appendChild(modalMapa);
        var formularioEntrevista = modalEntrevista && modalEntrevista.querySelector('[data-prospecto-interview-form]');
        if (formularioEntrevista && modalMapa) {
            var buscarMapa = modalMapa.querySelector('[data-prospecto-map-search]');
            var marcoMapa = modalMapa.querySelector('[data-prospecto-map-frame]');
            var confirmarMapa = modalMapa.querySelector('[data-prospecto-map-confirm]');
            var cargarMapa = function () {
                var direccion = buscarMapa.value.trim();
                confirmarMapa.disabled = !direccion;
                marcoMapa.src = direccion ? 'https://www.google.com/maps?q=' + encodeURIComponent(direccion) + '&output=embed' : 'about:blank';
            };
            formularioEntrevista.querySelector('[data-prospecto-open-map]').addEventListener('click', function () {
                buscarMapa.value = formularioEntrevista.elements.ubicacion_o_liga.value.trim();
                cargarMapa();
                bootstrap.Modal.getOrCreateInstance(modalMapa).show();
            });
            buscarMapa.addEventListener('input', cargarMapa);
            confirmarMapa.addEventListener('click', function () {
                var direccion = buscarMapa.value.trim();
                if (!direccion) return;
                formularioEntrevista.elements.ubicacion_o_liga.value = direccion;
                formularioEntrevista.elements.enlace_maps.value = enlaceGoogleMaps(direccion);
                actualizarEnlaceMapa(formularioEntrevista);
                actualizarVistaPreviaEntrevista(formularioEntrevista, modalEntrevista.dataset.prospectoCandidate || '', modalEntrevista.dataset.prospectoVacancy || '');
                bootstrap.Modal.getInstance(modalMapa).hide();
            });
        }
        if (formularioEntrevista) formularioEntrevista.addEventListener('input', function (evento) {
            if (evento.target.name === 'mensaje_personalizado') return;
            if (evento.target.name === 'ubicacion_o_liga') formularioEntrevista.elements.enlace_maps.value = '';
            actualizarEnlaceMapa(formularioEntrevista);
            actualizarVistaPreviaEntrevista(formularioEntrevista, modalEntrevista.dataset.prospectoCandidate || '', modalEntrevista.dataset.prospectoVacancy || '');
        });
        if (formularioEntrevista) formularioEntrevista.addEventListener('change', function (evento) {
            if (evento.target.name === 'mensaje_personalizado') return;
            actualizarEnlaceMapa(formularioEntrevista);
            actualizarVistaPreviaEntrevista(formularioEntrevista, modalEntrevista.dataset.prospectoCandidate || '', modalEntrevista.dataset.prospectoVacancy || '');
        });
        if (formularioEntrevista) formularioEntrevista.addEventListener('submit', function (evento) {
            evento.preventDefault();
            var botonEnviar = formularioEntrevista.querySelector('[type="submit"]');
            botonEnviar.disabled = true;
            var datosEntrevista = Object.fromEntries(new FormData(formularioEntrevista).entries());
            enviarAccion('/reclutamiento/prepararInvitacionEntrevista', { prospecto_vacante_id: datosEntrevista.prospecto_vacante_id })
                .then(function (preparacion) {
                    if (!preparacion.destino_disponible) {
                        return window.Swal.fire({ icon: 'warning', title: 'Sin conversación de WhatsApp', text: 'Se guardará la entrevista, pero no habrá envío automático.', showCancelButton: true, confirmButtonText: 'Guardar sin envío', cancelButtonText: 'Cancelar' });
                    }
                    if (preparacion.ventana_abierta) return { isConfirmed: true };
                    if (!preparacion.plantilla_configurada) {
                        return window.Swal.fire({ icon: 'warning', title: 'Falta plantilla aprobada', text: 'La ventana de 24 horas terminó. Se puede guardar la agenda y dejar el envío pendiente.', showCancelButton: true, confirmButtonText: 'Guardar pendiente', cancelButtonText: 'Cancelar' });
                    }
                    return window.Swal.fire({ icon: 'warning', title: 'Se usará una plantilla de WhatsApp', text: 'La conversación superó 24 horas; Meta puede generar un cobro por la plantilla. ¿Deseas continuar?', showCancelButton: true, confirmButtonText: 'Continuar con plantilla', cancelButtonText: 'Cancelar' });
                })
                .then(function (confirmacion) {
                    if (!confirmacion.isConfirmed) return null;
                    return enviarAccion('/reclutamiento/agendarEntrevista', datosEntrevista);
                })
                .then(function (data) { if (!data) return null; bootstrap.Modal.getInstance(modalEntrevista).hide(); if (drawer) drawer.hide(); return contexto.recargar().then(function () { return data; }); })
                .then(function (data) { if (!data) return null; return window.Swal.fire({ icon: data.mensaje_enviado ? 'success' : 'warning', title: 'Entrevista agendada', text: data.mensaje || '' }); })
                .catch(function (error) { window.Swal.fire({ icon: 'error', title: 'No se pudo agendar', text: error.message }); })
                .finally(function () { botonEnviar.disabled = false; });
        });
        root.addEventListener('click', manejarClick);
        root.addEventListener('keydown', function (evento) {
            if ((evento.key === 'Enter' || evento.key === ' ') && evento.target.matches('[data-prospecto-filter]')) {
                evento.preventDefault();
                evento.target.click();
            }
        });
        root.addEventListener('change', function (evento) {
            if (evento.target.dataset.prospectoSelect) {
                var uuidActual = seleccionUuid();
                var uuidNuevo = String(evento.target.dataset.prospectoVacanteUuid || '').toLowerCase();
                if (evento.target.checked && (!uuidNuevo || (uuidActual && uuidActual !== uuidNuevo))) {
                    evento.target.checked = false;
                    window.alert('La asignación múltiple sólo permite prospectos de la misma vacante (UUID).');
                    return;
                }
                if (evento.target.checked) seleccionados[evento.target.dataset.prospectoSelect] = true;
                else delete seleccionados[evento.target.dataset.prospectoSelect];
                renderizar();
            }
            if (evento.target.hasAttribute('data-prospecto-select-all')) {
                var uuidSeleccionado = seleccionUuid();
                if (!uuidSeleccionado) {
                    evento.target.checked = false;
                    return window.alert('Selecciona primero un prospecto para fijar la vacante de la asignación múltiple.');
                }
                root.querySelectorAll('[data-prospecto-select]').forEach(function (input) {
                    if (String(input.dataset.prospectoVacanteUuid || '').toLowerCase() !== uuidSeleccionado) return;
                    if (evento.target.checked) seleccionados[input.dataset.prospectoSelect] = true;
                    else delete seleccionados[input.dataset.prospectoSelect];
                });
                renderizar();
            }
        });
        var busquedaResponsable = modalAlta && modalAlta.querySelector('[data-prospecto-responsable-busqueda]');
        var responsableId = modalAlta && modalAlta.querySelector('[data-prospecto-responsable-id]');
        var resultadosResponsable = modalAlta && modalAlta.querySelector('[data-prospecto-responsable-resultados]');
        var seleccionResponsable = modalAlta && modalAlta.querySelector('[data-prospecto-responsable-seleccion]');
        var esperaResponsable;
        if (busquedaResponsable && responsableId && resultadosResponsable) {
            busquedaResponsable.addEventListener('input', function () {
                var texto = busquedaResponsable.value.trim();
                responsableId.value = '';
                seleccionResponsable.textContent = 'Selecciona quién dará seguimiento.';
                resultadosResponsable.classList.add('d-none');
                window.clearTimeout(esperaResponsable);
                var vacanteUuid = String((modalAlta && modalAlta.querySelector('[data-prospecto-vacante]') || {}).value || '').toLowerCase();
                if (texto.length < 2 || !vacanteUuid) return;
                esperaResponsable = window.setTimeout(function () {
                    fetch('/reclutamiento/buscarResponsablesProspectos?q=' + encodeURIComponent(texto) + '&vacante_uuid=' + encodeURIComponent(vacanteUuid))
                        .then(function (response) { return response.json(); })
                        .then(function (data) {
                            var personas = data.success ? (data.personas || []) : [];
                            resultadosResponsable.innerHTML = personas.map(function (persona) {
                                return '<button class="list-group-item list-group-item-action" type="button" data-prospecto-responsable="' + Number(persona.id) + '" data-nombre="' + escapar(persona.nombre) + '">' + escapar(persona.nombre) + '<small class="d-block text-muted">No. empleado: ' + escapar(persona.numero_empleado || 'Sin registro') + '</small></button>';
                            }).join('') || '<span class="list-group-item text-muted">No se encontró una persona activa.</span>';
                            resultadosResponsable.classList.remove('d-none');
                        }).catch(function () { resultadosResponsable.classList.add('d-none'); });
                }, 250);
            });
            resultadosResponsable.addEventListener('click', function (evento) {
                var opcion = evento.target.closest('[data-prospecto-responsable]');
                if (!opcion) return;
                responsableId.value = opcion.dataset.prospectoResponsable;
                busquedaResponsable.value = opcion.dataset.nombre;
                seleccionResponsable.textContent = 'Responsable seleccionado.';
                resultadosResponsable.classList.add('d-none');
            });
        }
        var buscadorAsignacion = root.querySelector('[data-prospecto-assignment-leader-search]');
        var liderAsignacionId = root.querySelector('[data-prospecto-leader-id]');
        var resultadosAsignacion = root.querySelector('[data-prospecto-assignment-leader-results]');
        var esperaAsignacion;
        if (buscadorAsignacion && liderAsignacionId && resultadosAsignacion) {
            buscadorAsignacion.addEventListener('input', function () {
                var texto = buscadorAsignacion.value.trim();
                var uuid = seleccionUuid();
                liderAsignacionId.value = '';
                resultadosAsignacion.classList.add('d-none');
                window.clearTimeout(esperaAsignacion);
                if (texto.length < 2 || !uuid) return;
                esperaAsignacion = window.setTimeout(function () {
                    fetch('/reclutamiento/buscarResponsablesProspectos?q=' + encodeURIComponent(texto) + '&vacante_uuid=' + encodeURIComponent(uuid))
                        .then(function (response) { return response.json(); })
                        .then(function (data) {
                            var personas = data.success ? (data.personas || []) : [];
                            resultadosAsignacion.innerHTML = personas.map(function (persona) {
                                return '<button class="list-group-item list-group-item-action" type="button" data-prospecto-assignment-leader="' + Number(persona.id) + '" data-nombre="' + escapar(persona.nombre) + '">' + escapar(persona.nombre) + '<small class="d-block text-muted">' + escapar(persona.puesto_nombre || 'Líder') + ' · No. empleado: ' + escapar(persona.numero_empleado || 'Sin registro') + '</small></button>';
                            }).join('') || '<span class="list-group-item text-muted">No hay líderes activos para esta vacante.</span>';
                            resultadosAsignacion.classList.remove('d-none');
                        }).catch(function () { resultadosAsignacion.classList.add('d-none'); });
                }, 250);
            });
            resultadosAsignacion.addEventListener('click', function (evento) {
                var opcion = evento.target.closest('[data-prospecto-assignment-leader]');
                if (!opcion) return;
                liderAsignacionId.value = opcion.dataset.prospectoAssignmentLeader;
                buscadorAsignacion.value = opcion.dataset.nombre;
                resultadosAsignacion.classList.add('d-none');
            });
        }
        var formularioAlta = modalAlta && modalAlta.querySelector('[data-prospecto-form]');
        if (!formularioAlta) return;
        formularioAlta.addEventListener('submit', function (evento) {
            evento.preventDefault();
            var formulario = evento.currentTarget;
            var alerta = formulario.querySelector('[data-prospecto-form-alert]');
            var enviar = formulario.querySelector('[type="submit"]');
            if (!responsableId || !responsableId.value) {
                alerta.className = 'alert alert-danger mb-0';
                alerta.textContent = 'Selecciona un responsable de seguimiento de la lista.';
                busquedaResponsable.focus();
                return;
            }
            enviar.disabled = true;
            fetch('/reclutamiento/guardarProspecto', { method: 'POST', body: new FormData(formulario) })
                .then(function (response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo guardar el prospecto.'); return data; }); })
                .then(function () { formulario.reset(); if (window.bootstrap) window.bootstrap.Modal.getOrCreateInstance(document.getElementById('prospectCreateModal')).hide(); return contexto.recargar(); })
                .catch(function (error) { alerta.className = 'alert alert-danger mt-3 mb-0'; alerta.textContent = error.message; })
                .finally(function () { enviar.disabled = false; });
        });
    }

    function inicializar(contextoInicial) {
        contexto = contextoInicial;
        window.ReclutamientoModulosEstado.registrar('prospectosCv');
        enlazarEventos();
        renderizar(false);
        var raizProspectos = document.querySelector('[data-prospectos-root]');
        if (raizProspectos && !raizProspectos.classList.contains('d-none')) {
            window.requestAnimationFrame(activarResumen);
        }
        return contextoInicial;
    }

    return { inicializar: inicializar, renderizar: renderizar, activarResumen: activarResumen };
}());
