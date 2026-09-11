<?php
/**
 * Portal de acciones reutilizable.
 *
 * Uso mínimo:
 * $portalAccionesTitulo = 'Reportes';
 * $portalAccionesDescripcion = 'Selecciona una acción para continuar.';
 * $portalAccionesTarjetas = [[
 *     'titulo' => 'Mi acción', 'descripcion' => 'Descripción breve.',
 *     'icono' => 'fa-solid fa-file-excel', 'accionHtml' => '<a class="btn btn-primary">Abrir</a>',
 * ]];
 * require __DIR__ . '/components/portal_acciones.php';
 *
 * Las propiedades HTML (`accionHtml` e `contenidoExtraHtml`) se reservan para
 * plantillas internas de confianza. El resto de los textos se escapan aquí.
 */
$portalAccionesId = (string) ($portalAccionesId ?? 'portalAcciones');
$portalAccionesClase = trim((string) ($portalAccionesClase ?? ''));
$portalAccionesTitulo = (string) ($portalAccionesTitulo ?? 'Hola');
$portalAccionesDescripcion = (string) ($portalAccionesDescripcion ?? '');
$portalAccionesIconoTitulo = (string) ($portalAccionesIconoTitulo ?? 'fa-solid fa-cubes');
$portalAccionesImagen = trim((string) ($portalAccionesImagen ?? ''));
$portalAccionesImagenAlt = (string) ($portalAccionesImagenAlt ?? 'Ilustración del módulo');
$portalAccionesTarjetas = is_array($portalAccionesTarjetas ?? null) ? $portalAccionesTarjetas : [];
$portalAccionesColumnas = (string) ($portalAccionesColumnas ?? 'col-12 col-md-6 col-xl-4');
$portalAccionesUsuario = trim((string) ($portalAccionesUsuario ?? ''));
$portalAccionesSaludo = $portalAccionesUsuario === ''
    ? $portalAccionesTitulo
    : $portalAccionesTitulo . ', ' . $portalAccionesUsuario;
?>
<section id="<?= htmlspecialchars($portalAccionesId, ENT_QUOTES, 'UTF-8') ?>" class="portal-acciones <?= $portalAccionesImagen === '' ? 'portal-acciones--sin-ilustracion' : '' ?> <?= htmlspecialchars($portalAccionesClase, ENT_QUOTES, 'UTF-8') ?>">
  <div class="card portal-acciones__contenedor">
    <div class="row g-0 portal-acciones__hero">
      <div class="col-12 <?= $portalAccionesImagen !== '' ? 'col-md-8' : '' ?>">
        <div class="card-body portal-acciones__encabezado">
          <h1 class="h5 text-primary mb-3">
            <?= htmlspecialchars($portalAccionesSaludo, ENT_QUOTES, 'UTF-8') ?>
            <?php if ($portalAccionesIconoTitulo !== ''): ?><i class="<?= htmlspecialchars($portalAccionesIconoTitulo, ENT_QUOTES, 'UTF-8') ?> ms-2" aria-hidden="true"></i><?php endif; ?>
          </h1>
          <?php if ($portalAccionesDescripcion !== ''): ?><p class="mb-0 portal-acciones__descripcion"><?= htmlspecialchars($portalAccionesDescripcion, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        </div>
      </div>
      <?php if ($portalAccionesImagen !== ''): ?>
        <div class="col-12 col-md-4 d-flex align-items-center justify-content-center justify-content-md-end portal-acciones__ilustracion-col">
          <img src="<?= htmlspecialchars($portalAccionesImagen, ENT_QUOTES, 'UTF-8') ?>" class="portal-acciones__ilustracion img-fluid" alt="<?= htmlspecialchars($portalAccionesImagenAlt, ENT_QUOTES, 'UTF-8') ?>">
        </div>
      <?php endif; ?>
    </div>
    <?php if ($portalAccionesTarjetas !== []): ?>
      <div class="row g-3 portal-acciones__tarjetas">
        <?php foreach ($portalAccionesTarjetas as $portalAccionesTarjeta):
          $portalAccionesTarjeta = is_array($portalAccionesTarjeta) ? $portalAccionesTarjeta : [];
          $portalAccionesTarjetaTitulo = (string) ($portalAccionesTarjeta['titulo'] ?? 'Acción');
          $portalAccionesTarjetaDescripcion = (string) ($portalAccionesTarjeta['descripcion'] ?? '');
          $portalAccionesTarjetaIcono = (string) ($portalAccionesTarjeta['icono'] ?? 'fa-solid fa-bolt');
          $portalAccionesTarjetaImagen = trim((string) ($portalAccionesTarjeta['imagen'] ?? ''));
          $portalAccionesTarjetaImagenAlt = (string) ($portalAccionesTarjeta['imagenAlt'] ?? $portalAccionesTarjetaTitulo);
          $portalAccionesTarjetaClase = trim((string) ($portalAccionesTarjeta['clase'] ?? 'bg-label-primary'));
          $portalAccionesTarjetaAccion = (string) ($portalAccionesTarjeta['accionHtml'] ?? '');
          $portalAccionesTarjetaExtra = (string) ($portalAccionesTarjeta['contenidoExtraHtml'] ?? '');
        ?>
          <div class="<?= htmlspecialchars($portalAccionesColumnas, ENT_QUOTES, 'UTF-8') ?>">
            <article class="card shadow-none h-100 portal-acciones__tarjeta <?= htmlspecialchars($portalAccionesTarjetaClase, ENT_QUOTES, 'UTF-8') ?>">
              <div class="card-body d-flex flex-column">
                <?php if ($portalAccionesTarjetaImagen !== ''): ?>
                  <div class="portal-acciones__imagen-contenedor"><img src="<?= htmlspecialchars($portalAccionesTarjetaImagen, ENT_QUOTES, 'UTF-8') ?>" class="portal-acciones__imagen" alt="<?= htmlspecialchars($portalAccionesTarjetaImagenAlt, ENT_QUOTES, 'UTF-8') ?>"></div>
                <?php else: ?>
                  <div class="portal-acciones__icono" aria-hidden="true"><i class="<?= htmlspecialchars($portalAccionesTarjetaIcono, ENT_QUOTES, 'UTF-8') ?>"></i></div>
                <?php endif; ?>
                <h2 class="h5 text-primary mb-2"><?= htmlspecialchars($portalAccionesTarjetaTitulo, ENT_QUOTES, 'UTF-8') ?></h2>
                <?php if ($portalAccionesTarjetaDescripcion !== ''): ?><p class="text-body mb-4 portal-acciones__tarjeta-descripcion"><?= htmlspecialchars($portalAccionesTarjetaDescripcion, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if ($portalAccionesTarjetaExtra !== ''): ?><div class="mt-auto"><?= $portalAccionesTarjetaExtra ?></div><?php endif; ?>
                <?php if ($portalAccionesTarjetaAccion !== ''): ?><div class="portal-acciones__accion mt-auto"><?= $portalAccionesTarjetaAccion ?></div><?php endif; ?>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<style>
.portal-acciones { overflow: visible; }
.portal-acciones__contenedor { overflow: visible; }
.portal-acciones__hero { align-items: stretch; min-height: 15rem; }
.portal-acciones--sin-ilustracion .portal-acciones__hero { min-height: 0; }
.portal-acciones__encabezado { padding: 2rem; position: relative; z-index: 1; }
.portal-acciones__descripcion { max-width: 54rem; font-size: 1.08rem; }
.portal-acciones__ilustracion-col { min-height: 13rem; padding: 1rem 2rem; }
.portal-acciones__ilustracion { max-height: min(300px, 38vh); object-fit: contain; filter: drop-shadow(0 10px 28px rgba(26, 82, 168, .12)); }
.portal-acciones__tarjetas { padding: 0 1.5rem 1.5rem; margin-top: 0; }
.portal-acciones__tarjeta { border-radius: .75rem; }
.portal-acciones__tarjeta .card-body { padding: 1.75rem; }
.portal-acciones__icono { width: 7.5rem; height: 7.5rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; border-radius: .65rem; color: #0047bb; background: rgba(0, 71, 187, .08); font-size: 4rem; }
.portal-acciones__imagen-contenedor { height: 9rem; display: flex; align-items: center; justify-content: center; margin: 0 0 1.25rem; }
.portal-acciones__imagen { width: 100%; height: 100%; object-fit: contain; filter: drop-shadow(0 7px 14px rgba(26, 82, 168, .12)); }
.portal-acciones__tarjeta h2, .portal-acciones__tarjeta p { text-align: center; }
.portal-acciones__tarjeta h2 { min-height: 2.5rem; display: flex; align-items: end; }
.portal-acciones__tarjeta-descripcion { min-height: 3rem; }
.portal-acciones__accion .btn { width: 100%; }
.portal-acciones__accion > .d-flex .btn { width: auto; flex: 1 1 auto; }
.portal-acciones__accion > .d-flex .form-select { min-width: 10rem; }
body.dark-mode .portal-acciones__ilustracion { filter: drop-shadow(0 12px 32px rgba(0, 0, 0, .35)); }
body.dark-mode .portal-acciones__icono { color: #8db7ff; background: rgba(141, 183, 255, .12); }
body.dark-mode .portal-acciones__imagen { filter: drop-shadow(0 7px 14px rgba(0, 0, 0, .35)); }
@media (min-width: 768px) {
  .portal-acciones__hero { min-height: 18rem; }
  .portal-acciones--sin-ilustracion .portal-acciones__hero { min-height: 0; }
  .portal-acciones__tarjeta h2, .portal-acciones__tarjeta p { text-align: left; }
  .portal-acciones__icono { margin-left: 0; }
  .portal-acciones__imagen-contenedor { justify-content: flex-start; }
}
@media (max-width: 767.98px) {
  .portal-acciones__encabezado { text-align: center; padding: 2rem 1.25rem 1rem; }
  .portal-acciones__ilustracion-col { padding-top: 0; }
  .portal-acciones__ilustracion { max-height: 12rem; }
  .portal-acciones__tarjetas { padding: 1rem; }
}
</style>
