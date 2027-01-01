/**
 * Copie de `public/privacy.js` (dépôt connect-chat) vers `assets/js/privacy.js`.
 *
 *   node tests/outils/copier-privacy.mjs --chat=<clone de connect-chat>             refait la copie
 *   node tests/outils/copier-privacy.mjs --chat=<clone de connect-chat> --verifier  dit l'écart, n'écrit rien
 *   (--ref=<branche ou commit> : origin/main si absent)
 *
 * `--verifier` sort en code 1 si la copie a été modifiée à la main, ou si
 * `privacy.js` a changé dans connect-chat depuis le commit noté dans la copie.
 *
 * Ce que l'outil change, et rien d'autre :
 *   1. les commentaires sont retirés : ce dépôt est public, ceux de la source
 *      parlent de sites réels ;
 *   2. les ÉCARTS ci-dessous sont appliqués. Chacun vise un texte présent une
 *      seule fois : s'il bouge dans la source, l'outil s'arrête.
 *
 * Aucun paquet, aucun réseau. Contrôle sans le clone : verifier-copie-privacy.php.
 */
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { Script } from 'node:vm';

const FICHIER = 'public/privacy.js';
const COPIE = fileURLToPath(new URL('../../assets/js/privacy.js', import.meta.url));
const sha256 = (t) => createHash('sha256').update(t).digest('hex');

const ECARTS = [
  {
    pourquoi: 'le oui donné sous le texte simple d\'un site non connecté ne couvre pas les statistiques détaillées',
    avant: 'rev: rev === undefined ? REVISION_STATISTIQUES : rev }',
    apres: 'rev: rev === undefined ? (LOCAL && LOCAL.revisionStatistiques) || REVISION_STATISTIQUES : rev }',
  },
  {
    pourquoi: 'les préréglages cochés portent aussi le nom de leurs témoins',
    avant: 'patterns: t.scriptPatterns || [] }; });',
    apres: 'patterns: t.scriptPatterns || [], temoins: t.temoins || [] }; });',
  },
  {
    pourquoi: 'un retrait efface les témoins des préréglages cochés, pas seulement ceux de TEMOINS',
    avant: '    if (!motifs.length) return;\n',
    apres: '    TRACKERS.forEach(function (t) {\n'
      + '      if (cats.indexOf(t.category) === -1) return;\n'
      + '      (t.temoins || []).forEach(function (nom) {\n'
      + "        motifs.push(new RegExp('^' + nom.split('*').map(function (m) { return m.replace(/[.+?^${}()|[\\]\\\\]/g, '\\\\$&'); }).join('.+') + '$'));\n"
      + '      });\n'
      + '    });\n'
      + '    if (!motifs.length) return;\n',
  },
];

/** Retire les commentaires sans toucher aux chaînes ni aux expressions régulières. */
export function sansCommentaires(js) {
  let out = '', i = 0;
  const regexPossible = () => {
    const avant = out.trimEnd();
    return avant === '' || /[(,=:[!&|?{};+\-*%~^<>]$/.test(avant) || /(^|[^\w$.])(return|typeof|case|in|of|delete|void|throw|new)$/.test(avant);
  };
  while (i < js.length) {
    const c = js[i], d = js[i + 1];
    if (c === '`') throw new Error('gabarit de chaîne : non couvert par cet outil');
    if (c === '/' && d === '/') { while (i < js.length && js[i] !== '\n') i++; continue; }
    if (c === '/' && d === '*') {
      const fin = js.indexOf('*/', i + 2);
      if (fin === -1) throw new Error('commentaire jamais fermé');
      i = fin + 2;
      out += ' ';
      continue;
    }
    if (c === "'" || c === '"' || (c === '/' && regexPossible())) {
      const debut = i++;
      let classe = false;
      for (; ; i++) {
        if (i >= js.length || js[i] === '\n') throw new Error(`chaîne ou expression jamais fermée : ${js.slice(debut, debut + 60)}`);
        if (js[i] === '\\') { i++; continue; }
        if (c === '/' && js[i] === '[') classe = true;
        else if (c === '/' && js[i] === ']') classe = false;
        else if (js[i] === c && !classe) break;
      }
      out += js.slice(debut, ++i);
      continue;
    }
    out += c;
    i++;
  }
  return out.replace(/[ \t]+$/gm, '').replace(/\n{2,}/g, '\n').trim() + '\n';
}

/** La copie entière, en-tête compris, pour une source et son commit. */
export function fabriquer(source, commit) {
  const lf = source.replace(/\r\n/g, '\n');
  let corps = sansCommentaires(lf);
  for (const { avant, apres, pourquoi } of ECARTS) {
    if (corps.split(avant).length !== 2) throw new Error(`écart à revoir, texte absent ou présent plusieurs fois : ${pourquoi}`);
    corps = corps.replace(avant, () => apres);
  }
  new Script(corps, { filename: 'privacy.js' });
  return `/*! Pratcom Connect Privacy. Copie produite par un outil : NE PAS MODIFIER A LA MAIN.
 * Source : connect-chat, ${FICHIER} (commentaires retires, ils sont dans la source).
 * commit-source: ${commit}
 * sha256-source: ${sha256(lf)}
 * sha256-corps: ${sha256(corps)}
 * Ecarts voulus avec la source (${ECARTS.length}), et facon de refaire la copie :
 * tests/outils/copier-privacy.mjs du depot pratcom-connect-bridge.
 */
${corps}`;
}

if (process.argv[1] && fileURLToPath(import.meta.url).toLowerCase() === process.argv[1].replace(/\//g, process.platform === 'win32' ? '\\' : '/').toLowerCase()) {
  const arg = (nom) => process.argv.find((a) => a.startsWith(`--${nom}=`))?.slice(nom.length + 3);
  const chat = arg('chat');
  if (!chat) { console.error('Il manque --chat=<clone de connect-chat>.'); process.exit(2); }
  const git = (...a) => execFileSync('git', ['-C', chat, ...a], { encoding: 'utf8', maxBuffer: 1 << 26 });
  const dernier = (ref) => git('log', '-1', '--format=%H', ref, '--', FICHIER).trim();
  const ref = arg('ref') ?? 'origin/main';
  const commit = dernier(ref);
  if (process.argv.includes('--verifier')) {
    const copie = readFileSync(COPIE, 'utf8').replace(/\r\n/g, '\n');
    const note = copie.match(/commit-source: ([0-9a-f]{40})/)?.[1];
    if (!note) { console.error('La copie ne nomme aucun commit.'); process.exit(1); }
    const fidele = fabriquer(git('show', `${note}:${FICHIER}`), note) === copie;
    const retard = git('log', '--oneline', `${note}..${ref}`, '--', FICHIER).trim();
    console.log(fidele ? `Copie fidele au commit ${note}.` : `ECART : la copie n'est pas celle du commit ${note}.`);
    console.log(retard ? `EN RETARD sur ${ref} :\n${retard}` : `A jour avec ${ref}.`);
    process.exit(fidele && !retard ? 0 : 1);
  }
  writeFileSync(COPIE, fabriquer(git('show', `${commit}:${FICHIER}`), commit));
  console.log(`Copie refaite depuis ${commit}.`);
}
