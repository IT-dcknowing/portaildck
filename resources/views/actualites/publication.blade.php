@extends('layouts.golden')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/ressources.css') }}">
<link rel="stylesheet" href="{{ asset('css/publications.css') }}?v={{ @filemtime(public_path('css/publications.css')) }}">
@endsection

{{--
  Actualité du cabinet publiée depuis le back-office (HTML). Gabarit des pages
  actualités : fil d'Ariane, en-tête avec photo principale, partage, contenu.
--}}
@php
  /** @var \App\Models\Publication $p */
  $url = \App\Support\Seo::url($p->chemin());
  $image = $p->image;
@endphp

@section('content')
<article class="actu-page actu-detail">
  @include('partials.ressources.fil-ariane', ['items' => [
    ['nom' => 'Accueil', 'url' => url('/')],
    ['nom' => 'Actualités', 'url' => route('actualites.index')],
    ['nom' => $p->titre, 'url' => url($p->chemin())],
  ]])

  @if($apercu)
    @include('publications.bandeau-apercu')
  @endif

  <section class="jpo" aria-labelledby="actu-title">
    <div class="jpo-inner">
      <div class="jpo-text">
        <div class="actu-meta">
          <span class="actu-type">Actualité</span>
        </div>
        <h1 class="jpo-title jpo-caps pub-actu-titre" id="actu-title">{{ $p->titre }}</h1>
        @if($p->publie_le)
          <p class="pub-actu-date">Publié le <time datetime="{{ $p->publie_le->toIso8601String() }}">{{ \App\Support\Ressources::dateLongue($p->publie_le->toDateString()) }}</time></p>
        @endif
        @if(trim((string) $p->meta_description) !== '')
          <p class="jpo-lead">{{ $p->meta_description }}</p>
        @endif
      </div>

      @if($image)
      <figure class="jpo-poster">
        <img src="{{ $image->urlAffichage() }}" alt="{{ $p->image_alt ?: $image->alt }}" width="{{ $image->largeur }}" height="{{ $image->hauteur }}">
      </figure>
      @endif
    </div>
  </section>

  @include('partials.ressources.partage', ['titre' => $p->titre, 'url' => $url, 'resume' => $p->resume(), 'nature' => 'article'])

  @include('publications.contenu', ['p' => $p, 'html' => $html, 'classe' => 'res-prose pub-actu-corps'])

  <p class="actu-more-links">
    <a href="{{ route('actualites.index') }}">Toutes les actualités</a>
    <a href="{{ route('ressources.index') }}">Centre de ressources du cabinet</a>
  </p>

  <script type="application/ld+json">@json(\App\Support\Publications::donneesStructurees($p), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
</article>
@endsection
