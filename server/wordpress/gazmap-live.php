<?php
/**
 * Plugin Name: GAZMAP — Localização ao vivo
 * Description: API e página de acompanhamento ao vivo do app GAZMAP. POWERED BY GAZIRE.
 */
if (!defined('ABSPATH')) exit;

const GAZMAP_LIVE_TTL = 2 * DAY_IN_SECONDS;

function gazmap_live_get($id) {
    if (!preg_match('/^[a-z0-9]{12}$/', $id)) return null;
    $d = get_transient('gazmap_live_' . $id);
    return is_array($d) ? $d : null;
}

function gazmap_live_auth($d, $key) {
    return is_string($key) && strlen($key) === 32 && hash_equals($d['key'], hash('sha256', $key));
}

function gazmap_live_ratelimit($bucket, $max, $window) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    $k = 'gazmap_rl_' . md5($bucket . $ip);
    $n = (int) get_transient($k);
    if ($n >= $max) return false;
    set_transient($k, $n + 1, $window);
    return true;
}

add_action('rest_api_init', function () {
    register_rest_route('gazmap/v1', '/live', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            if (!gazmap_live_ratelimit('create', 20, HOUR_IN_SECONDS)) {
                return new WP_Error('rate', 'Muitas sessões. Tente mais tarde.', ['status' => 429]);
            }
            $id = strtolower(wp_generate_password(12, false, false));
            $id = preg_replace('/[^a-z0-9]/', 'x', $id);
            $key = bin2hex(random_bytes(16));
            $d = [
                'key' => hash('sha256', $key),
                'name' => mb_substr(sanitize_text_field((string) $r->get_param('name')), 0, 40),
                'activity' => mb_substr(sanitize_text_field((string) $r->get_param('activity')), 0, 20),
                'created' => time(),
                'stopped' => false,
                'sos' => false,
                'dist' => 0,
                'bat' => null,
                'pts' => [],
            ];
            set_transient('gazmap_live_' . $id, $d, GAZMAP_LIVE_TTL);
            return ['id' => $id, 'key' => $key, 'url' => home_url('/gazmap/ao-vivo/' . $id . '/')];
        },
    ]);

    register_rest_route('gazmap/v1', '/live/(?P<id>[a-z0-9]{12})', [
        [
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'callback' => function (WP_REST_Request $r) {
                $d = gazmap_live_get($r['id']);
                if (!$d) return new WP_Error('nf', 'Sessão não encontrada ou expirada.', ['status' => 404]);
                $pts = $d['pts'];
                $step = max(1, (int) ceil(count($pts) / 500));
                $line = [];
                foreach ($pts as $i => $p) if ($i % $step === 0) $line[] = [$p[1], $p[2]];
                $last = end($pts) ?: null;
                if ($last) $line[] = [$last[1], $last[2]];
                $res = new WP_REST_Response([
                    'name' => $d['name'], 'activity' => $d['activity'], 'stopped' => $d['stopped'],
                    'sos' => $d['sos'], 'dist' => $d['dist'], 'bat' => $d['bat'], 'created' => $d['created'],
                    'last' => $last ? ['t' => $last[0], 'lat' => $last[1], 'lon' => $last[2], 'acc' => $last[3]] : null,
                    'line' => $line,
                ]);
                $res->header('Cache-Control', 'no-store');
                return $res;
            },
        ],
        [
            'methods' => 'POST',
            'permission_callback' => '__return_true',
            'callback' => function (WP_REST_Request $r) {
                $d = gazmap_live_get($r['id']);
                if (!$d || !gazmap_live_auth($d, $r->get_param('key'))) {
                    return new WP_Error('auth', 'Não autorizado.', ['status' => 403]);
                }
                $lat = filter_var($r->get_param('lat'), FILTER_VALIDATE_FLOAT);
                $lon = filter_var($r->get_param('lon'), FILTER_VALIDATE_FLOAT);
                if ($lat === false || $lon === false || abs($lat) > 90 || abs($lon) > 180) {
                    return new WP_Error('bad', 'Posição inválida.', ['status' => 400]);
                }
                $last = end($d['pts']);
                if ($last && time() - $last[0] < 15) return ['ok' => true, 'skipped' => true];
                $acc = min(10000, max(0, (int) $r->get_param('acc')));
                $d['pts'][] = [time(), round($lat, 6), round($lon, 6), $acc];
                if (count($d['pts']) > 1500) $d['pts'] = array_slice($d['pts'], -1500);
                $d['dist'] = min(1000000, max(0, (int) $r->get_param('dist')));
                $bat = $r->get_param('bat');
                $d['bat'] = is_numeric($bat) ? min(100, max(0, (int) $bat)) : null;
                $d['sos'] = (bool) $r->get_param('sos');
                set_transient('gazmap_live_' . $r['id'], $d, GAZMAP_LIVE_TTL);
                return ['ok' => true];
            },
        ],
    ]);

    register_rest_route('gazmap/v1', '/live/(?P<id>[a-z0-9]{12})/stop', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            $d = gazmap_live_get($r['id']);
            if (!$d || !gazmap_live_auth($d, $r->get_param('key'))) {
                return new WP_Error('auth', 'Não autorizado.', ['status' => 403]);
            }
            $d['stopped'] = true;
            $d['sos'] = false;
            set_transient('gazmap_live_' . $r['id'], $d, 6 * HOUR_IN_SECONDS);
            return ['ok' => true];
        },
    ]);
});

add_action('init', function () {
    add_rewrite_rule('^gazmap/ao-vivo/([a-z0-9]{12})/?$', 'index.php?gazmap_live=$matches[1]', 'top');
    if (get_option('gazmap_live_rw') !== '2') {
        flush_rewrite_rules(false);
        update_option('gazmap_live_rw', '2');
    }
});
add_filter('query_vars', function ($v) { $v[] = 'gazmap_live'; return $v; });

add_action('template_redirect', function () {
    $id = get_query_var('gazmap_live');
    if (!$id) return;
    if (!preg_match('/^[a-z0-9]{12}$/', $id)) { status_header(404); exit; }
    nocache_headers();
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    $api = esc_url(rest_url('gazmap/v1/live/' . $id));
    $assets = get_option('gazmap_assets', []);
    $icon = esc_url($assets['fav192'] ?? '');
    ?><!doctype html>
<html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#FF6B1A">
<title>GAZMAP ao vivo</title>
<?php if ($icon) echo '<link rel="icon" href="' . $icon . '">'; ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
html,body{margin:0;height:100%;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#0e0f12;color:#f3f4f6}
#map{position:absolute;inset:0}
.card{position:absolute;left:12px;right:12px;bottom:12px;z-index:1000;background:rgba(23,25,30,.96);border-radius:18px;padding:14px 16px;box-shadow:0 10px 30px rgba(0,0,0,.4)}
.top{display:flex;align-items:center;gap:10px}
.logo{width:34px;height:34px;border-radius:10px;background:#FF6B1A;display:grid;place-items:center;flex:none}
.name{font-weight:800;font-size:17px}
.sub{color:#9aa0ab;font-size:13px}
.row{display:flex;gap:18px;margin-top:10px;font-size:14px}
.row b{display:block;font-size:18px}
.sos{display:none;background:#e5484d;color:#fff;font-weight:900;text-align:center;padding:10px;border-radius:12px;margin-top:10px}
.pwr{position:absolute;top:10px;left:50%;transform:translateX(-50%);z-index:1000;font-size:9px;letter-spacing:3px;font-weight:700;color:#333;background:rgba(255,255,255,.8);padding:3px 8px;border-radius:8px}
</style></head><body>
<div id="map"></div>
<div class="pwr">GAZMAP · POWERED BY GAZIRE</div>
<div class="card">
  <div class="top"><div class="logo"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M2.5 19.5 9.5 6.5l3.6 6.4 2.2-3.4 6.2 10z" fill="#fff"/></svg></div>
  <div><div class="name" id="nm">Carregando…</div><div class="sub" id="st"></div></div></div>
  <div class="row"><div><b id="ds">--</b>distância</div><div><b id="bt">--</b>bateria</div><div><b id="ac">--</b>precisão</div></div>
  <div class="sos" id="sos">🆘 PEDIDO DE SOCORRO ATIVO</div>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function(){
  var API=<?php echo wp_json_encode($api); ?>;
  var map=L.map('map',{zoomControl:false}).setView([-19.9,-43.9],6);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap'}).addTo(map);
  var line=L.polyline([],{color:'#FF6B1A',weight:5}).addTo(map);
  var dot=L.circleMarker([0,0],{radius:9,color:'#fff',weight:3,fillColor:'#1E88E5',fillOpacity:1});
  var first=true;
  function ago(t){var s=Math.max(0,Math.round(Date.now()/1000-t));if(s<60)return 'agora';var m=Math.round(s/60);if(m<60)return 'há '+m+' min';return 'há '+Math.round(m/60)+' h';}
  function txt(id,v){document.getElementById(id).textContent=v;}
  function load(){
    fetch(API,{cache:'no-store'}).then(function(r){if(!r.ok)throw r.status;return r.json();}).then(function(d){
      txt('nm',(d.name||'Trilheiro')+(d.activity?' · '+d.activity:''));
      txt('st',d.stopped?'Atividade encerrada':(d.last?'Última posição '+ago(d.last.t):'Aguardando a primeira posição…'));
      txt('ds',(d.dist/1000).toFixed(2).replace('.',',')+' km');
      txt('bt',d.bat==null?'--':d.bat+'%');
      txt('ac',d.last?d.last.acc+' m':'--');
      document.getElementById('sos').style.display=d.sos?'block':'none';
      line.setLatLngs(d.line||[]);
      if(d.last){dot.setLatLng([d.last.lat,d.last.lon]).addTo(map);if(first){map.setView([d.last.lat,d.last.lon],15);first=false;}}
    }).catch(function(){txt('nm','Link expirado ou inválido');txt('st','');});
  }
  load();setInterval(load,20000);
})();
</script></body></html><?php
    exit;
});