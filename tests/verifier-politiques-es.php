<?php
/**
 * Banc hors ligne des politiques : php tests/verifier-politiques-es.php
 * La CI joue deja tests/*.php. Les references figees viennent du commit
 * b532e784eef92ce92f00f86b9c2012d5e821042b, seuls les noms de classes
 * et leurs appels a CookieCards ont ete renommes en *Reference.
 * Aucun WordPress, service distant ou base partagee requis.
 */

use Pratcom\Connect\Bridge\Langues;
use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\Privacy\CookieCards;
use Pratcom\Connect\Bridge\Privacy\CookieCardsReference;
use Pratcom\Connect\Bridge\Privacy\CookieDeclaration;
use Pratcom\Connect\Bridge\Privacy\CookieDeclarationReference;
use Pratcom\Connect\Bridge\Privacy\CookiePolicyPage;
use Pratcom\Connect\Bridge\Privacy\CookieScan;
use Pratcom\Connect\Bridge\Privacy\CustomContent;
use Pratcom\Connect\Bridge\Privacy\LocalPolicy;
use Pratcom\Connect\Bridge\Privacy\LocalPolicyReference;
use Pratcom\Connect\Bridge\Privacy\PolicyHeading;
use Pratcom\Connect\Bridge\Privacy\PolicyLanguage;
use Pratcom\Connect\Bridge\Privacy\PolicyPage;
use Pratcom\Connect\Bridge\Privacy\PolicyShortcode;

$options = getopt('', ['provider:']);
$provider = $options['provider'] ?? 'wpml';
if (!in_array($provider, ['wpml', 'polylang'], true)) {
    throw new RuntimeException('Fournisseur de banc inconnu');
}
define('ABSPATH', __DIR__ . '/');
define('HOUR_IN_SECONDS', 3600);
define('PRATCOM_CONNECT_BRIDGE_VERSION', 'banc');
define('ICL_SITEPRESS_VERSION', 'banc');
spl_autoload_register(static function (string $class): void {
    $prefix = 'Pratcom\\Connect\\Bridge\\';
    if (str_starts_with($class, $prefix)) {
        $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
foreach (['CookieCards', 'LocalPolicy', 'CookieDeclaration'] as $class) {
    require __DIR__ . '/fixtures/politiques/' . $class . '.reference.php';
}

$GLOBALS['options'] = [];
$GLOBALS['pages'] = [];
$GLOBALS['post_languages'] = [];
$GLOBALS['shortcodes'] = [];
$GLOBALS['default_language'] = 'fr';
$GLOBALS['languages'] = ['fr', 'en', 'es'];
$GLOBALS['locale'] = 'fr_CA';
$GLOBALS['multilingual'] = true;
$GLOBALS['workspace_language'] = null;
$GLOBALS['current_page'] = 0;
$GLOBALS['served_languages'] = null;

class WP_Post
{
    public int $ID;
    public string $post_type;
    public string $post_status;
    public string $post_title;
    public string $post_content;
    public function __construct(array $data)
    {
        foreach ($data as $key => $value) {
            $this->$key = $value;
        }
    }
}
function get_option($key, $fallback = false) { return $GLOBALS['options'][$key] ?? $fallback; }
function update_option($key, $value, ...$args) { $GLOBALS['options'][$key] = $value; return true; }
function get_locale() { return $GLOBALS['locale']; }
function determine_locale() { return $GLOBALS['locale']; }
function get_bloginfo($key) { return 'Site exemple'; }
function home_url($path = '') { return 'https://exemple.test' . $path; }
function date_i18n($format) { return 'date[' . $format . ']'; }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return esc_html($text); }
function esc_url($text) { return esc_html($text); }
function __($text, $domain = '') { return $text; }
function add_action(...$args) {}
function add_shortcode($tag, $callback) { $GLOBALS['shortcodes'][$tag] = $callback; }
function shortcode_atts($defaults, $atts, $tag = '') { return array_merge($defaults, is_array($atts) ? $atts : []); }
function has_shortcode($content, $tag) { return str_contains($content, '[' . $tag); }
function do_shortcode($content)
{
    return preg_replace_callback('/\[(pratcom_privacy_policy|pratcom_cookie_declaration) lang="([a-z]+)"\]/', static function ($m) {
        return ($GLOBALS['shortcodes'][$m[1]])(['lang' => $m[2]]);
    }, $content);
}
function get_pages($args = []) { return array_values($GLOBALS['pages']); }
function get_post($id) { return $GLOBALS['pages'][(int) $id] ?? null; }
function get_permalink($id = 0)
{
    if ($id instanceof WP_Post) { $id = $id->ID; }
    $id = $id ?: $GLOBALS['current_page'];
    return $id ? home_url('/page-' . $id . '/') : false;
}
function add_query_arg($key, $value, $url) { return $url . (str_contains($url, '?') ? '&' : '?') . rawurlencode($key) . '=' . rawurlencode($value); }
function wp_insert_post($data)
{
    $id = count($GLOBALS['pages']) + 1;
    $GLOBALS['pages'][$id] = new WP_Post(['ID' => $id] + $data);
    return $id;
}
function wp_update_post($data) { $GLOBALS['pages'][$data['ID']]->post_status = $data['post_status']; }
function is_wp_error($result) { return false; }
function has_filter($tag) { return $GLOBALS['multilingual'] && str_starts_with($tag, 'wpml_'); }
function apply_filters($tag, $value, ...$args)
{
    if ($tag === 'pratcom_connect_langues_espace') {
        return $GLOBALS['served_languages'] ?? $value;
    }
    if ($tag === 'pratcom_connect_policy_original_language') {
        return $GLOBALS['workspace_language'] ?? $value;
    }
    if (!$GLOBALS['multilingual']) { return $value; }
    if ($tag === 'wpml_active_languages') { return array_fill_keys($GLOBALS['languages'], []); }
    if ($tag === 'wpml_default_language') { return $GLOBALS['default_language']; }
    if ($tag === 'wpml_element_language_details') {
        $id = $args[0]['element_id'];
        return (object) ['language_code' => $GLOBALS['post_languages'][$id] ?? ''];
    }
    return $value;
}
function do_action($tag, $data)
{
    if ($tag === 'wpml_set_element_language_details') {
        $GLOBALS['post_languages'][$data['element_id']] = $data['language_code'];
    }
}
// Declaration conditionnelle : WPML et Polylang sont exerces dans deux processus.
if ($provider === 'polylang') {
    function pll_languages_list() { return $GLOBALS['languages']; }
    function pll_default_language() { return $GLOBALS['default_language']; }
    function pll_set_post_language($id, $lang) { $GLOBALS['post_languages'][$id] = $lang; }
    function pll_get_post_language($id, $field = 'slug') { return $GLOBALS['post_languages'][$id] ?? ''; }
    function pll_save_post_translations($map) {}
    function pll_get_post($id, $lang) { return 0; }
}
function wp_remote_get(...$args) { throw new RuntimeException('HTTP interdit'); }
function wp_remote_request(...$args) { throw new RuntimeException('HTTP interdit'); }

$ok = 0;
$failed = 0;
function verifier(string $name, bool $condition): void
{
    global $ok, $failed;
    if ($condition) { $ok++; }
    else { $failed++; echo "ECHEC $name\n"; }
}

$policy = new PolicyShortcode();
$declaration = new CookieDeclaration();
verifier('langues actives inchangees', Langues::PRISES_EN_CHARGE === ['fr', 'en']);
verifier('es declare', in_array('es', Langues::DISPONIBLES, true));
verifier('es inactif par defaut', Langues::normaliser('es', repli: '') === '');
verifier('es disponible explicitement', Langues::normaliser('es', inclure_inactives: true) === 'es');

$rows = [];
foreach (['necessary', 'preferences', 'functional', 'statistics', 'marketing', 'unclassified'] as $category) {
    $rows[] = ['name' => 'test_' . $category, 'provider' => 'Proveedor ejemplo', 'purpose' => 'Finalidad de ejemplo', 'expiry' => '12 meses', 'category' => $category];
}
// Matrice de parite des vrais rendus complets, avec encodage et contenu personnalise.
foreach ([false, true] as $filled) {
    foreach ([[], $rows] as $cookies) {
        foreach ([false, true] as $custom) {
            $GLOBALS['options'][LocalPolicy::OPTION_COOKIES] = $cookies;
            $GLOBALS['options'][LocalPolicy::OPTION_VARS] = $filled ? [
                'legalName' => 'Entreprise exemple <&>', 'websiteUrl' => 'https://exemple.test/?a=1&b=2',
                'contactEmail' => 'info@exemple.test', 'contactPhone' => '555-0100', 'address' => 'Adresse exemple',
                'officerName' => 'Responsable exemple', 'officerEmail' => 'droits@exemple.test',
            ] : [];
            $GLOBALS['options'][CustomContent::OPTION_ENABLED] = $custom ? '1' : '0';
            $GLOBALS['options'][CustomContent::OPTION_BLOCKS] = [
                ['id' => 'exemple', 'subtitle' => ['fr' => 'Ajout FR', 'en' => 'Extra EN'], 'content' => ['fr' => "Ligne <&>\nsuite", 'en' => "Line <&>\nnext"]],
            ];
            foreach (Langues::PRISES_EN_CHARGE as $lang) {
                foreach (CookieCards::MODES as $appearance) {
                    $name = "$lang rempli=$filled temoins=" . count($cookies) . " extra=$custom aspect=$appearance";
                    $before = LocalPolicyReference::render($lang, $appearance);
                    verifier("politique octet pour octet $name", LocalPolicy::render($lang, $appearance) === $before);
                    verifier("declaration octet pour octet $name", CookieDeclaration::render_local($lang, $appearance) === CookieDeclarationReference::render_local($lang, $appearance));
                    verifier("cartes octet pour octet $name", CookieCards::render($cookies, $lang, $appearance) === CookieCardsReference::render($cookies, $lang, $appearance));
                    foreach (PolicyHeading::MODES as $heading) {
                        verifier("shortcode politique $name $heading", $policy->render(['lang' => $lang, 'appearance' => $appearance, 'heading' => $heading]) === PolicyHeading::apply($before, $heading));
                        verifier("shortcode temoins $name $heading", $declaration->render(['lang' => $lang, 'appearance' => $appearance, 'heading' => $heading]) === PolicyHeading::apply(CookieDeclarationReference::render_local($lang, $appearance), $heading));
                    }
                }
            }
        }
    }
}
$GLOBALS['options'][CustomContent::OPTION_ENABLED] = '0';
$GLOBALS['options'][LocalPolicy::OPTION_VARS] = [];
$GLOBALS['options'][LocalPolicy::OPTION_COOKIES] = [];
$sections = (new ReflectionMethod(LocalPolicy::class, 'sections'))->invoke(null);
$reference = (new ReflectionMethod(LocalPolicyReference::class, 'sections'))->invoke(null);
verifier('onze sections', count($sections) === 11);
foreach ($sections as $i => $section) {
    verifier("section $i titre es", !empty($section['title']['es']));
    foreach (['fr', 'en'] as $lang) {
        verifier("section $i titre $lang inchange", $section['title'][$lang] === $reference[$i]['title'][$lang]);
    }
    foreach ($section['paragraphs'] as $j => $paragraph) {
        verifier("section $i paragraphe $j es", !empty($paragraph['es']));
        preg_match_all('/\{\{\w+\}\}/', $paragraph['fr'], $fr_vars);
        preg_match_all('/\{\{\w+\}\}/', $paragraph['es'], $es_vars);
        sort($fr_vars[0]); sort($es_vars[0]);
        verifier("section $i variables es", $fr_vars[0] === $es_vars[0]);
        foreach (['fr', 'en'] as $lang) {
            verifier("section $i paragraphe $j $lang inchange", $paragraph[$lang] === $reference[$i]['paragraphs'][$j][$lang]);
        }
    }
}
$html = $policy->render(['lang' => 'es', 'heading' => 'h1']);
verifier('shortcode es accepte', str_contains($html, 'lang="es"') && str_contains($html, 'Política de privacidad'));
verifier('onze sections rendues', substr_count($html, '<section>') === 11);
verifier('avis espagnol en tete', strpos($html, 'traducción de cortesía') < strpos($html, '<h1'));
verifier('original francais explicite', str_contains($html, 'versión original en francés'));
verifier('date espagnole', str_contains($html, 'Última actualización: date[d/m/Y]'));
verifier('champs manquants espagnols', str_contains($html, '[por completar]'));
verifier('aucune variable non interpolee', !str_contains($html, '{{'));
verifier('avertissement juridique espagnol', str_contains($html, 'no constituye asesoría jurídica'));
verifier('liste vide espagnole', str_contains($html, 'La lista de cookies aún no se ha completado'));
verifier('declaration vide espagnole', str_contains($declaration->render(['lang' => 'es']), 'Aún no se ha declarado ninguna cookie'));
foreach (['es_ES', 'es_MX', 'en_CA'] as $locale) {
    $GLOBALS['locale'] = $locale;
    verifier("attribut es prioritaire $locale", str_contains($policy->render(['lang' => 'es']), 'lang="es"'));
}
verifier('locale es seule sans activation', PolicyLanguage::resolve('', 'es_MX') === 'fr');
verifier('langue inconnue repli', PolicyLanguage::resolve('xx', 'en_CA') === 'en');

// La meme locale optionnelle suit les langues servies, pour les deux fournisseurs.
foreach (['fr', 'en'] as $default) {
    foreach ([['fr', 'en'], ['fr', 'en', 'es']] as $served) {
        $GLOBALS['served_languages'] = ['langues' => $served, 'defaut' => $default];
        foreach (['es_ES', 'es_MX'] as $locale) {
            $GLOBALS['locale'] = $locale;
            foreach ([$policy, $declaration] as $renderer) {
                $rendered = $renderer->render([]);
                $expected = in_array('es', $served, true) ? 'es' : $default;
                verifier("$provider $locale espace $default langue $expected", str_contains($rendered, 'lang="' . $expected . '"'));
                verifier("$provider $locale avis selon langues servies", str_contains($rendered, 'traducción de cortesía') === ($expected === 'es'));
                if ($expected === 'es') {
                    $name = ['fr' => 'francés', 'en' => 'inglés'][$default];
                    verifier("$provider $locale defaut espace prioritaire", str_contains($rendered, 'versión original en ' . $name));
                }
            }
        }
    }
}
$GLOBALS['served_languages'] = null;

$GLOBALS['options'][LocalPolicy::OPTION_VARS] = ['legalName' => '<script>exemple</script>'];
$escaped = LocalPolicy::render('es');
verifier('valeurs espagnoles echappees', !str_contains($escaped, '<script>') && str_contains($escaped, '&lt;script&gt;exemple&lt;/script&gt;'));
$GLOBALS['options'][LocalPolicy::OPTION_VARS] = [];

// Meme connecte, es reste local et porte son avis : tout HTTP ferait echouer le banc.
$GLOBALS['options'][Plugin::OPTION_STATUS] = 'connected';
$GLOBALS['options'][Plugin::OPTION_WORKSPACE_ID] = 'es-banc';
$GLOBALS['options'][Plugin::OPTION_WORKSPACE_SLUG] = 'es-banc';
$GLOBALS['options'][Plugin::OPTION_FEATURE_PACKS] = ['privacy'];
verifier('es connecte reste local avec avis', str_contains($policy->render(['lang' => 'es']), 'traducción de cortesía'));
verifier('temoins es connecte restent locaux avec avis', str_contains($declaration->render(['lang' => 'es']), 'traducción de cortesía'));

// Generation reelle des pages et rendu de leurs shortcodes, puis idempotence.
foreach (['fr', 'en'] as $default) {
    $GLOBALS['pages'] = [];
    $GLOBALS['post_languages'] = [];
    $GLOBALS['options'] = [LocalPolicy::OPTION_COOKIES => $rows];
    $GLOBALS['default_language'] = $default;
    $privacy_id = PolicyPage::ensure_page();
    $cookie_id = CookiePolicyPage::ensure_page();
    verifier("$provider $default six pages", count($GLOBALS['pages']) === 6);
    verifier("$provider $default page native", get_option('wp_page_for_privacy_policy') === $privacy_id);
    verifier("$provider $default idempotence", PolicyPage::ensure_page() === $privacy_id && CookiePolicyPage::ensure_page() === $cookie_id && count($GLOBALS['pages']) === 6);
    foreach ([PolicyPage::class, CookiePolicyPage::class] as $page_class) {
        $ids = get_option($page_class::OPTION_PAGE_IDS_BY_LANG);
        $page = get_post($ids['es']);
        $GLOBALS['current_page'] = $page->ID;
        verifier("$page_class shortcode es enregistre", str_contains($page->post_content, 'lang="es"'));
        $rendered = do_shortcode($page->post_content);
        verifier("$page_class page es rendue", str_contains($rendered, 'lang="es"') && str_contains($rendered, 'traducción de cortesía'));
        $name = ['fr' => 'francés', 'en' => 'inglés'][$default];
        verifier("$page_class original $default", str_contains($rendered, 'versión original en ' . $name));
        $link = get_permalink($ids[$default]) . '?' . PolicyLanguage::ORIGINAL_QUERY . '=' . $default;
        verifier("$page_class lien vers la bonne page originale", str_contains($rendered, esc_url($link)));
        preg_match('/href="([^"]+)"/', $rendered, $match);
        parse_str((string) parse_url(html_entity_decode($match[1]), PHP_URL_QUERY), $_GET);
        $original = do_shortcode($page->post_content);
        verifier("$page_class lien rend la reference", str_contains($original, 'lang="' . $default . '"') && !str_contains($original, 'traducción de cortesía'));
        $_GET = [];
    }
    $cookie_html = $declaration->render(['lang' => 'es']);
    verifier('categories en espagnol', str_contains($cookie_html, 'Estrictamente necesarias') && str_contains($cookie_html, 'Preferencias') && str_contains($cookie_html, 'Estadísticas'));
    verifier('descriptions espagnoles', str_contains($cookie_html, 'Estas cookies son indispensables'));
    verifier('non classes exclus', !str_contains($cookie_html, 'test_unclassified'));
}
$GLOBALS['pages'] = [];
$GLOBALS['post_languages'] = [];
$GLOBALS['options'] = [];
$GLOBALS['languages'] = ['fr', 'en'];
$GLOBALS['default_language'] = 'fr';
PolicyPage::ensure_page();
CookiePolicyPage::ensure_page();
verifier('aucune page es creee sans activation sur le site', count($GLOBALS['pages']) === 4 && !in_array('es', $GLOBALS['post_languages'], true));
$GLOBALS['default_language'] = 'en';
$GLOBALS['current_page'] = 1;
// Pas de page originale distincte : le lien sur la page courante doit fonctionner.
$GLOBALS['options'][PolicyPage::OPTION_PAGE_IDS_BY_LANG] = [];
$GLOBALS['options'][CookiePolicyPage::OPTION_PAGE_IDS_BY_LANG] = [];
foreach (['privacy', 'cookie'] as $role) {
    verifier("$role lien de repli sur la page courante", str_contains(PolicyLanguage::notice('es', $role), esc_url(get_permalink() . '?' . PolicyLanguage::ORIGINAL_QUERY . '=en')));
}
$GLOBALS['multilingual'] = false;
$GLOBALS['options']['WPLANG'] = 'en_CA';
verifier('site monolingue anglais', PolicyLanguage::original_language() === 'en');
$GLOBALS['options']['WPLANG'] = '';
verifier('aucun reglage repli francais', PolicyLanguage::original_language() === 'fr');
$GLOBALS['workspace_language'] = 'en';
verifier('langue espace prioritaire', PolicyLanguage::original_language() === 'en');
$GLOBALS['workspace_language'] = 'es';
verifier('original hors reference repli fr', PolicyLanguage::original_language() === 'fr');
foreach (['es', 'xx', ['fr'], '<script>'] as $invalid) {
    $_GET[PolicyLanguage::ORIGINAL_QUERY] = $invalid;
    verifier('parametre original invalide ignore', PolicyLanguage::resolve('es', 'en_CA') === 'es');
}
$_GET = [];
echo "Politiques ES ($provider) : $ok OK, $failed echec(s).\n";
if ($provider === 'wpml') {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' --provider=polylang', $child_status);
    if ($child_status !== 0) { $failed++; }
}
exit($failed ? 1 : 0);
