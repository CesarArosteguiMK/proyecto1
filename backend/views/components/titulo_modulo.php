<?php
/**
 * Encabezado Bootstrap reutilizable.
 * Opcionales: $tituloModuloId, $tituloModuloIcono, $tituloModuloDescripcion,
 * $tituloModuloAccionesHtml, $tituloModuloClases.
 */
$tituloModuloId = (string) ($tituloModuloId ?? 'tituloModulo');
$tituloModulo = (string) ($tituloModulo ?? 'Módulo');
$tituloModuloIcono = (string) ($tituloModuloIcono ?? 'fa-solid fa-cube');
$tituloModuloDescripcion = (string) ($tituloModuloDescripcion ?? '');
$tituloModuloAccionesHtml = (string) ($tituloModuloAccionesHtml ?? '');
$tituloModuloClases = trim((string) ($tituloModuloClases ?? 'mb-4'));
?>
<header class="<?= htmlspecialchars($tituloModuloClases, ENT_QUOTES, 'UTF-8') ?>" id="<?= htmlspecialchars($tituloModuloId, ENT_QUOTES, 'UTF-8') ?>">
  <div class="d-flex align-items-center gap-3">
    <?php if ($tituloModuloIcono !== ''): ?><span class="btn btn-primary rounded-3 disabled" aria-hidden="true"><i class="<?= htmlspecialchars($tituloModuloIcono, ENT_QUOTES, 'UTF-8') ?>"></i></span><?php endif; ?>
    <div><h1 class="h3 mb-1"><?= htmlspecialchars($tituloModulo, ENT_QUOTES, 'UTF-8') ?></h1><?php if ($tituloModuloDescripcion !== ''): ?><p class="text-muted mb-0"><?= htmlspecialchars($tituloModuloDescripcion, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?></div>
  </div>
  <?php if ($tituloModuloAccionesHtml !== ''): ?><div class="d-flex flex-wrap gap-2 mt-3" data-componente="titulo-acciones"><?= $tituloModuloAccionesHtml ?></div><?php endif; ?>
</header>
