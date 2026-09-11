<div class="container-xxl flex-grow-1 container-p-y" data-conect-wa>
  <div class="d-flex justify-content-between align-items-start mb-4">
    <div><h4 class="fw-bold mb-1">Conect WA</h4><p class="text-muted mb-0">Bandeja reutilizable de WhatsApp Cloud API.</p></div>
    <label class="d-flex align-items-center gap-2 mb-0"><span class="text-muted small">Línea</span><select class="form-select form-select-sm" id="waLine" aria-label="Línea de WhatsApp"></select></label>
    <small class="text-muted" id="waSyncStatus">Actualización automática</small>
  </div>
  <div class="wa-chat card">
    <aside class="wa-chat__contacts">
      <div class="wa-chat__contacts-head"><strong>Conversaciones</strong><button type="button" class="btn btn-sm btn-primary" id="waNewChat"><i class="fa-solid fa-plus"></i> Nuevo</button></div>
      <div class="wa-chat__contacts-list" id="waContacts"></div>
    </aside>
    <section class="wa-chat__thread">
      <header class="wa-chat__thread-head"><div><strong id="waContactTitle">Selecciona o captura un teléfono</strong><small id="waContactMeta">Los mensajes entrantes crearán conversaciones automáticamente.</small></div></header>
      <div class="wa-chat__messages" id="waMessages"><div class="wa-chat__empty">Selecciona una conversación para ver el historial.</div></div>
      <form class="wa-chat__composer" id="waComposer">
        <label class="visually-hidden" for="waPhone">Teléfono</label>
        <select class="form-select" id="waCountry" aria-label="Código de país"><option value="52">México +52</option><option value="502">Guatemala +502</option><option value="57">Colombia +57</option></select>
        <input class="form-control" id="waPhone" name="telefono" inputmode="tel" placeholder="Número de teléfono" required>
        <button class="btn btn-outline-primary" type="button" id="waSaveContact">Guardar teléfono</button>
        <textarea class="form-control" id="waText" name="mensaje" rows="2" placeholder="Escribe un mensaje" required></textarea>
        <button class="btn btn-primary" type="submit" id="waSend"><i class="fa-solid fa-paper-plane me-1"></i>Enviar</button>
      </form>
      <small class="wa-chat__note">Los mensajes de texto libres solo se permiten dentro de la ventana de atención de 24 horas de WhatsApp; fuera de ella se requiere una plantilla aprobada.</small>
    </section>
  </div>
</div>
<script defer src="/assets/js/conect_wa/conect_wa.js?v=9"></script>
