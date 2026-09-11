<?php

namespace Services;

class ReclutamientoArchivoService
{
    public function referenciaGemini(?array $archivo): ?array
    {
        if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($archivo['tmp_name'])) throw new \RuntimeException('No se pudo leer la imagen de referencia.');
        if ((int) ($archivo['size'] ?? 0) > 8 * 1024 * 1024) throw new \RuntimeException('La imagen de referencia no puede superar 8 MB.');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $archivo['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) throw new \RuntimeException('La referencia debe ser JPG, PNG o WEBP.');
        $body = file_get_contents((string) $archivo['tmp_name']);
        if ($body === false || $body === '') throw new \RuntimeException('No se pudo leer la imagen de referencia.');
        return ['mime' => $mime, 'body' => $body];
    }

    public function archivoGeneradoParaFacebook(string $url): ?array
    {
        $prefijo = '/uploads/reclutamiento/creativos/';
        if (!str_starts_with($url, $prefijo)) return null;
        $directorio = realpath(dirname(__DIR__, 2) . '/public/uploads/reclutamiento/creativos');
        $archivo = realpath(dirname(__DIR__, 2) . '/public' . $url);
        if (!$directorio || !$archivo || !str_starts_with($archivo, $directorio . DIRECTORY_SEPARATOR) || !is_file($archivo)) return null;
        return ['name' => basename($archivo), 'tmp_name' => $archivo, 'size' => filesize($archivo), 'error' => UPLOAD_ERR_OK];
    }

    public function guardarCreativoGenerado(string $contenido, string $prefijo, string $extension): string
    {
        $directorio = dirname(__DIR__, 2) . '/public/uploads/reclutamiento/creativos';
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) throw new \RuntimeException('No se pudo preparar el almacenamiento del creativo.');
        $nombre = $prefijo . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $extension;
        if (file_put_contents($directorio . '/' . $nombre, $contenido) === false) throw new \RuntimeException('No se pudo guardar el creativo generado.');
        return '/uploads/reclutamiento/creativos/' . $nombre;
    }
    /** Guarda una plantilla maestra PNG en un directorio público separado de los creativos finales. */
    public function guardarPlantillaMaestra(string $contenido, string $prefijo = 'plantilla'): string
    {
        $directorio = dirname(__DIR__, 2) . '/public/uploads/reclutamiento/plantillas';
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) throw new \RuntimeException('No se pudo preparar el almacenamiento de plantillas.');
        $nombre = $prefijo . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.png';
        if (file_put_contents($directorio . '/' . $nombre, $contenido) === false) throw new \RuntimeException('No se pudo guardar la plantilla PNG.');
        return '/uploads/reclutamiento/plantillas/' . $nombre;
    }
    public function guardarSubido(array $archivo, string $subdirectorio, array $mimes): ?array
    {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($archivo['tmp_name'] ?? ''))) return null;
        if ((int) ($archivo['size'] ?? 0) <= 0 || (int) $archivo['size'] > 15 * 1024 * 1024) return null;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $archivo['tmp_name']) ?: '';
        if (!isset($mimes[$mime])) return null;
        $directorio = dirname(__DIR__) . '/storage/reclutamiento/' . $subdirectorio;
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) return null;
        $nombre = bin2hex(random_bytes(16)) . '.' . $mimes[$mime];
        $ruta = $directorio . '/' . $nombre;
        if (!move_uploaded_file((string) $archivo['tmp_name'], $ruta)) return null;
        return ['ruta' => $ruta, 'nombre' => (string) $archivo['name'], 'mime' => $mime, 'tamano' => (int) $archivo['size'], 'hash' => hash_file('sha256', $ruta)];
    }
}
