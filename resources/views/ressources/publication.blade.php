@extends('layouts.golden')

@section('title', $seo['title'])

@section('styles')
<link rel="stylesheet" href="{{ asset('css/ressources.css') }}">
<link rel="stylesheet" href="{{ asset('css/publications.css') }}?v={{ @filemtime(public_path('css/publications.css')) }}">
@endsection

{{--
  Article publié depuis le back-office (HTML). Même gabarit que les articles
  du centre de ressources (ressources/show) : fil d'Ariane, en-tête, partage,
  sommaire, image de couverture, contenu, avertissement.
--}}
@use('App\Support\Ressources')
@php
  /** @var \App\Models\Publication $p */
  $url = \App\Support\Seo::url($p->chemin());
  $miseAJour = \App\Support\Publications::dateMiseAJour($p);
  $image = $p->image;
@endphp

@section('content')
<div class="res-page">
  @include('partials.ressources.fil-ariane', ['items' => [
    ['nom' => 'Accueil', 'url' => url('/')],
    ['nom' => 'Ressources', 'url' => route('ressources.index')],
    ['nom' => $p->titre, 'url' => url($p->chemin())],
  ]])

  @if($apercu)
    @include('publications.bandeau-apercu')
  @endif

  <article class="res-article" aria-labelledby="res-titre">
    <header class="res-article-head">
      @if($axe)
        <a class="res-category" href="{{ route('ressources.index') }}#{{ $axe['slug'] }}">{{ $axe['nom'] }}</a>
      @else
        <a class="res-category" href="{{ route('ressources.index') }}">Article</a>
      @endif
      <h1 class="res-h1" id="res-titre">{{ $p->titre }}</h1>
      <ul class="res-byline">
        <li>Par <strong>{{ config('seo.site_name', 'DC-KNOWING') }}</strong></li>
        @if($p->publie_le)
          <li>Publié le <time datetime="{{ $p->publie_le->toIso8601String() }}">{{ Ressources::dateLongue($p->publie_le->toDateString()) }}</time></li>
        @endif
        @if($p->publie_le && $miseAJour->toDateString() !== $p->publie_le->toDateString())
          <li>Mis à jour le <time datetime="{{ $miseAJour->toIso8601String() }}">{{ Ressources::dateLongue($miseAJour->toDateString()) }}</time></li>
        @endif
      </ul>
    </header>

    @include('partials.ressources.partage', ['titre' => $p->titre, 'url' => $url, 'resume' => $p->resume(), 'nature' => 'article'])

    @if(count($sommaire) > 1)
    <nav class="res-toc" aria-labelledby="res-toc-titre" id="sommaire">
      <h2 id="res-toc-titre">Sommaire</h2>
      <ol>
        @foreach($sommaire as $s)
          <li><a href="#{{ $s['id'] }}">{{ $s['titre'] }}</a></li>
        @endforeach
      </ol>
    </nav>
    @endif

    <div class="res-main">
      @if($image)
        <figure class="res-figure">
          <img src="{{ $image->urlAffichage() }}" alt="{{ $p->image_alt ?: $image->alt }}" width="{{ $image->largeur }}" height="{{ $image->hauteur }}" loading="eager">
        </figure>
      @endif

      @include('publications.contenu', ['p' => $p, 'html' => $html, 'classe' => 'res-prose'])

      <footer class="res-article-foot">
        <p class="res-disclaimer">
          <strong>Portée de cet article.</strong> Information générale à jour à la date de publication indiquée ci-dessus.
          Elle ne constitue pas un conseil juridique, fiscal, social ou comptable individualisé : chaque situation nécessite une analyse au cas par cas.
          Pour une analyse de votre situation, <a href="{{ url('/') }}#contact">contactez le cabinet DC-KNOWING</a>.
        </p>
      </footer>
    </div>
  </article>

  <script type="application/ld+json">@json(\App\Support\Publications::donneesStructurees($p), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
</div>
@endsection
