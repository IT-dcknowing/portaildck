<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Connexion · Administration DC-KNOWING</title>
  <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-dc-knowing.jpeg') }}">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
</head>
<body>
<main class="a-login">
  <div class="a-login-boite">
    <div class="a-login-logo"><img src="{{ asset('images/dk/logo-dc-knowing-fond-noir.png') }}" alt="DC-KNOWING" width="720" height="248"></div>
    <h1>Administration</h1>
    <p class="a-muted">Accès réservé à l'équipe DC-KNOWING.</p>
    @if(session('status'))
      <div class="a-flash a-flash-ok" role="status">{{ session('status') }}</div>
    @endif
    <form method="POST" action="{{ route('admin.login.submit') }}" novalidate>
      @csrf
      <div class="a-champ">
        <label for="email">Adresse e-mail</label>
        <input class="a-input" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
      </div>
      <div class="a-champ">
        <label for="password">Mot de passe</label>
        <input class="a-input" type="password" id="password" name="password" autocomplete="current-password" required>
      </div>
      @error('email')<p class="a-erreur" role="alert">{{ $message }}</p>@enderror
      @error('password')<p class="a-erreur" role="alert">{{ $message }}</p>@enderror
      <label class="a-check"><input type="checkbox" name="remember" value="1"> Rester connecté sur cet appareil</label>
      <button type="submit" class="a-btn a-btn-primaire">Se connecter</button>
    </form>
  </div>
</main>
</body>
</html>
