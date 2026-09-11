<?php

declare(strict_types=1);

use Controllers\CapHum as CapHumController;
use Core\Database;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

date_default_timezone_set('America/Mexico_City');

define('RAIZ', dirname(__DIR__));
define('CONFIGURACION', parse_ini_file(RAIZ . '/config/config.ini', true));
define('CONTROLADORES', RAIZ . '/controllers');
define('LIBRERIAS', RAIZ . '/libs');
define('MODELOS', RAIZ . '/models');
define('VISTAS', RAIZ . '/views');
define('COMPONENTES', RAIZ . '/components');
require_once RAIZ . '/config/config.php';

spl_autoload_register(static function (string $class): void {
    $parts = explode('\\', $class);
    if ($parts) {
        $parts[0] = strtolower($parts[0]);
    }
    $path = RAIZ . '/' . implode('/', $parts) . '.php';
    if (is_readable($path)) {
        require_once $path;
    }
});

$simular = in_array('--dry-run', $argv, true);
$zona = new DateTimeZone('America/Mexico_City');
$ahora = new DateTimeImmutable('now', $zona);
$esHorarioProgramado = $ahora->format('N') === '4' && $ahora->format('Hi') >= '1400';
if (!$simular && !$esHorarioProgramado) {
    fwrite(STDOUT, json_encode([
        'success' => true,
        'omitido' => true,
        'motivo' => 'Fuera del horario semanal de envio.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(0);
}

$corte = $ahora->setTime(14, 0, 0);
if ((int)$corte->format('N') !== 4) {
    $corte = $corte->modify('last thursday');
}
$periodoFin = $corte->format(DATE_ATOM);
$rutaEstado = RAIZ . '/cronjobs/logs/reporte_semanal_altas_bajas_estado.json';
if (!$simular && is_file($rutaEstado)) {
    $estado = json_decode((string)file_get_contents($rutaEstado), true);
    if (is_array($estado) && ($estado['periodo_fin'] ?? '') === $periodoFin) {
        fwrite(STDOUT, json_encode([
            'success' => true,
            'omitido' => true,
            'motivo' => 'El reporte de este periodo ya fue enviado.',
            'periodo_fin' => $periodoFin,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
        exit(0);
    }
}

$claveBloqueo = 'sparta_rrhh_reporte_semanal_altas_bajas_' . $corte->format('oW');
$db = new Database();
$bloqueo = $db->queryOne("SELECT GET_LOCK(:clave, 1) AS adquirido", ['clave' => $claveBloqueo]);
if ((int)($bloqueo['adquirido'] ?? 0) !== 1) {
    fwrite(STDERR, "[ERROR] Ya hay una ejecución del reporte semanal en curso.\n");
    exit(2);
}

try {
    $controller = new CapHumController();
    $resultado = $controller->enviarReporteSemanalNovedadesPlantilla(true, $simular, $ahora);
    if (!$simular && !empty($resultado['success'])) {
        $directorioEstado = dirname($rutaEstado);
        if (!is_dir($directorioEstado)) {
            mkdir($directorioEstado, 0775, true);
        }
        file_put_contents($rutaEstado, json_encode([
            'periodo_fin' => $periodoFin,
            'enviado_en' => (new DateTimeImmutable('now', $zona))->format(DATE_ATOM),
            'altas' => (int)($resultado['altas'] ?? 0),
            'bajas' => (int)($resultado['bajas'] ?? 0),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    fwrite(STDOUT, json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(!empty($resultado['success']) ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . PHP_EOL);
    exit(1);
} finally {
    try {
        $db->queryOne("SELECT RELEASE_LOCK(:clave) AS liberado", ['clave' => $claveBloqueo]);
    } catch (Throwable $ignored) {
    }
}
