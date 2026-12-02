<?php
/**
 * Dictionnaires espagnols prepares, jamais actives. Sans WordPress ni reseau.
 *   php tests/verifier-langues-es.php
 * Les empreintes FR/EN sont figees depuis les sources precedant cette mission.
 * La CI execute automatiquement ce banc avec tous les tests/*.php.
 */

use Pratcom\Connect\Bridge\Jobs\Vocabulaire;
use Pratcom\Connect\Bridge\Langues;
use Pratcom\Connect\Bridge\Privacy\CookieScan;
use Pratcom\Connect\Bridge\Privacy\CustomContent;
use Pratcom\Connect\Bridge\Privacy\Presets;

$racine = dirname(__DIR__);
require $racine . '/src/Langues.php';
require $racine . '/src/Jobs/Vocabulaire.php';
require $racine . '/src/Privacy/CookieScan.php';
require $racine . '/src/Privacy/CustomContent.php';
require $racine . '/src/Privacy/Presets.php';

$GLOBALS['options'] = [];
function get_option($cle, $defaut = false) { return $GLOBALS['options'][$cle] ?? $defaut; }
function update_option($cle, $valeur) { $GLOBALS['options'][$cle] = $valeur; }
function get_bloginfo($cle) { return 'Site exemple'; }
function apply_filters($nom, $valeur, ...$args) { return $valeur; }
function add_action(...$args) {}
function current_user_can($capacite) { return true; }
function check_ajax_referer(...$args) {}
function wp_unslash($v) { return $v; }
function sanitize_text_field($v) { return trim(strip_tags($v)); }
function sanitize_textarea_field($v) { return trim(strip_tags($v)); }
function wp_send_json_success($v) { throw new RuntimeException('succes'); }
function wp_send_json_error(...$args) { throw new RuntimeException('echec AJAX'); }
function wp_rand() { return 42; }
function wp_timezone() { return new DateTimeZone('UTC'); }
function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

$echecs = [];
$ok = 0;
function verifier(string $nom, bool $condition): void
{
    global $echecs, $ok;
    if ($condition) {
        $ok++;
    } else {
        $echecs[] = $nom;
        echo "ECHEC $nom\n";
    }
}

/** Lecteur des catalogues singuliers du Bridge, continuations comprises. */
function lire_po(string $chemin): array
{
    $messages = [];
    $entree = [];
    $champ = '';
    foreach (preg_split('/\R/', (string) file_get_contents($chemin)) as $ligne) {
        if (trim($ligne) === '') {
            if (isset($entree['msgid'])) {
                verifier("$chemin msgid unique", !array_key_exists($entree['msgid'], $messages));
                $messages[$entree['msgid']] = $entree['msgstr'] ?? '';
            }
            $entree = [];
            $champ = '';
        } elseif (preg_match('/^(msgid|msgstr) (".*")$/', $ligne, $m)) {
            $champ = $m[1];
            $entree[$champ] = json_decode($m[2], true, 512, JSON_THROW_ON_ERROR);
        } elseif (str_starts_with($ligne, '"') && $champ !== '') {
            $entree[$champ] .= json_decode($ligne, true, 512, JSON_THROW_ON_ERROR);
        } elseif (!str_starts_with($ligne, '#')) {
            throw new RuntimeException("Format gettext non couvert : $chemin");
        }
    }
    if (isset($entree['msgid'])) {
        verifier("$chemin dernier msgid unique", !array_key_exists($entree['msgid'], $messages));
        $messages[$entree['msgid']] = $entree['msgstr'] ?? '';
    }
    return $messages;
}

function marqueurs(string $texte): array
{
    preg_match_all('/%(?:\d+\$)?[sdif]|\{[a-zA-Z_][a-zA-Z0-9_]*\}|<\/?[^>]+>|\[pratcom_[^\]]+\]/u', $texte, $m);
    sort($m[0]);
    return $m[0];
}

function sans_es($valeur)
{
    if (!is_array($valeur)) {
        return $valeur;
    }
    unset($valeur['es']);
    return array_map('sans_es', $valeur);
}

function empreinte($valeur): string
{
    return hash('sha256', json_encode($valeur, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
}

/** Chaque feuille FR/EN doit couvrir tous les dictionnaires declares. */
function dictionnaires(array $table, string $chemin): int
{
    $nombre = 0;
    if (isset($table['fr'], $table['en'])) {
        verifier("$chemin langues completes", array_keys($table) === Langues::DICTIONNAIRES);
        foreach (Langues::DICTIONNAIRES as $langue) {
            $valeur = $table[$langue] ?? null;
            if (is_array($table['fr'])) {
                verifier("$chemin $langue mois complets", is_array($valeur) && count($valeur) === 12 && count(array_filter($valeur, 'is_string')) === 12 && !in_array('', $valeur, true));
            } else {
                verifier("$chemin $langue texte non vide", is_string($valeur) && trim($valeur) !== '');
                verifier("$chemin $langue marqueurs", is_string($valeur) && marqueurs($valeur) === marqueurs($table['fr']));
            }
        }
        return 1;
    }
    foreach ($table as $cle => $valeur) {
        if (is_array($valeur)) {
            $nombre += dictionnaires($valeur, "$chemin/$cle");
        }
    }
    return $nombre;
}

verifier('langues actives inchangees', Langues::PRISES_EN_CHARGE === ['fr', 'en']);
verifier('dictionnaire espagnol declare', in_array('es', Langues::DICTIONNAIRES, true));
foreach (['es', 'es_ES', 'es_MX', 'ES', 'es-MX'] as $langue) {
    verifier("$langue reste inactif", Langues::normaliser($langue) === Langues::PAR_DEFAUT);
    verifier("$langue attribut refuse", Langues::normaliser($langue, code_exact: true, repli: '') === '');
}

$pot = lire_po($racine . '/languages/pratcom-connect.pot');
unset($pot['']);
verifier('POT non vide', count($pot) > 0);
foreach (['es_ES', 'es_MX'] as $locale) {
    $po = $racine . '/languages/pratcom-connect-' . $locale . '.po';
    $catalogue = lire_po($po);
    $entete = $catalogue[''] ?? '';
    unset($catalogue['']);
    verifier("$locale entete", str_contains($entete, "Language: $locale\n"));
    verifier("$locale pluriels", str_contains($entete, 'nplurals=2; plural=(n != 1);'));
    verifier("$locale aucun fuzzy", !preg_match('/^#,.*\bfuzzy\b/m', file_get_contents($po)));
    verifier("$locale toutes les cles du POT", array_keys($catalogue) === array_keys($pot));
    foreach ($pot as $msgid => $_) {
        $traduction = $catalogue[$msgid] ?? '';
        verifier("$locale traduction $msgid", trim($traduction) !== '');
        verifier("$locale marqueurs $msgid", marqueurs($msgid) === marqueurs($traduction));
    }
    $php = require $racine . '/languages/pratcom-connect-' . $locale . '.l10n.php';
    verifier("$locale domaine", ($php['domain'] ?? '') === 'pratcom-connect');
    verifier("$locale PHP langue", ($php['language'] ?? '') === $locale);
    verifier("$locale PHP pluriels", ($php['plural-forms'] ?? '') === 'nplurals=2; plural=(n != 1);');
    verifier("$locale PHP identique au PO", ($php['messages'] ?? null) === $catalogue);
    echo "$locale : " . count($catalogue) . " messages traduits (PO et PHP).\n";
}

$figees = json_decode(file_get_contents(__DIR__ . '/fixtures/langues-fr-en.json'), true, 512, JSON_THROW_ON_ERROR);
$jobs = new ReflectionClass(Vocabulaire::class);
$tables = [];
foreach (['LIBELLES', 'TEXTES', 'MOIS'] as $nom) {
    $tables[$nom] = $jobs->getConstant($nom);
}
$tables['FIRST_PARTY'] = (new ReflectionClass(CookieScan::class))->getConstant('FIRST_PARTY');
$tables['presets'] = Presets::data();
foreach ($tables as $nom => $table) {
    $nombre = dictionnaires($table, $nom);
    verifier("$nom dictionnaires exerces", $nombre > 0);
    verifier("$nom FR/EN identiques avant et apres", empreinte(sans_es($table)) === $figees[$nom]);
    echo "$nom : $nombre tables par langue (" . implode(', ', Langues::DICTIONNAIRES) . ").\n";
}

// Les vrais points d'entree sont compares a leurs sorties historiques figees.
$GLOBALS['options'][Presets::OPTION_SELECTED] = array_column(Presets::all(), 'id');
foreach (Langues::PRISES_EN_CHARGE as $langue) {
    $sorties = [];
    foreach ($tables['LIBELLES'] as $champ => $valeurs) {
        foreach ($valeurs as $cle => $_) {
            $sorties[$champ . '.' . $cle] = Vocabulaire::libelle($champ, $cle, $langue);
        }
    }
    foreach ($tables['TEXTES'] as $cle => $_) {
        $sorties[$cle] = Vocabulaire::texte($cle, $langue);
    }
    verifier("$langue sorties Emplois identiques", empreinte($sorties) === $figees['sorties_jobs_' . $langue]);
    $rows = [];
    foreach ($tables['FIRST_PARTY'] as $nom => $_) {
        $rows[] = CookieScan::first_party_row($nom, $langue);
    }
    verifier("$langue sorties first-party identiques", empreinte($rows) === $figees['sorties_first_party_' . $langue]);
    verifier("$langue sorties presets identiques", empreinte(Presets::cookie_rows($langue)) === $figees['sorties_presets_' . $langue]);
}
verifier('es Emplois garde le repli FR', Vocabulaire::texte('postuler', 'es') === Vocabulaire::texte('postuler', 'fr'));
// Les donnees preparees sont lues quand le rendu demande es ; l'activation
// se decide a l'entree (PolicyLanguage::resolve), jamais par repli FR ici.
verifier('es cookies lit le dictionnaire espagnol', CookieScan::first_party_row('pratcom_consent', 'es')['purpose'] === 'Almacena su elección de consentimiento de cookies');
verifier('es presets lit le dictionnaire espagnol', Presets::cookie_rows('es') !== Presets::cookie_rows('fr') && array_column(Presets::cookie_rows('es'), 'name') === array_column(Presets::cookie_rows('fr'), 'name'));
verifier('date FR historique', Vocabulaire::date('2026-11-01T12:00:00Z', 'fr') === '1er novembre 2026');
verifier('date EN historique', Vocabulaire::date('2026-11-01T12:00:00Z', 'en') === 'November 1, 2026');

// CustomContent contient des saisies utilisateur, jamais une traduction inventee.
$GLOBALS['options'][CustomContent::OPTION_ENABLED] = '1';
$GLOBALS['options'][CustomContent::OPTION_BLOCKS] = [[
    'id' => 'test',
    'subtitle' => ['fr' => 'Titre FR', 'en' => 'Title EN', 'es' => 'Título ES'],
    'content' => ['fr' => "Texte FR\n<test>", 'en' => "Text EN\n<test>", 'es' => 'Texto ES'],
]];
$attendus = [
    'fr' => '<section class="pratcom-policy-extra"><h2>Titre FR</h2><p>Texte FR<br />' . "\n" . '&lt;test&gt;</p></section>',
    'en' => '<section class="pratcom-policy-extra"><h2>Title EN</h2><p>Text EN<br />' . "\n" . '&lt;test&gt;</p></section>',
];
foreach (Langues::PRISES_EN_CHARGE as $langue) {
    verifier("$langue rendu personnalise identique", CustomContent::render_section($langue) === $attendus[$langue]);
}
verifier('contenu es lu sans francais', CustomContent::render_section('es') === '<section class="pratcom-policy-extra"><h2>Título ES</h2><p>Texto ES</p></section>');
foreach (['subtitle', 'content'] as $champ) {
    verifier("$champ structure complete", array_keys(CustomContent::blocks()[0][$champ]) === Langues::DICTIONNAIRES);
}
// Un enregistrement FR/EN ne doit pas effacer le contenu prepare inactif.
$_POST = ['id' => 'test', 'subtitle_fr' => 'Titre FR', 'subtitle_en' => 'Title EN', 'content_fr' => 'Texte FR', 'content_en' => 'Text EN', 'content_es' => 'Ignore'];
try {
    (new CustomContent())->handle_save();
    verifier('reponse AJAX attendue', false);
} catch (RuntimeException $e) {
    verifier('sauvegarde AJAX', $e->getMessage() === 'succes');
}
verifier('sous-titre es conserve', CustomContent::blocks()[0]['subtitle']['es'] === 'Título ES');
verifier('contenu es conserve', CustomContent::blocks()[0]['content']['es'] === 'Texto ES');
unset($GLOBALS['options'][CustomContent::OPTION_BLOCKS][0]['subtitle']['es'], $GLOBALS['options'][CustomContent::OPTION_BLOCKS][0]['content']['es']);
verifier('sous-titre es vide sur ancien bloc', CustomContent::blocks()[0]['subtitle']['es'] === '');
verifier('contenu es vide sur ancien bloc', CustomContent::blocks()[0]['content']['es'] === '');

// Le JS embarque ne contient que des objets de chaines, lisibles sans moteur JS.
function objet_js(string $objet): array
{
    $json = preg_replace_callback("/'(?:[^'\\\\]|\\\\.)*'/s", static function ($m) {
        return json_encode(str_replace(["\\'", '\\\\'], ["'", '\\'], substr($m[0], 1, -1)), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }, $objet);
    $json = preg_replace('/([{,])\s*([a-zA-Z][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $json);
    return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
}
function feuilles(array $objet, string $prefixe = ''): array
{
    $out = [];
    foreach ($objet as $cle => $valeur) {
        if (is_array($valeur)) {
            $out += feuilles($valeur, $prefixe . $cle . '/');
        } else {
            $out[$prefixe . $cle] = $valeur;
        }
    }
    return $out;
}
$js = file_get_contents($racine . '/assets/js/privacy.js');
preg_match('/var DEFAULT_TEXTS = (\{.*?\n  \});/s', $js, $m);
$initiaux = objet_js($m[1]);
preg_match('/DEFAULT_TEXTS\.es = (\{.*?\n  \});/s', $js, $m);
$espagnol = feuilles(objet_js($m[1]));
$francais = feuilles($initiaux['fr']);
verifier('JS memes cles es et fr', array_keys($espagnol) === array_keys($francais));
verifier('JS memes cles en et fr', array_keys(feuilles($initiaux['en'])) === array_keys($francais));
foreach ($francais as $cle => $texte) {
    verifier("JS $cle es non vide sauf footer", isset($espagnol[$cle]) && ($cle === 'footer' || trim($espagnol[$cle]) !== ''));
    verifier("JS $cle marqueurs", marqueurs($espagnol[$cle] ?? '') === marqueurs($texte));
}
$sans_ajout = preg_replace('/  \/\/ Traduction independante du chat[^\n]*\n  DEFAULT_TEXTS\.es = \{.*?\n  \};\n\n/s', '', $js, 1, $remplacements);
verifier('JS un seul ajout dormant', $remplacements === 1);
verifier('JS FR/EN et selecteur identiques avant/apres', hash('sha256', $sans_ajout) === $figees['privacy_js']);
echo 'privacy.js : ' . count($espagnol) . " cles par langue, es inactif.\n";

echo "Langues ES : $ok verifications OK, " . count($echecs) . " echec(s).\n";
exit($echecs === [] ? 0 : 1);
