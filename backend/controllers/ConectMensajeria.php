<?php

namespace Controllers;

use Core\Controller;
use Models\ConectInstagram;
use Models\ConectMessenger;

final class ConectMensajeria extends Controller
{
    public function index(): void
    {
        $this->set('titulo', 'Centro de mensajería');
        $this->set('css', '<link rel="stylesheet" href="/assets/css/conect_mensajeria/conect_mensajeria.css?v=1">');
        $this->render('conect_mensajeria');
    }

    public function canales(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'datos' => [
            ['canal' => 'WhatsApp', 'ruta' => '/conectwa', 'configurado' => true, 'descripcion' => 'Cloud API conectada y con bandeja activa.'],
            (new ConectMessenger())->estado(),
            (new ConectInstagram())->estado(),
        ]], JSON_UNESCAPED_UNICODE);
    }
}
