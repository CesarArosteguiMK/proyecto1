<?php

declare(strict_types=1);

/**
 * Prueba local para validar que la migracion de config_motos_adj ya preparo la BD.
 *
 * Uso sugerido:
 *   C:\xampp\php\php.exe scripts\probar_config_motos_adj_local.php
 *
 * Variables opcionales:
 *   SPARTA_TEST_DB_HOST=127.0.0.1
 *   SPARTA_TEST_DB_PORT=3306
 *   SPARTA_TEST_DB_USER=root
 *   SPARTA_TEST_DB_PASSWORD=
 *   SPARTA_TEST_DB_NAME=sparta_ddl_prueba
 */

$baseDir = dirname(__DIR__);
$logDir = $baseDir . DIRECTORY_SEPARATOR . 'logs';
$logFile = $logDir . DIRECTORY_SEPARATOR . 'prueba_config_motos_adj_local.log';

if (!is_dir($logDir)) {
    mkdir($logDir, 0777, true);
}

$timestamp = date('Y-m-d H:i:s');
$writeLog = static function (string $message) use ($logFile): void {
    file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
};

$host = getenv('SPARTA_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('SPARTA_TEST_DB_PORT') ?: '3306';
$user = getenv('SPARTA_TEST_DB_USER') ?: 'root';
$pass = getenv('SPARTA_TEST_DB_PASSWORD');
$pass = $pass === false ? '' : $pass;
$dbName = getenv('SPARTA_TEST_DB_NAME') ?: 'sparta_ddl_prueba';

$writeLog('Inicio de prueba local config_motos_adj.');
$writeLog("Conexion solicitada host={$host} port={$port} db={$dbName} user={$user}.");

if ($dbName !== 'sparta_ddl_prueba') {
    $message = "Abortado: esta prueba solo puede ejecutarse contra sparta_ddl_prueba. DB recibida={$dbName}.";
    $writeLog($message);
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);

    $activeDb = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($activeDb !== 'sparta_ddl_prueba') {
        throw new RuntimeException("Base activa inesperada: {$activeDb}");
    }

    $tableExists = $pdo
        ->query("SHOW TABLES LIKE 'config_motos_adj'")
        ->fetchColumn();

    if (!$tableExists) {
        throw new RuntimeException('No existe la tabla config_motos_adj. Ejecuta primero la migracion local.');
    }

    $stmt = $pdo->prepare(
        "SELECT id_config, clave, valor, tipo_dato, activo
         FROM config_motos_adj
         WHERE clave = :clave
         LIMIT 1"
    );
    $stmt->execute(['clave' => 'tracking_ruta_dias_minimos']);
    $row = $stmt->fetch();

    if (!$row) {
        throw new RuntimeException('No existe el seed tracking_ruta_dias_minimos.');
    }

    if ((string) $row['valor'] !== '2' || (string) $row['tipo_dato'] !== 'int') {
        throw new RuntimeException('El seed existe, pero no tiene los valores esperados.');
    }

    $writeLog(
        'OK: tabla config_motos_adj y seed tracking_ruta_dias_minimos validados. '
        . 'valor=' . $row['valor']
        . ' tipo=' . $row['tipo_dato']
        . ' activo=' . $row['activo']
    );

    echo 'OK prueba local config_motos_adj. Log: ' . $logFile . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    $writeLog('ERROR: ' . $e->getMessage());
    fwrite(STDERR, 'ERROR prueba local config_motos_adj: ' . $e->getMessage() . PHP_EOL);
    fwrite(STDERR, 'Log: ' . $logFile . PHP_EOL);
    exit(1);
}
