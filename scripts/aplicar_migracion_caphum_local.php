<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';

use Core\Database;

$archivoMigracion = basename((string)($argv[1] ?? 'migration_caphum_documentos_local.sql'));
$migracionesPermitidas = [
    'migration_caphum_documentos_local.sql',
    'migration_gestion_personal_local.sql',
];
if (!in_array($archivoMigracion, $migracionesPermitidas, true)) {
    fwrite(STDERR, "Migración local no permitida.\n");
    exit(1);
}
$rutaMigracion = __DIR__ . '/' . $archivoMigracion;
$sql = file_get_contents($rutaMigracion);
if ($sql === false) {
    fwrite(STDERR, "No se encontró la migración local de Capital Humano.\n");
    exit(1);
}

$sentencias = preg_split('/;\s*(?:\R|$)/', $sql) ?: [];
$db = new Database();
$aplicadas = 0;

foreach ($sentencias as $sentencia) {
    $sentencia = preg_replace('/^\s*--.*$/m', '', $sentencia) ?? '';
    $sentencia = trim($sentencia);
    if ($sentencia === '') {
        continue;
    }
    $db->CRUD($sentencia);
    $aplicadas++;
}

echo "Migración local de Capital Humano aplicada: {$aplicadas} sentencias.\n";
