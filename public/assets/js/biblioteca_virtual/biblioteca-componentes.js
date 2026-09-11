window.BibliotecaComponentes = (() => {
  const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[char]));
  const badge = estado => ({borrador:'secondary', en_revision:'warning', aprobado:'info', publicado:'success', devuelto:'danger', despublicado:'dark'}[estado] || 'secondary');
  const opciones = (items, texto = 'Selecciona…') => `<option value="">${texto}</option>${items.map(item => `<option value="${item.id}">${escapeHtml(item.nombre)}</option>`).join('')}`;
  const alerta = (texto, error = false) => {
    const node = document.createElement('div');
    node.className = `alert alert-${error ? 'danger' : 'success'} position-fixed top-0 end-0 m-4 shadow`;
    node.style.zIndex = 2000; node.textContent = texto; document.body.append(node);
    setTimeout(() => node.remove(), 3500);
  };
  const renderTabla = documentos => documentos.length ? documentos.map(documento => {
    const esPdf = documento.mime_type === 'application/pdf';
    const accion = esPdf ? `<a class="btn btn-sm btn-outline-primary" href="/bibliotecavirtual/descargar?id=${documento.id}" target="_blank" title="Ver documento"><i class="fa-solid fa-eye"></i><span class="visually-hidden">Ver documento</span></a>` : `<a class="btn btn-sm btn-outline-success" href="/bibliotecavirtual/descargar?id=${documento.id}" title="Descargar archivo"><i class="fa-solid fa-download"></i><span class="visually-hidden">Descargar archivo</span></a>`;
    return `<tr><td class="ps-4"><code>${escapeHtml(documento.codigo_documento || '—')}</code></td><td><div class="fw-semibold">${escapeHtml(documento.titulo)}</div></td><td>v${documento.numero_version || 1}</td><td class="text-end pe-4">${accion}</td></tr>`;
  }).join('') : '<tr><td colspan="4" class="text-center text-muted py-5">No hay documentos vigentes.</td></tr>';
  const renderDetalle = data => {
    const doc = data.documento;
    const historial = data.versiones.map(version => `<div class="list-group-item d-flex justify-content-between gap-3"><span>v${version.numero_version} — ${escapeHtml(version.nombre_original)}</span><span class="badge text-bg-${badge(version.estado)}">${escapeHtml(version.estado)}</span></div>`).join('') || '<div class="text-muted">Sin versiones.</div>';
    const bitacora = (data.bitacora || []).map(item => `<div class="border-bottom py-2"><strong>${escapeHtml(item.accion)}</strong> · ${escapeHtml(item.detalle || '')}<br><span class="text-muted">${escapeHtml(item.fecha_creacion)} · Usuario #${escapeHtml(item.id_usuario)}</span></div>`).join('') || 'Sin movimientos.';
    return `<div class="d-flex justify-content-between gap-3"><div><h5>${escapeHtml(doc.titulo)}</h5><p class="text-muted">${escapeHtml(doc.descripcion || 'Sin descripción')}</p></div><span class="badge text-bg-${badge(doc.estado)} align-self-start">${escapeHtml(doc.estado)}</span></div><dl class="row small"><dt class="col-sm-3">Clasificación</dt><dd class="col-sm-9">${escapeHtml(doc.categoria)} · ${escapeHtml(doc.area)} · ${escapeHtml(doc.tipo)}</dd><dt class="col-sm-3">Vigencia</dt><dd class="col-sm-9">${doc.fecha_vigencia_desde || 'Sin inicio'} a ${doc.fecha_vigencia_hasta || 'Sin fin'}</dd></dl><hr><h6>Historial de versiones</h6><div class="list-group mb-3">${historial}</div>${window.BibliotecaUI.puedeAuditar ? `<h6>Bitácora</h6><div class="small">${bitacora}</div>` : ''}`;
  };
  return { escapeHtml, badge, opciones, alerta, alert: alerta, renderTabla, renderDetalle };
})();
