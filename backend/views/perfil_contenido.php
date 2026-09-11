<?php
$fotoPerfil = $_SESSION['foto_perfil'] ?? '/assets/img/misc/user.svg';
$tieneFotoPersonalizada = !empty($fotoPerfil) && strpos($fotoPerfil, 'fotos_perfil') !== false;
$flash = $_SESSION['perfil_flash'] ?? '';
if ($flash) unset($_SESSION['perfil_flash']);
$datos = $datos ?? [
  'nombre' => $_SESSION['usuario_nombre'] ?? 'Usuario',
  'apellidopat' => '', 'apellidomat' => '', 'telefono' => '', 'correo' => '', 'direccion' => '', 'username' => $_SESSION['usuario'] ?? '',
];
$nombreVal = $datos['nombre'] ?? '';
$apellidopatVal = $datos['apellidopat'] ?? '';
$apellidomatVal = $datos['apellidomat'] ?? '';
$correoVal = $datos['correo'] ?? '';
$telefonoVal = $datos['telefono'] ?? '';
$direccionVal = $datos['direccion'] ?? '';
$usernameVal = $datos['username'] ?? '';
$notificarFinAusencia = !empty($datos['notificar_fin_ausencia'] ?? 0);
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css" />
<style>
.pf-mkx .card{border-radius:14px;border:1px solid var(--bs-border-color-translucent, #e2e8f0);}
.pf-mkx .pf-photo-wrap .pf-preview-circle{width:96px;height:96px;border-radius:50%;overflow:hidden;flex-shrink:0;border:1px solid rgba(99,102,241,.24);background:#eef2ff;}
.pf-mkx .pf-photo-wrap .pf-preview-circle img{width:100%;height:100%;object-fit:cover;display:block;border-radius:inherit;}
.pf-mkx .pf-photo-wrap .pf-preview-circle{cursor:pointer;}
.pf-mkx .pf-photo-wrap .pf-preview-circle:hover{opacity:0.9;}
.pf-mkx .pf-photo-panel-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap;}
.pf-mkx .pf-upload-btn{background:#6366f1;color:#fff;border:none;border-radius:8px;padding:10px 22px;font-weight:700;font-size:16px;line-height:1;cursor:pointer;}
.pf-mkx .pf-upload-btn:hover{background:#5852ec;color:#fff;}
.pf-mkx .pf-reset-btn{background:#e5e7eb;color:#6b7280;border:none;border-radius:8px;padding:10px 22px;font-weight:700;font-size:16px;line-height:1;cursor:pointer;}
.pf-mkx .pf-reset-btn:hover{background:#dfe3e8;color:#4b5563;}
.pf-mkx .pf-file-hint{margin-top:10px;color:#6b7280;font-size:14px;}
.pf-mkx .pf-field label{font-size:12px;font-weight:600;color:var(--bs-secondary-color);margin-bottom:6px;}
.pf-mkx .pf-btn{background:#1A52A8;color:#fff;border:none;border-radius:9px;padding:10px 20px;font-size:13.5px;font-weight:600;cursor:pointer;}
.pf-mkx .pf-btn:hover{background:#2563C4;color:#fff;}
.pf-mkx .pf-flash{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;padding:12px 16px;border-radius:9px;margin-bottom:20px;font-size:13px;}
.pf-mkx .pf-absence-setting{border:1px solid #dbeafe;background:linear-gradient(135deg,#f8fbff,#eef6ff);border-radius:12px;padding:16px 18px;}
.pf-mkx .pf-absence-setting-title{font-size:14px;font-weight:800;color:#1e3a8a;margin-bottom:3px;}
.pf-mkx .pf-absence-setting-copy{font-size:13px;color:#64748b;margin:0;max-width:680px;}
.pf-mkx .pf-absence-setting .form-check-input{width:3.2rem;height:1.65rem;cursor:pointer;}
.pf-mkx .pf-absence-setting .form-check-input:checked{background-color:#1A52A8;border-color:#1A52A8;}
.pf-mkx .pf-absence-setting-status{font-size:12px;color:#64748b;min-height:18px;margin-top:7px;}
.pf-mkx .pf-absence-setting-status.ok{color:#15803d;}
.pf-mkx .pf-absence-setting-status.saving{color:#1A52A8;}
.pf-mkx .pf-absence-setting-status.error{color:#dc2626;}
body.dark-mode .pf-mkx .pf-flash{background:#14532d;border-color:#166534;color:#86efac;}
body.dark-mode .pf-mkx .pf-absence-setting{background:linear-gradient(135deg,#0f172a,#172554);border-color:#1e40af;}
body.dark-mode .pf-mkx .pf-absence-setting-title{color:#bfdbfe;}
body.dark-mode .pf-mkx .pf-absence-setting-copy{color:#cbd5e1;}
body.dark-mode .pf-mkx .pf-absence-setting-status{color:#cbd5e1;}
body.dark-mode .pf-mkx .pf-absence-setting-status.ok{color:#86efac;}
body.dark-mode .pf-mkx .pf-absence-setting-status.saving{color:#93c5fd;}
body.dark-mode .pf-mkx .pf-absence-setting-status.error{color:#fca5a5;}
body.dark-mode .pf-mkx .pf-upload-btn{background:#818cf8;}
body.dark-mode .pf-mkx .pf-upload-btn:hover{background:#6366f1;}
body.dark-mode .pf-mkx .pf-reset-btn{background:#334155;color:#cbd5e1;}
body.dark-mode .pf-mkx .pf-reset-btn:hover{background:#475569;color:#e2e8f0;}
body.dark-mode .pf-mkx .pf-file-hint{color:#94a3b8;}
.pf-crop-modal{position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px;}
.pf-crop-modal .pf-crop-box{background:var(--bs-body-bg,#fff);border-radius:14px;padding:20px;max-width:520px;width:100%;}
.pf-crop-modal .pf-crop-container{height:420px;background:#111;}
.pf-crop-modal .pf-crop-container img{max-width:100%;display:block;}
.pf-crop-modal .pf-crop-actions{margin-top:16px;display:flex;gap:10px;justify-content:flex-end;}
.pf-crop-modal .cropper-view-box,.pf-crop-modal .cropper-face{border-radius:0;}
.pf-crop-modal .cropper-drag-box{background:transparent;}
.pf-crop-modal .cropper-modal{opacity:0.5;}
.pf-lightbox{position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:10000;display:flex;align-items:center;justify-content:center;padding:24px;cursor:pointer;}
.pf-lightbox img{width:min(88vw,72vh);height:min(88vw,72vh);max-width:100%;max-height:90vh;object-fit:cover;border-radius:0 !important;clip-path:none !important;mask-image:none !important;-webkit-mask-image:none !important;box-shadow:0 12px 40px rgba(0,0,0,.5);cursor:default;pointer-events:none;}
.pf-lightbox .pf-lightbox-close{position:absolute;top:16px;right:16px;width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.2);border:2px solid rgba(255,255,255,.5);color:#fff;font-size:22px;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1;transition:background .2s,border-color .2s;}
.pf-lightbox .pf-lightbox-close:hover{background:rgba(255,255,255,.35);border-color:#fff;}
.pf-lightbox .pf-lightbox-hint{position:absolute;bottom:20px;left:50%;transform:translateX(-50%);color:rgba(255,255,255,.8);font-size:13px;}
/* Solo lectura: aspecto de texto pegado, no editable */
.pf-mkx .pf-readonly.form-control{background:transparent !important;border:none !important;border-bottom:1px solid var(--bs-border-color-translucent,rgba(0,0,0,.12)) !important;border-radius:0 !important;padding-left:0 !important;cursor:default !important;pointer-events:none !important;box-shadow:none !important;}
.pf-mkx .pf-readonly.form-control:focus{outline:none !important;box-shadow:none !important;}
body.dark-mode .pf-mkx .pf-readonly.form-control{border-bottom-color:rgba(255,255,255,.2) !important;}
</style>
<div class="pf-mkx">
  <h4 class="fw-bold mb-4"><i class="fa-solid fa-gear me-2"></i>Ajustes</h4>
  <?php if ($flash): ?><div class="pf-flash"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

  <div class="card">
    <div class="card-body">
      <form action="/perfil/guardar" method="post" enctype="multipart/form-data" id="formPerfil">
        <input type="hidden" name="foto_base64" id="fotoBase64" value="" />
        <div class="pf-photo-wrap d-flex align-items-center gap-3 mb-4 pb-4 border-bottom">
          <div class="pf-preview-circle" id="previewFotoWrap" title="Clic para ver en grande">
            <img id="previewFoto" src="<?= htmlspecialchars($fotoPerfil) ?>" alt="Foto de perfil" />
          </div>
          <div class="pf-photo-actions">
            <div class="pf-photo-panel-actions">
              <button type="button" class="pf-upload-btn" id="btnSelectFoto">Subir nueva foto</button>
              <button type="button" class="pf-reset-btn" id="btnResetFoto">Restablecer</button>
            </div>
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" id="inputFoto" class="d-none" />
            <div class="pf-file-hint">Permitido JPG, GIF o PNG. Tamaño máximo 800 KB.</div>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <div class="pf-field">
              <label for="nombre" class="form-label">Nombre</label>
              <input type="text" id="nombre" name="nombre" class="form-control pf-readonly" value="<?= htmlspecialchars($nombreVal) ?>" placeholder="Nombre(s)" readonly />
            </div>
          </div>
          <div class="col-md-6">
            <div class="pf-field">
              <label for="apellidopat" class="form-label">Apellido paterno</label>
              <input type="text" id="apellidopat" name="apellidopat" class="form-control pf-readonly" value="<?= htmlspecialchars($apellidopatVal) ?>" placeholder="Apellido paterno" readonly />
            </div>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <div class="pf-field">
              <label for="apellidomat" class="form-label">Apellido materno</label>
              <input type="text" id="apellidomat" name="apellidomat" class="form-control pf-readonly" value="<?= htmlspecialchars($apellidomatVal) ?>" placeholder="Apellido materno" readonly />
            </div>
          </div>
          <div class="col-md-6">
            <div class="pf-field">
              <label for="username" class="form-label">Usuario (login)</label>
              <input type="text" id="username" name="username" class="form-control pf-readonly" value="<?= htmlspecialchars($usernameVal) ?>" placeholder="Nombre de usuario" readonly />
            </div>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <div class="pf-field">
              <label for="correo" class="form-label">Correo electrónico</label>
              <input type="email" id="correo" name="correo" class="form-control pf-readonly" placeholder="tu@correo.com" value="<?= htmlspecialchars($correoVal) ?>" readonly />
            </div>
          </div>
          <div class="col-md-6">
            <div class="pf-field">
              <label for="telefono" class="form-label">Teléfono</label>
              <input type="text" id="telefono" name="telefono" class="form-control pf-readonly" placeholder="Ej. 55 1234 5678" value="<?= htmlspecialchars($telefonoVal) ?>" readonly />
            </div>
          </div>
        </div>
        <div class="row g-3 mb-4">
          <div class="col-12">
            <div class="pf-field">
              <label for="direccion" class="form-label">Dirección</label>
              <input type="text" id="direccion" name="direccion" class="form-control pf-readonly" placeholder="Calle, número, colonia, CP" value="<?= htmlspecialchars($direccionVal) ?>" readonly />
            </div>
          </div>
        </div>
        <div class="pf-field mb-4 pb-2 border-bottom">
          <label class="form-label small text-muted">Cambiar contraseña (próximamente)</label>
          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <input type="text" class="form-control pf-readonly" value="—" readonly tabindex="-1" aria-disabled="true" />
            </div>
            <div class="col-md-6">
              <input type="text" class="form-control pf-readonly" value="—" readonly tabindex="-1" aria-disabled="true" />
            </div>
          </div>
        </div>
        <div class="pf-absence-setting mb-4 d-flex align-items-center justify-content-between gap-3 flex-wrap">
          <div>
            <div class="pf-absence-setting-title">
              <i class="fa-solid fa-calendar-check me-2"></i>Avisos de reincorporacion por ausencia
            </div>
            <p class="pf-absence-setting-copy">
              Muestra una alerta en pantalla cuando una falta, incapacidad, permiso o vacacion termine y la persona deba reincorporarse al dia siguiente.
            </p>
          </div>
          <div class="text-end">
            <div class="form-check form-switch m-0 d-inline-flex align-items-center">
              <input class="form-check-input" type="checkbox" role="switch" id="notificarFinAusencia" name="notificar_fin_ausencia" value="1" <?= $notificarFinAusencia ? 'checked' : '' ?> />
              <label class="form-check-label ms-2 fw-semibold" for="notificarFinAusencia" id="notificarFinAusenciaLabel"><?= $notificarFinAusencia ? 'Activo' : 'Apagado' ?></label>
            </div>
            <div class="pf-absence-setting-status" id="notificarFinAusenciaStatus" aria-live="polite"></div>
          </div>
        </div>
        <button type="submit" class="pf-btn btn">Guardar cambios</button>
      </form>
    </div>
  </div>
</div>

<div class="pf-crop-modal" id="cropModal" style="display:none;" aria-hidden="true">
  <div class="pf-crop-box">
    <p class="mb-2 small text-muted">Mueve y acerca la imagen para elegir el encuadre cuadrado de la foto.</p>
    <div class="pf-crop-container">
      <img id="cropImage" src="" alt="Recortar" />
    </div>
    <div class="pf-crop-actions">
      <button type="button" class="btn btn-outline-secondary" id="cropCancel">Cancelar</button>
      <button type="button" class="btn btn-primary" id="cropApply">Aplicar recorte</button>
    </div>
  </div>
</div>

<div class="pf-lightbox" id="fotoLightbox" style="display:none;" aria-hidden="true">
  <button type="button" class="pf-lightbox-close" id="fotoLightboxClose" aria-label="Cerrar">&times;</button>
  <img id="fotoLightboxImg" src="" alt="Foto de perfil en grande" />
  <span class="pf-lightbox-hint">Clic fuera o en &times; para cerrar</span>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script>
(function(){
  document.title = 'Ajustes | <?= addslashes((string) (CONFIGURACION["EMPRESA"] ?? "Sparta Ledger")) ?>';
  var inputFoto = document.getElementById('inputFoto');
  var previewFoto = document.getElementById('previewFoto');
  var cropModal = document.getElementById('cropModal');
  var cropImage = document.getElementById('cropImage');
  var cropCancel = document.getElementById('cropCancel');
  var cropApply = document.getElementById('cropApply');
  var btnSelectFoto = document.getElementById('btnSelectFoto');
  var btnResetFoto = document.getElementById('btnResetFoto');
  var fotoBase64 = document.getElementById('fotoBase64');
  var formPerfil = document.getElementById('formPerfil');
  var absenceToggle = document.getElementById('notificarFinAusencia');
  var absenceLabel = document.getElementById('notificarFinAusenciaLabel');
  var absenceStatus = document.getElementById('notificarFinAusenciaStatus');
  var cropper = null;
  var originalFoto = previewFoto ? previewFoto.src : '';

  function setAbsenceStatus(text, cls) {
    if (!absenceStatus) return;
    absenceStatus.className = 'pf-absence-setting-status' + (cls ? ' ' + cls : '');
    absenceStatus.textContent = text || '';
  }

  if (absenceToggle && absenceLabel) {
    absenceToggle.addEventListener('change', function(){
      var checkbox = this;
      var previous = !checkbox.checked;
      var formData = new FormData();
      formData.append('activo', checkbox.checked ? '1' : '0');

      absenceLabel.textContent = checkbox.checked ? 'Activo' : 'Apagado';
      checkbox.disabled = true;
      setAbsenceStatus('Guardando...', 'saving');

      fetch('/perfil/guardarPreferenciaAusencia', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      })
        .then(function(response) {
          return response.json().catch(function() { return null; });
        })
        .then(function(data) {
          if (!data || !data.success) {
            throw new Error((data && data.mensaje) || 'No se pudo guardar.');
          }
          setAbsenceStatus('Guardado', 'ok');
          window.setTimeout(function(){ setAbsenceStatus('', ''); }, 2200);
        })
        .catch(function(error) {
          checkbox.checked = previous;
          absenceLabel.textContent = checkbox.checked ? 'Activo' : 'Apagado';
          setAbsenceStatus(error.message || 'No se pudo guardar.', 'error');
        })
        .finally(function() {
          checkbox.disabled = false;
        });
    });
  }

  if (inputFoto && previewFoto && cropModal && cropImage) {
    if (btnSelectFoto) {
      btnSelectFoto.addEventListener('click', function(){
        inputFoto.click();
      });
    }
    if (btnResetFoto) {
      btnResetFoto.addEventListener('click', function(){
        var teniaCambioTemporal = !!fotoBase64.value;
        var tieneFotoPersonalizada = <?= $tieneFotoPersonalizada ? 'true' : 'false' ?>;
        fotoBase64.value = '';
        inputFoto.value = '';
        previewFoto.src = originalFoto;
        if (!teniaCambioTemporal && tieneFotoPersonalizada) {
          var confirmar = window.confirm('¿Quieres quitar tu foto de perfil y volver a la imagen por defecto?');
          if (confirmar) {
            formPerfil.action = '/perfil/eliminarFoto';
            formPerfil.method = 'post';
            formPerfil.submit();
          }
        }
      });
    }
    inputFoto.addEventListener('change', function(){
      var f = this.files && this.files[0];
      if (!f || !f.type.match(/^image\//)) return;
      fotoBase64.value = '';
      if (cropper) { cropper.destroy(); cropper = null; }
      cropImage.src = '';
      cropImage.style.maxWidth = 'none';
      cropImage.style.maxHeight = 'none';
      var r = new FileReader();
      r.onload = function(){
        var dataUrl = r.result;
        cropModal.style.display = 'flex';
        cropImage.onload = function(){
          cropImage.onload = null;
          cropper = new Cropper(cropImage, {
            aspectRatio: 1,
            viewMode: 1,
            dragMode: 'move',
            autoCropArea: 0.85,
            restore: false,
            guides: true,
            center: true,
            highlight: true,
            cropBoxMovable: true,
            cropBoxResizable: true,
            minContainerWidth: 400,
            minContainerHeight: 400,
          });
        };
        cropImage.src = dataUrl;
      };
      r.readAsDataURL(f);
    });

    cropCancel.addEventListener('click', function(){
      cropModal.style.display = 'none';
      if (cropper) { cropper.destroy(); cropper = null; }
      cropImage.src = '';
      inputFoto.value = '';
    });

    cropApply.addEventListener('click', function(){
      if (!cropper) return;
      var canvas = cropper.getCroppedCanvas({ width: 1200, height: 1200, imageSmoothingEnabled: true, fillColor: '#fff' });
      fotoBase64.value = canvas.toDataURL('image/png');
      previewFoto.src = fotoBase64.value;
      inputFoto.value = '';
      cropModal.style.display = 'none';
      cropper.destroy();
      cropper = null;
    });

    var previewWrap = document.getElementById('previewFotoWrap');
    var lightbox = document.getElementById('fotoLightbox');
    var lightboxImg = document.getElementById('fotoLightboxImg');
    var lightboxClose = document.getElementById('fotoLightboxClose');
    if (previewWrap && lightbox && lightboxImg) {
      previewWrap.addEventListener('click', function(){
        var src = previewFoto.src;
        if (src) {
          lightboxImg.src = src;
          lightbox.style.display = 'flex';
          document.body.style.overflow = 'hidden';
        }
      });
      function cerrarLightbox(){
        lightbox.style.display = 'none';
        lightboxImg.src = '';
        document.body.style.overflow = '';
      }
      lightbox.addEventListener('click', function(e){
        if (e.target === lightbox) cerrarLightbox();
      });
      if (lightboxClose) lightboxClose.addEventListener('click', cerrarLightbox);
    }
  }
})();
</script>
