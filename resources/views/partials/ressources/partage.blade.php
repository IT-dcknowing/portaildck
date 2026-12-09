{{--
  Barre de partage et « Résumer avec une IA » (cahier des charges §8.1-8.2).
  Paramètres : $titre, $url (URL publique canonique), $resume (facultatif),
  $nature ('article' | 'evenement'). Comportement : public/js/share.js.
  Aucun paramètre de pré-remplissage non garanti : le prompt est copié dans le
  presse-papiers, puis le visiteur le colle dans l'assistant ouvert.
--}}
@php
  $nature = $nature ?? 'article';
  $texteWhatsapp = trim($titre . (! empty($resume) ? ' : ' . \Illuminate\Support\Str::limit($resume, 160, '…') : '')) . ' ' . $url;
@endphp
<div class="res-share" data-share data-share-url="{{ $url }}" data-share-title="{{ $titre }}" data-share-kind="{{ $nature }}">
  <div class="res-share-group" role="group" aria-label="Partager {{ $nature === 'evenement' ? 'cette page' : 'cet article' }}">
    <span class="res-share-label">Partager</span>
    <button type="button" class="res-share-btn" data-share-action="copy" aria-label="Copier le lien de la page">
      <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"/></svg>
      <span>Copier le lien</span>
    </button>
    <button type="button" class="res-share-btn" data-share-action="open"
            data-share-target="https://www.linkedin.com/sharing/share-offsite/?url={{ rawurlencode($url) }}"
            aria-label="Partager sur LinkedIn (nouvelle fenêtre)">
      <span>LinkedIn</span>
    </button>
    <button type="button" class="res-share-btn" data-share-action="open"
            data-share-target="https://wa.me/?text={{ rawurlencode($texteWhatsapp) }}"
            aria-label="Partager sur WhatsApp (nouvelle fenêtre)">
      <span>WhatsApp</span>
    </button>
  </div>
  <div class="res-share-group" role="group" aria-label="Résumer avec une IA">
    <span class="res-share-label">Résumer avec une IA</span>
    <button type="button" class="res-share-btn res-share-btn--ia" data-share-action="summary" data-share-target="https://chatgpt.com/" data-share-service="ChatGPT"
            aria-label="Résumer avec ChatGPT : copie un prompt et ouvre ChatGPT (nouvelle fenêtre)"><span>ChatGPT</span></button>
    <button type="button" class="res-share-btn res-share-btn--ia" data-share-action="summary" data-share-target="https://www.perplexity.ai/" data-share-service="Perplexity"
            aria-label="Résumer avec Perplexity : copie un prompt et ouvre Perplexity (nouvelle fenêtre)"><span>Perplexity</span></button>
    <button type="button" class="res-share-btn res-share-btn--ia" data-share-action="summary" data-share-target="https://gemini.google.com/app" data-share-service="Gemini"
            aria-label="Résumer avec Gemini : copie un prompt et ouvre Gemini (nouvelle fenêtre)"><span>Gemini</span></button>
  </div>
  <p class="res-share-hint">Les boutons IA copient une consigne de résumé : collez-la dans l'assistant qui s'ouvre. Le résumé produit par l'IA ne remplace pas {{ $nature === 'evenement' ? 'cette page' : 'l\'article' }}.</p>
</div>
@once
  <script src="{{ asset('js/share.js') }}" defer></script>
@endonce
