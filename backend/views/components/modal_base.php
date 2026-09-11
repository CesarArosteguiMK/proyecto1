<?php
/**
 * Base Bootstrap para formularios, consulta, confirmación o resultados.
 * Requeridos: $modalId, $modalTitulo, $modalContenido.
 * Opcionales: $modalTamano (modal-sm|modal-lg|modal-xl), $modalFormId,
 * $modalPie, $modalDialogoClases, $modalHeaderClases, $modalAtributos.
 */
$modalId = (string) ($modalId ?? 'modalBase');
$modalTitulo = (string) ($modalTitulo ?? 'Información');
$modalContenido = (string) ($modalContenido ?? '');
$modalPie = (string) ($modalPie ?? '');
$modalTamano = trim((string) ($modalTamano ?? ''));
$modalFormId = trim((string) ($modalFormId ?? ''));
$modalDialogoClases = trim((string) ($modalDialogoClases ?? 'modal-dialog-scrollable'));
$modalHeaderClases = trim((string) ($modalHeaderClases ?? ''));
$modalAtributos = trim((string) ($modalAtributos ?? ''));
$modalTitleId = $modalId . 'Titulo';
?>
<div class="modal fade" id="<?= htmlspecialchars($modalId, ENT_QUOTES, 'UTF-8') ?>" tabindex="-1" aria-labelledby="<?= htmlspecialchars($modalTitleId, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true" <?= $modalAtributos ?>>
  <div class="modal-dialog <?= htmlspecialchars(trim($modalTamano . ' ' . $modalDialogoClases), ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($modalFormId !== ''): ?><form class="modal-content" id="<?= htmlspecialchars($modalFormId, ENT_QUOTES, 'UTF-8') ?>"><?php else: ?><div class="modal-content"><?php endif; ?>
      <div class="modal-header <?= htmlspecialchars($modalHeaderClases, ENT_QUOTES, 'UTF-8') ?>"><h5 class="modal-title" id="<?= htmlspecialchars($modalTitleId, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($modalTitulo, ENT_QUOTES, 'UTF-8') ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
      <div class="modal-body"><?= $modalContenido ?></div>
      <?php if ($modalPie !== ''): ?><div class="modal-footer"><?= $modalPie ?></div><?php endif; ?>
    <?php if ($modalFormId !== ''): ?></form><?php else: ?></div><?php endif; ?>
  </div>
</div>
