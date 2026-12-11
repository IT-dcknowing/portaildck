@extends('admin.layout')
@section('title', 'Version '.$v->numero.' : '.$p->titre)
@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-contenus.css') }}?v={{ @filemtime(public_path('css/admin-contenus.css')) }}">
@endpush
@php
  $d = $v->donnees ?? [];
  $libelles = [
    'titre' => 'Titre', 'slug' => 'Slug', 'titre_seo' => 'Titre SEO', 'meta_description' => 'Meta description',
    'axe' => 'Thématique', 'image_id' => 'Image principale (n° de média)', 'image_alt' => 'Texte alternatif',
    'image_sociale_id' => 'Image de partage (n° de média)', 'statut' => 'Statut à cette date', 'publie_le' => 'Date de publication à cette date',
  ];
@endphp
@section('content')
  <div class="a-top">
    <div>
      <p class="ac-retour"><a href="{{ route($routes.'.versions', $p->id) }}">← Versions de « {{ $p->titre }} »</a></p>
      <h1>Version n° {{ $v->numero }}</h1>
      <p>{{ \App\Models\PublicationVersion::MOTIFS[$v->motif] ?? $v->motif }} · {{ $v->created_at?->format('d/m/Y à H:i:s') }} · {{ $v->auteur ?? 'auteur inconnu' }}</p>
    </div>
    <div class="a-actions">
      <form method="POST" action="{{ route($routes.'.restaurer', [$p->id, $v->id]) }}" onsubmit="return confirm('Restaurer cette version ? Le contenu actuel reste disponible dans l\'historique.')">
        @csrf
        <button type="submit" class="a-btn a-btn-primaire">Restaurer cette version</button>
      </form>
    </div>
  </div>

  <div class="a-grille">
    <section class="a-carte">
      <h2>Champs</h2>
      <dl class="a-dl">
        @foreach($libelles as $cle => $lib)
          <dt>{{ $lib }}</dt>
          <dd>{{ ($d[$cle] ?? null) === null || ($d[$cle] ?? '') === '' ? '·' : $d[$cle] }}</dd>
        @endforeach
      </dl>
    </section>
    <section class="a-carte">
      <h2>Code HTML</h2>
      <pre class="ac-code-lecture">{{ $d['html'] ?? '' }}</pre>
    </section>
    <section class="a-carte">
      <h2>CSS complémentaire</h2>
      <pre class="ac-code-lecture">{{ ($d['css'] ?? '') !== '' ? $d['css'] : '(aucun)' }}</pre>
    </section>
  </div>
@endsection
