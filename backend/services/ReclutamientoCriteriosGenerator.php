<?php

namespace Services;

/** Genera propuestas editables de criterios internos; nunca las persiste por sí solo. */
class ReclutamientoCriteriosGenerator
{
    /** @return array<int, string> */
    public function generar(array $puesto): array
    {
        $contexto = [
            'puesto' => $puesto['puesto_homologado'] ?? '', 'departamento' => $puesto['departamento_nombre'] ?? '',
            'area' => $puesto['area_organizacional_nombre'] ?? '', 'seniority' => $puesto['seniority_perfil'] ?? '',
            'experiencia' => $puesto['experiencia_requerida'] ?? '', 'funciones' => $puesto['funciones_especificas'] ?? '',
        ];
        $respuesta = (new GeminiClient())->generate(
            'Eres especialista de selección. Devuelve únicamente JSON válido con la clave criterios: arreglo de exactamente 5 criterios internos verificables en CV. No repitas puesto, años de experiencia ni funciones literalmente. Cada criterio debe ser breve, profesional y sin datos sensibles.',
            'Genera criterios para: ' . json_encode($contexto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            900,
            true
        );
        if (empty($respuesta['success'])) throw new \RuntimeException((string) ($respuesta['mensaje'] ?? 'Gemini no pudo generar criterios.'));
        $texto = trim((string) $respuesta['texto']);
        $json = json_decode($texto, true);
        $criterios = is_array($json) ? ($json['criterios'] ?? []) : [];
        $criterios = array_values(array_unique(array_filter(array_map(static fn ($v): string => trim((string) $v), (array) $criterios), static fn (string $v): bool => $v !== '')));
        if (count($criterios) < 5) throw new \RuntimeException('Gemini no devolvió cinco criterios válidos.');
        return array_slice($criterios, 0, 5);
    }
}
