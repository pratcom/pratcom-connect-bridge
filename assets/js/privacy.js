/*! Pratcom Connect Privacy. Copie produite par un outil : NE PAS MODIFIER A LA MAIN.
 * Source : connect-chat, public/privacy.js (commentaires retires, ils sont dans la source).
 * commit-source: e9dc1046436848edf05947e560ccb522b164e2c4
 * sha256-source: cb4f7b23be7ff90bf6f2af5fa5dcd6b1c00919e5182f37205e641759ef92694d
 * sha256-corps: b3eb374660dfefb4c3163b223890f31ffbdf1c6469799a8efe230645c1c9638a
 * Ecarts voulus avec la source (3), et facon de refaire la copie :
 * tests/outils/copier-privacy.mjs du depot pratcom-connect-bridge.
 */
(function () {
  'use strict';
  var DEFAULT_TEXTS = {
    fr: {
      poweredBy: 'Propulsé par Pratcom Connect',
      noCookies: 'Ce site ne dépose aucun témoin au-delà des strictement nécessaires.',
      title: 'Votre vie privée',
      description: 'Ce site utilise des témoins (cookies) : certains sont nécessaires au fonctionnement du site, d’autres servent à mesurer l’audience ou à personnaliser le contenu. Vous pouvez accepter, refuser ou personnaliser ces choix, et les modifier à tout moment.',
      acceptAll: 'Tout accepter', refuseAll: 'Tout refuser', customize: 'Personnaliser',
      confirm: 'Confirmer mes choix', manage: 'Gérer mes témoins', policyLabel: 'Politique de confidentialité',
      close: 'Fermer', footer: '',
      recordLabel: 'Demander mon dossier de consentement', recordIdLabel: 'ID de consentement',
      cookieTable: { show: 'Afficher les témoins ({n})', hide: 'Masquer les témoins', headName: 'Nom', headDomain: 'Domaine', headExpiry: 'Expiration', headDesc: 'Description' },
      embed: { blocked: 'Contenu {provider} bloqué', desc: 'Ce contenu est masqué tant que vous n’avez pas accepté les témoins « {cat} ».', activate: 'Activer et afficher' },
      categories: {
        necessary: { label: 'Nécessaires', desc: 'Indispensables au fonctionnement du site. Toujours actifs : ils ne servent jamais à vous suivre.' },
        statistics: { label: 'Analytiques', desc: 'Nous aident à comprendre comment le site est utilisé afin de l’améliorer. Un identifiant aléatoire relie vos pages vues, vos clics et vos visites ; si vous laissez vos coordonnées sur le site, ils sont reliés à votre dossier.' },
        marketing: { label: 'Marketing', desc: 'Permettent d’afficher des publicités pertinentes et d’en mesurer l’efficacité. Peuvent vous suivre d’un site à l’autre.' },
        preferences: { label: 'Préférences', desc: 'Mémorisent vos préférences (langue, région) pour personnaliser votre expérience.' }
      }
    },
    en: {
      poweredBy: 'Powered by Pratcom Connect',
      noCookies: 'This site sets no cookies beyond those strictly necessary.',
      title: 'Your privacy',
      description: 'This site uses cookies: some are necessary for the site to work, others help us measure traffic or personalize content. You can accept, decline or customize these choices, and change them anytime.',
      acceptAll: 'Accept all', refuseAll: 'Decline all', customize: 'Customize',
      confirm: 'Confirm my choices', manage: 'Manage cookies', policyLabel: 'Privacy Policy',
      close: 'Close', footer: '',
      recordLabel: 'Request my consent record', recordIdLabel: 'Consent ID',
      cookieTable: { show: 'Show cookies ({n})', hide: 'Hide cookies', headName: 'Name', headDomain: 'Domain', headExpiry: 'Expiry', headDesc: 'Description' },
      embed: { blocked: '{provider} content blocked', desc: 'This content stays hidden until you accept “{cat}” cookies.', activate: 'Enable and show' },
      categories: {
        necessary: { label: 'Necessary', desc: 'Essential for the site to function. Always on: never used to track you.' },
        statistics: { label: 'Analytics', desc: 'Help us understand how the site is used so we can improve it. A random identifier links your page views, clicks and visits; if you leave your contact details on the site, they are linked to your file.' },
        marketing: { label: 'Marketing', desc: 'Used to show relevant ads and measure their performance. May track you across websites.' },
        preferences: { label: 'Preferences', desc: 'Remember your preferences (language, region) to personalize your experience.' }
      }
    },
    es: {
      poweredBy: 'Con tecnología de Pratcom Connect',
      noCookies: 'Este sitio no instala cookies más allá de las estrictamente necesarias.',
      title: 'Su privacidad',
      description: 'Este sitio utiliza cookies: algunas son necesarias para su funcionamiento y otras sirven para medir la audiencia o personalizar el contenido. Usted puede aceptar, rechazar o personalizar estas opciones y modificarlas en cualquier momento.',
      acceptAll: 'Aceptar todo', refuseAll: 'Rechazar todo', customize: 'Personalizar',
      confirm: 'Confirmar mis opciones', manage: 'Gestionar mis cookies', policyLabel: 'Política de privacidad',
      close: 'Cerrar', footer: '',
      recordLabel: 'Solicitar mi registro de consentimiento', recordIdLabel: 'ID de consentimiento',
      cookieTable: { show: 'Mostrar cookies ({n})', hide: 'Ocultar cookies', headName: 'Nombre', headDomain: 'Dominio', headExpiry: 'Vencimiento', headDesc: 'Descripción' },
      embed: { blocked: 'Contenido de {provider} bloqueado', desc: 'Este contenido permanece oculto hasta que usted acepte las cookies de «{cat}».', activate: 'Activar y mostrar' },
      categories: {
        necessary: { label: 'Necesarias', desc: 'Esenciales para el funcionamiento del sitio. Siempre activas: nunca se utilizan para rastrear su actividad.' },
        statistics: { label: 'Analíticas', desc: 'Nos ayudan a entender cómo se utiliza el sitio para mejorarlo. Un identificador aleatorio relaciona sus páginas vistas, sus clics y sus visitas; si deja sus datos de contacto en el sitio, se relacionan con su expediente.' },
        marketing: { label: 'Marketing', desc: 'Permiten mostrar anuncios pertinentes y medir su eficacia. Pueden rastrear su actividad de un sitio a otro.' },
        preferences: { label: 'Preferencias', desc: 'Recuerdan sus preferencias (idioma, región) para personalizar su experiencia.' }
      }
    }
  };
  if (typeof window === 'undefined' && typeof module === 'object' && module.exports) {
    module.exports = DEFAULT_TEXTS;
    return;
  }
  var SUPPORTED_LANGUAGES = ["fr","en","es"];
  var LANGUES_SUPPORTEES = SUPPORTED_LANGUAGES;
  var LANGUE_PAR_DEFAUT = SUPPORTED_LANGUAGES[0];
  var LANGUES_DE_BASE = ["fr","en"];
  function ordreLangues(demandee, defaut, actives) {
      if (defaut === void 0) { defaut = LANGUE_PAR_DEFAUT; }
      var permises = actives || LANGUES_SUPPORTEES;
      return [demandee, defaut, LANGUE_PAR_DEFAUT].concat(actives || LANGUES_DE_BASE)
          .filter(function (l, i, liste) { return typeof l === 'string' && permises.indexOf(l) !== -1 && liste.indexOf(l) === i; });
  }
  function resoudreTexte(document, demandee, defaut, actives) {
      if (defaut === void 0) { defaut = LANGUE_PAR_DEFAUT; }
      if (!document || typeof document !== 'object' || Array.isArray(document))
          return '';
      for (var _i = 0, _a = ordreLangues(demandee, defaut, actives); _i < _a.length; _i++) {
          var l = _a[_i];
          if (!Object.prototype.hasOwnProperty.call(document, l))
              continue;
          var v = document[l];
          if (typeof v === 'string' && v)
              return v;
      }
      return '';
  }
  function languePublique(demandee, defaut, actives) {
      if (defaut === void 0) { defaut = LANGUE_PAR_DEFAUT; }
      return ordreLangues(demandee, defaut, actives)[0] || LANGUE_PAR_DEFAUT;
  }
  function langueSupportee(valeur) {
      return typeof valeur === 'string' && LANGUES_SUPPORTEES.some(function (langue) { return langue === valeur; });
  }
  function normaliserLangue(valeur, repli) {
      if (repli === void 0) { repli = LANGUE_PAR_DEFAUT; }
      return langueSupportee(valeur) ? valeur : repli;
  }
  function languesEspace(settings, defaut) {
      var s = settings && typeof settings === 'object' && !Array.isArray(settings) ? settings : {};
      var defaultLang = normaliserLangue(s.defaultLang === undefined ? defaut : s.defaultLang);
      var attribuees = Array.isArray(s.langues) ? s.langues : LANGUES_DE_BASE.slice();
      return {
          supported: LANGUES_SUPPORTEES.filter(function (l) { return attribuees.indexOf(l) !== -1 || l === defaultLang; }),
          defaultLang: defaultLang,
      };
  }
  if (window.__pratcomPrivacyLoaded) return;
  window.__pratcomPrivacyLoaded = true;
  var script = document.currentScript;
  var slug = script && (script.getAttribute('data-client') || script.getAttribute('data-workspace-slug'));
  var LOCAL = null;
  try {
    if (script && script.getAttribute('data-mode') === 'local'
      && window.__pratcomPrivacyLocal && window.__pratcomPrivacyLocal.config) {
      LOCAL = window.__pratcomPrivacyLocal;
    }
  } catch (e) {}
  if (!slug) {
    if (LOCAL) { slug = 'local'; }
    else { console.warn('[Pratcom Privacy] attribut data-client manquant'); return; }
  }
  var API;
  try { API = new URL(script.src).origin; } catch (e) { API = 'https://cdn.pratcom.net'; }
  window.__pratcomPrivacy = window.__pratcomPrivacy || {};
  window.__pratcomPrivacy.present = true;
  window.__pratcomPrivacy.gateResolved = false;
  function resolveGate() {
    if (window.__pratcomPrivacy.gateResolved) return;
    window.__pratcomPrivacy.gateResolved = true;
    try { window.dispatchEvent(new CustomEvent('pratcom:privacy:resolved')); } catch (e) {}
  }
  var TRACKERS = [
    { id: 'ga4', category: 'statistics', patterns: ['googletagmanager.com/gtag/js', 'google-analytics.com'] },
    { id: 'gtm', category: 'marketing', patterns: ['googletagmanager.com/gtm.js'] },
    { id: 'google-ads', category: 'marketing', patterns: ['googleadservices.com', 'doubleclick.net', 'googlesyndication.com'] },
    { id: 'meta-pixel', category: 'marketing', patterns: ['connect.facebook.net'] },
    { id: 'hotjar', category: 'statistics', patterns: ['static.hotjar.com', 'script.hotjar.com'] },
    { id: 'clarity', category: 'statistics', patterns: ['clarity.ms'] },
    { id: 'linkedin-insight', category: 'marketing', patterns: ['snap.licdn.com'] },
    { id: 'tiktok-pixel', category: 'marketing', patterns: ['analytics.tiktok.com'] },
    { id: 'bing-uet', category: 'marketing', patterns: ['bat.bing.com'] },
    { id: 'pinterest-tag', category: 'marketing', patterns: ['s.pinimg.com/ct/'] },
    { id: 'hubspot', category: 'marketing', patterns: ['hs-scripts.com', 'hs-analytics.net', 'hsadspixel.net'] },
    { id: 'x-pixel', category: 'marketing', patterns: ['static.ads-twitter.com'] },
    { id: 'snapchat-pixel', category: 'marketing', patterns: ['sc-static.net/scevent'] }
  ];
  var EMBEDS = [
    { id: 'youtube', category: 'marketing', label: 'YouTube', patterns: ['youtube.com/embed/', 'youtube-nocookie.com/embed/', 'youtu.be/'] },
    { id: 'google-maps', category: 'marketing', label: 'Google Maps', patterns: ['google.com/maps/embed', 'maps.google.', '/maps/embed'] },
    { id: 'vimeo', category: 'marketing', label: 'Vimeo', patterns: ['player.vimeo.com'] },
    { id: 'facebook', category: 'marketing', label: 'Facebook', patterns: ['facebook.com/plugins/', 'facebook.com/v'] },
    { id: 'instagram', category: 'marketing', label: 'Instagram', patterns: ['instagram.com/embed'] },
    { id: 'twitter', category: 'marketing', label: 'X (Twitter)', patterns: ['platform.twitter.com', 'twitter.com/widgets', 'twitframe.com'] },
    { id: 'tiktok', category: 'marketing', label: 'TikTok', patterns: ['tiktok.com/embed', 'tiktok.com/player'] },
    { id: 'spotify', category: 'marketing', label: 'Spotify', patterns: ['open.spotify.com/embed'] }
  ];
  var LS_CONSENT = 'pratcom_consent_' + slug;
  var LS_ANON = 'pratcom_anon_id';
  var REVISION_CFG = 2;
  var LS_CFG = 'pratcom_privacy_cfg' + REVISION_CFG + '_' + slug;
  try { localStorage.removeItem('pratcom_privacy_cfg_' + slug); } catch (e) {}
  var LS_ATTENTE = 'pratcom_consent_attente_' + slug;
  var MAX_ATTENTE = 10;
  var MAX_TENTATIVES = 5;
  function lireAttente() {
    try {
      var a = JSON.parse(localStorage.getItem(LS_ATTENTE) || '[]');
      return a && a.length !== undefined ? a : [];
    } catch (e) { return []; }
  }
  function ecrireAttente(liste) {
    try {
      if (liste && liste.length) localStorage.setItem(LS_ATTENTE, JSON.stringify(liste));
      else localStorage.removeItem(LS_ATTENTE);
    } catch (e) {}
  }
  function mettreEnAttente(corps) {
    var liste = lireAttente();
    liste.push({ corps: corps, tentatives: 0 });
    while (liste.length > MAX_ATTENTE) liste.shift();
    ecrireAttente(liste);
  }
  function rejouerConsentements() {
    var liste = lireAttente();
    if (!liste.length) return;
    var garde = [];
    for (var i = 0; i < liste.length; i++) {
      var e = liste[i];
      e.tentatives = (e.tentatives || 0) + 1;
      if (e.tentatives <= MAX_TENTATIVES) { garde.push(e); rejouerUn(e); }
    }
    ecrireAttente(garde);
  }
  function rejouerUn(entree) {
    post('/consent', entree.corps, function (ok) {
      if (ok) oterDeLAttente(entree.corps);
    });
  }
  function oterDeLAttente(corps) {
    var liste = lireAttente(), reste = [];
    for (var i = 0; i < liste.length; i++) {
      var c = liste[i] && liste[i].corps;
      if (!c || c.clientTs !== corps.clientTs) reste.push(liste[i]);
    }
    ecrireAttente(reste);
  }
  var consent = null;
  var consentLu = null;
  function relireConsentement() {
    try {
      var brut = localStorage.getItem(LS_CONSENT);
      if (brut !== consentLu) {
        consentLu = brut;
        consent = null;
        consent = JSON.parse(brut || 'null');
      }
    } catch (e) {}
    var partage = consent && consentSharing() ? sharedCookieRead() : null;
    if (partage && partage.ts > consent.ts) {
      enregistrerConsentement(partage);
      writeContractCookie(consent);
    }
  }
  function enregistrerConsentement(c) {
    consent = c;
    try {
      localStorage.setItem(LS_CONSENT, JSON.stringify(c));
      consentLu = localStorage.getItem(LS_CONSENT);
    } catch (e) {}
  }
  var REVISION_STATISTIQUES = 2;
  function ouiDepasse(c) {
    return !!(consentValid(c) && c.choices && c.choices.statistics === true && !(c.rev >= REVISION_STATISTIQUES));
  }
  function mesureDetaillee() {
    if (!window.__pratcomMesure) return false;
    if (window.__pratcomConnect && window.__pratcomConnect.mesure === false) return false;
    try { return !document.querySelector('script[data-pratcom-mesure-off]'); } catch (e) { return true; }
  }
  function choixEnVigueur() {
    relireConsentement();
    if (!consentValid(consent)) return null;
    if (!ouiDepasse(consent) || !mesureDetaillee()) return consent.choices;
    var out = {};
    for (var k in consent.choices) if (Object.prototype.hasOwnProperty.call(consent.choices, k)) out[k] = consent.choices[k];
    out.statistics = false;
    return out;
  }
  relireConsentement();
  var CK_SHARED = 'pratcom_consent_shared_' + slug;
  function sharedCookieRead() {
    try {
      var m = document.cookie.match(
        new RegExp('(?:^|;\\s*)' + CK_SHARED.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)')
      );
      if (!m) return null;
      var parsed = JSON.parse(decodeURIComponent(m[1]));
      if (!parsed || typeof parsed !== 'object' || !parsed.choices || !parsed.expiresAt) return null;
      return parsed;
    } catch (e) { return null; }
  }
  function sharedCookieWrite(value, domain, months) {
    try {
      if (!domain) return;
      document.cookie = CK_SHARED + '=' + encodeURIComponent(JSON.stringify(value)) +
        ';path=/;domain=' + domain +
        ';max-age=' + (months * 2628000) +
        ';SameSite=Lax' + (location.protocol === 'https:' ? ';Secure' : '');
    } catch (e) {}
  }
  function consentSharing() {
    var s = config && config.settings;
    if (!s || s.consentScope !== 'parent-domain') return null;
    var d = typeof s.consentDomain === 'string' ? s.consentDomain : '';
    return /^\.[a-z0-9-]+(\.[a-z0-9-]+)+$/i.test(d) ? d.toLowerCase() : null;
  }
  function consentValid(c) { return !!(c && c.expiresAt && Date.now() < c.expiresAt); }
  function isGranted(cat) {
    if (cat === 'necessary') return true;
    relireConsentement();
    return !!(consentValid(consent) && consent.choices && consent.choices[cat] === true);
  }
  window.__pratcomPrivacy.hasConsent = function (categorie) {
    return window.__pratcomPrivacy.gateResolved === true && isGranted(categorie);
  };
  function anonId() {
    var id = null;
    try { id = localStorage.getItem(LS_ANON); } catch (e) {}
    if (!id) {
      id = 'a-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
      try { localStorage.setItem(LS_ANON, id); } catch (e) {}
    }
    return id;
  }
  var nativeCreate = document.createElement.bind(document);
  var blockedScripts = [];
  function categoryFor(src) {
    if (!src) return null;
    for (var i = 0; i < TRACKERS.length; i++) {
      for (var j = 0; j < TRACKERS[i].patterns.length; j++) {
        if (src.indexOf(TRACKERS[i].patterns[j]) !== -1) return TRACKERS[i].category;
      }
    }
    return null;
  }
  var chargees = {};
  function shouldBlock(src) {
    var cat = categoryFor(String(src || ''));
    if (!cat) return null;
    if (!isGranted(cat)) return cat;
    chargees[cat] = true;
    return null;
  }
  var mo = new MutationObserver(function (muts) {
    for (var i = 0; i < muts.length; i++) {
      var nodes = muts[i].addedNodes;
      for (var j = 0; j < nodes.length; j++) {
        var n = nodes[j];
        if (n.tagName === 'SCRIPT' && n.src) {
          var cat = shouldBlock(n.src);
          if (cat) {
            blockedScripts.push({ src: n.src, category: cat });
            n.type = 'text/plain';
            n.setAttribute('data-pratcom-blocked', cat);
            try { n.removeAttribute('src'); } catch (e) {}
            if (n.parentNode) n.parentNode.removeChild(n);
          }
        } else if (n.tagName === 'IFRAME') {
          maybeBlockEmbed(n);
        }
      }
    }
  });
  mo.observe(document.documentElement, { childList: true, subtree: true });
  document.createElement = function (tag) {
    var el = nativeCreate.apply(document, arguments);
    if (String(tag).toLowerCase() === 'script') {
      try {
        var proto = Object.getOwnPropertyDescriptor(HTMLScriptElement.prototype, 'src');
        Object.defineProperty(el, 'src', {
          configurable: true,
          get: function () { return proto.get.call(el); },
          set: function (v) {
            var cat = shouldBlock(v);
            if (cat) {
              blockedScripts.push({ src: String(v), category: cat });
              el.type = 'text/plain';
              el.setAttribute('data-pratcom-blocked', cat);
              return;
            }
            proto.set.call(el, v);
          }
        });
      } catch (e) {}
    }
    return el;
  };
  function releaseTagged(categories) {
    var tagged = document.querySelectorAll('script[type="text/plain"][data-pratcom-consent]');
    for (var k = 0; k < tagged.length; k++) {
      var t = tagged[k];
      if (categories.indexOf(t.getAttribute('data-pratcom-consent')) !== -1) {
        chargees[t.getAttribute('data-pratcom-consent')] = true;
        var ns = nativeCreate('script');
        var dsrc = t.getAttribute('data-src') || t.getAttribute('src');
        if (dsrc) { ns.async = true; ns.src = dsrc; } else { ns.text = t.text || t.textContent; }
        t.parentNode.replaceChild(ns, t);
      }
    }
  }
  function release(categories) {
    var remaining = [];
    for (var i = 0; i < blockedScripts.length; i++) {
      var b = blockedScripts[i];
      if (categories.indexOf(b.category) !== -1) {
        var s = nativeCreate('script');
        s.async = true;
        s.src = b.src;
        (document.head || document.documentElement).appendChild(s);
      } else { remaining.push(b); }
    }
    blockedScripts = remaining;
    releaseTagged(categories);
    try { window.dispatchEvent(new CustomEvent('pratcom:consent', { detail: { granted: categories } })); } catch (e) {}
    restoreEmbeds();
  }
  var TEMOINS = {
    'ga4': /^(_ga(_[A-Z0-9]+)?|_gid|_gat(_.+)?|_dc_gtm_.+|__utm[abctvxz])$/,
    'gtm': null,
    'google-ads': /^(_gcl_[a-z]{2}|_gac_.+|__gads|__gpi|__eoi)$/,
    'meta-pixel': /^_fb[pc]$/,
    'hotjar': /^_hj[A-Za-z]+(_\d+)?$/,
    'clarity': /^(_clck|_clsk|_cltk)$/,
    'linkedin-insight': /^(li_fat_id|li_giant|li_adsId|ln_or)$/,
    'tiktok-pixel': /^(_ttp|_tt_enable_cookie|ttcsid(_.+)?|tt_(appInfo|sessionId|pixel_session_index))$/,
    'bing-uet': /^_uet(sid|vid|msclkid)(_exp)?$/,
    'pinterest-tag': /^(_pin_unauth|_pin_aem|_epik|_derived_epik)$/,
    'hubspot': /^(__hstc|hubspotutk|__hssc|__hssrc)$/,
    'x-pixel': /^(_twpid|_twclid)$/,
    'snapchat-pixel': /^(_scid(_r)?|_sctr)$/
  };
  function effacerTemoins(cats) {
    var motifs = [];
    TRACKERS.forEach(function (t) {
      if (cats.indexOf(t.category) !== -1 && Object.prototype.hasOwnProperty.call(TEMOINS, t.id) && TEMOINS[t.id]) motifs.push(TEMOINS[t.id]);
    });
    TRACKERS.forEach(function (t) {
      if (cats.indexOf(t.category) === -1) return;
      (t.temoins || []).forEach(function (nom) {
        motifs.push(new RegExp('^' + nom.split('*').map(function (m) { return m.replace(/[.+?^${}()|[\]\\]/g, '\\$&'); }).join('.+') + '$'));
      });
    });
    if (!motifs.length) return;
    function vise(nom) {
      return nom.indexOf('pratcom') !== 0 && motifs.some(function (m) { return m.test(nom); });
    }
    try {
      var noms = document.cookie.split(';').map(function (c) { return c.split('=')[0].trim(); }).filter(vise);
      if (noms.length) {
        var portees = [''], hote = location.hostname.split('.'), chemins = ['/'], i;
        for (i = 0; i < hote.length - 1; i++) portees.push(';domain=' + hote.slice(i).join('.'));
        location.pathname.split('/').slice(1, 20).reduce(function (avant, morceau) {
          if (morceau) chemins.push(avant + morceau, avant + morceau + '/');
          return avant + morceau + '/';
        }, '/');
        noms.forEach(function (nom) {
          portees.forEach(function (d) {
            chemins.forEach(function (p) {
              var efface = nom + '=;path=' + p + d + ';max-age=0';
              document.cookie = efface;
              document.cookie = efface + ';Secure;SameSite=None;Partitioned';
            });
          });
        });
      }
    } catch (e) {}
    ['localStorage', 'sessionStorage'].forEach(function (s) {
      try { Object.keys(window[s]).filter(vise).forEach(function (k) { window[s].removeItem(k); }); } catch (e) {}
    });
  }
  function refusees(choices) {
    return Object.keys(choices || {}).filter(function (c) { return choices[c] === false; });
  }
  function tourne(cats) {
    function dedans(c) { return !!c && cats.indexOf(c) !== -1; }
    if (cats.some(function (c) { return chargees[c]; })) return true;
    var i, l;
    try {
      l = document.querySelectorAll('script[src]');
      for (i = 0; i < l.length; i++) if (dedans(categoryFor(l[i].src))) return true;
      if (config && config.settings && config.settings.embedPlaceholders === false) return false;
      l = document.querySelectorAll('iframe[src]');
      for (i = 0; i < l.length; i++) { var p = resolveEmbedProvider(l[i]); if (p && dedans(p.category)) return true; }
    } catch (e) {}
    return false;
  }
  var touchee = false;
  try {
    touchee = performance.getEntriesByType('navigation')[0].type === 'back_forward'
      || (document.readyState !== 'loading' && navigator.userActivation.hasBeenActive);
  } catch (e) {}
  var SAISIE = 'form,input,select,textarea,label,[contenteditable],[role=textbox],[role=searchbox],[role=combobox],'
    + '[role=listbox],[role=option],[role=checkbox],[role=radio],[role=switch],[role=slider],[role=spinbutton],#pratcom-chatbot-host';
  function toucher() {
    touchee = true;
    if (!enRoute) return;
    enRoute = false;
    window.stop();
    rendreAdresse();
  }
  function noterGeste(ev) {
    if (touchee || !ev.isTrusted) return;
    var chemin = ev.composedPath();
    if (overlayEl && chemin.indexOf(overlayEl) !== -1) return;
    if (/^(input|change|submit)$/.test(ev.type) || chemin.some(function (n) { return n.matches && n.matches(SAISIE); })) toucher();
  }
  ['pointerdown', 'click', 'keydown', 'drop', 'input', 'change', 'submit'].forEach(function (type) {
    window.addEventListener(type, noterGeste, true);
  });
  window.addEventListener('blur', function () {
    var n = document.activeElement;
    while (n && n.shadowRoot && n.shadowRoot.activeElement) n = n.shadowRoot.activeElement;
    if (n && n.tagName === 'IFRAME' && EMBEDS.indexOf(resolveEmbedProvider(n)) === -1) toucher();
  });
  var enRoute = false, adresse = null, provisoire = null;
  function changerAdresse(url) {
    History.prototype.replaceState.call(history, history.state, '', url);
  }
  function rendreAdresse() {
    try { if (provisoire && location.href === provisoire) changerAdresse(adresse); } catch (e) {}
    provisoire = null;
  }
  function recharger() {
    if (touchee || enRoute) return;
    enRoute = true;
    window.addEventListener('beforeunload', function (ev) {
      if (!ev.defaultPrevented && !ev.returnValue) return;
      setTimeout(function () { touchee = true; rendreAdresse(); }, 0);
    }, { once: true });
    try {
      adresse = location.href;
      if (adresse.indexOf('#') !== -1) {
        changerAdresse(adresse.split('#')[0].split('?')[0] + '?pratcom=' + Date.now());
        provisoire = location.href;
      }
      location.replace(adresse);
    } catch (e) {}
  }
  var aArreter = [], minuterieArret = null;
  function arreter(cats) {
    cats.forEach(function (c) { if (aArreter.indexOf(c) === -1) aArreter.push(c); });
    poursuivreArret();
  }
  function poursuivreArret() {
    if (!aArreter.length) return;
    relireConsentement();
    var choices = (consentValid(consent) && consent.choices) || {};
    aArreter = aArreter.filter(function (c) { return !choices[c]; });
    if (!aArreter.length) { clearInterval(minuterieArret); minuterieArret = null; return; }
    effacerTemoins(aArreter);
    if (!minuterieArret) minuterieArret = setInterval(poursuivreArret, 1000);
    recharger();
  }
  function arreterLances() {
    var lances = refusees(consentValid(consent) && consent.choices).filter(function (c) { return chargees[c]; });
    if (!lances.length) return;
    try {
      var ecrit = JSON.parse(localStorage.getItem(LS_CONSENT) || 'null');
      if (ecrit && ecrit.ts === consent.ts) arreter(lances);
    } catch (e) {}
  }
  var CM_SIGNALS = ['ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage', 'functionality_storage', 'personalization_storage', 'security_storage'];
  var CM_DEFAULT_MAP = {
    necessary: ['security_storage', 'functionality_storage'],
    preferences: ['personalization_storage'],
    statistics: ['analytics_storage'],
    marketing: ['ad_storage', 'ad_user_data', 'ad_personalization']
  };
  var cmDefaultSent = false;
  function cmOptions() {
    var s = config && config.settings && config.settings.consentModeV2;
    if (!s) return null;
    if (s === true) return {};
    if (typeof s === 'object') return s.enabled === false ? null : s;
    return null;
  }
  function cmMap() {
    var m = {};
    Object.keys(CM_DEFAULT_MAP).forEach(function (k) { m[k] = CM_DEFAULT_MAP[k].slice(); });
    var o = cmOptions();
    if (o && o.mapping && typeof o.mapping === 'object') {
      Object.keys(o.mapping).forEach(function (k) { if (Array.isArray(o.mapping[k])) m[k] = o.mapping[k]; });
    }
    return m;
  }
  function cmGtag() { try { (window.dataLayer = window.dataLayer || []).push(arguments); } catch (e) {} }
  function cmState(grantedCat) {
    var map = cmMap(), state = {};
    for (var i = 0; i < CM_SIGNALS.length; i++) state[CM_SIGNALS[i]] = 'denied';
    Object.keys(map).forEach(function (cat) {
      var ok = cat === 'necessary' ? true : !!grantedCat(cat);
      if (ok) { for (var j = 0; j < map[cat].length; j++) state[map[cat][j]] = 'granted'; }
    });
    return state;
  }
  function cmSendDefault() {
    var o = cmOptions();
    if (!o || cmDefaultSent) return;
    cmDefaultSent = true;
    var state = cmState(function () { return false; });
    state.wait_for_update = typeof o.waitForUpdate === 'number' ? o.waitForUpdate : 500;
    cmGtag('consent', 'default', state);
    if (o.adsDataRedaction !== false) cmGtag('set', 'ads_data_redaction', true);
    if (o.urlPassthrough !== false) cmGtag('set', 'url_passthrough', true);
    if (typeof window.gtag !== 'function') { try { window.gtag = cmGtag; } catch (e) {} }
  }
  function cmSendUpdate(choices) {
    if (!cmOptions()) return;
    if (!cmDefaultSent) cmSendDefault();
    cmGtag('consent', 'update', cmState(function (cat) { return !!(choices && choices[cat]); }));
  }
  function post(path, body, surFin) {
    var fini = false;
    function fin(ok) {
      if (fini) return;
      fini = true;
      if (typeof surFin === 'function') { try { surFin(ok); } catch (e) {} }
    }
    try {
      var url;
      if (LOCAL) {
        if (path !== '/consent' || !LOCAL.consentEndpoint) { fin(true); return; }
        url = LOCAL.consentEndpoint;
      } else {
        url = API + '/api/privacy/' + encodeURIComponent(slug) + path;
      }
      fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
        keepalive: true
      })
        .then(function (res) { fin(!!(res && res.ok)); })
        .catch(function () { fin(false); });
    } catch (e) { fin(false); }
  }
  var config = null;
  var lang = SUPPORTED_LANGUAGES[0];
  var T = DEFAULT_TEXTS[lang];
  function resolveLang() {
    var l = (script.getAttribute('data-lang') || document.documentElement.lang || '').slice(0, 2).toLowerCase();
    var espace = languesEspace(config && config.settings);
    return languePublique(l, espace.defaultLang, espace.supported);
  }
  function textesPublics() {
    var textes = config && config.texts;
    var propres = textes && Object.prototype.hasOwnProperty.call(textes, lang) ? textes[lang] : undefined;
    return deepMerge(DEFAULT_TEXTS[lang] || DEFAULT_TEXTS[LANGUE_PAR_DEFAUT], propres);
  }
  function deepMerge(base, extra) {
    if (!extra) return base;
    var out = {};
    Object.keys(base).forEach(function (k) { out[k] = base[k]; });
    Object.keys(extra).forEach(function (k) {
      if (extra[k] && typeof extra[k] === 'object' && base[k] && typeof base[k] === 'object') {
        out[k] = deepMerge(base[k], extra[k]);
      } else if (extra[k] != null && extra[k] !== '') { out[k] = extra[k]; }
    });
    return out;
  }
  var ATTENTE_CONFIG = 5000;
  function loadConfig(cb) {
    if (LOCAL) { cb(LOCAL.config); return; }
    var cached = null;
    try { cached = JSON.parse(localStorage.getItem(LS_CFG) || 'null'); } catch (e) {}
    if (cached && cached.fetchedAt && Date.now() - cached.fetchedAt < 3600000) { cb(cached.data); return; }
    var servie = false;
    function repli() {
      if (servie) return;
      if (cached) { cb(cached.data); servie = true; return; }
      relireConsentement();
      if (consentValid(consent)) effacerTemoins(refusees(consent.choices));
      resolveGate();
    }
    var minuterie = setTimeout(function () {
      console.warn('[Pratcom Privacy] config sans reponse apres ' + ATTENTE_CONFIG + ' ms');
      repli();
    }, ATTENTE_CONFIG);
    fetch(API + '/api/privacy/' + encodeURIComponent(slug) + '/config?r=' + REVISION_CFG)
      .then(function (r) { if (!r.ok) throw new Error('config ' + r.status); return r.json(); })
      .then(function (data) {
        clearTimeout(minuterie);
        try { localStorage.setItem(LS_CFG, JSON.stringify({ fetchedAt: Date.now(), data: data })); } catch (e) {}
        if (!servie) { cb(data); servie = true; }
      })
      .catch(function (err) {
        clearTimeout(minuterie);
        console.warn('[Pratcom Privacy] config indisponible : ' + err.message);
        repli();
      });
  }
  function valeurThemeSure(valeur, type) {
    if (typeof valeur !== 'string' || !valeur || valeur.length > 200 || /[\x00-\x1f\x7f]/.test(valeur)) return false;
    if (type === 'couleur') return /^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/i.test(valeur);
    if (type === 'rayon') return /^(?:0|(?:\d+(?:\.\d+)?|\.\d+)(?:px|em|rem|%|vh|vw|vmin|vmax|ch|ex|pt|pc|in|cm|mm|q))$/i.test(valeur);
    if (type === 'police') return valeur.split(',').every(function (nom) {
      return /^ *(?:"[a-z0-9 _-]+"|'[a-z0-9 _-]+'|[a-z_-][a-z0-9_-]*(?: +[a-z0-9_-]+)*) *$/i.test(nom);
    });
    if (type !== 'teinte') return false;
    if (valeurThemeSure(valeur, 'couleur')) return true;
    var m = /^rgba\( *(\d{1,3}) *, *(\d{1,3}) *, *(\d{1,3}) *, *(0?(?:\.\d+)?|1(?:\.0+)?) *\)$/.exec(valeur);
    return !!m && +m[1] <= 255 && +m[2] <= 255 && +m[3] <= 255 && m[4] !== '';
  }
  function hexToRgb(h) {
    if (!valeurThemeSure(h, 'couleur')) return null;
    h = String(h || '').replace('#', '');
    if (h.length === 3) h = h.split('').map(function (c) { return c + c; }).join('');
    if (h.length !== 6) return null;
    var n = parseInt(h, 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
  }
  function lum(rgb) {
    var a = rgb.map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
    return 0.2126 * a[0] + 0.7152 * a[1] + 0.0722 * a[2];
  }
  function contrast(l1, l2) { var a = Math.max(l1, l2), b = Math.min(l1, l2); return (a + 0.05) / (b + 0.05); }
  function toHex(rgb) { return '#' + rgb.map(function (v) { return ('0' + Math.max(0, Math.min(255, Math.round(v))).toString(16)).slice(-2); }).join(''); }
  function darken(hex, f) { var c = hexToRgb(hex); if (!c) return hex; return toHex(c.map(function (v) { return v * (1 - f); })); }
  function rgba(hex, a) { var c = hexToRgb(hex); if (!c) return 'rgba(55,123,166,' + a + ')'; return 'rgba(' + c[0] + ',' + c[1] + ',' + c[2] + ',' + a + ')'; }
  function onColor(hex) { var c = hexToRgb(hex); if (!c) return '#ffffff'; return contrast(lum(c), lum([255, 255, 255])) >= 3.2 ? '#ffffff' : '#10222b'; }
  function readableInk(hex) {
    var c = hexToRgb(hex); if (!c) return hex;
    var white = lum([255, 255, 255]); var h = hex;
    for (var i = 0; i < 9; i++) { var cc = hexToRgb(h); if (contrast(lum(cc), white) >= 4.5) return h; h = darken(h, 0.16); }
    return h;
  }
  function resolveTheme() {
    var servi = (config && config.theme) || null;
    var brut = null;
    try {
      if (window.__pratcomConnect && window.__pratcomConnect.theme) {
        brut = window.__pratcomConnect.theme;
      }
    } catch (e) {}
    var source = (brut && brut.primary) ? brut : servi;
    if (!source) source = {};
    var primary = source.primary || '#377ba6';
    if (!hexToRgb(primary)) primary = '#377ba6';
    var lu = function (v, repli) {
      return (typeof v === 'string' && hexToRgb(v)) ? v : repli;
    };
    return {
      primary: primary,
      primaryStrong: lu(source.primaryDark, darken(primary, 0.12)),
      onPrimary: lu(source.onPrimary, onColor(primary)),
      ink: lu(source.text, readableInk(primary)),
      tint: valeurThemeSure(source.tint, 'teinte') ? source.tint : rgba(primary, 0.08),
      font: valeurThemeSure(source.font, 'police') ? source.font
        : '-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif',
      radius: valeurThemeSure(source.radius, 'rayon') ? source.radius
        : (typeof source.radius === 'number' && valeurThemeSure(source.radius + 'px', 'rayon') ? source.radius + 'px' : '10px'),
      btnBg:
        source.buttonBg === 'transparent' ||
        (typeof source.buttonBg === 'string' && hexToRgb(source.buttonBg))
          ? source.buttonBg
          : primary,
      btnColor: lu(source.buttonColor, lu(source.onPrimary, onColor(primary))),
      btnTransform: source.buttonTransform === 'uppercase' ? 'uppercase' : 'none'
    };
  }
  function appliquerCssPersonnalise(conteneur) {
    var css = config && config.themeCss;
    if (!css || typeof css !== 'string') return;
    var st = nativeCreate('style');
    st.textContent = '#pratcom-privacy-overlay{' + css + '}';
    conteneur.appendChild(st);
  }
  var overlayEl = null, cardEl = null, blockingActive = false, prevOverflow = '';
  var lastTrigger = null;
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function el(tag, cls, html) { var e = nativeCreate(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function mountBadge(parentEl, moduleName, slugVal, langVal, align) {
    var host = nativeCreate('div');
    host.setAttribute('data-pratcom-badge', moduleName);
    var text = (DEFAULT_TEXTS[langVal] || DEFAULT_TEXTS[SUPPORTED_LANGUAGES[0]]).poweredBy;
    var badgeBase = (config && config.showBadge && typeof config.showBadge.url === 'string'
      && config.showBadge.url) ? config.showBadge.url : 'https://connect.pratcom.net';
    var href = badgeBase + (badgeBase.indexOf('?') !== -1 ? '&' : '?')
      + 'utm_source=badge&utm_medium=' + encodeURIComponent(moduleName)
      + '&utm_content=' + encodeURIComponent(slugVal || '');
    var justify = align === 'flex-end' ? 'flex-end'
      : (align === 'center' ? 'center' : 'flex-start');
    var css = '.pc-badge{display:flex;justify-content:' + justify + ';align-items:center;'
      + 'padding:6px 8px 0;font-family:system-ui,-apple-system,sans-serif;'
      + 'font-size:10px;line-height:1.3}'
      + '.pc-badge a{color:#64748b;text-decoration:none;opacity:.7;'
      + 'transition:opacity .15s;letter-spacing:.02em;white-space:nowrap}'
      + '.pc-badge a:hover{opacity:1;text-decoration:underline}';
    var link = nativeCreate('a');
    link.href = href;
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    link.textContent = text;
    var wrap = nativeCreate('div');
    wrap.className = 'pc-badge';
    wrap.appendChild(link);
    try {
      var shadow = host.attachShadow({ mode: 'closed' });
      var st = nativeCreate('style');
      st.textContent = css;
      shadow.appendChild(st);
      shadow.appendChild(wrap);
    } catch (e) {
      link.style.cssText = 'color:#64748b;text-decoration:none;font:10px system-ui,-apple-system,sans-serif';
      host.appendChild(link);
    }
    parentEl.appendChild(host);
  }
  function temoinsDe(cat) {
    var parLangue = config && config.cookiesByLang;
    if (parLangue && Object.prototype.hasOwnProperty.call(parLangue, lang) && parLangue[lang] && parLangue[lang][cat]) return parLangue[lang][cat];
    return (config && config.cookies && config.cookies[cat]) || null;
  }
  function mesureAudience() {
    var parLangue = config && config.mesureAudienceByLang;
    if (!parLangue || !Object.prototype.hasOwnProperty.call(parLangue, lang)) return null;
    var texte = parLangue[lang];
    return typeof texte === 'string' && texte ? texte : null;
  }
  function remplirDeclarationDePage() {
    var hotes = document.querySelectorAll('[data-pratcom-cookie-declaration]');
    if (!hotes.length) return;
    var CT = (T && T.cookieTable) || {};
    var cats = (T && T.categories) || {};
    var ordre = ['necessary', 'preferences', 'statistics', 'marketing'];
    for (var h = 0; h < hotes.length; h++) {
      var hote = hotes[h];
      hote.textContent = '';
      var vide = true;
      for (var o = 0; o < ordre.length; o++) {
        var cat = ordre[o];
        var liste = temoinsDe(cat);
        if (!liste || !liste.length) continue;
        vide = false;
        var titre = nativeCreate('h3');
        titre.className = 'ppc-decl-cat';
        titre.textContent = (cats[cat] && cats[cat].label) || cat;
        hote.appendChild(titre);
        var table = nativeCreate('table');
        table.className = 'ppc-cookie-table ppc-decl-table';
        var thead = nativeCreate('thead');
        var trh = nativeCreate('tr');
        var entetes = [CT.headName, CT.headDomain, CT.headExpiry, CT.headDesc];
        for (var e = 0; e < entetes.length; e++) {
          var th = nativeCreate('th');
          th.textContent = entetes[e] || '';
          trh.appendChild(th);
        }
        thead.appendChild(trh);
        table.appendChild(thead);
        var tbody = nativeCreate('tbody');
        for (var i = 0; i < liste.length; i++) {
          var ck = liste[i];
          var tr = nativeCreate('tr');
          var champs = [ck.name, ck.domain, ck.expiry, ck.description];
          for (var f = 0; f < champs.length; f++) {
            var td = nativeCreate('td');
            td.textContent = champs[f] == null ? '' : String(champs[f]);
            tr.appendChild(td);
          }
          tbody.appendChild(tr);
        }
        table.appendChild(tbody);
        hote.appendChild(table);
      }
      if (vide) {
        var p = nativeCreate('p');
        p.className = 'ppc-decl-vide';
        p.textContent = T.noCookies;
        hote.appendChild(p);
      }
      var mesure = mesureAudience();
      if (mesure) {
        var pm = nativeCreate('p');
        pm.className = 'ppc-mesure';
        pm.textContent = mesure;
        hote.appendChild(pm);
      }
    }
  }
  function appendCookieTable(panel, cat) {
    var list = temoinsDe(cat);
    if (!list || !list.length) return;
    var CT = (T && T.cookieTable) || {};
    var wrap = el('div', 'ppc-cookies');
    var btn = nativeCreate('button');
    btn.type = 'button';
    btn.className = 'ppc-cookies-toggle';
    btn.setAttribute('aria-expanded', 'false');
    var catLbl = (T.categories && T.categories[cat] && T.categories[cat].label) || cat;
    var showLabel = String(CT.show || 'Témoins ({n})').replace('{n}', list.length);
    btn.setAttribute('aria-label', showLabel + ' (' + catLbl + ')');
    btn.innerHTML = '<span class="ppc-caret">▶</span><span class="ppc-cookies-lbl">' + esc(showLabel) + '</span>';
    var tableWrap = el('div', 'ppc-cookies-wrap');
    var head = '<thead><tr>'
      + '<th>' + esc(CT.headName || 'Nom') + '</th>'
      + '<th>' + esc(CT.headDomain || 'Domaine') + '</th>'
      + '<th>' + esc(CT.headExpiry || 'Expiration') + '</th>'
      + '<th>' + esc(CT.headDesc || 'Description') + '</th>'
      + '</tr></thead>';
    var body = '<tbody>';
    for (var i = 0; i < list.length; i++) {
      var ck = list[i] || {};
      body += '<tr>'
        + '<td><code>' + esc(ck.name) + '</code></td>'
        + '<td class="ppc-ck-domain">' + esc(ck.domain) + '</td>'
        + '<td class="ppc-ck-exp">' + esc(ck.expiry || '-') + '</td>'
        + '<td>' + esc(ck.description || '-') + '</td>'
        + '</tr>';
    }
    body += '</tbody>';
    tableWrap.innerHTML = '<table class="ppc-cookie-table">' + head + body + '</table>';
    btn.onclick = function () {
      var open = tableWrap.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      var lbl = btn.querySelector('.ppc-cookies-lbl');
      if (lbl) lbl.textContent = open ? (CT.hide || 'Masquer') : showLabel;
    };
    wrap.appendChild(btn);
    wrap.appendChild(tableWrap);
    panel.appendChild(wrap);
  }
  var blockedEmbeds = [];
  function resolveEmbedProvider(iframe) {
    var explicit = iframe.getAttribute('data-pratcom-embed');
    if (explicit) {
      return { id: 'custom', category: explicit, label: iframe.getAttribute('data-pratcom-embed-label') || 'Contenu externe', patterns: [] };
    }
    var src = iframe.getAttribute('src') || iframe.getAttribute('data-src') || '';
    if (!src) return null;
    for (var i = 0; i < EMBEDS.length; i++) {
      for (var j = 0; j < EMBEDS[i].patterns.length; j++) {
        if (src.indexOf(EMBEDS[i].patterns[j]) !== -1) return EMBEDS[i];
      }
    }
    return null;
  }
  function buildEmbedPlaceholder(provider, cat, onActivate) {
    var EE = (T && T.embed) || {};
    var catLabel = (T.categories && T.categories[cat] && T.categories[cat].label) || cat;
    var ph = el('div', 'ppc-embed');
    var title = String(EE.blocked || '{provider}').replace('{provider}', provider.label);
    var desc = String(EE.desc || '{cat}').replace('{cat}', catLabel);
    var inner = el('div', 'ppc-embed-in');
    inner.appendChild(el('div', 'ppc-embed-ico', '▶'));
    inner.appendChild(el('div', 'ppc-embed-title', esc(title)));
    inner.appendChild(el('div', 'ppc-embed-desc', esc(desc)));
    var btn = nativeCreate('button');
    btn.type = 'button';
    btn.className = 'ppc-embed-btn';
    btn.textContent = EE.activate || 'Activer';
    btn.onclick = onActivate;
    inner.appendChild(btn);
    ph.appendChild(inner);
    return ph;
  }
  function blockOneEmbed(iframe, provider) {
    if (iframe.__pratcomEmbedBlocked) return;
    var cat = provider.category;
    var realSrc = iframe.getAttribute('src') || iframe.getAttribute('data-src') || '';
    iframe.__pratcomEmbedBlocked = true;
    try { iframe.removeAttribute('src'); } catch (e) {}
    var ph = buildEmbedPlaceholder(provider, cat, function () { grantCategoryInline(cat); });
    blockedEmbeds.push({ iframe: iframe, ph: ph, cat: cat, realSrc: realSrc });
    if (iframe.parentNode) iframe.parentNode.replaceChild(ph, iframe);
  }
  function maybeBlockEmbed(iframe) {
    try {
      if (config && config.settings && config.settings.embedPlaceholders === false) return;
      if (iframe.__pratcomEmbedBlocked) return;
      var p = resolveEmbedProvider(iframe);
      if (p && !isGranted(p.category)) blockOneEmbed(iframe, p);
    } catch (e) {}
  }
  function scanEmbeds() {
    if (config && config.settings && config.settings.embedPlaceholders === false) return;
    injectStyles();
    var list = document.querySelectorAll('iframe[src],iframe[data-src],iframe[data-pratcom-embed]');
    for (var i = 0; i < list.length; i++) {
      var f = list[i];
      if (f.__pratcomEmbedBlocked) continue;
      var p = resolveEmbedProvider(f);
      if (!p) continue;
      if (isGranted(p.category)) {
        var ds = f.getAttribute('data-src');
        if (ds && !f.getAttribute('src')) { try { f.setAttribute('src', ds); } catch (e) {} }
        continue;
      }
      blockOneEmbed(f, p);
    }
  }
  function restoreEmbeds() {
    var remaining = [];
    for (var i = 0; i < blockedEmbeds.length; i++) {
      var b = blockedEmbeds[i];
      if (isGranted(b.cat)) {
        if (b.realSrc) { try { b.iframe.setAttribute('src', b.realSrc); } catch (e) {} }
        b.iframe.__pratcomEmbedBlocked = false;
        if (b.ph.parentNode) b.ph.parentNode.replaceChild(b.iframe, b.ph);
      } else { remaining.push(b); }
    }
    blockedEmbeds = remaining;
  }
  function grantCategoryInline(cat) {
    relireConsentement();
    var current = (consentValid(consent) && consent.choices) ? consent.choices : {};
    var choices = {};
    activeCategories().forEach(function (k) { choices[k] = k === cat ? true : !!current[k]; });
    applyChoice('custom', choices, cat === 'statistics' ? 1 : (consent && consent.rev) || 1);
  }
  function runEmbeds() {
    if (document.body) scanEmbeds();
    else document.addEventListener('DOMContentLoaded', scanEmbeds);
  }
  function injectStyles() {
    if (document.getElementById('pratcom-privacy-style')) return;
    var c = resolveTheme();
    var O = '#pratcom-privacy-overlay';
    var css = '' +
      O + '{position:fixed;inset:0;z-index:2147483646;display:flex;align-items:center;justify-content:center;padding:20px;box-sizing:border-box;font-family:' + c.font + ';color:var(--ppc-focus,var(--ppc-th-focus,#1c2b33));line-height:1.5}' +
      O + ' *{box-sizing:border-box;margin:0;padding:0}' +
      O + '.ppc-dim{background:rgba(15,23,28,.55)}' +
      O + ' .ppc-card{pointer-events:auto;width:100%;max-width:468px;background:var(--ppc-surface,var(--ppc-th-surface,#fff));border-radius:16px;box-shadow:0 24px 64px rgba(16,35,47,.30);padding:0;position:relative;animation:ppc-in .22s ease-out;max-height:calc(100vh - 40px);overflow:hidden;display:flex;flex-direction:column}' +
      O + ' .ppc-card-in{flex:0 1 auto;min-height:0;overflow-y:auto;padding:32px 32px 26px;position:relative}' +
      '@keyframes ppc-in{from{opacity:0;transform:translateY(10px) scale(.98)}to{opacity:1;transform:none}}' +
      O + ' .ppc-title{font-size:19px;font-weight:700;margin:0 0 12px;letter-spacing:-.01em;padding-right:28px}' +
      O + ' .ppc-desc{font-size:14.5px;line-height:1.55;color:var(--ppc-text,var(--ppc-th-text,#46565f));margin:0 0 22px}' +
      O + ' .ppc-desc a{color:' + c.ink + ';text-decoration:underline}' +
      O + ' .ppc-actions{display:flex;gap:10px}' +
      O + ' .ppc-btn{flex:1;min-height:46px;padding:12px 16px;border-radius:' + c.radius + ';font-size:14px;font-weight:600;cursor:pointer;border:1.5px solid ' + c.primary + ';background:var(--ppc-surface,var(--ppc-th-surface,#fff));color:' + c.ink + ';transition:background .15s,border-color .15s;font-family:inherit;line-height:1.2}' +
      O + ' .ppc-btn:hover{background:' + c.tint + '}' +
      O + ' .ppc-btn--primary{background:' + c.btnBg + ';border-color:' + c.primary + ';color:' + c.btnColor + ';text-transform:' + c.btnTransform + '}' +
      O + ' .ppc-btn--primary:hover{background:' + c.primaryStrong + ';border-color:' + c.primaryStrong + '}' +
      O + ' .ppc-panel{margin:4px 0 22px}' +
      O + ' .ppc-cat{display:flex;gap:14px;align-items:flex-start;padding:14px 0;border-top:1px solid var(--ppc-line,var(--ppc-th-line,#edf1f4))}' +
      O + ' .ppc-cat:first-child{border-top:none;padding-top:4px}' +
      O + ' .ppc-cat-info{flex:1}' +
      O + ' .ppc-cat-label{font-weight:600;font-size:14px;margin:0 0 3px}' +
      O + ' .ppc-cat-desc{color:var(--ppc-muted-2,var(--ppc-th-muted-2,#5a6b75));font-size:13px;line-height:1.45}' +
      O + ' .ppc-cookies{margin:8px 0 2px}' +
      O + ' .ppc-cookies-toggle{appearance:none;border:none;background:none;padding:2px 0;min-height:24px;font:inherit;font-size:12px;font-weight:600;color:' + c.ink + ';cursor:pointer;display:inline-flex;align-items:center;gap:6px;border-radius:6px}' +
      O + ' .ppc-cookies-lbl{text-decoration:underline;text-underline-offset:2px}' +
      O + ' .ppc-cookies-toggle:hover{opacity:.8}' +
      O + ' .ppc-caret{display:inline-block;font-size:9px;transition:transform .15s;text-decoration:none}' +
      O + ' .ppc-cookies-toggle[aria-expanded="true"] .ppc-caret{transform:rotate(90deg)}' +
      O + ' .ppc-cookies-wrap{display:none;margin:8px 0 2px;overflow-x:auto;border:1px solid var(--ppc-line-2,var(--ppc-th-line-2,#e6ebef));border-radius:8px}' +
      O + ' .ppc-cookies-wrap.open{display:block}' +
      O + ' .ppc-cookie-table{width:100%;border-collapse:collapse;font-size:11.5px;line-height:1.4;min-width:380px}' +
      O + ' .ppc-cookie-table th{text-align:left;font-weight:600;color:var(--ppc-text,var(--ppc-th-text,#46565f));background:' + c.tint + ';padding:6px 9px;white-space:nowrap;border-bottom:1px solid var(--ppc-line-2,var(--ppc-th-line-2,#e6ebef))}' +
      O + ' .ppc-cookie-table td{padding:6px 9px;border-bottom:1px solid var(--ppc-surface-4,var(--ppc-th-surface-4,#eef2f4));color:var(--ppc-muted-2,var(--ppc-th-muted-2,#5a6b75));vertical-align:top}' +
      O + ' .ppc-cookie-table tr:last-child td{border-bottom:none}' +
      O + ' .ppc-cookie-table code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11px;color:var(--ppc-code,var(--ppc-th-code,#10222b));word-break:break-all}' +
      O + ' .ppc-ck-domain{color:var(--ppc-muted,var(--ppc-th-muted,#64727c));word-break:break-all}' +
      O + ' .ppc-ck-exp{white-space:nowrap}' +
      O + ' .ppc-switch{position:relative;width:42px;height:24px;flex:0 0 42px;margin-top:2px}' +
      O + ' .ppc-switch input{opacity:0;width:0;height:0}' +
      O + ' .ppc-slider{position:absolute;inset:0;border-radius:24px;background:var(--ppc-switch-off,var(--ppc-th-switch-off,#cdd7dd));border:1px solid var(--ppc-switch-locked,var(--ppc-th-switch-locked,#7f8d96));box-sizing:border-box;transition:.15s;cursor:pointer}' +
      O + ' .ppc-slider:before{content:"";position:absolute;width:18px;height:18px;border-radius:50%;background:var(--ppc-surface,var(--ppc-th-surface,#fff));top:3px;left:3px;transition:.15s;box-shadow:0 1px 2px rgba(0,0,0,.2)}' +
      O + ' .ppc-switch input:checked+.ppc-slider{background:' + c.primary + '}' +
      O + ' .ppc-switch input:checked+.ppc-slider:before{transform:translateX(18px)}' +
      O + ' .ppc-switch input:disabled+.ppc-slider{background:' + rgba(c.primary, 0.45) + ';cursor:not-allowed}' +
      O + ' .ppc-switch input:checked:disabled+.ppc-slider{background:' + c.primary + ';cursor:not-allowed}' +
      O + ' .ppc-footer{color:var(--ppc-muted,var(--ppc-th-muted,#64727c));font-size:12px;margin:14px 0 0;line-height:1.45}' +
      O + ' .ppc-mesure{color:var(--ppc-muted,var(--ppc-th-muted,#64727c));font-size:12px;margin:14px 0 0;line-height:1.45}' +
      O + ' .ppc-record{margin:16px 0 0;padding-top:14px;border-top:1px solid var(--ppc-line,var(--ppc-th-line,#edf1f4));font-size:11.5px;line-height:1.55;color:var(--ppc-muted,var(--ppc-th-muted,#64727c));text-align:center;word-break:break-word}' +
      O + ' .ppc-record code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11px;color:var(--ppc-muted-2,var(--ppc-th-muted-2,#5a6b75))}' +
      O + ' .ppc-record a{color:' + c.ink + ';text-decoration:underline;cursor:pointer}' +
      O + ' .ppc-close{position:absolute;top:14px;right:14px;border:none;background:transparent;cursor:pointer;color:var(--ppc-muted,var(--ppc-th-muted,#64727c));width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;padding:0}' +
      O + ' .ppc-close:hover{background:var(--ppc-surface-3,var(--ppc-th-surface-3,#f1f5f7));color:var(--ppc-text,var(--ppc-th-text,#46565f))}' +
      O + ' .ppc-close svg{width:16px;height:16px}' +
      '.ppc-manage{pointer-events:auto;position:fixed;' +
      'left:var(--ppc-manage-left,16px);right:var(--ppc-manage-right,auto);' +
      'bottom:var(--ppc-manage-bottom,16px);z-index:2147483647;width:46px;height:46px;border-radius:50%;border:1px solid var(--ppc-line-3,var(--ppc-th-line-3,#dde5ea));background:var(--ppc-surface,var(--ppc-th-surface,#fff));box-shadow:0 4px 14px rgba(16,35,47,.22);cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;box-sizing:border-box}' +
      '.ppc-manage:hover{background:' + c.tint + '}' +
      '.ppc-embed{min-height:200px;display:flex;align-items:center;justify-content:center;background:var(--ppc-surface-2,var(--ppc-th-surface-2,#f3f6f8));border:1px solid var(--ppc-line-4,var(--ppc-th-line-4,#dce3e7));border-radius:12px;padding:24px;box-sizing:border-box;font-family:' + c.font + '}' +
      '.ppc-embed-in{max-width:380px;text-align:center;color:var(--ppc-text,var(--ppc-th-text,#46565f))}' +
      '.ppc-embed-ico{width:46px;height:46px;border-radius:50%;background:' + c.tint + ';color:' + c.ink + ';display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:18px}' +
      '.ppc-embed-title{font-weight:600;font-size:15px;margin:0 0 6px;color:var(--ppc-focus,var(--ppc-th-focus,#1c2b33))}' +
      '.ppc-embed-desc{font-size:13px;line-height:1.5;margin:0 0 14px}' +
      '.ppc-embed-btn{border:0;border-radius:' + c.radius + ';background:' + c.primary + ';color:' + c.onPrimary + ';font:inherit;font-size:14px;font-weight:600;padding:10px 18px;cursor:pointer}' +
      '.ppc-embed-btn:hover{background:' + c.primaryStrong + '}' +
      O + ' .ppc-btn:focus-visible,' + O + ' .ppc-cookies-toggle:focus-visible,' + O + ' .ppc-close:focus-visible,' + O + ' .ppc-record a:focus-visible,' + O + ' .ppc-desc a:focus-visible{outline:2px solid var(--ppc-focus,var(--ppc-th-focus,#1c2b33));outline-offset:2px;border-radius:8px}' +
      O + ' .ppc-switch input:focus-visible + .ppc-slider{outline:2px solid var(--ppc-focus,var(--ppc-th-focus,#1c2b33));outline-offset:2px}' +
      '.ppc-manage:focus-visible,.ppc-embed-btn:focus-visible{outline:2px solid var(--ppc-focus,var(--ppc-th-focus,#1c2b33));outline-offset:2px}' +
      '@media(prefers-reduced-motion:reduce){' + O + ' .ppc-card{animation:none}' + O + ' .ppc-slider,' + O + ' .ppc-slider:before,' + O + ' .ppc-btn,' + O + ' .ppc-caret{transition:none}}' +
      '@media(max-width:520px){' + O + ' .ppc-card-in{padding:24px 22px 20px}' + O + ' .ppc-actions{flex-direction:column}}' +
      '@media(max-width:480px){html.pratcom-chat-open .ppc-manage{display:none}}';
    var style = el('style'); style.id = 'pratcom-privacy-style'; style.textContent = css;
    (document.head || document.documentElement).appendChild(style);
  }
  function activeCategories() {
    var cats = (config && config.settings && config.settings.categories) || ['statistics', 'marketing'];
    return cats.filter(function (x) { return x !== 'necessary'; });
  }
  function policyUrl() {
    var st = (config && config.settings) || {};
    var parLangue = st.policyUrlByLang;
    if (parLangue && Object.prototype.hasOwnProperty.call(parLangue, lang) && parLangue[lang]) return parLangue[lang];
    var langues = LANGUES_DE_BASE.concat(languesEspace(st).supported, lang);
    return (typeof st.policyUrl === 'string' ? st.policyUrl : resoudreTexte(st.policyUrl, lang, st.defaultLang, langues))
      || (typeof st.policyPageUrl === 'string' ? st.policyPageUrl : resoudreTexte(st.policyPageUrl, lang, st.defaultLang, langues)) || '';
  }
  function lockScroll() { try { var de = document.documentElement; prevOverflow = de.style.overflow || ''; de.style.overflow = 'hidden'; } catch (e) {} }
  function unlockScroll() { try { document.documentElement.style.overflow = prevOverflow || ''; } catch (e) {} }
  function removeOverlay() {
    if (overlayEl && overlayEl.parentNode) overlayEl.parentNode.removeChild(overlayEl);
    overlayEl = null; cardEl = null;
    unlockScroll();
    document.removeEventListener('keydown', onKeydown, true);
    blockingActive = false;
    if (lastTrigger && typeof lastTrigger.focus === 'function' && document.contains(lastTrigger)) {
      try { lastTrigger.focus(); } catch (e) {}
    }
    lastTrigger = null;
  }
  function focusableEls() {
    if (!cardEl) return [];
    var all = cardEl.querySelectorAll('button:not([disabled]),a[href],input:not([disabled]),[tabindex]:not([tabindex="-1"])');
    var out = [];
    for (var i = 0; i < all.length; i++) {
      var el = all[i];
      if (el.offsetParent === null && el.getClientRects().length === 0) continue;
      out.push(el);
    }
    return out;
  }
  function onKeydown(e) {
    if (!cardEl) return;
    if (e.key === 'Tab') {
      var f = focusableEls();
      if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (cardEl && !cardEl.contains(document.activeElement)) { e.preventDefault(); first.focus(); return; }
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    } else if (e.key === 'Escape') {
      if (blockingActive) { e.preventDefault(); }
      else { removeOverlay(); showManageButton(); }
    }
  }
  function showBanner(panelOpen, blocking) {
    injectStyles();
    var trigger = document.activeElement;
    removeOverlay();
    if (trigger && trigger !== document.body && (!cardEl || !cardEl.contains(trigger))) lastTrigger = trigger;
    blockingActive = !!blocking;
    overlayEl = el('div'); overlayEl.id = 'pratcom-privacy-overlay';
    appliquerCssPersonnalise(overlayEl);
    overlayEl.className = 'ppc-dim';
    var card = el('div', 'ppc-card');
    card.setAttribute('role', 'dialog');
    card.setAttribute('aria-modal', 'true');
    card.setAttribute('aria-labelledby', 'ppc-title');
    card.setAttribute('aria-describedby', 'ppc-desc');
    card.setAttribute('aria-label', T.title);
    cardEl = card;
    var cardIn = el('div', 'ppc-card-in');
    card.appendChild(cardIn);
    if (!blocking) {
      var closeBtn = el('button', 'ppc-close');
      closeBtn.setAttribute('aria-label', T.close);
      closeBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="6" y1="18" x2="18" y2="6"/></svg>';
      closeBtn.onclick = function () { removeOverlay(); showManageButton(); };
      cardIn.appendChild(closeBtn);
    }
    var titleEl = el('div', 'ppc-title', esc(T.title));
    titleEl.id = 'ppc-title';
    cardIn.appendChild(titleEl);
    var policy = policyUrl();
    if (typeof policy !== 'string' || !/^https?:\/\//i.test(policy)) {
      policy = LOCAL ? '' : API + '/privacy-policy/' + encodeURIComponent(slug);
    }
    if (!/^https?:\/\//i.test(policy)) policy = '';
    var descHtml = esc(T.description) + (policy ? ' <a href="' + esc(policy) + '" target="_blank" rel="noopener">' + esc(T.policyLabel) + '</a>' : '');
    var descEl = el('div', 'ppc-desc', descHtml);
    descEl.id = 'ppc-desc';
    cardIn.appendChild(descEl);
    var panel = el('div', 'ppc-panel');
    panel.style.display = panelOpen ? 'block' : 'none';
    var cats = ['necessary'].concat(activeCategories());
    var enVigueur = choixEnVigueur();
    var ouiAncien = !!(enVigueur && enVigueur.statistics === true && ouiDepasse(consent));
    var revGardee = ouiAncien && !blocking ? 1 : undefined;
    var toggles = {};
    cats.forEach(function (cat) {
      var ct = (T.categories && T.categories[cat]) || { label: cat, desc: '' };
      var row = el('div', 'ppc-cat');
      var info = el('div', 'ppc-cat-info');
      info.appendChild(el('div', 'ppc-cat-label', esc(ct.label)));
      info.appendChild(el('div', 'ppc-cat-desc', esc(ct.desc)));
      var sw = el('label', 'ppc-switch');
      var input = nativeCreate('input');
      input.type = 'checkbox';
      input.setAttribute('aria-label', ct.label);
      if (cat === 'necessary') { input.checked = true; input.disabled = true; }
      else { input.checked = !!(enVigueur && enVigueur[cat] === true) && !(blocking && ouiAncien && cat === 'statistics'); toggles[cat] = input; }
      sw.appendChild(input); sw.appendChild(el('span', 'ppc-slider'));
      row.appendChild(info); row.appendChild(sw);
      panel.appendChild(row);
      appendCookieTable(panel, cat);
    });
    var mesurePanneau = mesureAudience();
    if (mesurePanneau) panel.appendChild(el('p', 'ppc-mesure', esc(mesurePanneau)));
    if (T.footer) panel.appendChild(el('div', 'ppc-footer', esc(T.footer)));
    cardIn.appendChild(panel);
    var actions = el('div', 'ppc-actions');
    var btnCustom = el('button', 'ppc-btn', esc(T.customize));
    var btnRefuse = el('button', 'ppc-btn', esc(T.refuseAll));
    var btnAccept = el('button', 'ppc-btn ppc-btn--primary', esc(T.acceptAll));
    var btnConfirm = el('button', 'ppc-btn ppc-btn--primary', esc(T.confirm));
    btnAccept.onclick = function () { var c = {}; activeCategories().forEach(function (k) { c[k] = true; }); applyChoice('accept_all', c); };
    btnRefuse.onclick = function () { var c = {}; activeCategories().forEach(function (k) { c[k] = false; }); applyChoice('refuse_all', c); };
    btnConfirm.onclick = function () { var c = {}; activeCategories().forEach(function (k) { c[k] = !!(toggles[k] && toggles[k].checked); }); applyChoice('custom', c, c.statistics ? revGardee : undefined); };
    btnCustom.onclick = function () { panel.style.display = 'block'; renderActions(true); try { (toggles[activeCategories()[0]] || btnConfirm).focus(); } catch (e) {} };
    function renderActions(expanded) {
      actions.innerHTML = '';
      if (expanded) { actions.appendChild(btnRefuse); actions.appendChild(btnAccept); actions.appendChild(btnConfirm); }
      else { actions.appendChild(btnCustom); actions.appendChild(btnRefuse); actions.appendChild(btnAccept); }
    }
    renderActions(panelOpen);
    cardIn.appendChild(actions);
    if (!LOCAL && (!config || !config.settings || config.settings.recordSelfServe !== false)) {
      var recId = anonId();
      var recUrl = API + '/privacy-record/' + encodeURIComponent(slug) + '?id=' + encodeURIComponent(recId) + '&lang=' + lang;
      var rec = el('div', 'ppc-record');
      rec.innerHTML = esc(T.recordIdLabel) + ' : <code>' + esc(recId) + '</code><br><a href="' + esc(recUrl) + '" target="_blank" rel="noopener">' + esc(T.recordLabel) + '</a>';
      cardIn.appendChild(rec);
    }
    if (!config || !config.showBadge || config.showBadge.privacy !== false) {
      mountBadge(cardIn, 'privacy', slug, lang, 'center');
    }
    overlayEl.appendChild(card);
    (document.body || document.documentElement).appendChild(overlayEl);
    if (blocking) { lockScroll(); }
    document.addEventListener('keydown', onKeydown, true);
    try { card.setAttribute('tabindex', '-1'); card.focus(); } catch (e) {}
  }
  var manageBtn = null;
  var LONGUEUR_CSS = /^(auto|0|-?\d{1,4}(\.\d{1,3})?(px|rem|em|vh|vw|%))$/;
  function poserDecalageManage(btn) {
    var o = config && config.settings && config.settings.manageOffset;
    if (!o || typeof o !== 'object' || !btn.style || !btn.style.setProperty) return;
    var cles = ['bottom', 'left', 'right'];
    for (var i = 0; i < cles.length; i++) {
      var v = o[cles[i]];
      if (typeof v === 'string' && LONGUEUR_CSS.test(v)) {
        btn.style.setProperty('--ppc-manage-' + cles[i], v);
      }
    }
  }
  function showManageButton() {
    if (!config || !config.settings || config.settings.floatingIcon === false) return;
    if (manageBtn || overlayEl) return;
    injectStyles();
    manageBtn = el('button', 'ppc-manage');
    manageBtn.setAttribute('aria-label', T.manage);
    manageBtn.title = T.manage;
    manageBtn.innerHTML = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#46565f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="8.5" cy="10" r="1"/><circle cx="14.5" cy="8.5" r="1"/><circle cx="15" cy="14.5" r="1"/><circle cx="10" cy="15" r="1"/></svg>';
    manageBtn.onclick = function () { showBanner(false, false); };
    poserDecalageManage(manageBtn);
    (document.body || document.documentElement).appendChild(manageBtn);
  }
  function brancherDeclencheurs() {
    document.addEventListener('click', function (e) {
      var cible =
        e.target && e.target.closest
          ? e.target.closest('[data-pratcom-privacy-manage]')
          : null;
      if (!cible) return;
      e.preventDefault();
      showBanner(false, false);
    });
  }
  function writeContractCookie(c) {
    try {
      var months = (config && config.settings && config.settings.reconsentMonths) || 12;
      var flags = activeCategories().map(function (x) { return x + '=' + (c.choices[x] ? 1 : 0); }).join('&');
      document.cookie = 'pratcom_consent=v' + c.version + ':' + encodeURIComponent(flags) + ';path=/;max-age=' + (months * 2628000) + ';SameSite=Lax';
    } catch (e) {}
  }
  function categoriesRetirees(avant, apres) {
    if (!avant || !avant.choices) return [];
    var out = [];
    for (var c in apres) {
      if (Object.prototype.hasOwnProperty.call(apres, c) && avant.choices[c] && !apres[c]) {
        out.push(c);
      }
    }
    return out;
  }
  function applyChoice(action, choices, rev) {
    relireConsentement();
    var retires = categoriesRetirees(consent, choices);
    var months = (config && config.settings && config.settings.reconsentMonths) || 12;
    enregistrerConsentement({ version: config ? config.version : 0, choices: choices, ts: Date.now(), expiresAt: Date.now() + months * 2628000000, rev: rev === undefined ? (LOCAL && LOCAL.revisionStatistiques) || REVISION_STATISTIQUES : rev });
    writeContractCookie(consent);
    var sharedDomain = consentSharing();
    if (sharedDomain) sharedCookieWrite(consent, sharedDomain, months);
    var granted = Object.keys(choices).filter(function (c) { return choices[c]; });
    effacerTemoins(refusees(choices));
    var aRecharger = retires.length > 0 && tourne(retires);
    if (granted.length && (!aRecharger || touchee)) release(granted);
    cmSendUpdate(choices);
    var corpsConsent = { anonymousId: anonId(), action: retires.length ? 'withdraw' : action, choices: choices, withdrawn: retires, configVersion: config ? config.version : 1, language: lang, sourceUrl: location.href, clientTs: consent.ts };
    if (aRecharger) { mettreEnAttente(corpsConsent); setTimeout(function () { arreter(retires); }, 2000); }
    post('/consent', corpsConsent, function (ok) {
      if (aRecharger) { if (ok) oterDeLAttente(corpsConsent); arreter(retires); }
      else if (!ok) mettreEnAttente(corpsConsent);
    });
    removeOverlay();
    showManageButton();
    resolveGate();
    annoncerChangement(choices);
    maybeReport();
  }
  var choixAnnonce = null;
  function annoncerChangement(choices) {
    choixAnnonce = JSON.stringify(choices || {});
    try { window.dispatchEvent(new CustomEvent('pratcom:consent:change', { detail: { choices: choices || {} } })); } catch (e) {}
  }
  function suivreAutreOnglet() {
    relireConsentement();
    var choices = consentValid(consent) ? consent.choices : null;
    if (choixAnnonce === null) { arreterLances(); return; }
    if (JSON.stringify(choices || {}) === choixAnnonce) return;
    var avant = JSON.parse(choixAnnonce);
    var retires = Object.keys(avant).filter(function (c) { return avant[c] && !(choices && choices[c]); });
    cmSendUpdate(choices);
    annoncerChangement(choices);
    effacerTemoins(retires);
    if (retires.length && tourne(retires)) arreter(retires);
  }
  window.addEventListener('storage', function (ev) {
    if (ev.key === LS_CONSENT || ev.key === null) suivreAutreOnglet();
  });
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') suivreAutreOnglet();
    poursuivreArret();
  });
  var reported = false;
  function maybeReport() {
    if (LOCAL || reported || Math.random() > 0.05) return;
    reported = true;
    setTimeout(function () {
      try {
        var cookies = document.cookie.split(';').map(function (c) { return { name: c.split('=')[0].trim() }; }).filter(function (c) { return c.name; }).slice(0, 100);
        var scripts = [];
        var all = document.querySelectorAll('script[src]');
        for (var i = 0; i < all.length && scripts.length < 40; i++) { var src = all[i].src; if (src && src.indexOf(location.hostname) === -1) scripts.push(src); }
        for (var k = 0; k < blockedScripts.length && scripts.length < 50; k++) scripts.push(blockedScripts[k].src);
        post('/report', { cookies: cookies, scripts: scripts, pageUrl: location.href });
      } catch (e) {}
    }, 3000);
  }
  var redemande = false;
  function redemanderStatistiques() {
    if (redemande || overlayEl || !config || !ouiDepasse(consent) || !mesureDetaillee()) return;
    if (activeCategories().indexOf('statistics') === -1) return;
    if (!document.body) { document.addEventListener('DOMContentLoaded', redemanderStatistiques); return; }
    redemande = true;
    if (manageBtn && manageBtn.parentNode) manageBtn.parentNode.removeChild(manageBtn);
    manageBtn = null;
    showBanner(false, true);
  }
  window.pratcomPrivacy = {
    open: function () { showBanner(false, false); },
    getConsent: function () {
      var choix = choixEnVigueur();
      redemanderStatistiques();
      return choix;
    }
  };
  document.addEventListener('click', function (ev) {
    var t = ev.target && ev.target.closest && ev.target.closest('[data-pratcom-manage]');
    if (t) { ev.preventDefault(); showBanner(false, false); }
  });
  function boot() {
    loadConfig(function (data) {
      config = data;
      cmSendDefault();
      if (config && config.trackers && config.trackers.length) {
        TRACKERS = config.trackers.map(function (t) { return { id: t.id, category: t.category, patterns: t.scriptPatterns || [], temoins: t.temoins || [] }; });
      }
      lang = resolveLang();
      T = textesPublics();
      runEmbeds();
      try { remplirDeclarationDePage(); } catch (e) {}
      try { brancherDeclencheurs(); } catch (e) {}
      try { rejouerConsentements(); } catch (e) {}
      var sharedDomain = consentSharing();
      relireConsentement();
      if (sharedDomain && !consentValid(consent)) {
        var adopted = sharedCookieRead();
        if (consentValid(adopted) && !(config && config.version > adopted.version)) {
          enregistrerConsentement(adopted);
          writeContractCookie(consent);
        }
      }
      var needsBanner = !consentValid(consent) || (config && consent && config.version > consent.version);
      choixAnnonce = JSON.stringify((consentValid(consent) && consent.choices) || {});
      if (consentValid(consent)) effacerTemoins(refusees(consent.choices));
      arreterLances();
      if (needsBanner) {
        window.__pratcomPrivacy.gateResolved = false;
        if (document.body) showBanner(false, true);
        else document.addEventListener('DOMContentLoaded', function () { showBanner(false, true); });
      } else {
        resolveGate();
        if (consent && consent.choices) {
          cmSendUpdate(consent.choices);
          var dejaAccordees = Object.keys(consent.choices).filter(function (c) { return consent.choices[c] === true; });
          if (dejaAccordees.length) {
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { releaseTagged(dejaAccordees); });
            else releaseTagged(dejaAccordees);
          }
        }
        if (document.body) showManageButton();
        else document.addEventListener('DOMContentLoaded', showManageButton);
        maybeReport();
      }
    });
  }
  boot();
})();
