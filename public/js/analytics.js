/* ==========================================================================
   DC-KNOWING — Mesure d'audience soumise au consentement
   --------------------------------------------------------------------------
   Configuration : window.DCK_ANALYTICS (partials/analytics, config/analytics.php).
   - Aucun script tiers (GA4, pixel Meta) n'est chargé si l'identifiant est
     vide ou tant que le visiteur n'a pas accepté la catégorie concernée.
   - Choix mémorisé 6 mois dans le cookie dck_consent (« v1.a1.m0 »).
   - dckTrack(événement, paramètres) : dataLayer + gtag / fbq s'ils sont
     chargés. Paramètres filtrés : jamais de nom, e-mail, téléphone, société.
   Événements émis : generate_lead, request_quote, click_demo, view_solution.
   ========================================================================== */
(function (window, document) {
  'use strict';

  var cfg = window.DCK_ANALYTICS || {};
  var COOKIE = cfg.cookie || 'dck_consent';
  var MAX_AGE = 60 * 60 * 24 * (cfg.days || 182);
  var PENDING_KEY = 'dck_lead_pending';
  var loaded = { analytics: false, marketing: false };

  window.dataLayer = window.dataLayer || [];

  // ── Consentement ─────────────────────────────────────────────────────
  function readConsent() {
    var m = document.cookie.match(new RegExp('(?:^|; )' + COOKIE + '=([^;]*)'));
    if (!m) return null;
    var v = decodeURIComponent(m[1]);
    return { analytics: /\.a1(\.|$)/.test(v), marketing: /\.m1(\.|$)/.test(v) };
  }

  function writeConsent(c) {
    var v = 'v1.a' + (c.analytics ? 1 : 0) + '.m' + (c.marketing ? 1 : 0);
    document.cookie = COOKIE + '=' + v + '; Max-Age=' + MAX_AGE + '; Path=/; SameSite=Lax' +
      (window.location.protocol === 'https:' ? '; Secure' : '');
  }

  // Supprime les cookies posés par GA4 / Meta après un retrait du consentement.
  function clearTrackerCookies() {
    document.cookie.split('; ').forEach(function (c) {
      var name = c.split('=')[0];
      if (/^(_ga|_gid|_gat|_fbp|_fbc)/.test(name)) {
        var host = window.location.hostname;
        document.cookie = name + '=; Max-Age=0; Path=/';
        document.cookie = name + '=; Max-Age=0; Path=/; Domain=' + host;
        document.cookie = name + '=; Max-Age=0; Path=/; Domain=.' + host.split('.').slice(-2).join('.');
      }
    });
  }

  // ── Chargement des scripts tiers (après consentement uniquement) ─────
  function loadScript(src) {
    var s = document.createElement('script');
    s.async = true;
    s.src = src;
    document.head.appendChild(s);
  }

  function loadGA4(id) {
    if (loaded.analytics || !id) return;
    loaded.analytics = true;
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    window.gtag('config', id, { anonymize_ip: true });
    loadScript('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id));
  }

  function loadPixel(id) {
    if (loaded.marketing || !id) return;
    loaded.marketing = true;
    var n = window.fbq = function () {
      n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
    };
    if (!window._fbq) window._fbq = n;
    n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
    window.fbq('init', id);
    window.fbq('track', 'PageView');
    loadScript('https://connect.facebook.net/en_US/fbevents.js');
  }

  function apply(c) {
    if (c.analytics && cfg.ga4) loadGA4(cfg.ga4);
    if (c.marketing && cfg.pixel) loadPixel(cfg.pixel);
  }

  // ── Suivi des événements (sans donnée personnelle) ─────────────────
  var ALLOWED = { form_type: 1, offer_family: 1, location: 1, solution: 1 };
  var FB_EVENTS = { generate_lead: 'Lead', view_solution: 'ViewContent' };

  function clean(params) {
    var out = {};
    Object.keys(params || {}).forEach(function (k) {
      var v = params[k];
      if (!ALLOWED[k] || (typeof v !== 'string' && typeof v !== 'number')) return;
      v = String(v).trim().slice(0, 80);
      // Par précaution : rien qui ressemble à un e-mail ou un numéro de téléphone.
      if (!v || v.indexOf('@') !== -1 || /\d{6,}/.test(v.replace(/[\s.+-]/g, ''))) return;
      out[k] = v;
    });
    return out;
  }

  function dckTrack(event, params) {
    if (!/^[a-z_]{3,40}$/.test(event)) return;
    var p = clean(params);
    window.dataLayer.push(Object.assign({ event: event }, p));
    if (loaded.analytics && typeof window.gtag === 'function') window.gtag('event', event, p);
    if (loaded.marketing && typeof window.fbq === 'function') {
      if (FB_EVENTS[event]) window.fbq('track', FB_EVENTS[event], p);
      else window.fbq('trackCustom', event, p);
    }
  }
  window.dckTrack = dckTrack;

  // ── Bandeau de consentement ─────────────────────────────────────────
  function banner() { return document.getElementById('dck-consent'); }

  function showBanner(withPrefs) {
    var b = banner();
    if (!b) return;
    var current = readConsent() || { analytics: false, marketing: false };
    b.querySelectorAll('input[name]').forEach(function (i) { i.checked = !!current[i.name]; });
    b.classList.toggle('is-settings', !!withPrefs);
    b.hidden = false;
    var focus = b.querySelector(withPrefs ? 'input[name]' : '[data-consent="accept"]');
    if (focus) focus.focus({ preventScroll: true });
  }

  function decide(c) {
    var before = readConsent();
    writeConsent(c);
    var b = banner();
    if (b) b.hidden = true;
    var withdrawn = (loaded.analytics && !c.analytics) || (loaded.marketing && !c.marketing);
    if (withdrawn) {
      // Un script déjà chargé ne se décharge pas : on nettoie et on recharge la page.
      clearTrackerCookies();
      window.location.reload();
      return;
    }
    if (!c.analytics || !c.marketing) clearTrackerCookies();
    apply(c);
    if (!before) window.dataLayer.push({ event: 'consent_update', analytics: c.analytics, marketing: c.marketing });
  }

  function initBanner() {
    var b = banner();
    if (!b) return;
    b.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-consent]');
      if (!btn) return;
      var action = btn.getAttribute('data-consent');
      if (action === 'accept') decide({ analytics: true, marketing: true });
      else if (action === 'refuse') decide({ analytics: false, marketing: false });
      else if (action === 'settings') showBanner(true);
      else if (action === 'save') {
        var c = { analytics: false, marketing: false };
        b.querySelectorAll('input[name]').forEach(function (i) { c[i.name] = i.checked; });
        decide(c);
      }
    });
    document.addEventListener('click', function (e) {
      var open = e.target.closest('[data-dck-consent-open]');
      if (!open) return;
      e.preventDefault();
      showBanner(true);
    });
    if (!readConsent()) showBanner(false);
  }

  // ── Branchements : clics démo / solution, succès de formulaire ──────
  function initTracking() {
    document.addEventListener('click', function (e) {
      var el = e.target.closest('[data-dck-demo], [data-dck-solution]');
      if (!el) return;
      var solution = el.getAttribute('data-dck-solution') || undefined;
      if (el.hasAttribute('data-dck-demo')) {
        dckTrack('click_demo', { location: el.getAttribute('data-dck-demo'), solution: solution });
      } else {
        dckTrack('view_solution', { solution: solution });
      }
    });

    // Formulaires envoyés en POST classique : on note le type avant l'envoi…
    document.addEventListener('submit', function (e) {
      var form = e.target.closest && e.target.closest('form[data-dck-lead]');
      if (!form) return;
      try { window.sessionStorage.setItem(PENDING_KEY, form.getAttribute('data-dck-lead')); } catch (err) { /* stockage bloqué */ }
    }, true);

    // … et on le confirme seulement si la page suivante affiche le bandeau de succès.
    var ok = document.querySelector('[data-dck-lead-success]');
    var pending = null;
    try {
      pending = window.sessionStorage.getItem(PENDING_KEY);
      window.sessionStorage.removeItem(PENDING_KEY);
    } catch (err) { /* stockage bloqué */ }
    if (ok) {
      var type = pending || ok.getAttribute('data-dck-lead-success');
      if (type) dckTrack('generate_lead', { form_type: type });
    }
  }

  function init() {
    var c = readConsent();
    if (c) apply(c);
    initBanner();
    initTracking();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})(window, document);
