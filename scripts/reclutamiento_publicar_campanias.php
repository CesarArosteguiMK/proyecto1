<?php

declare(strict_types=1);

/*
 * Publica únicamente piezas Facebook en estado programada cuya fecha ya llegó.
 * Debe ejecutarse desde una tarea programada del servidor; no se invoca por HTTP.
 */
require_once __DIR__ . '/../backend/core/EnvLoader.php';
require_once __DIR__ . '/../backend/core/DatabaseReclutamiento.php';
require_once __DIR__ . '/../backend/models/reclutamiento/AccesoConsulta.php';
require_once __DIR__ . '/../backend/models/reclutamiento/TableroConsulta.php';
require_once __DIR__ . '/../backend/models/reclutamiento/PruebaMasiva.php';
require_once __DIR__ . '/../backend/models/reclutamiento/VacanteRepositorio.php';
require_once __DIR__ . '/../backend/models/reclutamiento/ProspectoRepositorio.php';
require_once __DIR__ . '/../backend/models/reclutamiento/ConversacionRepositorio.php';
require_once __DIR__ . '/../backend/models/reclutamiento/CampaniaRepositorio.php';
require_once __DIR__ . '/../backend/models/reclutamiento/RolRepositorio.php';
require_once __DIR__ . '/../backend/models/ConectFacebook.php';
require_once __DIR__ . '/../backend/services/ConectFacebookCloudApi.php';
require_once __DIR__ . '/../backend/models/Reclutamiento.php';

try {
    $resultado = (new \Models\Reclutamiento())->publicarCampaniasFacebookProgramadas();
    fwrite(STDOUT, sprintf("Campañas: %d | Publicaciones: %d | Errores: %d\n", $resultado['campanias'], $resultado['publicadas'], $resultado['errores']));
} catch (Throwable $error) {
    fwrite(STDERR, 'No se pudieron publicar las campañas: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
