<?php
namespace Models\ReclutamientoData;
use Core\DatabaseReclutamiento;
final class PlantillaFlyerRepositorio {
    public function __construct(private DatabaseReclutamiento $db) {}
    public function guardar(array $d, int $persona): int {
        if (!in_array($d['tipo'], ['general','gerencia','directiva'], true) || !in_array($d['canal'], ['facebook','instagram','whatsapp','otro'], true)) throw new \InvalidArgumentException('Tipo o canal inválido.');
        $version = (int)(($this->db->one('SELECT MAX(version) version FROM reclutamiento_plantilla_flyer WHERE nombre=:n',['n'=>$d['nombre']])['version'] ?? 0)) + 1;
        return $this->db->insert("INSERT INTO reclutamiento_plantilla_flyer (nombre,tipo,canal,formato,version,ruta_maestra,nombre_original,mime_type,hash_archivo,ancho_px,alto_px,estado,creado_por_persona_id) VALUES (:n,:t,:c,:f,:v,:r,:o,:m,:h,:a,:b,'borrador',:p)", ['n'=>$d['nombre'],'t'=>$d['tipo'],'c'=>$d['canal'],'f'=>$d['formato'],'v'=>$version,'r'=>$d['ruta'],'o'=>$d['original'],'m'=>$d['mime'],'h'=>$d['hash'],'a'=>$d['ancho'],'b'=>$d['alto'],'p'=>$persona ?: null]);
    }
    public function cambiarEstado(int $id,string $estado):void {
        if (!in_array($estado,['borrador','activa','retirada'],true)) throw new \InvalidArgumentException('Estado de plantilla inválido.');
        $plantilla=$this->db->one('SELECT zonas_json FROM reclutamiento_plantilla_flyer WHERE id=:id',['id'=>$id]);
        if(!$plantilla) throw new \InvalidArgumentException('No se encontró la plantilla PNG.');
        if($estado==='activa'){ $zonas=json_decode((string)$plantilla['zonas_json'],true); $campos=is_array($zonas)?array_column($zonas,'campo'):[]; if(count($zonas)!==4||count(array_unique($campos))!==4||array_diff(['titulo','requisitos','beneficios','ubicacion'],$campos)) throw new \DomainException('Configura y guarda las cuatro zonas antes de activar la plantilla.'); }
        $this->db->execute('UPDATE reclutamiento_plantilla_flyer SET estado=:e WHERE id=:id',['e'=>$estado,'id'=>$id]);
    }
    public function guardarZonas(int $id, array $zonas): void {
        $permitidas=['titulo','requisitos','beneficios','ubicacion']; $limpias=[];
        foreach($zonas as $zona){$campo=(string)($zona['campo']??''); if(!in_array($campo,$permitidas,true)) throw new \InvalidArgumentException('Campo de zona inválido.'); foreach(['x','y','ancho','alto'] as $medida){if(!isset($zona[$medida])||!is_numeric($zona[$medida])||(float)$zona[$medida]<0||(float)$zona[$medida]>100)throw new \InvalidArgumentException('Las zonas deben usar porcentajes entre 0 y 100.');} if((float)$zona['x']+(float)$zona['ancho']>100||(float)$zona['y']+(float)$zona['alto']>100)throw new \InvalidArgumentException('Una zona no puede salir de la plantilla.'); $limpias[]=['campo'=>$campo,'x'=>(float)$zona['x'],'y'=>(float)$zona['y'],'ancho'=>(float)$zona['ancho'],'alto'=>(float)$zona['alto'],'color'=>preg_match('/^#[0-9a-fA-F]{6}$/',(string)($zona['color']??''))?(string)$zona['color']:'#ffffff','tamano_max'=>max(8,min(200,(int)($zona['tamano_max']??32))),'alineacion'=>in_array(($zona['alineacion']??''),['left','center','right'],true)?$zona['alineacion']:'left','lineas_max'=>max(1,min(12,(int)($zona['lineas_max']??3)))];}
        if(count(array_unique(array_column($limpias,'campo')))!==4)throw new \InvalidArgumentException('Configura título, requisitos, beneficios y ubicación una sola vez.');
        if($this->db->execute('UPDATE reclutamiento_plantilla_flyer SET zonas_json=:zonas WHERE id=:id',['zonas'=>json_encode($limpias,JSON_UNESCAPED_UNICODE),'id'=>$id])<=0)throw new \InvalidArgumentException('No se encontró la plantilla PNG.');
    }
    public function guardarVistaPrevia(array $d, int $persona): int {
        $plantilla=$this->db->one("SELECT id,version FROM reclutamiento_plantilla_flyer WHERE id=:id AND estado='activa'",['id'=>(int)$d['plantilla_flyer_id']]);
        if(!$plantilla) throw new \DomainException('La plantilla PNG no está activa.');
        $vacante=$this->db->one("SELECT id FROM reclutamiento_vacante WHERE id=:id AND estatus IN ('activa','publicada')",['id'=>(int)$d['vacante_id']]);
        if(!$vacante) throw new \DomainException('La vacante no está disponible para difusión.');
        return $this->db->insert("INSERT INTO reclutamiento_flyer_generado (vacante_id,plantilla_flyer_id,plantilla_version,requisitos_json,beneficios_json,contenido_json,ruta_imagen,hash_imagen,estado,generado_por_persona_id) VALUES (:vacante,:plantilla,:version,:requisitos,:beneficios,:contenido,:ruta,:hash,'vista_previa',:persona)",['vacante'=>(int)$d['vacante_id'],'plantilla'=>(int)$plantilla['id'],'version'=>(int)$plantilla['version'],'requisitos'=>json_encode($d['requisitos'],JSON_UNESCAPED_UNICODE),'beneficios'=>json_encode($d['beneficios'],JSON_UNESCAPED_UNICODE),'contenido'=>json_encode($d['contenido'],JSON_UNESCAPED_UNICODE),'ruta'=>$d['ruta'],'hash'=>$d['hash'],'persona'=>$persona ?: null]);
    }
    public function vincularPublicacion(int $flyerId, int $publicacionId, int $vacanteId): void {
        if($flyerId<=0) return;
        if($this->db->execute("UPDATE reclutamiento_flyer_generado SET publicacion_id=:publicacion, estado='usado_en_campania' WHERE id=:id AND vacante_id=:vacante AND estado='vista_previa'",['publicacion'=>$publicacionId,'id'=>$flyerId,'vacante'=>$vacanteId])<=0) throw new \DomainException('El flyer guardado no corresponde a esta vacante o ya fue utilizado.');
    }
}
