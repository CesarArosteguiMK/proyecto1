<button type="button" class="btn btn-outline-secondary" id="bvDatabaseValidatorButton" data-bs-toggle="modal" data-bs-target="#bvDatabaseValidatorModal"><i class="fa-solid fa-database me-1"></i>Validar base</button>
<?php
ob_start();
?>
<p class="text-muted small">Diagnóstico de solo lectura en la conexión principal configurada. No modifica datos.</p>
<div class="d-flex align-items-center gap-2" id="bvDatabaseValidatorLoading"><span class="spinner-border spinner-border-sm text-primary"></span><span>Consultando estructura...</span></div>
<div class="alert d-none" id="bvDatabaseValidatorSummary" role="status"></div>
<div class="table-responsive d-none" id="bvDatabaseValidatorResultsWrap"><table class="table table-sm align-middle mb-0"><thead class="table-light"><tr><th>Tipo</th><th>Elemento</th><th>Resultado</th><th>Detalle</th></tr></thead><tbody id="bvDatabaseValidatorResults"></tbody></table></div>
<?php
$modalContenido = ob_get_clean();
$modalId = 'bvDatabaseValidatorModal';
$modalTitulo = 'Validación de base de datos';
$modalTamano = 'modal-lg';
$modalPie = '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>';
require __DIR__ . '/components/modal_base.php';
unset($modalContenido, $modalId, $modalTitulo, $modalTamano, $modalPie);
?>
