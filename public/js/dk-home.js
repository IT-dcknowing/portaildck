/*
 * DC-KNOWING — comportements de l'accueil (design v3) :
 * menu mobile, compteurs du hero, pile de cartes animée avec onglets minuteur.
 * Sans dépendance ; respecte prefers-reduced-motion.
 */
(function () {
  'use strict';
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Menu mobile & sous-menus (survol desktop / clic tablette / accordéon mobile) ---------- */
  var burger = document.getElementById('dkBurger');
  var menu = document.getElementById('dk-menu');
  var dropdowns = Array.prototype.slice.call(document.querySelectorAll('.dk-dropdown'));
  var ICON_OPEN = 'M6 6l12 12M18 6 6 18';
  var ICON_CLOSED = 'M4 7h16M4 12h16M4 17h16';
  function closeDropdowns(except) {
    dropdowns.forEach(function (dd) {
      if (dd === except) return;
      dd.classList.remove('is-open');
      var t = dd.querySelector('.dk-dropdown-toggle');
      if (t) t.setAttribute('aria-expanded', 'false');
    });
  }
  function setMenu(open) {
    if (!burger || !menu) return;
    menu.classList.toggle('is-open', open);
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    burger.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    var p = burger.querySelector('path');
    if (p) p.setAttribute('d', open ? ICON_OPEN : ICON_CLOSED);
    if (!open) closeDropdowns();
  }
  dropdowns.forEach(function (dd) {
    var toggle = dd.querySelector('.dk-dropdown-toggle');
    if (!toggle) return;
    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var willOpen = !dd.classList.contains('is-open');
      closeDropdowns(dd);
      dd.classList.toggle('is-open', willOpen);
      toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
  });
  if (burger && menu) {
    burger.addEventListener('click', function () { setMenu(!menu.classList.contains('is-open')); });
    menu.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.dk-dropdown')) closeDropdowns();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { setMenu(false); closeDropdowns(); }
    });
  }

  /* ---------- Compteurs (valeur → animation douce) ---------- */
  function countUp(el, to, delay, dur) {
    if (reduced) { el.textContent = to; return; }
    var start = null;
    el.textContent = '0';
    function step(ts) {
      if (start === null) start = ts;
      var t = Math.min(Math.max((ts - start - delay) / dur, 0), 1);
      el.textContent = Math.round(to * (1 - Math.pow(1 - t, 3)));
      if (t < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  document.querySelectorAll('.dk-stat [data-count]').forEach(function (el) {
    countUp(el, parseInt(el.getAttribute('data-count'), 10) || 0, 0, 1600);
  });

  /* ---------- Pile de cartes du hero ---------- */
  var deck = document.getElementById('dkDeck');
  if (!deck) return;
  var cards = Array.prototype.slice.call(deck.querySelectorAll('.dk-deckcard'));
  var tabs = Array.prototype.slice.call(document.querySelectorAll('.dk-deck-tab'));
  var N = cards.length, active = 0, timer = null;

  function paint(card, front) {
    var kind = card.getAttribute('data-kind');
    var v = parseInt(card.getAttribute('data-value'), 10) || 0;
    if (kind === 'ring') {
      var ring = card.querySelector('.dk-deck-ring');
      if (ring) ring.style.setProperty('--p', (front ? v : 0) + '%');
    } else if (kind === 'bar') {
      var fill = card.querySelector('.dk-deck-barfill');
      if (fill) fill.style.width = (front ? v : 0) + '%';
    } else if (front) {
      var c = card.querySelector('[data-count]');
      if (c) countUp(c, parseInt(c.getAttribute('data-count'), 10) || 0, 550, 1100);
    }
  }
  function show(i) {
    active = ((i % N) + N) % N;
    cards.forEach(function (card, k) {
      var pos = (k - active + N) % N;
      card.setAttribute('data-pos', String(pos));
      card.setAttribute('aria-hidden', pos === 0 ? 'false' : 'true');
      if (pos === 0) card.removeAttribute('inert'); else card.setAttribute('inert', '');
      card.classList.toggle('is-front', pos === 0);
      paint(card, pos === 0);
    });
    tabs.forEach(function (t, k) {
      var on = k === active;
      t.classList.toggle('is-active', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      var fill = t.querySelector('.dk-tabfill');
      if (fill) { fill.style.animation = 'none'; void fill.offsetWidth; fill.style.animation = ''; }
    });
  }
  function start() {
    clearInterval(timer);
    if (reduced) return;
    timer = setInterval(function () { show(active + 1); }, 5000);
  }
  tabs.forEach(function (t, k) {
    t.addEventListener('click', function () { show(k); start(); });
  });
  deck.addEventListener('mouseenter', function () { clearInterval(timer); });
  deck.addEventListener('mouseleave', start);
  document.addEventListener('visibilitychange', function () { if (document.hidden) clearInterval(timer); else start(); });
  show(0);
  start();
})();
