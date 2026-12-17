// Regles d'hygiene de ce depot PUBLIC : aucun chemin de poste, aucun chemin
// Dropbox, aucun nom de client. Partage par verifier.mjs (la CI),
// empreintes.mjs (fabrique la valeur a ranger en CI) et banc.mjs.
// Node seul, aucune dependance.
import { createHmac } from 'node:crypto';

export const VARIABLE = 'HYGIENE_CLIENTS';
export const LONGUEUR_MIN = 4;

// Un chemin legitime s'ecrit sans poste : %USERPROFILE%, $LOCALAPPDATA, $HOME.
export const REGLES_CHEMINS = [
  // Lettre de lecteur puis dossier, simple ou double barre. La garde (?!...)
  // ecarte un saut de ligne de chaine de code apres « A: ».
  ['chemin de poste Windows', /(?<![\p{L}\p{N}])[A-Z]:(?!\\[nrt](?:[\p{Lu}\s"'\\]|$))\\+[\p{L}\p{N}_.$~-]{2,}/u],
  ['chemin de poste Windows', /(?<![\p{L}\p{N}])[A-Z]:\/(?!\/)[\p{L}\p{N}_.$~-]{2,}/u],
  ['chemin de poste Windows', /(?<![\p{L}\p{N}])[a-z]:[\\/]+Users[\\/]/iu],
  // Le meme dossier vu de Git Bash, de Cygwin ou de WSL.
  ['chemin de poste Windows', /(?<![\p{L}\p{N}])\/(?:mnt\/|cygdrive\/)?[a-z]\/Users\/[^\s/]/iu],
  ['chemin de poste Windows', /(?<![\p{L}\p{N}])\/(?:mnt|cygdrive)\/[a-z]\/[\p{L}\p{N}_.$~-]/u],
  ['chemin Dropbox', /dropbo[x](?:\s*\([^)\r\n]{1,60}\))?[\\/]+[\p{L}\p{N}_.%-]/iu],
  ['chemin Dropbox', /dropbo[x]\.com\/(?:scl|sh|s|l|home|work|request)\//iu],
];

const LIGATURES = { œ: 'oe', Œ: 'OE', æ: 'ae', Æ: 'AE', ß: 'ss', ø: 'o', Ø: 'O', ł: 'l', Ł: 'L' };

/**
 * Morceaux d'un texte, sans accents ni casse : NFKD detache l'accent, que le
 * decoupage ecarte comme un separateur. Les mots colles (GarageFictif,
 * garage2026) sont aussi coupes : leurs morceaux se recollent dans noms().
 */
export function morceaux(texte) {
  const plat = texte
    .normalize('NFKD')
    .replace(/[œŒæÆßøØłŁ]/g, (c) => LIGATURES[c]);
  return (plat.match(/\p{Lu}+(?!\p{Ll})|\p{Lu}?\p{Ll}+|\p{N}+|\p{L}/gu) ?? []).map((m) => m.toLowerCase());
}

/** Forme unique d'un nom : « Garage Fictif », garage-fictif et GARAGEFICTIF donnent la meme. */
export const forme = (nom) => morceaux(nom).join('');

export const empreinte = (cle, f) => createHmac('sha256', Buffer.from(cle, 'hex')).update(f, 'utf8').digest('hex');

/** Valeur a ranger en CI : v1, la cle, puis <longueur>:<empreinte> par nom, sur une ligne. */
export function fabriquerValeur(cle, noms) {
  const entrees = new Set(noms.map(forme).map((f) => `${f.length}:${empreinte(cle, f)}`));
  return ['v1', cle, ...[...entrees].sort()].join(' ');
}

/** Lit la valeur de CI. Une erreur ne cite jamais son contenu. */
export function lireValeur(brut) {
  const [version, cle, ...entrees] = brut.replace(/^\uFEFF/, '').trim().split(/\s+/);
  if (version !== 'v1' || !/^[0-9a-f]{64}$/.test(cle ?? '') || entrees.length === 0
    || !entrees.every((e) => /^[1-9]\d{0,2}:[0-9a-f]{64}$/.test(e))) {
    throw new Error(`${VARIABLE} est illisible (forme attendue : celle que produit empreintes.mjs)`);
  }
  const parLongueur = new Map();
  for (const e of entrees) {
    const [longueur, hex] = e.split(':');
    const n = Number(longueur);
    if (!parLongueur.has(n)) parLongueur.set(n, new Set());
    parLongueur.get(n).add(hex);
  }
  return { cle, parLongueur, max: Math.max(...parLongueur.keys()), memo: new Map() };
}

const lignesDe = (texte) => texte.split(/\r\n|\r|\n/);

/** @returns {{ligne: number, quoi: string}[]} une faute par ligne et par sorte */
export function chemins(texte) {
  const fautes = [];
  lignesDe(texte).forEach((l, i) => {
    for (const quoi of new Set(REGLES_CHEMINS.filter(([, motif]) => motif.test(l)).map(([q]) => q))) {
      fautes.push({ ligne: i + 1, quoi });
    }
  });
  return fautes;
}

/**
 * Noms de la liste, meme ecrits en plusieurs mots, colles, sans accents ou
 * coupes par une fin de ligne. Le nom trouve n'est jamais rendu : seule sa ligne.
 */
export function noms(texte, liste) {
  const suite = lignesDe(texte).flatMap((l, i) => morceaux(l).map((m) => [m, i + 1]));
  const lignes = new Set();
  for (let i = 0; i < suite.length; i++) {
    let colle = '';
    for (let j = i; j < suite.length; j++) {
      colle += suite[j][0];
      if (colle.length > liste.max) break;
      const attendues = liste.parLongueur.get(colle.length);
      if (!attendues) continue;
      if (!liste.memo.has(colle)) liste.memo.set(colle, attendues.has(empreinte(liste.cle, colle)));
      if (liste.memo.get(colle)) lignes.add(suite[i][1]);
    }
  }
  return [...lignes].map((ligne) => ({ ligne, quoi: 'nom de la liste des clients' }));
}
