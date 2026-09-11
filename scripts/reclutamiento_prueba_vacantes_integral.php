<?php

declare(strict_types=1);

/** Prueba reversible de integración Vacantes + Prospectos, sólo para sparta_ddl_prueba. */

require_once __DIR__ . '/../backend/core/EnvLoader.php';
require_once __DIR__ . '/../backend/core/DatabaseReclutamiento.php';
require_once __DIR__ . '/../backend/models/reclutamiento/VacanteRepositorio.php';
require_once __DIR__ . '/../backend/models/reclutamiento/ProspectoRepositorio.php';
require_once __DIR__ . '/../backend/models/Reclutamiento.php';

use Core\DatabaseReclutamiento;
use Models\Reclutamiento;
use Models\ReclutamientoData\ProspectoRepositorio;
use Models\ReclutamientoData\VacanteRepositorio;

const MARCADOR_VACANTES = 'PRUEBA_VACANTES_PROSPECTOS_20260817';
const PERSONA_PRUEBA = 990010;

function ok(bool $condicion, string $mensaje): void
{
    if (!$condicion) throw new RuntimeException($mensaje);
    echo "OK  {$mensaje}\n";
}

function debeFallar(callable $accion, string $mensaje): void
{
    try {
        $accion();
    } catch (DomainException|RuntimeException $error) {
        echo "OK  {$mensaje}\n";
        return;
    }
    throw new RuntimeException($mensaje . ' (la operación fue aceptada)');
}

function limpiar(DatabaseReclutamiento $db, array $prospectos, array $postulaciones, array $vacantes): void
{
    $ids = static fn (array $valores): string => implode(', ', array_values(array_unique(array_filter(array_map('intval', $valores), static fn (int $id): bool => $id > 0)))) ?: 'NULL';
    $pv = $ids($postulaciones);
    $p = $ids($prospectos);
    $v = $ids($vacantes);
    $db->transaction(function () use ($db, $pv, $p, $v): void {
        if ($pv !== 'NULL') {
            $db->execute("DELETE FROM reclutamiento_bitacora WHERE entidad_tipo = 'prospecto_vacante' AND entidad_id IN ({$pv})");
            $db->execute("DELETE FROM reclutamiento_prospecto_vacante WHERE id IN ({$pv})");
        }
        if ($p !== 'NULL') {
            $db->execute("DELETE FROM reclutamiento_bitacora WHERE entidad_tipo = 'prospecto' AND entidad_id IN ({$p})");
            $db->execute("DELETE FROM reclutamiento_prospecto WHERE id IN ({$p})");
        }
        if ($v !== 'NULL') {
            $db->execute("DELETE FROM reclutamiento_requisito WHERE vacante_id IN ({$v})");
            $db->execute("DELETE FROM reclutamiento_vacante_autorizacion WHERE vacante_id IN ({$v})");
            $db->execute("DELETE FROM reclutamiento_bitacora WHERE entidad_tipo = 'vacante' AND entidad_id IN ({$v})");
            $db->execute("DELETE FROM reclutamiento_vacante WHERE id IN ({$v})");
        }
    });
}

$db = new DatabaseReclutamiento();
$base = getenv('RECLUTAMIENTO_DB_NAME') ?: 'sparta_ddl_prueba';
if ($base !== 'sparta_ddl_prueba') throw new RuntimeException("Prueba bloqueada: base configurada {$base}.");

$vacantes = [];
$prospectos = [];
$postulaciones = [];
$vacanteRepo = new VacanteRepositorio($db);
$prospectoRepo = new ProspectoRepositorio($db);

try {
    $ubicacion = $db->one('SELECT id FROM reclutamiento_ubicacion WHERE activo = 1 ORDER BY id LIMIT 1');
    ok($ubicacion !== null, 'Existe una ubicación local activa.');
    $baseVacante = [
        'titulo' => MARCADOR_VACANTES,
        'departamento_id' => 1,
        'puesto_id' => 24,
        'ubicacion_id' => (int) $ubicacion['id'],
        'area_nombre' => 'Pruebas locales',
        'descripcion' => 'Vacante temporal para validación automática.',
        'requisitos_texto' => 'Texto informativo; la evaluación usa el perfil local.',
        'rango_salarial_texto' => 'Prueba',
        'numero_plazas' => 1,
        'motivo_solicitud' => 'Prueba integral',
        'prioridad' => 'normal',
    ];

    $vacanteA = $vacanteRepo->crearVacante($baseVacante, PERSONA_PRUEBA);
    $vacantes[] = $vacanteA;
    $estadoA = $db->one('SELECT v.estatus, a.dictamen, (SELECT COUNT(*) FROM reclutamiento_requisito r WHERE r.vacante_id = v.id AND r.activo = 1) AS requisitos FROM reclutamiento_vacante v INNER JOIN reclutamiento_vacante_autorizacion a ON a.vacante_id = v.id WHERE v.id = :id', ['id' => $vacanteA]);
    ok($estadoA !== null && $estadoA['estatus'] === 'pendiente_autorizacion' && $estadoA['dictamen'] === 'pendiente' && (int) $estadoA['requisitos'] === 3, 'Alta atómica crea solicitud, dictamen pendiente y tres criterios del perfil.');

    $datosProspecto = ['nombre' => MARCADOR_VACANTES, 'apellido_paterno' => 'Candidato', 'apellido_materno' => 'Local', 'telefono' => '5550000010', 'email' => 'prueba.vacantes@local.invalid', 'vacante_id' => $vacanteA];
    debeFallar(fn () => $prospectoRepo->crearProspecto($datosProspecto, null, PERSONA_PRUEBA), 'Prospecto bloqueado mientras la vacante está pendiente.');

    $vacanteRepo->dictaminarVacante($vacanteA, 'autorizada', 'Autorización de prueba.', PERSONA_PRUEBA);
    ok(($db->one('SELECT estatus FROM reclutamiento_vacante WHERE id = :id', ['id' => $vacanteA])['estatus'] ?? '') === 'autorizada', 'Autorización habilita la vacante.');
    debeFallar(fn () => $prospectoRepo->crearProspecto($datosProspecto, null, PERSONA_PRUEBA), 'Prospecto bloqueado mientras la vacante sólo está autorizada.');
    $db->execute("UPDATE reclutamiento_vacante SET estatus = 'activa' WHERE id = :id", ['id' => $vacanteA]);
    $prospectoA = $prospectoRepo->crearProspecto($datosProspecto, null, PERSONA_PRUEBA);
    $prospectos[] = $prospectoA;
    $postulacionA = (int) $db->one('SELECT id FROM reclutamiento_prospecto_vacante WHERE prospecto_id = :prospecto AND vacante_id = :vacante', ['prospecto' => $prospectoA, 'vacante' => $vacanteA])['id'];
    $postulaciones[] = $postulacionA;
    ok($postulacionA > 0, 'Prospecto aceptado sólo después de activar la vacante.');
    $db->execute("UPDATE reclutamiento_vacante SET estatus = 'publicada' WHERE id = :id", ['id' => $vacanteA]);
    $datosPublicado = $datosProspecto;
    $datosPublicado['email'] = 'prueba.vacantes.publicada@local.invalid';
    $prospectoPublicado = $prospectoRepo->crearProspecto($datosPublicado, null, PERSONA_PRUEBA);
    $prospectos[] = $prospectoPublicado;
    $postulacionPublicada = (int) $db->one('SELECT id FROM reclutamiento_prospecto_vacante WHERE prospecto_id = :prospecto AND vacante_id = :vacante', ['prospecto' => $prospectoPublicado, 'vacante' => $vacanteA])['id'];
    $postulaciones[] = $postulacionPublicada;
    ok($postulacionPublicada > 0, 'Prospecto aceptado cuando la vacante está publicada.');
    debeFallar(fn () => $vacanteRepo->dictaminarVacante($vacanteA, 'autorizada', '', PERSONA_PRUEBA), 'Segundo dictamen bloqueado.');
    debeFallar(fn () => $vacanteRepo->actualizarVacantePendiente($vacanteA, $baseVacante, PERSONA_PRUEBA), 'Edición bloqueada después del dictamen.');

    $vacanteB = $vacanteRepo->crearVacante(array_replace($baseVacante, ['titulo' => MARCADOR_VACANTES . '_RECHAZADA']), PERSONA_PRUEBA);
    $vacantes[] = $vacanteB;
    $vacanteRepo->dictaminarVacante($vacanteB, 'rechazada', 'Rechazo controlado de prueba.', PERSONA_PRUEBA);
    $datosRechazado = $datosProspecto;
    $datosRechazado['vacante_id'] = $vacanteB;
    $datosRechazado['email'] = 'prueba.vacantes.rechazada@local.invalid';
    debeFallar(fn () => $prospectoRepo->crearProspecto($datosRechazado, null, PERSONA_PRUEBA), 'Prospecto bloqueado para vacante cancelada.');
    debeFallar(fn () => (new Reclutamiento())->publicarVacanteFacebook($vacanteB, 'Contenido que no debe enviarse.', null, PERSONA_PRUEBA), 'Publicación directa bloqueada antes de llamar al servicio externo.');

    $trazas = (int) ($db->one("SELECT COUNT(*) AS total FROM reclutamiento_bitacora WHERE entidad_tipo = 'vacante' AND entidad_id IN (:a, :b)", ['a' => $vacanteA, 'b' => $vacanteB])['total'] ?? 0);
    ok($trazas >= 4, 'Bitácora conserva solicitud y ambos dictámenes.');
    echo "\nPRUEBA DE VACANTES APROBADA. Se limpiarán los datos locales.\n";
} finally {
    limpiar($db, $prospectos, $postulaciones, $vacantes);
    echo "Limpieza local finalizada.\n";
}
