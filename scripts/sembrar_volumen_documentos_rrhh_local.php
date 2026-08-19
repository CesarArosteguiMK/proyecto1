<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/DatabaseCliSupport.php';
require_once __DIR__ . '/../backend/core/Database.php';

use Core\Database;

$cantidad = max(1, min(1000, (int)($argv[1] ?? 500)));
$idInicial = 910000;
$documentos = [8, 9, 11, 12, 17, 18, 22, 23, 24, 25, 28, 29, 30, 31, 32, 33];
$db = new Database();

$db->beginTransaction();
try {
    for ($indice = 0; $indice < $cantidad; $indice++) {
        $idPersona = $idInicial + $indice;
        $numero = sprintf('PERF-%04d', $indice + 1);
        $db->CRUD(
            'INSERT INTO estado_cuenta.persona
                (id, numero_empleado, codigo_contpac, nombres, segundo_nombre, apellidop, apellidom, correo, estatus, id_empresa, es_externo)
             VALUES
                (:id, :numero, :codigo, :nombres, :segundo_nombre, :apellido, NULL, :correo, \'Activo\', 1, 0)
             ON DUPLICATE KEY UPDATE
                nombres = VALUES(nombres), segundo_nombre = VALUES(segundo_nombre), apellidop = VALUES(apellidop), correo = VALUES(correo), estatus = \'Activo\', es_externo = 0',
            [
                'id' => $idPersona,
                'numero' => $numero,
                'codigo' => $numero,
                'nombres' => 'Rendimiento',
                'segundo_nombre' => (string)($indice + 1),
                'apellido' => 'Prueba',
                'correo' => strtolower($numero) . '@example.test',
            ]
        );
        $db->CRUD(
            'INSERT IGNORE INTO estado_cuenta.asigna_puesto (id_persona, id_puesto, activo) VALUES (:id_persona, 1, 1)',
            ['id_persona' => $idPersona]
        );

        foreach ($documentos as $idDocumento) {
            if ((($indice + $idDocumento) % 3) === 0) {
                continue;
            }
            $archivo = sprintf('perf-%d-%d.pdf', $idPersona, $idDocumento);
            $db->CRUD(
                'INSERT IGNORE INTO estado_cuenta.carga_documento_persona (id_persona, id_documento, archivo, fecha_carga)
                 VALUES (:id_persona, :id_documento, :archivo, \'2026-08-07 12:00:00\')',
                ['id_persona' => $idPersona, 'id_documento' => $idDocumento, 'archivo' => $archivo]
            );
        }
    }
    $db->commit();
} catch (Throwable $error) {
    $db->rollback();
    throw $error;
}

echo "Volumen documental local preparado: {$cantidad} colaboradores ficticios (IDs {$idInicial}-" . ($idInicial + $cantidad - 1) . ").\n";
