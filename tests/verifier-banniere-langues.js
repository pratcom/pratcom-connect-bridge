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
const selecteur = source.match(/  function resolveLang\(\) \{[\s\S]*?\n  \}(?=\n  function deepMerge)/);
assert.ok(selecteur, 'selecteur de langue present dans privacy.js');
const programme = new vm.Script(selecteur[0] + '\nresolveLang();', { filename: fichier });

// La traduction ES preparee et des textes personnalises ne valent pas activation.
const configurations = [
  [null, 'fr'],
  [{}, 'fr'],
  [{ settings: {} }, 'fr'],
  ...[
    ['fr', 'fr'], ['en', 'en'], ['es', 'fr'], ['de', 'fr'], ['fil', 'fr'],
    ['', 'fr'], [null, 'fr'], [false, 'fr'], ['en_CA', 'fr'],
  ].map(([defaultLang, repli]) => [{ settings: { defaultLang }, texts: { es: { title: 'Titulo ficticio' } } }, repli]),
];

// Priorite historique : data-lang, puis document.lang, puis defaultLang.
const cas = [
  ['', '', null], ['', 'fr-CA', 'fr'], ['', 'en-US', 'en'],
  ['', 'EN_ca', 'en'], ['', 'es-ES', null], ['', 'de-DE', null], ['', 'fil-PH', null],
  ['fr', 'en-US', 'fr'], ['en', 'fr-CA', 'en'], ['EN_ca', 'fr-CA', 'en'],
  ['es', 'en-US', null], ['de', 'en-US', null],
];

let ok = 0;
for (const [config, repli] of configurations) {
  for (const [attribut, locale, attendue] of cas) {
    const resultat = programme.runInNewContext({
      config,
      script: { getAttribute: (nom) => nom === 'data-lang' ? attribut : null },
      document: { documentElement: { lang: locale } },
    }, { timeout: 1000 });
    assert.equal(resultat, attendue || repli,
      JSON.stringify({ attribut, locale, config }));
    ok++;
  }
}
console.log(`Banniere : ${ok} verifications OK, 0 echec(s).`);
