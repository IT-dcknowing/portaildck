{{--
  Fil d'Ariane visible (Accueil › Services › page) + BreadcrumbList identique,
  et nœud Service de la page s'il est déclaré (config/pages_services.php).
  Paramètre : $route (nom de route de la page).
--}}
@php
  $dckMaillons = \App\Support\DonneesStructurees::filAriane($route);
  $dckService = \App\Support\DonneesStructurees::service($route);
@endphp
@if($dckMaillons)
<nav class="dck-breadcrumb {{ $classe ?? '' }}" aria-label="Fil d'Ariane">
  <ol>
    <li><a href="{{ url('/') }}">{{ $dckMaillons[0][0] }}</a></li>
    <li><a href="{{ url('/') }}#services">{{ $dckMaillons[1][0] }}</a></li>
    <li><span aria-current="page">{{ $dckMaillons[2][0] }}</span></li>
  </ol>
</nav>
@include('partials.jsonld', ['data' => \App\Support\DonneesStructurees::breadcrumbList($dckMaillons)])
@endif
@if($dckService)
@include('partials.jsonld', ['data' => $dckService])
@endif
