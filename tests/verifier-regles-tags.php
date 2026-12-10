<?php
/**
 * Banc hors reseau E-43 : valide les corps proposes, pas les reglages GitHub.
 * Usage : php tests/verifier-regles-tags.php
 * La CI existante execute automatiquement tests/*.php.
 */

$total = 0;
$echecs = 0;
function verifier(string $libelle, bool $ok): void
{
    global $total, $echecs;
    $total++;
    $echecs += $ok ? 0 : 1;
    echo ($ok ? 'OK ' : 'ECHEC ') . $libelle . "\n";
}

$doc = (string) file_get_contents(dirname(__DIR__) . '/docs/regles-tags-v.md');
preg_match_all('/^```json\R(.*?)^```/ms', $doc, $blocs);
verifier('deux corps JSON pour deux requetes POST', count($blocs[1]) === 2);
// Depot public : aucun outil interne ni chemin prive dans la proposition. Le
// role public (responsable des versions) remplace tout nom de personne.
foreach (['/vigie/i', '/geste_tag_/i', '/_portfolio/i', '/dropbox/i', '/[A-Z]:\\\\/'] as $motif) {
    verifier("doc publique : aucune mention privee $motif", preg_match($motif, $doc) === 0);
}
verifier('doc publique : role du responsable des versions', str_contains($doc, 'responsable des versions'));
$corps = [];
foreach ($blocs[1] as $bloc) {
    try {
        $corps[] = json_decode($bloc, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        verifier('JSON valide : ' . $e->getMessage(), false);
    }
}
if (count($corps) !== 2 || !is_array($corps[0]) || !is_array($corps[1])) {
    exit(1);
}
foreach ($corps as $i => $regle) {
    verifier("corps $i : cible tag, actif", ($regle['target'] ?? null) === 'tag'
        && ($regle['enforcement'] ?? null) === 'active');
    verifier("corps $i : motif v* complet sans exclusion", ($regle['conditions'] ?? null) === [
        'ref_name' => ['include' => ['refs/tags/v*'], 'exclude' => []],
    ]);
}
verifier('immuabilite sans exception, meme Admin', ($corps[0]['bypass_actors'] ?? null) === []);
verifier('immuabilite : tout deplacement et toute suppression interdits', ($corps[0]['rules'] ?? null) === [
    ['type' => 'update'], ['type' => 'deletion'],
]);
verifier('creation seulement dans le second ruleset', ($corps[1]['rules'] ?? null) === [['type' => 'creation']]);
verifier('seul le role Admin (5) contourne la creation', ($corps[1]['bypass_actors'] ?? null) === [
    ['actor_id' => 5, 'actor_type' => 'RepositoryRole', 'bypass_mode' => 'always'],
]);

/**
 * Modele limite aux trois types de regles et au role proposes ci-dessus.
 * Aucune requete GitHub, aucun push, aucune preuve d'autorisation distante.
 */
function autorise(array $corps, string $ref, string $operation, ?int $role): bool
{
    foreach ($corps as $regle) {
        if ($regle['target'] !== 'tag' || $regle['enforcement'] !== 'active'
            || !fnmatch($regle['conditions']['ref_name']['include'][0], $ref, FNM_PATHNAME)) {
            continue;
        }
        $bypass = false;
        foreach ($regle['bypass_actors'] as $acteur) {
            $bypass = $bypass || ($acteur['actor_type'] === 'RepositoryRole'
                && $acteur['actor_id'] === $role && $acteur['bypass_mode'] === 'always');
        }
        if (!$bypass && in_array($operation, array_column($regle['rules'], 'type'), true)) {
            return false;
        }
    }
    return true;
}

foreach (['v2.3.0', 'v2.2.2', 'v2.3.1', 'v.2.0.3'] as $tag) {
    foreach (['Admin' => 5, 'Role hors Admin (4)' => 4, 'Role hors Admin (2)' => 2, 'Actions sans exception' => null] as $nom => $role) {
        verifier("$nom : creation $tag " . ($role === 5 ? 'permise' : 'refusee'),
            autorise($corps, 'refs/tags/' . $tag, 'creation', $role) === ($role === 5));
        foreach (['update', 'deletion'] as $operation) {
            verifier("$nom : $operation $tag refuse", !autorise($corps, 'refs/tags/' . $tag, $operation, $role));
        }
    }
}
foreach (['refs/heads/main', 'refs/tags/test', 'refs/tags/v2.3.0/test'] as $ref) {
    foreach (['creation', 'update', 'deletion'] as $operation) {
        verifier("hors portee : $operation $ref", autorise($corps, $ref, $operation, 3));
    }
}

// Temoin du piege : une exception dans un ruleset unique permet les trois operations.
$unique = $corps[1];
$unique['rules'] = array_merge($corps[0]['rules'], $corps[1]['rules']);
foreach (['update', 'deletion'] as $operation) {
    verifier("temoin : Admin contournerait $operation dans un ruleset unique",
        autorise([$unique], 'refs/tags/v2.3.0', $operation, 5));
}

echo "\n" . ($total - $echecs) . "/$total controles verts\n";
exit($echecs === 0 ? 0 : 1);
