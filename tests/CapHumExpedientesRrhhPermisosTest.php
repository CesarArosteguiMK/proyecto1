<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/Controller.php';
require_once __DIR__ . '/../backend/controllers/CapHum.php';

use Controllers\CapHum;

function asegurarPermiso(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$archivo = __DIR__ . '/../backend/controllers/CapHum.php';
$contenido = (string) file_get_contents($archivo);

asegurarPermiso(strpos($contenido, 'private const MODULO_EXPEDIENTES_RRHH = 93;') !== false, 'Falta la constante del permiso de Expedientes RR.HH.');
asegurarPermiso(strpos($contenido, 'private static function puedeConsultarExpedientesRrhh(): bool') !== false, 'Falta el helper de permiso reutilizable.');
asegurarPermiso(substr_count($contenido, 'autorizarConsultaExpedientesRrhh()') >= 3, 'La autorización debe proteger ambos endpoints y conservar su helper.');

$refrescar = new ReflectionProperty(CapHum::class, 'modulosSesionRefrescados');
$refrescar->setAccessible(true);
$puedeConsultar = new ReflectionMethod(CapHum::class, 'puedeConsultarExpedientesRrhh');
$puedeConsultar->setAccessible(true);

$_SESSION = ['modulos' => [93]];
$refrescar->setValue(null, false);
asegurarPermiso($puedeConsultar->invoke(null) === true, 'El módulo 93 debe permitir consultar expedientes RR.HH.');

$_SESSION = ['modulos' => [4, 88]];
$refrescar->setValue(null, false);
asegurarPermiso($puedeConsultar->invoke(null) === false, 'Permisos de gestión distintos al 93 no deben conceder Expedientes RR.HH.');

$_SESSION = [];
$refrescar->setValue(null, false);
asegurarPermiso($puedeConsultar->invoke(null) === false, 'Una sesión sin módulo 93 debe ser denegada.');

echo "CapHumExpedientesRrhhPermisosTest: OK\n";
