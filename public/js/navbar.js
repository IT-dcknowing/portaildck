/* ==========================================================================
   DC-KNOWING — Barre de navigation
   --------------------------------------------------------------------------
   Fichier référencé par les sous-pages mais absent du projet. Reprend le
   comportement de la page d'accueil : ombre de la navbar au scroll.
   Couleurs : voir #navbar dans portal.css (charte v2, verre blanc).
   ========================================================================== */
(function (window, document) {
  'use strict';

  function init() {
    var navbar = document.getElementById('navbar');
    if (!navbar) return;

    function update() {
      // Le fond (verre blanc) vient du CSS ; on ajoute seulement l'ombre.
      navbar.classList.toggle('is-scrolled', window.scrollY > 50);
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
