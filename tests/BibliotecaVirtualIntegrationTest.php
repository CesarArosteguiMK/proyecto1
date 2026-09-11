<?php

require_once __DIR__ . '/../backend/core/EnvLoader.php';
require_once __DIR__ . '/../backend/core/Model.php';
require_once __DIR__ . '/../backend/core/DatabaseBiblioteca.php';
require_once __DIR__ . '/../backend/core/SecureUpload.php';
require_once __DIR__ . '/../backend/models/BibliotecaVirtual.php';

use Core\DatabaseBiblioteca;
use Core\SecureUpload;
use Models\BibliotecaVirtual;

function expectBiblioteca(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$db = new DatabaseBiblioteca();
$id = 0;
$idTipoPrueba = 0;
$idLogPrueba = 0;
try {
    BibliotecaVirtual::registrarLogModulo('prueba_integracion', 'Registro temporal de prueba.', 1);
    $logPrueba = $db->queryOne("SELECT id FROM biblioteca_modulo_log WHERE evento='prueba_integracion' ORDER BY id DESC LIMIT 1");
    $idLogPrueba = (int)($logPrueba['id'] ?? 0);
    expectBiblioteca($idLogPrueba > 0, 'No se registró el log transversal del módulo.');

    $claveTipoPrueba = 'TX';
    $tipoCreado = BibliotecaVirtual::guardarTipoDocumento(['nombre' => 'Tipo temporal ' . $claveTipoPrueba, 'codigo' => $claveTipoPrueba, 'activo' => '1']);
    expectBiblioteca($tipoCreado['success'] ?? false, 'No se pudo crear el tipo de documento de prueba.');
    $idTipoPrueba = (int)$tipoCreado['datos']['id'];
    $tipoEditado = BibliotecaVirtual::guardarTipoDocumento(['id' => $idTipoPrueba, 'nombre' => 'Tipo temporal editado ' . $claveTipoPrueba, 'codigo' => $claveTipoPrueba, 'activo' => '0']);
    expectBiblioteca($tipoEditado['success'] ?? false, 'No se pudo editar el tipo de documento de prueba.');
    $tiposGestion = BibliotecaVirtual::tiposDocumento();
    $tipoValidado = array_values(array_filter($tiposGestion['datos'] ?? [], static fn(array $tipo): bool => (int)$tipo['id'] === $idTipoPrueba));
    expectBiblioteca(isset($tipoValidado[0]) && (int)$tipoValidado[0]['activo'] === 0, 'No se guardó el estado del tipo de documento.');

    $catalogos = BibliotecaVirtual::catalogos();
    expectBiblioteca($catalogos['success'] ?? false, 'No se cargaron los catálogos.');
    $categoria = (int)$catalogos['datos']['categorias'][0]['id'];
    $area = (int)$catalogos['datos']['areas'][0]['id'];
    $tipo = (int)$catalogos['datos']['tipos'][0]['id'];

    $creado = BibliotecaVirtual::guardar([
        'titulo' => 'Prueba automatizada Biblioteca ' . date('YmdHis'),
        'descripcion' => 'Registro temporal de integración.',
        'id_categoria' => $categoria,
        'id_area' => $area,
        'id_tipo_documento' => $tipo,
        'fecha_vigencia_desde' => date('Y-m-d'),
        'fecha_vigencia_hasta' => date('Y-m-d', strtotime('+30 days')),
    ], 1);
    expectBiblioteca($creado['success'] ?? false, 'No se creó el borrador.');
    $id = (int)$creado['datos']['id'];
    $codigo = $db->queryOne('SELECT codigo_documento FROM biblioteca_documento WHERE id=:id', ['id' => $id]);
    expectBiblioteca((bool)preg_match('/^[A-Z]+-[A-Z]+-\d{3,}$/', (string)($codigo['codigo_documento'] ?? '')), 'No se generó el código institucional.');

    $mime = SecureUpload::getMimeType(__DIR__ . '/fixtures/biblioteca-prueba.pdf');
    expectBiblioteca($mime === 'application/pdf', 'El fixture PDF no pasó la validación MIME.');
    $version = BibliotecaVirtual::registrarVersion($id, [
        'nombre' => 'biblioteca-prueba.pdf', 'ruta' => 'prueba-' . $id . '.pdf',
        'mime' => $mime, 'tamano' => filesize(__DIR__ . '/fixtures/biblioteca-prueba.pdf'),
        'hash' => hash_file('sha256', __DIR__ . '/fixtures/biblioteca-prueba.pdf'),
    ], 'Prueba de carga inicial', 1);
    expectBiblioteca($version['success'] ?? false, 'No se registró la versión.');

    foreach (['enviar_revision', 'aprobar', 'publicar'] as $accion) {
        $resultado = BibliotecaVirtual::cambiarEstado($id, $accion, 1);
        expectBiblioteca($resultado['success'] ?? false, 'Falló el cambio de estado: ' . $accion);
    }

    $detalle = BibliotecaVirtual::detalle($id, true);
    expectBiblioteca(($detalle['datos']['documento']['estado'] ?? '') === 'publicado', 'El documento no quedó publicado.');
    expectBiblioteca((int)($detalle['datos']['documento']['id_version_vigente'] ?? 0) === (int)$version['datos']['id_version'], 'La versión vigente no coincide.');
    expectBiblioteca(count($detalle['datos']['bitacora'] ?? []) >= 5, 'La bitácora no contiene todos los eventos.');

    $visibles = BibliotecaVirtual::listar([], true);
    $ids = array_map(static fn(array $row): int => (int)$row['id'], $visibles['datos'] ?? []);
    expectBiblioteca(in_array($id, $ids, true), 'El documento publicado vigente no aparece en consulta: ' . json_encode($visibles['datos'] ?? []));

    expectBiblioteca(BibliotecaVirtual::registrarVisita($id, (int)$version['datos']['id_version'], 77), 'No se registró la primera visita.');
    expectBiblioteca(!BibliotecaVirtual::registrarVisita($id, (int)$version['datos']['id_version'], 77), 'Se duplicó una visita dentro de cinco minutos.');
    $visitas = $db->queryOne('SELECT COUNT(*) total FROM biblioteca_documento_visita WHERE id_documento=:id AND id_usuario=77', ['id' => $id]);
    expectBiblioteca((int)$visitas['total'] === 1, 'La regla de cinco minutos no se aplicó.');

    $fechaInvalida = BibliotecaVirtual::guardar([
        'titulo' => 'Vigencia inválida', 'descripcion' => '', 'id_categoria' => $categoria,
        'id_area' => $area, 'id_tipo_documento' => $tipo,
        'fecha_vigencia_desde' => date('Y-m-d', strtotime('-4 days')),
        'fecha_vigencia_hasta' => date('Y-m-d', strtotime('+10 days')),
    ], 1);
    expectBiblioteca(empty($fechaInvalida['success']), 'Se aceptó una fecha inicial anterior al límite.');

    $reemplazo = BibliotecaVirtual::cambiarEstado($id, 'preparar_reemplazo', 1);
    expectBiblioteca($reemplazo['success'] ?? false, 'No se pudo preparar el reemplazo.');
    $versionDos = BibliotecaVirtual::registrarVersion($id, [
        'nombre' => 'biblioteca-prueba-v2.pdf', 'ruta' => 'prueba-v2-' . $id . '.pdf',
        'mime' => $mime, 'tamano' => filesize(__DIR__ . '/fixtures/biblioteca-prueba.pdf'),
        'hash' => hash_file('sha256', __DIR__ . '/fixtures/biblioteca-prueba.pdf'),
    ], 'Actualización de prueba', 1);
    expectBiblioteca($versionDos['success'] ?? false, 'No se registró la versión de reemplazo.');
    foreach (['enviar_revision', 'aprobar', 'publicar'] as $accion) {
        $resultado = BibliotecaVirtual::cambiarEstado($id, $accion, 1);
        expectBiblioteca($resultado['success'] ?? false, 'Falló el reemplazo en: ' . $accion);
    }
    $reemplazado = BibliotecaVirtual::detalle($id, false);
    $estados = array_column($reemplazado['datos']['versiones'] ?? [], 'estado', 'numero_version');
    expectBiblioteca(($estados[1] ?? '') === 'historico' && ($estados[2] ?? '') === 'publicado', 'No se conservó correctamente el histórico de versiones: ' . json_encode($estados));

    echo "OK: ciclo de Biblioteca Virtual validado (crear, publicar, consultar, bitácora y reemplazar conservando histórico).\n";
} finally {
    if ($idLogPrueba > 0) $db->execute('DELETE FROM biblioteca_modulo_log WHERE id=:id', ['id' => $idLogPrueba]);
    if ($idTipoPrueba > 0) $db->execute('DELETE FROM biblioteca_tipo_documento WHERE id=:id', ['id' => $idTipoPrueba]);
    if ($id > 0) {
        $db->execute('DELETE FROM biblioteca_documento_visita WHERE id_documento=:id', ['id' => $id]);
        $db->execute('DELETE FROM biblioteca_bitacora WHERE id_documento=:id', ['id' => $id]);
        $db->execute('DELETE FROM biblioteca_documento_version WHERE id_documento=:id', ['id' => $id]);
        $db->execute('DELETE FROM biblioteca_documento WHERE id=:id', ['id' => $id]);
    }
}
