@extends('layouts.golden')

@section('title', $seo['title'])

@section('styles')
<link rel="stylesheet" href="{{ asset('css/ressources.css') }}">
@endsection

@use('App\Support\Ressources')
@php
  $base = Ressources::base();
  $auteur = $a['expert_auteur'];
  $relecteur = $a['expert_relecteur'];

  // Sommaire : sections générées par le gabarit + H2 du corps de l'article.
  $sommaire = array_merge(
    $a['a_retenir'] ? [['id' => 'a-retenir', 'titre' => 'À retenir']] : [],
    $a['sommaire'],
    $a['faq'] ? [['id' => 'faq', 'titre' => 'Questions fréquentes']] : [],
    $a['sources'] ? [['id' => 'sources', 'titre' => 'Sources officielles']] : [],
    ($a['liens'] || $axe) ? [['id' => 'pour-aller-plus-loin', 'titre' => 'Pour aller plus loin']] : [],
    [['id' => 'verification', 'titre' => 'Dernière vérification']],
  );

  // JSON-LD BlogPosting (§6.4) : uniquement avec un auteur publié (profil vérifiable).
  $articleLd = $auteur ? array_filter([
    '@context'         => 'https://schema.org',
    '@type'            => 'BlogPosting',
    '@id'              => $a['url'] . '#article',
    'mainEntityOfPage' => $a['url'],
    'headline'         => $a['titre'],
    'description'      => $a['resume'],
    'image'            => $a['image'] ? [$a['image']] : null,
    'datePublished'    => $a['publie_le_iso'],
    'dateModified'     => $a['mis_a_jour_iso'],
    'author'           => [
      '@type' => $auteur['organisation'] ? 'Organization' : 'Person',
      '@id'   => $auteur['organisation'] ? $base . '/#organization' : Ressources::urlExpert($auteur['slug']) . '#person',
      'name'  => $auteur['nom'],
      'url'   => Ressources::urlExpert($auteur['slug']),
    ],
    'publisher'        => ['@id' => $base . '/#organization'],
    'inLanguage'       => 'fr-CI',
  ]) : null;

  // FAQPage : seulement si une FAQ est visible sur la page, avec les mêmes textes.
  $faqLd = $a['faq'] ? [
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    '@id'        => $a['url'] . '#faq',
    'mainEntity' => array_map(fn ($q) => [
      '@type'          => 'Question',
      'name'           => $q['question'],
      'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(html_entity_decode(strip_tags($q['reponse_html']), ENT_QUOTES | ENT_HTML5, 'UTF-8'))],
    ], $a['faq']),
  ] : null;
@endphp

@section('content')
<div class="res-page">
  @include('partials.ressources.fil-ariane', ['items' => array_values(array_filter([
    ['nom' => 'Accueil', 'url' => url('/')],
    ['nom' => 'Ressources', 'url' => route('ressources.index')],
    ['nom' => $a['titre'], 'url' => route('ressources.show', $a['slug'])],
  ]))])

  @if($a['statut'] === 'archive')
    <div class="res-banner res-banner--archive" role="note">
      Article archivé — son contenu n'est plus mis à jour et peut ne plus refléter les règles en vigueur.
      @if($remplacant)
        <p>Consultez la version à jour : <a href="{{ route('ressources.show', $remplacant['slug']) }}">{{ $remplacant['titre'] }}</a>.</p>
      @endif
    </div>
  @elseif(! $a['visible'])
    <div class="res-banner" role="note">
      Brouillon — non publié
      <p>Aperçu local uniquement (statut : {{ Ressources::STATUTS[$a['statut']] }}{{ $a['auteur_publie'] ? '' : ' ; auteur non publié' }}). Cette page répond 404 en production et n'est pas indexée.</p>
    </div>
  @endif

  <article class="res-article" aria-labelledby="res-titre">
    <header class="res-article-head">
      <a class="res-category" href="{{ route('ressources.index') }}#{{ $a['axe'] }}">{{ $a['categorie'] }}</a>
      <h1 class="res-h1" id="res-titre">{{ $a['titre'] }}</h1>
      @if($a['resume'])<p class="res-standfirst">{{ $a['resume'] }}</p>@endif
      <ul class="res-byline">
        <li>Par
          @if($auteur)
            <a href="{{ route('experts.show', $auteur['slug']) }}" rel="author">{{ $auteur['nom'] }}</a>, {{ $auteur['fonction'] }}
          @else
            <strong>auteur à renseigner</strong>
          @endif
        </li>
        @if($relecteur)
          <li>Relu par <a href="{{ route('experts.show', $relecteur['slug']) }}">{{ $relecteur['nom'] }}</a>, {{ $relecteur['fonction'] }}</li>
        @endif
        @if($a['publie_le'])
          <li>Publié le <time datetime="{{ $a['publie_le_iso'] }}">{{ Ressources::dateLongue($a['publie_le']) }}</time></li>
        @endif
        @if($a['mis_a_jour'])
          <li>Mis à jour le <time datetime="{{ $a['mis_a_jour_iso'] }}">{{ Ressources::dateLongue($a['mis_a_jour']) }}</time></li>
        @endif
      </ul>
    </header>

    @include('partials.ressources.partage', ['titre' => $a['titre'], 'url' => $a['url'], 'resume' => $a['resume'], 'nature' => 'article'])

    <nav class="res-toc" aria-labelledby="res-toc-titre" id="sommaire">
      <h2 id="res-toc-titre">Sommaire</h2>
      <ol>
        @foreach($sommaire as $s)
          <li><a href="#{{ $s['id'] }}">{{ $s['titre'] }}</a></li>
        @endforeach
      </ol>
    </nav>

    <div class="res-main">
      @if($a['image'])
        <figure class="res-figure">
          <img src="{{ $a['image_src'] }}" alt="{{ $a['image_alt'] }}" loading="eager">
        </figure>
      @endif

      @if($a['a_retenir'])
        <aside class="res-box" id="a-retenir" aria-labelledby="a-retenir-titre">
          <h2 id="a-retenir-titre">À retenir</h2>
          <ul>@foreach($a['a_retenir'] as $p)<li>{{ $p }}</li>@endforeach</ul>
        </aside>
      @endif

      <div class="res-prose">
        {!! $a['html'] !!}

        @if($a['faq'])
          <section class="res-faq" aria-labelledby="faq">
            <h2 id="faq">Questions fréquentes</h2>
            @foreach($a['faq'] as $q)
              <details>
                <summary>{{ $q['question'] }}</summary>
                <div>{!! $q['reponse_html'] !!}</div>
              </details>
            @endforeach
          </section>
        @endif

        @if($a['sources'])
          <section aria-labelledby="sources">
            <h2 id="sources">Sources officielles</h2>
            <ol class="res-sources">
              @foreach($a['sources'] as $s)
                <li>
                  @if($s['url'])
                    <a href="{{ $s['url'] }}" target="_blank" rel="noopener">{{ $s['intitule'] }}</a>
                  @else
                    <strong>{{ $s['intitule'] }}</strong>
                  @endif
                  <span class="res-source-meta">
                    {{ implode(' · ', array_filter([
                      $s['autorite'] ? 'Autorité : ' . $s['autorite'] : null,
                      $s['reference'] ? 'Référence citée : ' . $s['reference'] : null,
                    ])) }}
                    @if($s['consulte_le'])
                      · Consulté le <time datetime="{{ $s['consulte_le'] }}">{{ Ressources::dateLongue($s['consulte_le']) }}</time>
                    @endif
                  </span>
                </li>
              @endforeach
            </ol>
          </section>
        @endif

        @if($a['liens'] || $axe)
          <section aria-labelledby="pour-aller-plus-loin">
            <h2 id="pour-aller-plus-loin">Pour aller plus loin</h2>
            <ul>
              @foreach($a['liens'] as $l)
                <li><a href="{{ $l['url'] }}" @if($l['externe']) target="_blank" rel="noopener" @endif>{{ $l['libelle'] }}</a></li>
              @endforeach
              @if($axe)
                <li><a href="{{ route('ressources.index') }}#{{ $axe['slug'] }}">Toutes les ressources {{ $axe['nom'] }}</a></li>
              @endif
              @foreach($connexes as $c)
                <li><a href="{{ route('ressources.show', $c['slug']) }}">{{ $c['titre'] }}</a></li>
              @endforeach
            </ul>
          </section>
        @endif
      </div>

      <footer class="res-article-foot">
        <aside class="res-box res-box--dark" id="verification" aria-labelledby="verification-titre">
          <h2 id="verification-titre">Dernière vérification</h2>
          <dl>
            <dt>Vérifié le</dt>
            <dd>
              @if($a['derniere_verification'])
                <time datetime="{{ $a['derniere_verification'] }}">{{ Ressources::dateLongue($a['derniere_verification']) }}</time>
              @else
                non renseigné
              @endif
            </dd>
            @if($a['prochaine_revision'])
              <dt>Prochaine révision</dt>
              <dd><time datetime="{{ $a['prochaine_revision'] }}">{{ Ressources::dateLongue($a['prochaine_revision']) }}</time></dd>
            @endif
            @if($auteur)
              <dt>Auteur</dt>
              <dd><a href="{{ route('experts.show', $auteur['slug']) }}">{{ $auteur['nom'] }}</a></dd>
            @endif
            @if($relecteur)
              <dt>Relecteur</dt>
              <dd><a href="{{ route('experts.show', $relecteur['slug']) }}">{{ $relecteur['nom'] }}</a></dd>
            @endif
          </dl>
        </aside>
        <p class="res-disclaimer">
          <strong>Portée de cet article.</strong> Information générale à jour à la date de dernière vérification indiquée ci-dessus.
          Elle ne constitue pas un conseil juridique, fiscal, social ou comptable individualisé : chaque situation nécessite une analyse au cas par cas.
          Pour une analyse de votre situation, <a href="{{ url('/') }}#contact">contactez le cabinet DC-KNOWING</a>.
        </p>
      </footer>
    </div>
  </article>

  @if($articleLd)
  <script type="application/ld+json">@json($articleLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
  @endif
  @if($faqLd)
  <script type="application/ld+json">@json($faqLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
  @endif
</div>
@endsection
