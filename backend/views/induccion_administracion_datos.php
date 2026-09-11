<?php
$videos = is_array($induccionAdminVideos['videos'] ?? null) ? $induccionAdminVideos['videos'] : (is_array($induccionAdminVideos ?? null) ? $induccionAdminVideos : []);
$questions = is_array($induccionAdminQuestions['sections'] ?? null) ? $induccionAdminQuestions['sections'] : [];
$config = is_array($induccionAdminConfig ?? null) ? $induccionAdminConfig : [];
$questionCount = array_sum(array_map(static fn(array $section): int => count((array) ($section['reactivos'] ?? [])), $questions));
?>
<section class="induccion-dynamic-card">
    <div class="induccion-dynamic-heading"><h2>Gestión de datos</h2></div>
    <div class="induccion-management-grid"><div><span>Videos</span><strong><?= count($videos) ?></strong></div><div><span>Preguntas</span><strong><?= $questionCount ?></strong></div><div><span>Contactos</span><strong><?= count((array) ($config['directorio'] ?? [])) ?></strong></div><div><span>Documentos</span><strong><?= count((array) ($config['documentacion'] ?? [])) ?></strong></div></div>
</section>
