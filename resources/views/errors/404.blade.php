@extends('layouts.golden')

{{-- Page introuvable : statut 404 conservé, jamais indexée, sans canonical. --}}
@php
  $seo = [
      'title'       => 'Page introuvable | DC-KNOWING',
      'description' => "La page demandée n'existe pas ou a été déplacée. Retrouvez l'accueil, les services, les actualités et le contact du cabinet DC-KNOWING.",
      'canonical'   => false,
      'robots'      => 'noindex,follow',
  ];
@endphp

@section('styles')
<style>
  .err-page { width: min(960px, 100% - 48px); margin: 0 auto; padding: 48px 0 112px; }
  .err-page .section-title { margin: 16px 0 12px; font-size: clamp(2rem, 4.5vw, 3rem); color: var(--dck-ink); }
  .err-code { font: 800 clamp(4rem, 12vw, 8rem)/1 var(--dck-font-display); color: var(--dck-ink); margin: 0 0 28px; }
  .err-code span { background: var(--dck-gold); padding: 0 .15em; }
  .err-intro { color: var(--dck-text-muted); max-width: 60ch; font-size: 16px; line-height: 1.7; }
  .err-actions { display: flex; flex-wrap: wrap; gap: 12px; margin: 32px 0 48px; }
  .err-actions a { display: inline-flex; align-items: center; padding: 14px 22px; text-decoration: none; font-size: 14px; }
  .err-links { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px; list-style: none; padding: 0; margin: 0; }
  .err-links a { display: block; height: 100%; padding: 18px 20px; border: 1.5px solid #000000; background: #FFFFFF; color: var(--dck-ink); text-decoration: none; transition: box-shadow .2s, transform .2s; }
  .err-links a:hover { box-shadow: 6px 6px 0 #000000; transform: translate(-2px, -2px); }
  .err-links strong { display: block; font: 700 1rem/1.3 var(--dck-font-display); margin-bottom: 4px; }
  .err-links span { font-size: 13px; color: var(--dck-text-muted); }
</style>
@endsection

@section('content')
<section class="err-page" aria-labelledby="err-title">
  <p class="err-code" aria-hidden="true"><span>404</span></p>
  <span class="section-tag">Page introuvable</span>
  <h1 class="section-title" id="err-title">Cette page n'existe pas ou a été déplacée</h1>
  <p class="err-intro">Le lien que vous avez suivi est peut-être ancien ou incomplet. Voici les rubriques principales du portail pour retrouver ce que vous cherchez.</p>

  <div class="err-actions">
    <a class="btn-primary" href="{{ url('/') }}">Retour à l'accueil</a>
    <a class="btn-secondary" href="{{ url('/') }}#contact">Contacter le cabinet</a>
  </div>

  <ul class="err-links">
    <li><a href="{{ url('/') }}#services"><strong>Nos services</strong><span>Juridique, comptabilité, fiscalité, CGA, paie et RH</span></a></li>
    <li><a href="{{ route('services.offres') }}"><strong>Nos offres</strong><span>Formules annuelles selon votre chiffre d'affaires</span></a></li>
    <li><a href="{{ route('services.juridique') }}"><strong>Services juridiques</strong><span>Créer, modifier ou fermer une entreprise</span></a></li>
    <li><a href="{{ route('actualites.index') }}"><strong>Actualités</strong><span>Événements et nouvelles du cabinet</span></a></li>
    <li><a href="{{ url('/') }}#contact"><strong>Contact</strong><span>infos@dc-knowing.com · +225 27 22 42 14 43</span></a></li>
  </ul>
</section>
@endsection
