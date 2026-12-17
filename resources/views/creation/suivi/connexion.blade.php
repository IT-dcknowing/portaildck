@extends('creation.layout', ['sansTiers' => true])

{{-- Connexion à l'espace « Suivi de mon dossier » : référence + code à 6 chiffres reçu par e-mail. --}}
@section('contenu')
  <div class="cga-wrap">
    <section class="cga-sec crea-connexion" style="padding-top:40px" aria-labelledby="crea-connexion">
      <div>
        <span class="cga-pill">Création d'entreprise</span>
        <h1 class="cga-h1" id="crea-connexion">Suivi de <em>mon dossier</em></h1>
        <p class="cga-lead">Saisissez la référence de votre dossier (par exemple CRE-{{ now()->year }}-00012) et le code à 6 chiffres reçu par e-mail. Pas de mot de passe à retenir.</p>
      </div>

      <div class="cga-box crea-connexion__box">
        @include('creation.suivi._flash')
        <form method="POST" action="{{ route('creation.suivi.connexion') }}" novalidate>
          @csrf
          <div class="cga-field">
            <label for="reference">Référence du dossier <span class="cga-req">*</span></label>
            <input id="reference" name="reference" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="30" required
                   value="{{ old('reference', $reference) }}" placeholder="CRE-{{ now()->year }}-00012">
          </div>
          <div class="cga-field">
            <label for="code">Code d'accès <span class="cga-req">*</span></label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" required placeholder="6 chiffres" class="crea-code">
            <span class="cga-hint">Le code figure dans l'e-mail « Votre demande est bien reçue » ou « Votre code d'accès ».</span>
          </div>
          <button type="submit" class="dk-btn dk-btn-primary crea-btn-plein">Ouvrir mon dossier</button>
        </form>

        <form method="POST" action="{{ route('creation.suivi.code') }}" class="crea-nouveau-code">
          @csrf
          <input type="hidden" name="reference" value="{{ old('reference', $reference) }}" data-copie-reference>
          <p class="cga-small" style="margin:0 0 8px">Code perdu ou expiré ? Nous l'envoyons à l'adresse e-mail du dossier.</p>
          <button type="submit" class="dk-btn dk-btn-ghost crea-btn-plein">Recevoir un nouveau code</button>
        </form>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
<script>
  // Le bouton « Recevoir un nouveau code » reprend la référence saisie.
  (function () {
    var ref = document.getElementById('reference'), copie = document.querySelector('[data-copie-reference]');
    if (!ref || !copie) return;
    ref.addEventListener('input', function () { copie.value = ref.value; });
    copie.form.addEventListener('submit', function (e) {
      copie.value = ref.value;
      if (!ref.value.trim()) { e.preventDefault(); ref.focus(); ref.reportValidity && ref.reportValidity(); }
    });
  })();
</script>
@endpush
