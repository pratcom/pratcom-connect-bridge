<?php
/**
 * Banc CLI du retrait de la version gratuite de Confidentialité (01/01/2027).
 *
 *   php tests/verifier-version-gratuite.php [--src=/autre/dossier/src]
 *
 * Règle : un site neuf ne reçoit plus la bannière locale ; un site qui s'en
 * sert déjà la garde, et aucune mise à jour ne la fait disparaître.
 *
 * Joue le VRAI code (Acces, FreeBanner, PrivacyTab, HealthCheck, Plugin) avec
 * des options et des pages en mémoire, puis relit les textes des trois langues.
 *
 * --src : rejoue le banc sur une copie modifiée de src/ (mutations).
 * Dossier tests/ : exclu des deux zips.
 */

namespace {

$options = getopt('', ['src:']);
$racine = dirname(__DIR__);
$src = isset($options['src']) ? rtrim((string) $options['src'], '/\\') : $racine . '/src';

define('ABSPATH', __DIR__ . '/');
define('PRATCOM_CONNECT_BRIDGE_VERSION', 'banc');
define('PRATCOM_CONNECT_BRIDGE_FILE', $racine . '/pratcom-connect-bridge.php');
define('PRATCOM_CONNECT_BRIDGE_DIR', $racine . '/');
define('PRATCOM_CONNECT_BRIDGE_URL', 'https://site.exemple/ext/');
define('PRATCOM_CONNECT_BRIDGE_CHANNEL', 'org');
define('PRATCOM_CONNECT_BRIDGE_API_BASE', 'https://api.connect.pratcom.net');
define('PRATCOM_CONNECT_BRIDGE_LOADER_URL', 'https://connect.pratcom.net/loader.js');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
define('DAY_IN_SECONDS', 86400);

spl_autoload_register(static function (string $classe) use ($src): void {
    $prefixe = 'Pratcom\\Connect\\Bridge\\';
    if (strpos($classe, $prefixe) === 0) {
        $fichier = $src . '/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
        if (is_file($fichier)) {
            require $fichier;
        }
    }
});

// --- Doublures WordPress ---------------------------------------------------

class WP_Post
{
    public $post_type = 'page';
    public function __construct(public int $ID, public string $post_content, public string $post_status = 'publish', public string $post_title = '') {}
}
class Redirection extends \Exception {}
class BaseBanc
{
    public $prefix = 'wp_';
    public $options = 'wp_options';
    public function prepare($q, ...$a) { return $q; }
    public function get_var($q) { return 'wp_pratcom_consents'; }
    public function get_col($q) { return []; }
    public function esc_like($t) { return $t; }
    public function get_charset_collate() { return ''; }
    public function query($q) { return 0; }
}
$GLOBALS['wpdb'] = new BaseBanc();

function neuf(): void
{
    // La table du registre est réputée en place (dbDelta n'est pas joué ici).
    $GLOBALS['banc_options'] = ['pratcom_connect_privacy_registry_db_version' => '1'];
    $GLOBALS['banc_pages'] = [];
    $GLOBALS['banc_scripts'] = [];
    $GLOBALS['banc_cron'] = [];
    $_POST = [];
    $_GET = [];
}
neuf();

function get_option($n, $d = false) { return array_key_exists($n, $GLOBALS['banc_options']) ? $GLOBALS['banc_options'][$n] : $d; }
function update_option($n, $v) { $GLOBALS['banc_options'][$n] = $v; return true; }
function add_option($n, $v = '') { return array_key_exists($n, $GLOBALS['banc_options']) ? false : update_option($n, $v); }
function delete_option($n) { unset($GLOBALS['banc_options'][$n]); return true; }
function get_transient($n) { return false; }
function set_transient($n, $v, $t = 0) { return true; }
function delete_transient($n) { return true; }
function add_action(...$a) { return true; }
function add_filter(...$a) { return true; }
function apply_filters($t, $v, ...$a) { return $v; }
function add_shortcode(...$a) { return true; }
function has_shortcode($contenu, $code) { return strpos((string) $contenu, '[' . $code) !== false; }
function get_post($id = null) { return $GLOBALS['banc_pages'][(int) $id] ?? null; }
function get_pages($a = []) { return array_values($GLOBALS['banc_pages']); }
function wp_insert_post($p)
{
    $id = count($GLOBALS['banc_pages']) + 10;
    $GLOBALS['banc_pages'][$id] = new WP_Post($id, $p['post_content'], $p['post_status'], $p['post_title']);
    return $id;
}
function wp_update_post($p) { $GLOBALS['banc_pages'][$p['ID']]->post_status = $p['post_status']; return $p['ID']; }
function get_permalink($p) { return 'https://site.exemple/?page_id=' . (is_object($p) ? $p->ID : $p); }
function is_wp_error($r) { return false; }
function current_user_can($c) { return true; }
function is_user_logged_in() { return true; }
function check_admin_referer($a) { return true; }
function wp_nonce_field($a) { echo '<input type="hidden" name="_wpnonce" value="banc" />'; }
function wp_create_nonce($a) { return 'banc'; }
function wp_safe_redirect($u) { throw new Redirection($u); }
function add_query_arg($a, $u) { return $u . '?' . http_build_query($a); }
function admin_url($p = '') { return 'https://site.exemple/wp-admin/' . $p; }
function rest_url($p = '') { return 'https://site.exemple/wp-json/' . $p; }
function home_url($p = '') { return 'https://site.exemple' . $p; }
function plugins_url($p = '', $f = '') { return 'https://site.exemple/ext/' . $p; }
function plugin_dir_path($f) { return dirname($f) . '/'; }
function wp_parse_url($u, $c = -1) { return parse_url($u, $c); }
function get_bloginfo($k) { return 'Site fictif'; }
function get_locale() { return 'fr_CA'; }
function determine_locale() { return 'fr_CA'; }
function get_user_locale() { return 'fr_CA'; }
function current_time($t) { return '2027-01-01 12:00:00'; }
function wp_enqueue_script($h, ...$a) { $GLOBALS['banc_scripts'][$h] = ['src' => $a[0] ?? '', 'avant' => '']; }
function wp_script_add_data(...$a) { return true; }
function wp_add_inline_script($h, $js, $ou = 'after') { $GLOBALS['banc_scripts'][$h]['avant'] = $js; return true; }
function wp_localize_script(...$a) { return true; }
function wp_enqueue_style(...$a) { return true; }
function wp_json_encode($v, $o = 0) { return json_encode($v, $o); }
function wp_next_scheduled($h) { return $GLOBALS['banc_cron'][$h] ?? false; }
function wp_schedule_event($t, $r, $h) { $GLOBALS['banc_cron'][$h] = $t; return true; }
function wp_schedule_single_event($t, $h) { $GLOBALS['banc_cron'][$h] = $t; return true; }
function wp_unschedule_event($t, $h) { unset($GLOBALS['banc_cron'][$h]); return true; }
function wp_clear_scheduled_hook($h) { unset($GLOBALS['banc_cron'][$h]); return 0; }
function wp_salt($s = '') { return 'sel-fictif-du-banc'; }
function wp_unslash($v) { return $v; }
function sanitize_key($v) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $v)); }
function sanitize_text_field($v) { return trim(strip_tags((string) $v)); }
function sanitize_title($v) { return strtolower(preg_replace('/[^a-z0-9]+/i', '-', (string) $v)); }
function esc_url_raw($u) { return (string) $u; }
function esc_url($u) { return (string) $u; }
function esc_html($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
function esc_attr($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
function esc_textarea($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
function esc_js($t) { return (string) $t; }
function __($t, $d = null) { return $t; }
function esc_html__($t, $d = null) { return esc_html($t); }
function esc_attr__($t, $d = null) { return esc_attr($t); }
function esc_html_e($t, $d = null) { echo esc_html($t); }
function esc_attr_e($t, $d = null) { echo esc_attr($t); }
function checked($a, $b = true, $e = true) { if ($a == $b) { echo ' checked="checked"'; } return ''; }
function submit_button($t = '', ...$a) { echo '<button>' . esc_html($t) . '</button>'; }
function wp_kses_post($t) { return $t; }
function is_plugin_active($p) { return false; }
function is_admin() { return true; }
function is_multisite() { return false; }
function disabled(...$a) { return ''; }

}

namespace Banc {

use Pratcom\Connect\Bridge\Admin\Tabs\PrivacyTab;
use Pratcom\Connect\Bridge\HealthCheck;
use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\Privacy\Acces;
use Pratcom\Connect\Bridge\Privacy\CookieScan;
use Pratcom\Connect\Bridge\Privacy\CustomContent;
use Pratcom\Connect\Bridge\Privacy\FreeBanner;
use Pratcom\Connect\Bridge\Privacy\LocalPolicy;
use Pratcom\Connect\Bridge\Privacy\LocalRegistry;
use Pratcom\Connect\Bridge\Privacy\PolicyPage;
use Pratcom\Connect\Bridge\Privacy\Presets;

$echecs = [];
$ok = 0;
function verifier(string $nom, bool $condition): void
{
    global $echecs, $ok;
    if ($condition) {
        $ok++;
    } else {
        $echecs[] = $nom;
        echo "  ECHEC $nom\n";
    }
}

function connecter($packs): void
{
    update_option(Plugin::OPTION_WORKSPACE_ID, 'ws-banc');
    update_option(Plugin::OPTION_STATUS, 'connected');
    update_option(Plugin::OPTION_FEATURE_PACKS, $packs);
}

/** Enregistre l'onglet comme le fait le formulaire. */
function enregistrer(array $post): void
{
    $_POST = $post;
    try {
        (new PrivacyTab())->handle_save();
    } catch (\Redirection $e) {
    }
}

function ecran(): string
{
    ob_start();
    (new PrivacyTab())->render();
    return (string) ob_get_clean();
}

/** Ce que le visiteur reçoit : la configuration passée à privacy.js, ou null. */
function banniere(): ?string
{
    $GLOBALS['banc_scripts'] = [];
    (new FreeBanner())->maybe_enqueue();
    return $GLOBALS['banc_scripts'][FreeBanner::HANDLE]['avant'] ?? null;
}

$privacy = ['privacy' => ['enabled' => true]];
const CASE_BANNIERE = 'name="privacy_free_enabled"';

echo "1. Site neuf sans compte\n";
neuf();
Plugin::on_activate();
verifier('neuf : aucune page créée', $GLOBALS['banc_pages'] === []);
verifier('neuf : accès fermé', !Acces::ouvert() && !Acces::installation_existante());
$html = ecran();
verifier('neuf : aucun formulaire de réglage', strpos($html, '<form') === false);
verifier('neuf : la vitrine Privacy Connect', strpos($html, 'pcw-showcase') !== false && strpos($html, 'Connecter mon compte') !== false);
enregistrer(['privacy_free_enabled' => '1']);
verifier('neuf : un envoi forgé n\'allume pas la bannière', get_option(FreeBanner::OPTION_ENABLED) === false && banniere() === null);
neuf();
(new CookieScan())->maybe_enqueue_scan();
verifier('neuf : pas de scan local', $GLOBALS['banc_scripts'] === []);

echo "2. Site qui a déjà la bannière locale, mis à jour\n";
foreach (['avec pages légales' => true, 'sans page légale' => false] as $nom => $pages) {
    neuf();
    // Exactement ce qu'une version d'avant laisse dans la base.
    update_option(FreeBanner::OPTION_ENABLED, '1');
    update_option(FreeBanner::OPTION_BADGE_ENABLED, '0');
    update_option(Presets::OPTION_SELECTED, ['ga4']);
    if ($pages) {
        PolicyPage::ensure_page();
    }
    $avant = banniere();
    verifier("$nom : la bannière s'affiche après la mise à jour", $avant !== null);
    verifier("$nom : badge retiré respecté", strpos((string) $avant, '"privacy":false') !== false);
    verifier("$nom : presets gardés", strpos((string) $avant, 'googletagmanager') !== false);
    $html = ecran();
    verifier("$nom : case présente et cochée", (bool) preg_match('/' . CASE_BANNIERE . '[^>]*checked/s', $html));
    verifier("$nom : export du registre présent", strpos($html, LocalRegistry::EXPORT_ACTION) !== false);
    verifier("$nom : dit que la bannière continue", strpos($html, 'elle continue de fonctionner') !== false);
    $nb = count($GLOBALS['banc_pages']);
    Plugin::on_activate();
    verifier("$nom : réactivation, la bannière reste", banniere() !== null && count($GLOBALS['banc_pages']) >= $nb);

    enregistrer(['privacy_free_enabled' => '1', 'privacy_presets' => ['ga4']]);
    verifier("$nom : enregistrer sans rien changer garde la même bannière", get_option(FreeBanner::OPTION_ENABLED) === '1' && banniere() !== null);
    enregistrer([]);
    verifier("$nom : on peut l'éteindre", banniere() === null);
    verifier("$nom : éteinte, la case reste", strpos(ecran(), CASE_BANNIERE) !== false);
    enregistrer(['privacy_free_enabled' => '1']);
    verifier("$nom : on peut la rallumer", banniere() !== null);
}

echo "3. Passage à Privacy Connect, puis retour\n";
neuf();
update_option(FreeBanner::OPTION_ENABLED, '1');
connecter($privacy);
verifier('Connect actif : une seule bannière, celle de Connect', banniere() === null);
enregistrer([]); // l'avertissement de l'écran demande de la décocher
update_option(Plugin::OPTION_FEATURE_PACKS, ['privacy' => ['enabled' => false]]);
verifier('abonnement coupé : la case est encore là', strpos(ecran(), CASE_BANNIERE) !== false);
enregistrer(['privacy_free_enabled' => '1']);
verifier('abonnement coupé : la bannière locale peut reprendre', banniere() !== null);
neuf();
update_option(FreeBanner::OPTION_ENABLED, '1');
connecter(['privacy' => ['enabled' => false]]);
verifier('abonnement coupé, bannière laissée allumée : elle prend le relais', banniere() !== null);

echo "4. Installation existante sans bannière locale\n";
foreach ([
    'page légale' => [PolicyPage::OPTION_PAGE_ID, 12],
    'informations de l\'entreprise' => [LocalPolicy::OPTION_VARS, ['legalName' => 'Entreprise fictive']],
    'témoins manuels' => [LocalPolicy::OPTION_COOKIES, [['name' => 'x']]],
    'presets' => [Presets::OPTION_SELECTED, ['ga4']],
    'contenu personnalisé' => [CustomContent::OPTION_BLOCKS, [['id' => 'b']]],
] as $nom => [$option, $valeur]) {
    neuf();
    update_option($option, $valeur);
    $html = ecran();
    verifier("$nom : réglages des pages légales gardés", strpos($html, 'name="company[legalName]"') !== false);
    verifier("$nom : bannière locale non proposée", strpos($html, CASE_BANNIERE) === false);
    enregistrer(['privacy_free_enabled' => '1']);
    verifier("$nom : un envoi forgé ne l'allume pas", banniere() === null);
}
foreach ([[], ''] as $vide) {
    neuf();
    update_option(Presets::OPTION_SELECTED, $vide);
    verifier('réglage vide : pas une installation existante', !Acces::installation_existante());
}

echo "5. Privacy Connect sur un site neuf\n";
neuf();
Plugin::on_activate();
HealthCheck::appliquer(['feature_packs' => ['chat' => ['enabled' => true]]]);
verifier('chat seul : aucune page, accès fermé', $GLOBALS['banc_pages'] === [] && !Acces::ouvert());
HealthCheck::appliquer(['feature_packs' => ['chat' => ['enabled' => true]] + $privacy]);
verifier('module activé : les deux pages légales sont créées', count($GLOBALS['banc_pages']) === 2);
$html = ecran();
verifier('module activé : presets et pages proposés', strpos($html, 'privacy_presets[]') !== false);
verifier('module activé : pas de bannière locale', strpos($html, CASE_BANNIERE) === false);
$GLOBALS['banc_pages'] = []; // le client les supprime
HealthCheck::appliquer(['feature_packs' => $privacy]);
verifier('handshake suivant : pages retirées par le client jamais recréées', $GLOBALS['banc_pages'] === []);
HealthCheck::appliquer(['feature_packs' => []]);
HealthCheck::appliquer(['feature_packs' => $privacy]);
verifier('module coupé puis rendu : pages retirées jamais recréées', $GLOBALS['banc_pages'] === []);
neuf();
connecter($privacy);
HealthCheck::appliquer(['feature_packs' => $privacy]);
verifier('client actuel, même module : la mise à jour ne crée aucune page', $GLOBALS['banc_pages'] === []);

echo "6. Désinstallation\n";
neuf();
update_option(FreeBanner::OPTION_ENABLED, '1');
enregistrer([]);
verifier('marque posée', get_option(Acces::OPTION_BANNIERE_ACQUISE) === '1');
Plugin::on_uninstall();
verifier('marque retirée', get_option(Acces::OPTION_BANNIERE_ACQUISE) === false);

echo "7. Aucun texte ne promet du gratuit, en français, en anglais et en espagnol\n";
$promesse = '/privacy\s+free|gratuit|\bfree\b|\bgratis\b|sans (?:aucun )?compte|(?:without an?|no) (?:pratcom connect )?account|sin (?:una )?cuenta/iu';
$retrait = '/no longer offered|plus offerte|plus proposée|ya no se ofrece/iu';
foreach (['Privacy Free', 'bannière gratuite', 'it is free', 'gratis', 'sans compte', 'with no account required', 'sin cuenta'] as $temoin) {
    verifier("témoin : « $temoin » est bien une promesse", (bool) preg_match($promesse, $temoin));
}
$textes = [];
foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS)) as $f) {
    if ($f->getExtension() === 'php') {
        preg_match_all('/(?:__|_e|_x|_n)\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")/s', file_get_contents($f->getPathname()), $m);
        $textes[$f->getFilename()] = $m[1];
    }
}
verifier('des textes sont relus dans src/', count(array_merge(...array_values($textes))) > 150);
foreach (glob($racine . '/languages/*.l10n.php') as $f) {
    $messages = (require $f)['messages'];
    $textes[basename($f)] = array_merge(array_keys($messages), array_values($messages));
}
foreach (array_merge(glob($racine . '/languages/*.po'), [$racine . '/languages/pratcom-connect.pot']) as $f) {
    $textes[basename($f)] = explode("\n", preg_replace('/"\r?\n"/', '', file_get_contents($f)));
}
// Le journal des versions DÉJÀ publiées dit ce qu'elles étaient : il reste.
$lisezmoi = file_get_contents($racine . '/readme.txt');
$textes['readme.txt'] = explode("\n", substr($lisezmoi, 0, (int) strpos($lisezmoi, '= 2.2.2 =')));
verifier('readme.txt : le haut est relu', count($textes['readme.txt']) > 60);
foreach (['docs/showcase-preview.html', 'docs/notes-release/2.3.0.md', 'README.md'] as $f) {
    $textes[$f] = explode("\n", file_get_contents($racine . '/' . $f));
}
foreach ($textes as $f => $lignes) {
    foreach ($lignes as $ligne) {
        if (preg_match($promesse, (string) $ligne) && !preg_match($retrait, (string) $ligne)) {
            verifier("$f : " . substr((string) $ligne, 0, 140), false);
        } else {
            $ok++;
        }
    }
}

echo "\nVersion gratuite : $ok verifications OK, " . count($echecs) . " echec(s).\n";
exit($echecs === [] ? 0 : 1);

}
