window.ReclutamientoModulos = window.ReclutamientoModulos || {};

window.ReclutamientoModulos.roles = (function () {
    'use strict';

    function inicializar(contexto) {
        window.ReclutamientoModulosEstado.registrar('roles');
        return contexto;
    }

    return { inicializar: inicializar };
}());
