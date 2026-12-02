@extends('layouts.golden')

@section('content')
<main class="dk-legal-page" style="max-width:860px;margin:0 auto;padding:64px 24px 88px;">
  <nav aria-label="Fil d'Ariane" style="font-size:13px;color:var(--dk-muted,#525252);margin-bottom:20px;">
    <a href="{{ url('/') }}" style="color:inherit;text-decoration:none;">Accueil</a>
    <span aria-hidden="true"> / </span>
    <span>{{ $titre }}</span>
  </nav>

  <h1 style="font-family:'Montserrat',system-ui,sans-serif;font-weight:800;font-size:clamp(28px,4vw,42px);line-height:1.15;color:#000;margin:0 0 24px;">{{ $titre }}</h1>

  <section style="background:#FFFFFF;border:1px solid #E0E0E0;border-radius:20px;padding:32px;box-shadow:0 12px 28px rgba(0,0,0,.06);">
    <p style="font-size:16px;line-height:1.7;color:#262626;margin:0 0 16px;">
      {{ $intro }}
    </p>
    <p style="font-size:15px;line-height:1.7;color:#525252;margin:0 0 24px;">
      Le contenu détaillé de cette page est en cours de finalisation et de validation par le pôle juridique du cabinet <strong>DC-KNOWING</strong>.
    </p>
    <div style="border-top:1px solid #E0E0E0;padding-top:20px;font-size:14px;line-height:1.7;color:#525252;">
      <strong style="color:#000;">DC-KNOWING</strong> — Cabinet agréé FDFP<br>
      Cocody Riviera 2, Abidjan, Côte d'Ivoire<br>
      E-mail : <a href="mailto:infos@dc-knowing.com" style="color:#000;font-weight:600;">infos@dc-knowing.com</a> · Tél. : <a href="tel:+2250767131993" style="color:#000;font-weight:600;">+225 07 67 13 19 93</a>
    </div>
  </section>
</main>
@endsection
