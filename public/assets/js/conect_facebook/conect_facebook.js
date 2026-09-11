(() => {
  const root = document.querySelector('[data-conect-facebook]'); if (!root) return;
  const history = root.querySelector('#facebookHistory'), form = root.querySelector('#facebookPostForm'), text = root.querySelector('#facebookPostText'), button = root.querySelector('#facebookPostButton'), box = root.querySelector('#facebookAlert');
  const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
  const show = (message, type) => { box.textContent = message; box.className = `alert alert-${type}`; };
  async function load() {
    try {
      const response = await fetch('/conectfacebook/publicaciones', {headers:{'Front-Request':'true'}}); const json = await response.json(); const rows = json.datos || [];
      history.innerHTML = rows.length ? rows.map(row => `<article class="list-group-item"><div class="d-flex justify-content-between gap-3"><div class="facebook-posts__content">${esc(row.contenido)}</div><span class="badge text-bg-${row.estado === 'publicada' ? 'success' : 'danger'} align-self-start">${esc(row.estado)}</span></div><small class="text-muted">${esc(row.publicado_en || row.creado_en)} ${row.facebook_post_id ? '· ' + esc(row.facebook_post_id) : ''}${row.imagen_nombre ? ' · Imagen: ' + esc(row.imagen_nombre) : ''}</small>${row.detalle_error ? `<div class="text-danger small mt-1">${esc(row.detalle_error)}</div>` : ''}</article>`).join('') : '<div class="p-3 text-muted">Aún no hay publicaciones.</div>';
    } catch { history.innerHTML = '<div class="p-3 text-danger">No se pudo obtener el historial.</div>'; }
  }
  form.addEventListener('submit', async event => {
    event.preventDefault(); const contenido = text.value.trim(); if (!contenido) return; button.disabled = true; box.className = 'alert d-none';
    try { const data = new FormData(form); data.set('contenido', contenido); const response = await fetch('/conectfacebook/publicar', {method:'POST', headers:{'Front-Request':'true'}, body:data}); const json = await response.json(); if (!json.success) throw new Error(json.mensaje || 'No se pudo publicar.'); form.reset(); show('Publicación enviada a Facebook.', 'success'); await load(); }
    catch (error) { show(error.message || 'No se pudo publicar.', 'danger'); } finally { button.disabled = false; }
  });
  load();
})();
