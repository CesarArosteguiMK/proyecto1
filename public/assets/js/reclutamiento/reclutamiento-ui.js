/*
 * Base visual exclusiva de Reclutamiento.
 * Reutiliza Bootstrap ya cargado por Sparta; no modifica componentes globales.
 */
(function (window, document) {
    'use strict';

    var STATUS = {
        urgente: 'danger', alta: 'warning', normal: 'secondary',
        publicada: 'success', activa: 'success', programada: 'success', entrevista: 'primary',
        pendiente: 'warning', por_revisar: 'warning', en_revision: 'info', revisado: 'info',
        descartado: 'danger', cerrada: 'secondary', borrador: 'secondary'
    };

    function key(value) {
        return String(value || '')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase().trim().replace(/\s+/g, '_');
    }

    function escapeHtml(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }

    function badge(value, fallback) {
        var variant = STATUS[key(value)] || fallback || 'secondary';
        return '<span class="badge bg-label-' + variant + '">' + escapeHtml(value) + '</span>';
    }

    function renderRows(target, html, options) {
        options = options || {};
        var bodies = typeof target === 'string'
            ? document.querySelectorAll(target)
            : [target];
        var empty = options.empty || 'No hay información para mostrar.';
        var colspan = Number(options.colspan || 1);
        var content = html || '<tr><td colspan="' + colspan + '" class="text-center text-muted py-4">' + escapeHtml(empty) + '</td></tr>';
        bodies.forEach(function (body) {
            if (body && body.closest) destroyDataTable(body.closest('[data-recruitment-datatable]'));
            if (body) body.innerHTML = content;
        });
        enhanceTables();
        initDataTables();
    }

    function loading(target, active, message) {
        if (!target) return;
        if (!active) {
            target.removeAttribute('aria-busy');
            return;
        }
        target.setAttribute('aria-busy', 'true');
        target.innerHTML = '<div class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div>' + escapeHtml(message || 'Cargando…') + '</div>';
    }

    function modal(id, options) {
        var element = typeof id === 'string' ? document.getElementById(id) : id;
        if (!element || !window.bootstrap) return null;
        element.classList.add('recruitment-modal');
        return window.bootstrap.Modal.getOrCreateInstance(element, options || {});
    }

    function enhanceTables(scope) {
        (scope || document).querySelectorAll('.recruitment-table').forEach(function (table) {
            var labels = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
                return th.textContent.trim();
            });
            table.querySelectorAll('tbody tr').forEach(function (row) {
                Array.prototype.forEach.call(row.children, function (cell, index) {
                    if (cell.tagName === 'TD' && labels[index]) cell.dataset.label = labels[index];
                });
            });
        });
    }

    /* Conserva el patrón ya utilizado por Gestión de Personal. El vendor se
       carga globalmente; si no está disponible, la tabla normal sigue usable. */
    function destroyDataTable(table) {
        if (!table || !window.jQuery || !window.jQuery.fn || !window.jQuery.fn.DataTable) return;
        if (window.jQuery.fn.DataTable.isDataTable(table)) {
            window.jQuery(table).DataTable().destroy();
        }
    }

    function initDataTables(scope) {
        if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.DataTable) return;
        (scope || document).querySelectorAll('[data-recruitment-datatable]').forEach(function (table) {
            if (window.jQuery.fn.DataTable.isDataTable(table)) return;
            var columnas = table.querySelectorAll('thead th').length;
            var filasIncompletas = Array.prototype.some.call(table.tBodies[0] ? table.tBodies[0].rows : [], function (fila) {
                // `HTMLTableRowElement.cells` sólo toma las celdas directas de
                // la fila. Es más fiable que un selector con :scope durante la
                // primera carga y detecta correctamente la fila vacía con colspan.
                var celdas = fila.cells;
                // renderRows usa colspan para el estado vacío. También se evita
                // inicializar tablas con filas parciales mientras se actualizan.
                return celdas.length !== columnas || Array.prototype.some.call(celdas, function (celda) { return celda.colSpan > 1 || celda.rowSpan > 1; });
            });
            if (filasIncompletas) return;
            var nonOrderable = String(table.dataset.recruitmentNonOrderable || '-1').split(',').map(function (value) { return Number(value.trim()); }).filter(function (value) { return !Number.isNaN(value); });
            var responsivePriorities = String(table.dataset.recruitmentResponsivePriority || '').split(',').map(function (definition) {
                var partes = definition.split(':');
                var columna = Number(String(partes[0] || '').trim());
                var prioridad = Number(String(partes[1] || '').trim());
                return !Number.isNaN(columna) && !Number.isNaN(prioridad) ? { targets: columna, responsivePriority: prioridad } : null;
            }).filter(Boolean);
            window.jQuery(table).DataTable({
                lengthMenu: [[10, 40, -1], [10, 40, 'Todos']],
                pageLength: 10,
                order: [],
                autoWidth: false,
                responsive: {
                    details: { type: 'inline', target: 'tr' }
                },
                columnDefs: [{ targets: nonOrderable, orderable: false, searchable: false }].concat(responsivePriorities),
                language: {
                    emptyTable: 'No hay datos disponibles',
                    info: 'Mostrando de _START_ a _END_ de _TOTAL_ registros',
                    infoEmpty: 'Sin registros para mostrar',
                    zeroRecords: 'No se encontraron registros',
                    lengthMenu: 'Mostrar _MENU_ registros',
                    search: 'Buscar:'
                }
            });
        });
    }

    function init(scope) {
        enhanceTables(scope);
        initDataTables(scope);
        (scope || document).querySelectorAll('.modal').forEach(function (element) {
            element.classList.add('recruitment-modal');
        });
    }

    window.ReclutamientoUI = {
        badge: badge,
        escapeHtml: escapeHtml,
        renderRows: renderRows,
        loading: loading,
        modal: modal,
        enhanceTables: enhanceTables,
        initDataTables: initDataTables,
        init: init
    };
}(window, document));
