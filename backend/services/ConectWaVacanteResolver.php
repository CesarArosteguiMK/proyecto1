<?php

namespace Services;

use Core\DatabaseReclutamiento;

/** Resuelve una vacante por referencia de Meta o términos específicos del mensaje. */
final class ConectWaVacanteResolver
{
    public function __construct(private ?DatabaseReclutamiento $db = null) { $this->db ??= new DatabaseReclutamiento(); }

    /** @return array{origen:string,vacantes:array<int,array<string,mixed>>} */
    public function resolver(array $message): array
    {
        $referral = (array) ($message['referral'] ?? []);
        $sourceId = trim((string) ($referral['source_id'] ?? ''));
        $sourceType = trim((string) ($referral['source_type'] ?? 'ad')) ?: 'ad';
        if ($sourceId !== '') {
            $vacantes = $this->db->all("SELECT v.id, v.titulo, v.estatus, COALESCE(v.ubicacion_texto, '') AS ubicacion FROM conect_wa_referencia_anuncio r INNER JOIN reclutamiento_vacante v ON v.id = r.vacante_id WHERE r.source_id = :source AND r.source_type = :tipo AND r.activo = 1 AND v.estatus IN ('publicada','activa')", ['source' => $sourceId, 'tipo' => $sourceType]);
            if ($vacantes === []) $vacantes = $this->db->all("SELECT v.id, v.titulo, v.estatus, COALESCE(v.ubicacion_texto, '') AS ubicacion FROM reclutamiento_publicacion p INNER JOIN reclutamiento_vacante v ON v.id = p.vacante_id WHERE p.externo_id = :source AND v.estatus IN ('publicada','activa')", ['source' => $sourceId]);
            if ($vacantes !== []) return ['origen' => 'referencia_meta', 'vacantes' => $vacantes];
        }
        $texto = trim((string) ($message['text']['body'] ?? '') . ' ' . (string) ($referral['headline'] ?? ''));
        $terminos = $this->terminos($texto);
        if (count($terminos) < 2) return ['origen' => 'sin_coincidencia', 'vacantes' => []];
        $coincidencias = [];
        foreach ($this->db->all("SELECT id, titulo, estatus, COALESCE(ubicacion_texto, '') AS ubicacion, CONCAT_WS(' ', titulo, COALESCE(area_nombre,''), COALESCE(ubicacion_texto,''), COALESCE(descripcion,'')) AS ficha FROM reclutamiento_vacante WHERE estatus IN ('publicada','activa')") as $vacante) {
            $ficha = $this->normalizar((string) $vacante['ficha']); $puntos = 0;
            foreach ($terminos as $termino) if (str_contains($ficha, $termino)) $puntos++;
            if ($puntos >= 2) { unset($vacante['ficha']); $vacante['_puntos'] = $puntos; $coincidencias[] = $vacante; }
        }
        usort($coincidencias, static fn(array $a, array $b): int => $b['_puntos'] <=> $a['_puntos']);
        foreach ($coincidencias as &$vacante) unset($vacante['_puntos']);
        return ['origen' => 'palabras_clave', 'vacantes' => array_slice($coincidencias, 0, 9)];
    }

    private function terminos(string $texto): array
    {
        $stop = ['hola','buenos','buenas','dias','tardes','noches','quiero','busco','vacante','vacantes','empleo','trabajo','para','con','del','las','los','una','uno','que','por'];
        return array_values(array_unique(array_filter(explode(' ', $this->normalizar($texto)), static fn(string $t): bool => strlen($t) >= 4 && !in_array($t, $stop, true))));
    }
    private function normalizar(string $texto): string { $texto = mb_strtolower($texto, 'UTF-8'); $texto = strtr($texto, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']); return trim(preg_replace('/[^a-z0-9]+/', ' ', $texto) ?: ''); }
}
