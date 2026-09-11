<?php

namespace models;

use Core\Model;
use Core\DatabaseSegundometro;

class Condonaciones extends Model
{
    /**
     * API interna sin echo/exit para ejecutores auditables.
     */
    public static function crearOperativa(array $datos, int $idUsuario, string $nombreUsuario): array
    {
        $idCredito = (int) ($datos['id_credito'] ?? 0);
        $total = round((float) ($datos['total_condonado'] ?? 0), 2);
        $comentario = trim((string) ($datos['comentario'] ?? ''));
        if ($idCredito <= 0 || $total <= 0 || $comentario === '') {
            return ['success' => false, 'mensaje' => 'Crédito, monto y comentario son obligatorios.'];
        }

        $detalles = is_array($datos['detalles'] ?? null) ? $datos['detalles'] : [];
        $suma = 0.0;
        foreach ($detalles as $detalle) {
            $idGasto = (int) ($detalle['id_gastos_cobranza'] ?? 0);
            $monto = round((float) ($detalle['monto'] ?? 0), 2);
            if ($idGasto <= 0 || $monto <= 0) {
                return ['success' => false, 'mensaje' => 'Cada detalle requiere gasto de cobranza y monto válidos.'];
            }
            $suma += $monto;
        }
        if ($detalles && abs($suma - $total) > 0.01) {
            return ['success' => false, 'mensaje' => 'La suma de detalles no coincide con el total condonado.'];
        }

        try {
            $db = new DatabaseSegundometro();
            $idMotivo = \Models\EstadoCuenta::normalizarIdMotivoCondonacionCobranza(
                $datos['id_motivo_condonacion'] ?? 1
            );
            $db->beginTransaction();
            $ok = $db->execute(
                "INSERT INTO condonaciones_cobranza
                    (id_credito, id_motivo_condonacion, comentario, id_usuario, usuario, total_condonado, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())",
                [$idCredito, $idMotivo, mb_substr($comentario, 0, 1000), $idUsuario, $nombreUsuario, $total]
            );
            if (!$ok) {
                $db->rollback();
                return ['success' => false, 'mensaje' => 'No se pudo registrar la condonación.'];
            }
            $id = (int) $db->lastInsertId();
            foreach ($detalles as $detalle) {
                $db->execute(
                    "INSERT INTO condonaciones_cobranza_detalle
                        (id_condonacion, id_gastos_cobranza, monto)
                     VALUES (?, ?, ?)",
                    [$id, (int) $detalle['id_gastos_cobranza'], round((float) $detalle['monto'], 2)]
                );
            }
            $db->commit();
            return [
                'success' => true,
                'mensaje' => 'Condonación creada correctamente.',
                'id_condonacion' => $id,
                'id_credito' => $idCredito,
                'total_condonado' => $total,
            ];
        } catch (\Throwable $e) {
            if (isset($db) && method_exists($db, 'inTransaction') && $db->inTransaction()) {
                $db->rollback();
            }
            return ['success' => false, 'mensaje' => 'Error al registrar la condonación.', 'error' => $e->getMessage()];
        }
    }

    public static function obtenerOperativa(int $idCondonacion): ?array
    {
        if ($idCondonacion <= 0) {
            return null;
        }
        try {
            $db = new DatabaseSegundometro();
            $row = $db->queryOne(
                "SELECT id_condonacion, id_credito, id_motivo_condonacion, comentario,
                        id_usuario, usuario, total_condonado, created_at
                 FROM condonaciones_cobranza
                 WHERE id_condonacion = :id
                 LIMIT 1",
                ['id' => $idCondonacion]
            );
            if (!$row) {
                return null;
            }
            $row['detalles'] = $db->queryAll(
                "SELECT id, id_gastos_cobranza, monto
                 FROM condonaciones_cobranza_detalle
                 WHERE id_condonacion = :id
                 ORDER BY id",
                ['id' => $idCondonacion]
            ) ?: [];
            return $row;
        } catch (\Throwable $e) {
            return null;
        }
    }
    /**
     * Obtiene todas las condonaciones registradas
     */
    public static function getConsultaCondonaciones($fechaDesde = null, $fechaHasta = null)
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            echo json_encode([
                "success" => true,
                "mensaje" => "Condonaciones encontradas.",
                "datos" => self::obtenerHistorial($fechaDesde, $fechaHasta)
            ]);
        } catch (\Throwable $e) {
            error_log('Condonaciones::getConsultaCondonaciones - ' . $e->getMessage());
            echo json_encode([
                "success" => false,
                "mensaje" => "No fue posible consultar el historial de condonaciones.",
                "datos" => []
            ]);
        }

        exit;
    }

    /**
     * Devuelve una fila por movimiento de condonación. No se agrupan los
     * movimientos que pertenezcan al mismo crédito porque son eventos auditables
     * independientes.
     */
    public static function obtenerHistorial($fechaDesde = null, $fechaHasta = null): array
    {
        $db = new DatabaseSegundometro();
        $where = [];
        $params = [];

        if (self::esFechaIsoValida($fechaDesde)) {
            $where[] = 'cc.created_at >= :fecha_desde';
            $params['fecha_desde'] = $fechaDesde . ' 00:00:00';
        }
        if (self::esFechaIsoValida($fechaHasta)) {
            $where[] = 'cc.created_at < DATE_ADD(:fecha_hasta, INTERVAL 1 DAY)';
            $params['fecha_hasta'] = $fechaHasta . ' 00:00:00';
        }

        $sql = '
            SELECT
                cc.id_condonacion,
                cc.id_credito,
                cc.id_motivo_condonacion,
                cc.comentario,
                cc.total_condonado,
                cc.created_at AS fecha_solicitud,
                cc.usuario AS nombre_usuario,
                cc.id_usuario,
                (
                    SELECT COUNT(*)
                    FROM condonaciones_cobranza_detalle ccd
                    WHERE ccd.id_condonacion = cc.id_condonacion
                ) AS total_detalles
            FROM condonaciones_cobranza cc'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY cc.created_at DESC, cc.id_condonacion DESC';

        $filas = $db->queryAll($sql, $params) ?: [];
        if ($filas === []) {
            return [];
        }

        $nombres = self::obtenerNombresPorCredito($db, array_column($filas, 'id_credito'));
        $motivos = self::mapaMotivosCondonacion();

        foreach ($filas as &$fila) {
            $idCredito = self::claveCredito($fila['id_credito'] ?? '');
            $fila['nombre_colaborador'] = $nombres[$idCredito] ?? 'Sin nombre disponible';
            $fila['id_persona'] = null;
            $fila['id_cliente'] = null;
            $fila['motivo_condonacion'] = $motivos[(int) ($fila['id_motivo_condonacion'] ?? 0)]
                ?? 'Motivo no especificado';
        }
        unset($fila);

        return $filas;
    }

    private static function esFechaIsoValida($fecha): bool
    {
        if (!is_string($fecha) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return false;
        }
        $date = \DateTime::createFromFormat('!Y-m-d', $fecha);
        return $date instanceof \DateTime && $date->format('Y-m-d') === $fecha;
    }

    private static function claveCredito($idCredito): string
    {
        return trim((string) $idCredito);
    }

    private static function mapaMotivosCondonacion(): array
    {
        return [
            1 => 'Campaña Call Center',
            2 => 'Crédito liquidado',
            3 => 'Convenios',
            4 => 'Siniestros',
            5 => 'Error de sistema',
        ];
    }

    /**
     * La cartera semanal se reemplaza constantemente. Para no perder el nombre
     * al consultar movimientos antiguos se toma primero de la cartera vigente y,
     * sólo si ya no está, del histórico del Segundometro.
     */
    private static function obtenerNombresPorCredito(DatabaseSegundometro $db, array $idsCredito): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static function ($id): string {
                return self::claveCredito($id);
            },
            $idsCredito
        ), static function (string $id): bool {
            return $id !== '';
        })));

        if ($ids === []) {
            return [];
        }

        $nombres = [];
        foreach (array_chunk($ids, 300) as $bloque) {
            $placeholders = [];
            $params = [];
            foreach ($bloque as $indice => $idCredito) {
                $clave = 'credito_actual_' . $indice;
                $placeholders[] = ':' . $clave;
                $params[$clave] = $idCredito;
            }

            $filasActuales = $db->queryAll(
                'SELECT Id_credito, Nombre_cliente
                 FROM tbl_segundometro_semana
                 WHERE Id_credito IN (' . implode(', ', $placeholders) . ')',
                $params
            ) ?: [];

            foreach ($filasActuales as $fila) {
                $idCredito = self::claveCredito($fila['Id_credito'] ?? '');
                $nombre = trim((string) ($fila['Nombre_cliente'] ?? ''));
                if ($idCredito !== '' && $nombre !== '' && !isset($nombres[$idCredito])) {
                    $nombres[$idCredito] = $nombre;
                }
            }
        }

        $faltantes = array_values(array_filter($ids, static function (string $idCredito) use ($nombres): bool {
            return !isset($nombres[$idCredito]);
        }));

        foreach (array_chunk($faltantes, 300) as $bloque) {
            $placeholders = [];
            $params = [];
            foreach ($bloque as $indice => $idCredito) {
                $clave = 'credito_historico_' . $indice;
                $placeholders[] = ':' . $clave;
                $params[$clave] = $idCredito;
            }

            try {
                $filasHistoricas = $db->queryAll(
                    'SELECT Id_credito, Nombre_cliente
                     FROM tbl_segundometro_histo
                     WHERE Id_credito IN (' . implode(', ', $placeholders) . ')
                       AND NULLIF(TRIM(Nombre_cliente), \'\') IS NOT NULL
                     ORDER BY Id_credito, fecha_hora_insert DESC',
                    $params
                ) ?: [];

                foreach ($filasHistoricas as $fila) {
                    $idCredito = self::claveCredito($fila['Id_credito'] ?? '');
                    $nombre = trim((string) ($fila['Nombre_cliente'] ?? ''));
                    if ($idCredito !== '' && $nombre !== '' && !isset($nombres[$idCredito])) {
                        $nombres[$idCredito] = $nombre;
                    }
                }
            } catch (\Throwable $e) {
                // No se cancela el reporte si el respaldo histórico no está disponible.
                error_log('Condonaciones::obtenerNombresPorCredito historico - ' . $e->getMessage());
            }
        }

        return $nombres;
    }

    /**
     * Obtiene el detalle de una condonación específica
     */
    public static function getDetalleCondonacion($id_condonacion)
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $db = new DatabaseSegundometro();
            
            // Datos principales de la condonación
            $condonacion = $db->queryOne("
                SELECT 
                    cc.id_condonacion,
                    cc.id_credito,
                    cc.id_motivo_condonacion,
                    CASE cc.id_motivo_condonacion
                        WHEN 1 THEN 'Campaña Call Center'
                        WHEN 2 THEN 'Crédito liquidado'
                        WHEN 3 THEN 'Convenios'
                        WHEN 4 THEN 'Siniestros'
                        WHEN 5 THEN 'Error de sistema'
                        ELSE 'Motivo no especificado'
                    END AS motivo_condonacion,
                    cc.comentario,
                    cc.total_condonado,
                    cc.created_at as fecha_solicitud,
                    cc.usuario as nombre_usuario,
                    cc.id_usuario,
                    ts.Nombre_cliente as nombre_colaborador,
                    ts.Id_cliente as id_persona,
                    ts.Id_cliente as id_cliente,
                    ts.Domicilio_Completo as domicilio,
                    ts.Bucket_Morosidad_Real as bucket,
                    ts.Dias_mora as dias_mora,
                    ts.saldo_vencido_inicio as saldo_vencido
                FROM condonaciones_cobranza cc
                LEFT JOIN tbl_segundometro_semana ts ON ts.Id_credito = cc.id_credito
                WHERE cc.id_condonacion = :id_condonacion
            ", ['id_condonacion' => $id_condonacion]);

            if (!$condonacion) {
                echo json_encode([
                    "success" => false,
                    "mensaje" => "Condonación no encontrada.",
                    "datos" => null
                ]);
                exit;
            }

            // Obtener detalles de gastos condonados
            $detalles = $db->queryAll("
                SELECT 
                    ccd.id,
                    ccd.id_gastos_cobranza,
                    ccd.monto
                FROM condonaciones_cobranza_detalle ccd
                WHERE ccd.id_condonacion = :id_condonacion
                ORDER BY ccd.id
            ", ['id_condonacion' => $id_condonacion]);

            $condonacion['detalles'] = is_array($detalles) ? $detalles : [];

            echo json_encode([
                "success" => true,
                "mensaje" => "Detalle encontrado.",
                "datos" => $condonacion
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al procesar la solicitud.",
                "datos" => null,
                "error" => $e->getMessage()
            ]);
        }

        exit;
    }

    /**
     * Cambia el estado de una condonación (aprobar/rechazar)
     * Nota: Las tablas actuales no tienen campo de estado, 
     * se podría agregar o manejar de otra forma según necesidad
     */
    public static function cambiarEstado($id_condonacion, $estado)
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            echo json_encode([
                "success" => false,
                "mensaje" => "Funcionalidad pendiente: las tablas actuales no tienen campo de estado."
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al procesar la solicitud.",
                "error" => $e->getMessage()
            ]);
        }

        exit;
    }

    /**
     * Crea una nueva condonación
     */
    public static function crear($datos)
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $db = new DatabaseSegundometro();
            
            // Obtener datos del usuario de sesión
            $id_usuario = $_SESSION['user_id'] ?? 1;
            $nombre_usuario = $_SESSION['nombre'] ?? 'Sistema';

            $id_motivo = \Models\EstadoCuenta::normalizarIdMotivoCondonacionCobranza($datos['id_motivo_condonacion'] ?? 1);

            // Insertar condonación principal
            $resultado = $db->execute("
                INSERT INTO condonaciones_cobranza 
                (id_credito, id_motivo_condonacion, comentario, id_usuario, usuario, total_condonado, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ", [
                $datos['id_credito'],
                $id_motivo,
                $datos['comentario'],
                $id_usuario,
                $nombre_usuario,
                $datos['total_condonado']
            ]);

            if ($resultado) {
                $id_condonacion = $db->lastInsertId();

                // Insertar detalles si existen
                if (!empty($datos['detalles']) && is_array($datos['detalles'])) {
                    foreach ($datos['detalles'] as $detalle) {
                        $db->execute("
                            INSERT INTO condonaciones_cobranza_detalle 
                            (id_condonacion, id_gastos_cobranza, monto)
                            VALUES (?, ?, ?)
                        ", [
                            $id_condonacion,
                            $detalle['id_gastos_cobranza'],
                            $detalle['monto']
                        ]);
                    }
                }

                echo json_encode([
                    "success" => true,
                    "mensaje" => "Condonación creada correctamente.",
                    "id_condonacion" => $id_condonacion
                ]);
            } else {
                echo json_encode([
                    "success" => false,
                    "mensaje" => "No se pudo crear la condonación."
                ]);
            }

        } catch (\Exception $e) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al procesar la solicitud.",
                "error" => $e->getMessage()
            ]);
        }

        exit;
    }

    /**
     * Obtiene el historial de condonaciones de un crédito
     */
    public static function getHistorialCredito($id_credito)
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $db = new DatabaseSegundometro();
            $r = $db->queryAll("
                SELECT 
                    cc.id_condonacion,
                    cc.comentario,
                    cc.total_condonado,
                    cc.created_at,
                    cc.usuario,
                    COUNT(ccd.id) as total_detalles
                FROM condonaciones_cobranza cc
                LEFT JOIN condonaciones_cobranza_detalle ccd ON ccd.id_condonacion = cc.id_condonacion
                WHERE cc.id_credito = :id_credito
                GROUP BY cc.id_condonacion
                ORDER BY cc.created_at DESC
            ", ['id_credito' => $id_credito]);
            
            $datos = is_array($r) ? $r : [];

            echo json_encode([
                "success" => true,
                "mensaje" => "Historial encontrado.",
                "datos" => $datos
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al procesar la solicitud.",
                "datos" => [],
                "error" => $e->getMessage()
            ]);
        }

        exit;
    }

    /**
     * Obtiene estadísticas de condonaciones
     */
    public static function getEstadisticas()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $db = new DatabaseSegundometro();
            
            // Total de condonaciones y montos
            $stats = $db->queryOne("
                SELECT 
                    COUNT(*) as total,
                    SUM(total_condonado) as monto_total,
                    AVG(total_condonado) as monto_promedio,
                    MAX(total_condonado) as monto_maximo,
                    MIN(total_condonado) as monto_minimo
                FROM condonaciones_cobranza
            ");

            // Condonaciones por mes
            $porMes = $db->queryAll("
                SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as mes,
                    COUNT(*) as cantidad,
                    SUM(total_condonado) as monto
                FROM condonaciones_cobranza
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY mes
                ORDER BY mes DESC
            ");

            $stats['por_mes'] = is_array($porMes) ? $porMes : [];

            echo json_encode([
                "success" => true,
                "mensaje" => "Estadísticas obtenidas.",
                "datos" => $stats
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al procesar la solicitud.",
                "datos" => null,
                "error" => $e->getMessage()
            ]);
        }

        exit;
    }

    /**
     * Obtiene los gastos de cobranza disponibles para condonar de un crédito
     */
    public static function getGastosCobranza($id_credito)
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $db = new DatabaseSegundometro();
            $r = $db->queryAll("
                SELECT 
                    gc.id,
                    gc.concepto,
                    gc.monto,
                    gc.fecha,
                    gc.observaciones,
                    COALESCE(SUM(ccd.monto), 0) as monto_condonado,
                    (gc.monto - COALESCE(SUM(ccd.monto), 0)) as monto_disponible
                FROM gastos_cobranza gc
                LEFT JOIN condonaciones_cobranza_detalle ccd ON ccd.id_gastos_cobranza = gc.id
                WHERE gc.id_credito = ?
                GROUP BY gc.id
                HAVING monto_disponible > 0
                ORDER BY gc.fecha DESC
            ", [$id_credito]);
            
            $datos = is_array($r) ? $r : [];

            echo json_encode([
                "success" => true,
                "mensaje" => "Gastos Cobranza encontrados.",
                "datos" => $datos
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                "success" => false,
                "mensaje" => "Error al procesar la solicitud.",
                "datos" => [],
                "error" => $e->getMessage()
            ]);
        }

        exit;
    }
}
