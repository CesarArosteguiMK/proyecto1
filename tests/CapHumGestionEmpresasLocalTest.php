<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';
require_once __DIR__ . '/../backend/core/Model.php';
require_once __DIR__ . '/../backend/models/CapHum.php';
use Models\CapHum;
$resultado = CapHum::getEmpresasGestion();
if (empty($resultado['success']) || empty($resultado['datos'][0]['id']) || empty($resultado['datos'][0]['nombre'])) {
    throw new RuntimeException('El catálogo ligero de empresas no es válido.');
}
echo "CapHumGestionEmpresasLocalTest: OK\n";
