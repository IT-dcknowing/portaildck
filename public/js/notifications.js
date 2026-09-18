/* ==========================================================================
   DC-KNOWING — Notifications (toast)
   --------------------------------------------------------------------------
   Fichier référencé par les sous-pages mais absent du projet : showNotification()
   était donc indéfinie et les messages d'erreur des formulaires ne s'affichaient
   nulle part. S'appuie sur le markup déjà présent dans les vues :
     <div class="notification" id="notification">
       <div class="notification-dot"></div>
       <div class="notification-text" id="notificationText"></div>
     </div>
   ========================================================================== */
(function (window, document) {
  'use strict';

  var TIMEOUT = 5000;
  var timer = null;

  var COLORS = {
    success: 'var(--vert)',
    error:   'var(--rouge)',
    info:    'var(--or-degrade)'
  };

  window.showNotification = function (message, type) {
    var box  = document.getElementById('notification');
    var text = document.getElementById('notificationText');
    if (!box || !text) {           // Page sans zone de notification : on ne perd pas le message.
      window.alert(message);
      return;
    }

    text.textContent = message;

    var dot = box.querySelector('.notification-dot');
    if (dot) dot.style.background = COLORS[type] || COLORS.info;

    box.classList.add('show');
    box.setAttribute('role', type === 'error' ? 'alert' : 'status');

    if (timer) clearTimeout(timer);
    timer = setTimeout(function () {
      box.classList.remove('show');
    }, TIMEOUT);
  };

  // Fermeture au clic
  document.addEventListener('DOMContentLoaded', function () {
    var box = document.getElementById('notification');
    if (!box) return;
    box.addEventListener('click', function () {
      box.classList.remove('show');
      if (timer) clearTimeout(timer);
    });
  });
})(window, document);
