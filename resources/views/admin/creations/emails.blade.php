@extends('admin.layout')
@section('title', 'E-mails non rattachés')
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-demandes.css') }}?v={{ @filemtime(public_path('css/admin-demandes.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/admin-creations.css') }}?v={{ @filemtime(public_path('css/admin-creations.css')) }}">
@endpush
@section('content')
  @php
    $tz = 'Africa/Abidjan';
    $f = fn ($dt) => $dt ? \Illuminate\Support\Carbon::parse($dt)->timezone($tz)->format('d/m/Y à H:i') : '';
  @endphp
  <div class="a-top">
    <div>
      <h1>E-mails non rattachés</h1>
      <p>E-mails reçus à l'adresse de réception ({{ \App\Services\CreationDossiers::adresseReception() }}) qu'aucun dossier ne permet de rattacher : sans référence CRE-…, envoyés d'une autre adresse, ou avis de non-remise.</p>
    </div>
    <div class="a-actions">
      <a class="a-btn" href="{{ route('admin.creations.index') }}">Demandes de formalisation</a>
    </div>
  </div>

  <nav class="ac-compteurs" aria-label="Affichage">
    <a href="{{ route('admin.creations.emails') }}" @if(! $tous) aria-current="true" @endif>À traiter <b>{{ $aTraiter }}</b></a>
    <a href="{{ route('admin.creations.emails', ['vue' => 'tous']) }}" @if($tous) aria-current="true" @endif>Tous</a>
  </nav>

  @if($errors->any())
    <div class="a-flash a-flash-err" role="alert">@foreach($errors->all() as $e){{ $e }}@if(! $loop->last)<br>@endif @endforeach</div>
  @endif

  @forelse($emails as $e)
    <article class="a-carte ac-message ac-entrant" id="email-{{ $e->id }}">
      <header class="ac-message-tete">
        <strong>{{ $e->objet ?: '(sans objet)' }}</strong>
        <span class="a-badge {{ $e->motif === 'non_remise' ? 'a-badge-rouge' : '' }}">{{ \App\Models\EmailNonRattache::MOTIFS[$e->motif] ?? $e->motif }}</span>
        <time datetime="{{ $e->date_message?->toIso8601String() }}">{{ $f($e->date_message ?? $e->created_at) }}</time>
      </header>
      <p class="ac-message-meta">De : {{ $e->de_nom ? $e->de_nom.' ' : '' }}&lt;{{ $e->de }}&gt; · reçu par {{ $e->canal === 'imap' ? 'relève de la boîte' : 'webhook' }}</p>
      <div class="ac-texte">{{ \Illuminate\Support\Str::limit((string) $e->texte, 1500) ?: '(message vide)' }}</div>
      @if($e->pieces_jointes)
        <ul class="ac-fichiers" aria-label="Pièces jointes">
          @foreach($e->pieces_jointes as $i => $pj)
            <li><span>{{ $pj['nom'] }}</span>
              <a href="{{ route('admin.creations.emails.piece', [$e, $i]) }}" target="_blank" rel="noopener">Voir</a>
              <a href="{{ route('admin.creations.emails.piece', [$e, $i, 'telecharger' => 1]) }}">Télécharger</a></li>
          @endforeach
        </ul>
      @endif
      @if($e->pieces_ignorees)
        <p class="ac-note">Pièces écartées : @foreach($e->pieces_ignorees as $pi){{ $pi['nom'] }} ({{ $pi['raison'] }})@if(! $loop->last), @endif @endforeach.</p>
      @endif

      @if($e->traite_le)
        <p class="ac-note">@if($e->dossier)Rattaché au dossier <a href="{{ route('admin.creations.show', $e->dossier) }}">{{ $e->dossier->reference }}</a>@else Écarté @endif le {{ $f($e->traite_le) }}.</p>
      @else
        <div class="ac-rattacher">
          <form method="POST" action="{{ route('admin.creations.emails.rattacher', $e) }}" class="ac-ligne">
            @csrf
            <div class="a-champ"><label for="ref-{{ $e->id }}">Référence du dossier</label>
              <input class="a-input" id="ref-{{ $e->id }}" name="reference" placeholder="CRE-{{ now()->format('Y') }}-00001" maxlength="30" required></div>
            <button class="a-btn a-btn-primaire">Rattacher à ce dossier</button>
          </form>
          <form method="POST" action="{{ route('admin.creations.emails.ecarter', $e) }}" onsubmit="return confirm('Écarter cet e-mail ? Il restera visible dans « Tous ».')">
            @csrf
            <button class="a-btn">Écarter</button>
          </form>
        </div>
        <p class="ac-note">Retrouvez le dossier par le nom ou l'adresse du prospect dans <a href="{{ route('admin.creations.index', ['q' => $e->de]) }}">la liste des demandes</a>.</p>
      @endif
    </article>
  @empty
    <div class="a-carte a-vide">{{ $tous ? 'Aucun e-mail non rattaché.' : 'Aucun e-mail à traiter.' }}</div>
  @endforelse
  @include('admin.demandes._pagination', ['pages' => $emails])
@endsection
