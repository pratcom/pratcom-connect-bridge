<?php
/**
 * Point d'entree pour la boucle CI tests/*.php, sans reseau ni WordPress.
 * Node est requis pour executer le selecteur JavaScript reel de la banniere.
 *   php tests/verifier-banniere-langues.php
 */
$processus = proc_open(
    ['node', __DIR__ . '/verifier-banniere-langues.js'],
    [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR],
    $tuyaux
);
if (!is_resource($processus)) {
    fwrite(STDERR, "Impossible de lancer Node pour le banc de la banniere.\n");
    exit(1);
}
fclose($tuyaux[0]);
exit(proc_close($processus));
