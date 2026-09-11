<?php

namespace Models\ReclutamientoData;

use Core\DatabaseReclutamiento;
use Services\ConectFacebookCloudApi;

require_once __DIR__ . '/CatalogoCorporativoConsulta.php';

class VacanteRepositorio
{
    public const ESTATUS_DIFUNDIBLES = ['publicada', 'activa'];
    private const ESTATUS_ABIERTOS = ['borrador', 'pendiente_autorizacion', 'en_revision', 'publicada', 'activa', 'pausada'];

    public function __construct(private DatabaseReclutamiento $db)
    {
    }

    public function catalogoPuestoEsCobranza(int $catalogoPuestoId): bool
    {
        return $catalogoPuestoId > 0 && (bool) $this->db->one("SELECT id FROM reclutamiento_catalogo_puesto_vacante WHERE id = :id AND activo = 1 AND UPPER(TRIM(direccion_organizacional_nombre)) = 'COBRANZA' LIMIT 1", ['id' => $catalogoPuestoId]);
    }

    public function vacanteEsCobranza(int $vacanteId): bool
    {
        return $vacanteId > 0 && (bool) $this->db->one("SELECT v.id FROM reclutamiento_vacante v INNER JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id AND cp.activo = 1 WHERE v.id = :id AND UPPER(TRIM(cp.direccion_organizacional_nombre)) = 'COBRANZA' LIMIT 1", ['id' => $vacanteId]);
    }

    public function catalogoPuestoPerteneceADireccion(int $catalogoPuestoId, string $direccion): bool
    {
        return $catalogoPuestoId > 0 && $direccion !== '' && (bool) $this->db->one(
            'SELECT id FROM reclutamiento_catalogo_puesto_vacante WHERE id = :id AND activo = 1 AND UPPER(TRIM(direccion_organizacional_nombre)) = UPPER(TRIM(:direccion)) LIMIT 1',
            ['id' => $catalogoPuestoId, 'direccion' => $direccion]
        );
    }

    public function vacantePerteneceADireccion(int $vacanteId, string $direccion): bool
    {
        return $vacanteId > 0 && $direccion !== '' && (bool) $this->db->one(
            'SELECT v.id FROM reclutamiento_vacante v INNER JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = v.catalogo_puesto_vacante_id AND cp.activo = 1 WHERE v.id = :id AND UPPER(TRIM(cp.direccion_organizacional_nombre)) = UPPER(TRIM(:direccion)) LIMIT 1',
            ['id' => $vacanteId, 'direccion' => $direccion]
        );
    }

    public function criteriosEvaluacionPuesto(int $catalogoPuestoId): array
    {
        return $this->db->all("SELECT c.nombre, pr.obligatorio, pr.peso, pr.origen FROM reclutamiento_puesto_requisito pr INNER JOIN reclutamiento_requisito_catalogo c ON c.id = pr.requisito_id AND c.activo = 1 WHERE pr.catalogo_puesto_vacante_id = :puesto AND pr.tipo_uso = 'evaluacion' AND pr.activo = 1 ORDER BY pr.orden, pr.id", ['puesto' => $catalogoPuestoId]);
    }

    /** Aplica reglas mínimas reutilizables al catálogo importado desde Excel. */
    public function sincronizarReglasBaseDePuestos(): void
    {
        $puestos = $this->db->all("SELECT id, puesto_homologado, departamento_nombre, experiencia_requerida FROM reclutamiento_catalogo_puesto_vacante WHERE activo = 1 ORDER BY id");
        if (!$puestos) return;

        $requisitos = [
            'Documentación laboral básica' => 'documento',
            'Mayor de edad' => 'documento',
            'Experiencia en ventas' => 'experiencia',
            'Licencia de conducir vigente' => 'documento',
            'Experiencia coordinando equipos o procesos' => 'experiencia',
        ];
        $idsRequisito = [];
        foreach ($requisitos as $nombre => $tipo) {
            $registro = $this->db->one('SELECT id FROM reclutamiento_requisito_catalogo WHERE nombre = :nombre LIMIT 1', ['nombre' => $nombre]);
            $idsRequisito[$nombre] = (int) ($registro['id'] ?? 0);
            if ($idsRequisito[$nombre] <= 0) {
                $idsRequisito[$nombre] = $this->db->insert(
                    'INSERT INTO reclutamiento_requisito_catalogo (clave, nombre, tipo, activo) VALUES (:clave, :nombre, :tipo, 1)',
                    ['clave' => 'regla_' . substr(hash('sha256', mb_strtolower($nombre, 'UTF-8')), 0, 24), 'nombre' => $nombre, 'tipo' => $tipo]
                );
            }
        }
        $beneficios = $this->db->all("SELECT id, nombre FROM reclutamiento_beneficio_catalogo WHERE activo = 1 AND nombre IN ('Prestaciones de ley', 'Crecimiento laboral')");
        $idsBeneficio = array_column($beneficios, 'id', 'nombre');

        foreach ($puestos as $puesto) {
            $puestoId = (int) $puesto['id'];
            $nombre = $this->normalizarTextoRegla((string) $puesto['puesto_homologado']);
            $departamento = $this->normalizarTextoRegla((string) $puesto['departamento_nombre']);
            $minimoExperiencia = $this->minimoExperienciaDesdeExcel((string) $puesto['experiencia_requerida']);
            $nombresRequisito = ['Documentación laboral básica'];
            if ($minimoExperiencia >= 3) $nombresRequisito[] = 'Mayor de edad';
            if ($minimoExperiencia >= 1 && (str_contains($departamento, 'VENTAS') || str_contains($departamento, 'COMERCIAL'))) $nombresRequisito[] = 'Experiencia en ventas';
            if (str_contains($nombre, 'MENSAJER')) $nombresRequisito[] = 'Licencia de conducir vigente';
            if (str_contains($nombre, 'COORDINADOR') || str_contains($nombre, 'SUPERVISOR')) $nombresRequisito[] = 'Experiencia coordinando equipos o procesos';

            $orden = (int) (($this->db->one('SELECT COALESCE(MAX(orden), 0) AS total FROM reclutamiento_puesto_requisito WHERE catalogo_puesto_vacante_id = :puesto', ['puesto' => $puestoId])['total'] ?? 0));
            foreach ($nombresRequisito as $nombreRequisito) {
                $orden++;
                $this->db->execute(
                    "INSERT INTO reclutamiento_puesto_requisito (puesto_id, catalogo_puesto_vacante_id, requisito_id, tipo_uso, origen, obligatorio, orden, activo)
                     VALUES (NULL, :puesto, :requisito, 'difusion', 'excel', 1, :orden, 1)
                     ON DUPLICATE KEY UPDATE activo = 1",
                    ['puesto' => $puestoId, 'requisito' => $idsRequisito[$nombreRequisito], 'orden' => $orden]
                );
            }
            foreach (['Prestaciones de ley', 'Crecimiento laboral'] as $nombreBeneficio) {
                if (empty($idsBeneficio[$nombreBeneficio])) continue;
                $this->db->execute(
                    "INSERT INTO reclutamiento_vacante_beneficio (vacante_id, catalogo_puesto_vacante_id, beneficio_id, origen, orden, activo)
                     VALUES (NULL, :puesto, :beneficio, 'puesto', :orden, 1)
                     ON DUPLICATE KEY UPDATE activo = 1",
                    ['puesto' => $puestoId, 'beneficio' => (int) $idsBeneficio[$nombreBeneficio], 'orden' => $nombreBeneficio === 'Prestaciones de ley' ? 1 : 2]
                );
            }
        }
    }

    private function minimoExperienciaDesdeExcel(string $experiencia): int
    {
        $experiencia = $this->normalizarTextoRegla($experiencia);
        if ($experiencia === '' || str_contains($experiencia, 'SIN EXPERIENCIA')) return 0;
        return preg_match('/\d+/', $experiencia, $coincidencia) ? (int) $coincidencia[0] : 0;
    }

    private function normalizarTextoRegla(string $texto): string
    {
        $texto = mb_strtoupper(trim($texto), 'UTF-8');
        return strtr($texto, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U']);
    }

    private function guardarCriteriosEvaluacionPuesto(array $data, int $catalogoPuestoId, int $personaId): void
    {
        if (!array_key_exists('criterios_evaluacion', $data)) return;
        $criterios = array_slice(array_values(array_unique(array_filter(array_map(static fn ($v): string => trim((string) $v), (array) $data['criterios_evaluacion']), static fn (string $v): bool => $v !== ''))), 0, 30);
        if (!$criterios) return;
        $origen = ($data['origen_criterios_evaluacion'] ?? '') === 'gemini' ? 'gemini' : 'manual';
        $this->db->execute("UPDATE reclutamiento_puesto_requisito SET activo = 0 WHERE catalogo_puesto_vacante_id = :puesto AND tipo_uso = 'evaluacion'", ['puesto' => $catalogoPuestoId]);
        foreach ($criterios as $orden => $nombre) {
            $registro = $this->db->one('SELECT id FROM reclutamiento_requisito_catalogo WHERE nombre = :nombre LIMIT 1', ['nombre' => $nombre]);
            $requisitoId = (int) ($registro['id'] ?? 0);
            if ($requisitoId <= 0) $requisitoId = $this->db->insert("INSERT INTO reclutamiento_requisito_catalogo (clave, nombre, tipo, activo) VALUES (:clave, :nombre, 'criterio_evaluacion', 1)", ['clave' => 'crit_' . substr(hash('sha256', mb_strtolower($nombre, 'UTF-8')), 0, 24), 'nombre' => $nombre]);
            $this->db->execute("INSERT INTO reclutamiento_puesto_requisito (puesto_id, catalogo_puesto_vacante_id, requisito_id, tipo_uso, origen, obligatorio, peso, orden, activo, creado_por_persona_id) VALUES (NULL, :puesto, :requisito, 'evaluacion', :origen, 0, 1, :orden, 1, :persona) ON DUPLICATE KEY UPDATE tipo_uso = 'evaluacion', origen = VALUES(origen), activo = 1, orden = VALUES(orden)", ['puesto' => $catalogoPuestoId, 'requisito' => $requisitoId, 'origen' => $origen, 'orden' => $orden + 1, 'persona' => $personaId ?: null]);
        }
    }

    /** Fuente única de verdad para cualquier difusión, interna o externa, de una vacante. */
    public function obtenerParaDifusion(int $vacanteId, bool $bloquear = false): array
    {
        $sufijo = $bloquear ? ' FOR UPDATE' : '';
        $vacante = $this->db->one('SELECT id, titulo, estatus FROM reclutamiento_vacante WHERE id = :id LIMIT 1' . $sufijo, ['id' => $vacanteId]);
        if (!$vacante) throw new \InvalidArgumentException('No se encontró la vacante.');
        if (!in_array((string) $vacante['estatus'], self::ESTATUS_DIFUNDIBLES, true)) {
            throw new \DomainException('La vacante no está autorizada o ya no está disponible para difusión.');
        }
        return $vacante;
    }

    /**
     * Datos autorizados que puede consumir una plantilla o publicación de reclutamiento.
     * No toma texto del navegador: evita que Campañas mantenga una segunda ficha de vacante.
     */
    public function fichaDifusion(int $vacanteId, bool $bloquear = false): array
    {
        $this->obtenerParaDifusion($vacanteId, $bloquear);
        $sufijo = $bloquear ? ' FOR UPDATE' : '';
        $ficha = $this->db->one(
            'SELECT id, titulo, COALESCE(area_nombre, \'\') AS area, COALESCE(ubicacion_texto, \'\') AS ubicacion, COALESCE(descripcion, \'\') AS descripcion,
                    COALESCE(rango_salarial_texto, \'\') AS rango_salarial, COALESCE(numero_plazas, 1) AS numero_plazas,
                    COALESCE(requisitos_texto, \'\') AS requisitos_texto, prioridad
             FROM reclutamiento_vacante WHERE id = :id LIMIT 1' . $sufijo,
            ['id' => $vacanteId]
        );
        if (!$ficha) throw new \InvalidArgumentException('No se encontró la vacante.');

        $requisitos = $this->db->all(
            'SELECT nombre FROM reclutamiento_requisito WHERE vacante_id = :vacante AND activo = 1 ORDER BY orden, id LIMIT 8',
            ['vacante' => $vacanteId]
        );
        $ficha['requisitos_perfil'] = array_values(array_filter(array_map(
            static fn (array $requisito): string => trim((string) ($requisito['nombre'] ?? '')),
            $requisitos
        )));
        $ficha['beneficios'] = array_values(array_filter(array_map(
            static fn (array $beneficio): string => trim((string) ($beneficio['nombre'] ?? '')),
            $this->db->all('SELECT bc.nombre FROM reclutamiento_vacante_beneficio vb INNER JOIN reclutamiento_beneficio_catalogo bc ON bc.id = vb.beneficio_id WHERE vb.vacante_id = :vacante ORDER BY vb.orden, bc.nombre', ['vacante' => $vacanteId])
        )));
        return $ficha;
    }

    /** Construye el texto automáticamente desde la ficha vigente de la vacante. */
    public function mensajeWhatsApp(int $vacanteId, string $nombreDestinatario = ''): string
    {
        $ficha = $this->fichaDifusion($vacanteId);
        $saludo = trim($nombreDestinatario) !== '' ? '¡Hola, ' . trim($nombreDestinatario) . '! 👋' : '¡Hola! 👋';
        $lineas = [$saludo, '', '✨ Te compartimos información de la vacante *' . $ficha['titulo'] . '*.' ];
        if ($ficha['area'] !== '') $lineas[] = '🏢 Área: ' . $ficha['area'];
        $lineas[] = '📍 Ubicación: ' . ($ficha['ubicacion'] !== '' ? $ficha['ubicacion'] : 'Por confirmar con el equipo de Reclutamiento');
        if ((int) $ficha['numero_plazas'] > 0) $lineas[] = '👥 Plazas disponibles: ' . (int) $ficha['numero_plazas'];
        if ($ficha['descripcion'] !== '') {
            $lineas[] = '';
            $lineas[] = '📝 *Lo que harás:*';
            $lineas[] = trim($ficha['descripcion']);
        }
        if ($ficha['requisitos_perfil']) {
            $lineas[] = '';
            $lineas[] = '✅ *Requisitos:*';
            foreach (array_slice($ficha['requisitos_perfil'], 0, 8) as $requisito) $lineas[] = '• ' . $requisito;
        }
        $oferta = [];
        if ($ficha['rango_salarial'] !== '' && strtolower($ficha['rango_salarial']) !== 'sin datos') $oferta[] = '💰 Sueldo: ' . $ficha['rango_salarial'];
        foreach (array_slice($ficha['beneficios'], 0, 8) as $beneficio) $oferta[] = '• ' . $beneficio;
        if ($oferta) {
            $lineas[] = '';
            $lineas[] = '🎁 *Ofrecemos:*';
            foreach ($oferta as $elemento) $lineas[] = $elemento;
        }
        $lineas[] = '';
        $lineas[] = '📄 Si te interesa, responde por este medio y comparte tu CV en formato PDF para continuar con el proceso.';
        return implode("\n", $lineas);
    }

    private function resolverUbicacion(array $data): array
    {
        $ubicacionId = (int) ($data['ubicacion_id'] ?? 0);
        $ciudad = trim((string) ($data['ciudad'] ?? ''));
        if ($ubicacionId > 0) {
            $ubicacion = $this->db->one('SELECT * FROM reclutamiento_ubicacion WHERE id = :id AND activo = 1 LIMIT 1', ['id' => $ubicacionId]);
            if ($ubicacion) return $ubicacion;
        }
        if ($ciudad === '') throw new \InvalidArgumentException('Selecciona o registra una ciudad para la vacante.');
        $estado = trim((string) ($data['estado'] ?? '')) ?: null;
        $municipio = trim((string) ($data['municipio_alcaldia'] ?? '')) ?: null;
        $colonia = trim((string) ($data['colonia'] ?? '')) ?: null;
        $zona = trim((string) ($data['zona_operativa'] ?? '')) ?: null;
        $sucursal = trim((string) ($data['sucursal'] ?? '')) ?: null;
        $sede = trim((string) ($data['sede'] ?? '')) ?: null;
        $direccion = trim((string) ($data['direccion'] ?? '')) ?: null;
        $responsable = trim((string) ($data['responsable_sede'] ?? '')) ?: null;
        $existente = $this->db->one(
            'SELECT * FROM reclutamiento_ubicacion WHERE ciudad = :ciudad AND COALESCE(estado, \'\') = COALESCE(:estado, \'\') AND COALESCE(municipio_alcaldia, \'\') = COALESCE(:municipio, \'\') AND COALESCE(colonia, \'\') = COALESCE(:colonia, \'\') LIMIT 1',
            ['ciudad' => $ciudad, 'estado' => $estado, 'municipio' => $municipio, 'colonia' => $colonia]
        );
        if ($existente) return $existente;
        $id = $this->db->insert(
            'INSERT INTO reclutamiento_ubicacion (ciudad, estado, municipio_alcaldia, colonia, zona_operativa, sucursal, sede, direccion, responsable_sede) VALUES (:ciudad, :estado, :municipio, :colonia, :zona, :sucursal, :sede, :direccion, :responsable)',
            compact('ciudad', 'estado', 'municipio', 'colonia', 'zona', 'sucursal', 'sede', 'direccion', 'responsable')
        );
        return $this->db->one('SELECT * FROM reclutamiento_ubicacion WHERE id = :id', ['id' => $id]) ?: [];
    }

    private function textoUbicacion(array $ubicacion, array $data): array
    {
        $permitidos = ['colonia', 'municipio', 'ciudad'];
        $componentes = array_values(array_unique(array_filter((array) ($data['componentes_ubicacion'] ?? []), static fn ($valor): bool => in_array($valor, $permitidos, true))));
        if (!in_array('ciudad', $componentes, true)) $componentes[] = 'ciudad';
        $valores = ['colonia' => $ubicacion['colonia'] ?? '', 'municipio' => $ubicacion['municipio_alcaldia'] ?? '', 'ciudad' => $ubicacion['ciudad'] ?? ''];
        return [$componentes, implode(' - ', array_filter(array_map(static fn ($clave): string => trim((string) ($valores[$clave] ?? '')), $componentes), static fn ($valor): bool => $valor !== ''))];
    }


    public function crearVacante(array $data, int $personaId): int
    {
        return $this->db->transaction(function () use ($data, $personaId): int {
            $catalogoPuestoId = $this->validarCatalogoPuestoVacante((int) ($data['catalogo_puesto_vacante_id'] ?? 0));
            $this->asegurarSinVacanteAbiertaParaPuesto($catalogoPuestoId);
            $this->guardarCriteriosEvaluacionPuesto($data, $catalogoPuestoId, $personaId);
            $requisitos = $this->resolverRequisitosSeleccionados($data, $catalogoPuestoId, $personaId);
            $data['requisitos_texto'] = $requisitos ? implode("\n", array_column($requisitos, 'nombre')) : 'Sin datos';
            $fichaPuesto = $this->fichaPuesto((int) ($data['puesto_id'] ?? 0));
            $data['rango_salarial_texto'] = !empty($data['puede_editar_sueldo']) ? (trim((string) ($data['rango_salarial_texto'] ?? '')) ?: 'Sin datos') : ($fichaPuesto['salario'] ?: 'Sin datos');
            $reemplazo = (array) ($data['reemplazo'] ?? []);
            $ubicacion = $this->resolverUbicacion($data);
            [$componentesUbicacion, $textoUbicacion] = $this->textoUbicacion($ubicacion, $data);
            $id = $this->db->insert(
            'INSERT INTO reclutamiento_vacante (vacante_uuid, titulo, departamento_id, puesto_id, catalogo_puesto_vacante_id, jefe_responsable_persona_id, porcentaje_minimo_asignacion_lider, area_nombre, descripcion, requisitos_texto, ubicacion_id, ubicacion_texto, ubicacion_componentes_json, rango_salarial_texto, numero_plazas, motivo_solicitud, persona_reemplazada_corporativa_id, persona_reemplazada_nombre, puesto_reemplazado_nombre, departamento_reemplazado_nombre, coincidencia_reemplazo, prioridad, comentario_prioridad, estatus, fecha_apertura, solicitante_persona_id, creado_por_persona_id)
             VALUES (UUID(), :titulo, :departamento, :puesto, :catalogo_puesto, :jefe_responsable, :porcentaje_minimo_asignacion_lider, :area, :descripcion, :requisitos, :ubicacion_id, :ubicacion, :ubicacion_componentes, :salario, :plazas, :motivo, :persona_reemplazada, :nombre_reemplazo, :puesto_reemplazo, :departamento_reemplazo, :coincidencia_reemplazo, :prioridad, :comentario_prioridad, :estatus, NOW(), :solicitante, :persona)',
            [
                'titulo' => $data['titulo'], 'departamento' => (int) ($data['departamento_id'] ?? 0) ?: null, 'puesto' => (int) ($data['puesto_id'] ?? 0) ?: null, 'catalogo_puesto' => $catalogoPuestoId ?: null, 'jefe_responsable' => (int) ($data['jefe_responsable_persona_id'] ?? 0) ?: null, 'porcentaje_minimo_asignacion_lider' => array_key_exists('porcentaje_minimo_asignacion_lider', $data) ? $data['porcentaje_minimo_asignacion_lider'] : null, 'area' => trim((string) ($data['area_nombre'] ?? '')) ?: null,
                'descripcion' => trim((string) ($data['descripcion'] ?? '')) ?: null, 'requisitos' => trim((string) ($data['requisitos_texto'] ?? '')) ?: null,
                'ubicacion_id' => (int) $ubicacion['id'], 'ubicacion' => $textoUbicacion, 'ubicacion_componentes' => json_encode($componentesUbicacion, JSON_UNESCAPED_UNICODE), 'salario' => trim((string) ($data['rango_salarial_texto'] ?? '')) ?: null,
                'plazas' => max(1, (int) ($data['numero_plazas'] ?? 1)), 'motivo' => trim((string) ($data['motivo_solicitud'] ?? '')) ?: null, 'persona_reemplazada' => (int) ($reemplazo['id'] ?? 0) ?: null, 'nombre_reemplazo' => trim((string) ($reemplazo['nombre'] ?? '')) ?: null, 'puesto_reemplazo' => trim((string) ($reemplazo['puesto_nombre'] ?? '')) ?: null, 'departamento_reemplazo' => trim((string) ($reemplazo['departamento_nombre'] ?? '')) ?: null, 'coincidencia_reemplazo' => in_array(($reemplazo['coincidencia'] ?? ''), ['puesto_exacto','departamento'], true) ? $reemplazo['coincidencia'] : null,
                'prioridad' => $data['prioridad'], 'comentario_prioridad' => trim((string) ($data['comentario_prioridad'] ?? '')) ?: null, 'estatus' => 'pendiente_autorizacion', 'solicitante' => $personaId, 'persona' => $personaId
            ]
            );
            if (!empty($data['puede_editar_sueldo'])) {
                $this->db->execute('UPDATE reclutamiento_vacante SET sueldo_editado_por_persona_id = :persona, sueldo_editado_en = NOW() WHERE id = :id', ['persona' => $personaId, 'id' => $id]);
            }
            $this->guardarRequisitosVacante($id, $requisitos, $catalogoPuestoId);
            $this->sincronizarBeneficios($id, $this->resolverBeneficiosSeleccionados($data, $catalogoPuestoId, $personaId));
            $this->db->insert(
            "INSERT INTO reclutamiento_vacante_autorizacion (vacante_id, dictamen, creado_por_persona_id) VALUES (:vacante, 'pendiente', :persona)",
            ['vacante' => $id, 'persona' => $personaId]
            );
            $this->sincronizarAutorizadoresDeEstructura($id, (int) ($data['puesto_id'] ?? 0), $personaId);
            $this->bitacora($personaId, 'vacante_solicitada', 'vacante', $id, ['estatus' => 'pendiente_autorizacion']);
            return $id;
        });
    }

    /** Registra el dictamen de autorización vigente de una vacante. */
    public function dictaminarVacante(int $vacanteId, string $dictamen, string $comentario, int $personaId): void
    {
        if (!in_array($dictamen, ['autorizada', 'rechazada'], true)) throw new \InvalidArgumentException('El dictamen no es válido.');
        if ($dictamen === 'rechazada' && trim($comentario) === '') throw new \InvalidArgumentException('Indica el motivo del rechazo.');
        $vacante = $this->db->one('SELECT id FROM reclutamiento_vacante WHERE id = :id LIMIT 1', ['id' => $vacanteId]);
        if (!$vacante) throw new \InvalidArgumentException('No se encontró la vacante.');
        $this->db->transaction(function () use ($vacanteId, $dictamen, $comentario, $personaId): void {
            $actualizados = $this->db->execute(
            "UPDATE reclutamiento_vacante v
             INNER JOIN reclutamiento_vacante_autorizacion va ON va.vacante_id = v.id
             SET va.dictamen = :dictamen,
                 va.autorizado_por_persona_id = :persona,
                 va.autorizado_en = NOW(),
                 va.comentario = :comentario,
                 v.estatus = :estatus
             WHERE v.id = :vacante
               AND v.estatus = 'pendiente_autorizacion'
               AND va.dictamen = 'pendiente'",
            [
                'dictamen' => $dictamen,
                'persona' => $personaId,
                'comentario' => trim($comentario) ?: null,
                'estatus' => $dictamen === 'autorizada' ? 'activa' : 'cancelada',
                'vacante' => $vacanteId,
            ]
            );
            if ($actualizados <= 0) {
                throw new \DomainException('La vacante ya fue dictaminada o no está pendiente de autorización.');
            }
            if ($dictamen === 'rechazada') {
                $this->db->execute("UPDATE reclutamiento_vacante SET fecha_cierre = NOW(), motivo_cierre = :motivo, cerrado_por_persona_id = :persona WHERE id = :id", ['id' => $vacanteId, 'motivo' => trim($comentario), 'persona' => $personaId]);
                $this->db->insert("INSERT INTO reclutamiento_vacante_cierre (vacante_id, tipo, motivo, plazas_cubiertas, cerrado_por_persona_id, origen) VALUES (:vacante, 'cancelada', :motivo, 0, :persona, 'rechazo_autorizacion')", ['vacante' => $vacanteId, 'motivo' => trim($comentario), 'persona' => $personaId]);
            }
            $this->registrarResolucionAutorizador($vacanteId, $personaId, $dictamen, trim($comentario));
            $this->bitacora($personaId, 'vacante_' . $dictamen, 'vacante', $vacanteId, ['comentario' => trim($comentario)]);
        });
    }

    /** Cancela una vacante abierta antes de que concluya su cobertura. */
    public function cancelarVacante(int $vacanteId, string $motivo, int $personaId): void
    {
        $motivo = trim($motivo);
        if ($motivo === '') throw new \InvalidArgumentException('Indica el motivo de cancelación.');
        $this->db->transaction(function () use ($vacanteId, $motivo, $personaId): void {
            $vacante = $this->db->one('SELECT id, estatus, numero_plazas, plazas_cubiertas FROM reclutamiento_vacante WHERE id = :id FOR UPDATE', ['id' => $vacanteId]);
            if (!$vacante) throw new \InvalidArgumentException('No se encontró la vacante.');
            $actualizados = $this->db->execute("UPDATE reclutamiento_vacante SET estatus = 'cancelada', fecha_cierre = NOW(), motivo_cierre = :motivo, cerrado_por_persona_id = :persona WHERE id = :id AND estatus IN ('pendiente_autorizacion', 'en_revision', 'publicada', 'activa', 'pausada')", ['id' => $vacanteId, 'motivo' => $motivo, 'persona' => $personaId]);
            if ($actualizados <= 0) throw new \DomainException('La vacante no está abierta para cancelación.');
            $origen = in_array($vacante['estatus'], ['pendiente_autorizacion', 'en_revision'], true) ? 'manual_pre_autorizacion' : 'manual';
            $this->db->insert("INSERT INTO reclutamiento_vacante_cierre (vacante_id, tipo, motivo, plazas_cubiertas, cerrado_por_persona_id, origen) VALUES (:vacante, 'cancelada', :motivo, :cubiertas, :persona, :origen)", ['vacante' => $vacanteId, 'motivo' => $motivo, 'cubiertas' => (int) $vacante['plazas_cubiertas'], 'persona' => $personaId, 'origen' => $origen]);
            $this->bitacora($personaId, 'vacante_cancelada', 'vacante', $vacanteId, ['motivo' => $motivo, 'estatus_anterior' => $vacante['estatus'], 'origen' => $origen]);
        });
    }

    /** Cierra manualmente una vacante operativa sin confundirla con una cancelación. */
    public function cerrarVacante(int $vacanteId, string $motivo, int $personaId): void
    {
        $motivo = trim($motivo);
        if ($motivo === '') throw new \InvalidArgumentException('Indica el motivo de cierre.');
        $this->db->transaction(function () use ($vacanteId, $motivo, $personaId): void {
            $vacante = $this->db->one('SELECT id, estatus, numero_plazas, plazas_cubiertas FROM reclutamiento_vacante WHERE id = :id FOR UPDATE', ['id' => $vacanteId]);
            if (!$vacante) throw new \InvalidArgumentException('No se encontró la vacante.');
            $actualizados = $this->db->execute("UPDATE reclutamiento_vacante SET estatus = 'cerrada', fecha_cierre = NOW(), motivo_cierre = :motivo, cerrado_por_persona_id = :persona WHERE id = :id AND estatus IN ('publicada', 'activa', 'pausada')", ['id' => $vacanteId, 'motivo' => $motivo, 'persona' => $personaId]);
            if ($actualizados <= 0) throw new \DomainException('La vacante no está abierta para cierre manual.');
            $this->db->insert("INSERT INTO reclutamiento_vacante_cierre (vacante_id, tipo, motivo, plazas_cubiertas, cerrado_por_persona_id, origen) VALUES (:vacante, 'cerrada', :motivo, :cubiertas, :persona, 'manual')", ['vacante' => $vacanteId, 'motivo' => $motivo, 'cubiertas' => (int) $vacante['plazas_cubiertas'], 'persona' => $personaId]);
            $this->bitacora($personaId, 'vacante_cerrada_manualmente', 'vacante', $vacanteId, ['motivo' => $motivo, 'estatus_anterior' => $vacante['estatus'], 'plazas_cubiertas' => (int) $vacante['plazas_cubiertas']]);
        });
    }

    /** Marca automáticamente como contratado al prospecto cuyo CURP ya está activo en Capital Humano. */
    public function sincronizarContratacionesPorCurp(): int
    {
        $postulaciones = $this->db->all("SELECT pv.id AS postulacion_id, pv.prospecto_id, pv.vacante_id, UPPER(TRIM(p.curp)) AS curp
            FROM reclutamiento_prospecto_vacante pv
            INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
            INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
            LEFT JOIN reclutamiento_vacante_cobertura c ON c.prospecto_vacante_id = pv.id
            WHERE c.id IS NULL AND pv.etapa <> 'descartado' AND p.estado = 'activo'
              AND v.estatus IN ('publicada', 'activa')
              AND UPPER(TRIM(COALESCE(p.curp, ''))) REGEXP '^[A-Z0-9]{18}$'
            ORDER BY pv.id");
        $activos = $postulaciones ? (new CatalogoCorporativoConsulta())->personasActivasPorCurp(array_column($postulaciones, 'curp')) : [];
        $registradas = 0;
        foreach ($postulaciones as $postulacion) {
            $personaCorporativaId = (int) ($activos[(string) $postulacion['curp']] ?? 0);
            if ($personaCorporativaId > 0 && $this->registrarCoberturaPorCurp($postulacion, $personaCorporativaId)) $registradas++;
        }
        $this->sincronizarCierresPorCobertura();
        return $registradas;
    }

    /** Cierra una sola vez las vacantes cuya cobertura ya alcanzó sus plazas solicitadas. */
    private function sincronizarCierresPorCobertura(): int
    {
        $vacantes = $this->db->all("SELECT v.id, v.numero_plazas, COUNT(c.id) AS plazas_cubiertas
            FROM reclutamiento_vacante v
            INNER JOIN reclutamiento_vacante_cobertura c ON c.vacante_id = v.id
            WHERE v.estatus IN ('publicada', 'activa', 'pausada')
            GROUP BY v.id, v.numero_plazas
            HAVING COUNT(c.id) >= v.numero_plazas");
        $cerradas = 0;
        foreach ($vacantes as $vacante) {
            $motivo = 'Cobertura automática: todas las plazas fueron cubiertas por alta activa de CURP.';
            $actualizados = $this->db->execute("UPDATE reclutamiento_vacante SET estatus = 'cerrada', plazas_cubiertas = :cubiertas, fecha_cierre = NOW(), motivo_cierre = :motivo, cerrado_por_persona_id = NULL WHERE id = :id AND estatus IN ('publicada', 'activa', 'pausada')", ['id' => (int) $vacante['id'], 'cubiertas' => (int) $vacante['plazas_cubiertas'], 'motivo' => $motivo]);
            if ($actualizados <= 0) continue;
            $this->db->insert("INSERT INTO reclutamiento_vacante_cierre (vacante_id, tipo, motivo, plazas_cubiertas, cerrado_por_persona_id, origen) VALUES (:vacante, 'cerrada', :motivo, :cubiertas, NULL, 'cobertura_completa')", ['vacante' => (int) $vacante['id'], 'motivo' => $motivo, 'cubiertas' => (int) $vacante['plazas_cubiertas']]);
            $this->bitacora(0, 'vacante_cerrada_por_cobertura', 'vacante', (int) $vacante['id'], ['plazas_cubiertas' => (int) $vacante['plazas_cubiertas'], 'numero_plazas' => (int) $vacante['numero_plazas']]);
            $cerradas++;
        }
        return $cerradas;
    }

    private function registrarCoberturaPorCurp(array $postulacion, int $personaCorporativaId): bool
    {
        return $this->db->transaction(function () use ($postulacion, $personaCorporativaId): bool {
            $actual = $this->db->one("SELECT pv.id, pv.prospecto_id, pv.vacante_id, UPPER(TRIM(p.curp)) AS curp, v.numero_plazas
                FROM reclutamiento_prospecto_vacante pv
                INNER JOIN reclutamiento_prospecto p ON p.id = pv.prospecto_id
                INNER JOIN reclutamiento_vacante v ON v.id = pv.vacante_id
                WHERE pv.id = :id AND p.estado = 'activo' AND v.estatus IN ('publicada', 'activa') FOR UPDATE", ['id' => (int) $postulacion['postulacion_id']]);
            if (!$actual) return false;
            if ($this->db->one('SELECT id FROM reclutamiento_vacante_cobertura WHERE prospecto_vacante_id = :postulacion OR persona_corporativa_id = :persona LIMIT 1 FOR UPDATE', ['postulacion' => $actual['id'], 'persona' => $personaCorporativaId])) return false;
            $this->db->insert("INSERT INTO reclutamiento_vacante_cobertura (vacante_id, prospecto_vacante_id, prospecto_id, persona_corporativa_id, curp) VALUES (:vacante, :postulacion, :prospecto, :persona, :curp)", ['vacante' => $actual['vacante_id'], 'postulacion' => $actual['id'], 'prospecto' => $actual['prospecto_id'], 'persona' => $personaCorporativaId, 'curp' => $actual['curp']]);
            $this->db->execute("UPDATE reclutamiento_prospecto SET estado = 'convertido', persona_corporativa_id = :persona, empleado_activo_detectado_en = NOW() WHERE id = :id", ['id' => $actual['prospecto_id'], 'persona' => $personaCorporativaId]);
            $this->db->execute("UPDATE reclutamiento_prospecto_vacante SET etapa = 'contratado' WHERE id = :id", ['id' => $actual['id']]);
            $cubiertas = (int) (($this->db->one('SELECT COUNT(*) AS total FROM reclutamiento_vacante_cobertura WHERE vacante_id = :vacante', ['vacante' => $actual['vacante_id']])['total'] ?? 0));
            $this->db->execute('UPDATE reclutamiento_vacante SET plazas_cubiertas = :cubiertas WHERE id = :id', ['id' => $actual['vacante_id'], 'cubiertas' => $cubiertas]);
            $this->bitacora(0, 'vacante_cobertura_detectada_curp', 'vacante', (int) $actual['vacante_id'], ['prospecto_id' => (int) $actual['prospecto_id'], 'persona_corporativa_id' => $personaCorporativaId, 'curp' => $actual['curp'], 'plazas_cubiertas' => $cubiertas]);
            return true;
        });
    }

    /** Actualiza la ficha mientras la vacante aún no tenga dictamen. */
    public function actualizarVacantePendiente(int $vacanteId, array $data, int $personaId): void
    {
        $actual = $this->db->one('SELECT estatus FROM reclutamiento_vacante WHERE id = :id LIMIT 1', ['id' => $vacanteId]);
        if (!$actual) throw new \InvalidArgumentException('No se encontró la vacante.');
        if (!in_array($actual['estatus'], ['borrador', 'pendiente_autorizacion', 'en_revision'], true)) throw new \DomainException('La vacante ya fue dictaminada y no puede modificarse.');
        $this->db->transaction(function () use ($vacanteId, $data, $personaId): void {
            $catalogoPuestoId = $this->validarCatalogoPuestoVacante((int) ($data['catalogo_puesto_vacante_id'] ?? 0));
            $this->asegurarSinVacanteAbiertaParaPuesto($catalogoPuestoId, $vacanteId);
            $this->guardarCriteriosEvaluacionPuesto($data, $catalogoPuestoId, $personaId);
            $requisitos = $this->resolverRequisitosSeleccionados($data, $catalogoPuestoId, $personaId);
            $fichaPuesto = $this->fichaPuesto((int) ($data['puesto_id'] ?? 0));
            $data['requisitos_texto'] = $requisitos ? implode("\n", array_column($requisitos, 'nombre')) : 'Sin datos';
            $data['rango_salarial_texto'] = !empty($data['puede_editar_sueldo']) ? (trim((string) ($data['rango_salarial_texto'] ?? '')) ?: 'Sin datos') : ($fichaPuesto['salario'] ?: 'Sin datos');
            $reemplazo = (array) ($data['reemplazo'] ?? []);
            $ubicacion = $this->resolverUbicacion($data);
            [$componentesUbicacion, $textoUbicacion] = $this->textoUbicacion($ubicacion, $data);
            $this->db->execute(
            'UPDATE reclutamiento_vacante SET titulo = :titulo, departamento_id = :departamento, puesto_id = :puesto, catalogo_puesto_vacante_id = :catalogo_puesto, jefe_responsable_persona_id = IF(:actualizar_asignacion_lider, :jefe_responsable, jefe_responsable_persona_id), porcentaje_minimo_asignacion_lider = IF(:actualizar_asignacion_lider, :porcentaje_minimo_asignacion_lider, porcentaje_minimo_asignacion_lider), area_nombre = :area, descripcion = :descripcion, requisitos_texto = :requisitos, ubicacion_id = :ubicacion_id, ubicacion_texto = :ubicacion, ubicacion_componentes_json = :ubicacion_componentes, rango_salarial_texto = :salario, numero_plazas = :plazas, motivo_solicitud = :motivo, persona_reemplazada_corporativa_id = :persona_reemplazada, persona_reemplazada_nombre = :nombre_reemplazo, puesto_reemplazado_nombre = :puesto_reemplazo, departamento_reemplazado_nombre = :departamento_reemplazo, coincidencia_reemplazo = :coincidencia_reemplazo, prioridad = :prioridad, comentario_prioridad = :comentario_prioridad WHERE id = :id',
            [
                'titulo' => trim((string) $data['titulo']), 'departamento' => (int) ($data['departamento_id'] ?? 0) ?: null, 'puesto' => (int) ($data['puesto_id'] ?? 0) ?: null, 'catalogo_puesto' => $catalogoPuestoId ?: null, 'actualizar_asignacion_lider' => !empty($data['actualizar_asignacion_lider']) ? 1 : 0, 'jefe_responsable' => (int) ($data['jefe_responsable_persona_id'] ?? 0) ?: null, 'porcentaje_minimo_asignacion_lider' => array_key_exists('porcentaje_minimo_asignacion_lider', $data) ? $data['porcentaje_minimo_asignacion_lider'] : null, 'area' => trim((string) ($data['area_nombre'] ?? '')) ?: null,
                'descripcion' => trim((string) ($data['descripcion'] ?? '')) ?: null, 'requisitos' => trim((string) ($data['requisitos_texto'] ?? '')) ?: null,
                'ubicacion_id' => (int) $ubicacion['id'], 'ubicacion' => $textoUbicacion, 'ubicacion_componentes' => json_encode($componentesUbicacion, JSON_UNESCAPED_UNICODE), 'salario' => trim((string) ($data['rango_salarial_texto'] ?? '')) ?: null,
                'plazas' => max(1, (int) ($data['numero_plazas'] ?? 1)), 'motivo' => trim((string) ($data['motivo_solicitud'] ?? '')) ?: null, 'persona_reemplazada' => (int) ($reemplazo['id'] ?? 0) ?: null, 'nombre_reemplazo' => trim((string) ($reemplazo['nombre'] ?? '')) ?: null, 'puesto_reemplazo' => trim((string) ($reemplazo['puesto_nombre'] ?? '')) ?: null, 'departamento_reemplazo' => trim((string) ($reemplazo['departamento_nombre'] ?? '')) ?: null, 'coincidencia_reemplazo' => in_array(($reemplazo['coincidencia'] ?? ''), ['puesto_exacto','departamento'], true) ? $reemplazo['coincidencia'] : null,
                'prioridad' => $data['prioridad'], 'comentario_prioridad' => trim((string) ($data['comentario_prioridad'] ?? '')) ?: null, 'id' => $vacanteId
            ]
            );
            if (!empty($data['puede_editar_sueldo'])) {
                $this->db->execute('UPDATE reclutamiento_vacante SET sueldo_editado_por_persona_id = :persona, sueldo_editado_en = NOW() WHERE id = :id', ['persona' => $personaId, 'id' => $vacanteId]);
            }
            $this->guardarRequisitosVacante($vacanteId, $requisitos, $catalogoPuestoId);
            $this->db->execute('DELETE FROM reclutamiento_vacante_beneficio WHERE vacante_id = :vacante', ['vacante' => $vacanteId]);
            $this->sincronizarBeneficios($vacanteId, $this->resolverBeneficiosSeleccionados($data, $catalogoPuestoId, $personaId));
            $this->db->execute("DELETE FROM reclutamiento_vacante_autorizador WHERE vacante_id = :vacante AND origen = 'estructura_departamento' AND estado = 'pendiente'", ['vacante' => $vacanteId]);
            $this->sincronizarAutorizadoresDeEstructura($vacanteId, (int) ($data['puesto_id'] ?? 0), $personaId);
            $this->bitacora($personaId, 'vacante_actualizada', 'vacante', $vacanteId, []);
        });
    }

    private function validarCatalogoPuestoVacante(int $catalogoPuestoId): int
    {
        if ($catalogoPuestoId <= 0) return 0;
        if (!$this->db->one('SELECT id FROM reclutamiento_catalogo_puesto_vacante WHERE id = :id AND activo = 1 LIMIT 1', ['id' => $catalogoPuestoId])) {
            throw new \InvalidArgumentException('El puesto seleccionado no existe en el catálogo local de Vacantes.');
        }
        return $catalogoPuestoId;
    }

    /**
     * El número de plazas concentra toda la necesidad de un puesto. Por ello
     * sólo puede existir una solicitud abierta por puesto del catálogo.
     */
    private function asegurarSinVacanteAbiertaParaPuesto(int $catalogoPuestoId, int $vacanteExcluidaId = 0): void
    {
        if ($catalogoPuestoId <= 0) return;
        // El bloqueo del catálogo evita que dos solicitudes simultáneas pasen
        // la validación antes de insertar su respectiva vacante.
        $this->db->one('SELECT id FROM reclutamiento_catalogo_puesto_vacante WHERE id = :id FOR UPDATE', ['id' => $catalogoPuestoId]);
        $estatusAbiertos = "'" . implode("','", self::ESTATUS_ABIERTOS) . "'";
        $sql = "SELECT id FROM reclutamiento_vacante
                WHERE catalogo_puesto_vacante_id = :puesto
                  AND estatus IN ({$estatusAbiertos})";
        $parametros = ['puesto' => $catalogoPuestoId];
        if ($vacanteExcluidaId > 0) {
            $sql .= ' AND id <> :vacante';
            $parametros['vacante'] = $vacanteExcluidaId;
        }
        $sql .= ' ORDER BY id DESC LIMIT 1 FOR UPDATE';
        if ($this->db->one($sql, $parametros)) {
            throw new \DomainException('Ya existe una vacante abierta para este puesto. Ajusta el número de plazas de la vacante existente o ciérrala antes de solicitar otra.');
        }
    }

    /** Resuelve los requisitos elegidos; los nuevos se vuelven sugerencias del puesto local. */
    private function resolverRequisitosSeleccionados(array $data, int $catalogoPuestoId, int $personaId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($data['requisito_ids'] ?? [])), static fn (int $id): bool => $id > 0)));
        foreach ((array) ($data['nuevos_requisitos'] ?? []) as $nombre) {
            $nombre = trim((string) $nombre);
            if ($nombre === '') continue;
            $registro = $this->db->one('SELECT id FROM reclutamiento_requisito_catalogo WHERE nombre = :nombre LIMIT 1', ['nombre' => $nombre]);
            $requisitoId = (int) ($registro['id'] ?? 0);
            if ($requisitoId <= 0) {
                $requisitoId = $this->db->insert('INSERT INTO reclutamiento_requisito_catalogo (clave, nombre, tipo, activo) VALUES (:clave, :nombre, \'otro\', 1)', ['clave' => 'vac_' . substr(hash('sha256', mb_strtolower($nombre, 'UTF-8')), 0, 24), 'nombre' => $nombre]);
            }
            $ids[] = $requisitoId;
        }
        $ids = array_slice(array_values(array_unique($ids)), 0, 8);
        if (!$ids && $catalogoPuestoId > 0) {
            $ids = array_map('intval', array_column($this->db->all("SELECT requisito_id FROM reclutamiento_puesto_requisito WHERE catalogo_puesto_vacante_id = :puesto AND tipo_uso = 'difusion' AND activo = 1 ORDER BY orden, id", ['puesto' => $catalogoPuestoId]), 'requisito_id'));
        }
        if ($catalogoPuestoId > 0) {
            foreach ($ids as $orden => $requisitoId) {
                $this->db->execute("INSERT INTO reclutamiento_puesto_requisito (puesto_id, catalogo_puesto_vacante_id, requisito_id, tipo_uso, origen, obligatorio, orden, activo, creado_por_persona_id) VALUES (NULL, :puesto, :requisito, 'difusion', 'manual', 1, :orden, 1, :persona) ON DUPLICATE KEY UPDATE tipo_uso = 'difusion', activo = 1, orden = VALUES(orden)", ['puesto' => $catalogoPuestoId, 'requisito' => $requisitoId, 'orden' => $orden + 1, 'persona' => $personaId ?: null]);
            }
        }
        if (count($ids) < 4) throw new \InvalidArgumentException('Selecciona al menos cuatro requisitos.');
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        return $this->db->all('SELECT id, nombre, tipo, descripcion FROM reclutamiento_requisito_catalogo WHERE activo = 1 AND id IN (' . $marcadores . ') ORDER BY FIELD(id, ' . $marcadores . ')', array_merge($ids, $ids));
    }

    private function guardarRequisitosVacante(int $vacanteId, array $requisitos, int $catalogoPuestoId): void
    {
        $this->db->execute('DELETE FROM reclutamiento_requisito WHERE vacante_id = :vacante', ['vacante' => $vacanteId]);
        foreach ($requisitos as $orden => $requisito) {
            $this->db->insert('INSERT INTO reclutamiento_requisito (vacante_id, categoria, nombre, descripcion, peso, obligatorio, orden) VALUES (:vacante, :categoria, :nombre, :descripcion, 1, 1, :orden)', ['vacante' => $vacanteId, 'categoria' => $requisito['tipo'] ?? 'otro', 'nombre' => $requisito['nombre'], 'descripcion' => $requisito['descripcion'] ?? null, 'orden' => $orden + 1]);
        }
        $criterios = $this->db->all(
            "SELECT c.tipo, c.nombre, c.descripcion, pr.obligatorio, pr.anos_experiencia_min, pr.valor_requerido, pr.observacion, pr.peso, pr.orden
             FROM reclutamiento_puesto_requisito pr
             INNER JOIN reclutamiento_requisito_catalogo c ON c.id = pr.requisito_id AND c.activo = 1
             WHERE pr.catalogo_puesto_vacante_id = :puesto AND pr.tipo_uso = 'evaluacion' AND pr.activo = 1
             ORDER BY pr.orden, pr.id",
            ['puesto' => $catalogoPuestoId]
        );
        foreach ($criterios as $criterio) {
            $detalle = array_filter([
                $criterio['descripcion'] ?? null,
                !empty($criterio['anos_experiencia_min']) ? 'Experiencia mínima: ' . $criterio['anos_experiencia_min'] . ' años.' : null,
                $criterio['valor_requerido'] ?? null,
                $criterio['observacion'] ?? null,
            ], static fn ($valor): bool => is_string($valor) && trim($valor) !== '');
            $this->db->insert('INSERT INTO reclutamiento_requisito (vacante_id, categoria, nombre, descripcion, peso, obligatorio, orden) VALUES (:vacante, :categoria, :nombre, :descripcion, :peso, :obligatorio, :orden)', ['vacante' => $vacanteId, 'categoria' => $criterio['tipo'] ?? 'otro', 'nombre' => $criterio['nombre'], 'descripcion' => implode(' ', $detalle) ?: null, 'peso' => max(0.01, (float) ($criterio['peso'] ?? 1)), 'obligatorio' => (int) $criterio['obligatorio'], 'orden' => count($requisitos) + (int) $criterio['orden']]);
        }
    }

    /** Resuelve los beneficios elegidos; los nuevos se vuelven sugerencias del puesto local. */
    private function resolverBeneficiosSeleccionados(array $data, int $catalogoPuestoId, int $personaId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($data['beneficio_ids'] ?? [])), static fn (int $id): bool => $id > 0)));
        foreach ((array) ($data['nuevos_beneficios'] ?? []) as $nombre) {
            $nombre = trim((string) $nombre);
            if ($nombre === '') continue;
            $registro = $this->db->one('SELECT id FROM reclutamiento_beneficio_catalogo WHERE nombre = :nombre LIMIT 1', ['nombre' => $nombre]);
            $beneficioId = (int) ($registro['id'] ?? 0);
            if ($beneficioId <= 0) $beneficioId = $this->db->insert('INSERT INTO reclutamiento_beneficio_catalogo (nombre, activo) VALUES (:nombre, 1)', ['nombre' => $nombre]);
            $ids[] = $beneficioId;
        }
        $ids = array_slice(array_values(array_unique($ids)), 0, 8);
        if (count($ids) < 3) throw new \InvalidArgumentException('Selecciona al menos tres beneficios.');
        if ($catalogoPuestoId > 0) {
            foreach ($ids as $orden => $beneficioId) {
                $this->db->execute("INSERT INTO reclutamiento_vacante_beneficio (vacante_id, catalogo_puesto_vacante_id, beneficio_id, origen, orden, activo, creado_por_persona_id) VALUES (NULL, :puesto, :beneficio, 'puesto', :orden, 1, :persona) ON DUPLICATE KEY UPDATE activo = 1, orden = VALUES(orden)", ['puesto' => $catalogoPuestoId, 'beneficio' => $beneficioId, 'orden' => $orden + 1, 'persona' => $personaId ?: null]);
            }
        }
        return $ids;
    }

    /** Copia el perfil local de puesto una vez a la vacante para conservar una evaluación estable por postulación. */
    private function sincronizarRequisitosDePerfil(int $vacanteId, int $puestoId): void
    {
        if ($puestoId <= 0) return;
        $existentes = (int) (($this->db->one('SELECT COUNT(*) AS total FROM reclutamiento_requisito WHERE vacante_id = :vacante AND activo = 1', ['vacante' => $vacanteId])['total'] ?? 0));
        if ($existentes > 0) return;
        $perfil = $this->db->all(
            "SELECT c.tipo, c.nombre, c.descripcion, pr.obligatorio, pr.anos_experiencia_min, pr.valor_requerido, pr.observacion, pr.orden
             FROM reclutamiento_puesto_requisito pr
             INNER JOIN reclutamiento_requisito_catalogo c ON c.id = pr.requisito_id AND c.activo = 1
             WHERE pr.puesto_id = :puesto AND pr.activo = 1 ORDER BY pr.orden, pr.id",
            ['puesto' => $puestoId]
        );
        foreach ($perfil as $requisito) {
            $detalle = array_filter([
                $requisito['descripcion'] ?? null,
                !empty($requisito['anos_experiencia_min']) ? 'Experiencia mínima: ' . $requisito['anos_experiencia_min'] . ' años.' : null,
                $requisito['valor_requerido'] ?? null,
                $requisito['observacion'] ?? null,
            ], static fn ($valor): bool => is_string($valor) && trim($valor) !== '');
            $this->db->insert(
                'INSERT INTO reclutamiento_requisito (vacante_id, categoria, nombre, descripcion, peso, obligatorio, orden) VALUES (:vacante, :categoria, :nombre, :descripcion, 1, :obligatorio, :orden)',
                ['vacante' => $vacanteId, 'categoria' => $requisito['tipo'], 'nombre' => $requisito['nombre'], 'descripcion' => implode(' ', $detalle) ?: null, 'obligatorio' => (int) $requisito['obligatorio'], 'orden' => (int) $requisito['orden']]
            );
        }
    }

    private function fichaPuesto(int $puestoId): array
    {
        $perfil = $this->db->one('SELECT COALESCE(rango_salarial_referencia, \'\') AS salario FROM reclutamiento_perfil_puesto WHERE puesto_id = :puesto AND activo = 1 LIMIT 1', ['puesto' => $puestoId]) ?: [];
        $requisitos = $this->db->all("SELECT c.nombre FROM reclutamiento_puesto_requisito pr INNER JOIN reclutamiento_requisito_catalogo c ON c.id = pr.requisito_id AND c.activo = 1 WHERE pr.puesto_id = :puesto AND pr.activo = 1 ORDER BY pr.orden, pr.id", ['puesto' => $puestoId]);
        return ['salario' => trim((string) ($perfil['salario'] ?? '')), 'requisitos' => implode("\n", array_column($requisitos, 'nombre'))];
    }

    private function sincronizarBeneficios(int $vacanteId, array $beneficioIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $beneficioIds), static fn (int $id): bool => $id > 0)));
        if (count($ids) > 8) throw new \InvalidArgumentException('Selecciona máximo ocho beneficios.');
        foreach ($ids as $orden => $beneficioId) {
            $beneficio = $this->db->one('SELECT id FROM reclutamiento_beneficio_catalogo WHERE id = :id AND activo = 1 LIMIT 1', ['id' => $beneficioId]);
            if (!$beneficio) throw new \InvalidArgumentException('El beneficio seleccionado no es válido.');
            $this->db->insert('INSERT INTO reclutamiento_vacante_beneficio (vacante_id, beneficio_id, orden) VALUES (:vacante, :beneficio, :orden)', ['vacante' => $vacanteId, 'beneficio' => $beneficioId, 'orden' => $orden + 1]);
        }
    }

    /** Guarda todos los directivos activos del mismo departamento, sin escalar a áreas o direcciones. */
    private function sincronizarAutorizadoresDeEstructura(int $vacanteId, int $puestoId, int $personaAsignadora): void
    {
        $directivos = (new CatalogoCorporativoConsulta())->directivosDelDepartamentoDelPuesto($puestoId);
        foreach ($directivos as $directivo) {
            $personaId = (int) ($directivo['persona_id'] ?? 0);
            if ($personaId <= 0) continue;
            $this->db->execute(
                "INSERT INTO reclutamiento_vacante_autorizador
                    (vacante_id, persona_corporativa_id, puesto_corporativo_id, departamento_corporativo_id, area_corporativa_id, origen, estado, asignado_por_persona_id)
                 VALUES (:vacante, :persona, :puesto, :departamento, :area, 'estructura_departamento', 'pendiente', :asignador)
                 ON DUPLICATE KEY UPDATE
                    puesto_corporativo_id = VALUES(puesto_corporativo_id),
                    departamento_corporativo_id = VALUES(departamento_corporativo_id),
                    area_corporativa_id = VALUES(area_corporativa_id),
                    updated_at = NOW()",
                [
                    'vacante' => $vacanteId,
                    'persona' => $personaId,
                    'puesto' => (int) ($directivo['puesto_id'] ?? 0) ?: null,
                    'departamento' => (int) ($directivo['departamento_id'] ?? 0) ?: null,
                    'area' => (int) ($directivo['area_id'] ?? 0) ?: null,
                    'asignador' => $personaAsignadora ?: null,
                ]
            );
        }
    }

    /** Deja trazabilidad del dictamen temporal del administrador sin exponer autorizadores en el formulario. */
    private function registrarResolucionAutorizador(int $vacanteId, int $personaId, string $dictamen, string $comentario): void
    {
        $estado = $dictamen === 'autorizada' ? 'autorizado' : 'rechazado';
        $existente = $this->db->one(
            'SELECT id FROM reclutamiento_vacante_autorizador WHERE vacante_id = :vacante AND persona_corporativa_id = :persona LIMIT 1',
            ['vacante' => $vacanteId, 'persona' => $personaId]
        );
        if ($existente) {
            $this->db->execute(
                'UPDATE reclutamiento_vacante_autorizador SET estado = :estado, resuelto_en = NOW(), comentario = :comentario WHERE id = :id',
                ['estado' => $estado, 'comentario' => $comentario ?: null, 'id' => $existente['id']]
            );
        } else {
            $this->db->insert(
                "INSERT INTO reclutamiento_vacante_autorizador (vacante_id, persona_corporativa_id, origen, estado, asignado_por_persona_id, resuelto_en, comentario)
                 VALUES (:vacante, :persona, 'administrador_temporal', :estado, :persona, NOW(), :comentario)",
                ['vacante' => $vacanteId, 'persona' => $personaId, 'estado' => $estado, 'comentario' => $comentario ?: null]
            );
        }
        $this->db->execute(
            "UPDATE reclutamiento_vacante_autorizador
             SET estado = 'no_requerido', resuelto_en = NOW()
             WHERE vacante_id = :vacante AND persona_corporativa_id <> :persona AND estado = 'pendiente'",
            ['vacante' => $vacanteId, 'persona' => $personaId]
        );
    }


    private function bitacora(int $personaId, string $accion, string $entidad, int $entidadId, array $detalle): void
    {
        $this->db->insert('INSERT INTO reclutamiento_bitacora (persona_id, accion, entidad_tipo, entidad_id, detalle_json) VALUES (:persona, :accion, :entidad, :id, :detalle)', ['persona' => $personaId ?: null, 'accion' => $accion, 'entidad' => $entidad, 'id' => $entidadId, 'detalle' => json_encode($detalle, JSON_UNESCAPED_UNICODE)]);
    }

}
