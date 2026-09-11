<?php

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/backend/controllers/CapHum.php');

if ($controller === false) {
    fwrite(STDERR, "No se pudo leer el controlador de Capital Humano.\n");
    exit(1);
}

$required = [
    'function pausarRecargasDocumentacionCandidato()',
    'docModalFetchAbortController.abort()',
    'if (docModalRequestsPaused)',
    'err.name === "AbortError"',
    'credentials: "same-origin"',
    'errJson.retryable = pareceHtml || r.status >= 500;',
    'data-doc-loading-placeholder=\\"1\\"',
    'function confirmarFirmaContratoCandidato(idCandidato)',
    'pausarRecargasDocumentacionCandidato();',
    'function reanudarRecargasDocumentacionCandidato()',
];

foreach ($required as $needle) {
    if (strpos($controller, $needle) === false) {
        fwrite(STDERR, "Falta la proteccion de concurrencia de firma: {$needle}.\n");
        exit(1);
    }
}

$confirmStart = strpos($controller, 'function confirmarFirmaContratoCandidato(idCandidato)');
$confirmEnd = $confirmStart === false ? false : strpos($controller, '</script>', $confirmStart);
$confirmBlock = ($confirmStart === false || $confirmEnd === false)
    ? ''
    : substr($controller, $confirmStart, $confirmEnd - $confirmStart);

if ($confirmBlock === ''
    || strpos($confirmBlock, 'pausarRecargasDocumentacionCandidato();') === false
    || strpos($confirmBlock, 'reanudarRecargasDocumentacionCandidato();') === false) {
    fwrite(STDERR, "Confirmar firma no pausa o no restaura las recargas del expediente.\n");
    exit(1);
}

echo "CapHumCandidateSignatureConcurrencyTest OK\n";
