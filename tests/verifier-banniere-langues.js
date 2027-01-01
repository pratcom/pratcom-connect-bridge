'use strict';

// Banc hors ligne : node tests/verifier-banniere-langues.js [privacy.js].
// Execute le vrai selecteur embarque, sans DOM, paquet tiers ou appel HTTP.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const fichier = process.argv[2] || path.join(__dirname, '../assets/js/privacy.js');
const source = fs.readFileSync(fichier, 'utf8');
new vm.Script(source, { filename: fichier });
// Le selecteur et la liste des langues qu'il consulte, pris dans le vrai fichier.
const langues = source.match(/  var SUPPORTED_LANGUAGES = [\s\S]*?(?=\n  if \(window\.__pratcomPrivacyLoaded\))/);
const selecteur = source.match(/  function resolveLang\(\) \{[\s\S]*?\n  \}(?=\n  function textesPublics)/);
assert.ok(langues && selecteur, 'selecteur de langue present dans privacy.js');
const programme = new vm.Script(langues[0] + '\n' + selecteur[0] + '\nresolveLang();', { filename: fichier });

// Des textes personnalises ne valent pas activation. L'espagnol n'est servi que
// si l'espace l'attribue : FreeBanner envoie Langues::servies() et un defaut
// pris dans cette liste (verifier-copie-privacy.php).
const configurations = [
  [null, 'fr'],
  [{}, 'fr'],
  [{ settings: {} }, 'fr'],
  ...[
    ['fr', 'fr'], ['en', 'en'], ['de', 'fr'], ['fil', 'fr'],
    ['', 'fr'], [null, 'fr'], [false, 'fr'], ['en_CA', 'fr'],
  ].flatMap(([defaultLang, repli]) => [undefined, ['fr', 'en']].map((servies) =>
    [{ settings: { defaultLang, langues: servies }, texts: { es: { title: 'Titulo ficticio' } } }, repli])),
  [{ settings: { defaultLang: 'en', langues: ['fr', 'en', 'es'] } }, 'en', 'es'],
  [{ settings: { defaultLang: 'es', langues: ['fr', 'en', 'es'] } }, 'es', 'es'],
];

// Priorite historique : data-lang, puis document.lang, puis defaultLang.
const cas = [
  ['', '', null], ['', 'fr-CA', 'fr'], ['', 'en-US', 'en'],
  ['', 'EN_ca', 'en'], ['', 'es-ES', null], ['', 'de-DE', null], ['', 'fil-PH', null],
  ['fr', 'en-US', 'fr'], ['en', 'fr-CA', 'en'], ['EN_ca', 'fr-CA', 'en'],
  ['es', 'en-US', null], ['de', 'en-US', null],
];

let ok = 0;
for (const [config, repli, espagnol] of configurations) {
  for (const [attribut, locale, attendue] of cas) {
    const resultat = programme.runInNewContext({
      config,
      script: { getAttribute: (nom) => nom === 'data-lang' ? attribut : null },
      document: { documentElement: { lang: locale } },
    }, { timeout: 1000 });
    const demandeEs = (attribut || locale).slice(0, 2) === 'es';
    assert.equal(resultat, attendue || (demandeEs && espagnol) || repli,
      JSON.stringify({ attribut, locale, config }));
    ok++;
  }
}
console.log(`Banniere : ${ok} verifications OK, 0 echec(s).`);
