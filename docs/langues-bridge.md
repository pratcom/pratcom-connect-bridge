# Bascules de langue du Bridge

`Langues::depuis_locale()` est le point commun du shell admin, des blocs
legaux, de la langue courante Emplois, des shortcodes Privacy et de la
banniere gratuite. Il compare le prefixe de la locale WordPress aux langues
effectivement servies, puis utilise le defaut de l'espace.

Sans reglage, `PRISES_EN_CHARGE` et `PAR_DEFAUT` conservent le comportement
historique : francais et anglais, repli francais. `DICTIONNAIRES` declare
aussi l'espagnol sans le rendre actif ; `Langues::servies()` (derivee de
`configuration_espace()`) est le seul point qui dit si une langue est servie. La liste des langues du site reste
exclusivement fournie par `Privacy/Multilang.php` (WPML ou Polylang).

## Contrat d'integration local

Le filtre `pratcom_connect_langues_espace` recoit et renvoie cette structure :

```php
['langues' => ['fr', 'en'], 'defaut' => 'fr']
```

La liste doit etre l'intersection des langues attribuees a l'espace et des
langues pretes a etre servies. Le Bridge retire les doublons et les codes
invalides, puis inclut toujours le defaut. Il accepte les codes de deux ou
trois lettres minuscules, sans nouvelle branche conditionnelle pour une
langue supplementaire. La liste des traductions embarquees est distincte de
la liste servie. Ce filtre n'est configure nulle part par cette livraison.

## Contrat API a completer

Le client `Http/ApiClient.php` retourne la reponse du handshake, mais aucun
consommateur du Bridge ne recoit ni ne persiste actuellement `settings.langues`
ou la langue par defaut de l'espace. Le loader distant gere sa propre config ;
il ne transmet pas ces donnees au PHP local.

La suite cote API doit exposer au handshake les langues effectives issues de
`settings.langues` (attribuees intersectees avec pretes, defaut inclus) et le
code du defaut. Reglage absent : francais et anglais. La correspondance des
champs de reponse reste a confirmer cote API ; aucun champ serveur suppose
n'est lu par cette livraison. Le futur adaptateur Bridge devra conserver
ces deux valeurs pour l'espace connecte, les rafraichir au handshake et les
effacer a la deconnexion ou au changement d'espace, puis alimenter le filtre.
Aucun nouvel appel HTTP n'a ete ajoute.

## Politiques de courtoisie

L'espagnol est prepare, jamais servi tant que l'espace ne l'active pas.
Sans activation, `lang="es"` (page creee par WPML ou Polylang) est ignore et
la page suit la locale comme avant ; le parametre `pratcom_policy_original`
est ignore lui aussi. Espagnol servi : la traduction locale est rendue avec
l'avis espagnol et le lien vers l'original. Une locale seule ne selectionne
une langue optionnelle que si l'espace la sert. Le parametre de l'original
choisit seulement la langue, jamais la source : connecte avec Privacy et
sans infos d'entreprise locales, le serveur fait foi, et une page espagnole
montre l'original publie par le serveur, precede de la note de traduction
indisponible, jamais un gabarit local a completer. Les blocs
acceptent les memes attributs ; pour une page optionnelle servie, la langue
assignee par Multilang prime sur le defaut du site. Le choix historique des
blocs pour les pages FR/EN est conserve.

Quand le texte demande n'est pas disponible, les deux shortcodes rendent le
texte local du defaut et une note indiquant la langue reellement affichee.
Le filtre `pratcom_connect_policy_translation_available` permet de signaler
l'absence d'une traduction embarquee ; il ne peut pas declarer present un
texte qui n'existe pas. La note est en espagnol pour une demande espagnole,
sinon dans la langue du texte de repli si elle est connue. Une langue future
servie mais sans traduction legale suit le meme chemin. Si le defaut ne
possede lui-meme aucun texte embarque, le dernier repli reste le texte
francais, avec sa vraie etiquette et la note explicite.

Le defaut de l'espace alimente l'avis et le lien vers l'original. En l'absence
de cette information, le comportement de la base reste celui du site
(Multilang, puis `get_locale()`, puis filtre historique de l'original ;
WPLANG est vide pour en_US et ne sert plus). Les textes
FR/EN et `LocalPolicy.php` ne sont pas modifies. La nouvelle phrase espagnole
est en espagnol neutre et doit etre relue par Martin.

## Bancs hors reseau

```sh
php tests/verifier-langues.php
php tests/verifier-politiques-es.php
find src tests -name '*.php' -print0 | xargs -0 -n1 php -l
```

Le premier banc compare les sorties FR/EN aux fixtures historiques, imprime
les empreintes SHA-256 et couvre fr_CA, fr_FR, en_US, en_CA, locale vide,
es_ES et es_MX, avec et sans langue optionnelle servie, defaut FR ou EN,
texte absent, langue future et configuration mal formee. Le second rejoue
les cas de politiques sous WPML et Polylang dans deux processus. La CI
existante parcourt deja tous les `tests/*.php` ; aucun workflow ne change.
