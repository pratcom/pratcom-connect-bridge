// Banc du controle d'hygiene : node .github/hygiene/banc.mjs
// Sans reseau ni valeur de CI. Les noms sont inventes ; les chemins pieges sont
// assembles ici, pour que ce fichier passe lui-meme le controle.
import { execFileSync, spawnSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chemins, fabriquerValeur, lireValeur, noms } from './regles.mjs';

const ici = dirname(fileURLToPath(import.meta.url));
const depot = join(ici, '..', '..');
const VERIFIER = join(ici, 'verifier.mjs');
const EMPREINTES = join(ici, 'empreintes.mjs');
const bac = mkdtempSync(join(tmpdir(), 'hygiene-'));
let joues = 0;
let rates = 0;

function verifier(libelle, ok, detail = '') {
  joues++;
  if (!ok) rates++;
  console.log(`  ${ok ? 'ok   ' : 'ECHEC'} ${libelle}${ok || !detail ? '' : ` : ${detail}`}`);
}

const NOMS = ['Boulangerie Zéphyrïne', 'Kaldérix 2000', 'Œuvre du Pélikan', 'L\'Atelier Brünwick'];
const CLE = 'ab'.repeat(32);
const VALEUR = fabriquerValeur(CLE, NOMS);
const liste = lireValeur(VALEUR);
const b = '\\';
const DB = ['Drop', 'box'].join('');
const CHEMIN_POSTE = ['C:', 'Users', 'PERSONNE', 'projets', 'note.md'].join(b);

// Environnement nu : le banc tourne aussi sur une vraie pull request.
function lancer(script, args, { cwd = depot, env = {} } = {}) {
  const propre = Object.fromEntries(Object.entries(process.env).filter(([k]) => !/^(GITHUB_|HYGIENE_)/.test(k)));
  const r = spawnSync(process.execPath, [script, ...args], { cwd, env: { ...propre, ...env }, encoding: 'utf8' });
  return { code: r.status, sortie: r.stdout + r.stderr };
}

let numero = 0;
function creerDepot(fichiers) {
  const racine = join(bac, `depot-${++numero}`);
  mkdirSync(racine);
  execFileSync('git', ['init', '-q'], { cwd: racine });
  for (const [nom, contenu] of Object.entries(fichiers)) {
    mkdirSync(dirname(join(racine, nom)), { recursive: true });
    writeFileSync(join(racine, nom), contenu);
  }
  execFileSync('git', ['-c', 'core.autocrlf=false', 'add', '-A'], { cwd: racine });
  return racine;
}

function evenement({ title = 'Titre neutre', body = 'Corps neutre', tete = 'org/depot' } = {}) {
  const fichier = join(bac, `evenement-${++numero}.json`);
  writeFileSync(fichier, JSON.stringify({
    pull_request: { title, body, head: { repo: tete && { full_name: tete } }, base: { repo: { full_name: 'org/depot' } } },
  }));
  return { GITHUB_EVENT_NAME: 'pull_request', GITHUB_EVENT_PATH: fichier };
}

const AVEC = { HYGIENE_CLIENTS: VALEUR };
const sain = creerDepot({ 'lisez.md': 'Un client, un site, le dossier interne.\n' });

try {
  console.log('Formes de chemins');
  for (const [libelle, texte] of [
    ['profil Windows', CHEMIN_POSTE],
    ['double barre (JSON)', CHEMIN_POSTE.replaceAll(b, b + b)],
    ['barres obliques', CHEMIN_POSTE.replaceAll(b, '/')],
    ['lecteur en minuscule', CHEMIN_POSTE.toLowerCase()],
    ['adresse file:', 'file:///' + CHEMIN_POSTE.replaceAll(b, '/')],
    ['autre lecteur', ['D:', 'travaux', 'x'].join(b)],
    ['autre lecteur, barres obliques', ['D:', 'travaux', 'x'].join('/')],
    ['Git Bash', ['ls -d ', 'c', 'Users', 'PERSONNE'].join('/')],
    ['WSL', ['', 'mnt', 'd', 'travaux'].join('/')],
    [`${DB} Windows`, ['', 'Equipe ' + DB, 'Clients'].join(b)],
    [`${DB} barres obliques`, `depuis \`${DB}/Equipe/\``],
    [`${DB} avec compte`, `${DB} (Equipe)${b}Clients`],
    [`lien ${DB}`, `https://www.${DB.toLowerCase()}.com/scl/fi/abc`],
  ]) verifier(`refuse : ${libelle}`, chemins(`avant\n${texte}`).some((f) => f.ligne === 2));
  for (const texte of [
    'https://exemple.com/users/1', 'http://localhost:3000/c', 'src/Admin/Tabs', 'App' + b + 'Users' + b + 'Modele',
    '%USERPROFILE%' + b + 'projets', '$LOCALAPPDATA/Microsoft', '/c/Program Files/GitHub CLI', `Sauvegarde sur ${DB}.`,
    'Plan A:' + b + 'nTexte', "'/" + b + 'n  build:' + b + "n/'", 'a:1:{s:3:"abc";}', 'de 8h à 17h, note C: voir plus bas',
  ]) verifier(`accepte : ${texte}`, chemins(texte).length === 0);

  console.log('Formes de noms');
  for (const texte of [
    'Boulangerie Zéphyrïne', 'BOULANGERIE ZÉPHYRÏNE', 'boulangerie zephyrine', 'Boulangerie Ze\u0301phyri\u0308ne',
    'https://www.boulangerie-zephyrine.example/', 'boulangeriezephyrine.example', 'refonteBoulangerieZephyrine', 'boulangerie_zephyrine_v2',
    'la Boulangerie\n> Zéphyrïne', 'KALDERIX2000', 'kaldérix-2000', 'OEUVRE DU PELIKAN', 'œuvre du pélikan', 'L’atelier Brunwick',
  ]) verifier(`refuse : ${JSON.stringify(texte)}`, noms(`avant\n${texte}`, liste).some((f) => f.ligne === 2));
  for (const texte of ['boulangerie', 'une boulangerie de quartier', 'Zéphyr', 'Kaldérix', 'atelier'])
    verifier(`accepte : ${texte}`, noms(texte, liste).length === 0);

  console.log('Fichiers suivis');
  let r = lancer(VERIFIER, ['chemins'], { cwd: creerDepot({ 'docs/a.md': `ok\nvoir ${CHEMIN_POSTE}\n` }) });
  verifier('un fichier piege avec un chemin de poste rougit', r.code === 1 && r.sortie.includes('file=docs/a.md,line=2'), r.sortie);
  verifier('le chemin trouve n\'est pas affiche', !r.sortie.includes('PERSONNE'), r.sortie);
  r = lancer(VERIFIER, ['chemins'], { cwd: creerDepot({ 'a.txt': Buffer.from(`\uFEFFvoir ${CHEMIN_POSTE}\r\n`, 'utf16le') }) });
  verifier('un fichier UTF-16 de PowerShell est lu', r.code === 1, r.sortie);
  for (const nom of ['BOULANGERIE ZÉPHYRÏNE', 'boulangerie zephyrine']) {
    r = lancer(VERIFIER, ['noms'], { cwd: creerDepot({ 'a.md': `x\nSite de ${nom}.\n` }), env: AVEC });
    verifier(`un nom de la liste rougit (${nom})`, r.code === 1 && r.sortie.includes('file=a.md,line=2'), r.sortie);
    verifier('le nom trouve n\'est pas affiche', !/z[eé]phyr/i.test(r.sortie), r.sortie);
  }
  r = lancer(VERIFIER, ['noms'], { cwd: creerDepot({ 'docs/boulangerie-zephyrine.md': 'Kalderix 2000\n' }), env: AVEC });
  verifier('un nom de fichier rougit sans etre affiche', r.code === 1 && r.sortie.includes('2 faute(s)') && !/zephyr/i.test(r.sortie), r.sortie);
  r = lancer(VERIFIER, ['noms'], { cwd: sain, env: AVEC });
  verifier('un depot sans nom passe', r.code === 0, r.sortie);
  r = lancer(VERIFIER, ['chemins'], { cwd: creerDepot({}) });
  verifier('un depot sans fichier suivi echoue', r.code === 1, r.sortie);

  console.log('Titre et corps de la pull request');
  for (const [mode, fautif] of [['chemins', CHEMIN_POSTE], ['noms', 'BOULANGERIE Zephyrine']]) {
    for (const champ of ['title', 'body']) {
      r = lancer(VERIFIER, [mode], { cwd: sain, env: { ...AVEC, ...evenement({ [champ]: `Pour ${fautif}` }) } });
      verifier(`${mode} : ${champ} fautif rougit sans l'afficher`, r.code === 1 && /(titre|corps) de la pull request/.test(r.sortie)
        && !/PERSONNE|zephyr/i.test(r.sortie), r.sortie);
    }
    r = lancer(VERIFIER, [mode], { cwd: sain, env: { ...AVEC, ...evenement({ body: null }) } });
    verifier(`${mode} : titre neutre et corps vide passent`, r.code === 0, r.sortie);
  }

  console.log('Valeur absente ou illisible');
  const muet = (s) => !/phyr|kald|brunwick|[0-9a-f]{32}/i.test(s);
  for (const tete of ['autre/depot', null]) {
    r = lancer(VERIFIER, ['noms'], { cwd: sain, env: { HYGIENE_CLIENTS: '', ...evenement({ tete }) } });
    verifier(`fork (${tete ?? 'supprime'}) sans valeur : echec clair`, r.code === 1 && r.sortie.includes('vient d\'un fork')
      && r.sortie.includes('Rien n\'est reproche'), r.sortie);
    verifier('fork : rien de la liste n\'est affiche', muet(r.sortie), r.sortie);
  }
  r = lancer(VERIFIER, ['chemins'], { cwd: sain, env: evenement({ tete: 'autre/depot' }) });
  verifier('fork : le controle des chemins marche sans valeur', r.code === 0, r.sortie);
  r = lancer(VERIFIER, ['noms'], { cwd: sain, env: evenement() });
  verifier('meme depot sans valeur : echec, autre message', r.code === 1 && r.sortie.includes('n\'est pas fourni') && !r.sortie.includes('fork'), r.sortie);
  for (const brut of ['Boulangerie Zéphyrïne', `v1 ${CLE}`, `v1 ${CLE} 12:abc`, VALEUR.replace('v1', 'v2')]) {
    r = lancer(VERIFIER, ['noms'], { cwd: sain, env: { HYGIENE_CLIENTS: brut } });
    verifier('valeur mal formee : echec muet', r.code === 1 && r.sortie.includes('illisible') && muet(r.sortie), r.sortie);
  }

  console.log('Fabrique de la valeur');
  const clair = join(bac, 'liste.txt');
  writeFileSync(clair, `\uFEFF# liste\r\n${NOMS.join('\r\n')}\r\n\r\n`);
  r = lancer(EMPREINTES, [clair]);
  verifier('la valeur ne porte aucun nom', r.code === 0 && !/phyr|kald|brunwick|pelikan/i.test(r.sortie), r.sortie);
  const fabriquee = r.sortie.split('\n')[0];
  r = lancer(VERIFIER, ['noms'], { cwd: creerDepot({ 'a.md': 'kalderix 2000' }), env: { HYGIENE_CLIENTS: `\uFEFF${fabriquee}\r\n` } });
  verifier('la valeur fabriquee sert au controle, meme passee par PowerShell', r.code === 1 && r.sortie.includes('file=a.md,line=1'), r.sortie);
  writeFileSync(clair, 'Boulangerie Zéphyrïne\nÀ-b.c\n');
  r = lancer(EMPREINTES, [clair]);
  verifier('un nom trop court est refuse par son numero de ligne', r.code === 1 && r.sortie.includes('ligne(s) 2') && muet(r.sortie), r.sortie);
  r = lancer(EMPREINTES, [join(ici, 'regles.mjs')]);
  verifier('une liste rangee dans ce depot est refusee', r.code === 1 && r.sortie.includes('depot public'), r.sortie);

  console.log('Ce depot');
  r = lancer(VERIFIER, ['chemins']);
  verifier('le depot passe le controle des chemins', r.code === 0, r.sortie);
  const yml = readFileSync(join(depot, '.github/workflows/hygiene.yml'), 'utf8').replace(/^\s*#.*$/gm, '');
  verifier('le workflow relit un titre ou un corps corrige', /types: \[opened, synchronize, reopened, edited\]/.test(yml));
  verifier('le code d\'un fork ne recoit jamais la valeur', !yml.includes('pull_request_target'));
  verifier('aucune etape ne peut etre sautee ou toleree', !/continue-on-error|\|\||\bif:/.test(yml));
  const gabarit = readFileSync(join(depot, '.github/PULL_REQUEST_TEMPLATE.md'), 'utf8');
  verifier('le gabarit de pull request est neutre et demande la mission', chemins(gabarit).length === 0 && /^## Mission$/m.test(gabarit));
} finally {
  rmSync(bac, { recursive: true, force: true });
}

console.log(`\n${joues - rates}/${joues} controles verts`);
process.exit(rates === 0 && joues > 0 ? 0 : 1);
