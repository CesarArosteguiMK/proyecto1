<div class="container-xxl flex-grow-1 container-p-y" data-conect-wa-camp>
  <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
    <div><h4 class="fw-bold mb-1">Conect WA · Campañas</h4><p class="text-muted mb-0">Simulación visual del recorrido desde un anuncio hasta la conversación de Reclutamiento.</p></div>
    <span class="badge bg-label-warning px-3 py-2"><i class="bx bx-flask me-1"></i>Datos ficticios · no conecta con Meta ni WhatsApp</span>
  </div>
  <div class="alert alert-info d-flex gap-2 align-items-start"><i class="bx bx-info-circle fs-5"></i><div><strong>Comportamiento mostrado.</strong> Al llegar un mensaje desde una campaña, el identificador del anuncio permite reconocer la vacante y orientar al candidato sin que tenga que buscarla manualmente.</div></div>
  <div class="cwc-layout">
    <aside class="cwc-campaigns card"><div class="card-header"><strong>Campañas simuladas</strong><small>Origen del contacto</small></div><div id="cwcCampaigns" class="cwc-campaign-list"></div></aside>
    <main class="cwc-chat card">
      <header class="cwc-chat-head"><div class="cwc-avatar">LM</div><div><strong id="cwcContactName">Laura Martínez</strong><small id="cwcContactMeta">Llegó desde campaña · Vacante detectada</small></div><span class="badge bg-label-success ms-auto">Simulado</span></header>
      <section class="cwc-attribution" id="cwcAttribution"></section>
      <section class="cwc-messages" id="cwcMessages" aria-live="polite"></section>
      <div class="cwc-actions" id="cwcQuickActions"><button type="button" data-cwc-action="cv">Enviar CV</button><button type="button" data-cwc-action="vacantes">Ver vacantes</button><button type="button" data-cwc-action="cancelar">Cancelar</button></div>
      <form class="cwc-composer" id="cwcComposer"><input class="form-control" id="cwcText" autocomplete="off" placeholder="Escribe una respuesta simulada"><button class="btn btn-success" type="submit"><i class="bx bx-send me-1"></i>Enviar</button></form>
      <small class="cwc-note">Esta pantalla no guarda conversaciones, no usa tokens y no envía mensajes externos.</small>
    </main>
    <aside class="cwc-flow card"><div class="card-header"><strong>Flujo identificado</strong><small>Qué hace el sistema</small></div><ol id="cwcFlow" class="cwc-flow-list"></ol></aside>
  </div>
</div>
<script defer src="/assets/js/conect_wa/conect_wa_camp.js?v=1"></script>
