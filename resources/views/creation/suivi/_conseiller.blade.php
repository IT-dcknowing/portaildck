{{-- Bloc « Mon conseiller » : photo (ou initiales), nom, WhatsApp ; à défaut, coordonnées du cabinet. --}}
<div class="crea-conseiller cga-box" id="conseiller">
  @if($contact['photo'])
    <img class="crea-avatar" src="{{ $contact['photo'] }}" alt="" width="64" height="64" loading="lazy">
  @else
    <span class="crea-avatar crea-avatar--initiales" aria-hidden="true">{{ $contact['initiales'] }}</span>
  @endif
  <div class="crea-conseiller__texte">
    <p class="cga-k" style="margin:0 0 4px">{{ $titre ?? 'Mon conseiller' }}</p>
    <p class="crea-conseiller__nom">{{ $contact['nom'] }}</p>
    <p class="cga-small" style="margin:0">WhatsApp : {{ $contact['whatsapp'] }}@unless($contact['est_conseiller']) · {{ $contact['email'] }}@endunless</p>
  </div>
  @if($contact['lien_whatsapp'])
    <a class="dk-btn dk-btn-primary crea-wa" href="{{ $contact['lien_whatsapp'] }}" target="_blank" rel="noopener">Écrire sur WhatsApp</a>
  @endif
</div>
