<?php
/** @var string $induccionValidatorEndpoint */
/** @var string $induccionValidatorLabel */
$induccionValidatorEndpoint = (string) ($induccionValidatorEndpoint ?? '');
$induccionValidatorLabel = (string) ($induccionValidatorLabel ?? 'Validar base');
?>
<button type="button" class="btn btn-outline-secondary btn-sm" id="induccionDatabaseValidatorButton" data-bs-toggle="modal" data-bs-target="#induccionDatabaseValidatorModal">
    <i class="fa-solid fa-database me-1"></i><?= htmlspecialchars($induccionValidatorLabel, ENT_QUOTES, 'UTF-8') ?>
</button>

<div class="modal fade" id="induccionDatabaseValidatorModal" tabindex="-1" aria-labelledby="induccionDatabaseValidatorTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="induccionDatabaseValidatorTitle"><i class="fa-solid fa-shield-halved me-2"></i>Validación de base de datos</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Diagnóstico de solo lectura mediante la conexión principal configurada. No modifica datos.</p>
                <div class="d-flex align-items-center gap-2" id="induccionDatabaseValidatorLoading"><span class="spinner-border spinner-border-sm text-primary"></span><span>Consultando estructura...</span></div>
                <div class="alert d-none" id="induccionDatabaseValidatorSummary" role="status"></div>
                <div class="table-responsive d-none" id="induccionDatabaseValidatorResultsWrap">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Tipo</th><th>Elemento</th><th>Resultado</th><th>Detalle</th></tr></thead>
                        <tbody id="induccionDatabaseValidatorResults"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button></div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('induccionDatabaseValidatorModal');
    if (!modal) return;
    var loading = document.getElementById('induccionDatabaseValidatorLoading');
    var summary = document.getElementById('induccionDatabaseValidatorSummary');
    var wrap = document.getElementById('induccionDatabaseValidatorResultsWrap');
    var results = document.getElementById('induccionDatabaseValidatorResults');
    function escapeHtml(value) { var node = document.createElement('div'); node.textContent = String(value || ''); return node.innerHTML; }
    function validate() {
        loading.classList.remove('d-none'); summary.className = 'alert d-none'; wrap.classList.add('d-none'); results.innerHTML = '';
        fetch(<?= json_encode($induccionValidatorEndpoint, JSON_UNESCAPED_SLASHES) ?>, { headers: { Accept: 'application/json' }, cache: 'no-store' })
            .then(function (response) { return response.json().then(function (body) { if (!response.ok || !body.success) throw new Error(body.message || 'No fue posible validar la estructura.'); return body.data; }); })
            .then(function (data) {
                var checks = data.checks || [];
                results.innerHTML = checks.map(function (check) { return '<tr><td>' + escapeHtml(check.type) + '</td><td><code>' + escapeHtml(check.name) + '</code></td><td><span class="badge text-bg-' + (check.ok ? 'success' : 'danger') + '">' + (check.ok ? 'Correcto' : 'Faltante') + '</span></td><td class="small text-muted">' + escapeHtml(check.detail) + '</td></tr>'; }).join('');
                summary.textContent = data.ok ? 'La estructura requerida está completa para este módulo.' : 'Hay elementos faltantes. Revisa los resultados antes de usar el módulo en esta base.';
                summary.className = 'alert alert-' + (data.ok ? 'success' : 'warning'); wrap.classList.remove('d-none');
            })
            .catch(function (error) { summary.textContent = error.message || 'No fue posible validar la estructura.'; summary.className = 'alert alert-danger'; })
            .finally(function () { loading.classList.add('d-none'); });
    }
    modal.addEventListener('show.bs.modal', validate);
})();
</script>
