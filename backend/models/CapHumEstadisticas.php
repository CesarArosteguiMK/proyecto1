<?php

namespace Models;

use Core\Database;
use Core\Model;
use Core\UsuarioFantasmaReporteria;
use DateTimeImmutable;

/**
 * KPIs y métricas del panel Estadísticas (Capital Humano).
 * Consultas sobre __SPARTA_SECRET_REDACTED__ (persona, bajas, candidatos, módulos, etc.).
 */
class CapHumEstadisticas extends Model
{
    private const MODULO_ONBOARDING_WEB = 44;

    private static function sqlExcluirPersonaExterna(string $aliasPersona = 'p'): string
    {
        $alias = preg_replace('/[^A-Za-z0-9_]/', '', $aliasPersona) ?: 'p';
        // El código CONTPAQ puede asignarse después del alta. La fuente válida para
        // excluir prestadores externos es el indicador explícito de la persona.
        return " AND COALESCE({$alias}.es_externo, 0) = 0";
    }

    /** @return array<string, mixed> */
    private static function rangoMesSemana(int $anio, int $mes, int $semana): array
    {
        $mes = max(1, min(12, $mes));
        $semana = max(0, min(4, $semana));
        $ini = new DateTimeImmutable(sprintf('%04d-%02d-01', $anio, $mes));
        $ultimoDia = (int) $ini->format('t');

        if ($semana === 0) {
            $dIni = 1;
            $dFin = $ultimoDia;
        } elseif ($semana === 1) {
            $dIni = 1;
            $dFin = min(7, $ultimoDia);
        } elseif ($semana === 2) {
            $dIni = 8;
            $dFin = min(14, $ultimoDia);
        } elseif ($semana === 3) {
            $dIni = 15;
            $dFin = min(21, $ultimoDia);
        } else {
            $dIni = 22;
            $dFin = $ultimoDia;
        }

        $fechaIni = $ini->setDate($anio, $mes, $dIni)->format('Y-m-d');
        $fechaFin = $ini->setDate($anio, $mes, $dFin)->format('Y-m-d');

        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];
        $nombreMes = $meses[$mes] ?? (string) $mes;
        $periodo = ucfirst($nombreMes) . ' ' . $anio;
        if ($semana === 0) {
            $periodo .= ' — Mes completo';
        } else {
            $periodo .= ' — Semana ' . $semana . ' (' . $dIni . ' al ' . $dFin . ' de ' . $nombreMes . ')';
        }

        return [
            'fecha_ini' => $fechaIni,
            'fecha_fin' => $fechaFin,
            'periodo_label' => $periodo,
        ];
    }

    /**
     * Rango explícito desde calendario (YYYY-MM-DD), misma idea que el filtro Flatpickr de control de bajas.
     *
     * @return array{fecha_ini: string, fecha_fin: string, periodo_label: string}|null
     */
    private static function rangoDesdeCalendario(?string $fechaIni, ?string $fechaFin): ?array
    {
        if ($fechaIni === null || $fechaFin === null) {
            return null;
        }
        $fechaIni = trim($fechaIni);
        $fechaFin = trim($fechaFin);
        if ($fechaIni === '' || $fechaFin === '') {
            return null;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaIni) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
            return null;
        }
        try {
            $d1 = new DateTimeImmutable($fechaIni);
            $d2 = new DateTimeImmutable($fechaFin);
        } catch (\Throwable $e) {
            return null;
        }
        if ($d2 < $d1) {
            $tmp = $fechaIni;
            $fechaIni = $fechaFin;
            $fechaFin = $tmp;
            $d1 = new DateTimeImmutable($fechaIni);
            $d2 = new DateTimeImmutable($fechaFin);
        }
        $maxDias = 800;
        if ($d1->diff($d2)->days > $maxDias) {
            return null;
        }
        $dmy = static function (string $ymd): string {
            $p = explode('-', $ymd);
            if (count($p) !== 3) {
                return $ymd;
            }

            return (string) ((int) $p[2]) . '/' . (string) ((int) $p[1]) . '/' . $p[0];
        };
        $periodo = 'Rango personalizado — ' . $dmy($fechaIni) . ' al ' . $dmy($fechaFin);

        return [
            'fecha_ini' => $fechaIni,
            'fecha_fin' => $fechaFin,
            'periodo_label' => $periodo,
        ];
    }

    private static function scalarInt(Database $db, string $sql, array $params = []): int
    {
        try {
            $r = $db->queryOne($sql, self::paramsForSql($sql, $params));
            if (!$r) {
                return 0;
            }
            $v = $r['c'] ?? $r['cnt'] ?? $r['n'] ?? null;

            return (int) $v;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private static function scalarFloat(Database $db, string $sql, array $params = []): float
    {
        try {
            $r = $db->queryOne($sql, self::paramsForSql($sql, $params));
            if (!$r) {
                return 0.0;
            }
            $v = $r['v'] ?? $r['avg'] ?? null;
            if ($v === null) {
                return 0.0;
            }

            return round((float) $v, 1);
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    /** @return list<array<string, mixed>> */
    private static function queryAllSafe(Database $db, string $sql, array $params = []): array
    {
        try {
            $r = $db->queryAll($sql, self::paramsForSql($sql, $params));

            return is_array($r) ? $r : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** @return array<string, mixed>|null */
    private static function queryOneSafe(Database $db, string $sql, array $params = []): ?array
    {
        try {
            $r = $db->queryOne($sql, self::paramsForSql($sql, $params));

            return is_array($r) ? $r : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Database::runQuery intenta bindear TODAS las llaves del arreglo; si alguna
     * no existe en el SQL, PDO lanza "Invalid parameter number".
     * Aquí filtramos solo los placeholders realmente presentes en la sentencia.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private static function paramsForSql(string $sql, array $params): array
    {
        if (empty($params)) {
            return [];
        }
        if (!preg_match_all('/:[a-zA-Z_][a-zA-Z0-9_]*/', $sql, $m)) {
            return [];
        }
        $out = [];
        $usados = array_unique(array_map(static function ($ph) {
            return ltrim((string) $ph, ':');
        }, $m[0] ?? []));
        foreach ($usados as $k) {
            if (array_key_exists($k, $params)) {
                $out[$k] = $params[$k];
            }
        }

        return $out;
    }

    private static function diasHabilesRango(string $fechaIni, string $fechaFin): int
    {
        try {
            $d1 = new DateTimeImmutable($fechaIni);
            $d2 = new DateTimeImmutable($fechaFin);
            if ($d2 < $d1) {
                return 1;
            }
            $n = 0;
            for ($d = $d1; $d <= $d2; $d = $d->modify('+1 day')) {
                $w = (int) $d->format('w');
                if ($w !== 0 && $w !== 6) {
                    ++$n;
                }
            }

            return max(1, $n);
        } catch (\Throwable $e) {
            return 1;
        }
    }

    /** Nombre de tabla calificado al esquema de la app (misma lógica que CapHum::getConsultaBajas). */
    private static function tblBd(string $tabla): string
    {
        $s = getenv('DB_NAME') ?: getenv('DB_ESQUEMA') ?: '__SPARTA_SECRET_REDACTED__';
        $s = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $s) ?: '__SPARTA_SECRET_REDACTED__';
        $t = preg_replace('/[^a-zA-Z0-9_]/', '', $tabla);

        return '`' . $s . '`.`' . $t . '`';
    }

    private static function personaTieneColumna(Database $db, string $columna): bool
    {
        $permitidas = ['genero', 'sexo', 'fecha_fin_induccion'];
        if (!in_array($columna, $permitidas, true)) {
            return false;
        }
        try {
            $c = str_replace('`', '', $columna);
            $tp = self::tblBd('persona');
            $db->queryOne("SELECT p.`{$c}` FROM {$tp} p LIMIT 0");

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Convierte promedio de días en etiqueta "X años Y meses" (aprox.). */
    private static function antiguedadLabelDesdeDiasPromedio(float $avgDias): string
    {
        if ($avgDias <= 0) {
            return '0 años 0 meses';
        }
        $totalMeses = (int) round($avgDias / 30.437);
        $y = intdiv($totalMeses, 12);
        $m = $totalMeses % 12;

        return $y . ' años ' . $m . ' meses';
    }

    /**
     * @return array{success: bool, datos?: array<string, mixed>, error?: string}
     */
    public static function getDatosPanel(
        int $anio,
        int $mes,
        int $semana,
        ?string $fechaIniCal = null,
        ?string $fechaFinCal = null,
        ?int $idDireccion = null,
        ?int $idArea = null,
        ?int $idDepartamento = null,
        ?int $idPuesto = null,
        ?int $idEmpresa = null
    ): array
    {
        try {
            $db = new Database();
            $rango = self::rangoDesdeCalendario($fechaIniCal, $fechaFinCal)
                ?? self::rangoMesSemana($anio, $mes, $semana);
            $fi = $rango['fecha_ini'];
            $ff = $rango['fecha_fin'];
            /*
             * PDO con ATTR_EMULATE_PREPARES=false: en una misma sentencia cada placeholder debe ser único.
             * Si se repite :ff o :fi, MySQL/PDO falla y scalarInt/query* devuelve 0 (silencioso) → KPI en ceros.
             */
            $paramsRango = [
                'fi' => $fi,
                'ff' => $ff,
                'ff_hi' => $ff,
                'ff_hc_ing' => $ff,
                'ff_ant' => $ff,
                'ff_90a' => $ff,
                'ff_90b' => $ff,
                'ff_prb' => $ff,
                'ff_aus' => $ff,
            ];
            $paramsAusSum = [
                'fi_a' => $fi, 'ff_a' => $ff,
                'fi_b' => $fi, 'ff_b' => $ff,
                'fi_c' => $fi, 'ff_c' => $ff,
            ];

            $tp = self::tblBd('persona');
            $tap = self::tblBd('asigna_puesto');
            $tpu = self::tblBd('puesto');
            $td = self::tblBd('departamento');
            $tdo = self::tblBd('departamento_organizacional');
            $tad = self::tblBd('asigna_direcciones');
            $tbp = self::tblBd('baja_persona');
            $tcnd = self::tblBd('candidatos');
            $tmw = self::tblBd('asigna_modulo_web');
            $trg = self::tblBd('reingresos');
            $tpa = self::tblBd('paises');
            $taus = self::tblBd('ausencia');
            $tem = self::tblBd('rrhh_empresas');

            // Misma idea que Gestión (CapHum::getGestoresParaReporte): no contar «Baja»; activo = texto case-insensitive.
            $sqlNoBaja = '(p.estatus IS NULL OR LOWER(TRIM(COALESCE(p.estatus,\'\'))) <> \'baja\')';
            $sqlActivo = "LOWER(TRIM(COALESCE(p.estatus,''))) = 'activo'";
            $sqlIngHastaFfHi = '(p.fecha_ingreso IS NULL OR p.fecha_ingreso IN (\'0000-00-00\',\'0000-00-00 00:00:00\') OR DATE(p.fecha_ingreso) <= :ff_hi)';
            $sqlIngEnRango = '(p.fecha_ingreso IS NOT NULL
                AND p.fecha_ingreso NOT IN (\'0000-00-00\',\'0000-00-00 00:00:00\')
                AND DATE(p.fecha_ingreso) BETWEEN :fi AND :ff)';
            $idDireccion = ($idDireccion !== null && $idDireccion > 0) ? (int) $idDireccion : null;
            $idArea = ($idArea !== null && $idArea > 0) ? (int) $idArea : null;
            $idDepartamento = ($idDepartamento !== null && $idDepartamento > 0) ? (int) $idDepartamento : null;
            $idPuesto = ($idPuesto !== null && $idPuesto > 0) ? (int) $idPuesto : null;
            $idEmpresa = ($idEmpresa !== null && $idEmpresa > 0) ? (int) $idEmpresa : null;
            $sqlFiltroPersona = '';
            if ($idEmpresa !== null) {
                $sqlFiltroPersona .= ' AND COALESCE(p.id_empresa, 1) = :f_id_empresa';
                $paramsRango['f_id_empresa'] = $idEmpresa;
                $paramsAusSum['f_id_empresa'] = $idEmpresa;
            }
            if ($idDireccion !== null || $idArea !== null || $idDepartamento !== null || $idPuesto !== null) {
                $sqlFiltroPersona = '
                  AND EXISTS (
                      SELECT 1
                      FROM ' . $tap . ' apf
                      INNER JOIN (
                          SELECT id_persona, MAX(id) AS mid
                          FROM ' . $tap . '
                          GROUP BY id_persona
                      ) apm2 ON apm2.id_persona = apf.id_persona AND apm2.mid = apf.id
                      INNER JOIN ' . $tpu . ' puf ON puf.id = apf.id_puesto
                      LEFT JOIN ' . $td . ' df ON df.id = puf.departamento_id
                      LEFT JOIN ' . $tdo . ' af ON af.id = df.id_departamento_organizacional
                      LEFT JOIN ' . $tad . ' adf ON adf.id_departamento_organizacional = af.id AND COALESCE(adf.activo, 1) = 1
                      WHERE apf.id_persona = p.id';
                if ($idDireccion !== null) {
                    $sqlFiltroPersona .= ' AND adf.id_direccion = :f_id_direccion';
                    $paramsRango['f_id_direccion'] = $idDireccion;
                }
                if ($idArea !== null) {
                    $sqlFiltroPersona .= ' AND af.id = :f_id_area';
                    $paramsRango['f_id_area'] = $idArea;
                }
                if ($idDepartamento !== null) {
                    $sqlFiltroPersona .= ' AND df.id = :f_id_departamento';
                    $paramsRango['f_id_departamento'] = $idDepartamento;
                }
                if ($idPuesto !== null) {
                    $sqlFiltroPersona .= ' AND puf.id = :f_id_puesto';
                    $paramsRango['f_id_puesto'] = $idPuesto;
                }
                $sqlFiltroPersona .= '
                  )';
            }
            $sqlExFantasma = UsuarioFantasmaReporteria::sqlExcluirPersona('p')
                . self::sqlExcluirPersonaExterna('p')
                . $sqlFiltroPersona;
            foreach (['f_id_direccion', 'f_id_area', 'f_id_departamento', 'f_id_puesto'] as $paramFiltro) {
                if (array_key_exists($paramFiltro, $paramsRango)) {
                    $paramsAusSum[$paramFiltro] = $paramsRango[$paramFiltro];
                }
            }

            $sqlHeadcountBase = '
                FROM ' . $tp . ' p
                WHERE ' . $sqlNoBaja . '
                  AND ' . $sqlIngHastaFfHi . $sqlExFantasma;
            // Plantilla al cierre del periodo (excluye baja formal; ingreso hasta último día): usada en tasas por periodo.
            $headcountPlantillaCierre = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c ' . $sqlHeadcountBase,
                $paramsRango
            );
            $empleadosActivosCierre = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c ' . $sqlHeadcountBase . ' AND ' . $sqlActivo,
                $paramsRango
            );
            $sqlApActivoUltimo = '
                 INNER JOIN (
                     SELECT apx.id_persona, apx.id_puesto
                     FROM ' . $tap . ' apx
                     INNER JOIN (
                         SELECT id_persona, MAX(id) AS mid
                         FROM ' . $tap . '
                         GROUP BY id_persona
                     ) apm ON apm.id_persona = apx.id_persona AND apm.mid = apx.id
                 ) ap ON ap.id_persona = p.id
                 INNER JOIN ' . $tpu . ' pu ON pu.id = ap.id_puesto
                 LEFT JOIN ' . $td . ' d ON d.id = pu.departamento_id
                 LEFT JOIN ' . $tdo . ' a ON a.id = d.id_departamento_organizacional
                 LEFT JOIN ' . $tad . ' ad ON ad.id_departamento_organizacional = a.id AND COALESCE(ad.activo, 1) = 1';
            $sqlFiltroEstructuraJoin = '';
            // El filtro estructural ya se aplica en $sqlExFantasma con el puesto actual.
            // Repetir los mismos placeholders aquÃ­ puede romper PDO con prepares nativos.

            $totalDirecciones = self::scalarInt(
                $db,
                'SELECT COUNT(DISTINCT ad.id_direccion) AS c
                 FROM ' . $tp . ' p' . $sqlApActivoUltimo . '
                 WHERE ' . $sqlActivo . '
                   AND ' . $sqlIngHastaFfHi . $sqlExFantasma . $sqlFiltroEstructuraJoin . '
                   AND ad.id_direccion IS NOT NULL',
                $paramsRango
            );
            $totalAreas = self::scalarInt(
                $db,
                'SELECT COUNT(DISTINCT a.id) AS c
                 FROM ' . $tp . ' p' . $sqlApActivoUltimo . '
                 WHERE ' . $sqlActivo . '
                   AND ' . $sqlIngHastaFfHi . $sqlExFantasma . $sqlFiltroEstructuraJoin . '
                   AND a.id IS NOT NULL',
                $paramsRango
            );
            $totalDepartamentos = self::scalarInt(
                $db,
                'SELECT COUNT(DISTINCT pu.departamento_id) AS c
                 FROM ' . $tp . ' p' . $sqlApActivoUltimo . '
                 WHERE ' . $sqlActivo . '
                   AND ' . $sqlIngHastaFfHi . $sqlExFantasma . $sqlFiltroEstructuraJoin,
                $paramsRango
            );
            $puestosUnicos = self::scalarInt(
                $db,
                'SELECT COUNT(DISTINCT pu.id) AS c
                 FROM ' . $tp . ' p' . $sqlApActivoUltimo . '
                 WHERE ' . $sqlActivo . '
                   AND ' . $sqlIngHastaFfHi . $sqlExFantasma . $sqlFiltroEstructuraJoin,
                $paramsRango
            );

            $hcActivoCierre = "
                  AND (p.fecha_ingreso IS NULL OR p.fecha_ingreso IN ('0000-00-00','0000-00-00 00:00:00') OR DATE(p.fecha_ingreso) <= :ff_hc_ing)";

            $ingresos = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c FROM ' . $tp . ' p
                 WHERE p.fecha_ingreso IS NOT NULL
                   AND p.fecha_ingreso NOT IN (\'0000-00-00\',\'0000-00-00 00:00:00\')
                   AND DATE(p.fecha_ingreso) BETWEEN :fi AND :ff' . $sqlExFantasma,
                $paramsRango
            );

            $bajas = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c
                 FROM ' . $tbp . ' bp
                 INNER JOIN ' . $tp . ' p ON p.id = bp.id_persona
                 WHERE DATE(bp.fecha_baja) BETWEEN :fi AND :ff' . $sqlExFantasma,
                $paramsRango
            );

            $reingresos = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c
                 FROM ' . $trg . ' r
                 INNER JOIN ' . $tp . ' p ON p.id = r.id_persona
                 WHERE DATE(r.fecha_reingreso) BETWEEN :fi AND :ff' . $sqlExFantasma,
                $paramsRango
            );

            $denRot = $empleadosActivosCierre > 0 ? $empleadosActivosCierre : 1;
            $rotacionPct = round(100.0 * ($bajas / $denRot), 1);
            if ($rotacionPct <= 5.0) {
                $rotacionBadge = 'bg-success';
                $rotacionBadgeText = 'Controlada';
                $rotacionAyuda = "Controlada\n\n"
                    . 'La rotación se mantiene en un nivel bajo y dentro de lo esperado. Las bajas del periodo no representan una alerta relevante, aunque conviene seguir observando su comportamiento para confirmar que la tendencia se conserve estable.';
            } elseif ($rotacionPct <= 15.0) {
                $rotacionBadge = 'bg-warning text-dark';
                $rotacionBadgeText = 'Moderada';
                $rotacionAyuda = "Moderada\n\n"
                    . 'La rotación presenta un nivel intermedio: ya hay más bajas de las deseadas, pero todavía no se considera un foco crítico. Es recomendable revisar las causas de salida y detectar si el comportamiento se concentra en alguna área, puesto o grupo específico.';
            } else {
                $rotacionBadge = 'bg-danger';
                $rotacionBadgeText = 'Elevada';
                $rotacionAyuda = "Elevada\n\n"
                    . 'La rotación está en un nivel alto y puede reflejar una fuga importante de personal. Conviene analizar de inmediato las causas, identificar áreas con mayor incidencia y definir acciones con Capital Humano o la dirección para contenerla.';
            }

            $vacantesAbiertas = self::scalarInt(
                $db,
                'SELECT COUNT(DISTINCT CONCAT(IFNULL(c.id_departamento, 0), \'-\', IFNULL(c.id_puesto, 0))) AS c
                 FROM ' . $tcnd . ' c
                 WHERE c.estatus IN (\'Por evaluar\',\'En entrevista\',\'Validado\')',
                []
            );

            $candidatosActivos = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c FROM ' . $tcnd . ' c
                 WHERE c.estatus IN (\'Por evaluar\',\'En entrevista\',\'Validado\')',
                []
            );

            $selBadge = $candidatosActivos > 10 ? 'bg-danger' : 'bg-info text-dark';
            $selBadgeText = $candidatosActivos > 10 ? 'Alta demanda' : 'En flujo';

            $contrataciones = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c FROM ' . $tcnd . ' c
                 WHERE c.estatus = \'Contratado\'
                   AND DATE(COALESCE(c.fecha_actualizacion, c.fecha_registro)) BETWEEN :fi AND :ff',
                $paramsRango
            );

            $diasPromedio = self::scalarFloat(
                $db,
                'SELECT AVG(DATEDIFF(COALESCE(c.fecha_actualizacion, c.fecha_registro), c.fecha_registro)) AS v
                 FROM ' . $tcnd . ' c
                 WHERE c.estatus = \'Contratado\'
                   AND DATE(COALESCE(c.fecha_actualizacion, c.fecha_registro)) BETWEEN :fi AND :ff',
                $paramsRango
            );

            $induccionProgreso = self::scalarInt(
                $db,
                'SELECT COUNT(DISTINCT am.usuario_id) AS c
                 FROM ' . $tmw . ' am
                 INNER JOIN ' . $tp . ' p ON p.id = am.usuario_id
                 WHERE am.modulo_web_id = :mid
                   AND ' . $sqlActivo . $sqlExFantasma . $hcActivoCierre,
                array_merge($paramsRango, ['mid' => self::MODULO_ONBOARDING_WEB])
            );

            $induccionCompletados = self::scalarInt(
                $db,
                'SELECT COUNT(DISTINCT p.id) AS c
                 FROM ' . $tp . ' p
                 WHERE ' . $sqlActivo . $sqlExFantasma . '
                   AND DATE(p.fecha_ingreso) BETWEEN :fi AND :ff
                   AND NOT EXISTS (
                       SELECT 1 FROM ' . $tmw . ' am
                       WHERE am.usuario_id = p.id AND am.modulo_web_id = :mid
                   )' . $hcActivoCierre,
                array_merge($paramsRango, ['mid' => self::MODULO_ONBOARDING_WEB])
            );

            $tasaAprobacion = self::scalarFloat(
                $db,
                'SELECT (100.0 * SUM(CASE WHEN c.estatus IN (\'Contratado\',\'Validado\') THEN 1 ELSE 0 END) / NULLIF(COUNT(*), 0)) AS v
                 FROM ' . $tcnd . ' c
                 WHERE DATE(c.fecha_registro) BETWEEN :fi AND :ff',
                $paramsRango
            );

            // --- Plantilla & estructura (sede / género / antigüedad / nuevos 90 días / bajas 90 días) ---
            $plantillaSedeTop = [];
            $plantillaTotalSedes = 0;
            $rowsSede = self::queryAllSafe(
                $db,
                'SELECT COALESCE(pa.nombre, \'Sin sede\') AS nombre_sede, COUNT(*) AS cnt
                 FROM ' . $tp . ' p
                 LEFT JOIN ' . $tpa . ' pa ON pa.id = p.id_pais
                 WHERE ' . $sqlActivo . $sqlExFantasma . $hcActivoCierre . '
                 GROUP BY p.id_pais, pa.nombre
                 ORDER BY cnt DESC
                 LIMIT 3',
                $paramsRango
            );
            foreach ($rowsSede as $row) {
                $plantillaSedeTop[] = [
                    'nombre' => (string) ($row['nombre_sede'] ?? ''),
                    'cnt' => (int) ($row['cnt'] ?? 0),
                ];
            }
            $plantillaTotalSedes = self::scalarInt(
                $db,
                'SELECT COUNT(DISTINCT p.id_pais) AS c FROM ' . $tp . ' p WHERE ' . $sqlActivo . $sqlExFantasma . $hcActivoCierre,
                $paramsRango
            );

            // Resumen ejecutivo por compañía. Los nombres de presentación se resuelven en la vista
            // para conservar la fuente legal (rrhh_empresas) sin duplicar catálogos en BD.
            $plantillaPorEmpresa = self::queryAllSafe(
                $db,
                'SELECT COALESCE(p.id_empresa, 1) AS id_empresa,
                        COALESCE(NULLIF(TRIM(em.nombre_comercial), \'\'), \'MaxiKash\') AS nombre,
                        COUNT(*) AS activos,
                        SUM(CASE WHEN p.fecha_ingreso IS NOT NULL AND DATE(p.fecha_ingreso) BETWEEN :fi AND :ff THEN 1 ELSE 0 END) AS altas
                 FROM ' . $tp . ' p
                 LEFT JOIN ' . $tem . ' em ON em.id = p.id_empresa
                 WHERE ' . $sqlActivo . '
                   AND ' . $sqlIngHastaFfHi . $sqlExFantasma . '
                 GROUP BY p.id_empresa, em.nombre_comercial
                 ORDER BY activos DESC, nombre ASC',
                $paramsRango
            );
            $bajasPorEmpresa = self::queryAllSafe(
                $db,
                'SELECT COALESCE(p.id_empresa, 1) AS id_empresa, COUNT(*) AS bajas
                 FROM ' . $tbp . ' bp
                 INNER JOIN ' . $tp . ' p ON p.id = bp.id_persona
                 WHERE DATE(bp.fecha_baja) BETWEEN :fi AND :ff' . $sqlExFantasma . '
                 GROUP BY p.id_empresa',
                $paramsRango
            );
            $mapaBajasEmpresa = [];
            foreach ($bajasPorEmpresa as $bajaEmpresa) {
                $mapaBajasEmpresa[(int)($bajaEmpresa['id_empresa'] ?? 0)] = (int)($bajaEmpresa['bajas'] ?? 0);
            }
            foreach ($plantillaPorEmpresa as &$empresa) {
                $idEmpresaFila = (int)($empresa['id_empresa'] ?? 0);
                $empresa['activos'] = (int)($empresa['activos'] ?? 0);
                $empresa['altas'] = (int)($empresa['altas'] ?? 0);
                $empresa['bajas'] = $mapaBajasEmpresa[$idEmpresaFila] ?? 0;
                $empresa['neto'] = $empresa['altas'] - $empresa['bajas'];
                $empresa['rotacion_pct'] = $empresa['activos'] > 0 ? round(100 * $empresa['bajas'] / $empresa['activos'], 1) : 0.0;
            }
            unset($empresa);

            $plantillaOmitGenero = true;
            $plantillaGeneroH = 0;
            $plantillaGeneroM = 0;
            $plantillaGeneroBadge = '';
            $colGen = null;
            if (self::personaTieneColumna($db, 'genero')) {
                $colGen = 'genero';
            } elseif (self::personaTieneColumna($db, 'sexo')) {
                $colGen = 'sexo';
            }
            if ($colGen !== null) {
                $plantillaOmitGenero = false;
                $plantillaGeneroH = self::scalarInt(
                    $db,
                    "SELECT COUNT(*) AS c FROM {$tp} p
                     WHERE {$sqlActivo}{$sqlExFantasma}
                       AND (
                         LOWER(TRIM(p.`{$colGen}`)) IN ('m','masculino','h','hombre','hombre ','male')
                         OR LOWER(TRIM(p.`{$colGen}`)) LIKE 'masc%'
                       )" . $hcActivoCierre,
                    $paramsRango
                );
                $plantillaGeneroM = self::scalarInt(
                    $db,
                    "SELECT COUNT(*) AS c FROM {$tp} p
                     WHERE {$sqlActivo}{$sqlExFantasma}
                       AND (
                         LOWER(TRIM(p.`{$colGen}`)) IN ('f','femenino','mujer','female')
                         OR LOWER(TRIM(p.`{$colGen}`)) LIKE 'femen%'
                       )" . $hcActivoCierre,
                    $paramsRango
                );
                $plantillaGeneroBadge = $plantillaGeneroH >= $plantillaGeneroM ? 'Hombres' : 'Mujeres';
            }

            $avgDiasAntig = self::scalarFloat(
                $db,
                'SELECT AVG(DATEDIFF(:ff_ant, DATE(p.fecha_ingreso))) AS v
                 FROM ' . $tp . ' p
                 WHERE ' . $sqlActivo . $sqlExFantasma . ' AND p.fecha_ingreso IS NOT NULL' . $hcActivoCierre,
                $paramsRango
            );
            $plantillaAntigN = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c
                 FROM ' . $tp . ' p
                 WHERE ' . $sqlActivo . $sqlExFantasma . ' AND p.fecha_ingreso IS NOT NULL' . $hcActivoCierre,
                $paramsRango
            );
            $plantillaAntigLabel = self::antiguedadLabelDesdeDiasPromedio($avgDiasAntig);
            $plantillaNuevos90Desde = date('Y-m-d', strtotime($ff . ' -89 days'));

            $plantillaEmpleadosNuevos90 = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c FROM ' . $tp . ' p
                 WHERE ' . $sqlActivo . $sqlExFantasma . '
                   AND p.fecha_ingreso IS NOT NULL
                   AND p.fecha_ingreso NOT IN (\'0000-00-00\',\'0000-00-00 00:00:00\')
                   AND DATE(p.fecha_ingreso) BETWEEN DATE_SUB(:ff_90a, INTERVAL 89 DAY) AND :ff_90b' . $hcActivoCierre,
                $paramsRango
            );

            $plantillaEmpleadosBajas90 = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c
                 FROM ' . $tbp . ' bp
                 INNER JOIN ' . $tp . ' p ON p.id = bp.id_persona
                 WHERE DATE(bp.fecha_baja) BETWEEN DATE_SUB(:ff_90a, INTERVAL 89 DAY) AND :ff_90b' . $sqlExFantasma,
                $paramsRango
            );

            $onbEnPrueba = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c FROM ' . $tp . ' p
                 WHERE ' . $sqlActivo . $sqlExFantasma . '
                   AND p.fecha_ingreso IS NOT NULL
                   AND DATEDIFF(:ff_prb, DATE(p.fecha_ingreso)) < 90' . $hcActivoCierre,
                $paramsRango
            );

            // Criterio alineado al panel: "completa" = sin módulo web 44 (inducción cerrada en sistema); "pendiente" = con módulo asignado.
            $onbCompletaActivos = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c FROM ' . $tp . ' p
                 WHERE ' . $sqlActivo . $sqlExFantasma . '
                   AND NOT EXISTS (
                       SELECT 1 FROM ' . $tmw . ' am
                       WHERE am.usuario_id = p.id AND am.modulo_web_id = :mid
                   )' . $hcActivoCierre,
                array_merge($paramsRango, ['mid' => self::MODULO_ONBOARDING_WEB])
            );
            $onbPendienteActivos = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c FROM ' . $tp . ' p
                 INNER JOIN ' . $tmw . ' am ON am.usuario_id = p.id AND am.modulo_web_id = :mid
                 WHERE ' . $sqlActivo . $sqlExFantasma . $hcActivoCierre,
                array_merge($paramsRango, ['mid' => self::MODULO_ONBOARDING_WEB])
            );

            $omitTiempoInduccion = true;
            $onbDiasPromInduccion = 0.0;
            if (self::personaTieneColumna($db, 'fecha_fin_induccion')) {
                $onbDiasPromInduccion = self::scalarFloat(
                    $db,
                    'SELECT AVG(DATEDIFF(DATE(p.fecha_fin_induccion), DATE(p.fecha_ingreso))) AS v
                     FROM ' . $tp . ' p
                     WHERE ' . $sqlActivo . $sqlExFantasma . '
                       AND p.fecha_ingreso IS NOT NULL
                       AND p.fecha_fin_induccion IS NOT NULL
                       AND DATE(p.fecha_fin_induccion) BETWEEN :fi AND :ff' . $hcActivoCierre,
                    $paramsRango
                );
                $omitTiempoInduccion = false;
            }

            $ingresosInduccionCompletosPeriodo = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c FROM ' . $tp . ' p
                 WHERE ' . $sqlActivo . $sqlExFantasma . '
                   AND DATE(p.fecha_ingreso) BETWEEN :fi AND :ff
                   AND NOT EXISTS (
                       SELECT 1 FROM ' . $tmw . ' am
                       WHERE am.usuario_id = p.id AND am.modulo_web_id = :mid
                   )' . $hcActivoCierre,
                array_merge($paramsRango, ['mid' => self::MODULO_ONBOARDING_WEB])
            );
            $onbPctInduccionCompleta = $ingresos > 0
                ? round(100.0 * $ingresosInduccionCompletosPeriodo / $ingresos, 1)
                : 0.0;

            // --- Ausentismo (tabla ausencia) ---
            $omitAusentismo = false;
            $ausDiasTotal = 0;
            $ausEmpleados3mas = 0;
            $ausSinAusencia = 0;
            $ausTasaPct = 0.0;
            $diasHabilesRango = self::diasHabilesRango($fi, $ff);
            try {
                $db->queryOne('SELECT id FROM ' . $taus . ' LIMIT 1');
            } catch (\Throwable $e) {
                $omitAusentismo = true;
            }
            if (!$omitAusentismo) {
                $ausDiasTotal = self::scalarInt(
                    $db,
                    "SELECT COALESCE(SUM(
                        CASE
                            WHEN LEAST(IFNULL(DATE(a.fecha_fin), DATE(a.fecha_inicio)), :ff_a)
                                 >= GREATEST(DATE(a.fecha_inicio), :fi_a)
                            THEN DATEDIFF(
                                LEAST(IFNULL(DATE(a.fecha_fin), DATE(a.fecha_inicio)), :ff_b),
                                GREATEST(DATE(a.fecha_inicio), :fi_b)
                            ) + 1
                            ELSE 0
                        END
                    ), 0) AS c
                    FROM {$taus} a
                    INNER JOIN {$tp} p ON p.id = a.id_persona
                    WHERE IFNULL(a.activo, 1) = 1
                      AND DATE(a.fecha_inicio) <= :ff_c
                      AND DATE(IFNULL(a.fecha_fin, a.fecha_inicio)) >= :fi_c" . $sqlExFantasma,
                    $paramsAusSum
                );
                $ausEmpleados3mas = self::scalarInt(
                    $db,
                    "SELECT COUNT(*) AS c FROM (
                        SELECT a.id_persona
                        FROM {$taus} a
                        INNER JOIN {$tp} p ON p.id = a.id_persona
                        WHERE IFNULL(a.activo, 1) = 1
                          AND DATE(a.fecha_inicio) <= :ff
                          AND DATE(IFNULL(a.fecha_fin, a.fecha_inicio)) >= :fi" . $sqlExFantasma . "
                        GROUP BY a.id_persona
                        HAVING COUNT(*) >= 3
                    ) t",
                    $paramsRango
                );
                $ausSinAusencia = self::scalarInt(
                    $db,
                    'SELECT COUNT(*) AS c
                     FROM ' . $tp . ' p
                     WHERE ' . $sqlActivo . $sqlExFantasma . '
                       AND NOT EXISTS (
                           SELECT 1 FROM ' . $taus . ' a
                           WHERE a.id_persona = p.id
                             AND IFNULL(a.activo, 1) = 1
                             AND DATE(a.fecha_inicio) <= :ff_aus
                             AND DATE(IFNULL(a.fecha_fin, a.fecha_inicio)) >= :fi
                       )' . $hcActivoCierre,
                    $paramsRango
                );
                $denTasa = $diasHabilesRango * max(1, $empleadosActivosCierre);
                $ausTasaPct = $denTasa > 0 ? round(100.0 * ($ausDiasTotal / $denTasa), 1) : 0.0;
            }

            // --- Estructura operativa ---
            // Agente Call Center real: nombre de puesto alineado a CapHum (celula 2), sin el LIKE genérico «%agente%».
            // Una fila de asignación activa por persona (MAX id) para no duplicar ni mezclar puestos viejos.
            // Última fila de asigna_puesto por persona (como en listados); sin filtro «activo» por si la columna no existe.
            $opAgentesCall = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c
                 FROM ' . $tp . ' p' . $sqlApActivoUltimo . '
                 WHERE ' . $sqlActivo . $sqlExFantasma . '
                   AND (
                     LOWER(TRIM(pu.nombre)) = \'agente call center\'
                     OR (
                       LOWER(pu.nombre) LIKE \'%call center%\'
                       AND LOWER(pu.nombre) LIKE \'%agente%\'
                       AND LOWER(pu.nombre) NOT LIKE \'%supervis%\'
                    )
                  )' . $hcActivoCierre . $sqlFiltroEstructuraJoin,
                $paramsRango
            );
            $opSupervisores = self::scalarInt(
                $db,
                'SELECT COUNT(*) AS c
                 FROM ' . $tp . ' p' . $sqlApActivoUltimo . '
                 WHERE ' . $sqlActivo . $sqlExFantasma . ' AND IFNULL(pu.es_jefe, 0) = 1' . $hcActivoCierre . $sqlFiltroEstructuraJoin,
                $paramsRango
            );
            $opRatioX = ($opSupervisores > 0 && $opAgentesCall > 0)
                ? (int) round($opAgentesCall / $opSupervisores)
                : 0;
            $opRatioStr = ($opSupervisores > 0 && $opAgentesCall > 0)
                ? ('1 : ' . $opRatioX)
                : '—';

            $opDeptoTopNombre = '';
            $opDeptoTopCnt = 0;
            $rowDepto = self::queryOneSafe(
                $db,
                'SELECT d.nombre AS nombre_depto, COUNT(*) AS cnt
                 FROM ' . $tp . ' p' . $sqlApActivoUltimo . '
                 WHERE ' . $sqlActivo . $sqlExFantasma . $hcActivoCierre . $sqlFiltroEstructuraJoin . '
                 GROUP BY d.id, d.nombre
                 ORDER BY cnt DESC
                 LIMIT 1',
                $paramsRango
            );
            if (is_array($rowDepto)) {
                $opDeptoTopNombre = (string) ($rowDepto['nombre_depto'] ?? '');
                $opDeptoTopCnt = (int) ($rowDepto['cnt'] ?? 0);
            }

            $rowsPlantDepto = self::queryAllSafe(
                $db,
                'SELECT COALESCE(NULLIF(TRIM(d.nombre), \'\'), \'Sin departamento\') AS nombre, COUNT(*) AS cnt
                 FROM ' . $tp . ' p' . $sqlApActivoUltimo . '
                 WHERE ' . $sqlActivo . $sqlExFantasma . $hcActivoCierre . $sqlFiltroEstructuraJoin . '
                 GROUP BY d.id, d.nombre
                 ORDER BY cnt DESC',
                $paramsRango
            );
            $plantillaPorDepto = [];
            $maxSlices = 20;
            $nPlantDept = count($rowsPlantDepto);
            if ($nPlantDept === 0) {
                // sin filas
            } elseif ($nPlantDept <= $maxSlices) {
                foreach ($rowsPlantDepto as $r) {
                    $plantillaPorDepto[] = [
                        'nombre' => (string) ($r['nombre'] ?? '—'),
                        'cnt' => (int) ($r['cnt'] ?? 0),
                    ];
                }
            } else {
                for ($i = 0; $i < $maxSlices - 1; $i++) {
                    $r = $rowsPlantDepto[$i];
                    $plantillaPorDepto[] = [
                        'nombre' => (string) ($r['nombre'] ?? '—'),
                        'cnt' => (int) ($r['cnt'] ?? 0),
                    ];
                }
                $otrosSum = 0;
                for ($i = $maxSlices - 1; $i < $nPlantDept; $i++) {
                    $otrosSum += (int) ($rowsPlantDepto[$i]['cnt'] ?? 0);
                }
                if ($otrosSum > 0) {
                    $plantillaPorDepto[] = ['nombre' => 'Otros', 'cnt' => $otrosSum];
                }
            }

            $datos = [
                'periodo_label' => $rango['periodo_label'],
                'fecha_ini' => $fi,
                'fecha_fin' => $ff,
                // KPIs superiores alineados al rango filtrado.
                'total_empleados' => $headcountPlantillaCierre,
                'plantilla_cierre_total' => $headcountPlantillaCierre,
                'empleados_activos' => $empleadosActivosCierre,
                'empleados_baja' => $bajas,
                'total_direcciones' => $totalDirecciones,
                'total_departamentos' => $totalDepartamentos,
                'total_areas' => $totalAreas,
                'puestos_unicos' => $puestosUnicos,
                'ingresos' => $ingresos,
                'bajas' => $bajas,
                'reingresos' => $reingresos,
                'plantilla_por_departamento' => $plantillaPorDepto,
                'rotacion_pct' => $rotacionPct,
                'rotacion_badge_class' => $rotacionBadge,
                'rotacion_badge_text' => $rotacionBadgeText,
                'rotacion_ayuda' => $rotacionAyuda,
                'vacantes_abiertas' => $vacantesAbiertas,
                'candidatos_activos' => $candidatosActivos,
                'seleccion_badge_class' => $selBadge,
                'seleccion_badge_text' => $selBadgeText,
                'contrataciones' => $contrataciones,
                'dias_promedio_contratacion' => $diasPromedio,
                'induccion_progreso' => $induccionProgreso,
                'induccion_completados' => $induccionCompletados,
                'tasa_aprobacion_pct' => round($tasaAprobacion, 1),
                'plantilla_sede_top' => $plantillaSedeTop,
                'plantilla_por_empresa' => $plantillaPorEmpresa,
                'plantilla_total_sedes_activas' => $plantillaTotalSedes,
                'plantilla_omit_genero' => $plantillaOmitGenero,
                'plantilla_genero_hombres' => $plantillaGeneroH,
                'plantilla_genero_mujeres' => $plantillaGeneroM,
                'plantilla_genero_badge' => $plantillaGeneroBadge,
                'plantilla_antiguedad_label' => $plantillaAntigLabel,
                'plantilla_antiguedad_n' => $plantillaAntigN,
                'plantilla_empleados_nuevos_90' => $plantillaEmpleadosNuevos90,
                'plantilla_nuevos90_desde' => $plantillaNuevos90Desde,
                'plantilla_nuevos90_hasta' => $ff,
                'plantilla_empleados_bajas_90' => $plantillaEmpleadosBajas90,
                'plantilla_bajas90_desde' => $plantillaNuevos90Desde,
                'plantilla_bajas90_hasta' => $ff,
                'ausentismo_omit' => $omitAusentismo,
                'ausentismo_dias_total' => $ausDiasTotal,
                'ausentismo_empleados_3mas' => $ausEmpleados3mas,
                'ausentismo_tasa_pct' => $ausTasaPct,
                'ausentismo_sin_ausencia' => $ausSinAusencia,
                'ausentismo_dias_habiles_rango' => $diasHabilesRango,
                'onb_en_prueba' => $onbEnPrueba,
                'onb_completa_activos' => $onbCompletaActivos,
                'onb_pendiente_activos' => $onbPendienteActivos,
                'onb_omit_tiempo_induccion' => $omitTiempoInduccion,
                'onb_dias_prom_induccion' => round($onbDiasPromInduccion, 1),
                'onb_pct_induccion_completa' => $onbPctInduccionCompleta,
                'op_agentes_call' => $opAgentesCall,
                'op_supervisores' => $opSupervisores,
                'op_ratio_str' => $opRatioStr,
                'op_depto_top_nombre' => $opDeptoTopNombre,
                'op_depto_top_cnt' => $opDeptoTopCnt,
            ];

            return self::resultado(true, 'OK', $datos);
        } catch (\Throwable $e) {
            return self::resultado(false, 'Error al calcular estadísticas.', null, $e->getMessage());
        }
    }

    /**
     * Agrupa filas [{nombre, cnt}, ...] en máximo $maxSlices segmentos (último = «Otros»).
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array{nombre: string, cnt: int}>
     */
    private static function bucketDepartamentoRows(array $rows, int $maxSlices = 20): array
    {
        $maxSlices = max(2, $maxSlices);
        $out = [];
        $n = count($rows);
        if ($n === 0) {
            return [];
        }
        if ($n <= $maxSlices) {
            foreach ($rows as $r) {
                $out[] = [
                    'nombre' => (string) ($r['nombre'] ?? '—'),
                    'cnt' => (int) ($r['cnt'] ?? 0),
                ];
            }

            return $out;
        }
        for ($i = 0; $i < $maxSlices - 1; $i++) {
            $r = $rows[$i];
            $out[] = [
                'nombre' => (string) ($r['nombre'] ?? '—'),
                'cnt' => (int) ($r['cnt'] ?? 0),
            ];
        }
        $otros = 0;
        for ($i = $maxSlices - 1; $i < $n; $i++) {
            $otros += (int) ($rows[$i]['cnt'] ?? 0);
        }
        if ($otros > 0) {
            $out[] = ['nombre' => 'Otros', 'cnt' => $otros];
        }

        return $out;
    }

    /**
     * Catálogo para filtros encadenados: Área -> Departamento -> Puesto.
     *
     * @return array{success: bool, datos?: array<string, mixed>, error?: string}
     */
    public static function getFiltrosEstructura(?int $idDireccion = null, ?int $idArea = null, ?int $idDepartamento = null, ?int $idEmpresa = null): array
    {
        try {
            $db = new Database();
            $tdir = self::tblBd('direcciones_organizacion');
            $tad = self::tblBd('asigna_direcciones');
            $tdo = self::tblBd('departamento_organizacional');
            $td = self::tblBd('departamento');
            $tpu = self::tblBd('puesto');
            $tem = self::tblBd('rrhh_empresas');

            $idDireccion = ($idDireccion !== null && $idDireccion > 0) ? (int) $idDireccion : null;
            $idArea = ($idArea !== null && $idArea > 0) ? (int) $idArea : null;
            $idDepartamento = ($idDepartamento !== null && $idDepartamento > 0) ? (int) $idDepartamento : null;
            $idEmpresa = ($idEmpresa !== null && $idEmpresa > 0) ? (int) $idEmpresa : null;

            $empresas = self::queryAllSafe(
                $db,
                'SELECT em.id, TRIM(em.nombre_comercial) AS nombre
                 FROM ' . $tem . ' em
                 WHERE NULLIF(TRIM(em.nombre_comercial), \'\') IS NOT NULL
                 ORDER BY em.nombre_comercial ASC',
                []
            );

            $sqlDireccionesEmpresa = '';
            $paramsDirecciones = [];
            if ($idEmpresa !== null) {
                $sqlDireccionesEmpresa = ' AND dir.id_empresa = :id_empresa';
                $paramsDirecciones['id_empresa'] = $idEmpresa;
            }
            $direcciones = self::queryAllSafe(
                $db,
                'SELECT dir.id, TRIM(dir.nombre) AS nombre
                 FROM ' . $tdir . ' dir
                 WHERE IFNULL(dir.activo, 1) = 1
                   AND NULLIF(TRIM(dir.nombre), \'\') IS NOT NULL' . $sqlDireccionesEmpresa . '
                 ORDER BY dir.nombre ASC',
                $paramsDirecciones
            );

            $sqlAreasFiltroDireccion = '';
            $paramsAreas = [];
            if ($idEmpresa !== null) {
                $sqlAreasFiltroDireccion .= ' AND dir.id_empresa = :id_empresa';
                $paramsAreas['id_empresa'] = $idEmpresa;
            }
            if ($idDireccion !== null) {
                $sqlAreasFiltroDireccion .= ' AND ad.id_direccion = :id_direccion';
                $paramsAreas['id_direccion'] = $idDireccion;
            }

            $areas = self::queryAllSafe(
                $db,
                'SELECT a.id, TRIM(a.nombre) AS nombre
                 FROM ' . $tdo . ' a
                 INNER JOIN ' . $tad . ' ad ON ad.id_departamento_organizacional = a.id AND COALESCE(ad.activo, 1) = 1
                 INNER JOIN ' . $tdir . ' dir ON dir.id = ad.id_direccion AND IFNULL(dir.activo, 1) = 1
                 WHERE IFNULL(a.activo, 1) = 1
                   ' . $sqlAreasFiltroDireccion . '
                 ORDER BY a.nombre ASC',
                $paramsAreas
            );

            $departamentos = [];
            if ($idArea !== null) {
                $departamentos = self::queryAllSafe(
                    $db,
                    'SELECT d.id, TRIM(d.nombre) AS nombre
                     FROM ' . $td . ' d
                     WHERE d.id_departamento_organizacional = :id_area
                     ORDER BY d.nombre ASC',
                    ['id_area' => $idArea]
                );
            }

            $puestos = [];
            if ($idDepartamento !== null) {
                $puestos = self::queryAllSafe(
                    $db,
                    'SELECT pu.id, TRIM(pu.nombre) AS nombre
                     FROM ' . $tpu . ' pu
                     WHERE pu.departamento_id = :id_departamento
                     ORDER BY pu.nombre ASC',
                    ['id_departamento' => $idDepartamento]
                );
            }

            return self::resultado(true, 'OK', [
                'empresas' => $empresas,
                'direcciones' => $direcciones,
                'areas' => $areas,
                'departamentos' => $departamentos,
                'puestos' => $puestos,
            ]);
        } catch (\Throwable $e) {
            return self::resultado(false, 'Error al obtener filtros de estructura.', null, $e->getMessage());
        }
    }

    /**
     * Desglose por departamento de ingresos, bajas o reingresos en el mismo rango que el panel.
     * Departamento = del puesto de la última fila de asigna_puesto por persona (MAX id).
     *
     * @return array{success: bool, datos?: array<string, mixed>, error?: string}
     */
    public static function getMovimientoPorDepartamento(
        string $tipo,
        int $anio,
        int $mes,
        int $semana,
        ?string $fechaIniCal = null,
        ?string $fechaFinCal = null,
        ?int $idDireccion = null,
        ?int $idArea = null,
        ?int $idDepartamento = null,
        ?int $idPuesto = null
    ): array
    {
        $tipo = strtolower(trim($tipo));
        if (!in_array($tipo, ['ingresos', 'bajas', 'reingresos'], true)) {
            return self::resultado(false, 'Tipo no válido. Use ingresos, bajas o reingresos.', null);
        }
        try {
            $db = new Database();
            $rango = self::rangoDesdeCalendario($fechaIniCal, $fechaFinCal)
                ?? self::rangoMesSemana($anio, $mes, $semana);
            $fi = $rango['fecha_ini'];
            $ff = $rango['fecha_fin'];
            $params = ['fi' => $fi, 'ff' => $ff];
            $idDireccion = ($idDireccion !== null && $idDireccion > 0) ? (int) $idDireccion : null;
            $idArea = ($idArea !== null && $idArea > 0) ? (int) $idArea : null;
            $idDepartamento = ($idDepartamento !== null && $idDepartamento > 0) ? (int) $idDepartamento : null;
            $idPuesto = ($idPuesto !== null && $idPuesto > 0) ? (int) $idPuesto : null;

            $tp = self::tblBd('persona');
            $tap = self::tblBd('asigna_puesto');
            $tpu = self::tblBd('puesto');
            $td = self::tblBd('departamento');
            $tdo = self::tblBd('departamento_organizacional');
            $tad = self::tblBd('asigna_direcciones');
            $tbp = self::tblBd('baja_persona');
            $trg = self::tblBd('reingresos');
            $sqlExFantasma = UsuarioFantasmaReporteria::sqlExcluirPersona('p') . self::sqlExcluirPersonaExterna('p');
            $sqlFiltroEstructura = '';
            if ($idDireccion !== null) {
                $sqlFiltroEstructura .= ' AND ad.id_direccion = :f_id_direccion';
                $params['f_id_direccion'] = $idDireccion;
            }
            if ($idArea !== null) {
                $sqlFiltroEstructura .= ' AND d.id_departamento_organizacional = :f_id_area';
                $params['f_id_area'] = $idArea;
            }
            if ($idDepartamento !== null) {
                $sqlFiltroEstructura .= ' AND d.id = :f_id_departamento';
                $params['f_id_departamento'] = $idDepartamento;
            }
            if ($idPuesto !== null) {
                $sqlFiltroEstructura .= ' AND pu.id = :f_id_puesto';
                $params['f_id_puesto'] = $idPuesto;
            }

            $sqlJoinUltPuestoDepto = '
                 LEFT JOIN (
                     SELECT apx.id_persona, apx.id_puesto
                     FROM ' . $tap . ' apx
                     INNER JOIN (
                         SELECT id_persona, MAX(id) AS mid
                         FROM ' . $tap . '
                         GROUP BY id_persona
                     ) apm ON apm.id_persona = apx.id_persona AND apm.mid = apx.id
                 ) ap ON ap.id_persona = p.id
                 LEFT JOIN ' . $tpu . ' pu ON pu.id = ap.id_puesto
                 LEFT JOIN ' . $td . ' d ON d.id = pu.departamento_id
                 LEFT JOIN ' . $tdo . ' a ON a.id = d.id_departamento_organizacional
                 LEFT JOIN ' . $tad . ' ad ON ad.id_departamento_organizacional = a.id AND COALESCE(ad.activo, 1) = 1';

            if ($tipo === 'ingresos') {
                $sql = 'SELECT COALESCE(NULLIF(TRIM(d.nombre), \'\'), \'Sin departamento\') AS nombre, COUNT(DISTINCT p.id) AS cnt
                    FROM ' . $tp . ' p' . $sqlJoinUltPuestoDepto . '
                    WHERE p.fecha_ingreso IS NOT NULL
                      AND p.fecha_ingreso NOT IN (\'0000-00-00\',\'0000-00-00 00:00:00\')
                      AND DATE(p.fecha_ingreso) BETWEEN :fi AND :ff' . $sqlExFantasma . $sqlFiltroEstructura . '
                    GROUP BY d.id, d.nombre
                    ORDER BY cnt DESC';
            } elseif ($tipo === 'bajas') {
                $sql = 'SELECT COALESCE(NULLIF(TRIM(d.nombre), \'\'), \'Sin departamento\') AS nombre, COUNT(*) AS cnt
                    FROM ' . $tbp . ' bp
                    INNER JOIN ' . $tp . ' p ON p.id = bp.id_persona' . $sqlJoinUltPuestoDepto . '
                    WHERE DATE(bp.fecha_baja) BETWEEN :fi AND :ff' . $sqlExFantasma . $sqlFiltroEstructura . '
                    GROUP BY d.id, d.nombre
                    ORDER BY cnt DESC';
            } else {
                $sql = 'SELECT COALESCE(NULLIF(TRIM(d.nombre), \'\'), \'Sin departamento\') AS nombre, COUNT(*) AS cnt
                    FROM ' . $trg . ' r
                    INNER JOIN ' . $tp . ' p ON p.id = r.id_persona' . $sqlJoinUltPuestoDepto . '
                    WHERE DATE(r.fecha_reingreso) BETWEEN :fi AND :ff' . $sqlExFantasma . $sqlFiltroEstructura . '
                    GROUP BY d.id, d.nombre
                    ORDER BY cnt DESC';
            }

            $rows = self::queryAllSafe($db, $sql, $params);
            $porDepto = self::bucketDepartamentoRows($rows, 20);
            $total = 0;
            foreach ($porDepto as $item) {
                $total += (int) ($item['cnt'] ?? 0);
            }

            return self::resultado(true, 'OK', [
                'tipo' => $tipo,
                'fecha_ini' => $fi,
                'fecha_fin' => $ff,
                'total' => $total,
                'por_departamento' => $porDepto,
            ]);
        } catch (\Throwable $e) {
            return self::resultado(false, 'Error al calcular el desglose.', null, $e->getMessage());
        }
    }

    /**
     * Devuelve los nombres que conforman un indicador del panel, con los mismos filtros activos.
     *
     * @return array{success: bool, datos?: array<string, mixed>, error?: string}
     */
    public static function getPersonasPorIndicador(
        string $tipo,
        int $anio,
        int $mes,
        int $semana,
        ?string $fechaIniCal = null,
        ?string $fechaFinCal = null,
        ?int $idDireccion = null,
        ?int $idArea = null,
        ?int $idDepartamento = null,
        ?int $idPuesto = null,
        ?int $idEmpresa = null,
        string $busqueda = '',
        int $pagina = 1
    ): array {
        $tipo = strtolower(trim($tipo));
        if (!in_array($tipo, ['activos', 'ingresos', 'bajas', 'reingresos'], true)) {
            return self::resultado(false, 'Indicador no válido.', null);
        }

        try {
            $db = new Database();
            $rango = self::rangoDesdeCalendario($fechaIniCal, $fechaFinCal)
                ?? self::rangoMesSemana($anio, $mes, $semana);
            $fi = $rango['fecha_ini'];
            $ff = $rango['fecha_fin'];
            $pagina = max(1, min($pagina, 10000));
            $porPagina = 100;
            $offset = ($pagina - 1) * $porPagina;

            $idDireccion = ($idDireccion !== null && $idDireccion > 0) ? (int) $idDireccion : null;
            $idArea = ($idArea !== null && $idArea > 0) ? (int) $idArea : null;
            $idDepartamento = ($idDepartamento !== null && $idDepartamento > 0) ? (int) $idDepartamento : null;
            $idPuesto = ($idPuesto !== null && $idPuesto > 0) ? (int) $idPuesto : null;
            $idEmpresa = ($idEmpresa !== null && $idEmpresa > 0) ? (int) $idEmpresa : null;

            $tp = self::tblBd('persona');
            $tap = self::tblBd('asigna_puesto');
            $tpu = self::tblBd('puesto');
            $td = self::tblBd('departamento');
            $tdo = self::tblBd('departamento_organizacional');
            $tad = self::tblBd('asigna_direcciones');
            $tbp = self::tblBd('baja_persona');
            $trg = self::tblBd('reingresos');
            $params = ['fi' => $fi, 'ff' => $ff, 'ff_ingreso' => $ff];

            $sqlJoinUltimoPuesto = '
                LEFT JOIN (
                    SELECT apx.id_persona, apx.id_puesto
                    FROM ' . $tap . ' apx
                    INNER JOIN (
                        SELECT id_persona, MAX(id) AS mid
                        FROM ' . $tap . '
                        GROUP BY id_persona
                    ) apm ON apm.id_persona = apx.id_persona AND apm.mid = apx.id
                ) ap ON ap.id_persona = p.id
                LEFT JOIN ' . $tpu . ' pu ON pu.id = ap.id_puesto
                LEFT JOIN ' . $td . ' d ON d.id = pu.departamento_id
                LEFT JOIN ' . $tdo . ' a ON a.id = d.id_departamento_organizacional
                LEFT JOIN ' . $tad . ' ad ON ad.id_departamento_organizacional = a.id AND COALESCE(ad.activo, 1) = 1';

            $sqlFiltros = UsuarioFantasmaReporteria::sqlExcluirPersona('p') . self::sqlExcluirPersonaExterna('p');
            foreach ([
                'f_id_empresa' => [$idEmpresa, 'COALESCE(p.id_empresa, 1)'],
                'f_id_direccion' => [$idDireccion, 'ad.id_direccion'],
                'f_id_area' => [$idArea, 'a.id'],
                'f_id_departamento' => [$idDepartamento, 'd.id'],
                'f_id_puesto' => [$idPuesto, 'pu.id'],
            ] as $param => [$valor, $columna]) {
                if ($valor !== null) {
                    $sqlFiltros .= ' AND ' . $columna . ' = :' . $param;
                    $params[$param] = $valor;
                }
            }

            $sqlFechaEvento = 'NULL AS fecha_evento';
            if ($tipo === 'bajas') {
                $from = ' FROM ' . $tbp . ' bp INNER JOIN ' . $tp . ' p ON p.id = bp.id_persona' . $sqlJoinUltimoPuesto;
                $where = ' WHERE DATE(bp.fecha_baja) BETWEEN :fi AND :ff' . $sqlFiltros;
                $sqlFechaEvento = 'DATE(bp.fecha_baja) AS fecha_evento';
            } elseif ($tipo === 'reingresos') {
                $from = ' FROM ' . $trg . ' r INNER JOIN ' . $tp . ' p ON p.id = r.id_persona' . $sqlJoinUltimoPuesto;
                $where = ' WHERE DATE(r.fecha_reingreso) BETWEEN :fi AND :ff' . $sqlFiltros;
                $sqlFechaEvento = 'DATE(r.fecha_reingreso) AS fecha_evento';
            } else {
                $from = ' FROM ' . $tp . ' p' . $sqlJoinUltimoPuesto;
                if ($tipo === 'ingresos') {
                    $where = ' WHERE p.fecha_ingreso IS NOT NULL
                        AND p.fecha_ingreso NOT IN (\'0000-00-00\', \'0000-00-00 00:00:00\')
                        AND DATE(p.fecha_ingreso) BETWEEN :fi AND :ff' . $sqlFiltros;
                    $sqlFechaEvento = 'DATE(p.fecha_ingreso) AS fecha_evento';
                } else {
                    $where = ' WHERE LOWER(TRIM(COALESCE(p.estatus, \'\'))) = \'activo\'
                        AND (p.fecha_ingreso IS NULL OR p.fecha_ingreso IN (\'0000-00-00\', \'0000-00-00 00:00:00\') OR DATE(p.fecha_ingreso) <= :ff_ingreso)'
                        . $sqlFiltros;
                }
            }

            $busqueda = trim($busqueda);
            if ($busqueda !== '') {
                $busqueda = function_exists('mb_substr') ? mb_substr($busqueda, 0, 100) : substr($busqueda, 0, 100);
                $params['buscar_nombre'] = '%' . $busqueda . '%';
                $params['buscar_numero'] = '%' . $busqueda . '%';
                $where .= ' AND (CONCAT_WS(\' \', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom) LIKE :buscar_nombre
                    OR COALESCE(CAST(p.numero_empleado AS CHAR), \'\') LIKE :buscar_numero)';
            }

            $total = self::scalarInt($db, 'SELECT COUNT(DISTINCT p.id) AS c' . $from . $where, $params);
            $sqlLista = 'SELECT
                    p.id AS id_persona,
                    MAX(TRIM(CONCAT_WS(\' \', p.nombres, p.segundo_nombre, p.apellidop, p.apellidom))) AS nombre,
                    MAX(COALESCE(CAST(p.numero_empleado AS CHAR), \'\')) AS numero_empleado,
                    MAX(COALESCE(NULLIF(TRIM(pu.nombre), \'\'), \'Sin puesto\')) AS puesto,
                    MAX(COALESCE(NULLIF(TRIM(d.nombre), \'\'), \'Sin departamento\')) AS departamento,
                    MAX(' . str_replace(' AS fecha_evento', '', $sqlFechaEvento) . ') AS fecha_evento'
                . $from . $where . '
                    GROUP BY p.id
                    ORDER BY nombre ASC, p.id ASC
                    LIMIT ' . $porPagina . ' OFFSET ' . $offset;
            $rows = self::queryAllSafe($db, $sqlLista, $params);
            $personas = [];
            foreach ($rows as $row) {
                $personas[] = [
                    'id_persona' => (int) ($row['id_persona'] ?? 0),
                    'nombre' => trim((string) ($row['nombre'] ?? '')) ?: 'Sin nombre',
                    'numero_empleado' => (string) ($row['numero_empleado'] ?? ''),
                    'puesto' => (string) ($row['puesto'] ?? 'Sin puesto'),
                    'departamento' => (string) ($row['departamento'] ?? 'Sin departamento'),
                    'fecha_evento' => $row['fecha_evento'] ?? null,
                ];
            }

            return self::resultado(true, 'OK', [
                'tipo' => $tipo,
                'fecha_ini' => $fi,
                'fecha_fin' => $ff,
                'total' => $total,
                'pagina' => $pagina,
                'por_pagina' => $porPagina,
                'personas' => $personas,
                'hay_mas' => ($offset + count($personas)) < $total,
            ]);
        } catch (\Throwable $e) {
            return self::resultado(false, 'Error al consultar las personas del indicador.', null, $e->getMessage());
        }
    }
}
