@extends('admin.layout')
@section('title', 'Tableau de bord')
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-demandes.css') }}?v={{ @filemtime(public_path('css/admin-demandes.css')) }}">
@endpush
@section('content')
  <div class="a-top"><div><h1>Tableau de bord</h1><p>Activité du portail DC-KNOWING.</p></div></div>

  <div class="a-kpis">
    <a class="a-kpi" href="{{ route('admin.demandes.index') }}"><b>{{ number_format($kpi['demandes'], 0, ',', ' ') }}</b><span>Demandes reçues au total</span></a>
    <a class="a-kpi" href="{{ route('admin.demandes.index', ['du' => now()->timezone(\App\Models\Demande::TZ)->subDays(6)->format('Y-m-d')]) }}"><b>{{ number_format($kpi['recentes'], 0, ',', ' ') }}</b><span>Demandes des 7 derniers jours</span></a>
    <a class="a-kpi" href="{{ route('admin.demandes.index', ['etat' => 'non_lu']) }}"><b>{{ number_format($kpi['non_lues'], 0, ',', ' ') }}</b><span>Demandes non lues</span></a>
    @if($creations)
      <a class="a-kpi" href="{{ route('admin.creations.index', ['statut' => 'attente_reponse']) }}"><b>{{ $creations['attente'] }}</b><span>Formalisation : en attente de réponse du prospect</span></a>
      <a class="a-kpi" href="{{ route('admin.creations.index', ['vue' => 'a_examiner']) }}"><b>{{ $creations['a_examiner'] }}</b><span>Formalisation : réponses reçues à examiner</span></a>
      <a class="a-kpi" href="{{ route('admin.creations.emails') }}"><b>{{ $creations['non_rattaches'] }}</b><span>E-mails reçus non rattachés</span></a>
      <a class="a-kpi" href="{{ route('admin.creations.index', ['vue' => 'echecs']) }}"><b>{{ $creations['echecs'] }}</b><span>Échecs d'envoi de la confirmation @if($creations['echecs_definitifs'])<br><small class="a-muted">dont {{ $creations['echecs_definitifs'] }} arrêté(s), à renvoyer</small>@endif</span></a>
    @endif
    <div class="a-kpi"><b>{{ $kpi['articles'] }}</b><span>Articles publiés
      @if($kpi['articles_fichiers'])<br><small class="a-muted">dont {{ $kpi['articles_fichiers'] }} du centre de ressources (fichiers)</small>@endif</span></div>
    <div class="a-kpi"><b>{{ $kpi['actualites'] }}</b><span>Actualités publiées
      @if($kpi['actualites_fichiers'])<br><small class="a-muted">dont {{ $kpi['actualites_fichiers'] }} existantes (fichier de configuration)</small>@endif</span></div>
  </div>

  @if($accesRapides)
    <div class="a-actions ad-rapides" aria-label="Accès rapides">
      @foreach($accesRapides as [$route, $libelle])
        <a class="a-btn {{ $loop->first ? 'a-btn-primaire' : '' }}" href="{{ route($route) }}">{{ $libelle }}</a>
      @endforeach
    </div>
  @endif

  <div class="ad-colonnes">
    <section class="a-carte">
      <h2>Dernières demandes</h2>
      @if($dernieresDemandes->isEmpty())
        <p class="a-vide">Aucune demande reçue pour l'instant.</p>
      @else
        <ul class="ad-liste">
          @foreach($dernieresDemandes as $d)
            <li class="{{ $d->estLue() ? '' : 'ad-non-lu' }}">
              <a href="{{ route('admin.demandes.show', $d) }}">{{ $d->nom ?: ($d->entreprise ?: $d->reference) }}</a>
              <span class="a-muted">{{ $d->offre_libelle ?: $d->libelleType() }}</span>
              <span class="a-muted a-nowrap">{{ $d->created_at?->timezone(\App\Models\Demande::TZ)->format('d/m/Y H:i') }}</span>
            </li>
          @endforeach
        </ul>
        <p><a href="{{ route('admin.demandes.index') }}">Toutes les demandes</a></p>
      @endif
    </section>

    <section class="a-carte">
      <h2>Dernières opérations administratives</h2>
      @if($dernieresOperations->isEmpty())
        <p class="a-vide">Aucune opération enregistrée.</p>
      @else
        <ul class="ad-liste">
          @foreach($dernieresOperations as $op)
            <li>
              <span>{{ \App\Support\JournalAffichage::action($op->action) }}
                @if($op->cible_libelle)<span class="a-muted">: {{ $op->cible_libelle }}</span>@endif</span>
              <span class="a-muted">{{ $op->acteur ?: 'Système' }}</span>
              <span class="a-muted a-nowrap">{{ $op->created_at?->timezone(\App\Models\Demande::TZ)->format('d/m/Y H:i') }}
                <span class="a-badge {{ \App\Support\JournalAffichage::classeResultat($op->resultat) }}">{{ \App\Models\JournalActivite::RESULTATS[$op->resultat] ?? $op->resultat }}</span></span>
            </li>
          @endforeach
        </ul>
        @if(Route::has('admin.journal.index'))<p><a href="{{ route('admin.journal.index', ['categorie' => 'admin']) }}">Tout le journal</a></p>@endif
      @endif
    </section>
  </div>
@endsection
