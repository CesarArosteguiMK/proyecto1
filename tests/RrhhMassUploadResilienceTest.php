<?php

$controller = file_get_contents(dirname(__DIR__) . '/backend/controllers/CapHum.php');
$documentos = file_get_contents(dirname(__DIR__) . '/backend/views/caphum_documentos_rrhh.php');
$gestion = file_get_contents(dirname(__DIR__) . '/backend/views/all_gestores.php');

if ($controller === false || $documentos === false || $gestion === false) {
    fwrite(STDERR, "No se pudieron leer los archivos de importacion RR.HH.\n");
    exit(1);
}

foreach (['UPLOAD_ERR_PARTIAL', 'UPLOAD_ERR_NO_TMP_DIR', 'UPLOAD_ERR_CANT_WRITE', 'upload_temporal_servidor', 'upload_archivos_rechazados'] as $token) {
    if (strpos($controller, $token) === false) {
        fwrite(STDERR, "Falta diagnosticar el error de carga {$token}.\n");
        exit(1);
    }
}

foreach ([$documentos, $gestion] as $vista) {
    foreach (['upload_temporal_servidor', 'upload_parcial', 'sin_archivos_validos', 'batches.splice(i, 1', 'AlinearBatchesConAnalisis'] as $token) {
        if (strpos($vista, $token) === false) {
            fwrite(STDERR, "La interfaz no conserva la recuperacion masiva: {$token}.\n");
            exit(1);
        }
    }
}

if (strpos($documentos, 'IMPORT_MAX_FILES_PER_REQUEST = 3') === false
    || strpos($gestion, 'RRHH_IMPORT_DOCS_MAX_FILES = 3') === false) {
    fwrite(STDERR, "Las cargas deben salir en lotes pequenos.\n");
    exit(1);
}

echo "RrhhMassUploadResilienceTest OK\n";
