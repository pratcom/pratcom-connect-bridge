<?php
/**
 * Banc de la banniere gratuite dans un VRAI Chrome (E-70, E-71) : ce que seul un
 * navigateur decide, quel temoin s'efface et ce qu'un rechargement arrete.
 *
 *   php tests/verifier-banniere-navigateur.php [--src=/autre/src] [--js=/autre/privacy.js] [--scenario=mot]
 *
 * La configuration de chaque page, et la facon dont elle charge privacy.js,
 * viennent de la vraie classe FreeBanner. Aucun reseau. Sans Chrome : code 2 (saute) en local, echec sur GitHub.
 */
$options = getopt('', ['src:', 'js:', 'scenario:']);
if (isset($options['src'])) {
    $GLOBALS['banc_src'] = rtrim((string) $options['src'], '/\\');
}
require __DIR__ . '/outils/doublures-banniere.php';

$pages = [
    'aucun'    => banniere_pour([], consent_mode: true),
    'meta'     => banniere_pour(['meta-pixel']),
    'jetpack'  => banniere_pour(['jetpack-stats']),
    'connecte' => banniere_pour([], connecte: true),
];
$donnees = json_encode([
    'js'        => $options['js'] ?? dirname(__DIR__) . '/assets/js/privacy.js',
    'scenario'  => $options['scenario'] ?? '',
    'strategie' => $GLOBALS['banc_strategie'],
    'pages'     => $pages,
], JSON_THROW_ON_ERROR);
$processus = proc_open(['node', __DIR__ . '/outils/banniere-navigateur.mjs'], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $tuyaux);
if (!is_resource($processus)) {
    fwrite(STDERR, "Impossible de lancer Node.\n");
    exit(1);
}
fwrite($tuyaux[0], $donnees);
fclose($tuyaux[0]);
exit(proc_close($processus));
