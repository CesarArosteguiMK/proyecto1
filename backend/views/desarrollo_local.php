<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card border-primary border-top border-3 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="btn btn-primary btn-icon rounded-circle disabled" aria-hidden="true"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                <div>
                    <h4 class="mb-1 text-primary">Accesos de desarrollo local</h4>
                    <p class="mb-0 text-muted">Este panel solo está disponible en localhost y no se despliega a producción.</p>
                </div>
            </div>

            <?php if (empty($localDevelopmentModules)): ?>
                <div class="alert alert-warning mb-0"><i class="fa-solid fa-triangle-exclamation me-2"></i>No hay módulos locales habilitados.</div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($localDevelopmentModules as $module): ?>
                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="card h-100 border shadow-none">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title mb-2"><?= htmlspecialchars($module['label'], ENT_QUOTES, 'UTF-8') ?></h5>
                                    <?php if ($module['description'] !== ''): ?>
                                        <p class="card-text text-muted small flex-grow-1"><?= htmlspecialchars($module['description'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php endif; ?>
                                    <a class="btn btn-primary align-self-start" href="<?= htmlspecialchars($module['url'], ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Abrir módulo</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
