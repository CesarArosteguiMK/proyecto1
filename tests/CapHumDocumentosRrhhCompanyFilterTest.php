<?php
declare(strict_types=1);

$view = (string) file_get_contents(__DIR__ . '/../backend/views/caphum_documentos_rrhh.php');

$requirements = [
    'id="docsRrhhEmpresa"' => 'Falta el selector de empresa.',
    '<option value="maxikash">Maxikash</option>' => 'Falta la opcion Maxikash.',
    '<option value="furia_moto">Furia Moto</option>' => 'Falta la opcion Furia Moto.',
    '<span>Filtrar por empresa</span>' => 'El filtro de empresa no tiene una etiqueta visible.',
    'docs-rrhh-company-filter-box' => 'El filtro de empresa no esta destacado visualmente.',
    "String(col.empresa_clave || '') === empresa" => 'La tabla no filtra por empresa_clave.',
    'function renderResumenEmpresa()' => 'Las metricas no se recalculan por empresa.',
    "els.empresa.addEventListener('change'" => 'El selector no reacciona al cambio.',
    'docs-rrhh-company-badge--${empresaClase}' => 'Las filas no identifican visualmente la empresa.',
];

foreach ($requirements as $needle => $message) {
    if (strpos($view, $needle) === false) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

echo "CapHumDocumentosRrhhCompanyFilterTest OK\n";
