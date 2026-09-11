window.SpartaComponentes = window.SpartaComponentes || {};
window.SpartaComponentes.modal = (() => {
  const resolver = referencia => typeof referencia === 'string' ? document.getElementById(referencia) : referencia;
  const obtener = (referencia, opciones = {}) => {
    const elemento = resolver(referencia);
    if (!elemento) throw new Error('No se encontró el modal solicitado.');
    return bootstrap.Modal.getOrCreateInstance(elemento, opciones);
  };
  const mostrar = (referencia, opciones) => obtener(referencia, opciones).show();
  const ocultar = referencia => obtener(referencia).hide();
  const titulo = (referencia, texto) => {
    const elemento = resolver(referencia);
    const target = elemento?.querySelector('.modal-title');
    if (target) target.textContent = texto;
  };
  return { obtener, mostrar, ocultar, titulo };
})();
