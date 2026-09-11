window.SpartaComponentes = window.SpartaComponentes || {};
window.SpartaComponentes.tituloModulo = {
  actualizar(id, valores = {}) {
    const contenedor = document.getElementById(id);
    if (!contenedor) return;
    if (valores.titulo !== undefined) { const titulo = contenedor.querySelector('h1'); if (titulo) titulo.textContent = valores.titulo; }
    if (valores.descripcion !== undefined) { const descripcion = contenedor.querySelector('p'); if (descripcion) descripcion.textContent = valores.descripcion; }
  }
};
