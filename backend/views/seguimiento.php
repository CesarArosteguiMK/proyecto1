<?php
/* Portal unificado para los flujos de revisión y notificación de RR.HH. */
$portalAccionesId = 'seguimiento-landing';
$portalAccionesClase = 'seguimiento-page';
$portalAccionesTitulo = 'HOLA';
$portalAccionesUsuario = isset($_SESSION['usuario_nombre'])
    ? strtoupper((string) $_SESSION['usuario_nombre'])
    : 'USUARIO';
$portalAccionesIconoTitulo = 'fa-solid fa-arrows-rotate';
$portalAccionesDescripcion = 'Da seguimiento a las actualizaciones de información y a las campañas de notificación del personal.';
$portalAccionesImagen = '/assets/img/illustrations/reportes-personal-mascota.png';
$portalAccionesImagenAlt = 'Seguimiento — ilustración espartana';
$portalAccionesColumnas = 'col-12 col-md-6 col-xl-4';
$portalAccionesTarjetas = [];

if (!empty($puedeRevisionRrhh)) {
    $portalAccionesTarjetas[] = [
        'titulo' => 'Revisión RR.HH.',
        'descripcion' => 'Consulta y revisa las solicitudes de actualización de información del personal.',
        'imagen' => '/assets/img/rrhh/icono-revision.webp',
        'imagenAlt' => 'Icono de revisión de información',
        'accionHtml' => '<a class="btn btn-primary" href="/caphum/actualizacionesInfo"><i class="fa-solid fa-magnifying-glass me-2"></i>Ir a revisión</a>',
    ];
}

if (!empty($puedeNotificacionRrhh)) {
    $portalAccionesTarjetas[] = [
        'titulo' => 'Notificación RR.HH.',
        'descripcion' => 'Crea y administra campañas de documentos obligatorios para los colaboradores.',
        'imagen' => '/assets/img/rrhh/icono-notificacion.webp',
        'imagenAlt' => 'Icono de notificaciones',
        'accionHtml' => '<a class="btn btn-primary" href="/caphum/notificacion"><i class="fa-solid fa-paper-plane me-2"></i>Ir a notificaciones</a>',
    ];
}

require __DIR__ . '/components/portal_acciones.php';
