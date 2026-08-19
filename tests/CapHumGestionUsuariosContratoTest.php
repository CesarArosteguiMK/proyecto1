<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/Controller.php';
require_once __DIR__ . '/../backend/controllers/CapHum.php';

use Controllers\CapHum;

function asegurarGestion(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$formatear = new ReflectionMethod(CapHum::class, 'formatearUsuarioGestion');
$formatear->setAccessible(true);
$usuario = $formatear->invoke(null, [
    'id' => 10,
    'codigo_contpac' => 'TEST-10',
    'nombres' => 'Persona',
    'id_departamento' => 5,
    'estatus' => 'Activo',
], [
    5 => ['id_area' => 7, 'nombre_area' => 'Area', 'id_direccion' => 8, 'nombre_direccion' => 'Direccion', 'id_empresa' => 2, 'nombre_empresa' => 'Empresa'],
]);

foreach (['id', 'codigo_contpac', 'id_departamento', 'id_area', 'nombre_area', 'id_direccion', 'nombre_direccion', 'id_empresa', 'nombre_empresa', 'estatus', 'fecha_ingreso', 'fecha_registro'] as $campo) {
    asegurarGestion(array_key_exists($campo, $usuario), "Falta el campo {$campo} en el contrato de Gestión.");
}
asegurarGestion($usuario['id_area'] === 7 && $usuario['id_direccion'] === 8 && $usuario['id_empresa'] === 2, 'El enriquecimiento organizacional debe conservarse.');

$respuestaError = new ReflectionMethod(CapHum::class, 'respuestaErrorGestionSegura');
$respuestaError->setAccessible(true);
$respuesta = $respuestaError->invoke(null, 'prueba_gestion', 'Mensaje seguro.', new RuntimeException('detalle-interno-gestion'));
asegurarGestion($respuesta['success'] === false, 'La respuesta de error debe indicar fallo.');
asegurarGestion(isset($respuesta['request_id']) && $respuesta['request_id'] !== '', 'Debe incluir request_id.');
asegurarGestion(strpos((string)json_encode($respuesta), 'detalle-interno-gestion') === false, 'No debe exponer el detalle técnico.');

$fuente = (string)file_get_contents(__DIR__ . '/../backend/controllers/CapHum.php');
asegurarGestion(strpos($fuente, "'listado_gestion_no_disponible'") !== false, 'Falta el código de error del listado de Gestión.');

echo "CapHumGestionUsuariosContratoTest: OK\n";
