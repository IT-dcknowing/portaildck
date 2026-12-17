{{-- Messages de l'espace de suivi (succès, erreur, champs à corriger). --}}
@if(session('success'))
  <div class="cga-alert" role="status">{{ session('success') }}</div>
@endif
@if(session('error'))
  <div class="cga-alert cga-alert-error" role="alert">{{ session('error') }}</div>
@endif
@if($errors->any())
  <div class="cga-alert cga-alert-error" role="alert">
    Merci de corriger les points suivants :
    <ul class="crea-erreurs">@foreach($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul>
  </div>
@endif
