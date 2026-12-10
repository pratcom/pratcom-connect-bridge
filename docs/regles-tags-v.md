# Protection proposee des tags v*

Proposition E-43 du 5 decembre 2026 pour `pratcom/pratcom-connect-bridge`.
Ces regles ne sont pas appliquees par cette PR. Un administrateur du depot les
appliquera apres relecture. Aucun tag, aucune release et aucun reglage ne sont modifies.

## Politique et portee

- Le geste de publication reste reserve au responsable des versions.
  Techniquement, seuls les
  comptes ayant le role **Admin** du depot pourront creer un tag `v*`.
  Le role `RepositoryRole` d'identifiant `5` designe ce role, pas un compte.
  Tout autre administrateur aura donc aussi cette capacite technique.
- Les collaborateurs ayant seulement Write ou Maintain et le jeton ordinaire
  de GitHub Actions ne disposent d'aucun contournement de la creation.
- Personne, y compris le responsable des versions et les autres administrateurs,
  ne pourra supprimer
  ni deplacer un tag `v*` tant que les rulesets restent actifs. Un push force
  qui change la cible du tag sera refuse comme toute autre mise a jour.
- Le motif exact est `refs/tags/v*`, sans exclusion. Il couvre `v2.3.0` et les
  autres tags de version au meme niveau. Avec la syntaxe fnmatch de GitHub,
  `*` ne traverse pas `/` : les tags tels que `v2.3.0/test` sont hors portee,
  comme ils le sont du filtre `v*` des workflows. Ils ne servent pas aux releases.
- Aucun droit de contournement n'est accorde a une equipe, a une application,
  a DeployKey ni a GitHub Actions. Les branches, dont `main`, ne sont pas visees.

Le choix du role Admin permet des corps JSON complets sans inventer
l'identifiant d'une equipe ni attribuer un role a un compte nominatif. Avant
activation, il faudra confirmer que le compte du responsable des versions a
bien Admin,
recenser les autres administrateurs et examiner les rulesets deja applicables
(depot et organisation). Pour restreindre techniquement la creation au
responsable des versions seul, une equipe dediee et son identifiant verifie seraient necessaires ;
ce serait une autre proposition.

## Deux rulesets obligatoires

Le contournement GitHub porte sur tout un ruleset. Un ruleset unique avec
`creation`, `update`, `deletion` et une exception Admin autoriserait aussi
les administrateurs a deplacer ou supprimer les tags. Il faut donc **deux**
rulesets dont les restrictions se cumulent :

1. Immuabilite : `update` et `deletion`, sans aucun contournement.
2. Creation : `creation`, avec contournement uniquement pour le role Admin.

L'administrateur qui applique la proposition soumettra les deux corps ci-dessous, separement, a
`POST /repos/pratcom/pratcom-connect-bridge/rulesets`, avec
`Accept: application/vnd.github+json` et `X-GitHub-Api-Version: 2022-11-28`.
Ce sont des objets JSON complets, pas un tableau a envoyer en une requete.
Creer d'abord l'immuabilite puis la restriction de creation. Verifier ensuite
que les deux rulesets sont actifs et que leurs corps correspondent. Une
activation partielle ne realise pas toute la politique.

### Corps 1 : immuabilite des tags v*

```json
{
  "name": "Tags v - immuabilite",
  "target": "tag",
  "enforcement": "active",
  "bypass_actors": [],
  "conditions": {
    "ref_name": {
      "include": ["refs/tags/v*"],
      "exclude": []
    }
  },
  "rules": [
    { "type": "update" },
    { "type": "deletion" }
  ]
}
```

### Corps 2 : creation reservee aux administrateurs

```json
{
  "name": "Tags v - creation admin",
  "target": "tag",
  "enforcement": "active",
  "bypass_actors": [
    {
      "actor_id": 5,
      "actor_type": "RepositoryRole",
      "bypass_mode": "always"
    }
  ],
  "conditions": {
    "ref_name": {
      "include": ["refs/tags/v*"],
      "exclude": []
    }
  },
  "rules": [
    { "type": "creation" }
  ]
}
```

Les administrateurs pouvant editer les reglages du depot peuvent encore
modifier ou desactiver ces protections. La proposition interdit les operations
Git tant qu'elle est active ; elle ne retire pas le droit d'administration.

## Effet sur le geste de publication de v2.3.0

La procedure interne de publication n'est pas reproduite dans ce depot. Les
points suivants constituent le complement a y reporter, sans pretendre avoir
relu son contenu :

1. Garder le go de publication et la verification du commit de `main` retenu.
   L'historique local contient les fusions #80 (`522fb53`), #81 (`ece8350`)
   et #82 (`4a8d2b0`). L'en-tete et la constante du plugin ainsi que le
   `Stable tag` valent deja `2.3.0` ; aucun changement de version n'est requis.
2. Utiliser le compte du responsable des versions ayant Admin. Verifier avant le geste que
   `refs/tags/v2.3.0` n'existe pas sur GitHub et que les autres rulesets
   n'ajoutent pas de restriction. L'absence du tag dans la copie locale ne
   prouve pas son absence distante. Ces verifications precedent le geste.
3. Creer une seule fois le tag `v2.3.0` sur le commit valide, puis pousser
   uniquement ce tag, sans `--force` et sans `--tags`. Tags annotes et legers
   sont compatibles avec la proposition. Le compte qui pousse fait foi.
4. Ne pas creer ni publier de release a la main. Le push lance `release.yml`
   (premium) et `build-org.yml` (WordPress.org). Le premier cree ou reprend un
   brouillon, joint uniquement `pratcom-connect-bridge.zip`, verifie le zip
   telecharge et son SHA-256, puis publie. Le second produit
   `pratcom-connect-org.zip` comme artefact Actions de 90 jours, jamais comme
   asset public. L'empreinte premium est dans les notes de release.
5. Si le build echoue, corriger le probleme ou relancer `release.yml` sur le
   meme tag si son commit est correct. Ce workflow utilise `--verify-tag` et
   n'a pas besoin de creer, de deplacer ou de supprimer un tag. Si le commit
   est incorrect, preparer une nouvelle version avec un nouveau tag sur go
   du responsable des versions ; ne jamais tenter de recycler `v2.3.0`.

La creation de `v2.3.0` par un Admin est autorisee par les deux corps proposes :
le premier n'interdit pas la creation et le second exempte Admin. Leur absence
de regle sur les signatures ou sur les versions n'ajoute aucun prerequis au
tag 2.3.0. Le banc `php tests/verifier-regles-tags.php` modelise cette
compatibilite hors ligne ; il ne verifie pas les droits du responsable des versions ni la
configuration actuellement active sur GitHub.

## Limite : publication manuelle d'une release

Un ruleset de tags protege les references Git, pas la publication d'une release
sur un tag existant. Il ne ferme donc pas la fenetre E-43 : une release publiee
manuellement sans asset peut rester publique jusqu'au passage de
`garde-release.yml`, voire davantage si Actions tarde ou echoue. Ce garde est
reactif : sur `release: published`, il remet en brouillon une release dont
les assets ne sont pas exactement `pratcom-connect-bridge.zip` ; il ne verifie
pas le contenu ni l'empreinte du zip. Les sites en 2.2.2 restent exposes a
l'archive source pendant cette fenetre. Le motif exact et le mode REQUIRE de
l'Updater actuel evitent ce repli sur les versions qui les embarquent.

La consigne operationnelle reste de laisser `release.yml` publier apres ses
verifications. Supprimer techniquement toute publication manuelle demanderait
une etude distincte des droits de publication ; ce n'est pas un effet de ces
rulesets et aucun changement de workflow n'est propose ici.
