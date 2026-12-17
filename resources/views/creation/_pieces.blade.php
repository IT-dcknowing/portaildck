{{-- Liste des pièces d'un dossier de création. $avecDepot : formulaire de dépôt et statut (espace de suivi). --}}
@php
  use App\Services\CreationEspaceClient;
  $avecDepot = $avecDepot ?? false;
  $statutsPieces = config('creation.statuts_pieces', []);
  $ext = strtoupper(implode(', ', array_diff(config('creation.fichiers.extensions', []), ['jpeg'])));
  $mo = (int) round(config('creation.fichiers.taille_max_ko', 10240) / 1024);
@endphp
<ol class="crea-pieces">
  @foreach($pieces as $piece)
    <li class="crea-piece crea-piece--{{ $piece->statut }}" id="piece-{{ $piece->id }}">
      <div class="crea-piece__tete">
        <div class="crea-piece__texte">
          <p class="crea-piece__libelle">{{ $piece->libelle }}</p>
          @if($piece->condition)<p class="crea-piece__si">Seulement {{ $piece->condition }}.</p>@endif
          @if($piece->par === 'cabinet')
            <p class="crea-piece__cabinet">Préparée par le cabinet, vous la signez.</p>
          @endif
        </div>
        @if($avecDepot)
          <span class="crea-statut crea-statut--{{ $piece->statut }}">{{ $piece->par === 'cabinet' && $piece->statut === 'manquante' ? 'Par le cabinet' : ($statutsPieces[$piece->statut] ?? $piece->statut) }}</span>
        @endif
      </div>
      @if($avecDepot)
        @if($piece->commentaire && in_array($piece->statut, ['a_refaire', 'non_concernee', 'validee', 'recue'], true))
          <p class="crea-piece__commentaire"><strong>Votre conseiller :</strong> {{ $piece->commentaire }}</p>
        @endif
        @if(! empty($piece->fichiers))
          <p class="crea-piece__fichiers">{{ count($piece->fichiers) }} fichier{{ count($piece->fichiers) > 1 ? 's' : '' }} déposé{{ count($piece->fichiers) > 1 ? 's' : '' }} : {{ collect($piece->fichiers)->pluck('nom')->implode(', ') }}</p>
        @endif
        @if(CreationEspaceClient::pieceDeposable($piece))
          <form class="crea-depot" method="POST" action="{{ route('creation.suivi.piece', $piece->id) }}" enctype="multipart/form-data">
            @csrf
            <label class="crea-depot__label" for="fichiers-{{ $piece->id }}">{{ $piece->statut === 'recue' ? 'Ajouter un fichier' : 'Déposer le fichier' }} ({{ $ext }}, {{ $mo }} Mo max)</label>
            <div class="crea-depot__ligne">
              <input id="fichiers-{{ $piece->id }}" type="file" name="fichiers[]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple required>
              <button type="submit" class="dk-btn dk-btn-primary crea-btn-sm">Envoyer</button>
            </div>
          </form>
        @endif
      @endif
    </li>
  @endforeach
</ol>
