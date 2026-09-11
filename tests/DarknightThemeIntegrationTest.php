<?php

function darknightAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function darknightHasAccessGuardBefore(string $source, string $needle, int $window = 220): bool
{
    $position = strpos($source, $needle);
    if ($position === false) {
        return false;
    }

    $start = max(0, $position - $window);
    return str_contains(substr($source, $start, $position - $start), 'if ($__puedeUsarDarknight)');
}

$root = dirname(__DIR__);
$view = file_get_contents($root . '/backend/core/View.php');
$themeCss = file_get_contents($root . '/public/assets/css/darknight.css');
$themeJs = file_get_contents($root . '/public/assets/js/darknight.js');
$monitorJs = file_get_contents($root . '/public/assets/js/monitoreo.js');

darknightAssert($view !== false && $themeCss !== false && $themeJs !== false && $monitorJs !== false, 'No se pudieron leer los archivos de Darknight.');

darknightAssert(
    str_contains($view, "\$__personaIdAsistente = (int) (\$_SESSION['usuario_id'] ?? \$_SESSION['persona_id'] ?? 0);")
        && str_contains($view, '$__usuariosDarknight = [877, 1];')
        && str_contains($view, '$__puedeUsarDarknight = in_array($__personaIdAsistente, $__usuariosDarknight, true);')
        && str_contains($view, '$__esPedroMonitoreo = $__esPedro;'),
    'Darknight debe usar persona.id, permitir temporalmente 877/1 y mantener Monitoreo exclusivo de Pedro.'
);

darknightAssert(
    darknightHasAccessGuardBefore($view, '<link rel="stylesheet" href="/assets/css/darknight.css')
        && darknightHasAccessGuardBefore($view, '<script src="/assets/js/darknight.js')
        && darknightHasAccessGuardBefore($view, 'id="darknightModeToggle"'),
    'El CSS, JavaScript y selector de Darknight deben renderizarse solo bajo su lista de acceso.'
);

darknightAssert(
    str_contains($view, "\$__darknightStorageKey = 'spartaDarknight:' . \$__personaIdAsistente;")
        && str_contains($view, 'data-darknight-storage-key=')
        && str_contains($themeJs, "getAttribute('data-darknight-storage-key')")
        && str_contains($themeJs, 'if (!/^spartaDarknight:\\d+$/.test(STORAGE_KEY)) return;')
        && str_contains($themeJs, "localStorage.setItem('darkMode', 'disabled');"),
    'La preferencia Darknight debe estar aislada por usuario y ser excluyente con el modo oscuro global.'
);

darknightAssert(
    str_contains($themeCss, 'body.dark-mode.darknight-mode')
        && str_contains($themeCss, '--dn-bg: #080809;')
        && str_contains($themeCss, '.monitor-hero')
        && str_contains($themeCss, '.monitor-drawer')
        && str_contains($themeCss, 'backdrop-filter: blur('),
    'La capa Darknight debe cubrir el shell y Monitoreo conservando el tratamiento crystal glass.'
);

darknightAssert(
    str_contains($monitorJs, "document.body.classList.contains('darknight-mode')")
        && str_contains($monitorJs, "document.addEventListener('sparta:themechange'"),
    'Los graficos de Monitoreo deben adoptar la paleta Darknight y reaccionar al cambio de tema.'
);

echo "DarknightThemeIntegrationTest OK\n";
