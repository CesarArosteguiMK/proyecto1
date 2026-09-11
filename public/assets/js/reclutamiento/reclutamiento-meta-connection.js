(function () {
    'use strict';
    function activar() {
        const boton = document.getElementById('syncMetaAds'); if (!boton) return;
        boton.addEventListener('click', function () {
            boton.disabled = true;
            fetch('/reclutamiento/sincronizarMetaAds', { method: 'POST' }).then(function (respuesta) { return respuesta.json(); }).then(function (datos) {
                window.alert(datos.success ? 'Meta está conectado. Se actualizaron ' + (datos.total || 0) + ' anuncios.' : (datos.mensaje || 'Meta no está conectado.'));
            }).catch(function () { window.alert('Meta no está conectado. Configura las variables de acceso y vuelve a intentarlo.'); }).finally(function () { boton.disabled = false; });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', activar); else activar();
}());
