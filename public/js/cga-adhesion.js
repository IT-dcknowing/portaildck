/* ==========================================================================
   DC-KNOWING : adhésion en ligne au CGA
   --------------------------------------------------------------------------
   - Montants saisis en chiffres uniquement, séparateurs ajoutés à l'affichage.
   - Simulateur de /cga et calcul en direct du formulaire /cga/inscription.
   - Formulaire en 5 étapes : chaque « Enregistrer et continuer » envoie
     l'étape au serveur (brouillon), qui valide et renvoie les montants.
   Aucun prix n'est écrit ici : les paramètres viennent de window.DCK_CGA
   (table fee_settings, injectée par la page avec @json).
   ========================================================================== */
(function (window, document) {
  'use strict';

  var C = window.DCK_CGA || {};
  var P = C.parametres || {};
  var NNBSP = ' ';

  function chiffres(s) { return String(s == null ? '' : s).replace(/\D/g, ''); }
  function grouper(digits) { return digits.replace(/\B(?=(\d{3})+(?!\d))/g, NNBSP); }
  function fcfa(n) { return grouper(String(Math.round(n))) + ' F CFA'; }

  /** Même calcul que App\Support\Tarifs::calculCga (le serveur recalcule toujours). */
  function calcul(ca) {
    var forfaitaire = ca <= P.cotisation_seuil_ca;
    var annuelle = forfaitaire ? P.cotisation_forfait : Math.round(ca * P.cotisation_taux / 100);
    var socleAvance = P.socle_mensuel * P.mois_avance;
    return {
      eligible: ca <= P.plafond_eligibilite_ca,
      droit_adhesion: P.droit_adhesion,
      socle_avance: socleAvance,
      total_entree: P.droit_adhesion + socleAvance,
      cotisation_annuelle: annuelle,
      cotisation_mensuelle: Math.round(annuelle / 12)
    };
  }

  function afficher(root, r) {
    root.querySelectorAll('[data-cga-out]').forEach(function (el) {
      var k = el.getAttribute('data-cga-out');
      el.textContent = r && r[k] != null ? fcfa(r[k]) : (el.getAttribute('data-vide') || '');
    });
  }

  /** Champ montant : chiffres seulement, espaces fines ajoutées, curseur conservé. */
  function lierMontant(input) {
    function formater() {
      var pos = input.selectionStart == null ? input.value.length : input.selectionStart;
      var avant = chiffres(input.value.slice(0, pos)).length;
      var d = chiffres(input.value).replace(/^0+(?=\d)/, '').slice(0, 15);
      var out = d ? grouper(d) : '';
      input.value = out;
      if (document.activeElement === input) {
        var i = 0, n = 0;
        while (i < out.length && n < avant) { if (/\d/.test(out[i])) n++; i++; }
        try { input.setSelectionRange(i, i); } catch (e) { /* type sans sélection */ }
      }
    }
    input.addEventListener('input', formater);
    if (input.value) formater();
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-cga-montant]').forEach(lierMontant);

    // ── Simulateur de la page de présentation ──────────────────────────
    document.querySelectorAll('[data-cga-sim]').forEach(function (sim) {
      var input = sim.querySelector('[data-cga-ca]');
      var vide = sim.querySelector('[data-cga-vide]');
      var ok = sim.querySelector('[data-cga-ok]');
      var stop = sim.querySelector('[data-cga-stop]');
      function maj() {
        var d = chiffres(input.value);
        if (!d) { vide.hidden = false; ok.hidden = true; stop.hidden = true; return; }
        var r = calcul(parseInt(d, 10));
        vide.hidden = true;
        ok.hidden = !r.eligible;
        stop.hidden = r.eligible;
        if (r.eligible) afficher(ok, r);
      }
      input.addEventListener('input', maj);
      maj();
    });

    initFormulaire();
  });

  // ── Formulaire en 5 étapes ───────────────────────────────────────────
  function initFormulaire() {
    var form = document.getElementById('cgaForm');
    if (!form) return;

    var steps = [].slice.call(form.querySelectorAll('.cga-step'));
    var total = steps.length;
    var prev = form.querySelector('[data-cga-prev]');
    var next = form.querySelector('[data-cga-next]');
    var submit = form.querySelector('[data-cga-submit]');
    var saved = form.querySelector('[data-cga-saved]');
    var globale = document.querySelector('[data-cga-erreur-globale]');
    var doublon = document.querySelector('[data-cga-doublon]');
    var stop = form.querySelector('[data-cga-stop]');
    var caInput = form.querySelector('[data-cga-ca]');
    var forme = form.querySelector('[name="forme_juridique"]');
    var token = form.querySelector('input[name="_token"]').value;
    var url = form.getAttribute('data-url-etape');
    var docs = {};
    var cur = parseInt(form.getAttribute('data-etape'), 10) || 1;
    var envoi = false;

    form.setAttribute('novalidate', '');

    function etape(n) { return form.querySelector('.cga-step[data-step="' + n + '"]'); }

    function show(n, focus) {
      cur = Math.max(1, Math.min(total, n));
      steps.forEach(function (s) { s.classList.toggle('is-active', parseInt(s.getAttribute('data-step'), 10) === cur); });
      document.querySelectorAll('[data-progress]').forEach(function (li) {
        var k = parseInt(li.getAttribute('data-progress'), 10);
        li.classList.toggle('is-done', k < cur);
        li.classList.toggle('is-current', k === cur);
        if (k === cur) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
      });
      prev.hidden = cur === 1;
      next.hidden = cur === total;
      submit.hidden = cur !== total;
      if (cur === total) construireRecap();
      if (focus) {
        var box = form.closest('.cga-box') || form;
        box.scrollIntoView({ behavior: 'smooth', block: 'start' });
        etape(cur).focus({ preventScroll: true });
      }
    }
    form.dckShowStep = function (n) { show(parseInt(n, 10), true); };

    function messageGlobal(texte) {
      if (!globale) return;
      globale.textContent = texte || '';
      globale.hidden = !texte;
    }

    function effacerErreurs(root) {
      root.querySelectorAll('[data-err]').forEach(function (e) { e.textContent = ''; });
      root.querySelectorAll('[aria-invalid="true"]').forEach(function (e) { e.removeAttribute('aria-invalid'); });
    }

    function afficherErreurs(errors) {
      var premier = null;
      Object.keys(errors || {}).forEach(function (cle) {
        var slot = form.querySelector('[data-err="' + cle + '"]');
        if (!slot) return;
        slot.textContent = errors[cle][0];
        var champ = form.querySelector('[data-champ="' + cle + '"] input, [data-champ="' + cle + '"] select, [data-champ="' + cle + '"] textarea');
        if (champ) {
          champ.setAttribute('aria-invalid', 'true');
          if (!premier) premier = champ;
        }
      });
      if (premier) {
        var s = premier.closest('.cga-step');
        if (s && parseInt(s.getAttribute('data-step'), 10) !== cur) show(parseInt(s.getAttribute('data-step'), 10), false);
        premier.focus();
      }
    }

    function calculEnDirect() {
      var d = caInput ? chiffres(caInput.value) : '';
      var r = d ? calcul(parseInt(d, 10)) : null;
      afficher(document, r || { droit_adhesion: P.droit_adhesion, socle_avance: P.socle_mensuel * P.mois_avance, total_entree: P.droit_adhesion + P.socle_mensuel * P.mois_avance });
      if (stop) stop.hidden = !r || r.eligible;
      return r;
    }

    function exigerStatuts() {
      var f = form.querySelector('[name="pieces[statuts]"]');
      if (!f) return;
      var societe = !forme || forme.value !== 'EI';
      f.required = societe && !docs.statuts && !f.files.length;
      var etoile = f.closest('.cga-field').querySelector('[data-req-piece]');
      if (etoile) etoile.hidden = !societe;
    }

    function appliquerEtat(j) {
      if (!j) return;
      if (doublon) doublon.hidden = !j.doublon;
      (j.documents || []).forEach(function (doc) {
        docs[doc.type] = doc;
        var info = form.querySelector('[data-doc="' + doc.type + '"]');
        if (info) info.textContent = 'Reçu : ' + doc.nom + ' (' + doc.taille + '). Vous pouvez le remplacer.';
        var f = form.querySelector('[name="pieces[' + doc.type + ']"]');
        if (f) { f.value = ''; f.required = false; }
      });
      exigerStatuts();
      if (j.calcul) afficher(document, j.calcul);
      if (stop) stop.hidden = j.eligible !== false;
    }

    function enregistrer() {
      var s = etape(cur);
      messageGlobal('');
      effacerErreurs(s);
      if (window.DckForms && !window.DckForms.validateStep(s)) return;

      if (cur === 2) {
        var r = calculEnDirect();
        if (r && !r.eligible) { stop.querySelector('a').focus(); return; }
      }

      var fd = new FormData();
      fd.append('_token', token);
      var tropGros = null;
      s.querySelectorAll('input, select, textarea').forEach(function (el) {
        if (!el.name) return;
        if (el.type === 'file') {
          if (el.files.length) {
            if (el.files[0].size > parseInt(el.getAttribute('data-max'), 10)) tropGros = el;
            fd.append(el.name, el.files[0]);
          }
        } else if ((el.type !== 'checkbox' && el.type !== 'radio') || el.checked) {
          fd.append(el.name, el.value);
        }
      });
      if (tropGros) {
        var cle = tropGros.name.replace('pieces[', 'pieces.').replace(']', '');
        var e = {}; e[cle] = ['Chaque pièce doit peser 5 Mo au maximum.'];
        afficherErreurs(e);
        return;
      }

      envoi = true;
      next.disabled = true;
      saved.textContent = 'Enregistrement en cours…';

      fetch(url + '/' + cur, {
        method: 'POST', body: fd, credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (j) { return { status: res.status, j: j }; });
      }).then(function (o) {
        var j = o.j || {};
        if (o.status === 200) {
          appliquerEtat(j);
          var email = form.querySelector('[name="email"]');
          saved.textContent = 'Brouillon enregistré.' + (j.reprise_envoyee && email && email.value ? ' Le lien pour reprendre votre demande a été envoyé à ' + email.value + '.' : '');
          if (j.eligible === false) { stop.hidden = false; stop.querySelector('a').focus(); return; }
          show(cur + 1, true);
        } else if (o.status === 422) {
          appliquerEtat(j.ok ? j : null);
          saved.textContent = '';
          afficherErreurs(j.errors);
        } else if (o.status === 409 && j.redirect) {
          window.location.assign(j.redirect);
        } else if (o.status === 409) {
          saved.textContent = '';
          messageGlobal(j.message || 'Votre session a expiré.');
          show(j.etape || 1, true);
        } else if (o.status === 419) {
          saved.textContent = '';
          messageGlobal('Votre session a expiré. Rechargez la page : vos étapes déjà enregistrées sont conservées.');
        } else {
          saved.textContent = '';
          messageGlobal('L’enregistrement n’a pas abouti. Réessayez dans un instant' + (C.telephone ? ' ou appelez le centre au ' + C.telephone : '') + '.');
        }
      }).catch(function () {
        saved.textContent = '';
        messageGlobal('Connexion impossible. Vos saisies restent sur cette page : réessayez dans un instant.');
      }).then(function () {
        envoi = false;
        next.disabled = false;
      });
    }

    function texteChamp(el) {
      if (el.tagName === 'SELECT') return el.value ? el.options[el.selectedIndex].text : '';
      return (el.value || '').trim();
    }

    function construireRecap() {
      var recap = form.querySelector('[data-cga-recap]');
      if (!recap) return;
      recap.textContent = '';
      [1, 2, 3, 4].forEach(function (n) {
        var s = etape(n);
        var titre = document.createElement('h4');
        titre.textContent = s.querySelector('legend').textContent.replace(/^\d+\.\s*/, '');
        var dl = document.createElement('dl');
        s.querySelectorAll('.cga-field').forEach(function (f) {
          var label = f.querySelector('label');
          var el = f.querySelector('input, select, textarea');
          var valeur;
          if (el.type === 'file') {
            var type = f.getAttribute('data-piece');
            valeur = el.files.length ? el.files[0].name : (docs[type] ? docs[type].nom : '');
          } else {
            valeur = texteChamp(el);
            if (el.hasAttribute('data-cga-montant') && valeur) valeur += ' F CFA';
            if (el.type === 'date' && /^\d{4}-\d{2}-\d{2}$/.test(valeur)) valeur = valeur.split('-').reverse().join('/');
          }
          if (!valeur) return;
          var dt = document.createElement('dt');
          dt.textContent = label.textContent.replace('*', '').trim();
          var dd = document.createElement('dd');
          dd.textContent = valeur;
          dl.appendChild(dt); dl.appendChild(dd);
        });
        if (dl.children.length) { recap.appendChild(titre); recap.appendChild(dl); }
      });
    }

    next.addEventListener('click', function () { if (!envoi) enregistrer(); });
    prev.addEventListener('click', function () { messageGlobal(''); show(cur - 1, true); });
    if (caInput) caInput.addEventListener('input', calculEnDirect);
    if (forme) forme.addEventListener('change', exigerStatuts);
    form.querySelectorAll('input[type=file]').forEach(function (f) { f.addEventListener('change', exigerStatuts); });

    // Entrée dans un champ : enregistre l'étape au lieu d'envoyer tout le formulaire.
    form.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' || cur === total) return;
      var t = e.target;
      if (t.tagName === 'TEXTAREA' || t.tagName === 'BUTTON' || t.tagName === 'A') return;
      e.preventDefault();
      if (!envoi) enregistrer();
    });

    // État initial : brouillon repris, erreurs renvoyées par la validation finale.
    if (C.etat) {
      (C.etat.documents || []).forEach(function (doc) { docs[doc.type] = doc; });
      exigerStatuts();
    }
    calculEnDirect();
    if (C.etat && C.etat.calcul) afficher(document, C.etat.calcul);
    var erreurs = C.erreurs || [];
    if (erreurs.length) {
      var champ = form.querySelector('[data-champ="' + erreurs[0] + '"]') || form.querySelector('[data-err="' + erreurs[0] + '"]');
      var s = champ && champ.closest('.cga-step');
      if (s) cur = parseInt(s.getAttribute('data-step'), 10);
    }
    show(cur, erreurs.length > 0);
    // Après restauration des saisies par forms.js : recalcule.
    setTimeout(calculEnDirect, 50);
  }
})(window, document);
