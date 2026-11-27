@extends('layouts.golden')

@section('title', 'Actualités & événements — DC-KNOWING')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/ressources.css') }}">
@endsection

@section('content')
<section class="actu-page">
  <header class="actu-head">
    <span class="section-tag">Actualités &amp; événements</span>
    <h1 class="section-title">La vie du <em>cabinet</em></h1>
    <p class="actu-intro">Événements, ateliers et nouvelles de DC-KNOWING et de La Suite Flow.</p>
    <p class="actu-more-links"><a href="{{ route('ressources.index') }}">Ressources : les articles experts du cabinet →</a></p>
  </header>

  @if($actualites->isEmpty())
    <p class="actu-empty">Aucune actualité pour le moment.</p>
  @else
  <div class="actu-grid">
    @foreach($actualites as $a)
    <article class="actu-card {{ $a['statut'] === 'termine' ? 'is-past' : '' }}">
      <a class="actu-card-link" href="{{ route('actualites.show', $a['slug']) }}">
        @if(!empty($a['affiches']))
        <div class="actu-thumb">
          <img src="{{ asset($a['affiches'][0]['src']) }}" alt="{{ $a['affiches'][0]['alt'] }}" width="1000" height="1260" loading="lazy">
        </div>
        @endif
        <div class="actu-body">
          <div class="actu-meta">
            <span class="actu-type">{{ $a['type'] === 'evenement' ? 'Événement' : 'Actualité' }}</span>
            <span class="actu-status actu-status--{{ $a['statut'] }}">{{ \App\Support\Actualites::libelleStatut($a['statut']) }}</span>
          </div>
          <h2 class="actu-title">{{ $a['titre'] }}</h2>
          @if($a['type'] === 'evenement')
            <p class="actu-when">{{ \App\Support\Actualites::datesCourtes($a) }} · {{ $a['adresse'] }}</p>
          @endif
          <p class="actu-excerpt">{{ $a['accroche'] }}</p>
          <span class="actu-more">{{ $a['type'] === 'evenement' && $a['statut'] !== 'termine' ? 'Voir et réserver ma place' : 'Lire la suite' }} →</span>
        </div>
      </a>
    </article>
    @endforeach
  </div>
  @endif
</section>
@endsection
