(function () {
    'use strict';

    var initialControl = document.getElementById('darknightModeToggle');
    var STORAGE_KEY = initialControl ? initialControl.getAttribute('data-darknight-storage-key') : '';
    if (!/^spartaDarknight:\d+$/.test(STORAGE_KEY)) return;
    var root = document.documentElement;
    var originalToggleDarkMode = window.toggleDarkMode;

    function isEnabled() {
        return localStorage.getItem(STORAGE_KEY) === 'enabled';
    }

    function isActive() {
        return document.body.classList.contains('darknight-mode');
    }

    function updateControl() {
        var button = document.getElementById('darknightModeToggle');
        var label = document.getElementById('darknightModeText');
        var active = isActive();

        if (!button) return;
        button.classList.toggle('active-darknight', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        button.title = active ? 'Desactivar el tema Darknight' : 'Activar el tema Darknight';
        if (label) label.textContent = active ? 'Darknight activado' : 'Tema Darknight';
    }

    function announce(theme) {
        document.dispatchEvent(new CustomEvent('sparta:themechange', {
            detail: { theme: theme }
        }));
    }

    function applyDarknight(enable, persist) {
        if (persist !== false) {
            if (enable) {
                localStorage.setItem(STORAGE_KEY, 'enabled');
            } else {
                localStorage.removeItem(STORAGE_KEY);
            }
        }
        // El modo azul es una preferencia global del navegador; Darknight
        // mantiene su propia llave para no heredarse a otra cuenta.
        localStorage.setItem('darkMode', 'disabled');

        root.classList.toggle('dark-mode', enable);
        root.classList.toggle('darknight-mode', enable);
        document.body.classList.toggle('dark-mode', enable);
        document.body.classList.toggle('darknight-mode', enable);

        if (typeof window.applyDarkMode === 'function') {
            window.applyDarkMode(enable);
        }

        updateControl();
        announce(enable ? 'darknight' : 'light');
    }

    window.toggleDarknightMode = function () {
        applyDarknight(!isActive(), true);
    };

    // El control oscuro normal sigue funcionando: si Darknight estaba activo,
    // el primer clic regresa limpiamente al modo claro.
    if (typeof originalToggleDarkMode === 'function') {
        window.toggleDarkMode = function () {
            if (isActive()) {
                localStorage.removeItem(STORAGE_KEY);
                root.classList.remove('darknight-mode');
                document.body.classList.remove('darknight-mode');
            }
            originalToggleDarkMode();
            updateControl();
            announce(document.body.classList.contains('dark-mode') ? 'dark' : 'light');
        };
    }

    function init() {
        var button = document.getElementById('darknightModeToggle');
        if (button) button.addEventListener('click', window.toggleDarknightMode);

        if (isEnabled()) {
            applyDarknight(true, false);
        } else {
            root.classList.remove('darknight-mode');
            document.body.classList.remove('darknight-mode');
            updateControl();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
