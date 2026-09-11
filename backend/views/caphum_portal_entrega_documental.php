<?php
$token = (string)($token_portal ?? '');
$campania = is_array($campania_portal ?? null) ? $campania_portal : [];
$identidad = is_array($portal_identidad ?? null) ? $portal_identidad : null;
$error = trim((string)($portal_error ?? ''));
$exito = trim((string)($portal_exito ?? ''));
$titulo = trim((string)($campania['titulo'] ?? 'Carga documental'));
$mensaje = trim((string)($campania['mensaje'] ?? ''));
$urlImss = trim((string)($campania['url_descarga'] ?? ''));
$nombreDocumento = trim((string)($campania['nombre_catalogo'] ?? $campania['nombre_documento'] ?? $titulo));
$textoEnlace = trim((string)($campania['texto_enlace'] ?? 'Abrir enlace de consulta'));
$activo = !empty($campania) && $error === '';
$esc = static fn ($valor): string => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $esc($titulo) ?> | Maxikash</title>
    <link rel="stylesheet" href="/assets/vendor/fonts/fontawesome.css">
    <style>
        :root { --navy:#243b63; --blue:#175fd3; --lime:#68d83d; --slate:#66758a; }
        * { box-sizing:border-box; }
        body { margin:0; min-height:100vh; padding:24px; font-family:Arial, sans-serif; color:#29384b; background:linear-gradient(145deg,#f4f6fa 0%,#eef4fc 100%); }
        .portal { width:min(100%,760px); margin:24px auto; background:#fff; border:1px solid #e3e8f0; border-radius:18px; overflow:hidden; box-shadow:0 18px 45px rgba(33,55,89,.11); }
        .head { position:relative; isolation:isolate; padding:28px 32px; color:#fff; overflow:hidden; background:linear-gradient(128deg,#203a63,#1f65c8); }
        .head::after { content:''; position:absolute; z-index:-1; width:190px; height:190px; border:32px solid rgba(255,255,255,.09); border-radius:50%; top:-114px; right:-43px; }
        .brand { display:flex; align-items:center; gap:10px; margin-bottom:18px; font-size:.77rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; opacity:.96; }
        .brand-logo { width:104px; max-height:28px; padding:5px 8px; border-radius:6px; background:#fff; object-fit:contain; }
        h1 { margin:0; font-size:1.5rem; line-height:1.25; }
        .head p { margin:9px 0 0; color:#e7f0ff; line-height:1.5; }
        .head > p:not(.portal-description) { display:none; }
        .header-logo { display:block; width:172px; max-width:58%; height:42px; margin:0 0 16px; padding:5px 9px; border-radius:7px; background:#fff; object-fit:contain; }
        .body { padding:30px 32px 34px; }
        .notice { display:flex; gap:10px; padding:13px 14px; border-radius:10px; margin-bottom:20px; line-height:1.45; font-size:.94rem; }
        .notice i { margin-top:2px; }
        .error { color:#972d2d; background:#fff1f1; border:1px solid #f5c5c5; }
        .success { color:#18663b; background:#effbf4; border:1px solid #bce8cc; }
        .info { color:#1e527e; background:#edf7ff; border:1px solid #c7e7fa; }
        .step { display:flex; gap:12px; margin:0 0 20px; }
        .step-num { flex:0 0 29px; height:29px; display:grid; place-items:center; border-radius:50%; color:#fff; background:var(--blue); font-weight:700; font-size:.84rem; }
        .step h2 { margin:3px 0 5px; font-size:1rem; }
        .step p { margin:0; color:var(--slate); font-size:.92rem; line-height:1.45; }
        form { margin-top:18px; padding:20px; border:1px solid #e2e8f0; border-radius:12px; background:#fbfcfe; }
        label { display:block; margin-bottom:7px; font-size:.9rem; font-weight:700; }
        input[type="text"], input[type="file"] { width:100%; min-height:48px; padding:12px; border:1px solid #bec9d7; border-radius:8px; font:inherit; background:#fff; }
        input[type="file"] { padding:7px; color:#526174; }
        input[type="file"]::file-selector-button { margin-right:10px; min-height:32px; padding:5px 10px; border:0; border-radius:6px; color:var(--navy); background:#e7eefb; font:700 .82rem Arial,sans-serif; cursor:pointer; }
        input[type="text"] { text-transform:uppercase; letter-spacing:.05em; }
        input:focus { outline:3px solid rgba(23,95,211,.16); border-color:var(--blue); }
        .help { margin:8px 0 0; color:var(--slate); font-size:.82rem; line-height:1.4; }
        .primary { width:100%; min-height:48px; margin-top:16px; padding:12px 16px; border:0; border-radius:8px; background:var(--blue); color:#fff; font:700 .95rem Arial,sans-serif; cursor:pointer; box-shadow:0 5px 12px rgba(23,95,211,.2); }
        .primary:hover { background:#114ea9; }
        .person { display:flex; align-items:center; gap:11px; padding:14px; border-radius:10px; background:#edf7ff; border:1px solid #c7e7fa; margin:0 0 20px; }
        .person i { color:var(--blue); font-size:1.25rem; }
        .person strong, .person span { display:block; }
        .person span { color:#5b6f84; font-size:.87rem; margin-top:2px; }
        .change-curp { margin:-10px 0 20px; padding:0; border:0; background:transparent; }
        .change-curp button { padding:0; border:0; color:#1453aa; background:transparent; font:700 .84rem Arial,sans-serif; cursor:pointer; }
        .change-curp button:hover { text-decoration:underline; }
        .imss { display:inline-flex; align-items:center; gap:7px; color:#1453aa; font-weight:700; font-size:.9rem; text-decoration:none; }
        .foot { padding:18px 32px; border-top:1px solid #e8edf4; color:#718096; background:#fbfcfe; font-size:.8rem; line-height:1.45; }
        .portal-loading { position:fixed; inset:0; z-index:1000; display:grid; place-items:center; padding:20px; background:rgba(20,35,58,.42); }
        .portal-loading[hidden] { display:none; }
        .portal-loading-card { width:min(100%,340px); padding:24px; border-radius:14px; text-align:center; color:#26384f; background:#fff; box-shadow:0 16px 38px rgba(13,25,45,.24); }
        .portal-loading-card i { display:block; margin:0 auto 12px; color:var(--blue); font-size:1.8rem; }
        .portal-loading-card strong { display:block; font-size:1.03rem; }
        .portal-loading-card span { display:block; margin-top:6px; color:var(--slate); font-size:.88rem; line-height:1.4; }
        @media (max-width:580px) {
            body { min-height:100dvh; padding:0; background:#f4f6fa; }
            .portal { width:100%; min-height:100dvh; margin:0; border:0; border-radius:0; box-shadow:none; }
            .head { padding:calc(22px + env(safe-area-inset-top)) 20px 24px; }
            .head::after { width:144px; height:144px; border-width:25px; top:-90px; right:-45px; }
            .brand { margin-bottom:13px; font-size:.69rem; letter-spacing:.065em; }
            .brand-logo { width:92px; max-height:26px; padding:4px 6px; }
            h1 { max-width:92%; font-size:1.25rem; }
            .head p { max-width:92%; margin-top:8px; font-size:.91rem; }
            .header-logo { width:150px; height:36px; margin-bottom:13px; }
            .body { padding:22px 16px 28px; }
            .notice { align-items:flex-start; gap:9px; margin-bottom:16px; padding:12px; font-size:.9rem; }
            .step { gap:10px; margin-bottom:16px; }
            .step h2 { margin-top:2px; font-size:1rem; }
            .step p { font-size:.88rem; }
            form { margin-top:14px; padding:16px; border-radius:12px; }
            label { font-size:.88rem; }
            input[type="text"], input[type="file"] { font-size:16px; }
            input[type="file"] { min-height:54px; padding:8px; }
            input[type="file"]::file-selector-button { display:block; width:100%; min-height:36px; margin:0 0 5px; }
            .help { font-size:.8rem; }
            .primary { min-height:50px; margin-top:14px; font-size:1rem; }
            .person { align-items:flex-start; margin-bottom:16px; padding:13px; }
            .person strong { overflow-wrap:anywhere; }
            .imss { min-height:42px; align-items:center; }
            .foot { padding:16px 20px calc(16px + env(safe-area-inset-bottom)); font-size:.77rem; }
        }
    </style>
</head>
<body>
<main class="portal">
    <header class="head">
        <div class="brand"><i class="fa-solid fa-shield-halved"></i> Maxikash · Capital Humano</div>
        <img class="header-logo" src="/assets/img/Logotipo-Maxikash-Outline.png" alt="Maxikash">
        <h1><?= $esc($titulo) ?></h1>
        <p>Entrega segura de tu constancia de semanas cotizadas del IMSS.</p>
        <p class="portal-description">Entrega segura del documento solicitado por Capital Humano.</p>
    </header>
    <section class="body">
        <?php if ($error !== ''): ?>
            <div class="notice error"><i class="fa-solid fa-circle-exclamation"></i><div><?= $esc($error) ?></div></div>
        <?php endif; ?>
        <?php if ($exito !== ''): ?>
            <div class="notice success"><i class="fa-solid fa-circle-check"></i><div><?= $esc($exito) ?></div></div>
        <?php endif; ?>

        <?php if ($activo && !$identidad): ?>
            <div class="step"><span class="step-num">1</span><div><h2>Identifícate con tu CURP</h2><p>Usaremos tu CURP únicamente para confirmar que esta solicitud corresponde a ti.</p></div></div>
            <form id="formIdentificarCurp" method="post" action="/caphum/identificarEntregaDocumentalCurp" autocomplete="off">
                <input type="hidden" name="token" value="<?= $esc($token) ?>">
                <label for="curp">CURP</label>
                <input id="curp" name="curp" type="text" minlength="18" maxlength="18" pattern="[A-Za-z0-9]{18}" required autofocus placeholder="Ej. ABCD010101HDFXXX09">
                <p class="help">La CURP debe tener 18 caracteres. La liga está disponible para los colaboradores activos aplicables.</p>
                <button class="primary" type="submit"><i class="fa-solid fa-arrow-right-to-bracket"></i> Continuar</button>
            </form>
        <?php elseif ($activo && $identidad): ?>
            <div class="person"><i class="fa-solid fa-circle-user"></i><div><strong><?= $esc($identidad['nombre'] ?? 'Colaborador') ?></strong><span>Identidad confirmada para esta solicitud.</span></div></div>
            <form class="change-curp" method="post" action="/caphum/reiniciarEntregaDocumentalPublica">
                <input type="hidden" name="token" value="<?= $esc($token) ?>">
                <button type="submit"><i class="fa-solid fa-arrow-right-arrow-left"></i> Usar otra CURP</button>
            </form>
            <?php if (!empty($identidad['ya_entregado'])): ?>
                <div class="notice success"><i class="fa-solid fa-file-circle-check"></i><div>Tu documento de este periodo ya fue recibido. No necesitas volver a cargarlo.</div></div>
            <?php else: ?>
                <div class="step"><span class="step-num">2</span><div><h2>Carga tu documento</h2><p><?= $esc($mensaje !== '' ? $mensaje : 'Sube el documento solicitado en formato PDF.') ?></p></div></div>
                <?php if ($urlImss !== ''): ?><p><a class="imss" href="<?= $esc($urlImss) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> <?= $esc($textoEnlace) ?></a></p><?php endif; ?>
                <form method="post" action="/caphum/subirEntregaDocumentalPublica" enctype="multipart/form-data">
                    <input type="hidden" name="token" value="<?= $esc($token) ?>">
                    <label for="archivo"><?= $esc($nombreDocumento) ?> (PDF)</label>
                    <input id="archivo" name="archivo" type="file" accept="application/pdf,.pdf" required>
                    <p class="help">Sólo PDF, máximo 15 MB. Al enviarlo se registra en la campaña para revisión de Capital Humano.</p>
                    <button class="primary" type="submit"><i class="fa-solid fa-cloud-arrow-up"></i> Enviar documento</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    <footer class="foot">Por seguridad, no compartas esta liga. Capital Humano nunca te pedirá tu contraseña de Sparta desde esta página.</footer>
</main>
<div class="portal-loading" id="alertaConsultandoCurp" hidden role="alert" aria-live="assertive">
    <div class="portal-loading-card">
        <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i>
        <strong>Consultando tu CURP…</strong>
        <span>Estamos validando tu información. Por favor, espera un momento.</span>
    </div>
</div>
<script>
document.querySelector('#curp')?.addEventListener('input', function(){ this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
document.querySelector('#formIdentificarCurp')?.addEventListener('submit', function(){
    document.querySelector('#alertaConsultandoCurp')?.removeAttribute('hidden');
    const boton = this.querySelector('button[type="submit"]');
    if (boton) { boton.disabled = true; boton.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Consultando...'; }
});
</script>
</body>
</html>
