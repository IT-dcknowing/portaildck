@extends('layouts.golden')

@section('title', $seo['title'])

@section('styles')
<link rel="stylesheet" href="{{ asset('css/ressources.css') }}">
@endsection

@use('App\Support\Ressources')
@php
  $base = Ressources::base();
  $urlProfil = Ressources::urlExpert($e['slug']);
  $photo = Ressources::urlAbsolue($e['photo']);
  $paragraphes = array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', trim($e['biographie'])))));

  // ProfilePage + Person : uniquement les informations affichées sur la page.
  $profilLd = [
    '@context'   => 'https://schema.org',
    '@type'      => 'ProfilePage',
    '@id'        => $urlProfil,
    'url'        => $urlProfil,
    'inLanguage' => 'fr-CI',
    'dateModified' => $e['mis_a_jour'],
    'mainEntity' => $e['organisation'] ? array_filter([
      '@type'       => 'Organization',
      '@id'         => $base . '/#organization',
      'name'        => $e['nom'],
      'description' => implode(' ', $paragraphes),
      'url'         => $urlProfil,
    ]) : array_filter([
      '@type'       => 'Person',
      '@id'         => $urlProfil . '#person',
      'name'        => $e['nom'],
      'jobTitle'    => $e['fonction'],
      'description' => implode(' ', $paragraphes),
      'image'       => $photo,
      'url'         => $urlProfil,
      'sameAs'      => $e['linkedin'] ? [$e['linkedin']] : null,
      'worksFor'    => ['@id' => $base . '/#organization'],
      'hasCredential' => $e['qualifications'] ? array_map(fn ($q) => ['@type' => 'EducationalOccupationalCredential', 'name' => $q], $e['qualifications']) : null,
    ]),
  ];
  $profilLd = array_filter($profilLd);
@endphp

@section('content')
<div class="res-page">
  @include('partials.ressources.fil-ariane', ['items' => [
    ['nom' => 'Accueil', 'url' => url('/')],
    ['nom' => 'Ressources', 'url' => route('ressources.index')],
    ['nom' => $e['nom'], 'url' => route('experts.show', $e['slug'])],
  ]])

  <section class="res-profile" aria-labelledby="expert-nom">
    @if($photo)
      <figure class="res-profile-photo">
        <img src="{{ Ressources::urlAffichage($e['photo']) }}" alt="Portrait de {{ $e['nom'] }}">
      </figure>
    @endif
    <div>
      <span class="section-tag">Expert DC-KNOWING</span>
      <h1 class="res-h1" id="expert-nom">{{ $e['nom'] }}</h1>
      <p class="res-profile-role">{{ $e['fonction'] }}</p>
      @if($e['qualifications'])
        <h2 class="res-links-title">Qualifications</h2>
        <ul class="res-profile-quals">
          @foreach($e['qualifications'] as $q)<li>{{ $q }}</li>@endforeach
        </ul>
      @endif
      <div class="res-prose">
        @foreach($paragraphes as $p)<p>{{ $p }}</p>@endforeach
      </div>
      @if($e['linkedin'])
        <p><a class="btn-secondary" href="{{ $e['linkedin'] }}" target="_blank" rel="noopener me">Profil LinkedIn de {{ $e['nom'] }}</a></p>
      @endif
    </div>
  </section>

  <section class="res-axe" aria-labelledby="expert-articles">
    <h2 class="res-axe-title" id="expert-articles">Articles de {{ $e['nom'] }}</h2>
    @if($articles->isEmpty())
      <p class="res-axe-desc">Aucun article publié pour le moment.</p>
    @else
      <div class="res-grid">
        @foreach($articles as $a)
          <article class="res-card">
            <a href="{{ route('ressources.show', $a['slug']) }}">
              <span class="res-tag">{{ $a['categorie'] }}</span>
              <h3 class="res-card-title">{{ $a['titre'] }}</h3>
              <p class="res-card-resume">{{ \Illuminate\Support\Str::limit($a['resume'], 220) }}</p>
              <p class="res-card-meta">
                {{ $a['auteur'] === $e['slug'] ? 'Auteur' : 'Relecteur' }} · mis à jour le <time datetime="{{ $a['mis_a_jour'] }}">{{ Ressources::dateLongue($a['mis_a_jour']) }}</time>
              </p>
            </a>
          </article>
        @endforeach
      </div>
    @endif
  </section>

  <script type="application/ld+json">@json($profilLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
</div>
@endsection
