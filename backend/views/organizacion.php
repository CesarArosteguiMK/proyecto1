<?php
/* Portal de entrada para la estructura y los perfiles de puesto. */
$portalAccionesId = 'organizacion-landing';
$portalAccionesClase = 'organizacion-page';
$portalAccionesTitulo = 'HOLA';
$portalAccionesUsuario = isset($_SESSION['usuario_nombre'])
    ? strtoupper((string) $_SESSION['usuario_nombre'])
    : 'USUARIO';
$portalAccionesIconoTitulo = 'fa-solid fa-sitemap';
$portalAccionesDescripcion = 'Consulta y administra la estructura organizacional y los perfiles de puesto desde un solo lugar.';
$portalAccionesImagen = '/assets/img/rrhh/espartano-organizacion-transparente.png';
$portalAccionesImagenAlt = 'Espartano con estructura organizacional y perfil de puesto';
$portalAccionesColumnas = 'col-12 col-md-6 col-xl-4';
$portalAccionesTarjetas = [];

if (!empty($puedeEstructuraOrganizacional)) {
    $portalAccionesTarjetas[] = [
        'titulo' => 'Estructura organizacional',
        'descripcion' => 'Diseña y administra la jerarquía, áreas y puestos de la organización.',
        'imagen' => '/assets/img/rrhh/icono-estructura-organizacional.webp',
        'imagenAlt' => 'Icono de estructura organizacional',
        'accionHtml' => '<a class="btn btn-primary" href="/caphum/estructuraOrganizacional"><i class="fa-solid fa-sitemap me-2"></i>Ver estructura</a>',
    ];
}

if (!empty($puedePerfilesPuestos)) {
    $portalAccionesTarjetas[] = [
        'titulo' => 'Perfiles de puesto',
        'descripcion' => 'Consulta y actualiza las responsabilidades, requisitos y competencias de cada puesto.',
        'imagen' => '/assets/img/rrhh/icono-perfil-usuario.webp',
        'imagenAlt' => 'Icono de perfil de puesto',
        'accionHtml' => '<a class="btn btn-primary" href="/caphum/perfilesPuestos"><i class="fa-solid fa-id-card-clip me-2"></i>Ver perfiles</a>',
    ];
}

require __DIR__ . '/components/portal_acciones.php';
?>
