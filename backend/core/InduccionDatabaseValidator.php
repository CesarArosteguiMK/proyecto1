<?php

namespace Core;

/**
 * Diagnóstico de solo lectura del esquema requerido por Curso de Inducción.
 * Siempre usa Database, es decir, la conexión principal configurada del sistema.
 */
final class InduccionDatabaseValidator
{
    public const VALIDATOR_USER_ID = 2329;

    public static function canUseForSession(): bool
    {
        $userId = (int) ($_SESSION['usuario_id'] ?? $_SESSION['persona_id'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? 0);
        return $userId === self::VALIDATOR_USER_ID;
    }

    /** @return array{scope:string,checks:array<int,array<string,mixed>>,ok:bool} */
    public static function validate(string $scope): array
    {
        $scope = $scope === 'administracion' ? 'administracion' : 'curso';
        $database = new Database();
        $requiredTables = self::requiredTables($scope);

        // Se realiza una comprobación individual clara y de solo lectura.
        $foundTables = [];
        foreach ($requiredTables as $table) {
            $row = $database->queryOne(
                'SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table LIMIT 1',
                ['table' => $table]
            );
            if ($row) $foundTables[] = $table;
        }

        $checks = [];
        foreach ($requiredTables as $table) {
            $checks[] = self::check('Tabla', $table, in_array($table, $foundTables, true), 'Tabla requerida por el módulo.');
        }

        foreach (self::requiredColumns($scope) as [$table, $column, $detail]) {
            $exists = (bool) $database->queryOne(
                'SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :column LIMIT 1',
                ['table' => $table, 'column' => $column]
            );
            $checks[] = self::check('Columna', $table . '.' . $column, $exists, $detail);
        }

        foreach (self::requiredIndexes($scope) as [$table, $index, $detail]) {
            $exists = (bool) $database->queryOne(
                'SELECT index_name FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = :table AND index_name = :index LIMIT 1',
                ['table' => $table, 'index' => $index]
            );
            $checks[] = self::check('Índice', $index, $exists, $detail);
        }

        if ($scope === 'administracion') {
            foreach (self::requiredForeignKeys() as [$name, $detail]) {
                $exists = (bool) $database->queryOne(
                    'SELECT constraint_name FROM information_schema.referential_constraints WHERE constraint_schema = DATABASE() AND constraint_name = :name LIMIT 1',
                    ['name' => $name]
                );
                $checks[] = self::check('Llave foránea', $name, $exists, $detail);
            }
        }

        return [
            'scope' => $scope,
            'checks' => $checks,
            'ok' => !in_array(false, array_column($checks, 'ok'), true),
        ];
    }

    private static function check(string $type, string $name, bool $ok, string $detail): array
    {
        return ['type' => $type, 'name' => $name, 'ok' => $ok, 'detail' => $detail];
    }

    private static function requiredTables(string $scope): array
    {
        $tables = [
            'induccion_curso', 'induccion_persona', 'induccion_video', 'induccion_persona_video',
            'induccion_evaluacion', 'induccion_evaluacion_puesto', 'induccion_pregunta',
            'induccion_pregunta_respuesta', 'induccion_persona_evaluacion',
            'induccion_persona_respuesta', 'induccion_constancia', 'induccion_retroalimentacion',
            'induccion_responsabilidad', 'induccion_puesto_responsabilidad',
            'induccion_persona_evaluacion_pregunta',
        ];
        return $tables;
    }

    private static function requiredColumns(string $scope): array
    {
        return [
            ['induccion_video', 'es_bienvenida', 'Soporta el video institucional único (alcance 005).'],
            ['induccion_evaluacion', 'cantidad_mostrar', 'Define el límite dinámico de reactivos (alcance 005).'],
        ];
    }

    private static function requiredIndexes(string $scope): array
    {
        return [['induccion_video', 'uq_induccion_video_bienvenida_activa', 'Evita más de un video institucional activo por curso (alcance 005).']];
    }

    private static function requiredForeignKeys(): array
    {
        return [
            ['fk_induccion_intento_pregunta_intento', 'Relaciona preguntas asignadas con el intento de evaluación (alcance 006).'],
            ['fk_induccion_intento_pregunta_pregunta', 'Relaciona preguntas asignadas con el banco de preguntas (alcance 006).'],
        ];
    }
}
