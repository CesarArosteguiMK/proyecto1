(() => {
  const campaigns = [
    {id:'120256747907500550',name:'RH · Reclutamiento área comercial',vacancy:'Ejecutivo de cobranza',city:'Monterrey, Nuevo León',contact:'Laura Martínez',initials:'LM',source:'Anuncio de Facebook · Mensaje',messages:[['in','Hola, vi el anuncio y me interesa la vacante.', '10:14'],['out','¡Gracias por escribir a Maxikash! 👋\n\nDetectamos tu interés por *Ejecutivo de cobranza* en *Monterrey, Nuevo León*.\n\n1. Enviar CV\n2. Ver otras vacantes\n3. Cancelar','10:14']]},
    {id:'120256737671000550',name:'RH · Reclutamiento corporativo',vacancy:'Gestor de despacho',city:'Guadalajara, Jalisco',contact:'Jorge Herrera',initials:'JH',source:'Anuncio de Instagram · Mensaje',messages:[['in','Buenas tardes, quiero postularme.', '11:02'],['out','¡Hola Jorge! Gracias por tu interés en *Gestor de despacho* para *Guadalajara, Jalisco*.\n\nCuando estés listo, responde 1 para enviar tu CV en PDF.','11:02']]},
    {id:'org-001',name:'Mensaje orgánico',vacancy:'Sin atribución inicial',city:'Catálogo general',contact:'Mariana Ruiz',initials:'MR',source:'WhatsApp directo · Sin anuncio',messages:[['in','Hola, busco empleo.', '12:18'],['out','¡Bienvenida a Maxikash! Estas son las vacantes disponibles:\n\n1. Ejecutivo de cobranza · Monterrey\n2. Gestor de despacho · Guadalajara\n\nResponde con el número de la vacante.','12:18']]}
  ];
  let active = 0;
  const $ = id => document.getElementById(id);
  const esc = value => String(value).replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[char]));
  const render = () => {
    const item = campaigns[active];
    $('cwcCampaigns').innerHTML = campaigns.map((row,index) => `<button class="cwc-campaign ${index===active?'is-active':''}" data-cwc-campaign="${index}"><strong>${esc(row.name)}</strong><span>${esc(row.vacancy)}</span><em>${row.id.startsWith('org')?'Sin source_id':'source_id detectado'}</em></button>`).join('');
    $('cwcContactName').textContent = item.contact; $('cwcContactMeta').textContent = item.source; document.querySelector('.cwc-avatar').textContent = item.initials;
    $('cwcAttribution').innerHTML = item.id.startsWith('org') ? '<strong>Sin atribución de campaña.</strong> El sistema muestra el menú para que la persona elija vacante.' : `<strong>Referencia recibida:</strong> source_id ${esc(item.id)} → Vacante <strong>${esc(item.vacancy)}</strong> · ${esc(item.city)}`;
    $('cwcMessages').innerHTML = item.messages.map(message => `<div class="cwc-message ${message[0]}">${esc(message[1])}<small>${esc(message[2])}${message[0]==='out'?' ✓✓':''}</small></div>`).join('');
    $('cwcFlow').innerHTML = [
      ['1. Mensaje recibido', item.source],
      [item.id.startsWith('org')?'2. Sin source_id':'2. source_id identificado', item.id.startsWith('org')?'No hay anuncio asociado; se ofrece catálogo.':`Se busca ${item.id} en el mapa anuncio → vacante.`],
      ['3. Contexto de vacante', item.vacancy + ' · ' + item.city],
      ['4. Conversación preservada', 'Las opciones y el CV se vinculan a esta postulación simulada.']
    ].map(step=>`<li><strong>${esc(step[0])}</strong><span>${esc(step[1])}</span></li>`).join('');
    $('cwcMessages').scrollTop = $('cwcMessages').scrollHeight;
  };
  document.addEventListener('click', event => { const campaign = event.target.closest('[data-cwc-campaign]'); if (campaign) { active = Number(campaign.dataset.cwcCampaign); render(); } const action = event.target.closest('[data-cwc-action]'); if (action) { $('cwcText').value = ({cv:'1',vacantes:'2',cancelar:'3'})[action.dataset.cwcAction]; $('cwcComposer').requestSubmit(); } });
  $('cwcComposer').addEventListener('submit', event => { event.preventDefault(); const text = $('cwcText').value.trim(); if (!text) return; const item=campaigns[active], time=new Date().toLocaleTimeString('es-MX',{hour:'2-digit',minute:'2-digit'}); item.messages.push(['in',text,time]); const response = text === '1' ? '¡Perfecto! Cuando estés listo, comparte tu CV en formato PDF por este medio.' : text === '2' ? 'Mostraremos las vacantes disponibles sin perder el contexto de tu interés actual.' : text === '3' ? 'Cancelamos la selección actual. Esto no afecta postulaciones que ya hayan sido registradas.' : 'Gracias por tu mensaje. Esta respuesta es una demostración visual; en el flujo real se aplican las reglas de la postulación.'; item.messages.push(['out',response,time]); $('cwcText').value=''; render(); });
  render();
})();
