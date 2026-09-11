window.ReclutamientoModulos = window.ReclutamientoModulos || {};

window.ReclutamientoModulos.miDia = (function () {
    'use strict';

    function inicializar(contexto) {
        window.ReclutamientoModulosEstado.registrar('miDia');
        return contexto;
    }

    return { inicializar: inicializar };
}());
