@extends('admin.layout')
@section('title', 'Versions : '.$p->titre)
@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-contenus.css') }}?v={{ @filemtime(public_path('css/admin-contenus.css')) }}">
@endpush
@section('content')
  <div class="a-top">
    <div>
      <p class="ac-retour"><a href="{{ route($routes.'.edit', $p->id) }}">← {{ $p->titre }}</a></p>
      <h1>Versions</h1>
      <p>Un instantané est enregistré à chaque modification du contenu. Restaurer une version crée une nouvelle version : rien n'est perdu.</p>
    </div>
  </div>

  @if($versions->isEmpty())
    <div class="a-carte a-vide">Aucune version enregistrée.</div>
  @else
    <div class="a-table-wrap">
      <table class="a-table">
        <thead><tr><th>Version</th><th>Date</th><th>Auteur</th><th>Motif</th><th>Titre</th><th><span class="ac-sr">Actions</span></th></tr></thead>
        <tbody>
          @foreach($versions as $v)
          <tr>
            <td class="a-nowrap"><strong>n° {{ $v->numero }}</strong>@if($loop->first && $versions->onFirstPage()) <span class="a-badge a-badge-vert">actuelle</span>@endif</td>
            <td class="a-nowrap">{{ $v->created_at?->format('d/m/Y H:i:s') }}</td>
            <td>{{ $v->auteur ?? '·' }}</td>
            <td>{{ \App\Models\PublicationVersion::MOTIFS[$v->motif] ?? $v->motif }}</td>
            <td>{{ $v->titre }}</td>
            <td class="a-nowrap">
              <a class="a-btn a-btn-petit" href="{{ route($routes.'.version', [$p->id, $v->id]) }}">Voir</a>
              @unless($loop->first && $versions->onFirstPage())
              <form method="POST" action="{{ route($routes.'.restaurer', [$p->id, $v->id]) }}" class="ac-inline" onsubmit="return confirm('Restaurer la version n° {{ $v->numero }} ? Le contenu actuel reste disponible dans l\'historique.')">
                @csrf
                <button type="submit" class="a-btn a-btn-petit a-btn-noir">Restaurer</button>
              </form>
              @endunless
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @include('admin.publications.pagination', ['pages' => $versions])
  @endif
@endsection
