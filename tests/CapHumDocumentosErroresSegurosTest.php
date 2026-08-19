<?php

declare(strict_types=1);

require_once __DIR__ . '/../backend/core/Controller.php';
require_once __DIR__ . '/../backend/controllers/CapHum.php';

use Controllers\CapHum;

function asegurar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function bloqueMetodo(string $contenido, string $inicio, string $fin): string
{
    $posicionInicio = strpos($contenido, $inicio);
    $posicionFin = strpos($contenido, $fin, $posicionInicio);

    asegurar($posicionInicio !== false && $posicionFin !== false, "No se encontró el bloque {$inicio}.");

    return substr($contenido, $posicionInicio, $posicionFin - $posicionInicio);
}

$archivo = __DIR__ . '/../backend/controllers/CapHum.php';
$contenido = (string) file_get_contents($archivo);

asegurar(strpos($contenido, 'private static function respuestaErrorDocumentalSeguro') !== false, 'Falta el helper de error documental seguro.');

$metodos = [
    bloqueMetodo($contenido, 'public function getResumenDocumentosColaborador()', 'private static function personaDocumentosColaboradorSesion()'),
    bloqueMetodo($contenido, 'public function analizarMisDocumentos()', 'public function importarMisDocumentos()'),
    bloqueMetodo($contenido, 'public function importarMisDocumentos()', 'public function documentosRrhh()'),
];

foreach ($metodos as $metodo) {
    asegurar(strpos($metodo, 'respuestaErrorDocumentalSeguro(') !== false, 'El endpoint documental debe usar la respuesta segura.');
    asegurar(strpos($metodo, "'mensaje' => 'Error al") === false, 'El endpoint documental no debe construir un mensaje técnico para el cliente.');
}

foreach ([
    'resumen_documental_no_disponible',
    'analisis_documental_no_disponible',
    'importacion_documental_no_disponible',
] as $codigo) {
    asegurar(strpos($contenido, "'{$codigo}'") !== false, "Falta el código de error {$codigo}.");
}

$reflexion = new ReflectionMethod(CapHum::class, 'respuestaErrorDocumentalSeguro');
$reflexion->setAccessible(true);
$respuesta = $reflexion->invoke(null, 'prueba_documental', 'Mensaje seguro.', new RuntimeException('detalle-interno-no-publico'));

asegurar($respuesta['success'] === false, 'La respuesta de error debe indicar failure.');
asegurar($respuesta['mensaje'] === 'Mensaje seguro.', 'La respuesta debe conservar el mensaje funcional.');
asegurar($respuesta['codigo'] === 'prueba_documental', 'La respuesta debe conservar el código funcional.');
asegurar(isset($respuesta['request_id']) && $respuesta['request_id'] !== '', 'La respuesta debe contener un identificador de seguimiento.');
asegurar(strpos(json_encode($respuesta), 'detalle-interno-no-publico') === false, 'La respuesta no debe filtrar el detalle técnico.');

echo "CapHumDocumentosErroresSegurosTest: OK\n";
