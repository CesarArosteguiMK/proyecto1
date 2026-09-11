window.ReclutamientoModulos = window.ReclutamientoModulos || {};
window.ReclutamientoModulosEstado = window.ReclutamientoModulosEstado || {
    inicializados: [],
    registrar: function (nombre) {
        if (!this.inicializados.includes(nombre)) this.inicializados.push(nombre);
    }
};

window.ReclutamientoModulos.complementos = (function () {
    'use strict';

    function inicializar(contexto) {
        window.ReclutamientoModulosEstado.registrar('complementos');
        return contexto;
    }

    return { inicializar: inicializar };
}());
