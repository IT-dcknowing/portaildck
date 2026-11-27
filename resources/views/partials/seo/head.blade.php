{{-- Balises SEO communes à toutes les pages (voir config/seo.php et App\Support\Seo).
     Usage : @include('partials.seo.head', ['seo' => $seo ?? []]) --}}
@php
  $__seo = \App\Support\Seo::resolve(
      is_array($seo ?? null) ? $seo : [],
      request()->route()?->getName(),
      trim($__env->yieldContent('title')) ?: null
  );
  // og:type standard : « event » n'existe pas en Open Graph → website.
  $__ogType = $__seo['type'] === 'article' ? 'article' : 'website';
@endphp
  <title>{{ $__seo['title'] }}</title>
  <meta name="description" content="{{ $__seo['description'] }}">
@if($__seo['canonical'])
  <link rel="canonical" href="{{ $__seo['canonical'] }}">
@endif
  <meta name="robots" content="{{ $__seo['robots'] }}">
  <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-dc-knowing.jpeg') }}">

  <meta property="og:type" content="{{ $__ogType }}">
  <meta property="og:site_name" content="{{ config('seo.site_name', 'DC-KNOWING') }}">
  <meta property="og:locale" content="{{ config('seo.locale', 'fr_CI') }}">
  <meta property="og:title" content="{{ $__seo['title'] }}">
  <meta property="og:description" content="{{ $__seo['description'] }}">
@if($__seo['canonical'])
  <meta property="og:url" content="{{ $__seo['canonical'] }}">
@endif
  <meta property="og:image" content="{{ $__seo['image'] }}">
@if($__ogType === 'article' && $__seo['published_time'])
  <meta property="article:published_time" content="{{ $__seo['published_time'] }}">
@endif
@if($__ogType === 'article' && $__seo['modified_time'])
  <meta property="article:modified_time" content="{{ $__seo['modified_time'] }}">
@endif
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $__seo['title'] }}">
  <meta name="twitter:description" content="{{ $__seo['description'] }}">
  <meta name="twitter:image" content="{{ $__seo['image'] }}">

  <script type="application/ld+json">@json(\App\Support\Seo::graph(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
