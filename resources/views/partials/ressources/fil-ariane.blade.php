{{--
  Fil d'Ariane visible + BreadcrumbList JSON-LD construits depuis la MÊME liste,
  pour qu'ils restent identiques (noms et ordre).
  $items : [['nom' => 'Accueil', 'url' => url('/')], …] : le dernier élément est la page courante.
--}}
@php
  $base = rtrim(config('seo.base_url', 'https://portaildck.dc-knowing.com'), '/');
  // URL canonique : domaine officiel + chemin de la page (accueil = « / »).
  $canonique = function (string $u) use ($base) {
    $chemin = parse_url($u, PHP_URL_PATH) ?: '/';
    return $base . ($chemin === '/' ? '/' : rtrim($chemin, '/'));
  };
  $breadcrumbLd = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => collect($items)->values()->map(fn ($it, $i) => [
      '@type' => 'ListItem',
      'position' => $i + 1,
      'name' => $it['nom'],
      'item' => $canonique($it['url']),
    ])->all(),
  ];
@endphp
<nav class="res-crumb" aria-label="Fil d'Ariane">
  <ol>
    @foreach($items as $it)
      @if($loop->last)
        <li><span aria-current="page">{{ $it['nom'] }}</span></li>
      @else
        <li><a href="{{ $it['url'] }}">{{ $it['nom'] }}</a></li>
      @endif
    @endforeach
  </ol>
</nav>
<script type="application/ld+json">@json($breadcrumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
