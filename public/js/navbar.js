/* ==========================================================================
   DC-KNOWING : Barre de navigation des pages de services et du layout golden
   --------------------------------------------------------------------------
   - Ombre de la barre au défilement (couleurs : #navbar dans portal.css).
   - Menu mobile : sous 1024 px, les liens passent dans un panneau ouvert par
     un bouton « Menu » (la page d'accueil a son propre menu, #navBurger).
   ========================================================================== */
(function (window, document) {
  'use strict';

  function init() {
    var navbar = document.getElementById('navbar');
    if (!navbar) return;

    window.addEventListener('scroll', function () {
      navbar.classList.toggle('is-scrolled', window.scrollY > 50);
    }, { passive: true });
    navbar.classList.toggle('is-scrolled', window.scrollY > 50);

    var links = navbar.querySelector('.nav-links');
    if (!links || navbar.querySelector('.nav-burger')) return;

    if (!links.id) links.id = 'navLinks';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'nav-toggle';
    btn.setAttribute('aria-controls', links.id);
    btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = '<span class="nav-toggle-bars" aria-hidden="true"></span><span class="nav-toggle-label">Menu</span>';
    navbar.appendChild(btn);
    navbar.classList.add('has-toggle');

    function setOpen(open) {
      navbar.classList.toggle('nav-open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      btn.querySelector('.nav-toggle-label').textContent = open ? 'Fermer' : 'Menu';
    }
    btn.addEventListener('click', function () { setOpen(!navbar.classList.contains('nav-open')); });
    links.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && navbar.classList.contains('nav-open')) { setOpen(false); btn.focus(); }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(window, document);
