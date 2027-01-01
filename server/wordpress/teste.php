<?php
// Teste sem WordPress: php server/wordpress/teste.php
define('ABSPATH', __DIR__);
define('DAY_IN_SECONDS', 86400);
define('HOUR_IN_SECONDS', 3600);
$GLOBALS['t'] = $GLOBALS['rotas'] = [];
function add_action($h, $f) { if ($h === 'rest_api_init') $f(); }
function add_filter() {}
function register_rest_route($ns, $rota, $def) { $GLOBALS['rotas'][$rota] = $def; }
function get_transient($k) { return $GLOBALS['t'][$k] ?? false; }
function set_transient($k, $v) { $GLOBALS['t'][$k] = $v; }
function wp_generate_password($n) { return substr(bin2hex(random_bytes($n)), 0, $n); }
function sanitize_text_field($v) { return trim(strip_tags($v)); }
function home_url($p) { return 'https://meusite.example' . $p; }
class WP_Error { function __construct(public $code = '', public $msg = '', public $data = []) {} }
class WP_REST_Response { function __construct(public $data) {} function header() {} }
class WP_REST_Request implements ArrayAccess {
    function __construct(private array $p) {}
    function get_param($k) { return $this->p[$k] ?? null; }
    function offsetExists($k): bool { return isset($this->p[$k]); }
    function offsetGet($k): mixed { return $this->p[$k] ?? null; }
    function offsetSet($k, $v): void {}
    function offsetUnset($k): void {}
}
require __DIR__ . '/gazmap-live.php';

$falhas = 0;
function conferir($nome, $ok) { global $falhas; echo ($ok ? 'OK     ' : 'FALHOU ') . $nome . "\n"; if (!$ok) $falhas++; }
$r = $GLOBALS['rotas'];
$s = $r['/live']['callback'](new WP_REST_Request(['name' => 'Maria', 'activity' => 'Trilha']));
conferir('o link de acompanhar e do proprio site', str_starts_with($s['url'], 'https://meusite.example/gazmap/ao-vivo/'));
$um = $r['/live/(?P<id>[a-z0-9]{12})'];
$pos = ['id' => $s['id'], 'lat' => -19.9, 'lon' => -43.9];
conferir('sem a chave da sessao ninguem grava', $um[1]['callback'](new WP_REST_Request($pos)) instanceof WP_Error);
conferir('com a chave grava', ($um[1]['callback'](new WP_REST_Request($pos + ['key' => $s['key']]))['ok'] ?? false));
$v = $um[0]['callback'](new WP_REST_Request(['id' => $s['id']]));
conferir('quem tem o link ve a posicao', $v->data['name'] === 'Maria' && $v->data['last']['lat'] == -19.9);
exit($falhas ? 1 : 0);
