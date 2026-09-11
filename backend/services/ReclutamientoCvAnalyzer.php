<?php

namespace Services;

/**
 * Analiza un CV contra los requisitos de una vacante sin exponer credenciales
 * de Gemini al navegador. El resultado queda listo para persistirse localmente.
 */
class ReclutamientoCvAnalyzer
{
    /** @param array<int, array<string, mixed>> $requisitos */
    public function analizar(string $rutaArchivo, string $mimeType, array $requisitos): array
    {
        if (!is_readable($rutaArchivo)) {
            return ['success' => false, 'mensaje' => 'No se encontró el archivo de CV.'];
        }
        $contenido = file_get_contents($rutaArchivo);
        if (!is_string($contenido) || $contenido === '') {
            return ['success' => false, 'mensaje' => 'No se pudo leer el archivo de CV.'];
        }

        $criterios = array_map(static function (array $requisito): array {
            return [
                'id' => (int) $requisito['id'],
                'criterio' => (string) $requisito['nombre'],
                'evidencia_esperada' => (string) ($requisito['descripcion'] ?? ''),
                'puntos' => (float) $requisito['peso'],
                'obligatorio' => (bool) $requisito['obligatorio'],
            ];
        }, $requisitos);
        $prompt = "Analiza el CV adjunto contra esta descripción de puesto y sus criterios ponderados.\n" .
            "Reglas: usa exclusivamente evidencia explícita del CV; para cada criterio responde cumple, parcial o no_cumple; " .
            "parcial vale como máximo 50% de sus puntos; no consideres experiencia de atención al cliente como cobranza especializada; " .
            "si el CV limita expresamente su experiencia, respeta esa limitación; el porcentaje_general es la suma ponderada redondeada al entero. " .
            "Un 100% no procede en una revisión documental: aun con alta coincidencia debe quedar margen para validación humana. No inventes experiencia ni datos. " .
            "Sé conciso: máximo 5 fortalezas, 5 brechas, 5 preguntas, 240 caracteres por evidencia_texto y 1,200 caracteres en texto_filtrado.\n\nCriterios:\n" .
            json_encode($criterios, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $system = 'Eres un analista de selección. Devuelve únicamente JSON válido con candidato (objeto con nombre, apellido_paterno y apellido_materno; usa cadena vacía si no aparece claramente), datos_personales (objeto con residencia), porcentaje_general (0 a 100), resumen, fortalezas (arreglo), brechas (arreglo), recomendacion, texto_filtrado (resumen estructurado del CV: perfil, experiencia, competencias y formación; no incluyas teléfonos, correo, domicilio, CURP ni otra información sensible), preguntas_entrevista (arreglo de 3 a 5 preguntas concretas, basadas sólo en brechas o criterios que deban validarse, sin preguntas sobre datos sensibles) y criterios (arreglo de objetos con requisito_id, resultado, porcentaje y evidencia_texto). ' .
            'datos_personales.residencia debe ser un objeto con encontrada (boolean), texto (ciudad, municipio/alcaldía y entidad federativa tal como se puedan identificar), ciudad, municipio_alcaldia, entidad_federativa, pais, codigo_postal, precision (ciudad_entidad|municipio_entidad|codigo_postal|no_indicada) y evidencia. Extrae residencia solamente si el CV la declara expresamente como residencia, domicilio, ubicación o ciudad actual. No la deduzcas del prefijo telefónico, empleo, escuela, vacante o redes sociales. No guardes calle, número exterior/interior ni domicilio completo. Si no aparece de forma explícita, devuelve encontrada=false y todos los textos vacíos, precision=no_indicada y evidencia="".';
        $response = (new GeminiClient())->generate(
            $system,
            [
                ['text' => $prompt],
                ['inline_data' => ['mime_type' => $mimeType, 'data' => base64_encode($contenido)]],
            ],
            4000,
            true
        );
        if (empty($response['success'])) {
            return $response;
        }
        $textoRespuesta = trim((string) $response['texto']);
        // Aunque se solicita application/json, algunos modelos pueden envolver el
        // objeto en un bloque Markdown. Se conserva una validación estricta del
        // JSON, pero se retira únicamente dicho envoltorio de transporte.
        if (preg_match('/^```(?:json)?\\s*(.*?)\\s*```$/is', $textoRespuesta, $coincidencias)) {
            $textoRespuesta = trim((string) $coincidencias[1]);
        }
        $data = json_decode($textoRespuesta, true);
        if (!is_array($data)) {
            $inicio = strpos($textoRespuesta, '{');
            $fin = strrpos($textoRespuesta, '}');
            if ($inicio !== false && $fin !== false && $fin >= $inicio) {
                $data = json_decode(substr($textoRespuesta, $inicio, $fin - $inicio + 1), true);
            }
        }
        if (!is_array($data)) {
            return ['success' => false, 'mensaje' => 'Gemini no devolvió una evaluación válida (' . json_last_error_msg() . ').'];
        }
        $data['porcentaje_general'] = max(0, min(95, (int) round((float) ($data['porcentaje_general'] ?? 0))));
        $data['fortalezas'] = array_values((array) ($data['fortalezas'] ?? []));
        $data['brechas'] = array_values((array) ($data['brechas'] ?? []));
        $data['criterios'] = array_values((array) ($data['criterios'] ?? []));
        $data['preguntas_entrevista'] = array_values(array_filter((array) ($data['preguntas_entrevista'] ?? []), static fn ($pregunta): bool => is_string($pregunta) && trim($pregunta) !== ''));
        $data['resumen'] = trim((string) ($data['resumen'] ?? ''));
        $data['recomendacion'] = trim((string) ($data['recomendacion'] ?? 'Revisión manual'));
        $data['candidato'] = [
            'nombre' => trim((string) (($data['candidato']['nombre'] ?? ''))),
            'apellido_paterno' => trim((string) (($data['candidato']['apellido_paterno'] ?? ''))),
            'apellido_materno' => trim((string) (($data['candidato']['apellido_materno'] ?? ''))),
        ];
        $datosPersonales = (array) ($data['datos_personales'] ?? []);
        $datosPersonales['residencia'] = $this->normalizarResidencia($datosPersonales['residencia'] ?? null);
        $data['datos_personales'] = $datosPersonales;
        return ['success' => true, 'analisis' => $data, 'modelo' => (string) ($response['modelo'] ?? '')];
    }

    /** Evita que una respuesta incompleta de IA se interprete como residencia confirmada. */
    private function normalizarResidencia(mixed $residencia): array
    {
        $origen = is_array($residencia) ? $residencia : ['texto' => (string) $residencia];
        $limpiar = static fn (mixed $valor): string => mb_substr(trim((string) $valor), 0, 160);
        $ciudad = $limpiar($origen['ciudad'] ?? '');
        $municipio = $limpiar($origen['municipio_alcaldia'] ?? '');
        $entidad = $limpiar($origen['entidad_federativa'] ?? '');
        $pais = $limpiar($origen['pais'] ?? '');
        $codigoPostal = preg_replace('/[^0-9A-Za-z -]/', '', $limpiar($origen['codigo_postal'] ?? '')) ?: '';
        $texto = $limpiar($origen['texto'] ?? '');
        $encontrada = filter_var($origen['encontrada'] ?? ($texto !== '' || $ciudad !== '' || $municipio !== '' || $entidad !== ''), FILTER_VALIDATE_BOOLEAN);
        if (!$encontrada) {
            return ['encontrada' => false, 'texto' => '', 'ciudad' => '', 'municipio_alcaldia' => '', 'entidad_federativa' => '', 'pais' => '', 'codigo_postal' => '', 'precision' => 'no_indicada', 'evidencia' => ''];
        }
        if ($texto === '') $texto = implode(', ', array_filter([$ciudad, $municipio, $entidad, $pais]));
        $precision = in_array((string) ($origen['precision'] ?? ''), ['ciudad_entidad', 'municipio_entidad', 'codigo_postal'], true)
            ? (string) $origen['precision']
            : ($codigoPostal !== '' ? 'codigo_postal' : ($municipio !== '' ? 'municipio_entidad' : 'ciudad_entidad'));
        return ['encontrada' => true, 'texto' => $texto, 'ciudad' => $ciudad, 'municipio_alcaldia' => $municipio, 'entidad_federativa' => $entidad, 'pais' => $pais, 'codigo_postal' => $codigoPostal, 'precision' => $precision, 'evidencia' => mb_substr(trim((string) ($origen['evidencia'] ?? '')), 0, 240)];
    }
}
