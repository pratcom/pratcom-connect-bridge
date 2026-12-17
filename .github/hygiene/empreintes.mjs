// Fabrique la valeur de HYGIENE_CLIENTS a partir de la liste en clair, gardee
// HORS de ce depot (un nom par ligne, # pour un commentaire). Geste d'une
// personne de l'equipe, depuis la racine du depot :
//
//   node .github/hygiene/empreintes.mjs <liste.txt> | gh secret set HYGIENE_CLIENTS
//
// Une cle neuve est tiree a chaque passage. Rien de la liste n'est affiche.
import { execFileSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { readFileSync, realpathSync } from 'node:fs';
import { dirname, isAbsolute, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { LONGUEUR_MIN, fabriquerValeur, forme } from './regles.mjs';

const TAILLE_MAX = 48 * 1024; // limite de GitHub pour une valeur

function arreter(message) {
  console.error(message);
  process.exit(1);
}

const chemin = process.argv[2];
if (!chemin) arreter('Usage : node .github/hygiene/empreintes.mjs <liste.txt> | gh secret set HYGIENE_CLIENTS');
if (process.stdout.isTTY) arreter('La valeur ne s\'affiche pas a l\'ecran : envoyer la sortie a gh secret set HYGIENE_CLIENTS.');

const racine = realpathSync(execFileSync('git', ['rev-parse', '--show-toplevel'],
  { cwd: dirname(fileURLToPath(import.meta.url)), encoding: 'utf8' }).trim());
const depuisRacine = relative(racine, realpathSync(chemin));
if (!depuisRacine.startsWith('..') && !isAbsolute(depuisRacine)) {
  arreter('La liste en clair est dans ce depot public : la ranger ailleurs, puis recommencer.');
}

const noms = [];
const tropCourts = [];
readFileSync(chemin, 'utf8').replace(/^\uFEFF/, '').split(/\r?\n/).forEach((ligne, i) => {
  const nom = ligne.replace(/#.*/, '').trim();
  if (nom === '') return;
  if (forme(nom).length < LONGUEUR_MIN) tropCourts.push(i + 1);
  else noms.push(nom);
});
if (tropCourts.length > 0) {
  arreter(`Nom de moins de ${LONGUEUR_MIN} lettres ou chiffres, ligne(s) ${tropCourts.join(', ')} : ecrire une forme plus longue, sinon tout rougirait.`);
}
if (noms.length === 0) arreter('Liste vide.');

const valeur = fabriquerValeur(randomBytes(32).toString('hex'), noms);
if (valeur.length > TAILLE_MAX) arreter('Liste trop longue pour une seule valeur de CI (48 Ko).');
process.stdout.write(`${valeur}\n`);
console.error(`${noms.length} nom(s) lus. Aucun n'est affiche.`);
