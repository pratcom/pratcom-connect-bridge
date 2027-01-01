/**
 * Un vrai Chrome sans interface, sans paquet ni réseau : tout nom est envoyé au
 * serveur local du banc, et toute requête HTTPS reçoit une réponse fabriquée.
 * Chrome : variable CHROME, sinon celui du poste. Absent : SKIP EXPLICITE en
 * local, échec sur GitHub.
 */
import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

export const pause = (ms) => new Promise((ok) => setTimeout(ok, ms));

/** Les faux traceurs posent leurs témoins et les REPOSENT tant qu'ils tournent. */
const poser = (noms) => `window.executes=(window.executes||0)+1;(function(){var d=location.hostname.replace(/^www\\./,'');var f=function(){${noms
  .map((n) => `document.cookie=${JSON.stringify(n)}+'=1;path=/;max-age=99999;domain=.'+d;`).join('')}};f();setInterval(f,40)})();`;
const TRACEURS = [
  ['ga', 'googletagmanager.com/gtag/js', ['_ga', '_ga_BANC1', '_gid']],
  ['meta', 'connect.facebook.net', ['_fbp']],
  ['jetpack', 'stats.wp.com', ['tk_ai']],
  ['hotjar', 'static.hotjar.com', ['_hjSession_1']],
  ['bing', 'bat.bing.com', ['_uetsid']],
];

export async function ouvrirChrome(port) {
  const exe = [process.env.CHROME, '/usr/bin/google-chrome', '/usr/bin/google-chrome-stable', '/usr/bin/chromium',
    process.env.ProgramFiles && join(process.env.ProgramFiles, 'Google/Chrome/Application/chrome.exe')].find((c) => c && existsSync(c));
  if (!exe) {
    console.log('SKIP EXPLICITE : aucun Chrome sur ce poste, poser CHROME=<chemin>.');
    process.exit(process.env.GITHUB_ACTIONS ? 1 : 2);
  }
  const profil = mkdtempSync(join(tmpdir(), 'banniere-'));
  const chrome = spawn(exe, ['--headless=new', '--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-extensions',
    '--disable-background-networking', '--disable-popup-blocking', '--no-proxy-server', '--remote-debugging-pipe',
    '--disable-features=HttpsUpgrades,HttpsFirstBalancedMode', `--user-data-dir=${profil}`,
    `--host-resolver-rules=MAP *.test 127.0.0.1:${port}, MAP * ~NOTFOUND`, 'about:blank'],
  { stdio: ['ignore', 'ignore', 'ignore', 'pipe', 'pipe'] });
  const attentes = new Map(), ecoutes = new Map();
  let reste = '', numero = 0;
  chrome.stdio[3].on('error', () => {});
  chrome.stdio[4].setEncoding('utf8').on('data', (d) => {
    const recus = (reste + d).split('\0');
    reste = recus.pop();
    for (const m of recus.map((x) => JSON.parse(x))) {
      if (m.id) { const a = attentes.get(m.id); attentes.delete(m.id); if (m.error) a.rate(new Error(m.error.message)); else a.ok(m.result); }
      else ecoutes.get(m.sessionId)?.(m);
    }
  });
  const cdp = (method, params = {}, sessionId) => new Promise((ok, rate) => {
    attentes.set(++numero, { ok, rate });
    chrome.stdio[3].write(JSON.stringify({ id: numero, method, params, sessionId }) + '\0');
  });

  /** Un visiteur neuf (témoins et stockage à lui) sur une page. */
  async function visiteur() {
    const { browserContextId } = await cdp('Target.createBrowserContext');
    const onglets = [];
    async function onglet(url) {
      const { targetId } = await cdp('Target.createTarget', { url: 'about:blank', browserContextId });
      const { sessionId } = await cdp('Target.attachToTarget', { targetId, flatten: true });
      const vus = [];
      let charges = 0;
      ecoutes.set(sessionId, (m) => {
        if (m.method === 'Page.loadEventFired') charges++;
        if (m.method !== 'Fetch.requestPaused') return;
        const { requestId, request } = m.params;
        if (request.url.startsWith('http://')) { cdp('Fetch.continueRequest', { requestId }, sessionId).catch(() => {}); return; }
        const t = TRACEURS.find(([, motif]) => request.url.includes(motif));
        if (t) vus.push(t[0]);
        cdp('Fetch.fulfillRequest', { requestId, responseCode: 200, responseHeaders: [{ name: 'content-type', value: 'text/javascript' }],
          body: Buffer.from(t ? poser(t[2]) : '').toString('base64') }, sessionId).catch(() => {});
      });
      await cdp('Fetch.enable', { patterns: [{ urlPattern: '*' }] }, sessionId);
      await cdp('Page.enable', {}, sessionId);
      const evaluer = async (code) => {
        const r = await cdp('Runtime.evaluate', { expression: code, awaitPromise: true, returnByValue: true }, sessionId);
        if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description ?? r.exceptionDetails.text);
        return r.result.value;
      };
      const jusqua = async (quoi, essai, delai = 8000) => {
        const fin = Date.now() + delai;
        for (;;) {
          let v = null;
          try { v = await essai(); } catch { /* page en route */ }
          if (v) return v;
          if (Date.now() > fin) throw new Error(`jamais arrivé : ${quoi}`);
          await pause(40);
        }
      };
      const o = {
        vus, evaluer, jusqua,
        charges: () => charges,
        aller: async (u) => { const n = charges; await cdp('Page.navigate', { url: u }, sessionId); await jusqua('page chargée', () => charges > n); },
        temoins: () => evaluer("document.cookie.split('; ').map(function(c){return c.split('=')[0]}).filter(Boolean).sort().join(' ')"),
        /** Un vrai clic de souris, au centre de l'élément. */
        cliquer: async (selecteur, rang = 0) => {
          const p = await jusqua(selecteur, () => evaluer(`(function(){var e=document.querySelectorAll(${JSON.stringify(selecteur)})[${rang}];if(!e)return null;e.scrollIntoView({block:'center'});var r=e.getBoundingClientRect();return r.width?{x:r.x+r.width/2,y:r.y+r.height/2}:null})()`));
          for (const type of ['mousePressed', 'mouseReleased']) await cdp('Input.dispatchMouseEvent', { type, ...p, button: 'left', clickCount: 1 }, sessionId);
        },
        image: async () => Buffer.from((await cdp('Page.captureScreenshot', {}, sessionId)).data, 'base64'),
      };
      onglets.push(targetId);
      if (url) await o.aller(url);
      return o;
    }
    return { onglet, fermer: () => cdp('Target.disposeBrowserContext', { browserContextId }) };
  }
  return {
    visiteur,
    fermer: async () => {
      const fini = new Promise((ok) => chrome.once('exit', ok));
      cdp('Browser.close').catch(() => {});
      await Promise.race([fini, pause(1500)]);
      for (const flux of [chrome.stdio[3], chrome.stdio[4]]) flux.destroy();
      chrome.kill();
      chrome.unref(); // sous Windows, l'annonce de sa fin peut tarder d'une minute
      try { rmSync(profil, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 }); } catch { /* profil encore tenu */ }
    },
  };
}
