<?php

namespace Models\ReclutamientoData;

use Core\DatabaseReclutamiento;

/**
 * Genera datos ficticios y claramente identificables para validar el flujo
 * completo sin invocar APIs externas ni requerir otras sesiones corporativas.
 */
final class PruebaMasiva
{
    private const MARCA = '[PRUEBA MASIVA]';

    public function __construct(private DatabaseReclutamiento $db)
    {
    }

    public function generar(int $cantidad, int $personaId): array
    {
        $cantidad = max(5, min(30, $cantidad));
        $vacante = $this->db->one("SELECT id, titulo FROM reclutamiento_vacante WHERE estatus IN ('publicada', 'activa') ORDER BY prioridad = 'urgente' DESC, id LIMIT 1");
        if (!$vacante) throw new \RuntimeException('Crea o activa al menos una vacante antes de cargar la prueba masiva.');

        $requisitos = $this->db->all('SELECT id, nombre FROM reclutamiento_requisito WHERE vacante_id = :vacante AND activo = 1 ORDER BY orden, id', ['vacante' => $vacante['id']]);
        $canales = ['whatsapp', 'facebook', 'instagram', 'whatsapp', 'facebook', 'instagram', 'x'];
        $nombres = ['Andrea', 'Bruno', 'Carolina', 'Daniel', 'Elena', 'Fernando', 'Gabriela', 'Hugo', 'Isabel', 'Jorge'];
        $apellidos = ['Santos', 'Rivera', 'Molina', 'Vega', 'Castro', 'Ortega', 'Pineda', 'Luna', 'Cortés', 'Salas'];
        $etapas = ['recibido', 'en_revision', 'asignado_lider', 'entrevista', 'descartado'];
        $resultado = ['prospectos' => 0, 'conversaciones' => 0, 'asignaciones' => 0, 'campania' => 0];
        $lote = date('YmdHis') . '_' . bin2hex(random_bytes(3));

        for ($indice = 0; $indice < $cantidad; $indice++) {
            $canal = $canales[$indice % count($canales)];
            $etapa = $etapas[$indice % count($etapas)];
            $nombre = $nombres[$indice % count($nombres)];
            $apellido = $apellidos[$indice % count($apellidos)];
            $folio = self::MARCA . ' ' . $lote . '-' . ($indice + 1);
            $prospectoId = $this->db->insert(
                "INSERT INTO reclutamiento_prospecto (nombre, apellido_paterno, telefono, email, origen_principal, acepta_aviso_privacidad, fecha_aceptacion_aviso)
                 VALUES (:nombre, :apellido, :telefono, :email, :origen, 1, NOW())",
                [
                    'nombre' => $nombre,
                    'apellido' => $apellido,
                    'telefono' => '555000' . str_pad((string) ($indice + 1), 4, '0', STR_PAD_LEFT),
                    'email' => 'prueba.' . strtolower($nombre) . '.' . $lote . '.' . $indice . '@example.invalid',
                    'origen' => $canal,
                ]
            );
            $prospectoVacanteId = $this->db->insert(
                "INSERT INTO reclutamiento_prospecto_vacante (prospecto_id, vacante_id, etapa, origen_detalle, fecha_postulacion, asignado_por_persona_id)
                 VALUES (:prospecto, :vacante, :etapa, :origen, NOW(), :persona)",
                ['prospecto' => $prospectoId, 'vacante' => $vacante['id'], 'etapa' => $etapa, 'origen' => $folio, 'persona' => $personaId]
            );
            $resultado['prospectos']++;

            $conversacionId = $this->db->insert(
                "INSERT INTO reclutamiento_conversacion (prospecto_id, canal, externo_id, nombre_contacto, ultimo_mensaje_en, asignado_a_persona_id)
                 VALUES (:prospecto, :canal, :externo, :nombre, NOW(), :persona)",
                ['prospecto' => $prospectoId, 'canal' => $canal, 'externo' => 'demo-' . $lote . '-' . $indice, 'nombre' => $nombre . ' ' . $apellido, 'persona' => $personaId]
            );
            $this->db->insert(
                "INSERT INTO reclutamiento_mensaje (conversacion_id, direccion, texto, recibido_en, estado_entrega, datos_originales_json)
                 VALUES (:conversacion, 'entrada', :texto, NOW(), 'recibido', :datos)",
                ['conversacion' => $conversacionId, 'texto' => 'Hola, me interesa la vacante de ' . $vacante['titulo'] . '. ' . $folio, 'datos' => json_encode(['demo' => true, 'actor' => 'Candidato ficticio'], JSON_UNESCAPED_UNICODE)]
            );
            $this->db->insert(
                "INSERT INTO reclutamiento_mensaje (conversacion_id, direccion, texto, enviado_por_persona_id, enviado_en, estado_entrega, datos_originales_json)
                 VALUES (:conversacion, 'salida', :texto, :persona, NOW(), 'entregado', :datos)",
                ['conversacion' => $conversacionId, 'texto' => 'Gracias por contactarnos. Tu perfil fue registrado para seguimiento.', 'persona' => $personaId, 'datos' => json_encode(['demo' => true, 'actor' => 'Gestor simulado'], JSON_UNESCAPED_UNICODE)]
            );
            $resultado['conversaciones']++;

            if (in_array($etapa, ['en_revision', 'asignado_lider', 'entrevista', 'descartado'], true)) {
                $porcentaje = 58 + (($indice * 7) % 36);
                $evaluacionId = $this->db->insert(
                    "INSERT INTO reclutamiento_evaluacion_ia (prospecto_vacante_id, porcentaje_general, resumen, fortalezas_json, brechas_json, recomendacion, modelo_ia, version_prompt, evaluado_en, revisado_por_persona_id)
                     VALUES (:pv, :porcentaje, :resumen, :fortalezas, :brechas, :recomendacion, 'simulacion-local', 'demo-v1', NOW(), :persona)",
                    [
                        'pv' => $prospectoVacanteId,
                        'porcentaje' => $porcentaje,
                        'resumen' => 'Resultado generado para validar el recorrido operativo. No corresponde a una persona real.',
                        'fortalezas' => json_encode(['Experiencia relacionada', 'Disponibilidad declarada'], JSON_UNESCAPED_UNICODE),
                        'brechas' => json_encode(['Validar referencias durante entrevista'], JSON_UNESCAPED_UNICODE),
                        'recomendacion' => $porcentaje >= 75 ? 'considerar_entrevista' : 'revision_manual',
                        'persona' => $personaId,
                    ]
                );
                foreach ($requisitos as $orden => $requisito) {
                    $coincidencia = max(30, min(95, $porcentaje + (($orden % 3) - 1) * 10));
                    $this->db->insert(
                        "INSERT INTO reclutamiento_evaluacion_criterio (evaluacion_ia_id, requisito_id, porcentaje, evidencia_texto, resultado, orden)
                         VALUES (:evaluacion, :requisito, :porcentaje, :evidencia, :resultado, :orden)",
                        ['evaluacion' => $evaluacionId, 'requisito' => $requisito['id'], 'porcentaje' => $coincidencia, 'evidencia' => 'Evidencia simulada para prueba masiva.', 'resultado' => $coincidencia >= 75 ? 'cumple' : 'parcial', 'orden' => $orden + 1]
                    );
                }
            }

            if (in_array($etapa, ['asignado_lider', 'entrevista', 'descartado'], true)) {
                $asignacionId = $this->db->insert(
                    "INSERT INTO reclutamiento_asignacion_lider (prospecto_vacante_id, lider_persona_id, asignado_por_persona_id, fecha_limite, estatus, abierto_en)
                     VALUES (:pv, :lider, :asignador, DATE_ADD(NOW(), INTERVAL 24 HOUR), :estatus, NOW())",
                    ['pv' => $prospectoVacanteId, 'lider' => $personaId, 'asignador' => $personaId, 'estatus' => $etapa === 'asignado_lider' ? 'pendiente' : 'respondida']
                );
                if (in_array($etapa, ['entrevista', 'descartado'], true)) {
                    $this->db->insert(
                        "INSERT INTO reclutamiento_decision_lider (asignacion_lider_id, decision, comentario, creado_por_persona_id)
                         VALUES (:asignacion, :decision, :comentario, :persona)",
                        ['asignacion' => $asignacionId, 'decision' => $etapa, 'comentario' => 'Decisión generada para validar el flujo.', 'persona' => $personaId]
                    );
                }
                $resultado['asignaciones']++;
            }
            $this->db->insert(
                "INSERT INTO reclutamiento_bitacora (persona_id, accion, entidad_tipo, entidad_id, detalle_json)
                 VALUES (:persona, 'prueba_masiva_generada', 'prospecto_vacante', :entidad, :detalle)",
                ['persona' => $personaId, 'entidad' => $prospectoVacanteId, 'detalle' => json_encode(['demo' => true, 'lote' => $lote, 'actor_simulado' => 'Gestor de reclutamiento'], JSON_UNESCAPED_UNICODE)]
            );
        }

        $campaniaId = $this->db->insert(
            "INSERT INTO reclutamiento_campania (nombre, objetivo, estatus, fecha_inicio, creado_por_persona_id)
             VALUES (:nombre, 'Validación integral de publicaciones', 'activa', NOW(), :persona)",
            ['nombre' => self::MARCA . ' Campaña ' . $lote, 'persona' => $personaId]
        );
        foreach (['facebook', 'instagram', 'whatsapp'] as $posicion => $canal) {
            $publicacionId = $this->db->insert(
                "INSERT INTO reclutamiento_publicacion (campania_id, vacante_id, canal, contenido_texto, programada_para, publicada_en, estado, externo_id)
                 VALUES (:campania, :vacante, :canal, :texto, NOW(), NOW(), 'publicada', :externo)",
                ['campania' => $campaniaId, 'vacante' => $vacante['id'], 'canal' => $canal, 'texto' => self::MARCA . ' Publicación ficticia para ' . $vacante['titulo'], 'externo' => 'demo-publicacion-' . $lote . '-' . $canal]
            );
            $this->db->insert(
                "INSERT INTO reclutamiento_metrica_publicacion (publicacion_id, alcance, impresiones, interacciones, clics, comentarios, compartidos, reacciones, mensajes_iniciados, costo, datos_originales_json)
                 VALUES (:publicacion, :alcance, :impresiones, :interacciones, :clics, :comentarios, :compartidos, :reacciones, :mensajes, :costo, :datos)",
                ['publicacion' => $publicacionId, 'alcance' => 1200 + $posicion * 380, 'impresiones' => 1800 + $posicion * 500, 'interacciones' => 85 + $posicion * 26, 'clics' => 42 + $posicion * 8, 'comentarios' => 6 + $posicion, 'compartidos' => 3 + $posicion, 'reacciones' => 31 + $posicion * 11, 'mensajes' => 8 + $posicion * 3, 'costo' => 240 + $posicion * 70, 'datos' => json_encode(['demo' => true], JSON_UNESCAPED_UNICODE)]
            );
        }
        $resultado['campania'] = $campaniaId;
        $resultado['lote'] = $lote;
        return $resultado;
    }
}
