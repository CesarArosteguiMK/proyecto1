<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';
$db = new \Core\Database();
foreach (['persona','asigna_puesto','puesto','departamento','departamento_organizacional','asigna_direcciones','direcciones_organizacion','rrhh_empresas'] as $tabla) {
    $fila = $db->queryOne('SELECT COUNT(*) AS total FROM ' . $tabla);
    echo $tabla . '=' . (int)($fila['total'] ?? 0) . PHP_EOL;
}
