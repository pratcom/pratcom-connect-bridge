<?php
/**
 * Banc hors reseau : badge gratuit obligatoire, filtre reserve a Connect.
 * Execute les vrais FreeBanner, Loader et PrivacyTab avec WordPress en memoire.
 *   php tests/verifier-badge-gratuit.php [--src=/copie/src]
 * La CI parcourt deja tests/*.php ; aucun service ni paquet n'est requis.
 */

use Pratcom\Connect\Bridge\Admin\Tabs\PrivacyTab;
use Pratcom\Connect\Bridge\Langues;
use Pratcom\Connect\Bridge\Loader;
use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\Privacy\ConsentMode;
use Pratcom\Connect\Bridge\Privacy\FreeBanner;
use Pratcom\Connect\Bridge\Privacy\Presets;
use Pratcom\Connect\Bridge\Suspension;

$arguments = getopt('', ['src:']);
$src = isset($arguments['src']) ? rtrim($arguments['src'], '/\\') : dirname(__DIR__) . '/src';
spl_autoload_register(static function (string $classe) use ($src): void {
    $prefixe = 'Pratcom\\Connect\\Bridge\\';
    if (strpos($classe, $prefixe) === 0) {
        require $src . '/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
    }
});

define('ABSPATH', __DIR__ . '/');
define('PRATCOM_CONNECT_BRIDGE_VERSION', 'banc');
define('PRATCOM_CONNECT_BRIDGE_FILE', dirname(__DIR__) . '/pratcom-connect-bridge.php');

$GLOBALS['options'] = [];
$GLOBALS['filtres'] = [];
$GLOBALS['appels_branding'] = [];
$GLOBALS['inline'] = [];
$GLOBALS['admin'] = true;
$GLOBALS['nonce_valide'] = true;
$GLOBALS['locale'] = 'fr_CA';

function get_option($cle, $defaut = false) { return $GLOBALS['options'][$cle] ?? $defaut; }
function update_option($cle, $valeur) { $GLOBALS['options'][$cle] = $valeur; return true; }
function add_action(...$args) {}
function add_filter($tag, $rappel, $priorite = 10, $nombre = 1) { $GLOBALS['filtres'][$tag][] = [$rappel, $nombre]; }
function apply_filters($tag, $valeur, ...$args)
{
    if ($tag === 'pratcom_connect_branding') {
        $GLOBALS['appels_branding'][] = [$valeur, ...$args];
    }
    foreach ($GLOBALS['filtres'][$tag] ?? [] as [$rappel, $nombre]) {
        $valeur = $rappel(...array_slice([$valeur, ...$args], 0, $nombre));
    }
    return $valeur;
}
function get_locale() { return $GLOBALS['locale']; }
function get_pages($args = []) { return []; }
function plugins_url($chemin, $plugin = '') { return 'https://exemple.test/' . $chemin; }
function rest_url($chemin) { return 'https://exemple.test/wp-json/' . $chemin; }
function esc_url_raw($url) { return $url; }
function esc_url($url) { return $url; }
function esc_attr($texte) { return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8'); }
function esc_html__($texte, $domaine = '') { return esc_attr($texte); }
function wp_enqueue_script(...$args) {}
function wp_script_add_data(...$args) {}
function wp_add_inline_script($handle, $script, $position = 'after') { $GLOBALS['inline'][] = $script; }
function wp_json_encode($valeur, $options = 0) { return json_encode($valeur, $options); }
function wp_print_inline_script_tag($script) { echo '<script>' . $script . '</script>'; }
function wp_print_script_tag($attributs) { echo '<script src="' . esc_attr($attributs['src']) . '"></script>'; }
function current_user_can($capacite) { return $GLOBALS['admin']; }
function wp_die($message) { throw new RuntimeException('permission_refusee'); }
function check_admin_referer($action) {
    if (!$GLOBALS['nonce_valide']) {
        throw new RuntimeException('nonce_invalide');
    }
}
function wp_unslash($valeur) { return $valeur; }
function sanitize_text_field($texte) { return trim(strip_tags($texte)); }
function sanitize_key($texte) { return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', $texte)); }
function wp_remote_get(...$args) { throw new RuntimeException('reseau_interdit'); }
function wp_remote_request(...$args) { throw new RuntimeException('reseau_interdit'); }

class PrivacyTabPourBanc extends PrivacyTab
{
    protected function redirect_with_notice(string $page_slug, string $notice, string $msg): void
    {
        $GLOBALS['redirection'] = [$page_slug, $notice, $msg];
    }
}

$valides = 0;
$invalides = [];
function verifier(string $nom, bool $condition): void
{
    global $valides, $invalides;
    if ($condition) {
        $valides++;
    } else {
        $invalides[] = $nom;
        echo "INVALIDE : $nom\n";
    }
}

function config_gratuite(): ?array
{
    $GLOBALS['inline'] = [];
    (new FreeBanner())->maybe_enqueue();
    if ($GLOBALS['inline'] === []) {
        return null;
    }
    $script = $GLOBALS['inline'][0];
    $local = json_decode(substr($script, strlen('window.__pratcomPrivacyLocal = '), -1), true, 512, JSON_THROW_ON_ERROR);
    return $local['config'];
}

function config_connectee(): ?array
{
    ob_start();
    (new Loader())->inject_loader();
    $html = ob_get_clean();
    if (!preg_match('/window\.__pratcomConnect=(.*?);<\/script>/', $html, $m)) {
        return null;
    }
    return json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
}

// Les anciens reglages n'enlevent plus le badge, dans chaque langue servie.
foreach (Langues::PRISES_EN_CHARGE as $langue) {
    $GLOBALS['locale'] = $langue;
    foreach ([null, '0', '1'] as $ancien) {
        foreach ([null, false, true] as $filtre) {
            $GLOBALS['options'] = [FreeBanner::OPTION_ENABLED => '1'];
            if ($ancien !== null) {
                update_option(FreeBanner::OPTION_BADGE_ENABLED, $ancien);
            }
            $GLOBALS['filtres'] = [];
            if ($filtre !== null) {
                add_filter('pratcom_connect_branding', static fn() => $filtre);
            }
            $GLOBALS['appels_branding'] = [];
            $config = config_gratuite();
            $nom = "$langue ancien=" . json_encode($ancien) . ' filtre=' . json_encode($filtre);
            verifier("gratuit $nom : badge affiche", ($config['showBadge']['privacy'] ?? null) === true);
            verifier("gratuit $nom : filtre ignore", $GLOBALS['appels_branding'] === []);
            verifier("gratuit $nom : URL conservee", ($config['showBadge']['url'] ?? '') === 'https://pratcom.net/connect/');
        }
    }
}

// Le retrait connecte ne doit pas toucher les replis gratuits ni les autres packs.
foreach ([['privacy'], ['privacy' => []], ['privacy' => ['enabled' => true]], ['privacy' => ['enabled' => false]], ['forms']] as $packs) {
    foreach (['connected', 'disconnected', 'revoked', 'error'] as $statut) {
        foreach ([false, true] as $suspendu) {
            $GLOBALS['options'] = [
                Plugin::OPTION_STATUS => $statut,
                Plugin::OPTION_WORKSPACE_ID => 'espace-banc',
                Plugin::OPTION_FEATURE_PACKS => $packs,
                FreeBanner::OPTION_ENABLED => '1',
                FreeBanner::OPTION_BADGE_ENABLED => '0',
            ];
            if ($suspendu) {
                update_option(Suspension::OPTION, ['etat' => 'suspendu']);
            }
            $GLOBALS['filtres'] = [];
            add_filter('pratcom_connect_branding', static fn() => false);
            $GLOBALS['appels_branding'] = [];
            $privacy_actif = $packs === ['privacy'] || isset($packs['privacy']) && ($packs['privacy']['enabled'] ?? true);
            $connecte = $statut === 'connected' && !$suspendu;
            $servie = $connecte && $privacy_actif;
            $nom = json_encode([$packs, $statut, $suspendu]);
            $local = config_gratuite();
            $distant = config_connectee();
            verifier("$nom : une seule banniere", ($local === null) === $servie);
            verifier("$nom : badge du repli gratuit", $servie || ($local['showBadge']['privacy'] ?? null) === true);
            verifier("$nom : loader selon connexion et suspension", ($distant !== null) === $connecte);
            verifier("$nom : retrait reserve a Privacy Connect", $servie
                ? ($distant['showBadge']['privacy'] ?? null) === false
                : !isset($distant['showBadge']));
            verifier("$nom : arguments du filtre", $GLOBALS['appels_branding'] === ($servie ? [[true, 'privacy', 'espace-banc']] : []));
        }
    }
}

// Sans retrait, la configuration connectee n'ecrase pas les choix du serveur.
$GLOBALS['options'] = [
    Plugin::OPTION_STATUS => 'connected',
    Plugin::OPTION_WORKSPACE_ID => 'espace-banc',
    Plugin::OPTION_FEATURE_PACKS => ['privacy'],
];
foreach ([null, true] as $filtre) {
    $GLOBALS['filtres'] = [];
    if ($filtre !== null) {
        add_filter('pratcom_connect_branding', static fn() => $filtre);
    }
    $config = config_connectee();
    verifier('Connect sans retrait : reglages serveur conserves', $config !== null && !isset($config['showBadge']));
}
$GLOBALS['options'] = [];
verifier('banniere gratuite desactivee : aucun script', config_gratuite() === null);
$GLOBALS['options'] = [
    Plugin::OPTION_STATUS => 'connected',
    Plugin::OPTION_FEATURE_PACKS => ['privacy'],
    FreeBanner::OPTION_ENABLED => '1',
];
$GLOBALS['appels_branding'] = [];
verifier('espace absent : aucun loader connecte', config_connectee() === null);
verifier('espace absent : badge gratuit affiche', (config_gratuite()['showBadge']['privacy'] ?? null) === true);
verifier('espace absent : filtre de retrait ignore', $GLOBALS['appels_branding'] === []);

// Une requete ancienne ou forgee ne doit plus sauvegarder le choix du badge.
$tab = new PrivacyTabPourBanc();
$preset = Presets::all()[0]['id'];
foreach ([null, '0', '1'] as $ancien) {
    foreach ([[], ['privacy_free_badge' => '0'], ['privacy_free_badge' => '1']] as $soumission) {
        $GLOBALS['options'] = [];
        if ($ancien !== null) {
            update_option(FreeBanner::OPTION_BADGE_ENABLED, $ancien);
        }
        $_POST = $soumission + [
            'privacy_free_enabled' => '1',
            'privacy_consent_mode' => '1',
            'privacy_presets' => [$preset, 'preset-inconnu'],
        ];
        $tab->handle_save();
        verifier('POST : ancienne option inchangee', get_option(FreeBanner::OPTION_BADGE_ENABLED, null) === $ancien);
        verifier('POST : banniere toujours enregistrable', get_option(FreeBanner::OPTION_ENABLED) === '1');
        verifier('POST : Consent Mode conserve', get_option(ConsentMode::OPTION_ENABLED) === '1');
        verifier('POST : validation des presets conservee', get_option(Presets::OPTION_SELECTED) === [$preset]);
        verifier('POST : confirmation conservee', $GLOBALS['redirection'] === [PrivacyTab::PAGE_SLUG, 'privacy_saved', '']);
    }
}

foreach (['permission_refusee', 'nonce_invalide'] as $motif) {
    $GLOBALS['admin'] = $motif !== 'permission_refusee';
    $GLOBALS['nonce_valide'] = $motif !== 'nonce_invalide';
    $avant = $GLOBALS['options'];
    try {
        $tab->handle_save();
        verifier("POST : $motif protege les reglages", false);
    } catch (RuntimeException $erreur) {
        verifier("POST : $motif protege les reglages", $erreur->getMessage() === $motif && $GLOBALS['options'] === $avant);
    }
}

// Controle complementaire du formulaire : aucun champ de retrait ni aide obsolete.
$admin = file_get_contents($src . '/Admin/Tabs/PrivacyTab.php');
verifier('formulaire : case de retrait absente', !str_contains($admin, 'privacy_free_badge'));
verifier('formulaire : ancien reglage non lu', !str_contains($admin, 'OPTION_BADGE_ENABLED'));
verifier('formulaire : ancienne aide absente', !str_contains($admin, 'Crédit discret, affiché par défaut. Décochez pour le retirer.'));

echo "$valides verifications OK, " . count($invalides) . " invalides.\n";
exit($invalides === [] ? 0 : 1);
