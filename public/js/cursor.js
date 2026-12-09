/* ==========================================================================
   DC-KNOWING : Curseur personnalisé (point + anneau élastique)
   --------------------------------------------------------------------------
   Ce fichier était référencé par les sous-pages mais absent du projet : les
   deux éléments .cursor / .cursor-ring restaient donc figés en 0,0 (coin haut
   gauche) pendant que `body { cursor: none }` masquait le curseur système.

   Règle de sécurité : la classe `cursor-custom` n'est posée sur <html> que si
   ce script s'exécute ET que le pointeur est précis (souris). Sans elle, le
   fail-safe de main.css rétablit le curseur natif. Un échec du script ne peut
   donc plus bloquer la navigation.
   ========================================================================== */
(function () {
  'use strict';

  var root = document.documentElement;

  function init() {
    var cursor = document.getElementById('cursor') || document.querySelector('.cursor');
    var ring   = document.getElementById('cursorRing') || document.querySelector('.cursor-ring');
    if (!cursor || !ring) return;

    // Écran tactile ou pointeur grossier : on garde le curseur natif.
    var finePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
    if (!finePointer) {
      cursor.style.display = 'none';
      ring.style.display = 'none';
      return;
    }

    root.classList.add('cursor-custom');

    // Hors écran tant que la souris n'a pas bougé (évite le point bloqué en 0,0).
    var mouseX = -100, mouseY = -100;
    var dotX = -100, dotY = -100;
    var ringX = -100, ringY = -100;
    var firstMove = true;

    cursor.style.opacity = '0';
    ring.style.opacity = '0';

    function place(el, x, y) {
      el.style.transform = 'translate3d(' + x + 'px, ' + y + 'px, 0) translate(-50%, -50%)';
    }
    place(cursor, dotX, dotY);
    place(ring, ringX, ringY);

    document.addEventListener('mousemove', function (e) {
      mouseX = e.clientX;
      mouseY = e.clientY;
      if (firstMove) {
        dotX = ringX = mouseX;
        dotY = ringY = mouseY;
        cursor.style.opacity = '1';
        ring.style.opacity = '1';
        firstMove = false;
      }
    }, { passive: true });

    function render() {
      dotX  += (mouseX - dotX) * 0.5;    // point : suivi quasi immédiat
      dotY  += (mouseY - dotY) * 0.5;
      ringX += (mouseX - ringX) * 0.15;  // anneau : suivi élastique
      ringY += (mouseY - ringY) * 0.15;
      place(cursor, dotX, dotY);
      place(ring, ringX, ringY);
      requestAnimationFrame(render);
    }
    requestAnimationFrame(render);

    // Agrandissement de l'anneau au survol des éléments interactifs.
    var INTERACTIVE = 'a, button, [role="button"], input, select, textarea, label,' +
      ' .tile, .formule-card, .short-card, .capg-card, .session-card, .offre-card,' +
      ' .service-card, .service-cga-card, .trust-card, .nav-cta, .btn-add-offre,' +
      ' .cta-primary, .cta-secondary';

    document.addEventListener('mouseover', function (e) {
      if (e.target.closest && e.target.closest(INTERACTIVE)) ring.classList.add('hovered');
    });
    document.addEventListener('mouseout', function (e) {
      if (e.target.closest && e.target.closest(INTERACTIVE)) ring.classList.remove('hovered');
    });

    // Sortie / retour de la fenêtre.
    document.addEventListener('mouseleave', function () {
      cursor.style.opacity = '0';
      ring.style.opacity = '0';
    });
    document.addEventListener('mouseenter', function () {
      if (!firstMove) {
        cursor.style.opacity = '1';
        ring.style.opacity = '1';
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
