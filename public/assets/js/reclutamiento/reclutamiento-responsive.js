/* Ajustes de interacción móvil exclusivos de Reclutamiento. */
document.addEventListener('DOMContentLoaded', function () {
    if (!window.ReclutamientoUI) return;
    window.ReclutamientoUI.init(document);

    var root = document.querySelector('[data-recruitment-root]');
    if (!root || !window.MutationObserver) return;
    new MutationObserver(function () {
        window.ReclutamientoUI.enhanceTables(root);
    }).observe(root, { childList: true, subtree: true });
});
