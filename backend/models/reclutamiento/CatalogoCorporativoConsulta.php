<?php

namespace Models\ReclutamientoData;

use Core\Database;

/**
 * Consultas de solo lectura a los catálogos corporativos requeridos por
 * Reclutamiento. No modifica información de Capital Humano.
 */
class CatalogoCorporativoConsulta
{
    public function __construct(private ?Database $db = null)
    {
        $this->db ??= new Database();
    }

    public function obtener(): array
    {
        try {
            return [
                'departamentos' => $this->db->queryAll(
                    'SELECT id, nombre, id_departamento_organizacional AS area_id FROM departamento WHERE COALESCE(activo, 1) = 1 ORDER BY nombre'
                ),
                'areas_organizacionales' => $this->db->queryAll('SELECT id, nombre FROM departamento_organizacional ORDER BY nombre'),
                'direcciones_organizacionales' => $this->db->queryAll('SELECT id, nombre FROM direcciones_organizacion ORDER BY nombre'),
                'puestos' => $this->db->queryAll(
                    'SELECT p.id, p.nombre, p.departamento_id
                     FROM puesto p
                     INNER JOIN departamento d ON d.id = p.departamento_id
                     WHERE COALESCE(p.activo, 1) = 1 AND COALESCE(d.activo, 1) = 1
                     ORDER BY d.nombre, p.nombre'
                ),
            ];
        } catch (\Throwable $error) {
            return ['departamentos' => [], 'areas_organizacionales' => [], 'direcciones_organizacionales' => [], 'puestos' => []];
        }
    }

    /** Valida un alcance contra el catálogo corporativo sin escribir en él. */
    public function alcanceOrganizacionalExiste(string $tipo, int $id): bool
    {
        if ($tipo === 'total') return true;
        if ($id <= 0) return false;
        $tablas = ['direccion' => 'direcciones_organizacion', 'area' => 'departamento_organizacional', 'departamento' => 'departamento'];
        if (!isset($tablas[$tipo])) return false;
        try { return (bool) $this->db->queryOne('SELECT id FROM ' . $tablas[$tipo] . ' WHERE id = :id LIMIT 1', ['id' => $id]); }
        catch (\Throwable $error) { return false; }
    }

    public function puestoPerteneceADepartamento(int $puestoId, int $departamentoId): bool
    {
        try {
            return (bool) $this->db->queryOne(
                'SELECT p.id
                 FROM puesto p
                 INNER JOIN departamento d ON d.id = p.departamento_id
                 WHERE p.id = :puesto
                   AND p.departamento_id = :departamento
                   AND COALESCE(p.activo, 1) = 1
                   AND COALESCE(d.activo, 1) = 1
                 LIMIT 1',
                ['puesto' => $puestoId, 'departamento' => $departamentoId]
            );
        } catch (\Throwable $error) {
            return false;
        }
    }

    public function buscarPersonasActivas(string $texto): array
    {
        try {
            $busqueda = '%' . trim($texto) . '%';
            return $this->db->queryAll(
                "SELECT p.id,
                        TRIM(CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom)) AS nombre,
                        TRIM(COALESCE(p.numero_empleado, '')) AS numero_empleado,
                        COALESCE(GROUP_CONCAT(DISTINCT NULLIF(TRIM(pu.nombre), '') ORDER BY pu.nombre SEPARATOR ' · '), 'Sin puesto asignado') AS puesto_nombre,
                        COALESCE(GROUP_CONCAT(DISTINCT NULLIF(TRIM(d.nombre), '') ORDER BY d.nombre SEPARATOR ' · '), 'Sin departamento asignado') AS departamento_nombre
                 FROM persona p
                 LEFT JOIN asigna_puesto ap ON ap.id_persona = p.id AND COALESCE(ap.activo, 1) = 1
                 LEFT JOIN puesto pu ON pu.id = ap.id_puesto AND COALESCE(pu.activo, 1) = 1
                 LEFT JOIN departamento d ON d.id = pu.departamento_id AND COALESCE(d.activo, 1) = 1
                 WHERE p.estatus = 'Activo'
                   AND (p.nombres LIKE :busqueda OR p.apellidop LIKE :busqueda OR p.apellidom LIKE :busqueda OR p.numero_empleado LIKE :busqueda)
                 GROUP BY p.id, p.nombres, p.segundo_nombre, p.apellidop, p.apellidom, p.numero_empleado
                 ORDER BY p.nombres, p.apellidop
                 LIMIT 20",
                ['busqueda' => $busqueda]
            );
        } catch (\Throwable $error) { return []; }
    }

    /** Líderes corporativos activos del departamento de la vacante. Sólo lectura. */
    public function buscarLideresActivosDepartamento(int $departamentoId, string $texto = ''): array
    {
        if ($departamentoId <= 0) return [];
        try {
            $busqueda = '%' . trim($texto) . '%';
            return $this->db->queryAll(
                "SELECT DISTINCT p.id, TRIM(CONCAT_WS(' ', p.nombres, p.apellidop, p.apellidom)) AS nombre,
                        TRIM(COALESCE(p.numero_empleado, '')) AS numero_empleado, pu.nombre AS puesto_nombre
                 FROM persona p
                 INNER JOIN asigna_puesto ap ON ap.id_persona = p.id AND COALESCE(ap.activo, 1) = 1
                 INNER JOIN puesto pu ON pu.id = ap.id_puesto AND COALESCE(pu.activo, 1) = 1
                 WHERE p.estatus = 'Activo' AND pu.departamento_id = :departamento
                   AND LOWER(CONCAT_WS(' ', pu.nombre, p.nombres, p.apellidop, p.apellidom, p.numero_empleado)) REGEXP 'director|gerent|coordinador|supervisor|jefe|lider|líder'
                   AND (p.nombres LIKE :busqueda OR p.apellidop LIKE :busqueda OR p.apellidom LIKE :busqueda OR p.numero_empleado LIKE :busqueda)
                 ORDER BY pu.nombre, p.nombres, p.apellidop LIMIT 30",
                ['departamento' => $departamentoId, 'busqueda' => $busqueda]
            );
        } catch (\Throwable $error) { return []; }
    }

    public function esLiderActivoDelDepartamento(int $personaId, int $departamentoId): bool
    {
        if ($personaId <= 0 || $departamentoId <= 0) return false;
        try {
            return (bool) $this->db->queryOne(
                "SELECT p.id FROM persona p INNER JOIN asigna_puesto ap ON ap.id_persona = p.id AND COALESCE(ap.activo, 1) = 1
                 INNER JOIN puesto pu ON pu.id = ap.id_puesto AND COALESCE(pu.activo, 1) = 1
                 WHERE p.id = :persona AND p.estatus = 'Activo' AND pu.departamento_id = :departamento
                   AND LOWER(pu.nombre) REGEXP 'director|gerent|coordinador|supervisor|jefe|lider|líder' LIMIT 1",
                ['persona' => $personaId, 'departamento' => $departamentoId]
            );
        } catch (\Throwable $error) { return false; }
    }

    /** Personal activo para reemplazo: primero puesto exacto y como alternativa el departamento. */
    public function personasActivasParaReemplazo(int $puestoId, int $departamentoId): array
    {
        if ($puestoId <= 0 && $departamentoId <= 0) return ['coincidencia' => 'sin_referencia', 'personas' => []];
        $campos = "p.id, TRIM(CONCAT_WS(' ', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom)) AS nombre, p.numero_empleado, pu.nombre AS puesto_nombre, d.nombre AS departamento_nombre";
        try {
            if ($puestoId > 0) {
                $exactos = $this->db->queryAll("SELECT {$campos} FROM persona p INNER JOIN asigna_puesto ap ON ap.id_persona = p.id AND ap.activo = 1 INNER JOIN puesto pu ON pu.id = ap.id_puesto INNER JOIN departamento d ON d.id = pu.departamento_id WHERE p.estatus = 'Activo' AND pu.id = :puesto ORDER BY p.nombres, p.apellidop LIMIT 60", ['puesto' => $puestoId]);
                if ($exactos) return ['coincidencia' => 'puesto_exacto', 'personas' => $exactos];
            }
            if ($departamentoId > 0) {
                $personas = $this->db->queryAll("SELECT {$campos} FROM persona p INNER JOIN asigna_puesto ap ON ap.id_persona = p.id AND ap.activo = 1 INNER JOIN puesto pu ON pu.id = ap.id_puesto INNER JOIN departamento d ON d.id = pu.departamento_id WHERE p.estatus = 'Activo' AND pu.departamento_id = :departamento ORDER BY pu.nombre, p.nombres, p.apellidop LIMIT 100", ['departamento' => $departamentoId]);
                return ['coincidencia' => 'departamento', 'personas' => $personas];
            }
        } catch (\Throwable $error) { }
        return ['coincidencia' => 'sin_coincidencia', 'personas' => []];
    }

    public function personaActivaParaReemplazo(int $personaId, int $puestoId, int $departamentoId): ?array
    {
        $resultado = $this->personasActivasParaReemplazo($puestoId, $departamentoId);
        foreach ((array) ($resultado['personas'] ?? []) as $persona) if ((int) ($persona['id'] ?? 0) === $personaId) return $persona + ['coincidencia' => $resultado['coincidencia']];
        return null;
    }

    public function personaActiva(int $personaId): bool
    {
        try { return (bool) $this->db->queryOne("SELECT id FROM persona WHERE id = :id AND estatus = 'Activo' LIMIT 1", ['id' => $personaId]); }
        catch (\Throwable $error) { return false; }
    }

    /**
     * Directivos activos del mismo departamento corporativo del puesto indicado.
     * No escala a área, dirección ni puestos superiores: una ausencia queda para asignación manual de RH.
     */
    public function directivosDelDepartamentoDelPuesto(int $puestoId): array
    {
        if ($puestoId <= 0) return [];
        try {
            return $this->db->queryAll(
                "SELECT DISTINCT per.id AS persona_id, pdir.id AS puesto_id,
                        pbase.departamento_id AS departamento_id,
                        dep.id_departamento_organizacional AS area_id
                 FROM puesto pbase
                 INNER JOIN departamento dep ON dep.id = pbase.departamento_id
                 INNER JOIN puesto pdir ON pdir.departamento_id = pbase.departamento_id
                 INNER JOIN asigna_puesto ap ON ap.id_puesto = pdir.id AND COALESCE(ap.activo, 1) = 1
                 INNER JOIN persona per ON per.id = ap.id_persona AND per.estatus = 'Activo'
                 WHERE pbase.id = :puesto
                   AND COALESCE(pbase.activo, 1) = 1
                   AND COALESCE(dep.activo, 1) = 1
                   AND LOWER(TRIM(pdir.nombre)) REGEXP '^director($| de )'
                 ORDER BY per.id",
                ['puesto' => $puestoId]
            );
        } catch (\Throwable $error) {
            return [];
        }
    }

    /** Consulta de sólo lectura: nombres de personas activas para mostrar responsables asignados. */
    public function nombresPersonasActivas(array $personaIds): array
    {
        $personaIds = array_values(array_unique(array_filter(array_map('intval', $personaIds), static fn (int $id): bool => $id > 0)));
        if (!$personaIds) return [];
        try {
            $parametros = [];
            $marcas = [];
            foreach ($personaIds as $indice => $personaId) {
                $clave = 'persona_' . $indice;
                $marcas[] = ':' . $clave;
                $parametros[$clave] = $personaId;
            }
            $filas = $this->db->queryAll("SELECT p.id, TRIM(CONCAT_WS(' ', p.nombres, p.apellidop, p.apellidom)) AS nombre FROM persona p WHERE p.estatus = 'Activo' AND p.id IN (" . implode(', ', $marcas) . ')', $parametros);
            $resultado = [];
            foreach ($filas as $fila) $resultado[(int) $fila['id']] = (string) $fila['nombre'];
            return $resultado;
        } catch (\Throwable $error) { return []; }
    }

    /** Consulta de sólo lectura: identifica personal corporativo activo por CURP. */
    public function personasActivasPorCurp(array $curps): array
    {
        $curps = array_values(array_unique(array_filter(array_map(
            static fn ($curp): string => strtoupper(preg_replace('/[^A-Z0-9]/', '', trim((string) $curp))),
            $curps
        ), static fn (string $curp): bool => (bool) preg_match('/^[A-Z0-9]{18}$/', $curp))));
        if (!$curps) return [];
        try {
            $parametros = [];
            $marcas = [];
            foreach ($curps as $indice => $curp) {
                $clave = 'curp_' . $indice;
                $marcas[] = ':' . $clave;
                $parametros[$clave] = $curp;
            }
            $filas = $this->db->queryAll(
                "SELECT p.id, UPPER(TRIM(p.curp)) AS curp
                 FROM persona p
                 WHERE p.estatus = 'Activo' AND UPPER(TRIM(COALESCE(p.curp, ''))) IN (" . implode(', ', $marcas) . ')',
                $parametros
            );
            $resultado = [];
            foreach ($filas as $fila) $resultado[(string) $fila['curp']] = (int) $fila['id'];
            return $resultado;
        } catch (\Throwable $error) { return []; }
    }
}
