<?php
/**
 * Banc CLI : « Obtenir votre cle » ouvre l'ecran Installer du CRM (mission
 * 20261219-1217), et plus la page publique qui renvoyait aux tarifs.
 *
 *   php tests/verifier-obtenir-cle.php [--src=/autre/dossier/src]
 *
 * Joue le vrai ConnectionTab de src/ avec des doublures minimales de
 * WordPress. Aucune base, aucun reseau, donnees fictives.
 * Dossier tests/ : exclu des deux zips (release.yml, build-org.yml).
 */

use Pratcom\Connect\Bridge\Admin\Tabs\ConnectionTab;
use Pratcom\Connect\Bridge\Hotes;
use Pratcom\Connect\Bridge\Plugin;

$options = getopt('', ['src:']);
$src = isset($options['src']) ? rtrim((string) $options['src'], '/\\') : dirname(__DIR__) . '/src';

spl_autoload_register(static function (string $classe) use ($src): void {
    $prefixe = 'Pratcom\\Connect\\Bridge\\';
    if (strpos($classe, $prefixe) === 0) {
        require $src . '/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
    }
});

$GLOBALS['options'] = [];
$GLOBALS['accueil'] = 'https://www.site.exemple';

function get_option($nom, $defaut = false) { return $GLOBALS['options'][$nom] ?? $defaut; }
function update_option($nom, $valeur, $auto = null) { $GLOBALS['options'][$nom] = $valeur; return true; }
function delete_option($nom) { unset($GLOBALS['options'][$nom]); return true; }
function apply_filters($tag, $valeur, ...$autres) { return $valeur; }
function wp_salt($schema = '') { return 'sel-fictif-du-banc'; }
function home_url($chemin = '') { return $GLOBALS['accueil'] . $chemin; }
function admin_url($chemin = '') { return 'https://www.site.exemple/wp-admin/' . $chemin; }
function wp_parse_url($url, $partie = -1) { return parse_url($url, $partie); }
function get_user_locale() { return 'fr_CA'; }
function __($texte, $domaine = null) { return $texte; }
function esc_html($texte) { return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8'); }
function esc_html_e($texte, $domaine = null) { echo esc_html($texte); }
function esc_attr($texte) { return esc_html($texte); }
function esc_url($url) { return str_replace('&', '&#038;', (string) $url); }
function esc_js($texte) { return addslashes($texte); }
function wp_nonce_field($nom) { echo '<input type="hidden" name="_wpnonce" value="fictif" />'; }

$total = 0;
$echecs = 0;
function verifier(string $nom, bool $ok, string $detail = ''): void
{
    $GLOBALS['total']++;
    if (!$ok) {
        $GLOBALS['echecs']++;
    }
    echo ($ok ? '  ok    ' : '  ECHEC ') . $nom . ($ok || $detail === '' ? '' : " ($detail)") . "\n";
}

/** Adresse du lien « Obtenir votre cle » dans l'ecran Compte rendu. */
function lien(): string
{
    ob_start();
    (new ConnectionTab())->render();
    $html = (string) ob_get_clean();
    return preg_match('/<a href="([^"]+)"[^>]*>\s*Obtenir votre clé\s*<\/a>/u', $html, $m)
        ? html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')
        : '';
}

function parametres(string $url): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $p);
    return $p;
}

echo "1. Site jamais relie : l'entree du CRM, vers Installer, avec l'adresse du site\n";
$url = lien();
verifier('adresse exacte', $url === 'https://connect.pratcom.net/crm?vers=installer&site=https%3A%2F%2Fwww.site.exemple', $url);
verifier('ni racine, ni page de presentation', parse_url($url, PHP_URL_PATH) === '/crm' && !str_contains($url, '//pratcom.net'), $url);

echo "2. L'origine seule part dans le lien\n";
foreach ([
    'https://www.site.exemple/blog'          => 'https://www.site.exemple',
    'http://localhost:8080/wp'               => 'http://localhost:8080',
    'https://u:motdepasse@www.site.exemple/' => 'https://www.site.exemple',
] as $accueil => $attendu) {
    $GLOBALS['accueil'] = $accueil;
    $p = parametres(lien());
    verifier("origine $attendu", $p === ['vers' => 'installer', 'site' => $attendu], json_encode($p));
}
$GLOBALS['accueil'] = '';
verifier('adresse illisible : le lien marche sans elle', lien() === 'https://connect.pratcom.net/crm?vers=installer');
$GLOBALS['accueil'] = 'https://www.site.exemple';

echo "3. Espace deja connu (cle a saisir de nouveau) : nomme dans le lien, sans la cle\n";
update_option(Plugin::OPTION_WORKSPACE_SLUG, 'espace-banc');
update_option(Plugin::OPTION_KEY_LAST_FOUR, 'zz99');
$url = lien();
verifier('espace nomme', parametres($url) === ['vers' => 'installer', 'site' => 'https://www.site.exemple', 'espace' => 'espace-banc'], $url);
verifier('aucun morceau de cle', !str_contains($url, 'zz99') && !str_contains($url, 'pck_'));

echo "4. Hote unique : le lien suit la base app du handshake\n";
Hotes::enregistrer(['app' => 'https://chatbot.pratcom.net']);
verifier('base app', str_starts_with(lien(), 'https://chatbot.pratcom.net/crm?vers=installer'), lien());

echo "\n$total verifications, $echecs echec(s)\n";
exit($echecs === 0 ? 0 : 1);
