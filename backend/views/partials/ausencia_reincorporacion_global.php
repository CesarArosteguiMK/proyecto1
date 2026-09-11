<?php
$___ausenciaReincorporacionPersonaId = (int)($_SESSION['usuario_id'] ?? $_SESSION['persona_id'] ?? 0);
$___ausenciaReincorporacionActiva = array_key_exists('notificar_fin_ausencia', $_SESSION)
    ? !empty($_SESSION['notificar_fin_ausencia'])
    : false;

if (!array_key_exists('notificar_fin_ausencia', $_SESSION)
    && $___ausenciaReincorporacionPersonaId > 0
    && class_exists('\\Models\\Perfil')) {
    try {
        $___ausenciaReincorporacionActiva = \Models\Perfil::notificacionesFinAusenciaActivas($___ausenciaReincorporacionPersonaId);
        $_SESSION['notificar_fin_ausencia'] = $___ausenciaReincorporacionActiva ? 1 : 0;
    } catch (\Throwable $e) {
        error_log('ausencia_reincorporacion_global preferencia -> ' . $e->getMessage());
    }
}

if (!$___ausenciaReincorporacionActiva) {
    return;
}
?>
<style>
.sparta-absence-rejoin-backdrop{position:fixed;inset:0;z-index:10080;background:rgba(15,23,42,.58);display:flex;align-items:center;justify-content:center;padding:22px;}
.sparta-absence-rejoin-backdrop[hidden]{display:none!important;}
.sparta-absence-rejoin-card{width:min(560px,calc(100vw - 32px));max-height:calc(100vh - 44px);overflow:auto;background:#fff;border-radius:16px;box-shadow:0 24px 80px rgba(15,23,42,.28);border:1px solid rgba(148,163,184,.28);animation:spartaAbsenceModalPulse 2.4s ease-in-out infinite;}
.sparta-absence-rejoin-head{display:flex;align-items:flex-start;gap:14px;padding:24px 24px 16px;border-bottom:1px solid #e5e7eb;}
.sparta-absence-rejoin-icon{position:relative;width:46px;height:46px;border-radius:14px;display:flex;align-items:center;justify-content:center;background:#eff6ff;color:#1A52A8;font-size:21px;flex:0 0 auto;animation:spartaAbsenceIconPulse 1.7s ease-in-out infinite;}
.sparta-absence-rejoin-icon::after{content:"";position:absolute;inset:-7px;border-radius:18px;border:2px solid rgba(26,82,168,.22);animation:spartaAbsenceIconRing 1.7s ease-out infinite;pointer-events:none;}
.sparta-absence-rejoin-title{font-size:20px;font-weight:800;color:#0f172a;margin:0;}
.sparta-absence-rejoin-subtitle{margin:4px 0 0;color:#64748b;font-size:14px;line-height:1.4;}
.sparta-absence-rejoin-body{padding:18px 24px 8px;}
.sparta-absence-rejoin-item{border:1px solid #dbeafe;background:#f8fbff;border-radius:12px;padding:14px 16px;margin-bottom:12px;}
.sparta-absence-rejoin-name{font-weight:800;color:#1e293b;margin-bottom:5px;}
.sparta-absence-rejoin-message{color:#334155;font-size:14px;line-height:1.45;margin:0;}
.sparta-absence-rejoin-meta{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;}
.sparta-absence-rejoin-pill{font-size:12px;font-weight:700;border-radius:999px;padding:5px 10px;background:#e0f2fe;color:#075985;}
.sparta-absence-rejoin-footer{display:flex;justify-content:flex-end;padding:16px 24px 22px;}
.sparta-absence-rejoin-close{border:0;border-radius:10px;background:#1A52A8;color:#fff;font-weight:800;padding:10px 18px;box-shadow:0 8px 22px rgba(26,82,168,.24);}
.sparta-absence-rejoin-close:hover{background:#2563C4;}
.sparta-absence-rejoin-close:disabled{opacity:.7;cursor:wait;}
.sparta-absence-rejoin-error{display:none;margin:0 24px 12px;padding:10px 12px;border-radius:9px;background:#fff1f2;color:#b91c1c;font-size:13px;font-weight:600;}
.sparta-absence-rejoin-error.is-visible{display:block;}
body.dark-mode .sparta-absence-rejoin-card{background:#0f172a;border-color:#334155;}
body.dark-mode .sparta-absence-rejoin-head{border-bottom-color:#334155;}
body.dark-mode .sparta-absence-rejoin-title{color:#e2e8f0;}
body.dark-mode .sparta-absence-rejoin-subtitle{color:#94a3b8;}
body.dark-mode .sparta-absence-rejoin-item{background:#111827;border-color:#1e40af;}
body.dark-mode .sparta-absence-rejoin-name{color:#f8fafc;}
body.dark-mode .sparta-absence-rejoin-message{color:#cbd5e1;}
@keyframes spartaAbsenceModalPulse{0%,100%{box-shadow:0 24px 80px rgba(15,23,42,.28);}50%{box-shadow:0 24px 88px rgba(26,82,168,.34);}}
@keyframes spartaAbsenceIconPulse{0%,100%{transform:scale(1);}50%{transform:scale(1.06);}}
@keyframes spartaAbsenceIconRing{0%{opacity:.85;transform:scale(.86);}100%{opacity:0;transform:scale(1.45);}}
@media (prefers-reduced-motion:reduce){.sparta-absence-rejoin-card,.sparta-absence-rejoin-icon,.sparta-absence-rejoin-icon::after{animation:none!important;}}
</style>
<div id="spartaAbsenceRejoinBackdrop" class="sparta-absence-rejoin-backdrop" role="dialog" aria-modal="true" aria-labelledby="spartaAbsenceRejoinTitle" hidden>
    <div class="sparta-absence-rejoin-card" role="document">
        <div class="sparta-absence-rejoin-head">
            <div class="sparta-absence-rejoin-icon"><i class="fa-solid fa-calendar-day"></i></div>
            <div>
                <h2 class="sparta-absence-rejoin-title" id="spartaAbsenceRejoinTitle">Aviso de reincorporacion</h2>
                <p class="sparta-absence-rejoin-subtitle" id="spartaAbsenceRejoinSubtitle">Hay ausencias que terminan hoy y requieren seguimiento para manana.</p>
            </div>
        </div>
        <div class="sparta-absence-rejoin-body" data-sparta-absence-rejoin-list></div>
        <div class="sparta-absence-rejoin-error" data-sparta-absence-rejoin-error aria-live="polite"></div>
        <div class="sparta-absence-rejoin-footer">
            <button type="button" class="sparta-absence-rejoin-close" data-sparta-absence-rejoin-close>Entendido</button>
        </div>
    </div>
</div>
<script>
(function(){
    'use strict';
    var backdrop = document.getElementById('spartaAbsenceRejoinBackdrop');
    if (!backdrop || !window.fetch) return;

    var list = backdrop.querySelector('[data-sparta-absence-rejoin-list]');
    var closeBtn = backdrop.querySelector('[data-sparta-absence-rejoin-close]');
    var subtitle = document.getElementById('spartaAbsenceRejoinSubtitle');
    var error = backdrop.querySelector('[data-sparta-absence-rejoin-error]');
    var pendientes = [];

    var escapeHtml = function(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
            return {'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;'}[ch];
        });
    };

    var render = function(alertas) {
        pendientes = Array.isArray(alertas) ? alertas.slice() : [];
        renderSiguiente();
    };

    var renderSiguiente = function() {
        var alerta = pendientes[0];
        if (!alerta) {
            backdrop.hidden = true;
            document.body.style.overflow = '';
            return;
        }

        error.classList.remove('is-visible');
        error.textContent = '';
        closeBtn.disabled = false;
        closeBtn.textContent = pendientes.length > 1 ? 'Entendido, ver siguiente' : 'Entendido';

        subtitle.textContent = pendientes.length === 1
            ? 'Una ausencia termina hoy y requiere seguimiento para manana.'
            : 'Quedan ' + pendientes.length + ' reincorporaciones por confirmar.';

        var nombre = alerta.nombre || 'Usuario sin nombre registrado';
        var motivo = alerta.motivo || 'ausencia';
        var fecha = alerta.fecha_reincorporacion_texto || alerta.fecha_reincorporacion || '';
        var mensaje = alerta.mensaje || (
            'El usuario ' + nombre + ', que estaba por ' + motivo + ', debe reincorporarse manana'
            + (fecha ? ' (' + fecha + ')' : '') + '.'
        );
        list.innerHTML = '<article class="sparta-absence-rejoin-item">'
            + '<div class="sparta-absence-rejoin-name">' + escapeHtml(nombre) + '</div>'
            + '<p class="sparta-absence-rejoin-message">' + escapeHtml(mensaje) + '</p>'
            + '<div class="sparta-absence-rejoin-meta">'
            + '<span class="sparta-absence-rejoin-pill">Motivo: ' + escapeHtml(motivo) + '</span>'
            + (fecha ? '<span class="sparta-absence-rejoin-pill">Reincorporacion: ' + escapeHtml(fecha) + '</span>' : '')
            + '</div></article>';

        closeBtn.onclick = function() {
            closeBtn.disabled = true;
            closeBtn.textContent = 'Guardando...';
            var formData = new FormData();
            formData.append('origen', alerta.origen || '');
            fetch('/perfil/confirmarAlertaFinAusencia', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
            })
                .then(function(response) { return response.ok ? response.json() : null; })
                .then(function(result) {
                    if (!result || !result.success) {
                        throw new Error((result && result.mensaje) || 'No se pudo confirmar el aviso.');
                    }
                    pendientes.shift();
                    renderSiguiente();
                })
                .catch(function(requestError) {
                    error.textContent = requestError.message || 'No se pudo guardar la confirmacion. Intenta de nuevo.';
                    error.classList.add('is-visible');
                    closeBtn.disabled = false;
                    closeBtn.textContent = pendientes.length > 1 ? 'Entendido, ver siguiente' : 'Entendido';
                });
        };

        backdrop.hidden = false;
        document.body.style.overflow = 'hidden';
        setTimeout(function(){ closeBtn.focus(); }, 30);
    };

    var cargarAlertasPendientes = function() {
        if (pendientes.length || !backdrop.hidden) {
            return;
        }
        fetch('/perfil/alertasFinAusencia', {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {'Accept': 'application/json'}
        })
            .then(function(response) { return response.ok ? response.json() : null; })
            .then(function(result) {
                if (result && result.success && result.activo) {
                    render(result.alertas || []);
                }
            })
            .catch(function(){});
    };

    document.addEventListener('DOMContentLoaded', function() {
        cargarAlertasPendientes();
        window.setInterval(cargarAlertasPendientes, 120000);
    }, {once: true});
})();
</script>
