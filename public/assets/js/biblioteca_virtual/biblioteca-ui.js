window.BibliotecaUI = (() => {
  const $ = selector => document.querySelector(selector);
  let catalogos = {};
  let areasOrganizacionales = []; let codigosDocumentales = [];
  let modalDocumento; let modalDetalle; let modalTipos; let modalCodigos; let tablaCodigosDataTable; let tablaDocumentosDataTable;
  let codigoManual = false;
  const api = async (url, options) => {
    const response = await fetch(url, options);
    const json = await response.json();
    if (!response.ok || !json.success) throw new Error(json.mensaje || 'No fue posible completar la operación.');
    return json;
  };
  const mostrarCarga = selector => {
    const contenedor = $(selector); if (!contenedor) return;
    contenedor.classList.remove('d-none'); contenedor.classList.add('d-flex');
    if (window.SpartaShieldSpinner?.show) window.SpartaShieldSpinner.show(contenedor, { size: 32 });
  };
  const ocultarCarga = selector => {
    const contenedor = $(selector); if (!contenedor) return;
    if (window.SpartaShieldSpinner?.hide) window.SpartaShieldSpinner.hide(contenedor);
    contenedor.classList.remove('d-flex'); contenedor.classList.add('d-none');
  };
  const permisos = () => JSON.parse($('#bibliotecaVirtual').dataset.permisos || '{}');
  const actualizarMetricas = documentos => {
    const actualizar = (selector, valor) => window.SpartaMetricCounter?.animate ? window.SpartaMetricCounter.animate(selector, valor) : ($(selector).textContent = valor);
    actualizar('#resumenTotalDocumentos', documentos.length);
    actualizar('#resumenPublicados', documentos.filter(documento => documento.estado === 'publicado').length);
    actualizar('#resumenEnGestion', documentos.filter(documento => documento.estado !== 'publicado').length);
  };
  const cargarCatalogos = async () => {
    const respuesta = await api('/bibliotecavirtual/catalogos'); catalogos = respuesta.datos;
    [['categoria','categorias','Todas'],['area','areas','Todas'],['tipo','tipos','Todos']].forEach(([nombre, clave, etiqueta]) => {
      const filtro = $(`#filtro${nombre[0].toUpperCase()}${nombre.slice(1)}`);
      if (filtro) filtro.innerHTML = BibliotecaComponentes.opciones(catalogos[clave], etiqueta);
    });
    $('#formCategoria').innerHTML = BibliotecaComponentes.opciones(catalogos.categorias);
    $('#formArea').innerHTML = BibliotecaComponentes.opciones(catalogos.areas);
    $('#formTipo').innerHTML = BibliotecaComponentes.opciones(catalogos.tipos);
  };
  const aplicarEstiloDataTable = $tabla => {
    const contenedor = $tabla.closest('.dataTables_wrapper, .dt-container');
    contenedor.find('.dataTables_length select').addClass('form-select form-select-sm d-inline-block w-auto');
    contenedor.find('.dataTables_filter input').addClass('form-control form-control-sm d-inline-block ms-2');
    contenedor.find('.pagination').addClass('pagination-sm justify-content-md-end mb-0');
  };
  const idiomaDataTable = { emptyTable: 'No hay documentos vigentes.', info: 'Mostrando _START_ a _END_ de _TOTAL_ documentos', infoEmpty: 'Mostrando 0 a 0 de 0 documentos', lengthMenu: 'Mostrar _MENU_ documentos', search: 'Buscar:', zeroRecords: 'No se encontraron resultados', paginate: { first: '«', last: '»', next: '›', previous: '‹' } };
  const renderTablaDocumentos = documentos => {
    const tabla = $('#tablaDocumentos'); if (!tabla) return;
    if (!window.jQuery?.fn?.DataTable) { tabla.querySelector('tbody').innerHTML = BibliotecaComponentes.renderTabla(documentos); return; }
    const $tabla = window.jQuery(tabla);
    if (window.jQuery.fn.DataTable.isDataTable(tabla)) $tabla.DataTable().destroy();
    tablaDocumentosDataTable = $tabla.DataTable({
      data: documentos,
      columns: [
        { data: 'codigo_documento', render: codigo => `<code>${BibliotecaComponentes.escapeHtml(codigo || '—')}</code>` },
        { data: 'titulo', render: titulo => `<div class="fw-semibold">${BibliotecaComponentes.escapeHtml(titulo)}</div>` },
        { data: 'numero_version', render: version => `v${version || 1}` },
        { data: null, className: 'text-end', orderable: false, searchable: false, render: (_, __, documento) => documento.mime_type === 'application/pdf' ? `<a class="btn btn-sm btn-outline-primary" href="/bibliotecavirtual/descargar?id=${documento.id}" target="_blank" title="Ver documento"><i class="fa-solid fa-eye"></i><span class="visually-hidden">Ver documento</span></a>` : `<a class="btn btn-sm btn-outline-success" href="/bibliotecavirtual/descargar?id=${documento.id}" title="Descargar archivo"><i class="fa-solid fa-download"></i><span class="visually-hidden">Descargar archivo</span></a>` }
      ],
      order: [[0, 'asc']], pageLength: 10, lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]], responsive: true, autoWidth: false,
      language: idiomaDataTable,
      dom: '<"row g-2 align-items-center px-3 pt-3"<"col-12 col-md-6"l><"col-12 col-md-6"f>><"row"<"col-12"tr>><"row g-2 align-items-center px-3 pb-3"<"col-12 col-md-5"i><"col-12 col-md-7"p>>',
      drawCallback: () => aplicarEstiloDataTable($tabla)
    });
  };
  const listar = async () => {
    mostrarCarga('#bvCargaDocumentos');
    try {
      const parametros = new URLSearchParams();
      [['q', '#filtroQ'], ['categoria', '#filtroCategoria'], ['area', '#filtroArea'], ['tipo', '#filtroTipo']].forEach(([nombre, selector]) => {
        const campo = $(selector); if (campo?.value) parametros.set(nombre, campo.value);
      });
      const respuesta = await api(`/bibliotecavirtual/listar?${parametros}`); const documentos = respuesta.datos || [];
      renderTablaDocumentos(documentos); actualizarMetricas(documentos);
    } catch (error) { BibliotecaComponentes.alert(error.message, true); } finally { ocultarCarga('#bvCargaDocumentos'); }
  };
  const sugerirCodigo = async () => {
    const area = $('#formArea').value; const tipo = $('#formTipo').value;
    if (!area || !tipo || codigoManual) return;
    try { $('#formCodigoDocumento').value = (await api(`/bibliotecavirtual/sugerirCodigo?id_area=${encodeURIComponent(area)}&id_tipo_documento=${encodeURIComponent(tipo)}`)).datos.codigo; } catch (_) {}
  };
  const limpiarDocumento = () => {
    $('#formDocumento').reset(); $('#documentoId').value = ''; $('#formCodigoDocumento').value = ''; codigoManual = false;
    $('#btnCargarVersion').classList.add('d-none');
  };
  const abrirNuevo = () => { limpiarDocumento(); modalDocumento.show(); };
  const editar = async id => {
    try {
      const documento = (await api(`/bibliotecavirtual/detalle?id=${id}`)).datos.documento; const form = $('#formDocumento');
      ['id','titulo','descripcion','id_categoria','id_area','id_tipo_documento','codigo_documento','fecha_vigencia_desde','fecha_vigencia_hasta'].forEach(campo => { const input = form.querySelector(`[name="${campo}"]`); if (input) input.value = documento[campo] || ''; });
      codigoManual = true; $('#btnCargarVersion').classList.remove('d-none'); modalDocumento.show();
    } catch (error) { BibliotecaComponentes.alert(error.message, true); }
  };
  const ver = async id => {
    try { $('#contenidoDetalle').innerHTML = BibliotecaComponentes.renderDetalle((await api(`/bibliotecavirtual/detalle?id=${id}`)).datos); modalDetalle.show(); } catch (error) { BibliotecaComponentes.alert(error.message, true); }
  };
  const cargarVersion = async (id, archivo, motivo) => {
    if (!archivo) throw new Error('Selecciona un archivo PDF, XLS o XLSX.');
    const formData = new FormData(); formData.append('id_documento', id); formData.append('archivo', archivo); formData.append('motivo_reemplazo', motivo || '');
    const respuesta = await api('/bibliotecavirtual/cargarVersion', {method:'POST', body:formData});
    BibliotecaComponentes.alert(respuesta.mensaje); $('#archivoVersion').value = ''; $('#motivoVersion').value = ''; await listar();
  };
  const guardarDocumento = async event => {
    event.preventDefault();
    const esNuevo = !$('#documentoId').value; const archivo = $('#archivoVersion').files[0];
    if (!await confirmarGuardado({ titulo: esNuevo ? '¿Guardar documento?' : '¿Guardar cambios?', texto: archivo ? 'También se cargará el archivo seleccionado como una nueva versión.' : 'Se guardarán los datos del documento institucional.' })) return;
    try {
      const respuesta = await api('/bibliotecavirtual/guardar', {method:'POST', body:new FormData(event.currentTarget)});
      const id = respuesta.datos.id || $('#documentoId').value; $('#documentoId').value = id; BibliotecaComponentes.alert(respuesta.mensaje);
      if (archivo) await cargarVersion(id, archivo, $('#motivoVersion').value);
      await listar(); if (esNuevo) await editar(id); else modalDocumento.hide();
    } catch (error) { BibliotecaComponentes.alert(error.message, true); }
  };
  const ajustarVigencia = () => {
    const inicio = $('[name="fecha_vigencia_desde"]'); const fin = $('[name="fecha_vigencia_hasta"]'); if (!inicio.value) return;
    const desde = new Date(`${inicio.value}T00:00:00`); const minimo = new Date(desde); minimo.setDate(minimo.getDate()+7); const maximo = new Date(desde); maximo.setFullYear(maximo.getFullYear()+3);
    fin.min = minimo.toISOString().slice(0,10); fin.max = maximo.toISOString().slice(0,10);
  };
  const cargarTipos = async () => {
    const tipos = (await api('/bibliotecavirtual/tiposDocumento')).datos || [];
    $('#tablaTiposDocumento').innerHTML = tipos.map(tipo => `<tr><td>${BibliotecaComponentes.escapeHtml(tipo.nombre)}</td><td><code>${BibliotecaComponentes.escapeHtml(tipo.codigo)}</code></td><td><span class="badge text-bg-${Number(tipo.activo) ? 'success' : 'secondary'}">${Number(tipo.activo) ? 'Activo' : 'Inactivo'}</span></td><td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary bv-editar-tipo" data-id="${tipo.id}" data-nombre="${BibliotecaComponentes.escapeHtml(tipo.nombre)}" data-codigo="${BibliotecaComponentes.escapeHtml(tipo.codigo)}" data-activo="${tipo.activo}"><i class="fa-solid fa-pen"></i> Editar</button></td></tr>`).join('') || '<tr><td colspan="4" class="text-center text-muted py-3">No hay tipos registrados.</td></tr>';
  };
  const limpiarTipo = () => { $('#formTipoDocumento').reset(); $('#tipoDocumentoId').value = ''; $('#tipoDocumentoActivo').checked = true; };
  const guardarTipo = async event => {
    event.preventDefault(); const codigo = $('#tipoDocumentoCodigo'); codigo.value = codigo.value.replace(/[^a-z]/gi,'').toUpperCase().slice(0,3);
    if (!await confirmarGuardado({ titulo: $('#tipoDocumentoId').value ? '¿Guardar cambios?' : '¿Registrar tipo de documento?', texto: `Clave: ${codigo.value}` })) return;
    try { const respuesta = await api('/bibliotecavirtual/guardarTipoDocumento', {method:'POST', body:new FormData(event.currentTarget)}); BibliotecaComponentes.alert(respuesta.mensaje); limpiarTipo(); await cargarTipos(); await cargarCatalogos(); } catch (error) { BibliotecaComponentes.alert(error.message, true); }
  };
  const renderTablaCodigosDocumento = () => {
    const tabla = $('#tablaCodigosDocumentoNuevo'); if (!tabla) return;
    const renderFilasBasicas = () => {
      tabla.querySelector('tbody').innerHTML = codigosDocumentales.map(codigo => `<tr><td><code>${BibliotecaComponentes.escapeHtml(codigo.codigo_proceso)}${BibliotecaComponentes.escapeHtml(codigo.codigo_iso)}</code></td><td>${BibliotecaComponentes.escapeHtml(codigo.area)}</td><td><span class="badge text-bg-${Number(codigo.activo) ? 'success' : 'secondary'}">${Number(codigo.activo) ? 'Activo' : 'Inactivo'}</span></td><td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary bv-editar-codigo" data-id="${codigo.id}"><i class="fa-solid fa-pen"></i><span class="visually-hidden">Editar</span></button></td></tr>`).join('') || '<tr><td colspan="4" class="text-center text-muted py-4">No hay códigos registrados.</td></tr>';
    };
    if (!window.jQuery?.fn?.DataTable) { renderFilasBasicas(); return; }
    const $tabla = window.jQuery(tabla);
    if (window.jQuery.fn.DataTable.isDataTable(tabla)) $tabla.DataTable().destroy();
    tablaCodigosDataTable = $tabla.DataTable({
      data: codigosDocumentales,
      columns: [
        { data: null, render: (_, __, codigo) => `<code>${BibliotecaComponentes.escapeHtml(codigo.codigo_proceso)}${BibliotecaComponentes.escapeHtml(codigo.codigo_iso)}</code>` },
        { data: 'area', render: area => BibliotecaComponentes.escapeHtml(area) },
        { data: 'activo', render: activo => `<span class="badge text-bg-${Number(activo) ? 'success' : 'secondary'}">${Number(activo) ? 'Activo' : 'Inactivo'}</span>` },
        { data: null, className: 'text-end', orderable: false, searchable: false, render: (_, __, codigo) => `<button type="button" class="btn btn-sm btn-outline-primary bv-editar-codigo" data-id="${codigo.id}" title="Editar código"><i class="fa-solid fa-pen"></i><span class="visually-hidden">Editar</span></button>` }
      ],
      order: [[1, 'asc']], pageLength: 5, lengthMenu: [[5, 10, 25], [5, 10, 25]], scrollY: '260px', scrollCollapse: true, responsive: true, autoWidth: false,
      language: { emptyTable: 'No hay códigos registrados.', info: 'Mostrando _START_ a _END_ de _TOTAL_ códigos', infoEmpty: 'Mostrando 0 a 0 de 0 códigos', lengthMenu: 'Mostrar _MENU_ códigos', search: 'Buscar:', zeroRecords: 'No se encontraron resultados', paginate: { first: '«', last: '»', next: '›', previous: '‹' } },
      dom: '<"row g-2 align-items-center px-3 pt-3"<"col-12 col-md-6"l><"col-12 col-md-6"f>><"row"<"col-12"tr>><"row g-2 align-items-center px-3 pb-3"<"col-12 col-md-5"i><"col-12 col-md-7"p>>',
      drawCallback: () => aplicarEstiloDataTable($tabla)
    });
  };
  const cargarCodigosDocumento = async () => {
    mostrarCarga('#bvCargaCodigos');
    try {
      [areasOrganizacionales, codigosDocumentales] = await Promise.all([
        api('/bibliotecavirtual/areasOrganizacionales').then(respuesta => respuesta.datos || []),
        api('/bibliotecavirtual/codigosDocumento').then(respuesta => respuesta.datos || []),
      ]);
      $('#codigoDocumentoAreas').innerHTML = areasOrganizacionales.map(area => `<option value="${BibliotecaComponentes.escapeHtml(area.nombre)}" data-id="${area.id}"></option>`).join('');
      $('#codigoDocumentoIsoOpciones').innerHTML = [...new Set(codigosDocumentales.map(codigo => codigo.codigo_iso).filter(Boolean))].sort().map(codigo => `<option value="${BibliotecaComponentes.escapeHtml(codigo)}"></option>`).join('');
      renderTablaCodigosDocumento();
    } finally { ocultarCarga('#bvCargaCodigos'); }
  };
  const actualizarVistaPreviaCodigo = () => {
    const proceso = $('#codigoProcesoNuevo')?.value || ''; const iso = $('#codigoIsoNuevo')?.value || '';
    $('#codigoVistaPrevia').value = proceso || iso ? `${proceso}${iso}` : '—';
  };
  const resolverAreaCodigo = () => {
    const area = areasOrganizacionales.find(item => item.nombre === $('#codigoDocumentoArea').value);
    $('#codigoDocumentoAreaId').value = area ? area.id : '';
    const codigo = area && codigosDocumentales.find(item => Number(item.id_area_organizacional) === Number(area.id));
    if (codigo) $('#codigoProcesoNuevo').value = codigo.codigo_proceso || '';
    actualizarVistaPreviaCodigo();
  };
  const limpiarCodigoDocumento = () => { $('#formCatalogoCodigoDocumento').reset(); $('#codigoDocumentoIdNuevo').value = ''; $('#codigoDocumentoAreaId').value = ''; actualizarVistaPreviaCodigo(); };
  const confirmarGuardado = async ({ titulo = '¿Guardar cambios?', texto = 'Se guardará la información capturada.' } = {}) => {
    if (!window.Swal?.fire) return window.confirm(`${titulo}\n${texto}`);
    const resultado = await window.Swal.fire({ icon: 'question', title: titulo, text: texto, showCancelButton: true, confirmButtonText: 'Sí, guardar', cancelButtonText: 'Cancelar', buttonsStyling: false, customClass: { confirmButton: 'btn btn-success ms-2', cancelButton: 'btn btn-outline-secondary' } });
    return resultado.isConfirmed;
  };
  const guardarCodigoDocumento = async event => {
    event.preventDefault();
    resolverAreaCodigo(); ['#codigoProcesoNuevo', '#codigoIsoNuevo'].forEach(selector => { const input = $(selector); input.value = input.value.replace(/[^a-z]/gi, '').toUpperCase().slice(0, 2); });
    const esEdicion = Boolean($('#codigoDocumentoIdNuevo').value);
    actualizarVistaPreviaCodigo(); if (!await confirmarGuardado({ titulo: esEdicion ? '¿Guardar cambios?' : '¿Registrar código?', texto: `Código documental: ${$('#codigoVistaPrevia').value}` })) return;
    try { const respuesta = await api('/bibliotecavirtual/guardarCodigoDocumento', {method:'POST', body:new FormData(event.currentTarget)}); BibliotecaComponentes.alert(respuesta.mensaje); limpiarCodigoDocumento(); await cargarCodigosDocumento(); } catch (error) { BibliotecaComponentes.alert(error.message, true); }
  };
  const validarBase = async () => {
    const loading = $('#bvDatabaseValidatorLoading'); const summary = $('#bvDatabaseValidatorSummary'); const wrap = $('#bvDatabaseValidatorResultsWrap'); const results = $('#bvDatabaseValidatorResults');
    loading.classList.remove('d-none'); summary.className = 'alert d-none'; wrap.classList.add('d-none'); results.innerHTML = '';
    try { const data = (await api('/bibliotecavirtual/validarBase')).datos; results.innerHTML = data.checks.map(check => `<tr><td>${BibliotecaComponentes.escapeHtml(check.type)}</td><td><code>${BibliotecaComponentes.escapeHtml(check.name)}</code></td><td><span class="badge text-bg-${check.ok ? 'success' : 'danger'}">${check.ok ? 'Correcto' : 'Faltante'}</span></td><td class="small text-muted">${BibliotecaComponentes.escapeHtml(check.detail)}</td></tr>`).join(''); summary.textContent = data.ok ? 'La estructura requerida está completa.' : 'Hay elementos faltantes. Ejecuta los scripts de producción en orden.'; summary.className = `alert alert-${data.ok ? 'success' : 'warning'}`; wrap.classList.remove('d-none'); } catch (error) { summary.textContent = error.message; summary.className = 'alert alert-danger'; } finally { loading.classList.add('d-none'); }
  };
  const init = () => {
    const p = permisos(); window.BibliotecaUI.puedeAdministrar = !!p.administrar; window.BibliotecaUI.puedeAuditar = !!p.auditar;
    modalDocumento = SpartaComponentes.modal.obtener('modalDocumento');
    modalDetalle = SpartaComponentes.modal.obtener('modalDetalle');
    if ($('#modalTiposDocumento')) modalTipos = SpartaComponentes.modal.obtener('modalTiposDocumento');
    if ($('#modalCodigosDocumentoConfiguracion')) modalCodigos = SpartaComponentes.modal.obtener('modalCodigosDocumentoConfiguracion');
    $('#modalCodigosDocumentoConfiguracion')?.addEventListener('shown.bs.modal', () => { if (!tablaCodigosDataTable) return; tablaCodigosDataTable.columns.adjust(); tablaCodigosDataTable.responsive?.recalc(); });
    $('#btnNuevo')?.addEventListener('click', abrirNuevo); $('#btnTiposDocumento')?.addEventListener('click', async () => { limpiarTipo(); await cargarTipos(); modalTipos.show(); });
    $('#btnCodigosDocumento')?.addEventListener('click', async () => { limpiarCodigoDocumento(); await cargarCodigosDocumento(); modalCodigos.show(); });
    $('#formDocumento').addEventListener('submit', guardarDocumento); $('#btnCargarVersion').addEventListener('click', () => cargarVersion($('#documentoId').value, $('#archivoVersion').files[0], $('#motivoVersion').value).catch(error => BibliotecaComponentes.alert(error.message,true)));
    ['filtroQ','filtroCategoria','filtroArea','filtroTipo'].forEach(id => $(`#${id}`)?.addEventListener(id === 'filtroQ' ? 'input' : 'change', listar));
    $('#formArea').addEventListener('change', sugerirCodigo); $('#formTipo').addEventListener('change', sugerirCodigo); $('#formCodigoDocumento').addEventListener('input', () => { codigoManual = true; });
    const hoy = new Date(); hoy.setHours(0,0,0,0); const minimoInicio = new Date(hoy); minimoInicio.setDate(minimoInicio.getDate()-3); $('[name="fecha_vigencia_desde"]').min = minimoInicio.toISOString().slice(0,10); $('[name="fecha_vigencia_desde"]').addEventListener('change', ajustarVigencia);
    $('#formTipoDocumento')?.addEventListener('submit', guardarTipo); $('#btnLimpiarTipo')?.addEventListener('click', limpiarTipo); $('#tipoDocumentoCodigo')?.addEventListener('input', event => { event.currentTarget.value = event.currentTarget.value.replace(/[^a-z]/gi,'').toUpperCase().slice(0,3); });
    $('#tablaTiposDocumento')?.addEventListener('click', event => { const button = event.target.closest('.bv-editar-tipo'); if (!button) return; $('#tipoDocumentoId').value = button.dataset.id; $('#tipoDocumentoNombre').value = button.dataset.nombre; $('#tipoDocumentoCodigo').value = button.dataset.codigo; $('#tipoDocumentoActivo').checked = Number(button.dataset.activo) === 1; });
    $('#formCatalogoCodigoDocumento')?.addEventListener('submit', guardarCodigoDocumento); $('#btnLimpiarCodigoDocumentoNuevo')?.addEventListener('click', limpiarCodigoDocumento); ['change','input'].forEach(evento => $('#codigoDocumentoArea')?.addEventListener(evento, resolverAreaCodigo)); ['#codigoProcesoNuevo','#codigoIsoNuevo'].forEach(selector => $(selector)?.addEventListener('input', event => { event.currentTarget.value = event.currentTarget.value.replace(/[^a-z]/gi,'').toUpperCase().slice(0,2); actualizarVistaPreviaCodigo(); }));
    $('#tablaCodigosDocumentoNuevo')?.addEventListener('click', event => { const button = event.target.closest('.bv-editar-codigo'); if (!button) return; const codigo = codigosDocumentales.find(item => Number(item.id) === Number(button.dataset.id)); if (!codigo) return; $('#codigoDocumentoIdNuevo').value = codigo.id; $('#codigoDocumentoArea').value = codigo.area; $('#codigoDocumentoAreaId').value = codigo.id_area_organizacional; $('#codigoProcesoNuevo').value = codigo.codigo_proceso; $('#codigoIsoNuevo').value = codigo.codigo_iso; actualizarVistaPreviaCodigo(); });
    $('#bvDatabaseValidatorModal')?.addEventListener('show.bs.modal', validarBase);
    cargarCatalogos().then(listar).catch(error => BibliotecaComponentes.alert(error.message, true));
  };
  return { init, puedeAdministrar:false, puedeAuditar:false };
})();
