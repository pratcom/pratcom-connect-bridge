// Controle d'hygiene du depot public, joue par .github/workflows/hygiene.yml.
//
//   node .github/hygiene/verifier.mjs chemins   chemins de poste et Dropbox
//   node .github/hygiene/verifier.mjs noms      noms de la liste des clients
//
// Lit les fichiers suivis par git (nom et contenu) et, sur une pull request,
// son titre et son corps (fichier d'evenement de GitHub, jamais le shell).
// Le mode « noms » compare des empreintes a cle recues par HYGIENE_CLIENTS ;
// sans cette valeur il echoue. Le texte fautif n'est jamais affiche : le
// journal d'un depot public est public, seuls le fichier et la ligne sortent.
import { execFileSync } from 'node:child_process';
import { lstatSync, readFileSync, readlinkSync } from 'node:fs';
import { join } from 'node:path';
import { VARIABLE, chemins, lireValeur, noms } from './regles.mjs';

const mode = process.argv[2];
const brut = process.env[VARIABLE] ?? '';
delete process.env[VARIABLE];

const proteger = (s) => String(s).replace(/%/g, '%25').replace(/\r/g, '%0D').replace(/\n/g, '%0A');
const propriete = (s) => proteger(s).replace(/:/g, '%3A').replace(/,/g, '%2C');

function arreter(message) {
  console.log(`::error::${proteger(message)}`);
  process.exit(1);
}

/** La pull request de l'evenement, ou null hors pull request. */
function lirePr() {
  if (!/^pull_request/.test(process.env.GITHUB_EVENT_NAME ?? '')) return null;
  const pr = JSON.parse(readFileSync(process.env.GITHUB_EVENT_PATH, 'utf8')).pull_request;
  if (!pr || typeof pr.title !== 'string') arreter('Evenement de pull request illisible : titre et corps non verifies.');
  return pr;
}

/** Texte d'un fichier. Binaire : lu octet par octet, pour les chemins seulement. */
function lireFichier(chemin) {
  const etat = lstatSync(chemin, { throwIfNoEntry: false });
  if (etat?.isSymbolicLink()) return { texte: readlinkSync(chemin), binaire: false };
  if (!etat?.isFile()) return { texte: '', binaire: false };
  const octets = readFileSync(chemin);
  if (octets[0] === 0xff && octets[1] === 0xfe) return { texte: octets.toString('utf16le'), binaire: false };
  const binaire = octets.includes(0);
  return { texte: octets.toString(binaire ? 'latin1' : 'utf8'), binaire };
}

if (mode !== 'chemins' && mode !== 'noms') arreter('Usage : verifier.mjs chemins | noms');

const pr = lirePr();
let chercher = chemins;
if (mode === 'noms') {
  if (brut.trim() === '') {
    const fork = pr !== null && pr.head?.repo?.full_name !== pr.base?.repo?.full_name;
    arreter(fork
      ? 'Controle des noms impossible : cette pull request vient d\'un fork, et GitHub ne transmet pas la liste aux forks. '
        + 'Rien n\'est reproche au contenu. Une personne de l\'equipe doit relire la proposition et reprendre la branche dans ce depot.'
      : `Controle des noms impossible : ${VARIABLE} n'est pas fourni a ce depot (Settings, Secrets and variables, Actions). `
        + 'La valeur se fabrique avec .github/hygiene/empreintes.mjs.');
  }
  let liste;
  try {
    liste = lireValeur(brut);
  } catch (e) {
    arreter(e.message);
  }
  chercher = (texte) => noms(texte, liste);
}

const racine = execFileSync('git', ['rev-parse', '--show-toplevel'], { encoding: 'utf8' }).trim();
const fichiers = execFileSync('git', ['ls-files', '-z'], { cwd: racine, encoding: 'utf8', maxBuffer: 1 << 28 })
  .split('\0').filter(Boolean);
if (fichiers.length === 0) arreter('Aucun fichier suivi : rien n\'a ete verifie.');

let fautes = 0;
fichiers.forEach((fichier, rang) => {
  // Un nom de fichier fautif n'est pas reecrit ici : son rang suffit a le retrouver.
  const nomFautif = chercher(fichier);
  const cache = `fichier no ${rang + 1} de « git ls-files »`;
  for (const { quoi } of nomFautif) {
    fautes++;
    console.log(`::error::${proteger(`${quoi} dans le nom du ${cache}`)}`);
  }
  const { texte, binaire } = lireFichier(join(racine, fichier));
  if (binaire && mode === 'noms') return;
  for (const { ligne, quoi } of chercher(texte)) {
    fautes++;
    console.log(nomFautif.length > 0
      ? `::error::${proteger(`${quoi}, ${cache}, ligne ${ligne}`)}`
      : `::error file=${propriete(fichier)},line=${ligne}::${proteger(`${quoi} (${fichier}, ligne ${ligne})`)}`);
  }
});
if (pr) {
  for (const [ou, texte] of [['le titre', pr.title], ['le corps', pr.body ?? '']]) {
    for (const { ligne, quoi } of chercher(texte)) {
      fautes++;
      console.log(`::error::${proteger(`${quoi} dans ${ou} de la pull request, ligne ${ligne}`)}`);
    }
  }
}

if (fautes > 0) {
  console.log(`${fautes} faute(s). Ce depot est public : retirer le texte aux endroits indiques, sans le recopier ailleurs.`);
  console.log('Une correction du titre ou du corps de la pull request relance ce controle.');
  process.exit(1);
}
console.log(`Hygiene (${mode}) : ${fichiers.length} fichiers suivis${pr ? ', titre et corps de la pull request' : ''}, rien a signaler.`);
