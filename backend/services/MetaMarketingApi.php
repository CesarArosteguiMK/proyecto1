<?php
namespace Services;

use Core\EnvLoader;

/** Cliente acotado para Marketing API. Nunca se usa durante el webhook de WhatsApp. */
final class MetaMarketingApi
{
    public function anunciosActivos(): array
    {
        $cuenta = $this->cuenta();
        return $this->get($cuenta . '/ads', [
            'fields' => 'id,name,effective_status,campaign{id,name,objective,effective_status,daily_budget,lifetime_budget},adset{id,name,effective_status}',
            'filtering' => json_encode([['field' => 'ad.effective_status', 'operator' => 'IN', 'value' => ['ACTIVE']]], JSON_UNESCAPED_UNICODE),
            'limit' => '250',
        ]);
    }

    public function crearCampania(string $nombre, string $objetivo, string $estado = 'PAUSED'): array
    {
        $objetivos = ['OUTCOME_LEADS', 'OUTCOME_TRAFFIC', 'OUTCOME_ENGAGEMENT', 'OUTCOME_AWARENESS', 'OUTCOME_SALES'];
        if (!in_array($objetivo, $objetivos, true)) throw new \InvalidArgumentException('Objetivo Meta no válido.');
        return $this->post($this->cuenta() . '/campaigns', ['name' => $nombre, 'objective' => $objetivo, 'status' => $estado, 'special_ad_categories' => json_encode(['EMPLOYMENT']), 'special_ad_category_country' => json_encode(['MX'])]);
    }

    /** Estado seguro para la interfaz: nunca devuelve secretos. */
    public function estadoConexion(): array
    {
        // Para sincronizar Ads basta cuenta + token. La página sólo es necesaria
        // al construir un anuncio/creativo, no para leer Ads Manager.
        $faltantes = [];
        if (trim($this->config('META_AD_ACCOUNT_ID', $this->config('CONECT_FACEBOOK_AD_ACCOUNT_ID', $this->config('FB_AD_ACCOUNT_ID')))) === '') $faltantes[] = 'FB_AD_ACCOUNT_ID';
        if (trim($this->config('META_ACCESS_TOKEN', $this->config('CONECT_FACEBOOK_SYSTEM_USER_TOKEN', $this->config('FB_SYSTEM_USER_TOKEN')))) === '') $faltantes[] = 'FB_SYSTEM_USER_TOKEN';
        return ['conectado' => !$faltantes, 'mensaje' => $faltantes ? 'Meta no está conectado. Configura las variables de acceso para habilitar la sincronización.' : 'Meta está configurado y listo para probar conexión.', 'faltantes' => $faltantes];
    }

    /** Construye los tres niveles permitidos para vacantes; no publica ni llama a Meta. */
    public function configuracionEmpleo(array $datos): array
    {
        $nombre = trim((string)($datos['nombre'] ?? '')); $ciudad = trim((string)($datos['ciudad'] ?? ''));
        $ciudadMetaId = trim((string)($datos['ciudad_meta_id'] ?? '')); $presupuesto = (int)round(((float)($datos['presupuesto_diario_mxn'] ?? 0)) * 100);
        if ($nombre === '' || $ciudad === '' || $ciudadMetaId === '' || $presupuesto < 10000) throw new \InvalidArgumentException('Indica nombre, ciudad de Meta y un presupuesto diario mínimo de $100 MXN.');
        $objetivo = strtoupper(trim((string)($datos['objetivo'] ?? 'OUTCOME_LEADS'))); if (!in_array($objetivo, ['OUTCOME_LEADS','OUTCOME_TRAFFIC','OUTCOME_ENGAGEMENT','OUTCOME_AWARENESS'], true)) throw new \InvalidArgumentException('Objetivo Meta no válido para una vacante.');
        $radio = max(1, min(80, (int)($datos['radio_km'] ?? 15))); $pagina = trim($this->config('META_PAGE_ID')); $formulario = trim($this->config('META_LEAD_FORM_ID'));
        $campaign = ['name'=>$nombre, 'objective'=>$objetivo, 'status'=>'PAUSED', 'special_ad_categories'=>['EMPLOYMENT'], 'special_ad_category_country'=>['MX']];
        $adset = ['name'=>'Vacante ' . $ciudad, 'status'=>'PAUSED', 'daily_budget'=>$presupuesto, 'billing_event'=>'IMPRESSIONS', 'optimization_goal'=>'LEAD_GENERATION', 'bid_strategy'=>'LOWEST_COST_WITHOUT_CAP', 'targeting'=>['geo_locations'=>['countries'=>['MX'], 'cities'=>[['key'=>$ciudadMetaId,'radius'=>$radio,'distance_unit'=>'kilometer']], 'location_types'=>['home','recent']], 'locales'=>[24], 'publisher_platforms'=>['facebook','instagram'], 'facebook_positions'=>['feed'], 'instagram_positions'=>['stream','story','reels']]];
        $linkData = ['message'=>(string)($datos['mensaje'] ?? ''), 'link'=>(string)($datos['url_destino'] ?? ''), 'name'=>(string)($datos['titulo'] ?? $nombre), 'description'=>(string)($datos['descripcion'] ?? ''), 'call_to_action'=>['type'=>'APPLY_NOW','value'=>array_filter(['link'=>(string)($datos['url_destino'] ?? ''), 'lead_gen_form_id'=>$formulario])]];
        $ad = ['name'=>'Anuncio ' . $nombre, 'status'=>'PAUSED', 'creative'=>['object_story_spec'=>['page_id'=>$pagina, 'link_data'=>$linkData]]];
        return ['campaign'=>$campaign, 'adset'=>$adset, 'ad'=>$ad];
    }

    private function cuenta(): string
    {
        $id = trim($this->config('META_AD_ACCOUNT_ID', $this->config('CONECT_FACEBOOK_AD_ACCOUNT_ID', $this->config('FB_AD_ACCOUNT_ID'))));
        if ($id === '') throw new \RuntimeException('Meta no está conectado: falta META_AD_ACCOUNT_ID.');
        return str_starts_with($id, 'act_') ? $id : 'act_' . $id;
    }

    /** Cuenta configurada, sin exponer el token; se almacena como trazabilidad local. */
    public function cuentaPublicitariaId(): string
    {
        return $this->cuenta();
    }
    private function get(string $path, array $params): array { return $this->request('GET', $path, $params); }
    private function post(string $path, array $params): array { return $this->request('POST', $path, $params); }
    private function request(string $method, string $path, array $params): array
    {
        $token = trim($this->config('META_ACCESS_TOKEN', $this->config('CONECT_FACEBOOK_SYSTEM_USER_TOKEN', $this->config('FB_SYSTEM_USER_TOKEN'))));
        if ($token === '') throw new \RuntimeException('Meta no está conectado: falta META_ACCESS_TOKEN.');
        if (!function_exists('curl_init')) throw new \RuntimeException('PHP requiere cURL para conectar Meta Ads.');
        $version = trim($this->config('META_GRAPH_VERSION', $this->config('FB_APP_VERSION', $this->config('CONECT_MESSENGER_GRAPH_VERSION', 'v26.0'))));
        $url = 'https://graph.facebook.com/' . rawurlencode($version) . '/' . ltrim($path, '/');
        if ($method === 'GET') $url .= '?' . http_build_query($params + ['access_token' => $token]);
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30]);
        if ($method === 'POST') curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $params + ['access_token' => $token]]);
        $raw = curl_exec($curl); $error = curl_error($curl); $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE); curl_close($curl);
        if ($raw === false) throw new \RuntimeException('No fue posible conectar con Meta: ' . $error);
        $data = json_decode($raw, true);
        if (!is_array($data) || isset($data['error'])) throw new \RuntimeException('Meta rechazó la solicitud: ' . (($data['error']['message'] ?? 'respuesta no válida')));
        if ($status >= 400) throw new \RuntimeException('Meta respondió HTTP ' . $status . '.');
        return $data;
    }
    private function config(string $key, string $default = ''): string { EnvLoader::load(); $value = getenv($key); return $value === false || $value === '' ? $default : (string) $value; }
}
