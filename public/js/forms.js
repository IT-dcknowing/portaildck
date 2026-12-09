/* ==========================================================================
   DC-KNOWING : Formulaires du portail
   --------------------------------------------------------------------------
   À ajouter sur un <form data-dck-form> :
   - Validation par étape : DckForms.validateStep(étape) vérifie TOUS les
     champs de l'étape (format e-mail, nombres…), pas seulement les vides.
   - À l'envoi, si un champ d'une étape masquée est invalide, le navigateur
     bloquait l'envoi sans rien dire. On affiche l'étape concernée et on
     signale le champ (la page fournit form.dckShowStep(n)).
   - Anti double-clic : le bouton passe en « Envoi en cours… ».
   - Après une erreur serveur, les champs saisis sont restaurés
     (window.DCK_OLD_INPUT, injecté par partials/form-feedback).
   ========================================================================== */
(function (window, document) {
  'use strict';

  var FIELDS = 'input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea';

  function firstInvalid(container) {
    var fields = container.querySelectorAll(FIELDS);
    for (var i = 0; i < fields.length; i++) {
      if (!fields[i].checkValidity()) return fields[i];
    }
    return null;
  }

  function flag(field) {
    field.classList.add('dck-field-error');
    field.addEventListener('input', function clear() {
      field.classList.remove('dck-field-error');
      field.removeEventListener('input', clear);
    });
  }

  var DckForms = {
    /** Vrai si tous les champs de l'étape sont valides ; sinon signale le premier. */
    validateStep: function (step) {
      if (!step) return true;
      var bad = firstInvalid(step);
      if (!bad) return true;
      flag(bad);
      bad.reportValidity();
      bad.focus({ preventScroll: false });
      return false;
    },

    restoreOldInput: function (form, old) {
      if (!old) return;
      Object.keys(old).forEach(function (name) {
        if (name === '_token') return;
        var value = old[name];
        var fields = form.querySelectorAll('[name="' + name + '"]');
        fields.forEach(function (field) {
          if (field.type === 'checkbox' || field.type === 'radio') {
            field.checked = String(field.value) === String(value);
          } else if (field.type !== 'file') {
            field.value = value == null ? '' : value;
          }
          field.dispatchEvent(new Event('input', { bubbles: true }));
          field.dispatchEvent(new Event('change', { bubbles: true }));
        });
      });
    },

    init: function (form) {
      form.addEventListener('submit', function (e) {
        var bad = firstInvalid(form);
        if (bad) {
          e.preventDefault();
          var step = bad.closest('[data-step]');
          if (step && typeof form.dckShowStep === 'function') {
            form.dckShowStep(step.getAttribute('data-step'));
          }
          // Laisse l'étape s'afficher avant de signaler le champ.
          setTimeout(function () { flag(bad); bad.reportValidity(); bad.focus(); }, 80);
          return;
        }
        var btn = form.querySelector('[type=submit]');
        if (btn) {
          if (form.dataset.sending) { e.preventDefault(); return; }
          form.dataset.sending = '1';
          btn.dataset.label = btn.innerHTML;
          btn.disabled = true;
          btn.innerHTML = 'Envoi en cours…';
          clearTimeout(form._dckTimer);
          form._dckTimer = setTimeout(function () {
            delete form.dataset.sending;
            btn.disabled = false;
            btn.innerHTML = btn.dataset.label;
            var msg = form.querySelector('.dck-timeout-msg');
            if (!msg) {
              msg = document.createElement('p');
              msg.className = 'dck-timeout-msg';
              msg.setAttribute('role', 'alert');
              msg.style.cssText = 'color:#b91c1c;font-size:13px;margin-top:10px;font-weight:600;';
              btn.insertAdjacentElement('afterend', msg);
            }
            msg.textContent = 'L’envoi prend plus de temps que prévu. Vous pouvez réessayer ou nous appeler au 07 67 13 19 93.';
          }, 15000);
        }
      });
    }
  };

  window.DckForms = DckForms;

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-dck-form]').forEach(function (form) {
      DckForms.init(form);
      if (window.DCK_OLD_INPUT) {
        // Après Alpine (chargé en defer) pour que les x-model suivent.
        setTimeout(function () { DckForms.restoreOldInput(form, window.DCK_OLD_INPUT); }, 0);
      }
    });
  });

  // Retour arrière du navigateur : le bouton ne doit pas rester bloqué.
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-dck-form]').forEach(function (form) {
      delete form.dataset.sending;
      var btn = form.querySelector('[type=submit]');
      if (btn && btn.dataset.label) { btn.disabled = false; btn.innerHTML = btn.dataset.label; }
    });
  });
})(window, document);
