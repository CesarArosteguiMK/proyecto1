<?php

$root = dirname(__DIR__);
if (!defined('RAIZ')) define('RAIZ', $root . '/backend');
if (!defined('LIBRERIAS')) define('LIBRERIAS', RAIZ . '/libs');

require_once $root . '/backend/core/Controller.php';
require_once $root . '/backend/controllers/EstadoCuenta.php';

use Controllers\EstadoCuenta;

function anticipoAssert(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$reflection = new ReflectionClass(EstadoCuenta::class);
$controller = $reflection->newInstanceWithoutConstructor();

$invoke = static function (string $method, array $args) use ($reflection, $controller) {
    $m = $reflection->getMethod($method);
    $m->setAccessible(true);
    return $m->invokeArgs($controller, $args);
};

// Regresión del crédito 1069422:
// pago 1,480 - GC 250 = 1,230; S2 desglosa capital 799 y otros conceptos 431.
$componentes = $invoke('componentesDisponiblesPago', [['capital' => 799], 1230.00]);
anticipoAssert($componentes['capital_disponible'] === 799.00, 'Debe conservar los $799 de capital declarados por S2.');
anticipoAssert($componentes['no_capital_disponible'] === 431.00, 'Debe separar los $431 de conceptos distintos de capital.');

$pago = [
    'remaining' => 1230.00,
    'capital_disponible' => $componentes['capital_disponible'],
    'no_capital_disponible' => $componentes['no_capital_disponible'],
];

$aplicaCuotaAnterior = $invoke('montoAplicablePagoEnCargo', [$pago, 431.00, false]);
anticipoAssert($aplicaCuotaAnterior === 431.00, 'La cuota anterior debe consumir $431.');
$args = [&$pago, $aplicaCuotaAnterior, false];
$invoke('consumirComponentesPago', $args);
anticipoAssert($pago['remaining'] === 799.00 && $pago['capital_disponible'] === 799.00, 'La primera cuota no debe consumir el capital destinado al anticipo.');

$aplicaAnticipo = $invoke('montoAplicablePagoEnCargo', [$pago, 741.00, true]);
anticipoAssert($aplicaAnticipo === 741.00, 'El cargo de anticipo debe consumir sus $741 de capital.');
$args = [&$pago, $aplicaAnticipo, true];
$invoke('consumirComponentesPago', $args);
anticipoAssert($pago['remaining'] === 58.00 && $pago['capital_disponible'] === 58.00, 'Después del anticipo solo deben quedar $58 disponibles.');

$aplicaCuotaSiguiente = $invoke('montoAplicablePagoEnCargo', [$pago, 739.00, false]);
anticipoAssert($aplicaCuotaSiguiente === 58.00, 'La cuota siguiente no debe reutilizar los $741 del anticipo.');
$pendiente = round(739.00 - $aplicaCuotaSiguiente, 2);
anticipoAssert($pendiente === 681.00, 'La cuota siguiente debe mostrar el saldo real de $681 informado por S2.');

$sinCapital = ['remaining' => 500.00, 'capital_disponible' => 0.00, 'no_capital_disponible' => 500.00];
anticipoAssert(
    $invoke('montoAplicablePagoEnCargo', [$sinCapital, 500.00, true]) === 0.00,
    'Un pago sin capital no debe liquidar un cargo de anticipo.'
);

echo "EstadoCuentaAnticipoCapitalTest OK\n";
