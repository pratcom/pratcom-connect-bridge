<?php
/**
 * Banc CLI : la page de politique du site n'est jamais remplacee a
 * l'activation, et la notre reste en brouillon tant qu'elle porte
 * « [à compléter] » (I-26) ; une preuve de consentement n'est pas perdue parce que
 * des visiteurs partagent l'adresse d'un mandataire (I-27, F47).
 *
 *   php tests/verifier-page-du-site-et-mandataire.php [--src=/autre/dossier/src]
 *
 * Joue le VRAI code de src/ avec des doublures minimales de WordPress.
 * --src : rejoue le banc sur une copie modifiee de src/ (bancs de mutation).
 */

namespace {

$options = getopt('', ['src:']);
$src = isset($options['src']) ? rtrim((string) $options['src'], '/\\') : dirname(__DIR__) . '/src';

define('ABSPATH', __DIR__ . '/');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
define('DAY_IN_SECONDS', 86400);
define('PRATCOM_CONNECT_BRIDGE_VERSION', 'banc');
define('ICL_SITEPRESS_VERSION', 'banc'); // WPML n'est vu actif que si $GLOBALS['langues'] n'est pas vide (has_filter).
define('PRATCOM_CONNECT_BRIDGE_FILE', dirname(__DIR__) . '/pratcom-connect-bridge.php');

spl_autoload_register(static function (string $classe) use ($src): void {
    $prefixe = 'Pratcom\\Connect\\Bridge\\';
    if (strpos($classe, $prefixe) === 0) {
        $fichier = $src . '/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
        if (is_file($fichier)) {
            require $fichier;
        }
    }
});

$GLOBALS['options'] = [];
$GLOBALS['pages'] = [];
$GLOBALS['transients'] = [];
$GLOBALS['mandataires'] = [];
$GLOBALS['lignes'] = [];
$GLOBALS['langues'] = [];
$GLOBALS['langue_page'] = [];
$GLOBALS['serveur'] = null; // Fragment de politique rendu par le serveur ; null = panne.

class WP_Post
{
    public $ID;
    public $post_type = 'page';
    public $post_status = 'publish';
    public $post_title = '';
    public $post_name = '';
    public $post_content = '';
    public $post_date_gmt = '2026-01-01 00:00:00';
    public $post_modified_gmt = '2026-01-01 00:00:00';
    public function __construct(array $d) { foreach ($d as $k => $v) { $this->$k = $v; } }
}
class WP_REST_Response
{
    public $data;
    public $status;
    public function __construct($data = null, $status = 200) { $this->data = $data; $this->status = $status; }
}
class Banc_Requete
{
    public function get_param($k)
    {
        return ['action' => 'accept_all', 'choices' => ['marketing' => true], 'anonymousId' => 'a-1', 'sourceUrl' => 'https://site.exemple/'][$k] ?? null;
    }
    public function get_header($k) { return strtolower($k) === 'origin' ? 'https://site.exemple' : null; }
}
class Banc_Wpdb
{
    public $prefix = 'wp_';
    public function insert($table, $ligne) { $GLOBALS['lignes'][] = $ligne; return 1; }
    public function get_charset_collate() { return ''; }
}
$GLOBALS['wpdb'] = new Banc_Wpdb();

function get_option($k, $d = false) { return $GLOBALS['options'][$k] ?? $d; }
function update_option($k, $v, $a = null) { $GLOBALS['options'][$k] = $v; return true; }
function get_transient($k) { return $GLOBALS['transients'][$k] ?? false; }
function set_transient($k, $v, $d = 0) { $GLOBALS['transients'][$k] = $v; return true; }
function get_post($id) { return $GLOBALS['pages'][(int) $id] ?? null; }
function get_pages($a = []) { return array_values(array_filter($GLOBALS['pages'], static fn($p) => $p->post_type === 'page' && in_array($p->post_status, ['publish', 'draft'], true))); }
function get_posts($a = []) { return array_values(array_filter($GLOBALS['pages'], static fn($p) => $p->post_type === $a['post_type'] && in_array($p->post_status, $a['post_status'], true))); }
function sanitize_title($t) { return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtr(mb_strtolower($t), ['é' => 'e', 'è' => 'e', 'à' => 'a', 'í' => 'i', 'ó' => 'o', '’' => '', "'" => ''])), '-'); }
function get_locale() { return 'fr_CA'; }
function get_bloginfo($k = '') { return 'Site exemple'; }
function date_i18n($f, $t = false) { return '24 décembre 2026'; }
function shortcode_atts($d, $a, $t = '') { return array_merge($d, array_intersect_key((array) $a, $d)); }
function add_shortcode($t, $f) { $GLOBALS['codes'][$t] = $f; }
function add_filter(...$a) { return true; }
function wp_load_alloptions() { return []; }
function register_rest_route(...$a) { return true; }
function wp_kses_post($t) { return $t; }
function wp_remote_get($u, $a = []) { return $GLOBALS['serveur']; }
function wp_remote_retrieve_response_code($r) { return $r === null ? 500 : 200; }
function wp_remote_retrieve_body($r) { return (string) $r; }
function add_query_arg($k, $v, $u = '') { return $u . '?' . $k . '=' . $v; }
function get_permalink($p) { return 'https://site.exemple/page-' . ($p instanceof WP_Post ? $p->ID : (int) $p) . '/'; }
function get_the_title($p) { return $p->post_title; }
// Comme pendant une vraie activation : shortcodes pas encore enregistres.
function has_shortcode($c, $t) { return false; }
function wp_insert_post($d) { $id = 100 + count($GLOBALS['pages']); $GLOBALS['pages'][$id] = new WP_Post(['ID' => $id] + $d); return $id; }
function wp_update_post($d) { foreach ($d as $k => $v) { $GLOBALS['pages'][$d['ID']]->$k = $v; } return $d['ID']; }
function is_wp_error($r) { return false; }
function has_filter($t) { return $GLOBALS['langues'] !== [] && strpos($t, 'wpml_') === 0; }
function add_action(...$a) { return true; }
function do_action($t, $d = null) { if ($t === 'wpml_set_element_language_details') { $GLOBALS['langue_page'][$d['element_id']] = $d['language_code']; } }
function apply_filters($t, $v, ...$a)
{
    if ($t === 'pratcom_connect_registre_mandataires') { return $GLOBALS['mandataires']; }
    if ($t === 'wpml_active_languages') { return array_fill_keys($GLOBALS['langues'], []); }
    if ($t === 'wpml_default_language') { return $GLOBALS['langues'][0] ?? ''; }
    if ($t === 'wpml_element_language_details') { return (object) ['language_code' => $GLOBALS['langue_page'][$a[0]['element_id']] ?? '']; }
    return $v;
}
function is_admin() { return $GLOBALS['admin'] ?? false; }
function plugin_basename($f) { return basename($f); }
function wp_next_scheduled($h) { return 1; }
function admin_url($p = '') { return 'https://site.exemple/wp-admin/' . $p; }
function wp_nonce_field($a) {}
function submit_button($t, ...$a) { echo '<button>' . $t . '</button>'; }
function __($t, $d = null) { return $t; }
function esc_html__($t, $d = null) { return $t; }
function esc_html($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
function esc_attr($t) { return esc_html($t); }
function esc_url($t) { return (string) $t; }
function esc_url_raw($t) { return (string) $t; }
function sanitize_text_field($t) { return trim((string) $t); }
function sanitize_key($t) { return strtolower((string) preg_replace('/[^a-z0-9_\-]/i', '', (string) $t)); }
function wp_unslash($v) { return $v; }
function wp_salt($s = '') { return 'sel-du-banc'; }
function wp_json_encode($v) { return json_encode($v); }
function wp_parse_url($u, $c = -1) { return parse_url($u, $c); }
function home_url($p = '') { return 'https://site.exemple' . $p; }
function site_url() { return 'https://site.exemple'; }
function current_time($t, $g = 0) { return '2026-12-24 12:00:00'; }

}

namespace Banc {

use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\Privacy\AdresseVisiteur;
use Pratcom\Connect\Bridge\Privacy\CookiePolicyPage;
use Pratcom\Connect\Bridge\Privacy\LocalPolicy;
use Pratcom\Connect\Bridge\Privacy\LocalRegistry;
use Pratcom\Connect\Bridge\Privacy\PolicyPage;

$ok = 0;
$echecs = [];
function verifier(string $nom, bool $vrai, string $detail = ''): void
{
    global $ok, $echecs;
    if ($vrai) { $ok++; echo "  ok    $nom\n"; return; }
    $echecs[] = $nom;
    echo "  ECHEC $nom" . ($detail !== '' ? " ($detail)" : '') . "\n";
}

const NATIVE = 'wp_page_for_privacy_policy';
/** Informations de l'entreprise completes : la politique n'a plus de trou. */
const INFOS = ['contactPhone' => '450 555-0100', 'address' => '1, rue Exemple', 'officerName' => 'Responsable exemple', 'contactEmail' => 'info@site.exemple'];

/** Site neuf dont la page 3 est designee dans WordPress ; joue la vraie activation. */
function activer(?array $page, array $langues = [], array $infos = []): void
{
    $GLOBALS['options'] = [LocalRegistry::OPTION_DB_VERSION => LocalRegistry::DB_VERSION, 'admin_email' => 'admin@site.exemple'];
    $GLOBALS['transients'] = [];
    if ($infos !== []) {
        $GLOBALS['options'][LocalPolicy::OPTION_VARS] = $infos;
    }
    $GLOBALS['pages'] = [];
    $GLOBALS['langue_page'] = [];
    $GLOBALS['langues'] = $langues;
    if ($page !== null) {
        $GLOBALS['pages'][3] = new \WP_Post(['ID' => 3, 'post_title' => 'Notre politique'] + $page);
        $GLOBALS['options'][NATIVE] = 3;
    }
    Plugin::on_activate();
}
function notres(): int
{
    return count(nos_statuts());
}
/** Statut de chacune de nos pages de politique. */
function nos_statuts(): array
{
    return array_values(array_map(static fn($p) => $p->post_status, array_filter($GLOBALS['pages'], static fn($p) => strpos($p->post_content, '[' . PolicyPage::SHORTCODE) !== false)));
}
function onglet(): string
{
    ob_start();
    PolicyPage::render_admin_section();
    return (string) ob_get_clean();
}

echo "I-26. Activation : la page de politique du site reste en place\n";
$ecrite = ['post_content' => '<p>Texte du site.</p>', 'post_modified_gmt' => '2026-02-01 00:00:00'];
$gardees = [
    'page publiee' => $ecrite,
    'page publiee, jamais modifiee' => ['post_content' => '<p>Texte du site.</p>'],
    'page privee' => ['post_status' => 'private'] + $ecrite,
    'brouillon d\'exemple modifie' => ['post_status' => 'draft'] + $ecrite,
    'brouillon cree a la main' => ['post_status' => 'draft', 'post_date_gmt' => '0000-00-00 00:00:00', 'post_modified_gmt' => '0000-00-00 00:00:00'],
];
foreach ([[], ['fr', 'en']] as $langues) {
    $mode = $langues === [] ? 'une langue' : 'multilingue';
    foreach ($gardees as $nom => $page) {
        activer($page, $langues);
        verifier("$mode, $nom : reglage inchange", get_option(NATIVE) === 3, (string) get_option(NATIVE));
        verifier("$mode, $nom : aucune page de politique creee", notres() === 0);
        verifier("$mode, $nom : statut inchange", $GLOBALS['pages'][3]->post_status === ($page['post_status'] ?? 'publish'));
    }
    $remplacees = [
        'aucune page' => null,
        'exemple de WordPress intact' => ['post_status' => 'draft', 'post_content' => 'Suggested text'],
        'page a la corbeille' => ['post_status' => 'trash'] + $ecrite,
    ];
    foreach ($remplacees as $nom => $page) {
        foreach (['draft' => [], 'publish' => INFOS] as $statut => $infos) {
            $cas = "$mode, $nom, " . ($infos === [] ? 'a completer' : 'complete');
            activer($page, $langues, $infos);
            $id = (int) get_option(NATIVE);
            verifier("$cas : notre page est creee et designee", $id !== 3 && $id > 0 && PolicyPage::status()['page_id'] === $id, (string) $id);
            verifier("$cas : statut $statut", nos_statuts() === array_fill(0, max(1, count($langues)), $statut), implode(',', nos_statuts()));
            verifier("$cas : la banniere ne pointe que vers une page publiee", PolicyPage::url_publique() === ($infos === [] ? '' : get_permalink($id)));
            $avant = serialize([$GLOBALS['pages'], get_option(NATIVE)]);
            Plugin::on_activate();
            verifier("$cas : reactivation sans page en double ni changement", serialize([$GLOBALS['pages'], get_option(NATIVE)]) === $avant);
            $GLOBALS['options'][LocalPolicy::OPTION_VARS] = INFOS;
            Plugin::on_activate();
            verifier("$cas : reactivation, un brouillon n'est jamais publie d'office", nos_statuts()[0] === $statut);
        }
    }
}
foreach (['[pratcom_privacy_policy]' => true, '[pratcom_privacy_policy lang="fr"]' => true, '[[pratcom_privacy_policy]]' => false, '[pratcom_privacy_policy_x]' => false, 'pratcom_privacy_policy' => false] as $contenu => $attendu) {
    verifier("detection : $contenu", method_exists(PolicyPage::class, 'contient') && PolicyPage::contient($contenu, PolicyPage::SHORTCODE) === $attendu);
}
activer(null);
$GLOBALS['options'][NATIVE] = 99;
Plugin::on_activate();
verifier('reglage vers une page effacee : notre page est designee', get_option(NATIVE) === PolicyPage::status()['page_id'] && get_option(NATIVE) !== 99);

echo "I-26. Le site est revenu a sa page, puis reactive l'extension\n";
activer(null);
$GLOBALS['pages'][7] = new \WP_Post(['ID' => 7, 'post_title' => 'La mienne'] + $ecrite);
$GLOBALS['options'][NATIVE] = 7;
$notre = PolicyPage::find_page();
$notre->post_status = 'draft';
Plugin::on_activate();
verifier('la page choisie reste', get_option(NATIVE) === 7);
verifier('notre brouillon n\'est pas republie', $notre->post_status === 'draft');

echo "I-26. Politique du site publiee, mais non choisie dans Reglages\n";
/** Site dont la page 5 porte ce titre et cette adresse ; reglage natif vide. */
function activer_avec_page(array $page, array $langues = []): void
{
    activer(null, $langues);
    $GLOBALS['pages'] = [5 => new \WP_Post(['ID' => 5] + $page + ['post_content' => '<p>Texte du site.</p>', 'post_modified_gmt' => '2026-02-01 00:00:00'])];
    unset($GLOBALS['options'][NATIVE], $GLOBALS['options'][PolicyPage::OPTION_PAGE_ID], $GLOBALS['options'][PolicyPage::OPTION_PAGE_IDS_BY_LANG], $GLOBALS['options'][CookiePolicyPage::OPTION_PAGE_ID]);
    Plugin::on_activate();
}
$reconnues = [
    ['post_title' => 'Politique de confidentialité'],
    ['post_title' => 'Notre politique de confidentialité et de cookies'],
    ['post_title' => 'Politique relative à la collecte et à l\'utilisation des renseignements personnels'],
    ['post_title' => 'Protection des renseignements personnels'],
    ['post_title' => 'Vie privée'],
    ['post_title' => 'Loi 25'],
    ['post_title' => 'Privacy Policy'],
    ['post_title' => 'Política de privacidad'],
    ['post_title' => 'Mentions', 'post_name' => 'politique-de-confidentialite-2'],
    ['post_title' => 'Privacy Policy', 'post_status' => 'private'],
    ['post_title' => 'Politique de confidentialité', 'post_status' => 'draft', 'post_date_gmt' => '0000-00-00 00:00:00', 'post_modified_gmt' => '0000-00-00 00:00:00'],
];
foreach ([[], ['fr', 'en']] as $langues) {
    foreach ($reconnues as $page) {
        activer_avec_page($page, $langues);
        $nom = ($langues === [] ? '' : 'multilingue, ') . $page['post_title'] . ' (' . ($page['post_name'] ?? $page['post_status'] ?? 'publish') . ')';
        $p5 = $GLOBALS['pages'][5];
        verifier("$nom : aucune politique creee, reglage inchange", notres() === 0 && get_option(NATIVE) === false);
        verifier("$nom : page intacte", $p5->post_title === $page['post_title'] && $p5->post_status === ($page['post_status'] ?? 'publish') && $p5->post_content === '<p>Texte du site.</p>');
    }
}
foreach (['Accueil', 'Politique de retour', 'Politique relative aux témoins', 'Conditions d\'utilisation', 'Avis de nos clients', 'Private events'] as $titre) {
    activer_avec_page(['post_title' => $titre]);
    verifier("$titre : pas une politique, la notre est creee", notres() === 1);
}
activer_avec_page(['post_title' => 'Privacy Policy', 'post_status' => 'draft', 'post_modified_gmt' => '2026-01-01 00:00:00']);
verifier('exemple de WordPress intact, non choisi : la notre est creee', notres() === 1);
activer_avec_page(['post_title' => 'Politique <b>de confidentialité</b>']);
$html = onglet();
verifier('onglet : la page trouvee est nommee et echappee', strpos($html, 'Politique &lt;b&gt;de confidentialité') !== false && strpos($html, 'Aucune page') === false);
verifier('onglet : le bouton reste offert', strpos($html, '<button>Créer la page</button>') !== false);
verifier('banniere : jamais de lien devine d\'apres un nom', PolicyPage::url_publique() === '');
activer(null, [], INFOS);
$id = (int) get_option(NATIVE);
$GLOBALS['pages'][7] = new \WP_Post(['ID' => 7, 'post_title' => 'Politique de confidentialité'] + $ecrite);
Plugin::on_activate();
verifier('notre page deja liee le reste, meme si une autre porte ce nom', get_option(NATIVE) === $id && PolicyPage::status()['linked'] && notres() === 1);
activer(null, ['fr', 'en'], INFOS);
$GLOBALS['pages'][7] = new \WP_Post(['ID' => 7, 'post_title' => 'Politique de confidentialité'] + $ecrite);
$GLOBALS['langues'][] = 'es';
Plugin::on_activate();
verifier('notre page deja liee : une langue ajoutee recoit la sienne a la reactivation', notres() === 3);

echo "I-26. Site qui a deja notre page publiee avec des trous (version precedente)\n";
activer(null);
$id = (int) get_option(NATIVE);
$GLOBALS['pages'][$id]->post_status = 'publish';
$avant = serialize([$GLOBALS['pages'], $GLOBALS['options'][NATIVE]]);
$GLOBALS['admin'] = true;
Plugin::boot();
Plugin::boot();
$GLOBALS['admin'] = false;
verifier('mise a jour (chargement sans activation) : aucune page creee, publiee, renommee ni remplacee', serialize([$GLOBALS['pages'], $GLOBALS['options'][NATIVE]]) === $avant);
Plugin::on_activate();
verifier('reactivation : elle n\'est pas depubliee', serialize([$GLOBALS['pages'], $GLOBALS['options'][NATIVE]]) === $avant);
PolicyPage::ensure_page();
verifier('bouton : elle n\'est pas depubliee', $GLOBALS['pages'][$id]->post_status === 'publish');
$html = onglet();
verifier('onglet : la page publiee a completer est signalee', strpos($html, 'Page publiée et liée') !== false && strpos($html, 'Cette page publiée contient encore « [à compléter] »') !== false);
verifier('onglet : les champs vides sont nommes', strpos($html, 'Téléphone de contact, Adresse postale, Responsable de la protection des renseignements.') !== false);
$GLOBALS['options'][NATIVE] = 0;
verifier('onglet : publiee mais non liee, le bouton reste offert', strpos(onglet(), '<button>Publier et lier la page</button>') !== false);

echo "I-26. Du brouillon a la publication\n";
foreach ([[], ['fr', 'en']] as $langues) {
    $mode = $langues === [] ? 'une langue' : 'multilingue';
    activer(null, $langues);
    $id = (int) get_option(NATIVE);
    $html = onglet();
    verifier("$mode : l'onglet dit pourquoi, sans bouton sans effet", strpos($html, 'ne publie pas sa page tant') !== false && strpos($html, '<button>') === false);
    PolicyPage::ensure_page();
    verifier("$mode : meme par le bouton, une page a completer reste en brouillon", array_unique(nos_statuts()) === ['draft']);
    foreach (array_keys(INFOS) as $cle) {
        if ($cle === 'contactEmail') { continue; } // Repli : courriel d'administration.
        $GLOBALS['options'][LocalPolicy::OPTION_VARS] = array_diff_key(INFOS, [$cle => 1]);
        PolicyPage::ensure_page();
        verifier("$mode : il manque $cle, encore en brouillon", array_unique(nos_statuts()) === ['draft'] && count(LocalPolicy::champs_manquants()) === 1);
    }
    $GLOBALS['options'][LocalPolicy::OPTION_VARS] = INFOS;
    $html = onglet();
    verifier("$mode : complete, le bouton revient et l'avertissement part", strpos($html, '<button>Publier et lier la page</button>') !== false && strpos($html, 'à compléter') === false);
    PolicyPage::ensure_page();
    verifier("$mode : le bouton publie et lie", array_unique(nos_statuts()) === ['publish'] && PolicyPage::status()['linked'] && (int) get_option(NATIVE) === $id);
    verifier("$mode : une page par langue", notres() === max(1, count($langues)));
}
activer(null, [], INFOS);
$id = (int) get_option(NATIVE);
$GLOBALS['pages'][$id]->post_status = 'draft';
$GLOBALS['pages'][$id]->post_content .= '<p>Adresse : [à compléter]</p>';
PolicyPage::ensure_page();
verifier('trou ecrit dans la page elle-meme : encore en brouillon', $GLOBALS['pages'][$id]->post_status === 'draft');

echo "I-26. Site connecte : le texte vient du serveur\n";
foreach (['serveur a trous' => ['<p>[à compléter]</p>', 'draft'], 'serveur complet' => ['<p>Politique complete.</p>', 'publish'], 'serveur en panne' => [null, 'draft']] as $nom => [$fragment, $statut]) {
    activer(null);
    $GLOBALS['pages'] = [];
    $GLOBALS['transients'] = [];
    $GLOBALS['options'] = [Plugin::OPTION_STATUS => 'connected', Plugin::OPTION_WORKSPACE_ID => 'e-1', Plugin::OPTION_WORKSPACE_SLUG => 'exemple', Plugin::OPTION_FEATURE_PACKS => ['privacy' => true]] + $GLOBALS['options'];
    unset($GLOBALS['options'][NATIVE]);
    $GLOBALS['serveur'] = $fragment;
    Plugin::on_activate();
    verifier("$nom : statut $statut", nos_statuts() === [$statut], implode(',', nos_statuts()));
}
$GLOBALS['options'][LocalPolicy::OPTION_VARS] = array_diff_key(INFOS, ['contactEmail' => 1]);
verifier('connecte : le courriel de contact fait partie des champs a remplir', LocalPolicy::champs_manquants() === ['Courriel de contact']);
$GLOBALS['options'][Plugin::OPTION_STATUS] = 'disconnected';
verifier('non connecte : le courriel a un repli', LocalPolicy::champs_manquants() === []);
$GLOBALS['serveur'] = null;

echo "I-26. Banniere et onglet\n";
activer($ecrite);
verifier('la banniere pointe vers la page du site', PolicyPage::url_publique() === 'https://site.exemple/page-3/', PolicyPage::url_publique());
$html = onglet();
verifier('onglet : la page du site est nommee', strpos($html, 'Notre politique') !== false && strpos($html, 'Aucune page') === false);
verifier('onglet : a completer, pas de bouton', strpos($html, '<button>') === false && strpos($html, 'Le bouton ci-dessous') === false);
PolicyPage::ensure_page();
verifier('bouton, a completer : notre brouillon ne prend pas la place de la page du site', get_option(NATIVE) === 3 && nos_statuts() === ['draft']);
activer($ecrite, [], INFOS);
$GLOBALS['pages'][3]->post_title = '<script>x</script>';
$html = onglet();
verifier('onglet : complete, le bouton est offert et explique', strpos($html, '<button>Créer la page</button>') !== false && strpos($html, 'Le bouton ci-dessous') !== false);
verifier('onglet : titre echappe', strpos($html, '<script>') === false);
$id = PolicyPage::ensure_page();
verifier('bouton : notre page est liee a la demande', $id !== 3 && get_option(NATIVE) === $id && PolicyPage::url_publique() === get_permalink($id));
verifier('bouton : la page du site n\'est pas touchee', $GLOBALS['pages'][3]->post_status === 'publish');
activer(['post_status' => 'draft'] + $ecrite);
verifier('banniere : jamais de lien vers un brouillon', PolicyPage::url_publique() === '');
activer(null);
verifier('page des temoins : creee comme avant', CookiePolicyPage::status()['linked']);

echo "I-27, F47. Adresse lue\n";
$lire = static fn(array $s): array => array_values(AdresseVisiteur::lire($s));
$cf = '172.64.1.1';
$cas = [
    'visiteur direct' => [['REMOTE_ADDR' => '203.0.113.5'], ['203.0.113.5', false]],
    'visiteur direct qui ecrit l\'en-tete : jamais cru' => [['REMOTE_ADDR' => '203.0.113.5', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1'], ['203.0.113.5', true]],
    'mandataire inconnu, en-tete Via' => [['REMOTE_ADDR' => '203.0.113.5', 'HTTP_VIA' => '1.1 cache'], ['203.0.113.5', true]],
    'Cloudflare' => [['REMOTE_ADDR' => $cf, 'HTTP_X_FORWARDED_FOR' => '198.51.100.1'], ['198.51.100.1', false]],
    'Cloudflare, maillon ajoute par le visiteur' => [['REMOTE_ADDR' => $cf, 'HTTP_X_FORWARDED_FOR' => '192.0.2.77, 198.51.100.1'], ['198.51.100.1', false]],
    'Cloudflare en IPv6' => [['REMOTE_ADDR' => '2606:4700::1', 'HTTP_X_FORWARDED_FOR' => '2001:db8::5'], ['2001:db8::5', false]],
    'Cloudflare puis mandataire de l\'hebergeur' => [['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "198.51.100.1, $cf"], ['198.51.100.1', false]],
    'reseau prive, visiteur avec port' => [['REMOTE_ADDR' => '10.0.0.4', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1:5123'], ['198.51.100.1', false]],
    'reseau prive, IPv6 entre crochets' => [['REMOTE_ADDR' => '::1', 'HTTP_X_FORWARDED_FOR' => '[2001:db8::5]:443'], ['2001:db8::5', false]],
    'IPv4 ecrite en IPv6' => [['REMOTE_ADDR' => '::ffff:10.0.0.4', 'HTTP_X_FORWARDED_FOR' => '::ffff:198.51.100.1'], ['198.51.100.1', false]],
    'reseau prive sans en-tete' => [['REMOTE_ADDR' => '10.0.0.4'], ['10.0.0.4', true]],
    'maillon illisible : rien a gauche n\'est cru' => [['REMOTE_ADDR' => '10.0.0.4', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1, unknown'], ['10.0.0.4', true]],
    'que des mandataires' => [['REMOTE_ADDR' => '10.0.0.4', 'HTTP_X_FORWARDED_FOR' => '10.0.0.5'], ['10.0.0.4', true]],
    'juste hors de la plage Cloudflare 172.64.0.0/13' => [['REMOTE_ADDR' => '172.72.0.1', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1'], ['172.72.0.1', true]],
    'dernier bloc de 172.64.0.0/13' => [['REMOTE_ADDR' => '172.71.255.255', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1'], ['198.51.100.1', false]],
    'REMOTE_ADDR absent' => [['HTTP_X_FORWARDED_FOR' => '198.51.100.1'], ['', true]],
    'chaine demesuree : bornee' => [['REMOTE_ADDR' => '10.0.0.4', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1' . str_repeat(', 10.0.0.9', 10)], ['10.0.0.4', true]],
];
foreach ($cas as $nom => [$serveur, $attendu]) {
    $lu = $lire($serveur);
    verifier($nom, $lu === $attendu, json_encode($lu));
}
$autre = ['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1'];
$GLOBALS['mandataires'] = ['pas-une-plage', '203.0.113.0/99', '203.0.113.0/x', null, '2001:db8::/32'];
verifier('filtre : plages mal ecrites ignorees', $lire($autre) === ['203.0.113.9', true]);
$GLOBALS['mandataires'] = ['203.0.113.0/28'];
verifier('filtre : plage ajoutee', $lire($autre) === ['198.51.100.1', false]);
$GLOBALS['mandataires'] = ['203.0.113.9'];
verifier('filtre : adresse seule', $lire($autre) === ['198.51.100.1', false]);
$GLOBALS['mandataires'] = 'x';
verifier('filtre : valeur non liste ignoree', $lire($autre) === ['203.0.113.9', true]);
$GLOBALS['mandataires'] = [];
verifier('IPv6 : meme bloc /64, meme visiteur', AdresseVisiteur::groupe('2001:db8:1:2::1') === AdresseVisiteur::groupe('2001:db8:1:2:ffff::9'));
verifier('IPv6 : autre bloc /64, autre visiteur', AdresseVisiteur::groupe('2001:db8:1:2::1') !== AdresseVisiteur::groupe('2001:db8:1:3::1'));
verifier('IPv4 : inchangee', AdresseVisiteur::groupe('198.51.100.1') === '198.51.100.1');

echo "I-27, F47. Preuves inscrites\n";
/** $n envois ; $serveur recoit le rang et rend $_SERVER. Rend le nombre de 201. */
function envoyer(int $n, callable $serveur, bool $vider = true): int
{
    if ($vider) { $GLOBALS['transients'] = []; $GLOBALS['lignes'] = []; }
    $registre = new LocalRegistry();
    $inscrits = 0;
    for ($i = 0; $i < $n; $i++) {
        $_SERVER = $serveur($i);
        $inscrits += $registre->handle_consent(new \Banc_Requete())->status === 201 ? 1 : 0;
    }
    return $inscrits;
}
$visiteur = static fn(int $i): string => '198.51.' . intdiv($i, 200) . '.' . (1 + $i % 200);
$n = envoyer(200, static fn($i) => ['REMOTE_ADDR' => $cf, 'HTTP_X_FORWARDED_FOR' => $visiteur($i)]);
verifier('200 visiteurs derriere Cloudflare : 200 preuves', $n === 200, (string) $n);
verifier('chaque preuve porte l\'empreinte de son visiteur', count(array_unique(array_column($GLOBALS['lignes'], 'ip_hash'))) === 200);
verifier('aucune adresse en clair', strpos((string) json_encode($GLOBALS['lignes']), '198.51.') === false);
$n = envoyer(200, static fn($i) => ['REMOTE_ADDR' => '10.0.0.4', 'HTTP_X_FORWARDED_FOR' => $visiteur($i)]);
verifier('200 visiteurs derriere le mandataire de l\'hebergeur : 200 preuves', $n === 200, (string) $n);
$n = envoyer(200, static fn($i) => ['REMOTE_ADDR' => '203.0.113.5', 'HTTP_X_FORWARDED_FOR' => $visiteur($i)]);
verifier('200 visiteurs derriere un CDN inconnu : 200 preuves', $n === 200, (string) $n);
$n = envoyer(1000, static fn($i) => ['REMOTE_ADDR' => '203.0.113.5', 'HTTP_X_FORWARDED_FOR' => $visiteur($i)]);
verifier('une adresse partagee reste bornee a 300', $n === LocalRegistry::LIMITE_ADRESSE_PARTAGEE && $n === 300, (string) $n);
verifier('elle ne bloque pas les autres visiteurs', envoyer(1, static fn() => ['REMOTE_ADDR' => '203.0.113.6'], false) === 1);
$n = envoyer(100, static fn() => ['REMOTE_ADDR' => $cf, 'HTTP_X_FORWARDED_FOR' => '198.51.100.1']);
verifier('un seul visiteur derriere Cloudflare : 20 par heure', $n === 20, (string) $n);
$n = envoyer(100, static fn($i) => ['REMOTE_ADDR' => $cf, 'HTTP_X_FORWARDED_FOR' => "192.0.2.$i, 198.51.100.1"]);
verifier('il ajoute de fausses adresses : toujours 20', $n === 20, (string) $n);
$n = envoyer(100, static fn($i) => ['REMOTE_ADDR' => $cf, 'HTTP_X_FORWARDED_FOR' => '2001:db8:1:2::' . dechex($i + 1)]);
verifier('il change d\'adresse dans son bloc IPv6 : toujours 20', $n === 20, (string) $n);
$n = envoyer(100, static fn() => ['REMOTE_ADDR' => '203.0.113.5']);
verifier('visiteur direct : 20 par heure, comme avant', $n === 20, (string) $n);

echo "\n$ok verification(s) reussie(s), " . count($echecs) . " echec(s).\n";
exit($echecs === [] ? 0 : 1);

}
