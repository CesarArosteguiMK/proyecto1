<?php

$modelo = file_get_contents(dirname(__DIR__) . '/backend/models/CapHum.php');
$controlador = file_get_contents(dirname(__DIR__) . '/backend/controllers/Reporteria.php');
$vista = file_get_contents(dirname(__DIR__) . '/backend/views/all_gestores.php');

if ($modelo === false || $controlador === false || $vista === false) {
    fwrite(STDERR, "No se pudieron leer los archivos del reporte de personal.\n");
    exit(1);
}

$inicioGestion = strpos($modelo, 'public static function getConsultaGestoresAll(');
$finGestion = strpos($modelo, 'public static function getDatosReasignacionBaja(', $inicioGestion);
$inicioReporte = strpos($modelo, 'public static function getGestoresParaReporte(');
$finReporte = strpos($modelo, 'public static function getDiasAcumuladosReingresos(', $inicioReporte);

if ($inicioGestion === false || $finGestion === false || $inicioReporte === false || $finReporte === false) {
    fwrite(STDERR, "No se encontraron las consultas del reporte de personal.\n");
    exit(1);
}

$consultaGestion = substr($modelo, $inicioGestion, $finGestion - $inicioGestion);
$consultaReporte = substr($modelo, $inicioReporte, $finReporte - $inicioReporte);

if (substr_count($consultaGestion, 'COALESCE(p.es_externo, 0) = 0') < 2
    || strpos($consultaGestion, 'COALESCE(p2.es_externo, 0) = 0') === false) {
    fwrite(STDERR, "Gestion de Personal debe excluir externos en todos sus recorridos.\n");
    exit(1);
}

if (strpos($consultaReporte, 'COALESCE(p.es_externo, 0) = 0') === false) {
    fwrite(STDERR, "La consulta del reporte debe excluir personas externas.\n");
    exit(1);
}

if (strpos($controlador, "if (\$esExterno) {\n                    return false;") === false) {
    fwrite(STDERR, "La descarga Excel debe conservar una defensa contra registros externos.\n");
    exit(1);
}

if (strpos($vista, 'if (esUsuarioExternoGestion(persona)) return false;') === false) {
    fwrite(STDERR, "El resumen visible de Reporte de Personal debe excluir externos.\n");
    exit(1);
}

echo "CapHumReportePersonalExcluyeExternosTest OK\n";
