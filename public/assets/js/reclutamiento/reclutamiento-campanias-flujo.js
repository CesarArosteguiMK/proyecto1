(function () {
    'use strict';
    window.ReclutamientoCampaniasFlujoActivo = true;

    function esVacanteOperable(card) {
        const id = Number(card.querySelector('[data-campaign-vacancy]').dataset.campaignVacancy);
        const vacante = window.ReclutamientoCampaniasEstado ? (window.ReclutamientoCampaniasEstado().vacancies || []).find(function (item) { return Number(item.id) === id; }) : null;
        return !!vacante && ['activa', 'publicada'].includes(String(vacante.status || '').trim().toLowerCase());
    }

    function campañasMetaDisponibles() {
        const datos = window.ReclutamientoCampaniasEstado ? window.ReclutamientoCampaniasEstado() : {};
        const unicas = new Map();
        (datos.metaAds || []).forEach(function (anuncio) {
            const nombre = String(anuncio.nombre_campania || '').trim();
            if (!nombre) return;
            const clave = String(anuncio.meta_campaign_id || nombre);
            if (!unicas.has(clave)) unicas.set(clave, { id: clave, nombre: nombre, conjuntos: new Set() });
            if (anuncio.nombre_conjunto) unicas.get(clave).conjuntos.add(anuncio.nombre_conjunto);
        });
        return Array.from(unicas.values());
    }

    function configurarFechasCampania(modal) {
        const inicio = modal.querySelector('#campaignStart');
        const fin = modal.querySelector('#campaignEnd');
        if (!inicio || !fin) return;
        inicio.type = 'text'; fin.type = 'text'; inicio.readOnly = true; fin.readOnly = true;
        if (typeof flatpickr === 'undefined') return;
        const opciones = {
            enableTime: true,
            time_24hr: true,
            dateFormat: 'Y-m-d H:i',
            altInput: true,
            altFormat: 'd/m/Y H:i',
            allowInput: false,
            clickOpens: true,
            appendTo: document.body,
            disableMobile: true,
            locale: (flatpickr.l10ns && flatpickr.l10ns.es) ? flatpickr.l10ns.es : 'es',
            static: false
        };
        const limitarFin = function (fechas) {
            const fechaInicio = fechas && fechas[0] ? fechas[0] : null;
            fin._flatpickr.set('minDate', fechaInicio || null);
            if (fechaInicio && fin._flatpickr.selectedDates[0] && fin._flatpickr.selectedDates[0] <= fechaInicio) fin._flatpickr.clear();
        };
        if (!inicio._flatpickr) flatpickr(inicio, Object.assign({}, opciones, { onChange: limitarFin }));
        if (!fin._flatpickr) flatpickr(fin, opciones);
    }

    function configurarEstadoMeta(modal) {
        let campo = modal.querySelector('#campaignCity');
        if (!campo) return;
        const etiqueta = campo.closest('.col-md-6')?.querySelector('label');
        if (etiqueta) etiqueta.textContent = 'Estado de público *';
        if (campo.tagName === 'INPUT') {
            const selector = document.createElement('select');
            selector.id = campo.id; selector.className = campo.className; selector.required = true; selector.disabled = true;
            campo.replaceWith(selector); campo = selector;
        }
        let aviso = modal.querySelector('#campaignStateNotice');
        if (!aviso) { aviso = document.createElement('div'); aviso.id = 'campaignStateNotice'; aviso.className = 'small text-muted mt-2'; campo.closest('.col-md-6')?.appendChild(aviso); }
        const actualizar = function () {
            const estado = window.ReclutamientoCampaniasEstado ? window.ReclutamientoCampaniasEstado() : {};
            const seleccionadas = Array.from(modal.querySelectorAll('[data-campaign-vacancy]:checked'));
            const estados = Array.from(new Set(seleccionadas.map(function (check) { const vacante = (estado.vacancies || []).find(function (item) { return Number(item.id) === Number(check.dataset.campaignVacancy); }); return String((vacante && vacante.state) || '').trim(); }).filter(Boolean)));
            campo.innerHTML = '<option value="">Selecciona las vacantes</option>' + estados.map(function (item) { return '<option value="' + item.replace(/"/g, '&quot;') + '">' + item + '</option>'; }).join('');
            campo.disabled = estados.length !== 1;
            if (estados.length === 1) { campo.value = estados[0]; aviso.className = 'small text-success mt-2'; aviso.textContent = 'Zona de Meta: ' + estados[0] + '.'; }
            else if (estados.length > 1) { aviso.className = 'small text-danger mt-2'; aviso.textContent = 'Las vacantes seleccionadas pertenecen a estados distintos. Elige vacantes de un solo estado.'; }
            else { aviso.className = 'small text-muted mt-2'; aviso.textContent = 'Selecciona vacantes de un mismo estado para definir la zona de Meta.'; }
            modal.dataset.estadosCompatibles = estados.length === 1 ? '1' : '0';
        };
        if (!campo.dataset.estadoMetaPreparado) { campo.dataset.estadoMetaPreparado = '1'; modal.addEventListener('change', function (evento) { if (evento.target.matches('[data-campaign-vacancy]')) actualizar(); }); }
        actualizar();
    }

    function prepararSelectorCampañas(modal) {
        const cuerpo = modal.querySelector('.modal-body');
        if (!cuerpo) return;
        let division = document.getElementById('campaignMetaSplit');
        if (!division) {
            const elementos = Array.from(cuerpo.children);
            division = document.createElement('div'); division.id = 'campaignMetaSplit'; division.className = 'row g-3';
            const formulario = document.createElement('div'); formulario.id = 'campaignMetaFormColumn'; formulario.className = 'col-12';
            const lista = document.createElement('aside'); lista.id = 'campaignMetaListColumn'; lista.className = 'col-xl-3 d-none';
            lista.innerHTML = '<div class="border rounded h-100 p-3 bg-body-tertiary"><h6 class="mb-1">Campañas activas</h6><small class="text-muted d-block mb-3">Elige dónde se integrarán las vacantes.</small><div id="campaignMetaList" class="d-grid gap-2"></div></div>';
            elementos.forEach(function (elemento) { formulario.appendChild(elemento); });
            division.append(formulario, lista); cuerpo.appendChild(division);
        }
        const modo = document.getElementById('campaignMetaMode');
        const columnaFormulario = document.getElementById('campaignMetaFormColumn');
        const columnaLista = document.getElementById('campaignMetaListColumn');
        const selector = document.getElementById('campaignMetaExisting');
        const lista = document.getElementById('campaignMetaList');
        const actualizar = function () {
            const elegirExistente = modo && modo.value === 'existente';
            columnaFormulario.className = elegirExistente ? 'col-xl-9' : 'col-12';
            columnaLista.classList.toggle('d-none', !elegirExistente);
            if (!elegirExistente || !lista || !selector) return;
            const campañas = campañasMetaDisponibles();
            selector.innerHTML = '<option value="">Selecciona una campaña</option>' + campañas.map(function (campaña) { return '<option value="' + campaña.id.replace(/"/g, '&quot;') + '">' + campaña.nombre + '</option>'; }).join('');
            lista.innerHTML = campañas.length ? campañas.map(function (campaña) { return '<button type="button" class="btn btn-outline-primary text-start p-2" data-meta-campaign-choice="' + campaña.id.replace(/"/g, '&quot;') + '"><strong class="d-block text-truncate">' + campaña.nombre + '</strong><small class="text-muted">' + (campaña.conjuntos.size ? campaña.conjuntos.size + ' conjunto(s)' : 'Activa en Meta') + '</small></button>'; }).join('') : '<div class="small text-muted">Aún no hay campañas activas disponibles. Actualiza desde Meta cuando esté configurado.</div>';
            lista.querySelectorAll('[data-meta-campaign-choice]').forEach(function (boton) { boton.addEventListener('click', function () { selector.value = boton.dataset.metaCampaignChoice; lista.querySelectorAll('button').forEach(function (item) { item.classList.remove('active'); }); boton.classList.add('active'); }); });
        };
        if (modo && !modo.dataset.selectorCampañasPreparado) { modo.dataset.selectorCampañasPreparado = '1'; modo.addEventListener('change', actualizar); }
        actualizar();
    }

    function prepararModal() {
        const modal = document.getElementById('campaignComposerModal');
        if (!modal) return;
        const titulo = modal.querySelector('.modal-title');
        const subtitulo = modal.querySelector('.modal-header small');
        if (titulo) titulo.textContent = 'Nueva campaña';
        if (subtitulo) subtitulo.textContent = 'Define aquí la campaña, sus vacantes y la publicación en Meta.';
        const datos = modal.querySelector('.modal-body > .row.g-3.mb-4');
        if (datos) {
            const plantilla = document.getElementById('campaignCanvaTemplate');
            if (plantilla) { plantilla.required = false; plantilla.closest('.col-md-8')?.classList.add('d-none'); }
            const abrir = document.getElementById('campaignOpenCanva'); if (abrir) abrir.closest('.col-md-4')?.classList.add('d-none');
        }
        const modoMeta = document.getElementById('campaignMetaMode');
        const existentes = document.getElementById('campaignMetaExistingWrap');
        if (modoMeta && existentes && !modoMeta.dataset.enlazado) {
            modoMeta.dataset.enlazado = '1';
            modoMeta.addEventListener('change', function () { existentes.classList.toggle('d-none', modoMeta.value !== 'existente'); });
        }
        const estadoMeta = document.getElementById('campaignMetaConnection');
        if (estadoMeta) { estadoMeta.textContent = 'Se validará al crear'; estadoMeta.className = 'badge bg-label-info'; }
        const objetivoMeta = modal.querySelector('#campaignMetaPanel #campaignObjective');
        if (objetivoMeta) { objetivoMeta.id = 'campaignMetaObjective'; objetivoMeta.previousElementSibling.htmlFor = 'campaignMetaObjective'; objetivoMeta.previousElementSibling.textContent = 'Objetivo en Meta'; }
        configurarFechasCampania(modal);
        prepararSelectorCampañas(modal);
        const panel = document.getElementById('campaignContextPanel');
        if (!panel || panel.dataset.flujoCampaniaPreparado === '1') return;
        panel.dataset.flujoCampaniaPreparado = '1';
        const encabezado = panel.querySelector('h6');
        if (encabezado) encabezado.textContent = 'Vacantes de la campaña';
        const ayuda = panel.querySelector('small');
        if (ayuda) ayuda.textContent = 'Una campaña puede tener varias vacantes; cada una tendrá su publicación independiente.';
        const checks = Array.from(panel.querySelectorAll('[data-campaign-vacancy]'));
        checks.forEach(function (check) {
            const tarjeta = check.closest('.col-md-6');
            if (tarjeta && !esVacanteOperable(tarjeta)) tarjeta.remove();
        });
        const disponibles = Array.from(panel.querySelectorAll('[data-campaign-vacancy]'));
        const listaVacantes = panel.querySelector('.row.g-2.mb-4');
        if (listaVacantes) {
            listaVacantes.className = 'list-group list-group-flush border rounded mb-4';
            Array.from(listaVacantes.children).forEach(function (elemento) {
                elemento.className = 'list-group-item p-0';
                const etiqueta = elemento.querySelector('label');
                if (etiqueta) etiqueta.className = 'form-check d-flex align-items-center gap-2 px-3 py-2 mb-0 cursor-pointer';
            });
        }
        const contador = document.createElement('div');
        contador.id = 'campaignFlowCount';
        contador.className = 'small text-primary fw-semibold mb-3';
        const actualizar = function () {
            const total = disponibles.filter(function (check) { return check.checked; }).length;
            contador.textContent = total ? total + (total === 1 ? ' vacante agregada' : ' vacantes agregadas') : 'Selecciona una o más vacantes activas.';
        };
        const fila = listaVacantes || panel.querySelector('.row');
        if (fila) fila.parentNode.insertBefore(contador, fila);
        disponibles.forEach(function (check) { check.addEventListener('change', actualizar); });
        actualizar();
        configurarEstadoMeta(modal);
        const mensaje = panel.querySelector('.row.g-3');
        if (mensaje) {
            const separador = document.createElement('div');
            separador.className = 'border-top mt-4 pt-4';
            separador.innerHTML = '<h6 class="mb-1">Mensaje de la campaña</h6><small class="text-muted">Aplica a todas sus publicaciones y no reemplaza los datos de cada vacante.</small>';
            mensaje.parentNode.insertBefore(separador, mensaje);
        }
    }

    function valor(id) { const nodo = document.getElementById(id); return nodo ? nodo.value : ''; }
    function responder(response) { return response.json().then(function (data) { if (!response.ok || !data.success) throw new Error(data.mensaje || 'No se pudo guardar la campaña.'); return data; }); }

    document.addEventListener('DOMContentLoaded', function () {
        const nuevo = document.getElementById('newCampaign');
        const formulario = document.getElementById('campaignComposerForm');
        if (nuevo) nuevo.addEventListener('click', function () { window.setTimeout(prepararModal, 0); });
        if (!formulario) return;
        formulario.addEventListener('submit', function (evento) {
            evento.preventDefault();
            evento.stopImmediatePropagation();
            const vacanteIds = Array.from(document.querySelectorAll('[data-campaign-vacancy]:checked')).map(function (input) { return Number(input.dataset.campaignVacancy); });
            if (!valor('campaignName').trim() || !vacanteIds.length) { window.alert('Indica el nombre y al menos una vacante activa.'); return; }
            const boton = formulario.querySelector('[type="submit"]');
            if (boton) boton.disabled = true;
            const inicio = valor('campaignStart'); const fin = valor('campaignEnd'); const presupuesto = Number(valor('campaignBudget'));
            const ciudad = valor('campaignCity').trim(); const modoMeta = valor('campaignMetaMode');
            const enlace = valor('campaignLandingUrl').trim(); const formularioMeta = valor('campaignLeadForm').trim();
            if (document.getElementById('campaignComposerModal').dataset.estadosCompatibles !== '1') { window.alert('Las vacantes deben pertenecer al mismo estado para configurar la zona de Meta.'); return; }
            if (!inicio || !fin || new Date(fin) <= new Date(inicio) || !presupuesto || presupuesto < 100 || !ciudad) { window.alert('Completa el periodo, presupuesto y estado de la campaña.'); return; }
            if (modoMeta === 'existente' && !valor('campaignMetaExisting')) { window.alert('Selecciona la campaña activa de Meta que usarás.'); return; }
            if (!formularioMeta && !enlace) { window.alert('Indica un formulario de Meta o un enlace para postularse.'); return; }
            const ubicaciones = Array.from(document.querySelectorAll('[data-meta-placement]:checked')).map(function (input) { return input.value; });
            if (!ubicaciones.length) { window.alert('Elige al menos una ubicación para la publicación.'); return; }
            const publicaciones = vacanteIds.map(function (vacanteId) { return { vacante_id: vacanteId, canal: valor('campaignChannel').toLowerCase(), plantilla_canva_id: 0, flyer_generado_id: Number((window.ReclutamientoFlyersPreparados || {})[vacanteId] || 0) }; });
            fetch('/reclutamiento/guardarCampania', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({
                nombre: valor('campaignName').trim(), objetivo: valor('campaignObjective'), publico_principal: valor('campaignAudience'),
                tono: valor('campaignTone'), llamado_accion: valor('campaignCta'), vacante_ids: vacanteIds, publicaciones: publicaciones,
                plantilla_canva_id: 0, canal: valor('campaignChannel').toLowerCase(), formato: valor('campaignFormat'), programada_para: inicio,
                fecha_fin: fin, presupuesto: presupuesto, tipo_presupuesto: valor('campaignBudgetType'), objetivo_meta: valor('campaignMetaObjective'), ciudad: ciudad, radio_km: Number(valor('campaignRadius') || 25),
                ubicaciones: ubicaciones, formulario_meta: formularioMeta, enlace_postulacion: enlace, modo_meta: modoMeta, meta_campaign_id: valor('campaignMetaExisting')
            }) }).then(responder).then(function () {
                bootstrap.Modal.getInstance(document.getElementById('campaignComposerModal')).hide();
                return window.ReclutamientoModulos && window.ReclutamientoModulos.campanias ? null : null;
            }).then(function () { window.location.reload(); }).catch(function (error) { window.alert(error.message); }).finally(function () { if (boton) boton.disabled = false; });
        }, true);
    });
}());
