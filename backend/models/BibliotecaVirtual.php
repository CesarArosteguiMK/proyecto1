<?php

namespace Models;

use Core\DatabaseBiblioteca;
use Core\Model;

class BibliotecaVirtual extends Model
{
    public const MODULO_CONSULTAR = 2100;
    public const MODULO_ADMINISTRAR = 2101;
    public const MODULO_APROBAR = 2102;
    public const MODULO_PUBLICAR = 2103;
    public const MODULO_AUDITAR = 2104;

    private static function db(): DatabaseBiblioteca { return new DatabaseBiblioteca(); }

    public static function catalogos(): array
    {
        $db = self::db();
        return self::resultado(true, null, [
            'categorias' => $db->queryAll('SELECT id, nombre FROM biblioteca_categoria WHERE activo=1 ORDER BY nombre'),
            'areas' => $db->queryAll('SELECT id, nombre, codigo FROM biblioteca_area WHERE activo=1 ORDER BY nombre'),
            'tipos' => $db->queryAll('SELECT id, nombre, codigo FROM biblioteca_tipo_documento WHERE activo=1 ORDER BY nombre'),
        ]);
    }

    /** Catálogo administrativo: incluye los inactivos para poder corregirlos o reactivarlos. */
    public static function tiposDocumento(): array
    {
        return self::resultado(true, null, self::db()->queryAll('SELECT id, nombre, codigo, activo FROM biblioteca_tipo_documento ORDER BY activo DESC, nombre'));
    }

    /** Áreas vigentes del organigrama institucional, presentadas como Dirección / Área. */
    public static function areasOrganizacionales(): array
    {
        $sql = "SELECT a.id, a.nombre area, COALESCE(NULLIF(TRIM(d.nombre), ''), 'Sin dirección') direccion,
                    CONCAT(COALESCE(NULLIF(TRIM(d.nombre), ''), 'Sin dirección'), ' / ', a.nombre) nombre
                FROM departamento_organizacional a
                LEFT JOIN asigna_direcciones ad ON ad.id_departamento_organizacional=a.id AND COALESCE(ad.activo,1)=1
                LEFT JOIN direcciones_organizacion d ON d.id=ad.id_direccion AND COALESCE(d.activo,1)=1
                WHERE COALESCE(a.activo,1)=1 ORDER BY direccion, a.nombre";
        return self::resultado(true, null, self::db()->queryAll($sql));
    }

    /** Catálogo libre de prefijos: Dirección/Área + dueño del proceso + clasificación ISO. */
    public static function codigosDocumento(): array
    {
        $sql = "SELECT c.id, c.id_area_organizacional, c.codigo_proceso, c.codigo_iso, c.activo,
                    CONCAT(COALESCE(NULLIF(TRIM(d.nombre), ''), 'Sin dirección'), ' / ', COALESCE(a.nombre, 'Área no disponible')) area
                FROM biblioteca_codigo_documental c
                LEFT JOIN departamento_organizacional a ON a.id=c.id_area_organizacional
                LEFT JOIN asigna_direcciones ad ON ad.id_departamento_organizacional=a.id AND COALESCE(ad.activo,1)=1
                LEFT JOIN direcciones_organizacion d ON d.id=ad.id_direccion AND COALESCE(d.activo,1)=1
                ORDER BY c.activo DESC, area";
        return self::resultado(true, null, self::db()->queryAll($sql));
    }

    public static function guardarTipoDocumento(array $data): array
    {
        $id = (int)($data['id'] ?? 0);
        $nombre = trim((string)($data['nombre'] ?? ''));
        $codigo = strtoupper(trim((string)($data['codigo'] ?? '')));
        if ($nombre === '' || mb_strlen($nombre) > 100) return self::resultado(false, 'Captura un nombre de hasta 100 caracteres.');
        if (!preg_match('/^[A-Z]{1,3}$/', $codigo)) return self::resultado(false, 'La clave debe contener de una a tres letras mayúsculas, sin espacios.');
        $db = self::db();
        if ($db->queryOne('SELECT id FROM biblioteca_tipo_documento WHERE nombre=:nombre AND id<>:id LIMIT 1', ['nombre'=>$nombre, 'id'=>$id])) return self::resultado(false, 'Ya existe un tipo con ese nombre.');
        if ($db->queryOne('SELECT id FROM biblioteca_tipo_documento WHERE codigo=:codigo AND id<>:id LIMIT 1', ['codigo'=>$codigo, 'id'=>$id])) return self::resultado(false, 'La clave ya está asignada a otro tipo.');
        if ($id) {
            $db->execute('UPDATE biblioteca_tipo_documento SET nombre=:nombre, codigo=:codigo, activo=:activo WHERE id=:id', ['nombre'=>$nombre, 'codigo'=>$codigo, 'activo'=>$activo, 'id'=>$id]);
            return self::resultado(true, 'Tipo de documento actualizado.');
        }
        $db->execute('INSERT INTO biblioteca_tipo_documento (nombre, codigo, activo) VALUES (:nombre,:codigo,:activo)', ['nombre'=>$nombre, 'codigo'=>$codigo, 'activo'=>$activo]);
        return self::resultado(true, 'Tipo de documento creado.', ['id'=>$db->lastInsertId()]);
    }

    public static function guardarCodigoDocumento(array $data): array
    {
        $id = (int)($data['id'] ?? 0);
        $area = (int)($data['id_area_organizacional'] ?? 0);
        $codigoProceso = strtoupper(trim((string)($data['codigo_proceso'] ?? '')));
        $codigoIso = strtoupper(trim((string)($data['codigo_iso'] ?? '')));
        $activo = !empty($data['activo']) ? 1 : 0;
        if ($area <= 0) return self::resultado(false, 'Selecciona una Dirección/Área de la lista.');
        if (!preg_match('/^[A-Z]{2}$/', $codigoProceso)) return self::resultado(false, 'La clave del dueño del proceso debe contener exactamente dos letras mayúsculas.');
        if (!preg_match('/^[A-Z]{2}$/', $codigoIso)) return self::resultado(false, 'El código ISO debe contener exactamente dos letras mayúsculas.');
        $db = self::db();
        if (!$db->queryOne('SELECT id FROM departamento_organizacional WHERE id=:id AND COALESCE(activo,1)=1 LIMIT 1', ['id'=>$area])) return self::resultado(false, 'La Dirección/Área seleccionada ya no está disponible.');
        if ($db->queryOne('SELECT id FROM biblioteca_codigo_documental WHERE id_area_organizacional=:area AND id<>:id LIMIT 1', ['area'=>$area, 'id'=>$id])) return self::resultado(false, 'La Dirección/Área ya tiene un código asociado. Edítalo desde la tabla.');
        if ($id) {
            $db->execute('UPDATE biblioteca_codigo_documental SET id_area_organizacional=:area, codigo_proceso=:proceso, codigo_iso=:iso WHERE id=:id', ['area'=>$area, 'proceso'=>$codigoProceso, 'iso'=>$codigoIso, 'id'=>$id]);
            return self::resultado(true, 'Código documental actualizado.');
        }
        $db->execute('INSERT INTO biblioteca_codigo_documental (id_area_organizacional,codigo_proceso,codigo_iso,activo) VALUES (:area,:proceso,:iso,1)', ['area'=>$area, 'proceso'=>$codigoProceso, 'iso'=>$codigoIso]);
        return self::resultado(true, 'Código documental creado.', ['id'=>$db->lastInsertId()]);
    }

    public static function listar(array $filtros, bool $soloVisibles = true): array
    {
        $where = ["d.estado = 'publicado'", 'd.id_version_vigente IS NOT NULL', '(d.fecha_vigencia_desde IS NULL OR d.fecha_vigencia_desde <= :hoy_desde)', '(d.fecha_vigencia_hasta IS NULL OR d.fecha_vigencia_hasta >= :hoy_hasta)'];
        $p = ['hoy_desde' => date('Y-m-d'), 'hoy_hasta' => date('Y-m-d')];
        foreach (['categoria' => 'd.id_categoria', 'area' => 'd.id_area', 'tipo' => 'd.id_tipo_documento'] as $key => $column) {
            if (($filtros[$key] ?? '') !== '') { $where[] = "$column = :$key"; $p[$key] = $filtros[$key]; }
        }
        if (trim((string)($filtros['q'] ?? '')) !== '') { $where[] = '(d.titulo LIKE :q OR d.descripcion LIKE :q)'; $p['q'] = '%' . trim($filtros['q']) . '%'; }
        $sql = 'SELECT d.id, d.codigo_documento, d.titulo, d.estado, d.fecha_vigencia_desde, d.fecha_vigencia_hasta, c.nombre categoria, a.nombre area, t.nombre tipo, v.numero_version, v.id id_version, v.nombre_original archivo_nombre, v.mime_type, v.estado version_estado FROM biblioteca_documento d INNER JOIN biblioteca_categoria c ON c.id=d.id_categoria INNER JOIN biblioteca_area a ON a.id=d.id_area INNER JOIN biblioteca_tipo_documento t ON t.id=d.id_tipo_documento INNER JOIN biblioteca_documento_version v ON v.id=d.id_version_vigente WHERE ' . implode(' AND ', $where) . ' ORDER BY d.fecha_actualizacion DESC, d.id DESC';
        return self::resultado(true, null, self::db()->queryAll($sql, $p));
    }

    public static function detalle(int $id, bool $incluirBitacora): array
    {
        $db = self::db();
        $doc = $db->queryOne('SELECT d.*, c.nombre categoria, a.nombre area, t.nombre tipo FROM biblioteca_documento d INNER JOIN biblioteca_categoria c ON c.id=d.id_categoria INNER JOIN biblioteca_area a ON a.id=d.id_area INNER JOIN biblioteca_tipo_documento t ON t.id=d.id_tipo_documento WHERE d.id=:id', ['id' => $id]);
        if (!$doc) return self::resultado(false, 'Documento no encontrado.');
        $data = ['documento' => $doc, 'versiones' => $db->queryAll('SELECT id, numero_version, nombre_original, ruta_archivo, mime_type, tamano_bytes, estado, motivo_reemplazo, fecha_publicacion, fecha_creacion FROM biblioteca_documento_version WHERE id_documento=:id ORDER BY numero_version DESC', ['id' => $id])];
        if ($incluirBitacora) $data['bitacora'] = $db->queryAll('SELECT accion, detalle, id_usuario, fecha_creacion FROM biblioteca_bitacora WHERE id_documento=:id ORDER BY id DESC', ['id' => $id]);
        return self::resultado(true, null, $data);
    }

    public static function guardar(array $data, int $usuario): array
    {
        $id = (int)($data['id'] ?? 0); $db = self::db();
        $p = ['titulo' => trim((string)$data['titulo']), 'descripcion' => trim((string)($data['descripcion'] ?? '')), 'categoria' => (int)$data['id_categoria'], 'area' => (int)$data['id_area'], 'tipo' => (int)$data['id_tipo_documento'], 'desde' => $data['fecha_vigencia_desde'] ?: null, 'hasta' => $data['fecha_vigencia_hasta'] ?: null, 'usuario' => $usuario];
        $p['codigo'] = self::normalizarCodigo((string)($data['codigo_documento'] ?? ''));
        if ($p['codigo'] === '') $p['codigo'] = self::siguienteCodigo($db, $p['area'], $p['tipo']);
        if (!preg_match('/^[A-Z0-9]{1,10}-[A-Z0-9]{1,10}-\d{2,}$/', $p['codigo'])) return self::resultado(false, 'El código debe contener tres bloques alfanuméricos separados por guiones y terminar con un consecutivo de al menos dos dígitos.');
        $duplicado = $db->queryOne('SELECT id FROM biblioteca_documento WHERE codigo_documento=:codigo AND id<>:id LIMIT 1', ['codigo'=>$p['codigo'], 'id'=>$id]);
        if ($duplicado) return self::resultado(false, 'El código institucional ya está asignado a otro documento.');
        $inicio = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$p['desde']);
        $fin = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$p['hasta']);
        if (!$inicio || !$fin || $inicio->format('Y-m-d') !== $p['desde'] || $fin->format('Y-m-d') !== $p['hasta']) return self::resultado(false, 'Captura una vigencia inicial y final válidas.');
        $hoy = new \DateTimeImmutable('today');
        if ($inicio < $hoy->modify('-3 days') && empty($data['vigencia_historica'])) return self::resultado(false, 'La fecha inicial sólo puede retroceder hasta tres días.');
        if ($fin < $inicio->modify('+7 days')) return self::resultado(false, 'La vigencia mínima es de una semana.');
        if ($fin > $inicio->modify('+3 years')) return self::resultado(false, 'La vigencia máxima es de tres años.');
        if ($p['titulo'] === '' || !$p['categoria'] || !$p['area'] || !$p['tipo']) return self::resultado(false, 'Completa título, categoría, área y tipo.');
        if ($p['desde'] && $p['hasta'] && $p['desde'] > $p['hasta']) return self::resultado(false, 'La vigencia final no puede ser anterior a la inicial.');
        if ($id) { $db->execute('UPDATE biblioteca_documento SET codigo_documento=:codigo, titulo=:titulo, descripcion=:descripcion, id_categoria=:categoria, id_area=:area, id_tipo_documento=:tipo, fecha_vigencia_desde=:desde, fecha_vigencia_hasta=:hasta, actualizado_por=:usuario WHERE id=:id AND estado IN (\'borrador\',\'devuelto\')', $p + ['id' => $id]); self::bitacora($db, $id, null, 'editar', 'Metadatos actualizados.', $usuario); }
        else { $db->execute('INSERT INTO biblioteca_documento (codigo_documento,titulo,descripcion,id_categoria,id_area,id_tipo_documento,fecha_vigencia_desde,fecha_vigencia_hasta,creado_por,actualizado_por) VALUES (:codigo,:titulo,:descripcion,:categoria,:area,:tipo,:desde,:hasta,:usuario,:usuario)', $p); $id = $db->lastInsertId(); self::bitacora($db, $id, null, 'crear', 'Documento creado como borrador.', $usuario); }
        return self::resultado(true, 'Documento guardado.', ['id' => $id]);
    }

    public static function registrarVersion(int $id, array $archivo, string $motivo, int $usuario): array
    {
        $db = self::db(); $doc = $db->queryOne('SELECT id, estado FROM biblioteca_documento WHERE id=:id', ['id'=>$id]);
        if (!$doc || !in_array($doc['estado'], ['borrador','devuelto'], true)) return self::resultado(false, 'Sólo puedes cargar versiones en documentos editables.');
        $next = (int)($db->queryOne('SELECT COALESCE(MAX(numero_version),0)+1 numero FROM biblioteca_documento_version WHERE id_documento=:id', ['id'=>$id])['numero'] ?? 1);
        $db->execute('INSERT INTO biblioteca_documento_version (id_documento,numero_version,nombre_original,ruta_archivo,mime_type,tamano_bytes,hash_sha256,motivo_reemplazo,creado_por) VALUES (:id,:numero,:nombre,:ruta,:mime,:tamano,:hash,:motivo,:usuario)', ['id'=>$id,'numero'=>$next,'nombre'=>$archivo['nombre'],'ruta'=>$archivo['ruta'],'mime'=>$archivo['mime'],'tamano'=>$archivo['tamano'],'hash'=>$archivo['hash'],'motivo'=>$motivo ?: null,'usuario'=>$usuario]);
        $version = $db->lastInsertId(); self::bitacora($db, $id, $version, 'cargar_version', 'Versión ' . $next . ' cargada.', $usuario);
        return self::resultado(true, 'Versión cargada.', ['id_version'=>$version, 'numero_version'=>$next]);
    }

    public static function cambiarEstado(int $id, string $accion, int $usuario): array
    {
        $map = ['enviar_revision' => ['borrador','en_revision','enviar_revision'], 'aprobar' => ['en_revision','aprobado','aprobar'], 'devolver' => ['en_revision','devuelto','devolver'], 'publicar' => ['aprobado','publicado','publicar'], 'despublicar' => ['publicado','despublicado','despublicar'], 'preparar_reemplazo' => ['publicado','borrador','preparar_reemplazo']];
        if (!isset($map[$accion])) return self::resultado(false, 'Acción no válida.');
        [$actual,$nuevo,$evento] = $map[$accion]; $db=self::db(); $doc=$db->queryOne('SELECT id, id_version_vigente FROM biblioteca_documento WHERE id=:id AND estado=:estado', ['id'=>$id,'estado'=>$actual]);
        if (!$doc) return self::resultado(false, 'El documento no está en el estado requerido para esta acción.');
        if ($accion === 'enviar_revision' && !$db->queryOne('SELECT id FROM biblioteca_documento_version WHERE id_documento=:id ORDER BY id DESC LIMIT 1', ['id'=>$id])) return self::resultado(false, 'Carga una versión antes de enviarlo a revisión.');
        $db->beginTransaction(); try {
            if ($accion === 'publicar') { $version=$db->queryOne('SELECT id FROM biblioteca_documento_version WHERE id_documento=:id ORDER BY numero_version DESC LIMIT 1', ['id'=>$id]); $db->execute("UPDATE biblioteca_documento_version SET estado='historico' WHERE id_documento=:id AND estado='publicado'", ['id'=>$id]); $db->execute("UPDATE biblioteca_documento_version SET estado='publicado', publicado_por=:usuario, fecha_publicacion=NOW() WHERE id=:version", ['usuario'=>$usuario,'version'=>$version['id']]); $db->execute('UPDATE biblioteca_documento SET estado=:nuevo,id_version_vigente=:version,actualizado_por=:usuario WHERE id=:id', ['nuevo'=>$nuevo,'version'=>$version['id'],'usuario'=>$usuario,'id'=>$id]); self::bitacora($db,$id,(int)$version['id'],$evento,'Documento publicado.',$usuario); }
            else { $db->execute('UPDATE biblioteca_documento SET estado=:nuevo, actualizado_por=:usuario WHERE id=:id', ['nuevo'=>$nuevo,'usuario'=>$usuario,'id'=>$id]); self::bitacora($db,$id,null,$evento,'Cambio de estado a '.$nuevo.'.',$usuario); }
            $db->commit(); return self::resultado(true, 'Estado actualizado.');
        } catch (\Throwable $e) { $db->rollBack(); throw $e; }
    }

    public static function bitacora(DatabaseBiblioteca $db, int $doc, ?int $version, string $accion, string $detalle, int $usuario): void
    { $db->execute('INSERT INTO biblioteca_bitacora (id_documento,id_version,accion,detalle,id_usuario) VALUES (:doc,:version,:accion,:detalle,:usuario)', ['doc'=>$doc,'version'=>$version,'accion'=>$accion,'detalle'=>$detalle,'usuario'=>$usuario]); }

    /** Bitácora transversal: no sustituye la trazabilidad propia de cada documento. */
    public static function registrarLogModulo(string $evento, string $detalle, int $usuario, ?array $datos = null): void
    {
        try {
            self::db()->execute('INSERT INTO biblioteca_modulo_log (evento,detalle,datos_json,id_usuario) VALUES (:evento,:detalle,:datos,:usuario)', [
                'evento' => substr($evento, 0, 60), 'detalle' => $detalle,
                'datos' => $datos ? json_encode($datos, JSON_UNESCAPED_UNICODE) : null, 'usuario' => $usuario ?: null,
            ]);
        } catch (\Throwable $e) {
            // El diagnóstico no debe fallar si la bitácora técnica todavía no fue instalada en otro entorno.
        }
    }

    /** Registra una consulta sólo si la misma persona no ha consultado este documento en cinco minutos. */
    public static function registrarVisita(int $idDocumento, ?int $idVersion, int $usuario): bool
    {
        if ($idDocumento <= 0 || $usuario <= 0) return false;
        $db = self::db();
        $insertados = $db->execute("INSERT INTO biblioteca_documento_visita (id_documento,id_version,id_usuario) SELECT :documento,:version,:usuario WHERE NOT EXISTS (SELECT 1 FROM biblioteca_documento_visita WHERE id_documento=:documento_consulta AND id_usuario=:usuario_consulta AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL 5 MINUTE))", ['documento'=>$idDocumento,'version'=>$idVersion,'usuario'=>$usuario,'documento_consulta'=>$idDocumento,'usuario_consulta'=>$usuario]);
        return $insertados > 0;
    }

    public static function sugerirCodigo(int $area, int $tipo): array
    {
        return self::resultado(true, null, ['codigo' => self::siguienteCodigo(self::db(), $area, $tipo)]);
    }

    private static function siguienteCodigo(DatabaseBiblioteca $db, int $area, int $tipo): string
    {
        $catalogo = $db->queryOne('SELECT a.codigo codigo_area, t.codigo codigo_tipo FROM biblioteca_area a CROSS JOIN biblioteca_tipo_documento t WHERE a.id=:area AND t.id=:tipo', ['area'=>$area, 'tipo'=>$tipo]);
        $areaCodigo = strtoupper(trim((string)($catalogo['codigo_area'] ?? ''))); $tipoCodigo = strtoupper(trim((string)($catalogo['codigo_tipo'] ?? '')));
        if ($areaCodigo === '' || $tipoCodigo === '') throw new \RuntimeException('El área o tipo no tiene código configurado.');
        $prefijo = $areaCodigo . '-' . $tipoCodigo . '-';
        $filas = $db->queryAll('SELECT codigo_documento FROM biblioteca_documento WHERE codigo_documento LIKE :prefijo', ['prefijo'=>$prefijo . '%']);
        $maximo = 0; foreach ($filas as $fila) { if (preg_match('/-(\d+)$/', (string)$fila['codigo_documento'], $coincide)) $maximo = max($maximo, (int)$coincide[1]); }
        return $prefijo . str_pad((string)($maximo + 1), 3, '0', STR_PAD_LEFT);
    }

    private static function normalizarCodigo(string $codigo): string
    { return strtoupper(trim(preg_replace('/\s+/', '', $codigo) ?? '')); }
}
