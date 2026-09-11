<?php
namespace Controllers;
use Core\Controller;
final class ConectSimulador extends Controller {
    public function cobranza(): void { $this->mostrar('Cobranza y recuperación', 'cobranza'); }
    public function corporativas(): void { $this->mostrar('Vacantes corporativas', 'corporativas'); }
    private function mostrar(string $encabezado, string $segmento): void { $this->set('titulo', 'Simulación · ' . $encabezado); $this->set('encabezado', $encabezado); $this->set('segmento', $segmento); $this->set('css', '<link rel="stylesheet" href="/assets/css/conect_simulador/conect_simulador.css?v=1">'); $this->render('conect_simulador'); }
}
