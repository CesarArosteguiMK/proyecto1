<?php

namespace Controllers;

use Core\Controller;
use Services\ConectInstagramCloudApi;

final class ConectInstagram extends Controller
{
    public function index(): void
    {
        $this->set('titulo', 'Conect Instagram');
        $this->set('css', '<link rel="stylesheet" href="/assets/css/conect_instagram/conect_instagram.css?v=1">');
        $this->render('conect_instagram');
    }

    public function estado(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'datos' => (new ConectInstagramCloudApi())->estado()], JSON_UNESCAPED_UNICODE);
    }
}
