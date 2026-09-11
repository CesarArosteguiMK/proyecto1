window.ReclutamientoModulos = window.ReclutamientoModulos || {};

window.ReclutamientoModulos.mensajes = (function () {
    'use strict';

    function inicializar(contexto) {
        window.ReclutamientoModulosEstado.registrar('mensajes');
        return contexto;
    }

    return { inicializar: inicializar };
}());
