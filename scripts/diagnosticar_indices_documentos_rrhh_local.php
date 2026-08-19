<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';

use Core\Database;

$db = new Database();
$tablas = ['persona', 'carga_documento_persona', 'asigna_puesto', 'puesto', 'departamento'];

foreach ($tablas as $tabla) {
    echo "[{$tabla}]\n";
    $indices = $db->queryAll("SHOW INDEX FROM estado_cuenta.{$tabla}");
    foreach ($indices as $indice) {
        printf("%s seq=%s columna=%s cardinalidad=%s\n", $indice['Key_name'] ?? '', $indice['Seq_in_index'] ?? '', $indice['Column_name'] ?? '', $indice['Cardinality'] ?? '');
    }
}
