<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/EnvLoader.php';
require_once __DIR__ . '/../backend/core/DatabaseReclutamiento.php';
require_once __DIR__ . '/../backend/models/reclutamiento/AccesoConsulta.php';
require_once __DIR__ . '/../backend/models/reclutamiento/TableroConsulta.php';
require_once __DIR__ . '/../backend/models/reclutamiento/PruebaMasiva.php';
require_once __DIR__ . '/../backend/models/reclutamiento/VacanteRepositorio.php';
require_once __DIR__ . '/../backend/models/reclutamiento/ProspectoRepositorio.php';
require_once __DIR__ . '/../backend/models/Reclutamiento.php';
require_once __DIR__ . '/../backend/services/GeminiClient.php';
require_once __DIR__ . '/../backend/services/ReclutamientoCvAnalyzer.php';

$dao = new \Models\Reclutamiento();
$trabajo = $dao->tomarAnalisisCvPendiente();
if (!$trabajo) {
    fwrite(STDOUT, "Sin análisis de CV pendientes.\n");
    exit(0);
}
try {
    $requisitos = $dao->requisitosVacante((int) $trabajo['vacante_id']);
    if (!$requisitos) throw new RuntimeException('La vacante no tiene criterios de evaluación configurados.');
    $resultado = (new \Services\ReclutamientoCvAnalyzer())->analizar((string) $trabajo['ruta_storage'], (string) $trabajo['mime_type'], $requisitos);
    if (empty($resultado['success'])) throw new RuntimeException((string) ($resultado['mensaje'] ?? 'Gemini no pudo analizar el CV.'));
    $id = $dao->finalizarAnalisisCvPendiente((int) $trabajo['extraccion_id'], (int) $trabajo['prospecto_vacante_id'], (int) $trabajo['archivo_id'], (array) $resultado['analisis'], (string) $resultado['modelo']);
    fwrite(STDOUT, "Análisis completado: evaluación {$id}.\n");
} catch (Throwable $error) {
    $dao->fallarAnalisisCvPendiente((int) $trabajo['extraccion_id'], $error->getMessage());
    fwrite(STDERR, "Análisis fallido: {$error->getMessage()}\n");
    exit(1);
}
