@extends('layouts.golden')

@section('title', $seo['title'])

@section('styles')
<link rel="stylesheet" href="{{ asset('css/ressources.css') }}">
@endsection

@section('content')
<div class="res-page">
  @include('partials.ressources.fil-ariane', ['items' => [
    ['nom' => 'Accueil', 'url' => url('/')],
    ['nom' => 'Ressources', 'url' => route('ressources.index')],
  ]])

  <header class="res-head">
    <span class="section-tag">Centre de ressources</span>
    <h1 class="section-title">Ressources <em>expertes</em></h1>
    <p class="res-intro">Articles des experts du cabinet DC-KNOWING, classés par thématique, avec leurs sources officielles et leur date de dernière vérification.</p>
  </header>

  @if($total === 0)
    <section class="res-empty" aria-labelledby="res-empty-title">
      <h2 id="res-empty-title">Articles en cours de publication</h2>
      <p>Nos articles experts sont en cours de relecture et de vérification des sources avant leur mise en ligne. En attendant, nos équipes répondent directement à vos questions.</p>
      <div class="jpo-actions">
        <a href="{{ url('/') }}#contact" class="btn-primary">Poser votre question au cabinet →</a>
        <a href="{{ route('actualites.index') }}" class="btn-secondary">Actualités &amp; événements</a>
      </div>
    </section>
  @else
    <nav aria-label="Thématiques">
      <ul class="res-axes-nav">
        @foreach($axes as $axe)
          @if($axe['articles']->isNotEmpty())
            <li><a href="#{{ $axe['slug'] }}">{{ $axe['nom'] }} ({{ $axe['articles']->count() }})</a></li>
          @endif
        @endforeach
      </ul>
    </nav>
  @endif

  {{-- Une section par axe : page pilier (articles + services / logiciels associés). --}}
  @foreach($axes as $axe)
    @continue($axe['articles']->isEmpty() && ($total > 0 || empty($axe['liens'])))
    <section class="res-axe" id="{{ $axe['slug'] }}" aria-labelledby="axe-{{ $axe['slug'] }}">
      <div class="res-axe-head">
        <div>
          <h2 class="res-axe-title" id="axe-{{ $axe['slug'] }}">{{ $axe['nom'] }}</h2>
          @if($axe['description'])<p class="res-axe-desc">{{ $axe['description'] }}</p>@endif
        </div>
        @if(!empty($axe['liens']))
        <div>
          <p class="res-links-title">Services et logiciels associés</p>
          <ul class="res-links">
            @foreach($axe['liens'] as $l)
              <li><a href="{{ $l['url'] }}" @if($l['externe']) target="_blank" rel="noopener" @endif>{{ $l['libelle'] }}</a></li>
            @endforeach
          </ul>
        </div>
        @endif
      </div>

      @if($axe['articles']->isNotEmpty())
      <div class="res-grid">
        @foreach($axe['articles'] as $a)
        <article class="res-card">
          <a href="{{ route('ressources.show', $a['slug']) }}">
            <span class="res-tag">{{ $a['categorie'] }}</span>
            <h3 class="res-card-title">{{ $a['titre'] }}</h3>
            <p class="res-card-resume">{{ \Illuminate\Support\Str::limit($a['resume'], 220) }}</p>
            <p class="res-card-meta">
              {{ $a['expert_auteur']['nom'] }} · mis à jour le <time datetime="{{ $a['mis_a_jour'] }}">{{ \App\Support\Ressources::dateLongue($a['mis_a_jour']) }}</time>
            </p>
          </a>
        </article>
        @endforeach
      </div>
      @endif
    </section>
  @endforeach

  @if($registre->isNotEmpty())
    {{-- Aperçu local uniquement (jamais en production). --}}
    <aside class="res-registre" aria-label="Aperçu local : contenus non publiés">
      <h2>Aperçu local — contenus non publiés</h2>
      <ul>
        @foreach($registre as $r)
          <li>
            <a href="{{ route('ressources.show', basename($r['url'])) }}">{{ $r['titre'] }}</a>
            <span class="res-tag res-tag--gold">{{ \App\Support\Ressources::STATUTS[$r['statut']] }}</span>
            @if($r['alertes'])<br><small>{{ implode(' · ', $r['alertes']) }}</small>@endif
          </li>
        @endforeach
      </ul>
    </aside>
  @endif
</div>
@endsection
