/* ==========================================================================
   DC-KNOWING — Barre de navigation
   --------------------------------------------------------------------------
   Fichier référencé par les sous-pages mais absent du projet. Reprend le
   comportement de la page d'accueil : opacité et ombre de la navbar au scroll.
   ========================================================================== */
(function (window, document) {
  'use strict';

  function init() {
    var navbar = document.getElementById('navbar');
    if (!navbar) return;

    function update() {
      if (window.scrollY > 50) {
        navbar.style.background = 'rgba(10, 10, 10, 0.98)';
        navbar.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.5)';
      } else {
        navbar.style.background = 'rgba(10, 10, 10, 0.8)';
        navbar.style.boxShadow = 'none';
      }
    }

    window.addEventListener('scroll', update, { passive: true });
    update();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(window, document);
