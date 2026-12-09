/* ==========================================================================
   DC-KNOWING : Partage et « Résumer avec une IA » (cahier des charges §8.1-8.2)
   Composant : resources/views/partials/ressources/partage.blade.php
   - Copier le lien ; LinkedIn / WhatsApp via leurs URLs de partage officielles.
   - Résumer : copie un prompt dans le presse-papiers ET ouvre l'assistant,
     pendant le clic (anti-blocage des pop-ups). Si la copie échoue : fenêtre
     de repli avec champ sélectionnable et bouton Copier.
   ========================================================================== */
(function () {
  'use strict';

  var barres = document.querySelectorAll('[data-share]');
  if (!barres.length) return;

  function makeSummaryPrompt(url, title, kind) {
    var objet = kind === 'evenement' ? 'la page publique suivante' : "l'article public suivant";
    return 'Lis ' + objet + ' : ' + title + ' (' + url + ').\n' +
      'Résume-le en français en distinguant :\n' +
      '1) les idées essentielles, 2) les obligations ou étapes,\n' +
      '3) les points de vigilance, 4) les sources citées.\n' +
      "N'ajoute pas de règle qui n'apparaît pas dans " + (kind === 'evenement' ? 'la page' : "l'article") + '.\n' +
      'Si tu ne peux pas accéder à la page, indique-le clairement.';
  }

  // ── Toast (annonce lue par les lecteurs d'écran) ──────────────────────────
  var toast, toastTimer;
  function showToast(message) {
    if (!toast) {
      toast = document.createElement('div');
      toast.className = 'res-toast';
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove('is-visible'); }, 5000);
  }

  // ── Fenêtre de repli : texte sélectionnable + bouton Copier ───────────────
  var dialog, dialogText, dialogTitle, dialogHelp, dialogLink, dernierFocus;
  function ensureDialog() {
    if (dialog) return;
    dialog = document.createElement('dialog');
    dialog.className = 'res-dialog';
    dialog.setAttribute('aria-labelledby', 'res-dialog-title');
    dialog.innerHTML =
      '<h2 id="res-dialog-title" class="res-dialog-title"></h2>' +
      '<p class="res-dialog-help" id="res-dialog-help"></p>' +
      '<label class="res-dialog-label" for="res-dialog-text">Texte à copier</label>' +
      '<textarea id="res-dialog-text" class="res-dialog-text" rows="7" readonly aria-describedby="res-dialog-help"></textarea>' +
      '<div class="res-dialog-actions">' +
      '<button type="button" class="res-share-btn res-share-btn--ia" data-dialog-copy>Copier</button>' +
      '<a class="res-dialog-link" target="_blank" rel="noopener noreferrer" hidden></a>' +
      '<button type="button" class="res-share-btn" data-dialog-close>Fermer</button>' +
      '</div>';
    document.body.appendChild(dialog);
    dialogText = dialog.querySelector('textarea');
    dialogTitle = dialog.querySelector('.res-dialog-title');
    dialogHelp = dialog.querySelector('.res-dialog-help');
    dialogLink = dialog.querySelector('.res-dialog-link');

    dialog.querySelector('[data-dialog-close]').addEventListener('click', closeDialog);
    dialog.addEventListener('close', function () { if (dernierFocus) dernierFocus.focus(); });
    dialog.addEventListener('click', function (e) { if (e.target === dialog) closeDialog(); });
    dialog.querySelector('[data-dialog-copy]').addEventListener('click', function () {
      dialogText.focus();
      dialogText.select();
      copyText(dialogText.value).then(function () {
        showToast('Texte copié.');
      }, function () {
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        showToast(ok ? 'Texte copié.' : 'Copie automatique impossible : le texte est sélectionné, utilisez Ctrl+C (ou appui long › Copier).');
      });
    });
  }

  function showFallback(opts) {
    ensureDialog();
    dernierFocus = document.activeElement;
    dialogTitle.textContent = opts.title;
    dialogHelp.textContent = opts.help;
    dialogText.value = opts.text;
    if (opts.link) {
      dialogLink.href = opts.link.href;
      dialogLink.textContent = opts.link.label;
      dialogLink.hidden = false;
    } else {
      dialogLink.hidden = true;
    }
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', '');
    dialogText.focus();
    dialogText.select();
  }

  function closeDialog() {
    if (typeof dialog.close === 'function') dialog.close();
    else { dialog.removeAttribute('open'); if (dernierFocus) dernierFocus.focus(); }
  }

  function copyText(text) {
    if (!navigator.clipboard || !window.isSecureContext) {
      return Promise.reject(new Error('Presse-papiers indisponible'));
    }
    return navigator.clipboard.writeText(text);
  }

  function openWindow(url) {
    var w = window.open(url, '_blank');
    if (w) { try { w.opener = null; } catch (e) { /* inter-origine */ } }
    return !!w;
  }

  // ── Actions ───────────────────────────────────────────────────────────────
  function handle(btn, bar) {
    var url = bar.getAttribute('data-share-url') || window.location.href;
    var title = bar.getAttribute('data-share-title') || document.title;
    var kind = bar.getAttribute('data-share-kind') || 'article';
    var action = btn.getAttribute('data-share-action');
    var target = btn.getAttribute('data-share-target');

    if (action === 'copy') {
      copyText(url).then(function () {
        showToast('Lien copié dans le presse-papiers.');
      }, function () {
        showFallback({ title: 'Copier le lien', help: 'La copie automatique a échoué : copiez le lien ci-dessous.', text: url });
      });
      return;
    }

    if (action === 'open') {
      if (!openWindow(target)) window.location.href = target;
      return;
    }

    if (action === 'summary') {
      var service = btn.getAttribute('data-share-service') || 'l\'assistant';
      var prompt = makeSummaryPrompt(url, title, kind);
      // La copie démarre pendant le clic, avant l'ouverture de l'onglet
      // (le document perd ensuite le focus) ; l'onglet s'ouvre dans le même geste.
      var copie = copyText(prompt);
      var ouvert = openWindow(target);
      copie.then(function () {
        showToast(ouvert
          ? 'Prompt copié. Collez-le dans ' + service + ' qui vient de s\'ouvrir.'
          : 'Prompt copié. Ouvrez ' + service + ' puis collez-le.');
        if (!ouvert) showFallback({
          title: 'Résumer avec ' + service,
          help: 'La fenêtre de ' + service + ' a été bloquée. Le prompt est copié : ouvrez ' + service + ' et collez-le.',
          text: prompt, link: { href: target, label: 'Ouvrir ' + service }
        });
      }, function () {
        showFallback({
          title: 'Résumer avec ' + service,
          help: 'Copiez ce prompt puis collez-le dans ' + service + '. Le résumé ne remplace pas la page d\'origine.',
          text: prompt, link: { href: target, label: 'Ouvrir ' + service }
        });
      });
    }
  }

  Array.prototype.forEach.call(barres, function (bar) {
    bar.classList.add('is-ready');
    bar.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-share-action]');
      if (!btn || !bar.contains(btn)) return;
      e.preventDefault();
      handle(btn, bar);
    });
  });
})();
