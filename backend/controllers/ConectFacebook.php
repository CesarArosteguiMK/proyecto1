<?php

namespace Controllers;

use Core\Controller;
use Models\ConectFacebook as Store;
use Services\ConectFacebookCloudApi;

final class ConectFacebook extends Controller
{
    public function index(): void
    {
        $this->set('titulo', 'Publicaciones Facebook');
        $this->set('css', '<link rel="stylesheet" href="/assets/css/conect_facebook/conect_facebook.css?v=1">');
        $this->render('conect_facebook');
    }
    public function publicaciones(): void { $this->json(['success' => true, 'datos' => (new Store())->recientes()]); }
    public function publicar(): void
    {
        try {
            $contenido = trim((string) ($_POST['contenido'] ?? ''));
            $imagen = isset($_FILES['imagen']) && ($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $_FILES['imagen'] : null;
            $this->json(['success' => true, 'datos' => (new ConectFacebookCloudApi())->publicar($contenido, $imagen)]);
        } catch (\Throwable $e) { http_response_code(422); $this->json(['success' => false, 'mensaje' => $e->getMessage()]); }
    }
    private function json(array $data): void { header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); }
}
