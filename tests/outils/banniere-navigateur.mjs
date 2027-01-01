// Lance par tests/verifier-banniere-navigateur.php, qui lui donne les pages sur l'entree standard.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { ouvrirChrome, pause } from './navigateur.mjs';

const { js, scenario, strategie, pages } = JSON.parse(readFileSync(0, 'utf8'));
const PRIVACY = readFileSync(js);
const PERSONNALISER = 0, REFUSER = 1, ACCEPTER = 2; // panneau replie
const STATISTIQUES = 1, MARKETING = 2; // interrupteurs, apres « Necessaires »
const ADRESSES = {
  ga: 'https://www.googletagmanager.com/gtag/js?id=G-BANC1', meta: 'https://connect.facebook.net/fr_CA/fbevents.js',
  hotjar: 'https://static.hotjar.com/c/hotjar-1.js', bing: 'https://bat.bing.com/bat.js', jetpack: 'https://stats.wp.com/e-1.js',
};

// ── Le site : une page par preset, et un registre qui note ce qu'il recoit ──
const registres = new Map(); // scenario -> { code, lignes }
const serveur = createServer(async (q, r) => {
  const u = new URL(q.url, 'http://x');
  const rendre = (corps, type = 'text/html', code = 200) => {
    r.writeHead(code, { 'content-type': `${type}; charset=utf-8`, 'cache-control': 'no-store', 'set-cookie': ['PHPSESSID=1; Path=/', '_gallery=1; Path=/'] });
    r.end(corps);
  };
  if (u.pathname === '/privacy.js') return rendre(PRIVACY, 'text/javascript');
  if (u.pathname.startsWith('/registre/')) {
    let s = '';
    for await (const d of q) s += d;
    const g = registres.get(u.pathname.slice(10));
    g.lignes.push(JSON.parse(s));
    return rendre('{}', 'application/json', g.code);
  }
  if (u.pathname !== '/') return rendre('', 'text/plain', 404);
  const [cle, page, traceurs] = ['cle', 'page', 'traceurs'].map((n) => u.searchParams.get(n));
  const local = { ...pages[page], consentEndpoint: `/registre/${cle}` };
  // `tete` : comme les fournisseurs le demandent, une balise `async` ou un petit
  // script qui en ajoute une. `tard` : ajoutes par un gestionnaire de balises.
  const injecter = (t) => `(function(){var s=document.createElement('script');s.async=true;s.src=${JSON.stringify(ADRESSES[t])};document.head.appendChild(s)})();`;
  const balises = traceurs.split(',').map((t) => (u.searchParams.get('pose') === 'tard' ? `<script>addEventListener('load',function(){${injecter(t)}})</script>`
    : t === 'meta' ? `<script>${injecter(t)}</script>` : `<script async src="${ADRESSES[t]}"></script>`)).join('');
  rendre(`<!doctype html><html lang="fr"><head><title>Essai</title><script>window.__pratcomPrivacyLocal=${JSON.stringify(local)}</script>`
    + `<script ${strategie} src="/privacy.js" data-mode="local" data-client="site-essai"></script>${balises}</head><body><p>Site fictif</p><input name="nom"></body></html>`);
});
await new Promise((ok) => serveur.listen(0, '127.0.0.1', ok));
const chrome = await ouvrirChrome(serveur.address().port);

const scenarios = {
  async 'un seul preset coche : aucun autre traceur ne part avant le choix'({ ouvrir }) {
    const o = await ouvrir('meta', 'ga,meta,hotjar,bing', 'tard');
    await pause(300);
    assert.deepEqual(o.vus, [], 'rien avant le choix');
    await o.cliquer('.ppc-btn', PERSONNALISER);
    await o.cliquer('.ppc-switch', MARKETING);
    await o.cliquer('.ppc-btn', 2);
    await o.jusqua('les deux traceurs marketing', () => o.vus.length === 2);
    await pause(200);
    assert.deepEqual([...o.vus].sort(), ['bing', 'meta'], 'marketing seulement');
  },
  async 'balises posees dans la page : aucune ne s execute avant le choix'({ ouvrir }) {
    const o = await ouvrir('meta', 'ga,meta,hotjar,bing');
    await pause(500);
    assert.equal(await o.evaluer('window.executes||0'), 0);
    assert.equal(await o.temoins(), 'PHPSESSID _gallery');
    await o.cliquer('.ppc-btn', ACCEPTER);
    await o.jusqua('les quatre liberes', () => o.evaluer('window.executes===4'));
  },
  async 'retrait complet : temoins effaces, scripts arretes, preuve inscrite'({ ouvrir, registre }) {
    const o = await ouvrir('aucun', 'ga,meta');
    await o.cliquer('.ppc-btn', ACCEPTER);
    await o.jusqua('les temoins poses', async () => /_fbp.*_ga_BANC1/.test(await o.temoins()));
    const avant = o.charges();
    await o.cliquer('.ppc-manage');
    await o.cliquer('.ppc-btn', REFUSER);
    await o.jusqua('un rechargement', () => o.charges() > avant);
    await pause(1200);
    assert.equal(o.charges(), avant + 1, 'une seule fois');
    assert.equal(await o.evaluer('window.executes||0'), 0, 'aucun traceur relance apres le retrait');
    assert.equal(await o.temoins(), 'PHPSESSID _gallery pratcom_consent', 'temoins du site gardes');
    assert.deepEqual(registre.lignes.map((l) => l.action), ['accept_all', 'withdraw']);
    assert.deepEqual(registre.lignes[1].choices, { statistics: false, marketing: false, preferences: false });
    assert.equal(await o.evaluer("JSON.stringify([].slice.call(dataLayer).filter(function(a){return a[0]==='consent'&&a[1]==='update'}).pop()[2].analytics_storage)"), '"denied"');
  },
  async 'retrait partiel : la categorie gardee continue'({ ouvrir, registre }) {
    const o = await ouvrir('aucun', 'ga,meta', 'tard');
    await o.cliquer('.ppc-btn', ACCEPTER);
    await o.jusqua('les temoins poses', async () => /_fbp.*_ga_BANC1/.test(await o.temoins()));
    const avant = o.charges();
    await o.cliquer('.ppc-manage');
    await o.cliquer('.ppc-btn', PERSONNALISER);
    await o.cliquer('.ppc-switch', MARKETING);
    await o.cliquer('.ppc-btn', 2);
    await o.jusqua('un rechargement', () => o.charges() > avant);
    await o.jusqua('Analytics relance', () => o.vus.filter((t) => t === 'ga').length === 2);
    await pause(400);
    assert.equal(o.vus.filter((t) => t === 'meta').length, 1, 'Meta arrete');
    const t = await o.temoins();
    assert.ok(t.includes('_ga') && !t.includes('_fbp'), t);
    assert.equal(registre.lignes.at(-1).action, 'withdraw');
  },
  async 'page touchee : jamais rechargee, temoins effaces quand meme'({ ouvrir }) {
    const o = await ouvrir('aucun', 'ga,meta');
    await o.cliquer('.ppc-btn', ACCEPTER);
    await o.jusqua('les temoins poses', async () => (await o.temoins()).includes('_fbp'));
    await o.cliquer('input[name=nom]');
    await o.evaluer("document.querySelector('input[name=nom]').value='Texte en cours'");
    const avant = o.charges();
    await o.cliquer('.ppc-manage');
    await o.cliquer('.ppc-btn', REFUSER);
    await pause(2600);
    assert.equal(o.charges(), avant, 'la saisie reste');
    assert.equal(await o.evaluer("document.querySelector('input[name=nom]').value"), 'Texte en cours');
    await o.aller(o.adresse);
    await pause(300);
    assert.equal(await o.temoins(), 'PHPSESSID _gallery pratcom_consent', 'page suivante propre');
  },
  async 'temoins d un preset hors de la liste de base'({ ouvrir }) {
    const o = await ouvrir('jetpack', 'jetpack');
    await pause(200);
    assert.equal(await o.evaluer('window.executes||0'), 0);
    await o.cliquer('.ppc-btn', ACCEPTER);
    await o.jusqua('tk_ai pose', async () => (await o.temoins()).includes('tk_ai'));
    const avant = o.charges();
    await o.cliquer('.ppc-manage');
    await o.cliquer('.ppc-btn', REFUSER);
    await o.jusqua('un rechargement', () => o.charges() > avant);
    await pause(300);
    assert.ok(!(await o.temoins()).includes('tk_ai'));
  },
  async 'registre en panne : le retrait a lieu, la preuve est rejouee'({ ouvrir, registre }) {
    const o = await ouvrir('aucun', 'meta');
    await o.cliquer('.ppc-btn', ACCEPTER);
    await o.jusqua('_fbp pose', async () => (await o.temoins()).includes('_fbp'));
    registre.code = 500;
    const avant = o.charges();
    await o.cliquer('.ppc-manage');
    await o.cliquer('.ppc-btn', REFUSER);
    await o.jusqua('un rechargement', () => o.charges() > avant);
    await o.jusqua('une premiere relance, refusee elle aussi', () => registre.lignes.length === 3);
    assert.ok(!(await o.temoins()).includes('_fbp'));
    registre.code = 201;
    const n = registre.lignes.length;
    await o.aller(o.adresse);
    await o.jusqua('la preuve rejouee', () => registre.lignes.length > n);
    assert.equal(registre.lignes.at(-1).action, 'withdraw');
    // La page retire la preuve de sa file quand la reponse arrive, pas avant.
    await o.jusqua('la file videe', () => o.evaluer("localStorage.getItem('pratcom_consent_attente_site-essai')===null"));
    await o.aller(o.adresse);
    await pause(400);
    assert.equal(registre.lignes.length, n + 1, 'une preuve recue n est pas rejouee');
  },
  async 'refus initial : pas un retrait, pas de rechargement'({ ouvrir, registre }) {
    const o = await ouvrir('aucun', 'ga,meta');
    await o.evaluer("document.cookie='_gid=reste;path=/;max-age=999'"); // pose avant la banniere
    await o.cliquer('.ppc-btn', REFUSER);
    await pause(600);
    assert.equal(o.charges(), 1);
    assert.equal(await o.evaluer('window.executes||0'), 0);
    assert.equal(await o.temoins(), 'PHPSESSID _gallery pratcom_consent');
    assert.deepEqual(registre.lignes.map((l) => l.action), ['refuse_all']);
  },
  async 'portee du oui : simple sur un site libre, entiere avec le loader de Connect'({ ouvrir }) {
    for (const [page, rev, texte] of [['aucun', 1, /Données agrégées/], ['connecte', 2, /reliés à votre dossier/]]) {
      const o = await ouvrir(page, 'ga');
      await o.cliquer('.ppc-btn', PERSONNALISER);
      assert.match(await o.evaluer(`document.querySelectorAll('.ppc-cat-desc')[${STATISTIQUES}].textContent`), texte);
      await o.cliquer('.ppc-btn', 1);
      const c = JSON.parse(await o.jusqua('le choix', () => o.evaluer("localStorage.getItem('pratcom_consent_site-essai')")));
      assert.equal(c.rev, rev, page);
      await o.evaluer("localStorage.clear()");
    }
  },
};

let echecs = 0, ok = 0;
async function jouer([nom, fn], i) {
  const cle = `s${i}`, registre = { code: 201, lignes: [] };
  registres.set(cle, registre);
  const v = await chrome.visiteur();
  try {
    await fn({
      registre,
      ouvrir: async (page, traceurs, pose = 'tete') => {
        const adresse = `http://www.site.test/?cle=${cle}&page=${page}&traceurs=${traceurs}&pose=${pose}`;
        const o = await v.onglet(adresse);
        await o.jusqua('la banniere', () => o.evaluer("!!document.querySelector('.ppc-btn')"));
        return Object.assign(o, { adresse });
      },
    });
    ok++;
    console.log(`  ok    ${nom}`);
  } catch (e) {
    echecs++;
    console.log(`  ECHEC ${nom}\n        ${String(e.message).split('\n').join('\n        ')}`);
  } finally { await v.fermer().catch(() => {}); }
}
const choisis = Object.entries(scenarios).filter(([nom]) => nom.includes(scenario));
const file = choisis.map((s, i) => [s, i]);
await Promise.all([0, 1, 2, 3].map(async () => { for (let s; (s = file.shift());) await jouer(...s); }));
await chrome.fermer();
serveur.closeAllConnections();
serveur.close();
console.log(`Banniere dans Chrome : ${ok} scenario(s) OK, ${echecs} echec(s).`);
process.exitCode = echecs || !ok ? 1 : 0;
