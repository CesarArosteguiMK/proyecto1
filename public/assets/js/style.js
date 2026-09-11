/* Componente reutilizable para animar números de métricas sin depender de una vista. */
window.SpartaMetricCounter = window.SpartaMetricCounter || {
  animate(target, value, { suffix = '', duration = 600 } = {}) {
    const element = typeof target === 'string' ? document.querySelector(target) : target;
    if (!element) return;
    const finalValue = Math.max(0, Number(value) || 0);
    const previous = Number(element.dataset.spartaMetricValue || 0);
    const version = String((Number(element.dataset.spartaMetricVersion || 0) + 1));
    element.dataset.spartaMetricValue = String(finalValue);
    element.dataset.spartaMetricVersion = version;

    if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
      element.textContent = `${finalValue}${suffix}`;
      return;
    }

    const startedAt = performance.now();
    const ease = progress => progress < .5 ? 2 * progress * progress : -1 + (4 - 2 * progress) * progress;
    const tick = now => {
      if (element.dataset.spartaMetricVersion !== version) return;
      const progress = Math.min((now - startedAt) / duration, 1);
      element.textContent = `${Math.round(previous + (finalValue - previous) * ease(progress))}${suffix}`;
      if (progress < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  }
};

/* Creador reutilizable del spinner de escudo. No añade texto visual por defecto. */
window.SpartaShieldSpinner = window.SpartaShieldSpinner || {
  create({ size = 32, alt = 'Cargando', className = '' } = {}) {
    const image = document.createElement('img');
    image.className = `spinner-escudo ${className}`.trim();
    image.src = '/assets/img/spinner-escudo-espartano.webp';
    image.alt = alt;
    image.setAttribute('role', 'status');
    image.style.setProperty('--sparta-spinner-size', `${Number(size) || 32}px`);
    return image;
  },

  show(container, options = {}) {
    const target = typeof container === 'string' ? document.querySelector(container) : container;
    if (!target) return null;
    const spinner = this.create(options);
    target.replaceChildren(spinner);
    target.setAttribute('aria-busy', 'true');
    return spinner;
  },

  hide(container) {
    const target = typeof container === 'string' ? document.querySelector(container) : container;
    if (!target) return;
    target.replaceChildren();
    target.removeAttribute('aria-busy');
  }
};
