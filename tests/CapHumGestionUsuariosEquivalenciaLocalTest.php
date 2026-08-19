<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';
require_once __DIR__ . '/../backend/core/Model.php';
require_once __DIR__ . '/../backend/core/UsuarioFantasmaReporteria.php';
require_once __DIR__ . '/../backend/models/CapHum.php';
require_once __DIR__ . '/../backend/core/Controller.php';
require_once __DIR__ . '/../backend/controllers/CapHum.php';

use Controllers\CapHum as CapHumController;
use Models\CapHum;

function asegurarEquivalenciaGestion(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$consulta = CapHum::getConsultaGestoresAll(1, false, true);
$catalogo = CapHum::getTodosDepartamentosGestion();
asegurarEquivalenciaGestion(!empty($consulta['success']) && !empty($catalogo['success']), 'No se pudo preparar la equivalencia de Gestión.');

$areaPorDepartamento = [];
foreach ((array)($catalogo['datos'] ?? []) as $departamento) {
    $id = (int)($departamento['id'] ?? 0);
    if ($id > 0) {
        $areaPorDepartamento[$id] = [
            'id_area' => (int)($departamento['id_departamento_organizacional'] ?? 0),
            'nombre_area' => (string)($departamento['departamento_organizacional_nombre'] ?? ''),
            'id_direccion' => (int)($departamento['id_direccion'] ?? 0),
            'nombre_direccion' => (string)($departamento['direccion_nombre'] ?? ''),
            'id_empresa' => (int)($departamento['id_empresa'] ?? 1),
            'nombre_empresa' => (string)($departamento['nombre_empresa'] ?? 'MaxiKash'),
        ];
    }
}

$formatear = new ReflectionMethod(CapHumController::class, 'formatearUsuarioGestion');
$formatear->setAccessible(true);
$campos = ['id', 'numero_empleado', 'codigo_contpac', 'es_externo', 'tiene_reingreso', 'nombre_jefe', 'id_vacante_jefe', 'nombre_vacante_jefe', 'nombres', 'segundo_nombre', 'apellidop', 'apellidom', 'foto_perfil', 'nombre_departamento', 'nombre_puesto', 'id_puesto', 'id_departamento', 'id_area', 'nombre_area', 'id_direccion', 'nombre_direccion', 'id_empresa', 'nombre_empresa', 'estatus', 'usuario', 'telefono', 'telefono_dos', 'correo', 'domicilio_calle_texto', 'codigo_postal', 'id_pais', 'nombre_pais', 'codigo_iso_pais', 'fecha_ingreso', 'fecha_registro'];

foreach ((array)($consulta['datos'] ?? []) as $persona) {
    $usuario = $formatear->invoke(null, $persona, $areaPorDepartamento);
    foreach ($campos as $campo) {
        asegurarEquivalenciaGestion(array_key_exists($campo, $usuario), "Falta {$campo} para la persona " . ($persona['id'] ?? '?'));
    }
    asegurarEquivalenciaGestion($usuario['id'] === ($persona['id'] ?? ''), 'El ID no debe cambiar en el mapeo.');
    asegurarEquivalenciaGestion($usuario['nombre_puesto'] === ($persona['nombre_puesto'] ?? ''), 'El puesto no debe cambiar en el mapeo.');
}

$fuente = (string)file_get_contents(__DIR__ . '/../backend/controllers/CapHum.php');
$inicio = strpos($fuente, 'public function getUsuarios()');
$bloque = substr($fuente, $inicio, 7000);
asegurarEquivalenciaGestion(strpos($bloque, 'self::formatearUsuarioGestion($persona, $areaPorDepartamento)') !== false, 'getUsuarios debe usar el helper de contrato.');

echo "CapHumGestionUsuariosEquivalenciaLocalTest: OK\n";
