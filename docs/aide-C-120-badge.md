# C-120 : badge de la banniere Privacy

Correctif prepare pour le centre d'aide, mission 1955 du 7 decembre 2026.
L'article publie C-120 n'est pas present dans ce depot ; son contenu et sa
mise a jour restent a verifier dans le centre d'aide. Aucun texte externe
n'a ete consulte ni publie pendant cette mission.

## Texte francais propose

### Peut-on retirer le badge « Propulsé par Pratcom Connect » ?

La banniere Privacy Free affiche le badge « Propulsé par Pratcom Connect ».
L'onglet Confidentialite ne propose plus de case permettant de le retirer.
Un ancien reglage de retrait est ignore, et le filtre
`pratcom_connect_branding` ne masque pas le badge de la banniere gratuite.

Lorsque le site sert le module Privacy Connect, les developpeurs peuvent
demander le retrait du badge avec ce filtre WordPress :

```php
add_filter('pratcom_connect_branding', '__return_false');
```

Cette demande concerne uniquement la banniere connectee. Si le module
Privacy Connect est desactive ou si le site est suspendu, la banniere
gratuite prend le relais lorsqu'elle est activee et affiche son badge.

## Proposed English text

### Can I remove the "Powered by Pratcom Connect" badge?

The Privacy Free banner displays the "Powered by Pratcom Connect" badge.
The Privacy tab no longer offers a checkbox to remove it. A previous
removal setting is ignored, and the `pratcom_connect_branding` filter does
not hide the badge in the free banner.

When the site serves the Privacy Connect module, developers can request
badge removal with this WordPress filter:

```php
add_filter('pratcom_connect_branding', '__return_false');
```

This request applies only to the connected banner. If Privacy Connect is
disabled or the site is suspended, the free banner takes over when enabled
and displays its badge.

## Contrat technique et revue a appliquer

- Gratuit : `FreeBanner` transmet toujours `showBadge.privacy = true`.
- Connecte : `Loader` appelle le filtre avec `true`, `privacy` et l'identifiant
  de l'espace, uniquement si le pack Privacy est actif et le site non suspendu.
  Une valeur fausse transmet `showBadge.privacy = false` dans
  `window.__pratcomConnect`. Sans retrait, les reglages serveur sont conserves.
- L'ancienne option reste uniquement pour le nettoyage a la desinstallation ;
  elle n'est plus lue ni sauvegardee par le formulaire Confidentialite.
- Le chargement distant de Connect n'est pas embarque ici. La prise en compte
  de cette surcharge par le loader distant reste a confirmer en recette.
- Dans C-120, remplacer les consignes de decocher la case et toute promesse de
  retrait gratuit par le texte ci-dessus, dans chaque langue publiee.
- La FAQ « Attribution Notice » de `readme.txt` contient encore l'ancienne
  consigne. Sa correction doit accompagner la prochaine preparation de
  release autorisee : les consignes du depot interdisent de modifier ce fichier
  dans une mission sans publication. Ne pas modifier les entrees historiques
  du journal des versions pour reecrire leur comportement passe.

## Verification

`php tests/verifier-badge-gratuit.php` couvre le reglage historique, le filtre,
les replis gratuits, le chargement connecte et la sauvegarde administrative.
La CI existante execute automatiquement les `tests/*.php`.
