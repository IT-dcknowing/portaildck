{{-- Réponse du client (formulaire d'origine ou informations du suivi) : texte, liste ou objet imbriqué. --}}
@if(is_array($valeur) && $valeur === [])
  <span class="ad-valeur-vide">(vide)</span>
@elseif(is_array($valeur) && array_is_list($valeur) && collect($valeur)->every(fn ($v) => ! is_array($v)))
  <ul class="ad-liste-simple">
    @foreach($valeur as $v)<li>@include('admin.creations._valeur', ['valeur' => $v])</li>@endforeach
  </ul>
@elseif(is_array($valeur))
  <div class="ad-imbrique">
    <dl class="a-dl">
      @foreach($valeur as $k => $v)
        <dt>{{ is_int($k) ? '#'.($k + 1) : \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', $k)) }}</dt>
        <dd>@include('admin.creations._valeur', ['valeur' => $v])</dd>
      @endforeach
    </dl>
  </div>
@elseif(is_bool($valeur))
  {{ $valeur ? 'Oui' : 'Non' }}
@elseif($valeur === null || $valeur === '')
  <span class="ad-valeur-vide">(vide)</span>
@else<span class="ad-texte">{{ $valeur }}</span>@endif
