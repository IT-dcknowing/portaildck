{{-- Moyens de paiement du parcours création (cabinet, Wave, Orange Money).
     Numéros : config('creation.paiement') ; vides, le client les demande à son conseiller. --}}
@php
  $moyens = config('creation.paiement', []);
  $montantDu = \App\Services\CreationEspaceClient::montantAPayer($dossier);
@endphp
<div class="cga-pay crea-pay">
  <div class="cga-box">
    <h3 class="cga-h3">Au cabinet</h3>
    <p class="cga-p">{{ config('dck.cga.adresse') }}.</p>
    <p class="cga-small" style="margin:0">Présentez la référence <strong>{{ $dossier->reference }}</strong>. Un reçu vous est envoyé dès l'encaissement.</p>
  </div>
  @foreach(['wave', 'orange_money'] as $m)
    <div class="cga-box">
      <h3 class="cga-h3">{{ $moyens[$m]['libelle'] ?? $m }}</h3>
      @if(! empty($moyens[$m]['numero']))
        <p class="cga-p crea-num">{{ $moyens[$m]['numero'] }}</p>
        <p class="cga-small" style="margin:0 0 8px">Titulaire : {{ $moyens[$m]['titulaire'] ?? 'DC-KNOWING' }}</p>
      @else
        <p class="cga-p">Numéro communiqué par votre conseiller.</p>
      @endif
      @if($montantDu)
        <p class="cga-small" style="margin:0 0 8px">Montant : <strong>{{ \App\Services\CreationEspaceClient::montant($montantDu) }}</strong></p>
      @endif
      <p class="cga-small" style="margin:0">Indiquez la référence <strong>{{ $dossier->reference }}</strong> dans le motif, puis déposez la capture ou le reçu dans votre espace de suivi.</p>
    </div>
  @endforeach
</div>
<p class="cga-small" style="margin-top:12px">Aucune démarche ne commence avant la validation du paiement (ou de l'acompte).</p>
