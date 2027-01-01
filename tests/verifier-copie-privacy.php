<?php
/**
 * Banc CLI de la banniere gratuite (E-70, E-71), sans WordPress ni reseau.
 *
 *   php tests/verifier-copie-privacy.php [--src=/autre/src] [--js=/autre/privacy.js]
 *
 * Echoue si :
 *   - assets/js/privacy.js a ete modifie a la main : son corps ne correspond
 *     plus a l'empreinte de son en-tete, ou l'en-tete ne nomme plus son commit ;
 *   - la liste de base du PHP n'est plus celle de privacy.js ;
 *   - cocher un preset, n'importe lequel, retire un traceur de la liste ;
 *   - le registre local refuse une action que privacy.js envoie ;
 *   - un oui donne sous le texte simple vaudrait pour les statistiques de Connect.
 *
 * Le retard sur connect-chat se lit avec tests/outils/copier-privacy.mjs
 * --verifier, qui demande un clone de ce depot. Le retrait lui-meme est joue
 * dans un vrai navigateur par verifier-banniere-navigateur.php.
 */

use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\Privacy\FreeBanner;
use Pratcom\Connect\Bridge\Privacy\Presets;

$options = getopt('', ['src:', 'js:']);
if (isset($options['src'])) {
    $GLOBALS['banc_src'] = rtrim((string) $options['src'], '/\\');
}
require __DIR__ . '/outils/doublures-banniere.php';

$echecs = 0;
$ok = 0;
function verifier(string $nom, bool $condition, string $detail = ''): void
{
    global $echecs, $ok;
    $condition ? $ok++ : $echecs++;
    if (!$condition) {
        echo "ECHEC $nom" . ($detail !== '' ? " ($detail)" : '') . "\n";
    }
}

// ─── 1. L'empreinte ─────────────────────────────────────────────────────────
$js = str_replace("\r\n", "\n", (string) file_get_contents($options['js'] ?? dirname(__DIR__) . '/assets/js/privacy.js'));
[$entete, $corps] = explode(" */\n", $js, 2) + ['', ''];
verifier('en-tete : commit de connect-chat', preg_match('/^ \* commit-source: [0-9a-f]{40}$/m', $entete) === 1);
verifier('en-tete : empreinte de la source', preg_match('/^ \* sha256-source: [0-9a-f]{64}$/m', $entete) === 1);
verifier(
    'corps intact depuis la copie',
    preg_match('/^ \* sha256-corps: ([0-9a-f]{64})$/m', $entete, $m) === 1 && $m[1] === hash('sha256', $corps),
    'privacy.js ne se modifie pas ici : corriger connect-chat, puis tests/outils/copier-privacy.mjs'
);
verifier('depot public : aucun commentaire de la source', !preg_match('#^\s*(//|/\*)#m', $corps));

// ─── 2. La liste de base, en PHP et en JavaScript ───────────────────────────
preg_match('/\n  var TRACKERS = \[\n(.*?)\n  \];/s', $corps, $m);
preg_match_all("/\\{ id: '([^']+)', category: '([^']+)', patterns: \\[([^\\]]+)\\] \\}/", $m[1] ?? '', $lignes, PREG_SET_ORDER);
$base = [];
foreach ($lignes as $l) {
    preg_match_all("/'([^']+)'/", $l[3], $motifs);
    $base[$l[1]] = ['category' => $l[2], 'scriptPatterns' => $motifs[1]];
}
verifier('liste de base lue', count($base) >= 8 && count($base) === substr_count($m[1] ?? '', 'id:'));
$sans_choix = banniere_pour([])['config']['trackers'];
$php = [];
foreach ($sans_choix as $t) {
    $php[$t['id']] = ['category' => $t['category'], 'scriptPatterns' => $t['scriptPatterns']];
}
verifier('aucun preset coche : la liste de base de privacy.js, exactement', $php === $base);

// ─── 3. E-71 : on complete, on ne remplace jamais ───────────────────────────
/** Categorie que privacy.js donnerait a cette adresse (premier motif trouve). */
function categorie(array $trackers, string $adresse): ?string
{
    foreach ($trackers as $t) {
        foreach ($t['scriptPatterns'] as $motif) {
            if (str_contains($adresse, $motif)) {
                return $t['category'];
            }
        }
    }
    return null;
}
$tous = array_column(Presets::all(), 'id');
$selections = array_merge(array_map(static fn($id) => [$id], $tous), [$tous, ['inconnu']]);
foreach ($selections as $selection) {
    $nom = count($selection) === 1 ? $selection[0] : 'tous';
    $trackers = banniere_pour($selection)['config']['trackers'];
    verifier("$nom : ids uniques", count(array_unique(array_column($trackers, 'id'))) === count($trackers));
    verifier("$nom : liste, pas objet", array_is_list($trackers));
    foreach ($base as $id => $t) {
        foreach ($t['scriptPatterns'] as $motif) {
            verifier("$nom : $id reste bloque", categorie($trackers, "https://$motif") === $t['category'], $motif);
        }
    }
}
foreach (Presets::all() as $p) {
    $trackers = banniere_pour([$p['id']])['config']['trackers'];
    foreach ($p['blocking']['scriptPatterns'] ?? [] as $motif) {
        $vue = categorie($trackers, "https://$motif");
        verifier("{$p['id']} : ses propres adresses", $vue === ($p['blockedByDefault'] ? $p['category'] : null), $motif);
    }
    // Un retrait ne doit pas effacer un temoin necessaire.
    $a_effacer = array_merge(...array_column($trackers, 'temoins'));
    verifier("{$p['id']} : aucun temoin necessaire a effacer", $p['blockedByDefault'] || $a_effacer === []);
}
$temoins = array_merge(...array_column(banniere_pour(['jetpack-stats'])['config']['trackers'], 'temoins'));
verifier('temoins du preset transmis', $temoins === ['tk_ai', 'tk_qs']);

// ─── 4. E-70 : la preuve du retrait ─────────────────────────────────────────
preg_match_all("/applyChoice\\('([a-z_]+)'/", $corps, $m);
preg_match_all("/action: retires\\.length \\? '([a-z_]+)'/", $corps, $r);
$envoyees = array_unique(array_merge($m[1], $r[1]));
verifier('actions de privacy.js lues', count($envoyees) === 4 && in_array('withdraw', $envoyees, true));
$registre = (string) file_get_contents($GLOBALS['banc_src'] . '/Privacy/LocalRegistry.php');
preg_match('/in_array\(\$action, \[([^\]]+)\], true\)/', $registre, $m);
foreach ($envoyees as $action) {
    verifier("registre local : $action accepte", str_contains($m[1] ?? '', "'$action'"));
}

verifier('privacy.js charge sans defer ni async', $GLOBALS['banc_strategie'] === '');

// ─── 5. Ce que couvre un oui, et la langue ──────────────────────────────────
$libre = banniere_pour([]);
$connecte = banniere_pour([], connecte: true);
$langues = array_keys($libre['config']['texts']);
verifier('site libre : texte simple dans chaque langue', $langues === \Pratcom\Connect\Bridge\Langues::DICTIONNAIRES);
verifier('site libre : le oui ne couvre pas les statistiques de Connect', ($libre['revisionStatistiques'] ?? null) === 1);
verifier('site connecte : texte entier de privacy.js', $connecte['config']['texts'] === [] && !isset($connecte['revisionStatistiques']));
$GLOBALS['banc_options'] = [];
$GLOBALS['banc_locale'] = 'es_ES';
$es = banniere_pour([])['config']['settings'];
verifier('espagnol non attribue : defaut et liste FR/EN', $es['defaultLang'] === 'fr' && $es['langues'] === ['fr', 'en']);
$GLOBALS['banc_langues'] = ['langues' => ['fr', 'en', 'es'], 'defaut' => 'fr'];
$es = banniere_pour([])['config']['settings'];
verifier('espagnol attribue : servi', $es['defaultLang'] === 'es' && $es['langues'] === ['fr', 'en', 'es']);

echo "Copie de privacy.js : $ok verifications OK, $echecs echec(s).\n";
exit($echecs === 0 ? 0 : 1);
