<?php
/* Portal de entrada para concentrar los flujos de Selección de Personal. */
$portalAccionesId = 'seleccion-personal-landing';
$portalAccionesClase = 'seleccion-personal-page';
$portalAccionesTitulo = 'HOLA';
$portalAccionesUsuario = isset($_SESSION['usuario_nombre'])
    ? strtoupper((string) $_SESSION['usuario_nombre'])
    : 'USUARIO';
$portalAccionesIconoTitulo = 'fa-solid fa-user-group';
$portalAccionesDescripcion = 'Gestiona el reclutamiento, la atracción de talento y el seguimiento de candidatos desde un solo lugar.';
$portalAccionesImagen = '/assets/img/rrhh/espartano-seleccion-personal-transparente.png';
$portalAccionesImagenAlt = 'Espartano consultando perfiles de candidatos';
$portalAccionesColumnas = 'col-12 col-md-6 col-xl-4';
$portalAccionesTarjetas = [
    [
        'titulo' => 'Reclutamiento',
        'descripcion' => 'Publica y da seguimiento a las vacantes, postulaciones y procesos de atracción de talento.',
        'imagen' => '/assets/img/rrhh/icono-candidatos-seleccionado.webp',
        'imagenAlt' => 'Ilustración de selección de candidatos',
        'clase' => 'bg-label-primary',
        'accionHtml' => '<a class="btn btn-primary" href="/caphum/reclutamiento"><i class="fa-solid fa-bullhorn me-2"></i>Ir a Reclutamiento</a>',
    ],
    [
        'titulo' => 'Candidatos',
        'descripcion' => 'Consulta, registra y administra el expediente y avance de cada candidato.',
        'imagen' => '/assets/img/rrhh/icono-candidatos.webp',
        'imagenAlt' => 'Ilustración de administración de candidatos',
        'clase' => 'bg-label-info',
        'accionHtml' => '<a class="btn btn-primary" href="/caphum/candidatos"><i class="fa-solid fa-address-card me-2"></i>Ir a Candidatos</a>',
    ],
];
require __DIR__ . '/components/portal_acciones.php';
?>
<style>
/* Tarjetas RR.HH.: composición vertical inspirada en la portada de Call Center. */
#seleccion-personal-landing .portal-acciones__tarjetas {
    padding-top: .5rem;
}
#seleccion-personal-landing .portal-acciones__tarjeta .card-body {
    min-height: 25rem;
}
#seleccion-personal-landing .portal-acciones__imagen-contenedor {
    height: 10rem;
    justify-content: center;
    margin-bottom: 1.5rem;
}
#seleccion-personal-landing .portal-acciones__imagen {
    max-width: 10rem;
}
#seleccion-personal-landing .portal-acciones__tarjeta h2,
#seleccion-personal-landing .portal-acciones__tarjeta p {
    text-align: center;
}
#seleccion-personal-landing .portal-acciones__tarjeta h2 {
    justify-content: center;
}
@media (min-width: 768px) {
    #seleccion-personal-landing .portal-acciones__tarjeta h2,
    #seleccion-personal-landing .portal-acciones__tarjeta p {
        text-align: left;
    }
    #seleccion-personal-landing .portal-acciones__tarjeta h2 {
        justify-content: flex-start;
    }
}
</style>
