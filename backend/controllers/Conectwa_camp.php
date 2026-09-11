<?php

namespace Controllers;

use Core\Controller;

/** Demostración visual aislada del flujo Campaña Meta → WhatsApp → Vacante. */
final class Conectwa_camp extends Controller
{
    public function index(): void
    {
        $this->set('titulo', 'Conect WA · Simulación de campañas');
        $this->set('css', '<link rel="stylesheet" href="/assets/css/conect_wa/conect_wa_camp.css?v=1">');
        $this->render('conect_wa_camp');
    }
}
