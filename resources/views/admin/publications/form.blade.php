@extends('admin.layout')
@php
  $nouveau = ! $p->exists;
  $feminin = $type === 'actualite';
  $titrePage = $nouveau ? $libelles[3] : 'Modifier '.($feminin ? 'l\'actualité' : 'l\'article');
  $etat = $p->exists ? $p->etat() : 'brouillon';
  $prefixeUrl = $type === 'article' ? '/ressources/' : '/actualites/';
  $imageId = (string) old('image_id', $p->image_id);
  $imageSocialeId = (string) old('image_sociale_id', $p->image_sociale_id);
  $datePub = old('publie_le', $p->publie_le?->format('Y-m-d\TH:i'));
@endphp
@section('title', $titrePage)
@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-contenus.css') }}?v={{ @filemtime(public_path('css/admin-contenus.css')) }}">
@endpush
@section('content')
  <div class="a-top">
    <div>
      <p class="ac-retour"><a href="{{ route($routes.'.index') }}">← {{ $libelles[1] }}</a></p>
      <h1>{{ $titrePage }}</h1>
      @if($p->exists)
        <p>
          <span class="{{ $p->classeBadge() }}">{{ $p->libelleEtat() }}</span>
          @if($p->estProgrammee()) <span class="a-muted">mise en ligne le {{ $p->publie_le->format('d/m/Y à H:i') }}</span>@endif
          @if($p->estVisible()) <a href="{{ $p->urlPublique() }}" target="_blank" rel="noopener">{{ $p->chemin() }}</a>@endif
        </p>
      @endif
    </div>
    @if($p->exists)
    <div class="a-actions">
      <a class="a-btn" href="{{ route($routes.'.versions', $p->id) }}">Versions ({{ $nbVersions ?? 0 }})</a>
      <a class="a-btn" href="{{ route($routes.'.apercu', $p->id) }}" target="_blank" rel="noopener">Aperçu enregistré</a>
    </div>
    @endif
  </div>

  @if($errors->any())
    <div class="a-flash a-flash-err" role="alert">
      Le formulaire contient des erreurs :
      <ul class="ac-erreurs">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <form method="POST" id="pub-form" enctype="multipart/form-data"
        action="{{ $nouveau ? route($routes.'.store') : route($routes.'.update', $p->id) }}" novalidate>
    @csrf
    @unless($nouveau) @method('PUT') <input type="hidden" name="id" value="{{ $p->id }}"> @endunless

    <div class="ac-form">
      <div class="ac-principal">
        <section class="a-carte ac-pile">
          <div class="a-champ">
            <label for="titre">Titre *</label>
            <input class="a-input ac-titre" type="text" id="titre" name="titre" value="{{ old('titre', $p->titre) }}" maxlength="255" required autocomplete="off">
            @error('titre')<span class="a-erreur">{{ $message }}</span>@enderror
          </div>
          <div class="a-champ">
            <label for="slug">Slug (adresse de la page)</label>
            <div class="ac-slug">
              <span class="a-muted">{{ $prefixeUrl }}</span>
              <input class="a-input" type="text" id="slug" name="slug" value="{{ old('slug', $p->slug) }}" maxlength="150"
                     pattern="[a-z0-9]+(-[a-z0-9]+)*" data-auto="{{ $p->slug || old('slug') ? '0' : '1' }}" autocomplete="off" spellcheck="false">
            </div>
            <small>Généré depuis le titre, modifiable : minuscules sans accent, chiffres et tirets.@if($p->estVisible()) Attention : changer le slug d'une page publiée change son adresse.@endif</small>
            @error('slug')<span class="a-erreur">{{ $message }}</span>@enderror
          </div>
        </section>

        <section class="a-carte ac-pile">
          <div class="a-champ">
            <label for="html">Code HTML du contenu</label>
            <textarea class="a-textarea a-code" id="html" name="html" spellcheck="false" rows="24"
                      placeholder="<h2>Intertitre</h2>&#10;<p>Votre texte…</p>">{{ old('html', $p->html) }}</textarea>
            <small>Collez le HTML (le titre de la page et l'image principale sont ajoutés par le gabarit : commencez vos intertitres en &lt;h2&gt;). Les scripts, formulaires et éléments dangereux sont retirés à l'affichage ; le code saisi est conservé tel quel ici. Un bloc &lt;style&gt; collé dans le HTML est traité comme le CSS complémentaire.</small>
            @error('html')<span class="a-erreur">{{ $message }}</span>@enderror
          </div>
          <div class="a-champ">
            <label for="css">CSS complémentaire (facultatif)</label>
            <textarea class="a-textarea a-code ac-css" id="css" name="css" spellcheck="false" rows="10"
                      placeholder=".encadre { border: 2px solid #000; padding: 16px; }">{{ old('css', $p->css) }}</textarea>
            <small>Isolé à cette page : chaque règle est automatiquement limitée au contenu (préfixe <code>.{{ $p->exists ? $p->classeConteneur() : 'dk-pub-…' }}</code>). « body », « html » et « :root » visent le conteneur du contenu. @import, expression() et javascript: sont retirés ; url() accepte https:, les chemins du site et data:image.</small>
            @error('css')<span class="a-erreur">{{ $message }}</span>@enderror
          </div>
        </section>
      </div>

      <aside class="ac-cote">
        <section class="a-carte ac-pile">
          <h2>Publication</h2>
          <div class="a-champ">
            <label for="publie_le">Date de publication</label>
            <input class="a-input" type="datetime-local" id="publie_le" name="publie_le" value="{{ $datePub }}">
            <small>Heure d'Abidjan (GMT). Une date à venir + « Programmer » : mise en ligne automatique à cette heure.</small>
            @error('publie_le')<span class="a-erreur">{{ $message }}</span>@enderror
          </div>
          <div class="ac-boutons">
            <button type="submit" class="a-btn" formaction="{{ route($routes.'.apercu.formulaire') }}" formtarget="_blank" data-apercu>Prévisualiser</button>
            @if(in_array($etat, ['publie', 'programme', 'archive'], true))
              <button type="submit" class="a-btn a-btn-noir" name="action" value="enregistrer">Enregistrer les modifications</button>
            @endif
            @if($etat !== 'brouillon')
              <button type="submit" class="a-btn" name="action" value="brouillon">Repasser en brouillon</button>
            @else
              <button type="submit" class="a-btn a-btn-noir" name="action" value="brouillon">Enregistrer en brouillon</button>
            @endif
            @if($etat !== 'publie')
              <button type="submit" class="a-btn a-btn-primaire" name="action" value="publier">Publier maintenant</button>
            @endif
            <button type="submit" class="a-btn" name="action" value="programmer">Programmer à la date choisie</button>
          </div>
          @unless($nouveau)
            <div class="ac-boutons ac-boutons-sec">
              @if($p->statut === 'publie')
                <button type="submit" class="a-btn a-btn-petit" form="form-depublier">Dépublier</button>
              @endif
              @if($p->statut !== 'archive')
                <button type="submit" class="a-btn a-btn-petit" form="form-archiver">Archiver</button>
              @endif
              <button type="submit" class="a-btn a-btn-petit a-btn-danger" form="form-supprimer">Supprimer</button>
            </div>
          @endunless
        </section>

        <section class="a-carte ac-pile">
          <h2>{{ $feminin ? 'Photo principale' : 'Image de couverture' }}</h2>
          @php $choisie = $medias->firstWhere('id', (int) $imageId) ?? ($p->image && (string) $p->image_id === $imageId ? $p->image : null); @endphp
          <div class="ac-apercu-image" id="apercu-image">
            @if($choisie)
              <img src="{{ $choisie->urlAffichage() }}" alt="" width="{{ $choisie->largeur }}" height="{{ $choisie->hauteur }}">
            @else
              <span class="a-muted">Aucune image</span>
            @endif
          </div>
          <details class="ac-biblio" @if($errors->has('image_id')) open @endif>
            <summary>Choisir dans la bibliothèque ({{ $medias->count() }})</summary>
            <div class="ac-grille-choix" role="radiogroup" aria-label="Image principale">
              <label class="ac-choix ac-choix-vide">
                <input type="radio" name="image_id" value="" @checked($imageId === '') data-src="">
                <span>Aucune image</span>
              </label>
              @if($p->image && ! $medias->contains('id', $p->image_id))
                <label class="ac-choix"><input type="radio" name="image_id" value="{{ $p->image->id }}" @checked($imageId === (string) $p->image->id) data-src="{{ $p->image->urlAffichage() }}" data-alt="{{ $p->image->alt }}"><img src="{{ $p->image->urlAffichage() }}" alt="" loading="lazy"><span>{{ $p->image->nom_origine }}</span></label>
              @endif
              @foreach($medias as $m)
                <label class="ac-choix">
                  <input type="radio" name="image_id" value="{{ $m->id }}" @checked($imageId === (string) $m->id) data-src="{{ $m->urlAffichage() }}" data-alt="{{ $m->alt }}">
                  <img src="{{ $m->urlAffichage() }}" alt="" loading="lazy" width="{{ $m->largeur }}" height="{{ $m->hauteur }}">
                  <span>{{ \Illuminate\Support\Str::limit($m->nom_origine, 28) }}</span>
                </label>
              @endforeach
            </div>
            <p class="ac-petit"><a href="{{ route('admin.medias.index') }}" target="_blank" rel="noopener">Gérer la bibliothèque de médias</a></p>
          </details>
          <div class="a-champ">
            <label for="image_fichier">Ou importer une image</label>
            <input class="a-input" type="file" id="image_fichier" name="image_fichier" accept="image/jpeg,image/png,image/webp,image/gif">
            <small>JPG, PNG, WebP ou GIF, {{ round(config('publications.medias.poids_max_ko') / 1024) }} Mo maximum. Convertie en WebP et ajoutée à la bibliothèque à l'enregistrement.</small>
            @error('image_fichier')<span class="a-erreur">{{ $message }}</span>@enderror
          </div>
          <div class="a-champ">
            <label for="image_alt">Texte alternatif</label>
            <input class="a-input" type="text" id="image_alt" name="image_alt" value="{{ old('image_alt', $p->image_alt) }}" maxlength="500" placeholder="{{ $choisie?->alt ? 'Par défaut : '.$choisie->alt : 'Décrivez l\'image en une phrase' }}">
            <small>Obligatoire pour publier avec une image (sinon celui de la bibliothèque est repris).</small>
            @error('image_alt')<span class="a-erreur">{{ $message }}</span>@enderror
          </div>
        </section>

        @if($type === 'article' && $axes)
        <section class="a-carte ac-pile">
          <h2>Thématique</h2>
          <div class="a-champ">
            <label for="axe">Rubrique du centre de ressources</label>
            <select class="a-select" id="axe" name="axe">
              <option value="">Autres ressources</option>
              @foreach($axes as $axe)
                <option value="{{ $axe['slug'] }}" @selected(old('axe', $p->axe) === $axe['slug'])>{{ $axe['nom'] }}</option>
              @endforeach
            </select>
          </div>
        </section>
        @endif

        <section class="a-carte ac-pile">
          <h2>Référencement (SEO)</h2>
          <div class="a-champ">
            <label for="titre_seo">Titre SEO</label>
            <input class="a-input" type="text" id="titre_seo" name="titre_seo" value="{{ old('titre_seo', $p->titre_seo) }}" maxlength="255" data-compteur="60">
            <small>Facultatif (le titre est repris sinon). Idéal : 60 caractères maximum. <span data-compteur-de="titre_seo"></span></small>
            @error('titre_seo')<span class="a-erreur">{{ $message }}</span>@enderror
          </div>
          <div class="a-champ">
            <label for="meta_description">Meta description</label>
            <textarea class="a-textarea ac-court" id="meta_description" name="meta_description" maxlength="500" data-compteur="160">{{ old('meta_description', $p->meta_description) }}</textarea>
            <small>Résumé affiché par les moteurs et dans les listes. Idéal : 120 à 160 caractères. <span data-compteur-de="meta_description"></span></small>
            @error('meta_description')<span class="a-erreur">{{ $message }}</span>@enderror
          </div>
          <div class="a-champ">
            <label for="image_sociale_id">Image de partage (réseaux sociaux)</label>
            <select class="a-select" id="image_sociale_id" name="image_sociale_id">
              <option value="">Même image que la couverture</option>
              @foreach($medias as $m)
                <option value="{{ $m->id }}" @selected($imageSocialeId === (string) $m->id)>{{ \Illuminate\Support\Str::limit($m->nom_origine, 40) }} ({{ $m->largeur }}×{{ $m->hauteur }})</option>
              @endforeach
            </select>
            <small>Idéal : 1200×630 px.</small>
          </div>
          <p class="ac-petit a-muted">Adresse canonique : {{ \App\Support\Seo::url($prefixeUrl.($p->slug ?: '…')) }}</p>
        </section>
      </aside>
    </div>
  </form>

  @unless($nouveau)
    <form method="POST" id="form-depublier" action="{{ route($routes.'.depublier', $p->id) }}" data-confirmer="Dépublier ? La page ne sera plus visible (retour en brouillon).">@csrf</form>
    <form method="POST" id="form-archiver" action="{{ route($routes.'.archiver', $p->id) }}" data-confirmer="Archiver ? La page ne sera plus visible.">@csrf</form>
    <form method="POST" id="form-supprimer" action="{{ route($routes.'.destroy', $p->id) }}" data-confirmer="Supprimer définitivement « {{ $p->titre }} » ? La page ne sera plus visible et ne pourra pas être restaurée depuis l'administration.">
      @csrf @method('DELETE')
      <input type="hidden" name="confirmation" value="oui">
    </form>
  @endunless
@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('pub-form');
  var titre = document.getElementById('titre');
  var slug = document.getElementById('slug');
  function slugifier(t) {
    return t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
      .replace(/['’]/g, '-').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 150).replace(/-+$/, '');
  }
  titre.addEventListener('input', function () { if (slug.dataset.auto === '1') slug.value = slugifier(titre.value); });
  slug.addEventListener('input', function () { slug.dataset.auto = slug.value === '' ? '1' : '0'; });
  slug.addEventListener('blur', function () { if (slug.value) slug.value = slugifier(slug.value); });

  // Tabulation dans les champs de code (deux espaces) ; Échap puis Tab pour sortir du champ.
  document.querySelectorAll('textarea.a-code').forEach(function (ta) {
    var echap = false;
    ta.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { echap = true; return; }
      if (e.key === 'Tab' && !e.shiftKey && !echap) {
        e.preventDefault();
        var d = ta.selectionStart, f = ta.selectionEnd;
        ta.setRangeText('  ', d, f, 'end');
      }
      if (e.key !== 'Tab') echap = false;
    });
  });

  // Compteurs de caractères (titre SEO, meta description).
  document.querySelectorAll('[data-compteur]').forEach(function (champ) {
    var sortie = document.querySelector('[data-compteur-de="' + champ.id + '"]');
    var max = parseInt(champ.dataset.compteur, 10);
    function maj() { var n = champ.value.length; sortie.textContent = n + ' caractère' + (n > 1 ? 's' : '') + (n > max ? ' (au-delà de ' + max + ')' : ''); }
    champ.addEventListener('input', maj); maj();
  });

  // Aperçu de l'image choisie.
  var cadre = document.getElementById('apercu-image');
  document.querySelectorAll('input[name="image_id"]').forEach(function (r) {
    r.addEventListener('change', function () {
      cadre.textContent = '';
      if (r.dataset.src) { var img = document.createElement('img'); img.src = r.dataset.src; img.alt = ''; cadre.appendChild(img); }
      else { var s = document.createElement('span'); s.className = 'a-muted'; s.textContent = 'Aucune image'; cadre.appendChild(s); }
    });
  });

  // Confirmations (dépublier, archiver, supprimer).
  document.querySelectorAll('form[data-confirmer]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.dataset.confirmer)) e.preventDefault(); else modifie = false; });
  });

  // Entrée dans un champ texte : pas d'envoi implicite (le premier bouton est « Prévisualiser »).
  form.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.type !== 'submit') e.preventDefault();
  });

  // Avertissement si l'on quitte la page avec des modifications non enregistrées.
  var modifie = false;
  form.addEventListener('input', function () { modifie = true; });
  form.addEventListener('submit', function (e) {
    var b = e.submitter;
    if (!b || !b.hasAttribute('data-apercu')) modifie = false;
  });
  window.addEventListener('beforeunload', function (e) { if (modifie) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
@endpush
