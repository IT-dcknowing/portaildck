{{-- Affiche une réponse telle qu'envoyée : texte, fichier, liste ou objet imbriqué (récursif). --}}
@if(is_array($valeur) && ! empty($valeur['_fichier']))
  <span class="ad-fichier">
    <strong>{{ $valeur['nom'] ?? 'Fichier' }}</strong>
    @isset($valeur['libelle'])<span class="a-muted">({{ $valeur['libelle'] }})</span>@endisset
    @isset($valeur['taille'])<span class="a-muted">{{ $valeur['taille'] >= 1048576 ? number_format($valeur['taille'] / 1048576, 1, ',', ' ').' Mo' : max(1, (int) round($valeur['taille'] / 1024)).' Ko' }}</span>@endisset
    @isset($valeur['type'])<span class="a-muted">{{ $valeur['type'] }}</span>@endisset
    <span class="ad-coord">{{ isset($valeur['stockage']) ? 'Stocké : '.$valeur['stockage'] : 'Fichier non conservé par le formulaire (nom et taille seulement)' }}</span>
  </span>
@elseif(is_array($valeur) && $valeur === [])
  <span class="ad-valeur-vide">(vide)</span>
@elseif(is_array($valeur) && array_is_list($valeur) && collect($valeur)->every(fn ($v) => ! is_array($v)))
  <ul class="ad-liste-simple">
    @foreach($valeur as $v)<li>@include('admin.demandes._valeur', ['valeur' => $v])</li>@endforeach
  </ul>
@elseif(is_array($valeur))
  <div class="ad-imbrique">
    <dl class="a-dl">
      @foreach($valeur as $k => $v)
        @php($lib = is_string($k) ? $demande->libelleChamp($k) : null)
        <dt>{{ $lib ?? (is_int($k) ? '#'.($k + 1) : $k) }}</dt>
        <dd>@include('admin.demandes._valeur', ['valeur' => $v])</dd>
      @endforeach
    </dl>
  </div>
@elseif(is_bool($valeur))
  {{ $valeur ? 'Oui' : 'Non' }}
@elseif($valeur === null || $valeur === '')
  <span class="ad-valeur-vide">(vide)</span>
@else<span class="ad-texte">{{ $valeur }}</span>@endif
