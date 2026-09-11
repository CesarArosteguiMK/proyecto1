<?php
$filas = (array) ($metaAdsFilas ?? []);
$inversion = array_sum(array_column($filas, 'inversion'));
$resultados = array_sum(array_column($filas, 'resultados'));
$activas = count(array_filter($filas, static fn (array $fila): bool => $fila['estado'] === 'ACTIVE'));
$promedio = $resultados > 0 ? $inversion / $resultados : 0;
?>
<div class="container-xxl flex-grow-1 container-p-y">
  <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
    <div>
      <h4 class="fw-bold mb-1">Resumen de campañas Meta Ads</h4>
      <p class="text-muted mb-0">Vista local basada en el JSON de prueba. No realiza llamadas ni cambios en Meta.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/reclutamiento"><i class="bx bx-arrow-back me-1"></i> Reclutamiento</a>
  </div>

  <?php if (!empty($metaAdsError)): ?>
    <div class="alert alert-warning"><?= htmlspecialchars((string) $metaAdsError, ENT_QUOTES, 'UTF-8') ?></div>
  <?php else: ?>
    <div class="row g-3 mb-4">
      <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><small class="text-muted">Campañas en archivo</small><h3 class="mb-0 mt-1"><?= count($filas) ?></h3></div></div></div>
      <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><small class="text-muted">Campañas activas</small><h3 class="mb-0 mt-1 text-success"><?= $activas ?></h3></div></div></div>
      <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><small class="text-muted">Conversaciones iniciadas</small><h3 class="mb-0 mt-1"><?= number_format($resultados, 0) ?></h3></div></div></div>
      <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><small class="text-muted">Inversión / costo promedio</small><h5 class="mb-1 mt-1">$<?= number_format($inversion, 2) ?></h5><small class="text-muted">$<?= number_format($promedio, 2) ?> por resultado</small></div></div></div>
    </div>
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center"><strong>Campañas</strong><small class="text-muted">Resultados atribuidos a conversaciones iniciadas</small></div>
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead><tr><th>Campaña</th><th>Estado</th><th class="text-end">Conversaciones</th><th class="text-end">Costo / resultado</th><th class="text-end">Inversión</th><th>Periodo</th></tr></thead>
          <tbody>
          <?php foreach ($filas as $fila): ?>
            <tr>
              <td><strong><?= htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8') ?></strong><br><small class="text-muted">ID <?= htmlspecialchars($fila['id'], ENT_QUOTES, 'UTF-8') ?></small></td>
              <td><span class="badge <?= $fila['estado'] === 'ACTIVE' ? 'bg-label-success' : 'bg-label-secondary' ?>"><?= htmlspecialchars($fila['estado'], ENT_QUOTES, 'UTF-8') ?></span></td>
              <td class="text-end"><?= number_format($fila['resultados'], 0) ?></td>
              <td class="text-end">$<?= number_format($fila['costo_resultado'], 2) ?></td>
              <td class="text-end">$<?= number_format($fila['inversion'], 2) ?></td>
              <td><?= htmlspecialchars($fila['inicio'], ENT_QUOTES, 'UTF-8') ?> a <?= htmlspecialchars($fila['fin'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
