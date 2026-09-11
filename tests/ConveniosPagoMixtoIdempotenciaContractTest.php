<?php

function pagoMixtoIdempotenciaAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$model = file_get_contents($root . '/backend/models/Convenios.php');

pagoMixtoIdempotenciaAssert(
    str_contains($model, 'El crédito ya tiene registrado el Convenio Pago Mixto #'),
    'Pago Mixto debe informar de forma explícita cuando la operación ya fue registrada.'
);
pagoMixtoIdempotenciaAssert(
    str_contains($model, "LOWER(TRIM(pc.nombre)) = 'convenio pago mixto'")
        && str_contains($model, 'AND cc.fecha_acuerdo = :fecha')
        && str_contains($model, 'AND cc.total_a_pagar = CAST(:monto AS DECIMAL(14,2))')
        && str_contains($model, "AND cc.estatus <> 'cancelado'"),
    'La idempotencia debe comparar crédito, producto, fecha y monto, sin bloquear reintentos de registros cancelados.'
);
pagoMixtoIdempotenciaAssert(
    substr_count($model, 'self::prepararConvenioExcepcion($idCredito, $fechaPago, $monto)') >= 1,
    'La confirmación debe volver a ejecutar la preparación y su guardia idempotente.'
);

echo "ConveniosPagoMixtoIdempotenciaContract: OK\n";
