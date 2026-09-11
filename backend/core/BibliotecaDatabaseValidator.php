<?php

namespace Core;

/** Diagnóstico de solo lectura de la estructura requerida por Biblioteca Virtual en la conexión principal. */
final class BibliotecaDatabaseValidator
{
    /** Mismo usuario autorizado para diagnósticos de estructura de Administración CI. */
    public const VALIDATOR_USER_ID = 2329;

    public static function canUseForSession(): bool
    {
        $userId = (int) ($_SESSION['usuario_id'] ?? $_SESSION['persona_id'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? 0);
        return $userId === self::VALIDATOR_USER_ID;
    }

    /** @return array{connection:string,checks:array<int,array<string,mixed>>,ok:bool} */
    public static function validate(): array
    {
        $database = new Database();
        $checks = [];
        foreach (self::tables() as $table => $detail) {
            $exists = (bool) $database->queryOne('SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=:table LIMIT 1', ['table' => $table]);
            $checks[] = self::check('Tabla', $table, $exists, $detail);
        }
        foreach (self::columns() as [$table, $column, $detail]) {
            $exists = (bool) $database->queryOne('SELECT column_name FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=:table AND column_name=:column LIMIT 1', ['table' => $table, 'column' => $column]);
            $checks[] = self::check('Columna', $table . '.' . $column, $exists, $detail);
        }
        foreach (self::indexes() as [$table, $index, $detail]) {
            $exists = (bool) $database->queryOne('SELECT index_name FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=:table AND index_name=:index LIMIT 1', ['table' => $table, 'index' => $index]);
            $checks[] = self::check('Índice', $index, $exists, $detail);
        }
        foreach (self::foreignKeys() as [$key, $detail]) {
            $exists = (bool) $database->queryOne('SELECT constraint_name FROM information_schema.referential_constraints WHERE constraint_schema=DATABASE() AND constraint_name=:name LIMIT 1', ['name' => $key]);
            $checks[] = self::check('Llave foránea', $key, $exists, $detail);
        }
        return ['connection' => 'principal', 'checks' => $checks, 'ok' => !in_array(false, array_column($checks, 'ok'), true)];
    }

    private static function check(string $type, string $name, bool $ok, string $detail): array
    { return ['type' => $type, 'name' => $name, 'ok' => $ok, 'detail' => $detail]; }

    private static function tables(): array
    {
        return [
            'biblioteca_categoria' => 'Catálogo de categorías.',
            'biblioteca_area' => 'Catálogo de áreas y prefijos.',
            'biblioteca_tipo_documento' => 'Catálogo de tipos documentales.',
            'biblioteca_codigo_documental' => 'Catálogo de Dirección/Área, dueño del proceso y código ISO.',
            'biblioteca_documento' => 'Registro institucional del documento.',
            'biblioteca_documento_version' => 'Historial de archivos y versiones.',
            'biblioteca_bitacora' => 'Trazabilidad por documento.',
            'biblioteca_documento_visita' => 'Consultas con control de cinco minutos.',
            'biblioteca_modulo_log' => 'Registro técnico transversal del módulo.',
        ];
    }

    private static function columns(): array
    {
        return [
            ['biblioteca_area', 'codigo', 'Prefijo del área para el código institucional.'],
            ['biblioteca_tipo_documento', 'codigo', 'Clave de dos letras del tipo documental.'],
            ['biblioteca_codigo_documental', 'id_area_organizacional', 'Área del organigrama asociada al código.'],
            ['biblioteca_codigo_documental', 'codigo_proceso', 'Clave de dos letras del dueño del proceso.'],
            ['biblioteca_codigo_documental', 'codigo_iso', 'Clave de dos letras ISO/interna.'],
            ['biblioteca_documento', 'codigo_documento', 'Código institucional único.'],
            ['biblioteca_documento', 'id_version_vigente', 'Referencia a la versión publicada.'],
            ['biblioteca_modulo_log', 'evento', 'Evento funcional o técnico registrado.'],
        ];
    }

    private static function indexes(): array
    {
        return [
            ['biblioteca_documento', 'uq_bv_documento_codigo', 'Evita códigos institucionales duplicados.'],
            ['biblioteca_documento_version', 'uq_bv_version_numero', 'Evita repetir un número de versión.'],
            ['biblioteca_documento_visita', 'idx_bv_visita_documento_usuario_fecha', 'Soporta el límite de visitas por usuario.'],
            ['biblioteca_modulo_log', 'idx_bv_modulo_log_evento_fecha', 'Consulta eficiente de eventos del módulo.'],
            ['biblioteca_codigo_documental', 'uq_bv_codigo_documental_area', 'Evita asignar más de un código a la misma Dirección/Área.'],
        ];
    }

    private static function foreignKeys(): array
    {
        return [
            ['fk_bv_documento_categoria', 'Documento a categoría.'], ['fk_bv_documento_area', 'Documento a área.'],
            ['fk_bv_documento_tipo', 'Documento a tipo documental.'], ['fk_bv_documento_version_vigente', 'Documento a su versión vigente.'],
            ['fk_bv_version_documento', 'Versión a documento.'], ['fk_bv_bitacora_documento', 'Bitácora a documento.'],
            ['fk_bv_bitacora_version', 'Bitácora a versión.'], ['fk_bv_visita_documento', 'Visita a documento.'], ['fk_bv_visita_version', 'Visita a versión.'],
        ];
    }
}
