<?php
namespace Models\ReclutamientoData;

use Services\ConectFacebookCloudApi;

class CampaniaRepositorio { public function __construct(private \Core\DatabaseReclutamiento $db) {} 
    /** Pausa sólo la operación local; no llama ni modifica campañas externas de Meta. */
    public function pausarCampania(int $campaniaId, string $motivo, ?string $reanudarEstimado, int $personaId): void
    {
        $motivo = trim($motivo); if ($motivo === '') throw new \InvalidArgumentException('Indica el motivo de la pausa.');
        $this->db->transaction(function () use ($campaniaId,$motivo,$reanudarEstimado,$personaId): void {
            $campania=$this->db->one('SELECT id, estatus FROM reclutamiento_campania WHERE id=:id FOR UPDATE',['id'=>$campaniaId]);
            if(!$campania) throw new \InvalidArgumentException('No se encontró la campaña.');
            if(in_array((string)$campania['estatus'],['cancelada','finalizada'],true)) throw new \DomainException('La campaña ya no puede pausarse.');
            $this->db->execute("UPDATE reclutamiento_campania SET estatus='pausada', motivo_pausa=:motivo, reanudar_estimado_en=:fecha, pausada_por_persona_id=:persona, pausada_en=NOW() WHERE id=:id",['motivo'=>$motivo,'fecha'=>$reanudarEstimado ?: null,'persona'=>$personaId ?: null,'id'=>$campaniaId]);
            $this->db->execute("UPDATE reclutamiento_publicacion SET estado='pausada' WHERE campania_id=:id AND estado IN ('borrador','pendiente_aprobacion','programada','error')",['id'=>$campaniaId]);
            $this->db->insert("INSERT INTO reclutamiento_bitacora (persona_id,accion,entidad_tipo,entidad_id,detalle_json) VALUES (:persona,'campania_pausada','campania',:id,:detalle)",['persona'=>$personaId ?: null,'id'=>$campaniaId,'detalle'=>json_encode(['motivo'=>$motivo,'reanudar_estimado_en'=>$reanudarEstimado],JSON_UNESCAPED_UNICODE)]);
        });
    }
    /** Reanuda sólo el flujo local; no dispara publicaciones ni llamadas a Meta. */
    public function reanudarCampania(int $campaniaId, string $motivo, int $personaId): void
    {
        $motivo=trim($motivo); if($motivo==='') throw new \InvalidArgumentException('Indica el motivo de la reanudación.');
        $this->db->transaction(function() use($campaniaId,$motivo,$personaId): void {
            $campania=$this->db->one('SELECT id,estatus FROM reclutamiento_campania WHERE id=:id FOR UPDATE',['id'=>$campaniaId]);
            if(!$campania) throw new \InvalidArgumentException('No se encontró la campaña.');
            if((string)$campania['estatus']!=='pausada') throw new \DomainException('Sólo se puede reanudar una campaña pausada.');
            $hayProgramadas=$this->db->one('SELECT id FROM reclutamiento_publicacion WHERE campania_id=:id AND programada_para IS NOT NULL LIMIT 1',['id'=>$campaniaId]);
            $estado=$hayProgramadas?'programada':'en_preparacion';
            $this->db->execute('UPDATE reclutamiento_campania SET estatus=:estado,motivo_reanudacion=:motivo,reanudada_por_persona_id=:persona,reanudada_en=NOW() WHERE id=:id',['estado'=>$estado,'motivo'=>$motivo,'persona'=>$personaId ?: null,'id'=>$campaniaId]);
            $this->db->execute("UPDATE reclutamiento_publicacion SET estado=CASE WHEN programada_para IS NULL THEN 'pendiente_aprobacion' ELSE 'programada' END WHERE campania_id=:id AND estado='pausada'",['id'=>$campaniaId]);
            $this->db->insert("INSERT INTO reclutamiento_bitacora (persona_id,accion,entidad_tipo,entidad_id,detalle_json) VALUES (:persona,'campania_reanudada','campania',:id,:detalle)",['persona'=>$personaId ?: null,'id'=>$campaniaId,'detalle'=>json_encode(['motivo'=>$motivo,'estado_resultante'=>$estado],JSON_UNESCAPED_UNICODE)]);
        });
    }
    public function actualizarEstadoCampania(int $campaniaId, string $estado, int $personaId): void
    {
        $permitidos = ['pendiente_aprobacion', 'programada', 'pausada', 'cancelada'];
        if (!in_array($estado, $permitidos, true)) throw new \InvalidArgumentException('El estado solicitado no es válido.');
        $this->db->transaction(function () use ($campaniaId, $estado, $personaId): void {
            $campania = $this->db->one('SELECT id FROM reclutamiento_campania WHERE id=:id FOR UPDATE', ['id' => $campaniaId]);
            if (!$campania) throw new \InvalidArgumentException('No se encontró la campaña.');
            if ($estado === 'programada') {
                $sinFecha = $this->db->one('SELECT id FROM reclutamiento_publicacion WHERE campania_id=:id AND programada_para IS NULL LIMIT 1', ['id' => $campaniaId]);
                if ($sinFecha) throw new \DomainException('Indica la fecha programada antes de programar la campaña.');
                $vacantes = $this->db->all('SELECT DISTINCT vacante_id FROM reclutamiento_publicacion WHERE campania_id=:id', ['id' => $campaniaId]);
                foreach ($vacantes as $vacante) (new VacanteRepositorio($this->db))->obtenerParaDifusion((int) $vacante['vacante_id'], true);
            }
            $this->db->execute('UPDATE reclutamiento_publicacion SET estado=:estado WHERE campania_id=:id AND estado <> \'publicada\'', ['estado' => $estado, 'id' => $campaniaId]);
            $estatusCampania = $estado === 'pendiente_aprobacion' ? 'en_preparacion' : $estado;
            $this->db->execute('UPDATE reclutamiento_campania SET estatus=:estado WHERE id=:id', ['estado' => $estatusCampania, 'id' => $campaniaId]);
            $this->db->insert('INSERT INTO reclutamiento_bitacora (persona_id, accion, entidad_tipo, entidad_id, detalle_json) VALUES (:persona,:accion,\'campania\',:id,:detalle)', ['persona' => $personaId, 'accion' => 'campania_' . $estado, 'id' => $campaniaId, 'detalle' => json_encode(['estado' => $estado], JSON_UNESCAPED_UNICODE)]);
        });
    }

    public function guardarPlantillaCanva(array $data, int $personaId): int
    {
        $id = (int) ($data['id'] ?? 0);
        $params = ['nombre' => $data['nombre'], 'canal' => $data['canal'], 'formato' => $data['formato'] ?: null, 'url' => $data['canva_url'], 'campos' => $data['campos_permitidos_json'] ?: null, 'persona' => $personaId];
        if ($id > 0) {
            $params['id'] = $id;
            $actualizados = $this->db->execute("UPDATE reclutamiento_plantilla_canva SET nombre=:nombre, canal=:canal, formato=:formato, canva_url=:url, campos_permitidos_json=:campos WHERE id=:id", $params);
            if ($actualizados <= 0 && !$this->db->one('SELECT id FROM reclutamiento_plantilla_canva WHERE id=:id', ['id' => $id])) throw new \InvalidArgumentException('No se encontró la plantilla Canva.');
            return $id;
        }
        return $this->db->insert("INSERT INTO reclutamiento_plantilla_canva (nombre, canal, formato, canva_url, campos_permitidos_json, creado_por_persona_id) VALUES (:nombre,:canal,:formato,:url,:campos,:persona)", $params);
    }

    public function cambiarEstadoPlantillaCanva(int $id, string $estado): void
    {
        if (!in_array($estado, ['activa', 'inactiva'], true)) throw new \InvalidArgumentException('El estado de la plantilla no es válido.');
        if ($this->db->execute('UPDATE reclutamiento_plantilla_canva SET estado=:estado WHERE id=:id', ['estado' => $estado, 'id' => $id]) <= 0) throw new \InvalidArgumentException('No se encontró la plantilla Canva.');
    }

    /** Crea una campaña con publicaciones independientes por vacante y canal. */
    public function crearCampaniaConPublicaciones(array $data, int $personaId): int
    {
        return $this->db->transaction(function () use ($data, $personaId): int {
            $permitidos = ['facebook','instagram','whatsapp','x','tiktok','otro'];
            $vacantes = new VacanteRepositorio($this->db); $preparadas = []; $claves = []; $estados = [];
            foreach ((array) $data['publicaciones'] as $publicacion) {
                $vacanteId = (int) ($publicacion['vacante_id'] ?? 0); $canal = strtolower(trim((string) ($publicacion['canal'] ?? ''))); $plantillaId = (int) ($publicacion['plantilla_canva_id'] ?? 0);
                if ($vacanteId <= 0 || !in_array($canal, $permitidos, true)) throw new \InvalidArgumentException('Cada publicación requiere una vacante y un canal válidos.');
                $clave = $vacanteId . ':' . $canal; if (isset($claves[$clave])) throw new \DomainException('No repitas la misma vacante y canal dentro de la campaña.'); $claves[$clave] = true;
                $plantilla = $plantillaId > 0 ? $this->db->one("SELECT id FROM reclutamiento_plantilla_canva WHERE id=:id AND estado='activa' AND canal=:canal AND formato=:formato LIMIT 1", ['id'=>$plantillaId,'canal'=>$canal,'formato'=>$data['formato']]) : null;
                if ($plantillaId > 0 && !$plantilla) throw new \DomainException('La plantilla seleccionada ya no está disponible.');
                $ubicacion = $this->db->one('SELECT TRIM(COALESCE(u.estado, \'\')) AS estado FROM reclutamiento_vacante v LEFT JOIN reclutamiento_ubicacion u ON u.id=v.ubicacion_id WHERE v.id=:id LIMIT 1', ['id'=>$vacanteId]);
                $estado = mb_strtoupper(trim((string)($ubicacion['estado'] ?? '')), 'UTF-8');
                if ($estado === '') throw new \DomainException('Cada vacante debe tener un estado definido antes de crear una campaña.');
                $estados[$estado] = true;
                $preparadas[] = ['vacante_id'=>$vacanteId,'canal'=>$canal,'plantilla_id'=>$plantilla ? (int)$plantilla['id'] : null,'flyer_generado_id'=>(int)($publicacion['flyer_generado_id'] ?? 0),'ficha'=>$vacantes->fichaDifusion($vacanteId, true)];
            }
            if (!$preparadas) throw new \InvalidArgumentException('Agrega al menos una publicación.');
            if (count($estados) !== 1) throw new \DomainException('Las vacantes de una campaña deben pertenecer al mismo estado.');
            $campaniaId = $this->db->insert("INSERT INTO reclutamiento_campania (nombre,objetivo,publico_principal,tono,llamado_accion,estatus,presupuesto_total,moneda,fecha_inicio,fecha_fin,creado_por_persona_id) VALUES (:nombre,:objetivo,:publico,:tono,:cta,'en_preparacion',:presupuesto,'MXN',:inicio,:fin,:persona)", ['nombre'=>$data['nombre'],'objetivo'=>$data['objetivo'],'publico'=>$data['publico_principal'] ?: null,'tono'=>$data['tono'] ?: null,'cta'=>$data['llamado_accion'] ?: null,'presupuesto'=>($data['presupuesto'] ?? null),'inicio'=>$data['programada_para'] ?: null,'fin'=>$data['fecha_fin'] ?: null,'persona'=>$personaId]);
            foreach ($preparadas as $publicacion) { $publicacionId=$this->db->insert("INSERT INTO reclutamiento_publicacion (campania_id,vacante_id,plantilla_canva_id,canal,contenido_texto,programada_para,estado) VALUES (:campania,:vacante,:plantilla,:canal,:contenido,:programada,'pendiente_aprobacion')", ['campania'=>$campaniaId,'vacante'=>$publicacion['vacante_id'],'plantilla'=>$publicacion['plantilla_id'],'canal'=>$publicacion['canal'],'contenido'=>$this->contenidoDeFicha($publicacion['ficha'],(string)$data['objetivo']),'programada'=>$data['programada_para'] ?: null]); (new PlantillaFlyerRepositorio($this->db))->vincularPublicacion($publicacion['flyer_generado_id'],$publicacionId,$publicacion['vacante_id']); }
            if (!empty($data['meta_configuracion'])) {
                $this->bitacora($personaId, 'campania_meta_configurada', 'campania', $campaniaId, (array) $data['meta_configuracion']);
            }
            return $campaniaId;
        });
    }

    public function crearCampania(array $data, int $personaId): int
    {
        return $this->db->transaction(function () use ($data, $personaId): int {
            $plantilla = $this->db->one(
                "SELECT id FROM reclutamiento_plantilla_canva WHERE id = :id AND estado = 'activa' AND canal = :canal AND formato = :formato LIMIT 1",
                ['id' => $data['plantilla_canva_id'], 'canal' => $data['canal'], 'formato' => $data['formato']]
            );
            if (!$plantilla) throw new \DomainException('Selecciona una plantilla Canva activa y compatible con el canal.');

            $vacantes = new VacanteRepositorio($this->db);
            $fichas = [];
            foreach ($data['vacante_ids'] as $vacanteId) {
                $vacanteId = (int) $vacanteId;
                $fichas[$vacanteId] = $vacantes->fichaDifusion($vacanteId, true);
            }

            $campaniaId = $this->db->insert(
                "INSERT INTO reclutamiento_campania (nombre, objetivo, publico_principal, tono, llamado_accion, estatus, fecha_inicio, creado_por_persona_id)
                 VALUES (:nombre, :objetivo, :publico, :tono, :cta, 'borrador', :inicio, :persona)",
                ['nombre' => $data['nombre'], 'objetivo' => $data['objetivo'], 'publico' => $data['publico_principal'] ?: null, 'tono' => $data['tono'] ?: null, 'cta' => $data['llamado_accion'] ?: null, 'inicio' => $data['programada_para'] ?: null, 'persona' => $personaId]
            );
            foreach ($data['vacante_ids'] as $vacanteId) {
                $this->db->insert(
                    "INSERT INTO reclutamiento_publicacion (campania_id, vacante_id, plantilla_canva_id, canal, contenido_texto, programada_para, estado)
                     VALUES (:campania, :vacante, :plantilla, :canal, :contenido, :programada, 'borrador')",
                    ['campania' => $campaniaId, 'vacante' => $vacanteId, 'plantilla' => $plantilla['id'], 'canal' => $data['canal'], 'contenido' => $this->contenidoDeFicha($fichas[(int) $vacanteId], (string) $data['objetivo']), 'programada' => $data['programada_para'] ?: null]
                );
            }
            return $campaniaId;
        });
    }

    /**
     * Envía a Facebook las publicaciones de una campaña que aún no han sido
     * entregadas al canal. La llamada externa ocurre sólo al invocar este método.
     *
     * @return array{publicadas:int,errores:int,omitidas:int}
     */
    public function publicarFacebook(int $campaniaId, int $personaId, bool $soloVencidas = false): array
    {
        $campania = $this->db->one(
            'SELECT id, estatus FROM reclutamiento_campania WHERE id = :id LIMIT 1',
            ['id' => $campaniaId]
        );
        if (!$campania) {
            throw new \InvalidArgumentException('No se encontró la campaña.');
        }
        if (in_array((string) $campania['estatus'], ['cancelada', 'finalizada'], true)) {
            throw new \DomainException('La campaña no está disponible para publicar.');
        }

        $condicionFecha = $soloVencidas ? ' AND (p.programada_para IS NULL OR p.programada_para <= NOW())' : '';
        $publicaciones = $this->db->all(
            "SELECT p.id, p.vacante_id, COALESCE(p.contenido_texto, '') AS contenido_texto
             FROM reclutamiento_publicacion p
             WHERE p.campania_id = :campania
               AND p.canal = 'facebook'
               AND p.estado IN ('borrador', 'pendiente_aprobacion', 'programada', 'error'){$condicionFecha}
             ORDER BY p.id",
            ['campania' => $campaniaId]
        );
        if (!$publicaciones) {
            return ['publicadas' => 0, 'errores' => 0, 'omitidas' => 0];
        }

        $resultado = ['publicadas' => 0, 'errores' => 0, 'omitidas' => 0];
        $facebook = new ConectFacebookCloudApi();
        foreach ($publicaciones as $publicacion) {
            $publicacionId = (int) $publicacion['id'];
            $vacanteId = (int) $publicacion['vacante_id'];
            $contenido = trim((string) $publicacion['contenido_texto']);
            if ($vacanteId <= 0 || $contenido === '') {
                $this->marcarErrorPublicacion($publicacionId, 'La publicación no tiene vacante o contenido válido.');
                $resultado['errores']++;
                continue;
            }
            try {
                (new VacanteRepositorio($this->db))->obtenerParaDifusion($vacanteId, true);
                $respuesta = $facebook->publicar($contenido);
                $externoId = trim((string) ($respuesta['post_id'] ?? $respuesta['id'] ?? ''));
                $externoUrl = $externoId !== '' ? 'https://www.facebook.com/' . rawurlencode($externoId) : null;
                $this->db->transaction(function () use ($publicacionId, $vacanteId, $personaId, $externoId, $externoUrl): void {
                    $this->db->execute(
                        "UPDATE reclutamiento_publicacion
                         SET estado = 'publicada', publicada_en = NOW(), externo_id = :externo,
                             externo_url = :url, error_detalle = NULL
                         WHERE id = :id AND estado <> 'publicada'",
                        ['externo' => $externoId ?: null, 'url' => $externoUrl, 'id' => $publicacionId]
                    );
                    $this->db->execute(
                        "UPDATE reclutamiento_vacante
                         SET estatus = 'publicada', publicado_por_persona_id = :persona, publicado_en = NOW()
                         WHERE id = :vacante",
                        ['persona' => $personaId ?: null, 'vacante' => $vacanteId]
                    );
                    $this->bitacora($personaId, 'campania_publicacion_facebook', 'publicacion', $publicacionId, ['externo_id' => $externoId]);
                });
                $resultado['publicadas']++;
            } catch (\Throwable $error) {
                $this->marcarErrorPublicacion($publicacionId, $error->getMessage());
                $this->bitacora($personaId, 'campania_publicacion_facebook_error', 'publicacion', $publicacionId, ['error' => $error->getMessage()]);
                $resultado['errores']++;
            }
        }

        if ($resultado['publicadas'] > 0) {
            $this->db->execute("UPDATE reclutamiento_campania SET estatus = 'activa' WHERE id = :id", ['id' => $campaniaId]);
        }
        return $resultado;
    }

    /** Ejecuta únicamente publicaciones Facebook programadas cuya fecha ya llegó. */
    public function publicarFacebookProgramadas(int $personaId = 0): array
    {
        $campanias = $this->db->all(
            "SELECT DISTINCT c.id
             FROM reclutamiento_campania c
             INNER JOIN reclutamiento_publicacion p ON p.campania_id = c.id
             WHERE c.estatus = 'programada' AND p.canal = 'facebook'
               AND p.estado = 'programada' AND p.programada_para <= NOW()"
        );
        $resultado = ['campanias' => 0, 'publicadas' => 0, 'errores' => 0];
        foreach ($campanias as $campania) {
            $envio = $this->publicarFacebook((int) $campania['id'], $personaId, true);
            $resultado['campanias']++;
            $resultado['publicadas'] += $envio['publicadas'];
            $resultado['errores'] += $envio['errores'];
        }
        return $resultado;
    }

    private function marcarErrorPublicacion(int $publicacionId, string $detalle): void
    {
        $this->db->execute(
            "UPDATE reclutamiento_publicacion
             SET estado = 'error', error_detalle = :detalle
             WHERE id = :id AND estado <> 'publicada'",
            ['id' => $publicacionId, 'detalle' => mb_substr(trim($detalle), 0, 2000)]
        );
    }

    private function bitacora(int $personaId, string $accion, string $entidadTipo, int $entidadId, array $detalle): void
    {
        $this->db->insert(
            'INSERT INTO reclutamiento_bitacora (persona_id, accion, entidad_tipo, entidad_id, detalle_json) VALUES (:persona, :accion, :tipo, :id, :detalle)',
            ['persona' => $personaId ?: null, 'accion' => $accion, 'tipo' => $entidadTipo, 'id' => $entidadId, 'detalle' => json_encode($detalle, JSON_UNESCAPED_UNICODE)]
        );
    }

    /** Contenido base por vacante; el equipo ajusta el diseño exclusivamente dentro de Canva. */
    private function contenidoDeFicha(array $ficha, string $objetivo): string
    {
        $lineas = [
            'Objetivo: ' . (trim($objetivo) ?: 'Atracción de talento'),
            'Vacante: ' . $ficha['titulo'],
        ];
        if ($ficha['area'] !== '') $lineas[] = 'Área: ' . $ficha['area'];
        if ($ficha['ubicacion'] !== '') $lineas[] = 'Ubicación: ' . $ficha['ubicacion'];
        if ($ficha['rango_salarial'] !== '') $lineas[] = 'Rango salarial: ' . $ficha['rango_salarial'];
        if ((int) $ficha['numero_plazas'] > 1) $lineas[] = 'Plazas disponibles: ' . $ficha['numero_plazas'];
        if ($ficha['requisitos_perfil']) $lineas[] = 'Requisitos clave: ' . implode(', ', $ficha['requisitos_perfil']);
        elseif ($ficha['requisitos_texto'] !== '') $lineas[] = 'Requisitos: ' . $ficha['requisitos_texto'];
        $lineas[] = 'Llamado a la acción: Postúlate y comparte tu CV.';
        return implode("\n", $lineas);
    }

    /** @return array<int, mixed> */
}
