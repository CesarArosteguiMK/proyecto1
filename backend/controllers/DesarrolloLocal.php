<?php

namespace Controllers;

use Core\Controller;
use Core\LocalDevelopmentAccess;

/** Panel exclusivo de localhost para abrir módulos habilitados durante correcciones. */
class DesarrolloLocal extends Controller
{
    public function index(): void
    {
        if (!LocalDevelopmentAccess::panelAvailable()) {
            http_response_code(404);
            exit('Panel de desarrollo local no disponible.');
        }

        $this->set('titulo', 'Accesos de desarrollo local | ' . CONFIGURACION['EMPRESA']);
        $this->set('localDevelopmentModules', LocalDevelopmentAccess::menuItems());
        self::render('desarrollo_local');
    }
}
