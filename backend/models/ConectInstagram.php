<?php

namespace Models;

/** Estado aislado de la futura integración de Instagram Messaging. */
final class ConectInstagram
{
    public function estado(): array
    {
        return [
            'canal' => 'Instagram',
            'ruta' => '/conectinstagram',
            'configurado' => (bool) (getenv('CONECT_INSTAGRAM_ACCOUNT_ID') && getenv('CONECT_INSTAGRAM_ACCESS_TOKEN')),
            'descripcion' => 'Bandeja independiente para mensajes directos de Instagram.',
        ];
    }
}
