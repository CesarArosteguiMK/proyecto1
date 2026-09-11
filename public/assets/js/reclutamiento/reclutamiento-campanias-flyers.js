(function () {
    'use strict';
    function estado() { return window.ReclutamientoCampaniasEstado ? window.ReclutamientoCampaniasEstado() : {}; }
    function escapar(valor) { return String(valor || '').replace(/[&<>"']/g, function (caracter) { return ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' })[caracter]; }); }
    function plantillaSugerida(vacante, plantillas) {
        const nombre = String(vacante.role || '').toLowerCase();
        const tipo = /(director|directiv)/.test(nombre) ? 'directiva' : /(geren|jefatur)/.test(nombre) ? 'gerencia' : 'general';
        return plantillas.find(function (plantilla) { return plantilla.tipo === tipo; }) || plantillas[0];
    }
    function renderizar() {
        const panel = document.getElementById('campaignContextPanel');
        if (!panel) return;
        const seleccionadas = Array.from(panel.querySelectorAll('[data-campaign-vacancy]:checked')).map(function (input) { return Number(input.dataset.campaignVacancy); });
        let destino = document.getElementById('campaignPublicationFlyers');
        if (!destino) { destino = document.createElement('section'); destino.id = 'campaignPublicationFlyers'; destino.className = 'border-top mt-4 pt-4'; panel.appendChild(destino); }
        const datos = estado();
        const plantillas = (datos.plantillasFlyer || []).filter(function (plantilla) { return plantilla.estado === 'activa' && plantilla.zonas_json; });
        if (!seleccionadas.length) { destino.innerHTML = ''; return; }
        if (!plantillas.length) { destino.innerHTML = '<h6 class="mb-1">Publicaciones preparadas</h6><div class="alert alert-warning mt-3 mb-0">Aún no hay diseños disponibles.</div>'; return; }
        destino.innerHTML = '<h6 class="mb-1">Publicaciones preparadas</h6><small class="text-muted d-block mb-3">Cada vacante tendrá su propia publicación y su diseño se asigna automáticamente.</small><div class="row g-3">' + seleccionadas.map(function (id) {
            const vacante = (datos.vacancies || []).find(function (item) { return Number(item.id) === id; }); if (!vacante) return '';
            const sugerida = plantillaSugerida(vacante, plantillas);
            return '<div class="col-md-6"><article class="border rounded p-3 h-100"><strong>' + escapar(vacante.role) + '</strong><small class="d-block text-muted mb-2">' + escapar(vacante.location || 'Ubicación no indicada') + '</small><small class="d-block text-primary mb-3">Diseño asignado: ' + escapar(sugerida.nombre) + '</small><input type="hidden" data-publication-flyer-template="' + id + '" value="' + sugerida.id + '"><button type="button" class="btn btn-sm btn-outline-primary" data-publication-flyer-preview="' + id + '"><i class="fa-solid fa-image me-1"></i>Preparar vista previa</button></article></div>';
        }).join('') + '</div>';
    }
    function abrirVistaPrevia(boton) {
        const vacanteId = Number(boton.dataset.publicationFlyerPreview);
        const selector = document.querySelector('[data-publication-flyer-template="' + vacanteId + '"]');
        const plantillaId = selector ? selector.value : '';
        document.getElementById('newFlyerPreview').click();
        window.setTimeout(function () {
            const plantilla = document.getElementById('flyerPreviewTemplate'); const vacante = document.getElementById('flyerPreviewVacancy');
            plantilla.value = plantillaId; vacante.value = String(vacanteId); vacante.dispatchEvent(new Event('change'));
        }, 0);
    }
    document.addEventListener('DOMContentLoaded', function () {
        document.addEventListener('change', function (evento) { if (evento.target.matches('[data-campaign-vacancy]')) window.setTimeout(renderizar, 0); });
        document.addEventListener('click', function (evento) { const boton = evento.target.closest('[data-publication-flyer-preview]'); if (boton) abrirVistaPrevia(boton); });
        const nuevo = document.getElementById('newCampaign'); if (nuevo) nuevo.addEventListener('click', function () { window.setTimeout(renderizar, 20); });
    });
}());
