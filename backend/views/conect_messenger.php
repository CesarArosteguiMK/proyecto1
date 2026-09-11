<div class="container-xxl flex-grow-1 container-p-y" data-conect-messenger>
  <div class="d-flex justify-content-between align-items-start mb-4"><div><h4 class="fw-bold mb-1">Conect Messenger</h4><p class="text-muted mb-0">Bandeja separada para Facebook Messenger.</p></div><a class="btn btn-outline-primary" href="/conectmensajeria">Canales</a></div>
  <section class="messenger-chat card">
    <aside class="messenger-chat__contacts"><div class="p-3 border-bottom"><strong>Conversaciones</strong></div><div id="messengerContacts" class="messenger-chat__contacts-list"></div></aside>
    <div class="messenger-chat__thread"><header class="p-3 border-bottom bg-white"><strong id="messengerTitle">Selecciona una conversación</strong><small id="messengerStatus">Actualización automática</small></header><div id="messengerMessages" class="messenger-chat__messages"><div class="text-muted text-center p-3">Los mensajes de la Página aparecerán aquí.</div></div><form id="messengerComposer" class="messenger-chat__composer"><textarea id="messengerText" class="form-control" rows="2" placeholder="Escribe una respuesta" required></textarea><button id="messengerSend" class="btn btn-primary" type="submit"><i class="fa-solid fa-paper-plane me-1"></i>Enviar</button></form></div>
  </section>
</div>
<script defer src="/assets/js/conect_messenger/conect_messenger.js?v=2"></script>
