<?php
/**
 * Banc F16 hors ligne : vrai stockage sodium, migration et sorties publiques.
 *   php tests/verifier-cle-api.php
 * Sans PHPUnit, WordPress, base ou reseau. Inclus par la CI tests/*.php.
 * Les identifiants sont generes pour le banc et ne correspondent a aucun site.
 */

use Pratcom\Connect\Bridge\Admin\AdminShell;
use Pratcom\Connect\Bridge\Admin\Notices;
use Pratcom\Connect\Bridge\Admin\OrgManagePanel;
use Pratcom\Connect\Bridge\Admin\Tabs\ConnectionTab;
use Pratcom\Connect\Bridge\ApiKeyStore;
use Pratcom\Connect\Bridge\HealthCheck;
use Pratcom\Connect\Bridge\Http\ApiClient;
use Pratcom\Connect\Bridge\Http\PagesController;
use Pratcom\Connect\Bridge\Plugin;

define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
define('PRATCOM_CONNECT_BRIDGE_VERSION', 'banc');
spl_autoload_register(static function (string $class): void {
    $prefix = 'Pratcom\\Connect\\Bridge\\';
    if (str_starts_with($class, $prefix)) {
        require dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

$GLOBALS['options'] = [];
$GLOBALS['autoload'] = [];
$GLOBALS['writes'] = 0;
$GLOBALS['write_failure'] = false;
$GLOBALS['salt_failure'] = false;
$GLOBALS['salt'] = 'sel-fictif-du-banc-f16';
$GLOBALS['cron'] = [];
$GLOBALS['response'] = ['code' => 200, 'body' => '{"ok":true}'];

$GLOBALS['lectures_cle'] = 0;
function get_option($name, $default = false)
{
    if ($name === 'pratcom_connect_bridge_api_key') {
        $GLOBALS['lectures_cle']++;
    }
    return $GLOBALS['options'][$name] ?? $default;
}
// Comme WP : le cache autoload ne contient que les options chargees automatiquement.
function wp_load_alloptions()
{
    return array_intersect_key($GLOBALS['options'], array_filter($GLOBALS['autoload']));
}
function update_option($name, $value, $autoload = null)
{
    // Comme WP : une valeur identique ne permet pas de changer autoload.
    if ($GLOBALS['write_failure'] || (array_key_exists($name, $GLOBALS['options']) && $GLOBALS['options'][$name] === $value)) {
        return false;
    }
    $GLOBALS['writes']++;
    $GLOBALS['options'][$name] = $value;
    $GLOBALS['autoload'][$name] = $autoload ?? ($GLOBALS['autoload'][$name] ?? true);
    return true;
}
function delete_option($name) { unset($GLOBALS['options'][$name], $GLOBALS['autoload'][$name]); return true; }
function delete_transient($name) { return true; }
function wp_salt($scheme = '')
{
    if ($scheme !== 'auth' || $GLOBALS['salt_failure']) {
        throw new RuntimeException('sel indisponible');
    }
    return $GLOBALS['salt'];
}
function add_action(...$args) {}
function apply_filters($tag, $value, ...$args) { return $value; }
function current_user_can($cap) { return true; }
function get_user_locale() { return 'fr_CA'; }
function __($text, $domain = null) { return $text; }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_html_e($text, $domain = null) { echo esc_html($text); }
function esc_attr($text) { return esc_html($text); }
function esc_url($url) { return (string) $url; }
function esc_js($text) { return addslashes($text); }
function sanitize_key($text) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($text)); }
function sanitize_text_field($text) { return trim(strip_tags($text)); }
function wp_unslash($text) { return $text; }
function wp_nonce_field($name) { echo '<input type="hidden" name="_wpnonce" value="fictif" />'; }
function home_url($path = '') { return 'https://site.exemple' . $path; }
function admin_url($path = '') { return 'https://site.exemple/wp-admin/' . $path; }
function wp_parse_url($url, $part = -1) { return parse_url($url, $part); }
function get_bloginfo($name) { return '6.5'; }
function wp_json_encode($data) { return json_encode($data); }
function wp_next_scheduled($name) { return $GLOBALS['cron'][$name] ?? false; }
function wp_schedule_event($time, $repeat, $name) { $GLOBALS['cron'][$name] = $time; return true; }
function wp_unschedule_event($time, $name) { unset($GLOBALS['cron'][$name]); return true; }
function current_time($format) { return '2026-12-05 12:00:00'; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function wp_remote_request($url, $args)
{
    $GLOBALS['request'] = $args;
    return $GLOBALS['response'];
}
function wp_remote_retrieve_response_code($response) { return $response['code']; }
function wp_remote_retrieve_body($response) { return $response['body']; }
class WP_Error
{
    public $code;
    public $message;
    public $data;
    public function __construct($code, $message, $data = null) { $this->code = $code; $this->message = $message; $this->data = $data; }
    public function get_error_message() { return $this->message; }
}
class WP_REST_Response
{
    public $data;
    public $status;
    public function __construct($data, $status = 200) { $this->data = $data; $this->status = $status; }
}
class WP_Query { public $posts = []; public function __construct($args) {} }
class F16Request
{
    public function __construct(private string $bearer) {}
    public function get_header($name) { return 'Bearer ' . $this->bearer; }
    public function get_param($name) { return null; }
}
class F16Wpdb
{
    public $options = 'wp_options';
    public function get_col($query) { return []; }
    public function prepare($query, ...$args) { return $query; }
    public function esc_like($value) { return $value; }
}

$total = 0;
$failures = 0;
function verifier(string $label, bool $ok): void
{
    $GLOBALS['total']++;
    if (!$ok) {
        $GLOBALS['failures']++;
    }
    // Aucun contenu d'option ou de requete dans les diagnostics du banc.
    echo ($ok ? 'ok ' : 'ECHEC ') . $label . "\n";
}
function html(callable $render): string
{
    ob_start();
    $render();
    return (string) ob_get_clean();
}
function response(array $data, int $code = 200): void
{
    $GLOBALS['response'] = ['code' => $code, 'body' => json_encode($data)];
}
function sans_cle($value, string $key): bool
{
    return !str_contains((string) json_encode($value), $key);
}
function finir(): void
{
    echo $GLOBALS['total'] . ' verifications, ' . $GLOBALS['failures'] . " erreurs.\n";
    exit($GLOBALS['failures'] === 0 ? 0 : 1);
}

$key = 'pck_espace-banc_' . str_repeat('a', 28) . 'Z9b8';
$other = 'pck_autre-banc_' . str_repeat('b', 32);
$option = Plugin::OPTION_API_KEY;

if (in_array('--sans-sodium', $argv, true)) {
    verifier('sodium effectivement desactive', !function_exists('sodium_crypto_secretbox') && !function_exists('sodium_crypto_secretbox_open'));
    verifier('sans sodium : nouvelle cle refusee', !ApiKeyStore::save($key) && get_option($option) === false);
    update_option($option, $key);
    verifier('sans sodium : ancienne connexion conservee', Plugin::get_api_key() === $key && get_option($option) === $key);
    verifier('sans sodium : nouvelle connexion sans effet', !ConnectionTab::enregistrer_connexion($other, []) && get_option($option) === $key && get_option(Plugin::OPTION_STATUS) === false);
    update_option($option, 'pcbs1:valeur-fictive');
    verifier('sans sodium : jamais le chiffre comme bearer', Plugin::get_api_key() === null);
    finir();
}

if (!function_exists('sodium_crypto_secretbox')) {
    fwrite(STDERR, "Le banc F16 exige sodium pour verifier le chiffrement reel.\n");
    exit(1);
}

verifier('option absente : aucune cle', Plugin::get_api_key() === null);
verifier('nouvelle cle chiffree', ApiKeyStore::save($key));
$encrypted = get_option($option);
verifier('option versionnee, sans texte clair', str_starts_with($encrypted, 'pcbs1:') && !str_contains($encrypted, $key));
verifier('autoload desactive a la creation', $GLOBALS['autoload'][$option] === false);
verifier('lecture transparente', Plugin::get_api_key() === $key);
$writes = $GLOBALS['writes'];
verifier('lectures sans reecriture', Plugin::get_api_key() === $key && $GLOBALS['writes'] === $writes);
verifier('alias historique conserve', Plugin::OPTION_API_KEY_PLAINTEXT === $option);
verifier('meme cle : enregistrement reussi', ApiKeyStore::save($key));
verifier('nonce aleatoire a chaque ecriture', get_option($option) !== $encrypted);
$encrypted = get_option($option);
$payload = base64_decode(substr($encrypted, strlen('pcbs1:')), true);
$derived = hash_hkdf('sha256', $GLOBALS['salt'], SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'pratcom-connect-bridge/api-key/v1');
verifier('secretbox compatible avec le format annonce', sodium_crypto_secretbox_open(substr($payload, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($payload, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $derived) === $key);

// Valeur chiffree heritee/autoload oui : une nouvelle ecriture doit corriger.
$GLOBALS['autoload'][$option] = true;
verifier('meme cle : autoload corrige', ApiKeyStore::save($key) && $GLOBALS['autoload'][$option] === false);
verifier('remplacement : nouvelle cle lisible hors autoload', ApiKeyStore::save($other) && Plugin::get_api_key() === $other && $GLOBALS['autoload'][$option] === false);
update_option($option, $key, true);
verifier('migration : option initialement en clair et autoload oui', get_option($option) === $key && $GLOBALS['autoload'][$option] === true);
verifier('migration : premiere lecture transparente', Plugin::get_api_key() === $key);
verifier('migration : valeur chiffree et autoload non', get_option($option) !== $key && $GLOBALS['autoload'][$option] === false);
verifier('migration : lecture suivante stable', Plugin::get_api_key() === $key);

$encrypted = get_option($option);
$GLOBALS['salt'] = 'autre-sel-fictif';
verifier('rotation des sels : lecture fermee', Plugin::get_api_key() === null);
verifier('rotation des sels : chiffre preserve', get_option($option) === $encrypted);
$GLOBALS['salt'] = 'sel-fictif-du-banc-f16';
verifier('sels restaures : lecture retablie', Plugin::get_api_key() === $key);
$GLOBALS['salt_failure'] = true;
verifier('exception : nouvelle ecriture refusee', !ApiKeyStore::save($other) && get_option($option) === $encrypted);
ob_start();
$unreadable = Plugin::get_api_key();
$output = ob_get_clean();
verifier('exception : lecture fermee et silencieuse', $unreadable === null && $output === '');
$GLOBALS['salt_failure'] = false;

$tampered = base64_decode(substr($encrypted, 6), true);
$tampered[strlen($tampered) - 1] = chr(ord($tampered[strlen($tampered) - 1]) ^ 1);
foreach (['pcbs1:' . base64_encode($tampered), 'pcbs1:***', 'pcbs1:' . base64_encode('court'), 'pcbs2:inconnu', 'invalide', '', [], 123, false] as $value) {
    update_option($option, $value);
    verifier('valeur alteree ou mal formee : aucune cle', Plugin::get_api_key() === null);
    verifier('valeur illisible conservee sans reecriture', get_option($option) === $value);
}
update_option($option, $key, true);
$GLOBALS['write_failure'] = true;
verifier('panne DB : ancienne connexion toujours lisible', Plugin::get_api_key() === $key && get_option($option) === $key);
verifier('panne DB : remplacement refuse', !ApiKeyStore::save($other) && get_option($option) === $key);
verifier('panne DB : aucun statut connected premature', !ConnectionTab::enregistrer_connexion($other, ['workspace_id' => 'nouveau']) && get_option(Plugin::OPTION_STATUS) === false);
$GLOBALS['write_failure'] = false;
verifier('panne DB levee : migration retentee', Plugin::get_api_key() === $key && get_option($option) !== $key && $GLOBALS['autoload'][$option] === false);
$encrypted = get_option($option);
verifier('format invalide refuse sans ecraser la cle', !ApiKeyStore::save('invalide') && get_option($option) === $encrypted);
verifier('fin de ligne refusee sans ecraser la cle', !ApiKeyStore::save($key . "\n") && get_option($option) === $encrypted);

verifier('connexion : stockage reussi', ConnectionTab::enregistrer_connexion($key, ['workspace_id' => 'ws-banc', 'workspace_slug' => 'espace-banc']));
verifier('connexion : statut et espace preserves', Plugin::is_connected() && Plugin::get_workspace_id() === 'ws-banc');
verifier('connexion : cle chiffree hors autoload', get_option($option) !== $key && $GLOBALS['autoload'][$option] === false && Plugin::get_api_key() === $key);
verifier('connexion : seuls quatre caracteres conserves pour affichage', get_option(Plugin::OPTION_KEY_LAST_FOUR) === 'Z9b8' && get_option(Plugin::OPTION_KEY_PREFIX) === false);
$before = $GLOBALS['options'];
$cron = $GLOBALS['cron'];
$GLOBALS['write_failure'] = true;
verifier('remplacement impossible : connexion et cron intacts', !ConnectionTab::enregistrer_connexion($other, ['workspace_id' => 'autre']) && $GLOBALS['options'] === $before && $GLOBALS['cron'] === $cron);
$GLOBALS['write_failure'] = false;

// Le prefixe et les anciennes erreurs ne doivent pas reapparaitre en HTML.
update_option(Plugin::OPTION_KEY_PREFIX, 'prefixe-prive-fictif');
foreach (['connected', 'error', 'revoked', 'disconnected'] as $status) {
    update_option(Plugin::OPTION_STATUS, $status);
    update_option(Plugin::OPTION_LAST_ERROR, 'Erreur distante : ' . $key);
    $markup = html(static function (): void { (new ConnectionTab())->render(); });
    verifier('compte ' . $status . ' : cle et prefixe absents du HTML', !str_contains($markup, $key) && !str_contains($markup, 'prefixe-prive-fictif') && !str_contains($markup, str_repeat('a', 28)));
    if ($status !== 'disconnected') {
        verifier('compte ' . $status . ' : quatre derniers caracteres', str_contains($markup, '&hellip;Z9b8'));
    }
    $markup = html(static function (): void { (new Notices())->render(); });
    verifier('notice globale ' . $status . ' : ancienne erreur expurgee', !str_contains($markup, $key));
}
$markup = html(static function (): void { OrgManagePanel::render('Titre', 'Texte', 'chat', 'Ouvrir'); });
verifier('panneau org : quatre derniers caracteres seulement', str_contains($markup, '&hellip;Z9b8') && !str_contains($markup, $key) && !str_contains($markup, 'prefixe-prive-fictif'));
$_GET = ['pratcom_notice' => 'error', 'pratcom_msg' => $key];
$shell = (new ReflectionClass(AdminShell::class))->newInstanceWithoutConstructor();
$render = new ReflectionMethod(AdminShell::class, 'render_notices');
$render->setAccessible(true);
$markup = html(static function () use ($shell, $render): void { $render->invoke($shell); });
verifier('notice de retour : cle absente du HTML', !str_contains($markup, $key) && str_contains($markup, '***'));

$client = new ApiClient();
response(['ok' => false, 'error' => 'refus ' . $key, 'details' => [$other => ['echo' => $key]]], 403);
$result = $client->handshake($key, 'site.exemple');
verifier('handshake sortant : cle lisible reservee a la requete', json_decode($GLOBALS['request']['body'], true)['api_key'] === $key);
verifier('handshake en erreur : reponse expurgee en profondeur', sans_cle($result, $key) && sans_cle($result, $other));
response(['forms' => [['name' => $key]], 'api_key' => $key]);
$result = $client->get_forms($key);
verifier('bearer sortant conserve', $GLOBALS['request']['headers']['Authorization'] === 'Bearer ' . $key);
verifier('succes distant : aucune cle renvoyee aux appelants', sans_cle($result, $key));
$GLOBALS['response'] = new WP_Error('reseau', 'Erreur de transport : ' . $key);
verifier('erreur de transport expurgee', sans_cle($client->get_forms($key), $key));
update_option(Plugin::OPTION_STATUS, 'connected');
response(['error' => 'refus ' . $key], 403);
$result = (new HealthCheck())->run();
verifier('cron : erreur retournee et persistee sans cle', sans_cle($result, $key) && !str_contains(get_option(Plugin::OPTION_LAST_ERROR), $key));
response(['ok' => true, 'workspace_id' => 'ws-banc']);
verifier('cron : handshake avec cle dechiffree', (new HealthCheck())->run()['ok'] === true && json_decode($GLOBALS['request']['body'], true)['api_key'] === $key);

$controller = new PagesController();
verifier('REST : authentification avec cle dechiffree', $controller->authorize(new F16Request($key)) === true);
$denied = $controller->authorize(new F16Request($other));
verifier('REST : mauvais bearer refuse sans echo', $denied instanceof WP_Error && $denied->data['status'] === 401 && sans_cle($denied, $key) && sans_cle($denied, $other));
$rest = $controller->handle(new F16Request($key));
verifier('REST : reponse sans cle ni option privee', $rest->status === 200 && sans_cle($rest->data, $key) && !array_key_exists('api_key', $rest->data));
update_option($option, 'pcbs1:invalide');
verifier('REST : chiffre illisible refuse', $controller->authorize(new F16Request($key)) instanceof WP_Error);
unset($GLOBALS['request']);
$result = (new HealthCheck())->run();
verifier('cron : chiffre illisible jamais transmis', !isset($GLOBALS['request']) && $result['error'] === 'api_key_unreadable');

// Constat de relecture (10/12) : option presente mais indechiffrable apres
// rotation des sels ou copie de base. Le site ne doit plus se dire connecte.
ApiKeyStore::save($key);
update_option(Plugin::OPTION_STATUS, 'connected');
update_option(Plugin::OPTION_WORKSPACE_ID, 'ws-banc');
delete_option(Plugin::OPTION_LAST_ERROR);
verifier('cle lisible : pas illisible', !ApiKeyStore::unreadable() && !HealthCheck::signaler_cle_illisible() && Plugin::is_connected());
$GLOBALS['salt'] = 'sel-tourne-fictif';
verifier('sels tournes : cle illisible detectee', ApiKeyStore::unreadable());
unset($GLOBALS['request']);
$result = (new HealthCheck())->run();
verifier('sels tournes : cron en erreur, aucune requete', $result === ['ok' => false, 'status' => 'error', 'error' => 'api_key_unreadable'] && !isset($GLOBALS['request']));
verifier('sels tournes : statut error, plus connecte', get_option(Plugin::OPTION_STATUS) === 'error' && !Plugin::is_connected());
verifier('sels tournes : message demande une nouvelle saisie', get_option(Plugin::OPTION_LAST_ERROR) === HealthCheck::ERREUR_CLE_ILLISIBLE && str_contains(HealthCheck::ERREUR_CLE_ILLISIBLE, 'Saisir de nouveau la cle'));
$writes = $GLOBALS['writes'];
verifier('sels tournes : signalement repete sans ecriture', HealthCheck::signaler_cle_illisible() && $GLOBALS['writes'] === $writes);
$markup = html(static function (): void { (new ConnectionTab())->render(); });
verifier('compte : plus de Connexion active, formulaire et message', !str_contains($markup, 'Connexion active') && str_contains($markup, 'pratcom_api_key') && str_contains($markup, esc_html(HealthCheck::ERREUR_CLE_ILLISIBLE)));
$markup = html(static function (): void { (new Notices())->render(); });
verifier('notice globale : erreur de cle illisible', str_contains($markup, esc_html(HealthCheck::ERREUR_CLE_ILLISIBLE)));
verifier('sels tournes : chiffre conserve', str_starts_with((string) get_option($option), 'pcbs1:'));
$GLOBALS['salt'] = 'sel-fictif-du-banc-f16';
response(['ok' => true, 'workspace_id' => 'ws-banc']);
verifier('sels restaures : le cron retablit la connexion', (new HealthCheck())->run()['ok'] === true && Plugin::is_connected() && get_option(Plugin::OPTION_LAST_ERROR) === false);
update_option(Plugin::OPTION_STATUS, 'connected');
$GLOBALS['salt'] = 'sel-tourne-fictif';
verifier('nouvelle saisie apres rotation : connexion retablie', ConnectionTab::enregistrer_connexion($key, ['workspace_id' => 'ws-banc']) && Plugin::is_connected() && Plugin::get_api_key() === $key && !ApiKeyStore::unreadable());
$GLOBALS['salt'] = 'sel-fictif-du-banc-f16';
delete_option($option);
verifier('option absente : rien a signaler', !ApiKeyStore::unreadable() && !HealthCheck::signaler_cle_illisible());
ApiKeyStore::save($key);

// Mineur de relecture : aucune lecture de l'option chiffree (hors autoload)
// au chargement d'une page publique ; l'ancienne valeur en clair, chargee
// automatiquement, est encore migree des le premier chargement.
$GLOBALS['lectures_cle'] = 0;
ApiKeyStore::migrate_autoloaded();
verifier('chargement : cle chiffree ni relue ni dechiffree', $GLOBALS['lectures_cle'] === 0);
update_option($option, $key, true);
ApiKeyStore::migrate_autoloaded();
verifier('chargement : cle en clair autoload migree', str_starts_with((string) get_option($option), 'pcbs1:') && $GLOBALS['autoload'][$option] === false && Plugin::get_api_key() === $key);
$GLOBALS['lectures_cle'] = 0;
ApiKeyStore::migrate_autoloaded();
verifier('chargement suivant : plus aucune lecture', $GLOBALS['lectures_cle'] === 0);
ConnectionTab::purger_connexion();
verifier('deconnexion : cle et indices supprimes', get_option($option) === false && get_option(Plugin::OPTION_KEY_PREFIX) === false && get_option(Plugin::OPTION_KEY_LAST_FOUR) === false && Plugin::get_api_key() === null);
ApiKeyStore::save($key);
$GLOBALS['wpdb'] = new F16Wpdb();
Plugin::on_uninstall();
verifier('desinstallation : option chiffree supprimee', get_option($option) === false && Plugin::get_api_key() === null);

// Un processus distinct verifie l'absence de sodium, sans moteur factice.
$process = proc_open(
    [PHP_BINARY, '-d', 'disable_functions=sodium_crypto_secretbox,sodium_crypto_secretbox_open', __FILE__, '--sans-sodium'],
    [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR],
    $pipes
);
if (is_resource($process)) {
    fclose($pipes[0]);
    verifier('sous-banc sans sodium', proc_close($process) === 0);
} else {
    verifier('sous-banc sans sodium demarre', false);
}
finir();
