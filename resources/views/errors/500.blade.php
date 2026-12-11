{{-- Erreur serveur : page autonome (sans layout ni base de données) pour s'afficher même si le reste échoue. --}}
<!DOCTYPE html>
<html lang="fr-CI">
<head>
  <meta charset="UTF-8">
  @include('partials.gtm.head')
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Erreur temporaire | DC-KNOWING</title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-dc-knowing.jpeg') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&family=Sora:wght@700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
  <style>
    body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: #FFFFFF; color: #000000; font-family: var(--dck-font-body, "Plus Jakarta Sans", sans-serif); }
    .err-top { padding: 16px 24px; border-bottom: 1px solid #E5E5E5; }
    .err-top img { height: 56px; width: auto; display: block; }
    .err-page { flex: 1; width: min(880px, 100% - 48px); margin: 0 auto; padding: 64px 0 96px; }
    .err-code { font: 800 clamp(3.5rem, 10vw, 6.5rem)/1 var(--dck-font-display, "Sora", sans-serif); margin: 0 0 20px; }
    .err-code span { background: #FFD700; padding: 0 .15em; }
    h1 { font: 700 clamp(1.75rem, 4vw, 2.5rem)/1.2 var(--dck-font-display, "Sora", sans-serif); margin: 0 0 12px; }
    p { color: #525252; line-height: 1.7; max-width: 60ch; }
    .err-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }
    .err-actions a { display: inline-block; padding: 14px 22px; font-weight: 700; font-size: 14px; text-decoration: none; color: #000000; border: 1px solid #000000; }
    .err-actions a.primaire { background: #FFD700; border-color: #FFD700; }
    footer { background: #000000; color: #FFFFFF; padding: 20px 24px; font-size: 13px; }
    footer a { color: #FFFFFF; }
  </style>
</head>
<body>
  @include('partials.gtm.body')
  <header class="err-top">
    <a href="{{ url('/') }}"><img src="{{ asset('images/logo-dc-knowing-noir.png') }}" alt="DC-KNOWING, The bespoke partner" width="600" height="196"></a>
  </header>
  <main class="err-page">
    <p class="err-code" aria-hidden="true"><span>500</span></p>
    <h1>Une erreur temporaire est survenue</h1>
    <p>Le portail rencontre un incident momentané. Réessayez dans quelques instants ou contactez directement le cabinet.</p>
    <div class="err-actions">
      <a class="primaire" href="{{ url('/') }}">Retour à l'accueil</a>
      <a href="mailto:infos@dc-knowing.com">infos@dc-knowing.com</a>
      <a href="tel:+2252722421443">+225 27 22 42 14 43</a>
    </div>
  </main>
  <footer>© DC-KNOWING · Cocody Riviera 2, Collège André Malraux, Abidjan</footer>
</body>
</html>
