<?php

namespace Models;

use Core\DatabaseConectWa;

/** Historial local de publicaciones realizadas en la Página de Facebook. */
final class ConectFacebook
{
    private DatabaseConectWa $db;

    public function __construct() { $this->db = new DatabaseConectWa(); }

    public function recientes(): array
    {
        return $this->db->all('SELECT id, facebook_post_id, contenido, imagen_nombre, estado, detalle_error, creado_en, publicado_en FROM conect_facebook_publicacion ORDER BY id DESC LIMIT 50');
    }

    public function registrarPublicada(string $postId, string $contenido, array $respuesta, ?string $imagenNombre = null): int
    {
        return $this->db->insert('INSERT INTO conect_facebook_publicacion (facebook_post_id, contenido, imagen_nombre, estado, respuesta_json, publicado_en) VALUES (?, ?, ?, "publicada", ?, NOW())', [$postId, $contenido, $imagenNombre, json_encode($respuesta, JSON_UNESCAPED_UNICODE)]);
    }

    public function registrarError(string $contenido, string $detalle): int
    {
        return $this->db->insert('INSERT INTO conect_facebook_publicacion (contenido, estado, detalle_error) VALUES (?, "error", ?)', [$contenido, $detalle]);
    }
}
