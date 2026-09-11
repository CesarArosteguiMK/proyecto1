<?php
namespace Models\ReclutamientoData;

use Core\DatabaseReclutamiento;
use Services\MetaMarketingApi;

final class MetaAdsRepositorio
{
    public function __construct(private DatabaseReclutamiento $db) {}

    /**
     * Reclutamiento sólo opera campañas identificadas con este prefijo.
     * Evita que campañas comerciales o de Ventas entren a este módulo.
     */
    private function esCampaniaDeReclutamiento(string $nombre): bool
    {
        return preg_match('/^RH\s*-\s*Reclutamiento\b/iu', trim($nombre)) === 1;
    }

    public function sincronizar(int $personaId): int
    {
        $api = new MetaMarketingApi();
        $ads = $api->anunciosActivos()['data'] ?? [];
        $cuentaConfigurada = $api->cuentaPublicitariaId();
        $total = 0;
        foreach ($ads as $ad) {
            $campania = (array) ($ad['campaign'] ?? []); if (empty($ad['id']) || empty($campania['id'])) continue;
            if (!$this->esCampaniaDeReclutamiento((string) ($campania['name'] ?? ''))) continue;
            $cuenta = $cuentaConfigurada;
            $this->db->execute("INSERT INTO reclutamiento_meta_campania (meta_campaign_id, cuenta_publicitaria_id, nombre, objetivo, estado_meta, presupuesto_diario, origen, datos_originales_json, sincronizada_en) VALUES (:id,:cuenta,:nombre,:objetivo,:estado,:presupuesto,'sincronizada',:datos,NOW()) ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), objetivo=VALUES(objetivo), estado_meta=VALUES(estado_meta), presupuesto_diario=VALUES(presupuesto_diario), datos_originales_json=VALUES(datos_originales_json), sincronizada_en=NOW()", ['id'=>(string)$campania['id'],'cuenta'=>$cuenta,'nombre'=>(string)($campania['name']??''),'objetivo'=>(string)($campania['objective']??''),'estado'=>(string)($campania['effective_status']??'UNKNOWN'),'presupuesto'=>isset($campania['daily_budget']) ? ((float)$campania['daily_budget']/100) : null,'datos'=>json_encode($campania, JSON_UNESCAPED_UNICODE)]);
            $adset = (array) ($ad['adset'] ?? []);
            $this->db->execute("INSERT INTO reclutamiento_meta_anuncio (meta_ad_id, meta_campaign_id, meta_adset_id, nombre, nombre_campania, nombre_conjunto, estado_meta, datos_originales_json, sincronizada_en) VALUES (:id,:campania,:adset,:nombre,:nombre_campania,:nombre_conjunto,:estado,:datos,NOW()) ON DUPLICATE KEY UPDATE meta_campaign_id=VALUES(meta_campaign_id), meta_adset_id=VALUES(meta_adset_id), nombre=VALUES(nombre), nombre_campania=VALUES(nombre_campania), nombre_conjunto=VALUES(nombre_conjunto), estado_meta=VALUES(estado_meta), datos_originales_json=VALUES(datos_originales_json), sincronizada_en=NOW()", ['id'=>(string)$ad['id'],'campania'=>(string)$campania['id'],'adset'=>(string)($adset['id']??''),'nombre'=>(string)($ad['name']??''),'nombre_campania'=>(string)($campania['name']??''),'nombre_conjunto'=>(string)($adset['name']??''),'estado'=>(string)($ad['effective_status']??'UNKNOWN'),'datos'=>json_encode($ad, JSON_UNESCAPED_UNICODE)]);
            $total++;
        }
        return $total;
    }
    public function asignarVacante(int $metaAnuncioId, int $vacanteId, int $plantillaId, int $personaId): void
    {
        (new VacanteRepositorio($this->db))->obtenerParaDifusion($vacanteId, true);
        $anuncio = $this->db->one("SELECT id, meta_ad_id FROM reclutamiento_meta_anuncio WHERE id=:id AND estado_meta='ACTIVE'", ['id'=>$metaAnuncioId]);
        if (!$anuncio) throw new \DomainException('El anuncio Meta ya no está activo; sincroniza antes de asignar.');
        if ($plantillaId > 0 && !$this->db->one("SELECT id FROM reclutamiento_plantilla_canva WHERE id=:id AND estado='activa'", ['id'=>$plantillaId])) throw new \DomainException('La plantilla elegida no está activa.');
        $this->db->transaction(function () use ($anuncio,$vacanteId,$plantillaId,$personaId): void {
            $this->db->execute("INSERT INTO reclutamiento_meta_anuncio_vacante (meta_anuncio_id,vacante_id,plantilla_canva_id,estado,asignado_por_persona_id) VALUES (:anuncio,:vacante,:plantilla,'activa',:persona) ON DUPLICATE KEY UPDATE vacante_id=VALUES(vacante_id), plantilla_canva_id=VALUES(plantilla_canva_id), estado='activa', asignado_por_persona_id=VALUES(asignado_por_persona_id), asignado_en=NOW()", ['anuncio'=>$anuncio['id'],'vacante'=>$vacanteId,'plantilla'=>$plantillaId ?: null,'persona'=>$personaId ?: null]);
            $this->db->execute("INSERT INTO conect_wa_referencia_anuncio (source_id,source_type,vacante_id,activo) VALUES (:source,'ad',:vacante,1) ON DUPLICATE KEY UPDATE vacante_id=VALUES(vacante_id), activo=1", ['source'=>$anuncio['meta_ad_id'],'vacante'=>$vacanteId]);
        });
    }
    public function crearCampania(string $nombre, string $objetivo, int $personaId): array
    {
        $respuesta = (new MetaMarketingApi())->crearCampania($nombre, $objetivo);
        if (empty($respuesta['id'])) throw new \RuntimeException('Meta no devolvió el identificador de la campaña.');
        return ['meta_campaign_id'=>(string)$respuesta['id'], 'nombre'=>$nombre, 'objetivo'=>$objetivo, 'estado'=>'PAUSED'];
    }
}
