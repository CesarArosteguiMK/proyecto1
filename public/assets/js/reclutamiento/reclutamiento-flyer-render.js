window.ReclutamientoModulos = window.ReclutamientoModulos || {};

window.ReclutamientoModulos.flyerRender = (function () {
  'use strict';

  let contexto;

  function partirTexto(ctx, texto, x, y, ancho, altoLinea, maxLineas) {
    const palabras = String(texto || '').trim().split(/\s+/).filter(Boolean);
    const renglones = [];
    let renglon = '';

    palabras.forEach(function (palabra) {
      const candidato = renglon ? renglon + ' ' + palabra : palabra;
      if (renglon && ctx.measureText(candidato).width > ancho) {
        renglones.push(renglon);
        renglon = palabra;
      } else {
        renglon = candidato;
      }
    });
    if (renglon) renglones.push(renglon);

    return renglones.slice(0, maxLineas).map(function (linea, indice) {
      ctx.fillText(linea, x, y + (indice * altoLinea));
      return linea;
    });
  }

  function dibujarZona(ctx, lienzo, zona, texto) {
    // Una zona sin dimensiones está intencionalmente desactivada para ese diseño.
    if (!Number(zona.ancho) || !Number(zona.alto)) return;

    const x = lienzo.width * Number(zona.x) / 100;
    const y = lienzo.height * Number(zona.y) / 100;
    const ancho = lienzo.width * Number(zona.ancho) / 100;
    const fuente = Math.max(12, lienzo.width * Number(zona.tamano_max) / 1080);
    const altoLinea = fuente * 1.18;
    const maxLineas = Math.max(1, Number(zona.lineas_max) || 1);

    ctx.fillStyle = zona.color;
    ctx.font = '700 ' + fuente + 'px Arial';
    ctx.textAlign = zona.alineacion;

    const posicionX = zona.alineacion === 'center'
      ? x + (ancho / 2)
      : zona.alineacion === 'right' ? x + ancho : x;

    // Cada viñeta avanza desde donde terminó la anterior; así no se enciman.
    let posicionY = y + fuente;
    let lineasRestantes = maxLineas;
    String(texto || '').split('\n').forEach(function (bloque) {
      if (lineasRestantes <= 0) return;
      const trazadas = partirTexto(ctx, bloque, posicionX, posicionY, ancho, altoLinea, lineasRestantes);
      posicionY += trazadas.length * altoLinea;
      lineasRestantes -= trazadas.length;
    });
  }

  function generarVistaPrevia() {
    const plantillaId = Number(document.getElementById('flyerPreviewTemplate').value);
    const vacanteId = Number(document.getElementById('flyerPreviewVacancy').value);
    const plantilla = (contexto.obtenerEstado().plantillasFlyer || []).find(function (item) {
      return Number(item.id) === plantillaId;
    });
    const datos = (window.ReclutamientoFlyerAutomatico || {})[vacanteId];

    if (!plantilla || !vacanteId || !datos) {
      alert('Selecciona una vacante para preparar su flyer.');
      return;
    }

    let zonas = [];
    try {
      zonas = JSON.parse(plantilla.zonas_json || '[]');
    } catch (_) {
      zonas = [];
    }
    if (zonas.length !== 4) {
      alert('La plantilla no tiene sus cuatro zonas configuradas.');
      return;
    }

    const textos = {
      titulo: datos.titulo,
      requisitos: (datos.requisitos || []).map(function (item) { return '• ' + item; }).join('\n'),
      beneficios: (datos.beneficios || []).map(function (item) { return '• ' + item; }).join('\n'),
      ubicacion: datos.ubicacion
    };
    const imagen = new Image();

    imagen.onload = function () {
      const lienzo = document.getElementById('flyerPreviewCanvas');
      const ctx = lienzo.getContext('2d');
      lienzo.width = imagen.naturalWidth;
      lienzo.height = imagen.naturalHeight;
      ctx.drawImage(imagen, 0, 0);

      zonas.forEach(function (zona) {
        dibujarZona(ctx, lienzo, zona, textos[zona.campo]);
      });

      document.getElementById('flyerPreviewOutput').classList.remove('d-none');
      document.getElementById('flyerPreviewNotice').textContent = 'Vista previa automática: datos obtenidos de la vacante.';
    };
    imagen.src = plantilla.ruta_maestra;
  }

  function inicializar(ctx) {
    contexto = ctx;
    document.getElementById('renderFlyerPreview').addEventListener('click', generarVistaPrevia);
    window.ReclutamientoModulosEstado.registrar('flyerRender');
  }

  return { inicializar: inicializar };
}());
