<?php

declare(strict_types=1);

/**
 * Prueba integral y reversible del flujo de Prospectos.
 *
 * Ejecutar solamente contra la base local configurada en RECLUTAMIENTO_DB_NAME.
 * No invoca Gemini ni servicios externos; la respuesta del CV es simulada.
 */

require_once __DIR__ . '/../backend/core/EnvLoader.php';
require_once __DIR__ . '/../backend/core/DatabaseReclutamiento.php';
require_once __DIR__ . '/../backend/models/reclutamiento/ProspectoRepositorio.php';

use Core\DatabaseReclutamiento;
use Models\ReclutamientoData\ProspectoRepositorio;

const PRUEBA_PERSONA_GESTOR = 990001;
const PRUEBA_PERSONA_LIDER = 990002;
const PRUEBA_MARCADOR = 'PRUEBA_INTEGRAL_RECLUTAMIENTO_20260817';

function verificar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
    echo "OK  {$mensaje}\n";
}

function limpiarPrueba(DatabaseReclutamiento $db, array $prospectos, array $postulaciones, array $archivos): void
{
    if (!$prospectos && !$postulaciones && !$archivos) {
        return;
    }

    $en = static function (array $ids): string {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        return implode(', ', $ids) ?: 'NULL';
    };

    $pvEn = $en($postulaciones);
    $archivoEn = $en($archivos);
    $prospectoEn = $en($prospectos);

    $db->transaction(function () use ($db, $pvEn, $archivoEn, $prospectoEn): void {
        if ($pvEn !== 'NULL') {
            $db->execute("DELETE c FROM reclutamiento_evaluacion_criterio c INNER JOIN reclutamiento_evaluacion_ia e ON e.id = c.evaluacion_ia_id WHERE e.prospecto_vacante_id IN ({$pvEn})");
            $db->execute("DELETE FROM reclutamiento_evaluacion_ia WHERE prospecto_vacante_id IN ({$pvEn})");
            $db->execute("DELETE d FROM reclutamiento_decision_lider d INNER JOIN reclutamiento_asignacion_lider a ON a.id = d.asignacion_lider_id WHERE a.prospecto_vacante_id IN ({$pvEn})");
            $db->execute("DELETE FROM reclutamiento_descarte WHERE prospecto_vacante_id IN ({$pvEn})");
            $db->execute("DELETE FROM reclutamiento_asignacion_lider WHERE prospecto_vacante_id IN ({$pvEn})");
            $db->execute("DELETE FROM reclutamiento_bitacora WHERE entidad_tipo = 'prospecto_vacante' AND entidad_id IN ({$pvEn})");
        }
        if ($archivoEn !== 'NULL') {
            $db->execute("DELETE FROM reclutamiento_extraccion_cv WHERE archivo_id IN ({$archivoEn})");
        }
        if ($prospectoEn !== 'NULL') {
            $db->execute("DELETE FROM reclutamiento_bitacora WHERE entidad_tipo = 'prospecto' AND entidad_id IN ({$prospectoEn})");
            $db->execute("DELETE FROM reclutamiento_archivo WHERE prospecto_id IN ({$prospectoEn})");
            $db->execute("DELETE FROM reclutamiento_prospecto_vacante WHERE prospecto_id IN ({$prospectoEn})");
            $db->execute("DELETE FROM reclutamiento_prospecto WHERE id IN ({$prospectoEn})");
        }
    });
}

$db = new DatabaseReclutamiento();
$base = getenv('RECLUTAMIENTO_DB_NAME') ?: 'sparta_ddl_prueba';
if ($base !== 'sparta_ddl_prueba') {
    throw new RuntimeException("La prueba fue bloqueada: la base configurada es '{$base}', no sparta_ddl_prueba.");
}

$repositorio = new ProspectoRepositorio($db);
$prospectos = [];
$postulaciones = [];
$archivos = [];

try {
    $vacante = $db->one("SELECT id FROM reclutamiento_vacante WHERE estatus = 'activa' ORDER BY id LIMIT 1");
    verificar($vacante !== null, 'Existe una vacante activa local para la prueba.');
    $vacanteId = (int) $vacante['id'];

    $datosA = [
        'nombre' => PRUEBA_MARCADOR,
        'apellido_paterno' => 'Entrevista',
        'apellido_materno' => 'A',
        'telefono' => '5550000001',
        'email' => 'prueba.a.20260817@local.invalid',
        'vacante_id' => $vacanteId,
    ];
    $prospectoA = $repositorio->crearProspecto($datosA, null, PRUEBA_PERSONA_GESTOR);
    $prospectos[] = $prospectoA;
    $postulacionA = (int) $db->one('SELECT id FROM reclutamiento_prospecto_vacante WHERE prospecto_id = :id AND vacante_id = :vacante', ['id' => $prospectoA, 'vacante' => $vacanteId])['id'];
    $postulaciones[] = $postulacionA;
    verificar($postulacionA > 0, 'Alta de prospecto y postulación local.');

    $archivoA = $repositorio->registrarCv($prospectoA, [
        'nombre' => 'cv-prueba-integral.pdf',
        'mime' => 'application/pdf',
        'tamano' => 128,
        'ruta' => 'reclutamiento/pruebas/cv-prueba-integral.pdf',
        'hash' => hash('sha256', PRUEBA_MARCADOR),
    ], PRUEBA_PERSONA_GESTOR);
    $archivos[] = $archivoA;
    $extraccionA = $repositorio->encolarAnalisisCv($postulacionA, $archivoA, PRUEBA_PERSONA_GESTOR);
    $trabajo = $repositorio->tomarAnalisisCvPendiente();
    verificar($trabajo !== null && (int) $trabajo['extraccion_id'] === $extraccionA, 'Cola de CV toma el trabajo pendiente de forma atómica.');

    $repositorio->finalizarAnalisisCvPendiente($extraccionA, $postulacionA, $archivoA, [
        'porcentaje_general' => 82.5,
        'resumen' => 'Resultado simulado de prueba integral; no contiene CV real.',
        'fortalezas' => ['Comunicación', 'Seguimiento'],
        'brechas' => ['Validar experiencia específica'],
        'recomendacion' => 'entrevista',
        'preguntas_entrevista' => ['Describe una situación en la que diste seguimiento a un caso complejo.'],
        'criterios' => [],
    ], 'prueba-local-sin-gemini');
    $detalleA = $repositorio->detalleCv($postulacionA);
    verificar(($detalleA['analisis_estado'] ?? '') === 'completado' && (float) ($detalleA['porcentaje_general'] ?? 0) === 82.5, 'Resultado de IA simulado y evaluación disponibles en el detalle.');
    verificar(count($detalleA['preguntas_entrevista'] ?? []) === 1, 'Preguntas sugeridas para entrevista disponibles.');

    verificar($repositorio->asignarProspectosALider([$postulacionA], PRUEBA_PERSONA_LIDER, PRUEBA_PERSONA_GESTOR) === 1, 'Asignación masiva a líder.');
    verificar($repositorio->estaAsignadoALider($postulacionA, PRUEBA_PERSONA_LIDER), 'Autorización del líder asignado.');
    verificar(!$repositorio->estaAsignadoALider($postulacionA, PRUEBA_PERSONA_LIDER + 1), 'Bloqueo de líder no asignado.');
    $repositorio->registrarRevisionLider($postulacionA, PRUEBA_PERSONA_LIDER);
    $repositorio->registrarDecisionLider($postulacionA, 'entrevista', 'Avanzar a entrevista de prueba.', PRUEBA_PERSONA_LIDER);
    verificar(($db->one('SELECT etapa FROM reclutamiento_prospecto_vacante WHERE id = :id', ['id' => $postulacionA])['etapa'] ?? '') === 'entrevista', 'Revisión y decisión del líder avanzan a entrevista.');

    $datosB = $datosA;
    $datosB['apellido_materno'] = 'B';
    $datosB['telefono'] = '5550000002';
    $datosB['email'] = 'prueba.b.20260817@local.invalid';
    $prospectoB = $repositorio->crearProspecto($datosB, null, PRUEBA_PERSONA_GESTOR);
    $prospectos[] = $prospectoB;
    $postulacionB = (int) $db->one('SELECT id FROM reclutamiento_prospecto_vacante WHERE prospecto_id = :id AND vacante_id = :vacante', ['id' => $prospectoB, 'vacante' => $vacanteId])['id'];
    $postulaciones[] = $postulacionB;
    $repositorio->asignarProspectosALider([$postulacionB], PRUEBA_PERSONA_LIDER, PRUEBA_PERSONA_GESTOR);
    $repositorio->registrarRevisionLider($postulacionB, PRUEBA_PERSONA_LIDER);
    $repositorio->descartarProspecto($postulacionB, 'Descarte controlado de prueba integral.', 'lider', PRUEBA_PERSONA_LIDER);
    $descarteB = $db->one("SELECT pv.etapa, a.estatus, d.motivo FROM reclutamiento_prospecto_vacante pv INNER JOIN reclutamiento_asignacion_lider a ON a.prospecto_vacante_id = pv.id INNER JOIN reclutamiento_descarte d ON d.prospecto_vacante_id = pv.id WHERE pv.id = :id", ['id' => $postulacionB]);
    verificar($descarteB !== null && $descarteB['etapa'] === 'descartado' && $descarteB['estatus'] === 'respondida', 'Descarte de líder cierra asignación y conserva motivo.');

    $trazas = (int) ($db->one("SELECT COUNT(*) AS total FROM reclutamiento_bitacora WHERE entidad_tipo = 'prospecto_vacante' AND entidad_id IN (:a, :b)", ['a' => $postulacionA, 'b' => $postulacionB])['total'] ?? 0);
    verificar($trazas >= 7, 'Bitácora registra los eventos críticos del flujo.');
    echo "\nPRUEBA INTEGRAL APROBADA. Se limpiarán los datos creados.\n";
} finally {
    limpiarPrueba($db, $prospectos, $postulaciones, $archivos);
    echo "Limpieza local finalizada.\n";
}
