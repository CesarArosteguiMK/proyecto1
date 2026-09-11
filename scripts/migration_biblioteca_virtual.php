<?php
require_once __DIR__ . '/../backend/core/EnvLoader.php';
require_once __DIR__ . '/../backend/core/DatabaseBiblioteca.php';

$sql = file_get_contents(__DIR__ . '/migration_biblioteca_virtual.sql');
if ($sql === false) throw new RuntimeException('No se pudo leer la migracion.');
$db = new \Core\DatabaseBiblioteca();
foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql))) as $statement) {
    if (str_starts_with($statement, '--')) {
        $statement = preg_replace('/^--[^\r\n]*(?:\r?\n)?/', '', $statement);
    }
    if (trim($statement) !== '') $db->execute($statement);
}

// Evolución no circular: la versión vigente se enlaza después de existir ambas tablas.
$fkVigente = $db->queryOne("SELECT constraint_name FROM information_schema.referential_constraints WHERE constraint_schema=DATABASE() AND constraint_name='fk_bv_documento_version_vigente' LIMIT 1");
if (!$fkVigente) {
    $db->execute('ALTER TABLE biblioteca_documento ADD KEY idx_bv_documento_version_vigente (id_version_vigente), ADD CONSTRAINT fk_bv_documento_version_vigente FOREIGN KEY (id_version_vigente) REFERENCES biblioteca_documento_version(id) ON DELETE SET NULL');
}
$db->execute('ALTER TABLE biblioteca_tipo_documento ADD UNIQUE INDEX IF NOT EXISTS uq_bv_tipo_codigo (codigo)');

// Asigna código a documentos existentes que aún no lo tenían, sin modificar códigos capturados manualmente.
$documentos = $db->queryAll("SELECT d.id, d.codigo_documento, a.codigo codigo_area, t.codigo codigo_tipo
    FROM biblioteca_documento d
    INNER JOIN biblioteca_area a ON a.id=d.id_area
    INNER JOIN biblioteca_tipo_documento t ON t.id=d.id_tipo_documento
    ORDER BY d.id");
$consecutivos = [];
// Primero reserva los consecutivos ya ocupados, incluidos los códigos que RH haya ajustado manualmente.
foreach ($documentos as $documento) {
    $codigo = trim((string)($documento['codigo_documento'] ?? ''));
    if ($codigo === '' || !preg_match('/^(.+)-(\d+)$/', $codigo, $coincide)) continue;
    $prefijo = $coincide[1];
    $consecutivos[$prefijo] = max($consecutivos[$prefijo] ?? 0, (int)$coincide[2]);
}
foreach ($documentos as $documento) {
    $prefijo = trim((string)($documento['codigo_area'] ?? '')) . '-' . trim((string)($documento['codigo_tipo'] ?? ''));
    if ($prefijo === '-') continue;
    if (trim((string)($documento['codigo_documento'] ?? '')) !== '') continue;
    $consecutivos[$prefijo] = ($consecutivos[$prefijo] ?? 0) + 1;
    $db->execute('UPDATE biblioteca_documento SET codigo_documento=:codigo WHERE id=:id', [
        'codigo' => $prefijo . '-' . str_pad((string)$consecutivos[$prefijo], 3, '0', STR_PAD_LEFT),
        'id' => (int)$documento['id'],
    ]);
}
echo "Migracion Biblioteca Virtual aplicada correctamente.\n";
