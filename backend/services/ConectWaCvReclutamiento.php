<?php

namespace Services;

use Core\DatabaseReclutamiento;
use Models\ReclutamientoData\ProspectoRepositorio;

require_once dirname(__DIR__) . '/models/reclutamiento/ProspectoRepositorio.php';
require_once __DIR__ . '/GeminiClient.php';
require_once __DIR__ . '/ReclutamientoCvAnalyzer.php';

/** Procesa un PDF de Conect WA contra la última vacante que eligió el contacto. */
final class ConectWaCvReclutamiento
{
    public function __construct(private ?DatabaseReclutamiento $db = null)
    {
        $this->db ??= new DatabaseReclutamiento();
    }

    public function procesarArchivoDescargado(int $conectWaArchivoId, string $rutaPdf): array
    {
        if ($conectWaArchivoId <= 0 || !is_readable($rutaPdf)) return ['estado' => 'error'];
        $previo = $this->db->one('SELECT estado FROM conect_wa_cv_reclutamiento WHERE conect_wa_archivo_id = :archivo LIMIT 1', ['archivo' => $conectWaArchivoId]);
        if ($previo && in_array((string) $previo['estado'], ['completado', 'duplicado', 'sin_seleccion'], true)) {
            return ['estado' => (string) $previo['estado']];
        }

        $origen = $this->origenArchivo($conectWaArchivoId);
        if (!$origen) return ['estado' => 'error'];
        $vacante = $this->vacanteSeleccionada($origen);
        if (!$vacante) {
            $haySeleccion = $this->haySeleccionPrevia($origen);
            $detalle = $haySeleccion
                ? 'La vacante seleccionada ya no está disponible para recibir CV.'
                : 'El PDF llegó sin una vacante seleccionada previamente.';
            $this->registrarEstado($conectWaArchivoId, null, null, 'sin_seleccion', $detalle);
            return ['estado' => $haySeleccion ? 'vacante_cerrada' : 'sin_seleccion'];
        }
        $vacanteId = (int) $vacante['id'];
        $vacanteUuid = (string) $vacante['vacante_uuid'];
        $tituloVacante = (string) $vacante['titulo'];
        $this->registrarEstado($conectWaArchivoId, $vacanteId, $vacanteUuid, 'procesando');
        try {
            if (strtolower((string) $origen['mime_type']) !== 'application/pdf' || filesize($rutaPdf) <= 0 || filesize($rutaPdf) > 15 * 1024 * 1024 || file_get_contents($rutaPdf, false, null, 0, 4) !== '%PDF') {
                throw new \RuntimeException('El archivo recibido no es un PDF válido.');
            }
            $hashArchivo = hash_file('sha256', $rutaPdf);
            if (!is_string($hashArchivo) || $hashArchivo === '') throw new \RuntimeException('No fue posible calcular la huella del PDF recibido.');
            $repetido = $this->pdfYaProcesado($hashArchivo, $vacanteUuid);
            if ($repetido) {
                $this->db->execute(
                    "UPDATE conect_wa_cv_reclutamiento
                     SET prospecto_id = :prospecto, prospecto_vacante_id = :postulacion,
                         archivo_reclutamiento_id = :archivo_reclutamiento, evaluacion_ia_id = :evaluacion,
                         estado = 'duplicado', detalle = 'El mismo PDF ya fue procesado para esta vacante.', procesado_en = NOW()
                     WHERE conect_wa_archivo_id = :archivo",
                    ['prospecto' => $repetido['prospecto_id'], 'postulacion' => $repetido['prospecto_vacante_id'], 'archivo_reclutamiento' => $repetido['archivo_reclutamiento_id'], 'evaluacion' => $repetido['evaluacion_ia_id'], 'archivo' => $conectWaArchivoId]
                );
                $this->asignarArchivoOrigenPostulacion((int) $repetido['prospecto_vacante_id'], $conectWaArchivoId);
                return ['estado' => 'duplicado', 'vacante' => $tituloVacante];
            }
            $requisitos = $this->db->all('SELECT id, nombre, descripcion, peso, obligatorio, orden FROM reclutamiento_requisito WHERE vacante_id = :vacante AND activo = 1 ORDER BY orden, id', ['vacante' => $vacanteId]);
            if ($requisitos === []) throw new \RuntimeException('La vacante no tiene criterios de evaluación configurados.');

            $resultado = (new ReclutamientoCvAnalyzer())->analizar($rutaPdf, 'application/pdf', $requisitos);
            if (empty($resultado['success'])) throw new \RuntimeException((string) ($resultado['mensaje'] ?? 'Gemini no pudo analizar el CV.'));
            $analisis = (array) $resultado['analisis'];
            $candidato = (array) ($analisis['candidato'] ?? []);
            $nombre = trim((string) ($candidato['nombre'] ?? ''));
            $paterno = trim((string) ($candidato['apellido_paterno'] ?? ''));
            $materno = trim((string) ($candidato['apellido_materno'] ?? ''));
            if ($nombre === '') throw new \RuntimeException('No fue posible identificar el nombre del candidato en el CV.');

            $this->db->transaction(function () use ($conectWaArchivoId, $vacanteId, $vacanteUuid, $origen, $rutaPdf, $hashArchivo, $resultado, $analisis, $nombre, $paterno, $materno): void {
                $prospecto = $this->prospectoPorNombre($nombre, $paterno, $materno);
                if ($prospecto) {
                    $existente = $this->db->one('SELECT id FROM reclutamiento_prospecto_vacante WHERE prospecto_id = :prospecto AND (vacante_uuid = :uuid OR (vacante_uuid IS NULL AND vacante_id = :vacante)) LIMIT 1 FOR UPDATE', ['prospecto' => $prospecto['id'], 'uuid' => $vacanteUuid, 'vacante' => $vacanteId]);
                    if ($existente) {
                        $this->db->execute("UPDATE conect_wa_cv_reclutamiento SET prospecto_id = :prospecto, prospecto_vacante_id = :postulacion, estado = 'duplicado', detalle = :detalle, procesado_en = NOW() WHERE conect_wa_archivo_id = :archivo", ['prospecto' => $prospecto['id'], 'postulacion' => $existente['id'], 'detalle' => 'Ya existe una postulación con el mismo nombre para este ID de vacante.', 'archivo' => $conectWaArchivoId]);
                        $this->asignarArchivoOrigenPostulacion((int) $existente['id'], $conectWaArchivoId);
                        return;
                    }
                    $prospectoId = (int) $prospecto['id'];
                } else {
                    // Nunca se toma el teléfono del mensaje de WhatsApp como dato del prospecto.
                    $prospectoId = $this->db->insert("INSERT INTO reclutamiento_prospecto (nombre, apellido_paterno, apellido_materno, telefono, email, origen_principal, acepta_aviso_privacidad, fecha_aceptacion_aviso) VALUES (:nombre, :paterno, :materno, NULL, NULL, 'whatsapp', 1, NOW())", ['nombre' => $nombre, 'paterno' => $paterno ?: null, 'materno' => $materno ?: null]);
                }
                $postulacionId = $this->db->insert("INSERT INTO reclutamiento_prospecto_vacante (prospecto_id, vacante_id, vacante_uuid, conect_wa_archivo_id, etapa, origen_detalle, fecha_postulacion) VALUES (:prospecto, :vacante, :uuid, :archivo_wa, 'recibido', 'WhatsApp: CV recibido y analizado automáticamente', NOW())", ['prospecto' => $prospectoId, 'vacante' => $vacanteId, 'uuid' => $vacanteUuid, 'archivo_wa' => $conectWaArchivoId]);
                $archivoId = $this->db->insert("INSERT INTO reclutamiento_archivo (prospecto_id, tipo, nombre_original, mime_type, tamano_bytes, ruta_storage, hash_archivo, cargado_por_persona_id) VALUES (:prospecto, 'cv', :nombre, 'application/pdf', :tamano, :ruta, :hash, NULL)", ['prospecto' => $prospectoId, 'nombre' => $origen['nombre_original'], 'tamano' => (int) $origen['tamano_bytes'], 'ruta' => $rutaPdf, 'hash' => $hashArchivo]);
                $evaluacionId = (new ProspectoRepositorio($this->db))->guardarAnalisisCv($postulacionId, $archivoId, $analisis, (string) $resultado['modelo'], 0);
                $this->db->execute("UPDATE conect_wa_cv_reclutamiento SET prospecto_id = :prospecto, prospecto_vacante_id = :postulacion, archivo_reclutamiento_id = :archivo_reclutamiento, evaluacion_ia_id = :evaluacion, estado = 'completado', detalle = :detalle, procesado_en = NOW() WHERE conect_wa_archivo_id = :archivo", ['prospecto' => $prospectoId, 'postulacion' => $postulacionId, 'archivo_reclutamiento' => $archivoId, 'evaluacion' => $evaluacionId, 'detalle' => 'CV procesado automáticamente con Gemini.', 'archivo' => $conectWaArchivoId]);
            });
            $estado = (string) ($this->db->one('SELECT estado FROM conect_wa_cv_reclutamiento WHERE conect_wa_archivo_id = :archivo LIMIT 1', ['archivo' => $conectWaArchivoId])['estado'] ?? 'error');
            return ['estado' => $estado, 'vacante' => $tituloVacante];
        } catch (\Throwable $error) {
            $this->db->execute("UPDATE conect_wa_cv_reclutamiento SET estado = 'error', detalle = :detalle, procesado_en = NOW() WHERE conect_wa_archivo_id = :archivo", ['detalle' => mb_substr($error->getMessage(), 0, 1000), 'archivo' => $conectWaArchivoId]);
            throw $error;
        }
    }

    private function registrarEstado(int $archivoId, ?int $vacanteId, ?string $vacanteUuid, string $estado, string $detalle = ''): void
    {
        $this->db->execute(
            'INSERT INTO conect_wa_cv_reclutamiento (conect_wa_archivo_id, vacante_id, vacante_uuid, estado, detalle, procesado_en)
             VALUES (:archivo, :vacante, :uuid, :estado, :detalle, CASE WHEN :final THEN NOW() ELSE NULL END)
             ON DUPLICATE KEY UPDATE
                 vacante_id = COALESCE(VALUES(vacante_id), vacante_id),
                 vacante_uuid = COALESCE(VALUES(vacante_uuid), vacante_uuid),
                 estado = VALUES(estado),
                 detalle = VALUES(detalle),
                 procesado_en = VALUES(procesado_en)',
            ['archivo' => $archivoId, 'vacante' => $vacanteId, 'uuid' => $vacanteUuid, 'estado' => $estado, 'detalle' => $detalle ?: null, 'final' => $estado !== 'procesando']
        );
    }

    private function origenArchivo(int $archivoId): ?array
    {
        return $this->db->one(
            'SELECT a.id, a.nombre_original, a.mime_type, a.tamano_bytes, a.wa_message_id, a.ruta_privada, m.phone_number_id, m.telefono, m.recibido_en
             FROM conect_wa_archivo a INNER JOIN conect_wa_mensaje m ON m.wa_message_id = a.wa_message_id
             WHERE a.id = :archivo AND a.estado = "descargado" LIMIT 1',
            ['archivo' => $archivoId]
        );
    }

    private function vacanteSeleccionada(array $origen): ?array
    {
        $seleccion = $this->ultimaDecisionSeleccion($origen);
        if (!$seleccion || $seleccion['tipo'] !== 'seleccion_vacante') return null;
        $uuid = strtolower(trim((string) ($seleccion['vacante_uuid'] ?? '')));
        return $uuid !== ''
            ? $this->db->one("SELECT id, vacante_uuid, titulo FROM reclutamiento_vacante WHERE vacante_uuid = :uuid AND estatus IN ('publicada', 'activa') LIMIT 1", ['uuid' => $uuid])
            : $this->db->one("SELECT id, vacante_uuid, titulo FROM reclutamiento_vacante WHERE id = :id AND estatus IN ('publicada', 'activa') LIMIT 1", ['id' => (int) ($seleccion['vacante_id'] ?? 0)]);
    }

    private function ultimaDecisionSeleccion(array $origen): ?array
    {
        return $this->db->one(
            "SELECT tipo, vacante_id, vacante_uuid FROM conect_wa_automatizacion_interaccion
             WHERE phone_number_id = :linea AND telefono = :telefono AND tipo = 'seleccion_vacante' AND (vacante_uuid IS NOT NULL OR vacante_id IS NOT NULL)
                OR (phone_number_id = :linea_cancelar AND telefono = :telefono_cancelar
                    AND JSON_UNQUOTE(JSON_EXTRACT(detalle_json, '$.accion')) = 'cancelar_seleccion')
             ORDER BY creado_en DESC, id DESC LIMIT 1",
            ['linea' => $origen['phone_number_id'], 'telefono' => $origen['telefono'], 'linea_cancelar' => $origen['phone_number_id'], 'telefono_cancelar' => $origen['telefono']]
        );
    }

    private function pdfYaProcesado(string $hashArchivo, string $vacanteUuid): ?array
    {
        return $this->db->one(
            "SELECT c.prospecto_id, c.prospecto_vacante_id, c.archivo_reclutamiento_id, c.evaluacion_ia_id
             FROM conect_wa_cv_reclutamiento c
             INNER JOIN reclutamiento_archivo a ON a.id = c.archivo_reclutamiento_id
             WHERE c.vacante_uuid = :uuid AND a.hash_archivo = :hash
               AND c.estado IN ('completado', 'duplicado')
             ORDER BY c.procesado_en DESC, c.id DESC LIMIT 1",
            ['uuid' => $vacanteUuid, 'hash' => $hashArchivo]
        );
    }

    private function haySeleccionPrevia(array $origen): bool
    {
        return (($this->ultimaDecisionSeleccion($origen)['tipo'] ?? '') === 'seleccion_vacante');
    }

    private function asignarArchivoOrigenPostulacion(int $postulacionId, int $conectWaArchivoId): void
    {
        if ($postulacionId <= 0 || $conectWaArchivoId <= 0) return;
        $this->db->execute(
            'UPDATE reclutamiento_prospecto_vacante SET conect_wa_archivo_id = :archivo WHERE id = :postulacion',
            ['archivo' => $conectWaArchivoId, 'postulacion' => $postulacionId]
        );
    }


    private function prospectoPorNombre(string $nombre, string $paterno, string $materno): ?array
    {
        $buscado = $this->normalizarNombre(implode(' ', array_filter([$nombre, $paterno, $materno])));
        foreach ($this->db->all("SELECT id, nombre, COALESCE(apellido_paterno, '') AS apellido_paterno, COALESCE(apellido_materno, '') AS apellido_materno FROM reclutamiento_prospecto WHERE estado <> 'bloqueado'") as $prospecto) {
            if ($this->normalizarNombre(implode(' ', [$prospecto['nombre'], $prospecto['apellido_paterno'], $prospecto['apellido_materno']])) === $buscado) return $prospecto;
        }
        return null;
    }

    private function normalizarNombre(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        return preg_replace('/[^a-z0-9]+/', ' ', $texto) ?: '';
    }
}
