{{--
  Retour visible après l'envoi d'un formulaire (succès, erreur, champs à corriger)
  et restauration de la saisie. À inclure une fois dans les pages à formulaire,
  avec <script src="{{ asset('js/forms.js') }}"></script>.
--}}
@php
  $dckFlashType = session('success') ? 'success' : ((session('error') || $errors->any()) ? 'error' : null);
  // Mesure d'audience : type de demande confirmée (événement generate_lead, js/analytics.js).
  $dckLeadType = [
    'services.cga' => 'cga', 'services.creation' => 'creation',
    'services.modification' => 'modification', 'services.radiation' => 'radiation',
    'services.juridique' => 'juridique',
  ][optional(request()->route())->getName()] ?? '';
@endphp

@if($dckFlashType)
<div class="dck-flash dck-flash--{{ $dckFlashType }}" id="dckFlash" role="{{ $dckFlashType === 'error' ? 'alert' : 'status' }}"@if($dckFlashType === 'success' && $dckLeadType) data-dck-lead-success="{{ $dckLeadType }}"@endif>
  <div class="dck-flash__body">
    <strong class="dck-flash__title">
      {{ $dckFlashType === 'success' ? 'Demande envoyée' : 'Votre demande n\'est pas encore partie' }}
    </strong>
    @if(session('success'))
      <p>{{ session('success') }}</p>
    @elseif(session('error'))
      <p>{{ session('error') }}</p>
    @endif
    @if($errors->any())
      <p>Merci de corriger les points suivants :</p>
      <ul>
        @foreach($errors->all() as $message)
          <li>{{ $message }}</li>
        @endforeach
      </ul>
    @endif
  </div>
  <button type="button" class="dck-flash__close" aria-label="Fermer" onclick="this.parentElement.remove()">×</button>
</div>
@endif

@if(session()->hasOldInput())
<script>window.DCK_OLD_INPUT = @json(\Illuminate\Support\Arr::except(session()->getOldInput(), ['_token']));</script>
@endif
