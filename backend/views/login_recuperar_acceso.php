<?php
$recuperacionValida = !empty($recuperacionValida);
$tokenRecuperacion = (string) ($tokenRecuperacion ?? '');
$usuarioRecuperacion = (string) ($usuarioRecuperacion ?? '');
$nombreRecuperacion = trim((string) ($nombreRecuperacion ?? ''));
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Recuperar acceso | Esparta</title>
  <link rel="icon" type="image/x-icon" href="/assets/img/logo_ico2.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/vendor/fonts/fontawesome.css">
  <link rel="stylesheet" href="/assets/vendor/css/core.css">
  <link rel="stylesheet" href="/assets/vendor/libs/sweetalert2/sweetalert2.css">
  <style>
    :root { color-scheme: light; }
    body {
      min-height: 100vh;
      margin: 0;
      display: grid;
      place-items: center;
      padding: 24px;
      background: #eef3f8;
      color: #27364b;
      font-family: 'Public Sans', Arial, sans-serif;
    }
    .recovery-shell { width: min(100%, 460px); }
    .recovery-brand {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin-bottom: 18px;
      color: #173c86;
      font-size: 25px;
      font-weight: 700;
      letter-spacing: 1px;
    }
    .recovery-brand img { width: 36px; height: 36px; object-fit: contain; }
    .recovery-card {
      background: #ffffff;
      border: 1px solid #dce5f0;
      border-radius: 10px;
      padding: 30px;
      box-shadow: 0 14px 35px rgba(37, 57, 86, 0.12);
    }
    .recovery-icon {
      width: 58px;
      height: 58px;
      display: grid;
      place-items: center;
      margin: 0 auto 20px;
      border-radius: 12px;
      background: #e9f1ff;
      color: #1d55ae;
      font-size: 26px;
    }
    h1 { margin: 0 0 10px; font-size: 24px; font-weight: 700; }
    p { line-height: 1.55; }
    .user-box {
      margin: 20px 0;
      padding: 14px 16px;
      border: 1px solid #b9d2ff;
      border-radius: 8px;
      background: #f4f8ff;
    }
    .user-box small { display: block; margin-bottom: 4px; color: #63738b; }
    .user-box strong { color: #173c86; word-break: break-word; }
    .password-wrap { position: relative; }
    .password-wrap .form-control { padding-right: 44px; }
    .password-toggle {
      position: absolute;
      top: 0;
      right: 0;
      width: 44px;
      height: 100%;
      border: 0;
      background: transparent;
      color: #627187;
    }
    .btn-primary { background: #173c86; border-color: #173c86; }
    .btn-primary:hover, .btn-primary:focus { background: #102d68; border-color: #102d68; }
    .invalid-notice {
      padding: 14px 16px;
      border: 1px solid #f3c8c8;
      border-radius: 8px;
      background: #fff5f5;
      color: #992424;
    }
    @media (max-width: 520px) {
      body { padding: 16px; }
      .recovery-card { padding: 24px 20px; }
    }
  </style>
</head>
<body>
  <main class="recovery-shell">
    <div class="recovery-brand">
      <img src="/assets/img/logo_ico2.svg" alt="">
      <span>ESPARTA</span>
    </div>
    <section class="recovery-card" aria-labelledby="recoveryTitle">
      <?php if (!$recuperacionValida): ?>
        <div class="recovery-icon" aria-hidden="true"><i class="fa fa-link"></i></div>
        <h1 id="recoveryTitle">Enlace no disponible</h1>
        <div class="invalid-notice" role="alert">Este enlace ya fue utilizado, venció o no es válido. Solicita uno nuevo desde el inicio de sesión.</div>
        <a href="/Login" class="btn btn-primary w-100 mt-4">Volver al inicio de sesión</a>
      <?php else: ?>
        <div class="recovery-icon" aria-hidden="true"><i class="fa fa-shield"></i></div>
        <h1 id="recoveryTitle">Crea una contraseña nueva</h1>
        <p class="text-muted mb-0"><?= $nombreRecuperacion !== '' ? 'Hola, ' . htmlspecialchars($nombreRecuperacion, ENT_QUOTES, 'UTF-8') . '.' : 'Verificamos tu enlace de recuperación.' ?></p>
        <div class="user-box">
          <small>Tu usuario de Esparta</small>
          <strong><?= htmlspecialchars($usuarioRecuperacion, ENT_QUOTES, 'UTF-8') ?></strong>
        </div>
        <form id="formRestablecerAcceso" novalidate>
          <input type="hidden" name="token" value="<?= htmlspecialchars($tokenRecuperacion, ENT_QUOTES, 'UTF-8') ?>">
          <div class="mb-3">
            <label class="form-label" for="contrasenaNueva">Contraseña nueva</label>
            <div class="password-wrap">
              <input type="password" class="form-control" id="contrasenaNueva" name="contrasena" autocomplete="new-password" required>
              <button type="button" class="password-toggle" data-password-toggle="contrasenaNueva" aria-label="Mostrar contraseña"><i class="fa fa-eye"></i></button>
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label" for="contrasenaConfirmacion">Confirmar contraseña nueva</label>
            <div class="password-wrap">
              <input type="password" class="form-control" id="contrasenaConfirmacion" name="confirmacion" autocomplete="new-password" required>
              <button type="button" class="password-toggle" data-password-toggle="contrasenaConfirmacion" aria-label="Mostrar contraseña"><i class="fa fa-eye"></i></button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary w-100" id="btnRestablecerAcceso">Guardar contraseña</button>
        </form>
      <?php endif; ?>
    </section>
  </main>

  <script src="/assets/vendor/libs/jquery/jquery.js"></script>
  <script src="/assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
  <?php if ($recuperacionValida): ?>
  <script>
    (function () {
      document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
          const input = document.getElementById(button.getAttribute('data-password-toggle'));
          const icon = button.querySelector('i');
          const mostrar = input.type === 'password';
          input.type = mostrar ? 'text' : 'password';
          icon.classList.toggle('fa-eye', !mostrar);
          icon.classList.toggle('fa-eye-slash', mostrar);
          button.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
      });

      $('#formRestablecerAcceso').on('submit', function (event) {
        event.preventDefault();
        const form = this;
        const boton = document.getElementById('btnRestablecerAcceso');
        const contrasena = form.contrasena.value;
        const confirmacion = form.confirmacion.value;

        if (!contrasena) {
          Swal.fire({ icon: 'error', title: 'Revisa tu contraseña', text: 'Escribe una contraseña nueva.' });
          return;
        }
        if (contrasena !== confirmacion) {
          Swal.fire({ icon: 'error', title: 'Las contraseñas no coinciden', text: 'Confirma exactamente la misma contraseña.' });
          return;
        }

        boton.disabled = true;
        $.ajax({
          url: '/login/restablecerAcceso',
          type: 'POST',
          data: $(form).serialize(),
          success: function (respuesta) {
            if (!respuesta || !respuesta.success) {
              Swal.fire({ icon: 'error', title: 'No se pudo actualizar', text: (respuesta && respuesta.mensaje) || 'Solicita un enlace nuevo e inténtalo otra vez.' });
              return;
            }
            Swal.fire({
              icon: 'success',
              title: 'Acceso actualizado',
              text: respuesta.mensaje || 'Tu contraseña se actualizó correctamente.',
              confirmButtonText: 'Ir al inicio de sesión',
              allowOutsideClick: false
            }).then(function () {
              window.location.href = '/Login';
            });
          },
          error: function () {
            Swal.fire({ icon: 'error', title: 'No se pudo actualizar', text: 'Intenta nuevamente o solicita un enlace nuevo.' });
          },
          complete: function () { boton.disabled = false; }
        });
      });
    })();
  </script>
  <?php endif; ?>
</body>
</html>
