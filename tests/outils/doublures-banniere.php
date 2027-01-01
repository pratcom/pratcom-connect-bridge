<?php
/**
 * Doublures WordPress pour jouer la VRAIE classe FreeBanner hors de WordPress.
 * Sert a verifier-copie-privacy.php et a verifier-banniere-navigateur.php.
 *
 * banniere_pour($presets, ...) rend l'objet `window.__pratcomPrivacyLocal`
 * que la page recevrait.
 */

use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\Privacy\FreeBanner;
use Pratcom\Connect\Bridge\Privacy\Presets;

$GLOBALS['banc_src'] ??= dirname(__DIR__, 2) . '/src';
define('ABSPATH', __DIR__ . '/');
define('HOUR_IN_SECONDS', 3600);
define('MINUTE_IN_SECONDS', 60);
define('PRATCOM_CONNECT_BRIDGE_VERSION', 'banc');
define('PRATCOM_CONNECT_BRIDGE_FILE', dirname(__DIR__, 2) . '/pratcom-connect-bridge.php');
define('PRATCOM_CONNECT_BRIDGE_API_BASE', 'https://api.connect.pratcom.net');

spl_autoload_register(static function (string $classe): void {
    $prefixe = 'Pratcom\\Connect\\Bridge\\';
    $fichier = $GLOBALS['banc_src'] . '/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
    if (str_starts_with($classe, $prefixe) && is_file($fichier)) {
        require $fichier;
    }
});

$GLOBALS['banc_options'] = [];
$GLOBALS['banc_langues'] = null;
$GLOBALS['banc_locale'] = 'fr_CA';
$GLOBALS['banc_inline'] = '';
/** '', 'defer' ou 'async' : facon dont la page chargerait privacy.js. */
$GLOBALS['banc_strategie'] = '';

function get_option($nom, $defaut = false) { return $GLOBALS['banc_options'][$nom] ?? $defaut; }
function update_option($nom, $valeur) { $GLOBALS['banc_options'][$nom] = $valeur; return true; }
function add_action(...$a) { return true; }
function add_filter(...$a) { return true; }
function apply_filters($nom, $valeur, ...$a) { return $nom === 'pratcom_connect_langues_espace' && $GLOBALS['banc_langues'] ? $GLOBALS['banc_langues'] : $valeur; }
function plugins_url($chemin) { return 'https://site.exemple/' . $chemin; }
function wp_enqueue_script(...$a) {}
function wp_script_add_data($poignee, $cle, $valeur) { if ($cle === 'strategy') { $GLOBALS['banc_strategie'] = $valeur; } }
function wp_add_inline_script($poignee, $js) { $GLOBALS['banc_inline'] = $js; }
function wp_json_encode($v) { return json_encode($v); }
function get_locale() { return $GLOBALS['banc_locale']; }
function rest_url($chemin) { return '/wp-json/' . $chemin; }
function esc_url_raw($u) { return (string) $u; }
function home_url() { return 'https://site.exemple'; }
function get_pages(...$a) { return []; }
function get_post($id = null) { return null; }
function get_post_status($id = null) { return false; }
function get_permalink($id = null) { return false; }

/** @param string[] $presets ids coches */
function banniere_pour(array $presets, bool $connecte = false, bool $consent_mode = false): array
{
    $GLOBALS['banc_options'] = [
        FreeBanner::OPTION_ENABLED => '1',
        Presets::OPTION_SELECTED   => $presets,
    ];
    if ($consent_mode) {
        $GLOBALS['banc_options'][\Pratcom\Connect\Bridge\Privacy\ConsentMode::OPTION_ENABLED] = '1';
    }
    if ($connecte) {
        $GLOBALS['banc_options'] += [Plugin::OPTION_STATUS => 'connected', Plugin::OPTION_WORKSPACE_ID => 'espace-fictif'];
    }
    $GLOBALS['banc_inline'] = '';
    (new FreeBanner())->maybe_enqueue();
    $json = preg_replace('/^window\.__pratcomPrivacyLocal = (.*);$/s', '$1', $GLOBALS['banc_inline']);
    return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
}
