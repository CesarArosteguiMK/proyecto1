<?php

$raiz = dirname(__DIR__);
$modelo = file_get_contents($raiz . '/backend/models/CapHum.php');
$controlador = file_get_contents($raiz . '/backend/controllers/CapHum.php');
$cron = file_get_contents($raiz . '/backend/cronjobs/enviar_reporte_semanal_altas_bajas_rrhh.php');
$agente = file_get_contents($raiz . '/backend/services/correos-primeros-pagos-agent/index.js');

if ($modelo === false || $controlador === false || $cron === false || $agente === false) {
    fwrite(STDERR, "No se pudieron leer los archivos del reporte semanal de RR.HH.\n");
    exit(1);
}

$inicio = strpos($modelo, 'public static function obtenerNovedadesSemanalesPlantilla(');
$fin = strpos($modelo, 'public static function ', $inicio + 1);
$bloqueModelo = $inicio === false ? '' : substr($modelo, $inicio, $fin === false ? null : $fin - $inicio);

if ($bloqueModelo === ''
    || substr_count($bloqueModelo, 'COALESCE(p.es_externo, 0) = 0') !== 2
    || strpos($bloqueModelo, 'p.fecha_registro >= :inicio') === false
    || strpos($bloqueModelo, 'bp.fecha_baja >= :inicio') === false) {
    fwrite(STDERR, "El reporte semanal debe incluir altas y bajas, excluyendo siempre a los externos.\n");
    exit(1);
}

if (substr_count($controlador, 'notificarNovedadPlantilla(') !== 1
    || strpos($controlador, "'ALTAS'") === false
    || strpos($controlador, "'BAJAS'") === false
    || strpos($controlador, 'enviarReporteSemanalNovedadesPlantilla') === false) {
    fwrite(STDERR, "El reporte semanal debe sustituir los avisos inmediatos y contener ambas hojas.\n");
    exit(1);
}

if (strpos($cron, "enviarReporteSemanalNovedadesPlantilla(true, \$simular") === false
    || strpos($cron, "\$ahora->format('N') === '4'") === false
    || strpos($agente, 'tickRrhhWeeklyReport') === false
    || strpos($agente, 'isThursdayAfterTwoPmCDMX') === false) {
    fwrite(STDERR, "El agente interno debe ejecutar el reporte semanal cada jueves a las 14:00.\n");
    exit(1);
}

echo "CapHumReporteSemanalAltasBajasTest OK\n";
